<?php
/**
 * Condition: cart contains (or excludes) products in specific categories.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine/conditions
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Product-category condition. Product scope tests the single product; cart scope
 * scans the whole cart. Both branches are transcribed from DMFWC_Public verbatim.
 */
final class DMFWC_Condition_Product_Category extends DMFWC_Abstract_Condition {

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		return 'product-category';
	}

	/**
	 * {@inheritDoc}
	 */
	public function parse( $key, array $form_data, string $slug, array &$conditions ): void {
		$cats_raw        = (string) ( $form_data[ $slug . '_discount_conditions_product_categories' ][ $key ] ?? '' );
		$include_exclude = $form_data[ $slug . '_discount_conditions_include_exclude' ][ $key ] ?? 'include';

		if ( empty( $cats_raw ) ) {
			return;
		}

		$cat_ids = false !== strpos( $cats_raw, ',' )
			? explode( ',', $cats_raw )
			: [ $cats_raw ];

		$entry = [];

		foreach ( $cat_ids as $cat_id ) {
			$entry[ intval( trim( $cat_id ) ) ] = $include_exclude;
		}

		$conditions['product-category'] = $entry;
	}

	/**
	 * {@inheritDoc}
	 */
	public function matches( $condition_values, DMFWC_Discount_Context $context ): bool {
		$result = true;

		if ( $context->is_product_scope() ) {
			$product_id = $context->product_id;

			foreach ( $condition_values as $cat_id => $exclude_or_include ) {
				$has_term = has_term( $cat_id, 'product_cat', $product_id );

				if ( $has_term && 'exclude' === $exclude_or_include ) {
					$result = false;
				} elseif ( ! $has_term && 'include' === $exclude_or_include ) {
					$result = false;
				}
			}

			return $result;
		}

		foreach ( $condition_values as $cat_id => $exclude_or_include ) {
			if ( 'exclude' === $exclude_or_include ) {
				foreach ( DMFWC_Discount_Context::purchased_cart_items( $context->cart ) as $ci ) {
					if ( has_term( (int) $cat_id, 'product_cat', (int) $ci['product_id'] ) ) {
						$result = false;

						break;
					}
				}
			} elseif ( 'include' === $exclude_or_include ) {
				$found = false;

				foreach ( DMFWC_Discount_Context::purchased_cart_items( $context->cart ) as $ci ) {
					if ( has_term( (int) $cat_id, 'product_cat', (int) $ci['product_id'] ) ) {
						$found = true;

						break;
					}
				}

				if ( ! $found ) {
					$result = false;
				}
			}
		}

		return $result;
	}
}
