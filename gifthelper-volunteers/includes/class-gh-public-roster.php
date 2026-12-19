<?php
/**
 * Public link to the latest A4 roster PDF, for sharing on WhatsApp.
 *
 * Address: <site>/r/<key>, e.g. https://www.gifthelper.co.za/r/k7m2qx
 * Anyone with the link sees the latest roster straight away (no login, no other step).
 * The key is random, so the link can't be guessed. Coordinators can make a new key,
 * which stops the old link working.
 */

defined( 'ABSPATH' ) || exit;

class GH_Public_Roster {

	const OPTION   = 'gh_public_roster';
	const ALPHABET = 'abcdefghjkmnpqrstuvwxyz23456789'; // No 0/o, 1/l/i, so the link is easy to read out.
	const LENGTH   = 6;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'route' ), 0 );
	}

	/** @return array{key:string,confirmed:int} */
	private static function settings() {
		$s = get_option( self::OPTION, array() );
		$s = is_array( $s ) ? $s : array();
		if ( empty( $s['key'] ) || ! preg_match( '/^[a-z0-9]{4,16}$/', (string) $s['key'] ) ) {
			$s['key'] = self::new_key();
			update_option( self::OPTION, $s + array( 'confirmed' => 0 ), false );
		}
		return array(
			'key'       => (string) $s['key'],
			'confirmed' => empty( $s['confirmed'] ) ? 0 : 1,
		);
	}

	private static function new_key() {
		$key = '';
		$max = strlen( self::ALPHABET ) - 1;
		for ( $i = 0; $i < self::LENGTH; $i++ ) {
			$key .= self::ALPHABET[ random_int( 0, $max ) ];
		}
		return $key;
	}

	/** The link to share. */
	public static function url() {
		return home_url( '/r/' . self::settings()['key'] );
	}

	/** True when the link shows confirmed volunteers only. */
	public static function confirmed_only() {
		return (bool) self::settings()['confirmed'];
	}

	/** Makes a new link; the old one stops working at once. */
	public static function regenerate() {
		$s        = self::settings();
		$s['key'] = self::new_key();
		update_option( self::OPTION, $s, false );
	}

	public static function set_confirmed_only( $on ) {
		$s              = self::settings();
		$s['confirmed'] = $on ? 1 : 0;
		update_option( self::OPTION, $s, false );
	}

	/** WhatsApp message with the link. */
	public static function whatsapp_url() {
		$text = 'Latest volunteer roster – Rotary Club of Kloof Christmas Gift Wrapping at ' . GH_Config::get( 'venue' ) . ': ' . self::url();
		return 'https://wa.me/?text=' . rawurlencode( $text );
	}

	/* ------------------------------------------------------------------ */
	/* Serving the link                                                    */
	/* ------------------------------------------------------------------ */

	public static function route() {
		$path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : ''; // phpcs:ignore
		$base = rtrim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
		if ( '' !== $base && 0 === strpos( $path, $base ) ) {
			$path = substr( $path, strlen( $base ) );
		}
		if ( ! preg_match( '#^/r/([A-Za-z0-9]{1,32})/?$#i', $path, $m ) ) {
			return;
		}

		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // Always the latest roster, never a cached copy.
		}
		nocache_headers();
		header( 'X-LiteSpeed-Cache-Control: no-cache' );
		header( 'X-Robots-Tag: noindex, nofollow' );
		header( 'Referrer-Policy: no-referrer' );

		// Slow down anyone trying random links: 30 wrong tries per 15 minutes per connection.
		$ip_key = 'gh_pr_' . md5( isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '' ); // phpcs:ignore
		$fails  = (int) get_transient( $ip_key );
		$s      = self::settings();

		if ( $fails >= 30 || ! hash_equals( $s['key'], strtolower( $m[1] ) ) ) {
			if ( $fails < 30 ) {
				set_transient( $ip_key, $fails + 1, 15 * MINUTE_IN_SECONDS );
			}
			self::page(
				$fails >= 30 ? 429 : 404,
				'This roster link is no longer active',
				'Please ask the volunteer coordinator for the latest link.'
			);
		}

		// WhatsApp, Facebook and similar fetch the link to build a preview: give them a title and picture.
		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) $_SERVER['HTTP_USER_AGENT'] : ''; // phpcs:ignore
		if ( preg_match( '/WhatsApp|facebookexternalhit|Facebot|TelegramBot|Twitterbot|Slackbot|LinkedInBot|Discordbot|SkypeUriPreview|Iframely|Embedly/i', $ua ) ) {
			self::preview();
		}

		$confirmed = (bool) $s['confirmed'];
		$pdf       = GH_Roster_PDF::build( GH_Roster_PDF::names( GH_Data::schedule(), $confirmed ), GH_Config::get( 'venue' ), $confirmed );
		$now       = new DateTimeImmutable( 'now', new DateTimeZone( 'Africa/Johannesburg' ) );
		status_header( 200 );
		header( 'Content-Type: application/pdf' );
		header( 'Content-Disposition: inline; filename="GiftHelper_Roster_' . $now->format( 'Y-m-d-Hi' ) . '.pdf"' );
		header( 'Content-Length: ' . strlen( $pdf ) );
		if ( 'HEAD' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) ) { // phpcs:ignore
			echo $pdf; // phpcs:ignore WordPress.Security.EscapeOutput -- binary PDF.
		}
		exit;
	}

	/** Link preview for chat apps (names are never included). */
	private static function preview() {
		$title = 'Volunteer roster – Christmas Gift Wrapping';
		$desc  = 'Rotary Club of Kloof at ' . GH_Config::get( 'venue' ) . '. Tap to open the latest roster (PDF).';
		$img   = GH_URL . GH_Promo::POSTER_OG;
		status_header( 200 );
		header( 'Content-Type: text/html; charset=UTF-8' );
		echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="robots" content="noindex, nofollow"><title>' . esc_html( $title ) . '</title>'
			. '<meta property="og:type" content="website"><meta property="og:site_name" content="Rotary Club of Kloof">'
			. '<meta property="og:title" content="' . esc_attr( $title ) . '"><meta property="og:description" content="' . esc_attr( $desc ) . '">'
			. '<meta property="og:url" content="' . esc_url( self::url() ) . '"><meta property="og:image" content="' . esc_url( $img ) . '">'
			. '<meta property="og:image:width" content="1000"><meta property="og:image:height" content="1095">'
			. '</head><body><p>' . esc_html( $desc ) . '</p></body></html>';
		exit;
	}

	/** A small branded message page. */
	private static function page( $status, $title, $text ) {
		status_header( $status );
		header( 'Content-Type: text/html; charset=UTF-8' );
		$logo = GH_URL . 'assets/logo-blue-gold.png';
		echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><title>' . esc_html( $title ) . '</title>'
			. '<style>body{margin:0;font:16px/1.5 "Open Sans",Arial,sans-serif;background:#17458f;color:#17334f;display:flex;min-height:100vh;align-items:center;justify-content:center;padding:20px;box-sizing:border-box}'
			. '.c{background:#fff;border-top:6px solid #f7a81b;border-radius:14px;max-width:420px;padding:28px;text-align:center}img{max-width:220px;height:auto}h1{color:#17458f;font-size:1.3rem}</style></head>'
			. '<body><div class="c"><img src="' . esc_url( $logo ) . '" alt="Rotary Club of Kloof"><h1>' . esc_html( $title ) . '</h1><p>' . esc_html( $text ) . '</p></div></body></html>';
		exit;
	}
}
