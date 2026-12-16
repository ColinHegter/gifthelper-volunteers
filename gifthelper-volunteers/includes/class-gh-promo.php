<?php
/**
 * Promotion: shifts that still need volunteers, share links and ready-made messages.
 * Only counts are made public – never names or contact details.
 */

defined( 'ABSPATH' ) || exit;

class GH_Promo {

	const POSTER    = 'assets/poster.jpg';
	const POSTER_OG = 'assets/poster-og.jpg';

	/** Address people are sent to (the sign-up page, or the home page). */
	public static function site_url() {
		$pid = (int) GH_Config::get( 'page_id' );
		if ( $pid && (int) get_option( 'page_on_front' ) === $pid ) {
			return home_url( '/' );
		}
		return $pid ? get_permalink( $pid ) : home_url( '/' );
	}

	/** Short address for messages, e.g. "www.gifthelper.co.za". */
	public static function short_url() {
		$host = wp_parse_url( home_url(), PHP_URL_HOST );
		return ( 0 === strpos( (string) $host, 'www.' ) ? '' : 'www.' ) . $host;
	}

	public static function target() {
		$t = (int) GH_Config::get( 'target' );
		return $t > 0 ? $t : 4;
	}

	/**
	 * Shifts on dates that haven't passed where fewer active volunteers are available than the target.
	 *
	 * @return array[] Each: date, shift, label, have, need.
	 */
	public static function gaps() {
		$target = self::target();
		$out    = array();
		foreach ( GH_Data::schedule() as $d => $cells ) {
			if ( GH_Config::is_past( $d ) ) {
				continue;
			}
			foreach ( $cells as $s => $c ) {
				$have = count( $c['confirmed'] ) + count( $c['available'] );
				if ( $have < $target ) {
					$out[] = array(
						'date'  => $d,
						'shift' => $s,
						'label' => GH_Config::slot_label( GH_Config::slot_key( $d, $s ) ),
						'have'  => $have,
						'need'  => $target - $have,
					);
				}
			}
		}
		return $out;
	}

	/** True once the project dates are over. */
	public static function is_over() {
		return GH_Config::is_past( GH_Config::END_DATE );
	}

	/** "Thu 17 Dec (afternoon, late afternoon)" lines grouped by date, at most $max dates. */
	public static function gap_lines( array $gaps, $max = 5 ) {
		$by = array();
		foreach ( $gaps as $g ) {
			$by[ $g['date'] ][] = strtolower( GH_Config::shifts()[ $g['shift'] ]['label'] );
		}
		$lines = array();
		foreach ( array_slice( $by, 0, $max, true ) as $d => $shifts ) {
			$lines[] = GH_Config::date_label( $d ) . ( count( $shifts ) === count( GH_Config::shifts() ) ? ' (all day)' : ' (' . implode( ', ', $shifts ) . ')' );
		}
		if ( count( $by ) > $max ) {
			$lines[] = 'and ' . ( count( $by ) - $max ) . ' more day' . ( count( $by ) - $max === 1 ? '' : 's' );
		}
		return $lines;
	}

	/* ------------------------------------------------------------------ */
	/* Messages                                                            */
	/* ------------------------------------------------------------------ */

	/** One-line share text for buttons on the public page. */
	public static function share_text() {
		$venue = GH_Config::get( 'venue' );
		return '🎁 Upper Highway volunteers needed! Help the Rotary Club of Kloof wrap Christmas gifts at ' . $venue . ', 16–24 December 2026. All ages that can wrap a gift are welcome, and 100% of funds raised support Rotary community projects in our area. Sign up here:';
	}

	/** Ready-made messages for the coordinator Promote tab. */
	public static function messages() {
		$venue = GH_Config::get( 'venue' );
		$url   = self::short_url();
		$gaps  = self::gaps();
		$lines = self::gap_lines( $gaps );
		$need  = $lines ? "\n\nWe especially need help on:\n• " . implode( "\n• ", $lines ) : '';
		$t     = array_column( GH_Config::shifts(), 'time' );
		$times = count( $t ) > 1 ? implode( ', ', array_slice( $t, 0, -1 ) ) . ' and ' . end( $t ) : implode( '', $t );
		$need1 = $lines ? ' We especially need help on ' . implode( '; ', array_slice( $lines, 0, 3 ) ) . '.' : '';

		return array(
			'whatsapp' => array(
				'label' => 'WhatsApp message or status',
				'text'  => "🎄 *Upper Highway volunteers needed!* 🎁\n\nLive in Kloof, Hillcrest, Gillitts, Waterfall, Botha's Hill or nearby? Join the Rotary Club of Kloof's team of Christmas elves and help wrap gifts for a good cause at *{$venue}*, 16–24 December 2026. All ages that can wrap a gift are welcome – no experience needed!{$need}\n\n100% of funds raised support Rotary community projects in our area.\n\nRegister in 2 minutes: {$url}",
			),
			'facebook' => array(
				'label' => 'Facebook or Instagram post',
				'text'  => "The joy of giving at Christmas 🎄🎁\n\nCalling all Upper Highway elves! The Rotary Club of Kloof needs volunteers from Kloof, Hillcrest, Gillitts, Waterfall, Botha's Hill and surrounds for our Christmas gift-wrapping station at {$venue}, 16–24 December 2026. Shoppers bring their gifts, we wrap them, and every donation goes to Rotary community projects in our area – 100% of funds raised.\n\nCan you fold paper and share a smile? Then you can help! Choose one shift or as many as you like.{$need}\n\n👉 Register to volunteer at {$url} (link in bio)\n\n#UpperHighway #Kloof #Hillcrest #Gillitts #Waterfall #HillcrestCorner #RotaryClubOfKloof #Volunteer #ChristmasGiftWrapping #ServiceAboveSelf",
			),
			'email'    => array(
				'label'   => 'Email to Rotary members and friends',
				'subject' => 'Volunteers needed: Christmas gift wrapping at ' . $venue . ', 16–24 December',
				'text'    => "Hi everyone,\n\nIf you live in the Upper Highway area, this is a lovely way to give back close to home. The Rotary Club of Kloof is running our Christmas gift-wrapping station at {$venue} from 16 to 24 December 2026, and we need volunteers. Shoppers bring their gifts to us and make a donation of their choice. 100% of the funds raised go to Rotary community projects in our area.\n\nShifts are {$times}. Anyone who can wrap a gift is welcome (under-18s with a parent or guardian's agreement), and no experience is needed.{$need1}\n\nPlease register at {$url} – it takes two minutes – and forward this email to family, friends and colleagues who might like to help.\n\nThank you,\nRotary Club of Kloof",
			),
		);
	}

	/** Where to share locally, shown in the coordinator Promote tab. */
	public static function where_to_share() {
		return array(
			'Upper Highway community Facebook groups (Kloof, Hillcrest, Gillitts, Waterfall, Botha\'s Hill, Forest Hills). Check each group\'s rules on posts first.',
			'Neighbourhood, residents\' association and security-estate WhatsApp groups',
			'Hillcrest Corner: ask the centre to share the poster on its Facebook and Instagram pages and display it in the mall',
			'Schools in the area: many high-school learners need community-service hours (under-18s need a parent or guardian\'s agreement on the form)',
			'Churches, sports and social clubs, U3A and retirement villages in the Upper Highway',
			'Rotary members\' own networks: email, WhatsApp status and LinkedIn',
			'Local media: the Highway Mail community newspaper and Upper Highway community websites and newsletters',
		);
	}

	/* ------------------------------------------------------------------ */
	/* Share links                                                         */
	/* ------------------------------------------------------------------ */

	/** @return array name => array( label, url ) */
	public static function share_links( $text = null, $url = null ) {
		$text = null === $text ? self::share_text() : $text;
		$url  = null === $url ? self::site_url() : $url;
		return array(
			'whatsapp' => array( 'WhatsApp', 'https://wa.me/?text=' . rawurlencode( $text . ' ' . $url ) ),
			'facebook' => array( 'Facebook', 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $url ) ),
			'x'        => array( 'X', 'https://twitter.com/intent/tweet?text=' . rawurlencode( $text ) . '&url=' . rawurlencode( $url ) ),
			'email'    => array( 'Email', 'mailto:?subject=' . rawurlencode( 'Volunteers needed: Christmas gift wrapping at ' . GH_Config::get( 'venue' ) ) . '&body=' . rawurlencode( $text . "\n\n" . $url ) ),
		);
	}

	/** Share buttons, plus a native "Share" button (sends the poster on phones that support it) and copy link. */
	public static function share_buttons( $heading = '' ) {
		$url   = self::site_url();
		$text  = self::share_text();
		$icons = array(
			'whatsapp' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8s-.4-.1-.6.1-.7.8-.8 1-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.3-.4.7-1.3a.5.5 0 0 0 0-.5c0-.1-.6-1.4-.8-1.9s-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.7 11.8 11.8 0 0 0 4.5 4c1.7.7 2.3.8 3.2.6a2.7 2.7 0 0 0 1.8-1.2 2.2 2.2 0 0 0 .2-1.3c-.1-.1-.3-.2-.5-.3z"/></svg>',
			'facebook' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M13.5 22v-8.2h2.8l.4-3.2h-3.2V8.5c0-.9.3-1.6 1.6-1.6h1.7V4.1a23 23 0 0 0-2.5-.1c-2.5 0-4.2 1.5-4.2 4.3v2.4H7.3v3.2h2.8V22z"/></svg>',
			'x'        => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M17.8 3h3.1l-6.8 7.7L22 21h-6.2l-4.9-6.4L5.3 21H2.2l7.2-8.3L1.8 3h6.4l4.4 5.8zm-1.1 16.2h1.7L7.4 4.7H5.6z"/></svg>',
			'email'    => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 5h18a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1zm9 7.4L4 7.2V17h16V7.2zM5.2 7l6.8 4.4L18.8 7z"/></svg>',
		);
		ob_start();
		?>
		<div class="gh-share" data-gh-share data-url="<?php echo esc_url( $url ); ?>" data-text="<?php echo esc_attr( $text ); ?>" data-image="<?php echo esc_url( GH_URL . self::POSTER_OG ); ?>">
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

	/* ------------------------------------------------------------------ */
	/* Social previews                                                     */
	/* ------------------------------------------------------------------ */

	/** Open Graph / X card tags for the stand-alone sign-up page. */
	public static function meta_tags() {
		$title = 'Volunteers Needed – Rotary Club of Kloof Christmas Gift Wrapping';
		$desc  = 'Upper Highway volunteers: join our team of Christmas elves at ' . GH_Config::get( 'venue' ) . ', 16–24 December 2026. All ages that can wrap a gift are welcome. 100% of funds raised support Rotary community projects in our area.';
		$img   = GH_URL . self::POSTER_OG;
		$tags  = array(
			array( 'name', 'description', $desc ),
			array( 'property', 'og:type', 'website' ),
			array( 'property', 'og:site_name', 'Rotary Club of Kloof' ),
			array( 'property', 'og:title', $title ),
			array( 'property', 'og:description', $desc ),
			array( 'property', 'og:url', self::site_url() ),
			array( 'property', 'og:image', $img ),
			array( 'property', 'og:image:secure_url', $img ),
			array( 'property', 'og:image:type', 'image/jpeg' ),
			array( 'property', 'og:image:width', '1000' ),
			array( 'property', 'og:image:height', '1095' ),
			array( 'property', 'og:image:alt', 'Volunteers needed: Christmas gift wrapping with the Rotary Club of Kloof at Hillcrest Corner, 16 to 24 December 2026' ),
			array( 'property', 'og:locale', 'en_ZA' ),
			array( 'name', 'twitter:card', 'summary_large_image' ),
			array( 'name', 'twitter:title', $title ),
			array( 'name', 'twitter:description', $desc ),
			array( 'name', 'twitter:image', $img ),
		);
		$out = '';
		foreach ( $tags as $t ) {
			$out .= '<meta ' . $t[0] . '="' . esc_attr( $t[1] ) . '" content="' . esc_attr( $t[2] ) . "\">\n\t";
		}
		return $out;
	}
}
