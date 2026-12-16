<?php
/**
 * Project settings: dates, shifts, dropdown options and admin-editable settings.
 */

defined( 'ABSPATH' ) || exit;

class GH_Config {

	const START_DATE = '2026-12-16';
	const END_DATE   = '2026-12-24';
	const CAP        = 'gh_manage_volunteers';

	/** @return string[] Y-m-d dates from START_DATE to END_DATE inclusive. */
	public static function dates() {
		$out = array();
		$d   = new DateTimeImmutable( self::START_DATE );
		$end = new DateTimeImmutable( self::END_DATE );
		while ( $d <= $end ) {
			$out[] = $d->format( 'Y-m-d' );
			$d     = $d->modify( '+1 day' );
		}
		return $out;
	}

	/** True from 18:00 South African time on the date, whatever the server or WordPress time zone is. */
	public static function is_past( $ymd ) {
		$tz = new DateTimeZone( 'Africa/Johannesburg' );
		return new DateTimeImmutable( 'now', $tz ) >= new DateTimeImmutable( $ymd . ' 18:00', $tz );
	}

	/** Dates or slot keys after an edit: past ones keep their saved value, the rest take the submitted value. */
	public static function apply_lock( array $all, array $given, array $saved ) {
		return array_values( array_filter( $all, function ( $k ) use ( $given, $saved ) {
			return in_array( $k, self::is_past( substr( $k, 0, 10 ) ) ? $saved : $given, true );
		} ) );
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
		$d = DateTimeImmutable::createFromFormat( '!Y-m-d', $ymd );
		if ( ! $d ) {
			return $ymd;
		}
		return $long ? $d->format( 'l j F Y' ) : $d->format( 'D j M' );
	}

	public static function shifts() {
		return array(
			'morning'   => array( 'label' => 'Morning', 'time' => '10:00–13:00' ),
			'afternoon' => array( 'label' => 'Afternoon', 'time' => '13:00–16:00' ),
			'late'      => array( 'label' => 'Late afternoon', 'time' => '16:00–18:00' ),
		);
	}

	public static function shift_label( $key, $with_time = true ) {
		$s = self::shifts();
		if ( ! isset( $s[ $key ] ) ) {
			return $key;
		}
		return $with_time ? $s[ $key ]['label'] . ' (' . $s[ $key ]['time'] . ')' : $s[ $key ]['label'];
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

	public static function label( $list, $key ) {
		$l = self::$list();
		// Labels for options no longer offered, so older records still display properly.
		$l += array( 'other' => 'Other', 'na' => 'Prefer not to say' );
		return isset( $l[ $key ] ) ? $l[ $key ] : $key;
	}

	public static function defaults() {
		return array(
			'from_email'   => 'thankyou@gifthelper.co.za',
			'from_name'    => 'Rotary Club of Kloof',
			'notify_email' => function_exists( 'get_option' ) ? get_option( 'admin_email' ) : '',
			'venue'        => 'Hillcrest Corner',
			'form_open'    => 1,
			'page_id'      => 0,
			'contact_name'  => '',
			'contact_phone' => '',
			'contact_email' => '',
			'target'        => 4,
		);
	}

	/* Slots: one date + one shift, stored as "2026-12-16|morning". ------ */

	public static function slot_key( $date, $shift ) {
		return $date . '|' . $shift;
	}

	/** @return string[] Every valid slot key, in date then shift order. */
	public static function all_slots() {
		$out = array();
		foreach ( self::dates() as $d ) {
			foreach ( array_keys( self::shifts() ) as $s ) {
				$out[] = self::slot_key( $d, $s );
			}
		}
		return $out;
	}

	/** Keeps only valid slot keys, in schedule order, without duplicates. */
	public static function clean_slots( $slots ) {
		if ( is_string( $slots ) ) {
			$slots = explode( ',', $slots );
		}
		$slots = array_map( 'strval', (array) $slots );
		return array_values( array_intersect( self::all_slots(), $slots ) );
	}

	/** "Wednesday 16 December 2026 – Morning (10:00–13:00)" or "Wed 16 Dec – Morning". */
	public static function slot_label( $key, $long = false ) {
		list( $d, $s ) = array_pad( explode( '|', $key, 2 ), 2, '' );
		return self::date_label( $d, $long ) . ' – ' . self::shift_label( $s, $long );
	}

	public static function get( $key ) {
		$opts = get_option( 'gh_settings', array() );
		$opts = array_merge( self::defaults(), is_array( $opts ) ? $opts : array() );
		return isset( $opts[ $key ] ) ? $opts[ $key ] : null;
	}
}
