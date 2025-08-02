<?php
// Exit if accessed directly
if( !defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The public-facing functionality of the plugin.
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the public-facing stylesheet and JavaScript.
 * @package    DMFWC
 * @subpackage DMFWC/public
 * @author     PrecisionWP <contact@precisionwp.net>
 */
class DMFWC_Public {
	private static DMFWC_Public $instance;
	public $active_discounts;
	
	/**
	 * Initializes the class by loading the active discounts from the plugin's
	 * configuration settings.
	 * @return void Returns nothing as this is the class constructor.
	 */
	public function __construct() {
		$this->active_discounts = get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_active_discounts', [] );
	}
	
	/**
	 * Retrieves the singleton instance of the DMFWC_Public class.
	 * Ensures only one instance of the class exists during the application's lifecycle.
	 * @return DMFWC_Public The singleton instance of the DMFWC_Public class.
	 */
	public static function get_instance(): DMFWC_Public {
		if( !isset( self::$instance ) ) {
			self::$instance = new self();
		}
		
		return self::$instance;
	}
	
	/**
	 * Enqueues the public-facing CSS styles for the plugin.
	 * Registers and enqueues the main CSS file required for the plugin's frontend functionality.
	 * The stylesheet is loaded with the plugin's version for cache busting.
	 * @return void
	 */
	public function enqueue_styles() {
		wp_enqueue_style(
			DMFWC::$DMFWC_PLUGIN_SLUG . '-public',
			plugin_dir_url( __FILE__ ) . 'css/dmfwc-public.css',
			[],
			DMFWC::$DMFWC_PLUGIN_VERSION
		);
	}
	
	/**
	 * Registers and enqueues the public-facing JavaScript file for the plugin.
	 * @return void
	 */
	public function enqueue_scripts() {
		wp_enqueue_script(
			DMFWC::$DMFWC_PLUGIN_SLUG . '-public',
			plugin_dir_url( __FILE__ ) . 'js/dmfwc-public.js',
			[ 'jquery' ],
			DMFWC::$DMFWC_PLUGIN_VERSION,
			true
		);
	}
	
	/**
	 * Adds a custom class to the list of post classes for WooCommerce products.
	 * @param array      $classes An array of existing post classes.
	 * @param WC_Product $product The WooCommerce product object.
	 * @return array Returns the modified array of post classes, including the added custom class.
	 */
	public function woocommerce_post_class( array $classes, WC_Product $product ): array {
		$classes[] = 'dmfwc';
		
		return $classes;
	}
	
	/**
	 * Processes active discounts for the cart before calculating totals. This includes
	 * applying product-specific and cart-specific discounts based on defined conditions
	 * while ensuring no infinite loops occur and the required session data is set.
	 * @param WC_Cart $cart The WooCommerce cart object that contains cart items and related data.
	 * @return void Returns nothing if the function is executed in the admin area (unless in Ajax mode),
	 *              if active discounts are empty, or if the "woocommerce_before_calculate_totals"
	 *              action has already been executed twice to prevent infinite loops.
	 */
	public function before_calculate_totals( WC_Cart $cart ) {
		if( is_admin() && !defined( 'DOING_AJAX' ) ) {
			return;
		}
		
		// Avoid infinite loops
		if( did_action( 'woocommerce_before_calculate_totals' ) >= 2 ) {
			return;
		}
		
		$active_discounts = $this->active_discounts;
		
		if( empty( $active_discounts ) ) {
			WC()->session->set( 'dmfwc_public', [] );
			
			return;
		}
		
		$dmfwc_public = [
			'products'       => [],
			'cart_discounts' => [
				'subtotal' => 0,
				'total'    => 0,
			],
		];
		
		// Save to session
		WC()->session->set( 'dmfwc_public', $dmfwc_public );
		
		// Apply product-specific discounts
		foreach( $active_discounts as $discount ) {
			if( !$this->check_discount_visibility( $discount ) ) {
				continue;
			}
			
			foreach( $cart->get_cart() as $cart_item ) {
				
				if( !$this->check_product_discount_conditions( $discount, $cart_item ) ) {
					continue;
				}
				
				$this->apply_product_discount( $discount, $cart_item, $cart );
				
				do_action( DMFWC::$DMFWC_PLUGIN_SLUG . '_product_discount_applied', $discount, $cart_item );
			}
		}
		
		// Apply cart-specific discounts
		foreach( $active_discounts as $discount_id => $discount ) {
			if( !$this->check_discount_visibility( $discount ) ) {
				continue;
			}
			
			if( !$this->check_cart_discount_conditions( $discount ) ) {
				continue;
			}
			
			$this->apply_subtotal_discount( $discount, $cart );
			
			$this->apply_total_discount( $discount, $cart );
			
			do_action( DMFWC::$DMFWC_PLUGIN_SLUG . '_cart_discount_applied', $discount_id, $discount, $cart );
		}
	}
	
	/**
	 * Applies a discount to a product in the cart based on the provided discount
	 * criteria (fixed amount or percentage) and updates the cart subtotal, product
	 * prices, and session data accordingly.
	 * @param array   $discount The discount data containing actions and amounts for
	 *                        applying fixed or percentage-based discounts to all
	 *                        products or specific product IDs.
	 * @param array   $cart_item The cart item being processed, including product
	 *                         data such as IDs, prices, and quantities.
	 * @param WC_Cart $cart The WooCommerce cart object used to manage cart-level
	 *                      subtotals and pricing updates.
	 * @return void
	 */
	public function apply_product_discount( array $discount, array $cart_item, WC_Cart $cart ) {
		$dmfwc_public = WC()->session->get( 'dmfwc_public' );
		
		$product_id     = !empty( $cart_item['variation_id'] ) ? $cart_item['variation_id'] : $cart_item['product_id'];
		$original_price = $cart_item['data']->get_regular_price();
		$sale_price     = $cart_item['data']->get_sale_price();
		$quantity       = $cart_item['quantity'];
		
		$dmfwc_public['products'][ $product_id ] = [
			'original_price' => $original_price,
			'sale_price'     => $sale_price,
			'quantity'       => $quantity,
		];
		
		$current_price = !empty( $sale_price ) ? $sale_price : $original_price;
		
		if( isset( $discount['actions']['product-fixed']['all'] ) ) {
			$discount_amount                                             = $discount['actions']['product-fixed']['all']['amount'];
			$new_price                                                   = max( 0, $current_price - $discount_amount );
			$dmfwc_public['products'][ $product_id ]['discounted_price'] = $new_price;
			
			$cart_item['data']->set_price( $new_price );
			
			$cart->set_subtotal( $cart->get_subtotal() - $current_price * $quantity );
		}
		else if( isset( $discount['actions']['product-fixed'][ $product_id ] ) ) {
			$discount_amount                                             = $discount['actions']['product-fixed'][ $product_id ]['amount'];
			$new_price                                                   = max( 0, $current_price - $discount_amount );
			$dmfwc_public['products'][ $product_id ]['discounted_price'] = $new_price;
			
			$cart_item['data']->set_price( $new_price );
			
			$cart->set_subtotal( $cart->get_subtotal() - $current_price * $quantity );
		}
		if( isset( $discount['actions']['product-percentage']['all'] ) ) {
			$discount_percentage                                         = $discount['actions']['product-percentage']['all']['amount'];
			$discount_amount                                             = $current_price * $discount_percentage / 100;
			$new_price                                                   = max( 0, $current_price - $discount_amount );
			$dmfwc_public['products'][ $product_id ]['discounted_price'] = $new_price;
			
			$cart_item['data']->set_price( $new_price );
			
			$cart->set_subtotal( $cart->get_subtotal() - $current_price * $quantity );
		}
		else if( isset( $discount['actions']['product-percentage'][ $product_id ] ) ) {
			$discount_percentage                                         = $discount['actions']['product-percentage'][ $product_id ]['amount'];
			$discount_amount                                             = $current_price * $discount_percentage / 100;
			$new_price                                                   = max( 0, $current_price - $discount_amount );
			$dmfwc_public['products'][ $product_id ]['discounted_price'] = $new_price;
			
			$cart_item['data']->set_price( $new_price );
			
			$cart->set_subtotal( $cart->get_subtotal() - $current_price * $quantity );
		}
		
		WC()->session->set( 'dmfwc_public', $dmfwc_public );
	}
	
	/**
	 * Applies a discount to the cart subtotal based on fixed or percentage-based discount actions
	 * defined in the provided discount data.
	 * @param array   $discount An associative array containing discount actions such as
	 *                        'cart-fixed-subtotal' or 'cart-percentage-subtotal'.
	 * @param WC_Cart $cart The WooCommerce cart object to which the discount is applied.
	 * @return void Adjusts the cart's subtotal and tracks the updated discount amount,
	 *              updating session data accordingly.
	 */
	public function apply_subtotal_discount( array $discount, WC_Cart $cart ) {
		$dmfwc_public = WC()->session->get( 'dmfwc_public' );
		
		$cart_subtotal = $cart->get_subtotal( 'edit' );
		
		if( empty( $cart_subtotal ) ) {
			$cart_subtotal = 0;
			
			foreach( WC()->cart->get_cart() as $cart_item ) {
				$cart_subtotal += $cart_item['data']->get_price() * $cart_item['quantity'];
			}
		}
		
		if( isset( $discount['actions']['cart-fixed-subtotal'] ) ) {
			$discount_amount                            = $discount['actions']['cart-fixed-subtotal'];
			$new_cart_subtotal                          = $cart_subtotal - $discount_amount;
			$dmfwc_public['cart_discounts']['subtotal'] += $discount_amount;
			
			$cart->set_subtotal( $new_cart_subtotal );
		}
		else if( isset( $discount['actions']['cart-percentage-subtotal'] ) ) {
			$discount_percentage                        = $discount['actions']['cart-percentage-subtotal'];
			$discount_amount                            = $cart_subtotal * $discount_percentage / 100;
			$new_cart_subtotal                          = $cart_subtotal - $discount_amount;
			$dmfwc_public['cart_discounts']['subtotal'] += $discount_amount;
			
			$cart->set_subtotal( $new_cart_subtotal );
		}
		
		WC()->session->set( 'dmfwc_public', $dmfwc_public );
	}
	
	/**
	 * Applies a total discount to the cart, either as a fixed discount or
	 * based on a percentage of the cart total, and updates the cart total
	 * and session data accordingly.
	 * @param array  $discount An associative array containing discount actions
	 *                        with keys such as 'cart-fixed-total' for fixed
	 *                        discounts or 'cart-percentage-total' for percentage
	 *                        based discounts.
	 * @param object $cart The cart object to which the discount will be applied,
	 *                     allowing updates to cart total.
	 * @return void Modifies the cart total and session data directly, returning nothing.
	 */
	public function apply_total_discount( array $discount, object $cart ) {
		$dmfwc_public = WC()->session->get( 'dmfwc_public' );
		
		$cart_total = $cart->get_total( 'edit' );
		
		if( empty( $cart_total ) ) {
			$cart_total = 0;
			
			foreach( WC()->cart->get_cart() as $cart_item ) {
				$cart_total += $cart_item['data']->get_price() * $cart_item['quantity'];
			}
		}
		
		if( isset( $discount['actions']['cart-fixed-total'] ) ) {
			$discount_amount                         = $discount['actions']['cart-fixed-total'];
			$new_cart_total                          = $cart_total - $discount_amount;
			$dmfwc_public['cart_discounts']['total'] += $discount_amount;
			
			$cart->set_total( $new_cart_total );
		}
		else if( isset( $discount['actions']['cart-percentage-total'] ) ) {
			$discount_percentage                     = $discount['actions']['cart-percentage-total'];
			$discount_amount                         = $cart->get_total( 'edit' ) * $discount_percentage / 100;
			$new_cart_total                          = $cart_total - $discount_amount;
			$dmfwc_public['cart_discounts']['total'] += $discount_amount;
			
			$cart->set_total( $new_cart_total );
		}
		
		WC()->session->set( 'dmfwc_public', $dmfwc_public );
	}
	
	/**
	 * Checks the visibility of a discount based on specified conditions
	 * for different pages like single product, product archives, cart,
	 * and checkout, as well as any additional conditions applied through
	 * the related filter.
	 * @param array $discount The discount data array, including visibility
	 *                         configurations for various page contexts
	 *                         such as 'single_product', 'product_archives',
	 *                         'cart', and 'checkout'.
	 * @return bool Returns true if all visibility conditions for the
	 *              discount are satisfied; otherwise, returns false.
	 */
	public function check_discount_visibility( array $discount ): bool {
		if( !apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_check_extra_conditions', true, $discount ) ) {
			return false;
		}
		
		if( is_product() ) {
			if( !$discount['visibility']['single_product'] ) {
				return false;
			}
		}
		
		if( is_shop() || is_product_category() || is_product_tag() ) {
			if( !$discount['visibility']['product_archives'] ) {
				return false;
			}
		}
		
		if( is_cart() ) {
			if( !$discount['visibility']['cart'] ) {
				return false;
			}
		}
		
		if( is_checkout() ) {
			if( !$discount['visibility']['checkout'] ) {
				return false;
			}
		}
		
		return true;
	}
	
	/**
	 * Displays the "You Saved" information block on the cart totals section
	 * after the order total, if the related feature is activated and savings
	 * are calculated.
	 * @return void Returns nothing if the function is executed in the admin
	 *              area or if the "You Saved" feature is deactivated or
	 *              savings are empty.
	 */
	public function cart_totals_after_order_total() {
		if( is_admin() ) {
			return;
		}
		
		$dmfwc_you_saved_activated = get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_you_saved_activated', false );
		
		if( !$dmfwc_you_saved_activated ) {
			return;
		}
		
		$dmfwc_you_saved = $this->dmfwc_calculate_you_saved();
		
		if( empty( $dmfwc_you_saved ) ) {
			return;
		}
		
		include_once DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'public/partials/you-saved.php';
	}
	
	/**
	 * Modifies the displayed order total HTML in the cart totals section when
	 * the Cross Total feature is activated, and the necessary conditions are met.
	 * @param string $order_total_html The original order total HTML to be displayed.
	 * @return string The modified order total HTML if the Cross Total feature is
	 *                activated, savings are calculated, and session data is valid;
	 *                otherwise, returns the original HTML.
	 */
	public function cart_totals_order_total_html( string $order_total_html ): string {
		if( is_admin() ) {
			return $order_total_html;
		}
		
		$dmfwc_cross_total_activated = get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_cross_total_activated', false );
		
		if( !$dmfwc_cross_total_activated ) {
			return $order_total_html;
		}
		
		$dmfwc_you_saved = $this->dmfwc_calculate_you_saved();
		
		if( empty( $dmfwc_you_saved ) ) {
			return $order_total_html;
		}
		
		$dmfwc_public = WC()->session->get( 'dmfwc_public' );
		
		
		if( empty( $dmfwc_public ) ) {
			return $order_total_html;
		}
		
		$cart_total = WC()->cart->get_total( 'edit' );
		
		return wc_format_sale_price( $cart_total + $dmfwc_you_saved, $cart_total );
	}
	
	/**
	 * Applies active discount rules to the WooCommerce cart during the fee calculation process.
	 * @param WC_Cart $cart The WooCommerce cart object containing cart items and totals.
	 * @return void
	 */
	public function woocommerce_cart_calculate_fees( WC_Cart $cart ) {
		if( is_admin() && !defined( 'DOING_AJAX' ) ) {
			return;
		}
		
		$active_discounts = $this->active_discounts;

		if( empty( $active_discounts ) ) {
			WC()->session->set( 'dmfwc_public', [] );
			
			return;
		}
		
		$dmfwc_public = WC()->session->get( 'dmfwc_public' );
		
		if( empty( $dmfwc_public ) ) {
			return;
		}
		
		$cart_total = $cart->get_total( 'edit' );
		
		foreach( $active_discounts as $discount ) {
			if( !$this->check_discount_visibility( $discount ) ) {
				continue;
			}
			
			if( !$this->check_cart_discount_conditions( $discount ) ) {
				continue;
			}
			
			if( isset( $discount['actions']['cart-fixed-total'] ) ) {
				$discount_amount                         = $discount['actions']['cart-fixed-total'];
				$new_cart_total                          = $cart_total - $discount_amount;
				$dmfwc_public['cart_discounts']['total'] += $discount_amount;
				
				$cart->set_total( $new_cart_total );
			}
			else if( isset( $discount['actions']['cart-percentage-total'] ) ) {
				$discount_percentage                     = $discount['actions']['cart-percentage-total'];
				$discount_amount                         = $cart_total * $discount_percentage / 100;
				$new_cart_total                          = $cart_total - $discount_amount;
				$dmfwc_public['cart_discounts']['total'] += $discount_amount;
				
				$cart->set_total( $new_cart_total );
			}
		}
		
		WC()->session->set( 'dmfwc_public', $dmfwc_public );
	}
	
	/**
	 * Adds the "You Saved" information block to the review order section
	 * after the order total, if the corresponding feature is enabled and
	 * savings are successfully calculated.
	 * @return void Does not return anything if executed in the admin area,
	 *              the "You Saved" feature is disabled, or savings are not
	 *              available.
	 */
	public function review_order_after_order_total() {
		if( is_admin() ) {
			return;
		}
		
		$dmfwc_you_saved_activated = get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_you_saved_activated', false );
		
		if( !$dmfwc_you_saved_activated ) {
			return;
		}
		
		$dmfwc_you_saved = $this->dmfwc_calculate_you_saved();
		
		if( empty( $dmfwc_you_saved ) ) {
			return;
		}
		
		include_once DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'public/partials/you-saved.php';
	}
	
	/**
	 * Calculates the total amount saved by the customer based on product-specific
	 * discounts and cart-wide discounts.
	 * This includes savings from individual product price reductions as well as
	 * subtotal and total discounts applied to the cart. If no relevant discount
	 * information is available or the data is incomplete, the calculated savings
	 * will default to 0.
	 * @return float The calculated amount of money saved, potentially modified by
	 *               custom filters.
	 */
	public function dmfwc_calculate_you_saved(): float {
		$dmfwc_you_saved = 0;
		$dmfwc_public    = WC()->session->get( 'dmfwc_public' );
		
		if( empty( $dmfwc_public ) ) {
			return $dmfwc_you_saved;
		}
		
		if( !empty( $dmfwc_public['products'] ) ) {
			foreach( $dmfwc_public['products'] as $product ) {
				if( !empty( $product['discounted_price'] ) ) {
					$price           = !empty( $product['sale_price'] ) ? $product['sale_price'] : $product['original_price'];
					$dmfwc_you_saved += ( $price - $product['discounted_price'] ) * $product['quantity'];
				}
			}
		}
		
		if( !empty( $dmfwc_public['cart_discounts']['subtotal'] ) ) {
			$dmfwc_you_saved += $dmfwc_public['cart_discounts']['subtotal'];
		}
		
		if( !empty( $dmfwc_public['cart_discounts']['total'] ) ) {
			$dmfwc_you_saved += $dmfwc_public['cart_discounts']['total'];
		}
		
		return apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_calculate_you_saved', $dmfwc_you_saved );
	}
	
	/**
	 * Adjusts the displayed cart subtotal to include any calculated "You Saved"
	 * amount if the related feature is activated and savings are available.
	 * @param string $cart_subtotal The current cart subtotal displayed.
	 * @param bool   $compound Indicates if the subtotal includes compound taxes.
	 * @param object $cart The cart object containing cart-related data.
	 * @return string Adjusted cart subtotal with the "You Saved" amount included
	 *                or the original cart subtotal if executed in the admin area,
	 *                or if the "Cross Subtotal" feature is deactivated, or if
	 *                no savings are calculated.
	 */
	public function cart_subtotal( string $cart_subtotal, bool $compound, object $cart ): string {
		if( is_admin() ) {
			return $cart_subtotal;
		}
		
		$dmfwc_cross_subtotal_activated = get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_cross_subtotal_activated', false );
		
		if( !$dmfwc_cross_subtotal_activated ) {
			return $cart_subtotal;
		}
		
		$dmfwc_calculate_you_saved = $this->dmfwc_calculate_you_saved();
		
		if( empty( $dmfwc_calculate_you_saved ) ) {
			return $cart_subtotal;
		}
		
		$cart_subtotal = $cart->get_subtotal( 'edit' );
		
		return wc_format_sale_price( $cart_subtotal + $dmfwc_calculate_you_saved, $cart_subtotal );
	}
	
	/**
	 * Updates the order metadata with the "You Saved" amount during the checkout process,
	 * if the related data is stored in the session.
	 * @param int   $order_id The ID of the order being created or updated.
	 * @param array $posted The posted data from the checkout process.
	 * @return void Returns nothing if executed in the admin area or if no related
	 *              session data is available.
	 */
	public function checkout_update_order_meta( int $order_id, array $posted ) {
		if( is_admin() ) {
			return;
		}
		
		$dmfwc_public = WC()->session->get( 'dmfwc_public' );
		
		if( empty( $dmfwc_public ) ) {
			return;
		}
		
		$dmfwc_you_saved = $this->dmfwc_calculate_you_saved();
		
		update_post_meta( $order_id, '_dmfwc_you_saved', $dmfwc_you_saved );
	}
	
	/**
	 * Adjusts the price display for a cart item based on price modifications
	 * stored in the session, if applicable.
	 * @param string $price_html The original price HTML for the cart item.
	 * @param array  $cart_item The cart item data, including product and variation details.
	 * @param string $cart_item_key The unique key for the cart item.
	 * @return string The modified price HTML for the cart item reflecting potential
	 *                sale or discounted prices, or the original if no modifications are applied.
	 */
	public function cart_item_price( string $price_html, array $cart_item, string $cart_item_key ): string {
		if( is_admin() ) {
			return $price_html;
		}
		
		$dmfwc_public = WC()->session->get( 'dmfwc_public' );

		if( empty( $dmfwc_public ) ) {
			return $price_html;
		}
		
		$product_id = !empty( $cart_item['variation_id'] ) ? $cart_item['variation_id'] : $cart_item['product_id'];
		
		if( !empty( $dmfwc_public['products'][ $product_id ] ) ) {
			$current_price    = !empty( $dmfwc_public['products'][ $product_id ]['sale_price'] ) ? $dmfwc_public['products'][ $product_id ]['sale_price'] : $dmfwc_public['products'][ $product_id ]['original_price'];
			$discounted_price = $dmfwc_public['products'][ $product_id ]['discounted_price'] ?? '';
			
			if( '' !== $discounted_price ) {
				if( $dmfwc_public['products'][ $product_id ]['original_price'] != $discounted_price ) {
					$price_html = wc_format_sale_price( $current_price, $discounted_price );
				}
				else {
					$price_html = wc_price( $current_price );
				}
			}
		}
		
		return apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_cart_item_price', $price_html, $cart_item, $cart_item_key, $dmfwc_public );
	}
	
	/**
	 * Modifies the cart item subtotal by applying a discount if the corresponding
	 * product has discounted pricing data available from the session.
	 * @param string $product_subtotal The original product subtotal before any modifications.
	 * @param array  $cart_item The cart item data.
	 * @param string $cart_item_key The key for the cart item in the cart.
	 * @return string The modified product subtotal with any applicable discount applied,
	 *                or the original subtotal if no discount is available or applicable.
	 */
	public function cart_item_subtotal( string $product_subtotal, array $cart_item, string $cart_item_key ): string {
		if( is_admin() ) {
			return $product_subtotal;
		}
		
		$dmfwc_public = WC()->session->get( 'dmfwc_public' );
		
		if( empty( $dmfwc_public ) ) {
			return $product_subtotal;
		}
		
		$product_id = !empty( $cart_item['variation_id'] ) ? $cart_item['variation_id'] : $cart_item['product_id'];
		
		if( !empty( $dmfwc_public['products'][ $product_id ] ) ) {
			$current_price    = !empty( $dmfwc_public['products'][ $product_id ]['sale_price'] ) ? $dmfwc_public['products'][ $product_id ]['sale_price'] : $dmfwc_public['products'][ $product_id ]['original_price'];
			$discounted_price = $dmfwc_public['products'][ $product_id ]['discounted_price'] ?? '';
			
			if( '' !== $discounted_price ) {
				$product_subtotal = wc_format_sale_price( $current_price * $cart_item['quantity'], $discounted_price * $cart_item['quantity'] );
			}
		}
		
		return apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_cart_item_subtotal', $product_subtotal, $cart_item, $cart_item_key );
	}
	
	/**
	 * Modifies the price HTML of a product based on any active discounts and their
	 * respective conditions and actions.
	 * @param string     $price_html The original HTML representation of the product price.
	 * @param WC_Product $product The product object whose price information is being processed.
	 * @return string The updated HTML representation of the product price, potentially adjusted
	 *                for discounts, or the original price HTML if no conditions are met.
	 */
	public function get_price_html( string $price_html, WC_Product $product ): string {
		if( is_admin() ) {
			return $price_html;
		}
		
		$active_discounts = $this->active_discounts;
		
		if( empty( $active_discounts ) ) {
			return $price_html;
		}
		
		$product_id     = $product->get_id();
		$original_price = $product->get_regular_price();
		
		if( '' === $original_price ) {
			$original_price = preg_match( '/&nbsp;([0-9\.]+)/', $price_html, $matches ) ? $matches[1] : 0;
			
			if( '' === $original_price ) {
				return $price_html;
			}
		}
		
		$final_product_price = 0;
		
		foreach( $active_discounts as $active_discount ) {
			$actions = $active_discount['actions'];
			
			foreach( $actions as $action_type => $action ) {
				if( !$this->check_discount_visibility( $active_discount ) ) {
					continue;
				}
				
				if( !$this->check_product_discount_conditions( $active_discount, $product ) ) {
					continue;
				}
				
				if( is_array( $action ) && 'all' === array_keys( $action )[0] ) {
					if( 'product-fixed' === $action_type ) {
						$final_product_price += $action['all']['amount'];
					}
					
					if( 'product-percentage' === $action_type ) {
						$final_product_price += $original_price * $action['all']['amount'] / 100;
					}
				}
				else if( isset( $action[ $product_id ] ) && 'product-fixed' === $action_type ) {
					$final_product_price += $action[ $product_id ]['amount'];
				}
				else if( isset( $action[ $product_id ] ) && 'product-percentage' === $action_type ) {
					$final_product_price += $product->get_price() * $action[ $product_id ]['amount'] / 100;
				}
			}
		}
		
		if( empty( $final_product_price ) ) {
			$final_product_price = 0;
		}
		
		$discounted_price = $original_price - $final_product_price;
		
		if( $discounted_price < 0 ) {
			$price_html = wc_price( 0 );
		}
		else {
			if( $original_price != $discounted_price ) {
				$price_html = wc_format_sale_price( $original_price, $discounted_price );
			}
			else {
				$price_html = wc_price( $original_price );
			}
		}
		
		return apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_get_price_html', $price_html, $product );
	}
	
	/**
	 * Modifies the CSS class of a cart item to include the "dmfwc" class.
	 * @param string       $cart_item_class Existing CSS classes for the cart item.
	 * @param object|array $cart_item Details of the cart item.
	 * @param string       $cart_item_key Unique key identifying the cart item in the cart.
	 * @return string Returns the updated CSS class string with "dmfwc" appended.
	 */
	public function item_class( string $cart_item_class, $cart_item, string $cart_item_key ): string {
		$cart_item_class .= ' dmfwc';
		
		return $cart_item_class;
	}
	
	/**
	 * Checks if a product or cart item meets the provided discount conditions.
	 * This method evaluates the conditions defined for an active discount, such
	 * as product inclusion/exclusion, category/tag checks, date ranges, and cart
	 * totals. It determines whether the item qualifies for the discount based on
	 * the specified rules.
	 * @param array $active_discount An associative array of the active discount
	 *                                information, including conditions like
	 *                                'products', 'categories', 'start_date',
	 *                                etc.
	 * @param mixed $cart_item_or_product Either a single product object or an
	 *                                     array representing a cart item.
	 * @return bool Returns true if the item meets all the discount conditions;
	 *              otherwise, returns false.
	 */
	public function check_product_discount_conditions( array $active_discount, $cart_item_or_product ): bool {
		$passed = true;
		
		if( is_array( $cart_item_or_product ) ) {
			$product_id = !empty( $cart_item_or_product['variation_id'] ) ? $cart_item_or_product['variation_id'] : $cart_item_or_product['product_id'];
		}
		else {
			if( $cart_item_or_product->is_type( 'variation' ) ) {
				$product_id = $cart_item_or_product->get_variation_id();
			}
			else {
				$product_id = $cart_item_or_product->get_id();
			}
		}
		
		if( empty( $active_discount['conditions'] ) ) {
			return true;
		}
		
		foreach( $active_discount['conditions'] as $condition_name => $condition_values ) {
			switch( $condition_name ) {
				case 'start_date':
				{
					$start_date = $condition_values;
					
					if( time() < strtotime( $start_date ) ) {
						$passed = false;
					}
					
					break;
				}
				case 'end_date':
				{
					$end_date = $condition_values;
					
					if( time() > strtotime( $end_date ) ) {
						$passed = false;
					}
					
					break;
				}
				case 'products':
				{
					$product_ids        = array_keys( $condition_values );
					$exclude_or_include = array_pop( $condition_values );
					
					$cart_product_ids = [];
					
					foreach( WC()->cart->get_cart() as $cart_item ) {
						$cart_product_ids[] = $cart_item['product_id'];
						$cart_product_ids[] = $cart_item['variation_id'];
					}
					
					if( 'include' === $exclude_or_include && empty( array_intersect( $product_ids, $cart_product_ids ) ) ) {
						$passed = false;
					}
					else if( 'exclude' === $exclude_or_include && !empty( array_intersect( $product_ids, $cart_product_ids ) ) ) {
						$passed = false;
					}
					
					break;
				}
				case 'product-category':
				{
					foreach( $condition_values as $cat_id => $exclude_or_include ) {
						$has_term = has_term( $cat_id, 'product_cat', $product_id );
						
						if( $has_term && 'exclude' === $exclude_or_include ) {
							$passed = false;
						}
						else if( !$has_term && 'include' === $exclude_or_include ) {
							$passed = false;
						}
						else if( !$has_term && 'include' === $exclude_or_include ) {
							$passed = false;
						}
					}
					
					break;
				}
				case 'product-tag':
				{
					foreach( $condition_values as $tag_id => $exclude_or_include ) {
						$has_term = has_term( $tag_id, 'product_tag', $product_id );
						
						if( $has_term && 'exclude' === $exclude_or_include ) {
							$passed = false;
						}
						else if( !$has_term && 'include' === $exclude_or_include ) {
							$passed = false;
						}
					}
					
					break;
				}
				case 'cart-subtotal':
				{
					$value         = $condition_values['value'] ?? '';
					$operator      = $condition_values['operator'] ?? '';
					$cart_subtotal = WC()->cart->get_subtotal();
					
					if( empty( $cart_subtotal ) ) {
						$cart_subtotal = 0;
						
						foreach( WC()->cart->get_cart() as $cart_item ) {
							$cart_subtotal += $cart_item['data']->get_price() * $cart_item['quantity'];
						}
					}
					
					if( 'equal' === $operator && $cart_subtotal != $value ) {
						$passed = false;
					}
					else if( 'not_equals' === $operator && $cart_subtotal == $value ) {
						$passed = false;
					}
					else if( 'greater_than' === $operator && $cart_subtotal <= $value ) {
						$passed = false;
					}
					else if( 'greater_than_or_equal_to' === $operator && $cart_subtotal < $value ) {
						$passed = false;
					}
					else if( 'less_than' === $operator && $cart_subtotal >= $value ) {
						$passed = false;
					}
					else if( 'less_than_or_equal_to' === $operator && $cart_subtotal > $value ) {
						$passed = false;
					}
					
					break;
				}
				case 'cart-total':
				{
					$value      = $condition_values['value'] ?? '';
					$operator   = $condition_values['operator'] ?? '';
					$cart_total = WC()->cart->get_total( 'edit' );
					
					if( empty( $cart_total ) ) {
						$cart_total = 0;
						
						foreach( WC()->cart->get_cart() as $cart_item ) {
							$cart_total += $cart_item['data']->get_price() * $cart_item['quantity'];
						}
					}
					
					if( 'equal' === $operator && $cart_total != $value ) {
						$passed = false;
					}
					
					if( 'not_equals' === $operator && $cart_total == $value ) {
						$passed = false;
					}
					
					if( 'greater_than' === $operator && $cart_total <= $value ) {
						$passed = false;
					}
					
					if( 'greater_than_or_equal_to' === $operator && $cart_total < $value ) {
						$passed = false;
					}
					
					if( 'less_than' === $operator && $cart_total >= $value ) {
						$passed = false;
					}
					
					if( 'less_than_or_equal_to' === $operator && $cart_total > $value ) {
						$passed = false;
					}
					
					break;
				}
			}
		}
		
		return apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_check_product_discount_conditions', $passed, $cart_item_or_product, $active_discount );
	}
	
	/**
	 * Checks the conditions for applying a cart discount based on predefined rules.
	 * The conditions include start or end dates, cart subtotal, and cart total.
	 * The function evaluates the conditions against the current cart details and returns
	 * whether they are satisfied.
	 * @param array $active_discount The discount data, which contains conditions under which
	 *                                the discount should apply. Conditions may include 'start_date',
	 *                                'end_date', 'cart-subtotal', and 'cart-total' with various operators.
	 * @return bool True if all the specified conditions for the discount are satisfied,
	 *              false otherwise.
	 */
	public function check_cart_discount_conditions( array $active_discount ): bool {
		$passed = true;
		
		if( empty( $active_discount['conditions'] ) ) {
			return true;
		}
		
		foreach( $active_discount['conditions'] as $condition_name => $condition_values ) {
			switch( $condition_name ) {
				case 'start_date':
				{
					$start_date = $condition_values;
					
					if( time() < strtotime( $start_date ) ) {
						return false;
					}
					
					break;
				}
				case 'end_date':
				{
					$end_date = $condition_values;
					
					if( time() > strtotime( $end_date ) ) {
						return false;
					}
					
					break;
				}
				case 'cart-subtotal':
				{
					$value         = $condition_values['value'] ?? '';
					$operator      = $condition_values['operator'] ?? '';
					$cart_subtotal = WC()->cart->get_subtotal();
					
					if( empty( $cart_subtotal ) ) {
						$cart_subtotal = 0;
						
						foreach( WC()->cart->get_cart() as $cart_item ) {
							$cart_subtotal += $cart_item['data']->get_price() * $cart_item['quantity'];
						}
					}
					
					if( 'equal' === $operator && $cart_subtotal != $value ) {
						$passed = false;
					}
					else if( 'not_equals' === $operator && $cart_subtotal == $value ) {
						$passed = false;
					}
					else if( 'greater_than' === $operator && $cart_subtotal <= $value ) {
						$passed = false;
					}
					else if( 'greater_than_or_equal_to' === $operator && $cart_subtotal < $value ) {
						$passed = false;
					}
					else if( 'less_than' === $operator && $cart_subtotal >= $value ) {
						$passed = false;
					}
					else if( 'less_than_or_equal_to' === $operator && $cart_subtotal > $value ) {
						$passed = false;
					}
					
					break;
				}
				case 'cart-total':
				{
					$value      = $condition_values['value'] ?? '';
					$operator   = $condition_values['operator'] ?? '';
					$cart_total = WC()->cart->get_total( 'edit' );
					
					if( empty( $cart_total ) ) {
						$cart_total = 0;
						
						foreach( WC()->cart->get_cart() as $cart_item ) {
							$cart_total += ( $cart_item['line_total'] + $cart_item['line_tax'] ) * $cart_item['quantity'];
						}
					}
					
					$shipping_total = WC()->cart->get_shipping_total();
					
					if( $shipping_total > 0 ) {
						$cart_total -= $shipping_total;
					}
					
					if( 'equal' === $operator && $cart_total != $value ) {
						$passed = false;
					}
					
					if( 'not_equals' === $operator && $cart_total == $value ) {
						$passed = false;
					}
					
					if( 'greater_than' === $operator && $cart_total <= $value ) {
						$passed = false;
					}
					
					if( 'greater_than_or_equal_to' === $operator && $cart_total < $value ) {
						$passed = false;
					}
					
					if( 'less_than' === $operator && $cart_total >= $value ) {
						$passed = false;
					}
					
					if( 'less_than_or_equal_to' === $operator && $cart_total > $value ) {
						$passed = false;
					}
					
					break;
				}
			}
		}
		
		return apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_check_cart_discount_conditions', $passed, $active_discount );
	}
	
	/**
	 * Modifies the available variations data by applying active discounts to the price.
	 * @param array $args An associative array containing variation data, including price
	 *                    and variation ID, passed for price modification based on discounts.
	 * @return array Returns the modified variation array. If executed in the admin area or
	 *               if there are no active discounts, the original array is returned.
	 */
	public function available_variation( array $args ): array {
		if( is_admin() ) {
			return $args;
		}
		
		$active_discounts = $this->active_discounts;
		
		if( empty( $active_discounts ) ) {
			return $args;
		}
		
		foreach( $active_discounts as $active_discount ) {
			if( !empty( $active_discount['actions'] ) ) {
				foreach( $active_discount['actions'] as $action => $products ) {
					switch( $action ) {
						case 'product-fixed':
						{
							if( !empty( $products ) ) {
								foreach( $products as $product_id => $product ) {
									if( 'all' === $product_id ) {
										$new_price = $args['display_price'] - $product['amount'];
										
										if( $new_price < 0 ) {
											$new_price = 0;
										}
										
										$args['price_html'] = wc_format_sale_price( $args['display_price'], $new_price );
									}
									else {
										if( $args['variation_id'] == $product_id ) {
											$new_price = $product['product_price'] - $product['amount'];
											
											if( $new_price < 0 ) {
												$new_price = 0;
											}
											
											$args['price_html'] = wc_format_sale_price( $args['display_price'], $new_price );
										}
									}
								}
							}
							
							break;
						}
						case 'product-percentage':
						{
							if( !empty( $products ) ) {
								foreach( $products as $product_id => $product ) {
									if( 'all' === $product_id ) {
										$new_price = $args['display_price'] - ( $args['display_price'] * $product['amount'] / 100 );
										
										if( $new_price < 0 ) {
											$new_price = 0;
										}
										
										$args['price_html'] = wc_format_sale_price( $args['display_price'], $new_price );
									}
									else {
										if( $args['variation_id'] == $product_id ) {
											$new_price = $product['product_price'] - ( $product['product_price'] * $product['amount'] / 100 );
											
											if( $new_price < 0 ) {
												$new_price = 0;
											}
											
											$args['price_html'] = wc_format_sale_price( $args['display_price'], $new_price );
										}
									}
								}
							}
							
							break;
						}
					}
				}
			}
		}
		
		return apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_available_variation', $args, $active_discounts );
	}
}