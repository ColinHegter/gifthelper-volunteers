<?php
/**
 * Front-end coordinator area: a branded login box and a simple page with the
 * Excel download, so coordinators never need to use wp-admin.
 *
 * Address: <site>/?gh=coordinators  (linked from the sign-up page footer).
 */

defined( 'ABSPATH' ) || exit;

class GH_Coordinators {

	/** @var bool True while the coordinator page is being shown. */
	public static $active = false;
	/** @var string Login error to show. */
	public static $error = '';
	/** @var array Edit-form errors to show (field => message). */
	public static $form_errors = array();
	/** @var array Submitted edit-form values to refill the form after an error. */
	public static $form_old = array();

	/** Confirmation emails sent per click, so the page doesn't time out on shared hosting. */
	const BATCH = 20;

	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'route' ), 5 );
		add_filter( 'login_redirect', array( __CLASS__, 'login_redirect' ), 10, 3 );
		add_action( 'admin_init', array( __CLASS__, 'keep_out_of_admin' ) );
		add_filter( 'show_admin_bar', array( __CLASS__, 'admin_bar' ) );
	}

	public static function url( array $args = array() ) {
		return add_query_arg( array_merge( array( 'gh' => 'coordinators' ), $args ), home_url( '/' ) );
	}

	/** Current view: list | edit | schedule | promote | settings | preview. */
	public static function view() {
		$v = isset( $_GET['view'] ) ? sanitize_key( $_GET['view'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		return in_array( $v, array( 'edit', 'schedule', 'promote', 'settings', 'preview' ), true ) ? $v : 'list';
	}

	/** Hidden fields for a coordinator action form. */
	public static function action_fields( $action, $id = 0 ) {
		$out = '<input type="hidden" name="gh_do" value="' . esc_attr( $action ) . '">';
		if ( $id ) {
			$out .= '<input type="hidden" name="id" value="' . (int) $id . '">';
		}
		return $out . wp_nonce_field( 'gh_coord_' . $action, '_ghnonce', true, false );
	}

	/** Coordinators only (not administrators or editors). */
	private static function is_coordinator_only( $user = null ) {
		$user = $user ? $user : wp_get_current_user();
		return $user && $user->exists() && in_array( 'gh_coordinator', (array) $user->roles, true ) && ! user_can( $user, 'edit_posts' );
	}

	public static function route() {
		if ( ! isset( $_GET['gh'] ) || 'coordinators' !== $_GET['gh'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		self::$active = true;
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // Tell caching plugins never to cache this page.
		}
		nocache_headers();

		if ( 'POST' === ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) && isset( $_POST['gh_login'] ) ) { // phpcs:ignore
			self::handle_login();
		}
		if ( 'POST' === ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) && isset( $_POST['gh_do'] ) ) { // phpcs:ignore
			self::handle_action( sanitize_key( wp_unslash( $_POST['gh_do'] ) ) ); // phpcs:ignore
		}
		if ( 'preview' === self::view() && current_user_can( GH_Config::CAP ) ) {
			$r = GH_Data::get( absint( $_GET['id'] ?? 0 ) ); // phpcs:ignore
			if ( $r ) {
				$r['slots_a'] = $r['slots_a'] ? $r['slots_a'] : $r['avail_a'];
				list( , $html ) = GH_Mailer::build_confirmation( $r );
				header( 'Content-Type: text/html; charset=UTF-8' );
				echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped template.
				exit;
			}
		}

		status_header( 200 );
		include GH_DIR . 'templates/coordinators.php';
		exit;
	}

	private static function handle_login() {
		if ( ! isset( $_POST['_ghnonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_ghnonce'] ), 'gh_coord_login' ) ) {
			self::$error = 'Your session timed out. Please try again.';
			return;
		}
		// Slow down password guessing: 8 failed tries per 15 minutes per connection.
		$key   = 'gh_login_' . md5( isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '' ); // phpcs:ignore
		$fails = (int) get_transient( $key );
		if ( $fails >= 8 ) {
			self::$error = 'Too many unsuccessful attempts. Please wait 15 minutes and try again.';
			return;
		}
		$user = wp_signon(
			array(
				'user_login'    => sanitize_user( wp_unslash( $_POST['log'] ?? '' ) ),
				'user_password' => (string) wp_unslash( $_POST['pwd'] ?? '' ), // phpcs:ignore
				'remember'      => ! empty( $_POST['rememberme'] ),
			),
			is_ssl()
		);
		if ( is_wp_error( $user ) ) {
			set_transient( $key, $fails + 1, 15 * MINUTE_IN_SECONDS );
			self::$error = 'That email/username or password is not right. Please try again.';
			return;
		}
		delete_transient( $key );
		wp_safe_redirect( self::url() );
		exit;
	}

	/** Handles the coordinator area's buttons and forms. */
	private static function handle_action( $action ) {
		if ( ! current_user_can( GH_Config::CAP ) ) {
			return;
		}
		if ( ! isset( $_POST['_ghnonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_ghnonce'] ), 'gh_coord_' . $action ) ) {
			self::done( array( 'gh_msg' => 'expired' ) );
		}
		$id   = absint( $_POST['id'] ?? 0 );
		$back = isset( $_POST['gh_back'] ) ? esc_url_raw( wp_unslash( $_POST['gh_back'] ) ) : ''; // Return to the filtered list.

		switch ( $action ) {
			case 'save':
				$res = GH_Data::update_from_form( $id, wp_unslash( $_POST ) ); // phpcs:ignore
				if ( true === $res ) {
					self::done( array( 'gh_msg' => 'saved', 'gh_id' => $id ), $back );
				}
				self::$form_errors = $res;
				self::$form_old    = wp_unslash( $_POST ); // phpcs:ignore
				return; // Show the edit form again with the errors.

			case 'deactivate':
			case 'reactivate':
				GH_Data::set_status( $id, 'deactivate' === $action ? 'inactive' : 'active' );
				self::done( array( 'gh_msg' => 'deactivate' === $action ? 'deactivated' : 'reactivated', 'gh_id' => $id ), $back );
				break;

			case 'send':
				$r = GH_Data::get( $id );
				if ( ! GH_Data::contact_ready() ) {
					self::done( array( 'gh_msg' => 'nocontact' ), $back );
				}
				if ( ! $r || 'active' !== $r['status'] || ! $r['confirmed'] || ! $r['slots_a'] ) {
					self::done( array( 'gh_msg' => 'notready', 'gh_id' => $id ), $back );
				}
				if ( GH_Mailer::send_confirmation( $r ) ) {
					GH_Data::mark_sent( $r );
					self::done( array( 'gh_msg' => 'sent', 'gh_id' => $id ), $back );
				}
				self::done( array( 'gh_msg' => 'sendfail', 'gh_id' => $id ), $back );
				break;

			case 'send_all':
				if ( ! GH_Data::contact_ready() ) {
					self::done( array( 'gh_msg' => 'nocontact' ) );
				}
				if ( function_exists( 'set_time_limit' ) ) {
					@set_time_limit( 300 ); // phpcs:ignore
				}
				$todo  = GH_Data::query( array( 'confirm' => 'to_send' ) );
				$sent  = 0;
				$fail  = 0;
				foreach ( array_slice( $todo, 0, self::BATCH ) as $r ) {
					if ( GH_Mailer::send_confirmation( $r ) ) {
						GH_Data::mark_sent( $r );
						$sent++;
					} else {
						$fail++;
					}
				}
				self::done( array( 'gh_msg' => 'sent_all', 'gh_n' => $sent, 'gh_f' => $fail, 'gh_left' => max( 0, count( $todo ) - $sent - $fail ) ) );
				break;

			case 'target':
				$opts           = get_option( 'gh_settings', array() );
				$opts           = is_array( $opts ) ? $opts : array();
				$opts['target'] = max( 1, min( 50, absint( $_POST['target'] ?? 4 ) ) );
				update_option( 'gh_settings', $opts );
				self::done( array( 'gh_msg' => 'target', 'view' => 'promote' ) );
				break;

			case 'public_roster':
				GH_Public_Roster::set_confirmed_only( ! empty( $_POST['confirmed_only'] ) );
				self::done( array( 'gh_msg' => 'publink', 'view' => 'schedule' ) );
				break;

			case 'public_roster_new':
				GH_Public_Roster::regenerate();
				self::done( array( 'gh_msg' => 'publinknew', 'view' => 'schedule' ) );
				break;

			case 'contact':
				$opts = get_option( 'gh_settings', array() );
				$opts = array_merge( is_array( $opts ) ? $opts : array(), GH_Admin::sanitize_contact( wp_unslash( $_POST ) ) ); // phpcs:ignore
				update_option( 'gh_settings', $opts );
				self::done( array( 'gh_msg' => 'contact', 'view' => 'settings' ) );
				break;
		}
	}

	/** Redirect back with a message (post/redirect/get, so a refresh never repeats an action). */
	private static function done( array $args, $back = '' ) {
		$base = ( $back && 0 === strpos( $back, home_url() ) ) ? remove_query_arg( array( 'gh_msg', 'gh_id', 'gh_n', 'gh_f', 'gh_left' ), $back ) : self::url();
		wp_safe_redirect( add_query_arg( $args, $base ) );
		exit;
	}

	/** Coordinators who log in on the normal WordPress login page are sent to the coordinator page. */
	public static function login_redirect( $redirect_to, $requested, $user ) {
		return ( $user instanceof WP_User && self::is_coordinator_only( $user ) ) ? self::url() : $redirect_to;
	}

	/** Coordinators never see wp-admin (the Excel download still works). */
	public static function keep_out_of_admin() {
		if ( wp_doing_ajax() || ( defined( 'DOING_CRON' ) && DOING_CRON ) ) {
			return;
		}
		$script = isset( $_SERVER['SCRIPT_NAME'] ) ? basename( (string) $_SERVER['SCRIPT_NAME'] ) : ''; // phpcs:ignore
		if ( 'admin-post.php' === $script ) {
			return;
		}
		if ( self::is_coordinator_only() ) {
			wp_safe_redirect( self::url() );
			exit;
		}
	}

	public static function admin_bar( $show ) {
		return ( self::$active || self::is_coordinator_only() ) ? false : $show;
	}

	public static function export_url() {
		return wp_nonce_url( add_query_arg( 'action', 'gh_export', admin_url( 'admin-post.php' ) ), 'gh_export' );
	}

	public static function roster_pdf_url( $confirmed_only = false ) {
		$args = array( 'action' => 'gh_roster_pdf' ) + ( $confirmed_only ? array( 'confirmed' => 1 ) : array() );
		return wp_nonce_url( add_query_arg( $args, admin_url( 'admin-post.php' ) ), 'gh_roster_pdf' );
	}

	public static function schedule_export_url() {
		return wp_nonce_url( add_query_arg( 'action', 'gh_export_schedule', admin_url( 'admin-post.php' ) ), 'gh_export_schedule' );
	}
}
