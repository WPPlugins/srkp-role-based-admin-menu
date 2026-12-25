<?php
/**
 * IP utility helpers for validation, normalization, CIDR/range matching,
 * and safe reverse-proxy IP detection.
 *
 * @since      1.1.0
 * @package    Srkp_Role_Based_Admin_Menu
 * @subpackage Srkp_Role_Based_Admin_Menu/includes/ip-security
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Srkp_RBAM_IP_Utils {

	/**
	 * Normalize an IPv4 or IPv6 address (strips brackets, ports, zones, and unwraps IPv4-mapped IPv6).
	 *
	 * @param string $raw Raw IP string.
	 * @return string Normalized IP address or empty string if invalid.
	 */
	public static function normalize_ip( $raw ) {
		if ( ! is_string( $raw ) ) {
			return '';
		}

		$ip = trim( $raw );
		if ( '' === $ip ) {
			return '';
		}

		// Strip surrounding brackets from IPv6 like [2001:db8::1] or [2001:db8::1]:443.
		if ( preg_match( '/^\[([^\]]+)\](?::\d+)?$/', $ip, $matches ) ) {
			$ip = $matches[1];
		} elseif ( preg_match( '/^(\d{1,3}(?:\.\d{1,3}){3}):\d+$/', $ip, $matches ) ) {
			// Strip port from IPv4:port.
			$ip = $matches[1];
		}

		// Strip IPv6 zone index (e.g. %eth0).
		if ( false !== strpos( $ip, '%' ) ) {
			$ip = substr( $ip, 0, strpos( $ip, '%' ) );
		}

		$ip = trim( $ip );
		if ( false === filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			return '';
		}

		// Convert to canonical binary and back.
		$packed = @inet_pton( $ip ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( false === $packed ) {
			return '';
		}

		// Unwrap IPv4-mapped IPv6 addresses (::ffff:a.b.c.d) to canonical IPv4.
		if ( 16 === strlen( $packed ) && "\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\xff\xff" === substr( $packed, 0, 12 ) ) {
			$unwrapped = @inet_ntop( substr( $packed, 12, 4 ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			if ( false !== $unwrapped ) {
				return $unwrapped;
			}
		}

		$canonical = @inet_ntop( $packed ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		return false !== $canonical ? strtolower( $canonical ) : '';
	}

	/**
	 * Determine IP version (4 or 6), or 0 if invalid.
	 *
	 * @param string $ip IP address.
	 * @return int 4, 6, or 0.
	 */
	public static function get_ip_version( $ip ) {
		$normalized = self::normalize_ip( $ip );
		if ( '' === $normalized ) {
			return 0;
		}
		if ( false !== filter_var( $normalized, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
			return 4;
		}
		if ( false !== filter_var( $normalized, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
			return 6;
		}
		return 0;
	}

	/**
	 * Convert a valid IP address to a fixed 16-byte binary string for uniform comparison & DB storage.
	 * IPv4 addresses are zero-left-padded to 16 bytes (12 zero bytes + 4 IPv4 bytes).
	 *
	 * @param string $ip IP address.
	 * @return string|null 16-byte binary string or null if invalid.
	 */
	public static function ip_to_bin16( $ip ) {
		$normalized = self::normalize_ip( $ip );
		if ( '' === $normalized ) {
			return null;
		}

		$packed = @inet_pton( $normalized ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( false === $packed ) {
			return null;
		}

		if ( 4 === strlen( $packed ) ) {
			return str_repeat( "\x00", 12 ) . $packed;
		}

		if ( 16 === strlen( $packed ) ) {
			return $packed;
		}

		return null;
	}

	/**
	 * Convert raw packed IP (4 or 16 bytes) for bitwise CIDR calculations.
	 *
	 * @param string $ip IP address.
	 * @return string|null 4-byte or 16-byte binary string.
	 */
	public static function ip_to_raw_bin( $ip ) {
		$normalized = self::normalize_ip( $ip );
		if ( '' === $normalized ) {
			return null;
		}

		$packed = @inet_pton( $normalized ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		return false !== $packed ? $packed : null;
	}

	/**
	 * Pad a raw 4-byte or 16-byte binary IP to 16 bytes.
	 *
	 * @param string $raw_bin Binary string (4 or 16 bytes).
	 * @return string 16-byte binary string.
	 */
	public static function pad_bin16( $raw_bin ) {
		if ( 4 === strlen( $raw_bin ) ) {
			return str_repeat( "\x00", 12 ) . $raw_bin;
		}
		return $raw_bin;
	}

	/**
	 * Parse an IP, CIDR, or start-end IP range expression into a normalized descriptor.
	 *
	 * Returns array:
	 * [
	 *   'rule_type'   => 'ip' | 'cidr' | 'range',
	 *   'ip_version'  => 4 | 6,
	 *   'ip_value'    => normalized display string,
	 *   'range_start' => 16-byte binary string,
	 *   'range_end'   => 16-byte binary string,
	 * ]
	 * or WP_Error on invalid input.
	 *
	 * @param string $input Raw IP / CIDR / Range string.
	 * @return array|WP_Error
	 */
	public static function parse_target( $input ) {
		$input = trim( (string) $input );
		if ( '' === $input ) {
			return new WP_Error( 'empty_ip', __( 'IP address or range cannot be empty.', 'srkp-role-based-admin-menu' ) );
		}

		// CIDR notation: e.g. 103.21.244.0/24 or 2001:db8::/32.
		if ( false !== strpos( $input, '/' ) ) {
			$parts = explode( '/', $input );
			if ( 2 !== count( $parts ) ) {
				return new WP_Error( 'invalid_cidr', sprintf( __( 'Invalid CIDR notation: %s', 'srkp-role-based-admin-menu' ), $input ) );
			}

			$ip_part     = self::normalize_ip( $parts[0] );
			$prefix_part = trim( $parts[1] );

			if ( '' === $ip_part || ! preg_match( '/^\d{1,3}$/', $prefix_part ) ) {
				return new WP_Error( 'invalid_cidr', sprintf( __( 'Invalid CIDR notation: %s', 'srkp-role-based-admin-menu' ), $input ) );
			}

			$version = self::get_ip_version( $ip_part );
			$prefix  = (int) $prefix_part;
			$max_len = ( 4 === $version ) ? 32 : 128;

			if ( $prefix < 0 || $prefix > $max_len ) {
				return new WP_Error( 'invalid_cidr_prefix', sprintf( __( 'CIDR prefix /%1$d is out of range for IPv%2$d.', 'srkp-role-based-admin-menu' ), $prefix, $version ) );
			}

			$raw_bin = self::ip_to_raw_bin( $ip_part );
			if ( null === $raw_bin ) {
				return new WP_Error( 'invalid_cidr', sprintf( __( 'Invalid CIDR IP: %s', 'srkp-role-based-admin-menu' ), $input ) );
			}

			$bytes     = strlen( $raw_bin );
			$start_bin = '';
			$end_bin   = '';
			$remaining = $prefix;

			for ( $i = 0; $i < $bytes; $i++ ) {
				$byte_val = ord( $raw_bin[ $i ] );
				if ( $remaining >= 8 ) {
					$mask       = 0xFF;
					$remaining -= 8;
				} elseif ( $remaining > 0 ) {
					$mask      = ( 0xFF << ( 8 - $remaining ) ) & 0xFF;
					$remaining = 0;
				} else {
					$mask = 0x00;
				}

				$start_bin .= chr( $byte_val & $mask );
				$end_bin   .= chr( ( $byte_val & $mask ) | ( ~$mask & 0xFF ) );
			}

			$canonical_net = @inet_ntop( $start_bin ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			if ( false === $canonical_net ) {
				return new WP_Error( 'invalid_cidr', sprintf( __( 'Could not normalize CIDR: %s', 'srkp-role-based-admin-menu' ), $input ) );
			}

			return array(
				'rule_type'   => 'cidr',
				'ip_version'  => $version,
				'ip_value'    => strtolower( $canonical_net ) . '/' . $prefix,
				'range_start' => self::pad_bin16( $start_bin ),
				'range_end'   => self::pad_bin16( $end_bin ),
			);
		}

		// Dash range notation: e.g. 103.21.244.1-103.21.244.254 or 2001:db8::1 - 2001:db8::ff.
		if ( false !== strpos( $input, '-' ) ) {
			$parts = explode( '-', $input );
			if ( 2 !== count( $parts ) ) {
				return new WP_Error( 'invalid_range', sprintf( __( 'Invalid IP range format: %s', 'srkp-role-based-admin-menu' ), $input ) );
			}

			$start_ip = self::normalize_ip( $parts[0] );
			$end_ip   = self::normalize_ip( $parts[1] );

			if ( '' === $start_ip || '' === $end_ip ) {
				return new WP_Error( 'invalid_range', sprintf( __( 'Invalid IP addresses in range: %s', 'srkp-role-based-admin-menu' ), $input ) );
			}

			$start_ver = self::get_ip_version( $start_ip );
			$end_ver   = self::get_ip_version( $end_ip );

			if ( $start_ver !== $end_ver ) {
				return new WP_Error( 'mixed_range', __( 'Start and end IPs in a range must both be IPv4 or both be IPv6.', 'srkp-role-based-admin-menu' ) );
			}

			$start_bin16 = self::ip_to_bin16( $start_ip );
			$end_bin16   = self::ip_to_bin16( $end_ip );

			if ( strcmp( $start_bin16, $end_bin16 ) > 0 ) {
				return new WP_Error( 'reversed_range', __( 'IP range start address must be less than or equal to the end address.', 'srkp-role-based-admin-menu' ) );
			}

			return array(
				'rule_type'   => 'range',
				'ip_version'  => $start_ver,
				'ip_value'    => $start_ip . '-' . $end_ip,
				'range_start' => $start_bin16,
				'range_end'   => $end_bin16,
			);
		}

		// Single IP address.
		$normalized = self::normalize_ip( $input );
		if ( '' === $normalized ) {
			return new WP_Error( 'invalid_ip', sprintf( __( 'Invalid IP address: %s', 'srkp-role-based-admin-menu' ), $input ) );
		}

		$version = self::get_ip_version( $normalized );
		$bin16   = self::ip_to_bin16( $normalized );

		return array(
			'rule_type'   => 'ip',
			'ip_version'  => $version,
			'ip_value'    => $normalized,
			'range_start' => $bin16,
			'range_end'   => $bin16,
		);
	}

	/**
	 * Parse a multi-line / comma-separated list of IP addresses, CIDRs, or ranges.
	 *
	 * @param string $raw Raw input text.
	 * @return string[] Unique trimmed entries.
	 */
	public static function split_ip_list( $raw ) {
		if ( ! is_string( $raw ) ) {
			return array();
		}

		$items = preg_split( '/[\r\n,;]+/', $raw );
		if ( ! is_array( $items ) ) {
			return array();
		}

		$cleaned = array();
		foreach ( $items as $item ) {
			$item = trim( $item );
			if ( '' !== $item ) {
				$cleaned[] = $item;
			}
		}

		return array_values( array_unique( $cleaned ) );
	}

	/**
	 * Check whether an IP matches a single IP, CIDR, or dash range expression.
	 *
	 * @param string $ip         Visitor IP address.
	 * @param string $expression Target IP, CIDR, or range.
	 * @return bool
	 */
	public static function ip_matches_expression( $ip, $expression ) {
		$visitor_version = self::get_ip_version( $ip );
		$visitor_bin16   = self::ip_to_bin16( $ip );
		if ( 0 === $visitor_version || null === $visitor_bin16 ) {
			return false;
		}

		$parsed = self::parse_target( $expression );
		if ( is_wp_error( $parsed ) ) {
			return false;
		}

		if ( $parsed['ip_version'] !== $visitor_version ) {
			return false;
		}

		return (
			strcmp( $visitor_bin16, $parsed['range_start'] ) >= 0 &&
			strcmp( $visitor_bin16, $parsed['range_end'] ) <= 0
		);
	}

	/**
	 * Check whether an IP matches any expression in a list.
	 *
	 * @param string   $ip          Visitor IP address.
	 * @param string[] $expressions List of IPs, CIDRs, or dash ranges.
	 * @return string|false The matched expression, or false if none matched.
	 */
	public static function match_ip_against_list( $ip, $expressions ) {
		if ( empty( $expressions ) || ! is_array( $expressions ) ) {
			return false;
		}

		foreach ( $expressions as $expr ) {
			$expr = trim( (string) $expr );
			if ( '' === $expr ) {
				continue;
			}
			if ( self::ip_matches_expression( $ip, $expr ) ) {
				return $expr;
			}
		}

		return false;
	}

	/**
	 * Check whether an IP is a private/reserved/loopback address (not publicly routable).
	 *
	 * @param string $ip IP address.
	 * @return bool
	 */
	public static function is_private_ip( $ip ) {
		$normalized = self::normalize_ip( $ip );
		if ( '' === $normalized ) {
			return false;
		}

		$public = filter_var(
			$normalized,
			FILTER_VALIDATE_IP,
			FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
		);

		return false === $public;
	}

	/**
	 * Safely detect the visitor's real IP address respecting configured trusted proxies.
	 *
	 * Client-controlled forwarding headers (X-Forwarded-For, X-Real-IP, CF-Connecting-IP, etc.)
	 * are NEVER trusted unless REMOTE_ADDR matches an explicitly configured trusted proxy.
	 *
	 * @param array|null $settings Optional IP security settings array.
	 * @return string Normalized IP address or empty string if unavailable.
	 */
	public static function get_client_ip( $settings = null ) {
		$remote_addr = isset( $_SERVER['REMOTE_ADDR'] ) ? self::normalize_ip( sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) ) : '';

		if ( '' === $remote_addr ) {
			return '';
		}

		if ( null === $settings ) {
			$settings = get_option( 'srkp_rbam_ip_security_settings', array() );
		}

		$use_trusted_proxies = ! empty( $settings['trust_proxies'] ) && '1' === (string) $settings['trust_proxies'];
		if ( ! $use_trusted_proxies ) {
			return $remote_addr;
		}

		$trusted_proxies = isset( $settings['trusted_proxies'] ) ? $settings['trusted_proxies'] : array();
		if ( is_string( $trusted_proxies ) ) {
			$trusted_proxies = self::split_ip_list( $trusted_proxies );
		}

		// Only inspect forwarded headers when direct peer REMOTE_ADDR is explicitly trusted.
		if ( empty( $trusted_proxies ) || false === self::match_ip_against_list( $remote_addr, $trusted_proxies ) ) {
			return $remote_addr;
		}

		$header_setting = isset( $settings['proxy_header'] ) ? sanitize_key( $settings['proxy_header'] ) : 'http_x_forwarded_for';
		$header_map     = array(
			'http_x_forwarded_for'  => 'HTTP_X_FORWARDED_FOR',
			'http_cf_connecting_ip' => 'HTTP_CF_CONNECTING_IP',
			'http_x_real_ip'        => 'HTTP_X_REAL_IP',
			'http_true_client_ip'   => 'HTTP_TRUE_CLIENT_IP',
		);

		$server_key = isset( $header_map[ $header_setting ] ) ? $header_map[ $header_setting ] : 'HTTP_X_FORWARDED_FOR';
		if ( empty( $_SERVER[ $server_key ] ) ) {
			return $remote_addr;
		}

		$header_value = sanitize_text_field( wp_unslash( $_SERVER[ $server_key ] ) );

		// Single-value headers (CF-Connecting-IP, X-Real-IP, True-Client-IP).
		if ( 'HTTP_X_FORWARDED_FOR' !== $server_key ) {
			$candidate = self::normalize_ip( $header_value );
			return '' !== $candidate ? $candidate : $remote_addr;
		}

		// For X-Forwarded-For: walk from right to left, skipping trusted proxies.
		$hops = array_map( 'trim', explode( ',', $header_value ) );
		$hops = array_reverse( $hops );

		foreach ( $hops as $hop ) {
			$candidate = self::normalize_ip( $hop );
			if ( '' === $candidate ) {
				continue;
			}
			// Skip hops that belong to our own trusted proxy chain.
			if ( false !== self::match_ip_against_list( $candidate, $trusted_proxies ) ) {
				continue;
			}
			return $candidate;
		}

		return $remote_addr;
	}

	/**
	 * Convert a 2-letter ISO country code to a Unicode flag emoji.
	 *
	 * @param string $country_code 2-letter ISO code.
	 * @return string Flag emoji or empty string.
	 */
	public static function get_country_flag( $country_code ) {
		$code = strtoupper( trim( (string) $country_code ) );
		if ( ! preg_match( '/^[A-Z]{2}$/', $code ) ) {
			return '';
		}

		$first  = 0x1F1E6 + ( ord( $code[0] ) - ord( 'A' ) );
		$second = 0x1F1E6 + ( ord( $code[1] ) - ord( 'A' ) );

		if ( function_exists( 'mb_chr' ) ) {
			return mb_chr( $first, 'UTF-8' ) . mb_chr( $second, 'UTF-8' );
		}

		return html_entity_decode( '&#' . $first . ';&#' . $second . ';', ENT_NOQUOTES, 'UTF-8' );
	}

	/**
	 * Neutralize spreadsheet formula injection for CSV exports.
	 *
	 * @param mixed $value Raw CSV cell value.
	 * @return string Safe CSV cell value.
	 */
	public static function sanitize_csv_cell( $value ) {
		$str = (string) $value;
		if ( '' !== $str && in_array( $str[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
			return "'" . $str;
		}
		return $str;
	}
}
