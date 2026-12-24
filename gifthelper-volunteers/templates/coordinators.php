<?php
/**
 * Coordinator area: login box, then the club's events with tabs.
 */

defined( 'ABSPATH' ) || exit;
$gh_user     = wp_get_current_user();
$gh_allowed  = $gh_user->exists() && current_user_can( GH_Config::CAP );
$gh_district = $gh_allowed && GH_Events::is_district();
$e           = GH_Coordinators::$event;
$gh_view     = GH_Coordinators::view();
if ( 'district' !== $gh_view && $e && 'live' !== $e['status'] && 'closed' !== $e['status'] ) {
	$gh_view = 'pending';
}

$gh_doc_title = 'Coordinator area – Gift Helper';
$gh_meta      = '<meta name="robots" content="noindex, nofollow">';
$gh_theme     = 'rotary';
$gh_own       = $e && 'district' !== $gh_view; // The District tab carries the District's own name and logo.
$gh_logo      = $gh_own && $e['club']['logo'] ? $e['club']['logo'] : GH_URL . 'assets/district-logo.png';
$gh_logo_alt  = $gh_own ? $e['club']['name'] : 'Rotary District 9370';
$gh_cta_url   = $gh_user->exists() ? wp_logout_url( add_query_arg( 'gh', 'coordinators', home_url( '/' ) ) ) : home_url( '/' );
$gh_cta_label = $gh_user->exists() ? 'Log out' : 'Back to the home page';
include GH_DIR . 'templates/parts/head.php';
?>
	<section class="gh-coord gh-coord__band">
		<div class="gh-wrap">
			<h1>Coordinator area</h1>
			<p><?php echo $gh_own ? esc_html( $e['club']['name'] ) : 'Gift Helper · Rotary District 9370'; ?></p>
		</div>
	</section>

	<section class="gh-signup gh-coord">
		<div class="gh-wrap">

<?php if ( ! $gh_user->exists() ) : ?>
			<div class="gh-card gh-card--narrow">
				<h2 class="gh-card__title">Log in</h2>
				<p class="gh-card__lead">For Rotary club volunteer coordinators and District admins.</p>
				<?php if ( GH_Coordinators::$error ) : ?>
					<div class="gh-alert" role="alert"><strong><?php echo esc_html( GH_Coordinators::$error ); ?></strong></div>
				<?php endif; ?>
				<form method="post" action="<?php echo esc_url( add_query_arg( 'gh', 'coordinators', home_url( '/' ) ) ); ?>" class="gh-form">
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
				<p class="gh-center gh-muted" style="margin-top:16px"><a href="<?php echo esc_url( wp_lostpassword_url( add_query_arg( 'gh', 'coordinators', home_url( '/' ) ) ) ); ?>">Forgotten your password?</a></p>
				<p class="gh-center gh-muted">New club? <a href="<?php echo esc_url( home_url( '/new-event' ) ); ?>">Request a volunteer page</a>. You'll get a login when it's approved.</p>
			</div>

<?php elseif ( ! $gh_allowed ) : ?>
			<div class="gh-card gh-card--narrow gh-center">
				<h2 class="gh-card__title" style="padding:0">No access</h2>
				<p>You're logged in as <?php echo esc_html( $gh_user->display_name ); ?>, but this account isn't set up as a volunteer coordinator. Please ask the District Gift Helper admin to add you to your club.</p>
				<p><a class="gh-btn gh-btn--gold" href="<?php echo esc_url( wp_logout_url( add_query_arg( 'gh', 'coordinators', home_url( '/' ) ) ) ); ?>">Log out</a></p>
			</div>

<?php else :
	// phpcs:disable WordPress.Security.NonceVerification
	$gh_msg  = isset( $_GET['gh_msg'] ) ? sanitize_key( $_GET['gh_msg'] ) : '';
	$gh_mid  = isset( $_GET['gh_id'] ) ? GH_Data::get( absint( $_GET['gh_id'] ) ) : null;
	$gh_n    = isset( $_GET['gh_n'] ) ? absint( $_GET['gh_n'] ) : 0;
	$gh_f    = isset( $_GET['gh_f'] ) ? absint( $_GET['gh_f'] ) : 0;
	$gh_left = isset( $_GET['gh_left'] ) ? absint( $_GET['gh_left'] ) : 0;
	// phpcs:enable
	$gh_name  = $gh_mid ? $gh_mid['first_name'] . ' ' . $gh_mid['last_name'] : 'the volunteer';
	$gh_notes = get_transient( 'gh_notes_' . get_current_user_id() );
	if ( $gh_notes ) {
		delete_transient( 'gh_notes_' . get_current_user_id() );
	}
	$gh_messages = array(
		'saved'         => array( 'ok', 'Changes saved for ' . $gh_name . '.' ),
		'deactivated'   => array( 'ok', $gh_name . ' has been deactivated. They no longer appear in the schedule or counts. Use "Show: Inactive" to find them again.' ),
		'reactivated'   => array( 'ok', $gh_name . ' is active again.' ),
		'sent'          => array( 'ok', 'Confirmation email sent to ' . $gh_name . '.' ),
		'sendfail'      => array( 'err', 'The confirmation email to ' . $gh_name . ' could not be sent. Please try again, or tell the District admin.' ),
		'notready'      => array( 'err', $gh_name . ' can\'t be sent a confirmation yet: they must be active, marked Confirmed and have at least one shift ticked (use Edit).' ),
		'nocontact'     => array( 'err', 'Please add the contact person\'s name and phone number or email under "Event details" first. They appear in every confirmation email.' ),
		'expired'       => array( 'err', 'Your session timed out, so nothing was changed. Please try again.' ),
		'noaccess'      => array( 'err', 'You don\'t have access to that.' ),
		'publink'       => array( 'ok', 'Saved. The shared roster link now shows ' . ( $e && ! empty( $e['settings']['roster_confirmed_only'] ) ? 'confirmed volunteers only.' : 'confirmed and available volunteers.' ) ),
		'publinknew'    => array( 'ok', 'New roster link made. The old link no longer works, so share the new one.' ),
		'eventsaved'    => array( 'ok', 'Event details saved. The page shows the changes straight away.' ),
		'eventnotes'    => array( 'err', 'Event details saved, with these notes: ' . ( $gh_notes ? implode( ' ', (array) $gh_notes ) : '' ) ),
		'paused'        => array( 'ok', 'Sign-ups are paused. The event page now says sign-ups are closed.' ),
		'opened'        => array( 'ok', 'Sign-ups are open again.' ),
		'appealed'      => array( $gh_f ? 'err' : 'ok', 'Sent ' . $gh_n . ' appeal email' . ( 1 === $gh_n ? '' : 's' ) . '.' . ( $gh_f ? ' ' . $gh_f . ' could not be sent.' : '' ) . ( $gh_left ? ' ' . $gh_left . ' still to send: click the button again.' : '' ) ),
		'appealclosed'  => array( 'err', 'Appeals can only be sent while sign-ups are open.' ),
		'approved'      => array( 'ok', 'Event approved. The contact person has been emailed the page address and their login.' ),
		'approvefail'   => array( 'err', 'Not approved: ' . ( $gh_notes ? implode( ' ', (array) $gh_notes ) : '' ) ),
		'rejected'      => array( 'ok', 'Request declined. The contact person has been emailed.' ),
		'closed'        => array( 'ok', 'Event closed. Its page now says sign-ups are closed, and it no longer shows on the home page.' ),
		'reopened'      => array( 'ok', 'Event reopened.' ),
		'coordadded'    => array( 'ok', 'Coordinator added and emailed their login details.' ),
		'coordfail'     => array( 'err', 'Please give a valid email address and choose a club.' ),
		'asked'         => array( $gh_f ? 'err' : 'ok', 'Sent ' . $gh_n . ' email' . ( 1 === $gh_n ? '' : 's' ) . ' asking about future events.' . ( $gh_f ? ' ' . $gh_f . ' could not be sent.' : '' ) . ( $gh_left ? ' ' . $gh_left . ' still to send: click the button again.' : '' ) ),
		'thankssaved'   => array( 'ok', 'Saved. Nothing has been sent yet.' ),
		'thankstest'    => array( 'ok', 'Test email sent to ' . $gh_user->user_email . ', using the first volunteer\'s details. Nothing went to volunteers.' ),
		'thanksempty'   => array( 'err', 'Please fill in both the subject and the message.' ),
		'thanksbrackets'=> array( 'err', 'Draft saved, but not sent: the message still has text in [square brackets]. Replace it with your own words first.' ),
		'thanksnone'    => array( 'err', 'Nothing was sent: nobody marked "Helped" is still waiting for a thank-you. Mark who helped in step 1 first.' ),
		'thanksearly'   => array( 'err', 'Saved, but not sent: this event still has shifts to come. Thank-you emails and badges go out once the whole event is over.' ),
		'thanked'       => array( $gh_f ? 'err' : 'ok', 'Sent ' . $gh_n . ' thank-you email' . ( 1 === $gh_n ? '' : 's' ) . ', each with a badge.' . ( $gh_f ? ' ' . $gh_f . ' could not be sent.' : '' ) . ( $gh_left ? ' ' . $gh_left . ' still to send: click the button again.' : '' ) ),
		'partnersaved'  => array( 'ok', 'Saved. The company isn\'t shown on the partners page yet.' ),
		'partnershown'  => array( 'ok', 'Saved. The company now shows on the partners page.' ),
		'partnerhidden' => array( 'ok', 'The company no longer shows on the partners page.' ),
		'partnerdeleted'=> array( 'ok', 'The company and its details have been deleted.' ),
		'partnergone'   => array( 'err', 'That company could not be found. It may have been deleted.' ),
		'deletetype'    => array( 'err', 'Nothing was deleted. Type DELETE in the box to confirm.' ),
		'persondeleted' => array( 'ok', 'The person and all their sign-ups have been permanently deleted.' ),
		'sent_all'      => array(
			$gh_f ? 'err' : 'ok',
			'Sent ' . $gh_n . ' confirmation email' . ( 1 === $gh_n ? '' : 's' ) . '.'
			. ( $gh_f ? ' ' . $gh_f . ' could not be sent.' : '' )
			. ( $gh_left ? ' ' . $gh_left . ' still to send: click "Send confirmation emails" again.' : '' ),
		),
	);
	$gh_events = GH_Events::manageable();
	$gh_tabs   = array( 'list' => 'Volunteers', 'schedule' => 'Schedule', 'promote' => 'Promote', 'event' => 'Event details' );
	if ( $e && 'off' !== GH_Form::field_mode( $e, 'tshirt' ) ) {
		$gh_tabs['tshirts'] = 'T-shirts';
	}
	if ( $e && array_filter( $e['shifts'], function ( $s ) { return $s['past']; } ) ) {
		$gh_tabs['thanks'] = 'Thank volunteers'; // Once the first shift has finished.
	}
	if ( $gh_district ) {
		$gh_pending        = count( GH_Events::query( array( 'status' => 'pending' ) ) );
		$gh_tabs['district'] = 'District' . ( $gh_pending ? ' (' . $gh_pending . ' to approve)' : '' );
	}
	?>
			<div class="gh-card gh-card--wide">
				<div class="gh-coord__top">
					<p class="gh-muted" style="margin:0">Hello <?php echo esc_html( $gh_user->first_name ? $gh_user->first_name : $gh_user->display_name ); ?></p>
					<div class="gh-coord__switch">
						<?php if ( count( $gh_events ) > 1 ) : ?>
							<form method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
								<input type="hidden" name="gh" value="coordinators">
								<?php if ( in_array( $gh_view, array( 'schedule', 'promote', 'event', 'thanks', 'tshirts' ), true ) ) : ?><input type="hidden" name="view" value="<?php echo esc_attr( $gh_view ); ?>"><?php endif; ?>
								<label for="gh-ev" class="screen-reader-text">Event</label>
								<select id="gh-ev" name="event" onchange="this.form.submit()">
									<?php foreach ( $gh_events as $ev ) : ?>
										<option value="<?php echo (int) $ev['id']; ?>" <?php selected( $e && $e['id'] === $ev['id'] ); ?>><?php echo esc_html( $ev['title'] . ( $gh_district ? ' – ' . $ev['club']['short'] : '' ) . ( 'live' !== $ev['status'] ? ' (' . $ev['status'] . ')' : ( $ev['over'] ? ' (finished)' : '' ) ) ); ?></option>
									<?php endforeach; ?>
								</select>
								<noscript><button type="submit" class="gh-btn gh-btn--small">Open</button></noscript>
							</form>
						<?php endif; ?>
						<a class="gh-btn gh-btn--small gh-btn--ghost" href="<?php echo esc_url( home_url( '/new-event' ) ); ?>">+ New event</a>
						<?php if ( GH_Config::get( 'guide_url' ) ) : ?><a class="gh-btn gh-btn--small gh-btn--ghost" href="<?php echo esc_url( GH_Config::get( 'guide_url' ) ); ?>" target="_blank" rel="noopener">How-to guide</a><?php endif; ?>
					</div>
				</div>

				<?php if ( 'district' === $gh_view ) : ?>
					<h2 class="gh-card__title">District admin</h2>
					<p class="gh-coord__meta">Approve event requests, see every club's events, add coordinators and handle requests about personal data.</p>
				<?php elseif ( $e ) : $gh_counts = GH_Data::counts( $e ); ?>
					<h2 class="gh-card__title"><?php echo esc_html( $e['title'] ); ?></h2>
					<p class="gh-coord__meta">
						<?php echo esc_html( $e['dates'] ); ?>
						<?php if ( $e['url'] ) : ?> · <a href="<?php echo esc_url( $e['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $e['short_url'] ); ?></a><?php endif; ?>
						<?php if ( 'live' === $e['status'] && ! $e['over'] ) : ?> · <span class="gh-badge <?php echo $e['open'] ? 'is-ok' : 'is-warn'; ?>"><?php echo $e['open'] ? 'Sign-ups open' : 'Sign-ups paused'; ?></span><?php endif; ?>
						<?php if ( $e['over'] && 'live' === $e['status'] ) : ?> · <span class="gh-badge is-grey">Finished</span><?php endif; ?>
						<?php if ( 'closed' === $e['status'] ) : ?> · <span class="gh-badge is-grey">Closed by the District</span><?php endif; ?>
					</p>
					<?php if ( 'pending' !== $gh_view && 'district' !== $gh_view ) : ?>
					<ul class="gh-stats">
						<li><b><?php echo (int) $gh_counts['active']; ?></b> volunteer<?php echo 1 === $gh_counts['active'] ? '' : 's'; ?> signed up</li>
						<li><b><?php echo (int) $gh_counts['confirmed']; ?></b> confirmed</li>
						<li class="<?php echo $gh_counts['to_send'] ? 'is-warn' : ''; ?>"><b><?php echo (int) $gh_counts['to_send']; ?></b> waiting for a confirmation email</li>
						<?php if ( $gh_counts['review'] ) : ?><li class="is-warn"><b><?php echo (int) $gh_counts['review']; ?></b> marked "needs review"</li><?php endif; ?>
						<li><b><?php echo (int) $gh_counts['inactive']; ?></b> inactive</li>
					</ul>
					<?php endif; ?>
				<?php endif; ?>

				<?php if ( $e || $gh_district ) : ?>
				<nav class="gh-tabs" aria-label="Coordinator sections">
					<?php foreach ( $gh_tabs as $k => $label ) : if ( ! $e && 'district' !== $k ) { continue; } ?>
						<a href="<?php echo esc_url( GH_Coordinators::url( array( 'view' => 'list' === $k ? '' : $k ) ) ); ?>" class="<?php echo ( $gh_view === $k || ( 'edit' === $gh_view && 'list' === $k ) ) ? 'is-active' : ''; ?>"><?php echo esc_html( $label ); ?></a>
					<?php endforeach; ?>
				</nav>
				<?php endif; ?>

				<?php if ( isset( $gh_messages[ $gh_msg ] ) ) : ?>
					<div class="gh-flash gh-flash--<?php echo esc_attr( $gh_messages[ $gh_msg ][0] ); ?>" role="status"><?php echo esc_html( $gh_messages[ $gh_msg ][1] ); ?></div>
				<?php endif; ?>

				<?php
				if ( 'district' === $gh_view ) {
					include GH_DIR . 'templates/coord-district.php';
				} elseif ( ! $e ) {
					?>
					<div class="gh-empty">
						<p><strong>Your club has no events on Gift Helper yet.</strong></p>
						<p><a class="gh-btn gh-btn--gold" href="<?php echo esc_url( home_url( '/new-event' ) ); ?>">Request a volunteer page</a></p>
					</div>
					<?php
				} elseif ( 'pending' === $gh_view ) {
					?>
					<div class="gh-empty">
						<?php if ( 'pending' === $e['status'] ) : ?>
							<p><strong>This event is waiting for District approval.</strong></p>
							<p>You'll get an email with the page's web address as soon as it's approved.</p>
						<?php else : ?>
							<p><strong>This request was declined.</strong></p>
							<?php if ( $e['admin_note'] ) : ?><p><?php echo esc_html( $e['admin_note'] ); ?></p><?php endif; ?>
						<?php endif; ?>
					</div>
					<?php
				} else {
					if ( ! GH_Data::contact_ready( $e ) && 'event' !== $gh_view ) {
						echo '<div class="gh-flash gh-flash--err">Before sending confirmation emails, add the contact person\'s details under <a href="' . esc_url( GH_Coordinators::url( array( 'view' => 'event' ) ) ) . '">Event details</a>.</div>';
					}
					include GH_DIR . 'templates/coord-' . ( in_array( $gh_view, array( 'edit', 'schedule', 'promote', 'event', 'thanks', 'tshirts' ), true ) ? $gh_view : 'list' ) . '.php';
				}
				?>
			</div>
<?php endif; ?>

		</div>
	</section>
<?php include GH_DIR . 'templates/parts/foot.php'; ?>
