<?php
/**
 * Action: quantity-tiered product discount.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine/actions
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Applies the highest tier whose min_qty is met (tiers are pre-sorted ascending).
 * Transcribed verbatim from the legacy cascade, including the 'all'-before-id
 * precedence and the "unknown tier type keeps the current price" fall-through.
 * The quantity a tier is measured against depends on the row's count setting.
 */
final class DMFWC_Action_Product_Tiered extends DMFWC_Abstract_Action implements DMFWC_Product_Action {

	/**
	 * Each cart line reaches a tier on its own quantity. The default, and the only behaviour
	 * rules saved before the setting existed know.
	 */
	const COUNT_LINE = 'line';

	/**
	 * Every line of the same product counts together, so 2 Small and 3 Large shirts are 5.
	 */
	const COUNT_PRODUCT = 'product';

	/**
	 * Every line the action row targets counts together (mix and match).
	 */
	const COUNT_TARGETED = 'targeted';

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		return 'product-tiered';
	}

	/**
	 * {@inheritDoc}
	 */
	public function group(): string {
		return 'product';
	}

	/**
	 * {@inheritDoc}
	 */
	public function priority(): int {
		return 50;
	}

	/**
	 * Tiered discounts carry their own per-tier amounts, not a single amount field.
	 *
	 * @return bool
	 */
	public function requires_amount(): bool {
		return false;
	}

	/**
	 * {@inheritDoc}
	 */
	public function parse( $key, array $form_data, string $slug, array &$actions ): void {
		$tier_min_qty_raw = $form_data[ $slug . '_discount_actions_tier_min_qty' ][ $key ] ?? [];
		$tier_type_raw    = $form_data[ $slug . '_discount_actions_tier_type' ][ $key ] ?? [];
		$tier_amount_raw  = $form_data[ $slug . '_discount_actions_tier_amount' ][ $key ] ?? [];
		$target_keys      = $this->read_target_keys( $key, $form_data, $slug );

		if ( empty( $target_keys ) ) {
			return;
		}

		$tier_min_qty = is_array( $tier_min_qty_raw ) ? $tier_min_qty_raw : [];
		$tier_type    = is_array( $tier_type_raw ) ? $tier_type_raw : [];
		$tier_amount  = is_array( $tier_amount_raw ) ? $tier_amount_raw : [];

		$tiers = [];

		foreach ( $tier_min_qty as $t => $min_qty ) {
			if ( ! empty( $min_qty ) && isset( $tier_amount[ $t ] ) && '' !== $tier_amount[ $t ] ) {
				$tiers[] = [
					'min_qty' => max( 1, intval( $min_qty ) ),
					'type'    => sanitize_key( $tier_type[ $t ] ?? 'percentage' ),
					'amount'  => (float) $tier_amount[ $t ],
				];
			}
		}

		if ( empty( $tiers ) ) {
			return;
		}

		usort(
			$tiers,
			static function ( array $a, array $b ): int {
				return $a['min_qty'] <=> $b['min_qty'];
			}
		);

		$count = sanitize_key( (string) ( $form_data[ $slug . '_discount_actions_tier_count' ][ $key ] ?? '' ) );

		if ( ! in_array( $count, [ self::COUNT_PRODUCT, self::COUNT_TARGETED ], true ) ) {
			$count = self::COUNT_LINE;
		}

		if ( ! isset( $actions['product-tiered'] ) ) {
			$actions['product-tiered'] = [];
		}

		foreach ( $target_keys as $entry_key ) {
			$actions['product-tiered'][ $entry_key ] = [
				'tiers' => $tiers,
				'count' => $count,
				'row'   => (string) $key,
			];
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function apply_to_item( array $action_data, DMFWC_Item_Context $context ): ?float {
		$applicable_tier = $this->applicable_tier( $action_data, $context );

		if ( null === $applicable_tier ) {
			return null;
		}

		if ( 'percentage' === $applicable_tier['type'] ) {
			return max( 0, $context->current_price - ( $context->current_price * $applicable_tier['amount'] / 100 ) );
		}

		if ( 'fixed' === $applicable_tier['type'] ) {
			return max( 0, $context->current_price - $applicable_tier['amount'] );
		}

		return $context->current_price;
	}

	/**
	 * The tier that prices a line: the highest one the line's tier quantity reaches.
	 *
	 * Public so the cart line label names the same tier the price uses, whatever the row's count mode.
	 *
	 * @param array              $action_data Every product-tiered entry of the rule.
	 * @param DMFWC_Item_Context $context     The line being priced.
	 *
	 * @return array|null The tier, or null when no entry matches the line or no tier is reached.
	 */
	public function applicable_tier( array $action_data, DMFWC_Item_Context $context ): ?array {
		$tier_data = $this->scope_for_item( $action_data, $context );

		if ( null === $tier_data || empty( $tier_data['tiers'] ) ) {
			return null;
		}

		$applicable_tier = null;
		$tier_quantity   = $this->tier_quantity( $action_data, $tier_data, $context );

		foreach ( $tier_data['tiers'] as $tier ) {
			if ( $tier_quantity >= $tier['min_qty'] ) {
				$applicable_tier = $tier;
			} else {
				break;
			}
		}

		return $applicable_tier;
	}

	/**
	 * The quantity a line's tier is chosen by.
	 *
	 * The line's own quantity, plus, when the row says so, the other lines the same row prices:
	 * the other lines of the same product, or every line the row targets. Only lines the rule's
	 * conditions accepted are added, free gift lines never are, and outside a cart (the catalog
	 * price) there is nothing to add, so the line counts alone.
	 *
	 * @param array              $action_data Every product-tiered entry of the rule.
	 * @param array              $tier_data   The entry that matched this line.
	 * @param DMFWC_Item_Context $context     The line being priced.
	 *
	 * @return int
	 */
	private function tier_quantity( array $action_data, array $tier_data, DMFWC_Item_Context $context ): int {
		$mode = $tier_data['count'] ?? self::COUNT_LINE;

		if ( self::COUNT_LINE === $mode || ! ( $context->cart instanceof WC_Cart ) || empty( $context->eligible_cart_item_keys ) ) {
			return $context->quantity;
		}

		$eligible_keys = array_map( 'strval', $context->eligible_cart_item_keys );
		$quantity      = $context->quantity;

		foreach ( DMFWC_Discount_Context::purchased_cart_items( $context->cart ) as $cart_item_key => $cart_item ) {
			$cart_item_key = (string) $cart_item_key;

			if ( $cart_item_key === $context->cart_item_key || ! in_array( $cart_item_key, $eligible_keys, true ) ) {
				continue;
			}

			$product_id   = (int) ( $cart_item['product_id'] ?? 0 );
			$variation_id = (int) ( $cart_item['variation_id'] ?? 0 );

			if ( self::COUNT_PRODUCT === $mode && $product_id !== $context->term_owner_id() ) {
				continue;
			}

			$line_context = new DMFWC_Item_Context(
				[
					'product_id' => ( $variation_id > 0 ) ? $variation_id : $product_id,
					'parent_id'  => ( $variation_id > 0 ) ? $product_id : 0,
				]
			);

			if ( $this->scope_for_item( $action_data, $line_context ) !== $tier_data ) {
				continue;
			}

			$quantity += (int) ( $cart_item['quantity'] ?? 0 );
		}

		return $quantity;
	}
}
