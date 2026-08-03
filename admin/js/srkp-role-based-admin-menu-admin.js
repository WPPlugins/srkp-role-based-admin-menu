(function( $ ) {
	'use strict';

	$(document).ready(function() {

		// Show Notice helper
		function showNotice( message, type ) {
			var $notice = $( '#srkp-rbam-notice' );
			$notice.removeClass( 'success error' ).addClass( type ).html( message ).fadeIn();
			setTimeout(function() {
				$notice.fadeOut();
			}, 4000);
		}

		// Accordion Click Handler for Submenus Dropdown
		$( document ).on( 'click', '.srkp-rbam-menu-card-header.has-submenus', function( e ) {
			// Don't toggle accordion if user clicked directly on the switch control
			if ( $( e.target ).closest( '.srkp-switch-toggle' ).length > 0 ) {
				return;
			}

			var $card = $( this ).closest( '.srkp-rbam-menu-card' );
			var $subList = $card.find( '.srkp-rbam-submenu-list' );

			$card.toggleClass( 'is-expanded user-expanded' );
			$subList.stop( true, true ).slideToggle( 250 );
		});

		// Parent Menu Toggle visually update card & cascade to submenus
		$( document ).on( 'change', '.srkp-parent-toggle', function() {
			var $card = $( this ).closest( '.srkp-rbam-menu-card' );
			if ( $( this ).is( ':checked' ) ) {
				$card.addClass( 'is-hidden' );
				// Automatic Cascading: If main menu is turned OFF (hidden), automatically turn OFF all submenus as well!
				$card.find( '.srkp-submenu-toggle' ).prop( 'checked', true ).trigger( 'change' );
			} else {
				$card.removeClass( 'is-hidden' );
			}
		});

		// Submenu Toggle visually update item
		$( document ).on( 'change', '.srkp-submenu-toggle', function() {
			var $item = $( this ).closest( '.srkp-rbam-submenu-item' );
			if ( $( this ).is( ':checked' ) ) {
				$item.addClass( 'is-hidden' );
			} else {
				$item.removeClass( 'is-hidden' );
			}
		});

		// Search Filter
		$( '#srkp-rbam-search' ).on( 'keyup input', function() {
			var term = $( this ).val().toLowerCase().trim();
			
			$( '.srkp-rbam-menu-card' ).each(function() {
				var $card       = $( this );
				var parentTitle = $card.data( 'menu-title' ) || '';
				var hasMatch    = parentTitle.indexOf( term ) !== -1;
				var subMatch    = false;

				$card.find( '.srkp-rbam-submenu-item' ).each(function() {
					var subTitle = $( this ).data( 'submenu-title' ) || '';
					if ( subTitle.indexOf( term ) !== -1 ) {
						hasMatch = true;
						subMatch = true;
						$( this ).show();
					} else {
						if ( term !== '' && parentTitle.indexOf( term ) === -1 ) {
							$( this ).hide();
						} else {
							$( this ).show();
						}
					}
				});

				if ( hasMatch || term === '' ) {
					$card.show();
					if ( term !== '' && subMatch ) {
						$card.addClass( 'is-expanded' );
						$card.find( '.srkp-rbam-submenu-list' ).show();
					} else if ( term === '' ) {
						// Reset to collapsed unless manually toggled
						if ( ! $card.hasClass( 'user-expanded' ) ) {
							$card.removeClass( 'is-expanded' );
							$card.find( '.srkp-rbam-submenu-list' ).hide();
						}
					}
				} else {
					$card.hide();
				}
			});
		});

		// Bulk Show All
		$( '#srkp-show-all' ).on( 'click', function( e ) {
			e.preventDefault();
			$( '.srkp-parent-toggle, .srkp-submenu-toggle' ).prop( 'checked', false ).trigger( 'change' );
		});

		// Bulk Hide All
		$( '#srkp-hide-all' ).on( 'click', function( e ) {
			e.preventDefault();
			$( '.srkp-parent-toggle:not(:disabled), .srkp-submenu-toggle:not(:disabled)' ).prop( 'checked', true ).trigger( 'change' );
		});

		// Save Rules via AJAX
		$( '#srkp-rbam-form' ).on( 'submit', function( e ) {
			e.preventDefault();

			var $btn     = $( '#srkp-save-rules-btn' );
			var $spinner = $( '.srkp-spinner' );

			$btn.prop( 'disabled', true );
			$spinner.addClass( 'is-active' );

			var formData = $( this ).serializeArray();
			formData.push( { name: 'action', value: 'srkp_rbam_save_rules' } );
			formData.push( { name: 'nonce', value: srkp_rbam_obj.nonce } );
			
			// Append settings checkboxes
			formData.push( { name: 'protect_admin', value: $( '#srkp-protect-admin' ).is( ':checked' ) ? '1' : '0' } );
			formData.push( { name: 'block_direct_access', value: $( '#srkp-block-direct-access' ).is( ':checked' ) ? '1' : '0' } );

			$.ajax({
				url: srkp_rbam_obj.ajax_url,
				type: 'POST',
				data: formData,
				dataType: 'json',
				success: function( response ) {
					$btn.prop( 'disabled', false );
					$spinner.removeClass( 'is-active' );

					if ( response.success ) {
						showNotice( response.data.message || srkp_rbam_obj.strings.saved, 'success' );
					} else {
						showNotice( response.data.message || srkp_rbam_obj.strings.error, 'error' );
					}
				},
				error: function() {
					$btn.prop( 'disabled', false );
					$spinner.removeClass( 'is-active' );
					showNotice( srkp_rbam_obj.strings.error, 'error' );
				}
			});
		});

		// Reset Rules via AJAX
		$( '#srkp-reset-role' ).on( 'click', function( e ) {
			e.preventDefault();

			if ( ! confirm( srkp_rbam_obj.strings.reset_confirm ) ) {
				return;
			}

			var role = $( '#srkp_current_role' ).val();
			var $spinner = $( '.srkp-spinner' );
			$spinner.addClass( 'is-active' );

			$.ajax({
				url: srkp_rbam_obj.ajax_url,
				type: 'POST',
				data: {
					action: 'srkp_rbam_reset_rules',
					role: role,
					nonce: srkp_rbam_obj.nonce
				},
				dataType: 'json',
				success: function( response ) {
					$spinner.removeClass( 'is-active' );
					if ( response.success ) {
						showNotice( response.data.message || srkp_rbam_obj.strings.reset_done, 'success' );
						setTimeout(function() {
							location.reload();
						}, 800);
					} else {
						showNotice( response.data.message || srkp_rbam_obj.strings.error, 'error' );
					}
				},
				error: function() {
					$spinner.removeClass( 'is-active' );
					showNotice( srkp_rbam_obj.strings.error, 'error' );
				}
			});
		});

	});

})( jQuery );
