<?php
/**
 * District 9370 home page: introduction and current events looking for volunteers.
 */

defined( 'ABSPATH' ) || exit;
$gh_events    = GH_Events::current();
$gh_title     = (string) GH_Config::get( 'home_title' );
$gh_doc_title = $gh_title . ' – Rotary District 9370';
$gh_desc      = 'Volunteer opportunities with Rotary clubs in District 9370. Choose an event, pick the days and times that suit you, and the club will be in touch.';
$gh_meta      = GH_Router::meta_tags( $gh_doc_title, $gh_desc, home_url( '/' ), GH_URL . 'assets/district-logo.png', 460, 178 );
$gh_logo      = GH_URL . 'assets/district-logo.png';
$gh_logo_alt  = 'Rotary District 9370';
$gh_cta_url   = $gh_events ? '#gh-events' : '';
$gh_cta_label = 'See events';
include GH_DIR . 'templates/parts/head.php';
?>
	<section class="gh-hero gh-hero--home" aria-labelledby="gh-hero-title">
		<div class="gh-wrap gh-hero__inner gh-hero__inner--single">
			<div class="gh-hero__text">
				<p class="gh-eyebrow">Rotary District 9370 · Gift Helper</p>
				<h1 id="gh-hero-title"><?php echo esc_html( $gh_title ); ?></h1>
				<div class="gh-hero__lead"><?php echo GH_Config::paras( GH_Config::get( 'home_intro' ) ); // phpcs:ignore ?></div>
				<?php if ( $gh_events ) : ?><p><a class="gh-btn gh-btn--gold" href="#gh-events">Find an event</a></p><?php endif; ?>
			</div>
		</div>
		<svg class="gh-hero__edge" viewBox="0 0 1440 60" preserveAspectRatio="none" aria-hidden="true"><path d="M0 60V30c120 20 240 30 360 18S600 0 720 6s240 40 360 42 240-18 360-24v36z"/></svg>
	</section>

	<section class="gh-events gh-wrap" id="gh-events" aria-labelledby="gh-events-title">
		<h2 id="gh-events-title" class="gh-section-title">Events looking for volunteers</h2>
		<?php if ( ! $gh_events ) : ?>
			<div class="gh-empty">
				<p><strong>There are no events looking for volunteers right now.</strong></p>
				<p>Please check back soon. New events are added by Rotary clubs across the District.</p>
			</div>
		<?php else : ?>
			<div class="gh-cards">
				<?php
				foreach ( $gh_events as $e ) :
					$gh_gaps = GH_Data::gaps( $e );
					$gh_need = array_sum( array_column( $gh_gaps, 'need' ) );
					?>
					<article class="gh-ecard">
						<a class="gh-ecard__img" href="<?php echo esc_url( $e['url'] ); ?>" tabindex="-1" aria-hidden="true">
							<?php if ( $e['social'] ) : ?>
								<img src="<?php echo esc_url( $e['social'] ); ?>" alt="" loading="lazy">
							<?php else : ?>
								<span class="gh-ecard__noimg"><?php if ( $e['club']['logo'] ) : ?><img src="<?php echo esc_url( $e['club']['logo'] ); ?>" alt="" loading="lazy"><?php endif; ?></span>
							<?php endif; ?>
						</a>
						<div class="gh-ecard__body">
							<p class="gh-ecard__club">
								<?php if ( $e['club']['logo'] ) : ?><img src="<?php echo esc_url( $e['club']['logo'] ); ?>" alt="" class="gh-ecard__logo"><?php endif; ?>
								<?php echo esc_html( $e['club']['name'] ); ?>
							</p>
							<h3 class="gh-ecard__title"><a href="<?php echo esc_url( $e['url'] ); ?>"><?php echo esc_html( $e['title'] ); ?></a></h3>
							<p class="gh-ecard__meta">📅 <?php echo esc_html( $e['dates'] ); ?><?php if ( $e['venue'] ) : ?><br>📍 <?php echo esc_html( $e['venue'] . ( $e['area'] ? ', ' . $e['area'] : '' ) ); ?><?php endif; ?></p>
							<p class="gh-ecard__desc"><?php echo esc_html( wp_trim_words( (string) $e['description'], 28 ) ); ?></p>
							<?php if ( $gh_need ) : ?><p class="gh-ecard__need"><?php echo (int) $gh_need; ?> more volunteer place<?php echo 1 === $gh_need ? '' : 's'; ?> to fill</p><?php endif; ?>
							<a class="gh-btn gh-btn--gold gh-btn--small" href="<?php echo esc_url( $e['url'] ); ?>"><?php echo $e['open'] ? 'Volunteer' : 'See details'; ?></a>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</section>

	<section class="gh-about" aria-labelledby="gh-how-title">
		<div class="gh-wrap">
			<h2 id="gh-how-title" class="gh-section-title">How it works</h2>
			<div class="gh-about__grid">
				<div class="gh-about__card"><h3>1. Choose an event</h3><p>Pick an event near you that you'd like to help with.</p></div>
				<div class="gh-about__card gh-about__card--gold"><h3>2. Pick your times</h3><p>Tick the days, times and roles that suit you. It takes about two minutes.</p></div>
				<div class="gh-about__card"><h3>3. The club confirms</h3><p>The Rotary club running the event contacts you to confirm your shifts.</p></div>
			</div>
		</div>
	</section>

	<section class="gh-clubs-cta">
		<div class="gh-wrap gh-clubs-cta__inner">
			<div>
				<h2>Is your Rotary club running an event?</h2>
				<p>Any Rotary, Rotaract or Interact club in District 9370 can get its own volunteer page with online sign-up, rosters and ready-made WhatsApp messages. It's free for all Rotary, Rotaract and Interact clubs in District 9370.</p>
			</div>
			<a class="gh-btn gh-btn--gold" href="<?php echo esc_url( home_url( '/new-event' ) ); ?>">Request a volunteer page</a>
		</div>
	</section>
<?php include GH_DIR . 'templates/parts/foot.php'; ?>
