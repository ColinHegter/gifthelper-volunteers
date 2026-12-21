<?php
/**
 * Start of a stand-alone page: <head>, top bar.
 *
 * @var string $gh_doc_title Browser title.
 * @var string $gh_meta      Link-preview tags (already escaped).
 * @var string $gh_theme     rotary | festive
 * @var string $gh_logo      Logo for the top bar.
 * @var string $gh_logo_alt
 * @var string $gh_cta_url   Optional button in the top bar.
 * @var string $gh_cta_label
 */

defined( 'ABSPATH' ) || exit;
$gh_theme = isset( $gh_theme ) && 'festive' === $gh_theme ? 'festive' : 'rotary';
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?php echo esc_html( $gh_doc_title ); ?></title>
	<?php echo isset( $gh_meta ) ? $gh_meta : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped when built. ?>
	<meta name="theme-color" content="#17458F">
	<?php
	remove_action( 'wp_head', '_wp_render_title_tag', 1 );
	wp_head();
	?>
</head>
<body <?php body_class( 'gh-standalone' ); ?>>
<?php
if ( function_exists( 'wp_body_open' ) ) {
	wp_body_open();
}
?>
<div class="gh-page gh-page--full gh-theme--<?php echo esc_attr( $gh_theme ); ?>">
	<header class="gh-topbar">
		<div class="gh-wrap gh-topbar__inner">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="gh-topbar__home"><img class="gh-topbar__logo" src="<?php echo esc_url( $gh_logo ); ?>" alt="<?php echo esc_attr( $gh_logo_alt ); ?>"></a>
			<?php if ( ! empty( $gh_cta_url ) ) : ?>
				<a class="gh-topbar__cta" href="<?php echo esc_url( $gh_cta_url ); ?>"><?php echo esc_html( $gh_cta_label ); ?></a>
			<?php endif; ?>
		</div>
	</header>
