<?php
/**
 * District tab: companies that registered interest, and the check before one shows on the partners page.
 *
 * @var callable $gh_durl
 */

defined( 'ABSPATH' ) || exit;
$gh_p  = isset( $_GET['partner'] ) ? GH_Partners::get( absint( $_GET['partner'] ) ) : null; // phpcs:ignore WordPress.Security.NonceVerification
$gh_st = GH_Partners::statuses();
$gh_cl = array( 'pending' => 'is-warn', 'live' => 'is-ok', 'hidden' => 'is-grey' );
// phpcs:disable WordPress.Security.EscapeOutput -- GH_Partners::error() and action_fields() return escaped HTML.
if ( $gh_p ) :
	$gh_v = function ( $k ) use ( $gh_p ) { return GH_Partners::val( $k, $gh_p ); };
	?>
	<p><a href="<?php echo esc_url( $gh_durl() . '#gh-partners' ); ?>">← Back to the District tab</a></p>
	<h3 class="gh-coord__h"><?php echo esc_html( $gh_p['company'] ); ?> <span class="gh-badge <?php echo esc_attr( $gh_cl[ $gh_p['status'] ] ?? 'is-grey' ); ?>"><?php echo esc_html( $gh_st[ $gh_p['status'] ] ?? $gh_p['status'] ); ?></span></h3>
	<p class="gh-muted">Received <?php echo esc_html( mysql2date( 'j M Y H:i', $gh_p['created_at'] ) ); ?>. Each offer has its own rules: agree them with the company, enter them here, then show the company on the partners page.</p>
	<?php if ( $gh_p['logo'] ) : ?><p><img src="<?php echo esc_url( $gh_p['logo'] ); ?>" alt="" style="max-width:200px;max-height:90px"></p><?php endif; ?>
	<?php if ( GH_Partners::$errors ) : ?><div class="gh-flash gh-flash--err" role="alert">Nothing was saved yet. Please fix the items marked in red.</div><?php endif; ?>
	<form method="post" action="<?php echo esc_url( $gh_durl( array( 'partner' => $gh_p['id'] ) ) ); ?>" class="gh-form gh-edit">
		<?php echo GH_Coordinators::action_fields( 'd_partner_save', $gh_p['id'] ); ?>
		<?php foreach ( array( 'd_partner_show', 'd_partner_hide', 'd_partner_delete' ) as $a ) : ?><input type="hidden" name="_ghnonce_<?php echo esc_attr( $a ); ?>" value="<?php echo esc_attr( wp_create_nonce( 'gh_coord_' . $a ) ); ?>"><?php endforeach; ?>
		<fieldset class="gh-step"><legend>Company</legend>
			<div class="gh-grid">
				<?php foreach ( array( 'company' => 'Company name', 'website' => 'Website', 'contact_name' => 'Contact person', 'position' => 'Position', 'contact_email' => 'Email', 'contact_phone' => 'Phone' ) as $k => $l ) : ?>
				<div class="gh-field"><label for="pa-<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $l ); ?></label><input id="pa-<?php echo esc_attr( $k ); ?>" name="<?php echo esc_attr( $k ); ?>" type="text" value="<?php echo esc_attr( $gh_v( $k ) ); ?>"><?php echo GH_Partners::error( $k ); ?></div>
				<?php endforeach; ?>
			</div>
			<div class="gh-field" style="margin-top:14px"><label for="pa-msg">Their message</label><textarea id="pa-msg" name="message" rows="3"><?php echo esc_textarea( $gh_v( 'message' ) ); ?></textarea></div>
		</fieldset>
		<fieldset class="gh-step"><legend>Offer and rules</legend>
			<p class="gh-muted">Leave the offer empty to list the company as a supporter without one.</p>
			<?php include GH_DIR . 'templates/parts/partner-fields.php'; ?>
		</fieldset>
		<div class="gh-field"><label for="pa-note">Private notes <span class="gh-hint">Only District admins see these</span></label><textarea id="pa-note" name="admin_note" rows="3" maxlength="2000"><?php echo esc_textarea( $gh_v( 'admin_note' ) ); ?></textarea></div>
		<label class="gh-check" style="margin-top:16px"><input type="checkbox" name="agreed" value="1" <?php checked( ! empty( GH_Partners::$old['agreed'] ) ); ?>> <span>The company has agreed in writing to be named, and to the offer and rules above.</span></label>
		<?php echo GH_Partners::error( 'agreed' ); ?>
		<div class="gh-edit__buttons">
			<?php if ( 'live' !== $gh_p['status'] ) : ?><button type="submit" class="gh-btn gh-btn--small">Save</button><?php endif; ?>
			<button type="submit" class="gh-btn gh-btn--gold" name="gh_do" value="d_partner_show"><?php echo 'live' === $gh_p['status'] ? 'Save and update the partners page' : 'Show on the partners page'; ?></button>
			<?php if ( 'hidden' !== $gh_p['status'] ) : ?><button type="submit" class="gh-btn gh-btn--small gh-btn--ghost" name="gh_do" value="d_partner_hide">Hide</button><?php endif; ?>
			<button type="submit" class="gh-btn gh-btn--small gh-btn--ghost" name="gh_do" value="d_partner_delete" onclick="return confirm('Permanently delete this company and its details?');">Delete</button>
		</div>
	</form>
	<?php
	return;
endif;
$gh_all = GH_Partners::all();
?>
<h3 class="gh-coord__h" id="gh-partners">Partners</h3>
<p class="gh-muted">Companies that registered interest on the <a href="<?php echo esc_url( GH_Partners::url() ); ?>" target="_blank" rel="noopener">partners page</a>. Nothing about a company shows there until you've checked it.</p>
<div class="gh-scroll">
	<table class="gh-tbl">
		<thead><tr><th>Company</th><th>Offer</th><th>Status</th><th></th></tr></thead>
		<tbody>
		<?php if ( ! $gh_all ) : ?><tr><td colspan="4">No companies yet.</td></tr><?php endif; ?>
		<?php foreach ( $gh_all as $p ) : ?>
			<tr><td><strong><?php echo esc_html( $p['company'] ); ?></strong><br><small><?php echo esc_html( $p['contact_name'] ); ?> · <a href="mailto:<?php echo esc_attr( $p['contact_email'] ); ?>"><?php echo esc_html( $p['contact_email'] ); ?></a></small></td>
				<td><?php echo '' !== $p['offer_title'] ? esc_html( $p['offer_title'] . ( $p['badge_level'] ? ' (' . GH_Badges::name( $p['badge_level'] ) . ')' : '' ) ) . ( $p['ended'] ? ' <span class="gh-badge is-grey">Ended</span>' : '' ) : '<span class="gh-muted">Interest only</span>'; ?></td>
				<td><span class="gh-badge <?php echo esc_attr( $gh_cl[ $p['status'] ] ?? 'is-grey' ); ?>"><?php echo esc_html( $gh_st[ $p['status'] ] ?? $p['status'] ); ?></span></td>
				<td><a class="gh-btn gh-btn--small" href="<?php echo esc_url( $gh_durl( array( 'partner' => $p['id'] ) ) ); ?>">Open</a></td></tr>
		<?php endforeach; ?>
		</tbody>
	</table>
</div>
