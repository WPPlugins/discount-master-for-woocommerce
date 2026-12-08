<?php
/**
 * Registry mapping action slugs to their handlers.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Holds the set of registered action handlers, keyed by slug.
 */
final class DMFWC_Action_Registry {

	/**
	 * Registered handlers, keyed by slug.
	 *
	 * @var DMFWC_Action_Type[]
	 */
	private array $handlers = [];

	/**
	 * Registers (or replaces) a handler for its slug.
	 *
	 * @param DMFWC_Action_Type $handler The action handler.
	 *
	 * @return void
	 */
	public function register( DMFWC_Action_Type $handler ): void {
		$this->handlers[ $handler->slug() ] = $handler;
	}

	/**
	 * Returns the handler for a slug, or null if none is registered.
	 *
	 * @param string $slug The action slug.
	 *
	 * @return DMFWC_Action_Type|null
	 */
	public function get( string $slug ): ?DMFWC_Action_Type {
		return $this->handlers[ $slug ] ?? null;
	}

	/**
	 * Returns all registered handlers, keyed by slug.
	 *
	 * @return DMFWC_Action_Type[]
	 */
	public function all(): array {
		return $this->handlers;
	}

	/**
	 * Returns only the product-level actions, sorted ascending by priority.
	 *
	 * @return DMFWC_Product_Action[]
	 */
	public function product_actions_by_priority(): array {
		$product_actions = array_filter(
			$this->handlers,
			static function ( $handler ) {
				return $handler instanceof DMFWC_Product_Action;
			}
		);

		uasort(
			$product_actions,
			static function ( DMFWC_Product_Action $a, DMFWC_Product_Action $b ) {
				return $a->priority() <=> $b->priority();
			}
		);

		return $product_actions;
	}
}
