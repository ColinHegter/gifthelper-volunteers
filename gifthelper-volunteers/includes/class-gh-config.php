<?php
/**
 * Site-wide settings, dropdown options, optional sign-up fields and text helpers.
 * Event-specific details (dates, shifts, roles, contact) live in the events tables: see GH_Events.
 */

defined( 'ABSPATH' ) || exit;

class GH_Config {

	/** Club coordinators: manage their own club's events. */
	const CAP = 'gh_manage_volunteers';
	/** District administrators: approve events, see every club, delete personal data on request. */
	const DISTRICT_CAP = 'gh_district_admin';
	const TZ = 'Africa/Johannesburg';

	public static function tz() {
		return new DateTimeZone( self::TZ );
	}

	public static function now() {
		return new DateTimeImmutable( 'now', self::tz() );
	}

	/** True once $ymd $hm (South African time) has passed. */
	public static function is_past_time( $ymd, $hm ) {
		$t = DateTimeImmutable::createFromFormat( '!Y-m-d H:i', $ymd . ' ' . $hm, self::tz() );
		return $t ? self::now() >= $t : false;
	}

	/**
	 * Proper case for names, however they were typed: "JOHN" => "John", "mary-anne o'brien" => "Mary-Anne O'Brien".
	 * "Mc" names get their second capital, "DeVilliers" or "MacDonald" keep it if typed that way, and "JP" stays "JP".
	 */
	public static function proper_name( $name ) {
		$name = trim( (string) $name );
		if ( ! function_exists( 'mb_strtolower' ) ) {
			return ucwords( strtolower( $name ), " -'." );
		}
		$out = preg_replace_callback(
			'/[\p{L}\p{M}]+/u',
			function ( $m ) {
				$w = $m[0];
				if ( preg_match( '/^[B-DF-HJ-NP-TV-XZ]{2,3}$/', $w ) || preg_match( '/^(Mac|De|Du|Le|La|Van|Von|Fitz)\p{Lu}\p{Ll}+$/u', $w ) ) {
					return $w;
				}
				$w = mb_strtoupper( mb_substr( $w, 0, 1, 'UTF-8' ), 'UTF-8' ) . mb_strtolower( mb_substr( $w, 1, null, 'UTF-8' ), 'UTF-8' );
				return preg_match( '/^Mc\p{Ll}{2,}$/u', $w ) ? 'Mc' . mb_strtoupper( mb_substr( $w, 2, 1, 'UTF-8' ), 'UTF-8' ) . mb_substr( $w, 3, null, 'UTF-8' ) : $w;
			},
			$name
		);
		return null === $out ? $name : $out;
	}

	/** Surnames: proper case, with prefixes in small letters when another word follows: "VAN DER MERWE" => "van der Merwe". */
	public static function proper_surname( $name ) {
		$name = self::proper_name( $name );
		$out  = preg_replace_callback(
			'/(?<![\p{L}\p{M}\'’.])(?:van|von|der|den|de|du|het|ten|ter|te|le|la|da|das|do|dos|di|del|della)(?=\s+[\p{L}\'’])/iu',
			function ( $m ) {
				return strtolower( $m[0] );
			},
			$name
		);
		return null === $out ? $name : $out;
	}

	/** Short label ("Wed 16 Dec") or long label ("Wednesday 16 December 2026"). */
	public static function date_label( $ymd, $long = false ) {
		$d = DateTimeImmutable::createFromFormat( '!Y-m-d', (string) $ymd );
		if ( ! $d ) {
			return (string) $ymd;
		}
		return $long ? $d->format( 'l j F Y' ) : $d->format( 'D j M' );
	}

	/** "16–24 December 2026", "30 December 2026 – 2 January 2027" or "Sunday 14 June 2026". */
	public static function range_label( $first, $last ) {
		$a = DateTimeImmutable::createFromFormat( '!Y-m-d', (string) $first );
		$b = DateTimeImmutable::createFromFormat( '!Y-m-d', (string) $last );
		if ( ! $a || ! $b ) {
			return '';
		}
		if ( $first === $last ) {
			return $a->format( 'l j F Y' );
		}
		if ( $a->format( 'Y-m' ) === $b->format( 'Y-m' ) ) {
			return $a->format( 'j' ) . '–' . $b->format( 'j F Y' );
		}
		if ( $a->format( 'Y' ) === $b->format( 'Y' ) ) {
			return $a->format( 'j F' ) . ' – ' . $b->format( 'j F Y' );
		}
		return $a->format( 'j F Y' ) . ' – ' . $b->format( 'j F Y' );
	}

	public static function ages() {
		return array(
			'under18' => 'Under 18 Years',
			'18-30'   => '18 to 30 Years',
			'31-60'   => '31 to 60 Years',
			'over60'  => 'Over 60 Years',
		);
	}

	public static function genders() {
		return array(
			'male'   => 'Male',
			'female' => 'Female',
		);
	}

	public static function tshirt_sizes() {
		return array( 'XS', 'S', 'M', 'L', 'XL', '2XL', '3XL', '4XL' );
	}

	public static function label( $list, $key ) {
		$l = self::$list();
		// Labels for options no longer offered, so older records still display properly.
		$l += array( 'other' => 'Other', 'na' => 'Prefer not to say' );
		return isset( $l[ $key ] ) ? $l[ $key ] : $key;
	}

	/**
	 * Answer to "Let me know about future volunteer opportunities".
	 *
	 * @param string $club Club name for the first option.
	 */
	public static function contact_prefs( $club = 'this Rotary club' ) {
		return array(
			'club' => 'Yes – events run by the ' . $club,
			'any'  => 'Yes – any Rotary event in District 9370',
			'none' => 'No – please don\'t contact me about future events',
		);
	}

	/**
	 * Optional sign-up fields a club can switch on for its event.
	 * First name, last name, email, phone and age group are always asked and always required.
	 *
	 * @return array key => [ label, type (select|text|textarea|yesno), options, default on, help ]
	 */
	public static function optional_fields() {
		return array(
			'gender'       => array( 'Gender', 'select', self::genders(), true, '' ),
			'tshirt'       => array( 'T-shirt size', 'select', array_combine( self::tshirt_sizes(), self::tshirt_sizes() ), false, '' ),
			'emergency'    => array( 'Emergency contact (name and phone number)', 'text', array(), false, '' ),
			'transport'    => array( 'Do you have your own transport?', 'yesno', array(), false, '' ),
			'organisation' => array( 'Club, school or organisation you\'re with', 'text', array(), false, 'For example a Rotary or Interact club, school or church' ),
			'skills'       => array( 'Skills or qualifications that could help', 'text', array(), false, 'For example first aid, radio, languages' ),
			'dietary'      => array( 'Dietary requirements', 'text', array(), false, '' ),
			'notes'        => array( 'Anything we should know?', 'textarea', array(), true, '' ),
		);
	}

	public static function defaults() {
		return array(
			'from_email'  => 'thankyou@gifthelper.co.za',
			'from_name'   => 'Gift Helper – Rotary District 9370',
			'admin_email' => 'admin@gifthelper.co.za',
			'form_open'   => 1,
			'page_id'     => 0,
			'guide_url'   => '',
			'home_title'  => 'Volunteer with Rotary',
			'home_intro'  => "Rotary clubs across District 9370 run events and projects that make a real difference in our communities, and they can't do it without volunteers.\n\nChoose an event below, pick the days and times that suit you, and the club will be in touch to confirm. It only takes two minutes.",
		);
	}

	public static function get( $key ) {
		$opts = get_option( 'gh_settings', array() );
		$opts = array_merge( self::defaults(), is_array( $opts ) ? $opts : array() );
		return isset( $opts[ $key ] ) ? $opts[ $key ] : null;
	}

	public static function set( array $values ) {
		$opts = get_option( 'gh_settings', array() );
		update_option( 'gh_settings', array_merge( is_array( $opts ) ? $opts : array(), $values ) );
	}

	/** Paragraphs from plain text, escaped. */
	public static function paras( $text ) {
		$out = '';
		foreach ( preg_split( "/\n\s*\n/", trim( (string) $text ) ) as $p ) {
			if ( '' !== trim( $p ) ) {
				$out .= '<p>' . nl2br( esc_html( trim( $p ) ) ) . '</p>';
			}
		}
		return $out;
	}

	/** Valid phone number (9–15 digits). */
	public static function valid_phone( $phone ) {
		$digits = preg_replace( '/\D/', '', (string) $phone );
		return (bool) preg_match( '/^[0-9+()\s.\-]+$/', (string) $phone ) && strlen( $digits ) >= 9 && strlen( $digits ) <= 15;
	}
}
