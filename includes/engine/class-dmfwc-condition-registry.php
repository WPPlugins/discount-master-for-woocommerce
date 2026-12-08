<?php
/**
 * Registry mapping condition slugs to their handlers.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Holds the set of registered condition handlers, keyed by slug.
 */
final class DMFWC_Condition_Registry {

	/**
	 * Registered handlers, keyed by slug.
	 *
	 * @var DMFWC_Condition_Type[]
	 */
	private array $handlers = [];

	/**
	 * Registers (or replaces) a handler for its slug.
	 *
	 * @param DMFWC_Condition_Type $handler The condition handler.
	 *
	 * @return void
	 */
	public function register( DMFWC_Condition_Type $handler ): void {
		$this->handlers[ $handler->slug() ] = $handler;
	}

	/**
	 * Returns the handler for a slug, or null if none is registered.
	 *
	 * @param string $slug The condition slug.
	 *
	 * @return DMFWC_Condition_Type|null
	 */
	public function get( string $slug ): ?DMFWC_Condition_Type {
		return $this->handlers[ $slug ] ?? null;
	}

	/**
	 * Returns all registered handlers, keyed by slug.
	 *
	 * @return DMFWC_Condition_Type[]
	 */
	public function all(): array {
		return $this->handlers;
	}
}
