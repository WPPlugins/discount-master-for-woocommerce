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
		ajaxEndpoint: 'admin_ajax_endpoint',
		urlParams: new URLSearchParams( window.location.search ),
	}
	
	var DMFWCSortable = {
		tab: DMFWCAdmin[ 'urlParams' ].get( 'tab' ),
		page: DMFWCAdmin[ 'urlParams' ].get( 'page' ),
		init: function() {
			if( 'dmfwc-discounts' === DMFWCSortable.page && null === DMFWCSortable.tab ) {
				DMFWCSortable.initElement( $( '.discounts-table-wrapper tbody' )[ 0 ], { draggable: 'tr' } );
			}
			
			if( 'dmfwc-discounts' === DMFWCSortable.page && 'edit-discount' === DMFWCSortable.tab ) {
				DMFWCSortable.initElement( $( '.dmfwc-repeater-items' )[ 0 ], { draggable: '.row' } );
			}
			
			DMFWCSortable.initEvents();
		},
		initEvents: function() {
			$( document ).on( 'dragend', '.discounts-table-wrapper tbody', DMFWCSortable.discountsTableSortableStop );
		},
		initElement: function( el, options ) {
			let sortableSettings = {
				handle: '.dashicons-move',
				multiDrag: true,
				fallbackTolerance: 3,
			};
			
			if( 'undefined' !== typeof options ) {
				sortableSettings = $.extend( true, sortableSettings, options );
			}
			
			Sortable.create( el, sortableSettings );
		},
		discountsTableSortableStop: function() {
			let data = {
				action: DMFWCAdmin[ 'ajaxEndpoint' ],
				security: $( '.discounts-table-wrapper' ).attr( 'data-menu_order_security' ),
				callback: 'update_discounts_menu_order',
				data: {
					discountIds: [],
				},
			}
			
			$.each( $( '.discounts-table-wrapper tbody tr' ), function() {
				data[ 'data' ][ 'discountIds' ].push( $( this ).children( '.d-cb' ).attr( 'data-post_id' ) );
			} );
			
			$.post( DMFWCAdmin[ 'ajaxObj' ][ 'ajaxUrl' ], data, function( response ) {
				if( response[ 'success' ] ) {
					$.each( $( '.discounts-table-wrapper tbody tr' ), function( index, element ) {
						$( this ).children( '.d-menu-order' ).text( index + 1 );
					} );
				}
			} );
		},
	}
	
	DMFWCSortable.init();
	
	var DMFWCActions = {
		init: function() {
			let elDMFWC = $( '.dmfwc' );
			
			elDMFWC.on( 'click', '#export-discounts', DMFWCActions.Events.exportDiscounts );
			elDMFWC.on( 'click', '#import-discounts', DMFWCActions.Events.importDiscounts );
		},
	}
	
	DMFWCActions.Events = {
		exportDiscounts: function( e ) {
			let el = $( this );
			let data = {
				action: DMFWCAdmin[ 'ajaxEndpoint' ],
				security: el.attr( 'data-security' ),
				callback: 'export_discounts',
			}
			
			el.addClass( 'loading' );
			
			$.post( DMFWCAdmin[ 'ajaxObj' ][ 'ajaxUrl' ], data, function( response ) {
				el.removeClass( 'loading' );
				
				if( response[ 'success' ] ) {
					let elExportResults = $( '.export-results' );
					
					if( !elExportResults.hasClass( 'm-t-10' ) ) {
						elExportResults.addClass( 'm-t-10' );
					}
					
					if( response[ 'data' ][ 'file' ] ) {
						let downloadLink = $( '<a href="' + response[ 'data' ][ 'file' ] + '">Download CSV</a>' );
						
						elExportResults.html( downloadLink );
						downloadLink[ 0 ].click();
						downloadLink.remove();
					}
					
					if( response[ 'data' ][ 'message' ] ) {
						elExportResults.html( '<div class="alert alert-success m-t-10 animated fadeInUp"><span class="dashicons dashicons-yes icon"></span> ' + dmfwcEscHtml( response[ 'data' ][ 'message' ] ) + '</div>' );
					}
				}
				else {
					if( response[ 'data' ][ 0 ][ 'message' ] ) {
						elExportResults.html( '<div class="alert alert-danger m-t-10 animated fadeInUp"><span class="dashicons dashicons-no icon"></span> ' + dmfwcEscHtml( response[ 'data' ][ 0 ][ 'message' ] ) + '</div>' );
					}
				}
			} );
		},
		importDiscounts: function( e ) {
			e.preventDefault();
			
			let el = $( this );
			let elImportResults = $( '.import-results' );
			let formData = new FormData();
			
			formData.append( 'file', $( '#dmfwc_import-discounts-file' )[ 0 ].files[ 0 ] );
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
							elImportResults.html( '<div class="alert alert-success m-t-10 animated fadeInUp"><span class="dashicons dashicons-yes icon"></span> ' + dmfwcEscHtml( response[ 'data' ][ 'message' ] ) + '</div>' );
						}
					}
					else {
						if( response[ 'data' ][ 0 ][ 'message' ] ) {
							elImportResults.html( '<div class="alert alert-danger m-t-10 animated fadeInUp"><span class="dashicons dashicons-no icon"></span> ' + dmfwcEscHtml( response[ 'data' ][ 0 ][ 'message' ] ) + '</div>' );
						}
					}
				},
			} );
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
				elLicenseResults.html( '<div class="alert alert-danger m-t-10 animated fadeInUp m-t-20"><span class="dashicons dashicons-no icon"></span> ' + DMFWCAdmin[ 'ajaxObj' ][ 'i18n' ][ 'licenseKeyEmpty' ] + '</div>' );
				
				return;
			}
			
			el.addClass( 'loading' );
			
			$.post( DMFWCAdmin[ 'ajaxObj' ][ 'ajaxUrl' ], data, function( response ) {
				el.removeClass( 'loading' );
				
				if( response[ 'success' ] ) {
					if( response[ 'data' ][ 'message' ] ) {
						elLicenseResults.html( '<div class="alert alert-success m-t-10 animated fadeInUp m-t-20"><span class="dashicons dashicons-yes icon"></span> ' + dmfwcEscHtml( response[ 'data' ][ 'message' ] ) + '</div>' );
					}
				}
				else {
					if( response[ 'data' ][ 0 ][ 'message' ] ) {
						elLicenseResults.html( '<div class="alert alert-danger m-t-10 animated fadeInUp m-t-20"><span class="dashicons dashicons-no icon"></span> ' + dmfwcEscHtml( response[ 'data' ][ 0 ][ 'message' ] ) + '</div>' );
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
			$( document ).on( 'keyup', '.dmfwc .only-numeric', DMFWCHelpers.Events.onlyNumeric );
			$( document ).on( 'click', '.dmfwc header nav ul li.disabled', DMFWCHelpers.Events.disabledNavItem );
		},
		onlyNumeric: function() {
			let el = $( this );
			
			el.val( el.val().replace( /[^0-9.]/g, '' ).replace( /(\..*)\./g, '$1' ) );
		},
		disabledNavItem: function( e ) {
			let elAlert = $( '.page-header .alert' );
			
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
			$( document ).on( 'click', '.dmfwc .repeater-add', DMFWCRepeater.repeaterAdd );
			$( document ).on( 'click', '.dmfwc .repeater-remove', DMFWCRepeater.repeaterRemove );
			$( document ).on( 'click', '.dmfwc .repeater-clone', DMFWCRepeater.repeaterClone );
		},
		repeaterAdd: function( e ) {
			e.preventDefault();
			
			let el = $( this );
			let elParentPanel = el.parents( '.panel' );
			let elRepeater = elParentPanel.find( '.dmfwc-repeater' );
			let elRepeaterTemplate = elParentPanel.find( '.dmfwc-repeater-template' );
			let elRepeaterItems = elRepeater.find( '.dmfwc-repeater-items' );
			let elRepeaterItemClone = elRepeaterTemplate.clone();
			
			elRepeaterItemClone.removeClass( 'dmfwc-repeater-template' ).addClass( 'repeater-item' );
			elRepeaterItems.append( elRepeaterItemClone );
			
			$.each( elRepeaterItemClone.find( 'select' ), function() {
				$( this ).trigger( 'change' );
			} );
			
			DMFWCSortable.initElement( elRepeaterItems[ 0 ], { draggable: '.row' } );
		},
		repeaterRemove: function( e ) {
			e.preventDefault();
			
			let el = $( this );
			let elRepeaterItem = el.closest( '.repeater-item' );
			
			elRepeaterItem.addClass( 'fadeInDown' );
			
			setTimeout(
				function() {
					elRepeaterItem.remove();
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
			$( document ).on( 'click', '.dmfwc .tabs-steps li', DMFWCTabs.Events.steps );
			$( document ).on( 'click', '.dmfwc .tabs .btn-prev', DMFWCTabs.Events.buttonsPrev );
			$( document ).on( 'click', '.dmfwc .tabs .btn-next', DMFWCTabs.Events.buttonsNext );
		},
	}
	
	DMFWCTabs.Events = {
		steps: function( e ) {
			e.preventDefault();
			
			let el = $( this );
			let tabId = el.attr( 'data-tab' );
			let elParentsNav = el.parents( '.tabs-steps' );
			let elTargetTabs = $( '[data-tabs="' + elParentsNav.attr( 'data-tabs' ) + '"]' );
			
			elTargetTabs.find( 'li' ).removeClass( 'active' );
			elTargetTabs.find( '.tab-content' ).removeClass( 'active' );
			
			el.addClass( 'active' );
			elTargetTabs.find( '.tab-content[data-tab="' + tabId + '"]' ).addClass( 'active' );
			elTargetTabs.find( '.tab-content[data-tab="' + tabId + '"]' ).find( 'input[type="hidden"]' ).change();
		},
		buttonsPrev: function( e ) {
			e.preventDefault();
			
			let navCurrentStep = parseInt( $( '.dmfwc .tabs-steps li.active' ).attr( 'data-step' ) );
			
			$( '.dmfwc .tabs-steps li[data-step="' + ( navCurrentStep - 1 ) + '"]' ).trigger( 'click' );
		},
		buttonsNext: function( e ) {
			e.preventDefault();
			
			let navCurrentStep = parseInt( $( '.dmfwc .tabs-steps li.active' ).attr( 'data-step' ) );
			
			$( '.dmfwc .tabs-steps li[data-step="' + ( navCurrentStep + 1 ) + '"]' ).trigger( 'click' );
		},
	}
	
	DMFWCTabs.init();
	
	var DMFWCToggles = {
		init: function() {
			DMFWCToggles.initEvents();
			
		},
		initEvents: function() {
			$( document ).on( 'click', '.dmfwc .toggle', DMFWCToggles.Events.toggleClicked );
		},
	}
	
	DMFWCToggles.Events = {
		toggleClicked: function( e ) {
			e.preventDefault();
			
			let el = $( this );
			let elTarget = $( '.toggle-content[data-target="' + el.attr( 'data-target' ) + '"]' );
			
			el.find( '.dashicons' ).toggleClass( 'dashicons-plus dashicons-minus' );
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
		init: function() {
			DMFWCFields.initEvents();
			
			$( '#save-discount-submit' ).removeAttr( 'disabled' );
			$( '#save-and-activate-discount-submit' ).removeAttr( 'disabled' );
			
			if( 'edit-discount' === DMFWCAdmin[ 'urlParams' ].get( 'tab' ) ) {
				DMFWCFields.populateDiscountFields();
			}
		},
		initEvents: function() {
			let elDMFWC = $( '.dmfwc' );
			
			elDMFWC.on( 'keyup', 'input[type="search"]:not(.dmfwc-pro-field)', DMFWCFields.Events.searchKeyup );
			elDMFWC.on( 'focus', 'input[type="search"]', DMFWCFields.Events.searchFocus );
			elDMFWC.on( 'search', 'input[type="search"]', DMFWCFields.Events.searchSearch );
			elDMFWC.on( 'change', '.form-group input[type="hidden"]', DMFWCFields.Events.searchChange );
			elDMFWC.on( 'click', DMFWCFields.Events.clickNotSearchResults );
			$( document ).on( 'click', '.form-group .search-results li', DMFWCFields.Events.searchResultItemClick );
			elDMFWC.on( 'click', '.selected-values .selected-value .item-remove', DMFWCFields.Events.selectedValueItemRemoveClick );
			elDMFWC.on( 'click', 'a.page-numbers', DMFWCFields.Events.pageNumbersClick );
			elDMFWC.on( 'click', '.show-all-results', DMFWCFields.Events.showAllResultsClick );
			elDMFWC.on( 'click', '.select-all-results', DMFWCFields.Events.selectAllResultsClick );
			elDMFWC.on( 'keyup', '.go-to-page input[type="text"]', DMFWCFields.Events.goToPageKeyup );
			elDMFWC.on( 'change', '.form-group .posts-per-page', DMFWCFields.Events.postsPerPageChanged );
			elDMFWC.on( 'click', '.form-group input[type="checkbox"]', DMFWCFields.Events.checkboxChanged );
			elDMFWC.on( 'click', '#cb-all', DMFWCFields.Events.cbAllClick );
			//elDMFWC.on( 'change', '.form-group [name="dmfwc_discount_activated"]', DMFWCFields.Events.discountActivatedChanged );
			elDMFWC.on( 'change', '.form-group [name="dmfwc_discount_actions[]"]', DMFWCFields.Events.discountActionsChanged );
			elDMFWC.on( 'change', '.form-group [name="dmfwc_discount_conditions[]"]', DMFWCFields.Events.discountConditionsChanged );
			elDMFWC.on( 'click', '#save-discount-submit', DMFWCFields.Events.saveDiscountSubmitClick );
			elDMFWC.on( 'click', '#save-and-activate-discount-submit', DMFWCFields.Events.saveDiscountSubmitClick );
			elDMFWC.on( 'click', '.btn-actions[data-action="delete"]', DMFWCFields.Events.discountsDeleteButtonClick );
			elDMFWC.on( 'click', '.btn-actions[data-action="duplicate"]', DMFWCFields.Events.discountsDuplicateButtonClick );
			elDMFWC.on( 'input', '#discount-search-filter', DMFWCFields.Events.discountsSearchFilter );
			elDMFWC.on( 'change', '.discounts-bulk-actions', DMFWCFields.Events.discountsBulkActionsChanged );
			elDMFWC.on( 'click', '#btn-discounts-bulk-actions', DMFWCFields.Events.btnDiscountsBulkActionsClick );
			elDMFWC.on( 'click', '[data-panel_toggle="true"]', DMFWCFields.Events.panelToggle );
			elDMFWC.on( 'change', '[name="dmfwc_cross_subtotal_activated"]', DMFWCFields.Events.settingsSwitchChanged );
			elDMFWC.on( 'change', '[name="dmfwc_cross_total_activated"]', DMFWCFields.Events.settingsSwitchChanged );
			elDMFWC.on( 'change', '[name="dmfwc_you_saved_activated"]', DMFWCFields.Events.settingsSwitchChanged );
			elDMFWC.on( 'click', '#dmfwc-settings-submit', DMFWCFields.Events.settingsSubmitClick );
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
					alert( responseData[ 0 ][ 'message' ] );
					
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
							case 'dmfwc_discount_display_on_checkout': {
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
							case 'post_title': {
								$( '[name="dmfwc_' + key + '"]' ).val( value );
								
								break;
							}
							case 'post_content': {
								$( '[name="dmfwc_' + key + '"]' ).val( value );
								
								tinymce.get( 'dmfwc_post_content' ).setContent( value );
								
								break;
							}
							case 'dmfwc_discount_notes': {
								$( '[name="dmfwc_discount_notes"]' ).val( value );

								break;
							}
							case 'dmfwc_discount_stop_processing': {
								let stopVal = parseInt( value );

								if ( 1 === stopVal ) {
									$( '[id="dmfwc_discount_stop_processing"]' ).val( stopVal ).attr( 'checked', 'checked' );
								}
								else {
									$( '[id="dmfwc_discount_stop_processing"]' ).val( 0 ).removeAttr( 'checked' );
								}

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
							case 'dmfwc_discount_amount': {
								$( '[name="' + key + '"]' ).val( value[ 0 ] );
								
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
									
									if( 'product-percentage' === _value || 'product-fixed' === _value ) {
										let elFormGroup = row.find( '[name="dmfwc_discount_actions_products[]"]' ).closest( '.form-group' );
										let selectedValues = responseData[ 'dmfwc_discount_actions_products' ][ ( _key ) ];
										
										$.each( selectedValues, function( __key, __value ) {
											let returnValue = '(' + __key + ') ' + __value;
											
											if( 0 === __key ) {
												returnValue = '(all) all';
												
												DMFWCFields.Events.searchUpdateValues( elFormGroup, 'all', 'add' );
											}
											else {
												DMFWCFields.Events.searchUpdateValues( elFormGroup, __key, 'add' );
											}
											
											DMFWCFields.Events.searchUpdateSelectedValues( elFormGroup, __key, 'add', returnValue );
										} );
										
										row.find( '[name="dmfwc_discount_actions_amount[]"]' ).val( responseData[ 'dmfwc_discount_actions_amount' ][ _key ] );
									}
									else if( 'cart-percentage-subtotal' === _value || 'cart-fixed-subtotal' === _value || 'cart-percentage-total' === _value || 'cart-fixed-total' === _value ) {
										row.find( '[name="dmfwc_discount_actions_amount[]"]' ).val( responseData[ 'dmfwc_discount_actions_amount' ][ _key ] );
									}
									else if( 'bogo-percentage' === _value ) {
										row.find( '[name="dmfwc_discount_actions_amount[]"]' ).val( responseData[ 'dmfwc_discount_actions_amount' ][ _key ] );
										row.find( '[name="dmfwc_discount_actions_bogo_quantity[]"]' ).val( responseData[ 'dmfwc_discount_actions_bogo_quantity' ][ _key ] );

										let elBogoFormGroup = row.find( '[name="dmfwc_discount_actions_products[]"]' ).closest( '.form-group' );
										let bogoSelectedValues = responseData[ 'dmfwc_discount_actions_products' ][ _key ];

										$.each( bogoSelectedValues, function( __key, __value ) {
											let returnValue = '(' + __key + ') ' + __value;

											if( 0 === __key ) {
												returnValue = '(all) all';

												DMFWCFields.Events.searchUpdateValues( elBogoFormGroup, 'all', 'add' );
											}
											else {
												DMFWCFields.Events.searchUpdateValues( elBogoFormGroup, __key, 'add' );
											}

											DMFWCFields.Events.searchUpdateSelectedValues( elBogoFormGroup, __key, 'add', returnValue );
										} );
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
									
									row.find( '[name="dmfwc_discount_conditions[]"]' ).val( _value ).trigger( 'change' );
									
									if( 'products' === _value ) {
										let elFormGroup = row.find( '[name="dmfwc_discount_conditions_products[]"]' ).closest( '.form-group' );
										
										elFormGroup.attr( 'class', 'form-group col-lg-9 col-xs-12' );
										elFormGroup.find( '.description' ).html( DMFWCAdmin[ 'ajaxObj' ][ 'i18n' ][ 'productsDescription' ] );

										let selectedValues = responseData[ 'dmfwc_discount_conditions_products' ][ _key ];
										
										$.each( selectedValues, function( __key, __value ) {
											DMFWCFields.Events.searchUpdateValues( elFormGroup, __key, 'add' );
											DMFWCFields.Events.searchUpdateSelectedValues( elFormGroup, __key, 'add', __value );
										} );
										
										row.find( '[name="dmfwc_discount_conditions_include_exclude[]"]' ).val( responseData[ 'dmfwc_discount_conditions_include_exclude' ][ _key ] );
									}
									else if( 'product-category' === _value ) {
										let elFormGroup = row.find( '[name="dmfwc_discount_conditions_product_categories[]"]' ).closest( '.form-group' );
										let selectedValues = responseData[ 'dmfwc_discount_conditions_product_categories' ][ _key ];
										
										$.each( selectedValues, function( __key, __value ) {
											let newKey = Object.keys( __value );
											let newValue = Object.values( __value );
											let returnValue = '(' + newKey + ') ' + newValue;
											
											DMFWCFields.Events.searchUpdateValues( elFormGroup, newKey, 'add' );
											DMFWCFields.Events.searchUpdateSelectedValues( elFormGroup, newKey, 'add', returnValue );
										} );
										
										row.find( '[name="dmfwc_discount_conditions_include_exclude[]"]' ).val( responseData[ 'dmfwc_discount_conditions_include_exclude' ][ _key ] );
									}
									else if( 'product-tag' === _value ) {
										let elFormGroup = row.find( '[name="dmfwc_discount_conditions_product_tags[]"]' ).closest( '.form-group' );
										let selectedValues = responseData[ 'dmfwc_discount_conditions_product_tags' ][ _key ];
										
										$.each( selectedValues, function( __key, __value ) {
											let newKey = Object.keys( __value );
											let newValue = Object.values( __value );
											let returnValue = '(' + newKey + ') ' + newValue;
											
											DMFWCFields.Events.searchUpdateValues( elFormGroup, newKey, 'add' );
											DMFWCFields.Events.searchUpdateSelectedValues( elFormGroup, newKey, 'add', returnValue );
										} );
										
										row.find( '[name="dmfwc_discount_conditions_include_exclude[]"]' ).val( responseData[ 'dmfwc_discount_conditions_include_exclude' ][ _key ] );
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
									else if( 'user-logged-in' === _value ) {
										row.find( '[name="dmfwc_discount_conditions_include_exclude[]"]' ).val( responseData[ 'dmfwc_discount_conditions_include_exclude' ][ _key ] );
									}
								} );
								
								break;
							}
						}
					} );
				}
				
				$( 'body' ).trigger( 'dmfwc_populate_fields_done', [responseData] );
			} );
		},
	};
	
	DMFWCFields.Events = {
		searchKeyup: function( e ) {
			let validKeys = /[\p{L}\p{N}]/u;
			
			if( !validKeys.test( e.key ) && ( e.ctrlKey && 'v' !== e.key ) ) {
				return;
			}
			
			let el = $( this );
			let elResults = el.siblings( '.search-results' );
			let elFormGroup = el.closest( '.form-group' );
			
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
		searchChange: function() {
			let el = $( this );
			let elInputSearch = el.siblings( 'input[type="search"]' );
			
			setTimeout(
				function() {
					let elSelectedValuesHeight = Math.round( el.siblings( '.selected-values' ).height() );
					
					elInputSearch.css( 'padding-top', elSelectedValuesHeight + 8 + 'px' );
				},
				100,
			);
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
				//currentValues.splice( currentValues.indexOf( _postId ), 1 );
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
				elSelectedValues.empty().append( '<li class="selected-value" data-post_id="' + dmfwcEscHtml( postID ) + '">' + dmfwcEscHtml( elText ) + '<span class="item-remove"><span class="dashicons icon dashicons-no-alt"></span></span></li>' );
			}
			else if( 'add' === action && 0 === elSelectedValues.find( '.selected-value[data-post_id="' + dmfwcEscHtml( postID ) + '"]' ).length ) {
				elSelectedValues.append( '<li class="selected-value" data-post_id="' + dmfwcEscHtml( postID ) + '">' + dmfwcEscHtml( elText ) + '<span class="item-remove"><span class="dashicons icon dashicons-no-alt"></span></span></li>' );
			}
			else {
				elSelectedValues.find( '.selected-value[data-post_id="' + postID + '"]' ).remove();
			}
		},
		searchResultItemClick: function() {
			let el = $( this );
			let elText = el.text();
			let elDataPostID = el.attr( 'data-post_id' );
			let elFormGroup = el.closest( '.form-group' );
			let elSearchResults = elFormGroup.children( '.search-results' );
			let elInputSearch = elFormGroup.children( 'input[type="search"]' );
			let elInputSearchDataMultiple = decodeURI( elInputSearch.attr( 'data-multiple' ) );
			let dataSearch = elInputSearch.attr( 'data-search' );
			let allowedSearches = ['products', 'product_cat', 'product_tag', 'shipping_methods'];
			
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
			let elFormGroup = el.closest( '.form-group' );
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
				$( e.target ).hasClass( 'selected-value' ) ||
				$( e.target ).closest( '.search-results' ).length > 0
			) {
				return;
			}
			
			$( '.dmfwc .search-results' ).removeClass( 'show' );
		},
		pageNumbersClick: function( e ) {
			e.preventDefault();
			
			let page = parseInt( DMFWCQuery[ 'queryArgs' ][ 'data' ][ 'page' ] );
			let el = $( this );
			let elText = el.text().replace( /\D/g, '' );
			let elFormGroup = el.closest( '.form-group' );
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
			let elFormGroup = el.closest( '.form-group' );
			let elInputSearch = elFormGroup.children( 'input[type="search"]' );
			let elInputSearchDataMaster = decodeURI( elInputSearch.attr( 'data-master' ) );
			let elResults = elFormGroup.children( '.search-results' );
			let dataSearch = elInputSearch.attr( 'data-search' );
			let allowedSearch = ['products', 'product_cat', 'product_tag', 'shipping_methods'];
			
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
					elResults.html( '<div class="alert alert-danger">' + dmfwcEscHtml( response[ 'data' ][ 0 ][ 'message' ] ) + '</div>' ).addClass( 'show' );
				}
			} );
		},
		selectAllResultsClick: function() {
			let el = $( this );
			let elFormGroup = el.closest( '.form-group' );
			let elInputSearch = elFormGroup.children( 'input[type="search"]' );
			let elInputHidden = elFormGroup.children( 'input[type="hidden"]' );
			let elSelectedValues = elFormGroup.children( '.selected-values' );
			let selectedValue = DMFWCAdmin[ 'ajaxObj' ][ 'i18n' ][ 'all' ].toLowerCase();
			
			elInputSearch.val( '' );
			elInputHidden.val( 'all' ).trigger( 'change' );
			elSelectedValues.html( '<li class="selected-value" data-post_id="all">(' + dmfwcEscHtml( selectedValue ) + ') ' + dmfwcEscHtml( selectedValue ) + '<span class="item-remove"><span class="dashicons dashicons-no-alt icon"></span></span></li>' );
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
				
				alert( DMFWCAdmin[ 'ajaxObj' ][ 'i18n' ][ 'paginationOutOfRange' ] );
				
				return false;
			}
			
			let elFormGroup = el.closest( '.search-results' ).closest( '.form-group' );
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
			let elFormGroup = el.closest( '.search-results' ).closest( '.form-group' );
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
			let elCbs = el.closest( '.discounts-table-wrapper' ).find( '[name="cb[]"]' );
			
			if( el.is( ':checked' ) ) {
				elCbs.prop( 'checked', true );
			}
			else {
				elCbs.prop( 'checked', false );
			}
		},
		discountActionsChanged: function( e ) {
			let el = $( this );
			let elParentRow = el.closest( '.row' );
			
			elParentRow.find( '.form-group' ).addClass( 'hide' );
			elParentRow.find( '[name="dmfwc_discount_actions[]"]' ).closest( '.form-group' ).removeClass( 'hide' );

			// Reset BOGO column sizing back to defaults.
			elParentRow.find( '[name="dmfwc_discount_actions_amount[]"]' ).closest( '.form-group' ).removeClass( 'col-sm-3' ).addClass( 'col-sm-6' );
			elParentRow.find( '[name="dmfwc_discount_actions_bogo_quantity[]"]' ).closest( '.form-group' ).removeClass( 'col-sm-3' ).addClass( 'col-sm-6' );

			switch( el.val() ) {
				case 'cart-percentage-subtotal':
				case 'cart-fixed-subtotal':
				case 'cart-percentage-total':
				case 'cart-fixed-total':
					elParentRow.find( '[name="dmfwc_discount_actions_amount[]"]' ).closest( '.form-group' ).removeClass( 'hide' );

					break;
				case 'product-percentage':
				case 'product-fixed':
					elParentRow.find( '[name="dmfwc_discount_actions_amount[]"]' ).closest( '.form-group' ).removeClass( 'hide' );
					elParentRow.find( '[name="dmfwc_discount_actions_products[]"]' ).closest( '.form-group' ).removeClass( 'hide' );

					break;
				case 'free-shipping':
					elParentRow.find( '[name="dmfwc_discount_actions_shipping_methods[]"]' ).closest( '.form-group' ).removeClass( 'hide' );
					break;
				case 'bogo-percentage':
					elParentRow.find( '[name="dmfwc_discount_actions_amount[]"]' ).closest( '.form-group' ).removeClass( 'hide' ).removeClass( 'col-sm-6' ).addClass( 'col-sm-3' );
					elParentRow.find( '[name="dmfwc_discount_actions_bogo_quantity[]"]' ).closest( '.form-group' ).removeClass( 'hide' ).removeClass( 'col-sm-6' ).addClass( 'col-sm-3' );
					elParentRow.find( '[name="dmfwc_discount_actions_products[]"]' ).closest( '.form-group' ).removeClass( 'hide' );

					break;
				case 'bogo-free':
					elParentRow.find( '[name="dmfwc_discount_actions_bogo_quantity[]"]' ).closest( '.form-group' ).removeClass( 'hide' );
					elParentRow.find( '[name="dmfwc_discount_actions_products[]"]' ).closest( '.form-group' ).removeClass( 'hide' );

					break;
				case 'product-tiered':
					elParentRow.find( '.dmfwc-tiers' ).removeClass( 'hide' );
					elParentRow.find( '[name="dmfwc_discount_actions_products[]"]' ).closest( '.form-group' ).removeClass( 'hide' );

					break;
				case 'shipping-percentage':
				case 'shipping-fixed':
					elParentRow.find( '[name="dmfwc_discount_actions_amount[]"]' ).closest( '.form-group' ).removeClass( 'hide' );
					elParentRow.find( '[name="dmfwc_discount_actions_shipping_methods[]"]' ).closest( '.form-group' ).removeClass( 'hide' );

					break;
			}
			
			$( 'body' ).trigger( 'dmfwc_discount_actions_changed', [e, el] );
		},
		discountConditionsChanged: function( e ) {
			let el = $( this );
			let elParentFormGroup = el.closest( '.form-group' );
			let elParentRow = el.closest( '.row' );
			
			elParentRow.find( '.form-group' ).addClass( 'hide' );
			elParentFormGroup.removeClass( 'hide' );
			
			switch( el.val() ) {
				case 'products':
					elParentRow.find( '[name="dmfwc_discount_conditions_include_exclude[]"]' ).val( 'include' ).closest( '.form-group' ).removeClass( 'hide' );
					elParentRow.find( '[name="dmfwc_discount_conditions_products[]"]' ).closest( '.form-group' ).removeClass( 'col-lg-9' ).addClass( 'col-lg-7' ).removeClass( 'hide' );
					
					break;
				case 'product-category':
					elParentRow.find( '[name="dmfwc_discount_conditions_include_exclude[]"]' ).val( 'include' ).closest( '.form-group' ).removeClass( 'hide' );
					elParentRow.find( '[name="dmfwc_discount_conditions_product_categories[]"]' ).closest( '.form-group' ).removeClass( 'hide' );
					
					break;
				case 'product-tag':
					elParentRow.find( '[name="dmfwc_discount_conditions_include_exclude[]"]' ).val( 'include' ).closest( '.form-group' ).removeClass( 'hide' );
					elParentRow.find( '[name="dmfwc_discount_conditions_product_tags[]"]' ).closest( '.form-group' ).removeClass( 'hide' );
					
					break;
				case 'cart-subtotal':
					elParentRow.find( '[name="dmfwc_discount_conditions_cart_subtotal_operator[]"]' ).closest( '.form-group' ).removeClass( 'hide' );
					elParentRow.find( '[name="dmfwc_discount_conditions_cart_subtotal_value[]"]' ).closest( '.form-group' ).removeClass( 'hide' );
					
					break;
				case 'cart-total':
					elParentRow.find( '[name="dmfwc_discount_conditions_cart_total_operator[]"]' ).closest( '.form-group' ).removeClass( 'hide' );
					elParentRow.find( '[name="dmfwc_discount_conditions_cart_total_value[]"]' ).closest( '.form-group' ).removeClass( 'hide' );

					break;
				case 'cart-quantity':
					elParentRow.find( '[name="dmfwc_discount_conditions_cart_quantity_operator[]"]' ).closest( '.form-group' ).removeClass( 'hide' );
					elParentRow.find( '[name="dmfwc_discount_conditions_cart_quantity_value[]"]' ).closest( '.form-group' ).removeClass( 'hide' );

					break;
				case 'cart-distinct-items':
					elParentRow.find( '[name="dmfwc_discount_conditions_cart_distinct_items_operator[]"]' ).closest( '.form-group' ).removeClass( 'hide' );
					elParentRow.find( '[name="dmfwc_discount_conditions_cart_distinct_items_value[]"]' ).closest( '.form-group' ).removeClass( 'hide' );

					break;
				case 'user-logged-in':
					elParentRow.find( '[name="dmfwc_discount_conditions_include_exclude[]"]' ).val( 'include' ).closest( '.form-group' ).removeClass( 'hide' );

					break;
				case 'shipping-methods':
					elParentRow.find( '[name="dmfwc_discount_conditions_include_exclude[]"]' ).val( 'include' ).closest( '.form-group' ).removeClass( 'hide' );
					elParentRow.find( '[name="dmfwc_discount_conditions_shipping_methods[]"]' ).closest( '.form-group' ).removeClass( 'hide' );

					break;
			}
			
			$( 'body' ).trigger( 'dmfwc_discount_conditions_changed', [e, el] );
		},
		saveDiscountSubmitClick: function( e ) {
			e.preventDefault();
			
			let el = $( e.target );
			let elForm = el.closest( 'form' );
			let elErrors = elForm.find( '.errors' );
			
			el.addClass( 'loading' ).attr( 'disabled', 'disabled' );
			elErrors.empty();
			
			tinymce.triggerSave();
			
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
					
					elErrors.html( '<div class="alert alert-success animated fadeInUp m-t-10"><span class="dashicons dashicons-yes"></span> ' + dmfwcEscHtml( response[ 'data' ][ 'message' ] ) + '</div>' );
					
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
					elErrors.html( '<div class="alert alert-danger animated fadeInUp m-t-10"><span class="dashicons dashicons-no icon"></span> ' + dmfwcEscHtml( response[ 'data' ][ 0 ][ 'message' ] ) + '</div>' );
				}
			} );
		},
		discountsDeleteButtonClick: function( e ) {
			e.preventDefault();
			
			let el = $( e.currentTarget );
			
			if( 'SPAN' === el.prop( 'tagName' ) ) {
				el = el.parent();
			}
			else if( 'BUTTON' === el.prop( 'tagName' ) ) {
				el = el.children( 'a' );
			}
			
			let data = {
				action: DMFWCAdmin[ 'ajaxEndpoint' ],
				security: el.closest( '.discounts-table-wrapper' ).attr( 'data-delete_security' ),
				callback: 'delete_discounts',
				data: {
					postIds: el.attr( 'data-post_id' ),
				},
			};
			
			el.addClass( 'loading' ).attr( 'disabled', 'disabled' );
			
			$.post( DMFWCAdmin[ 'ajaxObj' ][ 'ajaxUrl' ], data, function( response ) {
				el.removeClass( 'loading' ).removeAttr( 'disabled' );
				
				if( response[ 'success' ] ) {
					el.closest( 'tr' ).fadeOut( '500' );
					
					setTimeout(
						function() {
							el.closest( 'tr' ).remove();
						},
						500,
					);
					
					$( '.discount-actions-result' ).html( '<div class="alert alert-success m-t-10 animated fadeInUp"><span class="dashicons dashicons-yes icon"></span> ' + dmfwcEscHtml( response[ 'data' ][ 'message' ] ) + '</div>' );
				}
				else {
					$( '.discount-actions-result' ).html( '<div class="alert alert-danger m-t-10 animated fadeInUp"><span class="dashicons dashicons-no icon"></span> ' + dmfwcEscHtml( response[ 'data' ][ 0 ][ 'message' ] ) + '</div>' );
				}
			} );
		},
		discountsDuplicateButtonClick: function( e ) {
			e.preventDefault();

			let el = $( e.currentTarget );

			if ( 'SPAN' === el.prop( 'tagName' ) ) {
				el = el.parent();
			}
			else if ( 'BUTTON' === el.prop( 'tagName' ) ) {
				el = el.children( 'a' );
			}

			if ( ! confirm( DMFWCAdmin[ 'ajaxObj' ][ 'i18n' ][ 'confirmDiscountDuplicate' ] ) ) {
				return false;
			}

			let data = {
				action: DMFWCAdmin[ 'ajaxEndpoint' ],
				security: el.closest( '.discounts-table-wrapper' ).attr( 'data-duplicate_security' ),
				callback: 'duplicate_discount',
				data: {
					postId: el.attr( 'data-post_id' ),
				},
			};

			el.addClass( 'loading' ).attr( 'disabled', 'disabled' );

			$.post( DMFWCAdmin[ 'ajaxObj' ][ 'ajaxUrl' ], data, function( response ) {
				el.removeClass( 'loading' ).removeAttr( 'disabled' );

				if ( response[ 'success' ] ) {
					$( '.discount-actions-result' ).html( '<div class="alert alert-success m-t-10 animated fadeInUp"><span class="dashicons dashicons-yes icon"></span> ' + dmfwcEscHtml( response[ 'data' ][ 'message' ] ) + '</div>' );

					setTimeout(
						function() {
							window.location.reload();
						},
						1000,
					);
				}
				else {
					$( '.discount-actions-result' ).html( '<div class="alert alert-danger m-t-10 animated fadeInUp"><span class="dashicons dashicons-no icon"></span> ' + dmfwcEscHtml( response[ 'data' ][ 0 ][ 'message' ] ) + '</div>' );
				}
			} );
		},
		discountsSearchFilter: function() {
			let term = $( this ).val().toLowerCase();

			$( '.discounts-table-wrapper tbody tr' ).each( function() {
				let title = $( this ).find( '.d-title' ).text().toLowerCase();

				if ( '' === term || title.indexOf( term ) > -1 ) {
					$( this ).show();
				}
				else {
					$( this ).hide();
				}
			} );
		},
		discountsBulkActionsChanged: function( e ) {
			let el = $( e.target );
			let elBtn = $( '.dmfwc #btn-discounts-bulk-actions' );
			
			if( '' === el.val() ) {
				elBtn.attr( 'disabled', 'disabled' );
				elBtn.addClass( 'btn-disabled' );
			}
			else {
				elBtn.removeAttr( 'disabled' );
				elBtn.removeClass( 'btn-disabled' );
			}
		},
		btnDiscountsBulkActionsClick: function() {
			let elBulkActionsVal = $( '.dmfwc .discounts-bulk-actions' ).val();
			let elDiscountsWrapper = $( '.dmfwc .discounts-table-wrapper' );
			let postIds = [];
			
			$( '[name="cb[]"]' ).each( function() {
				let el = $( this );
				let postId = el.val();
				
				if( el.is( ':checked' ) ) {
					postIds.push( postId );
				}
			} );
			
			if( 0 === postIds.length ) {
				alert( DMFWCAdmin[ 'ajaxObj' ][ 'i18n' ][ 'noDiscountsSelected' ] );
				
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
					
					if( !confirm( DMFWCAdmin[ 'ajaxObj' ][ 'i18n' ][ 'confirmDiscountsDelete' ] ) ) {
						return false;
					}
					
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
							$.each( postIds, function( index, postId ) {
								$( '.dmfwc [name="cb[]"][value="' + postId + '"]' ).closest( 'tr' ).fadeOut( '500' );
								
								setTimeout(
									function() {
										$( '.dmfwc [name="cb[]"][value="' + postId + '"]' ).closest( 'tr' ).remove();
									},
									500,
								);
							} );
							
							break;
						case 'activate':
							$.each( postIds, function( index, postId ) {
								let alert = $( '[name="cb[]"][value="' + postId + '"]' ).closest( 'tr' ).children( '.d-status' ).children( '.alert' );
								
								alert.removeClass( 'alert-danger' ).addClass( 'alert-success' );
								alert.html( '<p>' + DMFWCAdmin[ 'ajaxObj' ][ 'i18n' ][ 'activated' ] + '</p>' );
							} );
							
							break;
						case 'deactivate':
							$.each( postIds, function( index, postId ) {
								let alert = $( '[name="cb[]"][value="' + postId + '"]' ).closest( 'tr' ).children( '.d-status' ).children( '.alert' );
								
								alert.addClass( 'alert-danger' ).removeClass( 'alert-success' );
								alert.html( '<p>' + DMFWCAdmin[ 'ajaxObj' ][ 'i18n' ][ 'deactivated' ] + '</p>' );
							} );
							
							break;
					}
					
					if( response[ 'data' ][ 'activeDiscountsCount' ] ) {
						$( '.dmfwc .active-discounts-count' ).html( response[ 'data' ][ 'activeDiscountsCount' ] );
					}
					
					if( response[ 'data' ][ 'message' ] ) {
						$( '.dmfwc .discount-actions-result' ).html( '<div class="alert alert-success"><span class="dashicons dashicons-yes icon"></span> ' + dmfwcEscHtml( response[ 'data' ][ 'message' ] ) + '</div>' );
					}
				}
				else {
					if( response[ 'data' ][ 0 ][ 'message' ] ) {
						$( '.dmfwc .discount-actions-result' ).html( '<div class="alert alert-danger"><span class="dashicons dashicons-no icon"></span> ' + dmfwcEscHtml( response[ 'data' ][ 0 ][ 'message' ] ) + '</div>' );
					}
				}
				
				$( '[name="cb[]"]' ).each( function() {
					$( this ).prop( 'checked', false );
				} );
				
				$( '.dmfwc #cb-all' ).prop( 'checked', false );
				$( '.dmfwc .discounts-bulk-actions' ).val( '' );
			} );
		},
		settingsSubmitClick: function() {
			let el = $( this );
			let elForm = el.closest( 'form' );
			let elErrors = elForm.find( '.errors' );
			let data = {
				action: DMFWCAdmin[ 'ajaxEndpoint' ],
				callback: 'save_settings',
				security: elForm.attr( 'data-save_settings_security' ),
				data: elForm.serialize(),
			}
			
			el.addClass( 'loading' ).attr( 'disabled', 'disabled' );
			
			$.post( DMFWCAdmin[ 'ajaxObj' ][ 'ajaxUrl' ], data, function( response ) {
				el.removeClass( 'loading' ).removeAttr( 'disabled' );
				
				if( response[ 'success' ] ) {
					elErrors.html( '<div class="alert alert-success animated fadeInUp"><span class="dashicons dashicons-yes"></span> ' + dmfwcEscHtml( response[ 'data' ][ 'message' ] ) + '</div>' );
				}
				else {
					elErrors.html( '<div class="alert alert-danger animated fadeInUp"><span class="dashicons dashicons-no icon"></span> ' + dmfwcEscHtml( response[ 'data' ][ 0 ][ 'message' ] ) + '</div>' );
				}
			} );
		},
		settingsSwitchChanged: function() {
			let el = $( this );
			let elForm = el.closest( 'form' );
			let elErrors = elForm.find( '.errors' );
			let data = {
				action: DMFWCAdmin[ 'ajaxEndpoint' ],
				callback: 'save_settings',
				security: elForm.attr( 'data-save_settings_security' ),
				data: elForm.serialize(),
			}
			
			$.post( DMFWCAdmin[ 'ajaxObj' ][ 'ajaxUrl' ], data, function( response ) {
				el.removeClass( 'loading' ).removeAttr( 'disabled' );
				
				if( response[ 'success' ] ) {
					elErrors.html( '<div class="alert alert-success animated fadeInUp"><span class="dashicons dashicons-yes"></span> ' + dmfwcEscHtml( response[ 'data' ][ 'message' ] ) + '</div>' );
				}
				else {
					elErrors.html( '<div class="alert alert-danger animated fadeInUp"><span class="dashicons dashicons-no icon"></span> ' + dmfwcEscHtml( response[ 'data' ][ 0 ][ 'message' ] ) + '</div>' );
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
					elPanel.find( '.panel-content' ).addClass( 'hide' );
					elPanel.find( '.panel-footer' ).addClass( 'hide' );
					elPanel.find( '.badge' ).addClass( 'hide' );
				}
				else {
					elPanel.find( '.panel-content' ).removeClass( 'hide' );
					elPanel.find( '.panel-footer' ).removeClass( 'hide' );
					elPanel.find( '.badge' ).removeClass( 'hide' );
				}
			}
			else {
				elPanel.find( '.panel-content' ).toggleClass( 'hide' );
				elPanel.find( '.panel-footer' ).toggleClass( 'hide' );
				elPanel.find( '.badge' ).toggleClass( 'hide' );
				
				if( el.find( '.dashicons-arrow-down' ).length > 0 ) {
					el.find( '.dashicons-arrow-down' ).removeClass( 'dashicons-arrow-down' ).addClass( 'dashicons-arrow-up' );
				}
				else {
					el.find( '.dashicons-arrow-up' ).removeClass( 'dashicons-arrow-up' ).addClass( 'dashicons-arrow-down' );
				}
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
			$( document ).on( 'dragstart', '.dmfwc [draggable="true"]', DMFWCDragNDrop.Events.handleDragStart );
			$( document ).on( 'dragend', '.dmfwc [draggable="true"]', DMFWCDragNDrop.Events.handleDragEnd );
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
				// Swap DOM nodes using clones — avoids reading untrusted data from dataTransfer.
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
		$clone.css( 'display', 'block' );
		$clone.appendTo( $repeater );
	} );
	
	$( document ).on( 'click', '.dmfwc-tier-remove', function( e ) {
		e.preventDefault();

		const $row = $( this ).closest( '.dmfwc-tier-row' );
		if ( ! $row.hasClass( 'dmfwc-tier-template' ) ) {
			$row.remove();
		}
	} );

	const DMFWC_PRODUCT_SCOPE_ACTIONS = [ 'product-percentage', 'product-fixed', 'product-tiered', 'bogo-percentage', 'bogo-free' ];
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

		$( '.dmfwc-display-scope-product' ).toggle( hasProduct );
		$( '.dmfwc-display-scope-cart' ).toggle( hasCart );
	}

	$( 'body' ).on( 'dmfwc_discount_actions_changed', dmfwcRefreshDisplayScopes );
	dmfwcRefreshDisplayScopes();
} );