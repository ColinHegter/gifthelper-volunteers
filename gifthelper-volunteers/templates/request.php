<?php
/**
 * Form for a Rotary club to request a volunteer page (/new-event).
 */

defined( 'ABSPATH' ) || exit;
$errors  = GH_Request::$errors;
$old     = GH_Request::$old;
$v       = array( 'GH_Request', 'val' );
$mine    = GH_Request::my_clubs();
$clubs   = GH_Events::clubs();
$pick    = (int) GH_Request::val( 'club_id', $mine ? (string) $mine[0] : '0' );
$ts      = time();
$user    = wp_get_current_user();
$err     = function ( $k ) use ( $errors ) {
	return empty( $errors[ $k ] ) ? '' : '<p class="gh-error" id="gh-err-' . esc_attr( $k ) . '">' . esc_html( $errors[ $k ] ) . '</p>';
};
$roles   = isset( $old['roles'] ) && is_array( $old['roles'] ) && $old['roles'] ? array_values( $old['roles'] ) : array( array( 'name' => 'Volunteer', 'times' => array( array( 'needed' => 4 ) ) ) );
$fields  = isset( $old['field'] ) && is_array( $old['field'] ) ? $old['field'] : array( 'gender' => 'required', 'notes' => 'optional' );
$sizes   = isset( $old['gh_request'] ) ? ( isset( $old['tshirt_sizes'] ) && is_array( $old['tshirt_sizes'] ) ? array_map( 'strval', $old['tshirt_sizes'] ) : array() ) : GH_Config::tshirt_sizes();
$custom  = isset( $old['custom'] ) && is_array( $old['custom'] ) ? array_values( $old['custom'] ) : array();

$gh_doc_title = 'Request a volunteer page – Rotary District 9370';
$gh_meta      = '<meta name="robots" content="noindex">';
$gh_logo      = GH_URL . 'assets/district-logo.png';
$gh_logo_alt  = 'Rotary District 9370';
include GH_DIR . 'templates/parts/head.php';
?>
	<section class="gh-coord__band">
		<div class="gh-wrap">
			<h1>Request a volunteer page</h1>
			<p>Free for all Rotary, Rotaract and Interact clubs in District 9370</p>
		</div>
	</section>

	<section class="gh-signup gh-request">
		<div class="gh-wrap">
			<div class="gh-card gh-card--wide">
<?php if ( GH_Request::$done ) : ?>
				<div class="gh-thanks" role="status">
					<div class="gh-thanks__icon" aria-hidden="true">📨</div>
					<h2>Thank you! Your request has been sent.</h2>
					<p>The District 9370 team will check it, usually within two working days. We've emailed the contact person a copy. Once it's approved, they'll get the page's web address and a coordinator login for your club.</p>
					<p><a class="gh-btn gh-btn--gold" href="<?php echo esc_url( home_url( '/' ) ); ?>">Back to the home page</a></p>
				</div>
<?php else : ?>
				<p class="gh-card__lead">Fill in the details below and the District team will set up your page. You can change most details later in the coordinator area. Fields marked <span class="gh-req">*</span> are required.</p>
				<?php if ( $errors ) : ?>
					<div class="gh-alert" role="alert" tabindex="-1" id="gh-alert"><strong><?php echo isset( $errors['form'] ) ? esc_html( $errors['form'] ) : 'Please check the highlighted fields below.'; ?></strong></div>
				<?php endif; ?>

				<form class="gh-form gh-reqform" method="post" enctype="multipart/form-data" action="<?php echo esc_url( home_url( '/new-event' ) ); ?>" novalidate>
					<input type="hidden" name="gh_request" value="1">
					<input type="hidden" name="gh_ts" value="<?php echo (int) $ts; ?>">
					<input type="hidden" name="gh_sig" value="<?php echo esc_attr( wp_hash( 'gh-request-' . $ts ) ); ?>">
					<input type="hidden" name="MAX_FILE_SIZE" value="<?php echo (int) GH_Request::MAX_UPLOAD; ?>">
					<div class="gh-hp" aria-hidden="true"><label>Leave this empty <input type="text" name="gh_website" tabindex="-1" autocomplete="off"></label></div>
					<?php echo GH_Request::keep_field( 'logo', (int) ( $old['logo_id'] ?? 0 ) ); // phpcs:ignore ?>
					<?php echo GH_Request::keep_field( 'social', (int) ( $old['social_id'] ?? 0 ) ); // phpcs:ignore ?>

					<fieldset class="gh-step">
						<legend><span class="gh-step__num">1</span> Your club</legend>
						<div class="gh-grid">
							<div class="gh-field">
								<label for="gh-club">Club <span class="gh-req">*</span></label>
								<select id="gh-club" name="club_id" data-gh-club>
									<?php if ( ! $mine ) : ?><option value="0" <?php selected( $pick, 0 ); ?>>My club isn't listed yet</option><?php endif; ?>
									<?php foreach ( $clubs as $c ) : if ( $mine && ! in_array( $c['id'], $mine, true ) ) { continue; } ?>
										<option value="<?php echo (int) $c['id']; ?>" <?php selected( $pick, $c['id'] ); ?>><?php echo esc_html( $c['name'] ); ?></option>
									<?php endforeach; ?>
								</select>
								<?php if ( ! $mine && $clubs ) : ?><small class="gh-muted">If your club is listed, its existing coordinators will also see this event.</small><?php endif; ?>
							</div>
							<div class="gh-field" data-gh-newclub <?php echo $pick ? 'hidden' : ''; ?>>
								<label for="gh-club-name">Club's full name <span class="gh-req">*</span></label>
								<input id="gh-club-name" name="club_name" type="text" maxlength="150" placeholder="e.g. Rotary Club of Hillcrest" value="<?php echo esc_attr( $v( 'club_name' ) ); ?>"<?php echo empty( $errors['club_name'] ) ? '' : ' aria-invalid="true"'; ?>>
								<?php echo $err( 'club_name' ); // phpcs:ignore ?>
							</div>
							<div class="gh-field">
								<label for="gh-logo">Club logo <span data-gh-newclub <?php echo $pick ? 'hidden' : ''; ?>><span class="gh-req">*</span></span><span data-gh-oldclub <?php echo $pick ? '' : 'hidden'; ?> class="gh-hint">Only if you want to replace the current one</span></label>
								<?php if ( ! empty( $old['logo_id'] ) ) : ?><p class="gh-muted">✓ Logo received. Choose a file only to replace it.</p><?php endif; ?>
								<input id="gh-logo" name="logo_file" type="file" accept="image/png,image/jpeg,image/webp">
								<small class="gh-muted">Your club's official Rotary logo (the "Rotary Club of …" lockup from Rotary's Brand Center), PNG with a clear background if you have it. Under 5 MB.</small>
								<?php echo $err( 'logo' ); // phpcs:ignore ?>
							</div>
						</div>
					</fieldset>

					<fieldset class="gh-step">
						<legend><span class="gh-step__num">2</span> The event</legend>
						<div class="gh-grid">
							<div class="gh-field">
								<label for="gh-title">Event name <span class="gh-req">*</span></label>
								<input id="gh-title" name="title" type="text" maxlength="150" placeholder="e.g. Comrades Marathon Marshals 2027" value="<?php echo esc_attr( $v( 'title' ) ); ?>">
								<?php echo $err( 'title' ); // phpcs:ignore ?>
							</div>
							<div class="gh-field">
								<label for="gh-venue">Venue <span class="gh-req">*</span></label>
								<input id="gh-venue" name="venue" type="text" maxlength="150" placeholder="e.g. Hillcrest Corner, or Cowies Hill" value="<?php echo esc_attr( $v( 'venue' ) ); ?>">
								<?php echo $err( 'venue' ); // phpcs:ignore ?>
							</div>
							<div class="gh-field">
								<label for="gh-area">Town or area <span class="gh-hint">Optional</span></label>
								<input id="gh-area" name="area" type="text" maxlength="150" placeholder="e.g. Hillcrest, KwaZulu-Natal" value="<?php echo esc_attr( $v( 'area' ) ); ?>">
							</div>
							<div class="gh-field">
								<span class="gh-group__label">Page style</span>
								<label class="gh-radio"><input type="radio" name="theme" value="rotary" <?php checked( 'festive' !== $v( 'theme' ) ); ?>> <span>Rotary blue and gold</span></label>
								<label class="gh-radio"><input type="radio" name="theme" value="festive" <?php checked( 'festive' === $v( 'theme' ) ); ?>> <span>Christmas (fairy lights, snow and gifts)</span></label>
							</div>
						</div>
						<div class="gh-field">
							<label for="gh-desc">What is the event about? <span class="gh-req">*</span></label>
							<textarea id="gh-desc" name="description" rows="5" maxlength="4000" placeholder="What happens, who it helps, and what volunteers will do."><?php echo esc_textarea( $v( 'description' ) ); ?></textarea>
							<?php echo $err( 'description' ); // phpcs:ignore ?>
						</div>
						<div class="gh-field">
							<label for="gh-why">Why should people volunteer? <span class="gh-hint">Optional, but it helps</span></label>
							<textarea id="gh-why" name="why" rows="4" maxlength="3000" placeholder="For example: meet new people, be part of a famous race, earn community-service hours, help raise funds for…"><?php echo esc_textarea( $v( 'why' ) ); ?></textarea>
						</div>
						<div class="gh-field">
							<label for="gh-social">Picture for the page and social media <span class="gh-hint">Optional</span></label>
							<?php if ( ! empty( $old['social_id'] ) ) : ?><p class="gh-muted">✓ Picture received. Choose a file only to replace it.</p><?php endif; ?>
							<input id="gh-social" name="social_file" type="file" accept="image/png,image/jpeg,image/webp">
							<small class="gh-muted">A poster or photo. It appears on the page and as the preview when the link is shared on WhatsApp and Facebook. Square (1080 × 1080) or wide (1200 × 630) works best. Under 5 MB.</small>
							<?php echo $err( 'social' ); // phpcs:ignore ?>
						</div>
					</fieldset>

					<fieldset class="gh-step">
						<legend><span class="gh-step__num">3</span> Days, times and roles</legend>
						<p class="gh-muted gh-step__intro">For each kind of volunteer work, give the first and last day, then the time slots. Each slot is repeated on every day from the first to the last. Most events need only one role, for example <em>Volunteer</em>. Add more roles if different jobs have different times, for example <em>Marshal</em>, <em>Medal handout</em> and <em>Information desk</em>. You can remove single shifts or change numbers later.</p>
						<?php echo $err( 'roles' ); // phpcs:ignore ?>
						<div class="gh-builder" data-gh-builder data-name="roles">
							<?php foreach ( $roles as $ri => $r ) : $times = isset( $r['times'] ) && is_array( $r['times'] ) && $r['times'] ? array_values( $r['times'] ) : array( array() ); ?>
								<div class="gh-brole" data-gh-brole>
									<div class="gh-brole__head">
										<strong>Role <span data-gh-num><?php echo (int) $ri + 1; ?></span></strong>
										<button type="button" class="gh-linkbtn" data-gh-remove-role>Remove role</button>
									</div>
									<div class="gh-grid gh-grid--4">
										<div class="gh-field"><label>Role name <span class="gh-req">*</span></label><input type="text" data-k="name" name="roles[<?php echo (int) $ri; ?>][name]" maxlength="100" placeholder="e.g. Volunteer, Marshal" value="<?php echo esc_attr( $r['name'] ?? '' ); ?>"></div>
										<div class="gh-field"><label>First day <span class="gh-req">*</span></label><input type="date" data-k="from" name="roles[<?php echo (int) $ri; ?>][from]" value="<?php echo esc_attr( $r['from'] ?? '' ); ?>"></div>
										<div class="gh-field"><label>Last day <span class="gh-hint">Same day if blank</span></label><input type="date" data-k="to" name="roles[<?php echo (int) $ri; ?>][to]" value="<?php echo esc_attr( $r['to'] ?? '' ); ?>"></div>
										<div class="gh-field"><label>What they do <span class="gh-hint">Optional</span></label><input type="text" data-k="description" name="roles[<?php echo (int) $ri; ?>][description]" maxlength="500" placeholder="One line" value="<?php echo esc_attr( $r['description'] ?? '' ); ?>"></div>
									</div>
									<table class="gh-btimes">
										<thead><tr><th>Slot name <span class="gh-hint">Optional</span></th><th>Start</th><th>End</th><th>People needed</th><th></th></tr></thead>
										<tbody data-gh-times>
										<?php foreach ( $times as $ti => $t ) : ?>
											<tr data-gh-time>
												<td><input type="text" data-k="label" name="roles[<?php echo (int) $ri; ?>][times][<?php echo (int) $ti; ?>][label]" maxlength="60" placeholder="e.g. Morning" value="<?php echo esc_attr( $t['label'] ?? '' ); ?>"></td>
												<td><input type="time" data-k="start" name="roles[<?php echo (int) $ri; ?>][times][<?php echo (int) $ti; ?>][start]" value="<?php echo esc_attr( $t['start'] ?? '' ); ?>"></td>
												<td><input type="time" data-k="end" name="roles[<?php echo (int) $ri; ?>][times][<?php echo (int) $ti; ?>][end]" value="<?php echo esc_attr( $t['end'] ?? '' ); ?>"></td>
												<td><input type="number" data-k="needed" min="1" max="500" name="roles[<?php echo (int) $ri; ?>][times][<?php echo (int) $ti; ?>][needed]" value="<?php echo esc_attr( $t['needed'] ?? 4 ); ?>"></td>
												<td><button type="button" class="gh-linkbtn" data-gh-remove-time aria-label="Remove this time slot">✕</button></td>
											</tr>
										<?php endforeach; ?>
										</tbody>
									</table>
									<button type="button" class="gh-btn gh-btn--small gh-btn--ghost" data-gh-add-time>+ Add a time slot</button>
								</div>
							<?php endforeach; ?>
						</div>
						<button type="button" class="gh-btn gh-btn--small gh-btn--blue" data-gh-add-role>+ Add another role</button>
						<p class="gh-muted" data-gh-total></p>
					</fieldset>

					<fieldset class="gh-step">
						<legend><span class="gh-step__num">4</span> The sign-up form</legend>
						<p class="gh-muted gh-step__intro">Every volunteer gives their first and last name, email, phone number and age group. Choose any other questions you need.</p>
						<div class="gh-scroll">
							<table class="gh-tbl gh-fields">
								<thead><tr><th>Question</th><th>Don't ask</th><th>Optional</th><th>Required</th></tr></thead>
								<tbody>
								<?php foreach ( GH_Config::optional_fields() as $k => $f ) : $cur = isset( $fields[ $k ] ) ? $fields[ $k ] : 'off'; ?>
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
												<label class="gh-inline"><input type="checkbox" name="tshirt_sizes[]" value="<?php echo esc_attr( $sz ); ?>" <?php checked( in_array( $sz, $sizes, true ) ); ?>> <?php echo esc_html( $sz ); ?></label>
											<?php endforeach; ?>
											</span>
											<?php echo $err( 'tshirt_sizes' ); // phpcs:ignore ?>
										</td></tr>
									<?php endif; ?>
								<?php endforeach; ?>
								</tbody>
							</table>
						</div>
						<p class="gh-group__label">Your own questions <span class="gh-hint">Up to three</span></p>
						<?php for ( $i = 0; $i < 3; $i++ ) : $c = isset( $custom[ $i ] ) ? $custom[ $i ] : array(); ?>
							<div class="gh-grid gh-grid--4 gh-custom">
								<div class="gh-field"><label for="gh-c<?php echo (int) $i; ?>">Question <?php echo (int) $i + 1; ?></label><input id="gh-c<?php echo (int) $i; ?>" type="text" name="custom[<?php echo (int) $i; ?>][label]" maxlength="120" placeholder="<?php echo 0 === $i ? 'e.g. Can you bring a gazebo?' : ''; ?>" value="<?php echo esc_attr( $c['label'] ?? '' ); ?>"></div>
								<div class="gh-field"><label>Answer type</label><select name="custom[<?php echo (int) $i; ?>][type]">
									<?php foreach ( array( 'text' => 'Short text', 'yesno' => 'Yes or no', 'choice' => 'Choose from a list' ) as $tk => $tl ) : ?><option value="<?php echo esc_attr( $tk ); ?>" <?php selected( $c['type'] ?? 'text', $tk ); ?>><?php echo esc_html( $tl ); ?></option><?php endforeach; ?>
								</select></div>
								<div class="gh-field"><label>List options <span class="gh-hint">For a list, separated by commas</span></label><input type="text" name="custom[<?php echo (int) $i; ?>][options]" maxlength="600" value="<?php echo esc_attr( is_array( $c['options'] ?? '' ) ? implode( ', ', $c['options'] ) : ( $c['options'] ?? '' ) ); ?>"></div>
								<div class="gh-field"><label>&nbsp;</label><label class="gh-inline"><input type="checkbox" name="custom[<?php echo (int) $i; ?>][required]" value="1" <?php checked( ! empty( $c['required'] ) ); ?>> Required</label></div>
							</div>
						<?php endfor; ?>
						<p class="gh-group__label">Volunteers under 18</p>
						<label class="gh-radio"><input type="radio" name="minors" value="guardian" <?php checked( 'adults' !== $v( 'minors' ) ); ?>> <span>Welcome, if a parent or guardian agrees (they tick a box on the form)</span></label>
						<label class="gh-radio"><input type="radio" name="minors" value="adults" <?php checked( 'adults' === $v( 'minors' ) ); ?>> <span>18 and over only</span></label>
					</fieldset>

					<fieldset class="gh-step">
						<legend><span class="gh-step__num">5</span> Contact person</legend>
						<p class="gh-muted gh-step__intro">The person who manages volunteers for this event. Their name and phone number appear in confirmation emails, volunteers' replies go to their email, and they get the club's coordinator login.</p>
						<div class="gh-grid">
							<div class="gh-field"><label for="gh-cname">Name <span class="gh-req">*</span></label><input id="gh-cname" name="contact_name" type="text" maxlength="100" autocomplete="name" value="<?php echo esc_attr( $v( 'contact_name', $user->exists() ? $user->display_name : '' ) ); ?>"><?php echo $err( 'contact_name' ); // phpcs:ignore ?></div>
							<div class="gh-field"><label for="gh-cpos">Position in the club <span class="gh-hint">Optional</span></label><input id="gh-cpos" name="position" type="text" maxlength="100" placeholder="e.g. Community Service Director" value="<?php echo esc_attr( $v( 'position' ) ); ?>"></div>
							<div class="gh-field"><label for="gh-cemail">Email <span class="gh-req">*</span></label><input id="gh-cemail" name="contact_email" type="email" maxlength="190" autocomplete="email" value="<?php echo esc_attr( $v( 'contact_email', $user->exists() ? $user->user_email : '' ) ); ?>"><?php echo $err( 'contact_email' ); // phpcs:ignore ?></div>
							<div class="gh-field"><label for="gh-cphone">Phone <span class="gh-req">*</span></label><input id="gh-cphone" name="contact_phone" type="tel" maxlength="40" autocomplete="tel" placeholder="e.g. 082 123 4567" value="<?php echo esc_attr( $v( 'contact_phone' ) ); ?>"><?php echo $err( 'contact_phone' ); // phpcs:ignore ?></div>
						</div>
					</fieldset>

					<fieldset class="gh-step">
						<legend><span class="gh-step__num">6</span> Send the request</legend>
						<div class="gh-field">
							<label for="gh-note">Anything else the District team should know? <span class="gh-hint">Optional</span></label>
							<textarea id="gh-note" name="note" rows="3" maxlength="1000"><?php echo esc_textarea( $v( 'note' ) ); ?></textarea>
						</div>
						<label class="gh-check" style="margin-top:16px">
							<input type="checkbox" name="authorised" value="1" <?php checked( ! empty( $old['authorised'] ) ); ?>>
							<span>I'm a member of this club and the club has agreed to this request. The club will use volunteers' details only to organise this event, as the page's privacy note says. <span class="gh-req">*</span></span>
						</label>
						<?php echo $err( 'authorised' ); // phpcs:ignore ?>
					</fieldset>

					<button type="submit" class="gh-btn gh-btn--gold gh-btn--block">Send the request</button>
				</form>
<?php endif; ?>
			</div>
		</div>
	</section>
<?php include GH_DIR . 'templates/parts/foot.php'; ?>
