<?php
/**
 * Volunteer badges: one for each event a person helped at, from Pixie (1) to Super Gifter (10).
 *
 * A badge is earned when the club has marked the volunteer as "Helped", the event is over and the
 * thank-you email has gone out. The number is stored on the sign-up (badge_no: 1 = first event helped at).
 */

defined( 'ABSPATH' ) || exit;

class GH_Badges {

	const TOP = 10;

	/** Badge names by number of events. */
	public static function names() {
		return array(
			1  => 'Pixie',
			2  => 'Helping Hands',
			3  => 'Ribbon Ranger',
			4  => 'Gift Giver',
			5  => 'Star Bringer',
			6  => 'Lantern Keeper',
			7  => 'Trailblazer',
			8  => 'Joy Ringer',
			9  => 'Golden Heart',
			10 => 'Super Gifter',
		);
	}

	/** The badge level for a number of events: 1 to 10 (stays at 10 after that). */
	public static function level( $events ) {
		return max( 1, min( self::TOP, (int) $events ) );
	}

	public static function name( $events ) {
		$n = self::names();
		return $n[ self::level( $events ) ];
	}

	public static function image( $events, $small = false ) {
		return GH_URL . 'assets/badges/badge-' . self::level( $events ) . ( $small ? '-small' : '' ) . '.png';
	}

	/** Badges show only for people who agreed to hear about future events. */
	public static function visible( array $person ) {
		return ! empty( $person['events_helped'] ) && in_array( (string) $person['contact_pref'], array( 'any', 'club' ), true );
	}

	/** Events a person has been thanked for so far. */
	public static function earned( $person_id ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT MAX(badge_no) FROM ' . GH_Install::t( 'signups' ) . ' WHERE person_id = %d', (int) $person_id ) ); // phpcs:ignore
	}

	/** The badge number this sign-up has, or will get when the thank-you goes out. */
	public static function number_for( array $r ) {
		return empty( $r['badge_no'] ) ? self::earned( $r['person_id'] ) + 1 : (int) $r['badge_no'];
	}

	/** Small badge with its name, for the coordinator lists. */
	public static function tag( array $person ) {
		if ( ! self::visible( $person ) ) {
			return '';
		}
		$n = (int) $person['events_helped'];
		return '<span class="gh-vbadge"><img src="' . esc_url( self::image( $n, true ) ) . '" alt="" width="36" height="36"> <span>' . esc_html( self::name( $n ) ) . '<br><small>' . $n . ' event' . ( 1 === $n ? '' : 's' ) . '</small></span></span>';
	}

	public static function headline( $n ) {
		return $n > self::TOP ? 'That\'s ' . (int) $n . ' events. You\'re a Super Gifter!' : 'You\'ve earned your ' . self::name( $n ) . ' badge';
	}

	/** What comes next, in one or two sentences. */
	public static function next_line( $n ) {
		if ( $n >= self::TOP ) {
			return 'Super Gifter is our highest badge. Thank you for giving so much of your time.';
		}
		if ( 1 === (int) $n ) {
			return 'Your Pixie badge is the first of ten. Each Rotary event you help at earns the next badge, all the way up to Super Gifter.';
		}
		return 'You\'ve now helped at ' . (int) $n . ' Rotary events. Help at one more to earn your ' . self::name( $n + 1 ) . ' badge.';
	}

	/** Badges to show as "still to come": the next one, then 5 and 10. */
	public static function ahead( $n ) {
		return $n >= self::TOP ? array() : array_values( array_unique( array_filter( array( $n + 1, 5, self::TOP ), function ( $x ) use ( $n ) {
			return $x > $n;
		} ) ) );
	}
}
