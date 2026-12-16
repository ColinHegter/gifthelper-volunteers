<?php
/**
 * Coordinator area: edit one volunteer (details, availability, confirmation, private notes).
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.NonceVerification
$gh_r    = GH_Data::get( absint( $_GET['id'] ?? ( $_POST['id'] ?? 0 ) ) );
$gh_back = isset( $_GET['back'] ) ? esc_url_raw( wp_unslash( $_GET['back'] ) ) : ( isset( $_POST['gh_back'] ) ? esc_url_raw( wp_unslash( $_POST['gh_back'] ) ) : '' );
// phpcs:enable
if ( ! $gh_back || 0 !== strpos( $gh_back, home_url() ) ) {
	$gh_back = GH_Coordinators::url();
}

if ( ! $gh_r ) : ?>
	<div class="gh-flash gh-flash--err">That volunteer could not be found. It may have been deleted.</div>
	<p><a href="<?php echo esc_url( $gh_back ); ?>">← Back to the list</a></p>
	<?php
	return;
endif;

$gh_e   = GH_Coordinators::$form_errors;
$gh_old = GH_Coordinators::$form_old;
$gh_has_old = ! empty( $gh_old );

// Current values: the submitted form after an error, otherwise the saved record.
$gh_v = function ( $k ) use ( $gh_r, $gh_old, $gh_has_old ) {
	if ( $gh_has_old ) {
		return isset( $gh_old[ $k ] ) && is_string( $gh_old[ $k ] ) ? $gh_old[ $k ] : '';
	}
	return (string) ( $gh_r[ $k ] ?? '' );
};
$gh_list = function ( $k, $saved ) use ( $gh_old, $gh_has_old ) {
	if ( $gh_has_old ) {
		return isset( $gh_old[ $k ] ) && is_array( $gh_old[ $k ] ) ? array_map( 'strval', $gh_old[ $k ] ) : array();
	}
	return $saved;
};
$gh_flag = function ( $k ) use ( $gh_r, $gh_old, $gh_has_old ) {
	return $gh_has_old ? ! empty( $gh_old[ $k ] ) : ! empty( $gh_r[ $k ] );
};
$gh_err = function ( $k ) use ( $gh_e ) {
	return empty( $gh_e[ $k ] ) ? '' : '<p class="gh-error">' . esc_html( $gh_e[ $k ] ) . '</p>';
};

$gh_dates  = $gh_list( 'dates', $gh_r['dates_a'] );
$gh_shifts = $gh_list( 'shifts', $gh_r['shifts_a'] );
$gh_slots  = $gh_list( 'slots', $gh_r['slots_a'] );
// Locked boxes aren't submitted, so always show their saved values.
$gh_dates  = GH_Config::apply_lock( GH_Config::dates(), $gh_dates, $gh_r['dates_a'] );
$gh_slots  = GH_Config::apply_lock( GH_Config::all_slots(), $gh_slots, $gh_r['slots_a'] );
$gh_over   = GH_Config::is_past( GH_Config::END_DATE );
$gh_shifts = $gh_over ? $gh_r['shifts_a'] : $gh_shifts;
$gh_lock   = GH_Config::is_past( GH_Config::START_DATE ) ? '<p class="gh-muted">🔒 Dates that have passed are locked from 18:00 on the day (South African time).</p>' : '';
$gh_ages   = GH_Config::ages() + array( $gh_r['age_group'] => GH_Config::label( 'ages', $gh_r['age_group'] ) );
$gh_gens   = GH_Config::genders() + array( $gh_r['gender'] => GH_Config::label( 'genders', $gh_r['gender'] ) );
?>
<p><a href="<?php echo esc_url( $gh_back ); ?>">← Back to the list</a></p>

<h3 class="gh-coord__h">Edit <?php echo esc_html( $gh_r['first_name'] . ' ' . $gh_r['last_name'] ); ?>
	<?php if ( 'inactive' === $gh_r['status'] ) : ?><span class="gh-badge is-grey">Inactive</span><?php endif; ?>
</h3>
<p class="gh-muted">Signed up <?php echo esc_html( mysql2date( 'j M Y H:i', $gh_r['created_at'] ) ); ?><?php echo $gh_r['updated_at'] ? ' · last changed ' . esc_html( mysql2date( 'j M Y H:i', $gh_r['updated_at'] ) ) : ''; ?> · thank-you email <?php echo $gh_r['email_sent'] ? 'sent' : '<strong>not sent</strong>'; ?></p>

<?php if ( $gh_e ) : ?>
	<div class="gh-flash gh-flash--err" role="alert"><?php echo esc_html( $gh_e['form'] ?? 'Nothing was saved yet. Please fix the items marked in red.' ); ?></div>
<?php endif; ?>

<form method="post" action="<?php echo esc_url( GH_Coordinators::url( array( 'view' => 'edit', 'id' => $gh_r['id'] ) ) ); ?>" class="gh-form gh-edit">
	<?php echo GH_Coordinators::action_fields( 'save', $gh_r['id'] ); // phpcs:ignore ?>
	<input type="hidden" name="gh_back" value="<?php echo esc_attr( $gh_back ); ?>">

	<fieldset class="gh-step">
		<legend><span class="gh-step__num">1</span> Details</legend>
		<div class="gh-grid">
			<div class="gh-field"><label for="e-fn">First name</label><input id="e-fn" type="text" name="first_name" value="<?php echo esc_attr( $gh_v( 'first_name' ) ); ?>" required><?php echo $gh_err( 'first_name' ); // phpcs:ignore ?></div>
			<div class="gh-field"><label for="e-ln">Last name</label><input id="e-ln" type="text" name="last_name" value="<?php echo esc_attr( $gh_v( 'last_name' ) ); ?>" required><?php echo $gh_err( 'last_name' ); // phpcs:ignore ?></div>
			<div class="gh-field"><label for="e-em">Email</label><input id="e-em" type="email" name="email" value="<?php echo esc_attr( $gh_v( 'email' ) ); ?>" required><?php echo $gh_err( 'email' ); // phpcs:ignore ?></div>
			<div class="gh-field"><label for="e-ph">Phone</label><input id="e-ph" type="tel" name="phone" value="<?php echo esc_attr( $gh_v( 'phone' ) ); ?>" required><?php echo $gh_err( 'phone' ); // phpcs:ignore ?></div>
			<div class="gh-field"><label for="e-age">Age group</label>
				<select id="e-age" name="age_group"><?php foreach ( $gh_ages as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $gh_v( 'age_group' ), $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select><?php echo $gh_err( 'age_group' ); // phpcs:ignore ?></div>
			<div class="gh-field"><label for="e-gen">Gender</label>
				<select id="e-gen" name="gender"><?php foreach ( $gh_gens as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $gh_v( 'gender' ), $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select><?php echo $gh_err( 'gender' ); // phpcs:ignore ?></div>
		</div>
		<label class="gh-check" style="margin-top:16px"><input type="checkbox" name="guardian_ack" value="1" <?php checked( $gh_flag( 'guardian_ack' ) ); ?>> <span>Under 18 only: a parent or guardian has agreed.</span></label>
		<div class="gh-field" style="margin-top:12px"><label for="e-notes">Volunteer's own notes</label><textarea id="e-notes" name="notes" rows="2" maxlength="500"><?php echo esc_textarea( $gh_v( 'notes' ) ); ?></textarea></div>
	</fieldset>

	<fieldset class="gh-step">
		<legend><span class="gh-step__num">2</span> Availability</legend>
		<div class="gh-group">
			<span class="gh-group__label">Dates they can help</span>
			<div class="gh-chips gh-chips--dates">
				<?php foreach ( GH_Config::dates() as $d ) : $gh_dt = DateTimeImmutable::createFromFormat( '!Y-m-d', $d ); ?>
					<label class="gh-chip gh-chip--date"><input type="checkbox" name="dates[]" value="<?php echo esc_attr( $d ); ?>" <?php checked( in_array( $d, $gh_dates, true ) ); ?> <?php disabled( GH_Config::is_past( $d ) ); ?>><span><small><?php echo esc_html( $gh_dt->format( 'D' ) ); ?></small><b><?php echo esc_html( $gh_dt->format( 'j' ) ); ?></b><small><?php echo esc_html( $gh_dt->format( 'M' ) ); ?></small></span></label>
				<?php endforeach; ?>
			</div>
			<?php echo $gh_lock . $gh_err( 'dates' ); // phpcs:ignore ?>
		</div>
		<div class="gh-group">
			<span class="gh-group__label">Shifts that suit them</span>
			<div class="gh-chips gh-chips--shifts">
				<?php foreach ( GH_Config::shifts() as $k => $s ) : ?>
					<label class="gh-chip gh-chip--shift"><input type="checkbox" name="shifts[]" value="<?php echo esc_attr( $k ); ?>" <?php checked( in_array( $k, $gh_shifts, true ) ); ?> <?php disabled( $gh_over ); ?>><span><b><?php echo esc_html( $s['label'] ); ?></b><small><?php echo esc_html( $s['time'] ); ?></small></span></label>
				<?php endforeach; ?>
			</div>
			<?php echo $gh_err( 'shifts' ); // phpcs:ignore ?>
		</div>
	</fieldset>

	<fieldset class="gh-step" id="gh-confirm">
		<legend><span class="gh-step__num">3</span> Confirmation</legend>
		<label class="gh-check"><input type="checkbox" name="confirmed" value="1" id="gh-confirmed" <?php checked( $gh_flag( 'confirmed' ) ); ?>> <span><strong>Confirmed</strong> – this volunteer is booked for the shifts ticked below.</span></label>
		<p class="gh-muted">Tick the exact date and shift combinations they are booked for. <span class="gh-legend-avail">Gold</span> boxes are the ones they said suit them. <button type="button" class="gh-linkbtn" id="gh-tick-avail">Tick all their available shifts</button> · <button type="button" class="gh-linkbtn" id="gh-tick-none">Clear all</button></p>
		<div class="gh-scroll">
			<table class="gh-tbl gh-tbl--slots">
				<thead><tr><th>Date</th><?php foreach ( GH_Config::shifts() as $s ) : ?><th><?php echo esc_html( $s['label'] ); ?><br><small><?php echo esc_html( $s['time'] ); ?></small></th><?php endforeach; ?></tr></thead>
				<tbody>
				<?php foreach ( GH_Config::dates() as $d ) : ?>
					<tr class="<?php echo GH_Config::is_past( $d ) ? 'is-past' : ''; ?>"><th scope="row"><?php echo esc_html( GH_Config::date_label( $d ) ); ?></th>
					<?php foreach ( array_keys( GH_Config::shifts() ) as $s ) : $gh_k = GH_Config::slot_key( $d, $s ); $gh_av = in_array( $d, $gh_dates, true ) && in_array( $s, $gh_shifts, true ); ?>
						<td class="<?php echo $gh_av ? 'is-avail' : ''; ?>"><label><input type="checkbox" name="slots[]" value="<?php echo esc_attr( $gh_k ); ?>" data-avail="<?php echo $gh_av ? 1 : 0; ?>" <?php checked( in_array( $gh_k, $gh_slots, true ) ); ?> <?php disabled( GH_Config::is_past( $d ) ); ?>><span class="screen-reader-text"><?php echo esc_html( GH_Config::slot_label( $gh_k ) ); ?></span></label></td>
					<?php endforeach; ?>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php echo str_replace( '(South African time).', '(South African time). Unticking "Confirmed" only cancels shifts still to come.', $gh_lock ) . $gh_err( 'slots' ); // phpcs:ignore ?>
		<?php if ( in_array( $gh_r['confirm_state'], array( 'sent', 'changed' ), true ) ) : ?>
			<p class="gh-muted">Confirmation email last sent <?php echo esc_html( mysql2date( 'j M Y H:i', $gh_r['confirm_sent_at'] ) ); ?>. If you change the ticked shifts, the list will show "Shifts changed – resend email".</p>
		<?php endif; ?>
		<p><a href="<?php echo esc_url( GH_Coordinators::url( array( 'view' => 'preview', 'id' => $gh_r['id'] ) ) ); ?>" target="_blank" rel="noopener">Preview the confirmation email</a> <small class="gh-muted">(shows the saved shifts, so save first)</small></p>
	</fieldset>

	<fieldset class="gh-step">
		<legend><span class="gh-step__num">4</span> Coordinator only</legend>
		<label class="gh-check"><input type="checkbox" name="review_flag" value="1" <?php checked( $gh_flag( 'review_flag' ) ); ?>> <span><strong>Needs review</strong> – a coordinator should look at this volunteer before they are confirmed.</span></label>
		<div class="gh-field"><label for="e-cn">Private notes <span class="gh-hint">Only coordinators see these. Record facts, not rumours: the volunteer can ask to see what we hold about them (POPIA).</span></label><textarea id="e-cn" name="coord_notes" rows="3" maxlength="2000"><?php echo esc_textarea( $gh_v( 'coord_notes' ) ); ?></textarea></div>
	</fieldset>

	<div class="gh-edit__buttons">
		<button type="submit" class="gh-btn gh-btn--gold">Save changes</button>
		<a href="<?php echo esc_url( $gh_back ); ?>">Cancel</a>
	</div>
</form>
<script>
( function () {
	var boxes = document.querySelectorAll( '.gh-tbl--slots input[type=checkbox]:not([disabled])' );
	var conf  = document.getElementById( 'gh-confirmed' );
	function set( fn ) { boxes.forEach( function ( b ) { b.checked = fn( b ); } ); }
	document.getElementById( 'gh-tick-avail' ).addEventListener( 'click', function () { set( function ( b ) { return b.getAttribute( 'data-avail' ) === '1'; } ); if ( conf ) { conf.checked = true; } } );
	document.getElementById( 'gh-tick-none' ).addEventListener( 'click', function () { set( function () { return false; } ); } );
	boxes.forEach( function ( b ) { b.addEventListener( 'change', function () { if ( b.checked && conf ) { conf.checked = true; } } ); } );
}() );
</script>
