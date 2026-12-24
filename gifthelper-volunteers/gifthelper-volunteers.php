<?php
/**
 * Plugin Name:       Gift Helper – Rotary Volunteer Sign-up
 * Plugin URI:        https://www.gifthelper.co.za
 * Description:       Volunteer sign-up for Rotary District 9370 events. Clubs request an event page, the District approves it, and each event gets its own short address (e.g. /kloof1) with roles, shifts, a roster, confirmation emails and appeals to past volunteers.
 * Version:           2.1.0
 * Author:            Rotary District 9370
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * License:           GPL-2.0-or-later
 * Text Domain:       gifthelper
 * Update URI:        https://github.com/ColinHegter/gifthelper-volunteers
 */

defined( 'ABSPATH' ) || exit;

define( 'GH_VERSION', '2.1.0' );
define( 'GH_FILE', __FILE__ );
define( 'GH_DIR', plugin_dir_path( __FILE__ ) );
define( 'GH_URL', plugin_dir_url( __FILE__ ) );

require_once GH_DIR . 'includes/class-gh-config.php';
require_once GH_DIR . 'includes/class-gh-install.php';
require_once GH_DIR . 'includes/class-gh-events.php';
require_once GH_DIR . 'includes/class-gh-data.php';
require_once GH_DIR . 'includes/class-gh-badges.php';
require_once GH_DIR . 'includes/class-gh-mailer.php';
require_once GH_DIR . 'includes/class-gh-promo.php';
require_once GH_DIR . 'includes/class-gh-form.php';
require_once GH_DIR . 'includes/class-gh-request.php';
require_once GH_DIR . 'includes/class-gh-partners.php';
require_once GH_DIR . 'includes/class-gh-router.php';
require_once GH_DIR . 'includes/class-gh-xlsx.php';
require_once GH_DIR . 'includes/class-gh-roster-pdf.php';
require_once GH_DIR . 'includes/class-gh-public-roster.php';
require_once GH_DIR . 'includes/class-gh-admin.php';
require_once GH_DIR . 'includes/class-gh-coordinators.php';
require_once GH_DIR . 'includes/class-gh-updater.php';

register_activation_hook( __FILE__, array( 'GH_Install', 'activate' ) );

add_action(
	'plugins_loaded',
	function () {
		GH_Install::maybe_upgrade();
		GH_Router::init();
		GH_Admin::init();
		GH_Coordinators::init();
		GH_Public_Roster::init();
		GH_Updater::init();
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	function ( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=gh-settings' ) ) . '">Settings</a>' );
		return $links;
	}
);
