<?php
/**
 * Coordinator area, District admins only: approve event requests, all events, clubs and coordinators,
 * and deleting a person's data when they ask (POPIA).
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.NonceVerification
$gh_review = isset( $_GET['review'] ) ? GH_Events::get( absint( $_GET['review'] ) ) : null;
$gh_ps     = isset( $_GET['ps'] ) ? sanitize_text_field( wp_unslash( $_GET['ps'] ) ) : '';
// phpcs:enable
$gh_pending = GH_Events::query( array( 'status' => 'pending' ) );
$gh_durl    = function ( array $args = array() ) {
	return add_query_arg( array_merge( array( 'gh' => 'coordinators', 'view' => 'district' ), $args ), home_url( '/' ) );
};

if ( isset( $_GET['partner'] ) && GH_Partners::get( absint( $_GET['partner'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification
	include GH_DIR . 'templates/coord-partners.php';
	return;
}
if ( $gh_review ) :
	$r     = $gh_review['settings']['request'];
	$slug  = $gh_review['club_id'] ? $gh_review['club']['slug'] : GH_Events::suggest_club_slug( $gh_review['club']['name'] );
	$base  = substr( $slug, 0, 15 );
	$k     = 0;
	while ( ! $gh_review['club_id'] && GH_Events::club_slug_taken( $slug ) && $k < 26 ) {
		$slug = $base . chr( 97 + $k++ ); // Letters only: "durban" taken => "durbana".
	}
	$gh_slots = count( $gh_review['shifts'] );
	$gh_place = array_sum( array_column( $gh_review['shifts'], 'needed' ) );
	?>
	<p><a href="<?php echo esc_url( $gh_durl() ); ?>">← Back to the District tab</a></p>
	<h3 class="gh-coord__h">Review: <?php echo esc_html( $gh_review['title'] ); ?> <span class="gh-badge <?php echo 'pending' === $gh_review['status'] ? 'is-warn' : 'is-grey'; ?>"><?php echo esc_html( ucfirst( $gh_review['status'] ) ); ?></span></h3>

	<div class="gh-review">
		<div class="gh-review__main">
			<table class="gh-tbl gh-tbl--kv">
				<tr><th>Club</th><td><?php echo esc_html( $gh_review['club']['name'] ); ?><?php echo $gh_review['club_id'] ? '' : ' <span class="gh-badge is-blue">New to the site</span>'; ?></td></tr>
				<tr><th>Requested by</th><td><?php echo esc_html( $gh_review['contact_name'] . ( ! empty( $r['position'] ) ? ' (' . $r['position'] . ')' : '' ) ); ?><br><a href="mailto:<?php echo esc_attr( $gh_review['contact_email'] ); ?>"><?php echo esc_html( $gh_review['contact_email'] ); ?></a> · <?php echo esc_html( $gh_review['contact_phone'] ); ?></td></tr>
				<tr><th>Where</th><td><?php echo esc_html( $gh_review['venue'] . ( $gh_review['area'] ? ', ' . $gh_review['area'] : '' ) ); ?></td></tr>
				<tr><th>When</th><td><?php echo esc_html( $gh_review['dates'] ); ?> · <?php echo (int) $gh_slots; ?> shift<?php echo 1 === $gh_slots ? '' : 's'; ?>, <?php echo (int) $gh_place; ?> volunteer places</td></tr>
				<tr><th>Page style</th><td><?php echo 'festive' === $gh_review['theme'] ? 'Christmas' : 'Rotary blue and gold'; ?></td></tr>
				<tr><th>Description</th><td><?php echo GH_Config::paras( $gh_review['description'] ); // phpcs:ignore ?></td></tr>
				<?php if ( $gh_review['why'] ) : ?><tr><th>Why volunteer</th><td><?php echo GH_Config::paras( $gh_review['why'] ); // phpcs:ignore ?></td></tr><?php endif; ?>
				<tr><th>Extra questions</th><td><?php $gh_q = array_column( GH_Form::question_list( $gh_review ), 'label' ); echo $gh_q ? esc_html( implode( '; ', $gh_q ) ) : 'None'; ?> · Under-18s: <?php echo 'adults' === $gh_review['settings']['minors'] ? 'not accepted' : 'with a parent\'s agreement'; ?></td></tr>
				<?php if ( ! empty( $r['note'] ) ) : ?><tr><th>Note to the District</th><td><?php echo esc_html( $r['note'] ); ?></td></tr><?php endif; ?>
				<?php if ( $gh_review['admin_note'] ) : ?><tr><th>Reason declined</th><td><?php echo esc_html( $gh_review['admin_note'] ); ?></td></tr><?php endif; ?>
			</table>
			<h4>Roles and shifts</h4>
			<div class="gh-scroll">
				<table class="gh-tbl">
					<thead><tr><th>Role</th><th>Days</th><th>Times (people needed)</th></tr></thead>
					<tbody>
					<?php foreach ( GH_Events::by_role_day( $gh_review ) as $rid => $days ) : $first = reset( $days ); ?>
						<tr><td><strong><?php echo esc_html( $gh_review['roles'][ $rid ]['name'] ); ?></strong><br><small class="gh-muted"><?php echo esc_html( $gh_review['roles'][ $rid ]['description'] ); ?></small></td>
							<td><?php echo esc_html( GH_Config::range_label( array_key_first( $days ), array_key_last( $days ) ) ); ?> (<?php echo count( $days ); ?> day<?php echo 1 === count( $days ) ? '' : 's'; ?>)</td>
							<td><?php echo esc_html( implode( ', ', array_map( function ( $s ) { return trim( $s['label'] . ' ' . $s['time'] ) . ' (' . $s['needed'] . ')'; }, $first ) ) ); ?></td></tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
		<div class="gh-review__side">
			<h4>Club logo</h4>
			<?php if ( $gh_review['club']['logo'] ) : ?><img src="<?php echo esc_url( $gh_review['club']['logo'] ); ?>" alt="Club logo" class="gh-review__logo"><?php else : ?><p class="gh-muted">None uploaded.</p><?php endif; ?>
			<?php if ( $gh_review['club_id'] && ! empty( $r['logo_id'] ) ) : ?><p class="gh-muted">New logo sent with this request (replaces the club's current one on approval):</p><img src="<?php echo esc_url( (string) wp_get_attachment_image_url( (int) $r['logo_id'], 'medium' ) ); ?>" alt="" class="gh-review__logo"><?php endif; ?>
			<p class="gh-muted">Check it's the official "Rotary Club of …" lockup.</p>
			<h4>Page picture</h4>
			<?php if ( $gh_review['social'] ) : ?><img src="<?php echo esc_url( $gh_review['social'] ); ?>" alt="Page picture" class="gh-review__img"><?php else : ?><p class="gh-muted">None uploaded.</p><?php endif; ?>
		</div>
	</div>

	<?php if ( 'pending' === $gh_review['status'] ) : ?>
		<div class="gh-decide">
			<form method="post" action="<?php echo esc_url( $gh_durl() ); ?>" class="gh-decide__ok" onsubmit="return confirm('Approve this event and email the contact person?');">
				<?php echo GH_Coordinators::action_fields( 'd_approve', $gh_review['id'] ); // phpcs:ignore ?>
				<h4>Approve</h4>
				<?php if ( ! $gh_review['club_id'] ) : ?>
					<label for="gh-slug">Web address letters for this club <span class="gh-hint">a–z only, 3 to 16 letters</span></label>
					<div class="gh-slug"><span><?php echo esc_html( GH_Events::short_host() ); ?>/</span><input id="gh-slug" name="club_slug" type="text" pattern="[A-Za-z]{3,16}" maxlength="16" value="<?php echo esc_attr( $slug ); ?>" required><span>1</span></div>
					<p class="gh-muted">Keep it short and easy to say. The club's later events get 2, 3 and so on.</p>
				<?php else : ?>
					<p>The page will be at <strong><?php echo esc_html( GH_Events::short_host() . '/' . $gh_review['club']['slug'] . max( 1, (int) ( $GLOBALS['wpdb']->get_var( $GLOBALS['wpdb']->prepare( 'SELECT next_seq FROM ' . GH_Install::t( 'clubs' ) . ' WHERE id = %d', $gh_review['club_id'] ) ) ) ) ); // phpcs:ignore ?></strong>.</p>
				<?php endif; ?>
				<p class="gh-muted">The contact person gets an email with the address and, if they don't have one yet, a coordinator login for the club.</p>
				<button type="submit" class="gh-btn gh-btn--gold">Approve and publish</button>
			</form>
			<form method="post" action="<?php echo esc_url( $gh_durl() ); ?>" class="gh-decide__no" onsubmit="return confirm('Decline this request and email the contact person?');">
				<?php echo GH_Coordinators::action_fields( 'd_reject', $gh_review['id'] ); // phpcs:ignore ?>
				<h4>Decline</h4>
				<label for="gh-reason">Reason (sent to the contact person)</label>
				<textarea id="gh-reason" name="reason" rows="4" maxlength="2000" placeholder="e.g. Please use the official club logo and send the request again."></textarea>
				<button type="submit" class="gh-btn gh-btn--small gh-btn--ghost">Decline</button>
			</form>
		</div>
	<?php endif; ?>
	<?php
	return;
endif;
?>

<h3 class="gh-coord__h">Requests waiting for approval</h3>
<?php if ( ! $gh_pending ) : ?>
	<p class="gh-muted">None at the moment. New requests are also emailed to <?php echo esc_html( GH_Config::get( 'admin_email' ) ); ?>.</p>
<?php else : ?>
	<div class="gh-scroll">
		<table class="gh-tbl">
			<thead><tr><th>Event</th><th>Club</th><th>When</th><th>Requested</th><th></th></tr></thead>
			<tbody>
			<?php foreach ( $gh_pending as $ev ) : ?>
				<tr><td><strong><?php echo esc_html( $ev['title'] ); ?></strong></td><td><?php echo esc_html( $ev['club']['name'] ); ?><?php echo $ev['club_id'] ? '' : ' <span class="gh-badge is-blue">New</span>'; ?></td><td><?php echo esc_html( $ev['dates'] ); ?></td><td><?php echo esc_html( mysql2date( 'j M Y', $ev['created_at'] ) ); ?></td>
					<td><a class="gh-btn gh-btn--small gh-btn--gold" href="<?php echo esc_url( $gh_durl( array( 'review' => $ev['id'] ) ) ); ?>">Review</a></td></tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
<?php endif; ?>

<h3 class="gh-coord__h">All events</h3>
<div class="gh-scroll">
	<table class="gh-tbl">
		<thead><tr><th>Event</th><th>Club</th><th>Address</th><th>When</th><th>Status</th><th>Volunteers</th><th></th></tr></thead>
		<tbody>
		<?php foreach ( GH_Events::query( array( 'status' => array( 'live', 'closed', 'rejected' ) ) ) as $ev ) : $c = 'rejected' === $ev['status'] ? null : GH_Data::counts( $ev ); ?>
			<tr>
				<td><strong><?php echo esc_html( $ev['title'] ); ?></strong></td>
				<td><?php echo esc_html( $ev['club']['short'] ); ?></td>
				<td><?php if ( $ev['url'] ) : ?><a href="<?php echo esc_url( $ev['url'] ); ?>" target="_blank" rel="noopener">/<?php echo esc_html( $ev['slug'] ); ?></a><?php endif; ?></td>
				<td><?php echo esc_html( $ev['dates'] ); ?></td>
				<td><?php echo esc_html( 'live' === $ev['status'] ? ( $ev['over'] ? 'Finished' : ( $ev['open'] ? 'Open' : 'Paused' ) ) : ucfirst( $ev['status'] ) ); ?></td>
				<td><?php echo $c ? (int) $c['active'] . ' (' . (int) $c['confirmed'] . ' confirmed)' : '–'; ?></td>
				<td class="gh-actions">
					<?php if ( 'rejected' === $ev['status'] ) : ?>
						<a class="gh-btn gh-btn--small gh-btn--ghost" href="<?php echo esc_url( $gh_durl( array( 'review' => $ev['id'] ) ) ); ?>">View</a>
					<?php else : ?>
						<a class="gh-btn gh-btn--small" href="<?php echo esc_url( add_query_arg( array( 'gh' => 'coordinators', 'event' => $ev['id'] ), home_url( '/' ) ) ); ?>">Open</a>
						<form method="post" action="<?php echo esc_url( $gh_durl() ); ?>" onsubmit="return confirm('<?php echo 'live' === $ev['status'] ? 'Close this event? Its page will say sign-ups are closed and it leaves the home page.' : 'Reopen this event?'; ?>');">
							<?php echo GH_Coordinators::action_fields( 'live' === $ev['status'] ? 'd_close' : 'd_reopen', $ev['id'] ); // phpcs:ignore ?>
							<button type="submit" class="gh-btn gh-btn--small gh-btn--ghost"><?php echo 'live' === $ev['status'] ? 'Close' : 'Reopen'; ?></button>
						</form>
					<?php endif; ?>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
</div>

<h3 class="gh-coord__h">Clubs and coordinators</h3>
<div class="gh-scroll">
	<table class="gh-tbl">
		<thead><tr><th>Club</th><th>Letters</th><th>Coordinators</th></tr></thead>
		<tbody>
		<?php
		$gh_users = get_users( array( 'meta_key' => 'gh_club_ids', 'fields' => array( 'ID', 'display_name', 'user_email' ) ) ); // phpcs:ignore
		foreach ( GH_Events::clubs() as $cl ) :
			$names = array();
			foreach ( $gh_users as $u ) {
				if ( in_array( $cl['id'], GH_Events::user_clubs( $u->ID ), true ) ) {
					$names[] = $u->display_name . ' (' . $u->user_email . ')';
				}
			}
			?>
			<tr><td><?php if ( $cl['logo'] ) : ?><img src="<?php echo esc_url( $cl['logo'] ); ?>" alt="" class="gh-minilogo"><?php endif; ?> <?php echo esc_html( $cl['name'] ); ?></td><td><?php echo esc_html( $cl['slug'] ); ?></td><td><?php echo $names ? esc_html( implode( ', ', $names ) ) : '<span class="gh-muted">None</span>'; ?></td></tr>
		<?php endforeach; ?>
		</tbody>
	</table>
</div>
<form method="post" action="<?php echo esc_url( $gh_durl() ); ?>" class="gh-inlineform">
	<?php echo GH_Coordinators::action_fields( 'd_coordinator' ); // phpcs:ignore ?>
	<strong>Add a coordinator:</strong>
	<label><span class="screen-reader-text">Name</span><input type="text" name="name" placeholder="Name" maxlength="100"></label>
	<label><span class="screen-reader-text">Email</span><input type="email" name="email" placeholder="Email address" required></label>
	<label><span class="screen-reader-text">Club</span><select name="club" required><?php foreach ( GH_Events::clubs() as $cl ) : ?><option value="<?php echo (int) $cl['id']; ?>"><?php echo esc_html( $cl['name'] ); ?></option><?php endforeach; ?></select></label>
	<button type="submit" class="gh-btn gh-btn--small gh-btn--blue">Add and email login</button>
</form>
<p class="gh-muted">To remove a coordinator, delete their user in wp-admin → Users, or remove their role.</p>

<?php $gh_na = count( GH_Data::not_asked() ); if ( $gh_na ) : ?>
<div class="gh-appeal">
	<h3 class="gh-coord__h">Volunteers who haven't been asked about future events</h3>
	<p><strong><?php echo (int) $gh_na; ?></strong> <?php echo 1 === $gh_na ? 'person' : 'people'; ?> signed up before the site asked about future events (for example the 2026 gift wrapping). Clubs can't send them appeals until they say yes. You can send each of them one email asking. Anyone who doesn't answer is never contacted again.</p>
	<form method="post" action="<?php echo esc_url( $gh_durl() ); ?>" onsubmit="return confirm('Send the email to <?php echo (int) min( $gh_na, GH_Coordinators::BATCH ); ?> people now?');">
		<?php echo GH_Coordinators::action_fields( 'd_ask' ); // phpcs:ignore ?>
		<button type="submit" class="gh-btn gh-btn--blue">✉ Ask them</button>
		<?php if ( $gh_na > GH_Coordinators::BATCH ) : ?><small class="gh-muted">Goes out <?php echo (int) GH_Coordinators::BATCH; ?> at a time. Click again until none are left.</small><?php endif; ?>
	</form>
</div>
<?php endif; ?>

<?php include GH_DIR . 'templates/coord-partners.php'; ?>

<h3 class="gh-coord__h">Find or delete a person's data</h3>
<p class="gh-muted">When someone asks what we hold about them, or asks to be deleted (POPIA), search here. Deleting removes the person and all their sign-ups for every event, permanently.</p>
<form method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" class="gh-inlineform">
	<input type="hidden" name="gh" value="coordinators"><input type="hidden" name="view" value="district">
	<label><span class="screen-reader-text">Search</span><input type="search" name="ps" value="<?php echo esc_attr( $gh_ps ); ?>" placeholder="Name, email or phone"></label>
	<button type="submit" class="gh-btn gh-btn--small">Search</button>
</form>
<?php if ( '' !== $gh_ps ) : $gh_people = GH_Data::find_people( $gh_ps ); ?>
	<div class="gh-scroll">
		<table class="gh-tbl">
			<thead><tr><th>Person</th><th>Events</th><th>Future events</th><th></th></tr></thead>
			<tbody>
			<?php if ( ! $gh_people ) : ?><tr><td colspan="4">Nobody found.</td></tr><?php endif; ?>
			<?php foreach ( $gh_people as $p ) : ?>
				<tr>
					<td><strong><?php echo esc_html( $p['first_name'] . ' ' . $p['last_name'] ); ?></strong><br><?php echo esc_html( $p['email'] ); ?> · <?php echo esc_html( $p['phone'] ); ?>
						<?php echo GH_Badges::visible( $p ) ? GH_Badges::tag( $p ) : ( $p['events_helped'] ? '<br><small class="gh-muted">Helped at ' . (int) $p['events_helped'] . ' event' . ( 1 === (int) $p['events_helped'] ? '' : 's' ) . ' (badge not shown: hasn\'t agreed to be contacted)</small>' : '' ); // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts. ?></td>
					<td><?php echo esc_html( implode( ', ', array_filter( array_map( function ( $x ) { return $x[0] ? $x[0]['title'] . ' (' . $x[0]['club']['short'] . ')' : ''; }, GH_Data::person_events( $p['id'] ) ) ) ) ); ?></td>
					<td><?php echo esc_html( array( 'any' => 'Any Rotary event', 'club' => 'Their clubs\' events', 'none' => 'No', 'asked' => 'Asked, no answer' )[ $p['contact_pref'] ] ?? 'Not asked' ); ?></td>
					<td>
						<form method="post" action="<?php echo esc_url( $gh_durl() ); ?>" class="gh-inlineform" onsubmit="return confirm('Permanently delete <?php echo esc_js( $p['first_name'] . ' ' . $p['last_name'] ); ?> and all their sign-ups? This cannot be undone.');">
							<?php echo GH_Coordinators::action_fields( 'd_delete_person', (int) $p['id'] ); // phpcs:ignore ?>
							<input type="hidden" name="ps" value="<?php echo esc_attr( $gh_ps ); ?>">
							<label><span class="screen-reader-text">Type DELETE</span><input type="text" name="confirm" placeholder="Type DELETE" size="10" autocomplete="off"></label>
							<button type="submit" class="gh-btn gh-btn--small gh-btn--ghost">Delete</button>
						</form>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
<?php endif; ?>
