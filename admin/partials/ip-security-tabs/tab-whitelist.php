<?php
/**
 * Tab: IP Whitelist (Overrides Country & City Blocking!)
 *
 * @since      1.1.0
 * @package    Srkp_Role_Based_Admin_Menu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<div class="srkp-ipsec-banner srkp-banner-info">
	<span class="dashicons dashicons-info-outline"></span>
	<div>
		<strong><?php esc_html_e( 'Highest Priority Geo-Override:', 'srkp-role-based-admin-menu' ); ?></strong>
		<?php esc_html_e( 'Single IP addresses and CIDR/IP ranges added here ALWAYS override Country and City blocking rules. For example, if India and Himachal Pradesh are blocked, adding 103.xxx.xxx.10 or 103.xxx.xxx.0/24 here grants full access.', 'srkp-role-based-admin-menu' ); ?>
	</div>
</div>

<div class="srkp-panel-card">
	<div class="srkp-panel-card-header">
		<div>
			<h3><span class="dashicons dashicons-yes-alt"></span> <?php esc_html_e( 'Add IP / CIDR / Range to Whitelist', 'srkp-role-based-admin-menu' ); ?></h3>
			<p class="srkp-muted-text"><?php esc_html_e( 'Supports single IPv4, single IPv6, multiple entries, CIDR subnets, and start–end IP ranges.', 'srkp-role-based-admin-menu' ); ?></p>
		</div>
		<?php if ( ! empty( $current_ip ) ) : ?>
			<button type="button" class="button srkp-btn-outline" id="srkp-wl-prefill-self" data-ip="<?php echo esc_attr( $current_ip ); ?>">
				<span class="dashicons dashicons-admin-network"></span> <?php printf( esc_html__( 'Use My IP (%s)', 'srkp-role-based-admin-menu' ), esc_html( $current_ip ) ); ?>
			</button>
		<?php endif; ?>
	</div>

	<form id="srkp-whitelist-form" class="srkp-rule-form">
		<input type="hidden" name="rule_action" value="allow">
		<div class="srkp-grid-2">
			<div class="srkp-field">
				<label for="srkp-wl-ip-input"><?php esc_html_e( 'IP(s), CIDR, or Range(s) — One per line or comma-separated', 'srkp-role-based-admin-menu' ); ?></label>
				<textarea id="srkp-wl-ip-input" name="ip_value" rows="3" class="srkp-textarea" placeholder="103.21.244.10&#10;103.21.244.0/24&#10;2001:db8::/32&#10;192.0.2.1-192.0.2.50" required></textarea>
			</div>

			<div class="srkp-stack-fields">
				<div class="srkp-grid-2">
					<div class="srkp-field">
						<label for="srkp-wl-duration"><?php esc_html_e( 'Duration', 'srkp-role-based-admin-menu' ); ?></label>
						<select id="srkp-wl-duration" name="is_permanent" class="srkp-select srkp-duration-select" data-target="#srkp-wl-expiry-wrap">
							<option value="1"><?php esc_html_e( 'Permanent', 'srkp-role-based-admin-menu' ); ?></option>
							<option value="0"><?php esc_html_e( 'Temporary', 'srkp-role-based-admin-menu' ); ?></option>
						</select>
					</div>
					<div class="srkp-field" id="srkp-wl-expiry-wrap" style="display:none;">
						<label for="srkp-wl-expiry"><?php esc_html_e( 'Expires At', 'srkp-role-based-admin-menu' ); ?></label>
						<input type="datetime-local" id="srkp-wl-expiry" name="expires_at" class="srkp-input">
					</div>
				</div>
				<div class="srkp-field">
					<label for="srkp-wl-reason"><?php esc_html_e( 'Label / Reason', 'srkp-role-based-admin-menu' ); ?></label>
					<input type="text" id="srkp-wl-reason" name="reason" class="srkp-input" placeholder="<?php esc_attr_e( 'e.g. Office static IP / Client exception', 'srkp-role-based-admin-menu' ); ?>">
				</div>
			</div>
		</div>

		<div class="srkp-form-actions">
			<button type="submit" class="button button-primary srkp-btn-success">
				<span class="dashicons dashicons-yes"></span> <?php esc_html_e( 'Add to Whitelist', 'srkp-role-based-admin-menu' ); ?>
			</button>
		</div>
	</form>
</div>

<!-- Whitelisted IPs & Ranges Table -->
<div class="srkp-panel-card">
	<div class="srkp-panel-card-header">
		<h3><?php esc_html_e( 'Whitelisted IPs & Ranges', 'srkp-role-based-admin-menu' ); ?></h3>
		<div class="srkp-table-tools">
			<input type="search" id="srkp-wl-search" class="srkp-input srkp-input-sm" placeholder="<?php esc_attr_e( 'Search whitelisted IP/range...', 'srkp-role-based-admin-menu' ); ?>">
		</div>
	</div>

	<div class="srkp-table-responsive">
		<table class="srkp-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Target', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'Type', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'Version', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'Duration', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'Label / Reason', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'Status', 'srkp-role-based-admin-menu' ); ?></th>
					<th class="srkp-text-right"><?php esc_html_e( 'Actions', 'srkp-role-based-admin-menu' ); ?></th>
				</tr>
			</thead>
			<tbody id="srkp-wl-body">
				<tr><td colspan="7" class="srkp-table-empty"><?php esc_html_e( 'Loading whitelist...', 'srkp-role-based-admin-menu' ); ?></td></tr>
			</tbody>
		</table>
	</div>
	<div id="srkp-wl-pagination" class="srkp-pagination"></div>
</div>

<!-- Country & City Exceptions -->
<div class="srkp-panel-card">
	<div class="srkp-panel-card-header">
		<div>
			<h3><span class="dashicons dashicons-location"></span> <?php esc_html_e( 'Country & City Exceptions (Allow Rules)', 'srkp-role-based-admin-menu' ); ?></h3>
			<p class="srkp-muted-text"><?php esc_html_e( 'City exceptions override country blocks (Priority 6 vs 7). Country exceptions override default block policy.', 'srkp-role-based-admin-menu' ); ?></p>
		</div>
		<div class="srkp-table-tools">
			<button type="button" class="button button-small srkp-goto-tab" data-tab="cities">+ <?php esc_html_e( 'Add City Exception', 'srkp-role-based-admin-menu' ); ?></button>
			<button type="button" class="button button-small srkp-goto-tab" data-tab="countries">+ <?php esc_html_e( 'Add Country Exception', 'srkp-role-based-admin-menu' ); ?></button>
		</div>
	</div>
	<div class="srkp-table-responsive">
		<table class="srkp-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Type', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'Country', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'State / City', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'Reason', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'Status', 'srkp-role-based-admin-menu' ); ?></th>
					<th class="srkp-text-right"><?php esc_html_e( 'Actions', 'srkp-role-based-admin-menu' ); ?></th>
				</tr>
			</thead>
			<tbody id="srkp-geo-exceptions-body">
				<tr><td colspan="6" class="srkp-table-empty"><?php esc_html_e( 'Loading exceptions...', 'srkp-role-based-admin-menu' ); ?></td></tr>
			</tbody>
		</table>
	</div>
</div>
