<?php
/**
 * Coordinator area: after the event, the club marks who helped, edits the thank-you draft, previews it,
 * sends a test to itself, then sends it. Each thank-you carries the volunteer's next badge.
 *
 * @var array $e
 */

defined( 'ABSPATH' ) || exit;

$gh_draft  = GH_Mailer::thanks_draft( $e );
$gh_people = GH_Data::attendance_list( $e );
$gh_todo   = GH_Data::thank_list( $e, true );
$gh_done   = count( array_filter( $gh_people, function ( $r ) { return ! empty( $r['thanked_at'] ); } ) );
$gh_unsaid = count( array_filter( $gh_people, function ( $r ) { return null === $r['attended'] && empty( $r['thanked_at'] ); } ) );
$gh_absent = count( array_filter( $gh_people, function ( $r ) { return 0 === $r['attended']; } ) );
$gh_upcome = array_filter( $e['shifts'], function ( $s ) { return ! $s['past']; } );
?>
<h3 class="gh-coord__h">Thank the volunteers who helped</h3>
<p class="gh-muted">First mark who helped. Then send each of them a personal thank-you with their volunteer badge. People who help at one event get the Pixie badge, and each event after that earns the next one, up to Super Gifter at ten.</p>

<div class="gh-promo-gaps">
	<div>
		<strong><?php echo (int) count( $gh_todo ); ?> to thank</strong> · <?php echo (int) $gh_unsaid; ?> still to mark · <?php echo (int) $gh_absent; ?> didn't come · <?php echo (int) $gh_done; ?> already thanked
		<?php if ( $gh_upcome ) : ?><br><small class="gh-muted">This event still has <?php echo count( $gh_upcome ); ?> shift<?php echo 1 === count( $gh_upcome ) ? '' : 's'; ?> to come. You can mark people and prepare the email now, but it can only be sent once the whole event is over.</small><?php endif; ?>
	</div>
</div>

<form method="post" action="<?php echo esc_url( GH_Coordinators::url( array( 'view' => 'thanks' ) ) ); ?>" class="gh-form gh-edit gh-thanksform">
	<?php echo GH_Coordinators::action_fields( 'thanks_save' ); // phpcs:ignore ?>

	<h3 class="gh-coord__h">1. Who helped?</h3>
	<p class="gh-muted">Only people marked <strong>Helped</strong> get the email and a badge. The list includes people who offered to help but weren't booked, in case they came anyway. Once someone has been thanked, their row is locked.</p>
	<?php if ( $gh_people ) : ?>
	<p class="gh-muted"><button type="button" class="gh-linkbtn" id="gh-all-helped">Mark everyone who was booked as Helped</button>, then change the ones who didn't come.</p>
	<div class="gh-scroll">
		<table class="gh-tbl">
			<thead><tr><th>Volunteer</th><th>Booked shifts</th><th>Did they help?</th><th>Thank-you and badge</th></tr></thead>
			<tbody>
			<?php foreach ( $gh_people as $r ) : $gh_shifts = GH_Data::helped( $e, $r ); ?>
				<tr><td><strong><?php echo esc_html( $r['first_name'] . ' ' . $r['last_name'] ); ?></strong></td>
					<td><?php echo $gh_shifts ? esc_html( implode( ', ', array_map( function ( $sid ) use ( $e ) { return GH_Events::shift_label( $e, $sid, true, true ); }, $gh_shifts ) ) ) : '<span class="gh-muted">Offered, not booked</span>'; ?></td>
					<td>
					<?php if ( $r['thanked_at'] ) : ?>
						Helped
					<?php else : ?>
						<div class="gh-attend" role="radiogroup" aria-label="<?php echo esc_attr( 'Did ' . $r['first_name'] . ' ' . $r['last_name'] . ' help?' ); ?>" data-booked="<?php echo $r['was_booked'] ? 1 : 0; ?>">
							<?php foreach ( array( '1' => 'Helped', '0' => 'Didn\'t come', '' => 'Not marked' ) as $k => $l ) : ?>
							<label><input type="radio" name="attended[<?php echo (int) $r['id']; ?>]" value="<?php echo esc_attr( $k ); ?>" <?php checked( null === $r['attended'] ? '' : (string) $r['attended'], (string) $k ); ?>> <?php echo esc_html( $l ); ?></label>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
					</td>
					<td><?php echo $r['thanked_at'] ? 'Sent ' . esc_html( mysql2date( 'j M Y H:i', $r['thanked_at'] ) ) . ( $r['badge_no'] ? '<br><small>' . esc_html( GH_Badges::name( $r['badge_no'] ) ) . ' badge</small>' : '' ) : '<span class="gh-muted">Not yet</span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?></td></tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<p style="margin-top:14px"><button type="submit" class="gh-btn gh-btn--small gh-btn--blue">Save who helped</button></p>
	<?php else : ?>
	<p>Nobody was booked or available for a shift that has finished.</p>
	<?php endif; ?>

	<h3 class="gh-coord__h">2. The email</h3>
	<p class="gh-muted">Edit the draft so it sounds like your club: say how the event went and what it achieved. The badge goes in above your message by itself, and a line about the next badge goes in below it.</p>
	<div class="gh-field">
		<label for="gh-th-subject">Subject</label>
		<input id="gh-th-subject" type="text" name="subject" maxlength="200" value="<?php echo esc_attr( $gh_draft['subject'] ); ?>">
	</div>
	<div class="gh-field" style="margin-top:14px">
		<label for="gh-th-body">Message</label>
		<textarea id="gh-th-body" name="body" rows="16" maxlength="6000"><?php echo esc_textarea( $gh_draft['body'] ); ?></textarea>
		<small class="gh-muted">These fill themselves in for each volunteer: <code>{first_name}</code> <code>{shifts}</code> (the shifts they did) <code>{event}</code> <code>{club}</code> <code>{contact_name}</code>. Leave a blank line between paragraphs. Replace any text in [square brackets]: the email won't send while it's there.</small>
	</div>
	<p class="gh-muted">Volunteers who haven't said whether they'd like to hear about future events also get a short box at the end with "Yes" buttons. Replies go to <?php echo esc_html( $e['contact_name'] . ( $e['contact_email'] ? ' (' . $e['contact_email'] . ')' : '' ) ); ?>.</p>

	<div class="gh-edit__buttons gh-thanks__buttons">
		<button type="submit" class="gh-btn gh-btn--small">Save</button>
		<a class="gh-btn gh-btn--small" href="<?php echo esc_url( GH_Coordinators::url( array( 'view' => 'thankspreview' ) ) ); ?>" target="_blank" rel="noopener">Preview (save first)</a>
		<button type="submit" class="gh-btn gh-btn--small gh-btn--blue" name="gh_do" value="thanks_test" <?php disabled( ! $gh_people ); ?>>Send a test to me</button>
		<button type="submit" class="gh-btn gh-btn--gold" name="gh_do" value="thanks_send" <?php disabled( ! $gh_people || $gh_upcome ); ?> onclick="return confirm('Send the thank-you email and badge now to everyone marked Helped who hasn\'t had it yet? Check the preview or test first. Their rows are locked afterwards.');">✉ Send thank-you and badge</button>
	</div>
	<?php if ( count( $gh_todo ) > GH_Coordinators::BATCH ) : ?><p class="gh-muted">Emails go out <?php echo (int) GH_Coordinators::BATCH; ?> at a time. Click again until none are left.</p><?php endif; ?>
	<?php // One form, three buttons: each has its own security code. ?>
	<input type="hidden" name="_ghnonce_thanks_test" value="<?php echo esc_attr( wp_create_nonce( 'gh_coord_thanks_test' ) ); ?>">
	<input type="hidden" name="_ghnonce_thanks_send" value="<?php echo esc_attr( wp_create_nonce( 'gh_coord_thanks_send' ) ); ?>">
</form>

<script>
( function () {
	var all = document.getElementById( 'gh-all-helped' );
	if ( all ) {
		all.addEventListener( 'click', function () {
			document.querySelectorAll( '.gh-attend[data-booked="1"] input[value="1"]' ).forEach( function ( r ) { r.checked = true; } );
		} );
	}
}() );
</script>
