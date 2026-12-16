<?php
/**
 * "Shifts that still need you" box above the sign-up form. Counts only – no names.
 */

defined( 'ABSPATH' ) || exit;

if ( GH_Promo::is_over() ) {
	return;
}
$gh_gaps  = GH_Promo::gaps();
$gh_left  = 0;
foreach ( GH_Config::dates() as $gh_d ) {
	$gh_left += GH_Config::is_past( $gh_d ) ? 0 : count( GH_Config::shifts() );
}
if ( ! $gh_gaps ) : ?>
	<div class="gh-needed gh-needed--full">🎉 <strong>Every shift has volunteers for now.</strong> Extra hands are always welcome, so do sign up!</div>
	<?php
	return;
endif;

if ( count( $gh_gaps ) >= $gh_left ) : ?>
	<div class="gh-needed"><strong>🎄 Every shift still needs volunteers.</strong> Choose any dates and shifts that suit you below.</div>
	<?php
	return;
endif;

$gh_by = array();
foreach ( $gh_gaps as $g ) {
	$gh_by[ $g['date'] ][] = $g;
}
$gh_show = 6;
?>
<div class="gh-needed" aria-labelledby="gh-needed-title">
	<p id="gh-needed-title" class="gh-needed__title"><strong>🎄 Shifts that still need you</strong> <span class="gh-hint">Tap one to choose it</span></p>
	<ul class="gh-needed__list">
	<?php foreach ( array_slice( $gh_by, 0, $gh_show, true ) as $d => $list ) : ?>
		<li><span class="gh-needed__date"><?php echo esc_html( GH_Config::date_label( $d ) ); ?></span>
			<?php foreach ( $list as $g ) : ?>
				<button type="button" class="gh-needed__btn" data-gh-pick-date="<?php echo esc_attr( $g['date'] ); ?>" data-gh-pick-shift="<?php echo esc_attr( $g['shift'] ); ?>"><?php echo esc_html( GH_Config::shifts()[ $g['shift'] ]['label'] ); ?> <small><?php echo (int) $g['need']; ?> more needed</small></button>
			<?php endforeach; ?>
		</li>
	<?php endforeach; ?>
	</ul>
	<?php if ( count( $gh_by ) > $gh_show ) : ?><p class="gh-muted" style="margin:6px 0 0">…and <?php echo count( $gh_by ) - $gh_show; ?> more day<?php echo 1 === count( $gh_by ) - $gh_show ? '' : 's'; ?>.</p><?php endif; ?>
</div>
