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
			body.on( 'updated_checkout', DMFWCPublic.updatedCheckout );
		},
		foundVariation: function( e, variation ) {
			$( '.single_variation_wrap .woocommerce-variation-price' ).html( variation[ 'price_html' ] );
		},
		updatedCheckout: function() {
			$( '.woocommerce-shipping-totals' ).addClass( 'dmfwc' );
		},
	}
	
	DMFWCPublic.init();
	
	
	/**
	 * DMFWCTooltips is an object that manages the creation and configuration of tooltips
	 * using the Tooltipster library. It provides default settings for the tooltips and
	 * initializes them on elements with the class 'dmfwc-tooltip'.
	 *
	 * Properties:
	 * - tooltips: An array that stores references to the initialized tooltip instances.
	 * - toolTipSettingsDefaults: An object containing the default settings used for all tooltips.
	 *   These include configuration options like animation type, delay, theme, trigger,
	 *   width constraints, and interactivity options.
	 *
	 * Methods:
	 * - init: Loops through all elements with the class 'dmfwc-tooltip' and initializes tooltips
	 *   for each of them using the initEl method.
	 * - initEl: Initializes a tooltip on a specific element. Retrieves the content from a child
	 *   element with the class 'dmfwc-tooltip-describedby' and applies the default settings
	 *   to create the tooltip. Stores the initialized tooltip instance in the tooltips array.
	 */
	var DMFWCTooltips = {
		tooltips: [],
		toolTipSettingsDefaults: {
			animation: 'fade',
			delay: 0,
			theme: 'dmfwc-tooltips',
			trigger: 'hover',
			minWidth: 200,
			maxWidth: 400,
			contentAsHTML: true,
			interactive: true,
		},
		init: function() {
			$( '.dmfwc-tooltip' ).each( function() {
				DMFWCTooltips.initEl( $( this ) );
			} );
		},
		initEl: function( el ) {
			let elContent = el.children( 'span.dmfwc-tooltip-describedby' );
			let toolTipSettings = DMFWCTooltips[ 'toolTipSettingsDefaults' ];
			
			if( elContent.length > 0 ) {
				toolTipSettings[ 'content' ] = elContent.html();
			}
			
			DMFWCTooltips[ 'tooltips' ].push( el.tooltipster( toolTipSettings ) );
		},
	}
	
	DMFWCTooltips.init();
} );