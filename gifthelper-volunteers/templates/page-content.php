<?php
/**
 * Sign-up page markup.
 *
 * @var string $state  'form' | 'thanks' | 'closed'
 * @var array  $errors Field errors.
 * @var string $venue  Venue name.
 * @var string $layout 'full' (whole page) or 'form' (form card only).
 */

defined( 'ABSPATH' ) || exit;
$full = ( 'form' !== $layout );
$ts   = time();
?>
<div class="gh-page<?php echo $full ? ' gh-page--full' : ' gh-page--embed'; ?>">

<?php if ( $full ) : ?>
	<header class="gh-topbar">
		<div class="gh-wrap gh-topbar__inner">
			<img class="gh-topbar__logo" src="<?php echo esc_url( GH_URL . 'assets/logo-blue-gold.png' ); ?>" alt="Rotary Club of Kloof" width="770" height="310">
			<a class="gh-topbar__cta" href="#gh-signup">Volunteer now</a>
		</div>
	</header>

	<section class="gh-hero" aria-labelledby="gh-hero-title">
		<div class="gh-lights" aria-hidden="true"><?php echo str_repeat( '<i></i>', 24 ); ?></div>
		<div class="gh-snow" aria-hidden="true"></div>
		<div class="gh-wrap gh-hero__inner">
			<div class="gh-hero__text">
				<p class="gh-eyebrow">Christmas Gift Wrapping · <?php echo esc_html( $venue ); ?></p>
				<h1 id="gh-hero-title" class="gh-script">Volunteers Needed!</h1>
				<p class="gh-hero__lead">Help us spread Christmas cheer! The Rotary Club of Kloof is running a festive gift-wrapping station at <strong><?php echo esc_html( $venue ); ?></strong>, and we'd love you to join our team of elves.</p>
				<p class="gh-pill"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 2v2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-2V2h-2v2H9V2H7zm-2 8h14v10H5V10zm2 2v2h2v-2H7zm4 0v2h2v-2h-2zm4 0v2h2v-2h-2zm-8 4v2h2v-2H7zm4 0v2h2v-2h-2z"/></svg>16 – 24 December 2026</p>
				<p><a class="gh-btn gh-btn--gold" href="#gh-signup">Sign up to volunteer</a></p>
			</div>
			<div class="gh-hero__art" aria-hidden="true">
				<div class="gh-gift gh-gift--big"><span class="gh-gift__lid"></span><span class="gh-gift__box"></span><span class="gh-gift__bow"></span></div>
				<div class="gh-gift gh-gift--small"><span class="gh-gift__lid"></span><span class="gh-gift__box"></span><span class="gh-gift__bow"></span></div>
				<div class="gh-gift gh-gift--tiny"><span class="gh-gift__lid"></span><span class="gh-gift__box"></span><span class="gh-gift__bow"></span></div>
			</div>
		</div>
		<svg class="gh-hero__edge" viewBox="0 0 1440 60" preserveAspectRatio="none" aria-hidden="true"><path d="M0 60V30c120 20 240 30 360 18S600 0 720 6s240 40 360 42 240-18 360-24v36z"/></svg>
	</section>

	<section class="gh-facts gh-wrap" aria-label="Project details">
		<div class="gh-fact">
			<span class="gh-fact__icon">📅</span>
			<h2>When</h2>
			<p><strong>16 – 24 December 2026</strong><br>Every day in the busy run-up to Christmas</p>
		</div>
		<div class="gh-fact">
			<img class="gh-fact__logo" src="<?php echo esc_url( GH_URL . 'assets/hillcrest-corner-logo.png' ); ?>" alt="Hillcrest Corner" width="600" height="590">
			<h2>Where</h2>
			<p><strong><?php echo esc_html( $venue ); ?></strong><br>Hillcrest, KwaZulu-Natal</p>
		</div>
		<div class="gh-fact">
			<span class="gh-fact__icon">⏰</span>
			<h2>Shifts</h2>
			<ul class="gh-shiftlist">
				<?php foreach ( GH_Config::shifts() as $s ) : ?>
					<li><span><?php echo esc_html( $s['label'] ); ?></span> <strong><?php echo esc_html( $s['time'] ); ?></strong></li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>

	<section class="gh-about" aria-labelledby="gh-about-title">
		<div class="gh-wrap">
			<h2 id="gh-about-title" class="gh-section-title">Wrapping gifts, unwrapping hope</h2>
			<p class="gh-section-lead">Shoppers bring their gifts to our wrapping station and, in return, make a donation of their choice. Every rand raised goes to Rotary Club of Kloof projects that help people in need in our local community.</p>
			<div class="gh-about__grid">
				<div class="gh-about__card">
					<h3>Freely given</h3>
					<p>Everyone at the wrapping station is a volunteer. No Rotary member or volunteer is paid for helping. We all give our time freely, for the good of our community.</p>
				</div>
				<div class="gh-about__card gh-about__card--gold">
					<h3>100% to our community</h3>
					<p>100% of the funds Rotary raises go to projects that support people in need in our local community.</p>
				</div>
				<div class="gh-about__card">
					<h3>No experience needed</h3>
					<p>If you can fold paper and share a smile, you can help. We'll show you how. Join for one shift or as many as you like.</p>
				</div>
			</div>
		</div>
	</section>
<?php endif; ?>

	<section class="gh-signup" id="gh-signup" aria-labelledby="gh-signup-title">
		<div class="gh-wrap">
			<div class="gh-card">
				<span class="gh-card__ribbon" aria-hidden="true"></span>

<?php if ( 'thanks' === $state ) : ?>
				<div class="gh-thanks" role="status">
					<div class="gh-thanks__icon" aria-hidden="true">🎁</div>
					<h2 id="gh-signup-title" class="gh-script">Thank you!</h2>
					<p class="gh-thanks__big">You're on our nice list!</p>
					<p>We've received your details and sent a confirmation to your email address. A member of the Rotary Club of Kloof will contact you to confirm your dates and shifts.</p>
					<p class="gh-muted">No email in a few minutes? Please check your spam or junk folder.</p>
					<?php echo GH_Promo::share_buttons( 'Know someone in the Upper Highway who would love to help? Invite them:' ); // phpcs:ignore ?>
				</div>

<?php elseif ( 'closed' === $state ) : ?>
				<div class="gh-thanks">
					<div class="gh-thanks__icon" aria-hidden="true">🎄</div>
					<h2 id="gh-signup-title">Volunteer sign-ups are closed</h2>
					<p>Thank you for your interest! We're not taking new volunteers at the moment. Please visit us at the gift-wrapping station at <?php echo esc_html( $venue ); ?> and say hello.</p>
				</div>

<?php else : ?>
				<h2 id="gh-signup-title" class="gh-card__title">Join the gift-wrapping team</h2>
				<p class="gh-card__lead">Tell us a little about yourself and when you can help. It only takes two minutes.</p>
				<?php include GH_DIR . 'templates/still-needed.php'; ?>

				<?php if ( $errors ) : ?>
					<div class="gh-alert" role="alert" tabindex="-1" id="gh-alert">
						<strong><?php echo isset( $errors['form'] ) ? esc_html( $errors['form'] ) : 'Please check the highlighted fields below.'; ?></strong>
					</div>
				<?php endif; ?>

				<form class="gh-form" method="post" action="#gh-signup" novalidate>
					<input type="hidden" name="gh_submit" value="1">
					<input type="hidden" name="gh_ts" value="<?php echo (int) $ts; ?>">
					<input type="hidden" name="gh_sig" value="<?php echo esc_attr( wp_hash( 'gh-form-' . $ts ) ); ?>">
					<div class="gh-hp" aria-hidden="true">
						<label>Leave this empty <input type="text" name="gh_website" tabindex="-1" autocomplete="off"></label>
					</div>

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
								<?php echo GH_Form::error( 'age_group' ); ?>
							</div>
							<div class="gh-field">
								<label for="gh-gender">Gender <span class="gh-req">*</span></label>
								<select id="gh-gender" name="gender" required<?php echo GH_Form::invalid( 'gender' ); ?>>
									<option value="">Please choose…</option>
									<?php foreach ( GH_Config::genders() as $k => $label ) : ?>
										<option value="<?php echo esc_attr( $k ); ?>" <?php selected( GH_Form::val( 'gender' ), $k ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
								<?php echo GH_Form::error( 'gender' ); ?>
							</div>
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

						<div class="gh-group" role="group" aria-labelledby="gh-dates-label">
							<div class="gh-group__head">
								<p id="gh-dates-label" class="gh-group__label">Dates you're available <span class="gh-req">*</span> <span class="gh-hint">Choose as many as you like</span></p>
								<button type="button" class="gh-linkbtn" data-gh-toggle="dates">Select all dates</button>
							</div>
							<div class="gh-chips gh-chips--dates" data-gh-group="dates">
								<?php foreach ( GH_Config::dates() as $d ) : $dt = new DateTimeImmutable( $d ); ?>
									<label class="gh-chip gh-chip--date">
										<input type="checkbox" name="dates[]" value="<?php echo esc_attr( $d ); ?>" <?php checked( GH_Form::has( 'dates', $d ) ); ?> <?php disabled( GH_Config::is_past( $d ) ); ?>>
										<span><small><?php echo esc_html( $dt->format( 'D' ) ); ?></small><b><?php echo esc_html( $dt->format( 'j' ) ); ?></b><small>Dec</small></span>
									</label>
								<?php endforeach; ?>
							</div>
							<?php echo GH_Form::error( 'dates' ); ?>
						</div>

						<div class="gh-group" role="group" aria-labelledby="gh-shifts-label">
							<p id="gh-shifts-label" class="gh-group__label">Shifts that suit you <span class="gh-req">*</span> <span class="gh-hint">Choose as many as you like</span></p>
							<div class="gh-chips gh-chips--shifts" data-gh-group="shifts">
								<?php foreach ( GH_Config::shifts() as $k => $s ) : ?>
									<label class="gh-chip gh-chip--shift">
										<input type="checkbox" name="shifts[]" value="<?php echo esc_attr( $k ); ?>" <?php checked( GH_Form::has( 'shifts', $k ) ); ?>>
										<span><b><?php echo esc_html( $s['label'] ); ?></b><small><?php echo esc_html( $s['time'] ); ?></small></span>
									</label>
								<?php endforeach; ?>
							</div>
							<?php echo GH_Form::error( 'shifts' ); ?>
						</div>

						<div class="gh-field">
							<label for="gh-notes">Anything we should know? <span class="gh-hint">Optional</span></label>
							<textarea id="gh-notes" name="notes" rows="3" maxlength="500" placeholder="For example: mornings only on the 16th, or I'd like to volunteer with a friend"><?php echo esc_textarea( GH_Form::val( 'notes' ) ); ?></textarea>
						</div>
					</fieldset>

					<fieldset class="gh-step">
						<legend><span class="gh-step__num">3</span> Please confirm</legend>

						<label class="gh-check">
							<input type="checkbox" name="volunteer_ack" value="1" required <?php checked( GH_Form::has( 'volunteer_ack' ) ); ?><?php echo GH_Form::invalid( 'volunteer_ack' ); ?>>
							<span>I am offering my time freely as a volunteer. I understand that I will not be paid, that this is a community service offered for donations, and that 100% of the funds raised go to Rotary Club of Kloof community projects. <span class="gh-req">*</span></span>
						</label>
						<?php echo GH_Form::error( 'volunteer_ack' ); ?>

						<label class="gh-check">
							<input type="checkbox" name="privacy_ack" value="1" required <?php checked( GH_Form::has( 'privacy_ack' ) ); ?><?php echo GH_Form::invalid( 'privacy_ack' ); ?>>
							<span>I agree that the Rotary Club of Kloof may keep my details and use them only to contact me about this gift-wrapping project. I understand my details will not be shared with anyone else. <span class="gh-req">*</span></span>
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
					<p>We collect your details only to organise volunteers for this gift-wrapping project. They are stored securely, seen only by the Rotary Club of Kloof volunteer coordinators, and will never be shared, sold or used for anything else, in line with the Protection of Personal Information Act (POPIA). You can ask us to update or delete your details at any time by replying to your confirmation email.</p>
				</aside>
			</div>
		</div>
	</section>

<?php if ( $full && ! GH_Promo::is_over() && GH_Config::get( 'form_open' ) ) : ?>
	<section class="gh-spread" aria-labelledby="gh-spread-title">
		<div class="gh-wrap gh-spread__inner">
			<a class="gh-spread__poster" href="<?php echo esc_url( GH_URL . GH_Promo::POSTER ); ?>" target="_blank" rel="noopener"><img src="<?php echo esc_url( GH_URL . GH_Promo::POSTER_OG ); ?>" alt="Poster: Volunteers needed for Christmas gift wrapping at Hillcrest Corner, 16 to 24 December 2026" width="1000" height="1095" loading="lazy"></a>
			<div>
				<h2 id="gh-spread-title" class="gh-section-title">Help us spread the word</h2>
				<p class="gh-section-lead">The more Upper Highway elves we have, the more gifts we can wrap and the more we raise for our community. Share this page with friends, family, your school, church or neighbourhood group.</p>
				<?php echo GH_Promo::share_buttons(); // phpcs:ignore ?>
				<p class="gh-muted"><a href="<?php echo esc_url( GH_URL . GH_Promo::POSTER ); ?>" download="gifthelper-volunteers-poster.jpg">Download the poster</a> to print or post on social media.</p>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php if ( $full ) : ?>
	<footer class="gh-footer">
		<div class="gh-wrap gh-footer__inner">
			<img src="<?php echo esc_url( GH_URL . 'assets/logo-white-gold.png' ); ?>" alt="Rotary Club of Kloof" width="770" height="310" class="gh-footer__logo">
			<div>
				<p class="gh-script gh-footer__tag">Together we can make Christmas brighter!</p>
				<p class="gh-footer__small">&copy; 2026 Rotary Club of Kloof · Service Above Self · <a href="<?php echo esc_url( GH_Coordinators::url() ); ?>">Coordinator login</a></p>
			</div>
		</div>
	</footer>
<?php endif; ?>
</div>
