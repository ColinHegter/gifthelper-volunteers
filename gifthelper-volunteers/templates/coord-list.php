<?php
/**
 * Coordinator area: the event's volunteers, with filters and actions.
 *
 * @var array $e
 * @var array $gh_counts
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.NonceVerification
$gh_f = array(
	'search'  => isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '',
	'status'  => isset( $_GET['status'] ) && in_array( $_GET['status'], array( 'active', 'inactive', 'all' ), true ) ? $_GET['status'] : 'active',
	'confirm' => isset( $_GET['confirm'] ) && in_array( $_GET['confirm'], array( 'any', 'confirmed', 'not_confirmed', 'to_send' ), true ) ? $_GET['confirm'] : 'any',
	'review'  => ! empty( $_GET['review'] ),
	'shift'   => isset( $_GET['shift'] ) ? absint( $_GET['shift'] ) : 0,
);
// phpcs:enable
$gh_rows     = GH_Data::query( $e, $gh_f );
$gh_filtered = '' !== $gh_f['search'] || 'active' !== $gh_f['status'] || 'any' !== $gh_f['confirm'] || $gh_f['review'] || $gh_f['shift'];
$gh_back     = GH_Coordinators::url( array( 's' => $gh_f['search'], 'status' => 'active' === $gh_f['status'] ? '' : $gh_f['status'], 'confirm' => 'any' === $gh_f['confirm'] ? '' : $gh_f['confirm'], 'review' => $gh_f['review'] ? 1 : '', 'shift' => $gh_f['shift'] ? $gh_f['shift'] : '' ) );
$gh_states   = array( 'not_confirmed' => 'is-grey', 'no_slots' => 'is-warn', 'unsent' => 'is-warn', 'changed' => 'is-warn', 'sent' => 'is-ok' );
$gh_lbl      = function ( $sid ) use ( $e ) {
	return GH_Events::shift_label( $e, $sid, true, count( $e['days'] ) > 1 );
};
$gh_ready    = GH_Data::contact_ready( $e );
?>
<div class="gh-download">
	<a class="gh-btn gh-btn--gold" href="<?php echo esc_url( GH_Admin::url( 'gh_export', $e ) ); ?>">⬇ Download Excel</a>
	<p class="gh-muted">Every volunteer's details for this event (active and inactive), plus the schedule. Please keep it private and delete it when the event is over.</p>
</div>

<?php if ( $gh_counts['to_send'] ) : $gh_first = GH_Data::query( $e, array( 'confirm' => 'to_send' ) ); ?>
	<form method="post" action="<?php echo esc_url( GH_Coordinators::url() ); ?>" class="gh-bulk" onsubmit="return confirm('Send confirmation emails to <?php echo (int) min( $gh_counts['to_send'], GH_Coordinators::BATCH ); ?> volunteer(s) now?');">
		<?php echo GH_Coordinators::action_fields( 'send_all' ); // phpcs:ignore ?>
		<div>
			<strong><?php echo (int) $gh_counts['to_send']; ?> confirmed volunteer<?php echo 1 === $gh_counts['to_send'] ? ' has' : 's have'; ?> not had a confirmation email</strong> for their current shifts.
			<a href="<?php echo esc_url( GH_Coordinators::url( array( 'confirm' => 'to_send' ) ) ); ?>">See who</a>
			<?php if ( $gh_first ) : ?> · <a href="<?php echo esc_url( GH_Coordinators::url( array( 'view' => 'preview', 'id' => $gh_first[0]['id'] ) ) ); ?>" target="_blank" rel="noopener">Preview the email</a><?php endif; ?>
			<?php if ( $gh_counts['to_send'] > GH_Coordinators::BATCH ) : ?><br><small class="gh-muted">Emails go out <?php echo (int) GH_Coordinators::BATCH; ?> at a time. Click again until none are left.</small><?php endif; ?>
		</div>
		<button type="submit" class="gh-btn gh-btn--blue" <?php disabled( ! $gh_ready ); ?>>✉ Send confirmation emails</button>
	</form>
<?php endif; ?>

<form method="get" class="gh-filter" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<input type="hidden" name="gh" value="coordinators">
	<input type="hidden" name="event" value="<?php echo (int) $e['id']; ?>">
	<label class="gh-filter__search"><span class="screen-reader-text">Search</span><input type="search" name="s" value="<?php echo esc_attr( $gh_f['search'] ); ?>" placeholder="Search name, email or phone"></label>
	<label>Show
		<select name="status">
			<option value="active" <?php selected( $gh_f['status'], 'active' ); ?>>Active</option>
			<option value="inactive" <?php selected( $gh_f['status'], 'inactive' ); ?>>Inactive</option>
			<option value="all" <?php selected( $gh_f['status'], 'all' ); ?>>All</option>
		</select>
	</label>
	<label>Confirmation
		<select name="confirm">
			<option value="any" <?php selected( $gh_f['confirm'], 'any' ); ?>>Any</option>
			<option value="confirmed" <?php selected( $gh_f['confirm'], 'confirmed' ); ?>>Confirmed</option>
			<option value="not_confirmed" <?php selected( $gh_f['confirm'], 'not_confirmed' ); ?>>Not confirmed</option>
			<option value="to_send" <?php selected( $gh_f['confirm'], 'to_send' ); ?>>Email still to send</option>
		</select>
	</label>
	<?php if ( count( $e['shifts'] ) > 1 ) : ?>
	<label>Shift
		<select name="shift">
			<option value="">Any</option>
			<?php foreach ( $e['shifts'] as $sid => $s ) : ?><option value="<?php echo (int) $sid; ?>" <?php selected( $gh_f['shift'], $sid ); ?>><?php echo esc_html( GH_Events::shift_label( $e, $sid, true, true ) ); ?></option><?php endforeach; ?>
		</select>
	</label>
	<?php endif; ?>
	<label class="gh-filter__check"><input type="checkbox" name="review" value="1" <?php checked( $gh_f['review'] ); ?>> Needs review only</label>
	<button type="submit" class="gh-btn gh-btn--small">Filter</button>
	<?php if ( $gh_filtered ) : ?><a href="<?php echo esc_url( GH_Coordinators::url() ); ?>">Clear</a><?php endif; ?>
</form>

<p class="gh-muted"><?php echo count( $gh_rows ); ?> shown. Click <strong>Edit</strong> to change details or availability, confirm shifts, or add private notes.</p>

<div class="gh-scroll">
	<table class="gh-tbl gh-tbl--vols">
		<thead><tr><th>Name</th><th>Contact</th><th>Available for</th><th>Confirmed shifts</th><th>Confirmation</th><th>Actions</th></tr></thead>
		<tbody>
		<?php if ( ! $gh_rows ) : ?>
			<tr><td colspan="6"><?php echo $gh_filtered ? 'No volunteers match this filter.' : 'No volunteers yet. Share the event page from the Promote tab.'; ?></td></tr>
		<?php endif; ?>
		<?php foreach ( $gh_rows as $r ) : ?>
			<tr class="<?php echo 'inactive' === $r['status'] ? 'is-inactive' : ''; ?>">
				<td>
					<strong><?php echo esc_html( $r['first_name'] . ' ' . $r['last_name'] ); ?></strong>
					<div class="gh-badges">
						<?php if ( 'inactive' === $r['status'] ) : ?><span class="gh-badge is-grey">Inactive</span><?php endif; ?>
						<?php if ( $r['resigned'] ) : ?><span class="gh-badge is-warn" title="This person used the sign-up form again after being deactivated.">Signed up again</span><?php endif; ?>
						<?php if ( $r['review_flag'] ) : ?><span class="gh-badge is-red">Needs review</span><?php endif; ?>
						<?php if ( 'under18' === $r['age_group'] ) : ?><span class="gh-badge is-blue">Under 18</span><?php endif; ?>
					</div>
					<?php echo GH_Badges::tag( $r ); // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts. ?>
					<?php if ( '' !== (string) $r['notes'] ) : ?><small class="gh-muted">“<?php echo esc_html( $r['notes'] ); ?>”</small><?php endif; ?>
				</td>
				<td><a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $r['phone'] ) ); ?>"><?php echo esc_html( $r['phone'] ); ?></a><br><a href="mailto:<?php echo esc_attr( $r['email'] ); ?>"><?php echo esc_html( $r['email'] ); ?></a></td>
				<td>
					<?php
					$gh_av = array_map( $gh_lbl, $r['avail_a'] );
					echo esc_html( implode( ', ', array_slice( $gh_av, 0, 4 ) ) );
					if ( count( $gh_av ) > 4 ) {
						echo ' <small class="gh-muted">+' . ( count( $gh_av ) - 4 ) . ' more</small>';
					}
					?>
				</td>
				<td>
					<?php if ( $r['confirmed'] && $r['slots_a'] ) : ?>
						<?php echo implode( '<br>', array_map( function ( $sid ) use ( $r, $gh_lbl ) { return esc_html( $gh_lbl( $sid ) ) . ( in_array( $sid, $r['avail_a'], true ) ? '' : ' <span class="gh-badge is-warn" title="No longer in their availability">check</span>' ); }, $r['slots_a'] ) ); // phpcs:ignore ?>
					<?php else : ?>
						<span class="gh-muted">–</span>
					<?php endif; ?>
				</td>
				<td>
					<span class="gh-badge <?php echo esc_attr( $gh_states[ $r['confirm_state'] ] ); ?>"><?php echo esc_html( GH_Data::state_label( $r['confirm_state'] ) ); ?></span>
					<?php if ( $r['confirm_sent_at'] ) : ?><br><small class="gh-muted">Last sent <?php echo esc_html( mysql2date( 'j M H:i', $r['confirm_sent_at'] ) ); ?></small><?php endif; ?>
				</td>
				<td class="gh-actions">
					<a class="gh-btn gh-btn--small" href="<?php echo esc_url( GH_Coordinators::url( array( 'view' => 'edit', 'id' => $r['id'], 'back' => rawurlencode( $gh_back ) ) ) ); ?>">Edit</a>
					<?php if ( 'active' === $r['status'] && $r['confirmed'] && $r['slots_a'] ) : ?>
						<form method="post" action="<?php echo esc_url( GH_Coordinators::url() ); ?>" onsubmit="return confirm('Send the confirmation email to <?php echo esc_js( $r['first_name'] . ' ' . $r['last_name'] ); ?>?');">
							<?php echo GH_Coordinators::action_fields( 'send', $r['id'] ); // phpcs:ignore ?>
							<input type="hidden" name="gh_back" value="<?php echo esc_attr( $gh_back ); ?>">
							<button type="submit" class="gh-btn gh-btn--small gh-btn--blue" <?php disabled( ! $gh_ready ); ?>><?php echo 'sent' === $r['confirm_state'] ? 'Resend email' : 'Send email'; ?></button>
						</form>
					<?php endif; ?>
					<form method="post" action="<?php echo esc_url( GH_Coordinators::url() ); ?>"<?php echo 'active' === $r['status'] ? ' onsubmit="return confirm(\'Deactivate ' . esc_js( $r['first_name'] . ' ' . $r['last_name'] ) . '? They will be hidden from the schedule and counts. You can reactivate them later.\');"' : ''; ?>>
						<?php echo GH_Coordinators::action_fields( 'active' === $r['status'] ? 'deactivate' : 'reactivate', $r['id'] ); // phpcs:ignore ?>
						<input type="hidden" name="gh_back" value="<?php echo esc_attr( $gh_back ); ?>">
						<button type="submit" class="gh-btn gh-btn--small gh-btn--ghost"><?php echo 'active' === $r['status'] ? 'Deactivate' : 'Reactivate'; ?></button>
					</form>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
</div>
