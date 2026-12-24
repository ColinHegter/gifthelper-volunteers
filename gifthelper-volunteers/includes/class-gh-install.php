<?php
/**
 * Database tables, roles, and the one-time move of the 2026 gift-wrapping data into the multi-event tables.
 *
 * Tables (prefix + name):
 *   gh_clubs          Rotary clubs that use the site.
 *   gh_events         One row per event; slug is the web address (kloof1, kloof2 …).
 *   gh_roles          Volunteer roles within an event (Marshal, Medal handout …). Every event has at least one.
 *   gh_shifts         Date + start/end time + number needed, for one role.
 *   gh_people         One row per volunteer (by email), kept across events, with their contact preference.
 *   gh_signups        A person's sign-up for one event.
 *   gh_signup_shifts  Shifts a sign-up is available for (avail) and booked for (confirmed).
 *   gh_appeals        Which past volunteers were sent an appeal for which event.
 *   gh_partners       Companies interested in, or taking part in, the thank-you partner programme.
 * The version 1 table gh_volunteers is left as it was, as a backup.
 */

defined( 'ABSPATH' ) || exit;

class GH_Install {

	public static function t( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'gh_' . $name;
	}

	/** Version 1 table. */
	public static function table() {
		return self::t( 'volunteers' );
	}

	public static function activate() {
		self::create_tables();
		self::add_roles();
		self::create_page();
		self::migrate_v1();
		update_option( 'gh_db_version', GH_VERSION );
	}

	public static function maybe_upgrade() {
		if ( get_option( 'gh_db_version' ) !== GH_VERSION ) {
			self::create_tables();
			self::add_roles();
			self::migrate_v1();
			update_option( 'gh_db_version', GH_VERSION );
		}
	}

	private static function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();

		dbDelta(
			'CREATE TABLE ' . self::t( 'clubs' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(150) NOT NULL,
			slug varchar(20) NOT NULL,
			logo_id bigint(20) unsigned NOT NULL DEFAULT 0,
			logo_url varchar(255) NOT NULL DEFAULT '',
			next_seq int(11) NOT NULL DEFAULT 1,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY slug (slug)
		) {$c};"
		);

		dbDelta(
			'CREATE TABLE ' . self::t( 'events' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			club_id bigint(20) unsigned NOT NULL DEFAULT 0,
			slug varchar(30) NULL,
			status varchar(20) NOT NULL DEFAULT 'pending',
			title varchar(150) NOT NULL,
			venue varchar(150) NOT NULL DEFAULT '',
			area varchar(150) NOT NULL DEFAULT '',
			description text NULL,
			why text NULL,
			theme varchar(20) NOT NULL DEFAULT 'rotary',
			social_id bigint(20) unsigned NOT NULL DEFAULT 0,
			social_url varchar(255) NOT NULL DEFAULT '',
			poster_url varchar(255) NOT NULL DEFAULT '',
			contact_name varchar(100) NOT NULL DEFAULT '',
			contact_email varchar(190) NOT NULL DEFAULT '',
			contact_phone varchar(40) NOT NULL DEFAULT '',
			settings longtext NULL,
			roster_key varchar(16) NULL,
			admin_note text NULL,
			created_by bigint(20) unsigned NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			approved_at datetime NULL,
			approved_by bigint(20) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			UNIQUE KEY slug (slug),
			UNIQUE KEY roster_key (roster_key),
			KEY club_id (club_id),
			KEY status (status)
		) {$c};"
		);

		dbDelta(
			'CREATE TABLE ' . self::t( 'roles' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			event_id bigint(20) unsigned NOT NULL,
			name varchar(100) NOT NULL,
			description text NULL,
			sort int(11) NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			KEY event_id (event_id)
		) {$c};"
		);

		dbDelta(
			'CREATE TABLE ' . self::t( 'shifts' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			event_id bigint(20) unsigned NOT NULL,
			role_id bigint(20) unsigned NOT NULL,
			day date NOT NULL,
			start_time char(5) NOT NULL,
			end_time char(5) NOT NULL,
			label varchar(60) NOT NULL DEFAULT '',
			needed int(11) NOT NULL DEFAULT 1,
			PRIMARY KEY  (id),
			KEY event_id (event_id)
		) {$c};"
		);

		dbDelta(
			'CREATE TABLE ' . self::t( 'people' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			email varchar(190) NOT NULL,
			first_name varchar(100) NOT NULL,
			last_name varchar(100) NOT NULL,
			phone varchar(40) NOT NULL DEFAULT '',
			age_group varchar(20) NOT NULL DEFAULT '',
			gender varchar(20) NOT NULL DEFAULT '',
			contact_pref varchar(10) NOT NULL DEFAULT '',
			contact_clubs varchar(255) NOT NULL DEFAULT '',
			pref_at datetime NULL,
			created_at datetime NOT NULL,
			updated_at datetime NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY email (email)
		) {$c};"
		);

		dbDelta(
			'CREATE TABLE ' . self::t( 'signups' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			event_id bigint(20) unsigned NOT NULL,
			person_id bigint(20) unsigned NOT NULL,
			status varchar(20) NOT NULL DEFAULT 'active',
			status_changed_at datetime NULL,
			confirmed tinyint(1) NOT NULL DEFAULT 0,
			review_flag tinyint(1) NOT NULL DEFAULT 0,
			notes text NULL,
			coord_notes text NULL,
			answers longtext NULL,
			volunteer_ack tinyint(1) NOT NULL DEFAULT 0,
			privacy_ack tinyint(1) NOT NULL DEFAULT 0,
			guardian_ack tinyint(1) NOT NULL DEFAULT 0,
			email_sent tinyint(1) NOT NULL DEFAULT 0,
			confirm_sent_at datetime NULL,
			confirm_sent_slots text NULL,
			attended tinyint(1) NULL,
			thanked_at datetime NULL,
			badge_no int(11) NOT NULL DEFAULT 0,
			legacy_id bigint(20) unsigned NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			updated_at datetime NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY event_person (event_id,person_id),
			KEY person_id (person_id)
		) {$c};"
		);

		dbDelta(
			'CREATE TABLE ' . self::t( 'signup_shifts' ) . " (
			signup_id bigint(20) unsigned NOT NULL,
			shift_id bigint(20) unsigned NOT NULL,
			avail tinyint(1) NOT NULL DEFAULT 1,
			confirmed tinyint(1) NOT NULL DEFAULT 0,
			PRIMARY KEY  (signup_id,shift_id),
			KEY shift_id (shift_id)
		) {$c};"
		);

		dbDelta(
			'CREATE TABLE ' . self::t( 'appeals' ) . " (
			event_id bigint(20) unsigned NOT NULL,
			person_id bigint(20) unsigned NOT NULL,
			sent_at datetime NOT NULL,
			PRIMARY KEY  (event_id,person_id)
		) {$c};"
		);

		dbDelta(
			'CREATE TABLE ' . self::t( 'partners' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			status varchar(20) NOT NULL DEFAULT 'pending',
			company varchar(150) NOT NULL,
			website varchar(255) NOT NULL DEFAULT '',
			logo_id bigint(20) unsigned NOT NULL DEFAULT 0,
			contact_name varchar(100) NOT NULL DEFAULT '',
			position varchar(100) NOT NULL DEFAULT '',
			contact_email varchar(190) NOT NULL DEFAULT '',
			contact_phone varchar(40) NOT NULL DEFAULT '',
			message text NULL,
			offer_title varchar(150) NOT NULL DEFAULT '',
			offer_details text NULL,
			badge_level tinyint(3) unsigned NOT NULL DEFAULT 0,
			quantity int(11) NOT NULL DEFAULT 0,
			area_type varchar(10) NOT NULL DEFAULT 'national',
			area_text varchar(200) NOT NULL DEFAULT '',
			starts_on date NULL,
			ends_on date NULL,
			provider varchar(150) NOT NULL DEFAULT '',
			limits text NULL,
			own_codes varchar(10) NOT NULL DEFAULT '',
			admin_note text NULL,
			created_at datetime NOT NULL,
			approved_at datetime NULL,
			PRIMARY KEY  (id),
			KEY status (status)
		) {$c};"
		);
	}

	private static function add_roles() {
		$admin = get_role( 'administrator' );
		if ( $admin ) {
			$admin->add_cap( GH_Config::CAP );
			$admin->add_cap( GH_Config::DISTRICT_CAP );
		}
		if ( ! get_role( 'gh_coordinator' ) ) {
			add_role( 'gh_coordinator', 'Club Volunteer Coordinator', array( 'read' => true, GH_Config::CAP => true ) );
		}
		if ( ! get_role( 'gh_district' ) ) {
			add_role( 'gh_district', 'District Gift Helper Admin', array( 'read' => true, GH_Config::CAP => true, GH_Config::DISTRICT_CAP => true ) );
		}
	}

	/** Creates the "Volunteer Sign-up" page on first activation (kept so old links to /volunteer/ still work). */
	private static function create_page() {
		$pid = (int) GH_Config::get( 'page_id' );
		if ( $pid && get_post( $pid ) ) {
			return;
		}
		$page_id = wp_insert_post(
			array(
				'post_title'   => 'Volunteer with Rotary',
				'post_name'    => 'volunteer',
				'post_content' => '',
				'post_status'  => 'publish',
				'post_type'    => 'page',
			)
		);
		if ( $page_id && ! is_wp_error( $page_id ) ) {
			GH_Config::set( array( 'page_id' => (int) $page_id ) );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Moving the 2026 gift-wrapping data (version 1) into the new tables  */
	/* ------------------------------------------------------------------ */

	public static function migrate_v1() {
		global $wpdb;
		if ( get_option( 'gh_v1_migrated' ) ) {
			return;
		}
		$old = self::table();
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $old ) ) !== $old ) { // phpcs:ignore
			update_option( 'gh_v1_migrated', 'none' );
			return;
		}
		$v1   = get_option( 'gh_settings', array() );
		$v1   = is_array( $v1 ) ? $v1 : array();
		$now  = current_time( 'mysql' );
		$url  = GH_URL;

		// Club.
		$wpdb->insert(
			self::t( 'clubs' ),
			array( 'name' => 'Rotary Club of Kloof', 'slug' => 'kloof', 'logo_url' => $url . 'assets/logo-blue-gold.png', 'next_seq' => 2, 'created_at' => $now )
		);
		$club_id = (int) $wpdb->insert_id;

		// Event, keeping the roster link that was shared on WhatsApp.
		$pr  = get_option( 'gh_public_roster', array() );
		$key = is_array( $pr ) && ! empty( $pr['key'] ) ? (string) $pr['key'] : GH_Events::new_key();
		$venue = ! empty( $v1['venue'] ) ? $v1['venue'] : 'Hillcrest Corner';
		$wpdb->insert(
			self::t( 'events' ),
			array(
				'club_id'       => $club_id,
				'slug'          => 'kloof1',
				'status'        => 'live',
				'title'         => 'Christmas Gift Wrapping 2026',
				'venue'         => $venue,
				'area'          => 'Hillcrest, KwaZulu-Natal',
				'description'   => "Help us spread Christmas cheer! The Rotary Club of Kloof runs a festive gift-wrapping station at {$venue}. Shoppers bring their gifts to our wrapping station and, in return, make a donation of their choice. Every rand raised goes to Rotary Club of Kloof projects that help people in need in our local community.",
				'why'           => "Everyone at the wrapping station is a volunteer: no Rotary member or volunteer is paid, and 100% of the funds raised go to projects that support people in need in our community.\n\nNo experience needed. If you can fold paper and share a smile, you can help. We'll show you how. Join for one shift or as many as you like.",
				'theme'         => 'festive',
				'social_url'    => $url . 'assets/poster-og.jpg',
				'poster_url'    => $url . 'assets/poster.jpg',
				'contact_name'  => isset( $v1['contact_name'] ) ? (string) $v1['contact_name'] : '',
				'contact_email' => ! empty( $v1['contact_email'] ) ? (string) $v1['contact_email'] : ( isset( $v1['notify_email'] ) ? (string) $v1['notify_email'] : '' ),
				'contact_phone' => isset( $v1['contact_phone'] ) ? (string) $v1['contact_phone'] : '',
				'settings'      => wp_json_encode(
					array(
						'fields'       => array( 'gender' => 'required', 'notes' => 'optional' ),
						'custom'       => array(),
						'minors'       => 'guardian',
						'open'         => ! isset( $v1['form_open'] ) || ! empty( $v1['form_open'] ) ? 1 : 0,
						'roster_confirmed_only' => is_array( $pr ) && ! empty( $pr['confirmed'] ) ? 1 : 0,
						'notify'       => isset( $v1['notify_email'] ) ? (string) $v1['notify_email'] : '',
					)
				),
				'roster_key'    => $key,
				'created_at'    => $now,
				'approved_at'   => $now,
			)
		);
		$event_id = (int) $wpdb->insert_id;

		$wpdb->insert( self::t( 'roles' ), array( 'event_id' => $event_id, 'name' => 'Gift wrapper', 'description' => '', 'sort' => 0 ) );
		$role_id = (int) $wpdb->insert_id;

		$target = ! empty( $v1['target'] ) ? max( 1, (int) $v1['target'] ) : 4;
		$times  = array(
			'morning'   => array( '10:00', '13:00', 'Morning' ),
			'afternoon' => array( '13:00', '16:00', 'Afternoon' ),
			'late'      => array( '16:00', '18:00', 'Late afternoon' ),
		);
		$map = array(); // "2026-12-16|morning" => shift id.
		for ( $d = new DateTimeImmutable( '2026-12-16' ); $d <= new DateTimeImmutable( '2026-12-24' ); $d = $d->modify( '+1 day' ) ) {
			foreach ( $times as $k => $t ) {
				$wpdb->insert(
					self::t( 'shifts' ),
					array( 'event_id' => $event_id, 'role_id' => $role_id, 'day' => $d->format( 'Y-m-d' ), 'start_time' => $t[0], 'end_time' => $t[1], 'label' => $t[2], 'needed' => $target )
				);
				$map[ $d->format( 'Y-m-d' ) . '|' . $k ] = (int) $wpdb->insert_id;
			}
		}

		// Volunteers. Their consent covered this project only, so no contact preference is set: they get no appeals until they say yes.
		$rows = $wpdb->get_results( "SELECT * FROM {$old} ORDER BY id ASC", ARRAY_A ); // phpcs:ignore
		foreach ( (array) $rows as $r ) {
			$email     = strtolower( trim( (string) $r['email'] ) );
			$person_id = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::t( 'people' ) . ' WHERE email = %s', $email ) ); // phpcs:ignore
			$person    = array(
				'email'      => $email,
				'first_name' => $r['first_name'],
				'last_name'  => $r['last_name'],
				'phone'      => $r['phone'],
				'age_group'  => $r['age_group'],
				'gender'     => $r['gender'],
				'created_at' => $r['created_at'],
				'updated_at' => $r['updated_at'],
			);
			if ( $person_id ) {
				$wpdb->update( self::t( 'people' ), $person, array( 'id' => $person_id ) );
			} else {
				$wpdb->insert( self::t( 'people' ), $person );
				$person_id = (int) $wpdb->insert_id;
			}
			if ( ! $person_id ) {
				continue;
			}
			$slots = function ( $csv ) use ( $map ) {
				$out = array();
				foreach ( array_filter( explode( ',', (string) $csv ) ) as $k ) {
					if ( isset( $map[ $k ] ) ) {
						$out[] = $map[ $k ];
					}
				}
				return $out;
			};
			$wpdb->insert(
				self::t( 'signups' ),
				array(
					'event_id'           => $event_id,
					'person_id'          => $person_id,
					'status'             => 'inactive' === $r['status'] ? 'inactive' : 'active',
					'status_changed_at'  => $r['status_changed_at'],
					'confirmed'          => (int) $r['confirmed'],
					'review_flag'        => (int) $r['review_flag'],
					'notes'              => (string) $r['notes'],
					'coord_notes'        => (string) $r['coord_notes'],
					'answers'            => '{}',
					'volunteer_ack'      => (int) $r['volunteer_ack'],
					'privacy_ack'        => (int) $r['privacy_ack'],
					'guardian_ack'       => (int) $r['guardian_ack'],
					'email_sent'         => (int) $r['email_sent'],
					'confirm_sent_at'    => $r['confirm_sent_at'],
					'confirm_sent_slots' => implode( ',', $slots( $r['confirm_sent_slots'] ) ),
					'legacy_id'          => (int) $r['id'],
					'created_at'         => $r['created_at'],
					'updated_at'         => $r['updated_at'],
				)
			);
			$signup_id = (int) $wpdb->insert_id;
			if ( ! $signup_id ) {
				continue;
			}
			$avail = array();
			foreach ( array_filter( explode( ',', (string) $r['dates'] ) ) as $d ) {
				foreach ( array_filter( explode( ',', (string) $r['shifts'] ) ) as $s ) {
					if ( isset( $map[ $d . '|' . $s ] ) ) {
						$avail[] = $map[ $d . '|' . $s ];
					}
				}
			}
			$booked = $r['confirmed'] ? $slots( $r['confirmed_slots'] ) : array();
			foreach ( array_unique( array_merge( $avail, $booked ) ) as $sid ) {
				$wpdb->insert(
					self::t( 'signup_shifts' ),
					array( 'signup_id' => $signup_id, 'shift_id' => $sid, 'avail' => in_array( $sid, $avail, true ) ? 1 : 0, 'confirmed' => in_array( $sid, $booked, true ) ? 1 : 0 )
				);
			}
		}

		// Existing coordinators become Kloof's coordinators.
		foreach ( get_users( array( 'role' => 'gh_coordinator', 'fields' => 'ID' ) ) as $uid ) {
			GH_Events::add_user_club( (int) $uid, $club_id );
		}

		update_option( 'gh_v1_migrated', $now );
	}
}
