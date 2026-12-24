<?php
/**
 * STAGING ONLY: sample clubs, events, volunteers and logins for testing Gift Helper version 2.
 * Run once after the plugin is active (the Playground blueprint does this).
 */

if ( ! class_exists( 'GH_Events' ) || get_option( 'gh_staging_seeded' ) ) {
	return;
}
global $wpdb;
$t   = function ( $n ) {
	return GH_Install::t( $n );
};
$now = current_time( 'mysql' );
$url = GH_URL;

GH_Config::set( array( 'admin_email' => 'admin@gifthelper.co.za', 'from_email' => 'thankyou@gifthelper.co.za' ) );

/** Creates a live event directly (no request or approval). $roles: [ name, description, days[], times[ [label,start,end,needed] ] ]. */
$make_event = function ( $club_id, $slug, $title, $venue, $area, $desc, $why, $theme, $roles, $fields, $minors, $contact, $social = '' ) use ( $wpdb, $t, $now ) {
	$wpdb->insert(
		$t( 'events' ),
		array(
			'club_id' => $club_id, 'slug' => $slug, 'status' => 'live', 'title' => $title, 'venue' => $venue, 'area' => $area,
			'description' => $desc, 'why' => $why, 'theme' => $theme, 'social_url' => $social, 'poster_url' => $social,
			'contact_name' => $contact[0], 'contact_email' => $contact[1], 'contact_phone' => $contact[2],
			'settings' => wp_json_encode( array( 'fields' => $fields, 'custom' => array(), 'minors' => $minors, 'open' => 1 ) ),
			'roster_key' => GH_Events::new_key(), 'created_at' => $now, 'approved_at' => $now,
		)
	);
	$event_id = (int) $wpdb->insert_id;
	$ids      = array();
	foreach ( $roles as $i => $r ) {
		$wpdb->insert( $t( 'roles' ), array( 'event_id' => $event_id, 'name' => $r[0], 'description' => $r[1], 'sort' => $i ) );
		$role_id = (int) $wpdb->insert_id;
		foreach ( $r[2] as $day ) {
			foreach ( $r[3] as $tm ) {
				$wpdb->insert( $t( 'shifts' ), array( 'event_id' => $event_id, 'role_id' => $role_id, 'day' => $day, 'start_time' => $tm[1], 'end_time' => $tm[2], 'label' => $tm[0], 'needed' => $tm[3] ) );
				$ids[] = (int) $wpdb->insert_id;
			}
		}
	}
	return array( $event_id, $ids );
};

/** A person (by email) with a contact preference. */
$person = function ( $first, $last, $email, $age, $gender, $pref, $clubs = '' ) use ( $wpdb, $t, $now ) {
	$wpdb->insert( $t( 'people' ), array( 'email' => $email, 'first_name' => $first, 'last_name' => $last, 'phone' => '082 555 0' . wp_rand( 100, 999 ), 'age_group' => $age, 'gender' => $gender, 'contact_pref' => $pref, 'contact_clubs' => $clubs, 'pref_at' => $pref ? $now : null, 'created_at' => $now ) );
	return (int) $wpdb->insert_id;
};

/** A sign-up: available for $avail shifts, booked for $booked (confirmed if any). */
$signup = function ( $event_id, $person_id, $avail, $booked = array(), $sent = false, $answers = array() ) use ( $wpdb, $t, $now ) {
	$wpdb->insert(
		$t( 'signups' ),
		array(
			'event_id' => $event_id, 'person_id' => $person_id, 'status' => 'active', 'confirmed' => $booked ? 1 : 0,
			'answers' => wp_json_encode( $answers ), 'volunteer_ack' => 1, 'privacy_ack' => 1, 'email_sent' => 1,
			'confirm_sent_at' => $sent ? $now : null, 'confirm_sent_slots' => $sent ? implode( ',', $booked ) : '', 'created_at' => $now,
		)
	);
	$id = (int) $wpdb->insert_id;
	foreach ( array_unique( array_merge( $avail, $booked ) ) as $sid ) {
		$wpdb->insert( $t( 'signup_shifts' ), array( 'signup_id' => $id, 'shift_id' => $sid, 'avail' => in_array( $sid, $avail, true ) ? 1 : 0, 'confirmed' => in_array( $sid, $booked, true ) ? 1 : 0 ) );
	}
};

$days = function ( $from, $n ) {
	$out = array();
	for ( $i = 0; $i < $n; $i++ ) {
		$out[] = gmdate( 'Y-m-d', strtotime( $from . ' +' . $i . ' days' ) );
	}
	return $out;
};

// Clubs.
$wpdb->insert( $t( 'clubs' ), array( 'name' => 'Rotary Club of Kloof', 'slug' => 'kloof', 'logo_url' => $url . 'assets/logo-blue-gold.png', 'next_seq' => 4, 'created_at' => $now ) );
$kloof = (int) $wpdb->insert_id;
$wpdb->insert( $t( 'clubs' ), array( 'name' => 'Rotary Club of Hillcrest', 'slug' => 'hillcrest', 'logo_url' => $url . 'assets/district-logo.png', 'next_seq' => 3, 'created_at' => $now ) );
$hill = (int) $wpdb->insert_id;

// 1. A finished event, to try the thank-you email: Christmas Gift Wrapping 2026.
list( $gw, $gw_s ) = $make_event(
	$kloof, 'kloof1', 'Christmas Gift Wrapping 2026', 'Hillcrest Corner', 'Hillcrest, KwaZulu-Natal',
	"Shoppers bring their gifts to our wrapping station at Hillcrest Corner and, in return, make a donation of their choice. Every rand raised goes to Rotary Club of Kloof projects that help people in need in our local community.",
	"No experience needed. If you can fold paper and share a smile, you can help.",
	'festive',
	array( array( 'Gift wrapper', '', $days( '2026-12-16', 9 ), array( array( 'Morning', '10:00', '13:00', 4 ), array( 'Afternoon', '13:00', '16:00', 4 ), array( 'Late afternoon', '16:00', '18:00', 4 ) ) ) ),
	array( 'gender' => 'required', 'notes' => 'optional' ), 'guardian', array( 'Colin Hegter', 'colin@example.com', '082 000 0000' ), $url . 'assets/poster-og.jpg'
);

// 2. A sports event with several roles: Comrades Marathon Marshals.
$race = gmdate( 'Y' ) . '-06-14';
if ( strtotime( $race ) < time() ) {
	$race = ( (int) gmdate( 'Y' ) + 1 ) . '-06-14';
}
$eve = gmdate( 'Y-m-d', strtotime( $race . ' -1 day' ) );
list( $cm, $cm_s ) = $make_event(
	$hill, 'hillcrest1', 'Comrades Marathon Marshals', 'Cowies Hill', 'Pinetown, KwaZulu-Natal',
	"The Comrades Marathon passes Cowies Hill, and the Rotary Club of Hillcrest marshals this stretch of the route, runs a water table and cheers the runners on.",
	"Be part of the world's greatest ultramarathon.\n\nA great way to earn community-service hours.",
	'rotary',
	array(
		array( 'Marshal', 'Keep runners and spectators safe on the route', array( $race ), array( array( 'Full day', '05:00', '14:00', 20 ) ) ),
		array( 'Water table', 'Hand out water and cooldrinks', array( $race ), array( array( 'Early', '05:00', '09:30', 8 ), array( 'Late', '09:30', '14:00', 8 ) ) ),
		array( 'Set-up crew', 'Set up the tables and barriers the day before', array( $eve ), array( array( '', '14:00', '17:00', 5 ) ) ),
	),
	array( 'gender' => 'optional', 'tshirt' => 'required', 'emergency' => 'required', 'notes' => 'optional' ), 'adults', array( 'Pat Marshal', 'pat@example.com', '082 999 8888' )
);

// 3. A simple one-day event: Library Book Sale.
$sale = gmdate( 'Y-m-d', strtotime( '+45 days' ) );
list( $bs, $bs_s ) = $make_event(
	$kloof, 'kloof2', 'Library Book Sale', 'Kloof Library Hall', 'Kloof',
	"Our annual book sale raises funds for school libraries in the Upper Highway. Help set out books, serve customers and pack up.",
	'', 'rotary',
	array( array( 'Volunteer', '', array( $sale ), array( array( '', '08:00', '13:00', 10 ) ) ) ),
	array( 'gender' => 'off', 'notes' => 'optional' ), 'guardian', array( 'Colin Hegter', 'colin@example.com', '082 000 0000' )
);

// People.
$ann  = $person( 'Ann', 'Smith', 'ann@example.com', '31-60', 'female', 'club', (string) $kloof );
$bob  = $person( 'Bob', 'van der Merwe', 'bob@example.com', '18-30', 'male', '' );
$cara = $person( 'Cara', 'Ndlovu', 'cara@example.com', 'under18', 'female', 'any' );
$dev  = $person( 'Dev', 'Naidoo', 'dev@example.com', 'over60', 'male', 'any' );
$eve2 = $person( 'Eve', "O'Brien", 'eve@example.com', '18-30', 'female', 'none' );
$fay  = $person( 'Fay', 'Mokoena', 'fay@example.com', '31-60', 'female', 'any' );
$gus  = $person( 'Gus', 'Pillay', 'gus@example.com', '31-60', 'male', 'club', (string) $hill );

// Gift wrapping: booked volunteers to thank.
$signup( $gw, $ann, array( $gw_s[0], $gw_s[1] ), array( $gw_s[0], $gw_s[1] ), true );
$signup( $gw, $bob, array( $gw_s[3], $gw_s[4] ), array( $gw_s[4] ), true );
$signup( $gw, $cara, array( $gw_s[6] ), array( $gw_s[6] ), true );
$signup( $gw, $dev, array( $gw_s[9], $gw_s[10], $gw_s[11] ), array(), false );
// Comrades.
$signup( $cm, $ann, array( $cm_s[0] ), array( $cm_s[0] ), false, array( 'tshirt' => 'M', 'emergency' => 'Tom Smith 082 111 0000' ) );
$signup( $cm, $gus, array( $cm_s[1], $cm_s[3] ), array(), false, array( 'tshirt' => 'L', 'emergency' => 'Mia Pillay 083 222 0000' ) );
// Book sale.
$signup( $bs, $fay, array( $bs_s[0] ), array(), false );

// An earlier event that has been thanked, so some volunteers already have the Pixie badge.
list( $fr, $fr_s ) = $make_event(
	$hill, 'hillcrest2', 'Heritage Day Fun Run', 'Hillcrest', 'Hillcrest, KwaZulu-Natal', 'A 5 km fun run for the whole family.', '', 'rotary',
	array( array( 'Marshal', '', array( '2026-09-24' ), array( array( '', '07:00', '11:00', 6 ) ) ) ),
	array( 'gender' => 'off', 'notes' => 'optional' ), 'guardian', array( 'Pat Marshal', 'pat@example.com', '082 999 8888' )
);
foreach ( array( $dev, $fay, $eve2 ) as $p ) {
	$signup( $fr, $p, array( $fr_s[0] ), array( $fr_s[0] ), true );
}
$wpdb->update( $t( 'signups' ), array( 'attended' => 1, 'thanked_at' => '2026-09-26 09:00:00', 'badge_no' => 1 ), array( 'event_id' => $fr ) );

// 4. A three-day event with 20 made-up volunteers, to show the volunteer list and the PDF schedule.
$food = gmdate( 'Y-m-d', strtotime( 'thursday', strtotime( '+80 days' ) ) );
list( $fd, $fd_s ) = $make_event(
	$kloof, 'kloof3', 'Community Food Drive', 'Kloof Library Hall', 'Kloof',
	'Collect and pack food parcels for local families. Help for one shift or for all three days.',
	'', 'rotary',
	array( array( 'Volunteer', '', $days( $food, 3 ), array( array( 'Morning', '09:00', '12:00', 4 ), array( 'Midday', '12:00', '15:00', 4 ), array( 'Afternoon', '15:00', '18:00', 4 ) ) ) ),
	array( 'gender' => 'off', 'notes' => 'optional' ), 'guardian', array( 'Colin Hegter', 'colin@example.com', '082 000 0000' )
);
$names = array( 'Thandi Example', 'Peter Sample', 'Nomsa Test', 'Anil Example', 'Grace Sample', 'Johan Test', 'Zanele Example', 'Mark Sample', 'Priya Test', 'Lindiwe Example', 'Susan Sample', 'Themba Test', 'Fatima Example', 'David Sample', 'Ayanda Test', 'Karen Example', 'Sipho Sample', 'Megan Test', 'Ravi Example', 'Joyce Sample' );
$plan  = array( array( 0, 3 ), array( 0, 6 ), array( 1, 4 ), array( 0, 7 ), array( 2, 3 ), array( 1, 6 ), array( 3, 4 ), array( 0, 6 ), array( 1, 7 ), array( 3, 6 ), array( 2, 4 ), array( 7, 8 ), array( 1, 2 ), array( 4, 7 ), array( 2, 6 ), array( 5 ), array( 0, 5 ), array( 3, 8 ), array( 8 ), array( 7 ) );
foreach ( $names as $i => $n ) {
	list( $f, $l ) = explode( ' ', $n );
	$slots         = array();
	foreach ( $plan[ $i ] as $x ) {
		$slots[] = $fd_s[ $x ];
	}
	$conf = 5 !== $i % 6;
	$pid  = $person( $f, $l, strtolower( $f . '.' . $l ) . '@example.com', '31-60', '', 'any' );
	$signup( $fd, $pid, $slots, $conf ? $slots : array(), $conf && $i % 4 );
}

// A finished thank-you letter for the gift wrapping, so it can be sent straight away.
GH_Events::save_settings(
	$gw,
	array(
		'thanks' => array(
			'subject' => 'Thank you for helping at {event}',
			'body'    => "Dear {first_name},\n\nThank you so much for volunteering at {event}. Your time made a real difference, and we couldn't have done it without you.\n\nYou helped on:\n{shifts}\n\nEvery donation goes to our projects that help people in need in our local community.\n\nWe hope to see you again at a future Rotary event.\n\nWith warm thanks,\n{contact_name}\n{club}",
		),
	)
);

// A request waiting for approval, from a club that isn't on the site yet.
$beach = gmdate( 'Y-m-d', strtotime( '+60 days' ) );
GH_Events::create_request(
	array(
		'title' => 'Beach Clean-up', 'venue' => 'Westbrook Beach', 'area' => 'Tongaat', 'theme' => 'rotary',
		'description' => 'A morning clean-up of Westbrook Beach with the local community, followed by a braai for the volunteers.',
		'why' => 'Fresh air, good company and a cleaner beach.', 'contact_name' => 'Sam Request', 'contact_email' => 'sam@example.com', 'contact_phone' => '082 777 6666',
		'fields' => array( 'gender' => 'optional', 'notes' => 'optional' ), 'custom' => array(), 'minors' => 'guardian',
		'roles' => array( array( 'name' => 'Volunteer', 'description' => '', 'days' => array( $beach ), 'times' => array( array( 'label' => '', 'start' => '07:00', 'end' => '11:00', 'needed' => 30 ) ) ) ),
	),
	0,
	array( 'club_name' => 'Rotary Club of Westville', 'logo_id' => 0, 'position' => 'President', 'note' => 'Sample request for testing approval.' ),
	0
);

// Made-up partners, to show how the partners page looks.
foreach ( array(
	array( 'live', 'Sample Coffee Company', 'Free coffee', 'A regular hot drink at any of our coffee shops.', 1, 0, 'national', '', '2027-01-15', '2027-06-30', '', "One per volunteer", 'yes', '' ),
	array( 'live', 'Sample Supermarkets', 'R50 grocery voucher', 'For your next online order.', 5, 200, 'national', '', '2027-02-01', '2027-07-31', 'Sample Foods', "Minimum order R300\nNot for alcohol or tobacco", 'yes', '' ),
	array( 'live', 'Sample Mountain Lodge', '40% off a weekend stay', 'Two nights for two people sharing.', 5, 20, 'province', 'KwaZulu-Natal', '2027-03-01', '2027-11-30', '', "Over 18s only\nNot valid in school holidays\nBooking essential", 'yes', '' ),
	array( 'live', 'Sample Hardware', '', '', 0, 0, 'national', '', null, null, '', '', '', '' ),
	array( 'pending', 'Sample Pharmacies', '', '', 0, 0, 'national', '', null, null, '', '', '', 'We like the idea and would like to know how we could help launch it.' ),
) as $x ) {
	$wpdb->insert( $t( 'partners' ), array( 'status' => $x[0], 'company' => $x[1], 'contact_name' => 'Sam Sample', 'contact_email' => 'sam@example.com', 'offer_title' => $x[2], 'offer_details' => $x[3], 'badge_level' => $x[4], 'quantity' => $x[5], 'area_type' => $x[6], 'area_text' => $x[7], 'starts_on' => $x[8], 'ends_on' => $x[9], 'provider' => $x[10], 'limits' => $x[11], 'own_codes' => $x[12], 'message' => $x[13], 'created_at' => $now ) );
}

// Coordinator logins (test passwords for this staging copy only).
foreach ( array( array( 'kloof', 'kloof-staging', 'kloof@example.com', 'Kloof Coordinator', $kloof ), array( 'hillcrest', 'hillcrest-staging', 'hillcrest@example.com', 'Pat Marshal', $hill ) ) as $u ) {
	$uid = wp_insert_user( array( 'user_login' => $u[0], 'user_pass' => $u[1], 'user_email' => $u[2], 'display_name' => $u[3], 'first_name' => strtok( $u[3], ' ' ), 'role' => 'gh_coordinator' ) );
	if ( ! is_wp_error( $uid ) ) {
		GH_Events::add_user_club( $uid, $u[4] );
	}
}

update_option( 'blogname', 'Gift Helper (staging)' );
update_option( 'gh_v1_migrated', 'staging' );
update_option( 'gh_staging_seeded', $now );
