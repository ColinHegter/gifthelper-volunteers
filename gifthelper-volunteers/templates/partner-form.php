<?php
/**
 * Form for a company to register interest in the thank-you partner programme (/become-a-partner).
 */

defined( 'ABSPATH' ) || exit;
$gh_p         = array();
$gh_err       = array( 'GH_Partners', 'error' );
$gh_v         = array( 'GH_Partners', 'val' );
$gh_ts        = time();
$gh_stage     = 'offer' === GH_Partners::val( 'stage' ) ? 'offer' : 'interest';
$gh_doc_title = 'Register your interest – Rotary District 9370';
$gh_meta      = '<meta name="robots" content="noindex">';
$gh_logo      = GH_URL . 'assets/district-logo.png';
$gh_logo_alt  = 'Rotary District 9370';
include GH_DIR . 'templates/parts/head.php';
// phpcs:disable WordPress.Security.EscapeOutput -- GH_Partners::error() returns escaped HTML.
?>
	<section class="gh-coord__band">
		<div class="gh-wrap">
			<h1>Help us grow volunteering</h1>
			<p>Register your company's interest in this new initiative</p>
		</div>
	</section>

	<section class="gh-signup">
		<div class="gh-wrap">
			<div class="gh-card">
<?php if ( GH_Partners::$done ) : ?>
				<div class="gh-thanks" role="status">
					<div class="gh-thanks__icon" aria-hidden="true">🤝</div>
					<h2>Thank you for your interest!</h2>
					<p>We'll be in touch to talk about how your company could help. We've emailed you a copy of what you sent.</p>
					<p><a class="gh-btn gh-btn--gold" href="<?php echo esc_url( GH_Partners::url() ); ?>">Back to the partners page</a></p>
				</div>
<?php else : ?>
				<p class="gh-card__lead">This doesn't commit you to anything. It starts a conversation. Fields marked <span class="gh-req">*</span> are required.</p>
				<?php if ( GH_Partners::$errors ) : ?>
					<div class="gh-alert" role="alert" tabindex="-1" id="gh-alert"><strong><?php echo esc_html( GH_Partners::$errors['form'] ?? 'Please check the highlighted fields below.' ); ?></strong></div>
				<?php endif; ?>
				<form class="gh-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url( GH_Partners::url( true ) ); ?>" novalidate>
					<input type="hidden" name="gh_partner" value="1">
					<input type="hidden" name="gh_ts" value="<?php echo (int) $gh_ts; ?>">
					<input type="hidden" name="gh_sig" value="<?php echo esc_attr( wp_hash( 'gh-partner-' . $gh_ts ) ); ?>">
					<div class="gh-hp" aria-hidden="true"><label>Leave this empty <input type="text" name="gh_website" tabindex="-1" autocomplete="off"></label></div>
					<?php echo GH_Request::keep_field( 'plogo', (int) ( GH_Partners::$old['logo_id'] ?? 0 ) ); ?>

					<fieldset class="gh-step">
						<legend><span class="gh-step__num">1</span> Your company</legend>
						<div class="gh-grid">
							<div class="gh-field"><label for="p-co">Company name <span class="gh-req">*</span></label><input id="p-co" name="company" type="text" maxlength="150" autocomplete="organization" value="<?php echo esc_attr( $gh_v( 'company' ) ); ?>"><?php echo $gh_err( 'company' ); ?></div>
							<div class="gh-field"><label for="p-web">Website <span class="gh-hint">Optional</span></label><input id="p-web" name="website" type="text" maxlength="200" placeholder="www.example.co.za" value="<?php echo esc_attr( $gh_v( 'website' ) ); ?>"><?php echo $gh_err( 'website' ); ?></div>
							<div class="gh-field"><label for="p-nm">Your name <span class="gh-req">*</span></label><input id="p-nm" name="contact_name" type="text" maxlength="100" autocomplete="name" value="<?php echo esc_attr( $gh_v( 'contact_name' ) ); ?>"><?php echo $gh_err( 'contact_name' ); ?></div>
							<div class="gh-field"><label for="p-ps">Your position <span class="gh-hint">Optional</span></label><input id="p-ps" name="position" type="text" maxlength="100" value="<?php echo esc_attr( $gh_v( 'position' ) ); ?>"></div>
							<div class="gh-field"><label for="p-em">Email <span class="gh-req">*</span></label><input id="p-em" name="contact_email" type="email" maxlength="190" autocomplete="email" value="<?php echo esc_attr( $gh_v( 'contact_email' ) ); ?>"><?php echo $gh_err( 'contact_email' ); ?></div>
							<div class="gh-field"><label for="p-ph">Phone <span class="gh-hint">Optional</span></label><input id="p-ph" name="contact_phone" type="tel" maxlength="40" autocomplete="tel" value="<?php echo esc_attr( $gh_v( 'contact_phone' ) ); ?>"><?php echo $gh_err( 'contact_phone' ); ?></div>
							<div class="gh-field"><label for="p-lg">Company logo <span class="gh-hint">Optional</span></label><?php if ( ! empty( GH_Partners::$old['logo_id'] ) ) : ?><p class="gh-muted">✓ Logo received. Choose a file only to replace it.</p><?php endif; ?><input id="p-lg" name="logo_file" type="file" accept="image/png,image/jpeg,image/webp"><small class="gh-muted">PNG, JPG or WebP, under 5 MB.</small><?php echo $gh_err( 'logo' ); ?></div>
						</div>
					</fieldset>

					<fieldset class="gh-step">
						<legend><span class="gh-step__num">2</span> How you'd like to help</legend>
						<label class="gh-radio"><input type="radio" name="stage" value="interest" <?php checked( $gh_stage, 'interest' ); ?>> <span>We like the idea and would like to hear more</span></label>
						<label class="gh-radio"><input type="radio" name="stage" value="offer" <?php checked( $gh_stage, 'offer' ); ?>> <span>We already have an offer for volunteers in mind</span></label>
						<div class="gh-field" style="margin-top:14px"><label for="p-msg">What interests you about this? <span class="gh-hint">Optional</span></label><textarea id="p-msg" name="message" rows="4" maxlength="2000"><?php echo esc_textarea( $gh_v( 'message' ) ); ?></textarea></div>
					</fieldset>

					<fieldset class="gh-step" id="gh-offer">
						<legend><span class="gh-step__num">3</span> Your offer</legend>
						<p class="gh-muted gh-step__intro">Fill in what you know. We'll settle the details with you before anything is published.</p>
						<?php include GH_DIR . 'templates/parts/partner-fields.php'; ?>
					</fieldset>

					<label class="gh-check"><input type="checkbox" name="authorised" value="1" <?php checked( ! empty( GH_Partners::$old['authorised'] ) ); ?>> <span>The Rotary District 9370 Gift Helper team may contact me about this. My details will be used only for that. <span class="gh-req">*</span></span></label>
					<?php echo $gh_err( 'authorised' ); ?>
					<button type="submit" class="gh-btn gh-btn--gold gh-btn--block">Register our interest</button>
				</form>
				<script>
				( function () {
					var box = document.getElementById( 'gh-offer' ), radios = document.querySelectorAll( 'input[name="stage"]' );
					function show() { box.hidden = 'offer' !== document.querySelector( 'input[name="stage"]:checked' ).value; }
					radios.forEach( function ( r ) { r.addEventListener( 'change', show ); } );
					show();
					var a = document.getElementById( 'gh-alert' );
					if ( a ) { a.focus(); }
				}() );
				</script>
<?php endif; ?>
			</div>
		</div>
	</section>
<?php include GH_DIR . 'templates/parts/foot.php'; ?>
