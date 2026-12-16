<?php
/**
 * HTML thank-you email. Table layout and inline styles so it renders in Gmail and Outlook.
 *
 * @var array    $d      Volunteer data.
 * @var string[] $dates  Long date labels.
 * @var string[] $shifts Shift labels.
 * @var string   $venue  Venue name.
 */

defined( 'ABSPATH' ) || exit;
$blue = '#17458F';
$gold = '#F7A81B';
$red  = '#C8102E';
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Thank you for volunteering</title></head>
<body style="margin:0;padding:0;background:#f3f5f9;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f5f9;">
<tr><td align="center" style="padding:24px 12px;">
	<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;font-family:'Open Sans',Arial,Helvetica,sans-serif;color:#1f2a44;">
		<tr><td style="background:<?php echo $blue; ?>;padding:24px 28px;border-bottom:6px solid <?php echo $gold; ?>;">
			<img src="<?php echo esc_url( GH_URL . 'assets/logo-white-gold.png' ); ?>" width="220" alt="Rotary Club of Kloof" style="display:block;width:220px;max-width:100%;height:auto;border:0;">
		</td></tr>
		<tr><td style="background:<?php echo $red; ?>;height:6px;line-height:6px;font-size:0;">&nbsp;</td></tr>
		<tr><td style="padding:32px 28px 8px;">
			<h1 style="margin:0 0 16px;font-size:26px;line-height:1.25;color:<?php echo $blue; ?>;">Thank you for volunteering, <?php echo esc_html( $d['first_name'] ); ?>! 🎁</h1>
			<p style="margin:0 0 16px;font-size:16px;line-height:1.6;">Thank you for offering to volunteer with the Rotary Club of Kloof at our Christmas gift-wrapping station at <strong><?php echo esc_html( $venue ); ?></strong>. Your kindness will help us raise funds for people in need in our community.</p>
			<p style="margin:0 0 8px;font-size:16px;line-height:1.6;">Here's what you told us:</p>
		</td></tr>
		<tr><td style="padding:0 28px;">
			<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#fff8e8;border:1px solid #f6d58f;border-radius:10px;">
				<tr><td style="padding:16px 20px;font-size:15px;line-height:1.6;">
					<strong style="color:<?php echo $blue; ?>;">Dates you're available</strong><br>
					<?php echo implode( '<br>', array_map( 'esc_html', $dates ) ); ?>
				</td></tr>
				<tr><td style="padding:0 20px 16px;font-size:15px;line-height:1.6;">
					<strong style="color:<?php echo $blue; ?>;">Shifts that suit you</strong><br>
					<?php echo implode( '<br>', array_map( 'esc_html', $shifts ) ); ?>
				</td></tr>
			</table>
		</td></tr>
		<tr><td style="padding:24px 28px 8px;">
			<h2 style="margin:0 0 8px;font-size:18px;color:<?php echo $blue; ?>;">What happens next?</h2>
			<p style="margin:0 0 16px;font-size:16px;line-height:1.6;">A member of the Rotary Club of Kloof will contact you to confirm your dates, shifts and any other details.</p>
			<p style="margin:0 0 16px;font-size:15px;line-height:1.6;color:#4a5570;">As a reminder, this is a voluntary community service: no Rotary member or volunteer is paid, and 100% of the funds raised go to community projects in our area.</p>
			<p style="margin:0 0 16px;font-size:15px;line-height:1.6;color:#4a5570;">If anything changes, or you would like us to update or remove your details, just reply to this email.</p>
			<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef4ff;border-radius:10px;margin:0 0 20px;">
				<tr><td style="padding:16px 20px;font-size:15px;line-height:1.6;">
					<strong style="color:<?php echo $blue; ?>;">Know someone who'd love to help?</strong><br>
					The more Upper Highway elves we have, the more we can raise. Please invite friends, family and neighbours to sign up at <a href="<?php echo esc_url( GH_Promo::site_url() ); ?>" style="color:<?php echo $blue; ?>;"><?php echo esc_html( GH_Promo::short_url() ); ?></a>.<br>
					<a href="<?php echo esc_url( GH_Promo::share_links()['whatsapp'][1] ); ?>" style="display:inline-block;margin-top:10px;background:#25D366;color:#ffffff;text-decoration:none;font-weight:bold;padding:9px 18px;border-radius:999px;">Share on WhatsApp</a>
				</td></tr>
			</table>
			<p style="margin:0 0 28px;font-size:16px;line-height:1.6;">With warm festive wishes,<br><strong>Rotary Club of Kloof</strong></p>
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
