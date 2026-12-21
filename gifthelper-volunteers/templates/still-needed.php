<?php
/**
 * "Shifts that still need you" box above the sign-up form. Counts only – no names.
 *
 * @var array $e    Event.
 * @var array $gaps From GH_Data::gaps().
 */

defined( 'ABSPATH' ) || exit;

$gh_left = count( array_filter( $e['shifts'], function ( $s ) { return ! $s['past']; } ) );
if ( ! $gaps ) : ?>
	<div class="gh-needed gh-needed--full">🎉 <strong>Every shift has volunteers for now.</strong> Extra hands are always welcome, so do sign up!</div>
	<?php
	return;
endif;
if ( count( $gaps ) >= $gh_left ) :
	if ( $gh_left > 1 ) :
		?>
	<div class="gh-needed"><strong>🙋 Every shift still needs volunteers.</strong> Choose any that suit you below.</div>
		<?php
	endif;
	return;
endif;

$gh_by = array();
foreach ( $gaps as $g ) {
	$gh_by[ $g['day'] ][] = $g;
}
$gh_show = 6;
?>
<div class="gh-needed" aria-labelledby="gh-needed-title">
	<p id="gh-needed-title" class="gh-needed__title"><strong>🙋 Shifts that still need you</strong> <span class="gh-hint">Tap one to choose it</span></p>
	<ul class="gh-needed__list">
	<?php foreach ( array_slice( $gh_by, 0, $gh_show, true ) as $d => $list ) : ?>
		<li><span class="gh-needed__date"><?php echo esc_html( GH_Config::date_label( $d ) ); ?></span>
			<?php foreach ( $list as $g ) : ?>
				<button type="button" class="gh-needed__btn" data-gh-pick="<?php echo (int) $g['id']; ?>"><?php echo esc_html( trim( ( $e['multi_role'] ? $g['role'] . ' · ' : '' ) . ( '' !== $g['label'] ? $g['label'] : $g['time'] ) ) ); ?> <small><?php echo (int) $g['need']; ?> more needed</small></button>
			<?php endforeach; ?>
		</li>
	<?php endforeach; ?>
	</ul>
	<?php if ( count( $gh_by ) > $gh_show ) : ?><p class="gh-muted" style="margin:6px 0 0">…and <?php echo count( $gh_by ) - $gh_show; ?> more day<?php echo 1 === count( $gh_by ) - $gh_show ? '' : 's'; ?>.</p><?php endif; ?>
</div>
