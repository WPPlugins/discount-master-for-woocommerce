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
	 * The ID of the discount rule being applied, for handlers that cache per rule.
	 *
	 * @var int
	 */
	public int $discount_id;

	/**
	 * The product (or variation) ID under evaluation.
	 *
	 * @var int
	 */
	public int $product_id;

	/**
	 * The parent product ID when the line is a variation, 0 otherwise.
	 *
	 * @var int
	 */
	public int $parent_id;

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
	 * Keys of the cart lines this rule's conditions accepted, for handlers that look beyond
	 * the line being priced.
	 *
	 * A handler that reaches across the cart cannot re-run the conditions itself - they are
	 * evaluated against cart totals the handler has no way to rebuild - so the engine hands it
	 * the answer it already worked out. Empty outside the cart, where there is nothing to span.
	 *
	 * @var array
	 */
	public array $eligible_cart_item_keys;

	/**
	 * @param array $args discount_id, product_id, parent_id, current_price, quantity, cart_item_key, cart_item,
	 *                    cart, bogo_repeat, eligible_cart_item_keys.
	 */
	public function __construct( array $args = [] ) {
		$this->discount_id             = (int) ( $args['discount_id'] ?? 0 );
		$this->product_id              = (int) ( $args['product_id'] ?? 0 );
		$this->parent_id               = (int) ( $args['parent_id'] ?? 0 );
		$this->current_price           = (float) ( $args['current_price'] ?? 0.0 );
		$this->quantity                = (int) ( $args['quantity'] ?? 0 );
		$this->cart_item_key           = (string) ( $args['cart_item_key'] ?? '' );
		$this->cart_item               = (array) ( $args['cart_item'] ?? [] );
		$this->cart                    = $args['cart'] ?? null;
		$this->bogo_repeat             = ! empty( $args['bogo_repeat'] );
		$this->eligible_cart_item_keys = (array) ( $args['eligible_cart_item_keys'] ?? [] );
	}

	/**
	 * The IDs an action's product targeting is matched against, most specific first.
	 *
	 * A cart line holding a variation carries the variation's own ID, so a rule naming the
	 * variable product itself would never match it. The parent follows the variation for the
	 * same reason the conditions already look at both: a shop owner who picked "Shirt" meant
	 * its variations too.
	 *
	 * @return array
	 */
	public function target_ids(): array {
		$ids = [ $this->product_id ];

		if ( $this->parent_id > 0 && $this->parent_id !== $this->product_id ) {
			$ids[] = $this->parent_id;
		}

		return $ids;
	}

	/**
	 * The post whose categories and tags describe this line.
	 *
	 * Terms live on the parent product; a variation carries none of its own.
	 *
	 * @return int
	 */
	public function term_owner_id(): int {
		return ( $this->parent_id > 0 ) ? $this->parent_id : $this->product_id;
	}
}
