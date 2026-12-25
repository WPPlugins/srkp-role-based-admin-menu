<?php

/**
 * The core plugin class.
 *
 * This is used to define internationalization, admin-specific hooks, and
 * public-facing site hooks.
 *
 * @link       https://github.com/keshavsharma262001-ops
 * @since      1.0.0
 *
 * @package    Srkp_Role_Based_Admin_Menu
 * @subpackage Srkp_Role_Based_Admin_Menu/includes
 */

/**
 * The core plugin class.
 *
 * @since      1.0.0
 * @package    Srkp_Role_Based_Admin_Menu
 * @subpackage Srkp_Role_Based_Admin_Menu/includes
 * @author     SRKP Team
 */
class Srkp_Role_Based_Admin_Menu {

	/**
	 * The loader that's responsible for maintaining and registering all hooks.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      Srkp_Role_Based_Admin_Menu_Loader    $loader    Maintains and registers all hooks for the plugin.
	 */
	protected $loader;

	/**
	 * The unique identifier of this plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string    $plugin_name    The string used to uniquely identify this plugin.
	 */
	protected $plugin_name;

	/**
	 * The current version of the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string    $version    The current version of the plugin.
	 */
	protected $version;

	/**
	 * Define the core functionality of the plugin.
	 *
	 * @since    1.0.0
	 */
	public function __construct() {
		if ( defined( 'SRKP_RBAM_VERSION' ) ) {
			$this->version = SRKP_RBAM_VERSION;
		} else {
			$this->version = '1.0.0';
		}
		$this->plugin_name = 'srkp-role-based-admin-menu';

		$this->load_dependencies();
		$this->set_locale();
		$this->define_admin_hooks();
		$this->define_public_hooks();
	}

	/**
	 * Load the required dependencies for this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function load_dependencies() {
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-srkp-role-based-admin-menu-loader.php';
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-srkp-role-based-admin-menu-i18n.php';
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'admin/class-srkp-role-based-admin-menu-admin.php';
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'public/class-srkp-role-based-admin-menu-public.php';

		// IP Security & Geo-Blocking module.
		$ip_sec_dir = plugin_dir_path( dirname( __FILE__ ) ) . 'includes/ip-security/';
		require_once $ip_sec_dir . 'class-srkp-rbam-ip-utils.php';
		require_once $ip_sec_dir . 'class-srkp-rbam-mmdb-reader.php';
		require_once $ip_sec_dir . 'class-srkp-rbam-geo-data.php';
		require_once $ip_sec_dir . 'class-srkp-rbam-ip-security-db.php';
		require_once $ip_sec_dir . 'class-srkp-rbam-geoip.php';
		require_once $ip_sec_dir . 'class-srkp-rbam-ip-security-engine.php';
		require_once $ip_sec_dir . 'class-srkp-rbam-ip-security-admin.php';

		$this->loader = new Srkp_Role_Based_Admin_Menu_Loader();
	}

	/**
	 * Define the locale for this plugin for internationalization.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function set_locale() {
		$plugin_i18n = new Srkp_Role_Based_Admin_Menu_I18n();
		$this->loader->add_action( 'plugins_loaded', $plugin_i18n, 'load_plugin_textdomain' );
	}

	/**
	 * Register all of the hooks related to the admin area functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_admin_hooks() {
		$plugin_admin = new Srkp_Role_Based_Admin_Menu_Admin( $this->get_plugin_name(), $this->get_version() );

		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_styles' );
		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_scripts' );
		$this->loader->add_action( 'admin_menu', $plugin_admin, 'add_admin_menu' );
		$this->loader->add_filter( 'plugin_action_links_' . SRKP_RBAM_BASENAME, $plugin_admin, 'add_settings_link' );

		// Hook to capture full menu tree at priority 999990 before any removals happen
		$this->loader->add_action( 'admin_menu', $plugin_admin, 'capture_full_menu_structure', 999990 );

		// Hook to enforce role menu visibility at late priority (999999) to catch all menus registered by themes & plugins
		$this->loader->add_action( 'admin_menu', $plugin_admin, 'apply_role_menu_visibility', 999999 );
		$this->loader->add_action( 'admin_init', $plugin_admin, 'block_direct_menu_access' );

		// AJAX handlers for saving & resetting menu rules asynchronously
		$this->loader->add_action( 'wp_ajax_srkp_rbam_save_rules', $plugin_admin, 'ajax_save_rules' );
		$this->loader->add_action( 'wp_ajax_srkp_rbam_reset_rules', $plugin_admin, 'ajax_reset_rules' );

		// IP Security database upgrade check, multisite init, request engine, and admin dashboard.
		$this->loader->add_action( 'plugins_loaded', 'Srkp_RBAM_IP_Security_DB', 'maybe_upgrade' );
		$this->loader->add_action( 'wp_initialize_site', $this, 'on_initialize_multisite_blog', 10, 1 );

		Srkp_RBAM_IP_Security_Engine::register_hooks();

		if ( is_admin() ) {
			$ip_security_admin = new Srkp_RBAM_IP_Security_Admin( $this->get_plugin_name(), $this->get_version() );
			$ip_security_admin->register_hooks();
		}
	}

	/**
	 * Install IP Security DB tables automatically when a new multisite blog is created.
	 *
	 * @param WP_Site $new_site Newly initialized site object.
	 */
	public function on_initialize_multisite_blog( $new_site ) {
		if ( ! function_exists( 'is_plugin_active_for_network' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		if ( is_plugin_active_for_network( SRKP_RBAM_BASENAME ) && isset( $new_site->blog_id ) ) {
			switch_to_blog( (int) $new_site->blog_id );
			Srkp_RBAM_IP_Security_DB::install();
			restore_current_blog();
		}
	}

	/**
	 * Register all of the hooks related to the public-facing functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_public_hooks() {
		$plugin_public = new Srkp_Role_Based_Admin_Menu_Public( $this->get_plugin_name(), $this->get_version() );

		$this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_styles' );
		$this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_scripts' );
	}

	/**
	 * Run the loader to execute all of the hooks with WordPress.
	 *
	 * @since    1.0.0
	 */
	public function run() {
		$this->loader->run();
	}

	/**
	 * The name of the plugin used to uniquely identify it within the context of
	 * WordPress and to define internationalization functionality.
	 *
	 * @since     1.0.0
	 * @return    string    The name of the plugin.
	 */
	public function get_plugin_name() {
		return $this->plugin_name;
	}

	/**
	 * The reference to the class that orchestrates the hooks with the plugin.
	 *
	 * @since     1.0.0
	 * @return    Srkp_Role_Based_Admin_Menu_Loader    Orchestrates the hooks of the plugin.
	 */
	public function get_loader() {
		return $this->loader;
	}

	/**
	 * Retrieve the version number of the plugin.
	 *
	 * @since     1.0.0
	 * @return    string    The version number of the plugin.
	 */
	public function get_version() {
		return $this->version;
	}

}
