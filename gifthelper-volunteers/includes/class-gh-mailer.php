<?php
/**
 * All emails. HTML uses tables and inline styles so it shows properly in Gmail and Outlook; each has a plain-text version.
 */

defined( 'ABSPATH' ) || exit;

class GH_Mailer {

	const BLUE = '#17458F';
	const GOLD = '#F7A81B';

	/* ------------------------------------------------------------------ */
	/* Sending                                                             */
	/* ------------------------------------------------------------------ */

	private static function clean( $s ) {
		return trim( str_replace( array( "\r", "\n", '"', ',', '<', '>' ), '', (string) $s ) );
	}

	/**
	 * @param string $from_name Shown as the sender's name, e.g. the club.
	 * @param string $reply     Reply-To address (a person, not the sending mailbox).
	 */
	public static function send( $to, $subject, $html, $text, $from_name = '', $reply = '', $reply_name = '' ) {
		$from_name = self::clean( $from_name ? $from_name : GH_Config::get( 'from_name' ) );
		$headers   = array( 'Content-Type: text/html; charset=UTF-8', 'From: "' . $from_name . '" <' . sanitize_email( GH_Config::get( 'from_email' ) ) . '>' );
		if ( is_email( $reply ) ) {
			// No quotes: wp_mail() keeps them as part of the name. No commas: wp_mail() splits Reply-To on commas.
			$headers[] = 'Reply-To: ' . ( self::clean( $reply_name ) ? self::clean( $reply_name ) . ' ' : '' ) . '<' . $reply . '>';
		}
		$alt = function ( $phpmailer ) use ( $text ) {
			$phpmailer->AltBody = $text;
		};
		add_action( 'phpmailer_init', $alt );
		$sent = wp_mail( $to, $subject, $html, $headers );
		remove_action( 'phpmailer_init', $alt );
		return (bool) $sent;
	}

	/** Plain text, for notices to coordinators and the District. */
	public static function send_text( $to, $subject, $text, $reply = '' ) {
		$headers = array( 'From: "' . self::clean( GH_Config::get( 'from_name' ) ) . '" <' . sanitize_email( GH_Config::get( 'from_email' ) ) . '>' );
		if ( is_email( $reply ) ) {
			$headers[] = 'Reply-To: ' . $reply;
		}
		return (bool) wp_mail( $to, $subject, $text, $headers );
	}

	/* ------------------------------------------------------------------ */
	/* Layout                                                              */
	/* ------------------------------------------------------------------ */

	/** Wraps email content: club logo (or District logo) at the top, District footer. */
	public static function layout( $title, $body, $logo = '', $logo_alt = 'Rotary District 9370' ) {
		$logo = $logo ? $logo : GH_URL . 'assets/district-logo.png';
		return '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . esc_html( $title ) . '</title></head>'
			. '<body style="margin:0;padding:0;background:#f3f5f9;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f5f9;"><tr><td align="center" style="padding:24px 12px;">'
			. '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;font-family:\'Open Sans\',Arial,Helvetica,sans-serif;color:#1f2a44;">'
			. '<tr><td style="padding:20px 28px;border-bottom:6px solid ' . self::GOLD . ';"><img src="' . esc_url( $logo ) . '" alt="' . esc_attr( $logo_alt ) . '" style="display:block;max-width:240px;max-height:90px;height:auto;border:0;"></td></tr>'
			. '<tr><td style="padding:28px 28px 8px;font-size:16px;line-height:1.6;">' . $body . '</td></tr>'
			. '<tr><td style="background:' . self::BLUE . ';color:#ffffff;text-align:center;padding:18px 28px;font-size:14px;line-height:1.5;">'
			. '<span style="color:' . self::GOLD . ';font-weight:bold;">Rotary District 9370 · Service Above Self</span><br>'
			. '<a href="' . esc_url( home_url( '/' ) ) . '" style="color:#ffffff;">' . esc_html( GH_Events::short_host() ) . '</a></td></tr>'
			. '</table></td></tr></table></body></html>';
	}

	private static function h1( $text ) {
		return '<h1 style="margin:0 0 16px;font-size:24px;line-height:1.25;color:' . self::BLUE . ';">' . $text . '</h1>';
	}

	private static function p( $html, $muted = false ) {
		return '<p style="margin:0 0 16px;' . ( $muted ? 'font-size:15px;color:#4a5570;' : '' ) . '">' . $html . '</p>';
	}

	private static function box( $html, $bg = '#fff8e8', $border = '#f6d58f' ) {
		return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:' . $bg . ';border:1px solid ' . $border . ';border-radius:10px;margin:0 0 20px;"><tr><td style="padding:16px 20px;font-size:15px;line-height:1.6;">' . $html . '</td></tr></table>';
	}

	private static function button( $url, $label, $bg = self::GOLD, $color = '#17334f' ) {
		return '<p style="margin:0 0 20px;"><a href="' . esc_url( $url ) . '" style="display:inline-block;background:' . $bg . ';color:' . $color . ';text-decoration:none;font-weight:bold;padding:12px 22px;border-radius:999px;">' . esc_html( $label ) . '</a></p>';
	}

	/** Shifts grouped by date: [ 'Wednesday 16 December 2026' => [ 'Morning 10:00–13:00', … ] ]. */
	public static function by_date( array $e, array $shift_ids ) {
		$out = array();
		foreach ( $e['shifts'] as $sid => $s ) {
			if ( in_array( $sid, $shift_ids, true ) ) {
				$out[ GH_Config::date_label( $s['day'], true ) ][] = GH_Events::shift_label( $e, $sid );
			}
		}
		return $out;
	}

	private static function list_html( array $grouped ) {
		$out = '';
		foreach ( $grouped as $date => $list ) {
			$out .= '<strong style="color:' . self::BLUE . ';">' . esc_html( $date ) . '</strong><br>' . implode( '<br>', array_map( 'esc_html', $list ) ) . '<br>';
		}
		return $out;
	}

	private static function list_text( array $grouped ) {
		$out = '';
		foreach ( $grouped as $date => $list ) {
			$out .= '- ' . $date . ': ' . implode( ', ', $list ) . "\n";
		}
		return $out;
	}

	/** Event contact details for emails. */
	public static function contact( array $e ) {
		return array(
			'name'  => trim( (string) $e['contact_name'] ),
			'phone' => trim( (string) $e['contact_phone'] ),
			'email' => is_email( $e['contact_email'] ) ? $e['contact_email'] : '',
		);
	}

	/* ------------------------------------------------------------------ */
	/* Volunteers                                                          */
	/* ------------------------------------------------------------------ */

	public static function send_thank_you( array $e, array $d ) {
		$club    = $e['club']['name'];
		$grouped = self::by_date( $e, $d['shifts'] );
		$c       = self::contact( $e );
		$subject = 'Thank you for volunteering! – ' . $e['title'];
		$share   = 'https://wa.me/?text=' . rawurlencode( 'I\'ve signed up to volunteer at ' . $e['title'] . ' with the ' . $club . '. Join me: ' . $e['url'] );

		$body = self::h1( 'Thank you for volunteering, ' . esc_html( $d['first_name'] ) . '!' )
			. self::p( 'Thank you for offering to volunteer with the ' . esc_html( $club ) . ' at <strong>' . esc_html( $e['title'] ) . '</strong>' . ( $e['venue'] ? ', ' . esc_html( $e['venue'] ) : '' ) . '.' )
			. self::p( 'You told us you can help on:' )
			. self::box( self::list_html( $grouped ) )
			. '<h2 style="margin:0 0 8px;font-size:18px;color:' . self::BLUE . ';">What happens next?</h2>'
			. self::p( 'A member of the ' . esc_html( $club ) . ' will contact you to confirm your shifts and any other details.' )
			. self::p( 'If anything changes, or you would like us to update or remove your details, just reply to this email' . ( $c['name'] ? ' or contact ' . esc_html( $c['name'] ) . ( $c['phone'] ? ' on ' . esc_html( $c['phone'] ) : '' ) : '' ) . '.', true )
			. self::box( '<strong style="color:' . self::BLUE . ';">Know someone who\'d love to help?</strong><br>Invite them to sign up at <a href="' . esc_url( $e['url'] ) . '" style="color:' . self::BLUE . ';">' . esc_html( $e['short_url'] ) . '</a>.<br><a href="' . esc_url( $share ) . '" style="display:inline-block;margin-top:10px;background:#25D366;color:#ffffff;text-decoration:none;font-weight:bold;padding:9px 18px;border-radius:999px;">Share on WhatsApp</a>', '#eef4ff', '#d5e2fb' )
			. self::p( 'With thanks,<br><strong>' . esc_html( $club ) . '</strong>' );

		$text = "Dear {$d['first_name']},\n\nThank you for offering to volunteer with the {$club} at {$e['title']}" . ( $e['venue'] ? ", {$e['venue']}" : '' ) . ".\n\n"
			. "You told us you can help on:\n" . self::list_text( $grouped ) . "\n"
			. "What happens next? A member of the {$club} will contact you to confirm your shifts and any other details.\n\n"
			. "If anything changes, or you would like us to update or remove your details, just reply to this email.\n\n"
			. "Know someone who'd love to help? Invite them to sign up at {$e['short_url']}\n\nWith thanks,\n{$club}\n";

		return self::send( $d['email'], $subject, self::layout( $subject, $body, $e['club']['logo'], $club ), $text, $club, $c['email'], $c['name'] );
	}

	public static function notify_coordinator( array $e, array $d ) {
		$to = array_filter( array_unique( array( $e['contact_email'], $e['settings']['notify'] ) ), 'is_email' );
		if ( ! $to ) {
			return;
		}
		$answers = '';
		foreach ( GH_Form::question_list( $e ) as $q ) {
			if ( '' !== (string) ( isset( $d['answers'][ $q['key'] ] ) ? $d['answers'][ $q['key'] ] : '' ) ) {
				$answers .= $q['label'] . ': ' . $d['answers'][ $q['key'] ] . "\n";
			}
		}
		$body = "A new volunteer has signed up for {$e['title']}.\n\n"
			. 'Name:   ' . $d['first_name'] . ' ' . $d['last_name'] . "\n"
			. 'Age:    ' . GH_Config::label( 'ages', $d['age_group'] ) . "\n"
			. 'Email:  ' . $d['email'] . "\n"
			. 'Phone:  ' . $d['phone'] . "\n\n"
			. "Available for:\n" . self::list_text( self::by_date( $e, $d['shifts'] ) )
			. ( $answers ? "\n" . $answers : '' )
			. ( '' !== $d['notes'] ? "\nNotes: " . $d['notes'] . "\n" : '' )
			. "\nSee all volunteers: " . GH_Coordinators::url( array( 'event' => $e['id'] ) ) . "\n";
		self::send_text( array_values( $to ), 'New volunteer for ' . $e['title'] . ': ' . $d['first_name'] . ' ' . $d['last_name'], $body, $d['email'] );
	}

	/** @return array( subject, html, text ) */
	public static function build_confirmation( array $e, array $r ) {
		$club    = $e['club']['name'];
		$grouped = self::by_date( $e, $r['slots_a'] );
		$c       = self::contact( $e );
		$reach   = array_filter( array( $c['phone'], $c['email'] ) );
		$subject = "You're confirmed – " . $e['title'];
		$where   = $e['venue'] ? ' at ' . $e['venue'] . ( $e['area'] ? ', ' . $e['area'] : '' ) : '';

		$body = self::h1( 'You\'re confirmed, ' . esc_html( $r['first_name'] ) . '!' )
			. self::p( 'Thank you for volunteering with the ' . esc_html( $club ) . ' at <strong>' . esc_html( $e['title'] ) . '</strong>' . esc_html( $where ) . '. We\'re pleased to confirm you for:' )
			. self::box( self::list_html( $grouped ) )
			. self::box( '<strong style="color:#a01e2e;">If you can\'t make it</strong><br>If you can no longer attend any of these, for any reason, please let us know as soon as possible so we can arrange cover. Reply to this email or contact:<br><strong>' . esc_html( $c['name'] ) . '</strong><br>' . implode( '<br>', array_map( 'esc_html', $reach ) ), '#fdecee', '#f3c2c8' )
			. self::p( 'Thank you for giving your time.<br><br>Warm regards,<br><strong>' . esc_html( $c['name'] ) . '</strong><br>' . esc_html( $club ) );

		$text = "Hi {$r['first_name']},\n\nThank you for volunteering with the {$club} at {$e['title']}{$where}. We're pleased to confirm you for:\n\n"
			. self::list_text( $grouped ) . "\n"
			. "IF YOU CAN'T MAKE IT: if you can no longer attend any of these, for any reason, please let us know as soon as possible so we can arrange cover. Reply to this email or contact:\n\n"
			. $c['name'] . "\n" . implode( "\n", $reach ) . "\n\nThank you for giving your time.\n\nWarm regards,\n{$c['name']}\n{$club}\n";

		return array( $subject, self::layout( $subject, $body, $e['club']['logo'], $club ), $text );
	}

	public static function send_confirmation( array $e, array $r ) {
		list( $subject, $html, $text ) = self::build_confirmation( $e, $r );
		$c                             = self::contact( $e );
		return self::send( $r['email'], $subject, $html, $text, $e['club']['name'], $c['email'], $c['name'] );
	}

	/* ------------------------------------------------------------------ */
	/* Thank-you after the event (the club edits the draft)                */
	/* ------------------------------------------------------------------ */

	/** The club's saved draft, or the starting draft. */
	public static function thanks_draft( array $e ) {
		$d = isset( $e['settings']['thanks'] ) && is_array( $e['settings']['thanks'] ) ? $e['settings']['thanks'] : array();
		return array(
			'subject' => isset( $d['subject'] ) && '' !== $d['subject'] ? $d['subject'] : 'Thank you for helping at {event}!',
			'body'    => isset( $d['body'] ) && '' !== $d['body'] ? $d['body'] : "Dear {first_name},\n\nThank you so much for volunteering at {event}. Your time made a real difference, and we couldn't have done it without you.\n\nYou helped on:\n{shifts}\n\n[Add how the event went here: for example how many people it reached or how much was raised, and what the money will do.]\n\nWe hope to see you again at a future Rotary event.\n\nWith warm thanks,\n{contact_name}\n{club}",
		);
	}

	/** Fills in {first_name}, {event}, {club}, {shifts}, {contact_name}. */
	private static function fill( $text, array $e, array $r ) {
		$lines = array();
		foreach ( self::by_date( $e, GH_Data::helped( $e, $r ) ) as $date => $list ) {
			$lines[] = '- ' . $date . ': ' . implode( ', ', $list );
		}
		if ( ! $lines ) {
			$lines[] = '- ' . $e['title']; // Helped without being booked, so the shifts aren't known.
		}
		return strtr(
			(string) $text,
			array(
				'{first_name}'   => $r['first_name'],
				'{event}'        => $e['title'],
				'{club}'         => $e['club']['name'],
				'{shifts}'       => implode( "\n", $lines ),
				'{contact_name}' => $e['contact_name'],
			)
		);
	}

	/** @return array( subject, html, text ) */
	public static function build_thanks( array $e, array $r, array $draft = null ) {
		$draft   = $draft ? $draft : self::thanks_draft( $e );
		$subject = self::fill( $draft['subject'], $e, $r );
		$text    = self::fill( $draft['body'], $e, $r );
		$html    = GH_Config::paras( $text );
		$html    = str_replace( '<p>', '<p style="margin:0 0 16px;">', $html );
		$n       = GH_Badges::number_for( $r );
		$html    = self::badge_top( $n ) . $html . self::badge_ahead( $n );
		$text    = GH_Badges::headline( $n ) . "\n\n" . $text . "\n\n" . GH_Badges::next_line( $n );
		// People who were never asked about future events get the question, with Yes and No buttons.
		$pref = isset( $r['contact_pref'] ) ? $r['contact_pref'] : '';
		if ( in_array( $pref, array( '', 'asked' ), true ) && ! empty( $r['person_id'] ) ) {
			$person = array( 'id' => $r['person_id'], 'email' => $r['email'] );
			$link   = function ( $c ) use ( $person ) {
				return add_query_arg( array( 'gh' => 'optin', 'p' => (int) $person['id'], 't' => GH_Data::unsub_token( $person ), 'c' => $c ), home_url( '/' ) );
			};
			$html .= self::box(
				'<strong style="color:' . self::BLUE . ';">' . ( $n < GH_Badges::TOP ? 'Keep collecting badges: may we tell you about future events that need volunteers?' : 'May we tell you about future events that need volunteers?' ) . '</strong><br>We\'ll only email you if you say yes, and you can change your mind at any time.<br>'
				. '<a href="' . esc_url( $link( 'club' ) ) . '" style="display:inline-block;margin:10px 8px 0 0;background:' . self::GOLD . ';color:#17334f;text-decoration:none;font-weight:bold;padding:9px 16px;border-radius:999px;">Yes – ' . esc_html( $e['club']['name'] ) . ' events</a>'
				. '<a href="' . esc_url( $link( 'any' ) ) . '" style="display:inline-block;margin:10px 8px 0 0;background:' . self::BLUE . ';color:#ffffff;text-decoration:none;font-weight:bold;padding:9px 16px;border-radius:999px;">Yes – any Rotary event</a>',
				'#eef4ff',
				'#d5e2fb'
			);
			$text .= "\n\nWould you like to hear about future events that need volunteers? We'll only email you if you say yes.\nYes – {$e['club']['name']} events: " . $link( 'club' ) . "\nYes – any Rotary event: " . $link( 'any' ) . "\n";
		}
		return array( $subject, self::layout( $subject, $html, $e['club']['logo'], $e['club']['name'] ), $text );
	}

	/** The badge at the top of the thank-you email. */
	private static function badge_top( $n ) {
		return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#e6effb;border-radius:10px;margin:0 0 24px;"><tr><td align="center" style="padding:24px 20px 20px;">'
			. '<img src="' . esc_url( GH_Badges::image( $n ) ) . '" width="230" alt="' . esc_attr( GH_Badges::name( $n ) ) . ' badge" style="display:block;width:230px;max-width:100%;height:auto;border:0;margin:0 auto 14px;">'
			. '<h1 style="margin:0;font-size:25px;line-height:1.25;color:' . self::BLUE . ';">' . esc_html( GH_Badges::headline( $n ) ) . '</h1></td></tr></table>';
	}

	/** The line about the next badge, with the badges still to come. */
	private static function badge_ahead( $n ) {
		$cells = '';
		foreach ( GH_Badges::ahead( $n ) as $x ) {
			$cells .= '<td align="center" style="padding:0 8px;font-size:14px;line-height:1.4;color:#4a5570;"><img src="' . esc_url( GH_Badges::image( $x ) ) . '" width="105" alt="' . esc_attr( GH_Badges::name( $x ) ) . ' badge" style="display:block;width:105px;height:auto;border:0;margin:0 auto 4px;">' . (int) $x . ' events</td>';
		}
		return self::p( esc_html( GH_Badges::next_line( $n ) ) )
			. ( $cells ? '<table role="presentation" align="center" cellpadding="0" cellspacing="0" style="margin:0 auto 22px;"><tr>' . $cells . '</tr></table>' : '' );
	}

	public static function send_thanks( array $e, array $r, $to = '' ) {
		list( $subject, $html, $text ) = self::build_thanks( $e, $r );
		$c                             = self::contact( $e );
		return self::send( $to ? $to : $r['email'], $subject, $html, $text, $e['club']['name'], $c['email'], $c['name'] );
	}

	/* ------------------------------------------------------------------ */
	/* Appeals to past volunteers                                          */
	/* ------------------------------------------------------------------ */

	/** @return array( subject, html, text ) */
	public static function build_appeal( array $e, array $person ) {
		$club    = $e['club']['name'];
		$subject = 'Volunteers needed: ' . $e['title'] . ( $e['dates'] ? ', ' . $e['dates'] : '' );
		$unsub   = add_query_arg( array( 'gh' => 'unsub', 'p' => (int) $person['id'], 't' => GH_Data::unsub_token( $person ) ), home_url( '/' ) );
		$intro   = wp_trim_words( (string) $e['description'], 70 );
		$gaps    = GH_Data::gaps( $e );
		$need    = $gaps ? 'We especially need help on ' . implode( '; ', array_slice( GH_Promo::gap_lines( $e, $gaps ), 0, 4 ) ) . '.' : '';

		$body = self::h1( 'Can you help, ' . esc_html( $person['first_name'] ) . '?' )
			. self::p( 'You\'ve volunteered with Rotary before and asked to hear about future opportunities. The ' . esc_html( $club ) . ' needs volunteers for <strong>' . esc_html( $e['title'] ) . '</strong>' . ( $e['dates'] ? ', ' . esc_html( $e['dates'] ) : '' ) . ( $e['venue'] ? ' at ' . esc_html( $e['venue'] ) : '' ) . '.' )
			. self::p( esc_html( $intro ) )
			. ( $need ? self::p( esc_html( $need ) ) : '' )
			. self::button( $e['url'], 'Choose your shifts' )
			. self::p( 'Thank you for all you do,<br><strong>' . esc_html( $club ) . '</strong>' )
			. '<p style="margin:24px 0 0;font-size:13px;color:#6b7690;">You\'re getting this because you asked to hear about future Rotary volunteer opportunities when you last signed up. <a href="' . esc_url( $unsub ) . '" style="color:#6b7690;">Stop these emails</a>.</p>';

		$text = "Hi {$person['first_name']},\n\nYou've volunteered with Rotary before and asked to hear about future opportunities. The {$club} needs volunteers for {$e['title']}" . ( $e['dates'] ? ", {$e['dates']}" : '' ) . ( $e['venue'] ? " at {$e['venue']}" : '' ) . ".\n\n"
			. $intro . "\n\n" . ( $need ? $need . "\n\n" : '' )
			. "Choose your shifts: {$e['url']}\n\nThank you for all you do,\n{$club}\n\n"
			. "You're getting this because you asked to hear about future Rotary volunteer opportunities. Stop these emails: {$unsub}\n";

		return array( $subject, self::layout( $subject, $body, $e['club']['logo'], $club ), $text );
	}

	public static function send_appeal( array $e, array $person ) {
		list( $subject, $html, $text ) = self::build_appeal( $e, $person );
		$c                             = self::contact( $e );
		return self::send( $person['email'], $subject, $html, $text, $e['club']['name'], $c['email'], $c['name'] );
	}

	/** One-off email to volunteers from before version 2, asking whether they'd like to hear about future events. */
	public static function ask_consent( array $person ) {
		$clubs = array_filter( array_map( array( 'GH_Events', 'club' ), GH_Data::person_clubs( $person['id'] ) ) );
		$names = array_column( $clubs, 'name' );
		$club  = 1 === count( $names ) ? 'the ' . $names[0] : 'the Rotary clubs you\'ve volunteered with';
		$link  = function ( $c ) use ( $person ) {
			return add_query_arg( array( 'gh' => 'optin', 'p' => (int) $person['id'], 't' => GH_Data::unsub_token( $person ), 'c' => $c ), home_url( '/' ) );
		};
		$subject = 'Thank you for volunteering – may we tell you about future events?';
		$body    = self::h1( 'Thank you, ' . esc_html( $person['first_name'] ) . '!' )
			. self::p( 'Thank you for volunteering with ' . esc_html( $club ) . '. Rotary clubs in District 9370 run many events and projects that need volunteers.' )
			. self::p( '<strong>Would you like us to email you when new events need help?</strong> We\'ll only do so if you say yes. Choose one:' )
			. self::button( $link( 'club' ), 'Yes – events by ' . ( 1 === count( $names ) ? $names[0] : 'those clubs' ) )
			. self::button( $link( 'any' ), 'Yes – any Rotary event in District 9370', self::BLUE, '#ffffff' )
			. '<p style="margin:0 0 20px;"><a href="' . esc_url( $link( 'none' ) ) . '" style="color:#4a5570;">No thanks</a> (we won\'t email you about future events)</p>'
			. self::p( 'If you don\'t answer, we won\'t contact you about future events. You can stop these emails at any time, and you can ask us to delete your details by replying to this email.', true );
		$text = "Hi {$person['first_name']},\n\nThank you for volunteering with {$club}. Would you like us to email you when new events need help? We'll only do so if you say yes.\n\n"
			. 'Yes – events by ' . ( 1 === count( $names ) ? $names[0] : 'those clubs' ) . ': ' . $link( 'club' ) . "\n"
			. 'Yes – any Rotary event in District 9370: ' . $link( 'any' ) . "\n"
			. 'No thanks: ' . $link( 'none' ) . "\n\nIf you don't answer, we won't contact you about future events.\n";
		return self::send( $person['email'], $subject, self::layout( $subject, $body ), $text, '', GH_Config::get( 'admin_email' ) );
	}

	/* ------------------------------------------------------------------ */
	/* Event requests                                                      */
	/* ------------------------------------------------------------------ */

	private static function summary_text( array $e ) {
		$roles = '';
		foreach ( GH_Events::by_role_day( $e ) as $rid => $days ) {
			$count  = array_sum( array_map( 'count', $days ) );
			$needed = 0;
			foreach ( $days as $list ) {
				$needed += array_sum( array_column( $list, 'needed' ) );
			}
			$roles .= '- ' . $e['roles'][ $rid ]['name'] . ': ' . $count . ' shift' . ( 1 === $count ? '' : 's' ) . ' over ' . count( $days ) . ' day' . ( 1 === count( $days ) ? '' : 's' ) . ', ' . $needed . ' volunteer places' . "\n";
		}
		$r = $e['settings']['request'];
		return 'Club:      ' . $e['club']['name'] . ( $e['club_id'] ? '' : ' (new to the site)' ) . "\n"
			. 'Event:     ' . $e['title'] . "\n"
			. 'Where:     ' . $e['venue'] . ( $e['area'] ? ', ' . $e['area'] : '' ) . "\n"
			. 'When:      ' . $e['dates'] . "\n"
			. 'Contact:   ' . $e['contact_name'] . ( ! empty( $r['position'] ) ? ' (' . $r['position'] . ')' : '' ) . ', ' . $e['contact_email'] . ', ' . $e['contact_phone'] . "\n\n"
			. "Roles:\n" . $roles
			. ( ! empty( $r['note'] ) ? "\nNote from the club:\n" . $r['note'] . "\n" : '' );
	}

	public static function event_requested( array $e ) {
		$to = GH_Config::get( 'admin_email' );
		if ( ! is_email( $to ) ) {
			return;
		}
		$text = "A Rotary club has asked for a volunteer page on Gift Helper. Please check it and approve or decline it.\n\n"
			. self::summary_text( $e )
			. "\nReview it here (log in first): " . GH_Coordinators::url( array( 'view' => 'district', 'review' => $e['id'] ) ) . "\n";
		self::send_text( $to, 'Event to approve: ' . $e['title'] . ' – ' . $e['club']['name'], $text, $e['contact_email'] );
	}

	public static function request_received( array $e ) {
		$subject = 'We\'ve received your request – ' . $e['title'];
		$body    = self::h1( 'Thank you, ' . esc_html( strtok( $e['contact_name'], ' ' ) ) . '!' )
			. self::p( 'We\'ve received the ' . esc_html( $e['club']['name'] ) . '\'s request for a volunteer page for <strong>' . esc_html( $e['title'] ) . '</strong>.' )
			. self::p( 'The District 9370 team will check it, usually within two working days. Once it\'s approved you\'ll get an email with the page\'s web address and your coordinator login.' )
			. self::p( 'Questions? Just reply to this email.', true );
		$text    = "Thank you!\n\nWe've received the {$e['club']['name']}'s request for a volunteer page for {$e['title']}.\n\nThe District 9370 team will check it, usually within two working days. Once it's approved you'll get an email with the page's web address and your coordinator login.\n\nQuestions? Just reply to this email.\n";
		self::send( $e['contact_email'], $subject, self::layout( $subject, $body ), $text, '', GH_Config::get( 'admin_email' ) );
	}

	/**
	 * @param array $user [ WP_User|null, bool created ] from GH_Events::ensure_coordinator().
	 */
	public static function event_approved( array $e, array $user ) {
		list( $u, $created ) = $user;
		$area    = GH_Coordinators::url();
		$login   = '';
		$login_t = '';
		if ( $u && $created ) {
			$key = get_password_reset_key( $u );
			if ( ! is_wp_error( $key ) ) {
				$set     = network_site_url( 'wp-login.php?action=rp&key=' . $key . '&login=' . rawurlencode( $u->user_login ), 'login' );
				$login   = self::p( 'We\'ve made a coordinator login for you. Your username is <strong>' . esc_html( $u->user_login ) . '</strong> (or use your email address). Set your password here:' ) . self::button( $set, 'Set my password', self::BLUE, '#ffffff' );
				$login_t = "We've made a coordinator login for you. Your username is {$u->user_login} (or use your email address). Set your password here:\n{$set}\n\n";
			}
		} elseif ( $u ) {
			$login   = self::p( 'Log in with your existing Gift Helper login to manage volunteers:' ) . self::button( $area, 'Open the coordinator area', self::BLUE, '#ffffff' );
			$login_t = "Log in with your existing Gift Helper login to manage volunteers:\n{$area}\n\n";
		}
		$subject = 'Your volunteer page is live – ' . $e['title'];
		$body    = self::h1( 'Your volunteer page is live!' )
			. self::p( 'The volunteer page for <strong>' . esc_html( $e['title'] ) . '</strong> has been approved. Share this address so people can sign up:' )
			. self::box( '<a href="' . esc_url( $e['url'] ) . '" style="font-size:20px;font-weight:bold;color:' . self::BLUE . ';">' . esc_html( $e['short_url'] ) . '</a>' )
			. $login
			. self::p( 'In the coordinator area you can see who has signed up, confirm their shifts, send confirmation emails, download the roster, and get ready-made WhatsApp and Facebook messages. Only your club\'s coordinators can see your volunteers.' )
			. self::p( ( GH_Config::get( 'guide_url' ) ? 'The <a href="' . esc_url( GH_Config::get( 'guide_url' ) ) . '" style="color:' . self::BLUE . ';">how-to guide</a> explains each step. ' : '' ) . 'Questions? Just reply to this email.', true );
		$text    = "Your volunteer page is live!\n\nThe volunteer page for {$e['title']} has been approved. Share this address so people can sign up:\n{$e['url']}\n\n"
			. $login_t
			. "In the coordinator area you can see who has signed up, confirm their shifts, send confirmation emails, download the roster, and get ready-made WhatsApp and Facebook messages. Only your club's coordinators can see your volunteers.\n\n" . ( GH_Config::get( 'guide_url' ) ? 'How-to guide: ' . GH_Config::get( 'guide_url' ) . "\n\n" : '' ) . "Questions? Just reply to this email.\n";
		self::send( $e['contact_email'], $subject, self::layout( $subject, $body, $e['club']['logo'], $e['club']['name'] ), $text, '', GH_Config::get( 'admin_email' ) );
	}

	/** What a company sent on the partner form, as text. */
	private static function partner_text( array $p ) {
		$t = 'Company:   ' . $p['company'] . ( $p['website'] ? ' (' . $p['website'] . ')' : '' ) . "\n"
			. 'Contact:   ' . implode( ', ', array_filter( array( $p['contact_name'] . ( $p['position'] ? ' (' . $p['position'] . ')' : '' ), $p['contact_email'], $p['contact_phone'] ) ) ) . "\n";
		if ( '' !== (string) $p['message'] ) {
			$t .= "\nMessage:\n" . $p['message'] . "\n";
		}
		if ( '' !== $p['offer_title'] ) {
			$rules = GH_Partners::rules( $p );
			if ( ! $p['badge_level'] ) {
				$rules[0] = 'Badge not decided yet';
			}
			$t .= "\nOffer:     " . $p['offer_title'] . "\n" . ( $p['offer_details'] ? $p['offer_details'] . "\n" : '' ) . '- ' . implode( "\n- ", $rules ) . "\n";
			if ( $p['own_codes'] ) {
				$t .= '- Can issue single-use codes: ' . GH_Partners::code_answers()[ $p['own_codes'] ] . "\n";
			}
		} else {
			$t .= "\nNo offer yet: they'd like to hear more.\n";
		}
		return $t;
	}

	public static function partner_interest( array $p ) {
		$to = GH_Config::get( 'admin_email' );
		if ( is_email( $to ) ) {
			self::send_text( $to, 'Partner interest: ' . $p['company'], "A company has registered interest in the Gift Helper partner programme.\n\n" . self::partner_text( $p ) . "\nOpen it here (log in first): " . add_query_arg( array( 'gh' => 'coordinators', 'view' => 'district', 'partner' => $p['id'] ), home_url( '/' ) ) . "\n", $p['contact_email'] );
		}
	}

	public static function partner_received( array $p ) {
		$subject = 'Thank you for your interest in Gift Helper';
		$body    = self::h1( 'Thank you, ' . esc_html( strtok( $p['contact_name'], ' ' ) ) . '!' )
			. self::p( 'Thank you for ' . esc_html( $p['company'] ) . '\'s interest in helping us launch and grow Gift Helper, a new initiative to encourage more people to volunteer in their communities.' )
			. self::p( 'We\'ll be in touch to talk about how your company could help. Nothing will be published until we\'ve agreed it with you in writing.' )
			. self::box( '<strong style="color:' . self::BLUE . ';">What you sent us</strong><br>' . nl2br( esc_html( self::partner_text( $p ) ) ) )
			. self::p( 'Questions? Just reply to this email.', true );
		$text    = "Thank you!\n\nThank you for {$p['company']}'s interest in helping us launch and grow Gift Helper, a new initiative to encourage more people to volunteer in their communities.\n\nWe'll be in touch to talk about how your company could help. Nothing will be published until we've agreed it with you in writing.\n\nWhat you sent us:\n" . self::partner_text( $p ) . "\nQuestions? Just reply to this email.\n";
		self::send( $p['contact_email'], $subject, self::layout( $subject, $body ), $text, '', GH_Config::get( 'admin_email' ) );
	}

	/** A District admin added a coordinator to a club. */
	public static function coordinator_added( array $club, array $user ) {
		list( $u, $created ) = $user;
		$area = add_query_arg( 'gh', 'coordinators', home_url( '/' ) );
		if ( $created ) {
			$key = get_password_reset_key( $u );
			if ( is_wp_error( $key ) ) {
				return;
			}
			$link  = network_site_url( 'wp-login.php?action=rp&key=' . $key . '&login=' . rawurlencode( $u->user_login ), 'login' );
			$intro = 'You now have a coordinator login for the ' . $club['name'] . ' on Gift Helper. Your username is ' . $u->user_login . ' (or use your email address). Set your password here:';
			$label = 'Set my password';
		} else {
			$link  = $area;
			$intro = 'Your Gift Helper login can now manage the ' . $club['name'] . '\'s volunteer events.';
			$label = 'Open the coordinator area';
		}
		$subject = 'Your Gift Helper coordinator login – ' . $club['name'];
		$body    = self::h1( 'Welcome to Gift Helper' ) . self::p( esc_html( $intro ) ) . self::button( $link, $label, self::BLUE, '#ffffff' )
			. self::p( 'You\'ll find your club\'s events, volunteers and roster in the coordinator area: ' . '<a href="' . esc_url( $area ) . '" style="color:' . self::BLUE . ';">' . esc_html( GH_Events::short_host() ) . '/?gh=coordinators</a>', true );
		self::send( $u->user_email, $subject, self::layout( $subject, $body, $club['logo'], $club['name'] ), $intro . "\n" . $link . "\n\nCoordinator area: " . $area . "\n", '', GH_Config::get( 'admin_email' ) );
	}

	public static function event_rejected( array $e, $reason ) {
		$subject = 'About your volunteer page request – ' . $e['title'];
		$body    = self::h1( 'About your request' )
			. self::p( 'Thank you for asking for a volunteer page for <strong>' . esc_html( $e['title'] ) . '</strong>. We\'re not able to publish it as it stands.' )
			. ( '' !== trim( (string) $reason ) ? self::box( nl2br( esc_html( $reason ) ) ) : '' )
			. self::p( 'You\'re welcome to send a new request, or reply to this email to talk it through.' );
		$text    = "Thank you for asking for a volunteer page for {$e['title']}. We're not able to publish it as it stands.\n\n" . ( '' !== trim( (string) $reason ) ? $reason . "\n\n" : '' ) . "You're welcome to send a new request, or reply to this email to talk it through.\n";
		self::send( $e['contact_email'], $subject, self::layout( $subject, $body ), $text, '', GH_Config::get( 'admin_email' ) );
	}
}
