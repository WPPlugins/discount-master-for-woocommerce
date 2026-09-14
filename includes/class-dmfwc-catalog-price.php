<?php
// Exit if accessed directly
if( !defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolves the unit price a product would be charged at, without a cart.
 *
 * The cart pricing path in DMFWC_Public::apply_product_discount() needs a WC_Cart, a cart item
 * row and a session. A product feed is generated from cron or from an admin request where none
 * of those exist, so this class reproduces the same cascade headlessly: it reads the base price
 * off the product, evaluates each active rule in the same order the cart evaluates them, and
 * runs the registered product actions at a quantity of one.
 *
 * Only rules that can be decided from the product alone are considered. A rule carrying a cart,
 * session or customer condition is skipped, because its outcome depends on state the feed does
 * not have - guessing would put a price in the feed that the shopper never sees on the landing
 * page, which is the one error Google Merchant Center and Meta Commerce actively penalise.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes
 */
class DMFWC_Catalog_Price {

	/**
	 * True while the resolver is reading prices off a product.
	 *
	 * Reading the sale price re-enters whatever is filtering it, so the feed integration checks
	 * this flag and stands aside, letting the resolver see the stored value rather than its own
	 * output.
	 *
	 * @var bool
	 */
	private static bool $resolving = false;

	/**
	 * Condition types whose outcome depends only on the product being priced.
	 *
	 * @var array
	 */
	private static array $feed_safe_condition_types = [
		'products',
		'product-category',
		'product-tag',
		'start_date',
		'end_date',
	];

	/**
	 * Whether the resolver is mid-resolution.
	 *
	 * @return bool
	 */
	public static function is_resolving(): bool {
		return self::$resolving;
	}

	/**
	 * Returns the discounted unit price for a product, or null when no rule moves it.
	 *
	 * @param WC_Product $product The product to price.
	 *
	 * @return float|null The discounted price, or null when the price is unchanged or cannot be
	 *                    resolved safely.
	 */
	public static function get_discounted_price( WC_Product $product ): ?float {
		if( self::$resolving ) {
			return null;
		}

		$active_discounts = DMFWC_Helper::get_active_discounts();

		if( empty( $active_discounts ) ) {
			return null;
		}

		self::$resolving = true;

		try {
			$discounted_price = self::resolve( $product, $active_discounts );
		} finally {
			self::$resolving = false;
		}

		return $discounted_price;
	}

	/**
	 * Walks the active rules and returns the resulting unit price.
	 *
	 * Mirrors before_calculate_totals(): rules are evaluated in stored order, each one computes
	 * from the same base price rather than from the running result, and the last rule to fire is
	 * the one that decides the price. A rule that fires and carries stop_processing ends the walk.
	 *
	 * @param array      $active_discounts Active rules, keyed by post ID.
	 * @param WC_Product $product          The product to price.
	 *
	 * @return float|null
	 */
	private static function resolve( WC_Product $product, array $active_discounts ): ?float {
		$sale_price = $product->get_sale_price();
		$base_price = ( '' === $sale_price || null === $sale_price ) ? (float) $product->get_regular_price() : (float) $sale_price;

		if( $base_price <= 0 ) {
			return null;
		}

		$product_id      = $product->get_id();
		$decimals        = wc_get_price_decimals();
		$running_price   = $base_price;
		$product_actions = DMFWC_Engine_Bootstrap::actions()->product_actions_by_priority();

		foreach( $active_discounts as $discount ) {
			if( !self::is_feed_safe( $discount ) ) {
				if( !empty( $discount['stop_processing'] ) ) {
					return null;
				}

				continue;
			}

			if( !DMFWC_Public::get_instance()->check_product_discount_conditions( $discount, $product ) ) {
				continue;
			}

			$item_context = new DMFWC_Item_Context(
				[
					'discount_id'   => (int) ( $discount['id'] ?? 0 ),
					'product_id'    => $product_id,
					'current_price' => $base_price,
					'quantity'      => 1,
					'bogo_repeat'   => !empty( $discount['bogo_repeat'] ),
				]
			);

			foreach( $product_actions as $action_slug => $handler ) {
				$action_data = $discount['actions'][ $action_slug ] ?? null;

				if( null === $action_data ) {
					continue;
				}

				$new_price = $handler->apply_to_item( $action_data, $item_context );

				if( null === $new_price ) {
					continue;
				}

				$moved         = ( wc_format_decimal( $new_price, $decimals ) !== wc_format_decimal( $running_price, $decimals ) );
				$running_price = (float) $new_price;

				if( $moved && !empty( $discount['stop_processing'] ) ) {
					break 2;
				}

				break;
			}
		}

		if( wc_format_decimal( $running_price, $decimals ) === wc_format_decimal( $base_price, $decimals ) ) {
			return null;
		}

		return max( 0.0, $running_price );
	}

	/**
	 * Whether a rule can be decided from the product alone.
	 *
	 * A rule hidden on the single product page is treated as unsafe: the shopper arriving from
	 * the ad lands on that page, so a discount they would not be shown there must not reach the
	 * feed. Unknown condition types are unsafe by default, which keeps rules added by PRO or by
	 * third parties out of the feed until they opt in through the filter.
	 *
	 * @param array $discount Processed discount array.
	 *
	 * @return bool
	 */
	private static function is_feed_safe( array $discount ): bool {
		if( empty( $discount['visibility']['single_product'] ) ) {
			return false;
		}

		/**
		 * Filters the condition types that can be evaluated during feed generation.
		 *
		 * @param array $feed_safe_condition_types Condition type slugs.
		 * @param array $discount                  The rule being tested.
		 */
		$feed_safe_condition_types = (array) apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_feed_safe_condition_types', self::$feed_safe_condition_types, $discount );

		foreach( DMFWC_Helper::get_condition_rows( $discount ) as $condition_row ) {
			if( !in_array( $condition_row['type'], $feed_safe_condition_types, true ) ) {
				return false;
			}
		}

		/**
		 * Filters whether a rule may contribute to feed prices.
		 *
		 * @param bool  $is_feed_safe Whether the rule is safe to evaluate headlessly.
		 * @param array $discount     The rule being tested.
		 */
		return (bool) apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_is_feed_safe', true, $discount );
	}
}
