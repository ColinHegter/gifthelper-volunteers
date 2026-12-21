<?php
/**
 * Promoting an event: shifts that still need people, ready-made messages and share buttons.
 */

defined( 'ABSPATH' ) || exit;

class GH_Promo {

	/** "Thu 17 Dec (morning, afternoon)" lines grouped by date, at most $max dates. */
	public static function gap_lines( array $e, array $gaps, $max = 5 ) {
		$by = array();
		foreach ( $gaps as $g ) {
			$name            = '' !== $g['label'] ? strtolower( $g['label'] ) : $g['time'];
			$by[ $g['day'] ][] = ( $e['multi_role'] ? $g['role'] . ' ' : '' ) . $name;
		}
		$per_day = array_count_values( array_column( $e['shifts'], 'day' ) );
		$lines   = array();
		foreach ( array_slice( $by, 0, $max, true ) as $d => $list ) {
			$lines[] = GH_Config::date_label( $d ) . ( count( $list ) === $per_day[ $d ] && count( $list ) > 1 ? ' (all day)' : ' (' . implode( ', ', $list ) . ')' );
		}
		if ( count( $by ) > $max ) {
			$lines[] = 'and ' . ( count( $by ) - $max ) . ' more day' . ( 1 === count( $by ) - $max ? '' : 's' );
		}
		return $lines;
	}

	public static function share_text( array $e ) {
		return 'Volunteers needed! The ' . $e['club']['name'] . ' needs help with ' . $e['title'] . ( $e['dates'] ? ', ' . $e['dates'] : '' ) . ( $e['venue'] ? ' at ' . $e['venue'] : '' ) . '. Sign up here:';
	}

	/** Ready-made messages for the coordinator Promote tab. */
	public static function messages( array $e ) {
		$club  = $e['club']['name'];
		$url   = $e['short_url'];
		$lines = self::gap_lines( $e, GH_Data::gaps( $e ) );
		$need  = $lines ? "\n\nWe especially need help on:\n• " . implode( "\n• ", $lines ) : '';
		$need1 = $lines ? ' We especially need help on ' . implode( '; ', array_slice( $lines, 0, 3 ) ) . '.' : '';
		$where = $e['venue'] ? ' at ' . $e['venue'] : '';
		$when  = $e['dates'] ? ', ' . $e['dates'] : '';
		$intro = wp_trim_words( (string) $e['description'], 45 );
		$roles = $e['multi_role'] ? "\n\nRoles: " . implode( ', ', array_column( $e['roles'], 'name' ) ) . '.' : '';
		$tag   = '#' . preg_replace( '/[^A-Za-z0-9]/', '', ucwords( $club ) );

		return array(
			'whatsapp' => array(
				'label' => 'WhatsApp message or status',
				'text'  => "🙌 *Volunteers needed!*\n\nThe {$club} needs volunteers for *{$e['title']}*{$where}{$when}.\n\n{$intro}{$roles}{$need}\n\nChoose your shifts in 2 minutes: {$url}",
			),
			'facebook' => array(
				'label' => 'Facebook or Instagram post',
				'text'  => "Volunteers needed: {$e['title']}{$when} 🙌\n\n{$intro}{$roles}{$need}\n\n👉 Sign up at {$url} (link in bio)\n\n#Rotary #RotaryDistrict9370 {$tag} #Volunteer #ServiceAboveSelf",
			),
			'email'    => array(
				'label'   => 'Email to members and friends',
				'subject' => 'Volunteers needed: ' . $e['title'] . $when,
				'text'    => "Hi everyone,\n\nThe {$club} needs volunteers for {$e['title']}{$where}{$when}.\n\n{$intro}{$need1}\n\nPlease sign up at {$url} – it takes two minutes – and forward this email to family, friends and colleagues who might like to help.\n\nThank you,\n{$club}",
			),
		);
	}

	public static function where_to_share() {
		return array(
			'Your club\'s WhatsApp groups and members\' own networks (WhatsApp status, email, LinkedIn)',
			'Community Facebook groups for the area (check each group\'s rules on posts first)',
			'Neighbourhood, residents\' association and security-estate WhatsApp groups',
			'The venue or event organiser: ask them to share the page and picture',
			'Schools: many high-school learners need community-service hours (if your event accepts under-18s)',
			'Churches, sports and social clubs, U3A and retirement villages',
			'Local community newspapers, websites and newsletters',
		);
	}

	/** @return array name => array( label, url ) */
	public static function share_links( $text, $url, $subject = 'Volunteers needed' ) {
		return array(
			'whatsapp' => array( 'WhatsApp', 'https://wa.me/?text=' . rawurlencode( $text . ' ' . $url ) ),
			'facebook' => array( 'Facebook', 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $url ) ),
			'x'        => array( 'X', 'https://twitter.com/intent/tweet?text=' . rawurlencode( $text ) . '&url=' . rawurlencode( $url ) ),
			'email'    => array( 'Email', 'mailto:?subject=' . rawurlencode( $subject ) . '&body=' . rawurlencode( $text . "\n\n" . $url ) ),
		);
	}

	/** Share buttons, a native "Share" button on phones, and copy link. */
	public static function share_buttons( $url, $text, $image = '', $heading = '' ) {
		$icons = array(
			'whatsapp' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8s-.4-.1-.6.1-.7.8-.8 1-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.3-.4.7-1.3a.5.5 0 0 0 0-.5c0-.1-.6-1.4-.8-1.9s-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.7 11.8 11.8 0 0 0 4.5 4c1.7.7 2.3.8 3.2.6a2.7 2.7 0 0 0 1.8-1.2 2.2 2.2 0 0 0 .2-1.3c-.1-.1-.3-.2-.5-.3z"/></svg>',
			'facebook' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M13.5 22v-8.2h2.8l.4-3.2h-3.2V8.5c0-.9.3-1.6 1.6-1.6h1.7V4.1a23 23 0 0 0-2.5-.1c-2.5 0-4.2 1.5-4.2 4.3v2.4H7.3v3.2h2.8V22z"/></svg>',
			'x'        => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M17.8 3h3.1l-6.8 7.7L22 21h-6.2l-4.9-6.4L5.3 21H2.2l7.2-8.3L1.8 3h6.4l4.4 5.8zm-1.1 16.2h1.7L7.4 4.7H5.6z"/></svg>',
			'email'    => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 5h18a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1zm9 7.4L4 7.2V17h16V7.2zM5.2 7l6.8 4.4L18.8 7z"/></svg>',
		);
		ob_start();
		?>
		<div class="gh-share" data-gh-share data-url="<?php echo esc_url( $url ); ?>" data-text="<?php echo esc_attr( $text ); ?>" data-image="<?php echo esc_url( $image ); ?>">
			<?php if ( $heading ) : ?><p class="gh-share__title"><?php echo esc_html( $heading ); ?></p><?php endif; ?>
			<div class="gh-share__row">
				<button type="button" class="gh-share__btn gh-share__btn--native" data-gh-native hidden><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 16a3 3 0 0 0-2.4 1.2l-6.7-3.4a3 3 0 0 0 0-1.6l6.7-3.4A3 3 0 1 0 15 7l-6.7 3.4a3 3 0 1 0 0 3.2L15 17a3 3 0 1 0 3-1z"/></svg>Share</button>
				<?php foreach ( self::share_links( $text, $url ) as $k => $l ) : ?>
					<a class="gh-share__btn gh-share__btn--<?php echo esc_attr( $k ); ?>" href="<?php echo esc_url( $l[1] ); ?>" target="_blank" rel="noopener"><?php echo $icons[ $k ]; // phpcs:ignore ?><?php echo esc_html( $l[0] ); ?></a>
				<?php endforeach; ?>
				<button type="button" class="gh-share__btn gh-share__btn--copy" data-gh-copy="<?php echo esc_attr( $url ); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16 1H4a2 2 0 0 0-2 2v14h2V3h12zm3 4H8a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2zm0 16H8V7h11z"/></svg><span>Copy link</span></button>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}
}
