<?php
/**
 * Coordinator area: T-shirt totals by size and gender, and the list for handing shirts out.
 *
 * @var array $e
 */

defined( 'ABSPATH' ) || exit;

$gh_conf = ! empty( $_GET['confirmed'] ); // phpcs:ignore WordPress.Security.NonceVerification
$gh_t    = GH_Data::tshirts( $e, $gh_conf );
$gh_cols = $gh_t['genders'];
$gh_two  = count( $gh_cols ) > 1;
$gh_sum  = array_fill_keys( array_keys( $gh_cols ), 0 );
?>
<div class="gh-download gh-noprint">
	<button type="button" class="gh-btn gh-btn--blue" onclick="window.print()">🖨 Print</button>
	<a class="gh-btn gh-btn--gold" href="<?php echo esc_url( GH_Admin::url( 'gh_export', $e, array( 'tshirts' => 1, 'confirmed' => $gh_conf ? 1 : '' ) ) ); ?>">⬇ Download T-shirts (Excel)</a>
	<p class="gh-muted">Sizes offered: <?php echo esc_html( implode( ', ', GH_Form::tshirt_sizes( $e ) ) ); ?> (change them under Event details). Inactive volunteers are left out.</p>
</div>

<p class="gh-noprint">
	<?php if ( $gh_conf ) : ?>
		Showing <strong>confirmed volunteers only</strong>. <a href="<?php echo esc_url( GH_Coordinators::url( array( 'view' => 'tshirts' ) ) ); ?>">Show everyone who signed up</a>
	<?php else : ?>
		Showing <strong>everyone who signed up</strong>. <a href="<?php echo esc_url( GH_Coordinators::url( array( 'view' => 'tshirts', 'confirmed' => 1 ) ) ); ?>">Show confirmed volunteers only</a>
	<?php endif; ?>
</p>

<h3 class="gh-coord__h">T-shirt totals<?php echo $gh_conf ? ' – confirmed volunteers' : ''; ?></h3>
<div class="gh-scroll">
	<table class="gh-tbl gh-tshirt-x">
		<thead><tr><th>Size</th><?php foreach ( $gh_cols as $label ) : ?><th><?php echo esc_html( $label ); ?></th><?php endforeach; ?><?php if ( $gh_two ) : ?><th>Total</th><?php endif; ?></tr></thead>
		<tbody>
		<?php foreach ( $gh_t['sizes'] as $size ) : $gh_n = 0; ?>
			<tr><td><strong><?php echo esc_html( $size ); ?></strong></td>
			<?php foreach ( $gh_cols as $g => $label ) : $c = $gh_t['grid'][ $size ][ $g ] ?? 0; $gh_n += $c; $gh_sum[ $g ] += $c; ?>
				<td><?php echo $c ? (int) $c : '<span class="gh-muted">0</span>'; // phpcs:ignore ?></td>
			<?php endforeach; ?>
			<?php if ( $gh_two ) : ?><td class="is-total"><?php echo (int) $gh_n; ?></td><?php endif; ?>
			</tr>
		<?php endforeach; ?>
			<tr class="is-total"><td>Total</td><?php foreach ( $gh_sum as $c ) : ?><td><?php echo (int) $c; ?></td><?php endforeach; ?><?php if ( $gh_two ) : ?><td><?php echo (int) array_sum( $gh_sum ); ?></td><?php endif; ?></tr>
		</tbody>
	</table>
</div>

<h3 class="gh-coord__h">Distribution list</h3>
<p class="gh-muted gh-noprint">Sorted by surname. Print it and tick "Received" as shirts are handed out.</p>
<div class="gh-scroll gh-scroll--print">
	<table class="gh-tbl">
		<thead><tr><th>Name</th><?php if ( $gh_two ) : ?><th>Gender</th><?php endif; ?><th>Size</th><th>Confirmed</th><th>Phone</th><th>Received</th></tr></thead>
		<tbody>
		<?php if ( ! $gh_t['list'] ) : ?><tr><td colspan="6">No volunteers yet.</td></tr><?php endif; ?>
		<?php foreach ( $gh_t['list'] as $r ) : ?>
			<tr>
				<td><strong><?php echo esc_html( $r['last_name'] . ', ' . $r['first_name'] ); ?></strong></td>
				<?php if ( $gh_two ) : ?><td><?php echo esc_html( $r['gender'] ? GH_Config::label( 'genders', $r['gender'] ) : '–' ); ?></td><?php endif; ?>
				<td><strong><?php echo esc_html( $r['tshirt'] ); ?></strong></td>
				<td><?php echo $r['confirmed'] ? 'Yes' : '<span class="gh-muted">No</span>'; ?></td>
				<td><?php echo esc_html( $r['phone'] ); ?></td>
				<td>☐</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
</div>
