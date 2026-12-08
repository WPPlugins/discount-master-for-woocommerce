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

		$match_mode = $form_data[ $slug . '_discount_conditions_match_mode' ][ $key ] ?? '';

		if ( 'any' === $match_mode || 'all' === $match_mode ) {
			$entry['match_mode'] = $match_mode;
		}

		$conditions['product-tag'] = $entry;
	}

	/**
	 * {@inheritDoc}
	 *
	 * The row's match mode decides how several picked tags combine: 'all' needs the product
	 * (or the cart) to carry every one of them, 'any' needs one. A row saved before that field
	 * existed has no match mode and keeps the old all-of-them meaning. Excluded tags are
	 * unconditional either way - none of them may be present.
	 *
	 * Product scope asks the **parent**, not `$context->product_id`. On a variable product that
	 * property is the variation ID, and `product_tag` is registered for the `product` post type
	 * only, so a variation carries no terms at all and every include row scored false. The rule
	 * then never fired on a variable product and, worse, an *exclude* row could never trip, so a
	 * rule written to keep a tag out discounted it anyway. `parent_product_id` falls back to
	 * `product_id` on a simple product, so the two cases need no branch. Pro's `product-taxonomy`
	 * condition has always read the parent; this brings the free pair in line with it.
	 */
	public function matches( $condition_values, DMFWC_Discount_Context $context ): bool {
		$match_mode = $condition_values['match_mode'] ?? 'all';

		unset( $condition_values['match_mode'] );

		$includes = 0;
		$found    = 0;

		foreach ( $condition_values as $tag_id => $exclude_or_include ) {
			$has_term = $context->is_product_scope()
				? has_term( (int) $tag_id, 'product_tag', (int) $context->parent_product_id )
				: $this->cart_has_term( (int) $tag_id, $context );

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
	 * Whether any product in the scoped cart carries the given tag.
	 *
	 * @param int                    $tag_id  Tag term ID.
	 * @param DMFWC_Discount_Context $context Evaluation context.
	 *
	 * @return bool
	 */
	private function cart_has_term( int $tag_id, DMFWC_Discount_Context $context ): bool {
		foreach ( $context->scoped_cart_items() as $ci ) {
			if ( has_term( $tag_id, 'product_tag', (int) $ci['product_id'] ) ) {
				return true;
			}
		}

		return false;
	}
}
