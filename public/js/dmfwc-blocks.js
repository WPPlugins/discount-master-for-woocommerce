/**
 * Renders the plugin's savings rows inside the Cart, Checkout and Mini Cart blocks.
 *
 * The figures arrive on the Store API cart response under the "dmfwc" extension key, published by
 * DMFWC_Blocks_Integration, so they follow the cart rather than the page load.
 *
 * Cart and Checkout are drawn into the ExperimentalDiscountsMeta slot, which WooCommerce renders
 * between the discount row and the order total - the position the classic templates used. The Mini
 * Cart has no slot of its own and is handled separately at the foot of this file.
 *
 * Written against the globals WooCommerce and WordPress already expose so the plugin ships without
 * a build step.
 */
( function () {
	'use strict';

	const { registerPlugin } = window.wp.plugins;
	const { createElement, Fragment } = window.wp.element;
	const { useSelect, select, subscribe } = window.wp.data;
	const { __ } = window.wp.i18n;
	const { ExperimentalDiscountsMeta, TotalsItem } = window.wc.blocksCheckout;
	const { CART_STORE_KEY } = window.wc.wcBlocksData;
	const { getCurrencyFromPriceResponse, formatPrice } = window.wc.priceFormat;

	/**
	 * Reads this plugin's figures off the Store API cart response.
	 *
	 * @param {Object} cartData The cart data as the Store API returned it.
	 *
	 * @return {Object} The savings figures, or an empty object when the plugin published none.
	 */
	const getSavings = ( cartData ) => {
		if ( ! cartData || ! cartData.extensions ) {
			return {};
		}

		return cartData.extensions.dmfwc || {};
	};

	/**
	 * Whether there is anything worth drawing for the cart as it stands.
	 *
	 * @param {Object} savings The savings figures.
	 *
	 * @return {boolean} True when at least one row has a value.
	 */
	const hasRows = ( savings ) => {
		return savings.you_saved > 0 || savings.regular_subtotal > 0 || savings.regular_total > 0;
	};

	/**
	 * Builds a struck-through price, the block equivalent of the classic "was" figure.
	 *
	 * @param {number} amount   Price in the currency minor unit.
	 * @param {Object} currency The currency the cart totals are quoted in.
	 *
	 * @return {Object} A del element carrying the formatted price.
	 */
	const regularPrice = ( amount, currency ) => {
		return createElement(
			'del',
			{ className: 'dmfwc-blocks-regular-price' },
			formatPrice( amount, currency )
		);
	};

	/**
	 * The rows themselves. Receives the cart and the extension data from the slot.
	 *
	 * @param {Object} props            Props the slot passes down to its fills.
	 * @param {Object} props.extensions Extension data published on the cart response.
	 * @param {Object} props.cart       The current cart.
	 *
	 * @return {Object|null} The rows, or null when the cart has no savings to report.
	 */
	const SavingsRows = ( { extensions, cart } ) => {
		const savings = ( extensions && extensions.dmfwc ) || {};

		if ( ! hasRows( savings ) ) {
			return null;
		}

		const currency = getCurrencyFromPriceResponse( cart.cartTotals );
		const rows = [];

		if ( savings.regular_subtotal > 0 ) {
			rows.push( createElement( TotalsItem, {
				key: 'dmfwc-regular-subtotal',
				className: 'dmfwc-blocks-regular-subtotal',
				currency: currency,
				label: __( 'Subtotal before discount', 'discount-master-for-woocommerce' ),
				value: regularPrice( savings.regular_subtotal, currency ),
			} ) );
		}

		if ( savings.you_saved > 0 ) {
			rows.push( createElement( TotalsItem, {
				key: 'dmfwc-you-saved',
				className: 'dmfwc-blocks-you-saved',
				currency: currency,
				label: savings.label,
				value: savings.you_saved,
			} ) );
		}

		if ( savings.regular_total > 0 ) {
			rows.push( createElement( TotalsItem, {
				key: 'dmfwc-regular-total',
				className: 'dmfwc-blocks-regular-total',
				currency: currency,
				label: __( 'Total before discount', 'discount-master-for-woocommerce' ),
				value: regularPrice( savings.regular_total, currency ),
			} ) );
		}

		return createElement( Fragment, null, rows );
	};

	/**
	 * Fills the slot only when there is something to show.
	 *
	 * WooCommerce wraps the slot in a bordered totals section as soon as any fill is registered,
	 * so returning the fill unconditionally would draw a stray divider above the order total on
	 * every cart that happens to carry no discount.
	 *
	 * @return {Object|null} The slot fill, or null when the cart has no savings to report.
	 */
	const Savings = () => {
		const savings = useSelect( ( select ) => {
			return getSavings( select( CART_STORE_KEY ).getCartData() );
		}, [] );

		if ( ! hasRows( savings ) ) {
			return null;
		}

		return createElement(
			ExperimentalDiscountsMeta,
			null,
			createElement( SavingsRows )
		);
	};

	registerPlugin( 'dmfwc-savings', {
		render: Savings,
		scope: 'woocommerce-checkout',
	} );

	const MINI_CART_SELECTOR = '.wc-block-mini-cart';
	const MINI_CART_SUBTOTAL_SELECTOR = '.wc-block-mini-cart__footer-subtotal';
	const MINI_CART_ROW_CLASS = 'dmfwc-blocks-mini-cart-saved';
	const TOTALS_LABEL_SELECTOR = '.wc-block-components-totals-item__label';
	const TOTALS_VALUE_SELECTOR = '.wc-block-components-totals-item__value';

	/**
	 * Builds a totals row in the shape the Mini Cart's own subtotal row uses.
	 *
	 * @param {string} label  The row label.
	 * @param {string} amount The formatted amount.
	 *
	 * @return {Element} The row element, not yet attached.
	 */
	const buildMiniCartRow = ( label, amount ) => {
		const row = document.createElement( 'div' );
		const labelNode = document.createElement( 'span' );
		const valueNode = document.createElement( 'span' );

		row.className = 'wc-block-components-totals-item ' + MINI_CART_ROW_CLASS;
		labelNode.className = 'wc-block-components-totals-item__label';
		labelNode.textContent = label;
		valueNode.className = 'wc-block-components-totals-item__value';
		valueNode.textContent = amount;

		row.appendChild( labelNode );
		row.appendChild( valueNode );

		return row;
	};

	/**
	 * Brings the Mini Cart's savings row in line with the cart as it stands.
	 *
	 * Deliberately writes nothing when the row is already correct. The observer below watches the
	 * document for the drawer opening, so a write on every pass would retrigger it forever.
	 *
	 * @return {void}
	 */
	const syncMiniCart = () => {
		const subtotal = document.querySelector( MINI_CART_SUBTOTAL_SELECTOR );

		if ( ! subtotal || ! subtotal.parentNode ) {
			return;
		}

		const cartData = select( CART_STORE_KEY ).getCartData();
		const savings = getSavings( cartData );
		const existing = subtotal.parentNode.querySelector( '.' + MINI_CART_ROW_CLASS );

		if ( ! ( savings.product_saved > 0 ) || ! savings.label ) {
			if ( existing ) {
				existing.remove();
			}

			return;
		}

		const amount = formatPrice(
			savings.product_saved,
			getCurrencyFromPriceResponse( cartData.totals )
		);

		if ( ! existing ) {
			subtotal.parentNode.insertBefore(
				buildMiniCartRow( savings.label, amount ),
				subtotal.nextSibling
			);

			return;
		}

		const labelNode = existing.querySelector( TOTALS_LABEL_SELECTOR );
		const valueNode = existing.querySelector( TOTALS_VALUE_SELECTOR );

		if ( labelNode && labelNode.textContent !== savings.label ) {
			labelNode.textContent = savings.label;
		}

		if ( valueNode && valueNode.textContent !== amount ) {
			valueNode.textContent = amount;
		}
	};

	/**
	 * Starts watching for the Mini Cart drawer.
	 *
	 * The Mini Cart exposes neither a slot nor a checkout filter - its footer renders one hardcoded
	 * subtotal and nothing else - so the row is placed in the DOM rather than rendered through an
	 * extension point. If WooCommerce ever renames that footer class the row simply never appears,
	 * which is what a store without this code already sees.
	 *
	 * The drawer is built lazily when the customer opens it, hence the observer; the store
	 * subscription then covers figure changes that leave the drawer's structure alone.
	 *
	 * @return {void}
	 */
	const watchMiniCart = () => {
		if ( ! document.querySelector( MINI_CART_SELECTOR ) ) {
			return;
		}

		syncMiniCart();
		subscribe( syncMiniCart );
		new window.MutationObserver( syncMiniCart ).observe( document.body, {
			childList: true,
			subtree: true,
		} );
	};

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', watchMiniCart );
	} else {
		watchMiniCart();
	}
}() );
