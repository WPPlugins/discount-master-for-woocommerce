<?php
/**
 * Condition: cart contains (or excludes) products with specific tags.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine/conditions
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Product-tag condition. Product scope tests the single product; cart scope scans
 * the whole cart. Both branches are transcribed from DMFWC_Public verbatim.
 */
final class DMFWC_Condition_Product_Tag extends DMFWC_Abstract_Condition {

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		return 'product-tag';
	}

	/**
	 * {@inheritDoc}
	 */
	public function parse( $key, array $form_data, string $slug, array &$conditions ): void {
		$tags_raw        = (string) ( $form_data[ $slug . '_discount_conditions_product_tags' ][ $key ] ?? '' );
		$include_exclude = $form_data[ $slug . '_discount_conditions_include_exclude' ][ $key ] ?? 'include';

		if ( empty( $tags_raw ) ) {
			return;
		}

		$tag_ids = false !== strpos( $tags_raw, ',' )
			? explode( ',', $tags_raw )
			: [ $tags_raw ];

		$entry = [];

		foreach ( $tag_ids as $tag_id ) {
			$entry[ intval( trim( $tag_id ) ) ] = $include_exclude;
		}

		$conditions['product-tag'] = $entry;
	}

	/**
	 * {@inheritDoc}
	 */
	public function matches( $condition_values, DMFWC_Discount_Context $context ): bool {
		$result = true;

		if ( $context->is_product_scope() ) {
			$product_id = $context->product_id;

			foreach ( $condition_values as $tag_id => $exclude_or_include ) {
				$has_term = has_term( $tag_id, 'product_tag', $product_id );

				if ( $has_term && 'exclude' === $exclude_or_include ) {
					$result = false;
				} elseif ( ! $has_term && 'include' === $exclude_or_include ) {
					$result = false;
				}
			}

			return $result;
		}

		foreach ( $condition_values as $tag_id => $exclude_or_include ) {
			if ( 'exclude' === $exclude_or_include ) {
				foreach ( DMFWC_Discount_Context::purchased_cart_items( $context->cart ) as $ci ) {
					if ( has_term( (int) $tag_id, 'product_tag', (int) $ci['product_id'] ) ) {
						$result = false;

						break;
					}
				}
			} elseif ( 'include' === $exclude_or_include ) {
				$found = false;

				foreach ( DMFWC_Discount_Context::purchased_cart_items( $context->cart ) as $ci ) {
					if ( has_term( (int) $tag_id, 'product_tag', (int) $ci['product_id'] ) ) {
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
