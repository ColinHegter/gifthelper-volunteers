<?php
/**
 * The thank-you partner programme, the partners and the rules of their offers (/partners).
 */

defined( 'ABSPATH' ) || exit;
$gh_live      = GH_Partners::all( 'live' );
$gh_offers    = array_values( array_filter( $gh_live, function ( $p ) { return $p['has_offer']; } ) );
usort( $gh_offers, function ( $a, $b ) { return $a['badge_level'] - $b['badge_level']; } );
$gh_doc_title = 'Partners – Rotary District 9370';
$gh_desc      = 'A new initiative to encourage more people to volunteer in their communities. Companies are invited to help launch it and shape it.';
$gh_meta      = GH_Router::meta_tags( $gh_doc_title, $gh_desc, GH_Partners::url(), GH_URL . 'assets/district-logo.png', 460, 178 );
$gh_logo      = GH_URL . 'assets/district-logo.png';
$gh_logo_alt  = 'Rotary District 9370';
$gh_cta_url   = GH_Partners::url( true );
$gh_cta_label = 'Register interest';
include GH_DIR . 'templates/parts/head.php';
?>
	<section class="gh-hero gh-hero--home" aria-labelledby="gh-hero-title">
		<div class="gh-wrap gh-hero__inner gh-hero__inner--single">
			<div class="gh-hero__text">
				<p class="gh-eyebrow">A new initiative · Gift Helper</p>
				<h1 id="gh-hero-title">Help us grow volunteering</h1>
				<div class="gh-hero__lead">
					<p>We want more people to give a few hours to a community project, enjoy it, and come back for the next one.</p>
					<p>Gift Helper thanks volunteers with a badge for every event they help at. We're inviting companies to help us launch the idea and grow it.</p>
				</div>
				<p><a class="gh-btn gh-btn--gold" href="<?php echo esc_url( GH_Partners::url( true ) ); ?>">Register your interest</a></p>
			</div>
		</div>
		<svg class="gh-hero__edge" viewBox="0 0 1440 60" preserveAspectRatio="none" aria-hidden="true"><path d="M0 60V30c120 20 240 30 360 18S600 0 720 6s240 40 360 42 240-18 360-24v36z"/></svg>
	</section>

	<section class="gh-wrap gh-pbadges" aria-labelledby="gh-pb-title">
		<h2 id="gh-pb-title" class="gh-section-title">Ten badges, one for each event</h2>
		<p class="gh-section-lead">Someone helps once and earns a Pixie badge. The next event brings the next badge. Each return visit is more hands for a school, a park, a race or a family in need.</p>
		<ul class="gh-pbadges__row">
			<?php foreach ( GH_Badges::names() as $n => $name ) : ?>
			<li><img src="<?php echo esc_url( GH_Badges::image( $n, true ) ); ?>" alt="" width="96" height="96"><strong><?php echo esc_html( $name ); ?></strong><small><?php echo (int) $n; ?> event<?php echo 1 === $n ? '' : 's'; ?></small></li>
			<?php endforeach; ?>
		</ul>
	</section>

	<section class="gh-about gh-about--plain" aria-labelledby="gh-ph-title">
		<div class="gh-wrap">
			<h2 id="gh-ph-title" class="gh-section-title">How a partner can help</h2>
			<p class="gh-section-lead">A thank-you from a company people know tells volunteers that their time matters. Join us at the start and help decide how it works.</p>
			<div class="gh-about__grid">
				<div class="gh-about__card"><h3>1. Show interest</h3><p>Tell us you like the idea. You don't need an offer in mind.</p></div>
				<div class="gh-about__card gh-about__card--gold"><h3>2. Shape it with us</h3><p>We talk about what would encourage volunteers and what suits your company.</p></div>
				<div class="gh-about__card"><h3>3. Thank volunteers</h3><p>If it's a good fit, add a voucher, special offer or experience to a badge. You set the conditions.</p></div>
			</div>
		</div>
	</section>

	<section class="gh-wrap gh-partners" id="gh-offers" aria-labelledby="gh-pl-title">
		<h2 id="gh-pl-title" class="gh-section-title">Our partners</h2>
		<?php if ( ! $gh_live ) : ?>
			<div class="gh-empty">
				<p><strong>We're inviting our first partners now.</strong></p>
				<p>The companies that join will be listed here, with the rules of each offer.</p>
				<p><a class="gh-btn gh-btn--gold" href="<?php echo esc_url( GH_Partners::url( true ) ); ?>">Register your interest</a></p>
			</div>
		<?php else : ?>
			<div class="gh-plist">
			<?php foreach ( array_merge( $gh_offers, array_filter( $gh_live, function ( $p ) { return ! $p['has_offer']; } ) ) as $p ) : ?>
				<article class="gh-pcard">
					<div class="gh-pcard__top">
						<?php if ( $p['logo'] ) : ?><img class="gh-pcard__logo" src="<?php echo esc_url( $p['logo'] ); ?>" alt=""><?php endif; ?>
						<h3><?php if ( $p['website'] ) : ?><a href="<?php echo esc_url( $p['website'] ); ?>" target="_blank" rel="noopener nofollow"><?php echo esc_html( $p['company'] ); ?></a><?php else : echo esc_html( $p['company'] ); endif; ?></h3>
					</div>
					<?php if ( $p['has_offer'] ) : ?>
						<div class="gh-pcard__offer">
							<img src="<?php echo esc_url( GH_Badges::image( $p['badge_level'], true ) ); ?>" alt="" width="72" height="72">
							<p><strong><?php echo esc_html( $p['offer_title'] ); ?></strong></p>
						</div>
						<?php echo GH_Config::paras( $p['offer_details'] ); // phpcs:ignore ?>
						<h4>Rules</h4>
						<ul><?php foreach ( GH_Partners::rules( $p ) as $l ) : ?><li><?php echo esc_html( $l ); ?></li><?php endforeach; ?></ul>
					<?php else : ?>
						<p>Supporting volunteering in our communities.</p>
					<?php endif; ?>
				</article>
			<?php endforeach; ?>
			</div>
			<?php if ( $gh_offers ) : ?><p class="gh-muted gh-center">Each offer is provided by the partner, not by Rotary, and is subject to the partner's own terms. Volunteers' personal details are never given to partners.</p><?php endif; ?>
		<?php endif; ?>
	</section>
<?php include GH_DIR . 'templates/parts/foot.php'; ?>
