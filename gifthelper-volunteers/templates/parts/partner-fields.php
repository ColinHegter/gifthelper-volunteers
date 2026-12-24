<?php
/**
 * Offer fields, shared by the public form and the District tab.
 *
 * @var array $gh_p Saved partner, or an empty array.
 */

defined( 'ABSPATH' ) || exit;
$gh_f = function ( $k, $d = '' ) use ( $gh_p ) {
	return GH_Partners::val( $k, $gh_p, $d );
};
$gh_q = (int) $gh_f( 'quantity' );
?>
<div class="gh-grid">
	<div class="gh-field"><label for="gh-otitle">The offer</label><input id="gh-otitle" name="offer_title" type="text" maxlength="150" placeholder="e.g. R50 voucher, free coffee, 20% off a weekend stay" value="<?php echo esc_attr( $gh_f( 'offer_title' ) ); ?>"><?php echo GH_Partners::error( 'offer_title' ); // phpcs:ignore ?></div>
	<div class="gh-field"><label for="gh-olevel">Badge that earns it</label>
		<select id="gh-olevel" name="badge_level">
			<option value="0">Not decided yet</option>
			<?php foreach ( GH_Badges::names() as $n => $name ) : ?><option value="<?php echo (int) $n; ?>" <?php selected( (int) $gh_f( 'badge_level' ), $n ); ?>><?php echo esc_html( $n . ' event' . ( 1 === $n ? '' : 's' ) . ' – ' . $name ); ?></option><?php endforeach; ?>
		</select><?php echo GH_Partners::error( 'badge_level' ); // phpcs:ignore ?></div>
</div>
<div class="gh-field" style="margin-top:14px"><label for="gh-odet">What the volunteer gets <span class="gh-hint">Optional</span></label><textarea id="gh-odet" name="offer_details" rows="3" maxlength="1000"><?php echo esc_textarea( $gh_f( 'offer_details' ) ); ?></textarea></div>
<div class="gh-grid" style="margin-top:14px">
	<div class="gh-field"><label for="gh-oarea">Where it can be used</label>
		<select id="gh-oarea" name="area_type"><?php foreach ( GH_Partners::areas() as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $gh_f( 'area_type', 'national' ), $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select></div>
	<div class="gh-field"><label for="gh-oareat">Which provinces, towns or event? <span class="gh-hint">If not national</span></label><input id="gh-oareat" name="area_text" type="text" maxlength="200" value="<?php echo esc_attr( $gh_f( 'area_text' ) ); ?>"><?php echo GH_Partners::error( 'area_text' ); // phpcs:ignore ?></div>
	<div class="gh-field"><label for="gh-ofrom">First day <span class="gh-hint">Optional</span></label><input id="gh-ofrom" name="starts_on" type="date" value="<?php echo esc_attr( $gh_f( 'starts_on' ) ); ?>"><?php echo GH_Partners::error( 'starts_on' ); // phpcs:ignore ?></div>
	<div class="gh-field"><label for="gh-oto">Last day <span class="gh-hint">Optional</span></label><input id="gh-oto" name="ends_on" type="date" value="<?php echo esc_attr( $gh_f( 'ends_on' ) ); ?>"><?php echo GH_Partners::error( 'ends_on' ); // phpcs:ignore ?></div>
	<div class="gh-field"><label for="gh-oqty">How many are available? <span class="gh-hint">Leave empty for no limit</span></label><input id="gh-oqty" name="quantity" type="number" min="1" step="1" value="<?php echo $gh_q ? (int) $gh_q : ''; ?>"></div>
	<div class="gh-field"><label for="gh-oprov">Provided by <span class="gh-hint">If it comes from a supplier or brand</span></label><input id="gh-oprov" name="provider" type="text" maxlength="150" value="<?php echo esc_attr( $gh_f( 'provider' ) ); ?>"></div>
	<div class="gh-field"><label for="gh-ocodes">Can you issue single-use codes?</label>
		<select id="gh-ocodes" name="own_codes"><option value="">Please choose</option><?php foreach ( GH_Partners::code_answers() as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $gh_f( 'own_codes' ), $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select>
		<small class="gh-muted">A code that works once can't be shared and claimed by several people.</small></div>
</div>
<div class="gh-field" style="margin-top:14px"><label for="gh-olimits">Other conditions, one per line <span class="gh-hint">Optional</span></label><textarea id="gh-olimits" name="limits" rows="3" maxlength="1000" placeholder="e.g. Minimum spend R200&#10;Over 18s only&#10;Not valid in school holidays"><?php echo esc_textarea( $gh_f( 'limits' ) ); ?></textarea></div>
