<?php
/**
 * "Request a volunteer page" form for Rotary clubs (/new-event). Requests wait for District approval.
 */

defined( 'ABSPATH' ) || exit;

class GH_Request {

	const MAX_UPLOAD = 5242880; // 5 MB.

	/** @var array */
	public static $errors = array();
	/** @var array */
	public static $old = array();
	/** @var int Event id after a successful request. */
	public static $done = 0;

	public static function val( $key, $default = '' ) {
		return isset( self::$old[ $key ] ) && ! is_array( self::$old[ $key ] ) ? (string) self::$old[ $key ] : $default;
	}

	/** Club ids the logged-in coordinator can request for (all clubs for district admins). */
	public static function my_clubs() {
		if ( ! is_user_logged_in() ) {
			return array();
		}
		if ( GH_Events::is_district() ) {
			return array_column( GH_Events::clubs(), 'id' );
		}
		return GH_Events::user_clubs();
	}

	public static function handle_post() {
		$in = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification -- see GH_Form: honeypot, signed time and rate limit instead.
		if ( ! empty( $in['gh_website'] ) ) {
			self::$done = -1;
			return;
		}
		$ts  = isset( $in['gh_ts'] ) ? (int) $in['gh_ts'] : 0;
		$sig = isset( $in['gh_sig'] ) ? (string) $in['gh_sig'] : '';
		$err = array();
		if ( ! hash_equals( wp_hash( 'gh-request-' . $ts ), $sig ) ) {
			$err['form'] = 'Sorry, something went wrong. Please check the form and press the button again.';
		}
		$ip_key = 'gh_rq_' . md5( isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '' ); // phpcs:ignore
		$tries  = (int) get_transient( $ip_key );
		if ( $tries >= 15 ) {
			$err['form'] = 'Too many attempts from your connection. Please try again in an hour.';
		}
		set_transient( $ip_key, $tries + 1, HOUR_IN_SECONDS );

		list( $d, $form_err ) = GH_Events::read_form( $in, true );
		$err                  = array_merge( $err, $form_err );

		// Club: one the person coordinates, one already on the site, or a new one.
		$club_id   = isset( $in['club_id'] ) ? (int) $in['club_id'] : 0;
		$club_name = isset( $in['club_name'] ) ? mb_substr( trim( sanitize_text_field( (string) $in['club_name'] ) ), 0, 150 ) : '';
		if ( $club_id && ! GH_Events::club( $club_id ) ) {
			$club_id = 0;
		}
		if ( ! $club_id ) {
			if ( mb_strlen( $club_name ) < 5 ) {
				$err['club_name'] = 'Please give your club\'s full name, for example Rotary Club of Hillcrest.';
			} elseif ( ! preg_match( '/rotary|rotaract|interact/i', $club_name ) ) {
				$err['club_name'] = 'This site is for Rotary, Rotaract and Interact clubs. Please give your club\'s full name, for example Rotary Club of Hillcrest.';
			}
		}

		// Pictures: kept from an earlier try (signed), or uploaded now.
		$logo_id   = self::kept( $in, 'logo' );
		$social_id = self::kept( $in, 'social' );
		$up        = self::upload( 'logo_file' );
		if ( is_wp_error( $up ) ) {
			$err['logo'] = $up->get_error_message();
		} elseif ( $up ) {
			$logo_id = $up;
		}
		$up = self::upload( 'social_file' );
		if ( is_wp_error( $up ) ) {
			$err['social'] = $up->get_error_message();
		} elseif ( $up ) {
			$social_id = $up;
		}
		if ( ! $club_id && ! $logo_id && empty( $err['logo'] ) ) {
			$err['logo'] = 'Please upload your club\'s logo.';
		}
		if ( empty( $in['authorised'] ) ) {
			$err['authorised'] = 'Please confirm that your club has agreed to this request.';
		}

		$request = array(
			'club_name' => $club_id ? GH_Events::club( $club_id )['name'] : $club_name,
			'logo_id'   => (int) $logo_id,
			'position'  => isset( $in['position'] ) ? mb_substr( trim( sanitize_text_field( (string) $in['position'] ) ), 0, 100 ) : '',
			'note'      => isset( $in['note'] ) ? mb_substr( trim( sanitize_textarea_field( (string) $in['note'] ) ), 0, 1000 ) : '',
		);

		if ( $err ) {
			self::$errors = $err;
			self::$old    = array_merge( $in, array( 'logo_id' => $logo_id, 'social_id' => $social_id ) );
			return;
		}
		$event_id = GH_Events::create_request( $d, $club_id, $request, $social_id );
		if ( ! $event_id ) {
			self::$errors = array( 'form' => 'Sorry, the request could not be saved. Please try again in a few minutes.' );
			self::$old    = array_merge( $in, array( 'logo_id' => $logo_id, 'social_id' => $social_id ) );
			return;
		}
		$e = GH_Events::get( $event_id );
		GH_Mailer::event_requested( $e );
		GH_Mailer::request_received( $e );
		self::$done = $event_id;
	}

	/** Signed hidden field so a picture uploaded on a first try is kept when the form is shown again. */
	public static function keep_field( $name, $id ) {
		if ( ! $id ) {
			return '';
		}
		return '<input type="hidden" name="keep_' . esc_attr( $name ) . '" value="' . (int) $id . '.' . esc_attr( substr( wp_hash( 'gh-keep-' . $name . '-' . (int) $id ), 0, 16 ) ) . '">';
	}

	private static function kept( array $in, $name ) {
		$v = isset( $in[ 'keep_' . $name ] ) ? (string) $in[ 'keep_' . $name ] : '';
		if ( ! preg_match( '/^(\d+)\.([a-z0-9]{16})$/', $v, $m ) ) {
			return 0;
		}
		return hash_equals( substr( wp_hash( 'gh-keep-' . $name . '-' . $m[1] ), 0, 16 ), $m[2] ) ? (int) $m[1] : 0;
	}

	/**
	 * Saves an uploaded picture to the media library.
	 *
	 * @return int|WP_Error|false Attachment id, an error, or false when no file was chosen.
	 */
	public static function upload( $field ) {
		if ( empty( $_FILES[ $field ] ) || empty( $_FILES[ $field ]['name'] ) ) { // phpcs:ignore
			return false;
		}
		$f = $_FILES[ $field ]; // phpcs:ignore
		if ( ! empty( $f['error'] ) ) {
			return new WP_Error( 'upload', UPLOAD_ERR_INI_SIZE === (int) $f['error'] || UPLOAD_ERR_FORM_SIZE === (int) $f['error'] ? 'That picture is too big. Please use one under 5 MB.' : 'The picture could not be uploaded. Please try again.' );
		}
		if ( (int) $f['size'] > self::MAX_UPLOAD ) {
			return new WP_Error( 'upload', 'That picture is too big. Please use one under 5 MB.' );
		}
		$info = @getimagesize( $f['tmp_name'] ); // phpcs:ignore
		if ( ! $info || ! in_array( $info[2], array( IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP ), true ) ) {
			return new WP_Error( 'upload', 'Please upload a JPG, PNG or WebP picture.' );
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		$allow = function ( $mimes ) {
			return array( 'jpg|jpeg|jpe' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp' );
		};
		add_filter( 'upload_mimes', $allow, 999 );
		$id = media_handle_upload( $field, 0, array(), array( 'test_form' => false ) );
		remove_filter( 'upload_mimes', $allow, 999 );
		if ( is_wp_error( $id ) ) {
			return new WP_Error( 'upload', 'The picture could not be saved: ' . $id->get_error_message() );
		}
		return (int) $id;
	}
}
