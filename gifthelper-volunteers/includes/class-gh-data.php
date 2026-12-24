<?php
/**
 * Volunteers: people (kept across events) and their sign-ups for each event.
 */

defined( 'ABSPATH' ) || exit;

class GH_Data {

	/* ------------------------------------------------------------------ */
	/* Reading sign-ups                                                    */
	/* ------------------------------------------------------------------ */

	private static function select() {
		return 'SELECT s.*, p.email, p.first_name, p.last_name, p.phone, p.age_group, p.gender, p.contact_pref, p.contact_clubs, (SELECT MAX(b.badge_no) FROM ' . GH_Install::t( 'signups' ) . ' b WHERE b.person_id = p.id) AS events_helped FROM '
			. GH_Install::t( 'signups' ) . ' s JOIN ' . GH_Install::t( 'people' ) . ' p ON p.id = s.person_id';
	}

	/** Adds shift lists and the confirmation state to a sign-up row. */
	private static function decorate( array $r, array $links ) {
		$r['id']          = (int) $r['id'];
		$r['person_id']   = (int) $r['person_id'];
		$r['event_id']    = (int) $r['event_id'];
		$r['status']      = 'inactive' === $r['status'] ? 'inactive' : 'active';
		$r['confirmed']   = empty( $r['confirmed'] ) ? 0 : 1;
		$r['review_flag'] = empty( $r['review_flag'] ) ? 0 : 1;
		$r['attended']    = isset( $r['attended'] ) ? (int) $r['attended'] : null; // null = the club hasn't said yet.
		$r['badge_no']    = (int) $r['badge_no'];
		$a                = json_decode( (string) $r['answers'], true );
		$r['answers']     = is_array( $a ) ? $a : array();
		$r['avail_a']     = array();
		$r['slots_a']     = array();
		foreach ( $links as $l ) {
			if ( (int) $l['avail'] ) {
				$r['avail_a'][] = (int) $l['shift_id'];
			}
			if ( (int) $l['confirmed'] && $r['confirmed'] ) {
				$r['slots_a'][] = (int) $l['shift_id'];
			}
		}
		$r['sent_a']        = array_values( array_filter( array_map( 'intval', explode( ',', (string) $r['confirm_sent_slots'] ) ) ) );
		$r['confirm_state'] = self::confirm_state( $r );
		$r['resigned']      = 'inactive' === $r['status'] && ! empty( $r['updated_at'] ) && ! empty( $r['status_changed_at'] ) && $r['updated_at'] > $r['status_changed_at'];
		return $r;
	}

	/** not_confirmed | no_slots | unsent | changed | sent */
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
		$a = $r['sent_a'];
		$b = $r['slots_a'];
		sort( $a );
		sort( $b );
		return $a === $b ? 'sent' : 'changed';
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

	/** Shift links for a set of sign-ups: [ signup_id => rows ]. */
	private static function links( array $ids ) {
		global $wpdb;
		$out = array();
		foreach ( array_chunk( array_map( 'intval', $ids ), 500 ) as $chunk ) {
			$rows = $wpdb->get_results( 'SELECT * FROM ' . GH_Install::t( 'signup_shifts' ) . ' WHERE signup_id IN (' . implode( ',', $chunk ) . ')', ARRAY_A ); // phpcs:ignore -- integers only.
			foreach ( (array) $rows as $l ) {
				$out[ (int) $l['signup_id'] ][] = $l;
			}
		}
		return $out;
	}

	public static function get( $signup_id ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( self::select() . ' WHERE s.id = %d', absint( $signup_id ) ), ARRAY_A ); // phpcs:ignore
		if ( ! $row ) {
			return null;
		}
		$links = self::links( array( $row['id'] ) );
		return self::decorate( $row, isset( $links[ (int) $row['id'] ] ) ? $links[ (int) $row['id'] ] : array() );
	}

	/**
	 * Sign-ups for one event.
	 *
	 * @param array $f search, status (active|inactive|all), confirm (any|confirmed|not_confirmed|to_send), review (bool), shift (id).
	 */
	public static function query( array $e, array $f = array() ) {
		global $wpdb;
		$f    = array_merge( array( 'search' => '', 'status' => 'active', 'confirm' => 'any', 'review' => false, 'shift' => 0 ), $f );
		$sql  = self::select() . ' WHERE s.event_id = %d';
		$args = array( $e['id'] );
		if ( '' !== $f['search'] ) {
			$like = '%' . $wpdb->esc_like( $f['search'] ) . '%';
			$sql .= " AND (p.first_name LIKE %s OR p.last_name LIKE %s OR p.email LIKE %s OR p.phone LIKE %s OR CONCAT(p.first_name, ' ', p.last_name) LIKE %s)";
			$args = array_merge( $args, array( $like, $like, $like, $like, $like ) );
		}
		$sql  .= ' ORDER BY s.id ASC';
		$rows  = (array) $wpdb->get_results( $wpdb->prepare( $sql, $args ), ARRAY_A ); // phpcs:ignore
		$links = self::links( array_column( $rows, 'id' ) );
		$out   = array();
		foreach ( $rows as $row ) {
			$r = self::decorate( $row, isset( $links[ (int) $row['id'] ] ) ? $links[ (int) $row['id'] ] : array() );
			if ( 'all' !== $f['status'] && $r['status'] !== $f['status'] ) {
				continue;
			}
			if ( 'confirmed' === $f['confirm'] && 'not_confirmed' === $r['confirm_state'] ) {
				continue;
			}
			if ( 'not_confirmed' === $f['confirm'] && 'not_confirmed' !== $r['confirm_state'] ) {
				continue;
			}
			if ( 'to_send' === $f['confirm'] && ! self::needs_email( $e, $r ) ) {
				continue;
			}
			if ( $f['review'] && ! $r['review_flag'] ) {
				continue;
			}
			if ( $f['shift'] && ! in_array( (int) $f['shift'], array_merge( $r['avail_a'], $r['slots_a'] ), true ) ) {
				continue;
			}
			$out[] = $r;
		}
		return $out;
	}

	/** Active, confirmed, has shifts still to come, and hasn't had an email for the current shifts. */
	public static function needs_email( array $e, array $r ) {
		if ( 'active' !== $r['status'] || ! in_array( $r['confirm_state'], array( 'unsent', 'changed' ), true ) ) {
			return false;
		}
		foreach ( $r['slots_a'] as $sid ) {
			if ( isset( $e['shifts'][ $sid ] ) && ! $e['shifts'][ $sid ]['past'] ) {
				return true;
			}
		}
		return false;
	}

	public static function counts( array $e ) {
		$c = array( 'active' => 0, 'inactive' => 0, 'confirmed' => 0, 'to_send' => 0, 'review' => 0 );
		foreach ( self::query( $e, array( 'status' => 'all' ) ) as $r ) {
			$c[ $r['status'] ]++;
			if ( 'active' !== $r['status'] ) {
				continue;
			}
			$c['confirmed'] += 'not_confirmed' !== $r['confirm_state'] ? 1 : 0;
			$c['to_send']   += self::needs_email( $e, $r ) ? 1 : 0;
			$c['review']    += $r['review_flag'];
		}
		return $c;
	}

	/**
	 * Active volunteers per shift, in the event's shift order.
	 *
	 * @return array [ shift_id => [ 'confirmed' => rows[], 'available' => rows[] ] ] – "available" leaves out people booked for that shift.
	 */
	public static function schedule( array $e ) {
		$grid = array();
		foreach ( $e['shifts'] as $sid => $s ) {
			$grid[ $sid ] = array( 'confirmed' => array(), 'available' => array() );
		}
		foreach ( self::query( $e ) as $r ) {
			foreach ( $r['slots_a'] as $sid ) {
				if ( isset( $grid[ $sid ] ) ) {
					$grid[ $sid ]['confirmed'][] = $r;
				}
			}
			foreach ( $r['avail_a'] as $sid ) {
				if ( isset( $grid[ $sid ] ) && ! in_array( $sid, $r['slots_a'], true ) ) {
					$grid[ $sid ]['available'][] = $r;
				}
			}
		}
		return $grid;
	}

	/**
	 * Shifts still to come with fewer volunteers (confirmed + available) than needed.
	 *
	 * @return array[] shift + have, need.
	 */
	public static function gaps( array $e ) {
		$out = array();
		foreach ( self::schedule( $e ) as $sid => $c ) {
			$s    = $e['shifts'][ $sid ];
			$have = count( $c['confirmed'] ) + count( $c['available'] );
			if ( ! $s['past'] && $have < $s['needed'] ) {
				$out[] = $s + array( 'have' => $have, 'need' => $s['needed'] - $have );
			}
		}
		return $out;
	}

	/* ------------------------------------------------------------------ */
	/* People                                                              */
	/* ------------------------------------------------------------------ */

	public static function person( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . GH_Install::t( 'people' ) . ' WHERE id = %d', (int) $id ), ARRAY_A ); // phpcs:ignore
	}

	public static function person_by_email( $email ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . GH_Install::t( 'people' ) . ' WHERE email = %s', strtolower( trim( (string) $email ) ) ), ARRAY_A ); // phpcs:ignore
	}

	/** Applies an answer to "Let me know about future events": the latest answer wins. */
	private static function pref_after( array $person, $answer, $club_id ) {
		$clubs = array_values( array_filter( array_map( 'intval', explode( ',', (string) ( isset( $person['contact_clubs'] ) ? $person['contact_clubs'] : '' ) ) ) ) );
		if ( 'none' === $answer ) {
			return array( 'none', '' );
		}
		if ( 'any' === $answer ) {
			return array( 'any', implode( ',', $clubs ) );
		}
		if ( $club_id && ! in_array( (int) $club_id, $clubs, true ) ) {
			$clubs[] = (int) $club_id;
		}
		return array( 'club', implode( ',', $clubs ) );
	}

	/** District admin search across all people. */
	public static function find_people( $search ) {
		global $wpdb;
		$like = '%' . $wpdb->esc_like( (string) $search ) . '%';
		return (array) $wpdb->get_results(
			$wpdb->prepare(
				'SELECT p.*, (SELECT COUNT(*) FROM ' . GH_Install::t( 'signups' ) . ' s WHERE s.person_id = p.id) AS signups, (SELECT MAX(b.badge_no) FROM ' . GH_Install::t( 'signups' ) . ' b WHERE b.person_id = p.id) AS events_helped FROM ' . GH_Install::t( 'people' ) // phpcs:ignore
				. " p WHERE p.email LIKE %s OR p.phone LIKE %s OR CONCAT(p.first_name, ' ', p.last_name) LIKE %s ORDER BY p.last_name, p.first_name LIMIT 50",
				$like,
				$like,
				$like
			),
			ARRAY_A
		);
	}

	/** Events a person signed up for: [ [ event, signup row ] ]. */
	public static function person_events( $person_id ) {
		global $wpdb;
		$out = array();
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT id, event_id FROM ' . GH_Install::t( 'signups' ) . ' WHERE person_id = %d ORDER BY id', (int) $person_id ), ARRAY_A ) as $s ) { // phpcs:ignore
			$out[] = array( GH_Events::get( (int) $s['event_id'] ), self::get( (int) $s['id'] ) );
		}
		return $out;
	}

	/** Permanently deletes a person and everything they signed up for (POPIA request). */
	public static function delete_person( $person_id ) {
		global $wpdb;
		$person_id = (int) $person_id;
		$ids       = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM ' . GH_Install::t( 'signups' ) . ' WHERE person_id = %d', $person_id ) ) ); // phpcs:ignore
		foreach ( $ids as $sid ) {
			$wpdb->delete( GH_Install::t( 'signup_shifts' ), array( 'signup_id' => $sid ) );
		}
		$wpdb->delete( GH_Install::t( 'signups' ), array( 'person_id' => $person_id ) );
		$wpdb->delete( GH_Install::t( 'appeals' ), array( 'person_id' => $person_id ) );
		$wpdb->delete( GH_Install::t( 'people' ), array( 'id' => $person_id ) );
	}

	/** Signed token for the unsubscribe link in appeal emails. */
	public static function unsub_token( array $person ) {
		return substr( wp_hash( 'gh-unsub|' . $person['id'] . '|' . strtolower( $person['email'] ) ), 0, 20 );
	}

	/** Clubs a person has signed up with. */
	public static function person_clubs( $person_id ) {
		global $wpdb;
		return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT e.club_id FROM ' . GH_Install::t( 'signups' ) . ' s JOIN ' . GH_Install::t( 'events' ) . ' e ON e.id = s.event_id WHERE s.person_id = %d', (int) $person_id ) ) ); // phpcs:ignore
	}

	/** People who have never been asked about future events (volunteers from before version 2). */
	public static function not_asked( $limit = 0 ) {
		global $wpdb;
		return (array) $wpdb->get_results(
			'SELECT * FROM ' . GH_Install::t( 'people' ) . " p WHERE p.contact_pref = ''"
			. ' AND EXISTS (SELECT 1 FROM ' . GH_Install::t( 'signups' ) . " s WHERE s.person_id = p.id AND s.status = 'active' AND s.review_flag = 0)"
			. ' ORDER BY p.id ASC' . ( $limit ? ' LIMIT ' . (int) $limit : '' ),
			ARRAY_A
		); // phpcs:ignore
	}

	/** Records the answer from the "would you like to hear about future events?" email. */
	public static function set_pref( $person_id, $pref ) {
		global $wpdb;
		$clubs = 'club' === $pref ? implode( ',', self::person_clubs( $person_id ) ) : '';
		$wpdb->update( GH_Install::t( 'people' ), array( 'contact_pref' => in_array( $pref, array( 'any', 'club', 'none', 'asked' ), true ) ? $pref : 'none', 'contact_clubs' => $clubs, 'pref_at' => current_time( 'mysql' ) ), array( 'id' => (int) $person_id ) );
	}

	public static function unsubscribe( $person_id ) {
		global $wpdb;
		$wpdb->update( GH_Install::t( 'people' ), array( 'contact_pref' => 'none', 'contact_clubs' => '', 'pref_at' => current_time( 'mysql' ) ), array( 'id' => (int) $person_id ) );
	}

	/* ------------------------------------------------------------------ */
	/* Saving a sign-up from the public form                               */
	/* ------------------------------------------------------------------ */

	/**
	 * Inserts or updates the person (by email) and their sign-up for this event.
	 *
	 * @param array $d Checked form data: person fields, shifts (ids), notes, answers, acks, pref.
	 * @return int Sign-up id, or 0.
	 */
	public static function save_signup( array $e, array $d ) {
		global $wpdb;
		$now    = current_time( 'mysql' );
		$person = self::person_by_email( $d['email'] );
		$pdata  = array(
			'first_name' => $d['first_name'],
			'last_name'  => $d['last_name'],
			'phone'      => $d['phone'],
			'age_group'  => $d['age_group'],
			'updated_at' => $now,
		);
		if ( '' !== $d['gender'] ) {
			$pdata['gender'] = $d['gender'];
		}
		list( $pdata['contact_pref'], $pdata['contact_clubs'] ) = self::pref_after( $person ? $person : array(), $d['pref'], $e['club_id'] );
		$pdata['pref_at'] = $now;
		if ( $person ) {
			$person_id = (int) $person['id'];
			$wpdb->update( GH_Install::t( 'people' ), $pdata, array( 'id' => $person_id ) );
		} else {
			$pdata['email']      = strtolower( $d['email'] );
			$pdata['created_at'] = $now;
			if ( ! $wpdb->insert( GH_Install::t( 'people' ), $pdata ) ) {
				return 0;
			}
			$person_id = (int) $wpdb->insert_id;
		}

		$row = array(
			'notes'         => $d['notes'],
			'answers'       => wp_json_encode( $d['answers'] ),
			'volunteer_ack' => 1,
			'privacy_ack'   => 1,
			'guardian_ack'  => $d['guardian_ack'],
			'updated_at'    => $now,
		);
		$signup_id = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . GH_Install::t( 'signups' ) . ' WHERE event_id = %d AND person_id = %d', $e['id'], $person_id ) ); // phpcs:ignore
		if ( $signup_id ) {
			$wpdb->update( GH_Install::t( 'signups' ), $row, array( 'id' => $signup_id ) );
		} else {
			$row += array( 'event_id' => $e['id'], 'person_id' => $person_id, 'status' => 'active', 'created_at' => $now );
			if ( ! $wpdb->insert( GH_Install::t( 'signups' ), $row ) ) {
				return 0;
			}
			$signup_id = (int) $wpdb->insert_id;
		}

		// Availability: shifts still to come take the new answer; past shifts and bookings stay as they were.
		$links = self::links( array( $signup_id ) );
		$have  = array();
		foreach ( isset( $links[ $signup_id ] ) ? $links[ $signup_id ] : array() as $l ) {
			$have[ (int) $l['shift_id'] ] = $l;
		}
		foreach ( $e['shifts'] as $sid => $s ) {
			if ( $s['past'] ) {
				continue;
			}
			$want = in_array( $sid, $d['shifts'], true );
			if ( isset( $have[ $sid ] ) ) {
				if ( (int) $have[ $sid ]['confirmed'] || $want ) {
					$wpdb->update( GH_Install::t( 'signup_shifts' ), array( 'avail' => $want ? 1 : 0 ), array( 'signup_id' => $signup_id, 'shift_id' => $sid ) );
				} else {
					$wpdb->delete( GH_Install::t( 'signup_shifts' ), array( 'signup_id' => $signup_id, 'shift_id' => $sid ) );
				}
			} elseif ( $want ) {
				$wpdb->insert( GH_Install::t( 'signup_shifts' ), array( 'signup_id' => $signup_id, 'shift_id' => $sid, 'avail' => 1, 'confirmed' => 0 ) );
			}
		}
		return $signup_id;
	}

	public static function set_email_sent( $signup_id, $sent ) {
		global $wpdb;
		$wpdb->update( GH_Install::t( 'signups' ), array( 'email_sent' => $sent ? 1 : 0 ), array( 'id' => (int) $signup_id ) );
	}

	/* ------------------------------------------------------------------ */
	/* Coordinator changes                                                 */
	/* ------------------------------------------------------------------ */

	/**
	 * Saves the coordinator's edit form.
	 *
	 * @return true|array True, or field => message errors.
	 */
	public static function update_from_form( array $e, $signup_id, array $in ) {
		global $wpdb;
		$r = self::get( $signup_id );
		if ( ! $r || $r['event_id'] !== $e['id'] ) {
			return array( 'form' => 'That volunteer could not be found.' );
		}
		$text = function ( $k, $max ) use ( $in ) {
			return isset( $in[ $k ] ) && is_string( $in[ $k ] ) ? mb_substr( trim( sanitize_text_field( $in[ $k ] ) ), 0, $max ) : '';
		};
		$ids  = function ( $k ) use ( $in, $e ) {
			$given = isset( $in[ $k ] ) && is_array( $in[ $k ] ) ? array_map( 'intval', $in[ $k ] ) : array();
			return array_values( array_intersect( array_keys( $e['shifts'] ), $given ) );
		};
		$d = array(
			'first_name'   => GH_Config::proper_name( $text( 'first_name', 100 ) ),
			'last_name'    => GH_Config::proper_surname( $text( 'last_name', 100 ) ),
			'age_group'    => $text( 'age_group', 20 ),
			'gender'       => $text( 'gender', 20 ),
			'email'        => strtolower( sanitize_email( isset( $in['email'] ) ? (string) $in['email'] : '' ) ),
			'phone'        => $text( 'phone', 40 ),
			'notes'        => isset( $in['notes'] ) ? mb_substr( sanitize_textarea_field( (string) $in['notes'] ), 0, 500 ) : '',
			'avail'        => $ids( 'avail' ),
			'confirmed'    => empty( $in['confirmed'] ) ? 0 : 1,
			'slots'        => $ids( 'slots' ),
			'review_flag'  => empty( $in['review_flag'] ) ? 0 : 1,
			'coord_notes'  => isset( $in['coord_notes'] ) ? mb_substr( sanitize_textarea_field( (string) $in['coord_notes'] ), 0, 2000 ) : '',
			'guardian_ack' => empty( $in['guardian_ack'] ) ? 0 : 1,
		);
		$answers = $r['answers'];
		foreach ( GH_Form::question_list( $e ) as $q ) {
			if ( isset( $in['answers'][ $q['key'] ] ) ) {
				$answers[ $q['key'] ] = mb_substr( sanitize_text_field( (string) $in['answers'][ $q['key'] ] ), 0, 300 );
			}
		}

		// Past shifts keep their saved availability and bookings.
		$saved_booked = $r['confirmed'] ? $r['slots_a'] : array();
		$past_booked  = array();
		foreach ( $e['shifts'] as $sid => $s ) {
			if ( ! $s['past'] ) {
				continue;
			}
			$d['avail'] = array_values( array_diff( $d['avail'], array( $sid ) ) );
			$d['slots'] = array_values( array_diff( $d['slots'], array( $sid ) ) );
			if ( in_array( $sid, $r['avail_a'], true ) ) {
				$d['avail'][] = $sid;
			}
			if ( in_array( $sid, $saved_booked, true ) ) {
				$d['slots'][]  = $sid;
				$past_booked[] = $sid;
			}
		}
		// Unticking "Confirmed" only cancels shifts still to come.
		if ( ! $d['confirmed'] && $past_booked ) {
			$d['confirmed'] = 1;
			$d['slots']     = $past_booked;
		}

		$err = array();
		if ( '' === $d['first_name'] ) {
			$err['first_name'] = 'Please enter a first name.';
		}
		if ( '' === $d['last_name'] ) {
			$err['last_name'] = 'Please enter a last name.';
		}
		if ( ! array_key_exists( $d['age_group'], GH_Config::ages() + array( $r['age_group'] => 1 ) ) ) {
			$err['age_group'] = 'Please choose an age group.';
		}
		if ( '' !== $d['gender'] && ! array_key_exists( $d['gender'], GH_Config::genders() + array( $r['gender'] => 1 ) ) ) {
			$err['gender'] = 'Please choose an option.';
		}
		if ( ! is_email( $d['email'] ) ) {
			$err['email'] = 'Please enter a valid email address.';
		} else {
			$other = self::person_by_email( $d['email'] );
			if ( $other && (int) $other['id'] !== $r['person_id'] ) {
				$err['email'] = 'Another volunteer already uses this email address.';
			}
		}
		if ( ! GH_Config::valid_phone( $d['phone'] ) ) {
			$err['phone'] = 'Please enter a valid phone number, for example 082 123 4567.';
		}
		if ( $d['confirmed'] && ! $d['slots'] ) {
			$err['slots'] = 'Tick at least one shift to confirm, or untick "Confirmed".';
		}
		if ( $err ) {
			return $err;
		}

		$wpdb->update(
			GH_Install::t( 'people' ),
			array(
				'first_name' => $d['first_name'],
				'last_name'  => $d['last_name'],
				'age_group'  => $d['age_group'],
				'gender'     => $d['gender'],
				'email'      => $d['email'],
				'phone'      => $d['phone'],
				'updated_at' => current_time( 'mysql' ),
			),
			array( 'id' => $r['person_id'] )
		);
		$wpdb->update(
			GH_Install::t( 'signups' ),
			array(
				'notes'        => $d['notes'],
				'answers'      => wp_json_encode( $answers ),
				'confirmed'    => $d['confirmed'],
				'review_flag'  => $d['review_flag'],
				'coord_notes'  => $d['coord_notes'],
				'guardian_ack' => 'under18' === $d['age_group'] ? $d['guardian_ack'] : 0,
			),
			array( 'id' => $r['id'] )
		);
		$booked = $d['confirmed'] ? $d['slots'] : array();
		$wpdb->delete( GH_Install::t( 'signup_shifts' ), array( 'signup_id' => $r['id'] ) );
		foreach ( array_unique( array_merge( $d['avail'], $booked ) ) as $sid ) {
			$wpdb->insert(
				GH_Install::t( 'signup_shifts' ),
				array( 'signup_id' => $r['id'], 'shift_id' => $sid, 'avail' => in_array( $sid, $d['avail'], true ) ? 1 : 0, 'confirmed' => in_array( $sid, $booked, true ) ? 1 : 0 )
			);
		}
		return true;
	}

	public static function set_status( $signup_id, $status ) {
		global $wpdb;
		return false !== $wpdb->update(
			GH_Install::t( 'signups' ),
			array( 'status' => 'inactive' === $status ? 'inactive' : 'active', 'status_changed_at' => current_time( 'mysql' ) ),
			array( 'id' => absint( $signup_id ) )
		);
	}

	/** Records that the confirmation email went out for the current shifts. */
	public static function mark_sent( array $r ) {
		global $wpdb;
		return false !== $wpdb->update(
			GH_Install::t( 'signups' ),
			array( 'confirm_sent_at' => current_time( 'mysql' ), 'confirm_sent_slots' => implode( ',', $r['slots_a'] ) ),
			array( 'id' => (int) $r['id'] )
		);
	}

	/** True when confirmation emails have a contact name and a way to reach them. */
	public static function contact_ready( array $e ) {
		return '' !== trim( (string) $e['contact_name'] ) && ( '' !== trim( (string) $e['contact_phone'] ) || is_email( $e['contact_email'] ) );
	}

	/* ------------------------------------------------------------------ */
	/* T-shirt report                                                      */
	/* ------------------------------------------------------------------ */

	/**
	 * T-shirt totals and distribution list for active volunteers.
	 *
	 * @return array sizes (row order), genders (column key => label), grid [size][gender] => count, list (rows sorted by surname).
	 */
	public static function tshirts( array $e, $confirmed_only = false ) {
		$rows    = self::query( $e, $confirmed_only ? array( 'confirm' => 'confirmed' ) : array() );
		$sizes   = GH_Form::tshirt_sizes( $e );
		$genders = 'off' === GH_Form::field_mode( $e, 'gender' ) ? array() : GH_Config::genders();
		$genders['']  = $genders ? 'Not given' : 'Volunteers';
		$grid    = array();
		$list    = array();
		foreach ( $rows as $r ) {
			$size = trim( (string) ( isset( $r['answers']['tshirt'] ) ? $r['answers']['tshirt'] : '' ) );
			$size = '' === $size ? 'No size given' : $size;
			if ( ! in_array( $size, $sizes, true ) ) {
				$sizes[] = $size; // An older or unlisted answer still counts.
			}
			$g                    = isset( $genders[ $r['gender'] ] ) && '' !== $r['gender'] ? $r['gender'] : '';
			$grid[ $size ][ $g ]  = ( isset( $grid[ $size ][ $g ] ) ? $grid[ $size ][ $g ] : 0 ) + 1;
			$list[]               = $r + array( 'tshirt' => $size );
		}
		// "No size given" goes last; sizes nobody chose stay in the table with zeros.
		usort( $sizes, function ( $a, $b ) {
			return ( 'No size given' === $a ) - ( 'No size given' === $b );
		} );
		$order = array_flip( $sizes );
		usort( $list, function ( $a, $b ) {
			return strcasecmp( $a['last_name'] . ' ' . $a['first_name'], $b['last_name'] . ' ' . $b['first_name'] );
		} );
		// Hide the "Not given" gender column when everyone gave one.
		if ( count( $genders ) > 1 && ! array_filter( $grid, function ( $c ) { return ! empty( $c[''] ); } ) ) {
			unset( $genders[''] );
		}
		return array( 'sizes' => $sizes, 'genders' => $genders, 'grid' => $grid, 'list' => $list, 'order' => $order );
	}

	/* ------------------------------------------------------------------ */
	/* Thank-you email after the event                                     */
	/* ------------------------------------------------------------------ */

	/** Booked shifts that have finished. */
	public static function helped( array $e, array $r ) {
		return array_values( array_filter( $r['slots_a'], function ( $sid ) use ( $e ) {
			return isset( $e['shifts'][ $sid ] ) && $e['shifts'][ $sid ]['past'];
		} ) );
	}

	/**
	 * People the club must mark as "Helped" or "Didn't come": active, and booked or available for a shift
	 * that has finished (someone who was never booked may still have come). Booked people first, then by surname.
	 */
	public static function attendance_list( array $e ) {
		$out = array();
		foreach ( self::query( $e ) as $r ) {
			$r['was_booked'] = (bool) self::helped( $e, $r );
			$offered         = array_filter( $r['avail_a'], function ( $sid ) use ( $e ) {
				return isset( $e['shifts'][ $sid ] ) && $e['shifts'][ $sid ]['past'];
			} );
			if ( $r['was_booked'] || $offered || null !== $r['attended'] || $r['thanked_at'] ) {
				$out[] = $r;
			}
		}
		usort( $out, function ( $a, $b ) {
			return ( $b['was_booked'] - $a['was_booked'] ) ?: strcasecmp( $a['last_name'] . ' ' . $a['first_name'], $b['last_name'] . ' ' . $b['first_name'] );
		} );
		return $out;
	}

	/**
	 * Saves who helped. People who have been thanked are locked: their badge has gone out.
	 *
	 * @param array $marks [ signup_id => '1' (helped) | '0' (didn't come) | '' (not known yet) ].
	 */
	public static function save_attendance( array $e, array $marks ) {
		global $wpdb;
		foreach ( self::attendance_list( $e ) as $r ) {
			if ( $r['thanked_at'] || ! isset( $marks[ $r['id'] ] ) || ! is_scalar( $marks[ $r['id'] ] ) ) {
				continue;
			}
			$m   = (string) $marks[ $r['id'] ];
			$new = '1' === $m ? 1 : ( '0' === $m ? 0 : null );
			if ( $new !== $r['attended'] ) {
				$wpdb->update( GH_Install::t( 'signups' ), array( 'attended' => $new ), array( 'id' => $r['id'] ) );
			}
		}
	}

	/**
	 * Volunteers the club has marked as "Helped".
	 *
	 * @param bool $unsent Only those not thanked yet.
	 */
	public static function thank_list( array $e, $unsent = true ) {
		return array_values( array_filter( self::attendance_list( $e ), function ( $r ) use ( $unsent ) {
			return 1 === $r['attended'] && ( ! $unsent || empty( $r['thanked_at'] ) );
		} ) );
	}

	/** Records that the thank-you went out, and awards the badge that was in it. */
	public static function mark_thanked( array $r ) {
		global $wpdb;
		$wpdb->update( GH_Install::t( 'signups' ), array( 'thanked_at' => current_time( 'mysql' ), 'badge_no' => GH_Badges::number_for( $r ) ), array( 'id' => (int) $r['id'] ) );
	}

	/* ------------------------------------------------------------------ */
	/* Appeals to past volunteers                                          */
	/* ------------------------------------------------------------------ */

	/**
	 * People who said they'd like to hear about this club's events (or any Rotary event),
	 * haven't signed up for this event yet, and haven't had an appeal for it.
	 */
	public static function appeal_candidates( array $e, $limit = 0 ) {
		global $wpdb;
		$sql = 'SELECT p.* FROM ' . GH_Install::t( 'people' ) . ' p'
			. " WHERE (p.contact_pref = 'any' OR (p.contact_pref = 'club' AND CONCAT(',', p.contact_clubs, ',') LIKE %s))"
			. ' AND p.id NOT IN (SELECT person_id FROM ' . GH_Install::t( 'signups' ) . ' WHERE event_id = %d)'
			. ' AND p.id NOT IN (SELECT person_id FROM ' . GH_Install::t( 'appeals' ) . ' WHERE event_id = %d)'
			// Not people this club deactivated or marked "needs review" at one of its events.
			. ' AND p.id NOT IN (SELECT s.person_id FROM ' . GH_Install::t( 'signups' ) . ' s JOIN ' . GH_Install::t( 'events' ) . " ev ON ev.id = s.event_id WHERE ev.club_id = %d AND (s.status = 'inactive' OR s.review_flag = 1))"
			. ' ORDER BY p.id ASC' . ( $limit ? ' LIMIT ' . (int) $limit : '' );
		return (array) $wpdb->get_results( $wpdb->prepare( $sql, '%,' . (int) $e['club_id'] . ',%', $e['id'], $e['id'], $e['club_id'] ), ARRAY_A ); // phpcs:ignore
	}

	public static function appeals_sent( array $e ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . GH_Install::t( 'appeals' ) . ' WHERE event_id = %d', $e['id'] ) ); // phpcs:ignore
	}

	public static function mark_appealed( array $e, $person_id ) {
		global $wpdb;
		$wpdb->insert( GH_Install::t( 'appeals' ), array( 'event_id' => $e['id'], 'person_id' => (int) $person_id, 'sent_at' => current_time( 'mysql' ) ) );
	}
}
