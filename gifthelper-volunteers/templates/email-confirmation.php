<?php
/**
 * HTML confirmation email sent by a coordinator. Table layout and inline styles for Gmail and Outlook.
 *
 * @var array  $r        Volunteer row (decorated).
 * @var array  $sessions Long date label => shift labels.
 * @var array  $contact  name, phone, email.
 * @var string $venue    Venue name.
 */

defined( 'ABSPATH' ) || exit;
$blue = '#17458F';
$gold = '#F7A81B';
$red  = '#C8102E';
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>You're confirmed</title></head>
<body style="margin:0;padding:0;background:#f3f5f9;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f5f9;">
<tr><td align="center" style="padding:24px 12px;">
	<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;font-family:'Open Sans',Arial,Helvetica,sans-serif;color:#1f2a44;">
		<tr><td style="background:<?php echo $blue; ?>;padding:24px 28px;border-bottom:6px solid <?php echo $gold; ?>;">
			<img src="<?php echo esc_url( GH_URL . 'assets/logo-white-gold.png' ); ?>" width="220" alt="Rotary Club of Kloof" style="display:block;width:220px;max-width:100%;height:auto;border:0;">
		</td></tr>
		<tr><td style="background:<?php echo $red; ?>;height:6px;line-height:6px;font-size:0;">&nbsp;</td></tr>
		<tr><td style="padding:32px 28px 8px;">
			<h1 style="margin:0 0 16px;font-size:26px;line-height:1.25;color:<?php echo $blue; ?>;">You're confirmed, <?php echo esc_html( $r['first_name'] ); ?>! 🎄</h1>
			<p style="margin:0 0 16px;font-size:16px;line-height:1.6;">Thank you for volunteering with the Rotary Club of Kloof at our Christmas Gift Wrapping stand at <strong><?php echo esc_html( $venue ); ?></strong>. We're pleased to confirm you for the following sessions:</p>
		</td></tr>
		<tr><td style="padding:0 28px;">
			<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#fff8e8;border:1px solid #f6d58f;border-radius:10px;">
				<?php foreach ( $sessions as $date => $shifts ) : ?>
				<tr><td style="padding:12px 20px 0;font-size:15px;line-height:1.6;">
					<strong style="color:<?php echo $blue; ?>;"><?php echo esc_html( $date ); ?></strong><br>
					<?php echo implode( '<br>', array_map( 'esc_html', $shifts ) ); ?>
				</td></tr>
				<?php endforeach; ?>
				<tr><td style="height:12px;line-height:12px;font-size:0;">&nbsp;</td></tr>
			</table>
		</td></tr>
		<tr><td style="padding:24px 28px 8px;">
			<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#fdecef;border-left:5px solid <?php echo $red; ?>;border-radius:8px;">
				<tr><td style="padding:14px 18px;font-size:15px;line-height:1.6;color:#5a0a18;">
					<strong>If you can't make it:</strong> if you can no longer attend any of these sessions, for any reason, please let us know as soon as possible so we can arrange cover. You can reply to this email or contact your coordinator directly.
				</td></tr>
			</table>
		</td></tr>
		<tr><td style="padding:16px 28px 8px;">
			<h2 style="margin:0 0 6px;font-size:18px;color:<?php echo $blue; ?>;">Your coordinator</h2>
			<p style="margin:0 0 16px;font-size:16px;line-height:1.6;">
				<strong><?php echo esc_html( $contact['name'] ); ?></strong>
				<?php if ( $contact['phone'] ) : ?><br>📞 <a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $contact['phone'] ) ); ?>" style="color:<?php echo $blue; ?>;"><?php echo esc_html( $contact['phone'] ); ?></a><?php endif; ?>
				<?php if ( $contact['email'] ) : ?><br>✉️ <a href="mailto:<?php echo esc_attr( $contact['email'] ); ?>" style="color:<?php echo $blue; ?>;"><?php echo esc_html( $contact['email'] ); ?></a><?php endif; ?>
			</p>
			<p style="margin:0 0 16px;font-size:15px;line-height:1.6;color:#4a5570;">All donations received at the stand go 100% to Rotary Club of Kloof community projects. Thank you for giving your time to make this possible.</p>
			<p style="margin:0 0 28px;font-size:16px;line-height:1.6;">Warm regards,<br><strong><?php echo esc_html( $contact['name'] ); ?></strong><br>Rotary Club of Kloof</p>
		</td></tr>
		<tr><td style="background:<?php echo $blue; ?>;color:#ffffff;text-align:center;padding:18px 28px;font-size:14px;line-height:1.5;">
			<span style="color:<?php echo $gold; ?>;font-weight:bold;">Together we can make Christmas brighter!</span><br>
			<a href="https://www.gifthelper.co.za" style="color:#ffffff;">www.gifthelper.co.za</a>
		</td></tr>
	</table>
</td></tr>
</table>
</body>
</html>
