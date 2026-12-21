<?php
/**
 * Coordinator area: the event's schedule by date and shift, roster PDF, public roster link, Excel.
 *
 * @var array $e
 */

defined( 'ABSPATH' ) || exit;

$gh_show_avail = ! empty( $_GET['avail'] ); // phpcs:ignore WordPress.Security.NonceVerification
$gh_sched      = GH_Data::schedule( $e );
$gh_total      = 0;
$gh_short      = 0;
foreach ( $gh_sched as $sid => $c ) {
	$gh_total += count( $c['confirmed'] );
	$gh_short += count( $c['confirmed'] ) < $e['shifts'][ $sid ]['needed'] ? 1 : 0;
}
$gh_link = GH_Events::roster_url( $e );
?>
<div class="gh-download gh-publink gh-noprint">
	<h3 class="gh-coord__h">Share the roster on WhatsApp</h3>
	<p class="gh-muted">Anyone with this link sees the latest roster PDF straight away – no login needed. It always shows the current names, so you only need to share it once. <strong>Share this link rather than a downloaded PDF</strong>: a downloaded PDF goes out of date.</p>
	<div class="gh-publink__row">
		<input id="gh-publink" type="text" readonly value="<?php echo esc_attr( $gh_link ); ?>" aria-label="Public roster link" onclick="this.select()">
	</div>
	<div class="gh-share__row">
		<a class="gh-share__btn gh-share__btn--whatsapp" href="<?php echo esc_url( GH_Public_Roster::whatsapp_url( $e ) ); ?>" target="_blank" rel="noopener">Share on WhatsApp</a>
		<button type="button" class="gh-share__btn gh-share__btn--copy" data-gh-copy-from="#gh-publink"><span>Copy link</span></button>
		<a class="gh-share__btn gh-share__btn--native" href="<?php echo esc_url( $gh_link ); ?>" target="_blank" rel="noopener">Open link</a>
	</div>
	<form method="post" action="<?php echo esc_url( GH_Coordinators::url( array( 'view' => 'schedule' ) ) ); ?>" class="gh-publink__opts">
		<?php echo GH_Coordinators::action_fields( 'roster_link' ); // phpcs:ignore ?>
		<label><input type="checkbox" name="confirmed_only" value="1" <?php checked( ! empty( $e['settings']['roster_confirmed_only'] ) ); ?>> Show confirmed volunteers only</label>
		<button type="submit" class="gh-btn gh-btn--small">Save</button>
	</form>
	<form method="post" action="<?php echo esc_url( GH_Coordinators::url( array( 'view' => 'schedule' ) ) ); ?>" class="gh-publink__opts" onsubmit="return confirm('Make a new link? The current link will stop working for everyone who has it.');">
		<?php echo GH_Coordinators::action_fields( 'roster_new' ); // phpcs:ignore ?>
		<button type="submit" class="gh-btn gh-btn--small gh-btn--blue">Make a new link</button>
		<small class="gh-muted">If the link reaches the wrong people, make a new one: the old link stops working at once.</small>
	</form>
</div>

<div class="gh-download gh-noprint">
	<a class="gh-btn gh-btn--gold" href="<?php echo esc_url( GH_Admin::url( 'gh_roster_pdf', $e ) ); ?>">⬇ Download roster (PDF)</a>
	<p class="gh-muted"><strong>Roster report:</strong> A4, names only, coloured by how many of the people needed each shift has. Confirmed volunteers are in bold, people who are available but not confirmed yet in grey. <a href="<?php echo esc_url( GH_Admin::url( 'gh_roster_pdf', $e, array( 'confirmed' => 1 ) ) ); ?>">Download with confirmed volunteers only</a>.</p>
</div>

<div class="gh-download gh-noprint">
	<button type="button" class="gh-btn gh-btn--blue" onclick="window.print()">🖨 Print this schedule</button>
	<a class="gh-btn gh-btn--blue" href="<?php echo esc_url( GH_Admin::url( 'gh_export', $e, array( 'schedule' => 1 ) ) ); ?>">⬇ Download schedule (Excel)</a>
	<p class="gh-muted">The schedule below shows confirmed volunteers and their phone numbers. Share it only with the people running the event.</p>
</div>

<div class="gh-print-head">
	<h3 class="gh-coord__h">Volunteer schedule – <?php echo esc_html( $e['title'] ); ?></h3>
	<p class="gh-muted"><?php echo (int) $gh_total; ?> confirmed booking<?php echo 1 === $gh_total ? '' : 's'; ?> · <?php echo (int) $gh_short; ?> shift<?php echo 1 === $gh_short ? '' : 's'; ?> with fewer confirmed than needed (shown in red) · printed <?php echo esc_html( GH_Config::now()->format( 'j M Y H:i' ) ); ?></p>
</div>

<p class="gh-noprint">
	<?php if ( $gh_show_avail ) : ?>
		Showing confirmed volunteers <em>and</em> people who are available but not yet confirmed (in grey). <a href="<?php echo esc_url( GH_Coordinators::url( array( 'view' => 'schedule' ) ) ); ?>">Show confirmed only</a>
	<?php else : ?>
		Showing confirmed volunteers only. <a href="<?php echo esc_url( GH_Coordinators::url( array( 'view' => 'schedule', 'avail' => 1 ) ) ); ?>">Also show who else is available</a>, to help fill gaps.
	<?php endif; ?>
</p>

<div class="gh-scroll gh-scroll--print">
	<table class="gh-tbl gh-tbl--sched2">
		<thead><tr><th>Date</th><?php if ( $e['multi_role'] ) : ?><th>Role</th><?php endif; ?><th>Shift</th><th>Confirmed</th><th>Volunteers</th></tr></thead>
		<tbody>
		<?php $gh_prev = ''; foreach ( $gh_sched as $sid => $c ) : $s = $e['shifts'][ $sid ]; $gh_low = count( $c['confirmed'] ) < $s['needed']; ?>
			<tr class="<?php echo $s['day'] !== $gh_prev ? 'is-newday' : ''; ?><?php echo $s['past'] ? ' is-past' : ''; ?>">
				<th scope="row"><?php echo $s['day'] !== $gh_prev ? esc_html( GH_Config::date_label( $s['day'] ) ) : ''; ?></th>
				<?php if ( $e['multi_role'] ) : ?><td><?php echo esc_html( $s['role'] ); ?></td><?php endif; ?>
				<td><?php echo esc_html( trim( $s['label'] . ' ' . $s['time'] ) ); ?></td>
				<td class="<?php echo $gh_low ? 'is-low' : 'is-ok'; ?>"><span class="gh-count-pill"><?php echo count( $c['confirmed'] ); ?> / <?php echo (int) $s['needed']; ?></span></td>
				<td>
					<?php if ( $c['confirmed'] ) : ?>
						<ul class="gh-people">
						<?php foreach ( $c['confirmed'] as $p ) : ?>
							<li><strong><?php echo esc_html( $p['first_name'] . ' ' . $p['last_name'] ); ?></strong> <a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $p['phone'] ) ); ?>"><?php echo esc_html( $p['phone'] ); ?></a><?php echo 'under18' === $p['age_group'] ? ' <small>(under 18)</small>' : ''; ?></li>
						<?php endforeach; ?>
						</ul>
					<?php endif; ?>
					<?php if ( $gh_show_avail && $c['available'] ) : ?>
						<ul class="gh-people gh-people--avail">
						<?php foreach ( $c['available'] as $p ) : ?>
							<li><a href="<?php echo esc_url( GH_Coordinators::url( array( 'view' => 'edit', 'id' => $p['id'] ) ) ); ?>#gh-confirm"><?php echo esc_html( $p['first_name'] . ' ' . $p['last_name'] ); ?></a></li>
						<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</td>
			</tr>
		<?php $gh_prev = $s['day']; endforeach; ?>
		</tbody>
	</table>
</div>
