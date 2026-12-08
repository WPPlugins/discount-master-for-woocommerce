<?php
/**
 * Builds and exposes the condition/action registries.
 *
 * Built-in handlers are registered here as they are extracted (Phases 3-4). The
 * additive `dmfwc_register_condition_types` / `dmfwc_register_action_types` hooks
 * let the PRO add-on and third parties register their own handlers without
 * touching the existing filter seams.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lazily boots the discount engine registries.
 */
final class DMFWC_Engine_Bootstrap {

	/**
	 * Condition registry singleton.
	 *
	 * @var DMFWC_Condition_Registry|null
	 */
	private static ?DMFWC_Condition_Registry $conditions = null;

	/**
	 * Action registry singleton.
	 *
	 * @var DMFWC_Action_Registry|null
	 */
	private static ?DMFWC_Action_Registry $actions = null;

	/**
	 * Returns the condition registry, booting the engine on first access.
	 *
	 * @return DMFWC_Condition_Registry
	 */
	public static function conditions(): DMFWC_Condition_Registry {
		if ( null === self::$conditions ) {
			self::boot();
		}

		return self::$conditions;
	}

	/**
	 * Returns the action registry, booting the engine on first access.
	 *
	 * @return DMFWC_Action_Registry
	 */
	public static function actions(): DMFWC_Action_Registry {
		if ( null === self::$actions ) {
			self::boot();
		}

		return self::$actions;
	}

	/**
	 * Registers built-in handlers and fires the extension hooks.
	 *
	 * @return void
	 */
	public static function boot(): void {
		self::$conditions = new DMFWC_Condition_Registry();
		self::$actions    = new DMFWC_Action_Registry();

		self::$conditions->register( new DMFWC_Condition_Cart_Subtotal() );
		self::$conditions->register( new DMFWC_Condition_Cart_Total() );
		self::$conditions->register( new DMFWC_Condition_Cart_Quantity() );
		self::$conditions->register( new DMFWC_Condition_Cart_Distinct_Items() );
		self::$conditions->register( new DMFWC_Condition_Products() );
		self::$conditions->register( new DMFWC_Condition_Product_Category() );
		self::$conditions->register( new DMFWC_Condition_Product_Tag() );
		self::$conditions->register( new DMFWC_Condition_User_Logged_In() );
		self::$conditions->register( new DMFWC_Condition_Url_Landing() );
		self::$conditions->register( new DMFWC_Condition_Url_Query_Param() );
		self::$conditions->register( new DMFWC_Condition_Url_Visited() );
		self::$conditions->register( new DMFWC_Condition_Url_Referrer() );

		self::$actions->register( new DMFWC_Action_Product_Price() );
		self::$actions->register( new DMFWC_Action_Bundle_Price() );
		self::$actions->register( new DMFWC_Action_Product_Fixed() );
		self::$actions->register( new DMFWC_Action_Product_Percentage() );
		self::$actions->register( new DMFWC_Action_Bogo_Percentage() );
		self::$actions->register( new DMFWC_Action_Bogo_Tiered() );
		self::$actions->register( new DMFWC_Action_Bogo_Free() );
		self::$actions->register( new DMFWC_Action_Product_Tiered() );
		self::$actions->register( new DMFWC_Action_Cart_Percentage_Subtotal() );
		self::$actions->register( new DMFWC_Action_Cart_Fixed_Subtotal() );
		self::$actions->register( new DMFWC_Action_Cart_Percentage_Total() );
		self::$actions->register( new DMFWC_Action_Cart_Fixed_Total() );
		self::$actions->register( new DMFWC_Action_Free_Shipping() );
		self::$actions->register( new DMFWC_Action_Shipping_Percentage() );
		self::$actions->register( new DMFWC_Action_Shipping_Fixed() );
		self::$actions->register( new DMFWC_Action_Shipping_Flat() );

		/**
		 * Fires after built-in condition handlers are registered.
		 *
		 * @param DMFWC_Condition_Registry $registry The condition registry.
		 */
		do_action( 'dmfwc_register_condition_types', self::$conditions );

		/**
		 * Fires after built-in action handlers are registered.
		 *
		 * @param DMFWC_Action_Registry $registry The action registry.
		 */
		do_action( 'dmfwc_register_action_types', self::$actions );
	}

	/**
	 * Resets the registries. Intended for use in tests only.
	 *
	 * @return void
	 */
	public static function reset(): void {
		self::$conditions = null;
		self::$actions    = null;
	}
}
