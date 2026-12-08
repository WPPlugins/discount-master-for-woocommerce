<?php
// Exit if accessed directly
if( !defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Restores the cart and checkout display features on the Cart and Checkout blocks.
 *
 * The classic templates render the "You Saved" row, the struck-through total and the
 * struck-through subtotal through woocommerce_cart_totals_before_order_total,
 * woocommerce_review_order_before_order_total, woocommerce_cart_totals_order_total_html and
 * woocommerce_cart_subtotal. None of those fire on the block-based cart and checkout, which build
 * their totals in React from the Store API response, so every one of those features was invisible
 * to a store running the blocks even though the discount itself applied correctly.
 *
 * Two halves are needed. The figures are published on the Store API cart response, so they are
 * recalculated on every quantity change, coupon and shipping selection the same way the rest of
 * the totals are. A small script then renders them into the totals area through the
 * ExperimentalDiscountsMeta slot, which sits between the discount row and the order total - the
 * position the classic hooks used.
 *
 * The same response carries the spend more message, which the script draws as a notice through
 * the ExperimentalOrderMeta slot below the order total.
 *
 * Loaded only from DMFWC_Public::register_blocks_integration() on woocommerce_blocks_loaded,
 * because IntegrationInterface only exists once WooCommerce Blocks has booted and a class cannot
 * implement an interface that has not been declared.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes
 * @author     PrecisionWP <contact@precisionwp.net>
 */
class DMFWC_Blocks_Integration implements \Automattic\WooCommerce\Blocks\Integrations\IntegrationInterface {

	/**
	 * Publishes the savings figures on the Store API and queues the script for the blocks.
	 *
	 * The Mini Cart is included so the savings row reaches the drawer, but it has no slot of its
	 * own to fill - see the note on the Mini Cart in public/js/dmfwc-blocks.js.
	 *
	 * @param bool $with_mini_cart Optional. Whether to queue the script for the Mini Cart as well,
	 *                             which only ever draws the savings row. Default true.
	 *
	 * @return void
	 */
	public static function register( bool $with_mini_cart = true ): void {
		self::register_store_api_data();

		add_action( 'woocommerce_blocks_cart_block_registration', [ __CLASS__, 'register_integration' ] );
		add_action( 'woocommerce_blocks_checkout_block_registration', [ __CLASS__, 'register_integration' ] );

		if( $with_mini_cart ) {
			add_action( 'woocommerce_blocks_mini-cart_block_registration', [ __CLASS__, 'register_integration' ] );
		}
	}

	/**
	 * Adds the savings figures to the Store API cart response under the "dmfwc" extension key.
	 *
	 * The amounts have to travel this way rather than through the block's static script data,
	 * because they change with the cart. Anything printed once at page load would keep quoting the
	 * savings on the cart the customer arrived with, and would go stale the moment a quantity
	 * changed or a coupon landed.
	 * @return void
	 */
	private static function register_store_api_data(): void {
		if( !function_exists( 'woocommerce_store_api_register_endpoint_data' ) ) {
			return;
		}

		woocommerce_store_api_register_endpoint_data( [
			'endpoint'        => \Automattic\WooCommerce\StoreApi\Schemas\V1\CartSchema::IDENTIFIER,
			'namespace'       => 'dmfwc',
			'data_callback'   => [ DMFWC_Public::get_instance(), 'get_blocks_savings_data' ],
			'schema_callback' => [ __CLASS__, 'get_store_api_schema' ],
			'schema_type'     => ARRAY_A,
		] );
	}

	/**
	 * Registers this integration with the block that is being rendered.
	 *
	 * @param object $integration_registry The registry the block passes in, one per block type.
	 *
	 * @return void
	 */
	public static function register_integration( $integration_registry ): void {
		$integration_registry->register( new self() );
	}

	/**
	 * Describes the shape of the Store API extension data.
	 *
	 * Every amount is an integer in the store's currency minor unit, the unit the rest of the
	 * Store API totals use, so the block can hand them straight to its own price components.
	 * @return array
	 */
	public static function get_store_api_schema(): array {
		return [
			'you_saved'         => [
				'description' => __( 'Amount saved on the current cart, in the currency minor unit.', 'discount-master-for-woocommerce' ),
				'type'        => 'integer',
				'context'     => [ 'view', 'edit' ],
				'readonly'    => true,
			],
			'product_saved'     => [
				'description' => __( 'Amount saved on the cart products alone, in the currency minor unit.', 'discount-master-for-woocommerce' ),
				'type'        => 'integer',
				'context'     => [ 'view', 'edit' ],
				'readonly'    => true,
			],
			'regular_subtotal'  => [
				'description' => __( 'Cart subtotal before product discounts, in the currency minor unit.', 'discount-master-for-woocommerce' ),
				'type'        => 'integer',
				'context'     => [ 'view', 'edit' ],
				'readonly'    => true,
			],
			'regular_total'     => [
				'description' => __( 'Cart total before discounts, in the currency minor unit.', 'discount-master-for-woocommerce' ),
				'type'        => 'integer',
				'context'     => [ 'view', 'edit' ],
				'readonly'    => true,
			],
			'label'             => [
				'description' => __( 'Label shown against the savings amount.', 'discount-master-for-woocommerce' ),
				'type'        => 'string',
				'context'     => [ 'view', 'edit' ],
				'readonly'    => true,
			],
			'spend_more_amount' => [
				'description' => __( 'Amount left to spend to get the nearest discount, in the currency minor unit. 0 when there is none.', 'discount-master-for-woocommerce' ),
				'type'        => 'integer',
				'context'     => [ 'view', 'edit' ],
				'readonly'    => true,
			],
			'spend_more_count'  => [
				'description' => __( 'Number of items left to add to get the nearest discount, when that offer is about items. 0 otherwise.', 'discount-master-for-woocommerce' ),
				'type'        => 'integer',
				'context'     => [ 'view', 'edit' ],
				'readonly'    => true,
			],
			'spend_more_text'   => [
				'description' => __( 'Spend more message, with {amount} where the amount goes or {count} where the number of items goes. Empty when there is none.', 'discount-master-for-woocommerce' ),
				'type'        => 'string',
				'context'     => [ 'view', 'edit' ],
				'readonly'    => true,
			],
			'rule_notes'        => [
				'description' => __( 'Customer-facing descriptions of the cart level rules applied to the cart, as plain text.', 'discount-master-for-woocommerce' ),
				'type'        => 'array',
				'items'       => [ 'type' => 'string' ],
				'context'     => [ 'view', 'edit' ],
				'readonly'    => true,
			],
			'shipping_savings'  => [
				'description' => __( 'Chosen shipping rates a rule made free or cheaper, with the cost before and after in the currency minor unit and the rule name.', 'discount-master-for-woocommerce' ),
				'type'        => 'array',
				'items'       => [
					'type'       => 'object',
					'properties' => [
						'name'          => [ 'type' => 'string' ],
						'regular_price' => [ 'type' => 'integer' ],
						'price'         => [ 'type' => 'integer' ],
						'rule'          => [ 'type' => 'string' ],
					],
				],
				'context'     => [ 'view', 'edit' ],
				'readonly'    => true,
			],
		];
	}

	/**
	 * The name the block registry files this integration under.
	 * @return string
	 */
	public function get_name(): string {
		return DMFWC::$DMFWC_PLUGIN_SLUG;
	}

	/**
	 * Registers the frontend script. Called once per block the integration is registered with.
	 * @return void
	 */
	public function initialize(): void {
		$handle = DMFWC::$DMFWC_PLUGIN_SLUG . '-blocks';

		wp_register_script(
			$handle,
			DMFWC::$DMFWC_PLUGIN_DIR_URL . 'public/js/dmfwc-blocks.js',
			[
				'wc-blocks-checkout',
				'wc-blocks-data-store',
				'wc-price-format',
				'wp-data',
				'wp-element',
				'wp-hooks',
				'wp-i18n',
				'wp-plugins',
			],
			DMFWC_Public::get_instance()->asset_version( 'js/dmfwc-blocks.js' ),
			true
		);

		wp_set_script_translations( $handle, 'discount-master-for-woocommerce', DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'languages' );
	}

	/**
	 * Script handles to load on the storefront.
	 * @return string[]
	 */
	public function get_script_handles(): array {
		return [ DMFWC::$DMFWC_PLUGIN_SLUG . '-blocks' ];
	}

	/**
	 * Script handles to load inside the block editor.
	 *
	 * Empty on purpose: the savings rows describe a live cart, which the editor preview has no
	 * concept of, so there is nothing meaningful to draw there.
	 * @return string[]
	 */
	public function get_editor_script_handles(): array {
		return [];
	}

	/**
	 * Static data handed to the block script.
	 *
	 * Empty on purpose: everything the script needs arrives on the Store API cart response
	 * instead, so that it stays correct as the cart changes.
	 * @return array
	 */
	public function get_script_data(): array {
		return [];
	}
}
