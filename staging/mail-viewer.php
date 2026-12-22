<?php
/**
 * Plugin Name: Gift Helper staging – email viewer
 * Description: STAGING ONLY. Emails are not sent: they are kept here and shown at /?staging-emails.
 */

defined( 'ABSPATH' ) || exit;

// Keep every email instead of sending it.
add_filter(
	'pre_wp_mail',
	function ( $null, $atts ) {
		$mails   = get_option( 'gh_staging_mails', array() );
		$mails   = is_array( $mails ) ? $mails : array();
		$headers = is_array( $atts['headers'] ) ? implode( "\n", $atts['headers'] ) : (string) $atts['headers'];
		array_unshift(
			$mails,
			array(
				'time'    => current_time( 'j M Y H:i:s' ),
				'to'      => is_array( $atts['to'] ) ? implode( ', ', $atts['to'] ) : (string) $atts['to'],
				'subject' => (string) $atts['subject'],
				'headers' => $headers,
				'html'    => false !== stripos( $headers, 'text/html' ),
				'body'    => (string) $atts['message'],
			)
		);
		update_option( 'gh_staging_mails', array_slice( $mails, 0, 150 ), false );
		return true;
	},
	10,
	2
);

// The email viewer page.
add_action(
	'template_redirect',
	function () {
		if ( ! isset( $_GET['staging-emails'] ) ) { // phpcs:ignore
			return;
		}
		$mails = get_option( 'gh_staging_mails', array() );
		$mails = is_array( $mails ) ? $mails : array();
		$open  = isset( $_GET['n'] ) ? (int) $_GET['n'] : -1; // phpcs:ignore
		header( 'Content-Type: text/html; charset=UTF-8' );
		echo '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Staging emails</title>';
		echo '<style>body{font:15px/1.5 Arial,sans-serif;margin:0;background:#f4f6fb;color:#1f2a44}header{background:#17458f;color:#fff;padding:14px 20px}header a{color:#f7a81b}main{display:grid;grid-template-columns:minmax(280px,420px) 1fr;gap:0;min-height:calc(100vh - 60px)}ul{list-style:none;margin:0;padding:0;border-right:1px solid #d9deea;background:#fff;overflow:auto}li a{display:block;padding:10px 16px;border-bottom:1px solid #eef0f6;color:inherit;text-decoration:none}li a.on,li a:hover{background:#eef4ff}small{color:#5b6680}section{padding:16px}iframe{width:100%;height:80vh;border:1px solid #d9deea;background:#fff;border-radius:8px}pre{white-space:pre-wrap;background:#fff;padding:16px;border:1px solid #d9deea;border-radius:8px}</style></head><body>';
		echo '<header><strong>Staging emails</strong> – nothing is really sent. ' . count( $mails ) . ' kept. <a href="' . esc_url( home_url( '/' ) ) . '">Back to the site</a></header><main><ul>';
		foreach ( $mails as $i => $m ) {
			echo '<li><a class="' . ( $i === $open ? 'on' : '' ) . '" href="' . esc_url( add_query_arg( array( 'staging-emails' => 1, 'n' => $i ), home_url( '/' ) ) ) . '"><strong>' . esc_html( $m['subject'] ) . '</strong><br><small>To ' . esc_html( $m['to'] ) . ' · ' . esc_html( $m['time'] ) . '</small></a></li>';
		}
		if ( ! $mails ) {
			echo '<li style="padding:16px">No emails yet. Sign up for an event or use the coordinator area, then come back.</li>';
		}
		echo '</ul><section>';
		if ( isset( $mails[ $open ] ) ) {
			$m = $mails[ $open ];
			echo '<p><strong>' . esc_html( $m['subject'] ) . '</strong><br><small>To: ' . esc_html( $m['to'] ) . '<br>' . nl2br( esc_html( $m['headers'] ) ) . '</small></p>';
			echo $m['html'] ? '<iframe sandbox="" srcdoc="' . esc_attr( $m['body'] ) . '"></iframe>' : '<pre>' . esc_html( $m['body'] ) . '</pre>';
		} else {
			echo '<p>Choose an email on the left.</p>';
		}
		echo '</section></main></body></html>';
		exit;
	},
	0
);

// A banner on every page, so nobody mistakes staging for the real site.
$gh_banner = function () {
	if ( is_admin() ) {
		return;
	}
	echo '<style>body{padding-bottom:48px}@media print{.gh-stagebar{display:none!important}}</style><div class="gh-stagebar" style="position:fixed;left:0;right:0;bottom:0;z-index:99999;background:#c8102e;color:#fff;font:600 14px/1.4 Arial,sans-serif;text-align:center;padding:8px 12px">STAGING – test copy of Gift Helper. Emails are not sent: <a style="color:#fff;text-decoration:underline" href="' . esc_url( add_query_arg( 'staging-emails', 1, home_url( '/' ) ) ) . '">see them here</a>. Logins: admin / password (District admin) · kloof / kloof-staging · hillcrest / hillcrest-staging</div>';
};
add_action( 'wp_footer', $gh_banner, 100 );
