<?php
/**
 * End of a stand-alone page: District footer.
 *
 * @var string $gh_footer_tag Optional line in script type.
 */

defined( 'ABSPATH' ) || exit;
?>
	<footer class="gh-footer">
		<div class="gh-wrap gh-footer__inner">
			<img src="<?php echo esc_url( GH_URL . 'assets/district-logo-white.png' ); ?>" alt="Rotary District 9370" width="460" height="178" class="gh-footer__logo">
			<div>
				<p class="gh-script gh-footer__tag"><?php echo esc_html( ! empty( $gh_footer_tag ) ? $gh_footer_tag : 'Service Above Self' ); ?></p>
				<p class="gh-footer__small">&copy; <?php echo esc_html( GH_Config::now()->format( 'Y' ) ); ?> Rotary District 9370 ·
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>">All volunteer opportunities</a> ·
					<a href="<?php echo esc_url( home_url( '/new-event' ) ); ?>">Rotary clubs: request a volunteer page</a> ·
					<a href="<?php echo esc_url( home_url( '/partners' ) ); ?>">Partners</a> ·
					<a href="<?php echo esc_url( add_query_arg( 'gh', 'coordinators', home_url( '/' ) ) ); ?>">Coordinator login</a></p>
			</div>
		</div>
	</footer>
</div>
<?php wp_footer(); ?>
</body>
</html>
