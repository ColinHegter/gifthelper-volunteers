<?php
/**
 * Coordinator area: edit the event's page, sign-up form, contact person, roles and shifts.
 *
 * @var array $e
 */

defined( 'ABSPATH' ) || exit;

$gh_e   = GH_Coordinators::$form_errors;
$gh_old = GH_Coordinators::$form_old;
$gh_v   = function ( $k ) use ( $e, $gh_old ) {
	return $gh_old ? ( isset( $gh_old[ $k ] ) && is_string( $gh_old[ $k ] ) ? $gh_old[ $k ] : '' ) : (string) $e[ $k ];
};
$gh_err = function ( $k ) use ( $gh_e ) {
	return empty( $gh_e[ $k ] ) ? '' : '<p class="gh-error">' . esc_html( $gh_e[ $k ] ) . '</p>';
};
$gh_fields = $gh_old ? ( isset( $gh_old['field'] ) && is_array( $gh_old['field'] ) ? $gh_old['field'] : array() ) : $e['settings']['fields'];
$gh_custom = $gh_old ? ( isset( $gh_old['custom'] ) && is_array( $gh_old['custom'] ) ? array_values( $gh_old['custom'] ) : array() ) : array_values( (array) $e['settings']['custom'] );
$gh_minors = $gh_old ? ( $gh_old['minors'] ?? 'guardian' ) : $e['settings']['minors'];
$gh_sizes  = $gh_old ? ( isset( $gh_old['tshirt_sizes'] ) && is_array( $gh_old['tshirt_sizes'] ) ? array_map( 'strval', $gh_old['tshirt_sizes'] ) : array() ) : GH_Form::tshirt_sizes( $e );
$gh_theme  = $gh_old ? ( $gh_old['theme'] ?? 'rotary' ) : $e['theme'];
?>
<?php if ( 'live' === $e['status'] && ! $e['over'] ) : ?>
<form method="post" action="<?php echo esc_url( GH_Coordinators::url( array( 'view' => 'event' ) ) ); ?>" class="gh-bulk">
	<?php echo GH_Coordinators::action_fields( 'open' ); // phpcs:ignore ?>
	<input type="hidden" name="open" value="<?php echo $e['settings']['open'] ? 0 : 1; ?>">
	<div><strong>Sign-ups are <?php echo $e['settings']['open'] ? 'open' : 'paused'; ?>.</strong> <?php echo $e['settings']['open'] ? 'Pause them if you have enough volunteers. The page stays up and says sign-ups are closed.' : 'The event page says sign-ups are closed.'; ?></div>
	<button type="submit" class="gh-btn gh-btn--small <?php echo $e['settings']['open'] ? 'gh-btn--ghost' : 'gh-btn--blue'; ?>"><?php echo $e['settings']['open'] ? 'Pause sign-ups' : 'Open sign-ups again'; ?></button>
</form>
<?php endif; ?>

<?php if ( $gh_e ) : ?>
	<div class="gh-flash gh-flash--err" role="alert">Nothing was saved yet. Please fix the items marked in red.</div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( GH_Coordinators::url( array( 'view' => 'event' ) ) ); ?>" class="gh-form gh-edit gh-reqform">
	<?php echo GH_Coordinators::action_fields( 'event_save' ); // phpcs:ignore ?>

	<fieldset class="gh-step">
		<legend><span class="gh-step__num">1</span> The page</legend>
		<div class="gh-grid">
			<div class="gh-field"><label for="ev-title">Event name</label><input id="ev-title" name="title" type="text" maxlength="150" value="<?php echo esc_attr( $gh_v( 'title' ) ); ?>"><?php echo $gh_err( 'title' ); // phpcs:ignore ?></div>
			<div class="gh-field"><label for="ev-venue">Venue</label><input id="ev-venue" name="venue" type="text" maxlength="150" value="<?php echo esc_attr( $gh_v( 'venue' ) ); ?>"><?php echo $gh_err( 'venue' ); // phpcs:ignore ?></div>
			<div class="gh-field"><label for="ev-area">Town or area</label><input id="ev-area" name="area" type="text" maxlength="150" value="<?php echo esc_attr( $gh_v( 'area' ) ); ?>"></div>
			<div class="gh-field">
				<span class="gh-group__label">Page style</span>
				<label class="gh-radio"><input type="radio" name="theme" value="rotary" <?php checked( 'festive' !== $gh_theme ); ?>> <span>Rotary blue and gold</span></label>
				<label class="gh-radio"><input type="radio" name="theme" value="festive" <?php checked( 'festive' === $gh_theme ); ?>> <span>Christmas</span></label>
			</div>
		</div>
		<div class="gh-field"><label for="ev-desc">What is the event about?</label><textarea id="ev-desc" name="description" rows="6" maxlength="4000"><?php echo esc_textarea( $gh_v( 'description' ) ); ?></textarea><?php echo $gh_err( 'description' ); // phpcs:ignore ?></div>
		<div class="gh-field"><label for="ev-why">Why should people volunteer?</label><textarea id="ev-why" name="why" rows="4" maxlength="3000"><?php echo esc_textarea( $gh_v( 'why' ) ); ?></textarea></div>
		<div class="gh-field">
			<label for="ev-social">Picture for the page and social media</label>
			<?php if ( $e['social'] ) : ?>
				<p><img src="<?php echo esc_url( $e['social'] ); ?>" alt="" style="max-width:220px;border-radius:8px"></p>
				<label class="gh-inline"><input type="checkbox" name="social_remove" value="1"> Remove this picture</label>
			<?php endif; ?>
			<input id="ev-social" name="social_file" type="file" accept="image/png,image/jpeg,image/webp">
			<small class="gh-muted">Square (1080 × 1080) or wide (1200 × 630), under 5 MB.</small>
			<?php echo $gh_err( 'social' ); // phpcs:ignore ?>
		</div>
		<p class="gh-muted">Web address: <strong><?php echo esc_html( $e['short_url'] ); ?></strong> (can't be changed). To change your club's logo, email <a href="mailto:<?php echo esc_attr( GH_Config::get( 'admin_email' ) ); ?>"><?php echo esc_html( GH_Config::get( 'admin_email' ) ); ?></a>.</p>
	</fieldset>

	<fieldset class="gh-step">
		<legend><span class="gh-step__num">2</span> Contact person</legend>
		<p class="gh-muted">Shown in confirmation emails. New sign-up notices and volunteers' replies go to this email address.</p>
		<div class="gh-grid">
			<div class="gh-field"><label for="ev-cn">Name</label><input id="ev-cn" name="contact_name" type="text" maxlength="100" value="<?php echo esc_attr( $gh_v( 'contact_name' ) ); ?>"><?php echo $gh_err( 'contact_name' ); // phpcs:ignore ?></div>
			<div class="gh-field"><label for="ev-cp">Phone</label><input id="ev-cp" name="contact_phone" type="tel" maxlength="40" value="<?php echo esc_attr( $gh_v( 'contact_phone' ) ); ?>"><?php echo $gh_err( 'contact_phone' ); // phpcs:ignore ?></div>
			<div class="gh-field"><label for="ev-ce">Email</label><input id="ev-ce" name="contact_email" type="email" maxlength="190" value="<?php echo esc_attr( $gh_v( 'contact_email' ) ); ?>"><?php echo $gh_err( 'contact_email' ); // phpcs:ignore ?></div>
		</div>
	</fieldset>

	<fieldset class="gh-step" id="gh-shifts">
		<legend><span class="gh-step__num">3</span> Roles and shifts</legend>
		<?php foreach ( $e['roles'] as $rid => $r ) : ?>
			<div class="gh-grid gh-grid--role">
				<div class="gh-field"><label>Role name</label><input type="text" name="role[<?php echo (int) $rid; ?>][name]" maxlength="100" value="<?php echo esc_attr( $r['name'] ); ?>"></div>
				<div class="gh-field"><label>What they do</label><input type="text" name="role[<?php echo (int) $rid; ?>][description]" maxlength="500" value="<?php echo esc_attr( $r['description'] ); ?>"></div>
			</div>
		<?php endforeach; ?>
		<div class="gh-scroll">
			<table class="gh-tbl gh-tbl--shifts">
				<thead><tr><th>Date</th><?php if ( $e['multi_role'] ) : ?><th>Role</th><?php endif; ?><th>Time</th><th>Slot name</th><th>People needed</th><th>Signed up</th><th>Remove</th></tr></thead>
				<tbody>
				<?php foreach ( $e['shifts'] as $sid => $s ) : $gh_use = GH_Events::shift_use( $sid ); ?>
					<tr class="<?php echo $s['past'] ? 'is-past' : ''; ?>">
						<th scope="row"><?php echo esc_html( GH_Config::date_label( $s['day'] ) ); ?></th>
						<?php if ( $e['multi_role'] ) : ?><td><?php echo esc_html( $s['role'] ); ?></td><?php endif; ?>
						<td><?php echo esc_html( $s['time'] ); ?></td>
						<td><input type="text" name="shift[<?php echo (int) $sid; ?>][label]" maxlength="60" value="<?php echo esc_attr( $s['label'] ); ?>" aria-label="Slot name"></td>
						<td><input type="number" name="shift[<?php echo (int) $sid; ?>][needed]" min="0" max="500" value="<?php echo (int) $s['needed']; ?>" aria-label="People needed"></td>
						<td><?php echo (int) $gh_use; ?></td>
						<td><?php if ( ! $gh_use ) : ?><label><input type="checkbox" name="shift[<?php echo (int) $sid; ?>][delete]" value="1"><span class="screen-reader-text">Remove</span></label><?php else : ?><small class="gh-muted">In use</small><?php endif; ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<p class="gh-muted">To change a shift's time, add a new shift with the right time and remove the old one. Shifts that people have signed up for can't be removed: move the volunteers first (Edit on the Volunteers tab).</p>

		<p class="gh-group__label">Add shifts</p>
		<div class="gh-builder" data-gh-builder data-name="new_roles" data-optional>
			<div class="gh-brole" data-gh-brole hidden>
				<div class="gh-brole__head"><strong>New shifts <span data-gh-num>1</span></strong><button type="button" class="gh-linkbtn" data-gh-remove-role>Remove</button></div>
				<div class="gh-grid gh-grid--4">
					<div class="gh-field"><label>Role <span class="gh-hint">Existing or new</span></label><input type="text" data-k="name" name="new_roles[0][name]" maxlength="100" list="gh-rolelist" placeholder="<?php echo esc_attr( reset( $e['roles'] )['name'] ?? 'Volunteer' ); ?>"></div>
					<div class="gh-field"><label>First day</label><input type="date" data-k="from" name="new_roles[0][from]"></div>
					<div class="gh-field"><label>Last day</label><input type="date" data-k="to" name="new_roles[0][to]"></div>
					<div class="gh-field"><label>What they do <span class="gh-hint">New roles only</span></label><input type="text" data-k="description" name="new_roles[0][description]" maxlength="500"></div>
				</div>
				<table class="gh-btimes">
					<thead><tr><th>Slot name</th><th>Start</th><th>End</th><th>People needed</th><th></th></tr></thead>
					<tbody data-gh-times>
						<tr data-gh-time>
							<td><input type="text" data-k="label" name="new_roles[0][times][0][label]" maxlength="60"></td>
							<td><input type="time" data-k="start" name="new_roles[0][times][0][start]"></td>
							<td><input type="time" data-k="end" name="new_roles[0][times][0][end]"></td>
							<td><input type="number" data-k="needed" min="1" max="500" name="new_roles[0][times][0][needed]" value="4"></td>
							<td><button type="button" class="gh-linkbtn" data-gh-remove-time aria-label="Remove this time slot">✕</button></td>
						</tr>
					</tbody>
				</table>
				<button type="button" class="gh-btn gh-btn--small gh-btn--ghost" data-gh-add-time>+ Add a time slot</button>
			</div>
		</div>
		<datalist id="gh-rolelist"><?php foreach ( $e['roles'] as $r ) : ?><option value="<?php echo esc_attr( $r['name'] ); ?>"><?php endforeach; ?></datalist>
		<button type="button" class="gh-btn gh-btn--small gh-btn--blue" data-gh-add-role>+ Add shifts</button>
		<p class="gh-muted" data-gh-total></p>
	</fieldset>

	<fieldset class="gh-step">
		<legend><span class="gh-step__num">4</span> The sign-up form</legend>
		<p class="gh-muted">Every volunteer gives their first and last name, email, phone number and age group.</p>
		<div class="gh-scroll">
			<table class="gh-tbl gh-fields">
				<thead><tr><th>Question</th><th>Don't ask</th><th>Optional</th><th>Required</th></tr></thead>
				<tbody>
				<?php foreach ( GH_Config::optional_fields() as $k => $f ) : $cur = isset( $gh_fields[ $k ] ) ? $gh_fields[ $k ] : 'off'; ?>
					<tr><td><?php echo esc_html( $f[0] ); ?></td>
					<?php foreach ( array( 'off', 'optional', 'required' ) as $m ) : ?>
						<td><input type="radio" name="field[<?php echo esc_attr( $k ); ?>]" value="<?php echo esc_attr( $m ); ?>" <?php checked( $cur, $m ); ?> aria-label="<?php echo esc_attr( $f[0] . ': ' . $m ); ?>"></td>
					<?php endforeach; ?>
									</tr>
									<?php if ( 'tshirt' === $k ) : ?>
										<tr class="gh-sizes" data-gh-sizes <?php echo 'off' === $cur ? 'hidden' : ''; ?>><td colspan="4">
											<span class="gh-group__label">T-shirt sizes you can offer <span class="gh-hint">Untick sizes you don't have</span></span>
											<span class="gh-sizes__list">
											<?php foreach ( GH_Config::tshirt_sizes() as $sz ) : ?>
												<label class="gh-inline"><input type="checkbox" name="tshirt_sizes[]" value="<?php echo esc_attr( $sz ); ?>" <?php checked( in_array( $sz, $gh_sizes, true ) ); ?>> <?php echo esc_html( $sz ); ?></label>
											<?php endforeach; ?>
											</span>
											<?php echo $gh_err( 'tshirt_sizes' ); // phpcs:ignore ?>
										</td></tr>
									<?php endif; ?>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<p class="gh-group__label">Your own questions</p>
		<?php for ( $i = 0; $i < 3; $i++ ) : $c = isset( $gh_custom[ $i ] ) ? $gh_custom[ $i ] : array(); ?>
			<div class="gh-grid gh-grid--4 gh-custom">
				<div class="gh-field"><label for="ev-c<?php echo (int) $i; ?>">Question <?php echo (int) $i + 1; ?></label><input id="ev-c<?php echo (int) $i; ?>" type="text" name="custom[<?php echo (int) $i; ?>][label]" maxlength="120" value="<?php echo esc_attr( $c['label'] ?? '' ); ?>"></div>
				<div class="gh-field"><label>Answer type</label><select name="custom[<?php echo (int) $i; ?>][type]">
					<?php foreach ( array( 'text' => 'Short text', 'yesno' => 'Yes or no', 'choice' => 'Choose from a list' ) as $tk => $tl ) : ?><option value="<?php echo esc_attr( $tk ); ?>" <?php selected( $c['type'] ?? 'text', $tk ); ?>><?php echo esc_html( $tl ); ?></option><?php endforeach; ?>
				</select></div>
				<div class="gh-field"><label>List options <span class="gh-hint">Separated by commas</span></label><input type="text" name="custom[<?php echo (int) $i; ?>][options]" maxlength="600" value="<?php echo esc_attr( is_array( $c['options'] ?? '' ) ? implode( ', ', $c['options'] ) : ( $c['options'] ?? '' ) ); ?>"></div>
				<div class="gh-field"><label>&nbsp;</label><label class="gh-inline"><input type="checkbox" name="custom[<?php echo (int) $i; ?>][required]" value="1" <?php checked( ! empty( $c['required'] ) ); ?>> Required</label></div>
			</div>
		<?php endfor; ?>
		<p class="gh-muted">Answers are saved by question number, so if you change what question 1 asks after people have answered, their earlier answers stay under the new wording.</p>
		<p class="gh-group__label">Volunteers under 18</p>
		<label class="gh-radio"><input type="radio" name="minors" value="guardian" <?php checked( 'adults' !== $gh_minors ); ?>> <span>Welcome, if a parent or guardian agrees</span></label>
		<label class="gh-radio"><input type="radio" name="minors" value="adults" <?php checked( 'adults' === $gh_minors ); ?>> <span>18 and over only</span></label>
	</fieldset>

	<div class="gh-edit__buttons">
		<button type="submit" class="gh-btn gh-btn--gold">Save event details</button>
		<a href="<?php echo esc_url( $e['url'] ); ?>" target="_blank" rel="noopener">View the page</a>
	</div>
</form>
