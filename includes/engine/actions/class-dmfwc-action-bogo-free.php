<?php
/**
 * Action: buy X, get 1 free (BOGO free).
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine/actions
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Makes the "free" units free and averages the cost over the whole line quantity
 * to an effective per-unit price.
 * The arithmetic is `bogo-percentage` at a fixed 100%, so it delegates to
 * DMFWC_Action_Bogo_Percentage::compute_effective_price() rather than restating it. It had its
 * own copy until 2026-08-18, and the copy disagreed with the original on both the bundle size
 * and the repeat flag - see the changelog entry in docs/ARCHITECTURE.md.
 */
final class DMFWC_Action_Bogo_Free extends DMFWC_Abstract_Action implements DMFWC_Product_Action {

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		return 'bogo-free';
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
		return 40;
	}

	/**
	 * BOGO free carries no amount field (it is always 100%).
	 *
	 * @return bool
	 */
	public function requires_amount(): bool {
		return false;
	}

	/**
	 * {@inheritDoc}
	 */
	public function apply_to_item( array $action_data, DMFWC_Item_Context $context ): ?float {
		$rows = $action_data['all'] ?? $action_data[ $context->product_id ] ?? null;

		if ( null === $rows ) {
			return null;
		}

		return DMFWC_Action_Bogo_Percentage::compute_effective_price( self::normalize_rows( $rows ), $context );
	}

	/**
	 * Forces every row to 100% off.
	 * process_discount_meta() already writes `amount => 100.0`, but the field is not editable
	 * for this action - requires_amount() is false - so the value is a property of the action
	 * rather than of the stored row. Setting it here means a row saved by a build that predates
	 * that key cannot silently price as a 0% discount.
	 *
	 * @param array $rows Stored BOGO rows.
	 *
	 * @return array
	 */
	private static function normalize_rows( array $rows ): array {
		foreach ( $rows as $index => $row ) {
			if ( is_array( $row ) ) {
				$rows[ $index ]['amount'] = 100.0;
			}
		}

		return $rows;
	}
}
