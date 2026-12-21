<?php
/**
 * Coordinator area: promote the event. Messages update with the shifts that still need people.
 *
 * @var array $e
 */

defined( 'ABSPATH' ) || exit;

$gh_gaps  = GH_Data::gaps( $e );
$gh_msgs  = GH_Promo::messages( $e );
$gh_cands = count( GH_Data::appeal_candidates( $e ) );
$gh_sent  = GH_Data::appeals_sent( $e );
?>
<h3 class="gh-coord__h">Promote the event</h3>
<p class="gh-muted">Share the event page: <a href="<?php echo esc_url( $e['url'] ); ?>" target="_blank" rel="noopener"><strong><?php echo esc_html( $e['short_url'] ); ?></strong></a>. The messages below list the shifts that still need volunteers, so copy a fresh one each time you post.</p>

<div class="gh-promo-gaps">
	<div>
		<?php if ( $e['over'] ) : ?>
			<strong>This event has finished.</strong>
		<?php elseif ( $gh_gaps ) : ?>
			<strong><?php echo count( $gh_gaps ); ?> shift<?php echo 1 === count( $gh_gaps ) ? '' : 's'; ?> still need volunteers</strong> (<?php echo (int) array_sum( array_column( $gh_gaps, 'need' ) ); ?> places).<br>
			<small class="gh-muted"><?php echo esc_html( implode( ' · ', GH_Promo::gap_lines( $e, $gh_gaps, 4 ) ) ); ?></small>
		<?php else : ?>
			<strong>🎉 Every shift has as many volunteers as needed.</strong>
		<?php endif; ?>
	</div>
	<a class="gh-btn gh-btn--small" href="<?php echo esc_url( GH_Coordinators::url( array( 'view' => 'event' ) ) ); ?>#gh-shifts">Change numbers needed</a>
</div>

<div class="gh-appeal">
	<h3 class="gh-coord__h">Ask past volunteers</h3>
	<?php if ( $gh_cands ) : ?>
		<p><strong><?php echo (int) $gh_cands; ?> <?php echo 1 === $gh_cands ? 'person' : 'people'; ?></strong> who volunteered at earlier Rotary events asked to hear about <?php echo esc_html( $e['club']['name'] ); ?> events or any Rotary event, and <?php echo 1 === $gh_cands ? 'hasn\'t' : 'haven\'t'; ?> signed up for this one yet. You can send them one email about this event. You won't see their details unless they sign up.</p>
		<form method="post" action="<?php echo esc_url( GH_Coordinators::url( array( 'view' => 'promote' ) ) ); ?>" onsubmit="return confirm('Send the appeal email to <?php echo (int) min( $gh_cands, GH_Coordinators::BATCH ); ?> people now?');">
			<?php echo GH_Coordinators::action_fields( 'appeal_send' ); // phpcs:ignore ?>
			<button type="submit" class="gh-btn gh-btn--blue" <?php disabled( ! $e['open'] ); ?>>✉ Send the appeal email</button>
			<a href="<?php echo esc_url( GH_Coordinators::url( array( 'view' => 'appeal' ) ) ); ?>" target="_blank" rel="noopener">Preview the email</a>
			<?php if ( $gh_cands > GH_Coordinators::BATCH ) : ?><br><small class="gh-muted">Emails go out <?php echo (int) GH_Coordinators::BATCH; ?> at a time. Click again until none are left.</small><?php endif; ?>
		</form>
	<?php else : ?>
		<p class="gh-muted">No past volunteers are waiting for an appeal about this event<?php echo $gh_sent ? ' (' . (int) $gh_sent . ' already sent)' : ''; ?>. People are only included if they ticked "Yes" to hearing about future events when they signed up.</p>
	<?php endif; ?>
	<?php if ( $gh_sent && $gh_cands ) : ?><p class="gh-muted"><?php echo (int) $gh_sent; ?> already sent for this event.</p><?php endif; ?>
</div>

<div class="gh-promo">
	<?php if ( $e['social'] ) : ?>
	<div class="gh-promo__poster">
		<img src="<?php echo esc_url( $e['social'] ); ?>" alt="Event picture">
		<a class="gh-btn gh-btn--gold" href="<?php echo esc_url( $e['poster'] ); ?>" download>⬇ Download picture</a>
		<p class="gh-muted">Use it on WhatsApp status, Facebook and Instagram. It's also the preview when the link is shared.</p>
	</div>
	<?php endif; ?>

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
							<a class="gh-btn gh-btn--small" href="<?php echo esc_url( 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $e['url'] ) ); ?>" target="_blank" rel="noopener">Share on Facebook</a>
						<?php endif; ?>
					</span>
				</div>
				<?php if ( ! empty( $m['subject'] ) ) : ?><p class="gh-msg__subject">Subject: <?php echo esc_html( $m['subject'] ); ?></p><?php endif; ?>
				<textarea id="gh-msg-<?php echo esc_attr( $k ); ?>" readonly rows="<?php echo 'facebook' === $k ? 12 : 10; ?>"><?php echo esc_textarea( $m['text'] ); ?></textarea>
			</div>
		<?php endforeach; ?>
		<p class="gh-muted">Tip for Facebook: click "Share on Facebook", then paste the copied text into the post.</p>
	</div>
</div>

<h3 class="gh-coord__h">Share the page</h3>
<?php echo GH_Promo::share_buttons( $e['url'], GH_Promo::share_text( $e ), $e['social'] ); // phpcs:ignore ?>

<h3 class="gh-coord__h">Where to share</h3>
<ul class="gh-where">
	<?php foreach ( GH_Promo::where_to_share() as $w ) : ?><li><?php echo esc_html( $w ); ?></li><?php endforeach; ?>
</ul>
