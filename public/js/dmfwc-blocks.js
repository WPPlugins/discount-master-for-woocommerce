/**
 * Renders the plugin's savings rows inside the Cart, Checkout and Mini Cart blocks, and the spend
 * more message inside the Cart and Checkout blocks.
 *
 * The figures arrive on the Store API cart response under the "dmfwc" extension key, published by
 * DMFWC_Blocks_Integration, so they follow the cart rather than the page load.
 *
 * Cart and Checkout are drawn into the ExperimentalDiscountsMeta slot, which WooCommerce renders
 * between the discount row and the order total - the position the classic templates used. The Mini
 * Cart has no slot of its own and is handled separately at the foot of this file. The spend more
 * message goes into the ExperimentalOrderMeta slot, below the order total.
 *
 * Written against the globals WooCommerce and WordPress already expose so the plugin ships without
 * a build step.
 */
( function () {
	'use strict';

	const { registerPlugin } = window.wp.plugins;
	const { createElement, Fragment, isValidElement } = window.wp.element;
	const { useSelect, select, subscribe } = window.wp.data;
	const { __ } = window.wp.i18n;
	const { applyFilters } = window.wp.hooks;
	const { ExperimentalDiscountsMeta, ExperimentalOrderMeta, TotalsItem } = window.wc.blocksCheckout;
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
	 * Whether any applied cart level rule has a description to show.
	 *
	 * @param {Object} savings The savings figures.
	 *
	 * @return {boolean} True when there is at least one note.
	 */
	const hasNotes = ( savings ) => {
		return Array.isArray( savings.rule_notes ) && savings.rule_notes.length > 0;
	};

	/**
	 * Whether a rule made the chosen shipping free or cheaper.
	 *
	 * @param {Object} savings The savings figures.
	 *
	 * @return {boolean} True when at least one package has a shipping saving.
	 */
	const hasShippingSavings = ( savings ) => {
		return Array.isArray( savings.shipping_savings ) && savings.shipping_savings.length > 0;
	};

	/**
	 * Whether there is anything worth drawing for the cart as it stands.
	 *
	 * @param {Object} savings The savings figures.
	 *
	 * @return {boolean} True when at least one row has a value.
	 */
	const hasRows = ( savings ) => {
		return savings.you_saved > 0 || savings.regular_subtotal > 0 || savings.regular_total > 0 || hasNotes( savings ) || hasShippingSavings( savings );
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
	 * The shipping savings come last, so they sit right above the shipping row that follows the
	 * slot. The order summary shipping row has no slot or filter of its own.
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

		if ( hasNotes( savings ) ) {
			rows.push( createElement(
				'div',
				{ key: 'dmfwc-rule-notes', className: 'dmfwc-blocks-rule-notes' },
				savings.rule_notes.map( ( note, index ) => createElement( 'p', { key: index }, note ) )
			) );
		}

		if ( hasShippingSavings( savings ) ) {
			savings.shipping_savings.forEach( ( shipping, index ) => {
				rows.push( createElement( TotalsItem, {
					key: 'dmfwc-shipping-saving-' + index,
					className: 'dmfwc-blocks-shipping-saving',
					currency: currency,
					label: shipping.name,
					value: createElement(
						Fragment,
						null,
						regularPrice( shipping.regular_price, currency ),
						' ',
						createElement( 'ins', null, formatPrice( shipping.price, currency ) )
					),
					description: shipping.rule ? createElement( 'small', { className: 'dmfwc-shipping-rule' }, shipping.rule ) : null,
				} ) );
			} );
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

	/**
	 * Whether the cart has a spend more message to show.
	 *
	 * @param {Object} savings The savings figures.
	 *
	 * @return {boolean} True when there is an amount left to spend, or items left to add, and a
	 *                   message to say it in.
	 */
	const hasSpendMore = ( savings ) => {
		return ( savings.spend_more_amount > 0 || savings.spend_more_count > 0 ) && !! savings.spend_more_text;
	};

	/**
	 * The spend more message, styled as one of the blocks' own info notices.
	 *
	 * A component rather than a bare element because the slot copies its props onto every fill, and
	 * a bare div would print them as attributes.
	 *
	 * @param {Object}      props         The component props.
	 * @param {string}      props.message The message, with the amount already filled in.
	 * @param {Object|null} props.after   What another script added below the message, if anything.
	 *
	 * @return {Object} The notice.
	 */
	const SpendMoreNotice = ( { message, after } ) => {
		return createElement(
			'div',
			{ className: 'wc-block-components-notice-banner is-info dmfwc-spend-more', role: 'status' },
			createElement( 'div', { className: 'wc-block-components-notice-banner__content' }, message, after )
		);
	};

	/**
	 * Fills the order meta slot with the spend more message, only when there is one.
	 *
	 * Like the savings rows, a fill registered on every cart would draw an empty bordered section.
	 *
	 * @return {Object|null} The slot fill, or null when there is no message.
	 */
	const SpendMore = () => {
		const cartData = useSelect( ( select ) => {
			return select( CART_STORE_KEY ).getCartData();
		}, [] );
		const savings = getSavings( cartData );

		if ( ! hasSpendMore( savings ) ) {
			return null;
		}

		const amount = formatPrice(
			savings.spend_more_amount,
			getCurrencyFromPriceResponse( cartData.totals )
		);

		/**
		 * Filters what is drawn below the spend more message in the Cart and Checkout blocks.
		 *
		 * Anything other than an element is ignored.
		 *
		 * @since 2.4.0
		 *
		 * @param {Object|null} after    An element to draw below the message. Default null.
		 * @param {Object}      cartData The cart data as the Store API returned it.
		 */
		const after = applyFilters( 'dmfwc.spendMoreNotice.after', null, cartData );

		return createElement(
			ExperimentalOrderMeta,
			null,
			createElement( SpendMoreNotice, {
				message: savings.spend_more_text
					.split( '{amount}' )
					.join( amount )
					.split( '{count}' )
					.join( String( savings.spend_more_count || 0 ) ),
				after: isValidElement( after ) ? after : null,
			} )
		);
	};

	registerPlugin( 'dmfwc-spend-more', {
		render: SpendMore,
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
