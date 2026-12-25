<?php

/**
 * Fired during plugin deactivation
 *
 * @link       https://github.com/keshavsharma262001-ops
 * @since      1.0.0
 *
 * @package    Srkp_Role_Based_Admin_Menu
 * @subpackage Srkp_Role_Based_Admin_Menu/includes
 */

/**
 * Fired during plugin deactivation.
 *
 * This class defines all code necessary to run during the plugin's deactivation.
 *
 * @since      1.0.0
 * @package    Srkp_Role_Based_Admin_Menu
 * @subpackage Srkp_Role_Based_Admin_Menu/includes
 * @author     SRKP Team
 */
class Srkp_Role_Based_Admin_Menu_Deactivator {

	/**
	 * Deactivation tasks.
	 *
	 * @since    1.0.0
	 */
	public static function deactivate() {
		// Clean up any transient cache if needed.
		delete_transient( 'srkp_rbam_cached_menu_structure' );
		delete_transient( 'srkp_rbam_ip_sec_stats' );

		// Clear IP Security scheduled cron events.
		wp_clear_scheduled_hook( 'srkp_rbam_geoip_update_cron' );
		wp_clear_scheduled_hook( 'srkp_rbam_ip_maintenance_cron' );
	}

}
