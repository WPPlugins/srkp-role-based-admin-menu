<?php

/**
 * The plugin bootstrap file
 *
 * This file is read by WordPress to generate the plugin information in the plugin
 * admin area. This file also includes all of the dependencies used by the plugin,
 * registers the activation and deactivation functions, and defines a function
 * that starts the plugin.
 *
 * @link              https://github.com/keshavsharma262001-ops
 * @since             1.0.0
 * @package           Srkp_Role_Based_Admin_Menu
 *
 * @wordpress-plugin
 * Plugin Name:       SRKP Role Based Admin Menu
 * Plugin URI:        https://wordpress.org/plugins/srkp-role-based-admin-menu/
 * Description:       Control and customize WordPress admin menu and submenu visibility dynamically for each user role with role-based access rules.
 * Version:           1.1.0
 * Author:            SRKP Team
 * Author URI:        https://github.com/keshavsharma262001-ops
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       srkp-role-based-admin-menu
 * Domain Path:       /languages
 * Requires at least: 5.8
 * Requires PHP:      7.4
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Current plugin version.
 */
define( 'SRKP_RBAM_VERSION', '1.1.0' );
define( 'SRKP_RBAM_PATH', plugin_dir_path( __FILE__ ) );
define( 'SRKP_RBAM_URL', plugin_dir_url( __FILE__ ) );
define( 'SRKP_RBAM_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Code that runs during plugin activation.
 */
function srkp_role_based_admin_menu_activate( $network_wide = false ) {
	require_once SRKP_RBAM_PATH . 'includes/class-srkp-role-based-admin-menu-activator.php';
	Srkp_Role_Based_Admin_Menu_Activator::activate( $network_wide );
}

/**
 * Code that runs during plugin deactivation.
 */
function srkp_role_based_admin_menu_deactivate() {
	require_once SRKP_RBAM_PATH . 'includes/class-srkp-role-based-admin-menu-deactivator.php';
	Srkp_Role_Based_Admin_Menu_Deactivator::deactivate();
}

register_activation_hook( __FILE__, 'srkp_role_based_admin_menu_activate' );
register_deactivation_hook( __FILE__, 'srkp_role_based_admin_menu_deactivate' );

/**
 * The core plugin class that is used to define internationalization,
 * admin-specific hooks, and public-facing site hooks.
 */
require_once SRKP_RBAM_PATH . 'includes/class-srkp-role-based-admin-menu.php';

/**
 * Begins execution of the plugin.
 */
function srkp_role_based_admin_menu_run() {
	$plugin = new Srkp_Role_Based_Admin_Menu();
	$plugin->run();
}
srkp_role_based_admin_menu_run();
