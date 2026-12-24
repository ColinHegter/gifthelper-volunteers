<?php
/**
 * Coordinator area (<site>/?gh=coordinators): a branded login, then each club's events with tabs for
 * Volunteers, Schedule, Promote and Event details. District admins also get a District tab
 * (approve event requests, all events and clubs, delete a person's data on request).
 * Coordinators never see wp-admin.
 */

defined( 'ABSPATH' ) || exit;

class GH_Coordinators {

	/** @var bool True while the coordinator page is being shown. */
	public static $active = false;
	/** @var string Login error to show. */
	public static $error = '';
	/** @var array Edit-form errors (field => message). */
	public static $form_errors = array();
	/** @var array Submitted edit-form values. */
	public static $form_old = array();
	/** @var array|null Event being managed. */
	public static $event = null;

	/** Emails sent per click, so the page doesn't time out on shared hosting. */
	const BATCH = 20;

	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'route' ), 5 );
		add_filter( 'login_redirect', array( __CLASS__, 'login_redirect' ), 10, 3 );
		add_action( 'admin_init', array( __CLASS__, 'keep_out_of_admin' ) );
		add_filter( 'show_admin_bar', array( __CLASS__, 'admin_bar' ) );
	}

	/** Coordinator-area link; keeps the current event unless another is given. */
	public static function url( array $args = array() ) {
		if ( ! isset( $args['event'] ) && self::$event ) {
			$args['event'] = self::$event['id'];
		}
		return add_query_arg( array_merge( array( 'gh' => 'coordinators' ), array_filter( $args, function ( $v ) { return '' !== $v && null !== $v; } ) ), home_url( '/' ) );
	}

	/** list | edit | schedule | promote | event | district | preview | appeal */
	public static function view() {
		$v = isset( $_GET['view'] ) ? sanitize_key( $_GET['view'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$ok = array( 'edit', 'schedule', 'promote', 'event', 'preview', 'appeal', 'thanks', 'thankspreview', 'tshirts' );
		if ( GH_Events::is_district() ) {
			$ok[] = 'district';
		}
		return in_array( $v, $ok, true ) ? $v : 'list';
	}

	/** Hidden fields for a coordinator action form. */
	public static function action_fields( $action, $id = 0 ) {
		$out = '<input type="hidden" name="gh_do" value="' . esc_attr( $action ) . '">';
		if ( self::$event ) {
			$out .= '<input type="hidden" name="event" value="' . (int) self::$event['id'] . '">';
		}
		if ( $id ) {
			$out .= '<input type="hidden" name="id" value="' . (int) $id . '">';
		}
		return $out . wp_nonce_field( 'gh_coord_' . $action, '_ghnonce', true, false );
	}

	/** Coordinators only (not administrators or editors). */
	private static function is_coordinator_only( $user = null ) {
		$user = $user ? $user : wp_get_current_user();
		return $user && $user->exists() && user_can( $user, GH_Config::CAP ) && ! user_can( $user, 'edit_posts' );
	}

	/** Picks the event from ?event=, or the user's most relevant event. */
	private static function pick_event() {
		$events = GH_Events::manageable();
		$id     = isset( $_REQUEST['event'] ) ? absint( $_REQUEST['event'] ) : 0; // phpcs:ignore
		foreach ( $events as $e ) {
			if ( $e['id'] === $id ) {
				return $e;
			}
		}
		foreach ( $events as $e ) {
			if ( 'live' === $e['status'] && ! $e['over'] ) {
				return $e;
			}
		}
		foreach ( $events as $e ) {
			if ( 'live' === $e['status'] ) {
				return $e;
			}
		}
		return null;
	}

	public static function route() {
		if ( ! isset( $_GET['gh'] ) || 'coordinators' !== $_GET['gh'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		self::$active = true;
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
		$post = 'POST' === ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ); // phpcs:ignore

		if ( $post && isset( $_POST['gh_login'] ) ) { // phpcs:ignore
			self::handle_login();
		}
		if ( current_user_can( GH_Config::CAP ) ) {
			self::$event = self::pick_event();
			if ( $post && isset( $_POST['gh_do'] ) ) { // phpcs:ignore
				self::handle_action( sanitize_key( wp_unslash( $_POST['gh_do'] ) ) ); // phpcs:ignore
			}
			if ( 'preview' === self::view() && self::$event ) {
				$r = GH_Data::get( absint( $_GET['id'] ?? 0 ) ); // phpcs:ignore
				if ( $r && $r['event_id'] === self::$event['id'] ) {
					$r['slots_a'] = $r['slots_a'] ? $r['slots_a'] : $r['avail_a'];
					list( , $html ) = GH_Mailer::build_confirmation( self::$event, $r );
					header( 'Content-Type: text/html; charset=UTF-8' );
					echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.
					exit;
				}
			}
			if ( 'thankspreview' === self::view() && self::$event ) {
				$list = GH_Data::thank_list( self::$event, false );
				$list = $list ? $list : GH_Data::attendance_list( self::$event );
				$r    = $list ? $list[0] : array( 'id' => 0, 'person_id' => 0, 'first_name' => 'Sam', 'email' => 'volunteer@example.com', 'slots_a' => array(), 'contact_pref' => 'any' );
				list( $subj, $html ) = GH_Mailer::build_thanks( self::$event, $r );
				header( 'Content-Type: text/html; charset=UTF-8' );
				echo '<div style="font:14px Arial,sans-serif;background:#fff8e8;padding:10px 16px;border-bottom:2px solid #f7a81b">Preview for ' . esc_html( $r['first_name'] ) . ' · Subject: <strong>' . esc_html( $subj ) . '</strong></div>' . $html; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.
				exit;
			}
			if ( 'appeal' === self::view() && self::$event ) {
				$sample = array( 'id' => 0, 'email' => 'volunteer@example.com', 'first_name' => 'Sam' );
				list( , $html ) = GH_Mailer::build_appeal( self::$event, $sample );
				header( 'Content-Type: text/html; charset=UTF-8' );
				echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.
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
		wp_safe_redirect( add_query_arg( 'gh', 'coordinators', home_url( '/' ) ) );
		exit;
	}

	/** Handles the coordinator area's buttons and forms. */
	private static function handle_action( $action ) {
		// A form with several buttons carries one security code per button (_ghnonce_<action>).
		$nonce = isset( $_POST[ '_ghnonce_' . $action ] ) ? $_POST[ '_ghnonce_' . $action ] : ( isset( $_POST['_ghnonce'] ) ? $_POST['_ghnonce'] : '' ); // phpcs:ignore
		if ( ! wp_verify_nonce( sanitize_key( (string) $nonce ), 'gh_coord_' . $action ) ) {
			self::done( array( 'gh_msg' => 'expired' ) );
		}
		$in = wp_unslash( $_POST ); // phpcs:ignore
		if ( 0 === strpos( $action, 'd_' ) ) {
			self::district_action( $action, $in );
			return;
		}
		$e = self::$event;
		if ( ! $e || ! GH_Events::can_manage( $e ) || (int) ( $in['event'] ?? 0 ) !== $e['id'] ) {
			self::done( array( 'gh_msg' => 'noaccess' ) );
		}
		$id   = absint( $in['id'] ?? 0 );
		$back = isset( $in['gh_back'] ) ? esc_url_raw( $in['gh_back'] ) : '';

		switch ( $action ) {
			case 'save':
				$res = GH_Data::update_from_form( $e, $id, $in );
				if ( true === $res ) {
					self::done( array( 'gh_msg' => 'saved', 'gh_id' => $id ), $back );
				}
				self::$form_errors = $res;
				self::$form_old    = $in;
				return;

			case 'deactivate':
			case 'reactivate':
				if ( self::mine( $id ) ) {
					GH_Data::set_status( $id, 'deactivate' === $action ? 'inactive' : 'active' );
				}
				self::done( array( 'gh_msg' => 'deactivate' === $action ? 'deactivated' : 'reactivated', 'gh_id' => $id ), $back );
				break;

			case 'send':
				$r = self::mine( $id );
				if ( ! GH_Data::contact_ready( $e ) ) {
					self::done( array( 'gh_msg' => 'nocontact' ), $back );
				}
				if ( ! $r || 'active' !== $r['status'] || ! $r['confirmed'] || ! $r['slots_a'] ) {
					self::done( array( 'gh_msg' => 'notready', 'gh_id' => $id ), $back );
				}
				if ( GH_Mailer::send_confirmation( $e, $r ) ) {
					GH_Data::mark_sent( $r );
					self::done( array( 'gh_msg' => 'sent', 'gh_id' => $id ), $back );
				}
				self::done( array( 'gh_msg' => 'sendfail', 'gh_id' => $id ), $back );
				break;

			case 'send_all':
				if ( ! GH_Data::contact_ready( $e ) ) {
					self::done( array( 'gh_msg' => 'nocontact' ) );
				}
				if ( function_exists( 'set_time_limit' ) ) {
					@set_time_limit( 300 ); // phpcs:ignore
				}
				$todo = GH_Data::query( $e, array( 'confirm' => 'to_send' ) );
				$sent = 0;
				$fail = 0;
				foreach ( array_slice( $todo, 0, self::BATCH ) as $r ) {
					if ( GH_Mailer::send_confirmation( $e, $r ) ) {
						GH_Data::mark_sent( $r );
						$sent++;
					} else {
						$fail++;
					}
				}
				self::done( array( 'gh_msg' => 'sent_all', 'gh_n' => $sent, 'gh_f' => $fail, 'gh_left' => max( 0, count( $todo ) - $sent - $fail ) ) );
				break;

			case 'roster_link':
				GH_Events::save_settings( $e['id'], array( 'roster_confirmed_only' => empty( $in['confirmed_only'] ) ? 0 : 1 ) );
				self::done( array( 'gh_msg' => 'publink', 'view' => 'schedule' ) );
				break;

			case 'roster_new':
				GH_Events::new_roster_key( $e['id'] );
				self::done( array( 'gh_msg' => 'publinknew', 'view' => 'schedule' ) );
				break;

			case 'open':
				GH_Events::save_settings( $e['id'], array( 'open' => empty( $in['open'] ) ? 0 : 1 ) );
				self::done( array( 'gh_msg' => empty( $in['open'] ) ? 'paused' : 'opened', 'view' => 'event' ) );
				break;

			case 'event_save':
				list( $d, $err ) = GH_Events::read_form( $in, false );
				$social          = null;
				$up              = GH_Request::upload( 'social_file' );
				if ( is_wp_error( $up ) ) {
					$err['social'] = $up->get_error_message();
				} elseif ( $up ) {
					$social = $up;
				} elseif ( ! empty( $in['social_remove'] ) ) {
					$social = 0;
				}
				if ( $err ) {
					self::$form_errors = $err;
					self::$form_old    = $in;
					return;
				}
				GH_Events::update_details( $e['id'], $d, $social );
				$notes = GH_Events::save_shifts( GH_Events::get( $e['id'] ), $in );
				if ( $notes ) {
					set_transient( 'gh_notes_' . get_current_user_id(), $notes, 300 );
				}
				self::done( array( 'gh_msg' => $notes ? 'eventnotes' : 'eventsaved', 'view' => 'event' ) );
				break;

			case 'thanks_save':
			case 'thanks_test':
			case 'thanks_send':
				// Every button on this tab saves who helped as well as the draft.
				GH_Data::save_attendance( $e, isset( $in['attended'] ) && is_array( $in['attended'] ) ? $in['attended'] : array() );
				$draft = array(
					'subject' => mb_substr( trim( sanitize_text_field( (string) ( $in['subject'] ?? '' ) ) ), 0, 200 ),
					'body'    => mb_substr( trim( sanitize_textarea_field( (string) ( $in['body'] ?? '' ) ) ), 0, 6000 ),
				);
				if ( '' === $draft['subject'] || '' === $draft['body'] ) {
					self::done( array( 'gh_msg' => 'thanksempty', 'view' => 'thanks' ) );
				}
				GH_Events::save_settings( $e['id'], array( 'thanks' => $draft ) );
				$e = GH_Events::get( $e['id'] );
				if ( 'thanks_save' === $action ) {
					self::done( array( 'gh_msg' => 'thankssaved', 'view' => 'thanks' ) );
				}
				// Don't send while the draft still has text in square brackets to replace, like "[Add how the event went here …]".
				if ( preg_match( '/\[[^\]]{3,}\]/', $draft['subject'] . ' ' . $draft['body'] ) ) {
					self::done( array( 'gh_msg' => 'thanksbrackets', 'view' => 'thanks' ) );
				}
				// Badges are only earned once the whole event is over.
				if ( 'thanks_send' === $action && ! $e['over'] ) {
					self::done( array( 'gh_msg' => 'thanksearly', 'view' => 'thanks' ) );
				}
				$list = GH_Data::thank_list( $e, 'thanks_send' === $action );
				if ( ! $list && 'thanks_test' === $action ) {
					$list = GH_Data::attendance_list( $e ); // Nobody marked yet: use the first volunteer as the example.
				}
				if ( ! $list ) {
					self::done( array( 'gh_msg' => 'thanksnone', 'view' => 'thanks' ) );
				}
				if ( 'thanks_test' === $action ) {
					$me = wp_get_current_user();
					$ok = GH_Mailer::send_thanks( $e, $list[0], $me->user_email );
					self::done( array( 'gh_msg' => $ok ? 'thankstest' : 'sendfail', 'view' => 'thanks' ) );
				}
				if ( function_exists( 'set_time_limit' ) ) {
					@set_time_limit( 300 ); // phpcs:ignore
				}
				$sent = 0;
				$fail = 0;
				foreach ( array_slice( $list, 0, self::BATCH ) as $r ) {
					if ( GH_Mailer::send_thanks( $e, $r ) ) {
						GH_Data::mark_thanked( $r );
						$sent++;
					} else {
						$fail++;
					}
				}
				self::done( array( 'gh_msg' => 'thanked', 'gh_n' => $sent, 'gh_f' => $fail, 'gh_left' => max( 0, count( $list ) - $sent - $fail ), 'view' => 'thanks' ) );
				break;

			case 'appeal_send':
				if ( 'live' !== $e['status'] || ! $e['open'] ) {
					self::done( array( 'gh_msg' => 'appealclosed', 'view' => 'promote' ) );
				}
				if ( function_exists( 'set_time_limit' ) ) {
					@set_time_limit( 300 ); // phpcs:ignore
				}
				$sent = 0;
				$fail = 0;
				foreach ( GH_Data::appeal_candidates( $e, self::BATCH ) as $p ) {
					if ( GH_Mailer::send_appeal( $e, $p ) ) {
						GH_Data::mark_appealed( $e, $p['id'] );
						$sent++;
					} else {
						$fail++;
					}
				}
				self::done( array( 'gh_msg' => 'appealed', 'gh_n' => $sent, 'gh_f' => $fail, 'gh_left' => count( GH_Data::appeal_candidates( $e ) ), 'view' => 'promote' ) );
				break;
		}
	}

	/** A sign-up of the current event, or null. */
	private static function mine( $signup_id ) {
		$r = GH_Data::get( $signup_id );
		return $r && self::$event && $r['event_id'] === self::$event['id'] ? $r : null;
	}

	/** District admin actions. */
	private static function district_action( $action, array $in ) {
		if ( ! GH_Events::is_district() ) {
			self::done( array( 'gh_msg' => 'noaccess' ) );
		}
		$id = absint( $in['id'] ?? 0 );
		switch ( $action ) {
			case 'd_approve':
				$res = GH_Events::approve( $id, (string) ( $in['club_slug'] ?? '' ) );
				if ( true === $res ) {
					self::done( array( 'gh_msg' => 'approved', 'view' => 'district', 'event' => $id ) );
				}
				set_transient( 'gh_notes_' . get_current_user_id(), array( $res ), 300 );
				self::done( array( 'gh_msg' => 'approvefail', 'view' => 'district', 'review' => $id ) );
				break;

			case 'd_reject':
				GH_Events::reject( $id, mb_substr( sanitize_textarea_field( (string) ( $in['reason'] ?? '' ) ), 0, 2000 ) );
				self::done( array( 'gh_msg' => 'rejected', 'view' => 'district' ) );
				break;

			case 'd_close':
			case 'd_reopen':
				global $wpdb;
				$wpdb->update( GH_Install::t( 'events' ), array( 'status' => 'd_close' === $action ? 'closed' : 'live' ), array( 'id' => $id ) );
				GH_Events::forget( $id );
				self::done( array( 'gh_msg' => 'd_close' === $action ? 'closed' : 'reopened', 'view' => 'district' ) );
				break;

			case 'd_partner_save':
			case 'd_partner_show':
			case 'd_partner_hide':
			case 'd_partner_delete':
				$res = GH_Partners::admin_action( $action, $id, $in );
				if ( $res ) {
					self::done( $res + array( 'view' => 'district' ) );
				}
				break; // Errors: show the form again.

			case 'd_coordinator':
				$email = sanitize_email( (string) ( $in['email'] ?? '' ) );
				$club  = GH_Events::club( absint( $in['club'] ?? 0 ) );
				if ( ! is_email( $email ) || ! $club ) {
					self::done( array( 'gh_msg' => 'coordfail', 'view' => 'district' ) );
				}
				$res = GH_Events::ensure_coordinator( $email, sanitize_text_field( (string) ( $in['name'] ?? '' ) ), $club['id'] );
				if ( $res[0] ) {
					GH_Mailer::coordinator_added( $club, $res );
				}
				self::done( array( 'gh_msg' => $res[0] ? 'coordadded' : 'coordfail', 'view' => 'district' ) );
				break;

			case 'd_ask':
				if ( function_exists( 'set_time_limit' ) ) {
					@set_time_limit( 300 ); // phpcs:ignore
				}
				$sent = 0;
				$fail = 0;
				foreach ( GH_Data::not_asked( self::BATCH ) as $p ) {
					if ( GH_Mailer::ask_consent( $p ) ) {
						GH_Data::set_pref( $p['id'], 'asked' );
						$sent++;
					} else {
						$fail++;
					}
				}
				self::done( array( 'gh_msg' => 'asked', 'gh_n' => $sent, 'gh_f' => $fail, 'gh_left' => count( GH_Data::not_asked() ), 'view' => 'district' ) );
				break;

			case 'd_delete_person':
				if ( 'DELETE' !== trim( (string) ( $in['confirm'] ?? '' ) ) ) {
					self::done( array( 'gh_msg' => 'deletetype', 'view' => 'district', 'ps' => (string) ( $in['ps'] ?? '' ) ) );
				}
				GH_Data::delete_person( $id );
				self::done( array( 'gh_msg' => 'persondeleted', 'view' => 'district' ) );
				break;
		}
	}

	/** Redirect back with a message (post/redirect/get, so a refresh never repeats an action). */
	private static function done( array $args, $back = '' ) {
		$base = ( $back && 0 === strpos( $back, home_url() ) ) ? remove_query_arg( array( 'gh_msg', 'gh_id', 'gh_n', 'gh_f', 'gh_left' ), $back ) : self::url();
		wp_safe_redirect( add_query_arg( $args, $base ) );
		exit;
	}

	/** Coordinators who log in on the normal WordPress login page are sent to the coordinator area. */
	public static function login_redirect( $redirect_to, $requested, $user ) {
		return ( $user instanceof WP_User && self::is_coordinator_only( $user ) ) ? add_query_arg( 'gh', 'coordinators', home_url( '/' ) ) : $redirect_to;
	}

	/** Coordinators never see wp-admin (downloads through admin-post.php still work). */
	public static function keep_out_of_admin() {
		if ( wp_doing_ajax() || ( defined( 'DOING_CRON' ) && DOING_CRON ) ) {
			return;
		}
		$script = isset( $_SERVER['SCRIPT_NAME'] ) ? basename( (string) $_SERVER['SCRIPT_NAME'] ) : ''; // phpcs:ignore
		if ( in_array( $script, array( 'admin-post.php', 'async-upload.php' ), true ) ) {
			return;
		}
		if ( self::is_coordinator_only() ) {
			wp_safe_redirect( add_query_arg( 'gh', 'coordinators', home_url( '/' ) ) );
			exit;
		}
	}

	public static function admin_bar( $show ) {
		return ( self::$active || GH_Router::active() || ( ! is_admin() && GH_Router::is_ours() ) || self::is_coordinator_only() ) ? false : $show;
	}
}
