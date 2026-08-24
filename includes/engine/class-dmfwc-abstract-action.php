<?php
/**
 * Base class for action handlers.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Abstract action handler with requires_amount() and label() defaults.
 */
abstract class DMFWC_Abstract_Action implements DMFWC_Action_Type {

	/**
	 * Most actions require an amount; amount-less actions (free shipping, BOGO free)
	 * override this to return false.
	 *
	 * @return bool
	 */
	public function requires_amount(): bool {
		return true;
	}

	/**
	 * Default: no label. Actions that surface to the customer override this.
	 *
	 * @param array  $discount Unused in the default handler.
	 * @param string $scope    Unused in the default handler.
	 *
	 * @return string
	 */
	public function label( array $discount, string $scope ): string {
		return '';
	}

	/**
	 * Default no-op parser. Built-in actions are still parsed by
	 * DMFWC_Helper::process_discount_meta(); override once action parsing is
	 * delegated to the registry.
	 *
	 * @param int|string $key       Unused in the default handler.
	 * @param array      $form_data Unused in the default handler.
	 * @param string     $slug      Unused in the default handler.
	 * @param array      $actions   Unused in the default handler.
	 *
	 * @return void
	 */
	public function parse( $key, array $form_data, string $slug, array &$actions ): void {
	}
}
