<?php

/**
 * The admin-specific functionality of the plugin.
 *
 * @link       https://github.com/keshavsharma262001-ops
 * @since      1.0.0
 *
 * @package    Srkp_Role_Based_Admin_Menu
 * @subpackage Srkp_Role_Based_Admin_Menu/admin
 */

/**
 * The admin-specific functionality of the plugin.
 *
 * @package    Srkp_Role_Based_Admin_Menu
 * @subpackage Srkp_Role_Based_Admin_Menu/admin
 * @author     SRKP Team
 */
class Srkp_Role_Based_Admin_Menu_Admin {

	/**
	 * The ID of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $version    The current version of this plugin.
	 */
	private $version;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param    string    $plugin_name       The name of the plugin.
	 * @param    string    $version           The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {
		$this->plugin_name = $plugin_name;
		$this->version     = $version;
	}

	/**
	 * Register the stylesheets for the admin area.
	 *
	 * @since    1.0.0
	 * @param    string $hook Page hook.
	 */
	public function enqueue_styles( $hook ) {
		if ( 'toplevel_page_srkp-role-based-admin-menu' !== $hook && 'settings_page_srkp-role-based-admin-menu' !== $hook ) {
			return;
		}

		wp_enqueue_style(
			$this->plugin_name,
			plugin_dir_url( __FILE__ ) . 'css/srkp-role-based-admin-menu-admin.css',
			array(),
			$this->version,
			'all'
		);
	}

	/**
	 * Register the JavaScript for the admin area.
	 *
	 * @since    1.0.0
	 * @param    string $hook Page hook.
	 */
	public function enqueue_scripts( $hook ) {
		if ( 'toplevel_page_srkp-role-based-admin-menu' !== $hook && 'settings_page_srkp-role-based-admin-menu' !== $hook ) {
			return;
		}

		wp_enqueue_script(
			$this->plugin_name,
			plugin_dir_url( __FILE__ ) . 'js/srkp-role-based-admin-menu-admin.js',
			array( 'jquery' ),
			$this->version,
			true
		);

		wp_localize_script(
			$this->plugin_name,
			'srkp_rbam_obj',
			array(
				'ajax_url' => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'srkp_rbam_nonce' ),
				'strings'  => array(
					'saving'        => __( 'Saving changes...', 'srkp-role-based-admin-menu' ),
					'saved'         => __( 'Settings saved successfully!', 'srkp-role-based-admin-menu' ),
					'error'         => __( 'An error occurred while saving.', 'srkp-role-based-admin-menu' ),
					'reset_confirm' => __( 'Are you sure you want to reset menu visibility rules for this role?', 'srkp-role-based-admin-menu' ),
					'resetting'     => __( 'Resetting...', 'srkp-role-based-admin-menu' ),
					'reset_done'    => __( 'Rules reset to default!', 'srkp-role-based-admin-menu' ),
				),
			)
		);
	}

	/**
	 * Register the administration menu page for the plugin.
	 *
	 * @since    1.0.0
	 */
	public function add_admin_menu() {
		add_menu_page(
			__( 'SRKP Role Menu Control', 'srkp-role-based-admin-menu' ),
			__( 'SRKP Role Menu', 'srkp-role-based-admin-menu' ),
			'manage_options',
			'srkp-role-based-admin-menu',
			array( $this, 'display_plugin_admin_page' ),
			'dashicons-admin-generic',
			81
		);
	}

	/**
	 * Add Settings action link in the WordPress Plugins page list.
	 *
	 * @since    1.0.0
	 * @param    array $links Existing links.
	 * @return   array Modified links.
	 */
	public function add_settings_link( $links ) {
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=srkp-role-based-admin-menu' ) ),
			esc_html__( 'Settings', 'srkp-role-based-admin-menu' )
		);
		array_unshift( $links, $settings_link );
		return $links;
	}

	/**
	 * Render the admin page for the plugin.
	 *
	 * @since    1.0.0
	 */
	public function display_plugin_admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'srkp-role-based-admin-menu' ) );
		}

		require_once plugin_dir_path( __FILE__ ) . 'partials/srkp-role-based-admin-menu-admin-display.php';
	}

	/**
	 * Get clean menu title removing HTML badges or counts.
	 *
	 * @since    1.0.0
	 * @param    string $title Raw title.
	 * @return   string Cleaned title.
	 */
	public function clean_menu_title( $title ) {
		$clean = preg_replace( '/<span.*?>.*?<\/span>/i', '', $title );
		return trim( wp_strip_all_tags( $clean ) );
	}

	/**
	 * Capture full menu structure at priority 999990 (before apply_role_menu_visibility).
	 *
	 * @since    1.0.0
	 */
	public function capture_full_menu_structure() {
		if ( ! is_admin() ) {
			return;
		}

		$current_tree = $this->build_raw_menu_tree();
		if ( ! empty( $current_tree ) ) {
			$cached = get_option( 'srkp_rbam_full_menu_cache', array() );
			if ( ! is_array( $cached ) ) {
				$cached = array();
			}

			// Index cached tree by parent slug
			$indexed = array();
			foreach ( $cached as $c_item ) {
				$indexed[ $c_item['slug'] ] = $c_item;
			}

			// Merge current pristine tree items
			foreach ( $current_tree as $item ) {
				if ( ! isset( $indexed[ $item['slug'] ] ) ) {
					$indexed[ $item['slug'] ] = $item;
				} else {
					$existing_sub_slugs = array_column( $indexed[ $item['slug'] ]['submenus'], 'slug' );
					foreach ( $item['submenus'] as $sub ) {
						if ( ! in_array( $sub['slug'], $existing_sub_slugs, true ) ) {
							$indexed[ $item['slug'] ]['submenus'][] = $sub;
						}
					}
				}
			}

			update_option( 'srkp_rbam_full_menu_cache', array_values( $indexed ), false );
		}
	}

	/**
	 * Helper to build menu tree from WordPress $menu and $submenu globals.
	 *
	 * @since    1.0.0
	 * @return   array Structured menu array.
	 */
	public function build_raw_menu_tree() {
		global $menu, $submenu;

		$tree = array();

		if ( empty( $menu ) || ! is_array( $menu ) ) {
			return $tree;
		}

		foreach ( $menu as $item ) {
			if ( empty( $item[0] ) && empty( $item[2] ) ) {
				continue;
			}

			// Skip separators
			if ( isset( $item[4] ) && strpos( $item[4], 'wp-menu-separator' ) !== false ) {
				continue;
			}

			$parent_title = $this->clean_menu_title( $item[0] );
			$parent_slug  = $item[2];

			if ( empty( $parent_title ) ) {
				continue;
			}

			$is_self = ( 'srkp-role-based-admin-menu' === $parent_slug );

			$sub_items = array();
			if ( isset( $submenu[ $parent_slug ] ) && is_array( $submenu[ $parent_slug ] ) ) {
				foreach ( $submenu[ $parent_slug ] as $sub ) {
					if ( empty( $sub[0] ) || empty( $sub[2] ) ) {
						continue;
					}
					$sub_title = $this->clean_menu_title( $sub[0] );
					$sub_slug  = $sub[2];

					if ( empty( $sub_title ) ) {
						continue;
					}

					$sub_items[] = array(
						'title' => $sub_title,
						'slug'  => $sub_slug,
					);
				}
			}

			$tree[] = array(
				'title'    => $parent_title,
				'slug'     => $parent_slug,
				'icon'     => isset( $item[6] ) ? $item[6] : '',
				'is_self'  => $is_self,
				'submenus' => $sub_items,
			);
		}

		return $tree;
	}

	/**
	 * Get the captured WP admin menu tree structure.
	 *
	 * @since    1.0.0
	 * @return   array Organized menu array.
	 */
	public function get_captured_menu_tree() {
		$cached = get_option( 'srkp_rbam_full_menu_cache', array() );
		$live   = $this->build_raw_menu_tree();

		if ( empty( $cached ) || ! is_array( $cached ) ) {
			return $live;
		}

		$indexed = array();
		foreach ( $cached as $c_item ) {
			$indexed[ $c_item['slug'] ] = $c_item;
		}

		foreach ( $live as $item ) {
			if ( ! isset( $indexed[ $item['slug'] ] ) ) {
				$indexed[ $item['slug'] ] = $item;
			} else {
				$existing_sub_slugs = array_column( $indexed[ $item['slug'] ]['submenus'], 'slug' );
				foreach ( $item['submenus'] as $sub ) {
					if ( ! in_array( $sub['slug'], $existing_sub_slugs, true ) ) {
						$indexed[ $item['slug'] ]['submenus'][] = $sub;
					}
				}
			}
		}

		return array_values( $indexed );
	}

	/**
	 * AJAX Handler to save role menu rules.
	 *
	 * @since    1.0.0
	 */
	public function ajax_save_rules() {
		check_ajax_referer( 'srkp_rbam_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'srkp-role-based-admin-menu' ) ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified via check_ajax_referer above.
		$role = isset( $_POST['role'] ) ? sanitize_key( wp_unslash( $_POST['role'] ) ) : '';
		if ( empty( $role ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid role provided.', 'srkp-role-based-admin-menu' ) ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Verified via check_ajax_referer.
		$hidden_parents  = isset( $_POST['hidden_parents'] ) && is_array( $_POST['hidden_parents'] ) ? map_deep( wp_unslash( $_POST['hidden_parents'] ), 'sanitize_text_field' ) : array();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Verified via check_ajax_referer.
		$hidden_submenus = isset( $_POST['hidden_submenus'] ) && is_array( $_POST['hidden_submenus'] ) ? map_deep( wp_unslash( $_POST['hidden_submenus'] ), 'sanitize_text_field' ) : array();

		$rules = get_option( 'srkp_rbam_rules', array() );
		if ( ! is_array( $rules ) ) {
			$rules = array();
		}

		$rules[ $role ] = array(
			'hidden_parents'  => array_unique( $hidden_parents ),
			'hidden_submenus' => array_unique( $hidden_submenus ),
		);

		update_option( 'srkp_rbam_rules', $rules );

		// Update plugin global settings if passed
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified via check_ajax_referer.
		if ( isset( $_POST['protect_admin'] ) || isset( $_POST['block_direct_access'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Verified via check_ajax_referer.
			$protect_admin       = isset( $_POST['protect_admin'] ) ? sanitize_text_field( wp_unslash( $_POST['protect_admin'] ) ) : '0';
			// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Verified via check_ajax_referer.
			$block_direct_access = isset( $_POST['block_direct_access'] ) ? sanitize_text_field( wp_unslash( $_POST['block_direct_access'] ) ) : '0';
			$settings            = array(
				'protect_admin'       => '1' === $protect_admin ? '1' : '0',
				'block_direct_access' => '1' === $block_direct_access ? '1' : '0',
			);
			update_option( 'srkp_rbam_settings', $settings );
		}

		wp_send_json_success( array(
			'message' => __( 'Visibility rules updated successfully!', 'srkp-role-based-admin-menu' ),
		) );
	}

	/**
	 * AJAX Handler to reset role menu rules.
	 *
	 * @since    1.0.0
	 */
	public function ajax_reset_rules() {
		check_ajax_referer( 'srkp_rbam_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'srkp-role-based-admin-menu' ) ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified via check_ajax_referer above.
		$role = isset( $_POST['role'] ) ? sanitize_key( wp_unslash( $_POST['role'] ) ) : '';
		if ( empty( $role ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid role provided.', 'srkp-role-based-admin-menu' ) ) );
		}

		$rules = get_option( 'srkp_rbam_rules', array() );
		if ( is_array( $rules ) && isset( $rules[ $role ] ) ) {
			unset( $rules[ $role ] );
			update_option( 'srkp_rbam_rules', $rules );
		}

		wp_send_json_success( array(
			'message' => __( 'Rules reset successfully for this role.', 'srkp-role-based-admin-menu' ),
		) );
	}

	/**
	 * Apply role-based menu hiding logic on admin_menu hook at priority 999999.
	 *
	 * @since    1.0.0
	 */
	public function apply_role_menu_visibility() {
		if ( ! is_admin() || wp_doing_ajax() ) {
			return;
		}

		$current_user = wp_get_current_user();
		if ( ! $current_user || ! $current_user->exists() ) {
			return;
		}

		$user_roles = (array) $current_user->roles;
		$settings   = get_option( 'srkp_rbam_settings', array( 'protect_admin' => '0' ) );
		$rules      = get_option( 'srkp_rbam_rules', array() );

		if ( empty( $rules ) || ! is_array( $rules ) ) {
			return;
		}

		// Protect Administrators if setting enabled AND no specific administrator rules exist
		if ( in_array( 'administrator', $user_roles, true ) && isset( $settings['protect_admin'] ) && '1' === $settings['protect_admin'] && empty( $rules['administrator'] ) ) {
			return;
		}

		// Apply visibility rules for current user's roles
		$all_hidden_parents  = array();
		$all_hidden_submenus = array();

		foreach ( $user_roles as $role ) {
			if ( isset( $rules[ $role ] ) && is_array( $rules[ $role ] ) ) {
				if ( ! empty( $rules[ $role ]['hidden_parents'] ) && is_array( $rules[ $role ]['hidden_parents'] ) ) {
					$all_hidden_parents = array_merge( $all_hidden_parents, $rules[ $role ]['hidden_parents'] );
				}
				if ( ! empty( $rules[ $role ]['hidden_submenus'] ) && is_array( $rules[ $role ]['hidden_submenus'] ) ) {
					$all_hidden_submenus = array_merge( $all_hidden_submenus, $rules[ $role ]['hidden_submenus'] );
				}
			}
		}

		// Remove Parent Menus
		global $menu;
		foreach ( array_unique( $all_hidden_parents ) as $parent_slug ) {
			// Safety Guard: Never hide SRKP Role Menu or IP Security pages from Administrator so they can never lock out
			if ( in_array( $parent_slug, array( 'srkp-role-based-admin-menu', 'srkp-rbam-ip-security' ), true ) && in_array( 'administrator', $user_roles, true ) ) {
				continue;
			}

			// Standard remove_menu_page call
			remove_menu_page( $parent_slug );

			// Additional variations to account for HTML entities encoding/decoding (&amp; vs &)
			$decoded_parent    = html_entity_decode( $parent_slug, ENT_QUOTES, 'UTF-8' );
			$encoded_parent    = htmlspecialchars( $decoded_parent, ENT_QUOTES, 'UTF-8' );
			$wp_decoded_parent = wp_specialchars_decode( $parent_slug );

			remove_menu_page( $decoded_parent );
			remove_menu_page( $encoded_parent );
			remove_menu_page( $wp_decoded_parent );

			// Direct global $menu cleanup as fallback
			if ( is_array( $menu ) ) {
				foreach ( $menu as $idx => $menu_item ) {
					if ( isset( $menu_item[2] ) ) {
						$curr_p_slug = $menu_item[2];
						if (
							$curr_p_slug === $parent_slug ||
							$curr_p_slug === $decoded_parent ||
							$curr_p_slug === $encoded_parent ||
							wp_specialchars_decode( $curr_p_slug ) === $wp_decoded_parent ||
							html_entity_decode( $curr_p_slug, ENT_QUOTES, 'UTF-8' ) === $decoded_parent
						) {
							unset( $menu[ $idx ] );
						}
					}
				}
			}
		}

		// Remove Submenus
		global $submenu;
		foreach ( array_unique( $all_hidden_submenus ) as $sub_item ) {
			$parts = explode( '||', $sub_item );
			if ( count( $parts ) === 2 ) {
				$parent_slug = $parts[0];
				$sub_slug    = $parts[1];

				if ( in_array( $sub_slug, array( 'srkp-role-based-admin-menu', 'srkp-rbam-ip-security' ), true ) && in_array( 'administrator', $user_roles, true ) ) {
					continue;
				}

				// Standard remove_submenu_page call
				remove_submenu_page( $parent_slug, $sub_slug );

				// Additional variations to account for HTML entities encoding/decoding (&amp; vs &)
				$decoded_sub_slug = html_entity_decode( $sub_slug, ENT_QUOTES, 'UTF-8' );
				$encoded_sub_slug = htmlspecialchars( $decoded_sub_slug, ENT_QUOTES, 'UTF-8' );
				$wp_decoded_sub   = wp_specialchars_decode( $sub_slug );

				remove_submenu_page( $parent_slug, $decoded_sub_slug );
				remove_submenu_page( $parent_slug, $encoded_sub_slug );
				remove_submenu_page( $parent_slug, $wp_decoded_sub );

				// Direct global $submenu cleanup as fallback
				$parent_slugs_to_check = array_unique( array(
					$parent_slug,
					html_entity_decode( $parent_slug, ENT_QUOTES, 'UTF-8' ),
					wp_specialchars_decode( $parent_slug ),
				) );

				foreach ( $parent_slugs_to_check as $p_slug ) {
					if ( isset( $submenu[ $p_slug ] ) && is_array( $submenu[ $p_slug ] ) ) {
						foreach ( $submenu[ $p_slug ] as $idx => $sub_arr ) {
							if ( isset( $sub_arr[2] ) ) {
								$curr_sub_slug = $sub_arr[2];
								if (
									$curr_sub_slug === $sub_slug ||
									$curr_sub_slug === $decoded_sub_slug ||
									$curr_sub_slug === $encoded_sub_slug ||
									wp_specialchars_decode( $curr_sub_slug ) === $wp_decoded_sub ||
									html_entity_decode( $curr_sub_slug, ENT_QUOTES, 'UTF-8' ) === $decoded_sub_slug
								) {
									unset( $submenu[ $p_slug ][ $idx ] );
								}
							}
						}
					}
				}
			}
		}
	}

	/**
	 * Helper function to test if a given slug matches the current HTTP request.
	 *
	 * @since    1.0.0
	 * @param    string $slug Menu or submenu slug.
	 * @return   bool True if current request matches the slug.
	 */
	public function is_slug_matching_current_request( $slug ) {
		if ( empty( $slug ) ) {
			return false;
		}

		// Decode any HTML entities like &amp;
		$slug = wp_specialchars_decode( html_entity_decode( $slug, ENT_QUOTES, 'UTF-8' ) );

		global $pagenow;
		$current_page = ! empty( $pagenow ) ? $pagenow : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only inspection of current admin page request.
		$get_page     = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';

		// Direct string match with $_GET['page']
		if ( ! empty( $get_page ) && ( $slug === $get_page || $slug === 'admin.php?page=' . $get_page ) ) {
			return true;
		}

		// Direct string match with $pagenow if slug has no query params
		if ( strpos( $slug, '?' ) === false ) {
			if ( $slug === $current_page ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only inspection of post_type / taxonomy query params.
				$get_post_type = isset( $_GET['post_type'] ) ? sanitize_text_field( wp_unslash( $_GET['post_type'] ) ) : '';
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only inspection of post_type / taxonomy query params.
				$get_taxonomy  = isset( $_GET['taxonomy'] ) ? sanitize_text_field( wp_unslash( $_GET['taxonomy'] ) ) : '';

				if ( 'edit.php' === $slug && ! empty( $get_post_type ) && 'post' !== $get_post_type ) {
					return false;
				}
				if ( 'post-new.php' === $slug && ! empty( $get_post_type ) && 'post' !== $get_post_type ) {
					return false;
				}
				if ( 'edit-tags.php' === $slug && ! empty( $get_taxonomy ) && 'category' !== $get_taxonomy && 'post_tag' !== $get_taxonomy ) {
					return false;
				}
				return true;
			}
			return false;
		}

		// Slug has query params, e.g. edit.php?post_type=page or edit-tags.php?taxonomy=category
		$parsed_slug = wp_parse_url( $slug );
		$slug_path   = isset( $parsed_slug['path'] ) ? $parsed_slug['path'] : '';
		$slug_query  = isset( $parsed_slug['query'] ) ? $parsed_slug['query'] : '';

		if ( ! empty( $slug_path ) && $slug_path !== $current_page && 'admin.php' !== $slug_path ) {
			return false;
		}

		if ( ! empty( $slug_query ) ) {
			parse_str( $slug_query, $slug_params );
			foreach ( $slug_params as $param_key => $param_val ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only inspection of URL query params.
				$get_param = isset( $_GET[ $param_key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $param_key ] ) ) : null;
				if ( null === $get_param || (string) $get_param !== (string) $param_val ) {
					return false;
				}
			}
			return true;
		}

		return false;
	}

	/**
	 * Block direct URL access if configured and item is hidden for current user role.
	 *
	 * @since    1.0.0
	 */
	public function block_direct_menu_access() {
		if ( ! is_admin() || wp_doing_ajax() ) {
			return;
		}

		$settings = get_option( 'srkp_rbam_settings', array( 'block_direct_access' => '1', 'protect_admin' => '0' ) );
		if ( ! isset( $settings['block_direct_access'] ) || '1' !== $settings['block_direct_access'] ) {
			return;
		}

		$current_user = wp_get_current_user();
		if ( ! $current_user || ! $current_user->exists() ) {
			return;
		}

		$user_roles = (array) $current_user->roles;
		$rules      = get_option( 'srkp_rbam_rules', array() );

		// Protect Administrators if setting enabled AND no specific administrator rules exist
		if ( in_array( 'administrator', $user_roles, true ) && isset( $settings['protect_admin'] ) && '1' === $settings['protect_admin'] && empty( $rules['administrator'] ) ) {
			return;
		}

		if ( empty( $rules ) || ! is_array( $rules ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only inspection of current page for access guard.
		$current_page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
		global $pagenow;

		if ( empty( $current_page ) && ! empty( $pagenow ) ) {
			$current_page = $pagenow;
		}

		if ( empty( $current_page ) ) {
			return;
		}

		// Always protect SRKP plugin pages, index/profile/login from lockouts
		if ( in_array( $current_page, array( 'srkp-role-based-admin-menu', 'srkp-rbam-ip-security', 'index.php', 'profile.php', 'wp-login.php' ), true ) ) {
			return;
		}

		foreach ( $user_roles as $role ) {
			if ( isset( $rules[ $role ] ) && is_array( $rules[ $role ] ) ) {
				$hidden_parents  = isset( $rules[ $role ]['hidden_parents'] ) ? (array) $rules[ $role ]['hidden_parents'] : array();
				$hidden_submenus = isset( $rules[ $role ]['hidden_submenus'] ) ? (array) $rules[ $role ]['hidden_submenus'] : array();

				// Check parent hidden matches
				foreach ( $hidden_parents as $parent_slug ) {
					if ( in_array( $parent_slug, array( 'srkp-role-based-admin-menu', 'srkp-rbam-ip-security' ), true ) && in_array( 'administrator', $user_roles, true ) ) {
						continue;
					}
					if ( $this->is_slug_matching_current_request( $parent_slug ) ) {
						$this->trigger_access_denied_screen();
					}
				}

				// Check submenu hidden matches
				foreach ( $hidden_submenus as $sub_item ) {
					$parts = explode( '||', $sub_item );
					if ( count( $parts ) === 2 ) {
						$sub_slug = $parts[1];

						if ( in_array( $sub_slug, array( 'srkp-role-based-admin-menu', 'srkp-rbam-ip-security' ), true ) && in_array( 'administrator', $user_roles, true ) ) {
							continue;
						}

						if ( $this->is_slug_matching_current_request( $sub_slug ) ) {
							$this->trigger_access_denied_screen();
						}
					}
				}
			}
		}
	}

	/**
	 * Render standard Access Denied screen when direct access is blocked.
	 *
	 * @since    1.0.0
	 */
	private function trigger_access_denied_screen() {
		wp_die(
			'<h1>' . esc_html__( 'Access Denied', 'srkp-role-based-admin-menu' ) . '</h1>' .
			'<p>' . esc_html__( 'You do not have permission to access this admin area. Please contact your site administrator.', 'srkp-role-based-admin-menu' ) . '</p>',
			esc_html__( 'Access Denied', 'srkp-role-based-admin-menu' ),
			array( 'response' => 403, 'back_link' => true )
		);
	}

}
