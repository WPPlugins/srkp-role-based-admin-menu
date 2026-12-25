<?php
/**
 * Tab: IP Range / CIDR Blocking & Whitelisting
 *
 * @since      1.1.0
 * @package    Srkp_Role_Based_Admin_Menu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<div class="srkp-panel-card">
	<div class="srkp-panel-card-header">
		<div>
			<h3><span class="dashicons dashicons-networking"></span> <?php esc_html_e( 'IP Range & CIDR Rules', 'srkp-role-based-admin-menu' ); ?></h3>
			<p class="srkp-muted-text"><?php esc_html_e( 'Block or whitelist IPv4/IPv6 CIDR subnets (e.g. 103.21.244.0/24, 2001:db8::/32) or dash ranges (e.g. 198.51.100.1-198.51.100.100).', 'srkp-role-based-admin-menu' ); ?></p>
		</div>
	</div>

	<form id="srkp-range-form" class="srkp-rule-form">
		<div class="srkp-grid-2">
			<div class="srkp-field">
				<label for="srkp-range-input"><?php esc_html_e( 'CIDR or IP Range(s) — One per line', 'srkp-role-based-admin-menu' ); ?></label>
				<textarea id="srkp-range-input" name="ip_value" rows="3" class="srkp-textarea" placeholder="103.21.244.0/24&#10;198.51.100.1-198.51.100.100&#10;2001:db8::/32" required></textarea>
			</div>

			<div class="srkp-stack-fields">
				<div class="srkp-grid-3">
					<div class="srkp-field">
						<label for="srkp-range-action"><?php esc_html_e( 'Action', 'srkp-role-based-admin-menu' ); ?></label>
						<select id="srkp-range-action" name="rule_action" class="srkp-select">
							<option value="block"><?php esc_html_e( 'Block Range', 'srkp-role-based-admin-menu' ); ?></option>
							<option value="allow"><?php esc_html_e( 'Allow Range', 'srkp-role-based-admin-menu' ); ?></option>
						</select>
					</div>
					<div class="srkp-field">
						<label for="srkp-range-duration"><?php esc_html_e( 'Duration', 'srkp-role-based-admin-menu' ); ?></label>
						<select id="srkp-range-duration" name="is_permanent" class="srkp-select srkp-duration-select" data-target="#srkp-range-expiry-wrap">
							<option value="1"><?php esc_html_e( 'Permanent', 'srkp-role-based-admin-menu' ); ?></option>
							<option value="0"><?php esc_html_e( 'Temporary', 'srkp-role-based-admin-menu' ); ?></option>
						</select>
					</div>
					<div class="srkp-field" id="srkp-range-expiry-wrap" style="display:none;">
						<label for="srkp-range-expiry"><?php esc_html_e( 'Expires At', 'srkp-role-based-admin-menu' ); ?></label>
						<input type="datetime-local" id="srkp-range-expiry" name="expires_at" class="srkp-input">
					</div>
				</div>
				<div class="srkp-field">
					<label for="srkp-range-reason"><?php esc_html_e( 'Reason / Notes', 'srkp-role-based-admin-menu' ); ?></label>
					<input type="text" id="srkp-range-reason" name="reason" class="srkp-input" placeholder="<?php esc_attr_e( 'e.g. Data center subnet / ISP range', 'srkp-role-based-admin-menu' ); ?>">
				</div>
			</div>
		</div>

		<div class="srkp-form-actions">
			<button type="submit" class="button button-primary srkp-btn-primary">
				<span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e( 'Save Range Rule(s)', 'srkp-role-based-admin-menu' ); ?>
			</button>
		</div>
	</form>
</div>

<div class="srkp-panel-card">
	<div class="srkp-panel-card-header">
		<h3><?php esc_html_e( 'CIDR & Range Rules', 'srkp-role-based-admin-menu' ); ?></h3>
		<div class="srkp-table-tools">
			<input type="search" id="srkp-range-search" class="srkp-input srkp-input-sm" placeholder="<?php esc_attr_e( 'Search range or reason...', 'srkp-role-based-admin-menu' ); ?>">
			<select id="srkp-range-filter-action" class="srkp-select srkp-select-sm">
				<option value=""><?php esc_html_e( 'All Actions', 'srkp-role-based-admin-menu' ); ?></option>
				<option value="block"><?php esc_html_e( 'Blocked', 'srkp-role-based-admin-menu' ); ?></option>
				<option value="allow"><?php esc_html_e( 'Allowed', 'srkp-role-based-admin-menu' ); ?></option>
			</select>
		</div>
	</div>

	<div class="srkp-table-responsive">
		<table class="srkp-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Range / CIDR', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'Type', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'Action', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'Duration / Expiry', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'Reason', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'Status', 'srkp-role-based-admin-menu' ); ?></th>
					<th class="srkp-text-right"><?php esc_html_e( 'Actions', 'srkp-role-based-admin-menu' ); ?></th>
				</tr>
			</thead>
			<tbody id="srkp-range-body">
				<tr><td colspan="7" class="srkp-table-empty"><?php esc_html_e( 'Loading IP range rules...', 'srkp-role-based-admin-menu' ); ?></td></tr>
			</tbody>
		</table>
	</div>
	<div id="srkp-range-pagination" class="srkp-pagination"></div>
</div>
