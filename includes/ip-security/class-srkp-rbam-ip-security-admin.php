<?php
/**
 * Admin controller and AJAX API for the SRKP IP Security module.
 *
 * All modifying and data-access endpoints enforce WordPress nonce verification,
 * manage_options capability checks, input validation, sanitization, and
 * administrator lockout protection.
 *
 * @since      1.1.0
 * @package    Srkp_Role_Based_Admin_Menu
 * @subpackage Srkp_Role_Based_Admin_Menu/includes/ip-security
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Srkp_RBAM_IP_Security_Admin {

	/**
	 * Plugin identifier.
	 *
	 * @var string
	 */
	private $plugin_name;

	/**
	 * Plugin version.
	 *
	 * @var string
	 */
	private $version;

	/**
	 * Submenu page slug.
	 */
	const PAGE_SLUG = 'srkp-rbam-ip-security';

	/**
	 * Nonce action name.
	 */
	const NONCE_ACTION = 'srkp_rbam_ip_sec_nonce';

	/**
	 * Constructor.
	 *
	 * @param string $plugin_name Plugin name.
	 * @param string $version     Plugin version.
	 */
	public function __construct( $plugin_name, $version ) {
		$this->plugin_name = $plugin_name;
		$this->version     = $version;
	}

	/**
	 * Register admin menu, assets, AJAX, and CSV export hooks.
	 */
	public function register_hooks() {
		add_action( 'admin_menu', array( $this, 'add_submenu_page' ), 20 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );

		// AJAX endpoints.
		$ajax_actions = array(
			'srkp_rbam_ip_get_overview'   => 'ajax_get_overview',
			'srkp_rbam_ip_save_ip_rule'   => 'ajax_save_ip_rule',
			'srkp_rbam_ip_get_ip_rules'   => 'ajax_get_ip_rules',
			'srkp_rbam_ip_toggle_ip_rule' => 'ajax_toggle_ip_rule',
			'srkp_rbam_ip_delete_ip_rule' => 'ajax_delete_ip_rule',
			'srkp_rbam_ip_save_geo_rule'  => 'ajax_save_geo_rule',
			'srkp_rbam_ip_get_geo_rules'  => 'ajax_get_geo_rules',
			'srkp_rbam_ip_toggle_geo_rule' => 'ajax_toggle_geo_rule',
			'srkp_rbam_ip_delete_geo_rule' => 'ajax_delete_geo_rule',
			'srkp_rbam_ip_get_cities'     => 'ajax_get_cities',
			'srkp_rbam_ip_get_logs'       => 'ajax_get_logs',
			'srkp_rbam_ip_clear_logs'     => 'ajax_clear_logs',
			'srkp_rbam_ip_save_settings'  => 'ajax_save_settings',
			'srkp_rbam_ip_toggle_feature' => 'ajax_toggle_feature',
			'srkp_rbam_ip_update_geoip'   => 'ajax_update_geoip',
			'srkp_rbam_ip_upload_mmdb'    => 'ajax_upload_mmdb',
			'srkp_rbam_ip_test_ip'        => 'ajax_test_ip',
			'srkp_rbam_ip_add_self_trusted' => 'ajax_add_self_trusted',
			'srkp_rbam_ip_regen_bypass_key' => 'ajax_regen_bypass_key',
		);

		foreach ( $ajax_actions as $action => $method ) {
			add_action( 'wp_ajax_' . $action, array( $this, $method ) );
		}

		// Secure CSV export via admin-post.
		add_action( 'admin_post_srkp_rbam_ip_export_logs', array( $this, 'handle_export_logs_csv' ) );
	}

	/**
	 * Add IP Security submenu under SRKP Role Based Admin Menu.
	 */
	public function add_submenu_page() {
		add_submenu_page(
			'srkp-role-based-admin-menu',
			__( 'SRKP IP Security & Geo-Blocking', 'srkp-role-based-admin-menu' ),
			__( 'IP Security', 'srkp-role-based-admin-menu' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_dashboard_page' )
		);
	}

	/**
	 * Enqueue CSS and JS only on the IP Security admin page.
	 *
	 * @param string $hook Current admin screen hook suffix.
	 */
	public function enqueue_assets( $hook ) {
		if ( false === strpos( (string) $hook, self::PAGE_SLUG ) ) {
			return;
		}

		// Reuse existing admin stylesheet tokens & header styles.
		wp_enqueue_style(
			$this->plugin_name,
			SRKP_RBAM_URL . 'admin/css/srkp-role-based-admin-menu-admin.css',
			array(),
			$this->version,
			'all'
		);

		wp_enqueue_style(
			'srkp-rbam-ip-security',
			SRKP_RBAM_URL . 'admin/css/srkp-rbam-ip-security.css',
			array( $this->plugin_name ),
			$this->version,
			'all'
		);

		wp_enqueue_media();

		wp_enqueue_script(
			'srkp-rbam-ip-security',
			SRKP_RBAM_URL . 'admin/js/srkp-rbam-ip-security.js',
			array( 'jquery' ),
			$this->version,
			true
		);

		$settings   = Srkp_RBAM_IP_Security_DB::get_settings();
		$current_ip = Srkp_RBAM_IP_Utils::get_client_ip( $settings );
		$countries  = array();
		foreach ( Srkp_RBAM_Geo_Data::get_countries() as $code => $name ) {
			$countries[] = array(
				'code' => $code,
				'name' => $name,
				'flag' => Srkp_RBAM_IP_Utils::get_country_flag( $code ),
			);
		}

		wp_localize_script(
			'srkp-rbam-ip-security',
			'srkpIpSec',
			array(
				'ajax_url'   => admin_url( 'admin-ajax.php' ),
				'export_url' => wp_nonce_url( admin_url( 'admin-post.php?action=srkp_rbam_ip_export_logs' ), self::NONCE_ACTION, 'nonce' ),
				'nonce'      => wp_create_nonce( self::NONCE_ACTION ),
				'current_ip' => $current_ip,
				'countries'  => $countries,
				'strings'    => array(
					'confirm_delete'     => __( 'Are you sure you want to delete this rule?', 'srkp-role-based-admin-menu' ),
					'confirm_clear_logs' => __( 'Are you sure you want to permanently clear all activity logs? This action cannot be undone.', 'srkp-role-based-admin-menu' ),
					'confirm_unblock'    => __( 'Remove this block rule and allow access?', 'srkp-role-based-admin-menu' ),
					'loading'            => __( 'Loading...', 'srkp-role-based-admin-menu' ),
					'saving'             => __( 'Saving...', 'srkp-role-based-admin-menu' ),
					'saved'              => __( 'Saved successfully!', 'srkp-role-based-admin-menu' ),
					'error'              => __( 'An unexpected error occurred.', 'srkp-role-based-admin-menu' ),
					'no_results'         => __( 'No records found.', 'srkp-role-based-admin-menu' ),
					'select_country'     => __( 'Select a country first...', 'srkp-role-based-admin-menu' ),
					'no_cities'          => __( 'No preset cities for this country — enter a custom city name below.', 'srkp-role-based-admin-menu' ),
					'lockout_confirm'    => __( 'This rule would block your current IP address. Click OK to automatically add your current IP to the Trusted Admin Whitelist and save this rule safely.', 'srkp-role-based-admin-menu' ),
				),
			)
		);
	}

	/**
	 * Render the IP Security Dashboard view.
	 */
	public function render_dashboard_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'srkp-role-based-admin-menu' ) );
		}

		$settings   = Srkp_RBAM_IP_Security_DB::get_settings();
		$stats      = Srkp_RBAM_IP_Security_DB::get_stats();
		$geo_status = Srkp_RBAM_GeoIP::get_database_status();
		$current_ip = Srkp_RBAM_IP_Utils::get_client_ip( $settings );
		$current_geo = '' !== $current_ip ? Srkp_RBAM_GeoIP::lookup( $current_ip, $settings ) : array();
		$recent_logs = Srkp_RBAM_IP_Security_DB::get_logs( array( 'limit' => 8, 'offset' => 0 ) );
		$countries   = Srkp_RBAM_Geo_Data::get_countries();

		include SRKP_RBAM_PATH . 'admin/partials/ip-security-dashboard.php';
	}

	/**
	 * Verify AJAX nonce and administrator capability.
	 */
	private function verify_ajax_access() {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied. Administrator privileges are required.', 'srkp-role-based-admin-menu' ) ),
				403
			);
		}
	}

	/**
	 * AJAX: Return fresh overview statistics, recent logs, and GeoIP status.
	 */
	public function ajax_get_overview() {
		$this->verify_ajax_access();

		$settings    = Srkp_RBAM_IP_Security_DB::get_settings();
		$current_ip  = Srkp_RBAM_IP_Utils::get_client_ip( $settings );
		$recent_logs = Srkp_RBAM_IP_Security_DB::get_logs( array( 'limit' => 8, 'offset' => 0 ) );

		wp_send_json_success(
			array(
				'stats'       => Srkp_RBAM_IP_Security_DB::get_stats(),
				'recent_logs' => $this->format_logs_for_js( $recent_logs['items'] ),
				'geo_status'  => Srkp_RBAM_GeoIP::get_database_status(),
				'current_ip'  => $current_ip,
				'current_geo' => '' !== $current_ip ? Srkp_RBAM_GeoIP::lookup( $current_ip, $settings ) : array(),
				'enabled'     => '1' === (string) $settings['enabled'],
				'emergency'   => '1' === (string) $settings['emergency_disable'],
			)
		);
	}

	/**
	 * AJAX: Add or update single/multiple IP, CIDR, or dash range rules.
	 */
	public function ajax_save_ip_rule() {
		$this->verify_ajax_access();

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified via verify_ajax_access().
		$rule_id      = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		$ip_raw       = isset( $_POST['ip_value'] ) ? sanitize_textarea_field( wp_unslash( $_POST['ip_value'] ) ) : '';
		$rule_action  = ( isset( $_POST['rule_action'] ) && 'allow' === sanitize_key( wp_unslash( $_POST['rule_action'] ) ) ) ? 'allow' : 'block';
		$reason       = isset( $_POST['reason'] ) ? sanitize_text_field( wp_unslash( $_POST['reason'] ) ) : '';
		$is_permanent = ( isset( $_POST['is_permanent'] ) && '0' === sanitize_text_field( wp_unslash( $_POST['is_permanent'] ) ) ) ? 0 : 1;
		$expires_at   = isset( $_POST['expires_at'] ) ? sanitize_text_field( wp_unslash( $_POST['expires_at'] ) ) : '';
		$status       = ( isset( $_POST['status'] ) && 'inactive' === sanitize_key( wp_unslash( $_POST['status'] ) ) ) ? 'inactive' : 'active';
		$auto_wl_self = ! empty( $_POST['auto_whitelist_self'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['auto_whitelist_self'] ) );
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		if ( '' === trim( $ip_raw ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter at least one IP address, CIDR, or range.', 'srkp-role-based-admin-menu' ) ) );
		}

		// Edit existing rule.
		if ( $rule_id > 0 ) {
			$parsed = Srkp_RBAM_IP_Utils::parse_target( $ip_raw );
			if ( is_wp_error( $parsed ) ) {
				wp_send_json_error( array( 'message' => $parsed->get_error_message() ) );
			}

			if ( 'block' === $rule_action && 'active' === $status ) {
				$this->guard_lockout_for_ip_rule( $parsed, $reason, $auto_wl_self );
			}

			$res = Srkp_RBAM_IP_Security_DB::update_ip_rule(
				$rule_id,
				array(
					'ip_value'     => $ip_raw,
					'rule_action'  => $rule_action,
					'reason'       => $reason,
					'is_permanent' => $is_permanent,
					'expires_at'   => $expires_at,
					'status'       => $status,
				)
			);

			if ( is_wp_error( $res ) ) {
				wp_send_json_error( array( 'message' => $res->get_error_message() ) );
			}

			wp_send_json_success(
				array(
					'message' => __( 'Rule updated successfully!', 'srkp-role-based-admin-menu' ),
					'stats'   => Srkp_RBAM_IP_Security_DB::get_stats(),
				)
			);
		}

		// Insert one or multiple rules (bulk supported).
		$entries = Srkp_RBAM_IP_Utils::split_ip_list( $ip_raw );
		if ( empty( $entries ) ) {
			wp_send_json_error( array( 'message' => __( 'No valid entries found.', 'srkp-role-based-admin-menu' ) ) );
		}

		// Validate all entries before saving & run lockout check for any active block entry.
		$parsed_list = array();
		$errors      = array();
		foreach ( $entries as $entry ) {
			$parsed = Srkp_RBAM_IP_Utils::parse_target( $entry );
			if ( is_wp_error( $parsed ) ) {
				$errors[] = $parsed->get_error_message();
				continue;
			}
			$parsed_list[] = $parsed;
		}

		if ( empty( $parsed_list ) ) {
			wp_send_json_error( array( 'message' => implode( ' ', $errors ) ) );
		}

		if ( 'block' === $rule_action && 'active' === $status ) {
			foreach ( $parsed_list as $parsed ) {
				$this->guard_lockout_for_ip_rule( $parsed, $reason, $auto_wl_self );
			}
		}

		$saved = 0;
		foreach ( $parsed_list as $parsed ) {
			$insert = Srkp_RBAM_IP_Security_DB::insert_ip_rule(
				array(
					'ip_value'     => $parsed['ip_value'],
					'rule_action'  => $rule_action,
					'reason'       => $reason,
					'is_permanent' => $is_permanent,
					'expires_at'   => $expires_at,
					'status'       => $status,
				)
			);
			if ( is_wp_error( $insert ) ) {
				$errors[] = $insert->get_error_message();
			} else {
				$saved++;
			}
		}

		$msg = sprintf(
			/* translators: %d: number of saved rules */
			_n( '%d rule saved successfully!', '%d rules saved successfully!', $saved, 'srkp-role-based-admin-menu' ),
			$saved
		);
		if ( ! empty( $errors ) ) {
			$msg .= ' ' . sprintf( __( 'Skipped invalid entries: %s', 'srkp-role-based-admin-menu' ), implode( '; ', array_slice( $errors, 0, 3 ) ) );
		}

		wp_send_json_success(
			array(
				'message' => $msg,
				'saved'   => $saved,
				'errors'  => $errors,
				'stats'   => Srkp_RBAM_IP_Security_DB::get_stats(),
			)
		);
	}

	/**
	 * AJAX: Get paginated, filtered IP / CIDR / range rules.
	 */
	public function ajax_get_ip_rules() {
		$this->verify_ajax_access();

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified above.
		$scope       = isset( $_POST['scope'] ) ? sanitize_key( wp_unslash( $_POST['scope'] ) ) : 'all';
		$rule_action = isset( $_POST['rule_action'] ) ? sanitize_key( wp_unslash( $_POST['rule_action'] ) ) : '';
		$search      = isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '';
		$page        = isset( $_POST['page'] ) ? max( 1, (int) $_POST['page'] ) : 1;
		$per_page    = isset( $_POST['per_page'] ) ? max( 5, min( 100, (int) $_POST['per_page'] ) ) : 20;
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$args = array(
			'search' => $search,
			'limit'  => $per_page,
			'offset' => ( $page - 1 ) * $per_page,
		);

		if ( 'ip_block' === $scope ) {
			$args['rule_type']   = 'ip';
			$args['rule_action'] = 'block';
		} elseif ( 'whitelist' === $scope ) {
			$args['rule_action'] = 'allow';
		} elseif ( 'range' === $scope ) {
			$args['rule_types'] = array( 'cidr', 'range' );
			if ( in_array( $rule_action, array( 'allow', 'block' ), true ) ) {
				$args['rule_action'] = $rule_action;
			}
		} elseif ( in_array( $rule_action, array( 'allow', 'block' ), true ) ) {
			$args['rule_action'] = $rule_action;
		}

		$result = Srkp_RBAM_IP_Security_DB::get_ip_rules( $args );

		// Mark expired temporary rules cleanly for display.
		$now_ts = time();
		$items  = array();
		foreach ( $result['items'] as $row ) {
			$is_expired = false;
			if ( '0' === (string) $row['is_permanent'] && ! empty( $row['expires_at'] ) ) {
				$exp_ts     = strtotime( $row['expires_at'] . ' UTC' );
				$is_expired = ( false !== $exp_ts && $exp_ts <= $now_ts );
			}
			$row['is_expired']     = $is_expired;
			$row['expires_local']  = ! empty( $row['expires_at'] ) ? $this->utc_to_local_display( $row['expires_at'] ) : '';
			$row['expires_input']  = ! empty( $row['expires_at'] ) ? $this->utc_to_input_value( $row['expires_at'] ) : '';
			$row['created_local']  = $this->utc_to_local_display( $row['created_at'] );
			$items[]               = $row;
		}

		wp_send_json_success(
			array(
				'items'       => $items,
				'total'       => $result['total'],
				'page'        => $page,
				'per_page'    => $per_page,
				'total_pages' => (int) ceil( $result['total'] / $per_page ),
			)
		);
	}

	/**
	 * AJAX: Toggle active/inactive status of an IP rule.
	 */
	public function ajax_toggle_ip_rule() {
		$this->verify_ajax_access();

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified above.
		$id     = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		$status = ( isset( $_POST['status'] ) && 'inactive' === sanitize_key( wp_unslash( $_POST['status'] ) ) ) ? 'inactive' : 'active';
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$rule = Srkp_RBAM_IP_Security_DB::get_ip_rule( $id );
		if ( ! $rule ) {
			wp_send_json_error( array( 'message' => __( 'Rule not found.', 'srkp-role-based-admin-menu' ) ) );
		}

		$res = Srkp_RBAM_IP_Security_DB::update_ip_rule( $id, array( 'status' => $status ) );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ) );
		}

		wp_send_json_success(
			array(
				'message' => __( 'Rule status updated.', 'srkp-role-based-admin-menu' ),
				'stats'   => Srkp_RBAM_IP_Security_DB::get_stats(),
			)
		);
	}

	/**
	 * AJAX: Delete an IP rule.
	 */
	public function ajax_delete_ip_rule() {
		$this->verify_ajax_access();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
		$id = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		if ( $id <= 0 || ! Srkp_RBAM_IP_Security_DB::delete_ip_rule( $id ) ) {
			wp_send_json_error( array( 'message' => __( 'Failed to delete rule.', 'srkp-role-based-admin-menu' ) ) );
		}

		wp_send_json_success(
			array(
				'message' => __( 'Rule removed successfully.', 'srkp-role-based-admin-menu' ),
				'stats'   => Srkp_RBAM_IP_Security_DB::get_stats(),
			)
		);
	}

	/**
	 * AJAX: Add or update country / city geo rules (supports multi-select batch insert).
	 */
	public function ajax_save_geo_rule() {
		$this->verify_ajax_access();

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified above.
		$rule_id      = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		$geo_type     = ( isset( $_POST['geo_type'] ) && 'city' === sanitize_key( wp_unslash( $_POST['geo_type'] ) ) ) ? 'city' : 'country';
		$rule_action  = ( isset( $_POST['rule_action'] ) && 'allow' === sanitize_key( wp_unslash( $_POST['rule_action'] ) ) ) ? 'allow' : 'block';
		$reason       = isset( $_POST['reason'] ) ? sanitize_text_field( wp_unslash( $_POST['reason'] ) ) : '';
		$status       = ( isset( $_POST['status'] ) && 'inactive' === sanitize_key( wp_unslash( $_POST['status'] ) ) ) ? 'inactive' : 'active';
		$auto_wl_self = ! empty( $_POST['auto_whitelist_self'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['auto_whitelist_self'] ) );
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		// Edit existing geo rule.
		if ( $rule_id > 0 ) {
			// phpcs:disable WordPress.Security.NonceVerification.Missing
			$state_name = isset( $_POST['state_name'] ) ? sanitize_text_field( wp_unslash( $_POST['state_name'] ) ) : '';
			$city_name  = isset( $_POST['city_name'] ) ? sanitize_text_field( wp_unslash( $_POST['city_name'] ) ) : '';
			// phpcs:enable WordPress.Security.NonceVerification.Missing

			$existing = Srkp_RBAM_IP_Security_DB::get_geo_rule( $rule_id );
			if ( ! $existing ) {
				wp_send_json_error( array( 'message' => __( 'Geo rule not found.', 'srkp-role-based-admin-menu' ) ) );
			}

			if ( 'block' === $rule_action && 'active' === $status ) {
				$sim = array(
					'geo_type'     => $existing['geo_type'],
					'country_code' => $existing['country_code'],
					'country_name' => $existing['country_name'],
					'state_name'   => 'city' === $existing['geo_type'] ? $state_name : '',
					'city_name'    => 'city' === $existing['geo_type'] ? $city_name : '',
					'rule_action'  => 'block',
					'reason'       => $reason,
				);
				$this->guard_lockout_for_geo_rule( $sim, $auto_wl_self );
			}

			$res = Srkp_RBAM_IP_Security_DB::update_geo_rule(
				$rule_id,
				array(
					'rule_action' => $rule_action,
					'state_name'  => $state_name,
					'city_name'   => $city_name,
					'reason'      => $reason,
					'status'      => $status,
				)
			);

			if ( is_wp_error( $res ) ) {
				wp_send_json_error( array( 'message' => $res->get_error_message() ) );
			}

			wp_send_json_success(
				array(
					'message' => __( 'Geo rule updated successfully!', 'srkp-role-based-admin-menu' ),
					'stats'   => Srkp_RBAM_IP_Security_DB::get_stats(),
				)
			);
		}

		// Batch insert Country rules.
		if ( 'country' === $geo_type ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$codes = isset( $_POST['country_codes'] ) ? (array) wp_unslash( $_POST['country_codes'] ) : array();
			$codes = array_filter( array_map( 'strtoupper', array_map( 'sanitize_text_field', $codes ) ) );

			if ( empty( $codes ) ) {
				wp_send_json_error( array( 'message' => __( 'Please select at least one country.', 'srkp-role-based-admin-menu' ) ) );
			}

			if ( 'block' === $rule_action && 'active' === $status ) {
				foreach ( $codes as $code ) {
					$this->guard_lockout_for_geo_rule(
						array(
							'geo_type'     => 'country',
							'country_code' => $code,
							'country_name' => Srkp_RBAM_Geo_Data::get_country_name( $code ),
							'state_name'   => '',
							'city_name'    => '',
							'rule_action'  => 'block',
							'reason'       => $reason,
						),
						$auto_wl_self
					);
				}
			}

			$saved = 0;
			foreach ( $codes as $code ) {
				$res = Srkp_RBAM_IP_Security_DB::insert_geo_rule(
					array(
						'geo_type'     => 'country',
						'country_code' => $code,
						'country_name' => Srkp_RBAM_Geo_Data::get_country_name( $code ),
						'rule_action'  => $rule_action,
						'reason'       => $reason,
						'status'       => $status,
					)
				);
				if ( ! is_wp_error( $res ) ) {
					$saved++;
				}
			}

			wp_send_json_success(
				array(
					'message' => sprintf( _n( '%d country rule saved!', '%d country rules saved!', $saved, 'srkp-role-based-admin-menu' ), $saved ),
					'stats'   => Srkp_RBAM_IP_Security_DB::get_stats(),
				)
			);
		}

		// Batch insert City rules.
		// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$country_code = isset( $_POST['country_code'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_POST['country_code'] ) ) ) : '';
		$cities_json  = isset( $_POST['cities'] ) ? wp_unslash( $_POST['cities'] ) : '';
		$custom_city  = isset( $_POST['custom_city'] ) ? sanitize_text_field( wp_unslash( $_POST['custom_city'] ) ) : '';
		$custom_state = isset( $_POST['custom_state'] ) ? sanitize_text_field( wp_unslash( $_POST['custom_state'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		if ( ! preg_match( '/^[A-Z]{2}$/', $country_code ) ) {
			wp_send_json_error( array( 'message' => __( 'Please select a country first.', 'srkp-role-based-admin-menu' ) ) );
		}

		$city_entries = array();
		if ( is_string( $cities_json ) && '' !== $cities_json ) {
			$decoded = json_decode( $cities_json, true );
			if ( is_array( $decoded ) ) {
				foreach ( $decoded as $entry ) {
					if ( ! empty( $entry['city'] ) ) {
						$city_entries[] = array(
							'city'  => sanitize_text_field( $entry['city'] ),
							'state' => isset( $entry['state'] ) ? sanitize_text_field( $entry['state'] ) : '',
						);
					}
				}
			}
		}

		if ( '' !== $custom_city ) {
			// Support comma-separated custom cities.
			foreach ( explode( ',', $custom_city ) as $c_name ) {
				$c_name = trim( $c_name );
				if ( '' !== $c_name ) {
					$city_entries[] = array(
						'city'  => $c_name,
						'state' => $custom_state,
					);
				}
			}
		}

		if ( empty( $city_entries ) ) {
			wp_send_json_error( array( 'message' => __( 'Please select or enter at least one city.', 'srkp-role-based-admin-menu' ) ) );
		}

		if ( 'block' === $rule_action && 'active' === $status ) {
			foreach ( $city_entries as $ce ) {
				$this->guard_lockout_for_geo_rule(
					array(
						'geo_type'     => 'city',
						'country_code' => $country_code,
						'country_name' => Srkp_RBAM_Geo_Data::get_country_name( $country_code ),
						'state_name'   => $ce['state'],
						'city_name'    => $ce['city'],
						'rule_action'  => 'block',
						'reason'       => $reason,
					),
					$auto_wl_self
				);
			}
		}

		$saved = 0;
		foreach ( $city_entries as $ce ) {
			$res = Srkp_RBAM_IP_Security_DB::insert_geo_rule(
				array(
					'geo_type'     => 'city',
					'country_code' => $country_code,
					'country_name' => Srkp_RBAM_Geo_Data::get_country_name( $country_code ),
					'state_name'   => $ce['state'],
					'city_name'    => $ce['city'],
					'rule_action'  => $rule_action,
					'reason'       => $reason,
					'status'       => $status,
				)
			);
			if ( ! is_wp_error( $res ) ) {
				$saved++;
			}
		}

		wp_send_json_success(
			array(
				'message' => sprintf( _n( '%d city rule saved!', '%d city rules saved!', $saved, 'srkp-role-based-admin-menu' ), $saved ),
				'stats'   => Srkp_RBAM_IP_Security_DB::get_stats(),
			)
		);
	}

	/**
	 * AJAX: Get geo rules (countries or cities or exceptions).
	 */
	public function ajax_get_geo_rules() {
		$this->verify_ajax_access();

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified above.
		$geo_type    = isset( $_POST['geo_type'] ) ? sanitize_key( wp_unslash( $_POST['geo_type'] ) ) : '';
		$rule_action = isset( $_POST['rule_action'] ) ? sanitize_key( wp_unslash( $_POST['rule_action'] ) ) : '';
		$search      = isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '';
		$page        = isset( $_POST['page'] ) ? max( 1, (int) $_POST['page'] ) : 1;
		$per_page    = isset( $_POST['per_page'] ) ? max( 5, min( 200, (int) $_POST['per_page'] ) ) : 50;
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$args = array(
			'search' => $search,
			'limit'  => $per_page,
			'offset' => ( $page - 1 ) * $per_page,
		);
		if ( in_array( $geo_type, array( 'country', 'city' ), true ) ) {
			$args['geo_type'] = $geo_type;
		}
		if ( in_array( $rule_action, array( 'allow', 'block' ), true ) ) {
			$args['rule_action'] = $rule_action;
		}

		$result = Srkp_RBAM_IP_Security_DB::get_geo_rules( $args );
		$items  = array();
		foreach ( $result['items'] as $row ) {
			$row['flag']          = Srkp_RBAM_IP_Utils::get_country_flag( $row['country_code'] );
			$row['created_local'] = $this->utc_to_local_display( $row['created_at'] );
			$items[]              = $row;
		}

		wp_send_json_success(
			array(
				'items'       => $items,
				'total'       => $result['total'],
				'page'        => $page,
				'per_page'    => $per_page,
				'total_pages' => (int) ceil( $result['total'] / $per_page ),
			)
		);
	}

	/**
	 * AJAX: Toggle geo rule active/inactive.
	 */
	public function ajax_toggle_geo_rule() {
		$this->verify_ajax_access();

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified above.
		$id     = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		$status = ( isset( $_POST['status'] ) && 'inactive' === sanitize_key( wp_unslash( $_POST['status'] ) ) ) ? 'inactive' : 'active';
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$res = Srkp_RBAM_IP_Security_DB::update_geo_rule( $id, array( 'status' => $status ) );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ) );
		}

		wp_send_json_success(
			array(
				'message' => __( 'Geo rule status updated.', 'srkp-role-based-admin-menu' ),
				'stats'   => Srkp_RBAM_IP_Security_DB::get_stats(),
			)
		);
	}

	/**
	 * AJAX: Delete a geo rule.
	 */
	public function ajax_delete_geo_rule() {
		$this->verify_ajax_access();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
		$id = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		if ( $id <= 0 || ! Srkp_RBAM_IP_Security_DB::delete_geo_rule( $id ) ) {
			wp_send_json_error( array( 'message' => __( 'Failed to delete geo rule.', 'srkp-role-based-admin-menu' ) ) );
		}

		wp_send_json_success(
			array(
				'message' => __( 'Geo rule removed successfully.', 'srkp-role-based-admin-menu' ),
				'stats'   => Srkp_RBAM_IP_Security_DB::get_stats(),
			)
		);
	}

	/**
	 * AJAX: Dynamically load cities for a selected country.
	 */
	public function ajax_get_cities() {
		$this->verify_ajax_access();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
		$country_code = isset( $_POST['country_code'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_POST['country_code'] ) ) ) : '';
		if ( ! preg_match( '/^[A-Z]{2}$/', $country_code ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid country code.', 'srkp-role-based-admin-menu' ) ) );
		}

		$cities = Srkp_RBAM_Geo_Data::get_cities_for_country( $country_code );
		wp_send_json_success( array( 'cities' => $cities ) );
	}

	/**
	 * AJAX: Query activity logs with filters and pagination.
	 */
	public function ajax_get_logs() {
		$this->verify_ajax_access();

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified above.
		$search       = isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '';
		$action_taken = isset( $_POST['action_taken'] ) ? sanitize_key( wp_unslash( $_POST['action_taken'] ) ) : '';
		$country_code = isset( $_POST['country_code'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_POST['country_code'] ) ) ) : '';
		$date_from    = isset( $_POST['date_from'] ) ? sanitize_text_field( wp_unslash( $_POST['date_from'] ) ) : '';
		$date_to      = isset( $_POST['date_to'] ) ? sanitize_text_field( wp_unslash( $_POST['date_to'] ) ) : '';
		$page         = isset( $_POST['page'] ) ? max( 1, (int) $_POST['page'] ) : 1;
		$per_page     = isset( $_POST['per_page'] ) ? max( 10, min( 100, (int) $_POST['per_page'] ) ) : 25;
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$result = Srkp_RBAM_IP_Security_DB::get_logs(
			array(
				'search'       => $search,
				'action_taken' => $action_taken,
				'country_code' => $country_code,
				'date_from'    => $date_from,
				'date_to'      => $date_to,
				'limit'        => $per_page,
				'offset'       => ( $page - 1 ) * $per_page,
			)
		);

		wp_send_json_success(
			array(
				'items'       => $this->format_logs_for_js( $result['items'] ),
				'total'       => $result['total'],
				'page'        => $page,
				'per_page'    => $per_page,
				'total_pages' => (int) ceil( $result['total'] / $per_page ),
			)
		);
	}

	/**
	 * AJAX: Clear all activity logs.
	 */
	public function ajax_clear_logs() {
		$this->verify_ajax_access();

		Srkp_RBAM_IP_Security_DB::clear_logs();
		wp_send_json_success(
			array(
				'message' => __( 'All activity logs have been cleared.', 'srkp-role-based-admin-menu' ),
				'stats'   => Srkp_RBAM_IP_Security_DB::get_stats(),
			)
		);
	}

	/**
	 * Export filtered activity logs to CSV safely (with nonce, capability check, and formula sanitization).
	 */
	public function handle_export_logs_csv() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'srkp-role-based-admin-menu' ), 403 );
		}

		check_admin_referer( self::NONCE_ACTION, 'nonce' );

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Verified via check_admin_referer above.
		$search       = isset( $_GET['search'] ) ? sanitize_text_field( wp_unslash( $_GET['search'] ) ) : '';
		$action_taken = isset( $_GET['action_taken'] ) ? sanitize_key( wp_unslash( $_GET['action_taken'] ) ) : '';
		$country_code = isset( $_GET['country_code'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_GET['country_code'] ) ) ) : '';
		$date_from    = isset( $_GET['date_from'] ) ? sanitize_text_field( wp_unslash( $_GET['date_from'] ) ) : '';
		$date_to      = isset( $_GET['date_to'] ) ? sanitize_text_field( wp_unslash( $_GET['date_to'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$result = Srkp_RBAM_IP_Security_DB::get_logs(
			array(
				'search'       => $search,
				'action_taken' => $action_taken,
				'country_code' => $country_code,
				'date_from'    => $date_from,
				'date_to'      => $date_to,
				'limit'        => 5000,
				'offset'       => 0,
			)
		);

		$filename = 'srkp-ip-security-logs-' . gmdate( 'Y-m-d-His' ) . '.csv';
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );

		$output = fopen( 'php://output', 'w' );
		fputcsv(
			$output,
			array( 'Reference ID', 'Date/Time (UTC)', 'Action', 'IP Address', 'IP Version', 'Country Code', 'Country', 'State', 'City', 'Method', 'Requested URL', 'Applied Rule', 'Priority', 'Reason', 'User ID', 'User Agent' )
		);

		foreach ( $result['items'] as $row ) {
			fputcsv(
				$output,
				array_map(
					array( 'Srkp_RBAM_IP_Utils', 'sanitize_csv_cell' ),
					array(
						$row['reference_id'],
						$row['created_at'],
						$row['action_taken'],
						$row['ip_address'],
						'IPv' . $row['ip_version'],
						$row['country_code'],
						$row['country_name'],
						$row['state_name'],
						$row['city_name'],
						$row['request_method'],
						$row['request_url'],
						$row['applied_rule'],
						$row['rule_priority'],
						$row['reason'],
						$row['user_id'],
						$row['user_agent'],
					)
				)
			);
		}

		fclose( $output ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}

	/**
	 * AJAX: Save IP Security Settings with validation and lockout guard.
	 */
	public function ajax_save_settings() {
		$this->verify_ajax_access();

		$current = Srkp_RBAM_IP_Security_DB::get_settings();

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified above.
		$bool_fields = array(
			'enabled',
			'emergency_disable',
			'country_blocking',
			'city_blocking',
			'geoip_enabled',
			'lockout_protection',
			'trust_proxies',
			'geoip_auto_update',
			'log_blocked_requests',
			'log_allowed_requests',
			'exempt_wp_cron',
			'exempt_admin_logged_in',
		);

		$updated = $current;
		foreach ( $bool_fields as $field ) {
			$updated[ $field ] = ( isset( $_POST[ $field ] ) && '1' === sanitize_text_field( wp_unslash( $_POST[ $field ] ) ) ) ? '1' : '0';
		}

		$updated['default_policy'] = ( isset( $_POST['default_policy'] ) && 'block' === sanitize_key( wp_unslash( $_POST['default_policy'] ) ) ) ? 'block' : 'allow';

		// Validate trusted admin IPs.
		$trusted_raw = isset( $_POST['trusted_admin_ips'] ) ? sanitize_textarea_field( wp_unslash( $_POST['trusted_admin_ips'] ) ) : '';
		$trusted_arr = array();
		foreach ( Srkp_RBAM_IP_Utils::split_ip_list( $trusted_raw ) as $entry ) {
			$parsed = Srkp_RBAM_IP_Utils::parse_target( $entry );
			if ( is_wp_error( $parsed ) ) {
				wp_send_json_error( array( 'message' => __( 'Invalid Trusted Admin IP: ', 'srkp-role-based-admin-menu' ) . $entry ) );
			}
			$trusted_arr[] = $parsed['ip_value'];
		}
		$updated['trusted_admin_ips'] = array_values( array_unique( $trusted_arr ) );

		// Validate trusted proxies.
		$proxy_raw = isset( $_POST['trusted_proxies'] ) ? sanitize_textarea_field( wp_unslash( $_POST['trusted_proxies'] ) ) : '';
		$proxy_arr = array();
		foreach ( Srkp_RBAM_IP_Utils::split_ip_list( $proxy_raw ) as $entry ) {
			$parsed = Srkp_RBAM_IP_Utils::parse_target( $entry );
			if ( is_wp_error( $parsed ) ) {
				wp_send_json_error( array( 'message' => __( 'Invalid Trusted Proxy IP: ', 'srkp-role-based-admin-menu' ) . $entry ) );
			}
			$proxy_arr[] = $parsed['ip_value'];
		}
		$updated['trusted_proxies'] = array_values( array_unique( $proxy_arr ) );

		$allowed_headers = array( 'http_x_forwarded_for', 'http_cf_connecting_ip', 'http_x_real_ip', 'http_true_client_ip' );
		$proxy_header    = isset( $_POST['proxy_header'] ) ? sanitize_key( wp_unslash( $_POST['proxy_header'] ) ) : 'http_x_forwarded_for';
		$updated['proxy_header'] = in_array( $proxy_header, $allowed_headers, true ) ? $proxy_header : 'http_x_forwarded_for';

		// GeoIP config.
		$updated['maxmind_account_id']     = isset( $_POST['maxmind_account_id'] ) ? sanitize_text_field( wp_unslash( $_POST['maxmind_account_id'] ) ) : '';
		$updated['maxmind_license_key']    = isset( $_POST['maxmind_license_key'] ) ? sanitize_text_field( wp_unslash( $_POST['maxmind_license_key'] ) ) : '';
		$updated['maxmind_edition']        = ( isset( $_POST['maxmind_edition'] ) && 'GeoLite2-Country' === sanitize_text_field( wp_unslash( $_POST['maxmind_edition'] ) ) ) ? 'GeoLite2-Country' : 'GeoLite2-City';
		$updated['custom_mmdb_path']       = isset( $_POST['custom_mmdb_path'] ) ? sanitize_text_field( wp_unslash( $_POST['custom_mmdb_path'] ) ) : '';
		$freq                              = isset( $_POST['geoip_update_frequency'] ) ? sanitize_key( wp_unslash( $_POST['geoip_update_frequency'] ) ) : 'weekly';
		$updated['geoip_update_frequency'] = in_array( $freq, array( 'daily', 'weekly', 'monthly' ), true ) ? $freq : 'weekly';
		$updated['geoip_cache_ttl_hours']  = isset( $_POST['geoip_cache_ttl_hours'] ) ? max( 1, min( 720, (int) $_POST['geoip_cache_ttl_hours'] ) ) : 24;

		// Logs.
		$updated['log_retention_days'] = isset( $_POST['log_retention_days'] ) ? max( 1, min( 365, (int) $_POST['log_retention_days'] ) ) : 30;

		// Custom blocked page.
		$updated['blocked_page_title']     = isset( $_POST['blocked_page_title'] ) ? sanitize_text_field( wp_unslash( $_POST['blocked_page_title'] ) ) : 'Access Denied';
		$updated['blocked_page_desc']      = isset( $_POST['blocked_page_desc'] ) ? sanitize_textarea_field( wp_unslash( $_POST['blocked_page_desc'] ) ) : '';
		$bg_raw                            = isset( $_POST['blocked_page_bg'] ) ? sanitize_text_field( wp_unslash( $_POST['blocked_page_bg'] ) ) : '#0f172a';
		$updated['blocked_page_bg']        = '' !== $bg_raw ? $bg_raw : '#0f172a';
		$updated['blocked_page_logo']      = isset( $_POST['blocked_page_logo'] ) ? esc_url_raw( wp_unslash( $_POST['blocked_page_logo'] ) ) : '';
		$updated['blocked_page_contact']   = isset( $_POST['blocked_page_contact'] ) ? sanitize_text_field( wp_unslash( $_POST['blocked_page_contact'] ) ) : '';
		$http_code                         = isset( $_POST['blocked_page_http_code'] ) ? (int) $_POST['blocked_page_http_code'] : 403;
		$updated['blocked_page_http_code'] = in_array( $http_code, array( 403, 404, 451, 503 ), true ) ? $http_code : 403;

		$auto_wl_self = ! empty( $_POST['auto_whitelist_self'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['auto_whitelist_self'] ) );
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		// Lockout protection when enabling module or changing default policy to block.
		if ( '1' === $updated['enabled'] && '0' === $updated['emergency_disable'] && '1' === $updated['lockout_protection'] ) {
			$admin_ip = Srkp_RBAM_IP_Utils::get_client_ip( $updated );
			if ( '' !== $admin_ip ) {
				$sim = Srkp_RBAM_IP_Security_Engine::evaluate( $admin_ip, null, $updated );
				if ( 'block' === $sim['action'] ) {
					if ( $auto_wl_self ) {
						$updated['trusted_admin_ips'][] = $admin_ip;
						$updated['trusted_admin_ips']   = array_values( array_unique( $updated['trusted_admin_ips'] ) );
					} else {
						wp_send_json_error(
							array(
								'code'     => 'lockout_warning',
								'admin_ip' => $admin_ip,
								'message'  => sprintf(
									/* translators: 1: admin IP, 2: rule name */
									__( 'Lockout Protection: Saving these settings would block your current IP (%1$s) due to [%2$s].', 'srkp-role-based-admin-menu' ),
									$admin_ip,
									$sim['applied_rule']
								),
							)
						);
					}
				}
			}
		}

		Srkp_RBAM_IP_Security_DB::update_settings( $updated );
		Srkp_RBAM_GeoIP::sync_cron_schedule();

		wp_send_json_success(
			array(
				'message'           => __( 'Security settings saved successfully!', 'srkp-role-based-admin-menu' ),
				'trusted_admin_ips' => implode( "\n", $updated['trusted_admin_ips'] ),
				'trusted_proxies'   => implode( "\n", $updated['trusted_proxies'] ),
			)
		);
	}

	/**
	 * AJAX: Quick toggle for individual feature switches (country_blocking, city_blocking, enabled, emergency_disable).
	 */
	public function ajax_toggle_feature() {
		$this->verify_ajax_access();

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified above.
		$feature = isset( $_POST['feature'] ) ? sanitize_key( wp_unslash( $_POST['feature'] ) ) : '';
		$value   = ( isset( $_POST['value'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['value'] ) ) ) ? '1' : '0';
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$allowed = array( 'country_blocking', 'city_blocking', 'enabled', 'emergency_disable' );
		if ( ! in_array( $feature, $allowed, true ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid feature toggle.', 'srkp-role-based-admin-menu' ) ) );
		}

		$settings             = Srkp_RBAM_IP_Security_DB::get_settings();
		$settings[ $feature ] = $value;
		Srkp_RBAM_IP_Security_DB::update_settings( $settings );

		wp_send_json_success(
			array(
				'message' => __( 'Setting updated.', 'srkp-role-based-admin-menu' ),
				'feature' => $feature,
				'value'   => $value,
			)
		);
	}

	/**
	 * AJAX: Trigger MaxMind GeoLite2 database update.
	 */
	public function ajax_update_geoip() {
		$this->verify_ajax_access();

		$result = Srkp_RBAM_GeoIP::update_maxmind_database();
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success(
			array(
				'message'    => __( 'GeoLite2 database updated and validated successfully!', 'srkp-role-based-admin-menu' ),
				'geo_status' => $result,
			)
		);
	}

	/**
	 * AJAX: Handle manual .mmdb upload.
	 */
	public function ajax_upload_mmdb() {
		$this->verify_ajax_access();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( empty( $_FILES['mmdb_file'] ) ) {
			wp_send_json_error( array( 'message' => __( 'No .mmdb file received.', 'srkp-role-based-admin-menu' ) ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$result = Srkp_RBAM_GeoIP::handle_manual_upload( $_FILES['mmdb_file'] );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success(
			array(
				'message'    => __( 'GeoIP database uploaded and validated successfully!', 'srkp-role-based-admin-menu' ),
				'geo_status' => $result,
			)
		);
	}

	/**
	 * AJAX: Rule priority simulator for testing any IP/Country/City combination.
	 */
	public function ajax_test_ip() {
		$this->verify_ajax_access();

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified above.
		$raw_ip       = isset( $_POST['ip'] ) ? sanitize_text_field( wp_unslash( $_POST['ip'] ) ) : '';
		$country_code = isset( $_POST['country_code'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_POST['country_code'] ) ) ) : '';
		$state_name   = isset( $_POST['state_name'] ) ? sanitize_text_field( wp_unslash( $_POST['state_name'] ) ) : '';
		$city_name    = isset( $_POST['city_name'] ) ? sanitize_text_field( wp_unslash( $_POST['city_name'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$ip = Srkp_RBAM_IP_Utils::normalize_ip( $raw_ip );
		if ( '' === $ip ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a valid IPv4 or IPv6 address.', 'srkp-role-based-admin-menu' ) ) );
		}

		$geo_override = null;
		if ( '' !== $country_code || '' !== $city_name ) {
			$geo_override = array(
				'ip'           => $ip,
				'country_code' => $country_code,
				'country_name' => '' !== $country_code ? Srkp_RBAM_Geo_Data::get_country_name( $country_code ) : '',
				'state_name'   => $state_name,
				'city_name'    => $city_name,
				'source'       => 'simulation',
			);
		}

		$decision = Srkp_RBAM_IP_Security_Engine::evaluate( $ip, $geo_override );
		wp_send_json_success( array( 'decision' => $decision ) );
	}

	/**
	 * AJAX: One-click add current administrator IP to Trusted Admin Whitelist.
	 */
	public function ajax_add_self_trusted() {
		$this->verify_ajax_access();

		$settings = Srkp_RBAM_IP_Security_DB::get_settings();
		$self_ip  = Srkp_RBAM_IP_Utils::get_client_ip( $settings );

		if ( '' === $self_ip ) {
			wp_send_json_error( array( 'message' => __( 'Could not detect your current IP address.', 'srkp-role-based-admin-menu' ) ) );
		}

		$trusted = is_array( $settings['trusted_admin_ips'] ) ? $settings['trusted_admin_ips'] : array();
		if ( ! in_array( $self_ip, $trusted, true ) ) {
			$trusted[] = $self_ip;
		}
		$settings['trusted_admin_ips'] = array_values( array_unique( $trusted ) );
		Srkp_RBAM_IP_Security_DB::update_settings( $settings );

		wp_send_json_success(
			array(
				'message'           => sprintf( __( 'Your IP (%s) has been added to Trusted Admin IPs!', 'srkp-role-based-admin-menu' ), $self_ip ),
				'trusted_admin_ips' => implode( "\n", $settings['trusted_admin_ips'] ),
				'self_ip'           => $self_ip,
			)
		);
	}

	/**
	 * AJAX: Regenerate the secret emergency bypass token.
	 */
	public function ajax_regen_bypass_key() {
		$this->verify_ajax_access();

		$settings                         = Srkp_RBAM_IP_Security_DB::get_settings();
		$settings['emergency_bypass_key'] = wp_generate_password( 24, false, false );
		Srkp_RBAM_IP_Security_DB::update_settings( $settings );

		wp_send_json_success(
			array(
				'message'    => __( 'Emergency bypass token regenerated.', 'srkp-role-based-admin-menu' ),
				'bypass_key' => $settings['emergency_bypass_key'],
				'bypass_url' => add_query_arg( 'srkp_emergency_bypass', $settings['emergency_bypass_key'], wp_login_url() ),
			)
		);
	}

	/**
	 * Enforce admin lockout protection before inserting/updating an active IP block rule.
	 *
	 * @param array  $parsed       Parsed IP/CIDR/range array.
	 * @param string $reason       Rule reason.
	 * @param bool   $auto_wl_self Whether admin confirmed auto-whitelisting their IP.
	 */
	private function guard_lockout_for_ip_rule( $parsed, $reason, $auto_wl_self ) {
		$settings = Srkp_RBAM_IP_Security_DB::get_settings();
		if ( empty( $settings['lockout_protection'] ) || '1' !== (string) $settings['lockout_protection'] ) {
			return;
		}

		$check = Srkp_RBAM_IP_Security_Engine::check_admin_lockout(
			array(
				'extra_ip_rule' => array(
					'rule_type'   => $parsed['rule_type'],
					'rule_action' => 'block',
					'ip_value'    => $parsed['ip_value'],
					'reason'      => $reason,
				),
			)
		);

		if ( ! $check['locked_out'] ) {
			return;
		}

		if ( $auto_wl_self && '' !== $check['admin_ip'] ) {
			$settings['trusted_admin_ips'][] = $check['admin_ip'];
			$settings['trusted_admin_ips']   = array_values( array_unique( $settings['trusted_admin_ips'] ) );
			Srkp_RBAM_IP_Security_DB::update_settings( $settings );
			return;
		}

		wp_send_json_error(
			array(
				'code'     => 'lockout_warning',
				'admin_ip' => $check['admin_ip'],
				'message'  => sprintf(
					/* translators: 1: admin IP, 2: target expression */
					__( 'Lockout Protection: Blocking %2$s would lock out your current IP (%1$s). Add your IP to Trusted Admin IPs first to proceed safely.', 'srkp-role-based-admin-menu' ),
					$check['admin_ip'],
					$parsed['ip_value']
				),
			)
		);
	}

	/**
	 * Enforce admin lockout protection before inserting/updating a geo block rule.
	 *
	 * @param array $geo_rule     Proposed geo rule array.
	 * @param bool  $auto_wl_self Whether admin confirmed auto-whitelisting their IP.
	 */
	private function guard_lockout_for_geo_rule( $geo_rule, $auto_wl_self ) {
		$settings = Srkp_RBAM_IP_Security_DB::get_settings();
		if ( empty( $settings['lockout_protection'] ) || '1' !== (string) $settings['lockout_protection'] ) {
			return;
		}

		$check = Srkp_RBAM_IP_Security_Engine::check_admin_lockout(
			array(
				'extra_geo_rule' => $geo_rule,
			)
		);

		if ( ! $check['locked_out'] ) {
			return;
		}

		if ( $auto_wl_self && '' !== $check['admin_ip'] ) {
			$settings['trusted_admin_ips'][] = $check['admin_ip'];
			$settings['trusted_admin_ips']   = array_values( array_unique( $settings['trusted_admin_ips'] ) );
			Srkp_RBAM_IP_Security_DB::update_settings( $settings );
			return;
		}

		wp_send_json_error(
			array(
				'code'     => 'lockout_warning',
				'admin_ip' => $check['admin_ip'],
				'message'  => sprintf(
					/* translators: %s: admin IP */
					__( 'Lockout Protection: This location rule would block your current IP (%s). Add your IP to Trusted Admin IPs first to proceed safely.', 'srkp-role-based-admin-menu' ),
					$check['admin_ip']
				),
			)
		);
	}

	/**
	 * Format log rows with flags and localized timestamps for JS tables.
	 *
	 * @param array $rows Raw log rows.
	 * @return array
	 */
	private function format_logs_for_js( $rows ) {
		$formatted = array();
		foreach ( $rows as $row ) {
			$row['flag']          = Srkp_RBAM_IP_Utils::get_country_flag( $row['country_code'] );
			$row['created_local'] = $this->utc_to_local_display( $row['created_at'] );
			$formatted[]          = $row;
		}
		return $formatted;
	}

	/**
	 * Convert a UTC MySQL datetime string to WordPress site timezone display string.
	 *
	 * @param string $utc_datetime MySQL datetime in UTC.
	 * @return string
	 */
	private function utc_to_local_display( $utc_datetime ) {
		if ( empty( $utc_datetime ) ) {
			return '';
		}
		try {
			$dt = new DateTimeImmutable( $utc_datetime, new DateTimeZone( 'UTC' ) );
			$tz = function_exists( 'wp_timezone' ) ? wp_timezone() : new DateTimeZone( 'UTC' );
			return $dt->setTimezone( $tz )->format( 'Y-m-d H:i:s' );
		} catch ( Exception $e ) {
			return (string) $utc_datetime;
		}
	}

	/**
	 * Convert a UTC MySQL datetime string to HTML datetime-local input value in site timezone.
	 *
	 * @param string $utc_datetime MySQL datetime in UTC.
	 * @return string
	 */
	private function utc_to_input_value( $utc_datetime ) {
		if ( empty( $utc_datetime ) ) {
			return '';
		}
		try {
			$dt = new DateTimeImmutable( $utc_datetime, new DateTimeZone( 'UTC' ) );
			$tz = function_exists( 'wp_timezone' ) ? wp_timezone() : new DateTimeZone( 'UTC' );
			return $dt->setTimezone( $tz )->format( 'Y-m-d\TH:i' );
		} catch ( Exception $e ) {
			return '';
		}
	}
}
