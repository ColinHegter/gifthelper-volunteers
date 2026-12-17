<?php
/**
 * Coordinator area: confirmed schedule by date and shift, printable and downloadable.
 */

defined( 'ABSPATH' ) || exit;

$gh_show_avail = ! empty( $_GET['avail'] ); // phpcs:ignore WordPress.Security.NonceVerification
$gh_sched      = GH_Data::schedule();
$gh_shifts     = GH_Config::shifts();
$gh_total      = 0;
$gh_short      = 0;
foreach ( $gh_sched as $gh_cells ) {
	foreach ( $gh_cells as $gh_c ) {
		$gh_total += count( $gh_c['confirmed'] );
		$gh_short += count( $gh_c['confirmed'] ) < 2 ? 1 : 0;
	}
}
?>
<div class="gh-download gh-noprint">
	<a class="gh-btn gh-btn--gold" href="<?php echo esc_url( GH_Coordinators::roster_pdf_url() ); ?>">⬇ Download roster (PDF)</a>
	<p class="gh-muted"><strong>Volunteer roster report:</strong> one A4 page with names only, coloured by how many people each shift has. It includes confirmed volunteers and people who are available but not confirmed yet. <a href="<?php echo esc_url( GH_Coordinators::roster_pdf_url( true ) ); ?>">Download with confirmed volunteers only</a>.</p>
</div>

<div class="gh-download gh-noprint">
	<button type="button" class="gh-btn gh-btn--blue" onclick="window.print()">🖨 Print this schedule</button>
	<a class="gh-btn gh-btn--blue" href="<?php echo esc_url( GH_Coordinators::schedule_export_url() ); ?>">⬇ Download schedule (Excel)</a>
	<p class="gh-muted">The schedule below shows confirmed volunteers and their phone numbers. Share it only with the people running the stand.</p>
</div>

<div class="gh-print-head">
	<h3 class="gh-coord__h">Volunteer schedule – Christmas Gift Wrapping, <?php echo esc_html( GH_Config::get( 'venue' ) ); ?></h3>
	<p class="gh-muted"><?php echo (int) $gh_total; ?> confirmed shift booking<?php echo 1 === $gh_total ? '' : 's'; ?> · <?php echo (int) $gh_short; ?> shift<?php echo 1 === $gh_short ? '' : 's'; ?> with fewer than 2 confirmed (shown in red) · printed <?php echo esc_html( current_time( 'j M Y H:i' ) ); ?></p>
</div>

<p class="gh-noprint">
	<?php if ( $gh_show_avail ) : ?>
		Showing confirmed volunteers <em>and</em> people who are available but not yet confirmed (in grey). <a href="<?php echo esc_url( GH_Coordinators::url( array( 'view' => 'schedule' ) ) ); ?>">Show confirmed only</a>
	<?php else : ?>
		Showing confirmed volunteers only. <a href="<?php echo esc_url( GH_Coordinators::url( array( 'view' => 'schedule', 'avail' => 1 ) ) ); ?>">Also show who else is available</a>, to help fill gaps.
	<?php endif; ?>
</p>

<div class="gh-scroll gh-scroll--print">
	<table class="gh-tbl gh-tbl--sched">
		<thead><tr><th>Date</th><?php foreach ( $gh_shifts as $s ) : ?><th><?php echo esc_html( $s['label'] ); ?><br><small><?php echo esc_html( $s['time'] ); ?></small></th><?php endforeach; ?></tr></thead>
		<tbody>
		<?php foreach ( $gh_sched as $d => $gh_cells ) : ?>
			<tr><th scope="row"><?php echo esc_html( GH_Config::date_label( $d, true ) ); ?></th>
			<?php foreach ( $gh_cells as $gh_c ) : ?>
				<td class="<?php echo count( $gh_c['confirmed'] ) < 2 ? 'is-low' : 'is-ok'; ?>">
					<span class="gh-count-pill"><?php echo count( $gh_c['confirmed'] ); ?></span>
					<?php if ( $gh_c['confirmed'] ) : ?>
						<ul class="gh-people">
						<?php foreach ( $gh_c['confirmed'] as $p ) : ?>
							<li><strong><?php echo esc_html( $p['first_name'] . ' ' . $p['last_name'] ); ?></strong> <a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $p['phone'] ) ); ?>"><?php echo esc_html( $p['phone'] ); ?></a><?php echo 'under18' === $p['age_group'] ? ' <small>(under 18)</small>' : ''; ?></li>
						<?php endforeach; ?>
						</ul>
					<?php endif; ?>
					<?php if ( $gh_show_avail && $gh_c['available'] ) : ?>
						<ul class="gh-people gh-people--avail">
						<?php foreach ( $gh_c['available'] as $p ) : ?>
							<li><a href="<?php echo esc_url( GH_Coordinators::url( array( 'view' => 'edit', 'id' => $p['id'] ) ) ); ?>#gh-confirm"><?php echo esc_html( $p['first_name'] . ' ' . $p['last_name'] ); ?></a></li>
						<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</td>
			<?php endforeach; ?>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
</div>
