<?php
/**
 * Coordinator area: promote the sign-up page. Messages update automatically with the shifts that still need people.
 */

defined( 'ABSPATH' ) || exit;

$gh_gaps = GH_Promo::gaps();
$gh_msgs = GH_Promo::messages();
?>
<h3 class="gh-coord__h">Promote the sign-up page</h3>
<p class="gh-muted">Copy a ready-made message, or share the page directly. The messages list the shifts that still need volunteers, so they stay up to date. Copy a fresh one each time you post.</p>

<div class="gh-promo-gaps">
	<div>
		<?php if ( GH_Promo::is_over() ) : ?>
			<strong>The gift-wrapping dates are over.</strong>
		<?php elseif ( $gh_gaps ) : ?>
			<strong><?php echo count( $gh_gaps ); ?> shift<?php echo 1 === count( $gh_gaps ) ? '' : 's'; ?> still need volunteers</strong> (fewer than <?php echo (int) GH_Promo::target(); ?> available).<br>
			<small class="gh-muted"><?php echo esc_html( implode( ' · ', GH_Promo::gap_lines( $gh_gaps, 4 ) ) ); ?></small>
		<?php else : ?>
			<strong>🎉 Every shift has at least <?php echo (int) GH_Promo::target(); ?> available volunteers.</strong>
		<?php endif; ?>
	</div>
	<form method="post" action="<?php echo esc_url( GH_Coordinators::url( array( 'view' => 'promote' ) ) ); ?>" class="gh-promo-target">
		<?php echo GH_Coordinators::action_fields( 'target' ); // phpcs:ignore ?>
		<label for="gh-target">Volunteers needed per shift</label>
		<input id="gh-target" type="number" name="target" min="1" max="50" value="<?php echo (int) GH_Promo::target(); ?>">
		<button type="submit" class="gh-btn gh-btn--small">Save</button>
	</form>
</div>

<div class="gh-promo">
	<div class="gh-promo__poster">
		<img src="<?php echo esc_url( GH_URL . GH_Promo::POSTER_OG ); ?>" alt="Volunteers needed poster" width="1000" height="1095">
		<a class="gh-btn gh-btn--gold" href="<?php echo esc_url( GH_URL . GH_Promo::POSTER ); ?>" download="gifthelper-volunteers-poster.jpg">⬇ Download poster</a>
		<p class="gh-muted">Use it on WhatsApp status, Facebook, Instagram, or print it for notice boards. The QR code goes to <?php echo esc_html( GH_Promo::short_url() ); ?>.</p>
	</div>

	<div class="gh-promo__msgs">
		<?php foreach ( $gh_msgs as $k => $m ) : ?>
			<div class="gh-msg">
				<div class="gh-msg__head">
					<strong><?php echo esc_html( $m['label'] ); ?></strong>
					<span class="gh-msg__btns">
						<button type="button" class="gh-btn gh-btn--small gh-btn--blue" data-gh-copy-from="#gh-msg-<?php echo esc_attr( $k ); ?>"><span>Copy</span></button>
						<?php if ( 'whatsapp' === $k ) : ?>
							<a class="gh-btn gh-btn--small" href="<?php echo esc_url( 'https://wa.me/?text=' . rawurlencode( $m['text'] ) ); ?>" target="_blank" rel="noopener">Open WhatsApp</a>
						<?php elseif ( 'email' === $k ) : ?>
							<a class="gh-btn gh-btn--small" href="<?php echo esc_url( 'mailto:?subject=' . rawurlencode( $m['subject'] ) . '&body=' . rawurlencode( $m['text'] ) ); ?>">Open email</a>
						<?php elseif ( 'facebook' === $k ) : ?>
							<a class="gh-btn gh-btn--small" href="<?php echo esc_url( GH_Promo::share_links()['facebook'][1] ); ?>" target="_blank" rel="noopener">Share on Facebook</a>
						<?php endif; ?>
					</span>
				</div>
				<?php if ( ! empty( $m['subject'] ) ) : ?><p class="gh-msg__subject">Subject: <?php echo esc_html( $m['subject'] ); ?></p><?php endif; ?>
				<textarea id="gh-msg-<?php echo esc_attr( $k ); ?>" readonly rows="<?php echo 'facebook' === $k ? 12 : 10; ?>"><?php echo esc_textarea( $m['text'] ); ?></textarea>
			</div>
		<?php endforeach; ?>
		<p class="gh-muted">Tip for Facebook: click "Share on Facebook", then paste the copied text into the post. Facebook shows the poster as the link preview by itself.</p>
	</div>
</div>

<h3 class="gh-coord__h">Share the page</h3>
<?php echo GH_Promo::share_buttons(); // phpcs:ignore ?>

<h3 class="gh-coord__h">Where to share in the Upper Highway</h3>
<ul class="gh-where">
	<?php foreach ( GH_Promo::where_to_share() as $w ) : ?><li><?php echo esc_html( $w ); ?></li><?php endforeach; ?>
</ul>
