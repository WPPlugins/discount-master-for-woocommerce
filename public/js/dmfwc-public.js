jQuery( document ).ready( function( $ ) {
	/**
	 * DMFWCPublic is an object that provides methods to manage WooCommerce-specific
	 * front-end interactions related to variations and checkout updates.
	 *
	 * The object contains methods to initialize event listeners for detecting
	 * variation changes and checkout updates, and applies corresponding UI updates.
	 */
	var DMFWCPublic = {
		init: function() {
			let body = $( 'body' );
			
			body.on( 'found_variation', DMFWCPublic.foundVariation );
			body.on( 'reset_data', DMFWCPublic.resetVariation );
			body.on( 'updated_checkout', DMFWCPublic.updatedCheckout );
			// The Add to Cart with Options block never fires found_variation: it only sets the form's hidden
			// variation_id, at a moment of its own (after a click, a fetch, or on load for a preselected
			// variation). So look at that field every 250 ms instead of guessing when it has changed.
			let selector = 'form[data-wp-interactive="woocommerce/add-to-cart-with-options"]';
			let startTimer = function() {
				setInterval( function() {
					$( selector ).each( function() {
						DMFWCPublic.syncBlockVariation( $( this ) );
					} );
				}, 250 );
			};

			// Most pages have no such form: run the timer only once one is there, so shop, blog and
			// home pages do not check every 250 ms for nothing. A form added after load starts it then.
			if( 0 < $( selector ).length ) {
				startTimer();
			} else if( 'undefined' !== typeof MutationObserver && document.body ) {
				let observer = new MutationObserver( function() {
					if( 0 < $( selector ).length ) {
						observer.disconnect();
						startTimer();
					}
				} );

				observer.observe( document.body, { childList: true, subtree: true } );
			} else {
				startTimer();
			}
		},
		/**
		 * Follows the variation chosen in the Add to Cart with Options block by reading the form's
		 * hidden variation_id, and does nothing when it has not changed since the last look.
		 */
		syncBlockVariation: function( elForm ) {
			let variationId = elForm.find( 'input[name="variation_id"]' ).val() || '';
			let productId = elForm.find( 'input[name="product_id"]' ).val();

			if( variationId && ! /^\d+$/.test( variationId ) ) {
				return;
			}

			if( elForm.data( 'dmfwcVariation' ) === variationId || ( undefined === elForm.data( 'dmfwcVariation' ) && '' === variationId ) ) {
				return;
			}

			elForm.data( 'dmfwcVariation', variationId );

			if( variationId ) {
				DMFWCPublic.showBulkTiers( variationId, productId );
			} else {
				DMFWCPublic.resetBulkTiers( productId );
			}
		},
		foundVariation: function( e, variation ) {
			// Only the form that fired the event: a shop loop can hold many variation forms, and each one
			// must keep its own price (and Omnibus note) instead of taking the last variation clicked.
			let elPrice = $( e.target ).closest( '.variations_form' ).find( '.single_variation_wrap .woocommerce-variation-price' );

			if( 0 === elPrice.length ) {
				elPrice = $( '.single_variation_wrap .woocommerce-variation-price' );
			}

			elPrice.html( variation[ 'price_html' ] );

			DMFWCPublic.showBulkTiers( variation[ 'variation_id' ], $( e.target ).closest( '.variations_form' ).data( 'product_id' ) );
		},
		/**
		 * Reveals the bulk table rows belonging to the selected variation.
		 * A variation the discount does not target has no rows of its own, so the whole
		 * table is hidden rather than left showing another variation's prices. Tables on
		 * simple products carry no per-variation rows and are left untouched. With several
		 * variable products on one page, only the tables of the form's own product change.
		 */
		showBulkTiers: function( variationId, productId ) {
			$( '.dmfwc-bulk-table-wrap' ).each( function() {
				let elWrap = $( this );

				if( ! DMFWCPublic.tableBelongsTo( elWrap, productId ) ) {
					return;
				}

				let elBodies = elWrap.find( 'tbody[data-variation-id]' );

				if( 0 === elBodies.length ) {
					return;
				}

				let elMatch    = elBodies.filter( '[data-variation-id="' + variationId + '"]' );
				let wasEmpty   = elWrap.hasClass( 'dmfwc-bulk-table-empty' );
				let wasShowing = elBodies.filter( '.dmfwc-bulk-tiers-active' ).is( elMatch );

				elBodies.removeClass( 'dmfwc-bulk-tiers-active' );
				elMatch.addClass( 'dmfwc-bulk-tiers-active' );
				elWrap.toggleClass( 'dmfwc-bulk-table-empty', 0 === elMatch.length );

				// Screen readers do not read rows that only turn visible, so say what changed. The line is
				// cleared first, so the same message twice in a row is still read out.
				let elStatus = elWrap.next( '.dmfwc-bulk-table-status' );

				if( 0 === elStatus.length || ( 0 === elMatch.length ? wasEmpty : wasShowing && ! wasEmpty ) ) {
					return;
				}
				elStatus.text( '' );
				setTimeout( function() {
					elStatus.text( elStatus.attr( 0 === elMatch.length ? 'data-empty' : 'data-shown' ) || '' );
				}, 100 );
			} );
		},
		/**
		 * Whether a bulk table answers to the variation form of the given product. A table or
		 * form with no product id is treated as a match, as before.
		 */
		tableBelongsTo: function( elWrap, productId ) {
			let tableProductId = elWrap.attr( 'data-product-id' );

			return ! tableProductId || ! productId || String( tableProductId ) === String( productId );
		},
		resetVariation: function( e ) {
			DMFWCPublic.resetBulkTiers( e && e.target ? $( e.target ).closest( '.variations_form' ).data( 'product_id' ) : 0 );
		},
		/**
		 * Puts the bulk tables of the given product back on their default tiers.
		 */
		resetBulkTiers: function( productId ) {
			$( '.dmfwc-bulk-table-wrap' ).each( function() {
				let elWrap = $( this );

				if( ! DMFWCPublic.tableBelongsTo( elWrap, productId ) ) {
					return;
				}
				let elBodies = elWrap.find( 'tbody[data-variation-id]' );

				if( 0 === elBodies.length ) {
					return;
				}

				elBodies.removeClass( 'dmfwc-bulk-tiers-active' );
				elBodies.filter( '.dmfwc-bulk-tiers-default' ).addClass( 'dmfwc-bulk-tiers-active' );
				elWrap.removeClass( 'dmfwc-bulk-table-empty' );
				elWrap.next( '.dmfwc-bulk-table-status' ).text( '' );
			} );
		},
		updatedCheckout: function() {
			$( '.woocommerce-shipping-totals' ).addClass( 'dmfwc' );
		},
	}
	
	DMFWCPublic.init();
} );
