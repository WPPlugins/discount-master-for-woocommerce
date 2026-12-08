<?php
/**
 * Evaluation context passed to condition handlers.
 *
 * Carries the scope (product, cart or shipping) and pre-computed cart data so a single
 * condition handler can reproduce all three evaluation paths without re-querying
 * WC()->cart on every call.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Immutable-ish value object describing what a discount is being evaluated against.
 */
final class DMFWC_Discount_Context {

	const SCOPE_PRODUCT  = 'product';
	const SCOPE_CART     = 'cart';
	const SCOPE_SHIPPING = 'shipping';

	/**
	 * Evaluation scope: SCOPE_PRODUCT, SCOPE_CART or SCOPE_SHIPPING.
	 *
	 * @var string
	 */
	public string $scope;

	/**
	 * The shipping package being rated (shipping scope). Empty at the other scopes.
	 *
	 * @var array
	 */
	public array $package;

	/**
	 * The shipping zone the package matched (shipping scope). Null at the other scopes.
	 *
	 * Zone 0 is a real zone - "Locations not covered by your other zones" - so this is null
	 * rather than 0 when there is no zone, and callers must test with is_numeric() rather
	 * than empty().
	 *
	 * @var int|string|null
	 */
	public $selected_zone_id;

	/**
	 * The customer's chosen shipping methods, as WooCommerce rate IDs. Null until WooCommerce
	 * has calculated shipping, which is after cart conditions are scored.
	 *
	 * @var array|null
	 */
	public ?array $chosen_shipping_methods;

	/**
	 * The product ID under evaluation (product scope). 0 for cart scope.
	 *
	 * @var int
	 */
	public int $product_id;

	/**
	 * The parent product ID under evaluation, for variations. Equals product_id
	 * for simple products, 0 for cart scope.
	 *
	 * @var int
	 */
	public int $parent_product_id;

	/**
	 * Pre-built list of product IDs currently in the cart.
	 *
	 * @var array
	 */
	public array $cart_product_ids;

	/**
	 * Pre-computed cart subtotal.
	 *
	 * @var float
	 */
	public float $cart_subtotal;

	/**
	 * Pre-computed cart total.
	 *
	 * @var float
	 */
	public float $cart_total;

	/**
	 * Item count to judge the Cart quantity condition against instead of the live cart. Null
	 * means count the cart. Set only by the spend more message, to ask whether a few more items
	 * would make a rule apply.
	 *
	 * @var int|null
	 */
	public ?int $cart_quantity;

	/**
	 * How the rule combines its conditions: 'and' or 'or'. Handlers whose single
	 * row carries a list of values read it to decide whether that list is an
	 * all-of or any-of test.
	 *
	 * @var string
	 */
	public string $conditions_logic;

	/**
	 * The WooCommerce cart, when available.
	 *
	 * @var WC_Cart|null
	 */
	public $cart;

	/**
	 * @param string $scope One of the SCOPE_* constants.
	 * @param array  $args  Optional: product_id, parent_product_id, cart_product_ids, cart_subtotal, cart_total, cart_quantity, conditions_logic, cart, package, selected_zone_id, chosen_shipping_methods.
	 */
	public function __construct( string $scope, array $args = [] ) {
		$this->scope                   = $scope;
		$this->product_id              = (int) ( $args['product_id'] ?? 0 );
		$this->parent_product_id       = (int) ( $args['parent_product_id'] ?? $this->product_id );
		$this->cart_product_ids        = (array) ( $args['cart_product_ids'] ?? [] );
		$this->cart_subtotal           = (float) ( $args['cart_subtotal'] ?? 0.0 );
		$this->cart_total              = (float) ( $args['cart_total'] ?? 0.0 );
		$this->cart_quantity           = isset( $args['cart_quantity'] ) ? (int) $args['cart_quantity'] : null;
		$this->conditions_logic        = ( 'or' === ( $args['conditions_logic'] ?? 'and' ) ) ? 'or' : 'and';
		$this->cart                    = $args['cart'] ?? null;
		$this->package                 = (array) ( $args['package'] ?? [] );
		$this->selected_zone_id        = $args['selected_zone_id'] ?? null;
		$this->chosen_shipping_methods = isset( $args['chosen_shipping_methods'] ) ? (array) $args['chosen_shipping_methods'] : null;
	}

	/**
	 * Returns the cart lines a rule should judge itself against: everything the customer
	 * chose to buy, minus the lines the plugin granted as free gifts.
	 *
	 * A gift line counted here lets a rule invalidate its own condition the moment it
	 * awards a gift - "distinct products = 1" stops matching as soon as the gift lands -
	 * so the gift set oscillates between calculation passes and settles at whatever the
	 * last pass happened to leave behind. It also lets one rule's gift silently satisfy
	 * or break another rule's cart conditions.
	 *
	 * @param WC_Cart|null $cart Cart to read; falls back to the global cart.
	 * @return array Cart contents keyed by cart item key, gift lines removed.
	 */
	public static function purchased_cart_items( $cart = null ): array {
		$cart = ( $cart instanceof WC_Cart ) ? $cart : ( WC()->cart ?? null );

		if ( ! $cart instanceof WC_Cart ) {
			return [];
		}

		$items = [];

		foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
			if ( ! empty( $cart_item['dmfwc_free_gift'] ) ) {
				continue;
			}

			$items[ $cart_item_key ] = $cart_item;
		}

		return $items;
	}

	/**
	 * @return bool Whether this is a product-scope evaluation.
	 */
	public function is_product_scope(): bool {
		return self::SCOPE_PRODUCT === $this->scope;
	}

	/**
	 * @return bool Whether this is a cart-scope evaluation.
	 */
	public function is_cart_scope(): bool {
		return self::SCOPE_CART === $this->scope;
	}

	/**
	 * @return bool Whether this is a shipping-scope evaluation.
	 */
	public function is_shipping_scope(): bool {
		return self::SCOPE_SHIPPING === $this->scope;
	}

	/**
	 * Returns the cart lines this evaluation should judge itself against.
	 *
	 * At shipping scope that is the package being rated rather than the whole cart, because a
	 * store can split one cart into several packages and a rule about the goods being shipped
	 * has to answer for the package in hand. Everywhere else it is the whole cart. Free gift
	 * lines are removed either way, for the reasons given on purchased_cart_items().
	 *
	 * @return array Cart contents keyed by cart item key, gift lines removed.
	 */
	public function scoped_cart_items(): array {
		if ( ! $this->is_shipping_scope() ) {
			return self::purchased_cart_items( $this->cart );
		}

		$items = [];

		foreach ( (array) ( $this->package['contents'] ?? [] ) as $cart_item_key => $cart_item ) {
			if ( ! empty( $cart_item['dmfwc_free_gift'] ) ) {
				continue;
			}

			$items[ $cart_item_key ] = $cart_item;
		}

		return $items;
	}
}
