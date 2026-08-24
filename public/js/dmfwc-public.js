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
		},
		foundVariation: function( e, variation ) {
			$( '.single_variation_wrap .woocommerce-variation-price' ).html( variation[ 'price_html' ] );

			DMFWCPublic.showBulkTiers( variation[ 'variation_id' ] );
		},
		/**
		 * Reveals the bulk table rows belonging to the selected variation.
		 * A variation the discount does not target has no rows of its own, so the whole
		 * table is hidden rather than left showing another variation's prices. Tables on
		 * simple products carry no per-variation rows and are left untouched.
		 */
		showBulkTiers: function( variationId ) {
			$( '.dmfwc-bulk-table-wrap' ).each( function() {
				let elWrap = $( this );
				let elBodies = elWrap.find( 'tbody[data-variation-id]' );

				if( 0 === elBodies.length ) {
					return;
				}

				let elMatch = elBodies.filter( '[data-variation-id="' + variationId + '"]' );

				elBodies.removeClass( 'dmfwc-bulk-tiers-active' );
				elMatch.addClass( 'dmfwc-bulk-tiers-active' );
				elWrap.toggleClass( 'dmfwc-bulk-table-empty', 0 === elMatch.length );
			} );
		},
		resetVariation: function() {
			$( '.dmfwc-bulk-table-wrap' ).each( function() {
				let elWrap = $( this );
				let elBodies = elWrap.find( 'tbody[data-variation-id]' );

				if( 0 === elBodies.length ) {
					return;
				}

				elBodies.removeClass( 'dmfwc-bulk-tiers-active' );
				elBodies.filter( '.dmfwc-bulk-tiers-default' ).addClass( 'dmfwc-bulk-tiers-active' );
				elWrap.removeClass( 'dmfwc-bulk-table-empty' );
			} );
		},
		updatedCheckout: function() {
			$( '.woocommerce-shipping-totals' ).addClass( 'dmfwc' );
		},
	}
	
	DMFWCPublic.init();
} );
