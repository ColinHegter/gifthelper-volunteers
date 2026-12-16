<?php
/**
 * Volunteer records: reading, editing, status, confirmation and the schedule.
 */

defined( 'ABSPATH' ) || exit;

class GH_Data {

	/** Adds split arrays and the confirmation state to a database row. */
	public static function decorate( array $r ) {
		$r['shifts_a']    = array_values( array_filter( explode( ',', (string) $r['shifts'] ) ) );
		$r['dates_a']     = array_values( array_filter( explode( ',', (string) $r['dates'] ) ) );
		$r['status']      = ( isset( $r['status'] ) && 'inactive' === $r['status'] ) ? 'inactive' : 'active';
		$r['confirmed']   = empty( $r['confirmed'] ) ? 0 : 1;
		$r['review_flag'] = empty( $r['review_flag'] ) ? 0 : 1;
		$r['slots_a']     = GH_Config::clean_slots( (string) ( $r['confirmed_slots'] ?? '' ) );
		$r['sent_a']      = GH_Config::clean_slots( (string) ( $r['confirm_sent_slots'] ?? '' ) );

		// Every date × shift the volunteer said suits them.
		$avail = array();
		foreach ( $r['dates_a'] as $d ) {
			foreach ( $r['shifts_a'] as $s ) {
				$avail[] = GH_Config::slot_key( $d, $s );
			}
		}
		$r['avail_a'] = GH_Config::clean_slots( $avail );

		// Confirmed slots the volunteer no longer lists as available (e.g. after signing up again).
		$r['outside_a'] = array_values( array_diff( $r['slots_a'], $r['avail_a'] ) );

		$r['confirm_state'] = self::confirm_state( $r );

		// Signed up again (same email) after being deactivated.
		$r['resigned'] = 'inactive' === $r['status'] && ! empty( $r['updated_at'] ) && ! empty( $r['status_changed_at'] ) && $r['updated_at'] > $r['status_changed_at'];
		return $r;
	}

	/**
	 * not_confirmed | no_slots | unsent | changed | sent
	 */
	public static function confirm_state( array $r ) {
		if ( ! $r['confirmed'] ) {
			return 'not_confirmed';
		}
		if ( ! $r['slots_a'] ) {
			return 'no_slots';
		}
		if ( empty( $r['confirm_sent_at'] ) ) {
			return 'unsent';
		}
		return $r['sent_a'] === $r['slots_a'] ? 'sent' : 'changed';
	}

	public static function state_label( $state ) {
		$l = array(
			'not_confirmed' => 'Not confirmed',
			'no_slots'      => 'Confirmed – no shifts chosen',
			'unsent'        => 'Confirmed – email not sent',
			'changed'       => 'Shifts changed – resend email',
			'sent'          => 'Confirmed – email sent',
		);
		return isset( $l[ $state ] ) ? $l[ $state ] : $state;
	}

	public static function get( $id ) {
		global $wpdb;
		$table = GH_Install::table();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", absint( $id ) ), ARRAY_A ); // phpcs:ignore
		return $row ? self::decorate( $row ) : null;
	}

	/**
	 * @param array $f Filters: search, status (active|inactive|all), confirm (any|confirmed|not_confirmed|to_send), review (bool), date, shift.
	 * @return array Decorated rows, oldest first.
	 */
	public static function query( array $f = array() ) {
		global $wpdb;
		$f      = array_merge( array( 'search' => '', 'status' => 'active', 'confirm' => 'any', 'review' => false, 'date' => '', 'shift' => '' ), $f );
		$table  = GH_Install::table();
		$sql    = "SELECT * FROM {$table} WHERE 1=1";
		$args   = array();
		if ( '' !== $f['search'] ) {
			$like = '%' . $wpdb->esc_like( $f['search'] ) . '%';
			$sql .= ' AND (first_name LIKE %s OR last_name LIKE %s OR email LIKE %s OR phone LIKE %s OR CONCAT(first_name, " ", last_name) LIKE %s)';
			$args = array( $like, $like, $like, $like, $like );
		}
		$sql .= ' ORDER BY id ASC';
		$rows = $args ? $wpdb->get_results( $wpdb->prepare( $sql, $args ), ARRAY_A ) : $wpdb->get_results( $sql, ARRAY_A ); // phpcs:ignore

		$out = array();
		foreach ( (array) $rows as $row ) {
			$r = self::decorate( $row );
			if ( 'all' !== $f['status'] && $r['status'] !== $f['status'] ) {
				continue;
			}
			if ( 'confirmed' === $f['confirm'] && 'not_confirmed' === $r['confirm_state'] ) {
				continue;
			}
			if ( 'not_confirmed' === $f['confirm'] && 'not_confirmed' !== $r['confirm_state'] ) {
				continue;
			}
			if ( 'to_send' === $f['confirm'] && ! self::needs_email( $r ) ) {
				continue;
			}
			if ( $f['review'] && ! $r['review_flag'] ) {
				continue;
			}
			if ( $f['date'] && ! in_array( $f['date'], $r['dates_a'], true ) ) {
				continue;
			}
			if ( $f['shift'] && ! in_array( $f['shift'], $r['shifts_a'], true ) ) {
				continue;
			}
			$out[] = $r;
		}
		return $out;
	}

	/** Active, confirmed, has shifts still to come, and hasn't had an email for the current shifts. */
	public static function needs_email( array $r ) {
		return 'active' === $r['status'] && in_array( $r['confirm_state'], array( 'unsent', 'changed' ), true ) && GH_Config::apply_lock( $r['slots_a'], $r['slots_a'], array() );
	}

	/** @return array Counts for the coordinator summary. */
	public static function counts() {
		$c = array( 'active' => 0, 'inactive' => 0, 'confirmed' => 0, 'to_send' => 0, 'review' => 0 );
		foreach ( self::query( array( 'status' => 'all' ) ) as $r ) {
			$c[ $r['status'] ]++;
			if ( 'active' !== $r['status'] ) {
				continue;
			}
			if ( 'not_confirmed' !== $r['confirm_state'] ) {
				$c['confirmed']++;
			}
			if ( self::needs_email( $r ) ) {
				$c['to_send']++;
			}
			if ( $r['review_flag'] ) {
				$c['review']++;
			}
		}
		return $c;
	}

	/**
	 * Date × shift grid for active volunteers.
	 *
	 * @return array [date][shift] => array( 'confirmed' => rows[], 'available' => rows[] ) – "available" excludes people confirmed for that slot.
	 */
	public static function schedule() {
		$grid = array();
		foreach ( GH_Config::dates() as $d ) {
			foreach ( array_keys( GH_Config::shifts() ) as $s ) {
				$grid[ $d ][ $s ] = array( 'confirmed' => array(), 'available' => array() );
			}
		}
		foreach ( self::query() as $r ) {
			foreach ( $r['slots_a'] as $k ) {
				list( $d, $s ) = explode( '|', $k );
				if ( $r['confirmed'] ) {
					$grid[ $d ][ $s ]['confirmed'][] = $r;
				}
			}
			foreach ( $r['avail_a'] as $k ) {
				list( $d, $s ) = explode( '|', $k );
				if ( ! ( $r['confirmed'] && in_array( $k, $r['slots_a'], true ) ) ) {
					$grid[ $d ][ $s ]['available'][] = $r;
				}
			}
		}
		return $grid;
	}

	/* ------------------------------------------------------------------ */
	/* Changes                                                             */
	/* ------------------------------------------------------------------ */

	/**
	 * Saves the coordinator's edit form.
	 *
	 * @return true|array True, or field => message errors.
	 */
	public static function update_from_form( $id, array $in ) {
		global $wpdb;
		$r = self::get( $id );
		if ( ! $r ) {
			return array( 'form' => 'That volunteer could not be found.' );
		}
		$text = function ( $k, $max ) use ( $in ) {
			return isset( $in[ $k ] ) && is_string( $in[ $k ] ) ? mb_substr( sanitize_text_field( $in[ $k ] ), 0, $max ) : '';
		};
		$pick = function ( $k, array $allowed ) use ( $in ) {
			$given = isset( $in[ $k ] ) && is_array( $in[ $k ] ) ? array_map( 'strval', $in[ $k ] ) : array();
			return array_values( array_intersect( $allowed, $given ) );
		};

		$d = array(
			'first_name'   => GH_Config::proper_name( $text( 'first_name', 100 ) ),
			'last_name'    => GH_Config::proper_surname( $text( 'last_name', 100 ) ),
			'age_group'    => $text( 'age_group', 20 ),
			'gender'       => $text( 'gender', 20 ),
			'email'        => sanitize_email( isset( $in['email'] ) ? (string) $in['email'] : '' ),
			'phone'        => $text( 'phone', 40 ),
			'notes'        => isset( $in['notes'] ) ? mb_substr( sanitize_textarea_field( (string) $in['notes'] ), 0, 500 ) : '',
			'dates'        => $pick( 'dates', GH_Config::dates() ),
			'shifts'       => $pick( 'shifts', array_keys( GH_Config::shifts() ) ),
			'confirmed'    => empty( $in['confirmed'] ) ? 0 : 1,
			'slots'        => GH_Config::clean_slots( isset( $in['slots'] ) && is_array( $in['slots'] ) ? $in['slots'] : array() ),
			'review_flag'  => empty( $in['review_flag'] ) ? 0 : 1,
			'coord_notes'  => isset( $in['coord_notes'] ) ? mb_substr( sanitize_textarea_field( (string) $in['coord_notes'] ), 0, 2000 ) : '',
			'guardian_ack' => empty( $in['guardian_ack'] ) ? 0 : 1,
		);

		// Dates from 18:00 (SA time) are locked: saved dates and bookings stay as they were.
		$saved      = $r['confirmed'] ? $r['slots_a'] : array();
		$locked     = GH_Config::apply_lock( GH_Config::all_slots(), array(), $saved );
		$d['dates'] = GH_Config::apply_lock( GH_Config::dates(), $d['dates'], $r['dates_a'] );
		$d['slots'] = GH_Config::apply_lock( GH_Config::all_slots(), $d['slots'], $saved );
		if ( GH_Config::is_past( GH_Config::END_DATE ) ) {
			$d['shifts'] = $r['shifts_a'];
		}
		// Unticking "Confirmed" only cancels shifts still to come.
		if ( ! $d['confirmed'] && $locked ) {
			$d['confirmed'] = 1;
			$d['slots']     = $locked;
		}

		$e = array();
		if ( '' === $d['first_name'] ) {
			$e['first_name'] = 'Please enter a first name.';
		}
		if ( '' === $d['last_name'] ) {
			$e['last_name'] = 'Please enter a last name.';
		}
		$ages = GH_Config::ages() + array( $r['age_group'] => 1 );
		if ( ! array_key_exists( $d['age_group'], $ages ) ) {
			$e['age_group'] = 'Please choose an age group.';
		}
		$genders = GH_Config::genders() + array( $r['gender'] => 1 );
		if ( ! array_key_exists( $d['gender'], $genders ) ) {
			$e['gender'] = 'Please choose an option.';
		}
		if ( ! is_email( $d['email'] ) ) {
			$e['email'] = 'Please enter a valid email address.';
		} else {
			$table = GH_Install::table();
			$other = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE email = %s AND id <> %d LIMIT 1", $d['email'], $r['id'] ) ); // phpcs:ignore
			if ( $other ) {
				$e['email'] = 'Another volunteer record already uses this email address.';
			}
		}
		$digits = preg_replace( '/\D/', '', $d['phone'] );
		if ( ! preg_match( '/^[0-9+()\s.\-]+$/', $d['phone'] ) || strlen( $digits ) < 9 || strlen( $digits ) > 15 ) {
			$e['phone'] = 'Please enter a valid phone number, for example 082 123 4567.';
		}
		if ( ! $d['dates'] ) {
			$e['dates'] = 'Choose at least one date.';
		}
		if ( ! $d['shifts'] ) {
			$e['shifts'] = 'Choose at least one shift.';
		}
		if ( $d['confirmed'] && ! $d['slots'] ) {
			$e['slots'] = 'Tick at least one date and shift to confirm, or untick "Confirmed".';
		}
		if ( $e ) {
			return $e;
		}

		$row = array(
			'first_name'      => $d['first_name'],
			'last_name'       => $d['last_name'],
			'age_group'       => $d['age_group'],
			'gender'          => $d['gender'],
			'email'           => $d['email'],
			'phone'           => $d['phone'],
			'notes'           => $d['notes'],
			'dates'           => implode( ',', $d['dates'] ),
			'shifts'          => implode( ',', $d['shifts'] ),
			'confirmed'       => $d['confirmed'],
			'confirmed_slots' => $d['confirmed'] ? implode( ',', $d['slots'] ) : '',
			'review_flag'     => $d['review_flag'],
			'coord_notes'     => $d['coord_notes'],
			'guardian_ack'    => 'under18' === $d['age_group'] ? $d['guardian_ack'] : 0,
			'updated_at'      => current_time( 'mysql' ),
		);
		$fmt = array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%d', '%s', '%d', '%s' );
		$ok  = $wpdb->update( GH_Install::table(), $row, array( 'id' => $r['id'] ), $fmt, array( '%d' ) );
		return false === $ok ? array( 'form' => 'Sorry, the changes could not be saved. Please try again.' ) : true;
	}

	public static function set_status( $id, $status ) {
		global $wpdb;
		$status = 'inactive' === $status ? 'inactive' : 'active';
		return false !== $wpdb->update(
			GH_Install::table(),
			array( 'status' => $status, 'status_changed_at' => current_time( 'mysql' ) ),
			array( 'id' => absint( $id ) ),
			array( '%s', '%s' ),
			array( '%d' )
		);
	}

	/** Records that the confirmation email went out for the current shifts. */
	public static function mark_sent( array $r ) {
		global $wpdb;
		return false !== $wpdb->update(
			GH_Install::table(),
			array( 'confirm_sent_at' => current_time( 'mysql' ), 'confirm_sent_slots' => implode( ',', $r['slots_a'] ) ),
			array( 'id' => (int) $r['id'] ),
			array( '%s', '%s' ),
			array( '%d' )
		);
	}

	/** True when the confirmation email has a coordinator name and a way to reach them. */
	public static function contact_ready() {
		$email = GH_Config::get( 'contact_email' ) ? GH_Config::get( 'contact_email' ) : GH_Config::get( 'notify_email' );
		return '' !== trim( (string) GH_Config::get( 'contact_name' ) ) && ( '' !== trim( (string) GH_Config::get( 'contact_phone' ) ) || is_email( $email ) );
	}
}
