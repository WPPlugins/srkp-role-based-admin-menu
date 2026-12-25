<?php
/**
 * Core IP Security Rule Evaluation Engine, Request Guard,
 * Lockout Protection, and Blocked Visitor Page Renderer.
 *
 * Exact Priority Order:
 *  1. Trusted administrator IP whitelist
 *  2. Explicit IP whitelist
 *  3. Explicit IP block
 *  4. IP range / CIDR whitelist
 *  5. IP range / CIDR block
 *  6. City-specific rules (allow exceptions evaluated before block)
 *  7. Country-specific rules (allow exceptions evaluated before block)
 *  8. Default website access policy
 *
 * @since      1.1.0
 * @package    Srkp_Role_Based_Admin_Menu
 * @subpackage Srkp_Role_Based_Admin_Menu/includes/ip-security
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Srkp_RBAM_IP_Security_Engine {

	/**
	 * Guard flag so enforcement runs at most once per request.
	 *
	 * @var bool
	 */
	private static $evaluated = false;

	/**
	 * Register runtime hooks for request enforcement and maintenance crons.
	 */
	public static function register_hooks() {
		add_action( 'init', array( __CLASS__, 'enforce_request' ), 1 );
		add_action( 'srkp_rbam_geoip_update_cron', array( 'Srkp_RBAM_GeoIP', 'update_maxmind_database' ) );
		add_action( 'srkp_rbam_ip_maintenance_cron', array( 'Srkp_RBAM_IP_Security_DB', 'run_maintenance' ) );
		add_filter( 'cron_schedules', array( __CLASS__, 'register_monthly_cron' ) );
	}

	/**
	 * Register a monthly cron schedule if not already defined.
	 *
	 * @param array $schedules Existing WP cron schedules.
	 * @return array
	 */
	public static function register_monthly_cron( $schedules ) {
		if ( ! isset( $schedules['monthly'] ) ) {
			$schedules['monthly'] = array(
				'interval' => 30 * DAY_IN_SECONDS,
				'display'  => __( 'Once Monthly', 'srkp-role-based-admin-menu' ),
			);
		}
		return $schedules;
	}

	/**
	 * Check whether IP security is disabled via wp-config constant, emergency toggle, or bypass URL.
	 *
	 * @param array $settings Settings array.
	 * @return bool True if enforcement should be skipped.
	 */
	public static function is_emergency_bypassed( $settings ) {
		// Hard kill-switch constant for wp-config.php recovery.
		if ( defined( 'SRKP_RBAM_DISABLE_IP_SECURITY' ) && SRKP_RBAM_DISABLE_IP_SECURITY ) {
			return true;
		}

		if ( empty( $settings['enabled'] ) || '1' !== (string) $settings['enabled'] ) {
			return true;
		}

		if ( ! empty( $settings['emergency_disable'] ) && '1' === (string) $settings['emergency_disable'] ) {
			return true;
		}

		// One-time secret emergency bypass query param (?srkp_emergency_bypass=KEY).
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Secret token checked with hash_equals().
		if ( isset( $_GET['srkp_emergency_bypass'] ) && ! empty( $settings['emergency_bypass_key'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$supplied = sanitize_text_field( wp_unslash( $_GET['srkp_emergency_bypass'] ) );
			if ( hash_equals( (string) $settings['emergency_bypass_key'], $supplied ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Enforce IP Security rules on the incoming HTTP request.
	 */
	public static function enforce_request() {
		if ( self::$evaluated ) {
			return;
		}
		self::$evaluated = true;

		// Skip CLI commands.
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			return;
		}
		if ( 'cli' === php_sapi_name() ) {
			return;
		}

		$settings = Srkp_RBAM_IP_Security_DB::get_settings();

		// Skip when disabled or emergency bypass active.
		if ( self::is_emergency_bypassed( $settings ) ) {
			return;
		}

		// Skip WP-Cron if exempt.
		if ( ! empty( $settings['exempt_wp_cron'] ) && '1' === (string) $settings['exempt_wp_cron'] && defined( 'DOING_CRON' ) && DOING_CRON ) {
			return;
		}

		// Skip logged-in administrators if exempt option is turned on.
		if ( ! empty( $settings['exempt_admin_logged_in'] ) && '1' === (string) $settings['exempt_admin_logged_in'] && is_user_logged_in() && current_user_can( 'manage_options' ) ) {
			return;
		}

		$visitor_ip = Srkp_RBAM_IP_Utils::get_client_ip( $settings );
		if ( '' === $visitor_ip ) {
			return;
		}

		$decision = self::evaluate( $visitor_ip, null, $settings );

		if ( 'block' === $decision['action'] ) {
			$ref_id = '';
			if ( ! empty( $settings['log_blocked_requests'] ) && '1' === (string) $settings['log_blocked_requests'] ) {
				$ref_id = self::log_decision( $decision, 'blocked' );
			} else {
				$ref_id = strtoupper( substr( wp_generate_password( 10, false, false ), 0, 10 ) );
			}

			self::render_blocked_page( $decision, $ref_id, $settings );
			exit;
		}

		// Optionally log allowed requests.
		if ( ! empty( $settings['log_allowed_requests'] ) && '1' === (string) $settings['log_allowed_requests'] ) {
			self::log_decision( $decision, 'allowed' );
		}
	}

	/**
	 * Evaluate an IP address against the exact 8-step priority system.
	 *
	 * @param string     $ip       Normalized or raw IP address.
	 * @param array|null $geo      Optional pre-computed GeoIP array (for tests/simulation).
	 * @param array|null $settings Optional settings array (for tests/simulation).
	 * @param array|null $override Optional simulation overrides ['trusted_admin_ips', 'extra_ip_rule', 'extra_geo_rule', 'default_policy'].
	 * @return array{
	 *   action: string,
	 *   priority: int,
	 *   applied_rule: string,
	 *   reason: string,
	 *   ip: string,
	 *   geo: array
	 * }
	 */
	public static function evaluate( $ip, $geo = null, $settings = null, $override = null ) {
		if ( null === $settings ) {
			$settings = Srkp_RBAM_IP_Security_DB::get_settings();
		}

		if ( is_array( $override ) && isset( $override['default_policy'] ) ) {
			$settings['default_policy'] = $override['default_policy'];
		}

		$normalized_ip = Srkp_RBAM_IP_Utils::normalize_ip( $ip );
		$empty_geo     = array(
			'ip'           => $normalized_ip,
			'country_code' => '',
			'country_name' => '',
			'state_name'   => '',
			'city_name'    => '',
			'source'       => 'unavailable',
		);

		if ( '' === $normalized_ip ) {
			return array(
				'action'       => 'allow',
				'priority'     => 8,
				'applied_rule' => 'Invalid IP fallback',
				'reason'       => 'Unable to determine valid visitor IP address.',
				'ip'           => '',
				'geo'          => $empty_geo,
			);
		}

		$ip_version = Srkp_RBAM_IP_Utils::get_ip_version( $normalized_ip );
		$ip_bin16   = Srkp_RBAM_IP_Utils::ip_to_bin16( $normalized_ip );

		// ------------------------------------------------------------------
		// Priority 1: Trusted Administrator IP Whitelist (settings).
		// ------------------------------------------------------------------
		$trusted_list = isset( $settings['trusted_admin_ips'] ) ? $settings['trusted_admin_ips'] : array();
		if ( is_array( $override ) && isset( $override['trusted_admin_ips'] ) ) {
			$trusted_list = $override['trusted_admin_ips'];
		}
		if ( is_string( $trusted_list ) ) {
			$trusted_list = Srkp_RBAM_IP_Utils::split_ip_list( $trusted_list );
		}

		$matched_trusted = Srkp_RBAM_IP_Utils::match_ip_against_list( $normalized_ip, $trusted_list );
		if ( false !== $matched_trusted ) {
			return array(
				'action'       => 'allow',
				'priority'     => 1,
				'applied_rule' => sprintf( 'Trusted Admin IP: %s', $matched_trusted ),
				'reason'       => 'Matched trusted administrator IP whitelist.',
				'ip'           => $normalized_ip,
				'geo'          => is_array( $geo ) ? $geo : $empty_geo,
			);
		}

		// Collect matching active IP/CIDR/range rules from DB (+ optional simulation rule).
		$matched_ip_rules = ( null !== $ip_bin16 )
			? Srkp_RBAM_IP_Security_DB::find_matching_ip_rules( $ip_bin16, $ip_version )
			: array();

		if ( is_array( $override ) && ! empty( $override['extra_ip_rule'] ) ) {
			$extra = $override['extra_ip_rule'];
			if ( ! empty( $extra['ip_value'] ) && Srkp_RBAM_IP_Utils::ip_matches_expression( $normalized_ip, $extra['ip_value'] ) ) {
				$matched_ip_rules[] = $extra;
			}
		}

		// Index highest-priority matches for steps 2..5.
		$exact_allow = null;
		$exact_block = null;
		$range_allow = null;
		$range_block = null;

		foreach ( $matched_ip_rules as $rule ) {
			$type   = isset( $rule['rule_type'] ) ? $rule['rule_type'] : '';
			$action = isset( $rule['rule_action'] ) ? $rule['rule_action'] : '';

			if ( 'ip' === $type && 'allow' === $action && null === $exact_allow ) {
				$exact_allow = $rule;
			} elseif ( 'ip' === $type && 'block' === $action && null === $exact_block ) {
				$exact_block = $rule;
			} elseif ( in_array( $type, array( 'cidr', 'range' ), true ) && 'allow' === $action && null === $range_allow ) {
				$range_allow = $rule;
			} elseif ( in_array( $type, array( 'cidr', 'range' ), true ) && 'block' === $action && null === $range_block ) {
				$range_block = $rule;
			}
		}

		// Helper to lazily resolve GeoIP only when needed for logging or geo rules.
		$resolve_geo = function () use ( $normalized_ip, $geo, $settings, $empty_geo ) {
			if ( is_array( $geo ) ) {
				return wp_parse_args( $geo, $empty_geo );
			}
			return Srkp_RBAM_GeoIP::lookup( $normalized_ip, $settings );
		};

		// ------------------------------------------------------------------
		// Priority 2: Explicit IP Whitelist (OVERRIDES country & city blocks!).
		// ------------------------------------------------------------------
		if ( null !== $exact_allow ) {
			return array(
				'action'       => 'allow',
				'priority'     => 2,
				'applied_rule' => sprintf( 'IP Whitelist: %s', $exact_allow['ip_value'] ),
				'reason'       => ! empty( $exact_allow['reason'] ) ? $exact_allow['reason'] : 'Explicitly whitelisted IP address.',
				'ip'           => $normalized_ip,
				'geo'          => is_array( $geo ) ? $geo : $empty_geo,
			);
		}

		// ------------------------------------------------------------------
		// Priority 3: Explicit IP Block.
		// ------------------------------------------------------------------
		if ( null !== $exact_block ) {
			return array(
				'action'       => 'block',
				'priority'     => 3,
				'applied_rule' => sprintf( 'IP Block: %s', $exact_block['ip_value'] ),
				'reason'       => ! empty( $exact_block['reason'] ) ? $exact_block['reason'] : 'IP address is explicitly blocked.',
				'ip'           => $normalized_ip,
				'geo'          => $resolve_geo(),
			);
		}

		// ------------------------------------------------------------------
		// Priority 4: IP Range / CIDR Whitelist (OVERRIDES country & city blocks!).
		// ------------------------------------------------------------------
		if ( null !== $range_allow ) {
			return array(
				'action'       => 'allow',
				'priority'     => 4,
				'applied_rule' => sprintf( 'IP Range Whitelist: %s', $range_allow['ip_value'] ),
				'reason'       => ! empty( $range_allow['reason'] ) ? $range_allow['reason'] : 'IP belongs to a whitelisted range/CIDR.',
				'ip'           => $normalized_ip,
				'geo'          => is_array( $geo ) ? $geo : $empty_geo,
			);
		}

		// ------------------------------------------------------------------
		// Priority 5: IP Range / CIDR Block.
		// ------------------------------------------------------------------
		if ( null !== $range_block ) {
			return array(
				'action'       => 'block',
				'priority'     => 5,
				'applied_rule' => sprintf( 'IP Range Block: %s', $range_block['ip_value'] ),
				'reason'       => ! empty( $range_block['reason'] ) ? $range_block['reason'] : 'IP belongs to a blocked range/CIDR.',
				'ip'           => $normalized_ip,
				'geo'          => $resolve_geo(),
			);
		}

		// Resolve GeoIP for City (step 6) & Country (step 7) checks.
		$resolved_geo = $resolve_geo();
		$country_code = strtoupper( trim( (string) $resolved_geo['country_code'] ) );
		$state_name   = trim( (string) $resolved_geo['state_name'] );
		$city_name    = trim( (string) $resolved_geo['city_name'] );

		// ------------------------------------------------------------------
		// Priority 6: City-Specific Rules (allow overrides block).
		// ------------------------------------------------------------------
		$city_enabled = ! empty( $settings['city_blocking'] ) && '1' === (string) $settings['city_blocking'];
		if ( $city_enabled && '' !== $country_code && '' !== $city_name ) {
			$city_rule = Srkp_RBAM_IP_Security_DB::find_matching_city_rule( $country_code, $city_name, $state_name );

			// Apply simulation override if provided.
			if ( is_array( $override ) && ! empty( $override['extra_geo_rule'] ) && 'city' === $override['extra_geo_rule']['geo_type'] ) {
				$eg = $override['extra_geo_rule'];
				if (
					0 === strcasecmp( $eg['country_code'], $country_code ) &&
					0 === strcasecmp( $eg['city_name'], $city_name ) &&
					( '' === trim( (string) $eg['state_name'] ) || 0 === strcasecmp( $eg['state_name'], $state_name ) )
				) {
					if ( null === $city_rule || ( 'allow' === $eg['rule_action'] && 'block' === $city_rule['rule_action'] ) ) {
						$city_rule = $eg;
					}
				}
			}

			if ( is_array( $city_rule ) ) {
				$label = trim( $city_rule['city_name'] . ( ! empty( $city_rule['state_name'] ) ? ', ' . $city_rule['state_name'] : '' ) . ' (' . $city_rule['country_code'] . ')' );
				return array(
					'action'       => ( 'allow' === $city_rule['rule_action'] ) ? 'allow' : 'block',
					'priority'     => 6,
					'applied_rule' => sprintf( 'City %s: %s', 'allow' === $city_rule['rule_action'] ? 'Exception' : 'Block', $label ),
					'reason'       => ! empty( $city_rule['reason'] )
						? $city_rule['reason']
						: ( 'allow' === $city_rule['rule_action'] ? 'City is explicitly allowed.' : sprintf( 'Access from city %s is restricted.', $label ) ),
					'ip'           => $normalized_ip,
					'geo'          => $resolved_geo,
				);
			}
		}

		// ------------------------------------------------------------------
		// Priority 7: Country-Specific Rules (allow overrides block).
		// ------------------------------------------------------------------
		$country_enabled = ! empty( $settings['country_blocking'] ) && '1' === (string) $settings['country_blocking'];
		if ( $country_enabled && '' !== $country_code ) {
			$country_rule = Srkp_RBAM_IP_Security_DB::find_matching_country_rule( $country_code );

			if ( is_array( $override ) && ! empty( $override['extra_geo_rule'] ) && 'country' === $override['extra_geo_rule']['geo_type'] ) {
				$eg = $override['extra_geo_rule'];
				if ( 0 === strcasecmp( $eg['country_code'], $country_code ) ) {
					if ( null === $country_rule || ( 'allow' === $eg['rule_action'] && 'block' === $country_rule['rule_action'] ) ) {
						$country_rule = $eg;
					}
				}
			}

			if ( is_array( $country_rule ) ) {
				$label = $country_rule['country_name'] . ' (' . $country_rule['country_code'] . ')';
				return array(
					'action'       => ( 'allow' === $country_rule['rule_action'] ) ? 'allow' : 'block',
					'priority'     => 7,
					'applied_rule' => sprintf( 'Country %s: %s', 'allow' === $country_rule['rule_action'] ? 'Allow' : 'Block', $label ),
					'reason'       => ! empty( $country_rule['reason'] )
						? $country_rule['reason']
						: ( 'allow' === $country_rule['rule_action'] ? 'Country is explicitly allowed.' : sprintf( 'Access from %s is restricted.', $label ) ),
					'ip'           => $normalized_ip,
					'geo'          => $resolved_geo,
				);
			}
		}

		// ------------------------------------------------------------------
		// Priority 8: Default Website Access Policy.
		// ------------------------------------------------------------------
		$default_policy = ( isset( $settings['default_policy'] ) && 'block' === $settings['default_policy'] ) ? 'block' : 'allow';
		return array(
			'action'       => $default_policy,
			'priority'     => 8,
			'applied_rule' => 'Default Access Policy: ' . strtoupper( $default_policy ),
			'reason'       => 'block' === $default_policy
				? 'Blocked by default website access policy (no matching allow rule).'
				: 'Allowed by default website access policy.',
			'ip'           => $normalized_ip,
			'geo'          => $resolved_geo,
		);
	}

	/**
	 * Check if a proposed rule or setting change would lock out the current administrator.
	 *
	 * @param array $override Simulation override array passed to evaluate().
	 * @return array{locked_out: bool, admin_ip: string, decision: array}
	 */
	public static function check_admin_lockout( $override = array() ) {
		$settings = Srkp_RBAM_IP_Security_DB::get_settings();
		$admin_ip = Srkp_RBAM_IP_Utils::get_client_ip( $settings );

		if ( '' === $admin_ip ) {
			return array(
				'locked_out' => false,
				'admin_ip'   => '',
				'decision'   => array(),
			);
		}

		$decision = self::evaluate( $admin_ip, null, $settings, $override );

		return array(
			'locked_out' => ( 'block' === $decision['action'] ),
			'admin_ip'   => $admin_ip,
			'decision'   => $decision,
		);
	}

	/**
	 * Persist an evaluation decision into the activity logs table.
	 *
	 * @param array  $decision Result array from evaluate().
	 * @param string $status   'blocked' or 'allowed'.
	 * @return string Generated reference ID.
	 */
	private static function log_decision( $decision, $status ) {
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		$method      = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : 'GET';
		$user_agent  = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		$geo         = isset( $decision['geo'] ) ? $decision['geo'] : array();

		return Srkp_RBAM_IP_Security_DB::insert_log(
			array(
				'ip_address'     => $decision['ip'],
				'country_code'   => isset( $geo['country_code'] ) ? $geo['country_code'] : '',
				'country_name'   => isset( $geo['country_name'] ) ? $geo['country_name'] : '',
				'state_name'     => isset( $geo['state_name'] ) ? $geo['state_name'] : '',
				'city_name'      => isset( $geo['city_name'] ) ? $geo['city_name'] : '',
				'request_url'    => $request_uri,
				'request_method' => $method,
				'action_taken'   => $status,
				'reason'         => $decision['reason'],
				'applied_rule'   => $decision['applied_rule'],
				'rule_priority'  => $decision['priority'],
				'user_id'        => is_user_logged_in() ? get_current_user_id() : 0,
				'user_agent'     => $user_agent,
			)
		);
	}

	/**
	 * Render the customizable, professional Access Denied page.
	 *
	 * @param array  $decision Rule decision.
	 * @param string $ref_id   Reference ID.
	 * @param array  $settings Settings array.
	 */
	public static function render_blocked_page( $decision, $ref_id, $settings ) {
		$http_code = isset( $settings['blocked_page_http_code'] ) ? (int) $settings['blocked_page_http_code'] : 403;
		if ( ! in_array( $http_code, array( 403, 404, 451, 503 ), true ) ) {
			$http_code = 403;
		}

		// Handle REST / AJAX requests cleanly with JSON.
		if ( wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			status_header( $http_code );
			nocache_headers();
			wp_send_json_error(
				array(
					'message'      => ! empty( $settings['blocked_page_desc'] ) ? $settings['blocked_page_desc'] : __( 'Access Denied.', 'srkp-role-based-admin-menu' ),
					'reference_id' => $ref_id,
				),
				$http_code
			);
		}

		status_header( $http_code );
		nocache_headers();
		header( 'Content-Type: text/html; charset=' . get_option( 'blog_charset', 'UTF-8' ) );
		header( 'X-Robots-Tag: noindex, nofollow' );

		$title       = ! empty( $settings['blocked_page_title'] ) ? $settings['blocked_page_title'] : __( 'Access Denied', 'srkp-role-based-admin-menu' );
		$description = ! empty( $settings['blocked_page_desc'] ) ? $settings['blocked_page_desc'] : __( 'Your access to this website has been restricted due to security policies.', 'srkp-role-based-admin-menu' );
		$background  = ! empty( $settings['blocked_page_bg'] ) ? $settings['blocked_page_bg'] : '#0f172a';
		$logo_url    = ! empty( $settings['blocked_page_logo'] ) ? $settings['blocked_page_logo'] : '';
		$contact     = ! empty( $settings['blocked_page_contact'] ) ? $settings['blocked_page_contact'] : '';
		$visitor_ip  = isset( $decision['ip'] ) ? $decision['ip'] : '';
		$site_name   = get_bloginfo( 'name' );

		include SRKP_RBAM_PATH . 'admin/partials/ip-security-blocked-page.php';
	}
}
