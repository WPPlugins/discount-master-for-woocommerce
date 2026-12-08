<?php
/**
 * Contract for a discount action type (one implementation per action slug).
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A discount action type parses its admin form data, advertises whether it needs
 * an amount field, and renders a human-readable label.
 *
 * Product-level actions additionally implement {@see DMFWC_Product_Action} to
 * apply a per-item price change.
 */
interface DMFWC_Action_Type {

	/**
	 * The action slug this handler is responsible for (e.g. 'product-percentage').
	 *
	 * @return string
	 */
	public function slug(): string;

	/**
	 * Action group: 'product', 'cart', or 'shipping'.
	 *
	 * @return string
	 */
	public function group(): string;

	/**
	 * Whether the admin UI should require an amount value for this action.
	 *
	 * @return bool
	 */
	public function requires_amount(): bool;

	/**
	 * Parses submitted admin form data for this action into the processed actions
	 * array. Mutates $actions in place; a no-op skips the row.
	 *
	 * @param int|string $key       Index of the action row being processed.
	 * @param array      $form_data The full sanitized submitted form data.
	 * @param string     $slug      The plugin's form field prefix, not the action slug.
	 * @param array      $actions   The processed actions array to write into.
	 *
	 * @return void
	 */
	public function parse( $key, array $form_data, string $slug, array &$actions ): void;

	/**
	 * Builds a short, human-readable label for this action (e.g. '10% off').
	 *
	 * @param array  $discount The processed discount array.
	 * @param string $scope    'product' or 'cart'.
	 *
	 * @return string The label, or '' when this action produces no label for the scope.
	 */
	public function label( array $discount, string $scope ): string;
}
