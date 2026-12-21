<?php
/**
 * Coordinator area: thank-you email to the volunteers who helped. The club edits the draft, previews it,
 * sends a test to itself, then sends it.
 *
 * @var array $e
 */

defined( 'ABSPATH' ) || exit;

$gh_draft  = GH_Mailer::thanks_draft( $e );
$gh_all    = GH_Data::thank_list( $e, false );
$gh_todo   = GH_Data::thank_list( $e, true );
$gh_done   = count( $gh_all ) - count( $gh_todo );
$gh_upcome = array_filter( $e['shifts'], function ( $s ) { return ! $s['past']; } );
?>
<h3 class="gh-coord__h">Thank the volunteers who helped</h3>
<p class="gh-muted">Send a personal thank-you to everyone who was <strong>confirmed and booked for a shift that has finished</strong>. Edit the draft below so it sounds like your club: say how the event went and what it achieved. Each volunteer's email starts with their own name and lists the shifts they did.</p>

<div class="gh-promo-gaps">
	<div>
		<strong><?php echo (int) count( $gh_todo ); ?> volunteer<?php echo 1 === count( $gh_todo ) ? '' : 's'; ?> to thank</strong><?php echo $gh_done ? ' · ' . (int) $gh_done . ' already thanked' : ''; ?>
		<?php if ( $gh_upcome ) : ?><br><small class="gh-muted">This event still has <?php echo count( $gh_upcome ); ?> shift<?php echo 1 === count( $gh_upcome ) ? '' : 's'; ?> to come. People who help on those can be thanked later: this tab only sends to people who haven't had it yet.</small><?php endif; ?>
	</div>
</div>

<form method="post" action="<?php echo esc_url( GH_Coordinators::url( array( 'view' => 'thanks' ) ) ); ?>" class="gh-form gh-edit gh-thanksform">
	<?php echo GH_Coordinators::action_fields( 'thanks_save' ); // phpcs:ignore ?>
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
		<button type="submit" class="gh-btn gh-btn--small">Save draft</button>
		<a class="gh-btn gh-btn--small" href="<?php echo esc_url( GH_Coordinators::url( array( 'view' => 'thankspreview' ) ) ); ?>" target="_blank" rel="noopener">Preview (save first)</a>
		<button type="submit" class="gh-btn gh-btn--small gh-btn--blue" name="gh_do" value="thanks_test" <?php disabled( ! $gh_all ); ?>>Send a test to me</button>
		<button type="submit" class="gh-btn gh-btn--gold" name="gh_do" value="thanks_send" <?php disabled( ! $gh_todo ); ?> onclick="return confirm('Send the thank-you email to <?php echo (int) min( count( $gh_todo ), GH_Coordinators::BATCH ); ?> volunteer(s) now? Check the preview or test first.');"><?php echo $gh_todo ? '✉ Send to ' . (int) min( count( $gh_todo ), GH_Coordinators::BATCH ) . ' volunteer' . ( 1 === min( count( $gh_todo ), GH_Coordinators::BATCH ) ? '' : 's' ) : 'Everyone has been thanked'; ?></button>
	</div>
	<?php if ( count( $gh_todo ) > GH_Coordinators::BATCH ) : ?><p class="gh-muted">Emails go out <?php echo (int) GH_Coordinators::BATCH; ?> at a time. Click again until none are left.</p><?php endif; ?>
	<?php // One form, three buttons: each has its own security code. ?>
	<input type="hidden" name="_ghnonce_thanks_test" value="<?php echo esc_attr( wp_create_nonce( 'gh_coord_thanks_test' ) ); ?>">
	<input type="hidden" name="_ghnonce_thanks_send" value="<?php echo esc_attr( wp_create_nonce( 'gh_coord_thanks_send' ) ); ?>">
</form>

<?php if ( $gh_all ) : ?>
<h3 class="gh-coord__h">Who gets it</h3>
<div class="gh-scroll">
	<table class="gh-tbl">
		<thead><tr><th>Volunteer</th><th>Shifts they did</th><th>Thanked</th></tr></thead>
		<tbody>
		<?php foreach ( $gh_all as $r ) : ?>
			<tr><td><?php echo esc_html( $r['first_name'] . ' ' . $r['last_name'] ); ?></td>
				<td><?php echo esc_html( implode( ', ', array_map( function ( $sid ) use ( $e ) { return GH_Events::shift_label( $e, $sid, true, true ); }, GH_Data::helped( $e, $r ) ) ) ); ?></td>
				<td><?php echo $r['thanked_at'] ? esc_html( mysql2date( 'j M Y H:i', $r['thanked_at'] ) ) : '<span class="gh-muted">Not yet</span>'; ?></td></tr>
		<?php endforeach; ?>
		</tbody>
	</table>
</div>
<?php endif; ?>
