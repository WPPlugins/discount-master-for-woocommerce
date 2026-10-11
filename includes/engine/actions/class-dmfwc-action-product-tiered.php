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
 */
final class DMFWC_Action_Product_Tiered extends DMFWC_Abstract_Action implements DMFWC_Product_Action {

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

		if ( ! isset( $actions['product-tiered'] ) ) {
			$actions['product-tiered'] = [];
		}

		foreach ( $target_keys as $entry_key ) {
			$actions['product-tiered'][ $entry_key ] = [
				'tiers' => $tiers,
			];
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function apply_to_item( array $action_data, DMFWC_Item_Context $context ): ?float {
		$tier_data = $this->scope_for_item( $action_data, $context );

		if ( null === $tier_data || empty( $tier_data['tiers'] ) ) {
			return null;
		}

		$applicable_tier = null;

		foreach ( $tier_data['tiers'] as $tier ) {
			if ( $context->quantity >= $tier['min_qty'] ) {
				$applicable_tier = $tier;
			} else {
				break;
			}
		}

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
}
