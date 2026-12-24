<?php
/**
 * Which page to show:
 *   /                 District 9370 home page with current events
 *   /kloof1           an event's sign-up page (club letters + number)
 *   /new-event        form for a Rotary club to request an event page
 *   /partners         thank-you partner programme, partners and offers
 *   /become-a-partner form for a company to register interest
 *   /?gh=unsub        stop appeal emails (link in each appeal)
 *   /?gh=coordinators coordinator area (GH_Coordinators)
 *   /r/xxxxxx         public roster PDF (GH_Public_Roster)
 * These pages are stand-alone: the theme's header, footer and styles are not used.
 */

defined( 'ABSPATH' ) || exit;

class GH_Router {

	/** @var string '' | home | event | request | message */
	public static $page = '';
	/** @var array|null Event being shown. */
	public static $event = null;

	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'route' ), 1 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'strip_theme_styles' ), 999 );
		add_shortcode( 'gifthelper_volunteer_form', array( __CLASS__, 'shortcode' ) );
	}

	public static function active() {
		return '' !== self::$page || GH_Coordinators::$active;
	}

	/** True for addresses this plugin shows (checked before routing, e.g. to hide the admin bar). */
	public static function is_ours() {
		if ( isset( $_GET['gh'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return true;
		}
		$path = self::path();
		return '/' === $path || in_array( strtolower( $path ), array( '/new-event', '/partners', '/become-a-partner' ), true ) || (bool) preg_match( '#^/[A-Za-z]{3,16}[0-9]{1,4}$#', $path );
	}

	/** Request path relative to the site, e.g. "/kloof1". */
	public static function path() {
		$path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : '/'; // phpcs:ignore
		$base = rtrim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
		if ( '' !== $base && 0 === strpos( $path, $base ) ) {
			$path = substr( $path, strlen( $base ) );
		}
		return '/' . trim( rawurldecode( $path ), '/' );
	}

	public static function route() {
		$gh = isset( $_GET['gh'] ) ? sanitize_key( $_GET['gh'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( 'coordinators' === $gh ) {
			return; // GH_Coordinators.
		}
		if ( 'unsub' === $gh ) {
			self::unsubscribe();
		}
		if ( 'optin' === $gh ) {
			self::optin();
		}
		if ( 'new-event' === $gh ) {
			self::request();
		}

		$path = self::path();
		if ( '/new-event' === strtolower( $path ) ) {
			self::request();
		}
		if ( '/partners' === strtolower( $path ) ) {
			self::show( 'partners', 'templates/partners.php' );
		}
		if ( '/become-a-partner' === strtolower( $path ) ) {
			self::nocache();
			if ( 'POST' === ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) && ! empty( $_POST['gh_partner'] ) ) { // phpcs:ignore
				GH_Partners::handle_post();
			}
			self::show( 'partner-form', 'templates/partner-form.php' );
		}
		if ( preg_match( '#^/([A-Za-z]{3,16}[0-9]{1,4})$#', $path, $m ) ) {
			$e = GH_Events::by_slug( strtolower( $m[1] ) );
			if ( $e && in_array( $e['status'], array( 'live', 'closed' ), true ) ) {
				if ( $m[1] !== strtolower( $m[1] ) ) {
					wp_safe_redirect( $e['url'], 301 );
					exit;
				}
				self::event( $e );
			}
		}
		$pid = (int) GH_Config::get( 'page_id' );
		if ( '/' === $path || is_front_page() ) {
			self::show( 'home', 'templates/home.php' );
		}
		if ( $pid && is_page( $pid ) ) {
			wp_safe_redirect( home_url( '/' ), 301 ); // The old /volunteer/ page.
			exit;
		}
	}

	private static function nocache() {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
	}

	private static function show( $page, $template, $status = 200 ) {
		self::$page = $page;
		self::nocache(); // Live counts ("3 more needed") must not come from a cache.
		status_header( $status );
		header( 'Content-Type: text/html; charset=UTF-8' );
		include GH_DIR . $template;
		exit;
	}

	private static function event( array $e ) {
		self::$event = $e;
		if ( 'POST' === ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) && ! empty( $_POST['gh_submit'] ) ) { // phpcs:ignore
			self::nocache();
			GH_Form::handle_post( $e );
		}
		if ( ! empty( $_GET['thanks'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			self::nocache();
		}
		self::show( 'event', 'templates/event.php' );
	}

	private static function request() {
		self::nocache();
		if ( 'POST' === ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) && ! empty( $_POST['gh_request'] ) ) { // phpcs:ignore
			GH_Request::handle_post();
		}
		self::show( 'request', 'templates/request.php' );
	}

	/** A simple branded message page. */
	public static function message( $title, $html, $status = 200 ) {
		$gh_title = $title;
		$gh_html  = $html;
		self::$page = 'message';
		status_header( $status );
		include GH_DIR . 'templates/message.php';
		exit;
	}

	private static function unsubscribe() {
		self::nocache();
		$pid    = isset( $_REQUEST['p'] ) ? absint( $_REQUEST['p'] ) : 0; // phpcs:ignore
		$tok    = isset( $_REQUEST['t'] ) ? sanitize_key( wp_unslash( $_REQUEST['t'] ) ) : ''; // phpcs:ignore
		$person = GH_Data::person( $pid );
		if ( ! $person || ! hash_equals( GH_Data::unsub_token( $person ), $tok ) ) {
			self::message( 'This link isn\'t valid', '<p>Please reply to the email you received, or write to <a href="mailto:' . esc_attr( GH_Config::get( 'admin_email' ) ) . '">' . esc_html( GH_Config::get( 'admin_email' ) ) . '</a>, and we\'ll stop emails to you.</p>', 404 );
		}
		// A button, so that email scanners that open links don't unsubscribe people by accident.
		if ( 'POST' === ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) ) { // phpcs:ignore
			GH_Data::unsubscribe( $pid );
			self::message( 'You won\'t hear about future events', '<p>Thank you, ' . esc_html( $person['first_name'] ) . '. We won\'t email you about future volunteer opportunities. If you signed up for an event, its organisers can still contact you about that event.</p><p>Changed your mind? Just tick a "Yes" option the next time you sign up for an event.</p>' );
		}
		self::message(
			'Stop emails about future events?',
			'<p>Hi ' . esc_html( $person['first_name'] ) . ', press the button to stop emails about future Rotary volunteer opportunities to <strong>' . esc_html( $person['email'] ) . '</strong>.</p>'
			. '<form method="post"><button type="submit" class="gh-btn gh-btn--gold">Stop these emails</button></form>'
		);
	}

	/** Answer to the "may we tell you about future events?" email. A button confirms it, so email scanners can't answer by opening the link. */
	private static function optin() {
		self::nocache();
		$pid    = isset( $_REQUEST['p'] ) ? absint( $_REQUEST['p'] ) : 0; // phpcs:ignore
		$tok    = isset( $_REQUEST['t'] ) ? sanitize_key( wp_unslash( $_REQUEST['t'] ) ) : ''; // phpcs:ignore
		$choice = isset( $_REQUEST['c'] ) ? sanitize_key( wp_unslash( $_REQUEST['c'] ) ) : ''; // phpcs:ignore
		$person = GH_Data::person( $pid );
		if ( ! $person || ! hash_equals( GH_Data::unsub_token( $person ), $tok ) || ! in_array( $choice, array( 'club', 'any', 'none' ), true ) ) {
			self::message( 'This link isn\'t valid', '<p>Please reply to the email you received and we\'ll update your choice.</p>', 404 );
		}
		$labels = array(
			'club' => 'email you about events run by the Rotary club' . ( count( GH_Data::person_clubs( $pid ) ) > 1 ? 's' : '' ) . ' you\'ve volunteered with',
			'any'  => 'email you about any Rotary event in District 9370 that needs volunteers',
			'none' => 'not email you about future events',
		);
		if ( 'POST' === ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) ) { // phpcs:ignore
			GH_Data::set_pref( $pid, $choice );
			self::message( 'Thank you, ' . $person['first_name'] . '!', '<p>Saved: we\'ll ' . esc_html( $labels[ $choice ] ) . '.</p><p>You can change your mind at any time: every email has a link to stop them.</p><p><a class="gh-btn gh-btn--gold" href="' . esc_url( home_url( '/' ) ) . '">See events looking for volunteers</a></p>' );
		}
		self::message( 'Please confirm', '<p>Hi ' . esc_html( $person['first_name'] ) . ', press the button and we\'ll ' . esc_html( $labels[ $choice ] ) . '.</p><form method="post"><button type="submit" class="gh-btn gh-btn--gold">Confirm</button></form>' );
	}

	/* ------------------------------------------------------------------ */
	/* Assets                                                              */
	/* ------------------------------------------------------------------ */

	public static function assets() {
		if ( ! self::active() ) {
			return;
		}
		wp_enqueue_style( 'gh-fonts', 'https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600;700;800&family=Pacifico&display=swap', array(), null );
		wp_enqueue_style( 'gh-style', GH_URL . 'assets/style.css', array(), GH_VERSION );
		wp_enqueue_script( 'gh-promo', GH_URL . 'assets/promo.js', array(), GH_VERSION, true );
		if ( 'event' === self::$page ) {
			wp_enqueue_script( 'gh-form', GH_URL . 'assets/form.js', array(), GH_VERSION, true );
		}
		if ( 'request' === self::$page || GH_Coordinators::$active ) {
			wp_enqueue_script( 'gh-builder', GH_URL . 'assets/builder.js', array(), GH_VERSION, true );
		}
	}

	/** Drop the theme's CSS so these pages look the same on any theme. */
	public static function strip_theme_styles() {
		if ( ! self::active() ) {
			return;
		}
		$keep = array( 'gh-style', 'gh-fonts', 'admin-bar', 'dashicons' );
		foreach ( wp_styles()->queue as $handle ) {
			if ( ! in_array( $handle, $keep, true ) ) {
				wp_dequeue_style( $handle );
			}
		}
	}

	/** Old shortcode: now a list of current events. */
	public static function shortcode() {
		$out = '<ul>';
		foreach ( GH_Events::current() as $e ) {
			$out .= '<li><a href="' . esc_url( $e['url'] ) . '">' . esc_html( $e['title'] ) . '</a> – ' . esc_html( $e['club']['name'] . ', ' . $e['dates'] ) . '</li>';
		}
		return $out . '</ul>';
	}

	/* ------------------------------------------------------------------ */
	/* Link previews (Open Graph)                                          */
	/* ------------------------------------------------------------------ */

	public static function meta_tags( $title, $desc, $url, $img, $w = 0, $h = 0 ) {
		$tags = array(
			array( 'name', 'description', $desc ),
			array( 'property', 'og:type', 'website' ),
			array( 'property', 'og:site_name', 'Rotary District 9370 – Gift Helper' ),
			array( 'property', 'og:title', $title ),
			array( 'property', 'og:description', $desc ),
			array( 'property', 'og:url', $url ),
			array( 'property', 'og:locale', 'en_ZA' ),
			array( 'name', 'twitter:card', $img ? 'summary_large_image' : 'summary' ),
			array( 'name', 'twitter:title', $title ),
			array( 'name', 'twitter:description', $desc ),
		);
		if ( $img ) {
			$tags[] = array( 'property', 'og:image', $img );
			$tags[] = array( 'name', 'twitter:image', $img );
			if ( $w && $h ) {
				$tags[] = array( 'property', 'og:image:width', (string) $w );
				$tags[] = array( 'property', 'og:image:height', (string) $h );
			}
		}
		$out = '';
		foreach ( $tags as $t ) {
			$out .= '<meta ' . $t[0] . '="' . esc_attr( $t[1] ) . '" content="' . esc_attr( $t[2] ) . "\">\n\t";
		}
		return $out;
	}
}
