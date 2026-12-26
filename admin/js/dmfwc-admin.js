jQuery( document ).ready( function( $ ) {
	/**
	 * Safely escapes a string for HTML output to prevent XSS.
	 * Uses jQuery's text() method which HTML-encodes the value.
	 *
	 * @param {string} str The string to escape.
	 * @return {string} HTML-safe string.
	 */
	function dmfwcEscHtml( str ) {
		return $( '<span>' ).text( str ).html();
	}

	var DMFWCAdmin = {
		ajaxObj: dmfwcAjaxObj,
		ajaxEndpoint: 'dmfwc_admin_ajax_endpoint',
		urlParams: new URLSearchParams( window.location.search ),
	}

	// Lucide SVG icon strings - inlined so no external font dependency.
	var DMFWC_ICONS = {
		check:       '<svg class="dmfwc-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20 6 9 17l-5-5"/></svg>',
		x:           '<svg class="dmfwc-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>',
		chevronUp:   '<svg class="dmfwc-icon dmfwc-icon-chevron-up" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m18 15-6-6-6 6"/></svg>',
		chevronDown: '<svg class="dmfwc-icon dmfwc-icon-chevron-down" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6"/></svg>',
		plus:        '<svg class="dmfwc-icon dmfwc-icon-plus" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14"/><path d="M12 5v14"/></svg>',
		minus:       '<svg class="dmfwc-icon dmfwc-icon-minus" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14"/></svg>',
		xSmall:      '<svg class="dmfwc-icon" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>',
		loader:      '<svg class="dmfwc-icon pwp-icon-spin" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>',
	};

	/**
	 * Renders a toast notification into a fixed bottom-corner stack. Toasts auto-dismiss on a
	 * per-type timer and can be closed manually. Exposed on `window` so the PRO plugin (a
	 * separate closure) can call it. The message is inserted with text() - always XSS-safe.
	 *
	 * @param {string} type    One of success|error|warning|info.
	 * @param {string} message The plain-text message to display.
	 * @return {void}
	 */
	function dmfwcShowToast( type, message ) {
		type = type || 'info';

		if ( ! message ) {
			return;
		}

		var icons = {
			success: DMFWC_ICONS.check,
			info:    DMFWC_ICONS.check,
			error:   DMFWC_ICONS.x,
			warning: DMFWC_ICONS.x,
		};

		var durations = {
			success: 4000,
			info:    5000,
			warning: 8000,
			error:   8000,
		};

		var elContainer = $( '#dmfwc-toast-container' );

		if ( ! elContainer.length ) {
			elContainer = $( '<div id="dmfwc-toast-container" class="pwp-toast-container"></div>' ).appendTo( 'body' );
		}

		var elToast = $(
			'<div class="pwp-toast pwp-toast-' + type + '" role="' + ( 'error' === type ? 'alert' : 'status' ) + '" aria-live="' + ( 'error' === type ? 'assertive' : 'polite' ) + '">' +
				'<span class="pwp-toast-icon">' + ( icons[ type ] || icons.info ) + '</span>' +
				'<span class="pwp-toast-msg"></span>' +
				'<button type="button" class="pwp-toast-close" aria-label="Dismiss">' + DMFWC_ICONS.xSmall + '</button>' +
			'</div>'
		);

		elToast.find( '.pwp-toast-msg' ).text( message );
		elContainer.append( elToast );

		void elToast[ 0 ].offsetHeight;
		elToast.addClass( 'pwp-toast-in' );

		var dismiss = function() {
			elToast.removeClass( 'pwp-toast-in' ).addClass( 'pwp-toast-out' );

			setTimeout(
				function() {
					elToast.remove();
				},
				300,
			);
		};

		var timer = setTimeout( dismiss, durations[ type ] || 5000 );

		elToast.on( 'click', '.pwp-toast-close', function() {
			clearTimeout( timer );
			dismiss();
		} );
	}

	window.dmfwcShowToast = dmfwcShowToast;

	/**
	 * Switches a button into a spinning .is-loading state, caching its original HTML so
	 * dmfwcButtonReset() can restore it later. Mirrors the aeButtonLoading() pattern used in
	 * AdminEase and BackupEase.
	 *
	 * @param {jQuery} elBtn  Button element.
	 * @param {string} [text] Optional override for the loading label.
	 * @return {void}
	 */
	function dmfwcButtonLoading( elBtn, text ) {
		if ( ! elBtn || ! elBtn.length ) {
			return;
		}

		if ( ! elBtn.data( 'dmfwc-original-html' ) ) {
			elBtn.data( 'dmfwc-original-html', elBtn.html() );
		}

		elBtn.prop( 'disabled', true ).removeClass( 'is-success' ).addClass( 'is-loading' )
			.html( DMFWC_ICONS.loader + ' <span class="pwp-text"></span>' );

		elBtn.find( '.pwp-text' ).text( text || DMFWCAdmin[ 'ajaxObj' ][ 'i18n' ][ 'searching' ] );
	}

	/**
	 * Switches a button from .is-loading to a brief .is-success state, then restores its
	 * original HTML. Pass revertMs = 0 to skip the auto-revert.
	 *
	 * @param {jQuery} elBtn       Button element.
	 * @param {string} [text]      Optional override for the success label.
	 * @param {number} [revertMs]  Delay before reverting (default 1200ms).
	 * @return {void}
	 */
	function dmfwcButtonSuccess( elBtn, text, revertMs ) {
		if ( ! elBtn || ! elBtn.length ) {
			return;
		}

		var delay = ( 'undefined' === typeof revertMs ) ? 1200 : revertMs;

		elBtn.removeClass( 'is-loading' ).addClass( 'is-success' )
			.html( DMFWC_ICONS.check + ' <span class="pwp-text"></span>' );

		elBtn.find( '.pwp-text' ).text( text || DMFWCAdmin[ 'ajaxObj' ][ 'i18n' ][ 'searchComplete' ] );

		if ( delay > 0 ) {
			setTimeout( function() {
				dmfwcButtonReset( elBtn );
			}, delay );
		}
	}

	/**
	 * Restores a button to its pre-loading HTML and clears the async state classes.
	 *
	 * @param {jQuery} elBtn Button element.
	 * @return {void}
	 */
	function dmfwcButtonReset( elBtn ) {
		if ( ! elBtn || ! elBtn.length ) {
			return;
		}

		var originalHtml = elBtn.data( 'dmfwc-original-html' );

		elBtn.prop( 'disabled', false ).removeClass( 'is-loading is-success' );

		if ( originalHtml ) {
			elBtn.html( originalHtml );
			elBtn.removeData( 'dmfwc-original-html' );
		}
	}

	/**
	 * Light / dark theme toggle.
	 *
	 * PrecisionWP.css resolves the palette from two independent hooks, so both
	 * have to move together:
	 *
	 *   1. .pwp-app[data-theme="light"] on the <section> wrapper. This is the
	 *      only hook that can drive the sun/moon icon swap, since it keys off an
	 *      attribute and admin_body_class() can only emit classes.
	 *   2. body.pwp-app.pwp-theme-light on <body>. Anything rendered outside the
	 *      wrapper (admin_notices, for example) reads its tokens from here.
	 *
	 * Both <body> and the wrapper carry .pwp-app, and .pwp-app declares the dark
	 * token set as its default. Updating only <body> would leave the wrapper
	 * re-declaring dark tokens over the top, so the page would not change.
	 *
	 * An empty data-theme means "auto" and is left untouched, which is what lets
	 * the prefers-color-scheme block in PrecisionWP.css stay in control.
	 */
	var DMFWCTheme = {
		init: function() {
			$( document ).on( 'click', '#dmfwc-theme-toggle', DMFWCTheme.toggle );
		},
		root: function() {
			return document.querySelector( 'section.dmfwc-admin-page' );
		},
		current: function() {
			var root  = DMFWCTheme.root();
			var value = root ? root.getAttribute( 'data-theme' ) : '';

			if( 'light' === value || 'dark' === value ) {
				return value;
			}

			return ( window.matchMedia && window.matchMedia( '(prefers-color-scheme: dark)' ).matches ) ? 'dark' : 'light';
		},
		toggle: function() {
			DMFWCTheme.apply( 'light' === DMFWCTheme.current() ? 'dark' : 'light', true );
		},
		apply: function( theme, persist ) {
			var value = ( 'light' === theme ) ? 'light' : 'dark';
			var root  = DMFWCTheme.root();

			if( root ) {
				root.setAttribute( 'data-theme', value );
			}

			document.body.classList.toggle( 'pwp-theme-light', 'light' === value );
			document.body.classList.toggle( 'pwp-theme-dark', 'dark' === value );

			try {
				localStorage.setItem( 'dmfwc_admin_theme', value );
			} catch( e ) {}

			if( persist ) {
				$.post( DMFWCAdmin.ajaxObj.ajaxUrl, {
					action: DMFWCAdmin.ajaxEndpoint,
					callback: 'save_theme',
					security: DMFWCAdmin.ajaxObj.saveThemeSecurity,
					theme: value,
				} );
			}
		},
	}

	DMFWCTheme.init();

	/**
	 * The plugin is one admin page and every tab is a panel inside it (admin/partials/content-dmfwc-app.php).
	 * The address says which one is open: admin.php?page=dmfwc#tab-settings, or #tab-settings:display
	 * for a panel of the settings sidebar. Clicking a tab in the page or in the WordPress admin menu
	 * swaps the panel and the address without a page load; back and forward follow the hash.
	 */
	var DMFWCPageTabs = {
		hashPattern: /^#tab-([a-z0-9_-]+)(?::([a-z0-9_-]+))?$/i,
		init: function() {
			if( 0 === $( '.dmfwc-tab-panel' ).length ) {
				return;
			}

			$( document ).on( 'click', '.dmfwc-admin-page .pwp-tabs a.pwp-tab[data-dmfwc-tab]:not(.disabled)', DMFWCPageTabs.tabClick );
			$( document ).on( 'click', '#adminmenu .toplevel_page_dmfwc .wp-submenu a', DMFWCPageTabs.menuClick );
			window.addEventListener( 'hashchange', DMFWCPageTabs.hashChange );

			let location = DMFWCPageTabs.fromHash();

			DMFWCPageTabs.home = DMFWCPageTabs.current();

			if( ! DMFWCPageTabs.hasPanel( location.tab ) ) {
				// Give an address with no tab one, so Back to it later has a tab to go to.
				window.history.replaceState( null, '', window.location.pathname + window.location.search + '#tab-' + DMFWCPageTabs.home + ( location.panel ? ':' + location.panel : '' ) );
			}

			DMFWCPageTabs.show( DMFWCPageTabs.hasPanel( location.tab ) ? location.tab : DMFWCPageTabs.home );
		},
		/**
		 * @return {{tab: string, panel: string}} What the address asks for. A hash that is not #tab-... is an older
		 * settings sidebar address (#display) and counts as a panel of whichever tab is open.
		 */
		fromHash: function() {
			let hash = window.location.hash;
			let match = DMFWCPageTabs.hashPattern.exec( hash );

			if( match ) {
				return { tab: match[ 1 ].toLowerCase(), panel: ( match[ 2 ] || '' ).toLowerCase() };
			}

			return { tab: '', panel: hash.replace( /^#/, '' ).replace( /[^a-z0-9_-]/gi, '' ) };
		},
		hasPanel: function( tab ) {
			return '' !== tab && 1 === $( '.dmfwc-tab-panel[data-dmfwc-tab="' + tab + '"]' ).length;
		},
		/**
		 * @return {string} The tab that is open now. The server marks one by leaving its panel without [hidden].
		 */
		current: function() {
			return $( '.dmfwc-tab-panel:not([hidden])' ).first().attr( 'data-dmfwc-tab' ) || 'dashboard';
		},
		show: function( tab ) {
			if( ! DMFWCPageTabs.hasPanel( tab ) ) {
				return;
			}

			$( '.dmfwc-tab-panel' ).each( function() {
				$( this ).prop( 'hidden', tab !== $( this ).attr( 'data-dmfwc-tab' ) );
			} );

			$( '.dmfwc-admin-page .pwp-tabs a.pwp-tab[data-dmfwc-tab]' ).each( function() {
				$( this ).toggleClass( 'active', tab === $( this ).attr( 'data-dmfwc-tab' ) );
			} );

			DMFWCPageTabs.highlightMenu( tab );

			// A box that was hidden when the page loaded measures zero, so it could not size itself then.
			if( 'undefined' !== typeof DMFWCFields && 'function' === typeof DMFWCFields.autogrow ) {
				DMFWCFields.autogrow( $( '#dmfwc-tab-' + tab + ' .dmfwc-autogrow:visible' ) );
			}

			$( document.body ).attr( 'data-dmfwc-tab', tab );

			let location = DMFWCPageTabs.fromHash();

			if( location.panel && ( location.tab === tab || '' === location.tab ) ) {
				DMFWCPageTabs.openSidebarPanel( tab, location.panel );
			}
		},
		openSidebarPanel: function( tab, panel ) {
			let elScope = '' === tab ? $( '.dmfwc-tab-panel' ) : $( '.dmfwc-tab-panel[data-dmfwc-tab="' + tab + '"]' );

			elScope.find( '.pwp-settings-nav-btn[data-settings-panel="' + panel + '"]' ).first().trigger( 'click' );
		},
		/**
		 * Marks the WordPress admin menu entry of the open tab as the current one.
		 */
		highlightMenu: function( tab ) {
			let elItems = $( '#adminmenu .toplevel_page_dmfwc .wp-submenu li' );

			if( 0 === elItems.length ) {
				return;
			}

			let elLink = elItems.find( 'a[href$="#tab-' + tab + '"]' );

			if( 0 === elLink.length && 'dashboard' === tab ) {
				elLink = elItems.find( 'a' ).filter( function() {
					return -1 === ( $( this ).attr( 'href' ) || '' ).indexOf( '#tab-' );
				} );
			}

			elItems.removeClass( 'current' ).find( 'a' ).removeClass( 'current' ).removeAttr( 'aria-current' );

			elLink.first().addClass( 'current' ).attr( 'aria-current', 'page' ).closest( 'li' ).addClass( 'current' );
		},
		/**
		 * Opens a tab and puts it in the address.
		 */
		go: function( tab ) {
			let url = new URL( window.location.href );

			// Clicking Discounts while an add / edit screen is open means "back to the list", which is a page of its own.
			// Coming back to Discounts from another tab with an add / edit screen still in the address means the list too.
			if( 'discounts' === tab && url.searchParams.has( 'tab' ) ) {
				window.location.href = DMFWCAdmin[ 'ajaxObj' ][ 'discountsUrl' ];

				return;
			}

			if( tab !== DMFWCPageTabs.current() ) {
				url.hash = '#tab-' + tab;

				window.history.pushState( null, '', url.toString() );
			}

			DMFWCPageTabs.show( tab );
		},
		tabClick: function( e ) {
			let tab = $( this ).attr( 'data-dmfwc-tab' );

			if( ! DMFWCPageTabs.hasPanel( tab ) ) {
				return;
			}

			e.preventDefault();

			DMFWCPageTabs.go( tab );
		},
		menuClick: function( e ) {
			let href = $( this ).attr( 'href' ) || '';

			if( -1 === href.indexOf( 'page=dmfwc' ) ) {
				return;
			}

			let match = /#tab-([a-z0-9_-]+)$/i.exec( href );
			let tab = match ? match[ 1 ].toLowerCase() : 'dashboard';

			if( ! DMFWCPageTabs.hasPanel( tab ) || /[?&]page=dmfwc-/.test( href ) ) {
				return;
			}

			e.preventDefault();

			DMFWCPageTabs.go( tab );
		},
		hashChange: function() {
			let location = DMFWCPageTabs.fromHash();

			DMFWCPageTabs.show( DMFWCPageTabs.hasPanel( location.tab ) ? location.tab : DMFWCPageTabs.home );
		},
	}

	DMFWCPageTabs.init();

	var DMFWCSortable = {
		tab: DMFWCAdmin[ 'urlParams' ].get( 'tab' ),
		page: DMFWCAdmin[ 'urlParams' ].get( 'page' ),
		discountsTable: null,
		init: function() {
			let elDiscountsTbody = $( '#dmfwc-tab-discounts .pwp-table-wrap tbody' )[ 0 ];
			let elRepeaterItems = $( '#dmfwc-tab-discounts .dmfwc-repeater-items' )[ 0 ];

			if( 'dmfwc' === DMFWCSortable.page && null === DMFWCSortable.tab && elDiscountsTbody ) {
				DMFWCSortable.discountsTable = DMFWCSortable.initElement( elDiscountsTbody, { draggable: 'tr' } );

				DMFWCSortable.refreshDiscountsTable();
			}

			if( 'dmfwc' === DMFWCSortable.page && 'edit-discount' === DMFWCSortable.tab && elRepeaterItems ) {
				DMFWCSortable.initElement( elRepeaterItems, { draggable: '.row', onEnd: function() { DMFWCFields.markDirty(); } } );
			}

			DMFWCSortable.initEvents();
		},
		initEvents: function() {
			$( document ).on( 'dragend', '#dmfwc-tab-discounts .pwp-table-wrap tbody', DMFWCSortable.discountsTableSortableStop );
		},
		initElement: function( el, options ) {
			let sortableSettings = {
				handle: '.dmfwc-icon-grip',
				multiDrag: true,
				fallbackTolerance: 3,
			};

			if( 'undefined' !== typeof options ) {
				sortableSettings = $.extend( true, sortableSettings, options );
			}

			return Sortable.create( el, sortableSettings );
		},
		/**
		 * Sets the drag handles' hover text after the rows are loaded.
		 *
		 * A search or status filter shows a scattered subset of the list. Dragging still works there:
		 * the request says the list is filtered, and the server only swaps those rules among the
		 * places they already hold, so no rule outside the result moves.
		 */
		refreshDiscountsTable: function() {
			if( null === DMFWCSortable.discountsTable ) {
				return;
			}

			let elTableWrap = $( '#dmfwc-tab-discounts .pwp-table-wrap' );
			let i18n = DMFWCAdmin[ 'ajaxObj' ][ 'i18n' ];

			elTableWrap.find( '.btn-move' ).attr( 'title', i18n[ 'reorderMove' ] );
		},
		discountsTableSortableStop: function() {
			let elTableWrap = $( '#dmfwc-tab-discounts .pwp-table-wrap' );
			let filtered = '1' === elTableWrap.attr( 'data-reorder_filtered' );

			let offset = parseInt( elTableWrap.attr( 'data-reorder_offset' ), 10 ) || 0;
			let data = {
				action: DMFWCAdmin[ 'ajaxEndpoint' ],
				security: elTableWrap.attr( 'data-menu_order_security' ),
				callback: 'update_discounts_menu_order',
				data: {
					discountIds: [],
					offset: offset,
					filtered: filtered ? 1 : 0,
				},
			}

			$.each( elTableWrap.find( 'tbody tr' ), function() {
				let postId = $( this ).children( '.d-cb' ).attr( 'data-post_id' );

				if( postId ) {
					data[ 'data' ][ 'discountIds' ].push( postId );
				}
			} );

			if( 0 === data[ 'data' ][ 'discountIds' ].length ) {
				return;
			}

			$.post( DMFWCAdmin[ 'ajaxObj' ][ 'ajaxUrl' ], data, function( response ) {
				if( response[ 'success' ] ) {
					$.each( elTableWrap.find( 'tbody tr' ), function( index, element ) {
						$( this ).children( '.d-menu-order' ).text( offset + index + 1 );
					} );
				}
			} );
		},
	}
	
	DMFWCSortable.init();

	/**
	 * AJAX-drives the Discounts list: search, per-page, and pagination all reload the table via
	 * DMFWC_Admin::list_discounts() instead of a full page navigation. Only the <tbody> and
	 * .pwp-table-footer innerHTML are swapped - never the <table> or .pwp-table-wrap themselves -
	 * so DMFWCSortable's drag-reorder binding (bound once to the <tbody> DOM node) keeps working,
	 * since SortableJS reads live DOM children at drag time rather than a cached list.
	 *
	 * Filters are reflected in the URL via history.pushState() so the list stays bookmarkable and
	 * the browser back/forward buttons work, matching the bookmarkable behaviour the GET-based
	 * version had.
	 */
	var DMFWCDiscountsTable = {
		page: DMFWCAdmin[ 'urlParams' ].get( 'page' ),
		tab: DMFWCAdmin[ 'urlParams' ].get( 'tab' ),
		init: function() {
			if( 'dmfwc' !== DMFWCDiscountsTable.page || null !== DMFWCDiscountsTable.tab || ! $( '#dmfwc-tab-discounts .discount-search-form' ).length ) {
				return;
			}

			DMFWCDiscountsTable.search = window.location.search;

			DMFWCDiscountsTable.initEvents();

			window.addEventListener( 'popstate', DMFWCDiscountsTable.popstate );
		},
		initEvents: function() {
			let elDMFWC = $( '.dmfwc-admin-page' );

			elDMFWC.on( 'submit', '.discount-search-form', DMFWCDiscountsTable.searchSubmit );
			elDMFWC.on( 'click', '.pwp-table-footer .pwp-pagination a.page-numbers', DMFWCDiscountsTable.paginationClick );
		},
		state: function() {
			let elForm = $( '.discount-search-form' );
			let params = new URLSearchParams( window.location.search );

			return {
				search: elForm.find( '#discount-search-filter' ).val() || '',
				perPage: parseInt( elForm.find( '#discount-per-page' ).val(), 10 ) || 10,
				paged: parseInt( params.get( 'paged' ), 10 ) || 1,
				status: elForm.find( 'input[name="discount_status"]' ).val() || '',
				};
		},
		searchSubmit: function( e ) {
			e.preventDefault();

			let elBtn = $( this ).find( 'button[type="submit"]' );

			dmfwcButtonLoading( elBtn );

			DMFWCDiscountsTable.load( $.extend( DMFWCDiscountsTable.state(), { paged: 1 } ), true, elBtn );
		},
		paginationClick: function( e ) {
			e.preventDefault();

			let el = $( this );
			let state = DMFWCDiscountsTable.state();
			let paged = state.paged;

			if( el.hasClass( 'next' ) ) {
				paged = paged + 1;
			}
			else if( el.hasClass( 'prev' ) ) {
				paged = paged - 1;
			}
			else {
				paged = parseInt( el.text().replace( /\D/g, '' ), 10 );
			}

			DMFWCDiscountsTable.load( $.extend( state, { paged: paged } ) );
		},
		popstate: function() {
			// Switching tabs only changes the hash, which fires popstate too. The list has nothing to reload then.
			if( window.location.search === DMFWCDiscountsTable.search ) {
				return;
			}

			DMFWCDiscountsTable.search = window.location.search;

			let params = new URLSearchParams( window.location.search );
			let state = {
				search: params.get( 'discount_search' ) || '',
				perPage: parseInt( params.get( 'per_page' ), 10 ) || 10,
				paged: parseInt( params.get( 'paged' ), 10 ) || 1,
				status: params.get( 'discount_status' ) || '',
				};

			$( '#discount-search-filter' ).val( state.search );
			$( '#discount-per-page' ).val( state.perPage );

			DMFWCDiscountsTable.load( state, false );
		},
		load: function( state, pushState, elButton ) {
			state = state || DMFWCDiscountsTable.state();
			pushState = false !== pushState;

			let elTableWrap = $( '#dmfwc-tab-discounts .pwp-table-wrap' );
			let elTable = elTableWrap.children( 'table' );
			let data = {
				action: DMFWCAdmin[ 'ajaxEndpoint' ],
				security: elTableWrap.attr( 'data-list_security' ),
				callback: 'list_discounts',
				data: {
					search: state.search,
					perPage: state.perPage,
					paged: state.paged,
					status: state.status,
					},
			};

			elTable.addClass( 'loading' );

			$.post( DMFWCAdmin[ 'ajaxObj' ][ 'ajaxUrl' ], data, function( response ) {
				elTable.removeClass( 'loading' );

				if( !response[ 'success' ] ) {
					dmfwcShowToast( 'error', response[ 'data' ][ 0 ][ 'message' ] );

					if( elButton ) {
						dmfwcButtonReset( elButton );
					}

					return;
				}

				elTable.children( 'tbody' ).html( response[ 'data' ][ 'rowsHtml' ] );
				elTableWrap.siblings( '.pwp-table-footer' ).html( response[ 'data' ][ 'footerHtml' ] );
				elTableWrap.attr( 'data-reorder_offset', response[ 'data' ][ 'reorderOffset' ] );
				elTableWrap.attr( 'data-reorder_filtered', response[ 'data' ][ 'reorderFiltered' ] );

				DMFWCSortable.refreshDiscountsTable();

				if( elButton ) {
					dmfwcButtonSuccess( elButton );
				}

				if( pushState ) {
					DMFWCDiscountsTable.updateUrl( state );
				}
			} );
		},
		updateUrl: function( state ) {
			let url = new URL( window.location.href );

			if( state.search ) {
				url.searchParams.set( 'discount_search', state.search );
			}
			else {
				url.searchParams.delete( 'discount_search' );
			}

			if( 10 !== state.perPage ) {
				url.searchParams.set( 'per_page', state.perPage );
			}
			else {
				url.searchParams.delete( 'per_page' );
			}

			if( state.status ) {
				url.searchParams.set( 'discount_status', state.status );
			}
			else {
				url.searchParams.delete( 'discount_status' );
			}
			
			if( 1 !== state.paged ) {
			url.searchParams.set( 'paged', state.paged );
			}
			else {
				url.searchParams.delete( 'paged' );
			}

			window.history.pushState( state, '', url.toString() );

			DMFWCDiscountsTable.search = window.location.search;
		},
	}

	DMFWCDiscountsTable.init();

	var DMFWCActions = {
		init: function() {
			let elDMFWC = $( '.dmfwc-admin-page' );
			
			elDMFWC.on( 'click', '#import-discounts', DMFWCActions.Events.importDiscounts );
			elDMFWC.on( 'change', '#dmfwc_import-discounts-file', DMFWCActions.Events.importDiscountsFileChanged );
		},
	}
	
	DMFWCActions.Events = {
		importDiscounts: function( e ) {
			e.preventDefault();

			let el = $( this );
			let elImportResults = $( '.import-results' );
			let elInputFile = $( '#dmfwc_import-discounts-file' );
			let formData = new FormData();

			formData.append( 'file', elInputFile[ 0 ].files[ 0 ] );
			formData.append( 'action', DMFWCAdmin[ 'ajaxEndpoint' ] );
			formData.append( 'security', el.attr( 'data-security' ) );
			formData.append( 'callback', 'import_discounts' );

			el.addClass( 'loading' );

			$.ajax( {
				url: DMFWCAdmin[ 'ajaxObj' ][ 'ajaxUrl' ],
				type: 'POST',
				data: formData,
				processData: false,
				contentType: false,
				success: function( response ) {
					el.removeClass( 'loading' );

					if( response[ 'success' ] ) {
						if( response[ 'data' ][ 'message' ] ) {
							dmfwcShowToast( 'success', response[ 'data' ][ 'message' ] );
						}

						elInputFile.val( '' );
						elInputFile.siblings( '.file-name' ).text( '' );
						elInputFile.siblings( 'label' ).removeClass( 'adminease-success' );
					}
					else {
						if( response[ 'data' ][ 0 ][ 'message' ] ) {
							dmfwcShowToast( 'error', response[ 'data' ][ 0 ][ 'message' ] );
						}
					}
				},
			} );
		},
		importDiscountsFileChanged: function() {
			let el = $( this );
			let elFileName = el.siblings( '.file-name' );
			let elLabel = el.siblings( 'label' );
			let file = el[ 0 ].files[ 0 ];

			if( ! file ) {
				elFileName.text( '' );
				elLabel.removeClass( 'adminease-success adminease-error' );
				return;
			}

			if( '.csv' !== file.name.slice( file.name.lastIndexOf( '.' ) ).toLowerCase() ) {
				elFileName.text( '' );
				elLabel.removeClass( 'adminease-success' ).addClass( 'adminease-error' );
				el.val( '' );
				return;
			}

			elFileName.text( file.name );
			elLabel.removeClass( 'adminease-error' ).addClass( 'adminease-success' );
		},
		licenseBtnClick: function( e ) {
			e.preventDefault();
			
			let el = $( this );
			let elLicenseKey = $( '#dmfwc_license_key' );
			let elLicenseResults = $( '.license-results' );
			let callback = el.attr( 'data-callback' );
			let data = {
				action: DMFWCAdmin[ 'ajaxEndpoint' ],
				security: el.attr( 'data-security' ),
				callback: callback,
				data: {
					licenseKey: elLicenseKey.val(),
				},
			}
			
			if( !elLicenseKey.val() ) {
				dmfwcShowToast( 'error', DMFWCAdmin[ 'ajaxObj' ][ 'i18n' ][ 'licenseKeyEmpty' ] );
				
				return;
			}
			
			el.addClass( 'loading' );
			
			$.post( DMFWCAdmin[ 'ajaxObj' ][ 'ajaxUrl' ], data, function( response ) {
				el.removeClass( 'loading' );
				
				if( response[ 'success' ] ) {
					if( response[ 'data' ][ 'message' ] ) {
						dmfwcShowToast( 'success', response[ 'data' ][ 'message' ] );
					}
				}
				else {
					if( response[ 'data' ][ 0 ][ 'message' ] ) {
						dmfwcShowToast( 'error', response[ 'data' ][ 0 ][ 'message' ] );
					}
				}
				
				setTimeout(
					function() {
						window.location.reload();
					},
					1000,
				);
			} );
		},
	}
	
	DMFWCActions.init();
	
	var DMFWCHelpers = {
		init: function() {
			DMFWCHelpers.Events.init();
		},
		delay: function( callback, ms ) {
			let timer = 0;
			
			return function() {
				const context = this, args = arguments;
				
				clearTimeout( timer );
				
				timer = setTimeout(
					function() {
						callback.apply( context, args );
					},
					ms || 0,
				);
			};
		},
	}
	
	DMFWCHelpers.Events = {
		init: function() {
			$( document ).on( 'keyup', '.dmfwc-admin-page .only-numeric', DMFWCHelpers.Events.onlyNumeric );
			$( document ).on( 'click', '.dmfwc-admin-page .pwp-tabs .pwp-tab.disabled', DMFWCHelpers.Events.disabledNavItem );
		},
		onlyNumeric: function() {
			let el = $( this );
			
			el.val( el.val().replace( /[^0-9.]/g, '' ).replace( /(\..*)\./g, '$1' ) );
		},
		disabledNavItem: function( e ) {
			e.preventDefault();

			let elAlert = $( '.dmfwc-admin-page .pwp-alert-fail' );

			elAlert.addClass( 'tada' );
			
			setTimeout(
				function() {
					elAlert.removeClass( 'tada' );
				},
				1000,
			);
		},
	}
	
	DMFWCHelpers.init();
	
	var DMFWCQuery = {
		queryArgs: {
			el: null,
			method: 'post',
			action: DMFWCAdmin[ 'ajaxEndpoint' ],
			ajaxUrl: DMFWCAdmin[ 'ajaxObj' ][ 'ajaxUrl' ],
			security: '',
			callback: '',
			delayTimer: null,
			queryDelay: 0,
			data: {
				page: 1,
				postsPerPage: 10,
			},
		},
	}
	
	var DMFWCRepeater = {
		init: function() {
			DMFWCRepeater.initEvents();
		},
		initEvents: function() {
			$( document ).on( 'click', '.dmfwc-admin-page .repeater-add', DMFWCRepeater.repeaterAdd );
			$( document ).on( 'click', '.dmfwc-admin-page .repeater-remove', DMFWCRepeater.repeaterRemove );
			$( document ).on( 'click', '.dmfwc-admin-page .repeater-clone', DMFWCRepeater.repeaterClone );
		},
		repeaterAdd: function( e ) {
			e.preventDefault();
			
			let el = $( this );
			let elParentPanel = el.parents( '.pwp-form-card' );
			let elRepeater = elParentPanel.find( '.dmfwc-repeater' );
			let elRepeaterTemplate = elParentPanel.find( '.dmfwc-repeater-template' );
			let elRepeaterItems = elRepeater.find( '.dmfwc-repeater-items' );
			let elRepeaterItemClone = elRepeaterTemplate.clone();
			
			elRepeaterItemClone.removeClass( 'dmfwc-repeater-template' ).addClass( 'repeater-item' );
			elRepeaterItems.append( elRepeaterItemClone );
			
			$.each( elRepeaterItemClone.find( 'select' ), function() {
				$( this ).trigger( 'change' );
			} );
			
			DMFWCSortable.initElement( elRepeaterItems[ 0 ], { draggable: '.row', onEnd: function() { DMFWCFields.markDirty(); } } );
		},
		repeaterRemove: function( e ) {
			e.preventDefault();
			
			let el = $( this );
			let elRepeaterItem = el.closest( '.repeater-item' );
			
			elRepeaterItem.addClass( 'fadeInDown' );
			
			setTimeout(
				function() {
					elRepeaterItem.remove();

					DMFWCFields.Events.actionExcludeSync();
				},
				300,
			);
		},
		repeaterClone: function( e ) {
			e.preventDefault();
			
			let el = $( this );
			let elRepeaterItem = el.closest( '.repeater-item' );
			let elRepeaterItemClone = elRepeaterItem.clone();
			let elRepeaterItemCloneSelect = elRepeaterItem.find( 'select' );
			
			elRepeaterItem.after( elRepeaterItemClone );
			
			elRepeaterItemCloneSelect.each( function( i ) {
				elRepeaterItemClone.find( 'select' ).eq( i ).val( $( this ).val() );
			} );
		},
	}
	
	DMFWCRepeater.init();
	
	var DMFWCTabs = {
		init: function() {
			DMFWCTabs.initEvents();
		},
		initEvents: function() {
			$( document ).on( 'click', '.dmfwc-admin-page .pwp-settings-nav-btn[data-step]', DMFWCTabs.Events.steps );
			$( document ).on( 'click', '.dmfwc-admin-page .tabs .btn-prev', DMFWCTabs.Events.buttonsPrev );
			$( document ).on( 'click', '.dmfwc-admin-page .tabs .btn-next', DMFWCTabs.Events.buttonsNext );
		},
	}
	
	DMFWCTabs.Events = {
		steps: function( e ) {
			e.preventDefault();
			
			let el = $( this );
			let tabId = el.attr( 'data-tab' );
			let elParentsNav = el.parents( '.pwp-settings-sidebar' );
			let elTargetTabs = $( '[data-tabs="' + elParentsNav.attr( 'data-tabs' ) + '"]' );

			elTargetTabs.find( '.pwp-settings-nav-btn[data-step]' ).removeClass( 'active' );
			elTargetTabs.find( '.pwp-tab-content' ).removeClass( 'active' );
			
			el.addClass( 'active' );
			elTargetTabs.find( '.pwp-tab-content[data-tab="' + tabId + '"]' ).addClass( 'active' );
			elTargetTabs.find( '.pwp-tab-content[data-tab="' + tabId + '"]' ).find( 'input[type="hidden"]' ).change();
		},
		buttonsPrev: function( e ) {
			e.preventDefault();
			
			let navCurrentStep = parseInt( $( '.dmfwc-admin-page .pwp-settings-nav-btn[data-step].active' ).attr( 'data-step' ) );

			$( '.dmfwc-admin-page .pwp-settings-nav-btn[data-step="' + ( navCurrentStep - 1 ) + '"]' ).trigger( 'click' );
		},
		buttonsNext: function( e ) {
			e.preventDefault();
			
			let navCurrentStep = parseInt( $( '.dmfwc-admin-page .pwp-settings-nav-btn[data-step].active' ).attr( 'data-step' ) );

			$( '.dmfwc-admin-page .pwp-settings-nav-btn[data-step="' + ( navCurrentStep + 1 ) + '"]' ).trigger( 'click' );
		},
	}
	
	DMFWCTabs.init();
	
	var DMFWCToggles = {
		init: function() {
			DMFWCToggles.initEvents();
			
		},
		initEvents: function() {
			$( document ).on( 'click', '.dmfwc-admin-page .toggle', DMFWCToggles.Events.toggleClicked );
		},
	}
	
	DMFWCToggles.Events = {
		toggleClicked: function( e ) {
			e.preventDefault();
			
			let el = $( this );
			let elTarget = $( '.toggle-content[data-target="' + el.attr( 'data-target' ) + '"]' );
			
			if ( el.find( '.dmfwc-icon-plus' ).length ) {
			el.find( '.dmfwc-icon-plus' ).replaceWith( DMFWC_ICONS.minus );
		} else {
			el.find( '.dmfwc-icon-minus' ).replaceWith( DMFWC_ICONS.plus );
		}
			elTarget.toggleClass( 'active' );
		},
	}
	
	DMFWCToggles.init();
	
	var DMFWCDatepickers = {
		datepickerDefaultOptions: {
			enableTime: true,
			altInput: false,
			altFormat: DMFWCAdmin[ 'ajaxObj' ][ 'dateFormat' ],
			dateFormat: 'Y-m-d H:i',
			locale: {
				firstDayOfWeek: DMFWCAdmin[ 'ajaxObj' ][ 'startOfWeek' ],
			},
			onChange: function() {
				DMFWCFields.markDirty();
			},
		},
		init: function() {
			DMFWCDatepickers.initEvents();
		},
		initEvents: function() {
			DMFWCDatepickers.initDatepickers();
			
			$( '[name="dmfwc_discount_start_date"]' ).on( 'change', function() {
				$( '[name="dmfwc_discount_end_date"]' ).get( 0 )._flatpickr.set( 'minDate', $( this ).val() );
			} );
		},
		initDatepickers: function() {
			let flatpickrs = $( '.flatpickr' );
			
			if( 0 === flatpickrs.length ) {
				return;
			}
			
			flatpickrs.each( function() {
				let el = $( this );
				let datepickerOptions = DMFWCDatepickers[ 'datepickerDefaultOptions' ];
				
				if( el.attr( 'data-min-date' ) ) {
					datepickerOptions[ 'minDate' ] = el.attr( 'data-min-date' );
				}
				
				el.flatpickr( datepickerOptions );
			} );
		},
	}
	
	DMFWCDatepickers.init();
	
	var DMFWCFields = {
		/** True once the user changed the rule form and has not saved it yet. */
		isDirty: false,
		/** Counts changes, so a save only clears the flag when nothing changed while it was in flight. */
		changeSeq: 0,
		markDirty: function() {
			DMFWCFields.isDirty = true;
			DMFWCFields.changeSeq++;
		},
		init: function() {
			DMFWCFields.initEvents();
			DMFWCFields.restoreSettingsSidebarPanel();

			$( '#save-discount-submit' ).removeAttr( 'disabled' );
			$( '#save-and-activate-discount-submit' ).removeAttr( 'disabled' );

			if( 'edit-discount' === DMFWCAdmin[ 'urlParams' ].get( 'tab' ) ) {
				DMFWCFields.populateDiscountFields();
			}
		},
		initEvents: function() {
			let elDMFWC = $( '.dmfwc-admin-page' );
			
			elDMFWC.on( 'keyup', 'input[type="search"]:not(.dmfwc-pro-field):not(.dmfwc-list-search)', DMFWCFields.Events.searchKeyup );
			elDMFWC.on( 'keydown', 'input[type="search"]:not(.dmfwc-list-search)', DMFWCFields.Events.searchKeydown );
			elDMFWC.on( 'focus', 'input[type="search"]', DMFWCFields.Events.searchFocus );
			elDMFWC.on( 'search', 'input[type="search"]', DMFWCFields.Events.searchSearch );
			elDMFWC.on( 'click', DMFWCFields.Events.clickNotSearchResults );
			$( document ).on( 'click', '.pwp-field-group .search-results li', DMFWCFields.Events.searchResultItemClick );
			elDMFWC.on( 'click', '.pwp-field-group .selected-values', DMFWCFields.Events.selectedValuesClick );
			elDMFWC.on( 'click', '.selected-values .selected-value .item-remove', DMFWCFields.Events.selectedValueItemRemoveClick );
			elDMFWC.on( 'click', '.search-results a.page-numbers', DMFWCFields.Events.pageNumbersClick );
			elDMFWC.on( 'click', '.show-all-results', DMFWCFields.Events.showAllResultsClick );
			elDMFWC.on( 'click', '.select-all-results', DMFWCFields.Events.selectAllResultsClick );
			elDMFWC.on( 'keyup', '.go-to-page input[type="text"]', DMFWCFields.Events.goToPageKeyup );
			elDMFWC.on( 'change', '.pwp-field-group .posts-per-page', DMFWCFields.Events.postsPerPageChanged );
			elDMFWC.on( 'click', '.pwp-field-group input[type="checkbox"]', DMFWCFields.Events.checkboxChanged );
			elDMFWC.on( 'click', '#cb-all', DMFWCFields.Events.cbAllClick );
			elDMFWC.on( 'change', '.pwp-field-group [name="dmfwc_discount_actions[]"]', DMFWCFields.Events.discountActionsChanged );
			elDMFWC.on( 'change', '.pwp-field-group [name="dmfwc_discount_actions_target_type[]"]', DMFWCFields.Events.actionTargetTypeChanged );
			elDMFWC.on( 'change', '.pwp-field-group [name="dmfwc_discount_conditions[]"]', DMFWCFields.Events.discountConditionsChanged );
			elDMFWC.on( 'change', '.dmfwc-bogo-tier-type', DMFWCFields.Events.bogoTierTypeChanged );
			elDMFWC.on( 'change keyup', '.dmfwc-field-error', DMFWCFields.Events.fieldErrorChanged );
			elDMFWC.on( 'click', '.dmfwc-tester-run', DMFWCFields.Events.ruleTesterRunClick );
			elDMFWC.on( 'click', '.dmfwc-checker-run', DMFWCFields.Events.ruleCheckerRunClick );
			elDMFWC.on( 'click', '#save-discount-submit', DMFWCFields.Events.saveDiscountSubmitClick );
			elDMFWC.on( 'click', '#save-and-activate-discount-submit', DMFWCFields.Events.saveDiscountSubmitClick );
			elDMFWC.on( 'click', '#dmfwc-inactive-modal [data-dmfwc_modal_action]', DMFWCFields.Events.inactiveModalActionClick );
			elDMFWC.on( 'keydown', '#dmfwc-inactive-modal', DMFWCFields.Events.inactiveModalKeydown );
			elDMFWC.on( 'click', '.btn-actions[data-action="delete"], .btn-actions[data-action="restore"]', DMFWCFields.Events.discountsDeleteButtonClick );
			elDMFWC.on( 'click', '.btn-actions[data-action="duplicate"]', DMFWCFields.Events.discountsDuplicateButtonClick );
			elDMFWC.on( 'click', '.dmfwc-reset-usage', DMFWCFields.Events.resetUsageButtonClick );
			elDMFWC.on( 'change', '#discount-per-page', DMFWCFields.Events.discountsPerPageChanged );
			elDMFWC.on( 'change', '.dmfwc-rule-toggle', DMFWCFields.Events.discountToggleChange );
			elDMFWC.on( 'change', '.discounts-bulk-actions', DMFWCFields.Events.discountsBulkActionsChanged );
			elDMFWC.on( 'click', '#btn-discounts-bulk-actions', DMFWCFields.Events.btnDiscountsBulkActionsClick );
			elDMFWC.on( 'click', '[data-panel_toggle="true"]', DMFWCFields.Events.panelToggle );
			elDMFWC.on( 'click', '.pwp-settings-nav-btn[data-settings-panel]', DMFWCFields.Events.settingsSidebarNavClick );
			elDMFWC.on( 'click', '#dmfwc-settings-submit', DMFWCFields.Events.settingsSubmitClick );
			elDMFWC.on( 'input focus', '.dmfwc-autogrow', DMFWCFields.Events.autogrowInput );
			elDMFWC.on( 'change input', '.dmfwc-form-advanced :input', DMFWCFields.refreshAdvancedCount );

			// Warn before leaving the rule editor with unsaved changes. Only real user events count:
			// populateDiscountFields() fires synthetic ones while it fills the form.
			elDMFWC.on( 'input change', '#add-discount :input:not([type="search"]), #edit-discount :input:not([type="search"])', DMFWCFields.Events.formInputChanged );
			elDMFWC.on( 'click', '#add-discount .repeater-add, #add-discount .repeater-remove, #add-discount .repeater-clone, #add-discount .select-all-results, #add-discount .search-results li[data-post_id], #add-discount .item-remove, #edit-discount .repeater-add, #edit-discount .repeater-remove, #edit-discount .repeater-clone, #edit-discount .select-all-results, #edit-discount .search-results li[data-post_id], #edit-discount .item-remove', DMFWCFields.Events.formClickChanged );
			// Add-ons that set values with .val().trigger( 'change' ) can flag a change explicitly.
			$( 'body' ).on( 'dmfwc_form_dirty', DMFWCFields.markDirty );
			$( window ).on( 'beforeunload', DMFWCFields.Events.beforeUnload );

			// toggle does not bubble, so it cannot be delegated.
			$( '.dmfwc-form-advanced' ).on( 'toggle', DMFWCFields.Events.advancedToggle );
		},
		populateDiscountFields: function() {
			let elForm = $( '#edit-discount' );
			let data = {
				action: DMFWCAdmin[ 'ajaxEndpoint' ],
				security: elForm.attr( 'data-populate_security' ),
				callback: 'populate_discount_fields',
				data: {
					discountId: elForm.attr( 'data-post_id' ),
				},
			}
			
			elForm.addClass( 'loading' );
			
			$.post( DMFWCAdmin[ 'ajaxObj' ][ 'ajaxUrl' ], data, function( response ) {
				let responseData = response[ 'data' ];
				
				if( 'undefined' !== typeof responseData[ 0 ] && '' !== responseData[ 0 ][ 'message' ] ) {
					dmfwcShowToast( 'error', responseData[ 0 ][ 'message' ] );
					
					return;
				}
				
				$( 'body' ).trigger( 'dmfwc_populate_fields', [responseData] );
				
				elForm.removeClass( 'loading' );
				
				if( 'undefined' !== typeof responseData ) {
					$.each( responseData, function( key, value ) {
						switch( key ) {
							case 'dmfwc_discount_activated':
							case 'dmfwc_discount_display_on_single_product_pages':
							case 'dmfwc_discount_display_on_product_archives':
							case 'dmfwc_discount_display_on_cart':
							case 'dmfwc_discount_display_on_checkout':
							case 'dmfwc_discount_display_bulk_table':
							case 'dmfwc_discount_display_action_as_cart_item_meta':
							case 'dmfwc_discount_display_action_as_order_meta':
							case 'dmfwc_discount_display_meta_show_label':
							case 'dmfwc_discount_display_spend_more': {
								let val = parseInt( value );

								if( 1 === val ) {
									$( '[name="' + key + '"]' ).val( val );
									$( '[id="' + key + '"]' ).val( val ).attr( 'checked', 'checked' );
								}
								else {
									$( '[name="' + key + '"]' ).val( 0 );
									$( '[id="' + key + '"]' ).val( 0 ).removeAttr( 'checked' );
								}

								break;
							}
							case 'dmfwc_discount_display_meta_label':
							case 'dmfwc_discount_display_meta_source':
							case 'dmfwc_discount_display_meta_custom_text':
							case 'dmfwc_discount_display_spend_more_text': {
								$( '[name="' + key + '"]' ).val( value );

								break;
							}
							case 'post_title': {
								$( '[name="dmfwc_' + key + '"]' ).val( value );

								break;
							}
							case 'post_content': {
								$( '[name="dmfwc_' + key + '"]' ).val( value );

								break;
							}
							case 'dmfwc_discount_notes': {
								$( '[name="dmfwc_discount_notes"]' ).val( value );

								break;
							}
							case 'dmfwc_discount_actions_exclude_products': {
								DMFWCFields.Events.actionExcludeRestore( value );

								break;
							}
							case 'dmfwc_discount_include_subcategories':
							case 'dmfwc_discount_stop_processing':
							case 'dmfwc_discount_block_coupons':
							case 'dmfwc_discount_bogo_repeat': {
								let flagVal = parseInt( value );

								if ( 1 === flagVal ) {
									$( '[name="' + key + '"]' ).val( 1 );
									$( '[id="' + key + '"]' ).val( 1 ).attr( 'checked', 'checked' );
								}
								else {
									$( '[name="' + key + '"]' ).val( 0 );
									$( '[id="' + key + '"]' ).val( 0 ).removeAttr( 'checked' );
								}

								break;
							}
							case 'dmfwc_discount_on_sale_products': {
								$( '[name="dmfwc_discount_on_sale_products"]' ).val( value );

								break;
							}
							case 'dmfwc_discount_conditions_logic': {
								$( '[name="dmfwc_discount_conditions_logic"]' ).val( value );

								break;
							}
							case 'dmfwc_discount_start_date':
							case 'dmfwc_discount_end_date': {
								$( '[name="' + key + '"]' )[ 0 ]._flatpickr.setDate( value );

								break;
							}
							case 'dmfwc_discount_menu_order':
							case 'dmfwc_discount_max_discount':
							case 'dmfwc_discount_min_price':
							case 'dmfwc_discount_max_units':
							case 'dmfwc_discount_usage_limit':
							case 'dmfwc_discount_amount': {
								// A filled in value arrives as a string, an empty one as a one item array.
								$( '[name="' + key + '"]' ).val( Array.isArray( value ) ? value[ 0 ] : value );

								break;
							}
							case 'dmfwc_discount_actions': {
								$.each( value, function( _key, _value ) {
									if( 0 === _key ) {
										return;
									}

									let row = $( '[data-tab="actions"] .dmfwc-repeater-items > .row:nth-of-type(' + _key + ')' );

									if( 0 === row.length ) {
										$( '[data-tab="actions"] .repeater-add' ).trigger( 'click' );

										row = $( '[data-tab="actions"] .dmfwc-repeater-items > .row:nth-of-type(' + _key + ')' );
									}

									row.find( '[name="dmfwc_discount_actions[]"]' ).val( _value ).trigger( 'change' );
									
									if( 'product-percentage' === _value || 'product-fixed' === _value || 'product-price' === _value ) {
										DMFWCFields.Events.actionTargetRestore( row, _key, responseData );
										
										row.find( '[name="dmfwc_discount_actions_amount[]"]' ).val( responseData[ 'dmfwc_discount_actions_amount' ][ _key ] );
									}
									else if( 'cart-percentage-subtotal' === _value || 'cart-fixed-subtotal' === _value || 'cart-percentage-total' === _value || 'cart-fixed-total' === _value ) {
										row.find( '[name="dmfwc_discount_actions_amount[]"]' ).val( responseData[ 'dmfwc_discount_actions_amount' ][ _key ] );
									}
									else if( 'bogo-percentage' === _value ) {
										row.find( '[name="dmfwc_discount_actions_amount[]"]' ).val( responseData[ 'dmfwc_discount_actions_amount' ][ _key ] );
										row.find( '[name="dmfwc_discount_actions_bogo_quantity[]"]' ).val( responseData[ 'dmfwc_discount_actions_bogo_quantity' ][ _key ] );

										DMFWCFields.Events.actionTargetRestore( row, _key, responseData );
									}
									else if( 'bundle-price' === _value ) {
										row.find( '[name="dmfwc_discount_actions_amount[]"]' ).val( responseData[ 'dmfwc_discount_actions_amount' ][ _key ] );
										row.find( '[name="dmfwc_discount_actions_bogo_quantity[]"]' ).val( responseData[ 'dmfwc_discount_actions_bogo_quantity' ][ _key ] );
										row.find( '[name="dmfwc_discount_actions_bundle_units[]"]' ).val( ( responseData[ 'dmfwc_discount_actions_bundle_units' ] || {} )[ _key ] || 'cheapest' );

										DMFWCFields.Events.actionTargetRestore( row, _key, responseData );
									}
									else if( 'bogo-tiered' === _value ) {
										let elBogoTiersRepeater = row.find( '.dmfwc-bogo-tiers-repeater' );
										let elBogoTierTemplate = elBogoTiersRepeater.find( '.dmfwc-bogo-tier-template' );

										let tierQtys = ( responseData[ 'dmfwc_discount_actions_bogo_tier_qty' ] || {} )[ _key ] || [];
										let tierAmounts = ( responseData[ 'dmfwc_discount_actions_bogo_tier_amount' ] || {} )[ _key ] || [];
										let bogoTierTypes = ( responseData[ 'dmfwc_discount_actions_bogo_tier_type' ] || {} )[ _key ] || [];

										$.each( tierQtys, function( __tierKey, __qty ) {
											if( '' === __qty || undefined === __qty || null === __qty ) {
												return true;
											}

											let $clone = elBogoTierTemplate.clone();

											$clone.removeClass( 'dmfwc-bogo-tier-template' );
											$clone.find( '.dmfwc-bogo-tier-qty' ).val( __qty );
											$clone.find( '.dmfwc-bogo-tier-type' ).val( bogoTierTypes[ __tierKey ] || 'percentage' );
											$clone.find( '.dmfwc-bogo-tier-amount' ).val( tierAmounts[ __tierKey ] );
											$clone.appendTo( elBogoTiersRepeater );

											DMFWCFields.Events.bogoTierTypeSync( $clone.find( '.dmfwc-bogo-tier-type' ) );
										} );

										DMFWCFields.Events.actionTargetRestore( row, _key, responseData );
									}
									else if( 'product-tiered' === _value ) {
										let elTiersRepeater = row.find( '.dmfwc-tiers-repeater' );
										let elTierTemplate = elTiersRepeater.find( '.dmfwc-tier-template' );

										let tierMinQtys = ( responseData[ 'dmfwc_discount_actions_tier_min_qty' ] || {} )[ _key ] || [];
										let tierTypes = ( responseData[ 'dmfwc_discount_actions_tier_type' ] || {} )[ _key ] || [];
										let tierAmounts = ( responseData[ 'dmfwc_discount_actions_tier_amount' ] || {} )[ _key ] || [];

										$.each( tierMinQtys, function( __tierKey, __minQty ) {
											if( '' === __minQty || undefined === __minQty || null === __minQty ) {
												return true;
											}

											let $clone = elTierTemplate.clone();

											$clone.removeClass( 'dmfwc-tier-template' );
											$clone.find( '.dmfwc-tier-min-qty' ).val( __minQty );
											$clone.find( '.dmfwc-tier-type' ).val( tierTypes[ __tierKey ] || 'percentage' );
											$clone.find( '.dmfwc-tier-amount' ).val( tierAmounts[ __tierKey ] );
											$clone.appendTo( elTiersRepeater );
										} );

										row.find( '[name="dmfwc_discount_actions_tier_count[]"]' ).val( ( responseData[ 'dmfwc_discount_actions_tier_count' ] || {} )[ _key ] || 'line' );

										DMFWCFields.Events.actionTargetRestore( row, _key, responseData );
									}
									else if( 'free-shipping' === _value || 'shipping-flat' === _value ) {
										let elShippingFormGroup = row.find( '[name="dmfwc_discount_actions_shipping_methods[]"]' ).closest( '.pwp-field-group' );
										let shippingSelectedValues = ( responseData[ 'dmfwc_discount_actions_shipping_methods' ] || {} )[ _key ] || [];

										$.each( shippingSelectedValues, function( __key, __value ) {
											DMFWCFields.Events.searchUpdateValues( elShippingFormGroup, __value[ 'key' ], 'add' );
											DMFWCFields.Events.searchUpdateSelectedValues( elShippingFormGroup, __value[ 'key' ], 'add', __value[ 'value' ] );
										} );

										if( 'shipping-flat' === _value ) {
											row.find( '[name="dmfwc_discount_actions_amount[]"]' ).val( responseData[ 'dmfwc_discount_actions_amount' ][ _key ] );
										}
									}
								} );

								break;
							}
							case 'dmfwc_discount_conditions': {
								$.each( value, function( _key, _value ) {
									if( 0 === _key ) {
										return;
									}

									let row = $( '[data-tab="conditions"] .dmfwc-repeater-items > .row:nth-of-type(' + _key + ')' );

									if( 0 === row.length ) {
										$( '[data-tab="conditions"] .repeater-add' ).trigger( 'click' );

										row = $( '[data-tab="conditions"] .dmfwc-repeater-items > .row:nth-of-type(' + _key + ')' );
									}

									let elConditionSelect = row.find( '[name="dmfwc_discount_conditions[]"]' );

									elConditionSelect.val( _value );

									if( _value && 0 === elConditionSelect.find( 'option' ).filter( function() { return this.value === _value; } ).length ) {
										// The saved type is not offered now (a PRO condition while PRO is off): show it greyed out, so the empty field is explained. The option stays enabled so the row keeps posting its type and the other rows stay aligned.
										let label = String( _value ).replace( /-/g, ' ' );

										label = label.charAt( 0 ).toUpperCase() + label.slice( 1 );

										elConditionSelect.append( $( '<option>' ).val( _value ).text( label + ' (PRO)' ).css( 'color', '#8c8f94' ) ).val( _value );
									}

									elConditionSelect.trigger( 'change' );
									
									if( 'products' === _value ) {
										let elFormGroup = row.find( '[name="dmfwc_discount_conditions_products[]"]' ).closest( '.pwp-field-group' );

										let selectedValues = responseData[ 'dmfwc_discount_conditions_products' ][ _key ];
										
										$.each( selectedValues, function( __key, __value ) {
											DMFWCFields.Events.searchUpdateValues( elFormGroup, __key, 'add' );
											DMFWCFields.Events.searchUpdateSelectedValues( elFormGroup, __key, 'add', __value );
										} );
										
										row.find( '[name="dmfwc_discount_conditions_include_exclude[]"]' ).val( responseData[ 'dmfwc_discount_conditions_include_exclude' ][ _key ] );
										row.find( '[name="dmfwc_discount_conditions_match_mode[]"]' ).val( ( responseData[ 'dmfwc_discount_conditions_match_mode' ] || {} )[ _key ] || 'all' );
									}
									else if( 'product-category' === _value ) {
										let elFormGroup = row.find( '[name="dmfwc_discount_conditions_product_categories[]"]' ).closest( '.pwp-field-group' );
										let selectedValues = responseData[ 'dmfwc_discount_conditions_product_categories' ][ _key ];
										
										$.each( selectedValues, function( __key, __value ) {
											let newKey = Object.keys( __value );
											let newValue = Object.values( __value );
											let returnValue = '(' + newKey + ') ' + newValue;
											
											DMFWCFields.Events.searchUpdateValues( elFormGroup, newKey, 'add' );
											DMFWCFields.Events.searchUpdateSelectedValues( elFormGroup, newKey, 'add', returnValue );
										} );
										
										row.find( '[name="dmfwc_discount_conditions_include_exclude[]"]' ).val( responseData[ 'dmfwc_discount_conditions_include_exclude' ][ _key ] );
										row.find( '[name="dmfwc_discount_conditions_match_mode[]"]' ).val( ( responseData[ 'dmfwc_discount_conditions_match_mode' ] || {} )[ _key ] || 'all' );
									}
									else if( 'product-tag' === _value ) {
										let elFormGroup = row.find( '[name="dmfwc_discount_conditions_product_tags[]"]' ).closest( '.pwp-field-group' );
										let selectedValues = responseData[ 'dmfwc_discount_conditions_product_tags' ][ _key ];
										
										$.each( selectedValues, function( __key, __value ) {
											let newKey = Object.keys( __value );
											let newValue = Object.values( __value );
											let returnValue = '(' + newKey + ') ' + newValue;
											
											DMFWCFields.Events.searchUpdateValues( elFormGroup, newKey, 'add' );
											DMFWCFields.Events.searchUpdateSelectedValues( elFormGroup, newKey, 'add', returnValue );
										} );
										
										row.find( '[name="dmfwc_discount_conditions_include_exclude[]"]' ).val( responseData[ 'dmfwc_discount_conditions_include_exclude' ][ _key ] );
										row.find( '[name="dmfwc_discount_conditions_match_mode[]"]' ).val( ( responseData[ 'dmfwc_discount_conditions_match_mode' ] || {} )[ _key ] || 'all' );
									}
									else if( 'cart-subtotal' === _value ) {
										row.find( '[name="dmfwc_discount_conditions_cart_subtotal_value[]"]' ).val( responseData[ 'dmfwc_discount_conditions_cart_subtotal_value' ][ _key ] );
										row.find( '[name="dmfwc_discount_conditions_cart_subtotal_operator[]"]' ).val( responseData[ 'dmfwc_discount_conditions_cart_subtotal_operator' ][ _key ] );
									}
									else if( 'cart-total' === _value ) {
										row.find( '[name="dmfwc_discount_conditions_cart_total_value[]"]' ).val( responseData[ 'dmfwc_discount_conditions_cart_total_value' ][ _key ] );
										row.find( '[name="dmfwc_discount_conditions_cart_total_operator[]"]' ).val( responseData[ 'dmfwc_discount_conditions_cart_total_operator' ][ _key ] );
									}
									else if( 'cart-quantity' === _value ) {
										row.find( '[name="dmfwc_discount_conditions_cart_quantity_value[]"]' ).val( responseData[ 'dmfwc_discount_conditions_cart_quantity_value' ][ _key ] );
										row.find( '[name="dmfwc_discount_conditions_cart_quantity_operator[]"]' ).val( responseData[ 'dmfwc_discount_conditions_cart_quantity_operator' ][ _key ] );
									}
									else if( 'cart-distinct-items' === _value ) {
										row.find( '[name="dmfwc_discount_conditions_cart_distinct_items_value[]"]' ).val( responseData[ 'dmfwc_discount_conditions_cart_distinct_items_value' ][ _key ] );
										row.find( '[name="dmfwc_discount_conditions_cart_distinct_items_operator[]"]' ).val( responseData[ 'dmfwc_discount_conditions_cart_distinct_items_operator' ][ _key ] );
									}
									else if( 'url-query-param' === _value || 'url-landing' === _value || 'url-visited' === _value || 'url-referrer' === _value ) {
										row.find( '[name="dmfwc_discount_conditions_url_operator[]"]' ).val( responseData[ 'dmfwc_discount_conditions_url_operator' ][ _key ] );
										row.find( '[name="dmfwc_discount_conditions_url_value[]"]' ).val( responseData[ 'dmfwc_discount_conditions_url_value' ][ _key ] );
										row.find( '[name="dmfwc_discount_conditions_url_param[]"]' ).val( responseData[ 'dmfwc_discount_conditions_url_param' ][ _key ] );
									}
									else if( 'user-logged-in' === _value ) {
										row.find( '[name="dmfwc_discount_conditions_include_exclude[]"]' ).val( responseData[ 'dmfwc_discount_conditions_include_exclude' ][ _key ] );
										row.find( '[name="dmfwc_discount_conditions_user_login_status[]"]' ).val( ( responseData[ 'dmfwc_discount_conditions_user_login_status' ] || {} )[ _key ] || 'logged-in' );
									}
								} );
								
								break;
							}
						}
					} );
				}
				
				DMFWCFields.refreshAdvancedCount();
				DMFWCFields.autogrow( $( '.dmfwc-autogrow' ) );

				$( 'body' ).trigger( 'dmfwc_populate_fields_done', [responseData] );
			} );
		},
		/**
		 * Shows how many fields in the General tab's Advanced section differ from their defaults.
		 *
		 * Advanced starts closed, so without the count a setting changed in there would be out of
		 * sight. A field counts when a select holds a value, a checkbox is on, or a text field is
		 * filled, which also covers fields an add-on puts in the section.
		 */
		refreshAdvancedCount: function() {
			let elSection = $( '.dmfwc-form-advanced' );

			if( 0 === elSection.length ) {
				return;
			}

			let count = 0;

			elSection.find( '.dmfwc-form-section-body .pwp-field-group' ).each( function() {
				let elGroup = $( this );
				let elCheckbox = elGroup.find( 'input[type="checkbox"]' );

				if( elCheckbox.length > 0 ) {
					count += elCheckbox.is( ':checked' ) ? 1 : 0;

					return;
				}

				let elField = elGroup.find( 'select, textarea, input[type="text"]' ).first();

				if( elField.length > 0 && '' !== String( elField.val() || '' ).trim() ) {
					count++;
				}
			} );

			let elCount = elSection.find( '.dmfwc-form-advanced-count' );

			if( 0 === count ) {
				elCount.attr( 'hidden', 'hidden' ).text( '' );

				return;
			}

			elCount.removeAttr( 'hidden' ).text( DMFWCAdmin[ 'ajaxObj' ][ 'i18n' ][ 'advancedChanged' ].replace( '%d', count ) );
		},
		/**
		 * Fits a text box to its content.
		 *
		 * A box that is not on screen measures zero, so it is left alone until it is shown.
		 */
		autogrow: function( elTextareas ) {
			elTextareas.each( function() {
				if( 0 === this.scrollHeight ) {
					return;
				}

				this.style.height = 'auto';
				this.style.height = ( this.scrollHeight + this.offsetHeight - this.clientHeight ) + 'px';
			} );
		},
		restoreSettingsSidebarPanel: function() {
			let location = DMFWCPageTabs.fromHash();

			if( '' === location.panel ) {
				return;
			}

			DMFWCPageTabs.openSidebarPanel( location.tab, location.panel );
		},
		/**
		 * Posts the discount form. Split out of saveDiscountSubmitClick so the
		 * inactive-discount modal can run the same save after confirmation.
		 */
		saveDiscount: function( el ) {
			let elForm = el.closest( 'form' );
			let elErrors = elForm.find( '.errors' );

			el.addClass( 'loading' ).attr( 'disabled', 'disabled' );
			elErrors.empty();
			DMFWCFields.clearSaveErrors( elForm );

			elForm.find( '[name="dmfwc_discount_actions[]"]' ).each( function( index ) {
				let elActionRow = $( this ).closest( '.row' );

				elActionRow.find( '.dmfwc-tier-min-qty' ).attr( 'name', 'dmfwc_discount_actions_tier_min_qty[' + index + '][]' );
				elActionRow.find( '.dmfwc-tier-type' ).attr( 'name', 'dmfwc_discount_actions_tier_type[' + index + '][]' );
				elActionRow.find( '.dmfwc-tier-amount' ).attr( 'name', 'dmfwc_discount_actions_tier_amount[' + index + '][]' );
				elActionRow.find( '.dmfwc-bogo-tier-qty' ).attr( 'name', 'dmfwc_discount_actions_bogo_tier_qty[' + index + '][]' );
				elActionRow.find( '.dmfwc-bogo-tier-type' ).attr( 'name', 'dmfwc_discount_actions_bogo_tier_type[' + index + '][]' );
				elActionRow.find( '.dmfwc-bogo-tier-amount' ).attr( 'name', 'dmfwc_discount_actions_bogo_tier_amount[' + index + '][]' );
			} );

			let seq = DMFWCFields.changeSeq;
			let data = {
				action: DMFWCAdmin[ 'ajaxEndpoint' ],
				security: $( '#save-discount-security' ).val(),
				callback: 'save_discount',
				data: {
					postId: elForm.attr( 'data-post_id' ),
					formData: elForm.serialize(),
				},
			}

			$.post( DMFWCAdmin[ 'ajaxObj' ][ 'ajaxUrl' ], data, function( response ) {
				el.removeClass( 'loading' ).removeAttr( 'disabled' );

				if( response[ 'success' ] ) {
					elForm.attr( 'data-post_id', response[ 'data' ][ 'postId' ] );

					if( seq === DMFWCFields.changeSeq ) {
						DMFWCFields.isDirty = false;
					}

					dmfwcShowToast( 'success', response[ 'data' ][ 'message' ] );

					setTimeout(
						function() {
							if( window.location.href.indexOf( 'tab=add-discount' ) > -1 ) {
								window.location.href = window.location.href.replace( 'tab=add-discount', '' );
							}
						},
						1500,
					);
				}
				else {
					DMFWCFields.showSaveErrors( elForm, response[ 'data' ][ 0 ] );
				}
			} );
		},
		/**
		 * Removes the marks left by a previous save attempt.
		 */
		clearSaveErrors: function( elForm ) {
			elForm.find( '.dmfwc-field-error' ).removeClass( 'dmfwc-field-error' );
			elForm.find( '.dmfwc-field-error-msg' ).remove();
		},
		/**
		 * Marks every field the save rejected and opens the step holding the first one.
		 *
		 * The rule editor is four steps deep with a repeater on two of them, so a single message
		 * in the corner of the screen does not say enough to act on. The server answers with the
		 * step, the row and the field name behind each failure, which is enough to put the text
		 * next to the field it belongs to and take the user straight there.
		 */
		showSaveErrors: function( elForm, error ) {
			let errors = error[ 'errors' ] || [];
			let i18n = DMFWCAdmin[ 'ajaxObj' ][ 'i18n' ];

			if( 0 === errors.length ) {
				dmfwcShowToast( 'error', error[ 'message' ] );

				return;
			}

			let elFirst = null;
			let first = null;

			$.each( errors, function( index, item ) {
				let elField = DMFWCFields.findErrorField( elForm, item );

				if( 0 === elField.length ) {
					return;
				}

				elField.addClass( 'dmfwc-field-error' );
				elField.append( $( '<div class="dmfwc-field-error-msg"></div>' ).text( item[ 'message' ] ) );

				if( null === elFirst ) {
					elFirst = elField;
					first = item;
				}
			} );

			dmfwcShowToast( 'error', ( 1 === errors.length ) ? errors[ 0 ][ 'message' ] : i18n[ 'saveErrorsFound' ] );

			if( null === elFirst ) {
				return;
			}

			$( '.dmfwc-admin-page .pwp-settings-nav-btn[data-tab="' + first[ 'tab' ] + '"]' ).trigger( 'click' );

			elForm.find( '.dmfwc-field-error' ).closest( 'details' ).prop( 'open', true );

			elFirst[ 0 ].scrollIntoView( { behavior: 'smooth', block: 'center' } );

			let elFocus = elFirst.find( 'input:visible, select:visible, textarea:visible' ).first();

			if( elFocus.length > 0 ) {
				elFocus.trigger( 'focus' );
			}
		},
		/**
		 * Resolves one save failure to the field group it happened in.
		 *
		 * Falls back to the repeater row when the field cannot be found, so a failure raised
		 * against a field an add-on renders differently still lands somewhere visible.
		 */
		findErrorField: function( elForm, error ) {
			let elScope = elForm.find( '.pwp-tab-content[data-tab="' + error[ 'tab' ] + '"]' );

			if( error[ 'row' ] > 0 ) {
				elScope = elScope.find( '.dmfwc-repeater-items > .row:nth-of-type(' + error[ 'row' ] + ')' );
			}

			if( 0 === elScope.length ) {
				return $();
			}

			let elField = elScope.find( '[name="' + error[ 'field' ] + '"]' ).closest( '.pwp-field-group' );

			if( 0 === elField.length && error[ 'row' ] > 0 ) {
				return elScope;
			}

			return elField;
		},
		/**
		 * Marks every setting the save refused and opens the panel holding the first one.
		 *
		 * One button saves all five sidebar panels, so a message on its own does not say where
		 * to look. The server answers with the panel and the option name behind each refusal,
		 * which is enough to put the text next to the setting and go straight to it.
		 */
		showSettingsErrors: function( elForm, error ) {
			let errors = error[ 'errors' ] || [];
			let i18n = DMFWCAdmin[ 'ajaxObj' ][ 'i18n' ];

			if( 0 === errors.length ) {
				dmfwcShowToast( 'error', error[ 'message' ] );

				return;
			}

			let elFirst = null;
			let first = null;

			$.each( errors, function( index, item ) {
				let elField = elForm.find( '[name="' + item[ 'field' ] + '"]' ).closest( '.pwp-field-group' );

				if( 0 === elField.length ) {
					return;
				}

				elField.addClass( 'dmfwc-field-error' );
				elField.append( $( '<div class="dmfwc-field-error-msg"></div>' ).text( item[ 'message' ] ) );

				if( null === elFirst ) {
					elFirst = elField;
					first = item;
				}
			} );

			dmfwcShowToast( 'error', ( 1 === errors.length ) ? errors[ 0 ][ 'message' ] : i18n[ 'saveErrorsFound' ] );

			if( null === elFirst ) {
				return;
			}

			$( '.dmfwc-admin-page .pwp-settings-nav-btn[data-settings-panel="' + first[ 'panel' ] + '"]' ).trigger( 'click' );

			elFirst[ 0 ].scrollIntoView( { behavior: 'smooth', block: 'center' } );
		},
		/**
		 * Opens the inactive-discount confirmation modal, remembering the button
		 * that triggered it so the save can be resumed against the same element.
		 */
		openInactiveModal: function( elTrigger ) {
			let elModal = $( '#dmfwc-inactive-modal' );

			elModal.data( 'dmfwcTrigger', elTrigger );
			elModal.addClass( 'is-open' ).attr( 'aria-hidden', 'false' );
			$( 'body' ).addClass( 'pwp-modal-open' );
			elModal.find( '[data-dmfwc_modal_action="activate"]' ).trigger( 'focus' );
		},
		/**
		 * Closes the inactive-discount modal and returns the button that opened it.
		 */
		closeInactiveModal: function() {
			let elModal = $( '#dmfwc-inactive-modal' );

			elModal.removeClass( 'is-open' ).attr( 'aria-hidden', 'true' );
			$( 'body' ).removeClass( 'pwp-modal-open' );

			return elModal.data( 'dmfwcTrigger' );
		},
	};

	DMFWCFields.Events = {
		/**
		 * Runs the open rule against the chosen product and shows the per-condition result.
		 *
		 * Posts the form as it stands rather than the saved rule, so a rule can be tried
		 * before it is saved and an edit can be tried before it is committed.
		 */
		ruleTesterRunClick: function() {
			let el = $( this );
			let elTester = el.closest( '.dmfwc-rule-tester' );
			let elForm = el.closest( 'form' );
			let elResults = elTester.find( '.dmfwc-tester-results' );
			let productId = elTester.find( '.dmfwc-tester-product' ).val();

			if( '' === productId || 'undefined' === typeof productId ) {
				dmfwcShowToast( 'error', DMFWCAdmin[ 'ajaxObj' ][ 'i18n' ][ 'testerNoProduct' ] );

				return;
			}

			let data = {
				action: DMFWCAdmin[ 'ajaxEndpoint' ],
				security: elTester.attr( 'data-preview_security' ),
				callback: 'preview_discount_conditions',
				data: {
					productId: productId,
					postId: elForm.attr( 'data-post_id' ),
					formData: elForm.serialize(),
				},
			}

			el.addClass( 'loading' ).attr( 'disabled', 'disabled' );

			$.post( DMFWCAdmin[ 'ajaxObj' ][ 'ajaxUrl' ], data, function( response ) {
				el.removeClass( 'loading' ).removeAttr( 'disabled' );

				if( !response[ 'success' ] ) {
					dmfwcShowToast( 'error', response[ 'data' ][ 0 ][ 'message' ] );

					return;
				}

				elResults.empty().append( DMFWCFields.Events.ruleTesterResults( response[ 'data' ] ) );
			} );
		},
		/**
		 * Checks the chosen product against every saved rule and lists which ones pick it up.
		 */
		ruleCheckerRunClick: function() {
			let el = $( this );
			let elChecker = el.closest( '.dmfwc-rule-checker' );
			let elResults = elChecker.find( '.dmfwc-checker-results' );
			let productId = elChecker.find( '.dmfwc-checker-product' ).val();
			let i18n = DMFWCAdmin[ 'ajaxObj' ][ 'i18n' ];

			if( '' === productId || 'undefined' === typeof productId ) {
				dmfwcShowToast( 'error', i18n[ 'testerNoProduct' ] );

				return;
			}

			let data = {
				action: DMFWCAdmin[ 'ajaxEndpoint' ],
				security: elChecker.attr( 'data-check_security' ),
				callback: 'check_product_rules',
				data: {
					productId: productId,
				},
			}

			el.addClass( 'loading' ).attr( 'disabled', 'disabled' );

			$.post( DMFWCAdmin[ 'ajaxObj' ][ 'ajaxUrl' ], data, function( response ) {
				el.removeClass( 'loading' ).removeAttr( 'disabled' );

				if( !response[ 'success' ] ) {
					dmfwcShowToast( 'error', response[ 'data' ][ 0 ][ 'message' ] );

					return;
				}

				let result = response[ 'data' ];

				elResults.empty().append( $( '<p class="dmfwc-tester-summary"></p>' ).text( result[ 'summary' ] ) );

				if( result[ 'note' ] ) {
					elResults.append( $( '<p class="dmfwc-tester-note"></p>' ).text( result[ 'note' ] ) );
				}

				if( 0 === result[ 'rules' ].length ) {
					elResults.append( $( '<p class="dmfwc-tester-note"></p>' ).text( i18n[ 'checkerNoRules' ] ) );

					return;
				}

				$.each( result[ 'rules' ], function( index, rule ) {
					let elRule = $( '<details class="dmfwc-checker-rule"></details>' ).addClass( rule[ 'applies' ] ? 'is-pass' : 'is-fail' );
					let elHead = $( '<summary></summary>' );

					elHead.append( $( '<strong></strong>' ).text( rule[ 'title' ] ) );
					elHead.append( $( '<span class="dmfwc-checker-verdict"></span>' ).text( rule[ 'applies' ] ? ( rule[ 'cart' ] ? i18n[ 'checkerDepends' ] : i18n[ 'checkerApplies' ] ) : i18n[ 'checkerSkipped' ] ) );
					elHead.append( $( '<span class="dmfwc-tester-note"></span>' ).text( rule[ 'status' ] ) );
					elRule.append( elHead );

					let elBody = DMFWCFields.Events.ruleTesterResults( { summary: '', matches: rule[ 'applies' ], rows: rule[ 'rows' ], note: rule[ 'note' ] } );

					elRule.append( $( '<a class="dmfwc-checker-edit"></a>' ).attr( 'href', rule[ 'url' ] ).text( i18n[ 'checkerEdit' ] ) );
					elRule.append( elBody.not( '.dmfwc-tester-summary' ) );
					elResults.append( elRule );
				} );
			} ).fail( function() {
				el.removeClass( 'loading' ).removeAttr( 'disabled' );

				dmfwcShowToast( 'error', i18n[ 'checkerFailed' ] );
			} );
		},
		/**
		 * Builds the rule tester result list.
		 */
		ruleTesterResults: function( result ) {
			let elWrap = $( '<div></div>' );
			let elSummary = $( '<p class="dmfwc-tester-summary"></p>' ).text( result[ 'summary' ] );

			elSummary.addClass( result[ 'matches' ] ? 'is-pass' : 'is-fail' );
			elWrap.append( elSummary );

			let elList = $( '<ul class="dmfwc-tester-rows"></ul>' );

			$.each( result[ 'rows' ], function( index, row ) {
				let elItem = $( '<li></li>' ).addClass( 'is-' + row[ 'status' ] );

				elItem.append( $( '<span class="dmfwc-tester-label"></span>' ).text( row[ 'label' ] ) );

				if( row[ 'value' ] ) {
					elItem.append( $( '<span class="dmfwc-tester-value"></span>' ).text( row[ 'value' ] ) );
				}

				if( row[ 'note' ] ) {
					elItem.append( $( '<span class="dmfwc-tester-note"></span>' ).text( row[ 'note' ] ) );
				}

				elList.append( elItem );
			} );

			elWrap.append( elList );

			if( result[ 'note' ] ) {
				elWrap.append( $( '<p class="dmfwc-tester-note"></p>' ).text( result[ 'note' ] ) );
			}

			return elWrap.children();
		},
		/**
		 * Drops the save mark as soon as the field is touched, so the message does not
		 * stay next to a field that has already been corrected.
		 */
		fieldErrorChanged: function() {
			let el = $( this );

			el.removeClass( 'dmfwc-field-error' );
			el.find( '.dmfwc-field-error-msg' ).remove();
		},
		searchKeyup: function( e ) {
			let validKeys = /[\p{L}\p{N}]/u;
			/*
			 * Deleting a character narrows the term just as typing one widens it, so
			 * both have to re-query - without this the list keeps showing results for
			 * the term as it was before the deletion until another letter is typed.
			 */
			let editingKeys = ['Backspace', 'Delete'];

			if( !validKeys.test( e.key ) && !editingKeys.includes( e.key ) && ( e.ctrlKey && 'v' !== e.key ) ) {
				return;
			}

			let el = $( this );
			let elResults = el.siblings( '.search-results' );
			let elFormGroup = el.closest( '.pwp-field-group' );
			
			if( '' === el.val() ) {
				elResults.removeClass( 'show' );
				
				return;
			}
			
			if( DMFWCQuery[ 'delayTimer' ] ) {
				clearTimeout( DMFWCQuery[ 'delayTimer' ] );
			}
			
			DMFWCQuery[ 'delayTimer' ] = setTimeout(
				function() {
					let data = {
						action: DMFWCAdmin[ 'ajaxEndpoint' ],
						security: el.attr( 'data-security' ),
						callback: el.attr( 'data-callback' ),
						data: {
							page: DMFWCQuery[ 'queryArgs' ][ 'data' ][ 'page' ],
							postsPerPage: DMFWCQuery[ 'queryArgs' ][ 'data' ][ 'postsPerPage' ],
							search: el.attr( 'data-search' ),
							term: el.val(),
							selectedValues: elFormGroup.find( 'input[type="hidden"]' ).val(),
						},
					}
					
					el.addClass( 'loading' );
					
					$.post( DMFWCAdmin[ 'ajaxObj' ][ 'ajaxUrl' ], data, function( response ) {
						el.removeClass( 'loading' );
						
						if( response[ 'success' ] && 'undefined' !== typeof response[ 'data' ][ 'html' ] ) {
							elResults.html( response[ 'data' ][ 'html' ] ).addClass( 'show' );
						}
					} );
				},
				500,
			);
		},
		searchKeydown: function( e ) {
			if( 'Escape' !== e.key ) {
				return;
			}

			let elSearchResults = $( this ).siblings( '.search-results' );

			if( 0 === elSearchResults.length || !elSearchResults.hasClass( 'show' ) ) {
				return;
			}

			/*
			 * Only swallow the key when a dropdown was actually open, so Escape still
			 * reaches the browser's own "clear the search input" behaviour otherwise.
			 */
			e.preventDefault();
			e.stopPropagation();

			elSearchResults.removeClass( 'show' );
		},
		searchFocus: function() {
			let el = $( this );
			let elSearchResults = el.siblings( '.search-results' );

			if( 0 !== elSearchResults.children().length ) {
				elSearchResults.addClass( 'show' );
			}
		},
		searchSearch: function() {
			let el = $( this );
			
			if( '' === el.val() ) {
				el.removeClass( 'focused' );
				el.siblings( '.search-results' ).removeClass( 'show' ).empty();
			}
		},
		selectedValuesClick: function( e ) {
			/*
			 * The chip row is the top half of the search control, so clicking its
			 * empty space should put the caret in the input - as it would if the two
			 * were one element. Clicks on a chip (and on its remove button, which has
			 * its own handler) are left alone.
			 */
			if( 0 !== $( e.target ).closest( '.selected-value' ).length ) {
				return;
			}

			$( this ).siblings( 'input[type="search"]' ).trigger( 'focus' );
		},
		bogoTierTypeChanged: function() {
			DMFWCFields.Events.bogoTierTypeSync( $( this ) );
		},
		/**
		 * Makes one BOGO tier row read as the type it is set to.
		 *
		 * Swaps the trailing "% off" for the currency tail, and lifts the 100 ceiling off the
		 * amount input: it is right for a percentage and wrong for a fixed amount, where it would
		 * block any discount over 100 with a validation message the merchant cannot act on.
		 *
		 * Called on change and again on every cloned row, because a row restored from a saved rule
		 * never fires change and would otherwise show a fixed tier wearing a percent sign.
		 *
		 * @param {jQuery} elSelect The row's type select.
		 */
		bogoTierTypeSync: function( elSelect ) {
			if( 0 === elSelect.length ) {
				return;
			}

			let suffixCopy = DMFWCAdmin[ 'ajaxObj' ][ 'i18n' ][ 'bogoTierSuffix' ] || {};
			let isFixed = 'fixed' === elSelect.val();
			let suffix = isFixed ? suffixCopy[ 'fixed' ] : suffixCopy[ 'percentage' ];
			let elRow = elSelect.closest( '.dmfwc-bogo-tier-fields' );
			let elAmount = elRow.find( '.dmfwc-bogo-tier-amount' );

			/*
			 * A browser holding a cached script against fresh PHP, or the reverse, can leave the
			 * copy missing. Leaving the rendered text in place reads slightly wrong for one page
			 * load; blanking it leaves the row with no trailing word at all.
			 */
			if( suffix ) {
				elRow.find( '.dmfwc-bogo-tier-suffix' ).html( suffix );
			}

			if( isFixed ) {
				elAmount.removeAttr( 'max' );
			}
			else {
				elAmount.attr( 'max', '100' );
			}
		},
		searchUpdateValues: function( elFormGroup, postID, action ) {
			if( 'undefined' === typeof elFormGroup || 'undefined' === typeof postID || 'undefined' === typeof action ) {
				return;
			}
			
			let _postId = postID.toString();
			let elInputHidden = elFormGroup.children( 'input[type="hidden"]' );
			let currentValues = elInputHidden.val();
			
			if( '' === currentValues ) {
				currentValues = [];
			}
			else {
				if( Array.isArray( currentValues ) ) {
					currentValues = currentValues.split( ',' );
				}
				else if( currentValues.includes( ',' ) ) {
					currentValues = currentValues.split( ',' );
				}
				else {
					currentValues = [currentValues];
				}
			}
			
			if( 'add' === action ) {
				if( !currentValues.includes( _postId ) ) {
					currentValues.push( _postId );
				}
			}
			else if( 'empty-add' === action ) {
				currentValues = [];
				currentValues.push( _postId );
			}
			else {
				currentValues = currentValues.filter( currentValue => currentValue !== _postId );
			}
			
			currentValues = currentValues.filter( function( value, index, self ) {
				return self.indexOf( value ) === index;
			} );
			
			let newValues = currentValues.join( ',' );
			
			elInputHidden.val( newValues ).change();
		},
		searchUpdateSelectedValues: function( elFormGroup, postID, action, elText ) {
			if( 'undefined' === typeof elFormGroup || 'undefined' === typeof postID || 'undefined' === typeof action ) {
				return;
			}
			
			let elSelectedValues = elFormGroup.find( '.selected-values' );
			
			if( 'empty-add' === action ) {
				elSelectedValues.empty().append( '<li class="selected-value" data-post_id="' + dmfwcEscHtml( postID ) + '">' + dmfwcEscHtml( elText ) + '<span class="item-remove">' + DMFWC_ICONS.xSmall + '</span></li>' );
			}
			else if( 'add' === action && 0 === elSelectedValues.find( '.selected-value[data-post_id="' + dmfwcEscHtml( postID ) + '"]' ).length ) {
				elSelectedValues.append( '<li class="selected-value" data-post_id="' + dmfwcEscHtml( postID ) + '">' + dmfwcEscHtml( elText ) + '<span class="item-remove">' + DMFWC_ICONS.xSmall + '</span></li>' );
			}
			else {
				elSelectedValues.find( '.selected-value[data-post_id="' + postID + '"]' ).remove();
			}
		},
		searchResultItemClick: function() {
			let el = $( this );
			let elText = el.text();
			let elDataPostID = el.attr( 'data-post_id' );
			let elFormGroup = el.closest( '.pwp-field-group' );
			let elSearchResults = elFormGroup.children( '.search-results' );
			let elInputSearch = elFormGroup.children( 'input[type="search"]' );
			let elInputSearchDataMultiple = decodeURI( elInputSearch.attr( 'data-multiple' ) );
			let dataSearch = elInputSearch.attr( 'data-search' );
			let allowedSearches = ['products', 'product_cat', 'product_tag', 'shipping_methods'];

			if( elInputSearch.hasClass( 'dmfwc-pro-field' ) ) {
				return;
			}

			if( !allowedSearches.includes( dataSearch ) ) {
				return;
			}

			if( 'false' === elInputSearchDataMultiple ) {
				elSearchResults.children( 'ul' ).children( 'li' ).removeClass( 'selected' );
				el.addClass( 'selected' );
				
				DMFWCFields.Events.searchUpdateValues( elFormGroup, elDataPostID, 'empty-add' );
				DMFWCFields.Events.searchUpdateSelectedValues( elFormGroup, elDataPostID, 'empty-add', elText );
			}
			else {
				if( el.hasClass( 'selected' ) ) {
					el.removeClass( 'selected' );
					
					DMFWCFields.Events.searchUpdateValues( elFormGroup, elDataPostID, 'remove' );
					DMFWCFields.Events.searchUpdateSelectedValues( elFormGroup, elDataPostID, 'remove' );
				}
				else {
					el.addClass( 'selected' );
					
					DMFWCFields.Events.searchUpdateValues( elFormGroup, elDataPostID, 'add' );
					DMFWCFields.Events.searchUpdateSelectedValues( elFormGroup, elDataPostID, 'add', elText );
				}
			}
		},
		selectedValueItemRemoveClick: function() {
			let el = $( this );
			let elFormGroup = el.closest( '.pwp-field-group' );
			let elSelectedValue = el.closest( '.selected-value' );
			let elParentDataPostID = elSelectedValue.attr( 'data-post_id' );
			let elSearchResults = elFormGroup.children( '.search-results' );
			
			elSearchResults.find( 'li[data-post_id="' + elParentDataPostID + '"]' ).removeClass( 'selected' );
			
			DMFWCFields.Events.searchUpdateValues( elFormGroup, elParentDataPostID, 'remove' );
			DMFWCFields.Events.searchUpdateSelectedValues( elFormGroup, elParentDataPostID, 'remove' );
		},
		clickNotSearchResults: function( e ) {
			if(
				'search' === $( e.target ).attr( 'type' ) ||
				$( e.target ).closest( '.selected-values' ).length > 0 ||
				$( e.target ).closest( '.search-results' ).length > 0
			) {
				return;
			}
			
			$( '.dmfwc-admin-page .search-results' ).removeClass( 'show' );
		},
		pageNumbersClick: function( e ) {
			e.preventDefault();
			
			let page = parseInt( DMFWCQuery[ 'queryArgs' ][ 'data' ][ 'page' ] );
			let el = $( this );
			let elText = el.text().replace( /\D/g, '' );
			let elFormGroup = el.closest( '.pwp-field-group' );
			let elInputSearch = elFormGroup.find( 'input[type="search"]' );
			let elResults = elFormGroup.find( '.search-results' );
			
			if( el.hasClass( 'dots' ) ) {
				return;
			}
			else if( el.hasClass( 'next' ) ) {
				page = page + 1;
			}
			else if( el.hasClass( 'prev' ) ) {
				page = page - 1;
			}
			else {
				page = parseInt( elText );
			}
			
			let data = {
				action: DMFWCAdmin[ 'ajaxEndpoint' ],
				security: elInputSearch.attr( 'data-security' ),
				callback: elInputSearch.attr( 'data-callback' ),
				data: {
					page: 0 === page ? 1 : page,
					postsPerPage: DMFWCQuery[ 'queryArgs' ][ 'data' ][ 'postsPerPage' ],
					search: elInputSearch.attr( 'data-search' ),
					term: elInputSearch.val(),
					selectedValues: elFormGroup.find( 'input[type="hidden"]' ).val(),
				},
			}
			
			elInputSearch.addClass( 'loading' );
			
			$.post( DMFWCAdmin[ 'ajaxObj' ][ 'ajaxUrl' ], data, function( response ) {
				elInputSearch.removeClass( 'loading' );
				
				if( response[ 'success' ] && 'undefined' !== typeof response[ 'data' ][ 'html' ] ) {
					elResults.html( response[ 'data' ][ 'html' ] ).addClass( 'show' );
				}
			} );
		},
		showAllResultsClick: function( e ) {
			e.preventDefault();
			
			let el = $( this );
			let elFormGroup = el.closest( '.pwp-field-group' );
			let elInputSearch = elFormGroup.children( 'input[type="search"]' );
			let elInputSearchDataMaster = decodeURI( elInputSearch.attr( 'data-master' ) );
			let elResults = elFormGroup.children( '.search-results' );
			let dataSearch = elInputSearch.attr( 'data-search' );
			let allowedSearch = ['products', 'product_cat', 'product_tag', 'shipping_methods'];

			if( elInputSearch.hasClass( 'dmfwc-pro-field' ) ) {
				return;
			}

			if( !allowedSearch.includes( dataSearch ) ) {
				return;
			}

			let data = {
				action: DMFWCAdmin[ 'ajaxEndpoint' ],
				security: elInputSearch.attr( 'data-security' ),
				callback: elInputSearch.attr( 'data-callback' ),
				data: {
					page: 1,
					postsPerPage: DMFWCQuery[ 'queryArgs' ][ 'data' ][ 'postsPerPage' ],
					search: dataSearch,
					term: elInputSearch.val(),
					selectedValues: elFormGroup.find( 'input[type="hidden"]' ).val(),
				},
			}
			
			if( 'undefined' !== typeof elInputSearchDataMaster && '' !== elInputSearchDataMaster ) {
				let elMaster = elFormGroup.closest( '.row' ).find( '[name="' + elInputSearchDataMaster + '[]"]' );
				let elMasterVal = elMaster.val();
				
				if( '' !== elMasterVal ) {
					data[ 'data' ][ 'attributeId' ] = elMasterVal;
				}
			}
			
			elInputSearch.val( '' );
			elInputSearch.addClass( 'loading' );
			
			$.post( DMFWCAdmin[ 'ajaxObj' ][ 'ajaxUrl' ], data, function( response ) {
				elInputSearch.removeClass( 'loading' );
				
				if( response[ 'success' ] && 'undefined' !== typeof response[ 'data' ][ 'html' ] ) {
					elResults.html( response[ 'data' ][ 'html' ] ).addClass( 'show' );
				}
				else {
					elResults.html( '<div class="pwp-alert pwp-alert-fail">' + dmfwcEscHtml( response[ 'data' ][ 0 ][ 'message' ] ) + '</div>' ).addClass( 'show' );
				}
			} );
		},
		selectAllResultsClick: function() {
			let el = $( this );
			let elFormGroup = el.closest( '.pwp-field-group' );
			let elInputSearch = elFormGroup.children( 'input[type="search"]' );
			let elInputHidden = elFormGroup.children( 'input[type="hidden"]' );
			let elSelectedValues = elFormGroup.children( '.selected-values' );
			let selectedValue = DMFWCAdmin[ 'ajaxObj' ][ 'i18n' ][ 'all' ].toLowerCase();
			
			elInputSearch.val( '' );
			elInputHidden.val( 'all' ).trigger( 'change' );
			elSelectedValues.html( '<li class="selected-value" data-post_id="all">(' + dmfwcEscHtml( selectedValue ) + ') ' + dmfwcEscHtml( selectedValue ) + '<span class="item-remove">' + DMFWC_ICONS.xSmall + '</span></li>' );
		},
		goToPageKeyup: function() {
			let el = $( this );
			let elVal = el.val();
			
			if( '' === elVal ) {
				return;
			}
			
			elVal = parseInt( elVal );
			
			let min = parseInt( el.attr( 'data-min' ) );
			let max = parseInt( el.attr( 'data-max' ) );
			
			if( elVal < min || elVal > max ) {
				el.val( '' );
				
				dmfwcShowToast( 'warning', DMFWCAdmin[ 'ajaxObj' ][ 'i18n' ][ 'paginationOutOfRange' ] );
				
				return false;
			}
			
			let elFormGroup = el.closest( '.search-results' ).closest( '.pwp-field-group' );
			let elInputSearch = elFormGroup.children( 'input[type="search"]' );
			let elResults = elFormGroup.children( '.search-results' );
			
			if( DMFWCQuery[ 'delayTimer' ] ) {
				clearTimeout( DMFWCQuery[ 'delayTimer' ] );
			}
			
			DMFWCQuery[ 'delayTimer' ] = setTimeout(
				function() {
					let data = {
						action: DMFWCAdmin[ 'ajaxEndpoint' ],
						security: elInputSearch.attr( 'data-security' ),
						callback: elInputSearch.attr( 'data-callback' ),
						data: {
							page: elVal,
							postsPerPage: DMFWCQuery[ 'queryArgs' ][ 'data' ][ 'postsPerPage' ],
							search: elInputSearch.attr( 'data-search' ),
							term: elInputSearch.val(),
							selectedValues: elFormGroup.find( 'input[type="hidden"]' ).val(),
						},
					}
					
					elInputSearch.addClass( 'loading' );
					
					$.post( DMFWCAdmin[ 'ajaxObj' ][ 'ajaxUrl' ], data, function( response ) {
						elInputSearch.removeClass( 'loading' );
						
						if( response[ 'success' ] && 'undefined' !== typeof response[ 'data' ][ 'html' ] ) {
							elResults.html( response[ 'data' ][ 'html' ] ).addClass( 'show' );
						}
					} );
				},
				500,
			);
		},
		postsPerPageChanged: function() {
			let el = $( this );
			let elFormGroup = el.closest( '.search-results' ).closest( '.pwp-field-group' );
			let elInputSearch = elFormGroup.children( 'input[type="search"]' );
			let elResults = elFormGroup.children( '.search-results' );
			let data = {
				action: DMFWCAdmin[ 'ajaxEndpoint' ],
				security: elInputSearch.attr( 'data-security' ),
				callback: elInputSearch.attr( 'data-callback' ),
				data: {
					page: 1,
					postsPerPage: el.val(),
					search: elInputSearch.attr( 'data-search' ),
					term: elInputSearch.val(),
					selectedValues: elFormGroup.find( 'input[type="hidden"]' ).val(),
				},
			}
			
			DMFWCQuery[ 'queryArgs' ][ 'data' ][ 'postsPerPage' ] = el.val();
			
			elInputSearch.addClass( 'loading' );
			
			$.post( DMFWCAdmin[ 'ajaxObj' ][ 'ajaxUrl' ], data, function( response ) {
				elInputSearch.removeClass( 'loading' );
				
				if( response[ 'success' ] && 'undefined' !== typeof response[ 'data' ][ 'html' ] ) {
					elResults.html( response[ 'data' ][ 'html' ] ).addClass( 'show' );
				}
			} );
		},
		autogrowInput: function( e ) {
			DMFWCFields.autogrow( $( e.target ) );
		},
		advancedToggle: function( e ) {
			if( e.currentTarget.open ) {
				DMFWCFields.autogrow( $( e.currentTarget ).find( '.dmfwc-autogrow' ) );
			}
		},
		checkboxChanged: function( e ) {
			let el = $( e.target );
			let elInputHidden = el.siblings( 'input[type="hidden"]' );
			
			if( el.is( ':checked' ) ) {
				el.val( 1 );
				el.attr( 'checked', 'checked' );
				elInputHidden.val( 1 );
			}
			else {
				el.val( 0 );
				el.removeAttr( 'checked' );
				elInputHidden.val( 0 );
			}
			
			elInputHidden.trigger( 'change' );
		},
		cbAllClick: function( e ) {
			let el = $( e.target );
			let elCbs = el.closest( '.pwp-table-wrap' ).find( '[name="cb[]"]' );
			
			if( el.is( ':checked' ) ) {
				elCbs.prop( 'checked', true );
			}
			else {
				elCbs.prop( 'checked', false );
			}
		},
		/**
		 * Shows the one targeting field the row's Target choice asks for, and hides the others.
		 *
		 * @param {jQuery} elParentRow The action row.
		 */
		actionTargetSync: function( elParentRow ) {
			let targetType = elParentRow.find( '[name="dmfwc_discount_actions_target_type[]"]' ).val() || 'products';
			let fields = {
				'products': 'dmfwc_discount_actions_products',
				'categories': 'dmfwc_discount_actions_product_categories',
				'tags': 'dmfwc_discount_actions_product_tags'
			};

			$.each( fields, function( type, name ) {
				elParentRow.find( '[name="' + name + '[]"]' ).closest( '.pwp-field-group' ).toggleClass( 'hide', type !== targetType );
			} );

			DMFWCFields.Events.actionExcludeSync();
		},
		/**
		 * Shows "Except these products" while at least one action row targets all products, categories or tags.
		 *
		 * The list is saved once per rule, so it sits above the rows and follows all of them. Hiding it
		 * keeps the picks, so switching a row back brings them back.
		 */
		actionExcludeSync: function() {
			let show = false;

			$( '.dmfwc-repeater-items [name="dmfwc_discount_actions_target_type[]"]' ).each( function() {
				let elSelect = $( this );

				if( !elSelect.closest( '.pwp-field-group' ).hasClass( 'hide' ) && -1 !== [ 'all', 'categories', 'tags' ].indexOf( elSelect.val() ) ) {
					show = true;

					return false;
				}
			} );

			$( '.dmfwc-exclude-products' ).toggleClass( 'hide', !show );
		},
		/**
		 * Puts the saved "Except these products" picks back in the picker.
		 *
		 * @param {Object} savedValues The saved products, as { id: 'Type: Name' }.
		 */
		actionExcludeRestore: function( savedValues ) {
			let elFormGroup = $( '.dmfwc-exclude-products' );

			$.each( savedValues || {}, function( key, value ) {
				DMFWCFields.Events.searchUpdateValues( elFormGroup, key, 'add' );
				DMFWCFields.Events.searchUpdateSelectedValues( elFormGroup, key, 'add', '(' + key + ') ' + value );
			} );
		},
		actionTargetTypeChanged: function( e ) {
			DMFWCFields.Events.actionTargetSync( $( this ).closest( '.row' ) );
		},
		/**
		 * Puts a saved row's Target choice back, and fills whichever field that choice uses.
		 *
		 * @param {jQuery} row          The action row.
		 * @param {number} rowKey       The repeater index the saved values are stored under.
		 * @param {Object} responseData The saved discount's fields.
		 */
		actionTargetRestore: function( row, rowKey, responseData ) {
			let targetType = ( responseData[ 'dmfwc_discount_actions_target_type' ] || {} )[ rowKey ] || 'products';

			row.find( '[name="dmfwc_discount_actions_target_type[]"]' ).val( targetType );

			if( 'products' === targetType ) {
				let elFormGroup = row.find( '[name="dmfwc_discount_actions_products[]"]' ).closest( '.pwp-field-group' );
				let selectedValues = ( responseData[ 'dmfwc_discount_actions_products' ] || {} )[ rowKey ] || [];

				$.each( selectedValues, function( key, value ) {
					let returnValue = '(' + key + ') ' + value;

					if( 0 === key ) {
						returnValue = '(all) all';

						DMFWCFields.Events.searchUpdateValues( elFormGroup, 'all', 'add' );
					}
					else {
						DMFWCFields.Events.searchUpdateValues( elFormGroup, key, 'add' );
					}

					DMFWCFields.Events.searchUpdateSelectedValues( elFormGroup, key, 'add', returnValue );
				} );
			}
			else if( 'categories' === targetType || 'tags' === targetType ) {
				let name = ( 'categories' === targetType ) ? 'dmfwc_discount_actions_product_categories' : 'dmfwc_discount_actions_product_tags';
				let elFormGroup = row.find( '[name="' + name + '[]"]' ).closest( '.pwp-field-group' );
				let selectedValues = ( responseData[ name ] || {} )[ rowKey ] || [];

				$.each( selectedValues, function( key, value ) {
					let termId = Object.keys( value );
					let termName = Object.values( value );

					DMFWCFields.Events.searchUpdateValues( elFormGroup, termId, 'add' );
					DMFWCFields.Events.searchUpdateSelectedValues( elFormGroup, termId, 'add', '(' + termId + ') ' + termName );
				} );
			}

			DMFWCFields.Events.actionTargetSync( row );
		},
		discountActionsChanged: function( e ) {
			let el = $( this );
			let elParentRow = el.closest( '.row' );

			elParentRow.find( '.pwp-field-group' ).addClass( 'hide' );
			elParentRow.find( '[name="dmfwc_discount_actions[]"]' ).closest( '.pwp-field-group' ).removeClass( 'hide' );

			elParentRow.find( '[name="dmfwc_discount_actions_amount[]"]' ).closest( '.pwp-field-group' ).removeClass( 'col-sm-3' ).addClass( 'col-sm-6' );
			elParentRow.find( '[name="dmfwc_discount_actions_bogo_quantity[]"]' ).closest( '.pwp-field-group' ).removeClass( 'col-sm-3' ).addClass( 'col-sm-6' );

			let amountCopy = DMFWCAdmin[ 'ajaxObj' ][ 'i18n' ][ 'actionAmountCopy' ] || {};
			let copy = amountCopy[ el.val() ] || amountCopy[ 'default' ];

			if( copy ) {
				let elAmountGroup = elParentRow.find( '[name="dmfwc_discount_actions_amount[]"]' ).closest( '.pwp-field-group' );

				elAmountGroup.find( '.pwp-field-label' ).text( copy[ 'label' ] );
				elAmountGroup.find( '.pwp-field-desc' ).text( copy[ 'description' ] );
			}

			switch( el.val() ) {
				case 'cart-percentage-subtotal':
				case 'cart-fixed-subtotal':
				case 'cart-percentage-total':
				case 'cart-fixed-total':
					elParentRow.find( '[name="dmfwc_discount_actions_amount[]"]' ).closest( '.pwp-field-group' ).removeClass( 'hide' );

					break;
				case 'product-percentage':
				case 'product-fixed':
				case 'product-price':
					elParentRow.find( '[name="dmfwc_discount_actions_amount[]"]' ).closest( '.pwp-field-group' ).removeClass( 'hide' );
					elParentRow.find( '[name="dmfwc_discount_actions_target_type[]"]' ).closest( '.pwp-field-group' ).removeClass( 'hide' );
					DMFWCFields.Events.actionTargetSync( elParentRow );

					break;
				case 'free-shipping':
					elParentRow.find( '[name="dmfwc_discount_actions_shipping_methods[]"]' ).closest( '.pwp-field-group' ).removeClass( 'hide' );
					break;
				case 'bogo-percentage':
					elParentRow.find( '[name="dmfwc_discount_actions_amount[]"]' ).closest( '.pwp-field-group' ).removeClass( 'hide' ).removeClass( 'col-sm-6' ).addClass( 'col-sm-3' );
					elParentRow.find( '[name="dmfwc_discount_actions_bogo_quantity[]"]' ).closest( '.pwp-field-group' ).removeClass( 'hide' ).removeClass( 'col-sm-6' ).addClass( 'col-sm-3' );
					elParentRow.find( '[name="dmfwc_discount_actions_target_type[]"]' ).closest( '.pwp-field-group' ).removeClass( 'hide' );
					DMFWCFields.Events.actionTargetSync( elParentRow );

					break;
				case 'bogo-free':
					elParentRow.find( '[name="dmfwc_discount_actions_bogo_quantity[]"]' ).closest( '.pwp-field-group' ).removeClass( 'hide' );
					elParentRow.find( '[name="dmfwc_discount_actions_target_type[]"]' ).closest( '.pwp-field-group' ).removeClass( 'hide' );
					DMFWCFields.Events.actionTargetSync( elParentRow );

					break;
				case 'bundle-price':
					elParentRow.find( '[name="dmfwc_discount_actions_amount[]"]' ).closest( '.pwp-field-group' ).removeClass( 'hide' );
					elParentRow.find( '[name="dmfwc_discount_actions_bogo_quantity[]"]' ).closest( '.pwp-field-group' ).removeClass( 'hide' );
					elParentRow.find( '[name="dmfwc_discount_actions_bundle_units[]"]' ).closest( '.pwp-field-group' ).removeClass( 'hide' );
					elParentRow.find( '[name="dmfwc_discount_actions_target_type[]"]' ).closest( '.pwp-field-group' ).removeClass( 'hide' );
					DMFWCFields.Events.actionTargetSync( elParentRow );

					break;
				case 'product-tiered':
					elParentRow.find( '.dmfwc-tiers' ).removeClass( 'hide' );
					elParentRow.find( '[name="dmfwc_discount_actions_target_type[]"]' ).closest( '.pwp-field-group' ).removeClass( 'hide' );
					elParentRow.find( '[name="dmfwc_discount_actions_tier_count[]"]' ).closest( '.pwp-field-group' ).removeClass( 'hide' );
					DMFWCFields.Events.actionTargetSync( elParentRow );

					break;
				case 'bogo-tiered':
					elParentRow.find( '.dmfwc-bogo-tiers' ).removeClass( 'hide' );
					elParentRow.find( '[name="dmfwc_discount_actions_target_type[]"]' ).closest( '.pwp-field-group' ).removeClass( 'hide' );
					DMFWCFields.Events.actionTargetSync( elParentRow );

					break;
				case 'shipping-percentage':
				case 'shipping-fixed':
				case 'shipping-flat':
					elParentRow.find( '[name="dmfwc_discount_actions_amount[]"]' ).closest( '.pwp-field-group' ).removeClass( 'hide' );
					elParentRow.find( '[name="dmfwc_discount_actions_shipping_methods[]"]' ).closest( '.pwp-field-group' ).removeClass( 'hide' );

					break;
			}
			
			$( 'body' ).trigger( 'dmfwc_discount_actions_changed', [e, el] );

			DMFWCFields.Events.actionExcludeSync();
		},
		discountConditionsChanged: function( e ) {
			let el = $( this );
			let elParentFormGroup = el.closest( '.pwp-field-group' );
			let elParentRow = el.closest( '.row' );
			
			elParentRow.find( '.pwp-field-group' ).addClass( 'hide' );
			elParentFormGroup.removeClass( 'hide' );
			
			switch( el.val() ) {
				case 'products':
					elParentRow.find( '[name="dmfwc_discount_conditions_include_exclude[]"]' ).val( 'include' ).closest( '.pwp-field-group' ).removeClass( 'hide' );
					elParentRow.find( '[name="dmfwc_discount_conditions_match_mode[]"]' ).val( 'any' ).closest( '.pwp-field-group' ).removeClass( 'hide' );
					elParentRow.find( '[name="dmfwc_discount_conditions_products[]"]' ).closest( '.pwp-field-group' ).removeClass( 'col-lg-9' ).addClass( 'col-lg-5' ).removeClass( 'hide' ).find( '.pwp-field-desc' ).html( DMFWCAdmin[ 'ajaxObj' ][ 'i18n' ][ 'productsDescription' ] );

					break;
				case 'product-category':
					elParentRow.find( '[name="dmfwc_discount_conditions_include_exclude[]"]' ).val( 'include' ).closest( '.pwp-field-group' ).removeClass( 'hide' );
					elParentRow.find( '[name="dmfwc_discount_conditions_match_mode[]"]' ).val( 'any' ).closest( '.pwp-field-group' ).removeClass( 'hide' );
					elParentRow.find( '[name="dmfwc_discount_conditions_product_categories[]"]' ).closest( '.pwp-field-group' ).removeClass( 'hide' );

					break;
				case 'product-tag':
					elParentRow.find( '[name="dmfwc_discount_conditions_include_exclude[]"]' ).val( 'include' ).closest( '.pwp-field-group' ).removeClass( 'hide' );
					elParentRow.find( '[name="dmfwc_discount_conditions_match_mode[]"]' ).val( 'any' ).closest( '.pwp-field-group' ).removeClass( 'hide' );
					elParentRow.find( '[name="dmfwc_discount_conditions_product_tags[]"]' ).closest( '.pwp-field-group' ).removeClass( 'hide' );

					break;
				case 'cart-subtotal':
					elParentRow.find( '[name="dmfwc_discount_conditions_cart_subtotal_operator[]"]' ).closest( '.pwp-field-group' ).removeClass( 'hide' );
					elParentRow.find( '[name="dmfwc_discount_conditions_cart_subtotal_value[]"]' ).closest( '.pwp-field-group' ).removeClass( 'hide' );
					
					break;
				case 'cart-total':
					elParentRow.find( '[name="dmfwc_discount_conditions_cart_total_operator[]"]' ).closest( '.pwp-field-group' ).removeClass( 'hide' );
					elParentRow.find( '[name="dmfwc_discount_conditions_cart_total_value[]"]' ).closest( '.pwp-field-group' ).removeClass( 'hide' );

					break;
				case 'cart-quantity':
					elParentRow.find( '[name="dmfwc_discount_conditions_cart_quantity_operator[]"]' ).closest( '.pwp-field-group' ).removeClass( 'hide' );
					elParentRow.find( '[name="dmfwc_discount_conditions_cart_quantity_value[]"]' ).closest( '.pwp-field-group' ).removeClass( 'hide' );

					break;
				case 'cart-distinct-items':
					elParentRow.find( '[name="dmfwc_discount_conditions_cart_distinct_items_operator[]"]' ).closest( '.pwp-field-group' ).removeClass( 'hide' );
					elParentRow.find( '[name="dmfwc_discount_conditions_cart_distinct_items_value[]"]' ).closest( '.pwp-field-group' ).removeClass( 'hide' );

					break;
				case 'url-query-param':
					elParentRow.find( '[name="dmfwc_discount_conditions_url_param[]"]' ).closest( '.pwp-field-group' ).removeClass( 'hide' );
					elParentRow.find( '[name="dmfwc_discount_conditions_url_operator[]"]' ).closest( '.pwp-field-group' ).removeClass( 'hide' );
					elParentRow.find( '[name="dmfwc_discount_conditions_url_value[]"]' ).attr( 'placeholder', DMFWCAdmin[ 'ajaxObj' ][ 'i18n' ][ 'urlQueryValuePlaceholder' ] ).closest( '.pwp-field-group' ).removeClass( 'col-lg-7' ).addClass( 'col-lg-4' ).removeClass( 'hide' );

					break;
				case 'url-landing':
				case 'url-visited':
					elParentRow.find( '[name="dmfwc_discount_conditions_url_operator[]"]' ).closest( '.pwp-field-group' ).removeClass( 'hide' );
					elParentRow.find( '[name="dmfwc_discount_conditions_url_value[]"]' ).attr( 'placeholder', DMFWCAdmin[ 'ajaxObj' ][ 'i18n' ][ 'urlPathPlaceholder' ] ).closest( '.pwp-field-group' ).removeClass( 'col-lg-4' ).addClass( 'col-lg-7' ).removeClass( 'hide' );

					break;
				case 'url-referrer':
					elParentRow.find( '[name="dmfwc_discount_conditions_url_operator[]"]' ).closest( '.pwp-field-group' ).removeClass( 'hide' );
					elParentRow.find( '[name="dmfwc_discount_conditions_url_value[]"]' ).attr( 'placeholder', DMFWCAdmin[ 'ajaxObj' ][ 'i18n' ][ 'urlReferrerPlaceholder' ] ).closest( '.pwp-field-group' ).removeClass( 'col-lg-4' ).addClass( 'col-lg-7' ).removeClass( 'hide' );

					break;
				case 'user-logged-in':
					elParentRow.find( '[name="dmfwc_discount_conditions_include_exclude[]"]' ).val( 'include' ).closest( '.pwp-field-group' ).removeClass( 'hide' );
					elParentRow.find( '[name="dmfwc_discount_conditions_user_login_status[]"]' ).val( 'logged-in' ).closest( '.pwp-field-group' ).removeClass( 'hide' );

					break;
				case 'shipping-methods':
					elParentRow.find( '[name="dmfwc_discount_conditions_include_exclude[]"]' ).val( 'include' ).closest( '.pwp-field-group' ).removeClass( 'hide' );
					elParentRow.find( '[name="dmfwc_discount_conditions_shipping_methods[]"]' ).closest( '.pwp-field-group' ).removeClass( 'hide' );

					break;
			}
			
			$( 'body' ).trigger( 'dmfwc_discount_conditions_changed', [e, el] );
		},
		formInputChanged: function( e ) {
			let elTarget = $( e.target );

			// Unsaved or purely navigational controls: the rule tester, the results pager and fields without a name.
			if( ! e.originalEvent || ! e.originalEvent.isTrusted || ! elTarget.attr( 'name' ) || elTarget.closest( '.dmfwc-rule-tester, .search-results, .pagination-wrapper, .go-to-page' ).length || elTarget.hasClass( 'posts-per-page' ) ) {
				return;
			}

			DMFWCFields.markDirty();
		},
		formClickChanged: function( e ) {
			if( e.originalEvent && e.originalEvent.isTrusted && ! $( e.target ).closest( '.dmfwc-rule-tester' ).length ) {
				DMFWCFields.markDirty();
			}
		},
		beforeUnload: function( e ) {
			if( ! DMFWCFields.isDirty ) {
				return;
			}

			e.preventDefault();
			e.returnValue = '';

			return '';
		},
		saveDiscountSubmitClick: function( e ) {
			e.preventDefault();

			let el = $( e.target );
			let elActivate = $( '#dmfwc_discount_activated' );

			if( 'add-discount' === el.closest( 'form' ).attr( 'id' ) && elActivate.length && ! elActivate.is( ':checked' ) ) {
				DMFWCFields.openInactiveModal( el );

				return;
			}

			DMFWCFields.saveDiscount( el );
		},
		inactiveModalActionClick: function( e ) {
			e.preventDefault();

			let action = $( e.currentTarget ).attr( 'data-dmfwc_modal_action' );
			let elTrigger = DMFWCFields.closeInactiveModal();

			if( 'cancel' === action ) {
				elTrigger.trigger( 'focus' );

				return;
			}

			if( 'activate' === action ) {
				let elActivate = $( '#dmfwc_discount_activated' );

				/*
				 * A native click, not .prop() and not jQuery's .trigger( 'click' ).
				 *
				 * The switch carries its submitted value in a sibling hidden input that
				 * only DMFWCFields.Events.checkboxChanged() keeps in sync, and that
				 * handler is bound to 'click', so .prop() alone would flip the switch
				 * visually and still serialize a 0.
				 *
				 * .trigger( 'click' ) fails the same way for a subtler reason: jQuery
				 * bubbles a synthetic event to the delegated handler BEFORE calling the
				 * element's native click(), so checkboxChanged() would read the state as
				 * it was before the toggle - and jQuery.event.triggered then suppresses
				 * the handler on the real event that follows. The element's own click()
				 * toggles first and dispatches a real event, so the handler sees the
				 * state it is meant to persist.
				 */
				if( elActivate.length && ! elActivate.is( ':checked' ) ) {
					elActivate[ 0 ].click();
				}
			}

			DMFWCFields.saveDiscount( elTrigger );
		},
		inactiveModalKeydown: function( e ) {
			if( 'Escape' !== e.key ) {
				return;
			}

			DMFWCFields.closeInactiveModal().trigger( 'focus' );
		},
		discountsDeleteButtonClick: function( e ) {
			e.preventDefault();

			let el = $( e.currentTarget );
			let restore = 'restore' === el.attr( 'data-action' );
			let force = '1' === el.attr( 'data-force' );

			// Move to Trash and Restore can be undone, so only a permanent delete asks first.
			if ( force && ! confirm( DMFWCAdmin[ 'ajaxObj' ][ 'i18n' ][ 'confirmDiscountDelete' ] ) ) {
				return false;
			}

			let data = {
				action: DMFWCAdmin[ 'ajaxEndpoint' ],
				security: el.closest( '.pwp-table-wrap' ).attr( restore ? 'data-restore_security' : 'data-delete_security' ),
				callback: restore ? 'restore_discounts' : 'delete_discounts',
				data: {
					postIds: el.attr( 'data-post_id' ),
				},
			};

			if ( force ) {
				data[ 'data' ][ 'force' ] = 1;
			}

			el.addClass( 'loading' ).attr( 'disabled', 'disabled' );

			$.post( DMFWCAdmin[ 'ajaxObj' ][ 'ajaxUrl' ], data, function( response ) {
				el.removeClass( 'loading' ).removeAttr( 'disabled' );

				if( response[ 'success' ] ) {
					dmfwcShowToast( 'success', response[ 'data' ][ 'message' ] );

					$.each( response[ 'data' ][ 'statusCounts' ] || {}, function( status, count ) {
						$( '.dmfwc-admin-page [data-status-count="' + status + '"]' ).text( count );
					} );

					DMFWCDiscountsTable.load();
				}
				else {
					dmfwcShowToast( 'error', response[ 'data' ][ 0 ][ 'message' ] );
				}
			} );
		},
		discountsDuplicateButtonClick: function( e ) {
			e.preventDefault();

			let el = $( e.currentTarget );

			if ( ! confirm( DMFWCAdmin[ 'ajaxObj' ][ 'i18n' ][ 'confirmDiscountDuplicate' ] ) ) {
				return false;
			}

			let data = {
				action: DMFWCAdmin[ 'ajaxEndpoint' ],
				security: el.closest( '.pwp-table-wrap' ).attr( 'data-duplicate_security' ),
				callback: 'duplicate_discount',
				data: {
					postId: el.attr( 'data-post_id' ),
				},
			};

			el.addClass( 'loading' ).attr( 'disabled', 'disabled' );

			$.post( DMFWCAdmin[ 'ajaxObj' ][ 'ajaxUrl' ], data, function( response ) {
				el.removeClass( 'loading' ).removeAttr( 'disabled' );

				if ( response[ 'success' ] ) {
					dmfwcShowToast( 'success', response[ 'data' ][ 'message' ] );

					DMFWCDiscountsTable.load();
				}
				else {
					dmfwcShowToast( 'error', response[ 'data' ][ 0 ][ 'message' ] );
				}
			} );
		},
		/**
		 * Sets a rule's usage count back to zero after the user confirms.
		 */
		resetUsageButtonClick: function( e ) {
			e.preventDefault();

			let el = $( e.currentTarget );

			if( ! confirm( DMFWCAdmin[ 'ajaxObj' ][ 'i18n' ][ 'confirmResetUsage' ] ) ) {
				return false;
			}

			let data = {
				action: DMFWCAdmin[ 'ajaxEndpoint' ],
				security: el.closest( '.pwp-table-wrap' ).attr( 'data-reset_usage_security' ),
				callback: 'reset_rule_usage',
				data: {
					postId: el.attr( 'data-post_id' ),
				},
			};

			el.attr( 'disabled', 'disabled' );

			$.post( DMFWCAdmin[ 'ajaxObj' ][ 'ajaxUrl' ], data, function( response ) {
				el.removeAttr( 'disabled' );

				if( ! response[ 'success' ] ) {
					dmfwcShowToast( 'error', response[ 'data' ] && response[ 'data' ][ 0 ] ? response[ 'data' ][ 0 ][ 'message' ] : '' );

					return;
				}

				let elRow = el.closest( 'tr' );
				let elText = elRow.find( '.dmfwc-usage-count-text' );

				elText.text( response[ 'data' ][ 'usageText' ] );
				elRow.children( '.d-orders' ).text( response[ 'data' ][ 'orders' ] );
				// Keep keyboard focus in the row once the focused button is gone.
				elText.attr( 'tabindex', '-1' ).trigger( 'focus' );
				el.remove();

				dmfwcShowToast( 'success', response[ 'data' ][ 'message' ] );
			} ).fail( function() {
				el.removeAttr( 'disabled' );
				dmfwcShowToast( 'error', '' );
			} );
		},
		discountToggleChange: function() {
			let el = $( this );
			let on = el.is( ':checked' );
			// The wrapper that holds this switch: other panels (the Dashboard) have a .pwp-table-wrap too, without the nonces.
			let elWrapper = el.closest( '.pwp-table-wrap' );
			let data = {
				action: DMFWCAdmin[ 'ajaxEndpoint' ],
				callback: on ? 'activate_discounts' : 'deactivate_discounts',
				security: elWrapper.attr( on ? 'data-activate_security' : 'data-deactivate_security' ),
				data: {
					postIds: [ el.attr( 'data-post_id' ) ],
				},
			};
			let revert = function() {
				el.prop( 'checked', !on );
			};

			if( 'true' === el.attr( 'aria-busy' ) ) {
				return;
			}

			el.attr( 'aria-busy', 'true' );

			$.post( DMFWCAdmin[ 'ajaxObj' ][ 'ajaxUrl' ], data, function( response ) {
				el.removeAttr( 'aria-busy' );

				if( !response[ 'success' ] ) {
					revert();
					dmfwcShowToast( 'error', response[ 'data' ] && response[ 'data' ][ 0 ] ? response[ 'data' ][ 0 ][ 'message' ] : '' );

					return;
				}

				$.each( response[ 'data' ][ 'badges' ] || {}, function( postId, badge ) {
					let elBadge = el.closest( 'tr' ).children( '.d-status' ).children( '.pwp-badge' );

					elBadge.removeClass( 'pwp-badge-primary pwp-badge-info pwp-badge-danger' ).addClass( badge[ 'class' ] );
					elBadge.text( badge[ 'label' ] );
				} );

				if( 'undefined' !== typeof response[ 'data' ][ 'activeDiscountsCount' ] ) {
					$( '.dmfwc-admin-page .active-discounts-count' ).html( response[ 'data' ][ 'activeDiscountsCount' ] );
				}

				$.each( response[ 'data' ][ 'statusCounts' ] || {}, function( status, count ) {
					$( '.dmfwc-admin-page [data-status-count="' + status + '"]' ).text( count );
				} );
			} ).fail( function() {
				el.removeAttr( 'aria-busy' );
				revert();
				dmfwcShowToast( 'error', DMFWCAdmin[ 'ajaxObj' ][ 'i18n' ][ 'ajaxError' ] || '' );
			} );
		},
		discountsPerPageChanged: function() {
			DMFWCDiscountsTable.load( $.extend( DMFWCDiscountsTable.state(), { paged: 1 } ) );
		},
		discountsBulkActionsChanged: function( e ) {
			let el = $( e.target );
			let elBtn = $( '.dmfwc-admin-page #btn-discounts-bulk-actions' );
			
			if( '' === el.val() ) {
				elBtn.attr( 'disabled', 'disabled' );
			}
			else {
				elBtn.removeAttr( 'disabled' );
			}
		},
		btnDiscountsBulkActionsClick: function() {
			let elBulkActionsVal = $( '.dmfwc-admin-page .discounts-bulk-actions' ).val();
			let elDiscountsWrapper = $( '#dmfwc-tab-discounts .pwp-table-wrap' );
			let postIds = [];
			
			$( '[name="cb[]"]' ).each( function() {
				let el = $( this );
				let postId = el.val();
				
				if( el.is( ':checked' ) ) {
					postIds.push( postId );
				}
			} );
			
			if( 0 === postIds.length ) {
				dmfwcShowToast( 'error', DMFWCAdmin[ 'ajaxObj' ][ 'i18n' ][ 'noDiscountsSelected' ] );
				
				return false;
			}
			
			let data = {
				action: DMFWCAdmin[ 'ajaxEndpoint' ],
				data: {
					postIds: postIds,
				},
			};
			
			switch( elBulkActionsVal ) {
				case 'delete':
					data[ 'security' ] = elDiscountsWrapper.attr( 'data-delete_security' );
					data[ 'callback' ] = 'delete_discounts';

					break;
				case 'delete_permanently':
					data[ 'security' ] = elDiscountsWrapper.attr( 'data-delete_security' );
					data[ 'callback' ] = 'delete_discounts';
					data[ 'data' ][ 'force' ] = 1;

					if( !confirm( DMFWCAdmin[ 'ajaxObj' ][ 'i18n' ][ 'confirmDiscountsDelete' ] ) ) {
						return false;
					}

					break;
				case 'restore':
					data[ 'security' ] = elDiscountsWrapper.attr( 'data-restore_security' );
					data[ 'callback' ] = 'restore_discounts';

					break;
				case 'activate':
					data[ 'security' ] = elDiscountsWrapper.attr( 'data-activate_security' );
					data[ 'callback' ] = 'activate_discounts';
					
					if( !confirm( DMFWCAdmin[ 'ajaxObj' ][ 'i18n' ][ 'confirmDiscountsActivate' ] ) ) {
						return false;
					}
					
					break;
				case 'deactivate':
					data[ 'security' ] = elDiscountsWrapper.attr( 'data-deactivate_security' );
					data[ 'callback' ] = 'deactivate_discounts';
					
					if( !confirm( DMFWCAdmin[ 'ajaxObj' ][ 'i18n' ][ 'confirmDiscountsDeactivate' ] ) ) {
						return false;
					}
					
					break;
			}
			
			elDiscountsWrapper.children( 'table' ).addClass( 'loading' );
			
			$.post( DMFWCAdmin[ 'ajaxObj' ][ 'ajaxUrl' ], data, function( response ) {
				elDiscountsWrapper.children( 'table' ).removeClass( 'loading' );
				
				if( response[ 'success' ] ) {
					switch( elBulkActionsVal ) {
						case 'delete':
						case 'delete_permanently':
						case 'restore':
							DMFWCDiscountsTable.load();

							break;
						case 'activate':
						case 'deactivate':
							$.each( response[ 'data' ][ 'badges' ] || {}, function( postId, badge ) {
								let elBadge = $( '.dmfwc-admin-page [name="cb[]"][value="' + postId + '"]' ).closest( 'tr' ).children( '.d-status' ).children( '.pwp-badge' );

								elBadge.removeClass( 'pwp-badge-primary pwp-badge-info pwp-badge-danger' ).addClass( badge[ 'class' ] );
								elBadge.text( badge[ 'label' ] );

								$( '.dmfwc-admin-page .dmfwc-rule-toggle[data-post_id="' + postId + '"]' ).prop( 'checked', 'activate' === elBulkActionsVal );
							} );

							break;
					}

					if( 'undefined' !== typeof response[ 'data' ][ 'activeDiscountsCount' ] ) {
					$( '.dmfwc-admin-page .active-discounts-count' ).html( response[ 'data' ][ 'activeDiscountsCount' ] );
					}
					
					$.each( response[ 'data' ][ 'statusCounts' ] || {}, function( status, count ) {
						$( '.dmfwc-admin-page [data-status-count="' + status + '"]' ).text( count );
					} );

					if( response[ 'data' ][ 'message' ] ) {
						dmfwcShowToast( 'success', response[ 'data' ][ 'message' ] );
					}
				}
				else {
					if( response[ 'data' ][ 0 ][ 'message' ] ) {
						dmfwcShowToast( 'error', response[ 'data' ][ 0 ][ 'message' ] );
					}
				}
				
				$( '[name="cb[]"]' ).each( function() {
					$( this ).prop( 'checked', false );
				} );
				
				$( '.dmfwc-admin-page #cb-all' ).prop( 'checked', false );
				$( '.dmfwc-admin-page .discounts-bulk-actions' ).val( '' );
			} );
		},
		settingsSubmitClick: function( e ) {
			e.preventDefault();

			let el = $( this );
			let elForm = el.closest( 'form' );
			let elErrors = elForm.find( '.errors' );
			let data = {
				action: DMFWCAdmin[ 'ajaxEndpoint' ],
				callback: 'save_settings',
				security: elForm.attr( 'data-save_settings_security' ),
				data: elForm.serialize(),
			}
			
			DMFWCFields.clearSaveErrors( elForm );

			el.addClass( 'loading' ).attr( 'disabled', 'disabled' );

			$.post( DMFWCAdmin[ 'ajaxObj' ][ 'ajaxUrl' ], data, function( response ) {
				el.removeClass( 'loading' ).removeAttr( 'disabled' );

				if( response[ 'success' ] ) {
					dmfwcShowToast( 'success', response[ 'data' ][ 'message' ] );
				}
				else {
					DMFWCFields.showSettingsErrors( elForm, response[ 'data' ][ 0 ] );
				}
			} );
		},
		panelToggle: function() {
			let el = $( this );
			let elVal = el.val();
			let elTarget = el.attr( 'data-panel_target' );
			
			if( 'undefined' === typeof elTarget || '' === elTarget ) {
				return false;
			}
			let elPanel = $( '[data-panel="' + elTarget + '"]' );

			if( el.is( 'input' ) ) {
				if( '0' === elVal ) {
					elPanel.find( '.pwp-form-card-body' ).addClass( 'hide' );
					elPanel.find( '.pwp-form-card-foot' ).addClass( 'hide' );
					elPanel.find( '.pwp-badge' ).addClass( 'hide' );
				}
				else {
					elPanel.find( '.pwp-form-card-body' ).removeClass( 'hide' );
					elPanel.find( '.pwp-form-card-foot' ).removeClass( 'hide' );
					elPanel.find( '.pwp-badge' ).removeClass( 'hide' );
				}
			}
			else {
				elPanel.find( '.pwp-form-card-body' ).toggleClass( 'hide' );
				elPanel.find( '.pwp-form-card-foot' ).toggleClass( 'hide' );
				elPanel.find( '.pwp-badge' ).toggleClass( 'hide' );
				
				if ( el.find( '.dmfwc-icon-chevron-down' ).length > 0 ) {
					el.find( '.dmfwc-icon-chevron-down' ).replaceWith( DMFWC_ICONS.chevronUp );
				} else {
					el.find( '.dmfwc-icon-chevron-up' ).replaceWith( DMFWC_ICONS.chevronDown );
				}
			}
		},
		settingsSidebarNavClick: function() {
			let el = $( this );
			let panel = el.attr( 'data-settings-panel' );
			let elLayout = el.closest( '.pwp-settings-layout' );

			elLayout.find( '.pwp-settings-nav-btn' ).removeClass( 'active' );
			el.addClass( 'active' );
			elLayout.find( '.pwp-settings-panel' ).removeClass( 'active' );
			elLayout.find( '#settings-panel-' + panel ).addClass( 'active' );

			if( history.replaceState ) {
				history.replaceState( null, null, '#tab-' + el.closest( '.dmfwc-tab-panel' ).attr( 'data-dmfwc-tab' ) + ':' + panel );
			}
		},
	}
	
	DMFWCFields.init();
	
	var DMFWCDragNDrop = {
		elDragSource: null,
		init: function() {
			DMFWCDragNDrop.initEvents();
		},
		initEvents: function() {
			$( document ).on( 'dragstart', '.dmfwc-admin-page [draggable="true"]', DMFWCDragNDrop.Events.handleDragStart );
			$( document ).on( 'dragend', '.dmfwc-admin-page [draggable="true"]', DMFWCDragNDrop.Events.handleDragEnd );
		},
	}
	
	DMFWCDragNDrop.Events = {
		handleDragStart: function( e ) {
			let el = $( e.target );

			el.addClass( 'dragging' );

			DMFWCDragNDrop.elDragSource = el;

			e.originalEvent.dataTransfer.effectAllowed = 'move';
		},
		handleDragEnd: function( e ) {
			e.stopPropagation();

			let el = $( e.target );

			el.removeClass( 'dragging' );

			if ( DMFWCDragNDrop.elDragSource && DMFWCDragNDrop.elDragSource[ 0 ] !== el[ 0 ] ) {
				let sourceClone = DMFWCDragNDrop.elDragSource.clone( true );
				let targetClone = el.clone( true );

				DMFWCDragNDrop.elDragSource.replaceWith( targetClone );
				el.replaceWith( sourceClone );
			}

			return false;
		},
	}
	
	DMFWCDragNDrop.init();
	
	/**
	 * Tier repeater handlers for product-tiered action
	 */
	$( document ).on( 'click', '.dmfwc-tier-add', function( e ) {
		e.preventDefault();
		
		const $container = $( this ).closest( '.dmfwc-tiers' );
		const $repeater = $container.find( '.dmfwc-tiers-repeater' );
		const $template = $repeater.find( '.dmfwc-tier-template' );
		const $clone = $template.clone();
		
		$clone.removeClass( 'dmfwc-tier-template' );
		$clone.appendTo( $repeater );
	} );
	
	$( document ).on( 'click', '.dmfwc-tier-remove', function( e ) {
		e.preventDefault();

		const $row = $( this ).closest( '.dmfwc-tier-row' );
		if ( ! $row.hasClass( 'dmfwc-tier-template' ) ) {
			$row.remove();
		}
	} );

	/**
	 * Tier repeater handlers for the bogo-tiered action.
	 */
	$( document ).on( 'click', '.dmfwc-bogo-tier-add', function( e ) {
		e.preventDefault();

		const $container = $( this ).closest( '.dmfwc-bogo-tiers' );
		const $repeater = $container.find( '.dmfwc-bogo-tiers-repeater' );
		const $template = $repeater.find( '.dmfwc-bogo-tier-template' );
		const $clone = $template.clone();

		$clone.removeClass( 'dmfwc-bogo-tier-template' );
		$clone.appendTo( $repeater );
	} );

	$( document ).on( 'click', '.dmfwc-bogo-tier-remove', function( e ) {
		e.preventDefault();

		const $row = $( this ).closest( '.dmfwc-bogo-tier-row' );
		if ( ! $row.hasClass( 'dmfwc-bogo-tier-template' ) ) {
			$row.remove();
		}
	} );

	const DMFWC_PRODUCT_SCOPE_ACTIONS = [ 'product-percentage', 'product-fixed', 'product-price', 'product-tiered', 'bundle-price', 'bogo-percentage', 'bogo-tiered', 'bogo-free', 'bogo-cross-percentage' ];
	const DMFWC_CART_SCOPE_ACTIONS    = [ 'cart-percentage-subtotal', 'cart-fixed-subtotal', 'cart-percentage-total', 'cart-fixed-total' ];

	function dmfwcRefreshDisplayScopes() {
		const selected = $( '[name="dmfwc_discount_actions[]"]' ).map( function() {
			return $( this ).val();
		} ).get();

		const hasProduct = selected.some( function( v ) {
			return DMFWC_PRODUCT_SCOPE_ACTIONS.indexOf( v ) !== -1;
		} );

		const hasCart = selected.some( function( v ) {
			return DMFWC_CART_SCOPE_ACTIONS.indexOf( v ) !== -1;
		} );

		const hasBogo = selected.indexOf( 'bogo-percentage' ) !== -1 || selected.indexOf( 'bogo-tiered' ) !== -1 || selected.indexOf( 'bogo-cross-percentage' ) !== -1;

		$( '.dmfwc-display-scope-product' ).toggle( hasProduct );
		$( '.dmfwc-display-scope-cart' ).toggle( hasCart );
		$( '.dmfwc-bogo-repeat' ).toggle( hasBogo );
	}

	$( 'body' ).on( 'dmfwc_discount_actions_changed', dmfwcRefreshDisplayScopes );
	dmfwcRefreshDisplayScopes();

	/**
	 * Hides the two dependent meta fields on the Display tab: the label wording is
	 * meaningless while the label is switched off, and the custom text is only read
	 * when the source select actually names it.
	 */
	function dmfwcRefreshMetaLabelFields() {
		const showLabel = $( '#dmfwc_discount_display_meta_show_label' ).is( ':checked' );
		const source    = $( '[name="dmfwc_discount_display_meta_source"]' ).val();

		$( '.dmfwc-meta-label-field' ).toggle( showLabel );
		$( '.dmfwc-meta-custom-text-field' ).toggle( 'custom' === source );
	}

	$( document ).on( 'change', '#dmfwc_discount_display_meta_show_label, [name="dmfwc_discount_display_meta_source"]', dmfwcRefreshMetaLabelFields );
	$( 'body' ).on( 'dmfwc_populate_fields_done', dmfwcRefreshMetaLabelFields );
	dmfwcRefreshMetaLabelFields();

	/**
	 * Hides the spend more wording while the spend more message is switched off.
	 */
	function dmfwcRefreshSpendMoreFields() {
		$( '.dmfwc-spend-more-text-field' ).toggle( $( '#dmfwc_discount_display_spend_more' ).is( ':checked' ) );
	}

	$( document ).on( 'change', '#dmfwc_discount_display_spend_more', dmfwcRefreshSpendMoreFields );
	$( 'body' ).on( 'dmfwc_populate_fields_done', dmfwcRefreshSpendMoreFields );
	dmfwcRefreshSpendMoreFields();

	/**
	 * Hides the bulk discount table switch while the discount is off single product pages.
	 */
	function dmfwcRefreshBulkTableField() {
		$( '.dmfwc-bulk-table-field' ).toggle( $( '#dmfwc_discount_display_on_single_product_pages' ).is( ':checked' ) );
	}

	$( document ).on( 'change', '#dmfwc_discount_display_on_single_product_pages', dmfwcRefreshBulkTableField );
	$( 'body' ).on( 'dmfwc_populate_fields_done', dmfwcRefreshBulkTableField );
	dmfwcRefreshBulkTableField();
} );