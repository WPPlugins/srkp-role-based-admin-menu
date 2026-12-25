<?php

/**
 * Provide a admin area view for the plugin
 *
 * @link       https://github.com/keshavsharma262001-ops
 * @since      1.0.0
 *
 * @package    Srkp_Role_Based_Admin_Menu
 * @subpackage Srkp_Role_Based_Admin_Menu/admin/partials
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$srkp_rbam_wp_roles   = wp_roles();
$srkp_rbam_roles_list = $srkp_rbam_wp_roles->get_names();
$srkp_rbam_menu_tree  = $this->get_captured_menu_tree();
$srkp_rbam_rules      = get_option( 'srkp_rbam_rules', array() );
$srkp_rbam_settings   = get_option( 'srkp_rbam_settings', array( 'protect_admin' => '0', 'block_direct_access' => '1' ) );

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only role filter navigation parameter.
$srkp_rbam_selected_role = isset( $_GET['role'] ) ? sanitize_key( wp_unslash( $_GET['role'] ) ) : 'editor';
if ( ! array_key_exists( $srkp_rbam_selected_role, $srkp_rbam_roles_list ) ) {
	$srkp_rbam_selected_role = key( $srkp_rbam_roles_list );
}

$srkp_rbam_role_hidden_parents  = isset( $srkp_rbam_rules[ $srkp_rbam_selected_role ]['hidden_parents'] ) ? (array) $srkp_rbam_rules[ $srkp_rbam_selected_role ]['hidden_parents'] : array();
$srkp_rbam_role_hidden_submenus = isset( $srkp_rbam_rules[ $srkp_rbam_selected_role ]['hidden_submenus'] ) ? (array) $srkp_rbam_rules[ $srkp_rbam_selected_role ]['hidden_submenus'] : array();
?>

<div class="wrap srkp-rbam-wrapper">
	<div class="srkp-rbam-header">
		<div class="srkp-rbam-brand">
			<span class="srkp-rbam-logo-badge">SRKP</span>
			<div class="srkp-rbam-titles">
				<h1><?php esc_html_e( 'SRKP Role Based Admin Menu', 'srkp-role-based-admin-menu' ); ?></h1>
				<p class="srkp-rbam-subtitle"><?php esc_html_e( 'Customize WordPress Admin Menu visibility for each user role easily.', 'srkp-role-based-admin-menu' ); ?></p>
			</div>
		</div>
		<div class="srkp-rbam-version-badge" style="display:flex;align-items:center;gap:10px;">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=srkp-rbam-ip-security' ) ); ?>" class="button" style="background:rgba(255,255,255,0.16);border-color:rgba(255,255,255,0.28);color:#ffffff;font-weight:600;display:inline-flex;align-items:center;gap:6px;">
				<span class="dashicons dashicons-shield-alt" style="font-size:16px;width:16px;height:16px;"></span>
				<?php esc_html_e( 'IP Security', 'srkp-role-based-admin-menu' ); ?>
			</a>
			<span>v<?php echo esc_html( SRKP_RBAM_VERSION ); ?></span>
		</div>
	</div>

	<div id="srkp-rbam-notice" class="srkp-rbam-notice" style="display: none;"></div>

	<div class="srkp-rbam-main-container">
		<!-- Sidebar / Role Picker -->
		<aside class="srkp-rbam-sidebar">
			<div class="srkp-rbam-card">
				<h3 class="srkp-rbam-card-title">
					<span class="dashicons dashicons-admin-users"></span>
					<?php esc_html_e( 'Select User Role', 'srkp-role-based-admin-menu' ); ?>
				</h3>
				<ul class="srkp-rbam-role-nav">
					<?php foreach ( $srkp_rbam_roles_list as $srkp_rbam_role_key => $srkp_rbam_role_name ) : ?>
						<?php
							$srkp_rbam_is_active  = ( $srkp_rbam_role_key === $srkp_rbam_selected_role );
							$srkp_rbam_has_custom = ! empty( $srkp_rbam_rules[ $srkp_rbam_role_key ]['hidden_parents'] ) || ! empty( $srkp_rbam_rules[ $srkp_rbam_role_key ]['hidden_submenus'] );
							$srkp_rbam_role_url   = add_query_arg( array( 'page' => 'srkp-role-based-admin-menu', 'role' => $srkp_rbam_role_key ), admin_url( 'admin.php' ) );
						?>
						<li class="<?php echo $srkp_rbam_is_active ? 'active' : ''; ?>">
							<a href="<?php echo esc_url( $srkp_rbam_role_url ); ?>">
								<span class="role-name"><?php echo esc_html( $srkp_rbam_role_name ); ?></span>
								<span class="role-slug">(<?php echo esc_html( $srkp_rbam_role_key ); ?>)</span>
								<?php if ( $srkp_rbam_has_custom ) : ?>
									<span class="srkp-badge srkp-badge-custom" title="<?php esc_attr_e( 'Custom menu rules active', 'srkp-role-based-admin-menu' ); ?>">
										<?php esc_html_e( 'Configured', 'srkp-role-based-admin-menu' ); ?>
									</span>
								<?php endif; ?>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>

			<!-- Settings Card -->
			<div class="srkp-rbam-card srkp-rbam-settings-card">
				<h3 class="srkp-rbam-card-title">
					<span class="dashicons dashicons-admin-generic"></span>
					<?php esc_html_e( 'Global Settings', 'srkp-role-based-admin-menu' ); ?>
				</h3>
				<div class="srkp-rbam-setting-field">
					<label class="srkp-switch">
						<input type="checkbox" id="srkp-protect-admin" name="protect_admin" value="1" <?php checked( isset( $srkp_rbam_settings['protect_admin'] ) && '1' === $srkp_rbam_settings['protect_admin'] ); ?>>
						<span class="srkp-slider"></span>
					</label>
					<div class="srkp-setting-label">
						<strong><?php esc_html_e( 'Protect Administrators', 'srkp-role-based-admin-menu' ); ?></strong>
						<p><?php esc_html_e( 'Prevents administrators from losing access to menus even if rules exist.', 'srkp-role-based-admin-menu' ); ?></p>
					</div>
				</div>

				<div class="srkp-rbam-setting-field">
					<label class="srkp-switch">
						<input type="checkbox" id="srkp-block-direct-access" name="block_direct_access" value="1" <?php checked( isset( $srkp_rbam_settings['block_direct_access'] ) && '1' === $srkp_rbam_settings['block_direct_access'] ); ?>>
						<span class="srkp-slider"></span>
					</label>
					<div class="srkp-setting-label">
						<strong><?php esc_html_e( 'Block Direct URL Access', 'srkp-role-based-admin-menu' ); ?></strong>
						<p><?php esc_html_e( 'Prevents users from accessing hidden menu URLs directly in browser.', 'srkp-role-based-admin-menu' ); ?></p>
					</div>
				</div>
			</div>
		</aside>

		<!-- Content / Menu List -->
		<section class="srkp-rbam-content">
			<form id="srkp-rbam-form" method="post">
				<?php wp_nonce_field( 'srkp_rbam_nonce', 'srkp_rbam_nonce' ); ?>
				<input type="hidden" id="srkp_current_role" name="role" value="<?php echo esc_attr( $srkp_rbam_selected_role ); ?>">
				
				<div class="srkp-rbam-toolbar">
					<div class="srkp-rbam-active-role-info">
						<h2>
							<?php
							/* translators: %s: User Role Name */
							printf( esc_html__( 'Menu Rules for: %s', 'srkp-role-based-admin-menu' ), '<span>' . esc_html( $srkp_rbam_roles_list[ $srkp_rbam_selected_role ] ) . '</span>' );
							?>
						</h2>
					</div>
					<div class="srkp-rbam-search-box">
						<span class="dashicons dashicons-search"></span>
						<input type="text" id="srkp-rbam-search" placeholder="<?php esc_attr_e( 'Search menu items...', 'srkp-role-based-admin-menu' ); ?>">
					</div>
				</div>

				<div class="srkp-rbam-bulk-actions">
					<button type="button" class="button button-secondary" id="srkp-show-all">
						<span class="dashicons dashicons-visibility"></span> <?php esc_html_e( 'Show All Menus', 'srkp-role-based-admin-menu' ); ?>
					</button>
					<button type="button" class="button button-secondary" id="srkp-hide-all">
						<span class="dashicons dashicons-hidden"></span> <?php esc_html_e( 'Hide All Menus', 'srkp-role-based-admin-menu' ); ?>
					</button>
					<button type="button" class="button button-link-delete" id="srkp-reset-role">
						<span class="dashicons dashicons-undo"></span> <?php esc_html_e( 'Reset to Default', 'srkp-role-based-admin-menu' ); ?>
					</button>
				</div>

				<div class="srkp-rbam-menu-list">
					<?php if ( empty( $srkp_rbam_menu_tree ) ) : ?>
						<div class="srkp-rbam-empty-state">
							<p><?php esc_html_e( 'No admin menu items found.', 'srkp-role-based-admin-menu' ); ?></p>
						</div>
					<?php else : ?>
						<?php foreach ( $srkp_rbam_menu_tree as $srkp_rbam_parent ) : ?>
							<?php
								$srkp_rbam_is_parent_hidden = in_array( $srkp_rbam_parent['slug'], $srkp_rbam_role_hidden_parents, true );
							?>
							<div class="srkp-rbam-menu-card <?php echo $srkp_rbam_is_parent_hidden ? 'is-hidden' : ''; ?>" data-menu-title="<?php echo esc_attr( strtolower( $srkp_rbam_parent['title'] ) ); ?>">
								<div class="srkp-rbam-menu-card-header <?php echo ! empty( $srkp_rbam_parent['submenus'] ) ? 'has-submenus' : ''; ?>">
									<div class="srkp-rbam-menu-info">
										<span class="srkp-rbam-menu-icon dashicons dashicons-menu"></span>
										<span class="srkp-rbam-menu-name"><?php echo esc_html( $srkp_rbam_parent['title'] ); ?></span>
										<code class="srkp-rbam-menu-slug"><?php echo esc_html( $srkp_rbam_parent['slug'] ); ?></code>

										<?php if ( ! empty( $srkp_rbam_parent['submenus'] ) ) : ?>
											<span class="srkp-submenu-trigger-badge" title="<?php esc_attr_e( 'Click to expand/collapse submenus', 'srkp-role-based-admin-menu' ); ?>">
												<span class="sub-count"><?php echo esc_html( count( $srkp_rbam_parent['submenus'] ) ); ?> <?php esc_html_e( 'Submenus', 'srkp-role-based-admin-menu' ); ?></span>
												<span class="dashicons dashicons-chevron-down srkp-accordion-icon"></span>
											</span>
										<?php endif; ?>
									</div>

									<div class="srkp-rbam-menu-controls">
										<label class="srkp-switch-toggle" title="<?php esc_attr_e( 'Toggle Visibility', 'srkp-role-based-admin-menu' ); ?>">
											<input type="checkbox" 
												class="srkp-parent-toggle" 
												name="hidden_parents[]" 
												value="<?php echo esc_attr( $srkp_rbam_parent['slug'] ); ?>" 
												<?php checked( $srkp_rbam_is_parent_hidden ); ?>
												<?php disabled( $srkp_rbam_parent['is_self'] && 'administrator' === $srkp_rbam_selected_role ); ?>
											>
											<span class="srkp-slider-round">
												<span class="srkp-slider-text srkp-text-show"><?php esc_html_e( 'ON', 'srkp-role-based-admin-menu' ); ?></span>
												<span class="srkp-slider-text srkp-text-hide"><?php esc_html_e( 'OFF', 'srkp-role-based-admin-menu' ); ?></span>
												<span class="srkp-slider-knob"></span>
											</span>
										</label>
									</div>
								</div>

								<?php if ( ! empty( $srkp_rbam_parent['submenus'] ) ) : ?>
									<div class="srkp-rbam-submenu-list">
										<?php foreach ( $srkp_rbam_parent['submenus'] as $srkp_rbam_sub ) : ?>
											<?php
												$srkp_rbam_sub_val       = $srkp_rbam_parent['slug'] . '||' . $srkp_rbam_sub['slug'];
												$srkp_rbam_is_sub_hidden = in_array( $srkp_rbam_sub_val, $srkp_rbam_role_hidden_submenus, true );
											?>
											<div class="srkp-rbam-submenu-item <?php echo $srkp_rbam_is_sub_hidden ? 'is-hidden' : ''; ?>" data-submenu-title="<?php echo esc_attr( strtolower( $srkp_rbam_sub['title'] ) ); ?>">
												<div class="srkp-rbam-sub-info">
													<span class="dashicons dashicons-format-aside"></span>
													<span class="srkp-rbam-sub-title"><?php echo esc_html( $srkp_rbam_sub['title'] ); ?></span>
													<code class="srkp-rbam-sub-slug"><?php echo esc_html( $srkp_rbam_sub['slug'] ); ?></code>
												</div>
												<div class="srkp-rbam-sub-controls">
													<label class="srkp-switch-toggle srkp-switch-sm" title="<?php esc_attr_e( 'Toggle Submenu Visibility', 'srkp-role-based-admin-menu' ); ?>">
														<input type="checkbox" 
															class="srkp-submenu-toggle" 
															name="hidden_submenus[]" 
															value="<?php echo esc_attr( $srkp_rbam_sub_val ); ?>" 
															<?php checked( $srkp_rbam_is_sub_hidden ); ?>
														>
														<span class="srkp-slider-round">
															<span class="srkp-slider-text srkp-text-show"><?php esc_html_e( 'ON', 'srkp-role-based-admin-menu' ); ?></span>
															<span class="srkp-slider-text srkp-text-hide"><?php esc_html_e( 'OFF', 'srkp-role-based-admin-menu' ); ?></span>
															<span class="srkp-slider-knob"></span>
														</span>
													</label>
												</div>
											</div>
										<?php endforeach; ?>
									</div>
								<?php endif; ?>
							</div>
						<?php endforeach; ?>
					<?php endif; ?>
				</div>

				<div class="srkp-rbam-footer-sticky">
					<button type="submit" class="button button-primary button-large" id="srkp-save-rules-btn">
						<span class="dashicons dashicons-saved"></span> <?php esc_html_e( 'Save Menu Rules', 'srkp-role-based-admin-menu' ); ?>
					</button>
					<span class="srkp-spinner spinner"></span>
				</div>
			</form>
		</section>
	</div>
</div>
