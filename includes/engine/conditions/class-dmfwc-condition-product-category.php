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

		$match_mode = $form_data[ $slug . '_discount_conditions_match_mode' ][ $key ] ?? '';

		if ( 'any' === $match_mode || 'all' === $match_mode ) {
			$entry['match_mode'] = $match_mode;
		}

		$conditions['product-category'] = $entry;
	}

	/**
	 * {@inheritDoc}
	 *
	 * The row's match mode decides how several picked categories combine: 'all' needs the
	 * product (or the cart) to cover every one of them, 'any' needs one. A row saved before
	 * that field existed has no match mode and keeps the old all-of-them meaning. Excluded
	 * categories are unconditional either way - none of them may be present.
	 *
	 * Product scope asks the **parent**, not `$context->product_id`. On a variable product that
	 * property is the variation ID, and `product_cat` is registered for the `product` post type
	 * only, so a variation carries no terms at all and every include row scored false. The rule
	 * then never fired on a variable product and, worse, an *exclude* row could never trip, so a
	 * rule written to keep a category out discounted it anyway. `parent_product_id` falls back to
	 * `product_id` on a simple product, so the two cases need no branch. Pro's `product-taxonomy`
	 * condition has always read the parent; this brings the free pair in line with it.
	 */
	public function matches( $condition_values, DMFWC_Discount_Context $context ): bool {
		$match_mode = $condition_values['match_mode'] ?? 'all';

		unset( $condition_values['match_mode'] );

		$includes = 0;
		$found    = 0;

		foreach ( $condition_values as $cat_id => $exclude_or_include ) {
			$has_term = $context->is_product_scope()
				? has_term( (int) $cat_id, 'product_cat', (int) $context->parent_product_id )
				: $this->cart_has_term( (int) $cat_id, $context );

			if ( 'exclude' === $exclude_or_include ) {
				if ( $has_term ) {
					return false;
				}

				continue;
			}

			$includes++;

			if ( $has_term ) {
				$found++;
			}
		}

		if ( 0 === $includes ) {
			return true;
		}

		if ( 'any' === $match_mode ) {
			return $found > 0;
		}

		return $found === $includes;
	}

	/**
	 * Whether any product in the scoped cart is in the given category.
	 *
	 * @param int                    $cat_id  Category term ID.
	 * @param DMFWC_Discount_Context $context Evaluation context.
	 *
	 * @return bool
	 */
	private function cart_has_term( int $cat_id, DMFWC_Discount_Context $context ): bool {
		foreach ( $context->scoped_cart_items() as $ci ) {
			if ( has_term( $cat_id, 'product_cat', (int) $ci['product_id'] ) ) {
				return true;
			}
		}

		return false;
	}
}
