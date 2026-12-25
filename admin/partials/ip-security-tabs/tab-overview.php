<?php
/**
 * Tab: Security Overview
 *
 * @since      1.1.0
 * @package    Srkp_Role_Based_Admin_Menu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$srkp_geo_flag = ! empty( $current_geo['country_code'] ) ? Srkp_RBAM_IP_Utils::get_country_flag( $current_geo['country_code'] ) : '';
?>

<!-- Stats Grid -->
<div class="srkp-stats-grid">
	<div class="srkp-stat-card srkp-stat-danger">
		<div class="srkp-stat-icon"><span class="dashicons dashicons-dismiss"></span></div>
		<div class="srkp-stat-body">
			<span class="srkp-stat-label"><?php esc_html_e( 'Blocked IPs', 'srkp-role-based-admin-menu' ); ?></span>
			<strong class="srkp-stat-value" data-stat="blocked_ips"><?php echo esc_html( number_format_i18n( $stats['blocked_ips'] ) ); ?></strong>
		</div>
	</div>

	<div class="srkp-stat-card srkp-stat-amber">
		<div class="srkp-stat-icon"><span class="dashicons dashicons-admin-site-alt3"></span></div>
		<div class="srkp-stat-body">
			<span class="srkp-stat-label"><?php esc_html_e( 'Blocked Countries', 'srkp-role-based-admin-menu' ); ?></span>
			<strong class="srkp-stat-value" data-stat="blocked_countries"><?php echo esc_html( number_format_i18n( $stats['blocked_countries'] ) ); ?></strong>
		</div>
	</div>

	<div class="srkp-stat-card srkp-stat-orange">
		<div class="srkp-stat-icon"><span class="dashicons dashicons-location-alt"></span></div>
		<div class="srkp-stat-body">
			<span class="srkp-stat-label"><?php esc_html_e( 'Blocked Cities', 'srkp-role-based-admin-menu' ); ?></span>
			<strong class="srkp-stat-value" data-stat="blocked_cities"><?php echo esc_html( number_format_i18n( $stats['blocked_cities'] ) ); ?></strong>
		</div>
	</div>

	<div class="srkp-stat-card srkp-stat-success">
		<div class="srkp-stat-icon"><span class="dashicons dashicons-yes-alt"></span></div>
		<div class="srkp-stat-body">
			<span class="srkp-stat-label"><?php esc_html_e( 'Whitelisted IPs / Ranges', 'srkp-role-based-admin-menu' ); ?></span>
			<strong class="srkp-stat-value" data-stat="whitelisted_ips"><?php echo esc_html( number_format_i18n( $stats['whitelisted_ips'] ) ); ?></strong>
		</div>
	</div>

	<div class="srkp-stat-card srkp-stat-purple">
		<div class="srkp-stat-icon"><span class="dashicons dashicons-shield"></span></div>
		<div class="srkp-stat-body">
			<span class="srkp-stat-label"><?php esc_html_e( 'Blocked Requests', 'srkp-role-based-admin-menu' ); ?></span>
			<strong class="srkp-stat-value" data-stat="blocked_requests"><?php echo esc_html( number_format_i18n( $stats['blocked_requests'] ) ); ?></strong>
		</div>
	</div>

	<div class="srkp-stat-card srkp-stat-indigo">
		<div class="srkp-stat-icon"><span class="dashicons dashicons-networking"></span></div>
		<div class="srkp-stat-body">
			<span class="srkp-stat-label"><?php esc_html_e( 'Blocked Ranges', 'srkp-role-based-admin-menu' ); ?></span>
			<strong class="srkp-stat-value" data-stat="blocked_ranges"><?php echo esc_html( number_format_i18n( $stats['blocked_ranges'] ) ); ?></strong>
		</div>
	</div>
</div>

<!-- Info Row: Current Visitor + Rule Priority + Rule Simulator -->
<div class="srkp-overview-grid">
	<!-- Current Admin IP & GeoIP Status -->
	<div class="srkp-panel-card">
		<div class="srkp-panel-card-header">
			<h3><span class="dashicons dashicons-admin-users"></span> <?php esc_html_e( 'Your Connection & GeoIP', 'srkp-role-based-admin-menu' ); ?></h3>
			<button type="button" class="button button-small srkp-btn-outline" id="srkp-add-self-trusted-btn">
				<span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e( 'Trust My IP', 'srkp-role-based-admin-menu' ); ?>
			</button>
		</div>
		<div class="srkp-kv-list">
			<div class="srkp-kv-row">
				<span><?php esc_html_e( 'Detected IP Address', 'srkp-role-based-admin-menu' ); ?></span>
				<code class="srkp-ip-chip"><?php echo esc_html( $current_ip ? $current_ip : __( 'Unavailable', 'srkp-role-based-admin-menu' ) ); ?></code>
			</div>
			<div class="srkp-kv-row">
				<span><?php esc_html_e( 'Detected Country', 'srkp-role-based-admin-menu' ); ?></span>
				<strong>
					<?php
					if ( ! empty( $current_geo['country_code'] ) ) {
						echo esc_html( trim( $srkp_geo_flag . ' ' . $current_geo['country_name'] . ' (' . $current_geo['country_code'] . ')' ) );
					} else {
						esc_html_e( 'Unavailable', 'srkp-role-based-admin-menu' );
					}
					?>
				</strong>
			</div>
			<div class="srkp-kv-row">
				<span><?php esc_html_e( 'Detected City', 'srkp-role-based-admin-menu' ); ?></span>
				<strong>
					<?php
					if ( ! empty( $current_geo['city_name'] ) ) {
						echo esc_html( $current_geo['city_name'] . ( ! empty( $current_geo['state_name'] ) ? ', ' . $current_geo['state_name'] : '' ) );
					} else {
						esc_html_e( 'Unavailable', 'srkp-role-based-admin-menu' );
					}
					?>
				</strong>
			</div>
			<div class="srkp-kv-row">
				<span><?php esc_html_e( 'GeoIP Database', 'srkp-role-based-admin-menu' ); ?></span>
				<span id="srkp-overview-geo-badge" class="srkp-badge <?php echo $geo_status['installed'] ? 'srkp-badge-success' : 'srkp-badge-warning'; ?>">
					<?php
					echo $geo_status['installed']
						? esc_html( $geo_status['db_type'] . ' (' . $geo_status['size_human'] . ')' )
						: esc_html__( 'Not Installed', 'srkp-role-based-admin-menu' );
					?>
				</span>
			</div>
			<div class="srkp-kv-row">
				<span><?php esc_html_e( 'Default Policy', 'srkp-role-based-admin-menu' ); ?></span>
				<span class="srkp-badge <?php echo 'block' === $settings['default_policy'] ? 'srkp-badge-danger' : 'srkp-badge-success'; ?>">
					<?php echo 'block' === $settings['default_policy'] ? esc_html__( 'Block All (Allowlist Mode)', 'srkp-role-based-admin-menu' ) : esc_html__( 'Allow All (Blocklist Mode)', 'srkp-role-based-admin-menu' ); ?>
				</span>
			</div>
			<div class="srkp-kv-row">
				<span><?php esc_html_e( 'Lockout Protection', 'srkp-role-based-admin-menu' ); ?></span>
				<span class="srkp-badge <?php echo '1' === (string) $settings['lockout_protection'] ? 'srkp-badge-success' : 'srkp-badge-muted'; ?>">
					<?php echo '1' === (string) $settings['lockout_protection'] ? esc_html__( 'Enabled', 'srkp-role-based-admin-menu' ) : esc_html__( 'Disabled', 'srkp-role-based-admin-menu' ); ?>
				</span>
			</div>
		</div>
	</div>

	<!-- Rule Evaluation Priority System -->
	<div class="srkp-panel-card">
		<div class="srkp-panel-card-header">
			<h3><span class="dashicons dashicons-editor-ol"></span> <?php esc_html_e( 'Rule Priority Order', 'srkp-role-based-admin-menu' ); ?></h3>
			<span class="srkp-badge srkp-badge-info"><?php esc_html_e( 'Top Wins', 'srkp-role-based-admin-menu' ); ?></span>
		</div>
		<ol class="srkp-priority-list">
			<li class="is-allow"><span class="p-num">1</span><strong><?php esc_html_e( 'Trusted Admin IP Whitelist', 'srkp-role-based-admin-menu' ); ?></strong><span class="p-tag allow"><?php esc_html_e( 'ALLOW', 'srkp-role-based-admin-menu' ); ?></span></li>
			<li class="is-allow"><span class="p-num">2</span><strong><?php esc_html_e( 'Explicit IP Whitelist', 'srkp-role-based-admin-menu' ); ?></strong><span class="p-tag allow"><?php esc_html_e( 'OVERRIDES GEO', 'srkp-role-based-admin-menu' ); ?></span></li>
			<li class="is-block"><span class="p-num">3</span><strong><?php esc_html_e( 'Explicit IP Block', 'srkp-role-based-admin-menu' ); ?></strong><span class="p-tag block"><?php esc_html_e( 'BLOCK', 'srkp-role-based-admin-menu' ); ?></span></li>
			<li class="is-allow"><span class="p-num">4</span><strong><?php esc_html_e( 'IP Range / CIDR Whitelist', 'srkp-role-based-admin-menu' ); ?></strong><span class="p-tag allow"><?php esc_html_e( 'OVERRIDES GEO', 'srkp-role-based-admin-menu' ); ?></span></li>
			<li class="is-block"><span class="p-num">5</span><strong><?php esc_html_e( 'IP Range / CIDR Block', 'srkp-role-based-admin-menu' ); ?></strong><span class="p-tag block"><?php esc_html_e( 'BLOCK', 'srkp-role-based-admin-menu' ); ?></span></li>
			<li class="is-geo"><span class="p-num">6</span><strong><?php esc_html_e( 'City-Specific Rules', 'srkp-role-based-admin-menu' ); ?></strong><span class="p-tag geo"><?php esc_html_e( 'ALLOW > BLOCK', 'srkp-role-based-admin-menu' ); ?></span></li>
			<li class="is-geo"><span class="p-num">7</span><strong><?php esc_html_e( 'Country-Specific Rules', 'srkp-role-based-admin-menu' ); ?></strong><span class="p-tag geo"><?php esc_html_e( 'ALLOW > BLOCK', 'srkp-role-based-admin-menu' ); ?></span></li>
			<li class="is-default"><span class="p-num">8</span><strong><?php esc_html_e( 'Default Website Access Policy', 'srkp-role-based-admin-menu' ); ?></strong><span class="p-tag muted"><?php echo esc_html( strtoupper( $settings['default_policy'] ) ); ?></span></li>
		</ol>
	</div>
</div>

<!-- Live Rule Tester / Simulator -->
<div class="srkp-panel-card">
	<div class="srkp-panel-card-header">
		<h3><span class="dashicons dashicons-search"></span> <?php esc_html_e( 'Live Rule Simulator', 'srkp-role-based-admin-menu' ); ?></h3>
		<span class="srkp-muted-text"><?php esc_html_e( 'Test how any IPv4/IPv6 address and location will be evaluated against your rules.', 'srkp-role-based-admin-menu' ); ?></span>
	</div>
	<form id="srkp-simulator-form" class="srkp-inline-form srkp-sim-grid">
		<input type="text" id="srkp-sim-ip" class="srkp-input" placeholder="<?php esc_attr_e( 'IPv4 or IPv6 (e.g. 103.21.244.10)', 'srkp-role-based-admin-menu' ); ?>" value="<?php echo esc_attr( $current_ip ); ?>" required>
		<select id="srkp-sim-country" class="srkp-select">
			<option value=""><?php esc_html_e( 'Auto-detect Country (GeoIP)', 'srkp-role-based-admin-menu' ); ?></option>
			<?php foreach ( $countries as $code => $name ) : ?>
				<option value="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( Srkp_RBAM_IP_Utils::get_country_flag( $code ) . ' ' . $name . ' (' . $code . ')' ); ?></option>
			<?php endforeach; ?>
		</select>
		<input type="text" id="srkp-sim-state" class="srkp-input" placeholder="<?php esc_attr_e( 'State (optional)', 'srkp-role-based-admin-menu' ); ?>">
		<input type="text" id="srkp-sim-city" class="srkp-input" placeholder="<?php esc_attr_e( 'City (optional, e.g. Shimla)', 'srkp-role-based-admin-menu' ); ?>">
		<button type="submit" class="button button-primary srkp-btn-primary">
			<span class="dashicons dashicons-controls-play"></span> <?php esc_html_e( 'Test Rule', 'srkp-role-based-admin-menu' ); ?>
		</button>
	</form>
	<div id="srkp-sim-result" class="srkp-sim-result" style="display:none;"></div>
</div>

<!-- Recent Security Activities -->
<div class="srkp-panel-card">
	<div class="srkp-panel-card-header">
		<h3><span class="dashicons dashicons-clock"></span> <?php esc_html_e( 'Recent Security Activities', 'srkp-role-based-admin-menu' ); ?></h3>
		<button type="button" class="button button-small srkp-goto-tab" data-tab="logs"><?php esc_html_e( 'View All Logs', 'srkp-role-based-admin-menu' ); ?> &rarr;</button>
	</div>
	<div class="srkp-table-responsive">
		<table class="srkp-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Time', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'Status', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'IP Address', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'Location', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'Applied Rule', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'Requested URL', 'srkp-role-based-admin-menu' ); ?></th>
				</tr>
			</thead>
			<tbody id="srkp-overview-recent-logs">
				<?php if ( empty( $recent_logs['items'] ) ) : ?>
					<tr><td colspan="6" class="srkp-table-empty"><?php esc_html_e( 'No security events logged yet.', 'srkp-role-based-admin-menu' ); ?></td></tr>
				<?php else : ?>
					<?php foreach ( $recent_logs['items'] as $log ) : ?>
						<tr>
							<td><span class="srkp-nowrap"><?php echo esc_html( $log['created_at'] ); ?></span></td>
							<td>
								<span class="srkp-badge <?php echo 'blocked' === $log['action_taken'] ? 'srkp-badge-danger' : 'srkp-badge-success'; ?>">
									<?php echo esc_html( ucfirst( $log['action_taken'] ) ); ?>
								</span>
							</td>
							<td><code class="srkp-ip-chip"><?php echo esc_html( $log['ip_address'] ); ?></code></td>
							<td>
								<?php
								$loc_parts = array_filter( array( $log['city_name'], $log['country_name'] ) );
								echo esc_html( trim( Srkp_RBAM_IP_Utils::get_country_flag( $log['country_code'] ) . ' ' . implode( ', ', $loc_parts ) ) );
								if ( empty( $loc_parts ) ) {
									echo '&mdash;';
								}
								?>
							</td>
							<td><?php echo esc_html( $log['applied_rule'] ); ?></td>
							<td class="srkp-truncate-cell" title="<?php echo esc_attr( $log['request_url'] ); ?>"><?php echo esc_html( $log['request_url'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
</div>
