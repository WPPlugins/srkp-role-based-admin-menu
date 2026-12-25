<?php
/**
 * Main IP Security & Geo-Blocking Dashboard view.
 *
 * @since      1.1.0
 * @package    Srkp_Role_Based_Admin_Menu
 * @subpackage Srkp_Role_Based_Admin_Menu/admin/partials
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$srkp_is_enabled   = ( '1' === (string) $settings['enabled'] );
$srkp_is_emergency = ( '1' === (string) $settings['emergency_disable'] );
$srkp_const_off    = ( defined( 'SRKP_RBAM_DISABLE_IP_SECURITY' ) && SRKP_RBAM_DISABLE_IP_SECURITY );

$srkp_tabs = array(
	'overview'   => array( 'label' => __( 'Security Overview', 'srkp-role-based-admin-menu' ), 'icon' => 'dashicons-dashboard' ),
	'countries'  => array( 'label' => __( 'Country Blocking', 'srkp-role-based-admin-menu' ), 'icon' => 'dashicons-admin-site-alt3' ),
	'cities'     => array( 'label' => __( 'City Blocking', 'srkp-role-based-admin-menu' ), 'icon' => 'dashicons-location-alt' ),
	'ip-blocking'=> array( 'label' => __( 'IP Address Blocking', 'srkp-role-based-admin-menu' ), 'icon' => 'dashicons-dismiss' ),
	'whitelist'  => array( 'label' => __( 'IP Whitelist', 'srkp-role-based-admin-menu' ), 'icon' => 'dashicons-yes-alt' ),
	'ranges'     => array( 'label' => __( 'IP Range Blocking', 'srkp-role-based-admin-menu' ), 'icon' => 'dashicons-networking' ),
	'logs'       => array( 'label' => __( 'Activity Logs', 'srkp-role-based-admin-menu' ), 'icon' => 'dashicons-list-view' ),
	'settings'   => array( 'label' => __( 'Security Settings', 'srkp-role-based-admin-menu' ), 'icon' => 'dashicons-admin-settings' ),
);

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab selector.
$srkp_active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'overview';
if ( ! array_key_exists( $srkp_active_tab, $srkp_tabs ) ) {
	$srkp_active_tab = 'overview';
}
?>

<div class="wrap srkp-rbam-wrapper srkp-ipsec-wrap">
	<!-- Header -->
	<div class="srkp-rbam-header srkp-ipsec-header">
		<div class="srkp-rbam-brand">
			<span class="srkp-rbam-logo-badge"><span class="dashicons dashicons-shield-alt"></span></span>
			<div class="srkp-rbam-titles">
				<h1><?php esc_html_e( 'SRKP IP Security & Geo-Blocking', 'srkp-role-based-admin-menu' ); ?></h1>
				<p class="srkp-rbam-subtitle"><?php esc_html_e( 'Advanced firewall, country/city blocking, IP whitelist overrides, GeoLite2 detection & activity logs.', 'srkp-role-based-admin-menu' ); ?></p>
			</div>
		</div>
		<div class="srkp-ipsec-header-actions">
			<span id="srkp-ipsec-global-pill" class="srkp-status-pill <?php echo ( $srkp_is_enabled && ! $srkp_is_emergency && ! $srkp_const_off ) ? 'is-active' : 'is-paused'; ?>">
				<span class="srkp-status-dot"></span>
				<span class="srkp-status-text">
					<?php
					if ( $srkp_const_off ) {
						esc_html_e( 'Disabled via wp-config', 'srkp-role-based-admin-menu' );
					} elseif ( $srkp_is_emergency ) {
						esc_html_e( 'Emergency Disabled', 'srkp-role-based-admin-menu' );
					} elseif ( $srkp_is_enabled ) {
						esc_html_e( 'Protection Active', 'srkp-role-based-admin-menu' );
					} else {
						esc_html_e( 'Protection Paused', 'srkp-role-based-admin-menu' );
					}
					?>
				</span>
			</span>
			<label class="srkp-switch" title="<?php esc_attr_e( 'Enable / Disable IP Security', 'srkp-role-based-admin-menu' ); ?>">
				<input type="checkbox" id="srkp-quick-enable-toggle" <?php checked( $srkp_is_enabled ); ?> <?php disabled( $srkp_const_off ); ?>>
				<span class="srkp-slider"></span>
			</label>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=srkp-role-based-admin-menu' ) ); ?>" class="srkp-header-back-btn">
				<span class="dashicons dashicons-arrow-left-alt"></span>
				<?php esc_html_e( 'Role Menu', 'srkp-role-based-admin-menu' ); ?>
			</a>
		</div>
	</div>

	<!-- Toast Notice -->
	<div id="srkp-ipsec-toast" class="srkp-ipsec-toast" role="status" aria-live="polite"></div>

	<?php if ( $srkp_const_off ) : ?>
		<div class="srkp-ipsec-banner srkp-banner-warn">
			<span class="dashicons dashicons-warning"></span>
			<div>
				<strong><?php esc_html_e( 'Emergency Override Active:', 'srkp-role-based-admin-menu' ); ?></strong>
				<?php esc_html_e( 'The constant SRKP_RBAM_DISABLE_IP_SECURITY is set to true in wp-config.php. All IP blocking is temporarily bypassed.', 'srkp-role-based-admin-menu' ); ?>
			</div>
		</div>
	<?php elseif ( $srkp_is_emergency ) : ?>
		<div class="srkp-ipsec-banner srkp-banner-warn">
			<span class="dashicons dashicons-warning"></span>
			<div>
				<strong><?php esc_html_e( 'Emergency Disable is ON:', 'srkp-role-based-admin-menu' ); ?></strong>
				<?php esc_html_e( 'All blocking rules are currently bypassed. Turn off Emergency Disable in Security Settings to resume protection.', 'srkp-role-based-admin-menu' ); ?>
			</div>
		</div>
	<?php endif; ?>

	<!-- Navigation Tabs -->
	<nav class="srkp-ipsec-tabs" aria-label="<?php esc_attr_e( 'IP Security Navigation', 'srkp-role-based-admin-menu' ); ?>">
		<?php foreach ( $srkp_tabs as $tab_slug => $tab_meta ) : ?>
			<button type="button"
				class="srkp-ipsec-tab-btn <?php echo $srkp_active_tab === $tab_slug ? 'is-active' : ''; ?>"
				data-tab="<?php echo esc_attr( $tab_slug ); ?>">
				<span class="dashicons <?php echo esc_attr( $tab_meta['icon'] ); ?>"></span>
				<span><?php echo esc_html( $tab_meta['label'] ); ?></span>
			</button>
		<?php endforeach; ?>
	</nav>

	<!-- Tab Panels -->
	<div class="srkp-ipsec-panels">
		<?php
		$tab_dir = SRKP_RBAM_PATH . 'admin/partials/ip-security-tabs/';
		foreach ( array_keys( $srkp_tabs ) as $tab_slug ) {
			$active_class = ( $srkp_active_tab === $tab_slug ) ? 'is-active' : '';
			echo '<section class="srkp-ipsec-panel ' . esc_attr( $active_class ) . '" id="srkp-tab-' . esc_attr( $tab_slug ) . '" data-tab="' . esc_attr( $tab_slug ) . '">';
			include $tab_dir . 'tab-' . $tab_slug . '.php';
			echo '</section>';
		}
		?>
	</div>

	<!-- Reusable Edit IP Rule Modal -->
	<div id="srkp-edit-ip-modal" class="srkp-modal" aria-hidden="true">
		<div class="srkp-modal-backdrop"></div>
		<div class="srkp-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="srkp-edit-ip-title">
			<div class="srkp-modal-header">
				<h3 id="srkp-edit-ip-title"><?php esc_html_e( 'Edit IP Rule', 'srkp-role-based-admin-menu' ); ?></h3>
				<button type="button" class="srkp-modal-close" aria-label="<?php esc_attr_e( 'Close', 'srkp-role-based-admin-menu' ); ?>">&times;</button>
			</div>
			<form id="srkp-edit-ip-form">
				<input type="hidden" name="id" id="srkp-edit-ip-id">
				<div class="srkp-modal-body">
					<div class="srkp-field">
						<label for="srkp-edit-ip-value"><?php esc_html_e( 'IP Address / CIDR / Range', 'srkp-role-based-admin-menu' ); ?></label>
						<input type="text" id="srkp-edit-ip-value" name="ip_value" required class="srkp-input">
					</div>
					<div class="srkp-grid-2">
						<div class="srkp-field">
							<label for="srkp-edit-ip-action"><?php esc_html_e( 'Action', 'srkp-role-based-admin-menu' ); ?></label>
							<select id="srkp-edit-ip-action" name="rule_action" class="srkp-select">
								<option value="block"><?php esc_html_e( 'Block', 'srkp-role-based-admin-menu' ); ?></option>
								<option value="allow"><?php esc_html_e( 'Allow (Whitelist)', 'srkp-role-based-admin-menu' ); ?></option>
							</select>
						</div>
						<div class="srkp-field">
							<label for="srkp-edit-ip-status"><?php esc_html_e( 'Status', 'srkp-role-based-admin-menu' ); ?></label>
							<select id="srkp-edit-ip-status" name="status" class="srkp-select">
								<option value="active"><?php esc_html_e( 'Active', 'srkp-role-based-admin-menu' ); ?></option>
								<option value="inactive"><?php esc_html_e( 'Inactive', 'srkp-role-based-admin-menu' ); ?></option>
							</select>
						</div>
					</div>
					<div class="srkp-grid-2">
						<div class="srkp-field">
							<label for="srkp-edit-ip-perm"><?php esc_html_e( 'Duration', 'srkp-role-based-admin-menu' ); ?></label>
							<select id="srkp-edit-ip-perm" name="is_permanent" class="srkp-select">
								<option value="1"><?php esc_html_e( 'Permanent', 'srkp-role-based-admin-menu' ); ?></option>
								<option value="0"><?php esc_html_e( 'Temporary', 'srkp-role-based-admin-menu' ); ?></option>
							</select>
						</div>
						<div class="srkp-field" id="srkp-edit-ip-expiry-wrap" style="display:none;">
							<label for="srkp-edit-ip-expiry"><?php esc_html_e( 'Expires At', 'srkp-role-based-admin-menu' ); ?></label>
							<input type="datetime-local" id="srkp-edit-ip-expiry" name="expires_at" class="srkp-input">
						</div>
					</div>
					<div class="srkp-field">
						<label for="srkp-edit-ip-reason"><?php esc_html_e( 'Reason / Notes', 'srkp-role-based-admin-menu' ); ?></label>
						<input type="text" id="srkp-edit-ip-reason" name="reason" class="srkp-input">
					</div>
				</div>
				<div class="srkp-modal-footer">
					<button type="button" class="button srkp-modal-close"><?php esc_html_e( 'Cancel', 'srkp-role-based-admin-menu' ); ?></button>
					<button type="submit" class="button button-primary srkp-btn-primary"><?php esc_html_e( 'Save Changes', 'srkp-role-based-admin-menu' ); ?></button>
				</div>
			</form>
		</div>
	</div>

	<!-- Reusable Edit Geo Rule Modal -->
	<div id="srkp-edit-geo-modal" class="srkp-modal" aria-hidden="true">
		<div class="srkp-modal-backdrop"></div>
		<div class="srkp-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="srkp-edit-geo-title">
			<div class="srkp-modal-header">
				<h3 id="srkp-edit-geo-title"><?php esc_html_e( 'Edit Geo Rule', 'srkp-role-based-admin-menu' ); ?></h3>
				<button type="button" class="srkp-modal-close" aria-label="<?php esc_attr_e( 'Close', 'srkp-role-based-admin-menu' ); ?>">&times;</button>
			</div>
			<form id="srkp-edit-geo-form">
				<input type="hidden" name="id" id="srkp-edit-geo-id">
				<input type="hidden" name="geo_type" id="srkp-edit-geo-type">
				<div class="srkp-modal-body">
					<div class="srkp-field">
						<label><?php esc_html_e( 'Country', 'srkp-role-based-admin-menu' ); ?></label>
						<input type="text" id="srkp-edit-geo-country" class="srkp-input" readonly>
					</div>
					<div class="srkp-grid-2" id="srkp-edit-geo-city-fields" style="display:none;">
						<div class="srkp-field">
							<label for="srkp-edit-geo-state"><?php esc_html_e( 'State / Region', 'srkp-role-based-admin-menu' ); ?></label>
							<input type="text" id="srkp-edit-geo-state" name="state_name" class="srkp-input">
						</div>
						<div class="srkp-field">
							<label for="srkp-edit-geo-city"><?php esc_html_e( 'City', 'srkp-role-based-admin-menu' ); ?></label>
							<input type="text" id="srkp-edit-geo-city" name="city_name" class="srkp-input">
						</div>
					</div>
					<div class="srkp-grid-2">
						<div class="srkp-field">
							<label for="srkp-edit-geo-action"><?php esc_html_e( 'Action', 'srkp-role-based-admin-menu' ); ?></label>
							<select id="srkp-edit-geo-action" name="rule_action" class="srkp-select">
								<option value="block"><?php esc_html_e( 'Block', 'srkp-role-based-admin-menu' ); ?></option>
								<option value="allow"><?php esc_html_e( 'Allow (Exception)', 'srkp-role-based-admin-menu' ); ?></option>
							</select>
						</div>
						<div class="srkp-field">
							<label for="srkp-edit-geo-status"><?php esc_html_e( 'Status', 'srkp-role-based-admin-menu' ); ?></label>
							<select id="srkp-edit-geo-status" name="status" class="srkp-select">
								<option value="active"><?php esc_html_e( 'Active', 'srkp-role-based-admin-menu' ); ?></option>
								<option value="inactive"><?php esc_html_e( 'Inactive', 'srkp-role-based-admin-menu' ); ?></option>
							</select>
						</div>
					</div>
					<div class="srkp-field">
						<label for="srkp-edit-geo-reason"><?php esc_html_e( 'Reason / Notes', 'srkp-role-based-admin-menu' ); ?></label>
						<input type="text" id="srkp-edit-geo-reason" name="reason" class="srkp-input">
					</div>
				</div>
				<div class="srkp-modal-footer">
					<button type="button" class="button srkp-modal-close"><?php esc_html_e( 'Cancel', 'srkp-role-based-admin-menu' ); ?></button>
					<button type="submit" class="button button-primary srkp-btn-primary"><?php esc_html_e( 'Save Changes', 'srkp-role-based-admin-menu' ); ?></button>
				</div>
			</form>
		</div>
	</div>
</div>
