<?php
/**
 * GeoIP detection service with MaxMind GeoLite2 (.mmdb) support,
 * two-tier caching, automatic updater, and safe fallback handling.
 *
 * @since      1.1.0
 * @package    Srkp_Role_Based_Admin_Menu
 * @subpackage Srkp_Role_Based_Admin_Menu/includes/ip-security
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Srkp_RBAM_GeoIP {

	/**
	 * Per-request in-memory cache keyed by normalized IP.
	 *
	 * @var array<string, array>
	 */
	private static $memory_cache = array();

	/**
	 * Reusable MMDB reader instance for current request.
	 *
	 * @var Srkp_RBAM_MMDB_Reader|null
	 */
	private static $reader = null;

	/**
	 * Whether we already tried opening the MMDB reader during this request.
	 *
	 * @var bool
	 */
	private static $reader_attempted = false;

	/**
	 * Storage directory path for GeoLite2 databases.
	 *
	 * @return string Absolute directory path (no trailing slash).
	 */
	public static function get_storage_dir() {
		$uploads = wp_upload_dir();
		$base    = ! empty( $uploads['basedir'] ) ? $uploads['basedir'] : WP_CONTENT_DIR . '/uploads';
		return rtrim( $base, '/\\' ) . '/srkp-rbam-geoip';
	}

	/**
	 * Ensure GeoIP storage directory exists and is blocked from public web downloads.
	 *
	 * @return string|WP_Error Directory path or WP_Error.
	 */
	public static function ensure_storage_dir() {
		$dir = self::get_storage_dir();
		if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
			return new WP_Error( 'mkdir_failed', __( 'Could not create GeoIP storage directory.', 'srkp-role-based-admin-menu' ) );
		}

		// Protect directory against direct HTTP access.
		$htaccess = $dir . '/.htaccess';
		if ( ! file_exists( $htaccess ) ) {
			@file_put_contents( $htaccess, "Order deny,allow\nDeny from all\n<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents, WordPress.PHP.NoSilencedErrors.Discouraged
		}

		$index_file = $dir . '/index.php';
		if ( ! file_exists( $index_file ) ) {
			@file_put_contents( $index_file, "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents, WordPress.PHP.NoSilencedErrors.Discouraged
		}

		$web_config = $dir . '/web.config';
		if ( ! file_exists( $web_config ) ) {
			$wc = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<configuration><system.webServer><authorization><deny users=\"*\" /></authorization></system.webServer></configuration>\n";
			@file_put_contents( $web_config, $wc ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents, WordPress.PHP.NoSilencedErrors.Discouraged
		}

		return $dir;
	}

	/**
	 * Resolve the active .mmdb file path based on settings and available files.
	 *
	 * @param array|null $settings Optional settings array.
	 * @return string Absolute path or empty string if none exists.
	 */
	public static function get_database_path( $settings = null ) {
		if ( null === $settings ) {
			$settings = Srkp_RBAM_IP_Security_DB::get_settings();
		}

		// 1. Admin-specified custom path.
		if ( ! empty( $settings['custom_mmdb_path'] ) ) {
			$custom = trim( (string) $settings['custom_mmdb_path'] );
			if ( is_file( $custom ) && is_readable( $custom ) ) {
				return $custom;
			}
		}

		// 2. Managed uploads directory.
		$dir        = self::get_storage_dir();
		$candidates = array(
			$dir . '/GeoLite2-City.mmdb',
			$dir . '/GeoLite2-Country.mmdb',
			$dir . '/dbip-city-lite.mmdb',
			$dir . '/dbip-country-lite.mmdb',
		);

		foreach ( $candidates as $file ) {
			if ( is_file( $file ) && is_readable( $file ) ) {
				return $file;
			}
		}

		// 3. Common WooCommerce / system paths as read-only convenience fallback.
		$uploads    = wp_upload_dir();
		$system_try = array(
			'/usr/share/GeoIP/GeoLite2-City.mmdb',
			'/usr/share/GeoIP/GeoLite2-Country.mmdb',
			'/usr/local/share/GeoIP/GeoLite2-City.mmdb',
		);
		if ( ! empty( $uploads['basedir'] ) ) {
			$system_try[] = rtrim( $uploads['basedir'], '/\\' ) . '/GeoLite2-Country.mmdb';
		}

		foreach ( $system_try as $sys_file ) {
			if ( is_file( $sys_file ) && is_readable( $sys_file ) ) {
				return $sys_file;
			}
		}

		return '';
	}

	/**
	 * Get human-readable status information about the active GeoIP database.
	 *
	 * @return array
	 */
	public static function get_database_status() {
		$path = self::get_database_path();
		if ( '' === $path ) {
			return array(
				'installed'  => false,
				'path'       => '',
				'filename'   => '',
				'size'       => 0,
				'size_human' => '0 B',
				'db_type'    => '',
				'build_date' => '',
				'ip_version' => '',
				'last_sync'  => get_option( 'srkp_rbam_geoip_last_update', '' ),
				'error'      => __( 'No GeoIP (.mmdb) database found. Configure a MaxMind GeoLite2 License Key or upload an .mmdb file below.', 'srkp-role-based-admin-menu' ),
			);
		}

		$size = (int) @filesize( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		try {
			$reader = new Srkp_RBAM_MMDB_Reader( $path );
			$meta   = $reader->get_metadata();
			$reader->close();

			$build_epoch = isset( $meta['build_epoch'] ) ? (int) $meta['build_epoch'] : 0;

			return array(
				'installed'  => true,
				'path'       => $path,
				'filename'   => basename( $path ),
				'size'       => $size,
				'size_human' => size_format( $size ),
				'db_type'    => isset( $meta['database_type'] ) ? (string) $meta['database_type'] : 'MMDB',
				'build_date' => $build_epoch > 0 ? gmdate( 'Y-m-d H:i:s', $build_epoch ) . ' UTC' : '',
				'ip_version' => isset( $meta['ip_version'] ) ? 'IPv' . (int) $meta['ip_version'] : '',
				'last_sync'  => get_option( 'srkp_rbam_geoip_last_update', '' ),
				'error'      => '',
			);
		} catch ( Exception $e ) {
			return array(
				'installed'  => false,
				'path'       => $path,
				'filename'   => basename( $path ),
				'size'       => $size,
				'size_human' => size_format( $size ),
				'db_type'    => '',
				'build_date' => '',
				'ip_version' => '',
				'last_sync'  => get_option( 'srkp_rbam_geoip_last_update', '' ),
				'error'      => $e->getMessage(),
			);
		}
	}

	/**
	 * Lookup country, state, and city for a visitor IP address.
	 * Uses static memory cache + DB cache table to avoid redundant disk/tree lookups.
	 * Never relies on browser-provided location headers.
	 *
	 * @param string     $ip       Visitor IP address.
	 * @param array|null $settings Optional settings array.
	 * @return array{ip: string, country_code: string, country_name: string, state_name: string, city_name: string, source: string}
	 */
	public static function lookup( $ip, $settings = null ) {
		$normalized = Srkp_RBAM_IP_Utils::normalize_ip( $ip );

		$empty = array(
			'ip'           => $normalized,
			'country_code' => '',
			'country_name' => '',
			'state_name'   => '',
			'city_name'    => '',
			'source'       => 'unavailable',
		);

		if ( '' === $normalized ) {
			return $empty;
		}

		if ( null === $settings ) {
			$settings = Srkp_RBAM_IP_Security_DB::get_settings();
		}

		if ( empty( $settings['geoip_enabled'] ) || '1' !== (string) $settings['geoip_enabled'] ) {
			$empty['source'] = 'disabled';
			return $empty;
		}

		// Local / private / loopback IPs cannot be geolocated.
		if ( Srkp_RBAM_IP_Utils::is_private_ip( $normalized ) ) {
			$empty['source'] = 'private';
			return $empty;
		}

		// Tier 1: In-memory per-request cache.
		if ( isset( self::$memory_cache[ $normalized ] ) ) {
			return self::$memory_cache[ $normalized ];
		}

		// Tier 2: Persistent DB cache table.
		$ip_bin16 = Srkp_RBAM_IP_Utils::ip_to_bin16( $normalized );
		if ( null !== $ip_bin16 ) {
			$cached = Srkp_RBAM_IP_Security_DB::get_geoip_cache( $ip_bin16 );
			if ( is_array( $cached ) ) {
				$result = array(
					'ip'           => $normalized,
					'country_code' => (string) $cached['country_code'],
					'country_name' => (string) $cached['country_name'],
					'state_name'   => (string) $cached['state_name'],
					'city_name'    => (string) $cached['city_name'],
					'source'       => (string) $cached['source'],
				);
				self::$memory_cache[ $normalized ] = $result;
				return $result;
			}
		}

		// Perform lookup against local MaxMind GeoLite2 .mmdb database.
		$result = self::lookup_mmdb( $normalized, $settings );

		/**
		 * Allow custom GeoIP provider fallback if local MMDB returned unavailable.
		 *
		 * @param array  $result     Normalized GeoIP result array.
		 * @param string $normalized Normalized visitor IP address.
		 */
		$result = apply_filters( 'srkp_rbam_geoip_lookup', $result, $normalized );

		// Ensure normalized keys exist.
		$result = wp_parse_args( is_array( $result ) ? $result : array(), $empty );
		$result['ip'] = $normalized;
		$result['country_code'] = strtoupper( (string) $result['country_code'] );
		if ( '' !== $result['country_code'] && '' === $result['country_name'] ) {
			$result['country_name'] = Srkp_RBAM_Geo_Data::get_country_name( $result['country_code'] );
		}

		// Cache result (short TTL for unavailable so adding an MMDB takes effect quickly).
		if ( null !== $ip_bin16 ) {
			$ttl = ( 'unavailable' === $result['source'] ) ? 1 : max( 1, (int) $settings['geoip_cache_ttl_hours'] );
			Srkp_RBAM_IP_Security_DB::set_geoip_cache( $ip_bin16, $result, $ttl );
		}

		self::$memory_cache[ $normalized ] = $result;
		return $result;
	}

	/**
	 * Perform MMDB lookup using our pure-PHP binary reader.
	 *
	 * @param string $normalized Normalized IPv4 or IPv6 address.
	 * @param array  $settings   IP security settings.
	 * @return array
	 */
	private static function lookup_mmdb( $normalized, $settings ) {
		$empty = array(
			'ip'           => $normalized,
			'country_code' => '',
			'country_name' => '',
			'state_name'   => '',
			'city_name'    => '',
			'source'       => 'unavailable',
		);

		$reader = self::get_reader( $settings );
		if ( null === $reader ) {
			return $empty;
		}

		try {
			$record = $reader->get( $normalized );
		} catch ( Exception $e ) {
			return $empty;
		}

		if ( ! is_array( $record ) ) {
			$empty['source'] = 'not_found';
			return $empty;
		}

		$country_code = '';
		$country_name = '';
		$state_name   = '';
		$city_name    = '';

		if ( isset( $record['country']['iso_code'] ) ) {
			$country_code = strtoupper( (string) $record['country']['iso_code'] );
		} elseif ( isset( $record['registered_country']['iso_code'] ) ) {
			$country_code = strtoupper( (string) $record['registered_country']['iso_code'] );
		}

		if ( isset( $record['country']['names']['en'] ) ) {
			$country_name = (string) $record['country']['names']['en'];
		} elseif ( '' !== $country_code ) {
			$country_name = Srkp_RBAM_Geo_Data::get_country_name( $country_code );
		}

		if ( isset( $record['subdivisions'][0]['names']['en'] ) ) {
			$state_name = (string) $record['subdivisions'][0]['names']['en'];
		}

		if ( isset( $record['city']['names']['en'] ) ) {
			$city_name = (string) $record['city']['names']['en'];
		}

		return array(
			'ip'           => $normalized,
			'country_code' => $country_code,
			'country_name' => $country_name,
			'state_name'   => $state_name,
			'city_name'    => $city_name,
			'source'       => 'mmdb',
		);
	}

	/**
	 * Lazy-load the MMDB reader once per request.
	 *
	 * @param array $settings IP security settings.
	 * @return Srkp_RBAM_MMDB_Reader|null
	 */
	private static function get_reader( $settings ) {
		if ( self::$reader_attempted ) {
			return self::$reader;
		}
		self::$reader_attempted = true;

		$path = self::get_database_path( $settings );
		if ( '' === $path ) {
			self::$reader = null;
			return null;
		}

		try {
			self::$reader = new Srkp_RBAM_MMDB_Reader( $path );
		} catch ( Exception $e ) {
			self::$reader = null;
		}

		return self::$reader;
	}

	/**
	 * Reset in-memory caches and reader handle (call after DB file updates).
	 */
	public static function reset_caches() {
		self::$memory_cache = array();
		if ( self::$reader instanceof Srkp_RBAM_MMDB_Reader ) {
			self::$reader->close();
		}
		self::$reader           = null;
		self::$reader_attempted = false;
		Srkp_RBAM_IP_Security_DB::flush_geoip_cache();
	}

	/**
	 * Download and install the latest MaxMind GeoLite2 database using Account ID + License Key.
	 *
	 * @return array|WP_Error Status info on success or WP_Error on failure.
	 */
	public static function update_maxmind_database() {
		$settings    = Srkp_RBAM_IP_Security_DB::get_settings();
		$account_id  = trim( (string) $settings['maxmind_account_id'] );
		$license_key = trim( (string) $settings['maxmind_license_key'] );
		$edition     = ( 'GeoLite2-Country' === $settings['maxmind_edition'] ) ? 'GeoLite2-Country' : 'GeoLite2-City';

		if ( '' === $license_key ) {
			return new WP_Error( 'missing_license', __( 'Please enter your MaxMind License Key in Security Settings first.', 'srkp-role-based-admin-menu' ) );
		}

		$dir = self::ensure_storage_dir();
		if ( is_wp_error( $dir ) ) {
			return $dir;
		}

		$url = add_query_arg(
			array(
				'edition_id'  => $edition,
				'license_key' => $license_key,
				'suffix'      => 'tar.gz',
			),
			'https://download.maxmind.com/app/geoip_download'
		);

		$request_args = array(
			'timeout'   => 60,
			'sslverify' => true,
		);
		if ( '' !== $account_id ) {
			$request_args['headers'] = array(
				'Authorization' => 'Basic ' . base64_encode( $account_id . ':' . $license_key ),
			);
		}

		$tmp_archive = $dir . '/geoip-download-' . wp_generate_password( 8, false, false ) . '.tar.gz';
		$response    = wp_remote_get( $url, $request_args );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$http_code = (int) wp_remote_retrieve_response_code( $response );
		if ( 200 !== $http_code ) {
			return new WP_Error(
				'download_failed',
				sprintf(
					/* translators: %d: HTTP status code */
					__( 'MaxMind download failed with HTTP status %d. Verify your Account ID and License Key.', 'srkp-role-based-admin-menu' ),
					$http_code
				)
			);
		}

		$body = wp_remote_retrieve_body( $response );
		if ( empty( $body ) || strlen( $body ) < 1024 ) {
			return new WP_Error( 'invalid_download', __( 'Downloaded GeoIP archive appears empty or invalid.', 'srkp-role-based-admin-menu' ) );
		}

		if ( false === @file_put_contents( $tmp_archive, $body ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents, WordPress.PHP.NoSilencedErrors.Discouraged
			return new WP_Error( 'write_failed', __( 'Could not write temporary GeoIP archive to disk.', 'srkp-role-based-admin-menu' ) );
		}

		$extracted_mmdb = self::extract_mmdb_from_targz( $tmp_archive, $dir );
		@unlink( $tmp_archive ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink, WordPress.PHP.NoSilencedErrors.Discouraged

		if ( is_wp_error( $extracted_mmdb ) ) {
			return $extracted_mmdb;
		}

		// Validate downloaded MMDB file before replacing existing DB.
		try {
			$validator = new Srkp_RBAM_MMDB_Reader( $extracted_mmdb );
			$validator->close();
		} catch ( Exception $e ) {
			@unlink( $extracted_mmdb ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink, WordPress.PHP.NoSilencedErrors.Discouraged
			return new WP_Error( 'invalid_mmdb', __( 'Extracted database failed MMDB validation: ', 'srkp-role-based-admin-menu' ) . $e->getMessage() );
		}

		$dest = $dir . '/' . $edition . '.mmdb';
		if ( ! @rename( $extracted_mmdb, $dest ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename, WordPress.PHP.NoSilencedErrors.Discouraged
			@copy( $extracted_mmdb, $dest ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			@unlink( $extracted_mmdb ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink, WordPress.PHP.NoSilencedErrors.Discouraged
		}

		update_option( 'srkp_rbam_geoip_last_update', current_time( 'mysql', true ), false );
		self::reset_caches();

		return self::get_database_status();
	}

	/**
	 * Safely extract the .mmdb file from a MaxMind .tar.gz archive using PharData.
	 *
	 * @param string $archive_path Path to .tar.gz archive.
	 * @param string $target_dir   Target extraction directory.
	 * @return string|WP_Error Path to extracted temporary .mmdb file.
	 */
	private static function extract_mmdb_from_targz( $archive_path, $target_dir ) {
		if ( ! class_exists( 'PharData' ) ) {
			return new WP_Error( 'missing_phar', __( 'PHP Phar extension is required to extract GeoLite2 archives automatically. Please upload the .mmdb file manually.', 'srkp-role-based-admin-menu' ) );
		}

		try {
			$phar     = new PharData( $archive_path );
			$found_in = '';

			$iterator = new RecursiveIteratorIterator( $phar );
			foreach ( $iterator as $file ) {
				/** @var SplFileInfo $file */
				$name = $file->getFilename();
				if ( '.mmdb' === strtolower( substr( $name, -5 ) ) ) {
					$dest_tmp = $target_dir . '/tmp-' . wp_generate_password( 8, false, false ) . '.mmdb';
					$content  = file_get_contents( $file->getPathname() ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
					if ( false !== $content && false !== @file_put_contents( $dest_tmp, $content ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents, WordPress.PHP.NoSilencedErrors.Discouraged
						$found_in = $dest_tmp;
						break;
					}
				}
			}

			if ( '' === $found_in ) {
				return new WP_Error( 'no_mmdb_in_archive', __( 'No .mmdb file was found inside the downloaded archive.', 'srkp-role-based-admin-menu' ) );
			}

			return $found_in;
		} catch ( Exception $e ) {
			return new WP_Error( 'extract_failed', __( 'Failed extracting GeoLite2 archive: ', 'srkp-role-based-admin-menu' ) . $e->getMessage() );
		}
	}

	/**
	 * Handle manual .mmdb file upload validation and storage.
	 *
	 * @param array $file $_FILES['mmdb_file'] array.
	 * @return array|WP_Error Database status on success or WP_Error.
	 */
	public static function handle_manual_upload( $file ) {
		if ( empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			return new WP_Error( 'no_file', __( 'Please select a valid .mmdb file to upload.', 'srkp-role-based-admin-menu' ) );
		}

		$orig_name = isset( $file['name'] ) ? sanitize_file_name( $file['name'] ) : '';
		if ( '.mmdb' !== strtolower( substr( $orig_name, -5 ) ) ) {
			return new WP_Error( 'invalid_extension', __( 'Only MaxMind .mmdb files are allowed.', 'srkp-role-based-admin-menu' ) );
		}

		// Validate file contents by parsing its MMDB metadata before moving.
		try {
			$validator = new Srkp_RBAM_MMDB_Reader( $file['tmp_name'] );
			$meta      = $validator->get_metadata();
			$validator->close();
		} catch ( Exception $e ) {
			return new WP_Error( 'invalid_mmdb', __( 'Uploaded file is not a valid MMDB database: ', 'srkp-role-based-admin-menu' ) . $e->getMessage() );
		}

		$dir = self::ensure_storage_dir();
		if ( is_wp_error( $dir ) ) {
			return $dir;
		}

		$db_type   = isset( $meta['database_type'] ) ? (string) $meta['database_type'] : '';
		$dest_name = ( false !== stripos( $db_type, 'Country' ) && false === stripos( $db_type, 'City' ) )
			? 'GeoLite2-Country.mmdb'
			: 'GeoLite2-City.mmdb';
		$dest_path = $dir . '/' . $dest_name;

		if ( ! @move_uploaded_file( $file['tmp_name'], $dest_path ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			return new WP_Error( 'move_failed', __( 'Could not move uploaded .mmdb file to storage directory.', 'srkp-role-based-admin-menu' ) );
		}

		update_option( 'srkp_rbam_geoip_last_update', current_time( 'mysql', true ), false );
		self::reset_caches();

		return self::get_database_status();
	}

	/**
	 * Ensure scheduled cron matches settings.
	 */
	public static function sync_cron_schedule() {
		$settings = Srkp_RBAM_IP_Security_DB::get_settings();
		$hook     = 'srkp_rbam_geoip_update_cron';

		wp_clear_scheduled_hook( $hook );

		if ( ! empty( $settings['geoip_auto_update'] ) && '1' === (string) $settings['geoip_auto_update'] && ! empty( $settings['maxmind_license_key'] ) ) {
			$freq = isset( $settings['geoip_update_frequency'] ) ? $settings['geoip_update_frequency'] : 'weekly';
			if ( ! in_array( $freq, array( 'daily', 'weekly', 'monthly' ), true ) ) {
				$freq = 'weekly';
			}
			// WordPress core has hourly/twicedaily/daily/weekly; fallback monthly to weekly if unregistered.
			$schedules = wp_get_schedules();
			if ( ! isset( $schedules[ $freq ] ) ) {
				$freq = 'weekly';
			}
			wp_schedule_event( time() + HOUR_IN_SECONDS, $freq, $hook );
		}
	}
}
