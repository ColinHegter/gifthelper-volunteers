<?php
/**
 * Database table, capability, coordinator role and the sign-up page.
 */

defined( 'ABSPATH' ) || exit;

class GH_Install {

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'gh_volunteers';
	}

	public static function activate() {
		self::create_table();
		self::add_roles();
		self::create_page();
		update_option( 'gh_db_version', GH_VERSION );
	}

	public static function maybe_upgrade() {
		if ( get_option( 'gh_db_version' ) !== GH_VERSION ) {
			self::create_table();
			self::add_roles();
			update_option( 'gh_db_version', GH_VERSION );
		}
	}

	private static function create_table() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table   = self::table();
		$charset = $wpdb->get_charset_collate();
		$sql     = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			created_at datetime NOT NULL,
			updated_at datetime NULL,
			first_name varchar(100) NOT NULL,
			last_name varchar(100) NOT NULL,
			age_group varchar(20) NOT NULL,
			gender varchar(20) NOT NULL,
			email varchar(190) NOT NULL,
			phone varchar(40) NOT NULL,
			shifts varchar(100) NOT NULL,
			dates text NOT NULL,
			notes text NULL,
			volunteer_ack tinyint(1) NOT NULL DEFAULT 0,
			privacy_ack tinyint(1) NOT NULL DEFAULT 0,
			guardian_ack tinyint(1) NOT NULL DEFAULT 0,
			email_sent tinyint(1) NOT NULL DEFAULT 0,
			status varchar(20) NOT NULL DEFAULT 'active',
			status_changed_at datetime NULL,
			confirmed tinyint(1) NOT NULL DEFAULT 0,
			confirmed_slots text NULL,
			confirm_sent_at datetime NULL,
			confirm_sent_slots text NULL,
			review_flag tinyint(1) NOT NULL DEFAULT 0,
			coord_notes text NULL,
			PRIMARY KEY  (id),
			KEY email (email)
		) {$charset};";
		dbDelta( $sql );
	}

	private static function add_roles() {
		$admin = get_role( 'administrator' );
		if ( $admin && ! $admin->has_cap( GH_Config::CAP ) ) {
			$admin->add_cap( GH_Config::CAP );
		}
		if ( ! get_role( 'gh_coordinator' ) ) {
			add_role(
				'gh_coordinator',
				'Volunteer Coordinator',
				array(
					'read'          => true,
					GH_Config::CAP  => true,
				)
			);
		}
	}

	/** Creates the "Volunteer Sign-up" page on first activation and links it in settings. */
	private static function create_page() {
		$opts = get_option( 'gh_settings', array() );
		$opts = is_array( $opts ) ? $opts : array();
		if ( ! empty( $opts['page_id'] ) && get_post( $opts['page_id'] ) ) {
			return;
		}
		$page_id = wp_insert_post(
			array(
				'post_title'   => 'Volunteer Sign-up',
				'post_name'    => 'volunteer',
				'post_content' => '[gifthelper_volunteer_form]',
				'post_status'  => 'publish',
				'post_type'    => 'page',
			)
		);
		if ( $page_id && ! is_wp_error( $page_id ) ) {
			$opts['page_id'] = (int) $page_id;
			update_option( 'gh_settings', $opts );
		}
	}
}
