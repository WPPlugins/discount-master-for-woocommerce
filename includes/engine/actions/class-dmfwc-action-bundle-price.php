<?php
/**
 * Action: bundle price, any N products for a fixed price.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine/actions
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sells every full bundle of N targeted units for one fixed price ("any 3 for $10").
 *
 * Units from different cart lines mix, so the shopper may pick any three of the products the row
 * targets. Each bundle's price is shared out over its units in proportion to their own prices, and
 * a line carries the average of what its units now cost, the same way the BOGO actions do. A bundle
 * that would not save the shopper anything is left alone: this plugin discounts, it never raises a
 * price.
 *
 * Which units fill the bundles when prices differ is the shop owner's choice: the cheapest (the
 * default, the safer one for the shop) or the most expensive (a bigger saving).
 *
 * The row's other lines are found by running the row's own targeting over the lines the rule's
 * conditions accepted, which is how product-tiered counts a mix-and-match quantity. The plan for
 * a whole cart is built when the first line of a row is priced and kept until the next
 * woocommerce_before_calculate_totals pass.
 */
final class DMFWC_Action_Bundle_Price extends DMFWC_Abstract_Action implements DMFWC_Product_Action {

	/**
	 * Fill the bundles with the cheapest units first.
	 *
	 * @var string
	 */
	public const UNITS_CHEAPEST = 'cheapest';

	/**
	 * Fill the bundles with the most expensive units first.
	 *
	 * @var string
	 */
	public const UNITS_EXPENSIVE = 'expensive';

	/**
	 * Plans for the current pass: row key => ( cart item key => effective unit price ).
	 *
	 * @var array
	 */
	private static array $plans = [];

	/**
	 * The woocommerce_before_calculate_totals count the cached plans were built for.
	 *
	 * @var int
	 */
	private static int $plans_pass = -1;

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		return 'bundle-price';
	}

	/**
	 * {@inheritDoc}
	 */
	public function group(): string {
		return 'product';
	}

	/**
	 * Runs just after product-price, which is an answer in its own right.
	 *
	 * @return int
	 */
	public function priority(): int {
		return 6;
	}

	/**
	 * {@inheritDoc}
	 */
	public function parse( $key, array $form_data, string $slug, array &$actions ): void {
		$amount      = $form_data[ $slug . '_discount_actions_amount' ][ $key ] ?? '';
		$quantity    = (int) ( $form_data[ $slug . '_discount_actions_bogo_quantity' ][ $key ] ?? 0 );
		$units       = sanitize_key( (string) ( $form_data[ $slug . '_discount_actions_bundle_units' ][ $key ] ?? '' ) );
		$target_keys = $this->read_target_keys( $key, $form_data, $slug );

		if ( ! is_numeric( $amount ) || (float) $amount < 0 || $quantity < 1 || empty( $target_keys ) ) {
			return;
		}

		if ( self::UNITS_EXPENSIVE !== $units ) {
			$units = self::UNITS_CHEAPEST;
		}

		if ( ! isset( $actions['bundle-price'] ) ) {
			$actions['bundle-price'] = [];
		}

		foreach ( $target_keys as $entry_key ) {
			$actions['bundle-price'][ $entry_key ] = [
				'amount'          => max( 0.0, (float) $amount ),
				'bundle_quantity' => $quantity,
				'units'           => $units,
				'row'             => (string) $key,
			];
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function apply_to_item( array $action_data, DMFWC_Item_Context $context ): ?float {
		$entry = $this->scope_for_item( $action_data, $context );

		if ( ! is_array( $entry ) || ! isset( $entry['amount'], $entry['bundle_quantity'] ) || ! ( $context->cart instanceof WC_Cart ) ) {
			return null;
		}

		$pass = did_action( 'woocommerce_before_calculate_totals' );

		if ( self::$plans_pass !== $pass ) {
			self::$plans      = [];
			self::$plans_pass = $pass;
		}

		$plan_key = $context->discount_id . ':' . ( $entry['row'] ?? '' );

		if ( ! isset( self::$plans[ $plan_key ] ) ) {
			self::$plans[ $plan_key ] = $this->plan( $action_data, $entry, $context );
		}

		return self::$plans[ $plan_key ][ $context->cart_item_key ] ?? null;
	}

	/**
	 * Prices every line this row covers, in one pass over the cart.
	 *
	 * Only lines the rule's conditions accepted are used and gift lines never are. A line's price
	 * is read from its sale and regular prices rather than get_price(), which an earlier rule in
	 * the same pass may already have overwritten, the basis the engine uses for current_price.
	 *
	 * @param array              $action_data Every bundle-price entry of the rule.
	 * @param array              $entry       The entry that matched the line being priced.
	 * @param DMFWC_Item_Context $context     The line being priced.
	 *
	 * @return array Cart item key => effective unit price, for the lines that join a bundle.
	 */
	private function plan( array $action_data, array $entry, DMFWC_Item_Context $context ): array {
		$eligible_keys = array_map( 'strval', $context->eligible_cart_item_keys );
		$lines         = [];

		foreach ( DMFWC_Discount_Context::purchased_cart_items( $context->cart ) as $cart_item_key => $cart_item ) {
			$cart_item_key = (string) $cart_item_key;
			$quantity      = (int) ( $cart_item['quantity'] ?? 0 );
			$product       = $cart_item['data'] ?? null;

			if ( $quantity < 1 || ! $product instanceof WC_Product || ! in_array( $cart_item_key, $eligible_keys, true ) ) {
				continue;
			}

			$product_id   = (int) ( $cart_item['product_id'] ?? 0 );
			$variation_id = (int) ( $cart_item['variation_id'] ?? 0 );
			$line_context = new DMFWC_Item_Context(
				[
					'product_id' => ( $variation_id > 0 ) ? $variation_id : $product_id,
					'parent_id'  => ( $variation_id > 0 ) ? $product_id : 0,
				]
			);

			if ( $this->scope_for_item( $action_data, $line_context ) !== $entry ) {
				continue;
			}

			$sale_price = $product->get_sale_price();

			$lines[ $cart_item_key ] = [
				'price'    => (float) ( ! empty( $sale_price ) ? $sale_price : $product->get_regular_price() ),
				'quantity' => $quantity,
			];
		}

		return self::price_lines( $lines, (int) $entry['bundle_quantity'], (float) $entry['amount'], (string) ( $entry['units'] ?? '' ) );
	}

	/**
	 * Groups units into full bundles and works out what each line's units now cost on average.
	 *
	 * The units of every line are put in one list, ordered by price (cheapest first, or dearest
	 * first), and cut into bundles of $size from the front. The units left over, fewer than a full
	 * bundle, keep their price. A bundle whose units already cost no more than the bundle price is
	 * skipped. Ties in price keep the cart order, because usort() is not stable on PHP 7.4.
	 *
	 * @param array  $lines        Cart item key => [ 'price' => unit price, 'quantity' => units ], in cart order.
	 * @param int    $size         Units in one bundle.
	 * @param float  $bundle_price What one bundle sells for.
	 * @param string $units        UNITS_CHEAPEST or UNITS_EXPENSIVE; anything else counts as cheapest.
	 *
	 * @return array Cart item key => effective unit price, only for lines with a unit in a bundle.
	 */
	public static function price_lines( array $lines, int $size, float $bundle_price, string $units ): array {
		if ( $size < 1 ) {
			return [];
		}

		$order = [];

		foreach ( $lines as $line_key => $line ) {
			if ( (float) $line['price'] > 0 && (int) $line['quantity'] > 0 ) {
				$order[] = [
					'key'       => (string) $line_key,
					'price'     => (float) $line['price'],
					'remaining' => (int) $line['quantity'],
					'position'  => count( $order ),
				];
			}
		}

		$dearest_first = ( self::UNITS_EXPENSIVE === $units );

		usort(
			$order,
			static function ( array $a, array $b ) use ( $dearest_first ): int {
				if ( $a['price'] !== $b['price'] ) {
					return $dearest_first ? ( $b['price'] <=> $a['price'] ) : ( $a['price'] <=> $b['price'] );
				}

				return $a['position'] <=> $b['position'];
			}
		);

		$totals  = [];
		$bundled = [];
		$parts   = [];
		$filled  = 0;

		foreach ( $order as $line ) {
			$remaining = $line['remaining'];

			if ( 0 === $filled ) {
				$whole = intdiv( $remaining, $size );

				if ( $whole > 0 ) {
					if ( ( $size * $line['price'] ) > $bundle_price ) {
						$totals[ $line['key'] ]  = ( $totals[ $line['key'] ] ?? 0.0 ) + ( $whole * $bundle_price );
						$bundled[ $line['key'] ] = ( $bundled[ $line['key'] ] ?? 0 ) + ( $whole * $size );
					}

					$remaining -= $whole * $size;
				}
			}

			while ( $remaining > 0 ) {
				$take      = min( $remaining, $size - $filled );
				$parts[]   = [
					'key'   => $line['key'],
					'price' => $line['price'],
					'count' => $take,
				];
				$filled   += $take;
				$remaining -= $take;

				if ( $filled < $size ) {
					continue;
				}

				$full_price = 0.0;

				foreach ( $parts as $part ) {
					$full_price += $part['price'] * $part['count'];
				}

				if ( $full_price > $bundle_price ) {
					foreach ( $parts as $part ) {
						$totals[ $part['key'] ]  = ( $totals[ $part['key'] ] ?? 0.0 ) + ( $part['price'] * $part['count'] * $bundle_price / $full_price );
						$bundled[ $part['key'] ] = ( $bundled[ $part['key'] ] ?? 0 ) + $part['count'];
					}
				}

				$parts  = [];
				$filled = 0;
			}
		}

		$prices = [];

		foreach ( $bundled as $line_key => $count ) {
			$line                = $lines[ $line_key ];
			$prices[ $line_key ] = ( $totals[ $line_key ] + ( ( (int) $line['quantity'] - $count ) * (float) $line['price'] ) ) / (int) $line['quantity'];
		}

		return $prices;
	}
}
