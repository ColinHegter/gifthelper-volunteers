<?php
/**
 * Public link to an event's latest roster PDF, for sharing on WhatsApp: <site>/r/<key>, e.g. /r/k7m2qx.
 * Anyone with the link sees the latest roster straight away. Each event has its own random key,
 * and coordinators can make a new one, which stops the old link working.
 */

defined( 'ABSPATH' ) || exit;

class GH_Public_Roster {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'route' ), 0 );
	}

	public static function whatsapp_url( array $e ) {
		$text = 'Latest volunteer roster – ' . $e['title'] . ', ' . $e['club']['name'] . ': ' . GH_Events::roster_url( $e );
		return 'https://wa.me/?text=' . rawurlencode( $text );
	}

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
		$e      = $fails < 30 ? GH_Events::by_roster_key( strtolower( $m[1] ) ) : null;
		if ( ! $e ) {
			if ( $fails < 30 ) {
				set_transient( $ip_key, $fails + 1, 15 * MINUTE_IN_SECONDS );
			}
			self::page( $fails >= 30 ? 429 : 404, 'This roster link is no longer active', 'Please ask the volunteer coordinator for the latest link.' );
		}

		// WhatsApp, Facebook and similar fetch the link to build a preview: give them a title and picture, never names.
		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) $_SERVER['HTTP_USER_AGENT'] : ''; // phpcs:ignore
		if ( preg_match( '/WhatsApp|facebookexternalhit|Facebot|TelegramBot|Twitterbot|Slackbot|LinkedInBot|Discordbot|SkypeUriPreview|Iframely|Embedly/i', $ua ) ) {
			self::preview( $e );
		}

		$confirmed = ! empty( $e['settings']['roster_confirmed_only'] );
		$pdf       = GH_Roster_PDF::build( $e, GH_Data::schedule( $e ), $confirmed );
		status_header( 200 );
		header( 'Content-Type: application/pdf' );
		header( 'Content-Disposition: inline; filename="' . GH_Roster_PDF::filename( $e, false ) . '"' );
		header( 'Content-Length: ' . strlen( $pdf ) );
		if ( 'HEAD' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) ) { // phpcs:ignore
			echo $pdf; // phpcs:ignore WordPress.Security.EscapeOutput -- binary PDF.
		}
		exit;
	}

	private static function preview( array $e ) {
		$title = 'Volunteer roster – ' . $e['title'];
		$desc  = $e['club']['name'] . ( $e['venue'] ? ' at ' . $e['venue'] : '' ) . '. Tap to open the latest roster (PDF).';
		status_header( 200 );
		header( 'Content-Type: text/html; charset=UTF-8' );
		echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="robots" content="noindex, nofollow"><title>' . esc_html( $title ) . '</title>'
			. GH_Router::meta_tags( $title, $desc, GH_Events::roster_url( $e ), $e['social'] ? $e['social'] : GH_URL . 'assets/district-logo.png' ) // phpcs:ignore
			. '</head><body><p>' . esc_html( $desc ) . '</p></body></html>';
		exit;
	}

	private static function page( $status, $title, $text ) {
		status_header( $status );
		header( 'Content-Type: text/html; charset=UTF-8' );
		echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><title>' . esc_html( $title ) . '</title>'
			. '<style>body{margin:0;font:16px/1.5 "Open Sans",Arial,sans-serif;background:#17458f;color:#17334f;display:flex;min-height:100vh;align-items:center;justify-content:center;padding:20px;box-sizing:border-box}'
			. '.c{background:#fff;border-top:6px solid #f7a81b;border-radius:14px;max-width:420px;padding:28px;text-align:center}img{max-width:220px;height:auto}h1{color:#17458f;font-size:1.3rem}</style></head>'
			. '<body><div class="c"><img src="' . esc_url( GH_URL . 'assets/district-logo.png' ) . '" alt="Rotary District 9370"><h1>' . esc_html( $title ) . '</h1><p>' . esc_html( $text ) . '</p></div></body></html>';
		exit;
	}
}
