<?php
/**
 * Stand-alone page used for the sign-up page chosen in Volunteers → Settings.
 * The theme's header, footer and styles are not used, so it looks the same on any theme.
 */

defined( 'ABSPATH' ) || exit;
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php if ( ! current_theme_supports( 'title-tag' ) ) : ?>
		<title>Volunteers Needed – Rotary Club of Kloof Christmas Gift Wrapping</title>
	<?php endif; ?>
	<?php echo GH_Promo::meta_tags(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped when built. ?>
	<meta name="theme-color" content="#17458F">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'gh-standalone' ); ?>>
<?php
if ( function_exists( 'wp_body_open' ) ) {
	wp_body_open();
}
echo GH_Form::render( 'full' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in the template.
wp_footer();
?>
</body>
</html>
