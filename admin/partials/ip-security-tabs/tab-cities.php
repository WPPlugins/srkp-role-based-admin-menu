<?php
/**
 * Tab: City Blocking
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
			<h3><span class="dashicons dashicons-location-alt"></span> <?php esc_html_e( 'City-Based Blocking', 'srkp-role-based-admin-menu' ); ?></h3>
			<p class="srkp-muted-text"><?php esc_html_e( 'Select a country to load available cities dynamically. City exceptions (Allow) override Country blocks, and IP Whitelists override City blocks.', 'srkp-role-based-admin-menu' ); ?></p>
		</div>
		<div class="srkp-toggle-inline">
			<span><?php esc_html_e( 'City Blocking', 'srkp-role-based-admin-menu' ); ?></span>
			<label class="srkp-switch">
				<input type="checkbox" class="srkp-feature-toggle" data-feature="city_blocking" <?php checked( '1' === (string) $settings['city_blocking'] ); ?>>
				<span class="srkp-slider"></span>
			</label>
		</div>
	</div>

	<form id="srkp-city-form" class="srkp-rule-form">
		<div class="srkp-grid-3">
			<div class="srkp-field">
				<label for="srkp-city-country"><?php esc_html_e( '1. Select Country', 'srkp-role-based-admin-menu' ); ?></label>
				<select id="srkp-city-country" name="country_code" class="srkp-select" required>
					<option value=""><?php esc_html_e( 'Select a country...', 'srkp-role-based-admin-menu' ); ?></option>
					<?php foreach ( $countries as $code => $name ) : ?>
						<option value="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( Srkp_RBAM_IP_Utils::get_country_flag( $code ) . ' ' . $name . ' (' . $code . ')' ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="srkp-field">
				<label for="srkp-city-action"><?php esc_html_e( '2. Action', 'srkp-role-based-admin-menu' ); ?></label>
				<select id="srkp-city-action" name="rule_action" class="srkp-select">
					<option value="block"><?php esc_html_e( 'Block City', 'srkp-role-based-admin-menu' ); ?></option>
					<option value="allow"><?php esc_html_e( 'Allow City (Exception)', 'srkp-role-based-admin-menu' ); ?></option>
				</select>
			</div>

			<div class="srkp-field">
				<label for="srkp-city-reason"><?php esc_html_e( 'Reason / Notes', 'srkp-role-based-admin-menu' ); ?></label>
				<input type="text" id="srkp-city-reason" name="reason" class="srkp-input" placeholder="<?php esc_attr_e( 'Optional reason...', 'srkp-role-based-admin-menu' ); ?>">
			</div>
		</div>

		<div class="srkp-field">
			<div class="srkp-city-picker-head">
				<label><?php esc_html_e( '3. Select Cities (Multi-Select)', 'srkp-role-based-admin-menu' ); ?></label>
				<input type="search" id="srkp-city-option-search" class="srkp-input srkp-input-sm" placeholder="<?php esc_attr_e( 'Search loaded cities or states...', 'srkp-role-based-admin-menu' ); ?>">
			</div>
			<div id="srkp-city-checklist" class="srkp-city-checklist">
				<span class="srkp-muted-text"><?php esc_html_e( 'Choose a country above to dynamically load cities.', 'srkp-role-based-admin-menu' ); ?></span>
			</div>
		</div>

		<div class="srkp-grid-2">
			<div class="srkp-field">
				<label for="srkp-custom-city"><?php esc_html_e( 'Or Add Custom City Name(s)', 'srkp-role-based-admin-menu' ); ?></label>
				<input type="text" id="srkp-custom-city" name="custom_city" class="srkp-input" placeholder="<?php esc_attr_e( 'e.g. Shimla, Manali (comma-separated)', 'srkp-role-based-admin-menu' ); ?>">
			</div>
			<div class="srkp-field">
				<label for="srkp-custom-state"><?php esc_html_e( 'State / Region (optional, for custom city)', 'srkp-role-based-admin-menu' ); ?></label>
				<input type="text" id="srkp-custom-state" name="custom_state" class="srkp-input" placeholder="<?php esc_attr_e( 'e.g. Himachal Pradesh', 'srkp-role-based-admin-menu' ); ?>">
			</div>
		</div>

		<div class="srkp-form-actions">
			<button type="submit" class="button button-primary srkp-btn-primary">
				<span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e( 'Save City Rules', 'srkp-role-based-admin-menu' ); ?>
			</button>
			<span id="srkp-city-selected-count" class="srkp-muted-text"></span>
		</div>
	</form>
</div>

<div class="srkp-panel-card">
	<div class="srkp-panel-card-header">
		<h3><?php esc_html_e( 'City Rules', 'srkp-role-based-admin-menu' ); ?></h3>
		<div class="srkp-table-tools">
			<input type="search" id="srkp-city-filter-search" class="srkp-input srkp-input-sm" placeholder="<?php esc_attr_e( 'Search city or country...', 'srkp-role-based-admin-menu' ); ?>">
			<select id="srkp-city-filter-action" class="srkp-select srkp-select-sm">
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
					<th><?php esc_html_e( 'State / Region', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'City', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'Action', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'Status', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'Date Added', 'srkp-role-based-admin-menu' ); ?></th>
					<th class="srkp-text-right"><?php esc_html_e( 'Actions', 'srkp-role-based-admin-menu' ); ?></th>
				</tr>
			</thead>
			<tbody id="srkp-city-rules-body">
				<tr><td colspan="7" class="srkp-table-empty"><?php esc_html_e( 'Loading city rules...', 'srkp-role-based-admin-menu' ); ?></td></tr>
			</tbody>
		</table>
	</div>
	<div id="srkp-city-pagination" class="srkp-pagination"></div>
</div>
