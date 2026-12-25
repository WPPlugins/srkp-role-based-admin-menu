<?php
/**
 * Tab: Country Blocking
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
			<h3><span class="dashicons dashicons-admin-site-alt3"></span> <?php esc_html_e( 'Country-Based Blocking', 'srkp-role-based-admin-menu' ); ?></h3>
			<p class="srkp-muted-text"><?php esc_html_e( 'Block or allow website visitors by country. Remember: Whitelisted IPs and Ranges always override country blocks.', 'srkp-role-based-admin-menu' ); ?></p>
		</div>
		<div class="srkp-toggle-inline">
			<span><?php esc_html_e( 'Country Blocking', 'srkp-role-based-admin-menu' ); ?></span>
			<label class="srkp-switch">
				<input type="checkbox" class="srkp-feature-toggle" data-feature="country_blocking" <?php checked( '1' === (string) $settings['country_blocking'] ); ?>>
				<span class="srkp-slider"></span>
			</label>
		</div>
	</div>

	<form id="srkp-country-form" class="srkp-rule-form">
		<div class="srkp-grid-form-country">
			<div class="srkp-field">
				<label><?php esc_html_e( 'Select Countries (Searchable Multi-Select)', 'srkp-role-based-admin-menu' ); ?></label>
				<div class="srkp-country-picker" id="srkp-country-multiselect">
					<div class="srkp-picker-control" tabindex="0">
						<div class="srkp-picker-tags" id="srkp-selected-country-tags">
							<span class="srkp-picker-placeholder"><?php esc_html_e( 'Search & select one or more countries...', 'srkp-role-based-admin-menu' ); ?></span>
						</div>
						<input type="text" class="srkp-picker-search" id="srkp-country-search-input" placeholder="<?php esc_attr_e( 'Type country name or code...', 'srkp-role-based-admin-menu' ); ?>" autocomplete="off">
					</div>
					<div class="srkp-picker-dropdown" id="srkp-country-dropdown"></div>
				</div>
			</div>

			<div class="srkp-field">
				<label for="srkp-country-action"><?php esc_html_e( 'Action', 'srkp-role-based-admin-menu' ); ?></label>
				<select id="srkp-country-action" name="rule_action" class="srkp-select">
					<option value="block"><?php esc_html_e( 'Block Country', 'srkp-role-based-admin-menu' ); ?></option>
					<option value="allow"><?php esc_html_e( 'Allow Country (Exception)', 'srkp-role-based-admin-menu' ); ?></option>
				</select>
			</div>

			<div class="srkp-field">
				<label for="srkp-country-reason"><?php esc_html_e( 'Reason / Notes', 'srkp-role-based-admin-menu' ); ?></label>
				<input type="text" id="srkp-country-reason" name="reason" class="srkp-input" placeholder="<?php esc_attr_e( 'Optional reason...', 'srkp-role-based-admin-menu' ); ?>">
			</div>
		</div>

		<div class="srkp-form-actions">
			<button type="submit" class="button button-primary srkp-btn-primary">
				<span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e( 'Save Country Rules', 'srkp-role-based-admin-menu' ); ?>
			</button>
			<button type="button" class="button" id="srkp-clear-country-selection"><?php esc_html_e( 'Clear Selection', 'srkp-role-based-admin-menu' ); ?></button>
		</div>
	</form>
</div>

<div class="srkp-panel-card">
	<div class="srkp-panel-card-header">
		<h3><?php esc_html_e( 'Country Rules', 'srkp-role-based-admin-menu' ); ?></h3>
		<div class="srkp-table-tools">
			<input type="search" id="srkp-country-filter-search" class="srkp-input srkp-input-sm" placeholder="<?php esc_attr_e( 'Search rules...', 'srkp-role-based-admin-menu' ); ?>">
			<select id="srkp-country-filter-action" class="srkp-select srkp-select-sm">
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
					<th><?php esc_html_e( 'Country', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'Code', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'Action', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'Status', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'Reason', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'Date Added', 'srkp-role-based-admin-menu' ); ?></th>
					<th class="srkp-text-right"><?php esc_html_e( 'Actions', 'srkp-role-based-admin-menu' ); ?></th>
				</tr>
			</thead>
			<tbody id="srkp-country-rules-body">
				<tr><td colspan="7" class="srkp-table-empty"><?php esc_html_e( 'Loading country rules...', 'srkp-role-based-admin-menu' ); ?></td></tr>
			</tbody>
		</table>
	</div>
	<div id="srkp-country-pagination" class="srkp-pagination"></div>
</div>
