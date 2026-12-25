<?php
/**
 * Database layer for the SRKP IP Security module.
 *
 * Uses dbDelta for schema installation and upgrades, prepared statements for
 * every query, proper indexes, and safe multisite support.
 *
 * @since      1.1.0
 * @package    Srkp_Role_Based_Admin_Menu
 * @subpackage Srkp_Role_Based_Admin_Menu/includes/ip-security
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Srkp_RBAM_IP_Security_DB {

	/**
	 * Current IP Security database schema version.
	 */
	const DB_VERSION = '1.0.0';

	/**
	 * Option name holding database schema version.
	 */
	const DB_VERSION_OPTION = 'srkp_rbam_ip_db_version';

	/**
	 * Option name holding IP Security settings (kept separate from menu rules settings).
	 */
	const SETTINGS_OPTION = 'srkp_rbam_ip_security_settings';

	/**
	 * Table names helper.
	 *
	 * @return array<string, string>
	 */
	public static function get_tables() {
		global $wpdb;
		return array(
			'ip_rules'    => $wpdb->prefix . 'srkp_rbam_ip_rules',
			'geo_rules'   => $wpdb->prefix . 'srkp_rbam_geo_rules',
			'logs'        => $wpdb->prefix . 'srkp_rbam_ip_logs',
			'geoip_cache' => $wpdb->prefix . 'srkp_rbam_geoip_cache',
		);
	}

	/**
	 * Default IP Security settings.
	 *
	 * @return array
	 */
	public static function get_default_settings() {
		return array(
			'enabled'                 => '0', // Safe default off until admin reviews rules & enables.
			'emergency_disable'       => '0',
			'emergency_bypass_key'    => wp_generate_password( 24, false, false ),
			'country_blocking'        => '1',
			'city_blocking'           => '1',
			'geoip_enabled'           => '1',
			'default_policy'          => 'allow', // 'allow' or 'block'.
			'lockout_protection'      => '1',
			'trusted_admin_ips'       => array(),
			'trust_proxies'           => '0',
			'trusted_proxies'         => array(),
			'proxy_header'            => 'http_x_forwarded_for',
			'maxmind_account_id'      => '',
			'maxmind_license_key'     => '',
			'maxmind_edition'         => 'GeoLite2-City',
			'custom_mmdb_path'        => '',
			'geoip_auto_update'       => '0',
			'geoip_update_frequency'  => 'weekly', // 'daily', 'weekly', 'monthly'.
			'geoip_cache_ttl_hours'   => 24,
			'log_blocked_requests'    => '1',
			'log_allowed_requests'    => '0',
			'log_retention_days'      => 30,
			'blocked_page_title'      => 'Access Denied',
			'blocked_page_desc'       => 'Your access to this website has been restricted due to security policies.',
			'blocked_page_bg'         => '#0f172a',
			'blocked_page_logo'       => '',
			'blocked_page_contact'    => '',
			'blocked_page_http_code'  => 403,
			'exempt_wp_cron'          => '1',
			'exempt_admin_logged_in'  => '0',
		);
	}

	/**
	 * Get merged IP Security settings.
	 *
	 * @return array
	 */
	public static function get_settings() {
		$saved    = get_option( self::SETTINGS_OPTION, array() );
		$defaults = self::get_default_settings();

		// Avoid regenerating bypass key on every read if option already exists.
		if ( is_array( $saved ) && isset( $saved['emergency_bypass_key'] ) && '' !== $saved['emergency_bypass_key'] ) {
			$defaults['emergency_bypass_key'] = $saved['emergency_bypass_key'];
		}

		return wp_parse_args( is_array( $saved ) ? $saved : array(), $defaults );
	}

	/**
	 * Save settings option safely.
	 *
	 * @param array $settings Settings array.
	 * @return bool
	 */
	public static function update_settings( $settings ) {
		return update_option( self::SETTINGS_OPTION, $settings, false );
	}

	/**
	 * Install or upgrade database tables via dbDelta.
	 */
	public static function install() {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();
		$tables          = self::get_tables();

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$sql_ip_rules = "CREATE TABLE {$tables['ip_rules']} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			rule_type varchar(20) NOT NULL DEFAULT 'ip',
			rule_action varchar(10) NOT NULL DEFAULT 'block',
			ip_version tinyint(3) unsigned NOT NULL DEFAULT 4,
			ip_value varchar(100) NOT NULL,
			range_start varbinary(16) DEFAULT NULL,
			range_end varbinary(16) DEFAULT NULL,
			reason varchar(255) NOT NULL DEFAULT '',
			is_permanent tinyint(1) NOT NULL DEFAULT 1,
			expires_at datetime DEFAULT NULL,
			status varchar(12) NOT NULL DEFAULT 'active',
			created_by bigint(20) unsigned NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY idx_lookup (status, rule_type, rule_action, ip_version),
			KEY idx_ip_value (ip_value),
			KEY idx_expires (expires_at),
			KEY idx_range (ip_version, range_start, range_end)
		) {$charset_collate};";

		$sql_geo_rules = "CREATE TABLE {$tables['geo_rules']} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			geo_type varchar(10) NOT NULL DEFAULT 'country',
			country_code char(2) NOT NULL,
			country_name varchar(100) NOT NULL,
			state_name varchar(100) NOT NULL DEFAULT '',
			city_name varchar(120) NOT NULL DEFAULT '',
			rule_action varchar(10) NOT NULL DEFAULT 'block',
			reason varchar(255) NOT NULL DEFAULT '',
			status varchar(12) NOT NULL DEFAULT 'active',
			created_by bigint(20) unsigned NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY idx_geo_lookup (status, geo_type, country_code, rule_action),
			KEY idx_city (country_code, city_name)
		) {$charset_collate};";

		$sql_logs = "CREATE TABLE {$tables['logs']} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			reference_id varchar(24) NOT NULL,
			ip_address varchar(45) NOT NULL,
			ip_version tinyint(3) unsigned NOT NULL DEFAULT 4,
			country_code char(2) NOT NULL DEFAULT '',
			country_name varchar(100) NOT NULL DEFAULT '',
			state_name varchar(100) NOT NULL DEFAULT '',
			city_name varchar(120) NOT NULL DEFAULT '',
			request_url text NOT NULL,
			request_method varchar(10) NOT NULL DEFAULT 'GET',
			action_taken varchar(10) NOT NULL DEFAULT 'blocked',
			reason varchar(255) NOT NULL DEFAULT '',
			applied_rule varchar(255) NOT NULL DEFAULT '',
			rule_priority tinyint(3) unsigned NOT NULL DEFAULT 0,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			user_agent varchar(500) NOT NULL DEFAULT '',
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY idx_created_at (created_at),
			KEY idx_action_date (action_taken, created_at),
			KEY idx_ip (ip_address),
			KEY idx_country (country_code),
			KEY idx_ref (reference_id)
		) {$charset_collate};";

		$sql_geoip_cache = "CREATE TABLE {$tables['geoip_cache']} (
			ip_bin varbinary(16) NOT NULL,
			ip_address varchar(45) NOT NULL,
			country_code char(2) NOT NULL DEFAULT '',
			country_name varchar(100) NOT NULL DEFAULT '',
			state_name varchar(100) NOT NULL DEFAULT '',
			city_name varchar(120) NOT NULL DEFAULT '',
			source varchar(30) NOT NULL DEFAULT 'unavailable',
			cached_at datetime NOT NULL,
			expires_at datetime NOT NULL,
			PRIMARY KEY  (ip_bin),
			KEY idx_expires (expires_at)
		) {$charset_collate};";

		dbDelta( $sql_ip_rules );
		dbDelta( $sql_geo_rules );
		dbDelta( $sql_logs );
		dbDelta( $sql_geoip_cache );

		update_option( self::DB_VERSION_OPTION, self::DB_VERSION, false );

		if ( false === get_option( self::SETTINGS_OPTION ) ) {
			add_option( self::SETTINGS_OPTION, self::get_default_settings(), '', false );
		}
	}

	/**
	 * Run database upgrade check on plugins_loaded.
	 */
	public static function maybe_upgrade() {
		$installed = get_option( self::DB_VERSION_OPTION, '' );
		if ( self::DB_VERSION !== $installed ) {
			self::install();
		}
	}

	/**
	 * Drop custom tables on uninstall.
	 */
	public static function drop_tables() {
		global $wpdb;
		$tables = self::get_tables();
		foreach ( $tables as $table ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$wpdb->query( "DROP TABLE IF EXISTS `{$table}`" );
		}
		delete_option( self::DB_VERSION_OPTION );
		delete_option( self::SETTINGS_OPTION );
	}

	/**
	 * Insert an IP / CIDR / range rule.
	 *
	 * @param array $data Rule attributes.
	 * @return int|WP_Error Inserted row ID or WP_Error.
	 */
	public static function insert_ip_rule( $data ) {
		global $wpdb;
		$tables = self::get_tables();

		$parsed = Srkp_RBAM_IP_Utils::parse_target( isset( $data['ip_value'] ) ? $data['ip_value'] : '' );
		if ( is_wp_error( $parsed ) ) {
			return $parsed;
		}

		$rule_action  = ( isset( $data['rule_action'] ) && 'allow' === $data['rule_action'] ) ? 'allow' : 'block';
		$reason       = isset( $data['reason'] ) ? substr( sanitize_text_field( $data['reason'] ), 0, 255 ) : '';
		$is_permanent = isset( $data['is_permanent'] ) ? (int) (bool) $data['is_permanent'] : 1;
		$expires_at   = null;

		if ( 0 === $is_permanent && ! empty( $data['expires_at'] ) ) {
			$expires_at = self::normalize_datetime( $data['expires_at'] );
			if ( null === $expires_at ) {
				return new WP_Error( 'invalid_expiry', __( 'Invalid expiration date/time provided.', 'srkp-role-based-admin-menu' ) );
			}
		} else {
			$is_permanent = 1;
		}

		$status = ( isset( $data['status'] ) && 'inactive' === $data['status'] ) ? 'inactive' : 'active';
		$now    = current_time( 'mysql', true );

		// Avoid duplicate active/inactive entries with identical type + value + action.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$existing_id = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$tables['ip_rules']} WHERE rule_type = %s AND ip_value = %s AND rule_action = %s LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$parsed['rule_type'],
				$parsed['ip_value'],
				$rule_action
			)
		);

		$row_data = array(
			'rule_type'    => $parsed['rule_type'],
			'rule_action'  => $rule_action,
			'ip_version'   => $parsed['ip_version'],
			'ip_value'     => $parsed['ip_value'],
			'range_start'  => $parsed['range_start'],
			'range_end'    => $parsed['range_end'],
			'reason'       => $reason,
			'is_permanent' => $is_permanent,
			'expires_at'   => $expires_at,
			'status'       => $status,
			'updated_at'   => $now,
		);

		$formats = array( '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s' );

		if ( $existing_id ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$updated = $wpdb->update(
				$tables['ip_rules'],
				$row_data,
				array( 'id' => (int) $existing_id ),
				$formats,
				array( '%d' )
			);
			if ( false === $updated ) {
				return new WP_Error( 'db_error', __( 'Failed updating existing IP rule.', 'srkp-role-based-admin-menu' ) );
			}
			self::flush_rules_cache();
			return (int) $existing_id;
		}

		$row_data['created_by'] = get_current_user_id();
		$row_data['created_at'] = $now;
		$formats[]              = '%d';
		$formats[]              = '%s';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$inserted = $wpdb->insert( $tables['ip_rules'], $row_data, $formats );
		if ( false === $inserted ) {
			return new WP_Error( 'db_error', __( 'Failed saving IP rule to database.', 'srkp-role-based-admin-menu' ) );
		}

		self::flush_rules_cache();
		return (int) $wpdb->insert_id;
	}

	/**
	 * Update an existing IP rule by ID.
	 *
	 * @param int   $id   Rule ID.
	 * @param array $data Updated fields.
	 * @return bool|WP_Error
	 */
	public static function update_ip_rule( $id, $data ) {
		global $wpdb;
		$tables = self::get_tables();
		$id     = (int) $id;

		if ( $id <= 0 ) {
			return new WP_Error( 'invalid_id', __( 'Invalid rule ID.', 'srkp-role-based-admin-menu' ) );
		}

		$existing = self::get_ip_rule( $id );
		if ( ! $existing ) {
			return new WP_Error( 'not_found', __( 'IP rule not found.', 'srkp-role-based-admin-menu' ) );
		}

		$ip_input = isset( $data['ip_value'] ) ? $data['ip_value'] : $existing['ip_value'];
		$parsed   = Srkp_RBAM_IP_Utils::parse_target( $ip_input );
		if ( is_wp_error( $parsed ) ) {
			return $parsed;
		}

		$rule_action  = isset( $data['rule_action'] ) ? ( 'allow' === $data['rule_action'] ? 'allow' : 'block' ) : $existing['rule_action'];
		$reason       = isset( $data['reason'] ) ? substr( sanitize_text_field( $data['reason'] ), 0, 255 ) : $existing['reason'];
		$is_permanent = isset( $data['is_permanent'] ) ? (int) (bool) $data['is_permanent'] : (int) $existing['is_permanent'];
		$expires_at   = $existing['expires_at'];

		if ( 0 === $is_permanent ) {
			if ( isset( $data['expires_at'] ) && '' !== $data['expires_at'] ) {
				$expires_at = self::normalize_datetime( $data['expires_at'] );
				if ( null === $expires_at ) {
					return new WP_Error( 'invalid_expiry', __( 'Invalid expiration date/time provided.', 'srkp-role-based-admin-menu' ) );
				}
			}
		} else {
			$expires_at = null;
		}

		$status = isset( $data['status'] ) ? ( 'inactive' === $data['status'] ? 'inactive' : 'active' ) : $existing['status'];

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$updated = $wpdb->update(
			$tables['ip_rules'],
			array(
				'rule_type'    => $parsed['rule_type'],
				'rule_action'  => $rule_action,
				'ip_version'   => $parsed['ip_version'],
				'ip_value'     => $parsed['ip_value'],
				'range_start'  => $parsed['range_start'],
				'range_end'    => $parsed['range_end'],
				'reason'       => $reason,
				'is_permanent' => $is_permanent,
				'expires_at'   => $expires_at,
				'status'       => $status,
				'updated_at'   => current_time( 'mysql', true ),
			),
			array( 'id' => $id ),
			array( '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s' ),
			array( '%d' )
		);

		if ( false === $updated ) {
			return new WP_Error( 'db_error', __( 'Failed updating IP rule.', 'srkp-role-based-admin-menu' ) );
		}

		self::flush_rules_cache();
		return true;
	}

	/**
	 * Fetch a single IP rule by ID.
	 *
	 * @param int $id Rule ID.
	 * @return array|null
	 */
	public static function get_ip_rule( $id ) {
		global $wpdb;
		$tables = self::get_tables();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			$wpdb->prepare( "SELECT id, rule_type, rule_action, ip_version, ip_value, reason, is_permanent, expires_at, status, created_by, created_at, updated_at FROM {$tables['ip_rules']} WHERE id = %d", (int) $id ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);
		return is_array( $row ) ? $row : null;
	}

	/**
	 * Delete an IP rule by ID.
	 *
	 * @param int $id Rule ID.
	 * @return bool
	 */
	public static function delete_ip_rule( $id ) {
		global $wpdb;
		$tables = self::get_tables();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$deleted = $wpdb->delete( $tables['ip_rules'], array( 'id' => (int) $id ), array( '%d' ) );
		self::flush_rules_cache();
		return false !== $deleted;
	}

	/**
	 * Query IP rules with filters and pagination.
	 *
	 * @param array $args Query filters.
	 * @return array{items: array, total: int}
	 */
	public static function get_ip_rules( $args = array() ) {
		global $wpdb;
		$tables = self::get_tables();

		$where  = array( '1=1' );
		$params = array();

		if ( ! empty( $args['rule_types'] ) && is_array( $args['rule_types'] ) ) {
			$placeholders = implode( ',', array_fill( 0, count( $args['rule_types'] ), '%s' ) );
			$where[]      = "rule_type IN ({$placeholders})";
			foreach ( $args['rule_types'] as $t ) {
				$params[] = sanitize_key( $t );
			}
		} elseif ( ! empty( $args['rule_type'] ) ) {
			$where[]  = 'rule_type = %s';
			$params[] = sanitize_key( $args['rule_type'] );
		}

		if ( ! empty( $args['rule_action'] ) ) {
			$where[]  = 'rule_action = %s';
			$params[] = ( 'allow' === $args['rule_action'] ) ? 'allow' : 'block';
		}

		if ( ! empty( $args['status'] ) ) {
			$where[]  = 'status = %s';
			$params[] = ( 'inactive' === $args['status'] ) ? 'inactive' : 'active';
		}

		if ( ! empty( $args['search'] ) ) {
			$like     = '%' . $wpdb->esc_like( sanitize_text_field( $args['search'] ) ) . '%';
			$where[]  = '(ip_value LIKE %s OR reason LIKE %s)';
			$params[] = $like;
			$params[] = $like;
		}

		$where_sql = implode( ' AND ', $where );
		$limit     = isset( $args['limit'] ) ? max( 1, min( 500, (int) $args['limit'] ) ) : 50;
		$offset    = isset( $args['offset'] ) ? max( 0, (int) $args['offset'] ) : 0;

		$count_sql = "SELECT COUNT(*) FROM {$tables['ip_rules']} WHERE {$where_sql}";
		$data_sql  = "SELECT id, rule_type, rule_action, ip_version, ip_value, reason, is_permanent, expires_at, status, created_by, created_at, updated_at FROM {$tables['ip_rules']} WHERE {$where_sql} ORDER BY id DESC LIMIT %d OFFSET %d";

		if ( ! empty( $params ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			$total = (int) $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) );
			$data_params = array_merge( $params, array( $limit, $offset ) );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			$items = $wpdb->get_results( $wpdb->prepare( $data_sql, $data_params ), ARRAY_A );
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			$total = (int) $wpdb->get_var( $count_sql );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			$items = $wpdb->get_results( $wpdb->prepare( $data_sql, $limit, $offset ), ARRAY_A );
		}

		return array(
			'items' => is_array( $items ) ? $items : array(),
			'total' => $total,
		);
	}

	/**
	 * Fast lookup of active, non-expired IP rules matching a specific binary IP.
	 * Uses indexed VARBINARY(16) range comparison for both IPv4 and IPv6.
	 *
	 * @param string $ip_bin16  16-byte binary IP.
	 * @param int    $ip_version 4 or 6.
	 * @return array Matching rules ordered by priority (exact allow, exact block, range allow, range block).
	 */
	public static function find_matching_ip_rules( $ip_bin16, $ip_version ) {
		global $wpdb;
		$tables = self::get_tables();
		$now    = current_time( 'mysql', true );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, rule_type, rule_action, ip_version, ip_value, reason, expires_at
				FROM {$tables['ip_rules']}
				WHERE status = 'active'
					AND ip_version = %d
					AND (is_permanent = 1 OR expires_at IS NULL OR expires_at > %s)
					AND range_start <= %s
					AND range_end >= %s
				ORDER BY
					CASE
						WHEN rule_type = 'ip' AND rule_action = 'allow' THEN 2
						WHEN rule_type = 'ip' AND rule_action = 'block' THEN 3
						WHEN rule_type IN ('cidr','range') AND rule_action = 'allow' THEN 4
						WHEN rule_type IN ('cidr','range') AND rule_action = 'block' THEN 5
						ELSE 9
					END ASC,
					id DESC
				LIMIT 10", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				(int) $ip_version,
				$now,
				$ip_bin16,
				$ip_bin16
			),
			ARRAY_A
		);

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Insert or update a country/city geo rule.
	 *
	 * @param array $data Geo rule fields.
	 * @return int|WP_Error Inserted/updated ID or WP_Error.
	 */
	public static function insert_geo_rule( $data ) {
		global $wpdb;
		$tables = self::get_tables();

		$geo_type     = ( isset( $data['geo_type'] ) && 'city' === $data['geo_type'] ) ? 'city' : 'country';
		$country_code = isset( $data['country_code'] ) ? strtoupper( sanitize_text_field( $data['country_code'] ) ) : '';
		if ( ! preg_match( '/^[A-Z]{2}$/', $country_code ) ) {
			return new WP_Error( 'invalid_country', __( 'Please select a valid country.', 'srkp-role-based-admin-menu' ) );
		}

		$country_name = ! empty( $data['country_name'] )
			? sanitize_text_field( $data['country_name'] )
			: Srkp_RBAM_Geo_Data::get_country_name( $country_code );

		$state_name = isset( $data['state_name'] ) ? substr( sanitize_text_field( $data['state_name'] ), 0, 100 ) : '';
		$city_name  = isset( $data['city_name'] ) ? substr( sanitize_text_field( $data['city_name'] ), 0, 120 ) : '';

		if ( 'city' === $geo_type && '' === $city_name ) {
			return new WP_Error( 'empty_city', __( 'City name is required for city rules.', 'srkp-role-based-admin-menu' ) );
		}

		if ( 'country' === $geo_type ) {
			$state_name = '';
			$city_name  = '';
		}

		$rule_action = ( isset( $data['rule_action'] ) && 'allow' === $data['rule_action'] ) ? 'allow' : 'block';
		$reason      = isset( $data['reason'] ) ? substr( sanitize_text_field( $data['reason'] ), 0, 255 ) : '';
		$status      = ( isset( $data['status'] ) && 'inactive' === $data['status'] ) ? 'inactive' : 'active';
		$now         = current_time( 'mysql', true );

		// Upsert duplicate country or country+state+city rule.
		if ( 'country' === $geo_type ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$existing_id = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT id FROM {$tables['geo_rules']} WHERE geo_type = 'country' AND country_code = %s LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$country_code
				)
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$existing_id = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT id FROM {$tables['geo_rules']} WHERE geo_type = 'city' AND country_code = %s AND LOWER(city_name) = LOWER(%s) AND LOWER(state_name) = LOWER(%s) LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$country_code,
					$city_name,
					$state_name
				)
			);
		}

		$row_data = array(
			'geo_type'     => $geo_type,
			'country_code' => $country_code,
			'country_name' => $country_name,
			'state_name'   => $state_name,
			'city_name'    => $city_name,
			'rule_action'  => $rule_action,
			'reason'       => $reason,
			'status'       => $status,
			'updated_at'   => $now,
		);
		$formats = array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' );

		if ( $existing_id ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$updated = $wpdb->update( $tables['geo_rules'], $row_data, array( 'id' => (int) $existing_id ), $formats, array( '%d' ) );
			if ( false === $updated ) {
				return new WP_Error( 'db_error', __( 'Failed updating geo rule.', 'srkp-role-based-admin-menu' ) );
			}
			self::flush_rules_cache();
			return (int) $existing_id;
		}

		$row_data['created_by'] = get_current_user_id();
		$row_data['created_at'] = $now;
		$formats[]              = '%d';
		$formats[]              = '%s';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$inserted = $wpdb->insert( $tables['geo_rules'], $row_data, $formats );
		if ( false === $inserted ) {
			return new WP_Error( 'db_error', __( 'Failed saving geo rule.', 'srkp-role-based-admin-menu' ) );
		}

		self::flush_rules_cache();
		return (int) $wpdb->insert_id;
	}

	/**
	 * Update an existing geo rule by ID.
	 *
	 * @param int   $id   Rule ID.
	 * @param array $data Updated fields.
	 * @return bool|WP_Error
	 */
	public static function update_geo_rule( $id, $data ) {
		global $wpdb;
		$tables = self::get_tables();
		$id     = (int) $id;

		$existing = self::get_geo_rule( $id );
		if ( ! $existing ) {
			return new WP_Error( 'not_found', __( 'Geo rule not found.', 'srkp-role-based-admin-menu' ) );
		}

		$rule_action = isset( $data['rule_action'] ) ? ( 'allow' === $data['rule_action'] ? 'allow' : 'block' ) : $existing['rule_action'];
		$reason      = isset( $data['reason'] ) ? substr( sanitize_text_field( $data['reason'] ), 0, 255 ) : $existing['reason'];
		$status      = isset( $data['status'] ) ? ( 'inactive' === $data['status'] ? 'inactive' : 'active' ) : $existing['status'];
		$state_name  = isset( $data['state_name'] ) ? substr( sanitize_text_field( $data['state_name'] ), 0, 100 ) : $existing['state_name'];
		$city_name   = isset( $data['city_name'] ) ? substr( sanitize_text_field( $data['city_name'] ), 0, 120 ) : $existing['city_name'];

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$updated = $wpdb->update(
			$tables['geo_rules'],
			array(
				'rule_action' => $rule_action,
				'state_name'  => 'city' === $existing['geo_type'] ? $state_name : '',
				'city_name'   => 'city' === $existing['geo_type'] ? $city_name : '',
				'reason'      => $reason,
				'status'      => $status,
				'updated_at'  => current_time( 'mysql', true ),
			),
			array( 'id' => $id ),
			array( '%s', '%s', '%s', '%s', '%s', '%s' ),
			array( '%d' )
		);

		if ( false === $updated ) {
			return new WP_Error( 'db_error', __( 'Failed updating geo rule.', 'srkp-role-based-admin-menu' ) );
		}

		self::flush_rules_cache();
		return true;
	}

	/**
	 * Fetch a single geo rule by ID.
	 *
	 * @param int $id Rule ID.
	 * @return array|null
	 */
	public static function get_geo_rule( $id ) {
		global $wpdb;
		$tables = self::get_tables();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$tables['geo_rules']} WHERE id = %d", (int) $id ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);
		return is_array( $row ) ? $row : null;
	}

	/**
	 * Delete a geo rule by ID.
	 *
	 * @param int $id Rule ID.
	 * @return bool
	 */
	public static function delete_geo_rule( $id ) {
		global $wpdb;
		$tables = self::get_tables();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$deleted = $wpdb->delete( $tables['geo_rules'], array( 'id' => (int) $id ), array( '%d' ) );
		self::flush_rules_cache();
		return false !== $deleted;
	}

	/**
	 * Query geo rules with filters and pagination.
	 *
	 * @param array $args Query args.
	 * @return array{items: array, total: int}
	 */
	public static function get_geo_rules( $args = array() ) {
		global $wpdb;
		$tables = self::get_tables();

		$where  = array( '1=1' );
		$params = array();

		if ( ! empty( $args['geo_type'] ) ) {
			$where[]  = 'geo_type = %s';
			$params[] = ( 'city' === $args['geo_type'] ) ? 'city' : 'country';
		}

		if ( ! empty( $args['rule_action'] ) ) {
			$where[]  = 'rule_action = %s';
			$params[] = ( 'allow' === $args['rule_action'] ) ? 'allow' : 'block';
		}

		if ( ! empty( $args['status'] ) ) {
			$where[]  = 'status = %s';
			$params[] = ( 'inactive' === $args['status'] ) ? 'inactive' : 'active';
		}

		if ( ! empty( $args['country_code'] ) ) {
			$where[]  = 'country_code = %s';
			$params[] = strtoupper( sanitize_text_field( $args['country_code'] ) );
		}

		if ( ! empty( $args['search'] ) ) {
			$like     = '%' . $wpdb->esc_like( sanitize_text_field( $args['search'] ) ) . '%';
			$where[]  = '(country_name LIKE %s OR country_code LIKE %s OR state_name LIKE %s OR city_name LIKE %s OR reason LIKE %s)';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}

		$where_sql = implode( ' AND ', $where );
		$limit     = isset( $args['limit'] ) ? max( 1, min( 500, (int) $args['limit'] ) ) : 100;
		$offset    = isset( $args['offset'] ) ? max( 0, (int) $args['offset'] ) : 0;

		$count_sql = "SELECT COUNT(*) FROM {$tables['geo_rules']} WHERE {$where_sql}";
		$data_sql  = "SELECT * FROM {$tables['geo_rules']} WHERE {$where_sql} ORDER BY id DESC LIMIT %d OFFSET %d";

		if ( ! empty( $params ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			$total       = (int) $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) );
			$data_params = array_merge( $params, array( $limit, $offset ) );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			$items = $wpdb->get_results( $wpdb->prepare( $data_sql, $data_params ), ARRAY_A );
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			$total = (int) $wpdb->get_var( $count_sql );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			$items = $wpdb->get_results( $wpdb->prepare( $data_sql, $limit, $offset ), ARRAY_A );
		}

		return array(
			'items' => is_array( $items ) ? $items : array(),
			'total' => $total,
		);
	}

	/**
	 * Find matching active city rules for a given location.
	 *
	 * @param string $country_code Country ISO code.
	 * @param string $city_name    City name.
	 * @param string $state_name   State/region name.
	 * @return array|null Highest-priority matching city rule (allow overrides block).
	 */
	public static function find_matching_city_rule( $country_code, $city_name, $state_name = '' ) {
		if ( '' === $country_code || '' === $city_name ) {
			return null;
		}

		global $wpdb;
		$tables = self::get_tables();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$tables['geo_rules']}
				WHERE status = 'active'
					AND geo_type = 'city'
					AND country_code = %s
					AND LOWER(city_name) = LOWER(%s)
				ORDER BY CASE WHEN rule_action = 'allow' THEN 1 ELSE 2 END ASC, id DESC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				strtoupper( $country_code ),
				$city_name
			),
			ARRAY_A
		);

		if ( empty( $rows ) ) {
			return null;
		}

		// Prefer exact state match when state is specified on the rule.
		$fallback = null;
		foreach ( $rows as $row ) {
			$rule_state = trim( (string) $row['state_name'] );
			if ( '' !== $rule_state && '' !== $state_name && 0 === strcasecmp( $rule_state, $state_name ) ) {
				return $row;
			}
			if ( '' === $rule_state && null === $fallback ) {
				$fallback = $row;
			}
		}

		return $fallback;
	}

	/**
	 * Find matching active country rule for a given country code.
	 *
	 * @param string $country_code 2-letter ISO code.
	 * @return array|null
	 */
	public static function find_matching_country_rule( $country_code ) {
		if ( '' === $country_code ) {
			return null;
		}

		global $wpdb;
		$tables = self::get_tables();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$tables['geo_rules']}
				WHERE status = 'active'
					AND geo_type = 'country'
					AND country_code = %s
				ORDER BY CASE WHEN rule_action = 'allow' THEN 1 ELSE 2 END ASC, id DESC
				LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				strtoupper( $country_code )
			),
			ARRAY_A
		);

		return is_array( $row ) ? $row : null;
	}

	/**
	 * Record a security activity log entry.
	 *
	 * @param array $entry Log entry fields.
	 * @return string Generated reference ID.
	 */
	public static function insert_log( $entry ) {
		global $wpdb;
		$tables = self::get_tables();

		$reference_id = ! empty( $entry['reference_id'] )
			? substr( sanitize_text_field( $entry['reference_id'] ), 0, 24 )
			: strtoupper( substr( wp_generate_password( 10, false, false ), 0, 10 ) );

		$ip_address = isset( $entry['ip_address'] ) ? substr( sanitize_text_field( $entry['ip_address'] ), 0, 45 ) : '';
		$ip_version = isset( $entry['ip_version'] ) ? (int) $entry['ip_version'] : Srkp_RBAM_IP_Utils::get_ip_version( $ip_address );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->insert(
			$tables['logs'],
			array(
				'reference_id'   => $reference_id,
				'ip_address'     => $ip_address,
				'ip_version'     => $ip_version > 0 ? $ip_version : 4,
				'country_code'   => isset( $entry['country_code'] ) ? strtoupper( substr( sanitize_text_field( $entry['country_code'] ), 0, 2 ) ) : '',
				'country_name'   => isset( $entry['country_name'] ) ? substr( sanitize_text_field( $entry['country_name'] ), 0, 100 ) : '',
				'state_name'     => isset( $entry['state_name'] ) ? substr( sanitize_text_field( $entry['state_name'] ), 0, 100 ) : '',
				'city_name'      => isset( $entry['city_name'] ) ? substr( sanitize_text_field( $entry['city_name'] ), 0, 120 ) : '',
				'request_url'    => isset( $entry['request_url'] ) ? substr( sanitize_text_field( $entry['request_url'] ), 0, 2000 ) : '',
				'request_method' => isset( $entry['request_method'] ) ? strtoupper( substr( sanitize_text_field( $entry['request_method'] ), 0, 10 ) ) : 'GET',
				'action_taken'   => ( isset( $entry['action_taken'] ) && 'allowed' === $entry['action_taken'] ) ? 'allowed' : 'blocked',
				'reason'         => isset( $entry['reason'] ) ? substr( sanitize_text_field( $entry['reason'] ), 0, 255 ) : '',
				'applied_rule'   => isset( $entry['applied_rule'] ) ? substr( sanitize_text_field( $entry['applied_rule'] ), 0, 255 ) : '',
				'rule_priority'  => isset( $entry['rule_priority'] ) ? (int) $entry['rule_priority'] : 0,
				'user_id'        => isset( $entry['user_id'] ) ? (int) $entry['user_id'] : 0,
				'user_agent'     => isset( $entry['user_agent'] ) ? substr( sanitize_text_field( $entry['user_agent'] ), 0, 500 ) : '',
				'created_at'     => current_time( 'mysql', true ),
			),
			array( '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s' )
		);

		return $reference_id;
	}

	/**
	 * Query activity logs with filters and pagination.
	 *
	 * @param array $args Filter arguments.
	 * @return array{items: array, total: int}
	 */
	public static function get_logs( $args = array() ) {
		global $wpdb;
		$tables = self::get_tables();

		$where  = array( '1=1' );
		$params = array();

		if ( ! empty( $args['search'] ) ) {
			$like     = '%' . $wpdb->esc_like( sanitize_text_field( $args['search'] ) ) . '%';
			$where[]  = '(ip_address LIKE %s OR country_name LIKE %s OR city_name LIKE %s OR request_url LIKE %s OR reason LIKE %s OR applied_rule LIKE %s OR reference_id LIKE %s)';
			$params   = array_merge( $params, array_fill( 0, 7, $like ) );
		}

		if ( ! empty( $args['action_taken'] ) && in_array( $args['action_taken'], array( 'blocked', 'allowed' ), true ) ) {
			$where[]  = 'action_taken = %s';
			$params[] = $args['action_taken'];
		}

		if ( ! empty( $args['country_code'] ) ) {
			$where[]  = 'country_code = %s';
			$params[] = strtoupper( sanitize_text_field( $args['country_code'] ) );
		}

		if ( ! empty( $args['date_from'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $args['date_from'] ) ) {
			$where[]  = 'created_at >= %s';
			$params[] = $args['date_from'] . ' 00:00:00';
		}

		if ( ! empty( $args['date_to'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $args['date_to'] ) ) {
			$where[]  = 'created_at <= %s';
			$params[] = $args['date_to'] . ' 23:59:59';
		}

		$where_sql = implode( ' AND ', $where );
		$limit     = isset( $args['limit'] ) ? max( 1, min( 5000, (int) $args['limit'] ) ) : 25;
		$offset    = isset( $args['offset'] ) ? max( 0, (int) $args['offset'] ) : 0;

		$count_sql = "SELECT COUNT(*) FROM {$tables['logs']} WHERE {$where_sql}";
		$data_sql  = "SELECT * FROM {$tables['logs']} WHERE {$where_sql} ORDER BY id DESC LIMIT %d OFFSET %d";

		if ( ! empty( $params ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			$total       = (int) $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) );
			$data_params = array_merge( $params, array( $limit, $offset ) );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			$items = $wpdb->get_results( $wpdb->prepare( $data_sql, $data_params ), ARRAY_A );
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			$total = (int) $wpdb->get_var( $count_sql );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			$items = $wpdb->get_results( $wpdb->prepare( $data_sql, $limit, $offset ), ARRAY_A );
		}

		return array(
			'items' => is_array( $items ) ? $items : array(),
			'total' => $total,
		);
	}

	/**
	 * Clear all activity logs.
	 *
	 * @return bool
	 */
	public static function clear_logs() {
		global $wpdb;
		$tables = self::get_tables();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return false !== $wpdb->query( "TRUNCATE TABLE {$tables['logs']}" );
	}

	/**
	 * Prune logs and GeoIP cache older than retention period, and deactivate expired temp rules.
	 */
	public static function run_maintenance() {
		global $wpdb;
		$tables   = self::get_tables();
		$settings = self::get_settings();
		$now      = current_time( 'mysql', true );

		// Prune old logs.
		$days = max( 1, (int) $settings['log_retention_days'] );
		$cut  = gmdate( 'Y-m-d H:i:s', time() - ( $days * DAY_IN_SECONDS ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare( "DELETE FROM {$tables['logs']} WHERE created_at < %s", $cut ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);

		// Prune expired GeoIP cache rows.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare( "DELETE FROM {$tables['geoip_cache']} WHERE expires_at < %s", $now ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);

		// Remove/deactivate expired temporary IP rules.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$tables['ip_rules']} SET status = 'inactive' WHERE is_permanent = 0 AND expires_at IS NOT NULL AND expires_at <= %s AND status = 'active'", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$now
			)
		);
	}

	/**
	 * Get dashboard statistics.
	 *
	 * @return array<string, int>
	 */
	public static function get_stats() {
		global $wpdb;
		$tables = self::get_tables();
		$now    = current_time( 'mysql', true );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$blocked_ips = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$tables['ip_rules']} WHERE status = 'active' AND rule_type = 'ip' AND rule_action = 'block' AND (is_permanent = 1 OR expires_at IS NULL OR expires_at > %s)",
				$now
			)
		);

		$whitelisted_ips = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$tables['ip_rules']} WHERE status = 'active' AND rule_action = 'allow' AND (is_permanent = 1 OR expires_at IS NULL OR expires_at > %s)",
				$now
			)
		);

		$blocked_ranges = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$tables['ip_rules']} WHERE status = 'active' AND rule_type IN ('cidr','range') AND rule_action = 'block' AND (is_permanent = 1 OR expires_at IS NULL OR expires_at > %s)",
				$now
			)
		);

		$blocked_countries = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$tables['geo_rules']} WHERE status = 'active' AND geo_type = 'country' AND rule_action = 'block'"
		);

		$blocked_cities = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$tables['geo_rules']} WHERE status = 'active' AND geo_type = 'city' AND rule_action = 'block'"
		);

		$blocked_requests = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$tables['logs']} WHERE action_taken = 'blocked'"
		);

		$blocked_today = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$tables['logs']} WHERE action_taken = 'blocked' AND created_at >= %s",
				gmdate( 'Y-m-d 00:00:00' )
			)
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		return array(
			'blocked_ips'       => $blocked_ips,
			'whitelisted_ips'   => $whitelisted_ips,
			'blocked_ranges'    => $blocked_ranges,
			'blocked_countries' => $blocked_countries,
			'blocked_cities'    => $blocked_cities,
			'blocked_requests'  => $blocked_requests,
			'blocked_today'     => $blocked_today,
		);
	}

	/**
	 * Fetch cached GeoIP record for a binary IP.
	 *
	 * @param string $ip_bin16 16-byte binary IP.
	 * @return array|null
	 */
	public static function get_geoip_cache( $ip_bin16 ) {
		global $wpdb;
		$tables = self::get_tables();
		$now    = current_time( 'mysql', true );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT ip_address, country_code, country_name, state_name, city_name, source FROM {$tables['geoip_cache']} WHERE ip_bin = %s AND expires_at > %s LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$ip_bin16,
				$now
			),
			ARRAY_A
		);

		return is_array( $row ) ? $row : null;
	}

	/**
	 * Store GeoIP lookup result in DB cache.
	 *
	 * @param string $ip_bin16  16-byte binary IP.
	 * @param array  $geo       Normalized geo array.
	 * @param int    $ttl_hours Cache TTL in hours.
	 */
	public static function set_geoip_cache( $ip_bin16, $geo, $ttl_hours = 24 ) {
		global $wpdb;
		$tables  = self::get_tables();
		$now     = current_time( 'mysql', true );
		$ttl     = max( 1, (int) $ttl_hours ) * HOUR_IN_SECONDS;
		$expires = gmdate( 'Y-m-d H:i:s', time() + $ttl );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$tables['geoip_cache']} (ip_bin, ip_address, country_code, country_name, state_name, city_name, source, cached_at, expires_at)
				VALUES (%s, %s, %s, %s, %s, %s, %s, %s, %s)
				ON DUPLICATE KEY UPDATE
					ip_address = VALUES(ip_address),
					country_code = VALUES(country_code),
					country_name = VALUES(country_name),
					state_name = VALUES(state_name),
					city_name = VALUES(city_name),
					source = VALUES(source),
					cached_at = VALUES(cached_at),
					expires_at = VALUES(expires_at)", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$ip_bin16,
				substr( (string) $geo['ip'], 0, 45 ),
				strtoupper( substr( (string) $geo['country_code'], 0, 2 ) ),
				substr( (string) $geo['country_name'], 0, 100 ),
				substr( (string) $geo['state_name'], 0, 100 ),
				substr( (string) $geo['city_name'], 0, 120 ),
				substr( (string) $geo['source'], 0, 30 ),
				$now,
				$expires
			)
		);
	}

	/**
	 * Flush all GeoIP cached lookups (e.g. after updating GeoLite2 DB).
	 */
	public static function flush_geoip_cache() {
		global $wpdb;
		$tables = self::get_tables();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query( "TRUNCATE TABLE {$tables['geoip_cache']}" );
	}

	/**
	 * Flush object cache group for rule lookups.
	 */
	public static function flush_rules_cache() {
		if ( function_exists( 'wp_cache_flush_group' ) ) {
			wp_cache_flush_group( 'srkp_rbam_ip_security' );
		}
		delete_transient( 'srkp_rbam_ip_sec_stats' );
	}

	/**
	 * Normalize an incoming datetime-local / MySQL datetime string to UTC MySQL datetime.
	 *
	 * @param string $input Date/time string.
	 * @return string|null MySQL Y-m-d H:i:s UTC or null if invalid.
	 */
	private static function normalize_datetime( $input ) {
		$input = trim( (string) $input );
		if ( '' === $input ) {
			return null;
		}

		// Handle HTML datetime-local format (2026-12-31T23:59) in site timezone.
		try {
			$tz = function_exists( 'wp_timezone' ) ? wp_timezone() : new DateTimeZone( 'UTC' );
			if ( preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(:\d{2})?$/', $input ) ) {
				$dt = new DateTimeImmutable( $input, $tz );
			} else {
				$dt = new DateTimeImmutable( $input, $tz );
			}
			return $dt->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
		} catch ( Exception $e ) {
			return null;
		}
	}
}
