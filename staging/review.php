<?php
/**
 * Plugin Name: Gift Helper staging – District review guide
 * Description: STAGING ONLY. A guided start page at /review, one-click viewing as a visitor, a club or the District, and the bar on every page.
 */

defined( 'ABSPATH' ) || exit;

// One-click sign-in must never work on a real website: only in WordPress Playground or on a local test copy.
$gh_host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
if ( ! in_array( $gh_host, array( 'playground.wordpress.net', 'wpsandbox.wordpress.net', '127.0.0.1', 'localhost' ), true ) ) {
	return;
}

add_filter( 'show_admin_bar', '__return_false', 99 );

/** Link that switches who you are and opens a page. */
function gh_stage_link( $as, $go = '/' ) {
	return add_query_arg( array( 'staging-as' => $as, 'go' => rawurlencode( $go ) ), home_url( '/' ) );
}

/** Coordinator-area path for a sample event. */
function gh_stage_coord( $slug, $view = '' ) {
	$e = class_exists( 'GH_Events' ) ? GH_Events::by_slug( $slug ) : null;
	return '/?gh=coordinators' . ( $e ? '&event=' . (int) $e['id'] : '' ) . ( $view ? '&view=' . $view : '' );
}

add_action(
	'template_redirect',
	function () {
		if ( isset( $_GET['staging-as'] ) ) { // phpcs:ignore
			$as = sanitize_key( $_GET['staging-as'] ); // phpcs:ignore
			$go = isset( $_GET['go'] ) ? (string) wp_unslash( $_GET['go'] ) : '/'; // phpcs:ignore
			$go = 0 === strpos( $go, '/' ) && 0 !== strpos( $go, '//' ) ? $go : '/';
			$u  = 'club' === $as ? get_user_by( 'login', 'kloof' ) : ( 'district' === $as ? get_user_by( 'id', 1 ) : null );
			wp_clear_auth_cookie();
			if ( $u ) {
				wp_set_auth_cookie( $u->ID, true );
			}
			nocache_headers();
			wp_safe_redirect( home_url( $go ) );
			exit;
		}
		$path = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '', PHP_URL_PATH ); // phpcs:ignore
		$base = (string) wp_parse_url( home_url(), PHP_URL_PATH );
		if ( '/review' === rtrim( 0 === strpos( $path, $base ) ? substr( $path, strlen( $base ) ) : $path, '/' ) ) {
			status_header( 200 );
			nocache_headers();
			gh_stage_review();
			exit;
		}
	},
	0
);

// Browsers block PDFs inside Playground's frame, so draw the real PDF on a page instead (before the plugin answers the link).
add_action(
	'init',
	function () {
		$path = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '', PHP_URL_PATH ); // phpcs:ignore
		$base = (string) wp_parse_url( home_url(), PHP_URL_PATH );
		if ( 0 === strpos( $path, $base ) ) {
			$path = substr( $path, strlen( $base ) );
		}
		if ( ! isset( $_GET['raw'] ) && preg_match( '#^/r/([a-z0-9]{4,12})/?$#i', $path, $m ) ) { // phpcs:ignore
			nocache_headers();
			gh_stage_pdf( home_url( '/r/' . $m[1] . '?raw=1' ) );
			exit;
		}
	},
	0
);

/** Shows a PDF as pictures, one per page. */
function gh_stage_pdf( $url ) {
	header( 'Content-Type: text/html; charset=UTF-8' );
	?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Shift schedule (PDF) – review copy</title>
	<style>body{margin:0;background:#e9ecf3;font:15px/1.5 Arial,sans-serif;color:#1f2a44}.note{text-align:center;margin:14px 16px}canvas{display:block;width:calc(100% - 24px);max-width:900px;height:auto;margin:0 auto 24px;background:#fff;box-shadow:0 4px 18px rgba(0,0,0,.18)}</style></head><body>
	<p class="note" id="n">Making the PDF…</p><div id="p"></div>
	<script src="https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/build/pdf.min.js" crossorigin="anonymous"></script>
	<script>
	(async function(){
		var n=document.getElementById('n');
		try{
			var data=await (await fetch(<?php echo wp_json_encode( $url ); ?>,{credentials:'same-origin'})).arrayBuffer();
			var w=await (await fetch('https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/build/pdf.worker.min.js')).blob();
			pdfjsLib.GlobalWorkerOptions.workerSrc=URL.createObjectURL(w);
			var d=await pdfjsLib.getDocument({data:data}).promise;
			for(var i=1;i<=d.numPages;i++){var g=await d.getPage(i),v=g.getViewport({scale:2.5}),c=document.createElement('canvas');c.width=v.width;c.height=v.height;document.getElementById('p').appendChild(c);await g.render({canvasContext:c.getContext('2d'),viewport:v}).promise;}
			n.textContent='This is the PDF volunteers see when they tap the club’s WhatsApp link.';
		}catch(e){n.textContent='The PDF can’t be shown in this test copy. On the real site it opens as usual.';}
	})();
	</script>
	<?php
	gh_stage_bar();
	echo '</body></html>';
}

/** The start page. */
function gh_stage_review() {
	$gh_doc_title = 'Review copy – Gift Helper';
	$gh_meta      = '<meta name="robots" content="noindex">';
	$gh_logo      = GH_URL . 'assets/district-logo.png';
	$gh_logo_alt  = 'Rotary District 9370';
	$fd           = GH_Events::by_slug( 'kloof3' );
	$gw           = GH_Events::by_slug( 'kloof1' );
	$steps        = array(
		array(
			'As a volunteer',
			'visitor',
			array(
				array( 'See the events', 'The home page lists every club’s events in one place.', '/', 'Open the home page' ),
				array( 'Sign up for one', 'Fill in the form with any made-up details. It takes about two minutes.', '/hillcrest1', 'Open an event page' ),
				array( 'Read the thank-you email', 'It’s kept here instead of being sent.', '/?staging-emails', 'Open the emails' ),
			),
		),
		array(
			'As a club',
			'club',
			array(
				array( 'Ask for a page', 'A club fills in one form with its event, days and times.', '/new-event', 'Open the request form' ),
				array( 'Manage the volunteers', 'Tick to confirm people, then send all the confirmation emails with one button.', gh_stage_coord( 'kloof3' ), 'Open the volunteer list' ),
				array( 'See the shift schedule', 'The system makes this PDF. The colours show which shifts are short.', $fd ? '/r/' . $fd['roster_key'] : '/', 'Open the PDF schedule' ),
				array( 'Find more people', 'WhatsApp, Facebook and email messages, already written.', gh_stage_coord( 'kloof3', 'promote' ), 'Open the messages' ),
				array( 'Thank them, with a badge', 'Mark who helped, then send. Each person gets their next badge.', gh_stage_coord( 'kloof1', 'thanks' ), 'Open the thank-you page' ),
			),
		),
		array(
			'As the District',
			'district',
			array(
				array( 'Approve a club’s request', 'A sample Beach Clean-up is waiting. Check it and approve it, and its page goes live.', '/?gh=coordinators&view=district', 'Open the District page' ),
			),
		),
	);
	add_action(
		'wp_enqueue_scripts',
		function () {
			foreach ( wp_styles()->queue as $h ) {
				wp_dequeue_style( $h );
			}
			wp_enqueue_style( 'gh-fonts', 'https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600;700;800&family=Pacifico&display=swap', array(), null );
			wp_enqueue_style( 'gh-style', GH_URL . 'assets/style.css', array(), GH_VERSION );
		},
		999
	);
	include GH_DIR . 'templates/parts/head.php';
	?>
	<style>
		.rv{padding:44px 0 20px}.rv h2{color:var(--gh-blue);font-size:1.7rem;font-weight:800;margin:0 0 .5em}
		.rv-set{background:#fff;border:1px solid var(--gh-line);border-radius:16px;padding:26px 28px;margin:0 0 24px}
		.rv-row{display:flex;gap:24px;align-items:center;justify-content:space-between;padding:16px 0;border-top:1px solid var(--gh-line)}
		.rv-row h3{margin:0 0 .15em;font-size:1.1rem;color:var(--gh-blue-dark)}.rv-row p{margin:0}
		.rv-row .gh-btn{flex:0 0 220px;text-align:center}
		.rv-ask{background:var(--gh-blue);color:#fff;border-radius:16px;padding:28px;margin:0 0 24px}.rv-ask h2{color:var(--gh-gold)}
		.rv-ask ul{margin:0 0 1em;padding-left:1.2em}.rv-ask li{margin:.35em 0}.rv-ask p{margin:0}
		.gh-hero--home.rv-hero{padding-bottom:90px}
		@media (max-width:700px){.rv-row{display:block}.rv-row .gh-btn{display:block;margin-top:12px}.rv-set,.rv-ask{padding:20px}}
	</style>
	<section class="gh-hero gh-hero--home rv-hero"><div class="gh-wrap gh-hero__inner gh-hero__inner--single"><div class="gh-hero__text">
		<p class="gh-eyebrow">Review copy for Rotary District 9370</p>
		<h1>Try Gift Helper for yourself</h1>
		<div class="gh-hero__lead"><p>This is a working copy of the new gifthelper.co.za. Click anything you like: no emails are sent, and only you see what you change.</p></div>
	</div></div>
	<svg class="gh-hero__edge" viewBox="0 0 1440 60" preserveAspectRatio="none" aria-hidden="true"><path d="M0 60V30c120 20 240 30 360 18S600 0 720 6s240 40 360 42 240-18 360-24v36z"/></svg></section>
	<div class="rv"><div class="gh-wrap">
		<p style="margin:0 0 24px"><strong>The events, requests and volunteers are samples,</strong> and clubs are named only as examples. To come back to this page, press <strong>Guide</strong> in the red bar at the top.</p>
		<?php foreach ( $steps as $s ) : ?>
			<section class="rv-set"><h2><?php echo esc_html( $s[0] ); ?></h2>
				<?php foreach ( $s[2] as $r ) : ?>
					<div class="rv-row"><div><h3><?php echo esc_html( $r[0] ); ?></h3><p><?php echo esc_html( $r[1] ); ?></p></div>
					<a class="gh-btn gh-btn--small gh-btn--gold" href="<?php echo esc_url( gh_stage_link( $s[1], $r[2] ) ); ?>"><?php echo esc_html( $r[3] ); ?></a></div>
				<?php endforeach; ?>
				<?php if ( 'club' === $s[1] && $gw && ! $gw['over'] ) : ?><p style="margin:0;color:var(--gh-muted)">Sending the badges opens when the sample event ends, at 18:00 on 24 December 2026.</p><?php endif; ?>
			</section>
		<?php endforeach; ?>
		<section class="rv-set"><h2>Coming next: sponsors’ thank-you offers</h2>
			<div class="rv-row"><div><h3>See the partners page</h3><p>Companies can thank volunteers with offers linked to the badges. This opens a second copy, with made-up companies.</p></div>
			<a class="gh-btn gh-btn--small gh-btn--gold" target="_blank" rel="noopener" href="https://playground.wordpress.net/?mode=seamless&amp;blueprint-url=https://raw.githubusercontent.com/ColinHegter/gifthelper-volunteers/v2.1-partners/staging/blueprint.json&amp;url=/partners">Open the preview</a></div>
		</section>
		<section class="rv-ask"><h2>What we’re asking the District to approve</h2>
			<ul><li>The concept: one volunteer programme for all our clubs</li><li>Continued use of the District’s name and logo</li><li>A trial period, with a report back</li><li>Sending it to all the clubs</li></ul>
			<p>Questions or comments: Colin Hegter, admin@gifthelper.co.za</p>
		</section>
	</div></div>
	<?php
	include GH_DIR . 'templates/parts/foot.php';
}

// The bar on every page, so nobody mistakes this for the real site.
function gh_stage_bar() {
		if ( is_admin() ) {
			return;
		}
		$u   = wp_get_current_user();
		$who = ! $u->exists() ? 'visitor' : ( user_can( $u, 'manage_options' ) ? 'district' : 'club' );
		$l   = array( 'visitor' => array( 'Volunteer', '/' ), 'club' => array( 'Club', '/?gh=coordinators' ), 'district' => array( 'District', '/?gh=coordinators&view=district' ) );
		echo '<style>body{padding-top:44px}.gh-stagebar{position:fixed;left:0;right:0;top:0;z-index:99999;background:#c8102e;color:#fff;font:600 14px/1.3 Arial,sans-serif;display:flex;flex-wrap:wrap;gap:4px 16px;justify-content:center;align-items:center;padding:8px 12px}.gh-stagebar a{color:#fff;text-decoration:underline;padding:4px 2px}.gh-stagebar a.on{background:#fff;color:#c8102e;text-decoration:none;border-radius:6px;padding:4px 8px}@media(max-width:600px){.gh-stagebar{gap:2px 9px;font-size:13px;padding:6px}.gh-stagebar .x{display:none}}@media print{.gh-stagebar{display:none!important}}</style>';
		echo '<div class="gh-stagebar"><span class="x">Review copy: no emails are sent</span><a href="' . esc_url( home_url( '/review' ) ) . '">Guide</a><a href="' . esc_url( add_query_arg( 'staging-emails', 1, home_url( '/' ) ) ) . '">Emails</a><span>View as:</span>';
		foreach ( $l as $k => $x ) {
			echo '<a' . ( $k === $who ? ' class="on"' : '' ) . ' href="' . esc_url( gh_stage_link( $k, $x[1] ) ) . '">' . esc_html( $x[0] ) . '</a>';
		}
		echo '</div>';
}
add_action( 'wp_footer', 'gh_stage_bar', 100 );
