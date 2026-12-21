<?php
/**
 * Simple message page.
 *
 * @var string $gh_title
 * @var string $gh_html Already escaped.
 */

defined( 'ABSPATH' ) || exit;
$gh_doc_title = $gh_title . ' – Gift Helper';
$gh_meta      = '<meta name="robots" content="noindex, nofollow">';
$gh_logo      = GH_URL . 'assets/district-logo.png';
$gh_logo_alt  = 'Rotary District 9370';
include GH_DIR . 'templates/parts/head.php';
?>
	<section class="gh-signup">
		<div class="gh-wrap">
			<div class="gh-card gh-card--narrow gh-center">
				<h1 class="gh-card__title" style="padding:0"><?php echo esc_html( $gh_title ); ?></h1>
				<div class="gh-message"><?php echo $gh_html; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped by the caller. ?></div>
			</div>
		</div>
	</section>
<?php include GH_DIR . 'templates/parts/foot.php'; ?>
