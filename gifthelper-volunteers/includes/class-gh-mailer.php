<?php
/**
 * Thank-you email to the volunteer and a short notice to the coordinator.
 */

defined( 'ABSPATH' ) || exit;

class GH_Mailer {

	private static function from_header() {
		$name  = str_replace( array( "\r", "\n", '"' ), '', (string) GH_Config::get( 'from_name' ) );
		$email = sanitize_email( GH_Config::get( 'from_email' ) );
		return 'From: "' . $name . '" <' . $email . '>';
	}

	private static function summary_lists( array $d ) {
		$dates  = array_map( function ( $x ) { return GH_Config::date_label( $x, true ); }, $d['dates'] );
		$shifts = array_map( function ( $x ) { return GH_Config::shift_label( $x ); }, $d['shifts'] );
		return array( $dates, $shifts );
	}

	public static function send_thank_you( array $d ) {
		list( $dates, $shifts ) = self::summary_lists( $d );
		$venue   = GH_Config::get( 'venue' );
		$subject = 'Thank you for volunteering! – Rotary Club of Kloof Christmas Gift Wrapping';

		$headers = array( 'Content-Type: text/html; charset=UTF-8', self::from_header() );
		$reply   = sanitize_email( GH_Config::get( 'notify_email' ) );
		if ( is_email( $reply ) ) {
			$headers[] = 'Reply-To: ' . $reply; // Replies go to a person, not the no-reply style mailbox.
		}

		ob_start();
		include GH_DIR . 'templates/email-thank-you.php';
		$body = ob_get_clean();

		// Plain-text alternative for email apps that do not show HTML.
		$alt = function ( $phpmailer ) use ( $d, $dates, $shifts, $venue ) {
			$phpmailer->AltBody = "Dear {$d['first_name']},\n\n"
				. "Thank you for offering to volunteer with the Rotary Club of Kloof at our Christmas gift-wrapping station at {$venue}.\n\n"
				. "Dates you are available:\n- " . implode( "\n- ", $dates ) . "\n\n"
				. "Shifts that suit you:\n- " . implode( "\n- ", $shifts ) . "\n\n"
				. "What happens next? A member of the Rotary Club of Kloof will contact you to confirm your dates, shifts and other details.\n\n"
				. "This is a voluntary community service: no Rotary member or volunteer is paid, and 100% of the funds raised go to community projects in our area.\n\n"
				. "If anything changes, or you would like us to update or remove your details, just reply to this email.\n\n"
				. "Know someone who'd love to help? Please invite friends, family and neighbours to sign up at " . GH_Promo::short_url() . "\n\n"
				. "With warm festive wishes,\nRotary Club of Kloof\n";
		};
		add_action( 'phpmailer_init', $alt );
		$sent = wp_mail( $d['email'], $subject, $body, $headers );
		remove_action( 'phpmailer_init', $alt );
		return (bool) $sent;
	}

	/** Coordinator contact details for the confirmation email. */
	public static function contact() {
		$email = sanitize_email( (string) GH_Config::get( 'contact_email' ) );
		if ( ! is_email( $email ) ) {
			$email = sanitize_email( (string) GH_Config::get( 'notify_email' ) );
		}
		return array(
			'name'  => trim( (string) GH_Config::get( 'contact_name' ) ),
			'phone' => trim( (string) GH_Config::get( 'contact_phone' ) ),
			'email' => is_email( $email ) ? $email : '',
		);
	}

	/** Confirmed sessions grouped by date: [ 'Wednesday 16 December 2026' => [ 'Morning (10:00–13:00)', … ] ]. */
	public static function sessions_by_date( array $slots ) {
		$out = array();
		foreach ( GH_Config::clean_slots( $slots ) as $k ) {
			list( $d, $s ) = explode( '|', $k );
			$out[ GH_Config::date_label( $d, true ) ][] = GH_Config::shift_label( $s );
		}
		return $out;
	}

	/**
	 * Builds the confirmation email for a decorated volunteer row.
	 *
	 * @return array( subject, html, text, contact )
	 */
	public static function build_confirmation( array $r ) {
		$sessions = self::sessions_by_date( $r['slots_a'] );
		$contact  = self::contact();
		$venue    = GH_Config::get( 'venue' );
		$subject  = "You're confirmed – Rotary Club of Kloof Christmas Gift Wrapping";

		ob_start();
		include GH_DIR . 'templates/email-confirmation.php';
		$html = ob_get_clean();

		$lines = '';
		foreach ( $sessions as $date => $shifts ) {
			$lines .= '- ' . $date . ': ' . implode( ', ', $shifts ) . "\n";
		}
		$reach = array_filter( array( $contact['phone'], $contact['email'] ) );
		$text  = "Hi {$r['first_name']},\n\n"
			. "Thank you for volunteering with the Rotary Club of Kloof at our Christmas Gift Wrapping stand at {$venue}. We're pleased to confirm you for the following sessions:\n\n"
			. $lines . "\n"
			. "IF YOU CAN'T MAKE IT: if you can no longer attend any of these sessions, for any reason, please let us know as soon as possible so we can arrange cover. You can reply to this email or contact your coordinator directly:\n\n"
			. $contact['name'] . "\n" . implode( "\n", $reach ) . "\n\n"
			. "All donations received at the stand go 100% to Rotary Club of Kloof community projects. Thank you for giving your time to make this possible.\n\n"
			. "Warm regards,\n{$contact['name']}\nRotary Club of Kloof\n";

		return array( $subject, $html, $text, $contact );
	}

	public static function send_confirmation( array $r ) {
		list( $subject, $html, $text, $contact ) = self::build_confirmation( $r );
		$headers = array( 'Content-Type: text/html; charset=UTF-8', self::from_header() );
		if ( $contact['email'] ) {
			// No quotes: wp_mail() keeps them as part of the name. No commas: wp_mail() splits Reply-To on commas.
			$name      = trim( str_replace( array( "\r", "\n", '"', ',', '<', '>' ), '', $contact['name'] ) );
			$headers[] = 'Reply-To: ' . ( '' !== $name ? $name . ' ' : '' ) . '<' . $contact['email'] . '>';
		}
		$alt = function ( $phpmailer ) use ( $text ) {
			$phpmailer->AltBody = $text;
		};
		add_action( 'phpmailer_init', $alt );
		$sent = wp_mail( $r['email'], $subject, $html, $headers );
		remove_action( 'phpmailer_init', $alt );
		return (bool) $sent;
	}

	public static function notify_coordinator( array $d, $id ) {
		$to = sanitize_email( GH_Config::get( 'notify_email' ) );
		if ( ! is_email( $to ) ) {
			return;
		}
		list( $dates, $shifts ) = self::summary_lists( $d );
		$body = "A new volunteer has signed up on gifthelper.co.za.\n\n"
			. 'Name:   ' . $d['first_name'] . ' ' . $d['last_name'] . "\n"
			. 'Age:    ' . GH_Config::label( 'ages', $d['age_group'] ) . "\n"
			. 'Email:  ' . $d['email'] . "\n"
			. 'Phone:  ' . $d['phone'] . "\n"
			. 'Dates:  ' . implode( ', ', $dates ) . "\n"
			. 'Shifts: ' . implode( ', ', $shifts ) . "\n"
			. ( '' !== $d['notes'] ? 'Notes:  ' . $d['notes'] . "\n" : '' )
			. "\nSee all volunteers: " . admin_url( 'admin.php?page=gh-volunteers' ) . "\n";
		wp_mail(
			$to,
			'New gift-wrapping volunteer: ' . $d['first_name'] . ' ' . $d['last_name'],
			$body,
			array( self::from_header(), 'Reply-To: ' . $d['email'] )
		);
	}
}
