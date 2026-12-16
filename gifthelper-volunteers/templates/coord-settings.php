<?php
/**
 * Coordinator area: contact details used in confirmation emails.
 */

defined( 'ABSPATH' ) || exit;

$gh_o = array(
	'contact_name'  => (string) GH_Config::get( 'contact_name' ),
	'contact_phone' => (string) GH_Config::get( 'contact_phone' ),
	'contact_email' => (string) GH_Config::get( 'contact_email' ),
);
?>
<h3 class="gh-coord__h">Contact person in confirmation emails</h3>
<p class="gh-muted">Every confirmation email tells the volunteer who to contact if they can't make a session. Replies to the email also go to this address. Emails can't be sent until a name and a phone number or email are filled in.</p>

<form method="post" action="<?php echo esc_url( GH_Coordinators::url( array( 'view' => 'settings' ) ) ); ?>" class="gh-form gh-edit" style="max-width:560px">
	<?php echo GH_Coordinators::action_fields( 'contact' ); // phpcs:ignore ?>
	<div class="gh-field"><label for="c-name">Coordinator name</label><input id="c-name" type="text" name="contact_name" value="<?php echo esc_attr( $gh_o['contact_name'] ); ?>" placeholder="e.g. Jane Smith"></div>
	<div class="gh-field" style="margin-top:16px"><label for="c-phone">Phone number</label><input id="c-phone" type="tel" name="contact_phone" value="<?php echo esc_attr( $gh_o['contact_phone'] ); ?>" placeholder="e.g. 082 123 4567"></div>
	<div class="gh-field" style="margin-top:16px"><label for="c-email">Email address</label><input id="c-email" type="email" name="contact_email" value="<?php echo esc_attr( $gh_o['contact_email'] ); ?>" placeholder="<?php echo esc_attr( (string) GH_Config::get( 'notify_email' ) ); ?>">
		<p class="gh-muted" style="margin:4px 0 0">If left blank, the coordinator email from the website settings is used<?php echo GH_Config::get( 'notify_email' ) ? ' (' . esc_html( GH_Config::get( 'notify_email' ) ) . ')' : ''; ?>.</p></div>
	<div class="gh-edit__buttons"><button type="submit" class="gh-btn gh-btn--gold">Save contact details</button></div>
</form>
