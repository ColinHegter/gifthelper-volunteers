<?php
/**
 * An event's volunteer page (/kloof1 etc.): about the event, then the sign-up form.
 */

defined( 'ABSPATH' ) || exit;
$e        = GH_Router::$event;
$club     = $e['club'];
$festive  = 'festive' === $e['theme'];
$errors   = GH_Form::$errors;
$sched    = GH_Data::schedule( $e );
$gaps     = GH_Data::gaps( $e );
$state    = ! empty( $_GET['thanks'] ) ? 'thanks' : ( $e['open'] ? 'form' : ( $e['over'] || 'closed' === $e['status'] ? 'over' : 'closed' ) ); // phpcs:ignore WordPress.Security.NonceVerification
$ts       = time();
$where    = $e['venue'] . ( $e['area'] ? ', ' . $e['area'] : '' );
$desc     = wp_trim_words( (string) $e['description'], 40 );
$times    = array_values( array_unique( array_map( function ( $s ) { return trim( ( '' !== $s['label'] ? $s['label'] . ' ' : '' ) . $s['time'] ); }, $e['shifts'] ) ) );
$share    = GH_Promo::share_text( $e );

$gh_doc_title = 'Volunteers needed: ' . $e['title'] . ' – ' . $club['name'];
$gh_meta      = GH_Router::meta_tags( 'Volunteers needed: ' . $e['title'], $club['name'] . ( $e['dates'] ? ', ' . $e['dates'] : '' ) . '. ' . $desc, $e['url'], $e['social'] ? $e['social'] : ( $club['logo'] ? $club['logo'] : GH_URL . 'assets/district-logo.png' ) );
$gh_theme     = $e['theme'];
$gh_logo      = $club['logo'] ? $club['logo'] : GH_URL . 'assets/district-logo.png';
$gh_logo_alt  = $club['name'];
$gh_cta_url   = 'form' === $state ? '#gh-signup' : '';
$gh_cta_label = 'Volunteer now';
$gh_footer_tag = $festive ? 'Together we can make Christmas brighter!' : 'Service Above Self';
include GH_DIR . 'templates/parts/head.php';
?>
	<section class="gh-hero" aria-labelledby="gh-hero-title">
		<?php if ( $festive ) : ?>
			<div class="gh-lights" aria-hidden="true"><?php echo str_repeat( '<i></i>', 24 ); ?></div>
			<div class="gh-snow" aria-hidden="true"></div>
		<?php endif; ?>
		<div class="gh-wrap gh-hero__inner">
			<div class="gh-hero__text">
				<p class="gh-eyebrow"><?php echo esc_html( $club['name'] ); ?></p>
				<h1 id="gh-hero-title" class="<?php echo $festive ? 'gh-script' : 'gh-hero__h1--plain'; ?>"><?php echo esc_html( $e['title'] ); ?></h1>
				<p class="gh-hero__lead"><?php echo 'over' === $state ? 'Thank you to everyone who volunteered!' : 'Volunteers needed! Join the ' . esc_html( $club['name'] ) . ( $e['venue'] ? ' at <strong>' . esc_html( $e['venue'] ) . '</strong>' : '' ) . ' and help make it happen.'; // phpcs:ignore ?></p>
				<?php if ( $e['dates'] ) : ?>
					<p class="gh-pill"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 2v2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-2V2h-2v2H9V2H7zm-2 8h14v10H5V10zm2 2v2h2v-2H7zm4 0v2h2v-2h-2zm4 0v2h2v-2h-2zm-8 4v2h2v-2H7zm4 0v2h2v-2h-2z"/></svg><?php echo esc_html( $e['dates'] ); ?></p>
				<?php endif; ?>
				<?php if ( 'form' === $state ) : ?><p><a class="gh-btn gh-btn--gold" href="#gh-signup">Sign up to volunteer</a></p><?php endif; ?>
			</div>
			<?php if ( $festive ) : ?>
				<div class="gh-hero__art" aria-hidden="true">
					<div class="gh-gift gh-gift--big"><span class="gh-gift__lid"></span><span class="gh-gift__box"></span><span class="gh-gift__bow"></span></div>
					<div class="gh-gift gh-gift--small"><span class="gh-gift__lid"></span><span class="gh-gift__box"></span><span class="gh-gift__bow"></span></div>
					<div class="gh-gift gh-gift--tiny"><span class="gh-gift__lid"></span><span class="gh-gift__box"></span><span class="gh-gift__bow"></span></div>
				</div>
			<?php elseif ( $e['social'] ) : ?>
				<div class="gh-hero__photo"><img src="<?php echo esc_url( $e['social'] ); ?>" alt=""></div>
			<?php endif; ?>
		</div>
		<svg class="gh-hero__edge" viewBox="0 0 1440 60" preserveAspectRatio="none" aria-hidden="true"><path d="M0 60V30c120 20 240 30 360 18S600 0 720 6s240 40 360 42 240-18 360-24v36z"/></svg>
	</section>

	<section class="gh-facts gh-wrap" aria-label="Event details">
		<div class="gh-fact">
			<span class="gh-fact__icon">📅</span>
			<h2>When</h2>
			<p><strong><?php echo esc_html( $e['dates'] ); ?></strong><?php if ( count( $e['days'] ) > 1 ) : ?><br><?php echo count( $e['days'] ); ?> days. Help on one or as many as you like.<?php endif; ?></p>
		</div>
		<div class="gh-fact">
			<span class="gh-fact__icon">📍</span>
			<h2>Where</h2>
			<p><strong><?php echo esc_html( $e['venue'] ); ?></strong><?php if ( $e['area'] ) : ?><br><?php echo esc_html( $e['area'] ); ?><?php endif; ?></p>
		</div>
		<div class="gh-fact">
			<span class="gh-fact__icon"><?php echo $e['multi_role'] ? '🙋' : '⏰'; ?></span>
			<h2><?php echo $e['multi_role'] ? 'Roles' : ( count( $times ) > 1 ? 'Shifts' : 'Time' ); ?></h2>
			<ul class="gh-shiftlist">
				<?php if ( $e['multi_role'] ) : ?>
					<?php foreach ( $e['roles'] as $r ) : ?><li><span><?php echo esc_html( $r['name'] ); ?></span></li><?php endforeach; ?>
				<?php else : ?>
					<?php foreach ( array_slice( $times, 0, 5 ) as $t ) : ?><li><strong><?php echo esc_html( $t ); ?></strong></li><?php endforeach; ?>
					<?php if ( count( $times ) > 5 ) : ?><li>…and more</li><?php endif; ?>
				<?php endif; ?>
			</ul>
		</div>
	</section>

	<section class="gh-about gh-about--event" aria-labelledby="gh-about-title">
		<div class="gh-wrap gh-about__cols">
			<div>
				<h2 id="gh-about-title" class="gh-section-title">About the event</h2>
				<div class="gh-text"><?php echo GH_Config::paras( $e['description'] ); // phpcs:ignore ?></div>
			</div>
			<?php if ( '' !== trim( (string) $e['why'] ) || $e['multi_role'] ) : ?>
				<div class="gh-about__side">
					<?php if ( '' !== trim( (string) $e['why'] ) ) : ?>
						<h2 class="gh-section-title">Why volunteer?</h2>
						<div class="gh-text"><?php echo GH_Config::paras( $e['why'] ); // phpcs:ignore ?></div>
					<?php endif; ?>
					<?php if ( $e['multi_role'] ) : ?>
						<h3 class="gh-roles-title">The roles</h3>
						<dl class="gh-roles">
							<?php foreach ( $e['roles'] as $r ) : ?>
								<dt><?php echo esc_html( $r['name'] ); ?></dt>
								<dd><?php echo esc_html( $r['description'] ? $r['description'] : ' ' ); ?></dd>
							<?php endforeach; ?>
						</dl>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
	</section>

	<section class="gh-signup" id="gh-signup" aria-labelledby="gh-signup-title">
		<div class="gh-wrap">
			<div class="gh-card">
				<span class="gh-card__ribbon" aria-hidden="true"></span>

<?php if ( 'thanks' === $state ) : ?>
				<div class="gh-thanks" role="status">
					<div class="gh-thanks__icon" aria-hidden="true"><?php echo $festive ? '🎁' : '🙌'; ?></div>
					<h2 id="gh-signup-title" class="gh-script">Thank you!</h2>
					<p class="gh-thanks__big">You're on the team list!</p>
					<p>We've received your details and sent a confirmation to your email address. A member of the <?php echo esc_html( $club['name'] ); ?> will contact you to confirm your shifts.</p>
					<p class="gh-muted">No email in a few minutes? Please check your spam or junk folder.</p>
					<?php echo GH_Promo::share_buttons( $e['url'], $share, $e['social'], 'Know someone who would love to help? Invite them:' ); // phpcs:ignore ?>
					<p><a href="<?php echo esc_url( home_url( '/' ) ); ?>">See other Rotary events looking for volunteers</a></p>
				</div>

<?php elseif ( 'over' === $state || 'closed' === $state ) : ?>
				<div class="gh-thanks">
					<div class="gh-thanks__icon" aria-hidden="true">💙</div>
					<h2 id="gh-signup-title"><?php echo 'over' === $state ? 'This event has finished' : 'Volunteer sign-ups are closed'; ?></h2>
					<p><?php echo 'over' === $state ? 'Thank you to everyone who gave their time.' : 'Thank you for your interest! The club isn\'t taking new volunteers for this event at the moment.'; ?></p>
					<p><a class="gh-btn gh-btn--gold" href="<?php echo esc_url( home_url( '/' ) ); ?>">See other events looking for volunteers</a></p>
				</div>

<?php else : ?>
				<h2 id="gh-signup-title" class="gh-card__title">Join the team</h2>
				<p class="gh-card__lead">Tell us a little about yourself and when you can help. It only takes two minutes.</p>
				<?php include GH_DIR . 'templates/still-needed.php'; ?>

				<?php if ( $errors ) : ?>
					<div class="gh-alert" role="alert" tabindex="-1" id="gh-alert">
						<strong><?php echo isset( $errors['form'] ) ? esc_html( $errors['form'] ) : 'Please check the highlighted fields below.'; ?></strong>
					</div>
				<?php endif; ?>

				<form class="gh-form" method="post" action="<?php echo esc_url( $e['url'] ); ?>#gh-signup" novalidate data-minors="<?php echo esc_attr( $e['settings']['minors'] ); ?>">
					<input type="hidden" name="gh_submit" value="1">
					<input type="hidden" name="gh_ts" value="<?php echo (int) $ts; ?>">
					<input type="hidden" name="gh_sig" value="<?php echo esc_attr( wp_hash( 'gh-form-' . $ts ) ); ?>">
					<div class="gh-hp" aria-hidden="true"><label>Leave this empty <input type="text" name="gh_website" tabindex="-1" autocomplete="off"></label></div>

					<fieldset class="gh-step">
						<legend><span class="gh-step__num">1</span> About you</legend>
						<div class="gh-grid">
							<div class="gh-field">
								<label for="gh-first">First name <span class="gh-req">*</span></label>
								<input id="gh-first" name="first_name" type="text" autocomplete="given-name" maxlength="100" required value="<?php echo esc_attr( GH_Form::val( 'first_name' ) ); ?>"<?php echo GH_Form::invalid( 'first_name' ); ?>>
								<?php echo GH_Form::error( 'first_name' ); ?>
							</div>
							<div class="gh-field">
								<label for="gh-last">Last name <span class="gh-req">*</span></label>
								<input id="gh-last" name="last_name" type="text" autocomplete="family-name" maxlength="100" required value="<?php echo esc_attr( GH_Form::val( 'last_name' ) ); ?>"<?php echo GH_Form::invalid( 'last_name' ); ?>>
								<?php echo GH_Form::error( 'last_name' ); ?>
							</div>
							<div class="gh-field">
								<label for="gh-age">Age <span class="gh-req">*</span></label>
								<select id="gh-age" name="age_group" required<?php echo GH_Form::invalid( 'age_group' ); ?>>
									<option value="">Please choose…</option>
									<?php foreach ( GH_Config::ages() as $k => $label ) : ?>
										<option value="<?php echo esc_attr( $k ); ?>" <?php selected( GH_Form::val( 'age_group' ), $k ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
								<?php if ( 'adults' === $e['settings']['minors'] ) : ?><small class="gh-muted">Volunteers for this event must be 18 or over.</small><?php endif; ?>
								<?php echo GH_Form::error( 'age_group' ); ?>
							</div>
							<?php $gm = GH_Form::field_mode( $e, 'gender' ); if ( 'off' !== $gm ) : ?>
							<div class="gh-field">
								<label for="gh-gender">Gender <?php echo 'required' === $gm ? '<span class="gh-req">*</span>' : '<span class="gh-hint">Optional</span>'; ?></label>
								<select id="gh-gender" name="gender" <?php echo 'required' === $gm ? 'required' : ''; ?><?php echo GH_Form::invalid( 'gender' ); ?>>
									<option value="">Please choose…</option>
									<?php foreach ( GH_Config::genders() as $k => $label ) : ?>
										<option value="<?php echo esc_attr( $k ); ?>" <?php selected( GH_Form::val( 'gender' ), $k ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
								<?php echo GH_Form::error( 'gender' ); ?>
							</div>
							<?php endif; ?>
							<div class="gh-field">
								<label for="gh-email">Email address <span class="gh-req">*</span></label>
								<input id="gh-email" name="email" type="email" autocomplete="email" maxlength="190" required value="<?php echo esc_attr( GH_Form::val( 'email' ) ); ?>"<?php echo GH_Form::invalid( 'email' ); ?>>
								<?php echo GH_Form::error( 'email' ); ?>
							</div>
							<div class="gh-field">
								<label for="gh-phone">Phone number <span class="gh-req">*</span></label>
								<input id="gh-phone" name="phone" type="tel" autocomplete="tel" maxlength="40" placeholder="e.g. 082 123 4567" required value="<?php echo esc_attr( GH_Form::val( 'phone' ) ); ?>"<?php echo GH_Form::invalid( 'phone' ); ?>>
								<?php echo GH_Form::error( 'phone' ); ?>
							</div>
						</div>
					</fieldset>

					<fieldset class="gh-step">
						<legend><span class="gh-step__num">2</span> When can you help?</legend>
						<p class="gh-muted gh-step__intro"><?php echo count( $e['shifts'] ) > 1 ? 'Tick every ' . ( $e['multi_role'] ? 'role and time' : 'time' ) . ' that suits you. Times that overlap with one you\'ve ticked are greyed out.' : 'Tick to confirm you can help at this time.'; ?></p>
						<?php echo GH_Form::error( 'shifts' ); ?>
						<?php
						foreach ( GH_Events::by_role_day( $e ) as $rid => $days ) :
							$role = $e['roles'][ $rid ];
							if ( ! array_filter( array_merge( ...array_values( $days ) ), function ( $s ) { return ! $s['past']; } ) ) {
								continue;
							}
							?>
							<div class="gh-role" data-gh-role="<?php echo (int) $rid; ?>">
								<?php if ( $e['multi_role'] ) : ?>
									<div class="gh-role__head">
										<h3 class="gh-role__name"><?php echo esc_html( $role['name'] ); ?></h3>
										<?php if ( $role['description'] ) : ?><p class="gh-muted"><?php echo esc_html( $role['description'] ); ?></p><?php endif; ?>
									</div>
								<?php endif; ?>
								<div class="gh-days">
									<?php
									foreach ( $days as $day => $list ) :
										if ( ! array_filter( $list, function ( $s ) { return ! $s['past']; } ) ) {
											continue; // Days that are over aren't shown.
										}
										$dt = new DateTimeImmutable( $day );
										?>
										<div class="gh-day<?php echo count( $list ) > 1 ? ' gh-day--multi' : ''; ?>">
											<p class="gh-day__date"><small><?php echo esc_html( $dt->format( 'D' ) ); ?></small> <b><?php echo esc_html( $dt->format( 'j' ) ); ?></b> <small><?php echo esc_html( $dt->format( 'M' ) ); ?></small></p>
											<?php
											foreach ( $list as $s ) :
												$have = count( $sched[ $s['id'] ]['confirmed'] ) + count( $sched[ $s['id'] ]['available'] );
												$left = $s['needed'] - $have;
												?>
												<label class="gh-chip gh-chip--slot<?php echo $s['past'] ? ' is-past' : ''; ?>">
													<input type="checkbox" name="shifts[]" value="<?php echo (int) $s['id']; ?>" data-day="<?php echo esc_attr( $s['day'] ); ?>" data-start="<?php echo esc_attr( $s['start_time'] ); ?>" data-end="<?php echo esc_attr( $s['end_time'] ); ?>" <?php checked( in_array( $s['id'], (array) ( GH_Form::$old['shifts'] ?? array() ), true ) ); ?> <?php disabled( $s['past'] ); ?>>
													<span>
														<?php if ( '' !== $s['label'] ) : ?><b><?php echo esc_html( $s['label'] ); ?></b><?php endif; ?>
														<small class="gh-chip__time"><?php echo esc_html( $s['time'] ); ?></small>
														<small class="gh-chip__need"><?php echo $s['past'] ? 'Finished' : ( $left > 0 ? esc_html( $left . ' more needed' ) : 'Full · reserves welcome' ); ?></small>
													</span>
												</label>
											<?php endforeach; ?>
										</div>
									<?php endforeach; ?>
								</div>
							</div>
						<?php endforeach; ?>

						<?php $nm = GH_Form::field_mode( $e, 'notes' ); if ( 'off' !== $nm ) : ?>
							<div class="gh-field">
								<label for="gh-notes">Anything we should know? <?php echo 'required' === $nm ? '<span class="gh-req">*</span>' : '<span class="gh-hint">Optional</span>'; ?></label>
								<textarea id="gh-notes" name="notes" rows="3" maxlength="500" placeholder="For example: I'd like to volunteer with a friend"<?php echo GH_Form::invalid( 'notes' ); ?>><?php echo esc_textarea( GH_Form::val( 'notes' ) ); ?></textarea>
								<?php echo GH_Form::error( 'notes' ); ?>
							</div>
						<?php endif; ?>
					</fieldset>

					<?php $qs = GH_Form::question_list( $e ); $n = 3; if ( $qs ) : ?>
					<fieldset class="gh-step">
						<legend><span class="gh-step__num"><?php echo (int) $n++; ?></span> A few more details</legend>
						<div class="gh-grid">
						<?php foreach ( $qs as $q ) : $fid = 'gh-q-' . $q['key']; $ek = 'q_' . $q['key']; ?>
							<div class="gh-field">
								<label for="<?php echo esc_attr( $fid ); ?>"><?php echo esc_html( $q['label'] ); ?> <?php echo $q['required'] ? '<span class="gh-req">*</span>' : '<span class="gh-hint">Optional</span>'; ?></label>
								<?php if ( in_array( $q['type'], array( 'select', 'choice', 'yesno' ), true ) ) : $opts = 'yesno' === $q['type'] ? GH_Form::yesno() : $q['options']; ?>
									<select id="<?php echo esc_attr( $fid ); ?>" name="answers[<?php echo esc_attr( $q['key'] ); ?>]" <?php echo $q['required'] ? 'required' : ''; ?><?php echo GH_Form::invalid( $ek ); ?>>
										<option value="">Please choose…</option>
										<?php foreach ( $opts as $k => $label ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( GH_Form::answer( $q['key'] ), (string) $k ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?>
									</select>
								<?php else : ?>
									<input id="<?php echo esc_attr( $fid ); ?>" type="text" name="answers[<?php echo esc_attr( $q['key'] ); ?>]" maxlength="300" <?php echo $q['required'] ? 'required' : ''; ?> value="<?php echo esc_attr( GH_Form::answer( $q['key'] ) ); ?>"<?php echo GH_Form::invalid( $ek ); ?>>
								<?php endif; ?>
								<?php if ( $q['help'] ) : ?><small class="gh-muted"><?php echo esc_html( $q['help'] ); ?></small><?php endif; ?>
								<?php echo GH_Form::error( $ek ); ?>
							</div>
						<?php endforeach; ?>
						</div>
					</fieldset>
					<?php endif; ?>

					<fieldset class="gh-step" id="gh-pref">
						<legend><span class="gh-step__num"><?php echo (int) $n++; ?></span> Future events</legend>
						<p class="gh-group__label">Would you like to hear about future events in your area that need volunteers? <span class="gh-req">*</span></p>
						<div class="gh-radios"<?php echo GH_Form::invalid( 'pref' ); ?>>
							<?php foreach ( GH_Config::contact_prefs( $club['name'] ) as $k => $label ) : ?>
								<label class="gh-radio"><input type="radio" name="pref" value="<?php echo esc_attr( $k ); ?>" required <?php checked( GH_Form::val( 'pref' ), $k ); ?>> <span><?php echo esc_html( $label ); ?></span></label>
							<?php endforeach; ?>
						</div>
						<?php echo GH_Form::error( 'pref' ); ?>
						<p class="gh-muted">You can change your mind at any time: every email has a link to stop them.</p>
					</fieldset>

					<fieldset class="gh-step">
						<legend><span class="gh-step__num"><?php echo (int) $n++; ?></span> Please confirm</legend>
						<label class="gh-check">
							<input type="checkbox" name="volunteer_ack" value="1" required <?php checked( GH_Form::has( 'volunteer_ack' ) ); ?><?php echo GH_Form::invalid( 'volunteer_ack' ); ?>>
							<span>I am offering my time freely as a volunteer, and I understand that I will not be paid. <span class="gh-req">*</span></span>
						</label>
						<?php echo GH_Form::error( 'volunteer_ack' ); ?>
						<label class="gh-check">
							<input type="checkbox" name="privacy_ack" value="1" required <?php checked( GH_Form::has( 'privacy_ack' ) ); ?><?php echo GH_Form::invalid( 'privacy_ack' ); ?>>
							<span>I agree that the <?php echo esc_html( $club['name'] ); ?> may keep my details and use them to organise volunteers for this event, as described under "Your privacy matters" below. <span class="gh-req">*</span></span>
						</label>
						<?php echo GH_Form::error( 'privacy_ack' ); ?>
						<div class="gh-guardian" data-gh-guardian <?php echo 'under18' === GH_Form::val( 'age_group' ) ? '' : 'hidden'; ?>>
							<label class="gh-check">
								<input type="checkbox" name="guardian_ack" value="1" <?php checked( GH_Form::has( 'guardian_ack' ) ); ?><?php echo GH_Form::invalid( 'guardian_ack' ); ?>>
								<span>I am under 18, and my parent or guardian knows about and agrees to my volunteering. <span class="gh-req">*</span></span>
							</label>
							<?php echo GH_Form::error( 'guardian_ack' ); ?>
						</div>
					</fieldset>

					<button type="submit" class="gh-btn gh-btn--gold gh-btn--block">Count me in!</button>
					<p class="gh-muted gh-center"><span class="gh-req">*</span> Required</p>
				</form>
<?php endif; ?>

				<aside class="gh-privacy" aria-labelledby="gh-privacy-title">
					<h3 id="gh-privacy-title">🔒 Your privacy matters</h3>
					<p>We collect your details only to organise volunteers for this event. The <?php echo esc_html( $club['name'] ); ?> is responsible for them. They are stored securely, seen only by the club's volunteer coordinators and the Rotary District 9370 Gift Helper administrators, and are never sold or shared with anyone else, in line with the Protection of Personal Information Act (POPIA). After the event the club records whether you helped, so that we can thank you and count your volunteer badges. We'll only tell you about other events if you chose that above. To see, change or delete your details at any time, reply to any email from us or write to <a href="mailto:<?php echo esc_attr( GH_Config::get( 'admin_email' ) ); ?>"><?php echo esc_html( GH_Config::get( 'admin_email' ) ); ?></a>.</p>
				</aside>
			</div>
		</div>
	</section>

<?php if ( 'form' === $state ) : ?>
	<section class="gh-spread" aria-labelledby="gh-spread-title">
		<div class="gh-wrap gh-spread__inner<?php echo $e['social'] ? '' : ' gh-spread__inner--text'; ?>">
			<?php if ( $e['social'] ) : ?>
				<a class="gh-spread__poster" href="<?php echo esc_url( $e['poster'] ); ?>" target="_blank" rel="noopener"><img src="<?php echo esc_url( $e['social'] ); ?>" alt="<?php echo esc_attr( 'Volunteers needed: ' . $e['title'] ); ?>" loading="lazy"></a>
			<?php endif; ?>
			<div>
				<h2 id="gh-spread-title" class="gh-section-title">Help us spread the word</h2>
				<p class="gh-section-lead">The more volunteers we have, the more we can do. Share this page with friends, family, your school, church or neighbourhood group.</p>
				<?php echo GH_Promo::share_buttons( $e['url'], $share, $e['social'] ); // phpcs:ignore ?>
			</div>
		</div>
	</section>
<?php endif; ?>
<?php include GH_DIR . 'templates/parts/foot.php'; ?>
