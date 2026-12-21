<?php
/**
 * Self-updates from GitHub releases.
 *
 * Each release on https://github.com/ColinHegter/gifthelper-volunteers has a tag such as "v1.3.0"
 * and an attached asset named "gifthelper-volunteers.zip" (with a top folder "gifthelper-volunteers").
 * WordPress then offers the update on the Plugins page and can install it automatically.
 */

defined( 'ABSPATH' ) || exit;

class GH_Updater {

	const REPO      = 'ColinHegter/gifthelper-volunteers';
	const ASSET     = 'gifthelper-volunteers.zip';
	const CACHE_KEY = 'gh_updater_release';

	public static function init() {
		add_filter( 'pre_set_site_transient_update_plugins', array( __CLASS__, 'check' ) );
		add_filter( 'plugins_api', array( __CLASS__, 'info' ), 20, 3 );
		add_action( 'upgrader_process_complete', array( __CLASS__, 'clear' ), 10, 0 );
		add_filter( 'plugin_row_meta', array( __CLASS__, 'row_meta' ), 10, 2 );
		add_action( 'admin_post_gh_check_updates', array( __CLASS__, 'check_now' ) );
	}

	private static function basename() {
		return plugin_basename( GH_FILE );
	}

	/** Latest release: array( version, package, notes, published, url ) or null. Cached for 6 hours. */
	public static function release( $force = false ) {
		$cached = get_site_transient( self::CACHE_KEY );
		if ( ! $force && is_array( $cached ) ) {
			return $cached['version'] ? $cached : null;
		}
		$res = wp_remote_get(
			'https://api.github.com/repos/' . self::REPO . '/releases/latest',
			array(
				'timeout' => 10,
				'headers' => array(
					'Accept'     => 'application/vnd.github+json',
					'User-Agent' => 'gifthelper-volunteers/' . GH_VERSION . '; ' . home_url(),
				),
			)
		);
		$out = array( 'version' => '', 'package' => '', 'notes' => '', 'published' => '', 'url' => '' );
		if ( ! is_wp_error( $res ) && 200 === (int) wp_remote_retrieve_response_code( $res ) ) {
			$j = json_decode( wp_remote_retrieve_body( $res ), true );
			if ( is_array( $j ) && empty( $j['draft'] ) && empty( $j['prerelease'] ) ) {
				foreach ( (array) ( $j['assets'] ?? array() ) as $a ) {
					if ( self::ASSET === ( $a['name'] ?? '' ) && ! empty( $a['browser_download_url'] ) ) {
						$out = array(
							'version'   => ltrim( (string) $j['tag_name'], 'vV' ),
							'package'   => (string) $a['browser_download_url'],
							'notes'     => (string) ( $j['body'] ?? '' ),
							'published' => (string) ( $j['published_at'] ?? '' ),
							'url'       => (string) ( $j['html_url'] ?? '' ),
						);
					}
				}
			}
		}
		// Cache failures for 1 hour so a GitHub hiccup doesn't slow every admin page.
		set_site_transient( self::CACHE_KEY, $out, $out['version'] ? 6 * HOUR_IN_SECONDS : HOUR_IN_SECONDS );
		return $out['version'] ? $out : null;
	}

	/** Adds our update to WordPress's list when GitHub has a newer version. */
	public static function check( $transient ) {
		if ( ! is_object( $transient ) ) {
			return $transient;
		}
		$r    = self::release();
		$item = (object) array(
			'id'           => 'github.com/' . self::REPO,
			'slug'         => 'gifthelper-volunteers',
			'plugin'       => self::basename(),
			'new_version'  => $r ? $r['version'] : GH_VERSION,
			'url'          => 'https://github.com/' . self::REPO,
			'package'      => $r ? $r['package'] : '',
			'requires'     => '5.8',
			'requires_php' => '7.4',
			'icons'        => array( 'default' => GH_URL . 'assets/logo-blue-gold.png' ),
		);
		if ( $r && version_compare( $r['version'], GH_VERSION, '>' ) ) {
			$transient->response[ self::basename() ] = $item;
		} else {
			// Listing it under no_update is what lets WordPress show the "Enable auto-updates" link.
			unset( $transient->response[ self::basename() ] );
			$transient->no_update[ self::basename() ] = $item;
		}
		return $transient;
	}

	/** The "View details" popup on the Plugins and Updates screens. */
	public static function info( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || empty( $args->slug ) || 'gifthelper-volunteers' !== $args->slug ) {
			return $result;
		}
		$r = self::release();
		return (object) array(
			'name'          => 'Gift Helper – Rotary Volunteer Sign-up',
			'slug'          => 'gifthelper-volunteers',
			'version'       => $r ? $r['version'] : GH_VERSION,
			'author'        => 'Rotary District 9370',
			'homepage'      => 'https://www.gifthelper.co.za',
			'requires'      => '5.8',
			'requires_php'  => '7.4',
			'last_updated'  => $r ? $r['published'] : '',
			'download_link' => $r ? $r['package'] : '',
			'sections'      => array(
				'description' => 'Volunteer sign-up for Rotary District 9370 events: club event requests and approval, event pages with roles and shifts, coordinator tools, rosters and appeals to past volunteers.',
				'changelog'   => $r && $r['notes'] ? wpautop( esc_html( $r['notes'] ) ) : 'See the release notes on GitHub.',
			),
		);
	}

	public static function clear() {
		delete_site_transient( self::CACHE_KEY );
	}

	public static function row_meta( $links, $file ) {
		if ( self::basename() === $file && current_user_can( 'update_plugins' ) ) {
			$links[] = '<a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=gh_check_updates' ), 'gh_check_updates' ) ) . '">Check for updates</a>';
		}
		return $links;
	}

	/** "Check for updates" link: asks GitHub now instead of waiting for the next scheduled check. */
	public static function check_now() {
		if ( ! current_user_can( 'update_plugins' ) ) {
			wp_die( 'You do not have permission to do this.', 403 );
		}
		check_admin_referer( 'gh_check_updates' );
		self::release( true );
		delete_site_transient( 'update_plugins' );
		wp_update_plugins();
		wp_safe_redirect( admin_url( 'plugins.php?plugin_status=all' ) );
		exit;
	}
}
