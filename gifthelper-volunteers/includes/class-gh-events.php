<?php
/**
 * Clubs, events, roles and shifts: reading, creating (event requests), approving and editing.
 */

defined( 'ABSPATH' ) || exit;

class GH_Events {

	const KEY_CHARS = 'abcdefghjkmnpqrstuvwxyz23456789';

	/** @var array Cache of decorated events by id. */
	private static $cache = array();

	/* ------------------------------------------------------------------ */
	/* Clubs                                                               */
	/* ------------------------------------------------------------------ */

	public static function club( $id ) {
		global $wpdb;
		static $c = array();
		$id = (int) $id;
		if ( ! $id ) {
			return null;
		}
		if ( ! array_key_exists( $id, $c ) ) {
			$row      = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . GH_Install::t( 'clubs' ) . ' WHERE id = %d', $id ), ARRAY_A ); // phpcs:ignore
			$c[ $id ] = $row ? self::decorate_club( $row ) : null;
		}
		return $c[ $id ];
	}

	private static function decorate_club( array $c ) {
		$c['id']    = (int) $c['id'];
		$c['logo']  = $c['logo_id'] ? (string) wp_get_attachment_image_url( (int) $c['logo_id'], 'medium' ) : '';
		$c['logo']  = $c['logo'] ? $c['logo'] : (string) $c['logo_url'];
		$c['short'] = trim( preg_replace( '/^(the\s+)?rotary\s+club\s+of\s+/i', '', $c['name'] ) );
		return $c;
	}

	/** @return array[] All clubs, by name. */
	public static function clubs() {
		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT * FROM ' . GH_Install::t( 'clubs' ) . ' ORDER BY name ASC', ARRAY_A ); // phpcs:ignore
		return array_map( array( __CLASS__, 'decorate_club' ), (array) $rows );
	}

	/** "Rotary Club of Hillcrest" => "hillcrest". Letters only, so "hillcrest1" can't be mistaken for another club's event. */
	public static function suggest_club_slug( $name ) {
		$short = trim( preg_replace( '/^(the\s+)?rotary\s+club\s+of\s+/i', '', (string) $name ) );
		$s     = function_exists( 'remove_accents' ) ? remove_accents( $short ) : $short;
		$s     = strtolower( preg_replace( '/[^A-Za-z]/', '', $s ) );
		$s     = substr( $s, 0, 16 );
		return strlen( $s ) >= 3 ? $s : 'club';
	}

	public static function club_slug_taken( $slug, $except = 0 ) {
		global $wpdb;
		return (bool) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . GH_Install::t( 'clubs' ) . ' WHERE slug = %s AND id <> %d', $slug, (int) $except ) ); // phpcs:ignore
	}

	/* ------------------------------------------------------------------ */
	/* Who may manage what                                                 */
	/* ------------------------------------------------------------------ */

	public static function is_district( $user = null ) {
		return $user ? user_can( $user, GH_Config::DISTRICT_CAP ) : current_user_can( GH_Config::DISTRICT_CAP );
	}

	/** @return int[] Club ids a user coordinates. */
	public static function user_clubs( $user_id = 0 ) {
		$user_id = $user_id ? (int) $user_id : get_current_user_id();
		$ids     = get_user_meta( $user_id, 'gh_club_ids', true );
		return array_values( array_filter( array_map( 'intval', is_array( $ids ) ? $ids : array() ) ) );
	}

	public static function add_user_club( $user_id, $club_id ) {
		$ids = self::user_clubs( $user_id );
		if ( ! in_array( (int) $club_id, $ids, true ) ) {
			$ids[] = (int) $club_id;
			update_user_meta( (int) $user_id, 'gh_club_ids', $ids );
		}
	}

	public static function can_manage( $event ) {
		if ( ! $event || ! current_user_can( GH_Config::CAP ) ) {
			return false;
		}
		return self::is_district() || in_array( (int) $event['club_id'], self::user_clubs(), true );
	}

	/** Events the current user may open in the coordinator area, newest first. */
	public static function manageable() {
		if ( ! current_user_can( GH_Config::CAP ) ) {
			return array();
		}
		if ( self::is_district() ) {
			return self::query( array() );
		}
		$clubs = self::user_clubs();
		return $clubs ? self::query( array( 'clubs' => $clubs ) ) : array();
	}

	/* ------------------------------------------------------------------ */
	/* Events                                                              */
	/* ------------------------------------------------------------------ */

	public static function get( $id ) {
		global $wpdb;
		$id = (int) $id;
		if ( ! $id ) {
			return null;
		}
		if ( ! array_key_exists( $id, self::$cache ) ) {
			$row               = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . GH_Install::t( 'events' ) . ' WHERE id = %d', $id ), ARRAY_A ); // phpcs:ignore
			self::$cache[ $id ] = $row ? self::decorate( $row ) : null;
		}
		return self::$cache[ $id ];
	}

	public static function forget( $id ) {
		unset( self::$cache[ (int) $id ] );
	}

	public static function by_slug( $slug ) {
		global $wpdb;
		$id = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . GH_Install::t( 'events' ) . ' WHERE slug = %s', strtolower( (string) $slug ) ) ); // phpcs:ignore
		return $id ? self::get( $id ) : null;
	}

	public static function by_roster_key( $key ) {
		global $wpdb;
		$id = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . GH_Install::t( 'events' ) . " WHERE roster_key = %s AND status = 'live'", strtolower( (string) $key ) ) ); // phpcs:ignore
		return $id ? self::get( $id ) : null;
	}

	/**
	 * @param array $f status (string|string[]), clubs (int[]).
	 * @return array[] Decorated events, newest first.
	 */
	public static function query( array $f ) {
		global $wpdb;
		$sql  = 'SELECT id FROM ' . GH_Install::t( 'events' ) . ' WHERE 1=1';
		$args = array();
		if ( ! empty( $f['status'] ) ) {
			$st   = (array) $f['status'];
			$sql .= ' AND status IN (' . implode( ',', array_fill( 0, count( $st ), '%s' ) ) . ')';
			$args = array_merge( $args, $st );
		}
		if ( isset( $f['clubs'] ) ) {
			$cl   = array_map( 'intval', (array) $f['clubs'] );
			$sql .= ' AND club_id IN (' . implode( ',', array_fill( 0, max( 1, count( $cl ) ), '%d' ) ) . ')';
			$args = array_merge( $args, $cl ? $cl : array( 0 ) );
		}
		$sql .= ' ORDER BY id DESC';
		$ids  = $args ? $wpdb->get_col( $wpdb->prepare( $sql, $args ) ) : $wpdb->get_col( $sql ); // phpcs:ignore
		return array_values( array_filter( array_map( array( __CLASS__, 'get' ), (array) $ids ) ) );
	}

	/** Live events that still have shifts to come, soonest first: for the home page. */
	public static function current() {
		$out = array_filter(
			self::query( array( 'status' => 'live' ) ),
			function ( $e ) {
				return ! $e['over'];
			}
		);
		usort(
			$out,
			function ( $a, $b ) {
				return strcmp( $a['first_day'] . $a['id'], $b['first_day'] . $b['id'] );
			}
		);
		return $out;
	}

	private static function decorate( array $e ) {
		global $wpdb;
		$e['id']       = (int) $e['id'];
		$e['club_id']  = (int) $e['club_id'];
		$s             = json_decode( (string) $e['settings'], true );
		$e['settings'] = array_merge(
			array(
				'fields'  => array( 'gender' => 'required', 'notes' => 'optional' ),
				'custom'  => array(),
				'minors'  => 'guardian',
				'open'    => 1,
				'roster_confirmed_only' => 0,
				'notify'  => '',
				'request' => array(),
			),
			is_array( $s ) ? $s : array()
		);
		$e['club'] = self::club( $e['club_id'] );
		if ( ! $e['club'] ) {
			// Pending request from a club that isn't on the site yet.
			$r         = $e['settings']['request'];
			$e['club'] = array(
				'id'    => 0,
				'name'  => isset( $r['club_name'] ) ? $r['club_name'] : 'New club',
				'short' => trim( preg_replace( '/^(the\s+)?rotary\s+club\s+of\s+/i', '', isset( $r['club_name'] ) ? $r['club_name'] : '' ) ),
				'slug'  => '',
				'logo'  => ! empty( $r['logo_id'] ) ? (string) wp_get_attachment_image_url( (int) $r['logo_id'], 'medium' ) : '',
			);
		}
		$e['social'] = $e['social_id'] ? (string) wp_get_attachment_image_url( (int) $e['social_id'], 'large' ) : '';
		$e['social'] = $e['social'] ? $e['social'] : (string) $e['social_url'];
		$e['poster'] = $e['social_id'] ? (string) wp_get_attachment_url( (int) $e['social_id'] ) : '';
		$e['poster'] = $e['poster'] ? $e['poster'] : ( $e['poster_url'] ? $e['poster_url'] : $e['social'] );

		$e['roles'] = array();
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . GH_Install::t( 'roles' ) . ' WHERE event_id = %d ORDER BY sort ASC, id ASC', $e['id'] ), ARRAY_A ) as $r ) { // phpcs:ignore
			$r['id']                  = (int) $r['id'];
			$e['roles'][ $r['id'] ] = $r;
		}
		$e['shifts'] = array();
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . GH_Install::t( 'shifts' ) . ' WHERE event_id = %d ORDER BY day ASC, start_time ASC, end_time ASC, id ASC', $e['id'] ), ARRAY_A ) as $s ) { // phpcs:ignore
			$s['id']       = (int) $s['id'];
			$s['role_id']  = (int) $s['role_id'];
			$s['needed']   = max( 0, (int) $s['needed'] );
			$s['role']     = isset( $e['roles'][ $s['role_id'] ] ) ? $e['roles'][ $s['role_id'] ]['name'] : '';
			$s['past']     = GH_Config::is_past_time( $s['day'], $s['end_time'] );
			$s['time']     = $s['start_time'] . '–' . $s['end_time'];
			$e['shifts'][ $s['id'] ] = $s;
		}
		$days            = array_values( array_unique( array_column( $e['shifts'], 'day' ) ) );
		$e['days']       = $days;
		$e['first_day']  = $days ? $days[0] : '';
		$e['last_day']   = $days ? end( $days ) : '';
		$e['dates']      = $days ? GH_Config::range_label( $e['first_day'], $e['last_day'] ) : '';
		$e['multi_role'] = count( $e['roles'] ) > 1;
		$e['over']       = ! $e['shifts'] || ! array_filter( $e['shifts'], function ( $s ) { return ! $s['past']; } );
		$e['open']       = 'live' === $e['status'] && ! $e['over'] && ! empty( $e['settings']['open'] ) && GH_Config::get( 'form_open' );
		$e['url']        = $e['slug'] ? home_url( '/' . $e['slug'] ) : '';
		$e['short_url']  = $e['slug'] ? self::short_host() . '/' . $e['slug'] : '';
		return $e;
	}

	/** "www.gifthelper.co.za" */
	public static function short_host() {
		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		return ( 0 === strpos( $host, 'www.' ) ? '' : 'www.' ) . $host;
	}

	/** "Morning 10:00–13:00", with the role in front when the event has more than one: "Marshal · 06:00–12:00". */
	public static function shift_label( array $e, $shift_id, $with_role = true, $with_date = false ) {
		if ( ! isset( $e['shifts'][ $shift_id ] ) ) {
			return 'Shift no longer listed';
		}
		$s     = $e['shifts'][ $shift_id ];
		$parts = array();
		if ( $with_date ) {
			$parts[] = GH_Config::date_label( $s['day'] );
		}
		if ( $with_role && $e['multi_role'] ) {
			$parts[] = $s['role'];
		}
		$parts[] = trim( ( '' !== $s['label'] ? $s['label'] . ' ' : '' ) . $s['time'] );
		return implode( ' · ', $parts );
	}

	/** Shifts grouped by role, then by day: [ role_id => [ day => shift[] ] ]. */
	public static function by_role_day( array $e ) {
		$out = array();
		foreach ( $e['roles'] as $rid => $r ) {
			$out[ $rid ] = array();
		}
		foreach ( $e['shifts'] as $s ) {
			$out[ $s['role_id'] ][ $s['day'] ][] = $s;
		}
		return array_filter( $out );
	}

	/** True when two shifts on the same day overlap in time. */
	public static function clash( array $a, array $b ) {
		return $a['id'] !== $b['id'] && $a['day'] === $b['day'] && $a['start_time'] < $b['end_time'] && $b['start_time'] < $a['end_time'];
	}

	public static function new_key() {
		$key = '';
		$max = strlen( self::KEY_CHARS ) - 1;
		for ( $i = 0; $i < 6; $i++ ) {
			$key .= self::KEY_CHARS[ random_int( 0, $max ) ];
		}
		return $key;
	}

	/** Public roster link for WhatsApp. */
	public static function roster_url( array $e ) {
		return $e['roster_key'] ? home_url( '/r/' . $e['roster_key'] ) : '';
	}

	public static function new_roster_key( $event_id ) {
		global $wpdb;
		do {
			$key = self::new_key();
		} while ( $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . GH_Install::t( 'events' ) . ' WHERE roster_key = %s', $key ) ) ); // phpcs:ignore
		$wpdb->update( GH_Install::t( 'events' ), array( 'roster_key' => $key ), array( 'id' => (int) $event_id ) );
		self::forget( $event_id );
		return $key;
	}

	public static function save_settings( $event_id, array $changes ) {
		global $wpdb;
		$e = self::get( $event_id );
		if ( ! $e ) {
			return;
		}
		$wpdb->update( GH_Install::t( 'events' ), array( 'settings' => wp_json_encode( array_merge( $e['settings'], $changes ) ) ), array( 'id' => (int) $event_id ) );
		self::forget( $event_id );
	}

	/* ------------------------------------------------------------------ */
	/* Event details from a form (request and edit)                        */
	/* ------------------------------------------------------------------ */

	/**
	 * Reads and checks the event details form.
	 *
	 * @param array $in      Unslashed POST.
	 * @param bool  $is_new  True for a new event request (roles and shifts come from the builder).
	 * @return array [ data, errors ]
	 */
	public static function read_form( array $in, $is_new ) {
		$t = function ( $k, $max ) use ( $in ) {
			return isset( $in[ $k ] ) && is_string( $in[ $k ] ) ? mb_substr( trim( sanitize_text_field( $in[ $k ] ) ), 0, $max ) : '';
		};
		$a = function ( $k, $max ) use ( $in ) {
			return isset( $in[ $k ] ) && is_string( $in[ $k ] ) ? mb_substr( trim( sanitize_textarea_field( $in[ $k ] ) ), 0, $max ) : '';
		};
		$d = array(
			'title'         => $t( 'title', 150 ),
			'venue'         => $t( 'venue', 150 ),
			'area'          => $t( 'area', 150 ),
			'description'   => $a( 'description', 4000 ),
			'why'           => $a( 'why', 3000 ),
			'theme'         => isset( $in['theme'] ) && 'festive' === $in['theme'] ? 'festive' : 'rotary',
			'contact_name'  => $t( 'contact_name', 100 ),
			'contact_email' => sanitize_email( isset( $in['contact_email'] ) ? (string) $in['contact_email'] : '' ),
			'contact_phone' => $t( 'contact_phone', 40 ),
			'fields'        => array(),
			'custom'        => array(),
			'minors'        => isset( $in['minors'] ) && 'adults' === $in['minors'] ? 'adults' : 'guardian',
			'tshirt_sizes'  => array_values( array_intersect( GH_Config::tshirt_sizes(), isset( $in['tshirt_sizes'] ) && is_array( $in['tshirt_sizes'] ) ? array_map( 'strval', $in['tshirt_sizes'] ) : array() ) ),
		);
		foreach ( array_keys( GH_Config::optional_fields() ) as $k ) {
			$v = isset( $in['field'][ $k ] ) ? (string) $in['field'][ $k ] : 'off';
			if ( in_array( $v, array( 'optional', 'required' ), true ) ) {
				$d['fields'][ $k ] = $v;
			}
		}
		for ( $i = 0; $i < 3; $i++ ) {
			$label = isset( $in['custom'][ $i ]['label'] ) ? mb_substr( trim( sanitize_text_field( (string) $in['custom'][ $i ]['label'] ) ), 0, 120 ) : '';
			if ( '' === $label ) {
				continue;
			}
			$type    = isset( $in['custom'][ $i ]['type'] ) && in_array( $in['custom'][ $i ]['type'], array( 'text', 'yesno', 'choice' ), true ) ? $in['custom'][ $i ]['type'] : 'text';
			$options = array();
			if ( 'choice' === $type ) {
				$raw     = isset( $in['custom'][ $i ]['options'] ) ? (string) $in['custom'][ $i ]['options'] : '';
				$options = array_slice( array_values( array_filter( array_map( function ( $o ) { return mb_substr( trim( sanitize_text_field( $o ) ), 0, 60 ); }, explode( ',', $raw ) ) ) ), 0, 20 );
				if ( count( $options ) < 2 ) {
					$type = 'text';
				}
			}
			$d['custom'][] = array(
				'key'      => 'c' . ( $i + 1 ),
				'label'    => $label,
				'type'     => $type,
				'options'  => $options,
				'required' => empty( $in['custom'][ $i ]['required'] ) ? 0 : 1,
			);
		}

		$e = array();
		if ( '' === $d['title'] ) {
			$e['title'] = 'Please give the event a name.';
		}
		if ( '' === $d['venue'] ) {
			$e['venue'] = 'Please say where the event takes place.';
		}
		if ( mb_strlen( $d['description'] ) < 30 ) {
			$e['description'] = 'Please describe the event in a few sentences.';
		}
		if ( isset( $d['fields']['tshirt'] ) && ! $d['tshirt_sizes'] ) {
			$e['tshirt_sizes'] = 'Please tick at least one T-shirt size you can offer, or choose "Don\'t ask" for T-shirt size.';
		}
		if ( '' === $d['contact_name'] ) {
			$e['contact_name'] = 'Please give the contact person\'s name.';
		}
		if ( ! is_email( $d['contact_email'] ) ) {
			$e['contact_email'] = 'Please give a valid email address.';
		}
		if ( ! GH_Config::valid_phone( $d['contact_phone'] ) ) {
			$e['contact_phone'] = 'Please give a valid phone number, for example 082 123 4567.';
		}

		if ( $is_new ) {
			list( $d['roles'], $role_errors ) = self::read_builder( isset( $in['roles'] ) && is_array( $in['roles'] ) ? $in['roles'] : array() );
			if ( $role_errors ) {
				$e['roles'] = implode( ' ', $role_errors );
			}
		}
		return array( $d, $e );
	}

	/**
	 * Roles and shifts from the request form: each role has a first and last day and one or more time slots,
	 * which are repeated on every day in between.
	 *
	 * @return array [ roles[], errors[] ]
	 */
	public static function read_builder( array $roles ) {
		$out    = array();
		$errors = array();
		$count  = 0;
		foreach ( array_slice( $roles, 0, 12 ) as $i => $r ) {
			$name = isset( $r['name'] ) ? mb_substr( trim( sanitize_text_field( (string) $r['name'] ) ), 0, 100 ) : '';
			$desc = isset( $r['description'] ) ? mb_substr( trim( sanitize_textarea_field( (string) $r['description'] ) ), 0, 500 ) : '';
			$from = isset( $r['from'] ) ? (string) $r['from'] : '';
			$to   = isset( $r['to'] ) && '' !== $r['to'] ? (string) $r['to'] : $from;
			$n    = $i + 1;
			if ( '' === $name ) {
				if ( empty( $r['times'] ) || ! array_filter( array_column( (array) $r['times'], 'start' ) ) ) {
					continue; // Empty role row.
				}
				$errors[] = "Role {$n}: please give it a name (for example Volunteer, Marshal or Medal handout).";
				continue;
			}
			$a = DateTimeImmutable::createFromFormat( '!Y-m-d', $from );
			$b = DateTimeImmutable::createFromFormat( '!Y-m-d', $to );
			if ( ! $a || ! $b || $b < $a ) {
				$errors[] = "{$name}: please choose the first and last day.";
				continue;
			}
			if ( $a < new DateTimeImmutable( 'today', GH_Config::tz() ) ) {
				$errors[] = "{$name}: the first day is in the past.";
				continue;
			}
			if ( $a->diff( $b )->days > 60 ) {
				$errors[] = "{$name}: please keep each role to 60 days or fewer.";
				continue;
			}
			$times = array();
			foreach ( array_slice( (array) ( isset( $r['times'] ) ? $r['times'] : array() ), 0, 8 ) as $tm ) {
				$st = isset( $tm['start'] ) ? (string) $tm['start'] : '';
				$en = isset( $tm['end'] ) ? (string) $tm['end'] : '';
				if ( '' === $st && '' === $en ) {
					continue;
				}
				if ( ! preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $st ) || ! preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $en ) || $en <= $st ) {
					$errors[] = "{$name}: each time slot needs a start time and a later end time.";
					continue 2;
				}
				$times[] = array(
					'start'  => $st,
					'end'    => $en,
					'label'  => isset( $tm['label'] ) ? mb_substr( trim( sanitize_text_field( (string) $tm['label'] ) ), 0, 60 ) : '',
					'needed' => max( 1, min( 500, isset( $tm['needed'] ) ? (int) $tm['needed'] : 1 ) ),
				);
			}
			if ( ! $times ) {
				$errors[] = "{$name}: please add at least one time slot.";
				continue;
			}
			$days = array();
			for ( $d = $a; $d <= $b; $d = $d->modify( '+1 day' ) ) {
				$days[] = $d->format( 'Y-m-d' );
			}
			$count += count( $days ) * count( $times );
			$out[]  = array( 'name' => $name, 'description' => $desc, 'from' => $from, 'to' => $to, 'times' => $times, 'days' => $days );
		}
		if ( ! $out && ! $errors ) {
			$errors[] = 'Please add the days and times you need volunteers.';
		}
		if ( $count > 400 ) {
			$errors[] = 'That makes more than 400 shifts. Please shorten the dates or use fewer time slots.';
		}
		return array( $out, $errors );
	}

	/**
	 * Saves a new event request (status pending).
	 *
	 * @param array $d       From read_form().
	 * @param int   $club_id Existing club, or 0 for a club that isn't on the site yet.
	 * @param array $request Requester details: club_name, logo_id, requester, note.
	 * @return int Event id, or 0.
	 */
	public static function create_request( array $d, $club_id, array $request, $social_id ) {
		global $wpdb;
		$ok = $wpdb->insert(
			GH_Install::t( 'events' ),
			array(
				'club_id'       => (int) $club_id,
				'status'        => 'pending',
				'title'         => $d['title'],
				'venue'         => $d['venue'],
				'area'          => $d['area'],
				'description'   => $d['description'],
				'why'           => $d['why'],
				'theme'         => $d['theme'],
				'social_id'     => (int) $social_id,
				'contact_name'  => $d['contact_name'],
				'contact_email' => $d['contact_email'],
				'contact_phone' => $d['contact_phone'],
				'settings'      => wp_json_encode(
					array(
						'fields'  => $d['fields'],
						'custom'  => $d['custom'],
						'minors'  => $d['minors'],
						'tshirt_sizes' => $d['tshirt_sizes'],
						'open'    => 1,
						'request' => $request,
					)
				),
				'created_by'    => get_current_user_id(),
				'created_at'    => current_time( 'mysql' ),
			)
		);
		if ( ! $ok ) {
			return 0;
		}
		$event_id = (int) $wpdb->insert_id;
		foreach ( $d['roles'] as $i => $r ) {
			$wpdb->insert( GH_Install::t( 'roles' ), array( 'event_id' => $event_id, 'name' => $r['name'], 'description' => $r['description'], 'sort' => $i ) );
			$role_id = (int) $wpdb->insert_id;
			foreach ( $r['days'] as $day ) {
				foreach ( $r['times'] as $tm ) {
					$wpdb->insert(
						GH_Install::t( 'shifts' ),
						array( 'event_id' => $event_id, 'role_id' => $role_id, 'day' => $day, 'start_time' => $tm['start'], 'end_time' => $tm['end'], 'label' => $tm['label'], 'needed' => $tm['needed'] )
					);
				}
			}
		}
		return $event_id;
	}

	/** Saves edited details of an existing event. */
	public static function update_details( $event_id, array $d, $social_id = null ) {
		global $wpdb;
		$row = array(
			'title'         => $d['title'],
			'venue'         => $d['venue'],
			'area'          => $d['area'],
			'description'   => $d['description'],
			'why'           => $d['why'],
			'theme'         => $d['theme'],
			'contact_name'  => $d['contact_name'],
			'contact_email' => $d['contact_email'],
			'contact_phone' => $d['contact_phone'],
		);
		if ( null !== $social_id ) {
			$row['social_id'] = (int) $social_id;
		}
		$wpdb->update( GH_Install::t( 'events' ), $row, array( 'id' => (int) $event_id ) );
		self::forget( $event_id );
		self::save_settings( $event_id, array( 'fields' => $d['fields'], 'custom' => $d['custom'], 'minors' => $d['minors'], 'tshirt_sizes' => $d['tshirt_sizes'] ) );
	}

	/* ------------------------------------------------------------------ */
	/* Approval                                                            */
	/* ------------------------------------------------------------------ */

	/**
	 * Approves a pending event: creates the club if needed, gives the event its address and roster link,
	 * and makes sure the contact person has a coordinator login for the club.
	 *
	 * @param string $club_slug For a new club: the letters its event addresses start with.
	 * @return true|string True, or an error message.
	 */
	public static function approve( $event_id, $club_slug = '' ) {
		global $wpdb;
		$e = self::get( $event_id );
		if ( ! $e || 'pending' !== $e['status'] ) {
			return 'This event is not waiting for approval.';
		}
		$club_id = $e['club_id'];
		if ( ! $club_id ) {
			$slug = strtolower( preg_replace( '/[^A-Za-z]/', '', (string) $club_slug ) );
			if ( strlen( $slug ) < 3 || strlen( $slug ) > 16 ) {
				return 'The web address letters must be 3 to 16 letters (a–z only).';
			}
			if ( self::club_slug_taken( $slug ) ) {
				return 'Another club already uses "' . $slug . '". Please choose different letters.';
			}
			$r = $e['settings']['request'];
			$wpdb->insert(
				GH_Install::t( 'clubs' ),
				array(
					'name'       => isset( $r['club_name'] ) ? $r['club_name'] : 'Rotary Club',
					'slug'       => $slug,
					'logo_id'    => isset( $r['logo_id'] ) ? (int) $r['logo_id'] : 0,
					'next_seq'   => 1,
					'created_at' => current_time( 'mysql' ),
				)
			);
			$club_id = (int) $wpdb->insert_id;
			if ( ! $club_id ) {
				return 'The club could not be saved. Please try again.';
			}
		} elseif ( ! empty( $e['settings']['request']['logo_id'] ) ) {
			// An existing club sent a new logo with this request.
			$wpdb->update( GH_Install::t( 'clubs' ), array( 'logo_id' => (int) $e['settings']['request']['logo_id'] ), array( 'id' => $club_id ) );
		}
		$club = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . GH_Install::t( 'clubs' ) . ' WHERE id = %d', $club_id ), ARRAY_A ); // phpcs:ignore
		$seq  = max( 1, (int) $club['next_seq'] );
		while ( $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . GH_Install::t( 'events' ) . ' WHERE slug = %s', $club['slug'] . $seq ) ) ) { // phpcs:ignore
			$seq++;
		}
		$wpdb->update( GH_Install::t( 'clubs' ), array( 'next_seq' => $seq + 1 ), array( 'id' => $club_id ) );
		$wpdb->update(
			GH_Install::t( 'events' ),
			array(
				'club_id'     => $club_id,
				'slug'        => $club['slug'] . $seq,
				'status'      => 'live',
				'approved_at' => current_time( 'mysql' ),
				'approved_by' => get_current_user_id(),
			),
			array( 'id' => $e['id'] )
		);
		self::forget( $e['id'] );
		self::new_roster_key( $e['id'] );

		$e    = self::get( $e['id'] );
		$user = self::ensure_coordinator( $e['contact_email'], $e['contact_name'], $club_id );
		GH_Mailer::event_approved( $e, $user );
		return true;
	}

	public static function reject( $event_id, $reason ) {
		global $wpdb;
		$e = self::get( $event_id );
		if ( ! $e || 'pending' !== $e['status'] ) {
			return;
		}
		$wpdb->update( GH_Install::t( 'events' ), array( 'status' => 'rejected', 'admin_note' => $reason ), array( 'id' => $e['id'] ) );
		self::forget( $e['id'] );
		GH_Mailer::event_rejected( self::get( $e['id'] ), $reason );
	}

	/**
	 * Finds or creates the WordPress user for a club's contact person and links them to the club.
	 *
	 * @return array [ WP_User|null, bool created ]
	 */
	public static function ensure_coordinator( $email, $name, $club_id ) {
		$user    = get_user_by( 'email', $email );
		$created = false;
		if ( ! $user ) {
			$parts = preg_split( '/\s+/', trim( (string) $name ), 2 );
			$login = sanitize_user( strtolower( strstr( $email, '@', true ) ), true );
			$login = $login ? $login : 'coordinator';
			$base  = $login;
			$i     = 2;
			while ( username_exists( $login ) ) {
				$login = $base . $i++;
			}
			$uid = wp_insert_user(
				array(
					'user_login'   => $login,
					'user_email'   => $email,
					'user_pass'    => wp_generate_password( 24, true, true ),
					'first_name'   => isset( $parts[0] ) ? $parts[0] : '',
					'last_name'    => isset( $parts[1] ) ? $parts[1] : '',
					'display_name' => trim( (string) $name ),
					'role'         => 'gh_coordinator',
				)
			);
			if ( is_wp_error( $uid ) ) {
				return array( null, false );
			}
			$user    = get_user_by( 'id', $uid );
			$created = true;
		} elseif ( ! user_can( $user, GH_Config::CAP ) ) {
			$user->add_role( 'gh_coordinator' );
		}
		self::add_user_club( $user->ID, $club_id );
		return array( $user, $created );
	}

	/* ------------------------------------------------------------------ */
	/* Editing shifts after approval                                       */
	/* ------------------------------------------------------------------ */

	/** Number of sign-ups that list a shift. */
	public static function shift_use( $shift_id ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . GH_Install::t( 'signup_shifts' ) . ' WHERE shift_id = %d', (int) $shift_id ) ); // phpcs:ignore
	}

	/**
	 * Saves the shift table on the Event details tab.
	 *
	 * @return string[] Messages for shifts that could not be changed.
	 */
	public static function save_shifts( array $e, array $in ) {
		global $wpdb;
		$notes = array();
		foreach ( $e['shifts'] as $sid => $s ) {
			$row = isset( $in['shift'][ $sid ] ) && is_array( $in['shift'][ $sid ] ) ? $in['shift'][ $sid ] : null;
			if ( ! $row ) {
				continue;
			}
			if ( ! empty( $row['delete'] ) ) {
				if ( self::shift_use( $sid ) ) {
					$notes[] = GH_Events::shift_label( $e, $sid, true, true ) . ' has volunteers, so it was kept. Remove them from it first.';
				} else {
					$wpdb->delete( GH_Install::t( 'shifts' ), array( 'id' => $sid ) );
				}
				continue;
			}
			$wpdb->update(
				GH_Install::t( 'shifts' ),
				array(
					'needed' => max( 0, min( 500, (int) ( isset( $row['needed'] ) ? $row['needed'] : $s['needed'] ) ) ),
					'label'  => mb_substr( sanitize_text_field( isset( $row['label'] ) ? (string) $row['label'] : $s['label'] ), 0, 60 ),
				),
				array( 'id' => $sid )
			);
		}
		foreach ( $e['roles'] as $rid => $r ) {
			if ( isset( $in['role'][ $rid ]['name'] ) && '' !== trim( (string) $in['role'][ $rid ]['name'] ) ) {
				$wpdb->update(
					GH_Install::t( 'roles' ),
					array(
						'name'        => mb_substr( sanitize_text_field( (string) $in['role'][ $rid ]['name'] ), 0, 100 ),
						'description' => mb_substr( sanitize_textarea_field( (string) ( isset( $in['role'][ $rid ]['description'] ) ? $in['role'][ $rid ]['description'] : '' ) ), 0, 500 ),
					),
					array( 'id' => $rid )
				);
			}
		}
		// New shifts.
		if ( ! empty( $in['new_roles'] ) && is_array( $in['new_roles'] ) ) {
			list( $roles, $errors ) = self::read_builder( $in['new_roles'] );
			$notes                  = array_merge( $notes, array_filter( $errors, function ( $m ) { return 0 !== strpos( $m, 'Please add the days' ); } ) );
			foreach ( $roles as $r ) {
				$role_id = 0;
				foreach ( $e['roles'] as $rid => $old ) {
					if ( 0 === strcasecmp( $old['name'], $r['name'] ) ) {
						$role_id = $rid;
					}
				}
				if ( ! $role_id ) {
					$wpdb->insert( GH_Install::t( 'roles' ), array( 'event_id' => $e['id'], 'name' => $r['name'], 'description' => $r['description'], 'sort' => count( $e['roles'] ) ) );
					$role_id = (int) $wpdb->insert_id;
				}
				foreach ( $r['days'] as $day ) {
					foreach ( $r['times'] as $tm ) {
						$wpdb->insert(
							GH_Install::t( 'shifts' ),
							array( 'event_id' => $e['id'], 'role_id' => $role_id, 'day' => $day, 'start_time' => $tm['start'], 'end_time' => $tm['end'], 'label' => $tm['label'], 'needed' => $tm['needed'] )
						);
					}
				}
			}
		}
		// Roles left with no shifts are removed.
		$used = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT role_id FROM ' . GH_Install::t( 'shifts' ) . ' WHERE event_id = %d', $e['id'] ) ) ); // phpcs:ignore
		foreach ( (array) $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM ' . GH_Install::t( 'roles' ) . ' WHERE event_id = %d', $e['id'] ) ) as $rid ) { // phpcs:ignore
			if ( ! in_array( (int) $rid, $used, true ) ) {
				$wpdb->delete( GH_Install::t( 'roles' ), array( 'id' => (int) $rid ) );
			}
		}
		self::forget( $e['id'] );
		return $notes;
	}
}
