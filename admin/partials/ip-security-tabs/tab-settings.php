<?php
/**
 * Tab: Security Settings
 *
 * @since      1.1.0
 * @package    Srkp_Role_Based_Admin_Menu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$srkp_bypass_url = add_query_arg( 'srkp_emergency_bypass', $settings['emergency_bypass_key'], wp_login_url() );
?>

<form id="srkp-settings-form">
	<div class="srkp-settings-grid">
		<!-- Core Protection -->
		<div class="srkp-panel-card">
			<div class="srkp-panel-card-header">
				<h3><span class="dashicons dashicons-shield-alt"></span> <?php esc_html_e( 'General Protection', 'srkp-role-based-admin-menu' ); ?></h3>
			</div>

			<div class="srkp-setting-row">
				<div>
					<strong><?php esc_html_e( 'Enable IP Security Module', 'srkp-role-based-admin-menu' ); ?></strong>
					<p class="srkp-muted-text"><?php esc_html_e( 'Activate real-time IP, range, city, and country blocking on incoming requests.', 'srkp-role-based-admin-menu' ); ?></p>
				</div>
				<label class="srkp-switch">
					<input type="checkbox" name="enabled" value="1" <?php checked( '1' === (string) $settings['enabled'] ); ?>>
					<span class="srkp-slider"></span>
				</label>
			</div>

			<div class="srkp-setting-row">
				<div>
					<strong><?php esc_html_e( 'Enable GeoIP Detection', 'srkp-role-based-admin-menu' ); ?></strong>
					<p class="srkp-muted-text"><?php esc_html_e( 'Resolve visitor country & city using local MaxMind GeoLite2 database (cached).', 'srkp-role-based-admin-menu' ); ?></p>
				</div>
				<label class="srkp-switch">
					<input type="checkbox" name="geoip_enabled" value="1" <?php checked( '1' === (string) $settings['geoip_enabled'] ); ?>>
					<span class="srkp-slider"></span>
				</label>
			</div>

			<div class="srkp-setting-row">
				<div>
					<strong><?php esc_html_e( 'Country Blocking', 'srkp-role-based-admin-menu' ); ?></strong>
					<p class="srkp-muted-text"><?php esc_html_e( 'Enforce country-level block/allow rules (Priority 7).', 'srkp-role-based-admin-menu' ); ?></p>
				</div>
				<label class="srkp-switch">
					<input type="checkbox" name="country_blocking" value="1" <?php checked( '1' === (string) $settings['country_blocking'] ); ?>>
					<span class="srkp-slider"></span>
				</label>
			</div>

			<div class="srkp-setting-row">
				<div>
					<strong><?php esc_html_e( 'City Blocking', 'srkp-role-based-admin-menu' ); ?></strong>
					<p class="srkp-muted-text"><?php esc_html_e( 'Enforce city-level block/exception rules (Priority 6).', 'srkp-role-based-admin-menu' ); ?></p>
				</div>
				<label class="srkp-switch">
					<input type="checkbox" name="city_blocking" value="1" <?php checked( '1' === (string) $settings['city_blocking'] ); ?>>
					<span class="srkp-slider"></span>
				</label>
			</div>

			<div class="srkp-setting-row">
				<div>
					<strong><?php esc_html_e( 'Administrator Lockout Protection', 'srkp-role-based-admin-menu' ); ?></strong>
					<p class="srkp-muted-text"><?php esc_html_e( 'Warn and prevent saving rules that would immediately block your own IP.', 'srkp-role-based-admin-menu' ); ?></p>
				</div>
				<label class="srkp-switch">
					<input type="checkbox" name="lockout_protection" value="1" <?php checked( '1' === (string) $settings['lockout_protection'] ); ?>>
					<span class="srkp-slider"></span>
				</label>
			</div>

			<div class="srkp-setting-row">
				<div>
					<strong><?php esc_html_e( 'Exempt Logged-in Administrators', 'srkp-role-based-admin-menu' ); ?></strong>
					<p class="srkp-muted-text"><?php esc_html_e( 'Optional: Always allow already-authenticated users with manage_options.', 'srkp-role-based-admin-menu' ); ?></p>
				</div>
				<label class="srkp-switch">
					<input type="checkbox" name="exempt_admin_logged_in" value="1" <?php checked( '1' === (string) $settings['exempt_admin_logged_in'] ); ?>>
					<span class="srkp-slider"></span>
				</label>
			</div>

			<div class="srkp-setting-row">
				<div>
					<strong><?php esc_html_e( 'Exempt WP-Cron', 'srkp-role-based-admin-menu' ); ?></strong>
					<p class="srkp-muted-text"><?php esc_html_e( 'Never block internal WordPress scheduled tasks.', 'srkp-role-based-admin-menu' ); ?></p>
				</div>
				<label class="srkp-switch">
					<input type="checkbox" name="exempt_wp_cron" value="1" <?php checked( '1' === (string) $settings['exempt_wp_cron'] ); ?>>
					<span class="srkp-slider"></span>
				</label>
			</div>

			<div class="srkp-field srkp-mt-12">
				<label for="srkp-set-default-policy"><?php esc_html_e( 'Default Website Access Policy (Priority 8)', 'srkp-role-based-admin-menu' ); ?></label>
				<select id="srkp-set-default-policy" name="default_policy" class="srkp-select">
					<option value="allow" <?php selected( $settings['default_policy'], 'allow' ); ?>><?php esc_html_e( 'Allow by default (Block only listed rules)', 'srkp-role-based-admin-menu' ); ?></option>
					<option value="block" <?php selected( $settings['default_policy'], 'block' ); ?>><?php esc_html_e( 'Block by default (Allow only whitelisted rules)', 'srkp-role-based-admin-menu' ); ?></option>
				</select>
			</div>
		</div>

		<!-- Trusted Admin IPs & Reverse Proxy -->
		<div class="srkp-panel-card">
			<div class="srkp-panel-card-header">
				<h3><span class="dashicons dashicons-admin-network"></span> <?php esc_html_e( 'Trusted IPs & Reverse Proxy', 'srkp-role-based-admin-menu' ); ?></h3>
			</div>

			<div class="srkp-field">
				<div class="srkp-label-row">
					<label for="srkp-set-trusted-ips"><?php esc_html_e( 'Trusted Administrator IPs (Priority 1)', 'srkp-role-based-admin-menu' ); ?></label>
					<?php if ( ! empty( $current_ip ) ) : ?>
						<button type="button" class="button button-small" id="srkp-settings-append-my-ip" data-ip="<?php echo esc_attr( $current_ip ); ?>">
							+ <?php echo esc_html( $current_ip ); ?>
						</button>
					<?php endif; ?>
				</div>
				<textarea id="srkp-set-trusted-ips" name="trusted_admin_ips" rows="4" class="srkp-textarea" placeholder="One IPv4, IPv6, CIDR, or range per line"><?php echo esc_textarea( implode( "\n", (array) $settings['trusted_admin_ips'] ) ); ?></textarea>
				<p class="srkp-muted-text"><?php esc_html_e( 'These IPs bypass all blocking rules (even explicit IP blocks).', 'srkp-role-based-admin-menu' ); ?></p>
			</div>

			<div class="srkp-setting-row">
				<div>
					<strong><?php esc_html_e( 'Trust Reverse Proxy Headers', 'srkp-role-based-admin-menu' ); ?></strong>
					<p class="srkp-muted-text"><?php esc_html_e( 'ONLY enable behind a reverse proxy/CDN. Forwarded headers are ignored unless REMOTE_ADDR matches a Trusted Proxy below.', 'srkp-role-based-admin-menu' ); ?></p>
				</div>
				<label class="srkp-switch">
					<input type="checkbox" name="trust_proxies" value="1" <?php checked( '1' === (string) $settings['trust_proxies'] ); ?>>
					<span class="srkp-slider"></span>
				</label>
			</div>

			<div class="srkp-field">
				<label for="srkp-set-proxy-header"><?php esc_html_e( 'Forwarded IP Header', 'srkp-role-based-admin-menu' ); ?></label>
				<select id="srkp-set-proxy-header" name="proxy_header" class="srkp-select">
					<option value="http_x_forwarded_for" <?php selected( $settings['proxy_header'], 'http_x_forwarded_for' ); ?>>X-Forwarded-For</option>
					<option value="http_cf_connecting_ip" <?php selected( $settings['proxy_header'], 'http_cf_connecting_ip' ); ?>>CF-Connecting-IP (Cloudflare)</option>
					<option value="http_x_real_ip" <?php selected( $settings['proxy_header'], 'http_x_real_ip' ); ?>>X-Real-IP</option>
					<option value="http_true_client_ip" <?php selected( $settings['proxy_header'], 'http_true_client_ip' ); ?>>True-Client-IP</option>
				</select>
			</div>

			<div class="srkp-field">
				<label for="srkp-set-trusted-proxies"><?php esc_html_e( 'Trusted Proxy IPs / CIDRs', 'srkp-role-based-admin-menu' ); ?></label>
				<textarea id="srkp-set-trusted-proxies" name="trusted_proxies" rows="3" class="srkp-textarea" placeholder="127.0.0.1&#10;10.0.0.0/8&#10;172.16.0.0/12"><?php echo esc_textarea( implode( "\n", (array) $settings['trusted_proxies'] ) ); ?></textarea>
			</div>
		</div>

		<!-- MaxMind GeoLite2 Integration -->
		<div class="srkp-panel-card">
			<div class="srkp-panel-card-header">
				<h3><span class="dashicons dashicons-database"></span> <?php esc_html_e( 'MaxMind GeoLite2 Database', 'srkp-role-based-admin-menu' ); ?></h3>
				<button type="button" class="button srkp-btn-outline" id="srkp-update-geoip-btn">
					<span class="dashicons dashicons-update"></span> <?php esc_html_e( 'Update DB Now', 'srkp-role-based-admin-menu' ); ?>
				</button>
			</div>

			<div id="srkp-geoip-status-box" class="srkp-geo-status-box <?php echo $geo_status['installed'] ? 'is-ok' : 'is-missing'; ?>">
				<?php if ( $geo_status['installed'] ) : ?>
					<strong><?php echo esc_html( $geo_status['db_type'] ); ?></strong> &bull;
					<?php echo esc_html( $geo_status['filename'] ); ?> (<?php echo esc_html( $geo_status['size_human'] ); ?>, <?php echo esc_html( $geo_status['ip_version'] ); ?>)
					<?php if ( ! empty( $geo_status['build_date'] ) ) : ?>
						<br><small><?php printf( esc_html__( 'Built: %s', 'srkp-role-based-admin-menu' ), esc_html( $geo_status['build_date'] ) ); ?></small>
					<?php endif; ?>
				<?php else : ?>
					<strong><?php esc_html_e( 'GeoIP Database Not Installed', 'srkp-role-based-admin-menu' ); ?></strong>
					<br><small><?php echo esc_html( $geo_status['error'] ); ?></small>
				<?php endif; ?>
			</div>

			<div class="srkp-grid-2">
				<div class="srkp-field">
					<label for="srkp-set-mm-account"><?php esc_html_e( 'MaxMind Account ID', 'srkp-role-based-admin-menu' ); ?></label>
					<input type="text" id="srkp-set-mm-account" name="maxmind_account_id" class="srkp-input" value="<?php echo esc_attr( $settings['maxmind_account_id'] ); ?>" placeholder="123456">
				</div>
				<div class="srkp-field">
					<label for="srkp-set-mm-edition"><?php esc_html_e( 'Database Edition', 'srkp-role-based-admin-menu' ); ?></label>
					<select id="srkp-set-mm-edition" name="maxmind_edition" class="srkp-select">
						<option value="GeoLite2-City" <?php selected( $settings['maxmind_edition'], 'GeoLite2-City' ); ?>>GeoLite2-City (Recommended)</option>
						<option value="GeoLite2-Country" <?php selected( $settings['maxmind_edition'], 'GeoLite2-Country' ); ?>>GeoLite2-Country</option>
					</select>
				</div>
			</div>

			<div class="srkp-field">
				<label for="srkp-set-mm-key"><?php esc_html_e( 'MaxMind License Key', 'srkp-role-based-admin-menu' ); ?></label>
				<input type="password" id="srkp-set-mm-key" name="maxmind_license_key" class="srkp-input" value="<?php echo esc_attr( $settings['maxmind_license_key'] ); ?>" autocomplete="off">
			</div>

			<div class="srkp-grid-2">
				<div class="srkp-setting-row">
					<div>
						<strong><?php esc_html_e( 'Auto-Update DB', 'srkp-role-based-admin-menu' ); ?></strong>
					</div>
					<label class="srkp-switch">
						<input type="checkbox" name="geoip_auto_update" value="1" <?php checked( '1' === (string) $settings['geoip_auto_update'] ); ?>>
						<span class="srkp-slider"></span>
					</label>
				</div>
				<div class="srkp-field">
					<label for="srkp-set-mm-freq"><?php esc_html_e( 'Update Frequency', 'srkp-role-based-admin-menu' ); ?></label>
					<select id="srkp-set-mm-freq" name="geoip_update_frequency" class="srkp-select">
						<option value="daily" <?php selected( $settings['geoip_update_frequency'], 'daily' ); ?>><?php esc_html_e( 'Daily', 'srkp-role-based-admin-menu' ); ?></option>
						<option value="weekly" <?php selected( $settings['geoip_update_frequency'], 'weekly' ); ?>><?php esc_html_e( 'Weekly', 'srkp-role-based-admin-menu' ); ?></option>
						<option value="monthly" <?php selected( $settings['geoip_update_frequency'], 'monthly' ); ?>><?php esc_html_e( 'Monthly', 'srkp-role-based-admin-menu' ); ?></option>
					</select>
				</div>
			</div>

			<div class="srkp-grid-2">
				<div class="srkp-field">
					<label for="srkp-set-cache-ttl"><?php esc_html_e( 'Lookup Cache TTL (hours)', 'srkp-role-based-admin-menu' ); ?></label>
					<input type="number" id="srkp-set-cache-ttl" name="geoip_cache_ttl_hours" min="1" max="720" class="srkp-input" value="<?php echo esc_attr( $settings['geoip_cache_ttl_hours'] ); ?>">
				</div>
				<div class="srkp-field">
					<label for="srkp-set-custom-mmdb"><?php esc_html_e( 'Custom .mmdb Path (Optional)', 'srkp-role-based-admin-menu' ); ?></label>
					<input type="text" id="srkp-set-custom-mmdb" name="custom_mmdb_path" class="srkp-input" value="<?php echo esc_attr( $settings['custom_mmdb_path'] ); ?>" placeholder="/usr/share/GeoIP/GeoLite2-City.mmdb">
				</div>
			</div>

			<div class="srkp-upload-mmdb-box">
				<label for="srkp-mmdb-file-input"><strong><?php esc_html_e( 'Or Upload .mmdb Manually', 'srkp-role-based-admin-menu' ); ?></strong></label>
				<div class="srkp-upload-row">
					<input type="file" id="srkp-mmdb-file-input" accept=".mmdb">
					<button type="button" class="button" id="srkp-upload-mmdb-btn"><?php esc_html_e( 'Upload DB', 'srkp-role-based-admin-menu' ); ?></button>
				</div>
			</div>
		</div>

		<!-- Logging & Emergency Recovery -->
		<div class="srkp-panel-card">
			<div class="srkp-panel-card-header">
				<h3><span class="dashicons dashicons-backup"></span> <?php esc_html_e( 'Logging & Emergency Controls', 'srkp-role-based-admin-menu' ); ?></h3>
			</div>

			<div class="srkp-setting-row">
				<div>
					<strong><?php esc_html_e( 'Log Blocked Requests', 'srkp-role-based-admin-menu' ); ?></strong>
				</div>
				<label class="srkp-switch">
					<input type="checkbox" name="log_blocked_requests" value="1" <?php checked( '1' === (string) $settings['log_blocked_requests'] ); ?>>
					<span class="srkp-slider"></span>
				</label>
			</div>

			<div class="srkp-setting-row">
				<div>
					<strong><?php esc_html_e( 'Log Allowed Requests', 'srkp-role-based-admin-menu' ); ?></strong>
					<p class="srkp-muted-text"><?php esc_html_e( 'High-traffic sites should keep this off to save database space.', 'srkp-role-based-admin-menu' ); ?></p>
				</div>
				<label class="srkp-switch">
					<input type="checkbox" name="log_allowed_requests" value="1" <?php checked( '1' === (string) $settings['log_allowed_requests'] ); ?>>
					<span class="srkp-slider"></span>
				</label>
			</div>

			<div class="srkp-field">
				<label for="srkp-set-retention"><?php esc_html_e( 'Log Retention Period (Days)', 'srkp-role-based-admin-menu' ); ?></label>
				<input type="number" id="srkp-set-retention" name="log_retention_days" min="1" max="365" class="srkp-input" value="<?php echo esc_attr( $settings['log_retention_days'] ); ?>">
			</div>

			<hr class="srkp-divider">

			<div class="srkp-setting-row srkp-emergency-row">
				<div>
					<strong class="srkp-text-danger"><?php esc_html_e( 'Emergency Disable', 'srkp-role-based-admin-menu' ); ?></strong>
					<p class="srkp-muted-text"><?php esc_html_e( 'Instantly bypass all IP Security rules without deleting them.', 'srkp-role-based-admin-menu' ); ?></p>
				</div>
				<label class="srkp-switch">
					<input type="checkbox" name="emergency_disable" value="1" <?php checked( '1' === (string) $settings['emergency_disable'] ); ?>>
					<span class="srkp-slider"></span>
				</label>
			</div>

			<div class="srkp-field">
				<div class="srkp-label-row">
					<label><?php esc_html_e( 'Secret Emergency Bypass URL', 'srkp-role-based-admin-menu' ); ?></label>
					<button type="button" class="button button-small" id="srkp-regen-bypass-btn"><?php esc_html_e( 'Regenerate', 'srkp-role-based-admin-menu' ); ?></button>
				</div>
				<input type="text" id="srkp-bypass-url-field" class="srkp-input" readonly value="<?php echo esc_url( $srkp_bypass_url ); ?>">
				<p class="srkp-muted-text"><?php esc_html_e( 'Or add to wp-config.php:', 'srkp-role-based-admin-menu' ); ?> <code>define('SRKP_RBAM_DISABLE_IP_SECURITY', true);</code></p>
			</div>
		</div>
	</div>

	<!-- Custom Blocked Visitor Page -->
	<div class="srkp-panel-card">
		<div class="srkp-panel-card-header">
			<h3><span class="dashicons dashicons-art"></span> <?php esc_html_e( 'Custom Blocked Visitor Page', 'srkp-role-based-admin-menu' ); ?></h3>
		</div>

		<div class="srkp-grid-3">
			<div class="srkp-field">
				<label for="srkp-set-bp-title"><?php esc_html_e( 'Page Title', 'srkp-role-based-admin-menu' ); ?></label>
				<input type="text" id="srkp-set-bp-title" name="blocked_page_title" class="srkp-input" value="<?php echo esc_attr( $settings['blocked_page_title'] ); ?>">
			</div>
			<div class="srkp-field">
				<label for="srkp-set-bp-code"><?php esc_html_e( 'HTTP Status Code', 'srkp-role-based-admin-menu' ); ?></label>
				<select id="srkp-set-bp-code" name="blocked_page_http_code" class="srkp-select">
					<option value="403" <?php selected( (int) $settings['blocked_page_http_code'], 403 ); ?>>403 Forbidden (Recommended)</option>
					<option value="451" <?php selected( (int) $settings['blocked_page_http_code'], 451 ); ?>>451 Unavailable For Legal Reasons</option>
					<option value="404" <?php selected( (int) $settings['blocked_page_http_code'], 404 ); ?>>404 Not Found</option>
					<option value="503" <?php selected( (int) $settings['blocked_page_http_code'], 503 ); ?>>503 Service Unavailable</option>
				</select>
			</div>
			<div class="srkp-field">
				<label for="srkp-set-bp-contact"><?php esc_html_e( 'Contact Email / Info', 'srkp-role-based-admin-menu' ); ?></label>
				<input type="text" id="srkp-set-bp-contact" name="blocked_page_contact" class="srkp-input" value="<?php echo esc_attr( $settings['blocked_page_contact'] ); ?>" placeholder="security@example.com">
			</div>
		</div>

		<div class="srkp-grid-2">
			<div class="srkp-field">
				<label for="srkp-set-bp-desc"><?php esc_html_e( 'Description Message', 'srkp-role-based-admin-menu' ); ?></label>
				<textarea id="srkp-set-bp-desc" name="blocked_page_desc" rows="3" class="srkp-textarea"><?php echo esc_textarea( $settings['blocked_page_desc'] ); ?></textarea>
			</div>
			<div class="srkp-stack-fields">
				<div class="srkp-field">
					<label for="srkp-set-bp-bg"><?php esc_html_e( 'Background (Hex Color, Gradient, or Image URL)', 'srkp-role-based-admin-menu' ); ?></label>
					<input type="text" id="srkp-set-bp-bg" name="blocked_page_bg" class="srkp-input" value="<?php echo esc_attr( $settings['blocked_page_bg'] ); ?>" placeholder="#0f172a">
				</div>
				<div class="srkp-field">
					<label for="srkp-set-bp-logo"><?php esc_html_e( 'Logo URL', 'srkp-role-based-admin-menu' ); ?></label>
					<div class="srkp-upload-row">
						<input type="url" id="srkp-set-bp-logo" name="blocked_page_logo" class="srkp-input" value="<?php echo esc_attr( $settings['blocked_page_logo'] ); ?>" placeholder="https://...">
						<button type="button" class="button" id="srkp-pick-logo-btn"><?php esc_html_e( 'Select Logo', 'srkp-role-based-admin-menu' ); ?></button>
					</div>
				</div>
			</div>
		</div>
	</div>

	<div class="srkp-settings-submit-bar">
		<button type="submit" class="button button-primary button-large srkp-btn-primary" id="srkp-save-settings-btn">
			<span class="dashicons dashicons-saved"></span> <?php esc_html_e( 'Save Security Settings', 'srkp-role-based-admin-menu' ); ?>
		</button>
	</div>
</form>
