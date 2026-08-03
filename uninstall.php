<?php

/**
 * Fired when the plugin is uninstalled.
 *
 * @link       https://github.com/keshavsharma262001-ops
 * @since      1.0.0
 *
 * @package    Srkp_Role_Based_Admin_Menu
 */

// If uninstall not called from WordPress, then exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Delete plugin options from the database.
delete_option( 'srkp_rbam_rules' );
delete_option( 'srkp_rbam_settings' );
delete_option( 'srkp_rbam_full_menu_cache' );
delete_site_option( 'srkp_rbam_rules' );
delete_site_option( 'srkp_rbam_settings' );
delete_site_option( 'srkp_rbam_full_menu_cache' );
