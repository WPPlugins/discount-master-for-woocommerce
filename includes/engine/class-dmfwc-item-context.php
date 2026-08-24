<?php
/**
 * Apply-time context passed to product action handlers.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Describes a single cart item a product-level action is being applied to.
 */
final class DMFWC_Item_Context {

	/**
	 * The product (or variation) ID under evaluation.
	 *
	 * @var int
	 */
	public int $product_id;

	/**
	 * The item's live price before this action (sale price if set, else regular).
	 *
	 * @var float
	 */
	public float $current_price;

	/**
	 * Quantity of this line item in the cart.
	 *
	 * @var int
	 */
	public int $quantity;

	/**
	 * The WooCommerce cart item key (md5 hash).
	 *
	 * @var string
	 */
	public string $cart_item_key;

	/**
	 * The raw cart item array.
	 *
	 * @var array
	 */
	public array $cart_item;

	/**
	 * The WooCommerce cart, when available.
	 *
	 * @var WC_Cart|null
	 */
	public $cart;

	/**
	 * Whether a BOGO discount repeats for every full bundle in the line (else applies once).
	 *
	 * @var bool
	 */
	public bool $bogo_repeat;

	/**
	 * @param array $args current_price, quantity, cart_item_key, cart_item, cart.
	 */
	public function __construct( array $args = [] ) {
		$this->product_id    = (int) ( $args['product_id'] ?? 0 );
		$this->current_price = (float) ( $args['current_price'] ?? 0.0 );
		$this->quantity      = (int) ( $args['quantity'] ?? 0 );
		$this->cart_item_key = (string) ( $args['cart_item_key'] ?? '' );
		$this->cart_item     = (array) ( $args['cart_item'] ?? [] );
		$this->cart          = $args['cart'] ?? null;
		$this->bogo_repeat   = ! empty( $args['bogo_repeat'] );
	}
}
