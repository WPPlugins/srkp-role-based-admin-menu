<?php
/**
 * Tab: IP Address Blocking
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
			<h3><span class="dashicons dashicons-dismiss"></span> <?php esc_html_e( 'Block IP Addresses', 'srkp-role-based-admin-menu' ); ?></h3>
			<p class="srkp-muted-text"><?php esc_html_e( 'Block single or multiple IPv4/IPv6 addresses permanently or temporarily with an optional expiration date and reason.', 'srkp-role-based-admin-menu' ); ?></p>
		</div>
	</div>

	<form id="srkp-ip-block-form" class="srkp-rule-form">
		<input type="hidden" name="rule_action" value="block">
		<div class="srkp-grid-2">
			<div class="srkp-field">
				<label for="srkp-block-ip-input"><?php esc_html_e( 'IP Address(es) — One per line or comma-separated (IPv4 / IPv6)', 'srkp-role-based-admin-menu' ); ?></label>
				<textarea id="srkp-block-ip-input" name="ip_value" rows="3" class="srkp-textarea" placeholder="203.0.113.10&#10;198.51.100.25&#10;2001:db8::1" required></textarea>
			</div>

			<div class="srkp-stack-fields">
				<div class="srkp-grid-2">
					<div class="srkp-field">
						<label for="srkp-block-duration"><?php esc_html_e( 'Block Type', 'srkp-role-based-admin-menu' ); ?></label>
						<select id="srkp-block-duration" name="is_permanent" class="srkp-select srkp-duration-select" data-target="#srkp-block-expiry-wrap">
							<option value="1"><?php esc_html_e( 'Permanent', 'srkp-role-based-admin-menu' ); ?></option>
							<option value="0"><?php esc_html_e( 'Temporary', 'srkp-role-based-admin-menu' ); ?></option>
						</select>
					</div>
					<div class="srkp-field" id="srkp-block-expiry-wrap" style="display:none;">
						<label for="srkp-block-expiry"><?php esc_html_e( 'Expires At', 'srkp-role-based-admin-menu' ); ?></label>
						<input type="datetime-local" id="srkp-block-expiry" name="expires_at" class="srkp-input">
					</div>
				</div>
				<div class="srkp-field">
					<label for="srkp-block-reason"><?php esc_html_e( 'Blocking Reason', 'srkp-role-based-admin-menu' ); ?></label>
					<input type="text" id="srkp-block-reason" name="reason" class="srkp-input" placeholder="<?php esc_attr_e( 'e.g. Brute force attempts / Spam bot', 'srkp-role-based-admin-menu' ); ?>">
				</div>
			</div>
		</div>

		<div class="srkp-form-actions">
			<button type="submit" class="button button-primary srkp-btn-danger">
				<span class="dashicons dashicons-shield"></span> <?php esc_html_e( 'Block IP(s)', 'srkp-role-based-admin-menu' ); ?>
			</button>
		</div>
	</form>
</div>

<div class="srkp-panel-card">
	<div class="srkp-panel-card-header">
		<h3><?php esc_html_e( 'Blocked IP Addresses', 'srkp-role-based-admin-menu' ); ?></h3>
		<div class="srkp-table-tools">
			<input type="search" id="srkp-ipblock-search" class="srkp-input srkp-input-sm" placeholder="<?php esc_attr_e( 'Search IP or reason...', 'srkp-role-based-admin-menu' ); ?>">
		</div>
	</div>

	<div class="srkp-table-responsive">
		<table class="srkp-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'IP Address', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'Version', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'Duration / Expiry', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'Reason', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'Status', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'Added', 'srkp-role-based-admin-menu' ); ?></th>
					<th class="srkp-text-right"><?php esc_html_e( 'Actions', 'srkp-role-based-admin-menu' ); ?></th>
				</tr>
			</thead>
			<tbody id="srkp-ipblock-body">
				<tr><td colspan="7" class="srkp-table-empty"><?php esc_html_e( 'Loading blocked IPs...', 'srkp-role-based-admin-menu' ); ?></td></tr>
			</tbody>
		</table>
	</div>
	<div id="srkp-ipblock-pagination" class="srkp-pagination"></div>
</div>
