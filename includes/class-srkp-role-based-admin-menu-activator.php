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
	public static function activate() {
		if ( false === get_option( 'srkp_rbam_rules' ) ) {
			add_option( 'srkp_rbam_rules', array() );
		}

		if ( false === get_option( 'srkp_rbam_settings' ) ) {
			add_option( 'srkp_rbam_settings', array(
				'protect_admin' => '1',
				'block_direct_access' => '1',
			) );
		}
	}

}
