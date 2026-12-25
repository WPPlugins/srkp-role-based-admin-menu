(function( $ ) {
	'use strict';

	var state = {
		activeTab: 'overview',
		selectedCountries: [],
		loadedCities: [],
		countryPage: 1,
		cityPage: 1,
		ipBlockPage: 1,
		wlPage: 1,
		rangePage: 1,
		logsPage: 1,
		rulesCache: {},
		geoCache: {},
		loadedTabs: {}
	};

	function escHtml( value ) {
		return $( '<div>' ).text( value == null ? '' : String( value ) ).html();
	}

	function showToast( message, type ) {
		var $t = $( '#srkp-ipsec-toast' );
		$t.removeClass( 'is-success is-error is-warning' )
			.addClass( 'is-' + ( type || 'success' ) )
			.text( message )
			.stop( true, true )
			.fadeIn( 180 );

		clearTimeout( showToast._timer );
		showToast._timer = setTimeout( function() {
			$t.fadeOut( 250 );
		}, 4500 );
	}

	function ajaxPost( action, data, onSuccess, onError ) {
		var payload = $.extend( {}, data || {}, {
			action: action,
			nonce: srkpIpSec.nonce
		} );

		$.ajax( {
			url: srkpIpSec.ajax_url,
			type: 'POST',
			data: payload,
			dataType: 'json',
			success: function( res ) {
				if ( res && res.success ) {
					if ( res.data && res.data.stats ) {
						updateStats( res.data.stats );
					}
					if ( typeof onSuccess === 'function' ) {
						onSuccess( res.data );
					}
				} else {
					var errData = ( res && res.data ) ? res.data : { message: srkpIpSec.strings.error };
					if ( typeof onError === 'function' ) {
						onError( errData );
					} else {
						showToast( errData.message || srkpIpSec.strings.error, 'error' );
					}
				}
			},
			error: function( xhr ) {
				var msg = srkpIpSec.strings.error;
				if ( xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message ) {
					msg = xhr.responseJSON.data.message;
				}
				if ( typeof onError === 'function' ) {
					onError( { message: msg } );
				} else {
					showToast( msg, 'error' );
				}
			}
		} );
	}

	function updateStats( stats ) {
		if ( ! stats ) {
			return;
		}
		$.each( stats, function( key, val ) {
			$( '[data-stat="' + key + '"]' ).text( Number( val || 0 ).toLocaleString() );
		} );
	}

	function renderPagination( $container, total, page, totalPages, onPage ) {
		if ( ! totalPages || totalPages <= 1 ) {
			$container.html( total > 0 ? '<span>' + escHtml( total ) + ' total</span>' : '' );
			return;
		}

		var html = '<span>Page ' + escHtml( page ) + ' of ' + escHtml( totalPages ) + ' (' + escHtml( total ) + ' total)</span>';
		html += '<div class="srkp-page-btns">';
		html += '<button type="button" class="button button-small srkp-pg-btn" data-page="' + ( page - 1 ) + '"' + ( page <= 1 ? ' disabled' : '' ) + '>&laquo; Prev</button>';
		html += '<button type="button" class="button button-small srkp-pg-btn" data-page="' + ( page + 1 ) + '"' + ( page >= totalPages ? ' disabled' : '' ) + '>Next &raquo;</button>';
		html += '</div>';

		$container.html( html );
		$container.find( '.srkp-pg-btn' ).on( 'click', function() {
			var p = parseInt( $( this ).data( 'page' ), 10 );
			if ( p >= 1 && p <= totalPages ) {
				onPage( p );
			}
		} );
	}

	/* ------------------------------------------------------------
	 * Tab Switching
	 * ------------------------------------------------------------ */
	function switchTab( slug ) {
		state.activeTab = slug;
		$( '.srkp-ipsec-tab-btn' ).removeClass( 'is-active' );
		$( '.srkp-ipsec-tab-btn[data-tab="' + slug + '"]' ).addClass( 'is-active' );
		$( '.srkp-ipsec-panel' ).removeClass( 'is-active' );
		$( '#srkp-tab-' + slug ).addClass( 'is-active' );

		if ( window.history && window.history.replaceState ) {
			var url = new URL( window.location.href );
			url.searchParams.set( 'tab', slug );
			window.history.replaceState( {}, '', url.toString() );
		}

		loadTabData( slug );
	}

	function loadTabData( slug ) {
		if ( slug === 'countries' ) {
			loadCountryRules();
		} else if ( slug === 'cities' ) {
			loadCityRules();
		} else if ( slug === 'ip-blocking' ) {
			loadIpBlockRules();
		} else if ( slug === 'whitelist' ) {
			loadWhitelistRules();
			loadGeoExceptions();
		} else if ( slug === 'ranges' ) {
			loadRangeRules();
		} else if ( slug === 'logs' ) {
			loadLogs();
		} else if ( slug === 'overview' ) {
			refreshOverview();
		}
	}

	function refreshOverview() {
		ajaxPost( 'srkp_rbam_ip_get_overview', {}, function( data ) {
			updateGeoStatusUI( data.geo_status );
			var $tbody = $( '#srkp-overview-recent-logs' );
			if ( ! data.recent_logs || ! data.recent_logs.length ) {
				$tbody.html( '<tr><td colspan="6" class="srkp-table-empty">' + escHtml( srkpIpSec.strings.no_results ) + '</td></tr>' );
				return;
			}
			var rows = '';
			$.each( data.recent_logs, function( i, log ) {
				var badge = log.action_taken === 'blocked' ? 'srkp-badge-danger' : 'srkp-badge-success';
				var loc = $.grep( [ log.city_name, log.country_name ], Boolean ).join( ', ' );
				rows += '<tr>' +
					'<td><span class="srkp-nowrap">' + escHtml( log.created_local || log.created_at ) + '</span></td>' +
					'<td><span class="srkp-badge ' + badge + '">' + escHtml( log.action_taken === 'blocked' ? 'Blocked' : 'Allowed' ) + '</span></td>' +
					'<td><code class="srkp-ip-chip">' + escHtml( log.ip_address ) + '</code></td>' +
					'<td>' + escHtml( ( log.flag ? log.flag + ' ' : '' ) + ( loc || '—' ) ) + '</td>' +
					'<td>' + escHtml( log.applied_rule ) + '</td>' +
					'<td class="srkp-truncate-cell" title="' + escHtml( log.request_url ) + '">' + escHtml( log.request_url ) + '</td>' +
					'</tr>';
			} );
			$tbody.html( rows );
		} );
	}

	/* ------------------------------------------------------------
	 * Country Searchable Multi-Select
	 * ------------------------------------------------------------ */
	function renderCountryDropdown( filter ) {
		var q = ( filter || '' ).toLowerCase().trim();
		var $dd = $( '#srkp-country-dropdown' );
		var html = '';
		var shown = 0;

		$.each( srkpIpSec.countries || [], function( i, c ) {
			if ( q && c.name.toLowerCase().indexOf( q ) === -1 && c.code.toLowerCase().indexOf( q ) === -1 ) {
				return;
			}
			var selected = state.selectedCountries.indexOf( c.code ) !== -1;
			html += '<div class="srkp-picker-option' + ( selected ? ' is-selected' : '' ) + '" data-code="' + escHtml( c.code ) + '">' +
				'<span>' + escHtml( c.flag + ' ' + c.name ) + ' <small>(' + escHtml( c.code ) + ')</small></span>' +
				'<span>' + ( selected ? '&#10003;' : '' ) + '</span>' +
				'</div>';
			shown++;
		} );

		if ( ! shown ) {
			html = '<div class="srkp-table-empty">' + escHtml( srkpIpSec.strings.no_results ) + '</div>';
		}

		$dd.html( html );
	}

	function renderSelectedCountryTags() {
		var $tags = $( '#srkp-selected-country-tags' );
		if ( ! state.selectedCountries.length ) {
			$tags.html( '<span class="srkp-picker-placeholder">Search &amp; select one or more countries...</span>' );
			return;
		}
		var html = '';
		$.each( state.selectedCountries, function( i, code ) {
			var found = ( srkpIpSec.countries || [] ).find( function( c ) { return c.code === code; } );
			var label = found ? ( found.flag + ' ' + found.name ) : code;
			html += '<span class="srkp-picker-tag">' + escHtml( label ) +
				' <button type="button" data-remove-code="' + escHtml( code ) + '" aria-label="Remove">&times;</button></span>';
		} );
		$tags.html( html );
	}

	/* ------------------------------------------------------------
	 * Loaders for Rules Tables
	 * ------------------------------------------------------------ */
	function formatDurationCell( row ) {
		if ( String( row.is_permanent ) === '1' || ! row.expires_at ) {
			return '<span class="srkp-badge srkp-badge-info">Permanent</span>';
		}
		if ( row.is_expired ) {
			return '<span class="srkp-badge srkp-badge-muted">Expired</span><br><small>' + escHtml( row.expires_local ) + '</small>';
		}
		return '<span class="srkp-badge srkp-badge-warning">Temporary</span><br><small>' + escHtml( row.expires_local ) + '</small>';
	}

	function statusBadge( status ) {
		return status === 'active'
			? '<span class="srkp-badge srkp-badge-success">Active</span>'
			: '<span class="srkp-badge srkp-badge-muted">Inactive</span>';
	}

	function loadCountryRules( page ) {
		if ( page ) { state.countryPage = page; }
		ajaxPost( 'srkp_rbam_ip_get_geo_rules', {
			geo_type: 'country',
			rule_action: $( '#srkp-country-filter-action' ).val(),
			search: $( '#srkp-country-filter-search' ).val(),
			page: state.countryPage,
			per_page: 25
		}, function( data ) {
			var $tbody = $( '#srkp-country-rules-body' );
			if ( ! data.items.length ) {
				$tbody.html( '<tr><td colspan="7" class="srkp-table-empty">' + escHtml( srkpIpSec.strings.no_results ) + '</td></tr>' );
			} else {
				var html = '';
				$.each( data.items, function( i, r ) {
					state.geoCache[ r.id ] = r;
					var actionBadge = r.rule_action === 'block'
						? '<span class="srkp-badge srkp-badge-danger">Blocked</span>'
						: '<span class="srkp-badge srkp-badge-success">Allowed</span>';
					var nextStatus = r.status === 'active' ? 'inactive' : 'active';
					html += '<tr>' +
						'<td><strong>' + escHtml( ( r.flag ? r.flag + ' ' : '' ) + r.country_name ) + '</strong></td>' +
						'<td><code>' + escHtml( r.country_code ) + '</code></td>' +
						'<td>' + actionBadge + '</td>' +
						'<td>' + statusBadge( r.status ) + '</td>' +
						'<td>' + escHtml( r.reason || '—' ) + '</td>' +
						'<td><span class="srkp-nowrap">' + escHtml( r.created_local ) + '</span></td>' +
						'<td class="srkp-text-right"><div class="srkp-action-btns">' +
							'<button type="button" class="button button-small srkp-edit-geo" data-id="' + r.id + '">Edit</button>' +
							'<button type="button" class="button button-small srkp-toggle-geo" data-id="' + r.id + '" data-status="' + nextStatus + '">' + ( r.status === 'active' ? 'Disable' : 'Enable' ) + '</button>' +
							'<button type="button" class="button button-small srkp-btn-danger-outline srkp-del-geo" data-id="' + r.id + '">Delete</button>' +
						'</div></td></tr>';
				} );
				$tbody.html( html );
			}
			renderPagination( $( '#srkp-country-pagination' ), data.total, data.page, data.total_pages, loadCountryRules );
		} );
	}

	function loadCityRules( page ) {
		if ( page ) { state.cityPage = page; }
		ajaxPost( 'srkp_rbam_ip_get_geo_rules', {
			geo_type: 'city',
			rule_action: $( '#srkp-city-filter-action' ).val(),
			search: $( '#srkp-city-filter-search' ).val(),
			page: state.cityPage,
			per_page: 25
		}, function( data ) {
			var $tbody = $( '#srkp-city-rules-body' );
			if ( ! data.items.length ) {
				$tbody.html( '<tr><td colspan="7" class="srkp-table-empty">' + escHtml( srkpIpSec.strings.no_results ) + '</td></tr>' );
			} else {
				var html = '';
				$.each( data.items, function( i, r ) {
					state.geoCache[ r.id ] = r;
					var actionBadge = r.rule_action === 'block'
						? '<span class="srkp-badge srkp-badge-danger">Blocked</span>'
						: '<span class="srkp-badge srkp-badge-success">Allowed</span>';
					var nextStatus = r.status === 'active' ? 'inactive' : 'active';
					html += '<tr>' +
						'<td>' + escHtml( ( r.flag ? r.flag + ' ' : '' ) + r.country_name ) + ' <small>(' + escHtml( r.country_code ) + ')</small></td>' +
						'<td>' + escHtml( r.state_name || '—' ) + '</td>' +
						'<td><strong>' + escHtml( r.city_name ) + '</strong></td>' +
						'<td>' + actionBadge + '</td>' +
						'<td>' + statusBadge( r.status ) + '</td>' +
						'<td><span class="srkp-nowrap">' + escHtml( r.created_local ) + '</span></td>' +
						'<td class="srkp-text-right"><div class="srkp-action-btns">' +
							'<button type="button" class="button button-small srkp-edit-geo" data-id="' + r.id + '">Edit</button>' +
							'<button type="button" class="button button-small srkp-toggle-geo" data-id="' + r.id + '" data-status="' + nextStatus + '">' + ( r.status === 'active' ? 'Disable' : 'Enable' ) + '</button>' +
							'<button type="button" class="button button-small srkp-btn-danger-outline srkp-del-geo" data-id="' + r.id + '">Delete</button>' +
						'</div></td></tr>';
				} );
				$tbody.html( html );
			}
			renderPagination( $( '#srkp-city-pagination' ), data.total, data.page, data.total_pages, loadCityRules );
		} );
	}

	function loadIpBlockRules( page ) {
		if ( page ) { state.ipBlockPage = page; }
		ajaxPost( 'srkp_rbam_ip_get_ip_rules', {
			scope: 'ip_block',
			search: $( '#srkp-ipblock-search' ).val(),
			page: state.ipBlockPage,
			per_page: 20
		}, function( data ) {
			var $tbody = $( '#srkp-ipblock-body' );
			if ( ! data.items.length ) {
				$tbody.html( '<tr><td colspan="7" class="srkp-table-empty">' + escHtml( srkpIpSec.strings.no_results ) + '</td></tr>' );
			} else {
				var html = '';
				$.each( data.items, function( i, r ) {
					state.rulesCache[ r.id ] = r;
					html += '<tr>' +
						'<td><code class="srkp-ip-chip">' + escHtml( r.ip_value ) + '</code></td>' +
						'<td>IPv' + escHtml( r.ip_version ) + '</td>' +
						'<td>' + formatDurationCell( r ) + '</td>' +
						'<td>' + escHtml( r.reason || '—' ) + '</td>' +
						'<td>' + statusBadge( r.status ) + '</td>' +
						'<td><span class="srkp-nowrap">' + escHtml( r.created_local ) + '</span></td>' +
						'<td class="srkp-text-right"><div class="srkp-action-btns">' +
							'<button type="button" class="button button-small srkp-edit-ip" data-id="' + r.id + '">Edit</button>' +
							'<button type="button" class="button button-small srkp-btn-danger-outline srkp-del-ip" data-id="' + r.id + '" data-confirm="' + escHtml( srkpIpSec.strings.confirm_unblock ) + '">Unblock</button>' +
						'</div></td></tr>';
				} );
				$tbody.html( html );
			}
			renderPagination( $( '#srkp-ipblock-pagination' ), data.total, data.page, data.total_pages, loadIpBlockRules );
		} );
	}

	function loadWhitelistRules( page ) {
		if ( page ) { state.wlPage = page; }
		ajaxPost( 'srkp_rbam_ip_get_ip_rules', {
			scope: 'whitelist',
			search: $( '#srkp-wl-search' ).val(),
			page: state.wlPage,
			per_page: 20
		}, function( data ) {
			var $tbody = $( '#srkp-wl-body' );
			if ( ! data.items.length ) {
				$tbody.html( '<tr><td colspan="7" class="srkp-table-empty">' + escHtml( srkpIpSec.strings.no_results ) + '</td></tr>' );
			} else {
				var html = '';
				$.each( data.items, function( i, r ) {
					state.rulesCache[ r.id ] = r;
					html += '<tr>' +
						'<td><code class="srkp-ip-chip">' + escHtml( r.ip_value ) + '</code></td>' +
						'<td><span class="srkp-badge srkp-badge-info">' + escHtml( r.rule_type.toUpperCase() ) + '</span></td>' +
						'<td>IPv' + escHtml( r.ip_version ) + '</td>' +
						'<td>' + formatDurationCell( r ) + '</td>' +
						'<td>' + escHtml( r.reason || '—' ) + '</td>' +
						'<td>' + statusBadge( r.status ) + '</td>' +
						'<td class="srkp-text-right"><div class="srkp-action-btns">' +
							'<button type="button" class="button button-small srkp-edit-ip" data-id="' + r.id + '">Edit</button>' +
							'<button type="button" class="button button-small srkp-btn-danger-outline srkp-del-ip" data-id="' + r.id + '">Remove</button>' +
						'</div></td></tr>';
				} );
				$tbody.html( html );
			}
			renderPagination( $( '#srkp-wl-pagination' ), data.total, data.page, data.total_pages, loadWhitelistRules );
		} );
	}

	function loadGeoExceptions() {
		ajaxPost( 'srkp_rbam_ip_get_geo_rules', {
			rule_action: 'allow',
			per_page: 100
		}, function( data ) {
			var $tbody = $( '#srkp-geo-exceptions-body' );
			if ( ! data.items.length ) {
				$tbody.html( '<tr><td colspan="6" class="srkp-table-empty">No country or city exceptions added yet.</td></tr>' );
				return;
			}
			var html = '';
			$.each( data.items, function( i, r ) {
				state.geoCache[ r.id ] = r;
				var place = r.geo_type === 'city' ? $.grep( [ r.city_name, r.state_name ], Boolean ).join( ', ' ) : 'All Cities';
				html += '<tr>' +
					'<td><span class="srkp-badge srkp-badge-success">' + escHtml( r.geo_type.toUpperCase() ) + '</span></td>' +
					'<td>' + escHtml( ( r.flag ? r.flag + ' ' : '' ) + r.country_name ) + '</td>' +
					'<td>' + escHtml( place ) + '</td>' +
					'<td>' + escHtml( r.reason || '—' ) + '</td>' +
					'<td>' + statusBadge( r.status ) + '</td>' +
					'<td class="srkp-text-right"><div class="srkp-action-btns">' +
						'<button type="button" class="button button-small srkp-edit-geo" data-id="' + r.id + '">Edit</button>' +
						'<button type="button" class="button button-small srkp-btn-danger-outline srkp-del-geo" data-id="' + r.id + '">Delete</button>' +
					'</div></td></tr>';
			} );
			$tbody.html( html );
		} );
	}

	function loadRangeRules( page ) {
		if ( page ) { state.rangePage = page; }
		ajaxPost( 'srkp_rbam_ip_get_ip_rules', {
			scope: 'range',
			rule_action: $( '#srkp-range-filter-action' ).val(),
			search: $( '#srkp-range-search' ).val(),
			page: state.rangePage,
			per_page: 20
		}, function( data ) {
			var $tbody = $( '#srkp-range-body' );
			if ( ! data.items.length ) {
				$tbody.html( '<tr><td colspan="7" class="srkp-table-empty">' + escHtml( srkpIpSec.strings.no_results ) + '</td></tr>' );
			} else {
				var html = '';
				$.each( data.items, function( i, r ) {
					state.rulesCache[ r.id ] = r;
					var actBadge = r.rule_action === 'block'
						? '<span class="srkp-badge srkp-badge-danger">Block</span>'
						: '<span class="srkp-badge srkp-badge-success">Allow</span>';
					html += '<tr>' +
						'<td><code class="srkp-ip-chip">' + escHtml( r.ip_value ) + '</code></td>' +
						'<td>' + escHtml( r.rule_type.toUpperCase() + ' (IPv' + r.ip_version + ')' ) + '</td>' +
						'<td>' + actBadge + '</td>' +
						'<td>' + formatDurationCell( r ) + '</td>' +
						'<td>' + escHtml( r.reason || '—' ) + '</td>' +
						'<td>' + statusBadge( r.status ) + '</td>' +
						'<td class="srkp-text-right"><div class="srkp-action-btns">' +
							'<button type="button" class="button button-small srkp-edit-ip" data-id="' + r.id + '">Edit</button>' +
							'<button type="button" class="button button-small srkp-btn-danger-outline srkp-del-ip" data-id="' + r.id + '">Delete</button>' +
						'</div></td></tr>';
				} );
				$tbody.html( html );
			}
			renderPagination( $( '#srkp-range-pagination' ), data.total, data.page, data.total_pages, loadRangeRules );
		} );
	}

	function loadLogs( page ) {
		if ( page ) { state.logsPage = page; }
		ajaxPost( 'srkp_rbam_ip_get_logs', {
			search: $( '#srkp-log-search' ).val(),
			action_taken: $( '#srkp-log-status' ).val(),
			country_code: $( '#srkp-log-country' ).val(),
			date_from: $( '#srkp-log-date-from' ).val(),
			date_to: $( '#srkp-log-date-to' ).val(),
			page: state.logsPage,
			per_page: 25
		}, function( data ) {
			var $tbody = $( '#srkp-logs-body' );
			if ( ! data.items.length ) {
				$tbody.html( '<tr><td colspan="8" class="srkp-table-empty">' + escHtml( srkpIpSec.strings.no_results ) + '</td></tr>' );
			} else {
				var html = '';
				$.each( data.items, function( i, log ) {
					var badge = log.action_taken === 'blocked' ? 'srkp-badge-danger' : 'srkp-badge-success';
					var loc = $.grep( [ log.city_name, log.state_name, log.country_name ], Boolean ).join( ', ' );
					html += '<tr>' +
						'<td><code>' + escHtml( log.reference_id ) + '</code></td>' +
						'<td><span class="srkp-nowrap">' + escHtml( log.created_local ) + '</span></td>' +
						'<td><span class="srkp-badge ' + badge + '">' + escHtml( log.action_taken === 'blocked' ? 'Blocked' : 'Allowed' ) + '</span></td>' +
						'<td><code class="srkp-ip-chip">' + escHtml( log.ip_address ) + '</code></td>' +
						'<td>' + escHtml( ( log.flag ? log.flag + ' ' : '' ) + ( loc || '—' ) ) + '</td>' +
						'<td class="srkp-truncate-cell" title="' + escHtml( log.request_url ) + '">' + escHtml( log.request_method + ' ' + log.request_url ) + '</td>' +
						'<td><strong>' + escHtml( log.applied_rule ) + '</strong><br><small>' + escHtml( log.reason ) + '</small></td>' +
						'<td class="srkp-truncate-cell" title="' + escHtml( log.user_agent ) + '">' + ( log.user_id > 0 ? 'UID: ' + escHtml( log.user_id ) + '<br>' : '' ) + '<small>' + escHtml( log.user_agent || '—' ) + '</small></td>' +
						'</tr>';
				} );
				$tbody.html( html );
			}
			renderPagination( $( '#srkp-logs-pagination' ), data.total, data.page, data.total_pages, loadLogs );
		} );
	}

	/* ------------------------------------------------------------
	 * City Checklist Loader
	 * ------------------------------------------------------------ */
	function renderCityChecklist( filter ) {
		var $box = $( '#srkp-city-checklist' );
		var q = ( filter || '' ).toLowerCase().trim();

		if ( ! state.loadedCities.length ) {
			$box.html( '<span class="srkp-muted-text">' + escHtml( srkpIpSec.strings.no_cities ) + '</span>' );
			return;
		}

		// Preserve checked state across filtering.
		var checkedKeys = {};
		$box.find( 'input[type="checkbox"]:checked' ).each( function() {
			checkedKeys[ $( this ).val() ] = true;
		} );

		var html = '';
		var shown = 0;
		$.each( state.loadedCities, function( i, item ) {
			var hay = ( item.city + ' ' + item.state ).toLowerCase();
			if ( q && hay.indexOf( q ) === -1 ) {
				return;
			}
			var key = item.city + '||' + item.state;
			var isChk = checkedKeys[ key ] ? ' checked' : '';
			html += '<label class="srkp-city-check-item">' +
				'<input type="checkbox" class="srkp-city-checkbox" value="' + escHtml( key ) + '" data-city="' + escHtml( item.city ) + '" data-state="' + escHtml( item.state ) + '"' + isChk + '>' +
				'<span><strong>' + escHtml( item.city ) + '</strong>' + ( item.state ? '<small>' + escHtml( item.state ) + '</small>' : '' ) + '</span>' +
				'</label>';
			shown++;
		} );

		$box.html( shown ? html : '<span class="srkp-muted-text">' + escHtml( srkpIpSec.strings.no_results ) + '</span>' );
	}

	function updateGeoStatusUI( status ) {
		if ( ! status ) { return; }
		var $box = $( '#srkp-geoip-status-box' );
		var $badge = $( '#srkp-overview-geo-badge' );

		if ( status.installed ) {
			$box.removeClass( 'is-missing' ).addClass( 'is-ok' )
				.html( '<strong>' + escHtml( status.db_type ) + '</strong> &bull; ' + escHtml( status.filename ) + ' (' + escHtml( status.size_human ) + ', ' + escHtml( status.ip_version ) + ')' + ( status.build_date ? '<br><small>Built: ' + escHtml( status.build_date ) + '</small>' : '' ) );
			$badge.removeClass( 'srkp-badge-warning' ).addClass( 'srkp-badge-success' )
				.text( status.db_type + ' (' + status.size_human + ')' );
		} else {
			$box.removeClass( 'is-ok' ).addClass( 'is-missing' )
				.html( '<strong>GeoIP Database Not Installed</strong><br><small>' + escHtml( status.error || '' ) + '</small>' );
			$badge.removeClass( 'srkp-badge-success' ).addClass( 'srkp-badge-warning' ).text( 'Not Installed' );
		}
	}

	function submitWithLockoutRetry( action, payload, onDone ) {
		ajaxPost( action, payload, onDone, function( err ) {
			if ( err && err.code === 'lockout_warning' ) {
				if ( confirm( err.message + '\n\n' + srkpIpSec.strings.lockout_confirm ) ) {
					payload.auto_whitelist_self = '1';
					ajaxPost( action, payload, onDone );
				}
			} else {
				showToast( err.message || srkpIpSec.strings.error, 'error' );
			}
		} );
	}

	/* ------------------------------------------------------------
	 * Document Ready Bindings
	 * ------------------------------------------------------------ */
	$( document ).ready( function() {
		// Initialize active tab from DOM.
		var initial = $( '.srkp-ipsec-tab-btn.is-active' ).data( 'tab' ) || 'overview';
		state.activeTab = initial;
		renderCountryDropdown( '' );
		if ( initial !== 'overview' ) {
			loadTabData( initial );
		}

		// Tab navigation clicks.
		$( document ).on( 'click', '.srkp-ipsec-tab-btn, .srkp-goto-tab', function() {
			switchTab( $( this ).data( 'tab' ) );
		} );

		// Header quick enable/disable toggle.
		$( '#srkp-quick-enable-toggle' ).on( 'change', function() {
			var on = $( this ).is( ':checked' ) ? '1' : '0';
			ajaxPost( 'srkp_rbam_ip_toggle_feature', { feature: 'enabled', value: on }, function() {
				var $pill = $( '#srkp-ipsec-global-pill' );
				$pill.toggleClass( 'is-active', on === '1' ).toggleClass( 'is-paused', on !== '1' );
				$pill.find( '.srkp-status-text' ).text( on === '1' ? 'Protection Active' : 'Protection Paused' );
				$( '#srkp-settings-form input[name="enabled"]' ).prop( 'checked', on === '1' );
				showToast( on === '1' ? 'IP Security protection enabled.' : 'IP Security protection paused.', 'success' );
			} );
		} );

		// Inline feature toggles (country_blocking, city_blocking).
		$( document ).on( 'change', '.srkp-feature-toggle', function() {
			var feat = $( this ).data( 'feature' );
			var val = $( this ).is( ':checked' ) ? '1' : '0';
			ajaxPost( 'srkp_rbam_ip_toggle_feature', { feature: feat, value: val }, function( res ) {
				$( '#srkp-settings-form input[name="' + feat + '"]' ).prop( 'checked', val === '1' );
				showToast( res.message, 'success' );
			} );
		} );

		// Duration dropdown toggles expiry date input.
		$( document ).on( 'change', '.srkp-duration-select', function() {
			var target = $( this ).data( 'target' );
			$( target ).toggle( $( this ).val() === '0' );
		} );
		$( '#srkp-edit-ip-perm' ).on( 'change', function() {
			$( '#srkp-edit-ip-expiry-wrap' ).toggle( $( this ).val() === '0' );
		} );

		// Country Picker interactions.
		$( '#srkp-country-search-input' ).on( 'focus input', function() {
			renderCountryDropdown( $( this ).val() );
			$( '#srkp-country-dropdown' ).addClass( 'is-open' );
		} );
		$( document ).on( 'click', function( e ) {
			if ( ! $( e.target ).closest( '#srkp-country-multiselect' ).length ) {
				$( '#srkp-country-dropdown' ).removeClass( 'is-open' );
			}
		} );
		$( document ).on( 'click', '#srkp-country-dropdown .srkp-picker-option', function() {
			var code = $( this ).data( 'code' );
			var idx = state.selectedCountries.indexOf( code );
			if ( idx === -1 ) {
				state.selectedCountries.push( code );
			} else {
				state.selectedCountries.splice( idx, 1 );
			}
			renderSelectedCountryTags();
			renderCountryDropdown( $( '#srkp-country-search-input' ).val() );
		} );
		$( document ).on( 'click', '#srkp-selected-country-tags button[data-remove-code]', function( e ) {
			e.stopPropagation();
			var code = $( this ).data( 'remove-code' );
			state.selectedCountries = state.selectedCountries.filter( function( c ) { return c !== code; } );
			renderSelectedCountryTags();
			renderCountryDropdown( $( '#srkp-country-search-input' ).val() );
		} );
		$( '#srkp-clear-country-selection' ).on( 'click', function() {
			state.selectedCountries = [];
			renderSelectedCountryTags();
			renderCountryDropdown( '' );
		} );

		// Submit Country Rules.
		$( '#srkp-country-form' ).on( 'submit', function( e ) {
			e.preventDefault();
			if ( ! state.selectedCountries.length ) {
				showToast( 'Please select at least one country.', 'warning' );
				return;
			}
			submitWithLockoutRetry( 'srkp_rbam_ip_save_geo_rule', {
				geo_type: 'country',
				country_codes: state.selectedCountries,
				rule_action: $( '#srkp-country-action' ).val(),
				reason: $( '#srkp-country-reason' ).val()
			}, function( data ) {
				showToast( data.message, 'success' );
				state.selectedCountries = [];
				renderSelectedCountryTags();
				$( '#srkp-country-reason' ).val( '' );
				loadCountryRules( 1 );
			} );
		} );

		// Dynamic City Loader on Country change.
		$( '#srkp-city-country' ).on( 'change', function() {
			var code = $( this ).val();
			state.loadedCities = [];
			$( '#srkp-city-selected-count' ).text( '' );
			if ( ! code ) {
				$( '#srkp-city-checklist' ).html( '<span class="srkp-muted-text">' + escHtml( srkpIpSec.strings.select_country ) + '</span>' );
				return;
			}
			$( '#srkp-city-checklist' ).html( '<span class="srkp-muted-text">' + escHtml( srkpIpSec.strings.loading ) + '</span>' );
			ajaxPost( 'srkp_rbam_ip_get_cities', { country_code: code }, function( data ) {
				state.loadedCities = data.cities || [];
				renderCityChecklist( '' );
			} );
		} );
		$( '#srkp-city-option-search' ).on( 'input', function() {
			renderCityChecklist( $( this ).val() );
		} );
		$( document ).on( 'change', '.srkp-city-checkbox', function() {
			var count = $( '.srkp-city-checkbox:checked' ).length;
			$( '#srkp-city-selected-count' ).text( count > 0 ? count + ' city/cities selected' : '' );
		} );

		// Submit City Rules.
		$( '#srkp-city-form' ).on( 'submit', function( e ) {
			e.preventDefault();
			var cities = [];
			$( '.srkp-city-checkbox:checked' ).each( function() {
				cities.push( { city: $( this ).data( 'city' ), state: $( this ).data( 'state' ) } );
			} );
			submitWithLockoutRetry( 'srkp_rbam_ip_save_geo_rule', {
				geo_type: 'city',
				country_code: $( '#srkp-city-country' ).val(),
				cities: JSON.stringify( cities ),
				custom_city: $( '#srkp-custom-city' ).val(),
				custom_state: $( '#srkp-custom-state' ).val(),
				rule_action: $( '#srkp-city-action' ).val(),
				reason: $( '#srkp-city-reason' ).val()
			}, function( data ) {
				showToast( data.message, 'success' );
				$( '.srkp-city-checkbox:checked' ).prop( 'checked', false );
				$( '#srkp-custom-city, #srkp-custom-state, #srkp-city-reason' ).val( '' );
				$( '#srkp-city-selected-count' ).text( '' );
				loadCityRules( 1 );
			} );
		} );

		// Submit IP Block Form.
		$( '#srkp-ip-block-form' ).on( 'submit', function( e ) {
			e.preventDefault();
			submitWithLockoutRetry( 'srkp_rbam_ip_save_ip_rule', {
				rule_action: 'block',
				ip_value: $( '#srkp-block-ip-input' ).val(),
				is_permanent: $( '#srkp-block-duration' ).val(),
				expires_at: $( '#srkp-block-expiry' ).val(),
				reason: $( '#srkp-block-reason' ).val()
			}, function( data ) {
				showToast( data.message, 'success' );
				$( '#srkp-ip-block-form' )[0].reset();
				$( '#srkp-block-expiry-wrap' ).hide();
				loadIpBlockRules( 1 );
			} );
		} );

		// Submit IP Whitelist Form.
		$( '#srkp-wl-prefill-self' ).on( 'click', function() {
			var ip = $( this ).data( 'ip' );
			var $ta = $( '#srkp-wl-ip-input' );
			var cur = $ta.val().trim();
			$ta.val( cur ? cur + '\n' + ip : ip );
		} );
		$( '#srkp-whitelist-form' ).on( 'submit', function( e ) {
			e.preventDefault();
			ajaxPost( 'srkp_rbam_ip_save_ip_rule', {
				rule_action: 'allow',
				ip_value: $( '#srkp-wl-ip-input' ).val(),
				is_permanent: $( '#srkp-wl-duration' ).val(),
				expires_at: $( '#srkp-wl-expiry' ).val(),
				reason: $( '#srkp-wl-reason' ).val()
			}, function( data ) {
				showToast( data.message, 'success' );
				$( '#srkp-whitelist-form' )[0].reset();
				$( '#srkp-wl-expiry-wrap' ).hide();
				loadWhitelistRules( 1 );
			} );
		} );

		// Submit Range Form.
		$( '#srkp-range-form' ).on( 'submit', function( e ) {
			e.preventDefault();
			submitWithLockoutRetry( 'srkp_rbam_ip_save_ip_rule', {
				rule_action: $( '#srkp-range-action' ).val(),
				ip_value: $( '#srkp-range-input' ).val(),
				is_permanent: $( '#srkp-range-duration' ).val(),
				expires_at: $( '#srkp-range-expiry' ).val(),
				reason: $( '#srkp-range-reason' ).val()
			}, function( data ) {
				showToast( data.message, 'success' );
				$( '#srkp-range-form' )[0].reset();
				$( '#srkp-range-expiry-wrap' ).hide();
				loadRangeRules( 1 );
			} );
		} );

		// Delete / Toggle actions for IP rules.
		$( document ).on( 'click', '.srkp-del-ip', function() {
			var confirmMsg = $( this ).data( 'confirm' ) || srkpIpSec.strings.confirm_delete;
			if ( ! confirm( confirmMsg ) ) { return; }
			var id = $( this ).data( 'id' );
			ajaxPost( 'srkp_rbam_ip_delete_ip_rule', { id: id }, function( data ) {
				showToast( data.message, 'success' );
				loadTabData( state.activeTab );
			} );
		} );

		// Edit IP Rule Modal.
		$( document ).on( 'click', '.srkp-edit-ip', function() {
			var r = state.rulesCache[ $( this ).data( 'id' ) ];
			if ( ! r ) { return; }
			$( '#srkp-edit-ip-id' ).val( r.id );
			$( '#srkp-edit-ip-value' ).val( r.ip_value );
			$( '#srkp-edit-ip-action' ).val( r.rule_action );
			$( '#srkp-edit-ip-status' ).val( r.status );
			$( '#srkp-edit-ip-perm' ).val( String( r.is_permanent ) );
			$( '#srkp-edit-ip-expiry' ).val( r.expires_input || '' );
			$( '#srkp-edit-ip-expiry-wrap' ).toggle( String( r.is_permanent ) === '0' );
			$( '#srkp-edit-ip-reason' ).val( r.reason || '' );
			$( '#srkp-edit-ip-modal' ).addClass( 'is-open' );
		} );

		$( '#srkp-edit-ip-form' ).on( 'submit', function( e ) {
			e.preventDefault();
			submitWithLockoutRetry( 'srkp_rbam_ip_save_ip_rule', {
				id: $( '#srkp-edit-ip-id' ).val(),
				ip_value: $( '#srkp-edit-ip-value' ).val(),
				rule_action: $( '#srkp-edit-ip-action' ).val(),
				status: $( '#srkp-edit-ip-status' ).val(),
				is_permanent: $( '#srkp-edit-ip-perm' ).val(),
				expires_at: $( '#srkp-edit-ip-expiry' ).val(),
				reason: $( '#srkp-edit-ip-reason' ).val()
			}, function( data ) {
				showToast( data.message, 'success' );
				$( '#srkp-edit-ip-modal' ).removeClass( 'is-open' );
				loadTabData( state.activeTab );
			} );
		} );

		// Delete / Toggle / Edit actions for Geo rules.
		$( document ).on( 'click', '.srkp-del-geo', function() {
			if ( ! confirm( srkpIpSec.strings.confirm_delete ) ) { return; }
			ajaxPost( 'srkp_rbam_ip_delete_geo_rule', { id: $( this ).data( 'id' ) }, function( data ) {
				showToast( data.message, 'success' );
				loadTabData( state.activeTab );
			} );
		} );
		$( document ).on( 'click', '.srkp-toggle-geo', function() {
			ajaxPost( 'srkp_rbam_ip_toggle_geo_rule', { id: $( this ).data( 'id' ), status: $( this ).data( 'status' ) }, function( data ) {
				showToast( data.message, 'success' );
				loadTabData( state.activeTab );
			} );
		} );
		$( document ).on( 'click', '.srkp-edit-geo', function() {
			var r = state.geoCache[ $( this ).data( 'id' ) ];
			if ( ! r ) { return; }
			$( '#srkp-edit-geo-id' ).val( r.id );
			$( '#srkp-edit-geo-type' ).val( r.geo_type );
			$( '#srkp-edit-geo-country' ).val( r.country_name + ' (' + r.country_code + ')' );
			$( '#srkp-edit-geo-city-fields' ).toggle( r.geo_type === 'city' );
			$( '#srkp-edit-geo-state' ).val( r.state_name || '' );
			$( '#srkp-edit-geo-city' ).val( r.city_name || '' );
			$( '#srkp-edit-geo-action' ).val( r.rule_action );
			$( '#srkp-edit-geo-status' ).val( r.status );
			$( '#srkp-edit-geo-reason' ).val( r.reason || '' );
			$( '#srkp-edit-geo-modal' ).addClass( 'is-open' );
		} );
		$( '#srkp-edit-geo-form' ).on( 'submit', function( e ) {
			e.preventDefault();
			submitWithLockoutRetry( 'srkp_rbam_ip_save_geo_rule', {
				id: $( '#srkp-edit-geo-id' ).val(),
				geo_type: $( '#srkp-edit-geo-type' ).val(),
				state_name: $( '#srkp-edit-geo-state' ).val(),
				city_name: $( '#srkp-edit-geo-city' ).val(),
				rule_action: $( '#srkp-edit-geo-action' ).val(),
				status: $( '#srkp-edit-geo-status' ).val(),
				reason: $( '#srkp-edit-geo-reason' ).val()
			}, function( data ) {
				showToast( data.message, 'success' );
				$( '#srkp-edit-geo-modal' ).removeClass( 'is-open' );
				loadTabData( state.activeTab );
			} );
		} );

		// Close modals.
		$( document ).on( 'click', '.srkp-modal-close, .srkp-modal-backdrop', function() {
			$( this ).closest( '.srkp-modal' ).removeClass( 'is-open' );
		} );

		// Live table filters (debounced).
		var filterTimer;
		function bindDebounced( sel, fn ) {
			$( sel ).on( 'input change', function() {
				clearTimeout( filterTimer );
				filterTimer = setTimeout( function() { fn( 1 ); }, 220 );
			} );
		}
		bindDebounced( '#srkp-country-filter-search, #srkp-country-filter-action', loadCountryRules );
		bindDebounced( '#srkp-city-filter-search, #srkp-city-filter-action', loadCityRules );
		bindDebounced( '#srkp-ipblock-search', loadIpBlockRules );
		bindDebounced( '#srkp-wl-search', loadWhitelistRules );
		bindDebounced( '#srkp-range-search, #srkp-range-filter-action', loadRangeRules );

		// Activity Logs filters, reset, clear, CSV export.
		$( '#srkp-logs-filter-form' ).on( 'submit', function( e ) {
			e.preventDefault();
			loadLogs( 1 );
		} );
		$( '#srkp-log-reset-btn' ).on( 'click', function() {
			$( '#srkp-logs-filter-form' )[0].reset();
			loadLogs( 1 );
		} );
		$( '#srkp-clear-logs-btn' ).on( 'click', function() {
			if ( ! confirm( srkpIpSec.strings.confirm_clear_logs ) ) { return; }
			ajaxPost( 'srkp_rbam_ip_clear_logs', {}, function( data ) {
				showToast( data.message, 'success' );
				loadLogs( 1 );
			} );
		} );
		$( '#srkp-export-logs-btn' ).on( 'click', function() {
			var url = new URL( srkpIpSec.export_url );
			url.searchParams.set( 'search', $( '#srkp-log-search' ).val() || '' );
			url.searchParams.set( 'action_taken', $( '#srkp-log-status' ).val() || '' );
			url.searchParams.set( 'country_code', $( '#srkp-log-country' ).val() || '' );
			url.searchParams.set( 'date_from', $( '#srkp-log-date-from' ).val() || '' );
			url.searchParams.set( 'date_to', $( '#srkp-log-date-to' ).val() || '' );
			window.location.href = url.toString();
		} );

		// Rule Priority Simulator.
		$( '#srkp-simulator-form' ).on( 'submit', function( e ) {
			e.preventDefault();
			ajaxPost( 'srkp_rbam_ip_test_ip', {
				ip: $( '#srkp-sim-ip' ).val(),
				country_code: $( '#srkp-sim-country' ).val(),
				state_name: $( '#srkp-sim-state' ).val(),
				city_name: $( '#srkp-sim-city' ).val()
			}, function( data ) {
				var d = data.decision;
				var isAllow = d.action === 'allow';
				var geo = d.geo || {};
				var loc = $.grep( [ geo.city_name, geo.state_name, geo.country_name ], Boolean ).join( ', ' );
				$( '#srkp-sim-result' )
					.removeClass( 'is-allow is-block' )
					.addClass( isAllow ? 'is-allow' : 'is-block' )
					.html(
						'<strong>Result: ' + ( isAllow ? 'ALLOWED' : 'BLOCKED' ) + '</strong> (Priority #' + escHtml( d.priority ) + ')<br>' +
						'Applied Rule: <code>' + escHtml( d.applied_rule ) + '</code><br>' +
						'Reason: ' + escHtml( d.reason ) +
						( loc ? '<br>Location: ' + escHtml( loc ) : '' )
					)
					.slideDown( 150 );
			} );
		} );

		// Trust My IP button (Overview) & Append button (Settings).
		$( '#srkp-add-self-trusted-btn' ).on( 'click', function() {
			ajaxPost( 'srkp_rbam_ip_add_self_trusted', {}, function( data ) {
				$( '#srkp-set-trusted-ips' ).val( data.trusted_admin_ips );
				showToast( data.message, 'success' );
			} );
		} );
		$( '#srkp-settings-append-my-ip' ).on( 'click', function() {
			var ip = $( this ).data( 'ip' );
			var $ta = $( '#srkp-set-trusted-ips' );
			var lines = $ta.val().split( /\r?\n/ ).map( function( s ) { return s.trim(); } ).filter( Boolean );
			if ( lines.indexOf( String( ip ) ) === -1 ) {
				lines.push( String( ip ) );
			}
			$ta.val( lines.join( '\n' ) );
		} );

		// Save Settings Form.
		$( '#srkp-settings-form' ).on( 'submit', function( e ) {
			e.preventDefault();
			var payload = {};
			$( this ).find( 'input, select, textarea' ).each( function() {
				var name = $( this ).attr( 'name' );
				if ( ! name ) { return; }
				if ( $( this ).attr( 'type' ) === 'checkbox' ) {
					payload[ name ] = $( this ).is( ':checked' ) ? '1' : '0';
				} else {
					payload[ name ] = $( this ).val();
				}
			} );

			submitWithLockoutRetry( 'srkp_rbam_ip_save_settings', payload, function( data ) {
				showToast( data.message, 'success' );
				if ( data.trusted_admin_ips !== undefined ) {
					$( '#srkp-set-trusted-ips' ).val( data.trusted_admin_ips );
				}
				if ( data.trusted_proxies !== undefined ) {
					$( '#srkp-set-trusted-proxies' ).val( data.trusted_proxies );
				}
				var isEn = payload.enabled === '1';
				var isEm = payload.emergency_disable === '1';
				$( '#srkp-quick-enable-toggle' ).prop( 'checked', isEn );
				var $pill = $( '#srkp-ipsec-global-pill' );
				$pill.toggleClass( 'is-active', isEn && ! isEm ).toggleClass( 'is-paused', ! isEn || isEm );
				$pill.find( '.srkp-status-text' ).text( isEm ? 'Emergency Disabled' : ( isEn ? 'Protection Active' : 'Protection Paused' ) );
			} );
		} );

		// Update MaxMind GeoLite2 DB.
		$( '#srkp-update-geoip-btn' ).on( 'click', function() {
			var $btn = $( this );
			$btn.prop( 'disabled', true ).text( 'Updating...' );
			ajaxPost( 'srkp_rbam_ip_update_geoip', {}, function( data ) {
				$btn.prop( 'disabled', false ).html( '<span class="dashicons dashicons-update"></span> Update DB Now' );
				updateGeoStatusUI( data.geo_status );
				showToast( data.message, 'success' );
			}, function( err ) {
				$btn.prop( 'disabled', false ).html( '<span class="dashicons dashicons-update"></span> Update DB Now' );
				showToast( err.message || srkpIpSec.strings.error, 'error' );
			} );
		} );

		// Manual .mmdb Upload.
		$( '#srkp-upload-mmdb-btn' ).on( 'click', function() {
			var fileInput = $( '#srkp-mmdb-file-input' )[0];
			if ( ! fileInput || ! fileInput.files || ! fileInput.files.length ) {
				showToast( 'Please choose an .mmdb file first.', 'warning' );
				return;
			}
			var fd = new FormData();
			fd.append( 'action', 'srkp_rbam_ip_upload_mmdb' );
			fd.append( 'nonce', srkpIpSec.nonce );
			fd.append( 'mmdb_file', fileInput.files[0] );

			var $btn = $( this ).prop( 'disabled', true ).text( 'Uploading...' );
			$.ajax( {
				url: srkpIpSec.ajax_url,
				type: 'POST',
				data: fd,
				processData: false,
				contentType: false,
				dataType: 'json',
				success: function( res ) {
					$btn.prop( 'disabled', false ).text( 'Upload DB' );
					if ( res && res.success ) {
						updateGeoStatusUI( res.data.geo_status );
						showToast( res.data.message, 'success' );
						fileInput.value = '';
					} else {
						showToast( ( res && res.data && res.data.message ) || srkpIpSec.strings.error, 'error' );
					}
				},
				error: function() {
					$btn.prop( 'disabled', false ).text( 'Upload DB' );
					showToast( srkpIpSec.strings.error, 'error' );
				}
			} );
		} );

		// Regenerate emergency bypass URL key.
		$( '#srkp-regen-bypass-btn' ).on( 'click', function() {
			ajaxPost( 'srkp_rbam_ip_regen_bypass_key', {}, function( data ) {
				$( '#srkp-bypass-url-field' ).val( data.bypass_url );
				showToast( data.message, 'success' );
			} );
		} );

		// WP Media Library picker for custom blocked page logo.
		$( '#srkp-pick-logo-btn' ).on( 'click', function( e ) {
			e.preventDefault();
			if ( typeof wp === 'undefined' || ! wp.media ) {
				showToast( 'Media library unavailable.', 'error' );
				return;
			}
			var frame = wp.media( {
				title: 'Select Logo Image',
				button: { text: 'Use This Logo' },
				multiple: false
			} );
			frame.on( 'select', function() {
				var att = frame.state().get( 'selection' ).first().toJSON();
				$( '#srkp-set-bp-logo' ).val( att.url );
			} );
			frame.open();
		} );
	} );

} )( jQuery );
