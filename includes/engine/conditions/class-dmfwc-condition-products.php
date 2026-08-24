<?php
/**
 * Condition: cart contains (or excludes) specific products.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine/conditions
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Products condition. Works in both scopes via the context's pre-built cart
 * product IDs (product scope) or a live rebuild (cart scope / cold cache).
 */
final class DMFWC_Condition_Products extends DMFWC_Abstract_Condition {

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		return 'products';
	}

	/**
	 * {@inheritDoc}
	 */
	public function parse( $key, array $form_data, string $slug, array &$conditions ): void {
		$products_raw    = (string) ( $form_data[ $slug . '_discount_conditions_products' ][ $key ] ?? '' );
		$include_exclude = $form_data[ $slug . '_discount_conditions_include_exclude' ][ $key ] ?? 'include';

		if ( empty( $products_raw ) ) {
			return;
		}

		$product_ids = false !== strpos( $products_raw, ',' )
			? explode( ',', $products_raw )
			: [ $products_raw ];

		if ( in_array( 'all', $product_ids, true ) && 'include' === $include_exclude ) {
			return;
		}

		$entry = [];

		foreach ( $product_ids as $pid ) {
			$pid = trim( $pid );

			if ( 'all' === $pid ) {
				$entry['all'] = 1;
			} else {
				$entry[ intval( $pid ) ] = 1;
			}
		}

		$entry['mode'] = $include_exclude;

		$conditions['products'] = $entry;
	}

	/**
	 * {@inheritDoc}
	 *
	 * Membership semantics follow the rule's conditions_logic: under 'and' every
	 * selected product must be in the cart, under 'or' any one of them is enough.
	 * 'exclude' is unconditional - none of the listed products may be present.
	 */
	public function matches( $condition_values, DMFWC_Discount_Context $context ): bool {
		$mode = $condition_values['mode'] ?? 'include';

		unset( $condition_values['mode'], $condition_values['all'] );

		$product_ids = array_map( 'intval', array_keys( $condition_values ) );

		if ( empty( $product_ids ) ) {
			return true;
		}

		if ( ! empty( $context->cart_product_ids ) ) {
			$cart_product_ids = $context->cart_product_ids;
		} else {
			$cart_product_ids = [];

			foreach ( DMFWC_Discount_Context::purchased_cart_items( $context->cart ) as $ci ) {
				$cart_product_ids[] = $ci['product_id'];
				$cart_product_ids[] = $ci['variation_id'];
			}
		}

		$cart_product_ids = array_map( 'intval', $cart_product_ids );
		$matched          = array_intersect( $product_ids, $cart_product_ids );

		if ( 'exclude' === $mode ) {
			return empty( $matched );
		}

		if ( 'and' === $context->conditions_logic ) {
			return count( $matched ) === count( $product_ids );
		}

		return ! empty( $matched );
	}
}
