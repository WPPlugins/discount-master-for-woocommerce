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
	public array $active_discounts;
	private array $display_settings = [];
	private ?float $you_saved_cache = null;
	
	/**
	 * Initializes the class by loading the active discounts via the transient-aware helper.
	 * @return void Returns nothing as this is the class constructor.
	 */
	public function __construct() {
		$this->active_discounts = DMFWC_Helper::get_active_discounts();
	}
	
	/**
	 * Returns the display-related plugin settings, loading them once per request.
	 * @return array{you_saved_activated: string, cross_total_activated: string, cross_subtotal_activated: string}
	 */
	private function get_display_settings(): array {
		if( !empty( $this->display_settings ) ) {
			return $this->display_settings;
		}
		
		$this->display_settings = [
			'you_saved_activated'      => get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_you_saved_activated', false ),
			'cross_total_activated'    => get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_cross_total_activated', false ),
			'cross_subtotal_activated' => get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_cross_subtotal_activated', false ),
		];
		
		return $this->display_settings;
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
	 *
	 * @param array      $classes An array of existing post classes.
	 * @param WC_Product $product The WooCommerce product object.
	 *
	 * @return array Returns the modified array of post classes, including the added custom class.
	 */
	public function woocommerce_post_class( array $classes, WC_Product $product ): array {
		if( !empty( $this->active_discounts ) ) {
			$classes[] = 'dmfwc';
		}
		
		return $classes;
	}
	
	/**
	 * Processes active discounts for the cart before calculating totals. This includes
	 * applying product-specific and cart-specific discounts based on defined conditions
	 * while ensuring no infinite loops occur and the required session data is set.
	 *
	 * @param WC_Cart $cart The WooCommerce cart object that contains cart items and related data.
	 *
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
			'products'               => [],
			'cart_discounts'         => [
				'subtotal' => 0,
				'total'    => 0,
			],
			'applied'                => false,
			'cart_applied_discounts' => [],
		];
		
		// Reset memoized savings so stale data from a previous cycle is not reused.
		$this->you_saved_cache = null;
		
		// Early session write so hooks that run mid-execution see a valid empty structure.
		WC()->session->set( 'dmfwc_public', $dmfwc_public );
		
		// Pre-build cart product IDs once so condition checks don't rebuild it per discount.
		$cart_product_ids = [];
		
		foreach( $cart->get_cart() as $ci ) {
			$cart_product_ids[] = $ci['product_id'];
			$cart_product_ids[] = $ci['variation_id'];
		}
		
		// Pre-warm the WordPress term cache for all cart products in one batch query.
		// This prevents has_term() from issuing a separate DB query per term per product per discount.
		$unique_product_ids = array_filter( array_unique( $cart_product_ids ) );
		
		if( !empty( $unique_product_ids ) ) {
			update_object_term_cache( $unique_product_ids, 'product' );
		}
		
		// Pre-compute cart subtotal/total once so condition checkers don't loop the cart per discount.
		$cart_subtotal = WC()->cart->get_subtotal();
		
		if( empty( $cart_subtotal ) ) {
			$cart_subtotal = 0;
			
			foreach( $cart->get_cart() as $ci ) {
				$cart_subtotal += $ci['data']->get_price() * $ci['quantity'];
			}
		}
		
		$cart_total = $cart->get_total( 'edit' );
		
		if( empty( $cart_total ) ) {
			$cart_total = 0.0;
			
			foreach( $cart->get_cart() as $ci ) {
				$cart_total += (float) $ci['data']->get_price() * (int) $ci['quantity'];
			}
		}
		
		$free_shipping_methods = false;
		
		// Unified discount loop — handles product discounts, cart discounts, free shipping,
		// and stop-processing in a single pass so priority order is respected.
		foreach( $active_discounts as $discount_id => $discount ) {
			if( !$this->check_discount_visibility( $discount ) ) {
				continue;
			}
			
			$discount_applied = false;
			
			// Product-level discounts.
			foreach( $cart->get_cart() as $cart_item_key => $cart_item ) {
				if( !$this->check_product_discount_conditions( $discount, $cart_item, $cart_product_ids, $cart_subtotal, $cart_total ) ) {
					continue;
				}
				
				$this->apply_product_discount( $discount, $cart_item, $cart_item_key, (int) $discount_id, $cart, $dmfwc_public );
				$discount_applied        = true;
				$dmfwc_public['applied'] = true;
				
				do_action( DMFWC::$DMFWC_PLUGIN_SLUG . '_product_discount_applied', $discount, $cart_item );
			}
			
			// Cart-level discounts.
			if( $this->check_cart_discount_conditions( $discount, $cart_subtotal, $cart_total ) ) {
				$this->apply_subtotal_discount( $discount, $cart, $dmfwc_public );
				$this->apply_total_discount( $discount, $cart, $dmfwc_public );
				$discount_applied        = true;
				$dmfwc_public['applied'] = true;
				
				$cart_level_label = DMFWC_Helper::get_discount_action_label( $discount, 'cart' );
				
				if( '' !== $cart_level_label ) {
					$dmfwc_public['cart_applied_discounts'][ (int) $discount_id ] = $cart_level_label;
				}
				
				do_action( DMFWC::$DMFWC_PLUGIN_SLUG . '_cart_discount_applied', $discount_id, $discount, $cart );
			}
			
			// Free shipping action.
			if( $discount_applied && isset( $discount['actions']['free-shipping'] ) ) {
				$methods = $discount['actions']['free-shipping'];
				
				// Backward-compat: old stored value is `true`; treat as "all methods".
				if( true === $methods || ( is_array( $methods ) && empty( $methods ) ) ) {
					$free_shipping_methods = true;
				} elseif( is_array( $methods ) && !empty( $methods ) ) {
					if( false === $free_shipping_methods ) {
						$free_shipping_methods = $methods;
					} elseif( is_array( $free_shipping_methods ) ) {
						// Union of methods from multiple free-shipping rules.
						$free_shipping_methods = array_values( array_unique( array_merge( $free_shipping_methods, $methods ) ) );
					}
					// If already true (all methods), leave as true.
				}
			}
			
			// Stop processing after this rule.
			if( $discount_applied && !empty( $discount['stop_processing'] ) ) {
				break;
			}
		}
		
		// Store free-shipping methods so woocommerce_package_rates can zero the applicable rates.
		WC()->session->set( 'dmfwc_free_shipping', $free_shipping_methods );
		
		// Single session write after all discounts are processed.
		WC()->session->set( 'dmfwc_public', $dmfwc_public );
	}
	
	/**
	 * Applies a discount to a product in the cart based on the provided discount
	 * criteria (fixed amount or percentage) and updates the cart subtotal, product
	 * prices, and session data accordingly.
	 *
	 * When a discount branch fires, tags the underlying `$cart->cart_contents[ $cart_item_key ]`
	 * row with a `dmfwc_applied_discounts[ $discount_id ] => <label>` entry so that the
	 * `woocommerce_get_item_data` and `woocommerce_checkout_create_order_line_item` hooks
	 * can later render / persist the discount label for product-level actions.
	 *
	 * @param array   $discount The discount data containing actions and amounts for
	 *                                applying fixed or percentage-based discounts to all
	 *                                products or specific product IDs.
	 * @param array   $cart_item The cart item being processed, including product
	 *                                data such as IDs, prices, and quantities.
	 * @param string  $cart_item_key Cart item key used to locate the cart-contents row
	 *                                so the applied-discount tag can be persisted on it.
	 * @param int     $discount_id Discount post ID, used as the map key when tagging.
	 * @param WC_Cart $cart The WooCommerce cart object used to manage cart-level
	 *                                subtotals and pricing updates.
	 * @param array   $dmfwc_public Session payload accumulator (passed by reference).
	 *
	 * @return void
	 */
	public function apply_product_discount( array $discount, array $cart_item, string $cart_item_key, int $discount_id, WC_Cart $cart, array &$dmfwc_public ) {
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
		} elseif( isset( $discount['actions']['product-fixed'][ $product_id ] ) ) {
			$discount_amount                                             = $discount['actions']['product-fixed'][ $product_id ]['amount'];
			$new_price                                                   = max( 0, $current_price - $discount_amount );
			$dmfwc_public['products'][ $product_id ]['discounted_price'] = $new_price;
			
			$cart_item['data']->set_price( $new_price );
		} elseif( isset( $discount['actions']['product-percentage']['all'] ) ) {
			$discount_percentage                                         = $discount['actions']['product-percentage']['all']['amount'];
			$discount_amount                                             = $current_price * $discount_percentage / 100;
			$new_price                                                   = max( 0, $current_price - $discount_amount );
			$dmfwc_public['products'][ $product_id ]['discounted_price'] = $new_price;
			
			$cart_item['data']->set_price( $new_price );
		} elseif( isset( $discount['actions']['product-percentage'][ $product_id ] ) ) {
			$discount_percentage                                         = $discount['actions']['product-percentage'][ $product_id ]['amount'];
			$discount_amount                                             = $current_price * $discount_percentage / 100;
			$new_price                                                   = max( 0, $current_price - $discount_amount );
			$dmfwc_public['products'][ $product_id ]['discounted_price'] = $new_price;
			
			$cart_item['data']->set_price( $new_price );
		} elseif( isset( $discount['actions']['bogo-percentage']['all'] ) ) {
			$best = null;
			foreach( $discount['actions']['bogo-percentage']['all'] as $bogo_data ) {
				$bogo_qty = max( 1, (int) $bogo_data['bogo_quantity'] );
				if( (int) floor( $quantity / $bogo_qty ) >= 1 ) {
					if( null === $best || $bogo_qty > (int) $best['bogo_quantity'] ) {
						$best                  = $bogo_data;
						$best['bogo_quantity'] = $bogo_qty;
					}
				}
			}
			if( null !== $best ) {
				$bogo_quantity       = (int) $best['bogo_quantity'];
				$free_count          = (int) floor( $quantity / $bogo_quantity );
				$discount_percentage = $best['amount'];
				$full_count          = $quantity - $free_count;
				$effective_price     = ( ( $full_count * $current_price ) + ( $free_count * $current_price * ( 1 - $discount_percentage / 100 ) ) ) / $quantity;
				$new_price           = max( 0, $effective_price );
				
				$dmfwc_public['products'][ $product_id ]['discounted_price'] = $new_price;
				$cart_item['data']->set_price( $new_price );
			}
		} elseif( isset( $discount['actions']['bogo-percentage'][ $product_id ] ) ) {
			$best = null;
			foreach( $discount['actions']['bogo-percentage'][ $product_id ] as $bogo_data ) {
				$bogo_qty = max( 1, (int) $bogo_data['bogo_quantity'] );
				if( (int) floor( $quantity / $bogo_qty ) >= 1 ) {
					if( null === $best || $bogo_qty > (int) $best['bogo_quantity'] ) {
						$best                  = $bogo_data;
						$best['bogo_quantity'] = $bogo_qty;
					}
				}
			}
			if( null !== $best ) {
				$bogo_quantity       = (int) $best['bogo_quantity'];
				$free_count          = (int) floor( $quantity / $bogo_quantity );
				$discount_percentage = $best['amount'];
				$full_count          = $quantity - $free_count;
				$effective_price     = ( ( $full_count * $current_price ) + ( $free_count * $current_price * ( 1 - $discount_percentage / 100 ) ) ) / $quantity;
				$new_price           = max( 0, $effective_price );
				
				$dmfwc_public['products'][ $product_id ]['discounted_price'] = $new_price;
				$cart_item['data']->set_price( $new_price );
			}
		} elseif( isset( $discount['actions']['bogo-free']['all'] ) ) {
			$best = null;
			foreach( $discount['actions']['bogo-free']['all'] as $bogo_data ) {
				$bogo_qty = max( 1, (int) $bogo_data['bogo_quantity'] );
				if( (int) floor( $quantity / $bogo_qty ) >= 1 ) {
					if( null === $best || $bogo_qty > (int) $best['bogo_quantity'] ) {
						$best                  = $bogo_data;
						$best['bogo_quantity'] = $bogo_qty;
					}
				}
			}
			if( null !== $best ) {
				$bogo_quantity   = (int) $best['bogo_quantity'];
				$free_count      = (int) floor( $quantity / $bogo_quantity );
				$full_count      = $quantity - $free_count;
				$effective_price = ( $full_count * $current_price ) / $quantity;
				$new_price       = max( 0, $effective_price );
				
				$dmfwc_public['products'][ $product_id ]['discounted_price'] = $new_price;
				$cart_item['data']->set_price( $new_price );
			}
		} elseif( isset( $discount['actions']['bogo-free'][ $product_id ] ) ) {
			$best = null;
			foreach( $discount['actions']['bogo-free'][ $product_id ] as $bogo_data ) {
				$bogo_qty = max( 1, (int) $bogo_data['bogo_quantity'] );
				if( (int) floor( $quantity / $bogo_qty ) >= 1 ) {
					if( null === $best || $bogo_qty > (int) $best['bogo_quantity'] ) {
						$best                  = $bogo_data;
						$best['bogo_quantity'] = $bogo_qty;
					}
				}
			}
			if( null !== $best ) {
				$bogo_quantity   = (int) $best['bogo_quantity'];
				$free_count      = (int) floor( $quantity / $bogo_quantity );
				$full_count      = $quantity - $free_count;
				$effective_price = ( $full_count * $current_price ) / $quantity;
				$new_price       = max( 0, $effective_price );
				
				$dmfwc_public['products'][ $product_id ]['discounted_price'] = $new_price;
				$cart_item['data']->set_price( $new_price );
			}
		} elseif( isset( $discount['actions']['product-tiered']['all'] ) || isset( $discount['actions']['product-tiered'][ $product_id ] ) ) {
			// Product-tiered discount: find applicable tier based on quantity.
			$tier_data = $discount['actions']['product-tiered']['all'] ?? $discount['actions']['product-tiered'][ $product_id ] ?? null;
			
			if( null !== $tier_data && !empty( $tier_data['tiers'] ) ) {
				$applicable_tier = null;
				
				// Find the highest tier where min_qty <= current quantity.
				// Tiers are sorted ascending by min_qty, so we iterate until we exceed the quantity.
				foreach( $tier_data['tiers'] as $tier ) {
					if( $quantity >= $tier['min_qty'] ) {
						$applicable_tier = $tier;
					} else {
						break; // Tiers are sorted, so we can stop
					}
				}
				
				if( null !== $applicable_tier ) {
					if( 'percentage' === $applicable_tier['type'] ) {
						$discount_amount = $current_price * $applicable_tier['amount'] / 100;
						$new_price       = max( 0, $current_price - $discount_amount );
					} elseif( 'fixed' === $applicable_tier['type'] ) {
						$new_price = max( 0, $current_price - $applicable_tier['amount'] );
					} else {
						$new_price = $current_price;
					}
					
					$dmfwc_public['products'][ $product_id ]['discounted_price'] = $new_price;
					$cart_item['data']->set_price( $new_price );
				}
			}
		}
		
		// Tag the cart-contents row when a discount branch fired so later hooks
		// (get_item_data, checkout_create_order_line_item) can render / persist the label.
		if( isset( $dmfwc_public['products'][ $product_id ]['discounted_price'] ) ) {
			$label = DMFWC_Helper::get_discount_action_label( $discount, 'product' );
			
			if( '' !== $label && isset( $cart->cart_contents[ $cart_item_key ] ) ) {
				if( !isset( $cart->cart_contents[ $cart_item_key ]['dmfwc_applied_discounts'] ) || !is_array( $cart->cart_contents[ $cart_item_key ]['dmfwc_applied_discounts'] ) ) {
					$cart->cart_contents[ $cart_item_key ]['dmfwc_applied_discounts'] = [];
				}
				
				$cart->cart_contents[ $cart_item_key ]['dmfwc_applied_discounts'][ $discount_id ] = $label;
			}
		}
	}
	
	/**
	 * Applies a discount to the cart subtotal based on fixed or percentage-based discount actions
	 * defined in the provided discount data.
	 *
	 * @param array   $discount An associative array containing discount actions such as
	 *                        'cart-fixed-subtotal' or 'cart-percentage-subtotal'.
	 * @param WC_Cart $cart The WooCommerce cart object to which the discount is applied.
	 *
	 * @return void Adjusts the cart's subtotal and tracks the updated discount amount,
	 *              updating session data accordingly.
	 */
	public function apply_subtotal_discount( array $discount, WC_Cart $cart, array &$dmfwc_public ) {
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
		} elseif( isset( $discount['actions']['cart-percentage-subtotal'] ) ) {
			$discount_percentage                        = $discount['actions']['cart-percentage-subtotal'];
			$discount_amount                            = $cart_subtotal * $discount_percentage / 100;
			$new_cart_subtotal                          = $cart_subtotal - $discount_amount;
			$dmfwc_public['cart_discounts']['subtotal'] += $discount_amount;
			
			$cart->set_subtotal( $new_cart_subtotal );
		}
	}
	
	/**
	 * Applies a total discount to the cart, either as a fixed discount or
	 * based on a percentage of the cart total, and updates the cart total
	 * and session data accordingly.
	 *
	 * @param array  $discount An associative array containing discount actions
	 *                        with keys such as 'cart-fixed-total' for fixed
	 *                        discounts or 'cart-percentage-total' for percentage
	 *                        based discounts.
	 * @param object $cart The cart object to which the discount will be applied,
	 *                     allowing updates to cart total.
	 *
	 * @return void Modifies the cart total and session data directly, returning nothing.
	 */
	public function apply_total_discount( array $discount, object $cart, array &$dmfwc_public ) {
		$cart_total = $cart->get_total( 'edit' );
		
		if( empty( $cart_total ) ) {
			$cart_total = 0.0;
			foreach( $cart->get_cart() as $cart_item ) {
				$cart_total += (float) $cart_item['data']->get_price() * (int) $cart_item['quantity'];
			}
		}
		
		if( isset( $discount['actions']['cart-fixed-total'] ) ) {
			$discount_amount                         = $discount['actions']['cart-fixed-total'];
			$new_cart_total                          = $cart_total - $discount_amount;
			$dmfwc_public['cart_discounts']['total'] += $discount_amount;
			
			$cart->set_total( $new_cart_total );
		} elseif( isset( $discount['actions']['cart-percentage-total'] ) ) {
			$discount_percentage                     = $discount['actions']['cart-percentage-total'];
			$discount_amount                         = $cart->get_total( 'edit' ) * $discount_percentage / 100;
			$new_cart_total                          = $cart_total - $discount_amount;
			$dmfwc_public['cart_discounts']['total'] += $discount_amount;
			
			$cart->set_total( $new_cart_total );
		}
	}
	
	/**
	 * Checks the visibility of a discount based on specified conditions
	 * for different pages like single product, product archives, cart,
	 * and checkout, as well as any additional conditions applied through
	 * the related filter.
	 *
	 * @param array $discount The discount data array, including visibility
	 *                         configurations for various page contexts
	 *                         such as 'single_product', 'product_archives',
	 *                         'cart', and 'checkout'.
	 *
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
		
		$display_settings = $this->get_display_settings();
		
		if( !$display_settings['you_saved_activated'] ) {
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
	 *
	 * @param string $order_total_html The original order total HTML to be displayed.
	 *
	 * @return string The modified order total HTML if the Cross Total feature is
	 *                activated, savings are calculated, and session data is valid;
	 *                otherwise, returns the original HTML.
	 */
	public function cart_totals_order_total_html( string $order_total_html ): string {
		if( is_admin() ) {
			return $order_total_html;
		}
		
		$display_settings = $this->get_display_settings();
		
		if( !$display_settings['cross_total_activated'] ) {
			return $order_total_html;
		}
		
		if( empty( $this->active_discounts ) ) {
			return $order_total_html;
		}
		
		$dmfwc_public = WC()->session->get( 'dmfwc_public' );
		
		if( empty( $dmfwc_public['applied'] ) ) {
			return $order_total_html;
		}
		
		$dmfwc_you_saved = $this->dmfwc_calculate_you_saved();
		
		if( $dmfwc_you_saved <= 0.0 ) {
			return $order_total_html;
		}
		
		$cart_total = WC()->cart->get_total( 'edit' );
		
		return wc_format_sale_price( $cart_total + $dmfwc_you_saved, $cart_total );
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
		
		$display_settings = $this->get_display_settings();
		
		if( !$display_settings['you_saved_activated'] ) {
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
		if( null !== $this->you_saved_cache ) {
			return $this->you_saved_cache;
		}
		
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
		
		$this->you_saved_cache = (float) apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_calculate_you_saved', $dmfwc_you_saved );
		
		return $this->you_saved_cache;
	}
	
	/**
	 * Adjusts the displayed cart subtotal to include any calculated "You Saved"
	 * amount if the related feature is activated and savings are available.
	 *
	 * @param string $cart_subtotal The current cart subtotal displayed.
	 * @param bool   $compound Indicates if the subtotal includes compound taxes.
	 * @param object $cart The cart object containing cart-related data.
	 *
	 * @return string Adjusted cart subtotal with the "You Saved" amount included
	 *                or the original cart subtotal if executed in the admin area,
	 *                or if the "Cross Subtotal" feature is deactivated, or if
	 *                no savings are calculated.
	 */
	public function cart_subtotal( string $cart_subtotal, bool $compound, object $cart ): string {
		if( is_admin() ) {
			return $cart_subtotal;
		}
		
		$display_settings = $this->get_display_settings();
		
		if( !$display_settings['cross_subtotal_activated'] ) {
			return $cart_subtotal;
		}
		
		if( empty( $this->active_discounts ) ) {
			return $cart_subtotal;
		}
		
		$dmfwc_public = WC()->session->get( 'dmfwc_public' );
		
		if( empty( $dmfwc_public['applied'] ) ) {
			return $cart_subtotal;
		}
		
		$dmfwc_calculate_you_saved = $this->dmfwc_calculate_you_saved();
		
		if( $dmfwc_calculate_you_saved <= 0.0 ) {
			return $cart_subtotal;
		}
		
		$cart_subtotal = $cart->get_subtotal( 'edit' );
		
		return wc_format_sale_price( $cart_subtotal + $dmfwc_calculate_you_saved, $cart_subtotal );
	}
	
	/**
	 * Updates the order metadata with the "You Saved" amount during the checkout process,
	 * if the related data is stored in the session.
	 *
	 * @param int   $order_id The ID of the order being created or updated.
	 * @param array $posted The posted data from the checkout process.
	 *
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
		
		// Persist the admin-only audit record of which cart-level discounts applied.
		// Customer-facing rendering is handled separately via woocommerce_get_order_item_totals.
		if( !empty( $dmfwc_public['cart_applied_discounts'] ) && is_array( $dmfwc_public['cart_applied_discounts'] ) ) {
			update_post_meta( $order_id, '_dmfwc_cart_applied_discounts', $dmfwc_public['cart_applied_discounts'] );
		}
	}
	
	/**
	 * Renders the per-cart-item discount label beneath the product title in the cart / checkout.
	 * Only appends the "Discount: ..." row when the discount's per-rule
	 * `visibility.action_as_cart_item_meta` toggle is ON.
	 *
	 * @param array $item_data Existing cart-item meta rows WooCommerce will render.
	 * @param array $cart_item The cart-item array; carries `dmfwc_applied_discounts` when
	 *                         apply_product_discount() tagged it during the current recalculation.
	 *
	 * @return array The item data array, possibly with extra "Discount" rows appended.
	 */
	public function get_item_data( array $item_data, array $cart_item ): array {
		if( empty( $cart_item['dmfwc_applied_discounts'] ) || !is_array( $cart_item['dmfwc_applied_discounts'] ) ) {
			return $item_data;
		}
		
		$active_discounts = $this->active_discounts;
		
		foreach( $cart_item['dmfwc_applied_discounts'] as $discount_id => $label ) {
			$discount_id = (int) $discount_id;
			
			if( !isset( $active_discounts[ $discount_id ] ) ) {
				continue;
			}
			
			if( empty( $active_discounts[ $discount_id ]['visibility']['action_as_cart_item_meta'] ) ) {
				continue;
			}
			
			$item_data[] = [
				'key'     => __( 'Discount', 'discount-master-for-woocommerce' ),
				'value'   => wp_strip_all_tags( (string) $label ),
				'display' => '',
			];
		}
		
		return $item_data;
	}
	
	/**
	 * Persists applied-discount labels on the newly-created order line item.
	 * Always writes admin-only audit meta so the admin can see which discount fired for every order.
	 * Additionally writes a customer-visible "Discount" meta entry when the per-discount
	 * `visibility.action_as_cart_item_meta` toggle is ON.
	 *
	 * @param WC_Order_Item_Product $item The order line item being created.
	 * @param string                $cart_item_key The cart-item key the order item originated from.
	 * @param array                 $values The cart-item array at the moment of order creation.
	 * @param WC_Order              $order The order being created (unused but required by hook).
	 *
	 * @return void
	 */
	public function checkout_create_order_line_item( $item, $cart_item_key, $values, $order ): void {
		if( empty( $values['dmfwc_applied_discounts'] ) || !is_array( $values['dmfwc_applied_discounts'] ) ) {
			return;
		}
		
		$active_discounts = DMFWC_Helper::get_active_discounts();
		
		foreach( $values['dmfwc_applied_discounts'] as $discount_id => $label ) {
			$discount_id = (int) $discount_id;
			$label       = wp_strip_all_tags( (string) $label );
			
			if( '' === $label ) {
				continue;
			}
			
			$is_customer_visible = !empty( $active_discounts[ $discount_id ]['visibility']['action_as_cart_item_meta'] );
			
			if( $is_customer_visible ) {
				// Non-underscore key: WooCommerce renders it to customer AND admin automatically.
				$item->add_meta_data( __( 'Discount', 'discount-master-for-woocommerce' ), $label );
			} else {
				// Underscore key: hidden from customer; admin audit panel renders it separately.
				$item->add_meta_data( '_dmfwc_applied_discount_' . $discount_id, $label );
			}
		}
	}
	
	/**
	 * Injects a "Discount: ..." row into the order totals table shown on the Thank You page,
	 * in the My Account order detail view, and in order emails — one row per cart-level
	 * discount whose per-rule `visibility.action_as_order_meta` toggle is ON.
	 *
	 * @param array    $total_rows Existing totals rows keyed by slug (cart_subtotal, order_total, etc.).
	 * @param WC_Order $order The order being rendered.
	 *
	 * @return array The totals rows, possibly with extra "dmfwc_discount_*" entries inserted
	 *                before the order_total row.
	 */
	public function get_order_item_totals( array $total_rows, $order ): array {
		if( !is_a( $order, 'WC_Order' ) ) {
			return $total_rows;
		}
		
		$applied = $order->get_meta( '_dmfwc_cart_applied_discounts' );
		
		if( empty( $applied ) || !is_array( $applied ) ) {
			return $total_rows;
		}
		
		$active_discounts = DMFWC_Helper::get_active_discounts();
		$extra_rows       = [];
		
		foreach( $applied as $discount_id => $label ) {
			$discount_id = (int) $discount_id;
			
			if( !isset( $active_discounts[ $discount_id ] ) ) {
				continue;
			}
			
			if( empty( $active_discounts[ $discount_id ]['visibility']['action_as_order_meta'] ) ) {
				continue;
			}
			
			$extra_rows[ 'dmfwc_discount_' . $discount_id ] = [
				'label' => __( 'Discount:', 'discount-master-for-woocommerce' ),
				'value' => esc_html( (string) $label ),
			];
		}
		
		if( empty( $extra_rows ) ) {
			return $total_rows;
		}
		
		// Insert extras just before order_total if present, otherwise append at the end.
		if( isset( $total_rows['order_total'] ) ) {
			$new_rows = [];
			
			foreach( $total_rows as $key => $row ) {
				if( 'order_total' === $key ) {
					foreach( $extra_rows as $extra_key => $extra_row ) {
						$new_rows[ $extra_key ] = $extra_row;
					}
				}
				
				$new_rows[ $key ] = $row;
			}
			
			return $new_rows;
		}
		
		return array_merge( $total_rows, $extra_rows );
	}
	
	/**
	 * Adjusts the price display for a cart item based on price modifications
	 * stored in the session, if applicable.
	 *
	 * @param string $price_html The original price HTML for the cart item.
	 * @param array  $cart_item The cart item data, including product and variation details.
	 * @param string $cart_item_key The unique key for the cart item.
	 *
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
				if( $dmfwc_public['products'][ $product_id ]['original_price'] !== $discounted_price ) {
					$price_html = wc_format_sale_price( $current_price, $discounted_price );
				} else {
					$price_html = wc_price( $current_price );
				}
			}
		}
		
		return apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_cart_item_price', $price_html, $cart_item, $cart_item_key, $dmfwc_public );
	}
	
	/**
	 * Modifies the cart item subtotal by applying a discount if the corresponding
	 * product has discounted pricing data available from the session.
	 *
	 * @param string $product_subtotal The original product subtotal before any modifications.
	 * @param array  $cart_item The cart item data.
	 * @param string $cart_item_key The key for the cart item in the cart.
	 *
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
	 *
	 * @param string     $price_html The original HTML representation of the product price.
	 * @param WC_Product $product The product object whose price information is being processed.
	 *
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
			
			if( empty( $original_price ) ) {
				return $price_html;
			}
		}
		
		$final_product_price = 0;
		
		foreach( $active_discounts as $active_discount ) {
			// Visibility belongs to the discount, not individual actions — check once per discount.
			if( !$this->check_discount_visibility( $active_discount ) ) {
				continue;
			}
			
			$actions = $active_discount['actions'];
			
			foreach( $actions as $action_type => $action ) {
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
				} elseif( isset( $action[ $product_id ] ) && 'product-fixed' === $action_type ) {
					$final_product_price += $action[ $product_id ]['amount'];
				} elseif( isset( $action[ $product_id ] ) && 'product-percentage' === $action_type ) {
					$final_product_price += $product->get_price() * $action[ $product_id ]['amount'] / 100;
				}
			}
		}
		
		if( empty( $final_product_price ) ) {
			return $price_html;
		}
		
		$discounted_price = (float) $original_price - $final_product_price;
		
		if( $discounted_price < 0 ) {
			$price_html = wc_price( 0 );
		} else {
			if( (float) $original_price !== $discounted_price ) {
				$price_html = wc_format_sale_price( $original_price, $discounted_price );
			} else {
				$price_html = wc_price( $original_price );
			}
		}
		
		return apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_get_price_html', $price_html, $product );
	}
	
	/**
	 * Modifies the CSS class of a cart item to include the "dmfwc" class.
	 *
	 * @param string       $cart_item_class Existing CSS classes for the cart item.
	 * @param object|array $cart_item Details of the cart item.
	 * @param string       $cart_item_key Unique key identifying the cart item in the cart.
	 *
	 * @return string Returns the updated CSS class string with "dmfwc" appended.
	 */
	public function item_class( string $cart_item_class, $cart_item, string $cart_item_key ): string {
		if( !empty( $this->active_discounts ) ) {
			$cart_item_class .= ' dmfwc';
		}
		
		return $cart_item_class;
	}
	
	/**
	 * Checks if a product or cart item meets the provided discount conditions.
	 * This method evaluates the conditions defined for an active discount, such
	 * as product inclusion/exclusion, category/tag checks, date ranges, and cart
	 * totals. It determines whether the item qualifies for the discount based on
	 * the specified rules.
	 *
	 * @param array $active_discount An associative array of the active discount
	 *                                information, including conditions like
	 *                                'products', 'categories', 'start_date',
	 *                                etc.
	 * @param mixed $cart_item_or_product Either a single product object or an
	 *                                     array representing a cart item.
	 *
	 * @return bool Returns true if the item meets all the discount conditions;
	 *              otherwise, returns false.
	 */
	public function check_product_discount_conditions( array $active_discount, $cart_item_or_product, array $prebuilt_cart_product_ids = [], float $prebuilt_cart_subtotal = 0.0, float $prebuilt_cart_total = 0.0 ): bool {
		if( is_array( $cart_item_or_product ) ) {
			$product_id = !empty( $cart_item_or_product['variation_id'] ) ? $cart_item_or_product['variation_id'] : $cart_item_or_product['product_id'];
		} else {
			if( $cart_item_or_product->is_type( 'variation' ) ) {
				$product_id = $cart_item_or_product->get_variation_id();
			} else {
				$product_id = $cart_item_or_product->get_id();
			}
		}
		
		if( empty( $active_discount['conditions'] ) ) {
			return true;
		}
		
		$conditions_logic = $active_discount['conditions_logic'] ?? 'and';
		$filter_results   = [];
		
		foreach( $active_discount['conditions'] as $condition_name => $condition_values ) {
			// Scheduling conditions always use AND (hard gate regardless of logic setting).
			if( 'start_date' === $condition_name ) {
				if( current_time( 'timestamp' ) < strtotime( $condition_values ) ) {
					return false;
				}
				
				continue;
			}
			
			if( 'end_date' === $condition_name ) {
				if( current_time( 'timestamp' ) > strtotime( $condition_values ) ) {
					return false;
				}
				
				continue;
			}
			
			$result = true;
			
			switch( $condition_name ) {
				case 'products':
				{
					$product_ids        = array_keys( $condition_values );
					$exclude_or_include = array_pop( $condition_values );
					
					if( !empty( $prebuilt_cart_product_ids ) ) {
						$cart_product_ids = $prebuilt_cart_product_ids;
					} else {
						$cart_product_ids = [];
						
						foreach( WC()->cart->get_cart() as $ci ) {
							$cart_product_ids[] = $ci['product_id'];
							$cart_product_ids[] = $ci['variation_id'];
						}
					}
					
					if( 'include' === $exclude_or_include && empty( array_intersect( $product_ids, $cart_product_ids ) ) ) {
						$result = false;
					} elseif( 'exclude' === $exclude_or_include && !empty( array_intersect( $product_ids, $cart_product_ids ) ) ) {
						$result = false;
					}
					
					break;
				}
				case 'product-category':
				{
					foreach( $condition_values as $cat_id => $exclude_or_include ) {
						$has_term = has_term( $cat_id, 'product_cat', $product_id );
						
						if( $has_term && 'exclude' === $exclude_or_include ) {
							$result = false;
						} elseif( !$has_term && 'include' === $exclude_or_include ) {
							$result = false;
						}
					}
					
					break;
				}
				case 'product-tag':
				{
					foreach( $condition_values as $tag_id => $exclude_or_include ) {
						$has_term = has_term( $tag_id, 'product_tag', $product_id );
						
						if( $has_term && 'exclude' === $exclude_or_include ) {
							$result = false;
						} elseif( !$has_term && 'include' === $exclude_or_include ) {
							$result = false;
						}
					}
					
					break;
				}
				case 'cart-subtotal':
				{
					$value    = $condition_values['value'] ?? '';
					$operator = $condition_values['operator'] ?? '';
					
					if( $prebuilt_cart_subtotal > 0 ) {
						$cart_subtotal = $prebuilt_cart_subtotal;
					} else {
						$cart_subtotal = WC()->cart->get_subtotal();
						
						if( empty( $cart_subtotal ) ) {
							$cart_subtotal = 0;
							
							foreach( WC()->cart->get_cart() as $ci ) {
								$cart_subtotal += $ci['data']->get_price() * $ci['quantity'];
							}
						}
					}
					
					$result = $this->compare_numeric( $cart_subtotal, $operator, (float) $value );
					
					break;
				}
				case 'cart-total':
				{
					$value    = $condition_values['value'] ?? '';
					$operator = $condition_values['operator'] ?? '';
					
					if( $prebuilt_cart_total > 0 ) {
						$cart_total = $prebuilt_cart_total;
					} else {
						$cart_total = WC()->cart->get_total( 'edit' );
						
						if( empty( $cart_total ) ) {
							$cart_total = 0.0;
							
							foreach( WC()->cart->get_cart() as $ci ) {
								$cart_total += (float) $ci['data']->get_price() * (int) $ci['quantity'];
							}
						}
					}
					
					$result = $this->compare_numeric( $cart_total, $operator, (float) $value );
					
					break;
				}
				case 'user-logged-in':
				{
					$include_exclude = $condition_values;
					$logged_in       = is_user_logged_in();
					
					if( 'include' === $include_exclude && !$logged_in ) {
						$result = false;
					} elseif( 'exclude' === $include_exclude && $logged_in ) {
						$result = false;
					}
					
					break;
				}
				case 'cart-quantity':
				{
					$value         = $condition_values['value'] ?? '';
					$operator      = $condition_values['operator'] ?? '';
					$cart_quantity = WC()->cart->get_cart_contents_count();
					
					$result = $this->compare_numeric( $cart_quantity, $operator, (float) $value );
					
					break;
				}
				case 'cart-distinct-items':
				{
					$value          = $condition_values['value'] ?? '';
					$operator       = $condition_values['operator'] ?? '';
					$distinct_count = count( array_unique( wp_list_pluck( WC()->cart->get_cart(), 'product_id' ) ) );
					
					$result = $this->compare_numeric( $distinct_count, $operator, (float) $value );
					
					break;
				}
				default:
				{
					break;
				}
			}
			
			$filter_results[] = $result;
		}
		
		if( empty( $filter_results ) ) {
			$passed = true;
		} elseif( 'or' === $conditions_logic ) {
			$passed = in_array( true, $filter_results, true );
		} else {
			$passed = !in_array( false, $filter_results, true );
		}
		
		return apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_check_product_discount_conditions', $passed, $cart_item_or_product, $active_discount );
	}
	
	/**
	 * Checks the conditions for applying a cart discount based on predefined rules.
	 * The conditions include start or end dates, cart subtotal, and cart total.
	 * The function evaluates the conditions against the current cart details and returns
	 * whether they are satisfied.
	 *
	 * @param array $active_discount The discount data, which contains conditions under which
	 *                                the discount should apply. Conditions may include 'start_date',
	 *                                'end_date', 'cart-subtotal', and 'cart-total' with various operators.
	 *
	 * @return bool True if all the specified conditions for the discount are satisfied,
	 *              false otherwise.
	 */
	public function check_cart_discount_conditions( array $active_discount, float $prebuilt_cart_subtotal = 0.0, float $prebuilt_cart_total = 0.0 ): bool {
		if( empty( $active_discount['conditions'] ) ) {
			return true;
		}
		
		$conditions_logic = $active_discount['conditions_logic'] ?? 'and';
		$filter_results   = [];
		
		foreach( $active_discount['conditions'] as $condition_name => $condition_values ) {
			// Scheduling conditions always use AND.
			if( 'start_date' === $condition_name ) {
				if( current_time( 'timestamp' ) < strtotime( $condition_values ) ) {
					return false;
				}
				
				continue;
			}
			
			if( 'end_date' === $condition_name ) {
				if( current_time( 'timestamp' ) > strtotime( $condition_values ) ) {
					return false;
				}
				
				continue;
			}
			
			$result = true;
			
			switch( $condition_name ) {
				case 'products':
				{
					$product_ids        = array_keys( $condition_values );
					$exclude_or_include = array_pop( $condition_values );
					
					$cart_product_ids = [];
					
					foreach( WC()->cart->get_cart() as $ci ) {
						$cart_product_ids[] = $ci['product_id'];
						$cart_product_ids[] = $ci['variation_id'];
					}
					
					if( 'include' === $exclude_or_include && empty( array_intersect( $product_ids, $cart_product_ids ) ) ) {
						$result = false;
					} elseif( 'exclude' === $exclude_or_include && !empty( array_intersect( $product_ids, $cart_product_ids ) ) ) {
						$result = false;
					}
					
					break;
				}
				case 'product-category':
				{
					foreach( $condition_values as $cat_id => $exclude_or_include ) {
						if( 'exclude' === $exclude_or_include ) {
							foreach( WC()->cart->get_cart() as $ci ) {
								if( has_term( (int) $cat_id, 'product_cat', (int) $ci['product_id'] ) ) {
									$result = false;
									
									break;
								}
							}
						} elseif( 'include' === $exclude_or_include ) {
							$found = false;
							
							foreach( WC()->cart->get_cart() as $ci ) {
								if( has_term( (int) $cat_id, 'product_cat', (int) $ci['product_id'] ) ) {
									$found = true;
									
									break;
								}
							}
							
							if( !$found ) {
								$result = false;
							}
						}
					}
					
					break;
				}
				case 'product-tag':
				{
					foreach( $condition_values as $tag_id => $exclude_or_include ) {
						if( 'exclude' === $exclude_or_include ) {
							foreach( WC()->cart->get_cart() as $ci ) {
								if( has_term( (int) $tag_id, 'product_tag', (int) $ci['product_id'] ) ) {
									$result = false;
									
									break;
								}
							}
						} elseif( 'include' === $exclude_or_include ) {
							$found = false;
							
							foreach( WC()->cart->get_cart() as $ci ) {
								if( has_term( (int) $tag_id, 'product_tag', (int) $ci['product_id'] ) ) {
									$found = true;
									
									break;
								}
							}
							
							if( !$found ) {
								$result = false;
							}
						}
					}
					
					break;
				}
				case 'cart-subtotal':
				{
					$value    = $condition_values['value'] ?? '';
					$operator = $condition_values['operator'] ?? '';
					
					if( $prebuilt_cart_subtotal > 0 ) {
						$cart_subtotal = $prebuilt_cart_subtotal;
					} else {
						$cart_subtotal = WC()->cart->get_subtotal();
						
						if( empty( $cart_subtotal ) ) {
							$cart_subtotal = 0;
							
							foreach( WC()->cart->get_cart() as $ci ) {
								$cart_subtotal += $ci['data']->get_price() * $ci['quantity'];
							}
						}
					}
					
					$result = $this->compare_numeric( $cart_subtotal, $operator, (float) $value );
					
					break;
				}
				case 'cart-total':
				{
					$value    = $condition_values['value'] ?? '';
					$operator = $condition_values['operator'] ?? '';
					
					if( $prebuilt_cart_total > 0 ) {
						$cart_total = $prebuilt_cart_total;
					} else {
						$cart_total = WC()->cart->get_total( 'edit' );
						
						if( empty( $cart_total ) ) {
							$cart_total = 0.0;
							
							foreach( WC()->cart->get_cart() as $ci ) {
								$cart_total += (float) $ci['line_total'] + (float) $ci['line_tax'];
							}
						}
						
						$shipping_total = WC()->cart->get_shipping_total();
						
						if( $shipping_total > 0 ) {
							$cart_total -= $shipping_total;
						}
					}
					
					$result = $this->compare_numeric( $cart_total, $operator, (float) $value );
					
					break;
				}
				case 'user-logged-in':
				{
					$include_exclude = $condition_values;
					$logged_in       = is_user_logged_in();
					
					if( 'include' === $include_exclude && !$logged_in ) {
						$result = false;
					} elseif( 'exclude' === $include_exclude && $logged_in ) {
						$result = false;
					}
					
					break;
				}
				case 'cart-quantity':
				{
					$value         = $condition_values['value'] ?? '';
					$operator      = $condition_values['operator'] ?? '';
					$cart_quantity = WC()->cart->get_cart_contents_count();
					
					$result = $this->compare_numeric( $cart_quantity, $operator, (float) $value );
					
					break;
				}
				case 'cart-distinct-items':
				{
					$value          = $condition_values['value'] ?? '';
					$operator       = $condition_values['operator'] ?? '';
					$distinct_count = count( array_unique( wp_list_pluck( WC()->cart->get_cart(), 'product_id' ) ) );
					
					$result = $this->compare_numeric( $distinct_count, $operator, (float) $value );
					
					break;
				}
				default:
				{
					break;
				}
			}
			
			$filter_results[] = $result;
		}
		
		if( empty( $filter_results ) ) {
			$passed = true;
		} elseif( 'or' === $conditions_logic ) {
			$passed = in_array( true, $filter_results, true );
		} else {
			$passed = !in_array( false, $filter_results, true );
		}
		
		return apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_check_cart_discount_conditions', $passed, $active_discount );
	}
	
	/**
	 * Evaluates a numeric comparison using an operator string.
	 *
	 * @param float  $actual The actual value (e.g. cart subtotal).
	 * @param string $operator One of equal, not_equals, greater_than, greater_than_or_equal_to, less_than, less_than_or_equal_to.
	 * @param float  $expected The threshold value.
	 *
	 * @return bool Result of the comparison.
	 */
	private function compare_numeric( float $actual, string $operator, float $expected ): bool {
		switch( $operator ) {
			case 'equals':
				return $actual === $expected;
			case 'not_equals':
				return $actual !== $expected;
			case 'greater_than':
				return $actual > $expected;
			case 'greater_than_or_equal_to':
				return $actual >= $expected;
			case 'less_than':
				return $actual < $expected;
			case 'less_than_or_equal_to':
				return $actual <= $expected;
			default:
				return false;
		}
	}
	
	/**
	 * Zeroes shipping package rates when a free-shipping discount is active.
	 * When specific methods are selected, only those rates are zeroed.
	 * When no specific methods are configured (or the old boolean `true` is stored), all rates are zeroed.
	 * Hooked to woocommerce_package_rates.
	 *
	 * @param array $rates Array of WC_Shipping_Rate objects keyed by rate ID.
	 * @param array $package The shipping package.
	 *
	 * @return array Modified rates array.
	 */
	public function apply_free_shipping( array $rates, array $package ): array {
		if( !WC()->session ) {
			return $rates;
		}
		
		$free_shipping = WC()->session->get( 'dmfwc_free_shipping' );
		
		if( false === $free_shipping || null === $free_shipping ) {
			return $rates;
		}
		
		foreach( $rates as $rate_id => $rate ) {
			if( true === $free_shipping || $this->is_rate_in_free_shipping_methods( $rate_id, (array) $free_shipping ) ) {
				$rates[ $rate_id ]->cost  = 0;
				$rates[ $rate_id ]->taxes = [];
			}
		}
		
		return $rates;
	}
	
	/**
	 * Checks whether a WooCommerce rate ID matches any stored free-shipping method ID.
	 * Stored format: "zone_id:method_id:instance_id" (e.g. "3:flat_rate:11").
	 * WooCommerce rate ID format: "method_id:instance_id" (e.g. "flat_rate:11").
	 *
	 * @param string $rate_id WooCommerce shipping rate ID.
	 * @param array  $methods Array of stored method strings.
	 *
	 * @return bool True if the rate matches a stored method.
	 */
	private function is_rate_in_free_shipping_methods( string $rate_id, array $methods ): bool {
		if( empty( $methods ) ) {
			return true; // Empty = apply to all.
		}
		
		foreach( $methods as $method ) {
			$parts   = explode( ':', $method );
			$wc_rate = 3 === count( $parts ) ? $parts[1] . ':' . $parts[2] : $method;
			
			if( $wc_rate === $rate_id ) {
				return true;
			}
		}
		
		return false;
	}
	
	/**
	 * Outputs a "You saved" line in WooCommerce order confirmation emails.
	 * Reads the _dmfwc_you_saved order meta saved at checkout.
	 * Hooked to woocommerce_email_order_meta.
	 *
	 * @param WC_Order $order The order object.
	 * @param bool     $sent_to_admin Whether the email is for the admin.
	 * @param bool     $plain_text Whether the email is plain text.
	 * @param WC_Email $email The email object.
	 *
	 * @return void
	 */
	public function email_order_meta( WC_Order $order, bool $sent_to_admin, bool $plain_text, WC_Email $email ): void {
		$you_saved = (float) $order->get_meta( '_dmfwc_you_saved', true );
		
		if( $you_saved <= 0 ) {
			return;
		}
		
		$label = get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_you_saved_custom_text', '' );
		
		if( empty( $label ) ) {
			$label = __( 'You saved', 'discount-master-for-woocommerce' );
		}
		
		if( $plain_text ) {
			echo esc_html( $label ) . ': ' . esc_html( wp_strip_all_tags( wc_price( $you_saved ) ) ) . "\n";
		} else {
			echo '<p><strong>' . esc_html( $label ) . ':</strong> ' . wp_kses_post( wc_price( $you_saved ) ) . '</p>';
		}
	}
	
	/**
	 * Modifies the available variations data by applying active discounts to the price.
	 *
	 * @param array $args An associative array containing variation data, including price
	 *                    and variation ID, passed for price modification based on discounts.
	 *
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
			if( !$this->check_discount_visibility( $active_discount ) ) {
				continue;
			}
			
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
									} else {
										if( (int) $args['variation_id'] === (int) $product_id ) {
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
									} else {
										if( (int) $args['variation_id'] === (int) $product_id ) {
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
	
	/**
	 * Renders a bulk discount pricing table on single product pages.
	 * Builds tier rows from active product-tiered, bogo-percentage, and bogo-free actions
	 * that target the current product and have the bulk_table visibility flag enabled.
	 * Prioritizes product-tiered actions, then falls back to BOGO actions.
	 * Hooked to woocommerce_single_product_summary at priority 25.
	 *
	 * @return void
	 */
	public function render_bulk_table(): void {
		if( !is_product() ) {
			return;
		}
		
		$product = wc_get_product( get_the_ID() );
		
		if( !$product || $product->is_type( 'variable' ) ) {
			return;
		}
		
		$product_id       = $product->get_id();
		$product_price    = (float) $product->get_price();
		$tiers            = [];
		$has_tiered_tiers = false;
		
		foreach( $this->active_discounts as $discount ) {
			if( empty( $discount['visibility']['bulk_table'] ) ) {
				continue;
			}
			
			// Priority 1: product-tiered action
			if( !empty( $discount['actions']['product-tiered'] ) ) {
				$tier_data = null;
				
				if( isset( $discount['actions']['product-tiered']['all'] ) ) {
					$tier_data = $discount['actions']['product-tiered']['all'];
				} elseif( isset( $discount['actions']['product-tiered'][ $product_id ] ) ) {
					$tier_data = $discount['actions']['product-tiered'][ $product_id ];
				}
				
				if( null !== $tier_data && !empty( $tier_data['tiers'] ) ) {
					foreach( $tier_data['tiers'] as $tier ) {
						$tier_price = $product_price;
						
						if( 'percentage' === $tier['type'] ) {
							$discount_amount = $product_price * $tier['amount'] / 100;
							$tier_price      = max( 0, $product_price - $discount_amount );
							/* translators: %s: discount percentage amount */
							$discount_label = sprintf( __( '%s%% off', 'discount-master-for-woocommerce' ), number_format_i18n( $tier['amount'] ) );
						} elseif( 'fixed' === $tier['type'] ) {
							$tier_price     = max( 0, $product_price - $tier['amount'] );
							$discount_label = wc_price( $tier['amount'] ) . ' ' . __( 'off', 'discount-master-for-woocommerce' );
						} else {
							continue;
						}
						
						$tiers[] = [
							'min_qty'    => $tier['min_qty'],
							'label'      => $discount_label,
							'price_html' => wc_format_sale_price( $product_price, $tier_price ),
						];
						
						$has_tiered_tiers = true;
					}
					
					// Skip BOGO processing if product-tiered was found
					continue;
				}
			}
			
			// Fallback: BOGO actions
			foreach( [ 'bogo-percentage', 'bogo-free' ] as $action_type ) {
				if( empty( $discount['actions'][ $action_type ] ) ) {
					continue;
				}
				
				$actions_list      = null;
				$use_product_price = false;
				
				if( isset( $discount['actions'][ $action_type ]['all'] ) ) {
					$actions_list = $discount['actions'][ $action_type ]['all'];
				} elseif( isset( $discount['actions'][ $action_type ][ $product_id ] ) ) {
					$actions_list      = $discount['actions'][ $action_type ][ $product_id ];
					$use_product_price = true;
				}
				
				if( null === $actions_list ) {
					continue;
				}
				
				foreach( $actions_list as $action_data ) {
					if( $use_product_price ) {
						$action_item_price = (float) ( $action_data['product_price'] ?? 0 );
						$base_price        = $action_item_price > 0 ? $action_item_price : $product_price;
					} else {
						$base_price = $product_price;
					}
					
					$bogo_qty = max( 1, (int) $action_data['bogo_quantity'] );
					$amount   = (float) $action_data['amount'];
					
					if( 'bogo-free' === $action_type ) {
						$bundle_original   = $bogo_qty * $base_price;
						$bundle_discounted = max( 0.0, ( $bogo_qty - 1 ) * $base_price );
						/* translators: %d: minimum buy quantity to trigger the free item */
						$discount_label = sprintf( __( 'Buy %d, get 1 free', 'discount-master-for-woocommerce' ), $bogo_qty );
					} else {
						$bundle_original   = ( $bogo_qty + 1 ) * $base_price;
						$bundle_discounted = $bogo_qty * $base_price + $base_price * ( 1.0 - $amount / 100.0 );
						
						$discount_label = sprintf(
						/* translators: 1: buy quantity, 2: discount percentage amount */
							__( 'Buy %1$d get 1 at %2$s%% off', 'discount-master-for-woocommerce' ),
							$bogo_qty,
							number_format_i18n( $amount )
						);
					}
					
					$tiers[] = [
						'min_qty'    => $bogo_qty,
						'label'      => $discount_label,
						'price_html' => wc_format_sale_price( $bundle_original, $bundle_discounted ),
						'bogo'       => true,
					];
				}
			}
		}
		
		if( empty( $tiers ) ) {
			return;
		}
		
		usort( $tiers, static function( array $a, array $b ): int {
			return $a['min_qty'] <=> $b['min_qty'];
		} );
		
		if( $has_tiered_tiers ) {
			array_unshift( $tiers, [
				'min_qty'    => 1,
				'label'      => __( 'Regular price', 'discount-master-for-woocommerce' ),
				'price_html' => wc_price( $product_price ),
			] );
		}
		
		include DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'public/partials/bulk-table.php';
	}
}