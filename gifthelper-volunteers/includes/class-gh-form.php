<?php
/**
 * Public sign-up page: shortcode, full-page display, validation and saving.
 */

defined( 'ABSPATH' ) || exit;

class GH_Form {

	const SHORTCODE = 'gifthelper_volunteer_form';

	/** @var array Field errors from the current POST. */
	public static $errors = array();
	/** @var array Submitted values to refill the form after an error. */
	public static $old = array();

	public static function init() {
		add_shortcode( self::SHORTCODE, array( __CLASS__, 'shortcode' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_post' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'strip_theme_styles' ), 999 );
		add_filter( 'template_include', array( __CLASS__, 'full_page_template' ), 99 );
	}

	/* ------------------------------------------------------------------ */
	/* Display                                                             */
	/* ------------------------------------------------------------------ */

	/** True on the page chosen under Volunteers → Settings → Sign-up page. */
	public static function is_full_page() {
		$pid = (int) GH_Config::get( 'page_id' );
		return $pid && is_page( $pid );
	}

	public static function page_uses_form() {
		if ( self::is_full_page() || GH_Coordinators::$active ) {
			return true;
		}
		if ( is_singular() ) {
			$post = get_post();
			return $post && has_shortcode( $post->post_content, self::SHORTCODE );
		}
		return false;
	}

	public static function assets() {
		if ( ! self::page_uses_form() ) {
			return;
		}
		wp_enqueue_style( 'gh-fonts', 'https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600;700;800&family=Pacifico&display=swap', array(), null );
		wp_enqueue_style( 'gh-style', GH_URL . 'assets/style.css', array(), GH_VERSION );
		wp_enqueue_script( 'gh-form', GH_URL . 'assets/form.js', array(), GH_VERSION, true );
		wp_enqueue_script( 'gh-promo', GH_URL . 'assets/promo.js', array(), GH_VERSION, true );
	}

	/** On the full-page sign-up page, drop the theme's CSS so the page looks the same on any theme. */
	public static function strip_theme_styles() {
		if ( ! self::is_full_page() && ! GH_Coordinators::$active ) {
			return;
		}
		$keep = array( 'gh-style', 'gh-fonts', 'admin-bar', 'dashicons' );
		foreach ( wp_styles()->queue as $handle ) {
			if ( ! in_array( $handle, $keep, true ) ) {
				wp_dequeue_style( $handle );
			}
		}
	}

	public static function full_page_template( $template ) {
		return self::is_full_page() ? GH_DIR . 'templates/full-page.php' : $template;
	}

	public static function shortcode( $atts = array() ) {
		$atts = shortcode_atts( array( 'layout' => 'full' ), $atts, self::SHORTCODE );
		return self::render( $atts['layout'] );
	}

	public static function render( $layout = 'full' ) {
		$state = 'form';
		if ( ! empty( $_GET['gh_thanks'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$state = 'thanks';
		} elseif ( ! GH_Config::get( 'form_open' ) ) {
			$state = 'closed';
		}
		$errors = self::$errors;
		$venue  = GH_Config::get( 'venue' );
		ob_start();
		include GH_DIR . 'templates/page-content.php';
		return ob_get_clean();
	}

	/* Template helpers ------------------------------------------------- */

	public static function val( $key ) {
		return isset( self::$old[ $key ] ) && ! is_array( self::$old[ $key ] ) ? self::$old[ $key ] : '';
	}

	public static function has( $key, $value = null ) {
		if ( ! isset( self::$old[ $key ] ) ) {
			return false;
		}
		if ( null === $value ) {
			return ! empty( self::$old[ $key ] );
		}
		return is_array( self::$old[ $key ] ) ? in_array( $value, self::$old[ $key ], true ) : self::$old[ $key ] === $value;
	}

	public static function error( $key ) {
		if ( empty( self::$errors[ $key ] ) ) {
			return '';
		}
		return '<p class="gh-error" id="gh-err-' . esc_attr( $key ) . '">' . esc_html( self::$errors[ $key ] ) . '</p>';
	}

	public static function invalid( $key ) {
		return empty( self::$errors[ $key ] ) ? '' : ' aria-invalid="true" aria-describedby="gh-err-' . esc_attr( $key ) . '"';
	}

	/* ------------------------------------------------------------------ */
	/* Submission                                                          */
	/* ------------------------------------------------------------------ */

	public static function handle_post() {
		if ( 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) || empty( $_POST['gh_submit'] ) ) { // phpcs:ignore
			return;
		}
		$result = self::process( wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( true === $result ) {
			$url = is_singular() ? get_permalink( get_queried_object_id() ) : home_url( '/' );
			wp_safe_redirect( add_query_arg( 'gh_thanks', '1', $url ) . '#gh-signup' );
			exit;
		}
		self::$errors = $result['errors'];
		self::$old    = $result['old'];
	}

	/**
	 * Validates and saves a submission.
	 *
	 * The page has no nonce on purpose: page-caching plugins on shared hosting
	 * serve stale nonces to visitors and real volunteers would be rejected.
	 * Spam is handled with a honeypot, a signed time stamp and a per-IP limit.
	 *
	 * @return true|array True on success, or array( 'errors' => [], 'old' => [] ).
	 */
	public static function process( array $in ) {
		$errors = array();

		// Honeypot: bots fill the hidden "website" field. Pretend success.
		if ( ! empty( $in['gh_website'] ) ) {
			return true;
		}
		// Signed time stamp: bots that post within 3 seconds of loading are dropped.
		$ts  = isset( $in['gh_ts'] ) ? (int) $in['gh_ts'] : 0;
		$sig = isset( $in['gh_sig'] ) ? (string) $in['gh_sig'] : '';
		if ( ! hash_equals( wp_hash( 'gh-form-' . $ts ), $sig ) ) {
			$errors['form'] = 'Sorry, something went wrong. Please check your details and press the button again.';
		} elseif ( time() - $ts < 3 ) {
			return true;
		}

		if ( ! GH_Config::get( 'form_open' ) ) {
			$errors['form'] = 'Volunteer sign-ups are closed at the moment.';
		}

		// Per-IP limit: 30 attempts an hour (generous, as families or offices may share one connection).
		$ip_key = 'gh_rl_' . md5( isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '' ); // phpcs:ignore
		$tries  = (int) get_transient( $ip_key );
		if ( $tries >= 30 ) {
			$errors['form'] = 'Too many attempts from your connection. Please try again in an hour.';
		}
		set_transient( $ip_key, $tries + 1, HOUR_IN_SECONDS );

		$d = array(
			'first_name'    => GH_Config::proper_name( self::text( $in, 'first_name', 100 ) ),
			'last_name'     => GH_Config::proper_surname( self::text( $in, 'last_name', 100 ) ),
			'age_group'     => self::text( $in, 'age_group', 20 ),
			'gender'        => self::text( $in, 'gender', 20 ),
			'email'         => sanitize_email( isset( $in['email'] ) ? (string) $in['email'] : '' ),
			'phone'         => self::text( $in, 'phone', 40 ),
			'notes'         => isset( $in['notes'] ) ? mb_substr( sanitize_textarea_field( (string) $in['notes'] ), 0, 500 ) : '',
			'shifts'        => self::pick( $in, 'shifts', array_keys( GH_Config::shifts() ) ),
			'dates'         => GH_Config::apply_lock( GH_Config::dates(), self::pick( $in, 'dates', GH_Config::dates() ), array() ),
			'volunteer_ack' => empty( $in['volunteer_ack'] ) ? 0 : 1,
			'privacy_ack'   => empty( $in['privacy_ack'] ) ? 0 : 1,
			'guardian_ack'  => empty( $in['guardian_ack'] ) ? 0 : 1,
		);

		if ( '' === $d['first_name'] ) {
			$errors['first_name'] = 'Please enter your first name.';
		}
		if ( '' === $d['last_name'] ) {
			$errors['last_name'] = 'Please enter your last name.';
		}
		if ( ! array_key_exists( $d['age_group'], GH_Config::ages() ) ) {
			$errors['age_group'] = 'Please choose your age group.';
		}
		if ( ! array_key_exists( $d['gender'], GH_Config::genders() ) ) {
			$errors['gender'] = 'Please choose an option.';
		}
		if ( ! is_email( $d['email'] ) ) {
			$errors['email'] = 'Please enter a valid email address.';
		}
		$digits = preg_replace( '/\D/', '', $d['phone'] );
		if ( ! preg_match( '/^[0-9+()\s.\-]+$/', $d['phone'] ) || strlen( $digits ) < 9 || strlen( $digits ) > 15 ) {
			$errors['phone'] = 'Please enter a valid phone number, for example 082 123 4567.';
		}
		if ( empty( $d['dates'] ) ) {
			$errors['dates'] = 'Please choose at least one date.';
		}
		if ( empty( $d['shifts'] ) ) {
			$errors['shifts'] = 'Please choose at least one shift.';
		}
		if ( ! $d['volunteer_ack'] ) {
			$errors['volunteer_ack'] = 'Please confirm that you are volunteering your time freely.';
		}
		if ( ! $d['privacy_ack'] ) {
			$errors['privacy_ack'] = 'Please agree to how we will use your details.';
		}
		if ( 'under18' === $d['age_group'] && ! $d['guardian_ack'] ) {
			$errors['guardian_ack'] = 'Volunteers under 18 need a parent or guardian to agree.';
		}
		if ( 'under18' !== $d['age_group'] ) {
			$d['guardian_ack'] = 0;
		}

		if ( $errors ) {
			return array( 'errors' => $errors, 'old' => $d );
		}

		$id = self::save( $d );
		if ( ! $id ) {
			return array(
				'errors' => array( 'form' => 'Sorry, we could not save your details just now. Please try again in a few minutes.' ),
				'old'    => $d,
			);
		}

		$sent = GH_Mailer::send_thank_you( $d );
		global $wpdb;
		$wpdb->update( GH_Install::table(), array( 'email_sent' => $sent ? 1 : 0 ), array( 'id' => $id ), array( '%d' ), array( '%d' ) );
		GH_Mailer::notify_coordinator( $d, $id );

		return true;
	}

	/** Inserts a volunteer, or updates the existing record if the email address is already registered. */
	private static function save( array $d ) {
		global $wpdb;
		$table = GH_Install::table();
		$row   = array(
			'first_name'    => $d['first_name'],
			'last_name'     => $d['last_name'],
			'age_group'     => $d['age_group'],
			'gender'        => $d['gender'],
			'email'         => $d['email'],
			'phone'         => $d['phone'],
			'shifts'        => implode( ',', $d['shifts'] ),
			'dates'         => implode( ',', $d['dates'] ),
			'notes'         => $d['notes'],
			'volunteer_ack' => $d['volunteer_ack'],
			'privacy_ack'   => $d['privacy_ack'],
			'guardian_ack'  => $d['guardian_ack'],
		);
		$fmt = array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%d' );

		$existing = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE email = %s ORDER BY id DESC LIMIT 1", $d['email'] ) ); // phpcs:ignore
		if ( $existing ) {
			// Signing up again never removes dates that have already passed.
			$was          = explode( ',', (string) $wpdb->get_var( $wpdb->prepare( "SELECT dates FROM {$table} WHERE id = %d", $existing ) ) ); // phpcs:ignore
			$row['dates'] = implode( ',', GH_Config::apply_lock( GH_Config::dates(), $d['dates'], $was ) );
			$row['updated_at'] = current_time( 'mysql' );
			$fmt[]             = '%s';
			$ok                = $wpdb->update( $table, $row, array( 'id' => $existing ), $fmt, array( '%d' ) );
			return false === $ok ? 0 : $existing;
		}
		$row['created_at'] = current_time( 'mysql' );
		$fmt[]             = '%s';
		return $wpdb->insert( $table, $row, $fmt ) ? (int) $wpdb->insert_id : 0;
	}

	private static function text( array $in, $key, $max ) {
		return isset( $in[ $key ] ) && is_string( $in[ $key ] ) ? mb_substr( sanitize_text_field( $in[ $key ] ), 0, $max ) : '';
	}

	/** Keeps only allowed values, in the allowed order. */
	private static function pick( array $in, $key, array $allowed ) {
		$given = isset( $in[ $key ] ) && is_array( $in[ $key ] ) ? array_map( 'strval', $in[ $key ] ) : array();
		return array_values( array_intersect( $allowed, $given ) );
	}
}
