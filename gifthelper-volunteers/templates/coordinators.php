<?php
/**
 * Coordinator area: login box, then the volunteer list and Excel download.
 */

defined( 'ABSPATH' ) || exit;
$gh_user    = wp_get_current_user();
$gh_allowed = $gh_user->exists() && current_user_can( GH_Config::CAP );
$gh_signup  = (int) GH_Config::get( 'page_id' ) ? get_permalink( (int) GH_Config::get( 'page_id' ) ) : home_url( '/' );
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex, nofollow">
	<title>Coordinator area – Rotary Club of Kloof Gift Wrapping</title>
	<?php wp_head(); ?>
</head>
<body class="gh-standalone">
<div class="gh-page gh-page--full gh-coord">
	<header class="gh-topbar">
		<div class="gh-wrap gh-topbar__inner">
			<img class="gh-topbar__logo" src="<?php echo esc_url( GH_URL . 'assets/logo-blue-gold.png' ); ?>" alt="Rotary Club of Kloof" width="770" height="310">
			<?php if ( $gh_user->exists() ) : ?>
				<a class="gh-topbar__cta" href="<?php echo esc_url( wp_logout_url( GH_Coordinators::url() ) ); ?>">Log out</a>
			<?php else : ?>
				<a class="gh-topbar__cta" href="<?php echo esc_url( $gh_signup ); ?>">Back to sign-up page</a>
			<?php endif; ?>
		</div>
	</header>

	<section class="gh-coord__band">
		<div class="gh-snow" aria-hidden="true"></div>
		<div class="gh-wrap">
			<h1 class="gh-script">Coordinator area</h1>
			<p>Christmas Gift Wrapping volunteers · 16 – 24 December 2026</p>
		</div>
	</section>

	<section class="gh-signup">
		<div class="gh-wrap">

<?php if ( ! $gh_user->exists() ) : ?>
			<div class="gh-card gh-card--narrow">
				<span class="gh-card__ribbon" aria-hidden="true"></span>
				<h2 class="gh-card__title">Log in</h2>
				<p class="gh-card__lead">For Rotary Club of Kloof volunteer coordinators only.</p>
				<?php if ( GH_Coordinators::$error ) : ?>
					<div class="gh-alert" role="alert"><strong><?php echo esc_html( GH_Coordinators::$error ); ?></strong></div>
				<?php endif; ?>
				<form method="post" action="<?php echo esc_url( GH_Coordinators::url() ); ?>" class="gh-form">
					<input type="hidden" name="gh_login" value="1">
					<?php wp_nonce_field( 'gh_coord_login', '_ghnonce' ); ?>
					<div class="gh-field">
						<label for="gh-log">Email address or username</label>
						<input id="gh-log" type="text" name="log" autocomplete="username" required value="<?php echo esc_attr( isset( $_POST['log'] ) ? sanitize_user( wp_unslash( $_POST['log'] ) ) : '' ); // phpcs:ignore ?>">
					</div>
					<div class="gh-field" style="margin-top:16px">
						<label for="gh-pwd">Password</label>
						<input id="gh-pwd" type="password" name="pwd" autocomplete="current-password" required>
					</div>
					<label class="gh-remember"><input type="checkbox" name="rememberme" value="1"> Keep me logged in on this device</label>
					<button type="submit" class="gh-btn gh-btn--gold gh-btn--block">Log in</button>
				</form>
				<p class="gh-center gh-muted" style="margin-top:16px"><a href="<?php echo esc_url( wp_lostpassword_url( GH_Coordinators::url() ) ); ?>">Forgotten your password?</a></p>
			</div>

<?php elseif ( ! $gh_allowed ) : ?>
			<div class="gh-card gh-card--narrow gh-center">
				<h2 class="gh-card__title" style="padding:0">No access</h2>
				<p>You're logged in as <?php echo esc_html( $gh_user->display_name ); ?>, but this account isn't set up as a volunteer coordinator. Please ask the website administrator to give you the <strong>Volunteer Coordinator</strong> role.</p>
				<p><a class="gh-btn gh-btn--gold" href="<?php echo esc_url( wp_logout_url( GH_Coordinators::url() ) ); ?>">Log out</a></p>
			</div>

<?php else :
	$gh_view   = GH_Coordinators::view();
	$gh_counts = GH_Data::counts();
	// phpcs:disable WordPress.Security.NonceVerification
	$gh_msg  = isset( $_GET['gh_msg'] ) ? sanitize_key( $_GET['gh_msg'] ) : '';
	$gh_mid  = isset( $_GET['gh_id'] ) ? GH_Data::get( absint( $_GET['gh_id'] ) ) : null;
	$gh_n    = isset( $_GET['gh_n'] ) ? absint( $_GET['gh_n'] ) : 0;
	$gh_f    = isset( $_GET['gh_f'] ) ? absint( $_GET['gh_f'] ) : 0;
	$gh_left = isset( $_GET['gh_left'] ) ? absint( $_GET['gh_left'] ) : 0;
	// phpcs:enable
	$gh_name = $gh_mid ? $gh_mid['first_name'] . ' ' . $gh_mid['last_name'] : 'the volunteer';
	$gh_messages = array(
		'saved'       => array( 'ok', 'Changes saved for ' . $gh_name . '.' ),
		'deactivated' => array( 'ok', $gh_name . ' has been deactivated. They no longer appear in the schedule or counts. Use "Show: Inactive" to find them again.' ),
		'reactivated' => array( 'ok', $gh_name . ' is active again.' ),
		'sent'        => array( 'ok', 'Confirmation email sent to ' . $gh_name . '.' ),
		'sendfail'    => array( 'err', 'The confirmation email to ' . $gh_name . ' could not be sent. Please check the WP Mail SMTP settings and try again.' ),
		'notready'    => array( 'err', $gh_name . ' can\'t be sent a confirmation yet: they must be active, marked Confirmed and have at least one shift ticked (use Edit).' ),
		'nocontact'   => array( 'err', 'Please add the coordinator\'s name and phone number or email under "Email settings" first. They appear in every confirmation email.' ),
		'contact'     => array( 'ok', 'Contact details saved.' ),
		'target'      => array( 'ok', 'Saved. The "still needed" list and messages now use ' . GH_Promo::target() . ' volunteers per shift.' ),
		'publink'     => array( 'ok', 'Saved. The shared roster link now shows ' . ( GH_Public_Roster::confirmed_only() ? 'confirmed volunteers only.' : 'confirmed and available volunteers.' ) ),
		'publinknew'  => array( 'ok', 'New roster link made. The old link no longer works, so share the new one.' ),
		'expired'     => array( 'err', 'Your session timed out, so nothing was changed. Please try again.' ),
		'sent_all'    => array(
			$gh_f ? 'err' : 'ok',
			'Sent ' . $gh_n . ' confirmation email' . ( 1 === $gh_n ? '' : 's' ) . '.'
			. ( $gh_f ? ' ' . $gh_f . ' could not be sent – check the WP Mail SMTP settings.' : '' )
			. ( $gh_left ? ' ' . $gh_left . ' still to send: click "Send confirmation emails" again.' : '' ),
		),
	);
	$gh_tabs = array(
		'list'     => 'Volunteers',
		'schedule' => 'Schedule',
		'promote'  => 'Promote',
		'settings' => 'Email settings',
	);
	?>
			<div class="gh-card gh-card--wide">
				<span class="gh-card__ribbon" aria-hidden="true"></span>
				<p class="gh-muted" style="margin:0">Hello <?php echo esc_html( $gh_user->first_name ? $gh_user->first_name : $gh_user->display_name ); ?></p>
				<h2 class="gh-card__title"><?php echo (int) $gh_counts['active']; ?> volunteer<?php echo 1 === $gh_counts['active'] ? '' : 's'; ?> signed up</h2>

				<ul class="gh-stats">
					<li><b><?php echo (int) $gh_counts['confirmed']; ?></b> confirmed</li>
					<li class="<?php echo $gh_counts['to_send'] ? 'is-warn' : ''; ?>"><b><?php echo (int) $gh_counts['to_send']; ?></b> waiting for a confirmation email</li>
					<?php if ( $gh_counts['review'] ) : ?><li class="is-warn"><b><?php echo (int) $gh_counts['review']; ?></b> marked "needs review"</li><?php endif; ?>
					<li><b><?php echo (int) $gh_counts['inactive']; ?></b> inactive</li>
				</ul>

				<nav class="gh-tabs" aria-label="Coordinator sections">
					<?php foreach ( $gh_tabs as $k => $label ) : ?>
						<a href="<?php echo esc_url( 'list' === $k ? GH_Coordinators::url() : GH_Coordinators::url( array( 'view' => $k ) ) ); ?>" class="<?php echo ( $gh_view === $k || ( 'edit' === $gh_view && 'list' === $k ) ) ? 'is-active' : ''; ?>"><?php echo esc_html( $label ); ?></a>
					<?php endforeach; ?>
				</nav>

				<?php if ( isset( $gh_messages[ $gh_msg ] ) ) : ?>
					<div class="gh-flash gh-flash--<?php echo esc_attr( $gh_messages[ $gh_msg ][0] ); ?>" role="status"><?php echo esc_html( $gh_messages[ $gh_msg ][1] ); ?></div>
				<?php endif; ?>

				<?php if ( ! GH_Data::contact_ready() && 'settings' !== $gh_view ) : ?>
					<div class="gh-flash gh-flash--err">Before sending confirmation emails, add the coordinator contact details under <a href="<?php echo esc_url( GH_Coordinators::url( array( 'view' => 'settings' ) ) ); ?>">Email settings</a>.</div>
				<?php endif; ?>

				<?php include GH_DIR . 'templates/coord-' . ( 'preview' === $gh_view ? 'list' : $gh_view ) . '.php'; ?>
			</div>
<?php endif; ?>

		</div>
	</section>

	<footer class="gh-footer">
		<div class="gh-wrap gh-footer__inner">
			<img src="<?php echo esc_url( GH_URL . 'assets/logo-white-gold.png' ); ?>" alt="Rotary Club of Kloof" width="770" height="310" class="gh-footer__logo">
			<div>
				<p class="gh-script gh-footer__tag">Together we can make Christmas brighter!</p>
				<p class="gh-footer__small">&copy; 2026 Rotary Club of Kloof · Service Above Self</p>
			</div>
		</div>
	</footer>
</div>
<?php wp_footer(); ?>
</body>
</html>
