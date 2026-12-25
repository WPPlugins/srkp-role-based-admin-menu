<?php

/**
 * Fired during plugin activation
 *
 * @link       https://github.com/keshavsharma262001-ops
 * @since      1.0.0
 *
 * @package    Srkp_Role_Based_Admin_Menu
 * @subpackage Srkp_Role_Based_Admin_Menu/includes
 */

/**
 * Fired during plugin activation.
 *
 * This class defines all code necessary to run during the plugin's activation.
 *
 * @since      1.0.0
 * @package    Srkp_Role_Based_Admin_Menu
 * @subpackage Srkp_Role_Based_Admin_Menu/includes
 * @author     SRKP Team
 */
class Srkp_Role_Based_Admin_Menu_Activator {

	/**
	 * Default setup on plugin activation.
	 *
	 * @since    1.0.0
	 */
	public static function activate( $network_wide = false ) {
		if ( false === get_option( 'srkp_rbam_rules' ) ) {
			add_option( 'srkp_rbam_rules', array() );
		}

		if ( false === get_option( 'srkp_rbam_settings' ) ) {
			add_option(
				'srkp_rbam_settings',
				array(
					'protect_admin'       => '1',
					'block_direct_access' => '1',
				)
			);
		}

		// Install IP Security database tables and default settings (multisite aware).
		require_once SRKP_RBAM_PATH . 'includes/ip-security/class-srkp-rbam-ip-utils.php';
		require_once SRKP_RBAM_PATH . 'includes/ip-security/class-srkp-rbam-geo-data.php';
		require_once SRKP_RBAM_PATH . 'includes/ip-security/class-srkp-rbam-ip-security-db.php';

		if ( is_multisite() && $network_wide ) {
			$site_ids = get_sites( array( 'fields' => 'ids' ) );
			foreach ( $site_ids as $site_id ) {
				switch_to_blog( (int) $site_id );
				Srkp_RBAM_IP_Security_DB::install();
				self::schedule_maintenance_cron();
				restore_current_blog();
			}
		} else {
			Srkp_RBAM_IP_Security_DB::install();
			self::schedule_maintenance_cron();
		}
	}

	/**
	 * Ensure daily maintenance cron for IP Security is scheduled.
	 */
	private static function schedule_maintenance_cron() {
		if ( ! wp_next_scheduled( 'srkp_rbam_ip_maintenance_cron' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'srkp_rbam_ip_maintenance_cron' );
		}
	}

}
