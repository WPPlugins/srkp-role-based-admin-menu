<?php
/**
 * Tab: Security Activity Logs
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
			<h3><span class="dashicons dashicons-list-view"></span> <?php esc_html_e( 'Security Activity Logs', 'srkp-role-based-admin-menu' ); ?></h3>
			<p class="srkp-muted-text"><?php esc_html_e( 'Inspect blocked and allowed visitor requests with detected country, city, applied rule, reference ID, and user agent.', 'srkp-role-based-admin-menu' ); ?></p>
		</div>
		<div class="srkp-table-tools">
			<button type="button" class="button srkp-btn-outline" id="srkp-export-logs-btn">
				<span class="dashicons dashicons-download"></span> <?php esc_html_e( 'Export CSV', 'srkp-role-based-admin-menu' ); ?>
			</button>
			<button type="button" class="button srkp-btn-danger-outline" id="srkp-clear-logs-btn">
				<span class="dashicons dashicons-trash"></span> <?php esc_html_e( 'Clear Logs', 'srkp-role-based-admin-menu' ); ?>
			</button>
		</div>
	</div>

	<form id="srkp-logs-filter-form" class="srkp-logs-filters">
		<input type="search" id="srkp-log-search" class="srkp-input srkp-input-sm" placeholder="<?php esc_attr_e( 'Search IP, Ref ID, URL, City, Rule...', 'srkp-role-based-admin-menu' ); ?>">
		<select id="srkp-log-status" class="srkp-select srkp-select-sm">
			<option value=""><?php esc_html_e( 'All Statuses', 'srkp-role-based-admin-menu' ); ?></option>
			<option value="blocked"><?php esc_html_e( 'Blocked', 'srkp-role-based-admin-menu' ); ?></option>
			<option value="allowed"><?php esc_html_e( 'Allowed', 'srkp-role-based-admin-menu' ); ?></option>
		</select>
		<select id="srkp-log-country" class="srkp-select srkp-select-sm">
			<option value=""><?php esc_html_e( 'All Countries', 'srkp-role-based-admin-menu' ); ?></option>
			<?php foreach ( $countries as $code => $name ) : ?>
				<option value="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( Srkp_RBAM_IP_Utils::get_country_flag( $code ) . ' ' . $name ); ?></option>
			<?php endforeach; ?>
		</select>
		<input type="date" id="srkp-log-date-from" class="srkp-input srkp-input-sm" title="<?php esc_attr_e( 'From date', 'srkp-role-based-admin-menu' ); ?>">
		<input type="date" id="srkp-log-date-to" class="srkp-input srkp-input-sm" title="<?php esc_attr_e( 'To date', 'srkp-role-based-admin-menu' ); ?>">
		<button type="submit" class="button button-primary srkp-btn-primary srkp-btn-sm"><?php esc_html_e( 'Filter', 'srkp-role-based-admin-menu' ); ?></button>
		<button type="button" class="button srkp-btn-sm" id="srkp-log-reset-btn"><?php esc_html_e( 'Reset', 'srkp-role-based-admin-menu' ); ?></button>
	</form>

	<div class="srkp-table-responsive">
		<table class="srkp-table srkp-table-compact">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Ref ID', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'Date / Time', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'Status', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'IP Address', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'Country / City', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'Requested URL', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'Applied Rule & Reason', 'srkp-role-based-admin-menu' ); ?></th>
					<th><?php esc_html_e( 'User / Agent', 'srkp-role-based-admin-menu' ); ?></th>
				</tr>
			</thead>
			<tbody id="srkp-logs-body">
				<tr><td colspan="8" class="srkp-table-empty"><?php esc_html_e( 'Loading activity logs...', 'srkp-role-based-admin-menu' ); ?></td></tr>
			</tbody>
		</table>
	</div>
	<div id="srkp-logs-pagination" class="srkp-pagination"></div>
</div>
