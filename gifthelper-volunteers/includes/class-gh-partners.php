<?php
/**
 * Thank-you partners: companies that want to help encourage volunteering.
 *
 *   /partners          what the programme is, the partners and the rules of their offers
 *   /become-a-partner  form to register interest, with or without an offer in mind
 *
 * Nothing shows on the partners page until a District admin has checked it (District tab → Partners).
 * Handing out voucher codes is not part of this version.
 */

defined( 'ABSPATH' ) || exit;

class GH_Partners {

	/** @var array */
	public static $errors = array();
	/** @var array */
	public static $old = array();
	/** @var bool */
	public static $done = false;

	public static function url( $form = false ) {
		return home_url( $form ? '/become-a-partner' : '/partners' );
	}

	public static function areas() {
		return array(
			'national' => 'Anywhere in South Africa',
			'province' => 'Certain provinces or towns',
			'event'    => 'One event only',
		);
	}

	public static function code_answers() {
		return array(
			'yes'    => 'Yes',
			'no'     => 'No',
			'unsure' => 'Not sure yet',
		);
	}

	public static function statuses() {
		return array(
			'pending' => 'New',
			'live'    => 'On the partners page',
			'hidden'  => 'Hidden',
		);
	}

	/* ------------------------------------------------------------------ */
	/* Reading                                                             */
	/* ------------------------------------------------------------------ */

	private static function decorate( array $r ) {
		$r['id']          = (int) $r['id'];
		$r['logo_id']     = (int) $r['logo_id'];
		$r['badge_level'] = (int) $r['badge_level'];
		$r['quantity']    = (int) $r['quantity'];
		$r['logo']        = $r['logo_id'] ? (string) wp_get_attachment_image_url( $r['logo_id'], 'medium' ) : '';
		$today            = GH_Config::now()->format( 'Y-m-d' );
		$r['ended']       = $r['ends_on'] && $r['ends_on'] < $today;
		// An offer is shown once it has a title and a badge, until its last day.
		$r['has_offer']   = '' !== $r['offer_title'] && $r['badge_level'] && ! $r['ended'];
		return $r;
	}

	public static function get( $id ) {
		global $wpdb;
		$r = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . GH_Install::t( 'partners' ) . ' WHERE id = %d', (int) $id ), ARRAY_A ); // phpcs:ignore
		return $r ? self::decorate( $r ) : null;
	}

	/** @param string $status pending | live | hidden | '' for all (new ones first). */
	public static function all( $status = '' ) {
		global $wpdb;
		$rows = (array) $wpdb->get_results( 'SELECT * FROM ' . GH_Install::t( 'partners' ) . " ORDER BY status = 'pending' DESC, company ASC", ARRAY_A ); // phpcs:ignore
		$rows = array_map( array( __CLASS__, 'decorate' ), $rows );
		return array_values( array_filter( $rows, function ( $r ) use ( $status ) {
			return '' === $status || $r['status'] === $status;
		} ) );
	}

	/** The rules of an offer, one short line each. */
	public static function rules( array $r ) {
		$out   = array();
		$out[] = 'For volunteers who reach ' . GH_Badges::name( $r['badge_level'] ) . ' (' . $r['badge_level'] . ' event' . ( 1 === $r['badge_level'] ? '' : 's' ) . ')';
		if ( $r['quantity'] ) {
			$out[] = 'The first ' . $r['quantity'] . ' volunteer' . ( 1 === $r['quantity'] ? '' : 's' ) . ' to qualify';
		}
		if ( $r['starts_on'] && $r['ends_on'] ) {
			$out[] = 'Valid ' . GH_Config::range_label( $r['starts_on'], $r['ends_on'] );
		} elseif ( $r['ends_on'] ) {
			$out[] = 'Valid until ' . GH_Config::range_label( $r['ends_on'], $r['ends_on'] );
		} elseif ( $r['starts_on'] ) {
			$out[] = 'Valid from ' . GH_Config::range_label( $r['starts_on'], $r['starts_on'] );
		}
		$areas = self::areas();
		$out[] = 'national' === $r['area_type'] || '' === $r['area_text'] ? $areas[ isset( $areas[ $r['area_type'] ] ) ? $r['area_type'] : 'national' ] : ( 'event' === $r['area_type'] ? 'Only for ' : 'Only in ' ) . $r['area_text'];
		if ( '' !== $r['provider'] ) {
			$out[] = 'Provided by ' . $r['provider'];
		}
		foreach ( preg_split( '/\r?\n/', (string) $r['limits'] ) as $l ) {
			if ( '' !== trim( $l ) ) {
				$out[] = trim( $l );
			}
		}
		return $out;
	}

	/* ------------------------------------------------------------------ */
	/* Checking form input                                                 */
	/* ------------------------------------------------------------------ */

	private static function text( array $in, $key, $max, $lines = false ) {
		$v = isset( $in[ $key ] ) && is_scalar( $in[ $key ] ) ? (string) $in[ $key ] : '';
		return mb_substr( trim( $lines ? sanitize_textarea_field( $v ) : sanitize_text_field( $v ) ), 0, $max );
	}

	private static function day( array $in, $key, array &$err ) {
		$v = self::text( $in, $key, 10 );
		if ( '' === $v ) {
			return null;
		}
		$d = DateTimeImmutable::createFromFormat( '!Y-m-d', $v );
		if ( ! $d || $d->format( 'Y-m-d' ) !== $v ) {
			$err[ $key ] = 'Please choose a date.';
			return null;
		}
		return $v;
	}

	/**
	 * Company, contact and offer fields.
	 *
	 * @param bool $offer The offer must be complete enough to consider.
	 * @return array [ data, errors ]
	 */
	public static function read( array $in, $offer ) {
		$err = array();
		$d   = array(
			'company'       => self::text( $in, 'company', 150 ),
			'website'       => self::text( $in, 'website', 200 ),
			'contact_name'  => self::text( $in, 'contact_name', 100 ),
			'position'      => self::text( $in, 'position', 100 ),
			'contact_email' => strtolower( sanitize_email( self::text( $in, 'contact_email', 190 ) ) ),
			'contact_phone' => self::text( $in, 'contact_phone', 40 ),
			'message'       => self::text( $in, 'message', 2000, true ),
			'offer_title'   => self::text( $in, 'offer_title', 150 ),
			'offer_details' => self::text( $in, 'offer_details', 1000, true ),
			'badge_level'   => max( 0, min( GH_Badges::TOP, (int) self::text( $in, 'badge_level', 2 ) ) ),
			'quantity'      => max( 0, min( 1000000, (int) self::text( $in, 'quantity', 7 ) ) ),
			'area_type'     => self::text( $in, 'area_type', 10 ),
			'area_text'     => self::text( $in, 'area_text', 200 ),
			'provider'      => self::text( $in, 'provider', 150 ),
			'limits'        => self::text( $in, 'limits', 1000, true ),
			'own_codes'     => self::text( $in, 'own_codes', 10 ),
		);
		$d['starts_on'] = self::day( $in, 'starts_on', $err );
		$d['ends_on']   = self::day( $in, 'ends_on', $err );
		$d['area_type'] = array_key_exists( $d['area_type'], self::areas() ) ? $d['area_type'] : 'national';
		$d['own_codes'] = array_key_exists( $d['own_codes'], self::code_answers() ) ? $d['own_codes'] : '';

		if ( '' !== $d['website'] ) {
			$url          = preg_match( '#^https?://#i', $d['website'] ) ? $d['website'] : 'https://' . $d['website'];
			$d['website'] = (string) esc_url_raw( $url, array( 'http', 'https' ) );
			if ( ! $d['website'] || false === strpos( (string) wp_parse_url( $d['website'], PHP_URL_HOST ), '.' ) ) {
				$err['website'] = 'Please check the web address, for example www.example.co.za.';
			}
		}
		if ( mb_strlen( $d['company'] ) < 2 ) {
			$err['company'] = 'Please give the company\'s name.';
		}
		if ( mb_strlen( $d['contact_name'] ) < 2 ) {
			$err['contact_name'] = 'Please give your name.';
		}
		if ( ! is_email( $d['contact_email'] ) ) {
			$err['contact_email'] = 'Please give a valid email address.';
		}
		if ( '' !== $d['contact_phone'] && ! GH_Config::valid_phone( $d['contact_phone'] ) ) {
			$err['contact_phone'] = 'Please check the phone number.';
		}
		if ( $d['starts_on'] && $d['ends_on'] && $d['ends_on'] < $d['starts_on'] ) {
			$err['ends_on'] = 'The last day must be on or after the first day.';
		}
		if ( $offer ) {
			if ( '' === $d['offer_title'] ) {
				$err['offer_title'] = 'Please say what the offer is, for example "Free coffee".';
			}
			if ( 'national' !== $d['area_type'] && '' === $d['area_text'] ) {
				$err['area_text'] = 'event' === $d['area_type'] ? 'Please name the event.' : 'Please say which provinces or towns.';
			}
		}
		return array( $d, $err );
	}

	/* ------------------------------------------------------------------ */
	/* The public form                                                     */
	/* ------------------------------------------------------------------ */

	public static function handle_post() {
		$in = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification -- see GH_Form: honeypot, signed time and rate limit instead.
		if ( ! empty( $in['gh_website'] ) ) {
			self::$done = true;
			return;
		}
		$offer            = isset( $in['stage'] ) && 'offer' === $in['stage'];
		list( $d, $err )  = self::read( $in, $offer );
		$ts               = isset( $in['gh_ts'] ) ? (int) $in['gh_ts'] : 0;
		$ip_key           = 'gh_pt_' . md5( isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '' ); // phpcs:ignore
		$tries            = (int) get_transient( $ip_key );
		set_transient( $ip_key, $tries + 1, HOUR_IN_SECONDS );
		if ( ! hash_equals( wp_hash( 'gh-partner-' . $ts ), isset( $in['gh_sig'] ) && is_string( $in['gh_sig'] ) ? $in['gh_sig'] : '' ) ) {
			$err['form'] = 'Sorry, something went wrong. Please check the form and press the button again.';
		}
		if ( $tries >= 15 ) {
			$err['form'] = 'Too many attempts from your connection. Please try again in an hour.';
		}
		if ( empty( $in['authorised'] ) ) {
			$err['authorised'] = 'Please tick this box so that we may contact you.';
		}
		$logo_id = GH_Request::kept( $in, 'plogo' );
		if ( $tries < 15 ) {
			$up = GH_Request::upload( 'logo_file' );
			if ( is_wp_error( $up ) ) {
				$err['logo'] = $up->get_error_message();
			} elseif ( $up ) {
				$logo_id = $up;
			}
		}
		if ( $err ) {
			self::$errors = $err;
			self::$old    = array_merge( $in, array( 'logo_id' => $logo_id ) );
			return;
		}
		if ( ! $offer ) { // Only interest: ignore anything typed in the hidden offer part.
			$d = array_merge( $d, array( 'offer_title' => '', 'offer_details' => '', 'badge_level' => 0, 'quantity' => 0, 'area_type' => 'national', 'area_text' => '', 'provider' => '', 'limits' => '', 'own_codes' => '', 'starts_on' => null, 'ends_on' => null ) );
		}
		global $wpdb;
		$ok = $wpdb->insert( GH_Install::t( 'partners' ), $d + array( 'logo_id' => (int) $logo_id, 'status' => 'pending', 'created_at' => current_time( 'mysql' ) ) );
		if ( ! $ok ) {
			self::$errors = array( 'form' => 'Sorry, the form could not be saved. Please try again in a few minutes.' );
			self::$old    = array_merge( $in, array( 'logo_id' => $logo_id ) );
			return;
		}
		$p = self::get( (int) $wpdb->insert_id );
		GH_Mailer::partner_interest( $p );
		GH_Mailer::partner_received( $p );
		self::$done = true;
	}

	/* ------------------------------------------------------------------ */
	/* District admin                                                      */
	/* ------------------------------------------------------------------ */

	/**
	 * @param string $action d_partner_save | d_partner_show | d_partner_hide | d_partner_delete
	 * @return array Message arguments for the redirect. Empty when the form must be shown again with errors.
	 */
	public static function admin_action( $action, $id, array $in ) {
		global $wpdb;
		$t = GH_Install::t( 'partners' );
		$p = self::get( $id );
		if ( ! $p ) {
			return array( 'gh_msg' => 'partnergone' );
		}
		if ( 'd_partner_delete' === $action ) {
			if ( $p['logo_id'] ) {
				wp_delete_attachment( $p['logo_id'], true );
			}
			$wpdb->delete( $t, array( 'id' => $p['id'] ) );
			return array( 'gh_msg' => 'partnerdeleted' );
		}
		if ( 'd_partner_hide' === $action ) {
			$wpdb->update( $t, array( 'status' => 'hidden' ), array( 'id' => $p['id'] ) );
			return array( 'gh_msg' => 'partnerhidden', 'partner' => $p['id'] );
		}
		// A company already on the page can only be changed with the "agreed in writing" tick.
		$show            = 'd_partner_show' === $action || 'live' === $p['status'];
		list( $d, $err ) = self::read( $in, '' !== self::text( $in, 'offer_title', 150 ) );
		if ( '' !== $d['offer_title'] && ! $d['badge_level'] && $show ) {
			$err['badge_level'] = 'Choose the badge that earns this offer before showing it.';
		}
		if ( $show && empty( $in['agreed'] ) ) {
			$err['agreed'] = 'Tick this box first: a company is only named once it has agreed in writing.';
		}
		if ( $err ) {
			self::$errors = $err;
			self::$old    = $in;
			return array();
		}
		$d['admin_note'] = self::text( $in, 'admin_note', 2000, true );
		if ( $show ) {
			$d['status']      = 'live';
			$d['approved_at'] = current_time( 'mysql' );
		}
		$wpdb->update( $t, $d, array( 'id' => $p['id'] ) );
		return array( 'gh_msg' => $show ? 'partnershown' : 'partnersaved', 'partner' => $p['id'] );
	}

	/** Value for a form field: what was just typed, else the saved record, else the default. */
	public static function val( $key, $saved = array(), $default = '' ) {
		if ( self::$old ) {
			return isset( self::$old[ $key ] ) && is_scalar( self::$old[ $key ] ) ? (string) self::$old[ $key ] : '';
		}
		return isset( $saved[ $key ] ) && null !== $saved[ $key ] ? (string) $saved[ $key ] : $default;
	}

	public static function error( $key ) {
		return empty( self::$errors[ $key ] ) ? '' : '<p class="gh-error">' . esc_html( self::$errors[ $key ] ) . '</p>';
	}
}
