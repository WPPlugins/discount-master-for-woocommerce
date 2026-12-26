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
	private ?array $active_discounts = null;
	private array $display_settings = [];
	private ?float $you_saved_cache = null;
	private array $blocked_coupons = [];

	/**
	 * True between the email order table hooks, so the order totals "You saved" row is skipped there.
	 *
	 * @var bool
	 */
	private bool $in_email_table = false;

	/**
	 * Product IDs whose bulk table was already handled on this page: true when printed, false when the product has none, so one product never gets two and is not built twice.
	 *
	 * @var array
	 */
	private array $bulk_tables_printed = [];
	
	/**
	 * Whether this request loads the public CSS and JS, decided once.
	 *
	 * @var bool|null
	 */
	private ?bool $load_assets = null;

	/**
	 * The cart or checkout page each referrer URL points to, so url_to_postid() runs once per URL.
	 *
	 * @var array
	 */
	private array $referer_pages = [];

	/**
	 * Paid options cost of each discounted cart line, keyed by the line's product object, added back
	 * to its regular and sale price getters so the Cart block crosses out the price with the options.
	 *
	 * @var SplObjectStorage|null
	 */
	private ?SplObjectStorage $options_extras = null;

	/**
	 * True while apply_product_discount() runs, so a rule reads the catalog prices without the options.
	 *
	 * @var bool
	 */
	private bool $options_extras_paused = false;

	/**
	 * Discounted unit price and options cost of each cart line with paid options, keyed by cart item
	 * key, from this request's first totals pass. Later passes put it back when an options plugin reset the price.
	 *
	 * @var array|null
	 */
	private ?array $options_line_prices = null;

	/**
	 * Returns the active discounts, loading them once per request on first use.
	 *
	 * Deliberately not loaded in the constructor. This class is instantiated from
	 * DMFWC::define_public_hooks() on `plugins_loaded` priority 10, and PRO registers the
	 * `_process_discount_meta` filter that injects its own actions on priority 20. Loading at
	 * construction therefore built - and cached - a discount array with every PRO action
	 * stripped out. Every consumer below runs on a WooCommerce or template hook, long after
	 * all plugins are loaded, so resolving on first use makes the result independent of the
	 * order plugins happen to register in.
	 *
	 * @return array An associative array of active discounts keyed by discount ID.
	 */
	public function get_active_discounts(): array {
		if( null === $this->active_discounts ) {
			$this->active_discounts = DMFWC_Currency::convert_discounts( DMFWC_Helper::get_active_discounts() );
		}

		return $this->active_discounts;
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
	 * Tells a real admin request apart from a front-end call through admin-ajax.php.
	 *
	 * is_admin() is true for every admin-ajax.php call, so a shop's load more, quick view or
	 * filter that fetches products that way got the undiscounted price. An AJAX call counts as
	 * front end when its referer is a page outside wp-admin. No referer stays admin, the old
	 * behaviour, so an admin screen is never shown a discounted price by mistake.
	 *
	 * @return bool True on an admin screen or an AJAX call sent from one.
	 */
	private function is_admin_request(): bool {
		if( !is_admin() ) {
			return false;
		}

		if( !wp_doing_ajax() ) {
			return true;
		}

		$referer = wp_get_referer();

		if( false === $referer ) {
			return true;
		}

		$admin_path   = (string) wp_parse_url( admin_url(), PHP_URL_PATH );
		$referer_path = (string) wp_parse_url( $referer, PHP_URL_PATH );

		return 0 === strpos( $referer_path, $admin_path );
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
	 * The stylesheet is loaded with a modification-time version for cache busting.
	 * @return void
	 */
	public function enqueue_styles() {
		if( !$this->should_load_assets() ) {
			return;
		}
		
		$handle = DMFWC::$DMFWC_PLUGIN_SLUG . '-public';

		wp_enqueue_style(
			$handle,
			plugin_dir_url( __FILE__ ) . 'css/dmfwc-public.css',
			[],
			$this->asset_version( 'css/dmfwc-public.css' )
		);

		$tokens = [
			'--dmfwc-tooltip-bg'    => sanitize_hex_color( (string) get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_tooltips_background_color', '' ) ),
			'--dmfwc-tooltip-color' => sanitize_hex_color( (string) get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_tooltips_color', '' ) ),
		];

		$declarations = '';

		foreach( $tokens as $token => $value ) {
			if( empty( $value ) ) {
				continue;
			}

			$declarations .= $token . ':' . $value . ';';
		}

		if( '' === $declarations ) {
			return;
		}

		wp_add_inline_style( $handle, ':root{' . $declarations . '}' );
	}
	
	/**
	 * Tells whether this page needs the public CSS and JS.
	 * They are needed only while a rule is active and the page is a WooCommerce page (shop,
	 * product, cart, checkout, account) or its content holds a WooCommerce block or one of the
	 * WooCommerce or [dmfwc_bulk_table] shortcodes, or the page is built with Elementor, Divi,
	 * Bricks or Beaver Builder, or the shopper's cart is not empty (header mini cart). The dmfwc_load_assets filter lets a theme or page builder switch
	 * them on anywhere else. The attribution script is not covered by this:
	 * it has its own check and must run on every page.
	 * @return bool True when the public CSS and JS should load.
	 */
	private function should_load_assets(): bool {
		if( null !== $this->load_assets ) {
			return $this->load_assets;
		}
		
		$load = false;
		
		if( function_exists( 'is_woocommerce' ) && !empty( $this->get_active_discounts() ) ) {
			$load = is_woocommerce() || is_cart() || is_checkout() || is_account_page();

				if( !$load && function_exists( 'WC' ) && WC()->cart && !WC()->cart->is_empty() ) {
					$load = true;
				}
			
			if( !$load && is_singular() ) {
				$content = (string) get_post_field( 'post_content', get_queried_object_id() );
				$load    = (bool) preg_match( '/wp:woocommerce\/|\[(add_to_cart|products|product|[a-z_]+_products|product_[a-z_]+|woocommerce_[a-z_]+|dmfwc_[a-z_]+)[\s\/\]]/', $content );
				
				$post_id = get_queried_object_id();
				
				$load = $load
					|| 'builder' === get_post_meta( $post_id, '_elementor_edit_mode', true )
					|| 'on' === get_post_meta( $post_id, '_et_pb_use_builder', true )
					|| !empty( get_post_meta( $post_id, '_fl_builder_enabled', true ) )
					|| !empty( get_post_meta( $post_id, '_bricks_page_content_2', true ) );
			}
		}
		
		$this->load_assets = (bool) apply_filters( 'dmfwc_load_assets', $load );
		
		return $this->load_assets;
	}
	
	/**
	 * Builds a cache-busting version string for a public asset.
	 * The plugin version alone only changes on release, so any fix shipped to an existing install
	 * keeps the same ?ver= and browsers, CDNs and page caches go on serving the previous file.
	 * The file's modification time gives every upload its own URL. The plugin version is only used
	 * as a fallback, because WordPress omits ?ver= entirely for the false that filemtime() returns
	 * on an unreadable file - the most cacheable URL possible, and the opposite of the intent.
	 *
	 * @param string $relative_path Asset path relative to this directory, e.g. 'js/dmfwc-public.js'.
	 * @return string The asset's modification time, or the plugin version when it cannot be read.
	 */
	public function asset_version( string $relative_path ): string {
		$path = plugin_dir_path( __FILE__ ) . $relative_path;

		if( !is_readable( $path ) ) {
			return DMFWC::$DMFWC_PLUGIN_VERSION;
		}

		$modified_time = filemtime( $path );

		if( false === $modified_time ) {
			return DMFWC::$DMFWC_PLUGIN_VERSION;
		}

		return (string) $modified_time;
	}

	/**
	 * Registers and enqueues the public-facing JavaScript file for the plugin.
	 * @return void
	 */
	public function enqueue_scripts() {
		if( $this->should_load_assets() ) {
			wp_enqueue_script(
				DMFWC::$DMFWC_PLUGIN_SLUG . '-public',
				plugin_dir_url( __FILE__ ) . 'js/dmfwc-public.js',
				[ 'jquery' ],
				$this->asset_version( 'js/dmfwc-public.js' ),
				[
					'strategy'  => 'defer',
					'in_footer' => true,
				]
			);
		}

		if( !DMFWC_Attribution::is_needed() ) {
			return;
		}

		wp_enqueue_script(
			DMFWC::$DMFWC_PLUGIN_SLUG . '-attribution',
			plugin_dir_url( __FILE__ ) . 'js/dmfwc-attribution.js',
			[],
			$this->asset_version( 'js/dmfwc-attribution.js' ),
			false
		);

		wp_add_inline_script(
			DMFWC::$DMFWC_PLUGIN_SLUG . '-attribution',
			'window.DMFWCAttribution = ' . wp_json_encode( DMFWC_Attribution::get_script_data() ) . ';',
			'before'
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
		if( !empty( $this->get_active_discounts() ) ) {
			$classes[] = 'dmfwc';
		}
		
		return $classes;
	}
	
	/**
	 * Processes active discounts for the cart before calculating totals. This includes
	 * applying product-specific and cart-specific discounts based on defined conditions
	 * while ensuring no infinite loops occur and the required session data is set.
	 *
	 * Opens by stripping `dmfwc_applied_discounts` from every cart-contents row, so each pass
	 * re-derives the tags from the rules as they stand right now. That key is not runtime state:
	 * WC_Cart_Session::get_cart_for_session() copies every cart-contents key except `data` into
	 * the persistent cart, so a tag written on one request is reloaded on the next and outlives
	 * the rule that produced it. Without the reset, narrowing a rule's conditions leaves the old
	 * "Discount: ..." row under a line the rule no longer touches, and
	 * checkout_create_order_line_item() writes that stale claim onto the order permanently. The
	 * reset runs before the empty-active-discounts bail on purpose: deactivating every rule has
	 * to clear the tags too, and that branch returns without reaching the discount loop.
	 *
	 * A rule that does not apply and has the spend more message on is asked how much more the
	 * customer would have to spend for it to apply. The answers go into the session's `spend_more`
	 * list, nearest first, for the cart and checkout message.
	 *
	 * With Best discount wins on, a line keeps the lowest price any rule gives it rather than the
	 * last one, and a rule left with no line and no cart level part is taken back out of the
	 * applied rules and the coupon blockers, so it neither counts as used nor blocks a coupon.
	 * cart_calculate_fees() then keeps only the biggest cart discount.
	 *
	 * @param WC_Cart $cart The WooCommerce cart object that contains cart items and related data.
	 *
	 * @return void Returns nothing if the function is executed in the admin area (unless in Ajax mode),
	 *              if there is no shopper session (cron, WP-CLI, renewals, some REST calls),
	 *              if active discounts are empty, or if the "woocommerce_before_calculate_totals"
	 *              action has already been executed twice to prevent infinite loops.
	 */
	public function before_calculate_totals( WC_Cart $cart ) {
		if( is_admin() && !defined( 'DOING_AJAX' ) ) {
			return;
		}
		
		if( did_action( 'woocommerce_before_calculate_totals' ) >= 2 ) {
			$this->reapply_options_line_prices( $cart );

			return;
		}

		$this->options_line_prices = [];

		foreach( array_keys( $cart->cart_contents ) as $cart_item_key ) {
			unset( $cart->cart_contents[ $cart_item_key ]['dmfwc_applied_discounts'] );
		}

		if( null === WC()->session ) {
			return;
		}

		$active_discounts = $this->get_active_discounts();
		
		if( empty( $active_discounts ) ) {
			WC()->session->set( 'dmfwc_public', [] );
			WC()->session->set( 'dmfwc_free_shipping', false );
			WC()->session->set( 'dmfwc_free_shipping_rules', [] );
			WC()->session->set( 'dmfwc_flat_shipping_rules', [] );
			WC()->session->set( 'dmfwc_coupon_blockers', [] );

			return;
		}
		
		$dmfwc_public = [
			'products'               => [],
			'cart_discounts'         => [
				'subtotal'     => 0,
				'total'        => 0,
				'pending'      => [],
				'labels'       => [],
				'descriptions' => [],
				'caps'         => [],
			],
			'applied'                => false,
			'cart_applied_discounts' => [],
			'applied_rules'          => [],
			'spend_more'             => [],
		];
		
		$this->you_saved_cache = null;
		
		WC()->session->set( 'dmfwc_public', $dmfwc_public );
		
		$cart_product_ids     = [];
		$all_cart_product_ids = [];

		foreach( $cart->get_cart() as $ci ) {
			$all_cart_product_ids[] = $ci['product_id'];
			$all_cart_product_ids[] = $ci['variation_id'];
		}

		foreach( DMFWC_Discount_Context::purchased_cart_items( $cart ) as $ci ) {
			$cart_product_ids[] = $ci['product_id'];
			$cart_product_ids[] = $ci['variation_id'];
		}

		$unique_product_ids = array_filter( array_unique( $all_cart_product_ids ) );
		
		if( !empty( $unique_product_ids ) ) {
			update_object_term_cache( $unique_product_ids, 'product' );
		}
		
		$cart_subtotal = WC()->cart->get_subtotal();
		
		if( empty( $cart_subtotal ) ) {
			$cart_subtotal = 0;
			
			foreach( DMFWC_Discount_Context::purchased_cart_items( $cart ) as $ci ) {
				$cart_subtotal += $ci['data']->get_price() * $ci['quantity'];
			}
		}
		
		$cart_total = $cart->get_total( 'edit' );
		
		if( empty( $cart_total ) ) {
			$cart_total = 0.0;
			
			foreach( DMFWC_Discount_Context::purchased_cart_items( $cart ) as $ci ) {
				$cart_total += (float) $ci['data']->get_price() * (int) $ci['quantity'];
			}
		}
		
		$free_shipping_methods = false;
		$free_shipping_rules   = [];
		$flat_shipping_rules   = [];
		$coupon_blockers       = [];
		$best_discount         = DMFWC_Helper::best_discount_wins();
		$line_owners           = [];
		$applied_to_cart       = [];
		$cart_amount_only      = [];

		foreach( $active_discounts as $discount_id => $discount ) {
			if( !$this->check_discount_visibility( $discount ) ) {
				continue;
			}
			
			$discount_applied        = false;
			$eligible_cart_items     = [];
			$eligible_cart_item_keys = [];

			foreach( $cart->get_cart() as $cart_item_key => $cart_item ) {
				if( !empty( $cart_item['dmfwc_free_gift'] ) ) {
					continue;
				}

				if( DMFWC_Helper::is_product_excluded( $discount, (int) ( !empty( $cart_item['variation_id'] ) ? $cart_item['variation_id'] : $cart_item['product_id'] ), !empty( $cart_item['variation_id'] ) ? (int) $cart_item['product_id'] : 0 ) ) {
					continue;
				}

				if( !$this->check_product_discount_conditions( $discount, $cart_item, $cart_product_ids, $cart_subtotal, $cart_total ) ) {
					continue;
				}

				$eligible_cart_items[ $cart_item_key ] = $cart_item;
				$eligible_cart_item_keys[]             = $cart_item_key;
			}

			foreach( $eligible_cart_items as $cart_item_key => $cart_item ) {
				if( !$this->apply_product_discount( $discount, $cart_item, $cart_item_key, (int) $discount_id, $cart, $dmfwc_public, $eligible_cart_item_keys ) ) {
					continue;
				}

				$line_owners[ $cart_item_key ] = (int) $discount_id;
				$discount_applied              = true;
				$dmfwc_public['applied']       = true;

				do_action( DMFWC::$DMFWC_PLUGIN_SLUG . '_product_discount_applied', $discount, $cart_item );
			}

			$cart_conditions_met = $this->check_cart_discount_conditions( $discount, $cart_subtotal, $cart_total );

			if( $cart_conditions_met ) {
				$cart_amount_recorded = $this->record_cart_discount( $discount, (int) $discount_id, $dmfwc_public );
				$has_cart_action      = $this->has_cart_level_action( $discount );

				if( $has_cart_action ) {
					$cart_level_label = DMFWC_Helper::get_discount_meta_text( $discount, 'cart' );

					if( '' !== $cart_level_label ) {
						$dmfwc_public['cart_applied_discounts'][ (int) $discount_id ] = $cart_level_label;
					}
				}

				if( $cart_amount_recorded || $has_cart_action ) {
					if( $best_discount && $cart_amount_recorded && !$discount_applied && $this->has_only_cart_amount_actions( $discount ) ) {
						$cart_amount_only[] = (int) $discount_id;
					}

					$applied_to_cart[]       = (int) $discount_id;
					$discount_applied        = true;
					$dmfwc_public['applied'] = true;

					do_action( DMFWC::$DMFWC_PLUGIN_SLUG . '_cart_discount_applied', $discount_id, $discount, $cart );
				}
			}
			
			if( $discount_applied && isset( $discount['actions']['free-shipping'] ) ) {
				$methods = $discount['actions']['free-shipping'];

				$free_shipping_rules[ (int) $discount_id ] = [
					'title'   => get_the_title( (int) $discount_id ),
					'methods' => ( is_array( $methods ) && !empty( $methods ) ) ? $methods : true,
				];

				if( true === $methods || ( is_array( $methods ) && empty( $methods ) ) ) {
					$free_shipping_methods = true;
				} elseif( is_array( $methods ) && !empty( $methods ) ) {
					if( false === $free_shipping_methods ) {
						$free_shipping_methods = $methods;
					} elseif( is_array( $free_shipping_methods ) ) {
						$free_shipping_methods = array_values( array_unique( array_merge( $free_shipping_methods, $methods ) ) );
					}
				}
			}
			
			if( $discount_applied && isset( $discount['actions']['shipping-flat']['amount'] ) ) {
				$flat_shipping_rules[ (int) $discount_id ] = [
					'title'   => get_the_title( (int) $discount_id ),
					'amount'  => (float) $discount['actions']['shipping-flat']['amount'],
					'methods' => (array) ( $discount['actions']['shipping-flat']['shipping_methods'] ?? [] ),
				];
			}

			if( $discount_applied && !empty( $discount['block_coupons'] ) ) {
				$coupon_blockers[] = (int) $discount_id;
			}

			if( !$discount_applied && !$cart_conditions_met && !empty( $discount['visibility']['spend_more'] ) ) {
				$spend_more_offer = $this->build_spend_more_offer( $discount, (float) $cart_subtotal, (float) $cart_total );

				if( null !== $spend_more_offer ) {
					$dmfwc_public['spend_more'][] = $spend_more_offer;
				}
			}

			if( $discount_applied ) {
				$dmfwc_public['applied_rules'][] = (int) $discount_id;
			}

			if( $discount_applied && !empty( $discount['stop_processing'] ) ) {
				break;
			}
		}

		if( $best_discount ) {
			$owners = array_unique( array_values( $line_owners ) );
			$keep   = static function( $rule_id ) use ( $owners, $applied_to_cart ): bool {
				return in_array( (int) $rule_id, $owners, true ) || in_array( (int) $rule_id, $applied_to_cart, true );
			};

			$dmfwc_public['applied_rules']                 = array_values( array_filter( $dmfwc_public['applied_rules'], $keep ) );
			$coupon_blockers                               = array_values( array_filter( $coupon_blockers, $keep ) );
			$dmfwc_public['cart_discounts']['amount_only'] = $cart_amount_only;
		}

		if( !empty( $dmfwc_public['spend_more'] ) ) {
			usort( $dmfwc_public['spend_more'], static function( array $a, array $b ): int {
				return [ $a['count'] > 0, $a['count'], $a['amount'] ] <=> [ $b['count'] > 0, $b['count'], $b['amount'] ];
			} );
		}

		WC()->session->set( 'dmfwc_free_shipping', $free_shipping_methods );
		WC()->session->set( 'dmfwc_free_shipping_rules', $free_shipping_rules );
		WC()->session->set( 'dmfwc_flat_shipping_rules', $flat_shipping_rules );
		WC()->session->set( 'dmfwc_coupon_blockers', $coupon_blockers );

		WC()->session->set( 'dmfwc_public', $dmfwc_public );

		foreach( $dmfwc_public['products'] as $cart_item_key => $line ) {
			if( isset( $line['options_extra'], $line['discounted_price'] ) && (float) $line['options_extra'] > 0 ) {
				$this->options_line_prices[ $cart_item_key ] = [
					'price'         => (float) $line['discounted_price'],
					'options_extra' => (float) $line['options_extra'],
				];
			}
		}
	}

	/**
	 * Puts the first pass's discounted price back on cart lines with paid options.
	 *
	 * Placing an order totals the cart several times in one request, and only the first pass
	 * runs the rules. An options plugin that sets the line price again on every pass reset the
	 * line to the full price, so the order was charged without the discount. Only lines this
	 * request discounted and found an options cost on are touched, and only when the price moved.
	 *
	 * @param WC_Cart $cart The cart being totalled.
	 *
	 * @return void
	 */
	private function reapply_options_line_prices( WC_Cart $cart ): void {
		if( empty( $this->options_line_prices ) ) {
			return;
		}

		$decimals = wc_get_price_decimals();

		foreach( $this->options_line_prices as $cart_item_key => $kept ) {
			if( !isset( $cart->cart_contents[ $cart_item_key ]['data'] ) || !$cart->cart_contents[ $cart_item_key ]['data'] instanceof WC_Product ) {
				continue;
			}

			$product = $cart->cart_contents[ $cart_item_key ]['data'];

			if( wc_format_decimal( $product->get_price( 'edit' ), $decimals ) === wc_format_decimal( $kept['price'], $decimals ) ) {
				continue;
			}

			DMFWC_Currency::set_cart_price( $product, $kept['price'] );
			$this->keep_options_extra( $product, $kept['options_extra'] );
		}
	}

	/**
	 * Works out how much more the customer has to spend, or how many more items they have to add,
	 * for a rule to apply, when that is all it takes.
	 *
	 * The amount targets come from the rule's Cart subtotal rows set to > or >=. Each target above
	 * the current subtotal is tried from the nearest up, and the first one at which the rule's
	 * conditions pass is the offer. Every other condition is checked as the cart stands, so a rule
	 * that also needs more items, or has reached its usage limit, makes no offer.
	 *
	 * When no amount works, the rule's Cart quantity rows set to > or >= are tried the same way,
	 * as a number of items to add, with the subtotal as it stands.
	 *
	 * @param array $discount      The rule, which did not apply to the cart.
	 * @param float $cart_subtotal The subtotal the rule's conditions were checked against.
	 * @param float $cart_total    The total the rule's conditions were checked against.
	 *
	 * @return array|null [ 'rule_id' => int, 'amount' => float, 'threshold' => float, 'text' => string, 'count' => int ],
	 *                    where text is the rule's own wording and may be empty. An amount offer has
	 *                    count 0; an item offer has the items to add in count, amount 0 and the item
	 *                    target in threshold. Null when neither would make the rule apply.
	 */
	private function build_spend_more_offer( array $discount, float $cart_subtotal, float $cart_total ): ?array {
		$decimals   = wc_get_price_decimals();
		$thresholds = [];

		foreach( DMFWC_Helper::get_condition_rows( $discount ) as $condition_row ) {
			if( 'cart-subtotal' !== $condition_row['type'] || !is_array( $condition_row['values'] ) ) {
				continue;
			}

			$operator  = (string) ( $condition_row['values']['operator'] ?? '' );
			$threshold = (float) ( $condition_row['values']['value'] ?? 0 );

			if( 'greater_than' === $operator ) {
				$threshold += pow( 10, -$decimals );
			} elseif( 'greater_than_or_equal_to' !== $operator ) {
				continue;
			}

			if( $threshold > $cart_subtotal ) {
				$thresholds[] = $threshold;
			}
		}

		sort( $thresholds );

		foreach( $thresholds as $threshold ) {
			$amount = round( $threshold - $cart_subtotal, $decimals );

			if( $amount <= 0 || !$this->check_cart_discount_conditions( $discount, $threshold, $cart_total ) ) {
				continue;
			}

			return [
				'rule_id'   => (int) $discount['id'],
				'amount'    => $amount,
				'threshold' => $threshold,
				'text'      => (string) ( $discount['visibility']['spend_more_text'] ?? '' ),
				'count'     => 0,
			];
		}

		$cart_quantity = null;
		$targets       = [];

		foreach( DMFWC_Helper::get_condition_rows( $discount ) as $condition_row ) {
			if( 'cart-quantity' !== $condition_row['type'] || !is_array( $condition_row['values'] ) ) {
				continue;
			}

			$operator = (string) ( $condition_row['values']['operator'] ?? '' );
			$value    = (float) ( $condition_row['values']['value'] ?? 0 );

			if( 'greater_than' === $operator ) {
				$target = (int) floor( $value ) + 1;
			} elseif( 'greater_than_or_equal_to' === $operator ) {
				$target = (int) ceil( $value );
			} else {
				continue;
			}

			if( null === $cart_quantity ) {
				$cart_quantity = DMFWC_Condition_Cart_Quantity::count_items();
			}

			if( $target > $cart_quantity ) {
				$targets[] = $target;
			}
		}

		sort( $targets );

		foreach( $targets as $target ) {
			if( !$this->check_cart_discount_conditions( $discount, $cart_subtotal, $cart_total, $target ) ) {
				continue;
			}

			return [
				'rule_id'   => (int) $discount['id'],
				'amount'    => 0.0,
				'threshold' => (float) $target,
				'text'      => (string) ( $discount['visibility']['spend_more_text'] ?? '' ),
				'count'     => $target - $cart_quantity,
			];
		}

		return null;
	}

	/**
	 * The spend more offers the last cart calculation found, nearest first.
	 *
	 * The session keeps the last calculation's offers after the cart is emptied, so an empty cart
	 * has none. The default wording is filled in here rather than stored, so it follows the
	 * language of the page showing it.
	 *
	 * @since 2.4.0
	 *
	 * @return array[] The offers, each shaped as build_spend_more_offer() returns it with the text
	 *                 always filled in. Empty when there is nothing to show.
	 */
	public function get_spend_more_offers(): array {
		if( null === WC()->session || !WC()->cart instanceof WC_Cart || WC()->cart->is_empty() ) {
			return [];
		}

		$dmfwc_public = WC()->session->get( 'dmfwc_public' );

		if( empty( $dmfwc_public['spend_more'] ) || !is_array( $dmfwc_public['spend_more'] ) ) {
			return [];
		}

		$offers = [];

		foreach( $dmfwc_public['spend_more'] as $offer ) {
			if( empty( $offer ) || !is_array( $offer ) ) {
				continue;
			}

			$text  = trim( (string) ( $offer['text'] ?? '' ) );
			$count = (int) ( $offer['count'] ?? 0 );

			if( $count > 0 ) {
				if( '' === $text || ( false !== strpos( $text, '{amount}' ) && false === strpos( $text, '{count}' ) ) ) {
					$text = DMFWC_Helper::get_spend_more_count_default_text( $count );
				}
			} elseif( '' === $text || ( false !== strpos( $text, '{count}' ) && false === strpos( $text, '{amount}' ) ) ) {
				$text = DMFWC_Helper::get_spend_more_default_text();
			}

			$offer['text']  = $text;
			$offer['count'] = $count;
			$offers[]       = $offer;
		}

		return $offers;
	}

	/**
	 * The spend more offer to show: the nearest one the last cart calculation found.
	 *
	 * @return array|null The first of get_spend_more_offers(), or null when there is none.
	 */
	private function get_spend_more_offer(): ?array {
		return $this->get_spend_more_offers()[0] ?? null;
	}

	/**
	 * The amount a spend more offer names, as the cart shows prices.
	 *
	 * The rule adds up the cart at the prices as entered (WooCommerce resets its own subtotal
	 * before before_calculate_totals runs), so the offer's amount is without tax in a shop that
	 * enters prices without tax, and with tax in one that enters them with tax. The shopper adds
	 * products by the price the cart shows, so the amount is scaled by the cart's shown subtotal over
	 * that same sum. This also covers a VAT exempt customer and a customer taxed at another rate.
	 * With items at different tax rates the factor is the cart's average. It is rounded up, so
	 * adding the named amount always reaches the rule. The offer itself, and the rule check, stay
	 * as they are. Public so the Pro product page message can name the same amount.
	 *
	 * @param array $offer A spend more offer, as get_spend_more_offers() returns it.
	 *
	 * @return float The amount to show.
	 */
	public function get_spend_more_display_amount( array $offer ): float {
		$amount = (float) $offer['amount'];
		$cart   = WC()->cart;

		if( !$cart instanceof WC_Cart ) {
			return $amount;
		}

		$entered = 0.0;

		foreach( $cart->get_cart() as $cart_item ) {
			$entered += (float) $cart_item['data']->get_price() * (float) $cart_item['quantity'];
		}

		$shown = (float) $cart->get_subtotal();

		if( $cart->display_prices_including_tax() ) {
			$shown += (float) $cart->get_subtotal_tax();
		}

		if( $amount <= 0.0 || $entered <= 0.0 || $shown <= 0.0 ) {
			return $amount;
		}

		$unit = pow( 10, wc_get_price_decimals() );

		return ceil( $amount * $shown / $entered * $unit - 1e-6 ) / $unit;
	}

	/**
	 * Prints the spend more message above the classic cart and checkout.
	 *
	 * An info notice, because the classic cart swaps its info notices for the ones in the fresh
	 * page whenever the cart updates, so the amount follows the cart without a reload.
	 *
	 * @return void
	 */
	public function print_spend_more_notice(): void {
		$offer = $this->get_spend_more_offer();

		if( null === $offer ) {
			return;
		}

		$message = str_replace(
			[ '{amount}', '{count}' ],
			[ wc_price( $this->get_spend_more_display_amount( $offer ) ), number_format_i18n( $offer['count'] ) ],
			esc_html( $offer['text'] )
		);

		/**
		 * Filters the spend more message above the classic cart and checkout.
		 *
		 * WooCommerce runs the message through wc_kses_notice() before printing it. An empty
		 * message prints nothing.
		 *
		 * @since 2.4.0
		 *
		 * @param string $message The message as HTML, with the amount filled in.
		 * @param array  $offer   The offer: rule_id, amount (at the prices as entered), threshold, text
		 *                        and count (items left to add, 0 for an amount offer).
		 */
		$message = (string) apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_spend_more_notice', $message, $offer );

		if( '' === trim( $message ) ) {
			return;
		}

		wc_print_notice( '<span class="dmfwc-spend-more-notice">' . $message . '</span>', 'notice' );
	}

	/**
	 * Whether the rule carries any action that is not product-level.
	 *
	 * Asked before recording a cart-level label, so a rule whose every action applies to line
	 * items is not also filed as a cart discount. The test is "not a registered product action"
	 * rather than a list of the four `cart-*` slugs on purpose: free shipping and Pro's free-gift
	 * actions are cart-level too, and a rule built only from those must keep its entry - the
	 * metabox has no other record of it, and Pro's gift lines are attributed through it.
	 *
	 * @param array $discount Processed discount array (as returned by process_discount_meta()).
	 *
	 * @return bool True when at least one action is not a product-level action.
	 */
	private function has_cart_level_action( array $discount ): bool {
		$actions = $discount['actions'] ?? [];

		if( empty( $actions ) ) {
			return false;
		}

		$product_actions = DMFWC_Engine_Bootstrap::actions()->product_actions_by_priority();

		foreach( array_keys( $actions ) as $action_slug ) {
			if( !isset( $product_actions[ $action_slug ] ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether every action on the rule is one of the four cart amount actions.
	 *
	 * Such a rule does nothing but take an amount off the cart, so when Best discount wins leaves
	 * its amount out, the rule gave the shopper nothing at all.
	 *
	 * @param array $discount Processed discount array.
	 *
	 * @return bool
	 */
	private function has_only_cart_amount_actions( array $discount ): bool {
		$actions = $discount['actions'] ?? [];

		if( empty( $actions ) ) {
			return false;
		}

		$amount_actions = [ 'cart-fixed-subtotal', 'cart-percentage-subtotal', 'cart-fixed-total', 'cart-percentage-total' ];

		foreach( array_keys( $actions ) as $action_slug ) {
			if( !in_array( $action_slug, $amount_actions, true ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Refuses a coupon while a rule set to block coupons applies to the cart.
	 *
	 * The blocking rules are the ones the last calculation applied, read back from the session, so
	 * a coupon is judged against the discounts the shopper can see. WooCommerce asks again on every
	 * calculation and on the cart and checkout pages, where it removes a coupon that stopped being
	 * valid, so a coupon added before the rule started to apply goes too. Throwing is how the reason
	 * reaches the shopper: WC_Discounts::is_coupon_valid() catches the exception and shows its
	 * message. A coupon added to an order in the admin is checked against the order, not the cart,
	 * and is left alone.
	 *
	 * @param bool         $valid     Whether the coupon passed WooCommerce's own checks.
	 * @param WC_Coupon    $coupon    The coupon being checked.
	 * @param WC_Discounts $discounts What the coupon is being checked against.
	 *
	 * @return bool The validity passed in, when no rule blocks the coupon.
	 *
	 * @throws Exception When a rule that blocks coupons applies to the cart.
	 */
	public function block_coupons( $valid, $coupon, $discounts ) {
		if( !$valid || !$coupon instanceof WC_Coupon || !$discounts instanceof WC_Discounts || !$discounts->get_object() instanceof WC_Cart || null === WC()->session ) {
			return $valid;
		}

		$blockers = array_map( 'intval', (array) WC()->session->get( 'dmfwc_coupon_blockers', [] ) );

		if( empty( $blockers ) ) {
			return $valid;
		}

		/**
		 * Filters whether the rules that block coupons refuse this coupon.
		 *
		 * @since 2.4.0
		 *
		 * @param bool      $block    Whether to refuse the coupon. Default true.
		 * @param WC_Coupon $coupon   The coupon being checked.
		 * @param int[]     $blockers IDs of the applied rules that block coupons.
		 */
		if( !apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_block_coupon', true, $coupon, $blockers ) ) {
			return $valid;
		}

		/**
		 * Filters the message a shopper sees when a coupon is refused.
		 *
		 * @since 2.4.0
		 *
		 * @param string    $message  The message.
		 * @param WC_Coupon $coupon   The coupon being refused.
		 * @param int[]     $blockers IDs of the applied rules that block coupons.
		 */
		$message = (string) apply_filters(
			DMFWC::$DMFWC_PLUGIN_SLUG . '_blocked_coupon_message',
			__( 'Coupon codes cannot be combined with the discount already applied to your cart.', 'discount-master-for-woocommerce' ),
			$coupon,
			$blockers
		);

		$this->blocked_coupons[ $coupon->get_code() ] = esc_html( $message );

		throw new Exception( esc_html( $message ), (int) WC_Coupon::E_WC_COUPON_INVALID_FILTERED );
	}

	/**
	 * Keeps a coupon set to "Exclude sale items" off a line a rule has already discounted.
	 *
	 * Discount Master lowers the line with set_price(), so WooCommerce still reports the product
	 * as not on sale and the coupon would take a second discount off it. The cart row carries
	 * `dmfwc_applied_discounts` when a rule moved its price, which is what is checked here. Order
	 * items and lines no rule moved are left to WooCommerce.
	 *
	 * @param bool       $valid   Whether the coupon is valid for the product.
	 * @param WC_Product $product The product the coupon is checked against.
	 * @param WC_Coupon  $coupon  The coupon.
	 * @param mixed      $values  The cart item array, or the order item on an order.
	 *
	 * @return bool False for a line a rule moved when the coupon excludes sale items.
	 */
	public function exclude_discounted_lines( $valid, $product, $coupon, $values ) {
		if( !$valid || !$coupon instanceof WC_Coupon || !$coupon->get_exclude_sale_items() || !is_array( $values ) || !isset( $values['dmfwc_applied_discounts'] ) ) {
			return $valid;
		}

		/**
		 * Filters whether a coupon that excludes sale items also skips a line a rule discounted.
		 *
		 * @since 2.6.0
		 *
		 * @param bool      $exclude Whether to skip the line. Default true.
		 * @param WC_Coupon $coupon  The coupon being checked.
		 * @param array     $values  The cart item array.
		 */
		return !apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_coupon_excludes_discounted_line', true, $coupon, $values );
	}

	/**
	 * Refuses a whole-cart coupon that excludes sale items when a rule discounted a cart line.
	 *
	 * A fixed cart coupon is never checked line by line, WooCommerce 11.1 and later asks this filter
	 * whether the cart has sale items instead. A cart with a line a rule moved counts as having one,
	 * the same answer WooCommerce gives for a product on sale. Older versions keep the old behaviour.
	 *
	 * @param bool         $valid     Whether the coupon is valid given the sale items in the cart.
	 * @param WC_Coupon    $coupon    The coupon.
	 * @param WC_Discounts $discounts What the coupon is checked against.
	 *
	 * @return bool False when a cart line was discounted by a rule.
	 */
	public function exclude_discounted_cart( $valid, $coupon, $discounts ) {
		if( !$valid || !$coupon instanceof WC_Coupon || !$discounts instanceof WC_Discounts || !$discounts->get_object() instanceof WC_Cart ) {
			return $valid;
		}

		foreach( $discounts->get_object()->get_cart() as $values ) {
			if( !$this->exclude_discounted_lines( true, null, $coupon, $values ) ) {
				return false;
			}
		}

		return $valid;
	}

	/**
	 * Says why a coupon was removed from the cart, when a blocking rule is the reason.
	 *
	 * WC_Cart::check_cart_coupons() removes a coupon that stopped being valid with a notice calling
	 * it invalid, which reads as though the code itself was wrong. The block checkout already gives
	 * the reason, so this makes the classic cart say the same.
	 *
	 * @param string         $message  The notice WooCommerce built.
	 * @param int            $err_code The WooCommerce coupon error code.
	 * @param WC_Coupon|null $coupon   The coupon, or null for a generic error.
	 *
	 * @return string The notice to show.
	 */
	public function blocked_coupon_removed_message( $message, $err_code, $coupon ) {
		if( WC_Coupon::E_WC_COUPON_INVALID_REMOVED !== (int) $err_code || !$coupon instanceof WC_Coupon ) {
			return $message;
		}

		$reason = $this->blocked_coupons[ $coupon->get_code() ] ?? '';

		if( '' === $reason || $reason !== $coupon->get_error_message() ) {
			return $message;
		}

		return sprintf(
			/* translators: 1: coupon code, 2: why the coupon was refused. */
			esc_html__( 'The "%1$s" coupon has been removed from your cart: %2$s', 'discount-master-for-woocommerce' ),
			esc_html( $coupon->get_code() ),
			$reason
		);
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
	 * The tag is only ever written here, never removed here. WooCommerce persists it into the
	 * cart session along with every other cart-contents key, so it would survive the rule that
	 * produced it; before_calculate_totals() clears the key off every row at the start of each
	 * pass, which is what makes this write authoritative rather than cumulative. A line the rule
	 * skips this pass therefore carries no tag, instead of keeping the one it got last time.
	 *
	 * @param array   $discount The discount data containing actions and amounts for
	 *                                applying fixed or percentage-based discounts to all
	 *                                products or specific product IDs.
	 * @param array   $cart_item The cart item being processed, including product
	 *                                data such as IDs, prices, and quantities.
	 * @param string  $cart_item_key Cart item key used to locate the cart-contents row so the
	 *                                applied-discount tag can be persisted on it, and as the key
	 *                                of this line's entry in the session `products` map.
	 * @param int     $discount_id Discount post ID, used as the map key when tagging.
	 * @param WC_Cart $cart The WooCommerce cart object used to manage cart-level
	 *                                subtotals and pricing updates.
	 * @param array   $dmfwc_public Session payload accumulator (passed by reference).
	 * @param array   $eligible_cart_item_keys Keys of every cart line this rule's conditions
	 *                                accepted, handed to the action handlers so one that spans the
	 *                                cart discounts only the lines the rule actually covers.
	 *
	 * @return bool True when this line's price actually moved. False when the rule's conditions
	 *              passed but no action branch fired for this item - a product action targeting a
	 *              product that is not this one, or an amount that resolves to the same price. The
	 *              caller needs that distinction: it used to mark the rule applied either way, so a
	 *              rule that discounted nothing still consumed `stop_processing` and still granted
	 *              free shipping.
	 */
	public function apply_product_discount( array $discount, array $cart_item, string $cart_item_key, int $discount_id, WC_Cart $cart, array &$dmfwc_public, array $eligible_cart_item_keys = [] ): bool {
		$this->options_extras_paused = true;

		$product_id     = !empty( $cart_item['variation_id'] ) ? $cart_item['variation_id'] : $cart_item['product_id'];
		$original_price = $cart_item['data']->get_regular_price();
		$sale_price     = DMFWC_Catalog_Price::get_active_sale_price( $cart_item['data'] );
		$quantity       = $cart_item['quantity'];
		$current_price  = '' !== $sale_price ? $sale_price : $original_price;

		$price_before = (float) $cart_item['data']->get_price();

		$options_extra = isset( $dmfwc_public['products'][ $cart_item_key ]['options_extra'] ) ? (float) $dmfwc_public['products'][ $cart_item_key ]['options_extra'] : max( 0.0, $price_before - (float) $current_price );

		$item_context = new DMFWC_Item_Context(
			[
				'discount_id'             => $discount_id,
				'product_id'              => $product_id,
				'parent_id'               => !empty( $cart_item['variation_id'] ) ? (int) $cart_item['product_id'] : 0,
				'current_price'           => (float) $current_price,
				'quantity'                => (int) $quantity,
				'cart_item_key'           => $cart_item_key,
				'cart_item'               => $cart_item,
				'cart'                    => $cart,
				'bogo_repeat'             => ! empty( $discount['bogo_repeat'] ),
				'eligible_cart_item_keys' => $eligible_cart_item_keys,
			]
		);

		$applied_action = '';

		foreach ( DMFWC_Engine_Bootstrap::actions()->product_actions_by_priority() as $action_slug => $handler ) {
			$action_data = $discount['actions'][ $action_slug ] ?? null;

			if ( null === $action_data ) {
				continue;
			}

			$new_price = $handler->apply_to_item( $action_data, $item_context );

			if ( null !== $new_price ) {
				$new_price = DMFWC_Helper::clamp_product_price( (float) $current_price, (float) $new_price, $discount );
				$new_price = DMFWC_Helper::round_discounted_price( (float) $current_price, $new_price, $discount, (string) $action_slug, $cart_item['data'] );
				$new_price = DMFWC_Helper::limit_discounted_units( (float) $current_price, $new_price, (int) $quantity, $discount, (string) $action_slug );

				if( $options_extra > 0 ) {
					$new_price = (float) $new_price + $options_extra;
				}

				if( isset( $dmfwc_public['products'][ $cart_item_key ]['discounted_price'] ) && DMFWC_Helper::best_discount_wins() ) {
					$decimals = wc_get_price_decimals();

					if( round( (float) $new_price, $decimals ) >= round( (float) $dmfwc_public['products'][ $cart_item_key ]['discounted_price'], $decimals ) ) {
						break;
					}
				}

				$dmfwc_public['products'][ $cart_item_key ] = [
					'original_price'   => ( $options_extra > 0 && '' !== (string) $original_price ) ? (float) $original_price + $options_extra : $original_price,
					'sale_price'       => ( $options_extra > 0 && '' !== (string) $sale_price ) ? (float) $sale_price + $options_extra : $sale_price,
					'quantity'         => $quantity,
					'discounted_price' => $new_price,
					'options_extra'    => $options_extra,
				];

				DMFWC_Currency::set_cart_price( $cart_item['data'], (float) $new_price );

				if( $options_extra > 0 ) {
					$this->keep_options_extra( $cart_item['data'], $options_extra );
				}

				$applied_action = $action_slug;

				break;
			}
		}

		$moved = false;

		if( isset( $dmfwc_public['products'][ $cart_item_key ]['discounted_price'] ) && isset( $cart->cart_contents[ $cart_item_key ] ) ) {
			$decimals = wc_get_price_decimals();
			$moved    = ( wc_format_decimal( $dmfwc_public['products'][ $cart_item_key ]['discounted_price'], $decimals ) !== wc_format_decimal( $price_before, $decimals ) );

			if( $moved ) {
				$label = DMFWC_Helper::get_discount_meta_text( $discount, 'product', (int) $quantity, $applied_action, $item_context, ( isset( $cart_item['data'] ) && $cart_item['data'] instanceof WC_Product ) ? $cart_item['data'] : null );

				$cart->cart_contents[ $cart_item_key ]['dmfwc_applied_discounts'] = ( '' === $label ) ? [] : [ $discount_id => $label ];
			}
		}

		$this->options_extras_paused = false;

		return $moved;
	}

	/**
	 * Remembers a discounted line's paid options cost so its regular and sale price include it.
	 *
	 * The Cart block crosses out the Store API's regular price, read from get_regular_price(). Left
	 * alone that is the catalog 40 against a charged 46, so no price was crossed out. The filters are
	 * added on first use and run late, after a currency switcher converted the catalog price, because
	 * the options cost is already in the shopper's currency.
	 *
	 * @param WC_Product $product The cart line's product object.
	 * @param float      $extra   The options cost per unit.
	 *
	 * @return void
	 */
	private function keep_options_extra( WC_Product $product, float $extra ): void {
		if( null === $this->options_extras ) {
			$this->options_extras = new SplObjectStorage();
		}

		if( false === has_filter( 'woocommerce_product_get_regular_price', [ $this, 'add_options_extra' ] ) ) {
			foreach( [ 'woocommerce_product_get_regular_price', 'woocommerce_product_variation_get_regular_price', 'woocommerce_product_get_sale_price', 'woocommerce_product_variation_get_sale_price' ] as $hook ) {
				add_filter( $hook, [ $this, 'add_options_extra' ], 10000, 2 );
			}
		}

		$this->options_extras[ $product ] = $extra;
	}

	/**
	 * Adds the kept paid options cost to a discounted cart line's regular or sale price.
	 *
	 * Only the exact product object of that cart line is changed. An empty price stays empty, so a
	 * product with no sale is not put on sale.
	 *
	 * @param mixed $price   The price WooCommerce read.
	 * @param mixed $product The product it belongs to.
	 *
	 * @return mixed
	 */
	public function add_options_extra( $price, $product ) {
		if( $this->options_extras_paused || null === $this->options_extras || '' === $price || null === $price || !$product instanceof WC_Product || !$this->options_extras->contains( $product ) ) {
			return $price;
		}

		return (string) wc_format_decimal( (float) $price + (float) $this->options_extras[ $product ] );
	}

	/**
	 * Records the cart-level actions of a qualifying discount for later pricing.
	 * Amounts are deliberately not computed here. This runs on
	 * woocommerce_before_calculate_totals, which fires before WC_Cart_Totals recalculates the
	 * subtotal, so any figure derived now is one cycle out of date - and anything written onto
	 * the cart here is overwritten moments later by WC_Cart_Totals anyway.
	 *
	 * @param array $discount     A processed discount array.
	 * @param int   $discount_id  The discount post ID, carried so the fee can be named after it.
	 * @param array $dmfwc_public Session payload, by reference.
	 *
	 * @return bool True when the rule carried at least one cart-level amount and it was queued.
	 *              False when the rule has no `cart-*` action, in which case nothing was recorded
	 *              and the caller must not treat the rule as having discounted anything.
	 */
	private function record_cart_discount( array $discount, int $discount_id, array &$dmfwc_public ): bool {
		$pending = [];

		if( isset( $discount['actions']['cart-fixed-subtotal'] ) ) {
			$pending[] = [
				'scope'  => 'subtotal',
				'type'   => 'fixed',
				'amount' => (float) $discount['actions']['cart-fixed-subtotal'],
			];
		} elseif( isset( $discount['actions']['cart-percentage-subtotal'] ) ) {
			$pending[] = [
				'scope'  => 'subtotal',
				'type'   => 'percentage',
				'amount' => (float) $discount['actions']['cart-percentage-subtotal'],
			];
		}

		if( isset( $discount['actions']['cart-fixed-total'] ) ) {
			$pending[] = [
				'scope'  => 'total',
				'type'   => 'fixed',
				'amount' => (float) $discount['actions']['cart-fixed-total'],
			];
		} elseif( isset( $discount['actions']['cart-percentage-total'] ) ) {
			$pending[] = [
				'scope'  => 'total',
				'type'   => 'percentage',
				'amount' => (float) $discount['actions']['cart-percentage-total'],
			];
		}

		if( empty( $pending ) ) {
			return false;
		}

		foreach( $pending as $entry ) {
			$entry['discount_id'] = $discount_id;

			$dmfwc_public['cart_discounts']['pending'][] = $entry;
		}

		$dmfwc_public['cart_discounts']['labels'][ $discount_id ] = [
			'title'       => get_the_title( $discount_id ),
			'description' => (string) get_post_field( 'post_content', $discount_id ),
		];

		if( null !== ( $discount['max_discount'] ?? null ) ) {
			$dmfwc_public['cart_discounts']['caps'][ $discount_id ] = (float) $discount['max_discount'];
		}

		return true;
	}

	/**
	 * Holds each rule's cart-level discount to the cap the admin gave it.
	 *
	 * The cap is quoted against what the customer is told they saved, so a rule carrying both a
	 * subtotal and a total action is capped on the two together rather than twice over. The fee
	 * is scaled by the same ratio as the advertised figures, which keeps the row in the totals
	 * table and the "You saved" line agreeing with each other.
	 *
	 * @param array $by_discount Per-rule fee / subtotal / total amounts.
	 * @param array $caps        Per-rule caps recorded by record_cart_discount().
	 *
	 * @return array The same structure, with capped rules scaled down.
	 */
	private function apply_cart_discount_caps( array $by_discount, array $caps ): array {
		if( empty( $caps ) ) {
			return $by_discount;
		}

		foreach( $by_discount as $discount_id => $amounts ) {
			if( !isset( $caps[ $discount_id ] ) ) {
				continue;
			}

			$cap        = (float) $caps[ $discount_id ];
			$advertised = $amounts['subtotal'] + $amounts['total'];

			if( $advertised <= $cap ) {
				continue;
			}

			$scale = ( $advertised > 0.0 ) ? $cap / $advertised : 0.0;

			$by_discount[ $discount_id ] = [
				'fee'      => $amounts['fee'] * $scale,
				'subtotal' => $amounts['subtotal'] * $scale,
				'total'    => $amounts['total'] * $scale,
			];
		}

		return $by_discount;
	}

	/**
	 * Keeps only the biggest cart discount, for Best discount wins.
	 *
	 * Decided here rather than in before_calculate_totals() because only here are the bases
	 * current, so a percentage and a fixed amount are compared on what they would really take
	 * off. They are compared on the fee, which is in the same unit for both scopes. On a tie the
	 * rule higher in the list wins. A losing rule loses its cart row label, and one that does
	 * nothing but take an amount off the cart also leaves the applied rules and the coupon
	 * blockers, because the shopper got nothing from it.
	 *
	 * @param array $by_discount  Per-rule fee / subtotal / total amounts, after the caps.
	 * @param array $dmfwc_public Session payload, by reference.
	 *
	 * @return array The winning rule's entry alone.
	 */
	private function keep_biggest_cart_discount( array $by_discount, array &$dmfwc_public ): array {
		$winner_id = null;

		foreach( $by_discount as $discount_id => $amounts ) {
			if( null === $winner_id || $amounts['fee'] > $by_discount[ $winner_id ]['fee'] ) {
				$winner_id = $discount_id;
			}
		}

		$amount_only = array_map( 'intval', (array) ( $dmfwc_public['cart_discounts']['amount_only'] ?? [] ) );
		$dropped     = [];

		foreach( array_keys( $by_discount ) as $discount_id ) {
			if( $discount_id === $winner_id ) {
				continue;
			}

			unset( $dmfwc_public['cart_applied_discounts'][ $discount_id ] );

			if( in_array( (int) $discount_id, $amount_only, true ) ) {
				$dropped[] = (int) $discount_id;
			}
		}

		if( !empty( $dropped ) ) {
			$keep = static function( $rule_id ) use ( $dropped ): bool {
				return !in_array( (int) $rule_id, $dropped, true );
			};

			$dmfwc_public['applied_rules'] = array_values( array_filter( (array) ( $dmfwc_public['applied_rules'] ?? [] ), $keep ) );

			WC()->session->set( 'dmfwc_coupon_blockers', array_values( array_filter( (array) WC()->session->get( 'dmfwc_coupon_blockers', [] ), $keep ) ) );
		}

		return [ $winner_id => $by_discount[ $winner_id ] ];
	}

	/**
	 * Prices the recorded cart-level discounts and applies one negative fee per rule, named
	 * after the rule so the customer can see which offer discounted them.
	 * Hooked to woocommerce_cart_calculate_fees, which WC_Cart_Totals fires once the item and
	 * shipping totals are final but before the order total is summed, so the bases read here
	 * are current rather than a cycle stale. WC_Cart::reset_totals() clears all fees at the
	 * start of every calculation, so neither base can ever contain this plugin's own fee from
	 * a previous cycle - which is what would otherwise make a percentage-of-total discount
	 * shrink the cart a little further on every recalculation.
	 * The two session figures this writes are deliberately in different units, because the two
	 * scopes are quoted against different bases: cart_discounts.subtotal excludes tax, matching
	 * the subtotal it came off, while cart_discounts.total includes it, matching the grand total
	 * it came off. Both are the amount the rule advertises rather than the fee core charges.
	 * cart_discounts.fee_ids records which rows of the totals table belong to this plugin, so the
	 * display filters can annotate their own fees and leave another plugin's alone.
	 *
	 * @param WC_Cart $cart The cart being calculated.
	 *
	 * @return void
	 */
	public function cart_calculate_fees( WC_Cart $cart ): void {
		if( is_admin() && !defined( 'DOING_AJAX' ) ) {
			return;
		}

		if( null === WC()->session ) {
			return;
		}

		$dmfwc_public = WC()->session->get( 'dmfwc_public' );

		if( empty( $dmfwc_public['cart_discounts']['pending'] ) ) {
			return;
		}

		$subtotal_base = (float) $cart->get_subtotal( 'edit' );
		$total_base    = $subtotal_base + (float) $cart->get_subtotal_tax() + (float) $cart->get_shipping_total() + (float) $cart->get_shipping_tax();
		$tax_ratio     = $this->get_cart_tax_ratio( $cart );

		$by_discount = [];

		foreach( $dmfwc_public['cart_discounts']['pending'] as $pending ) {
			$is_subtotal = 'subtotal' === $pending['scope'];
			$base        = $is_subtotal ? $subtotal_base : $total_base;

			if( 'percentage' === $pending['type'] ) {
				$discount_amount = $base * $pending['amount'] / 100;
			} else {
				$discount_amount = (float) $pending['amount'];
			}

			if( $discount_amount <= 0.0 ) {
				continue;
			}

			$fee_amount = $is_subtotal ? $discount_amount : $discount_amount / ( 1 + $tax_ratio );

			$discount_id = (int) ( $pending['discount_id'] ?? 0 );

			if( !isset( $by_discount[ $discount_id ] ) ) {
				$by_discount[ $discount_id ] = [
					'fee'      => 0.0,
					'subtotal' => 0.0,
					'total'    => 0.0,
				];
			}

			$by_discount[ $discount_id ]['fee'] += $fee_amount;

			if( $is_subtotal ) {
				$by_discount[ $discount_id ]['subtotal'] += $discount_amount;
			} else {
				$by_discount[ $discount_id ]['total'] += $discount_amount;
			}
		}

		$by_discount = $this->apply_cart_discount_caps( $by_discount, $dmfwc_public['cart_discounts']['caps'] ?? [] );

		if( count( $by_discount ) > 1 && DMFWC_Helper::best_discount_wins() ) {
			$by_discount = $this->keep_biggest_cart_discount( $by_discount, $dmfwc_public );
		}

		$subtotal_discount = 0.0;
		$total_discount    = 0.0;
		$fee_total         = 0.0;

		foreach( $by_discount as $amounts ) {
			$fee_total         += $amounts['fee'];
			$subtotal_discount += $amounts['subtotal'];
			$total_discount    += $amounts['total'];
		}

		if( $fee_total <= 0.0 ) {
			return;
		}

		$max_discount = $subtotal_base + (float) $cart->get_shipping_total();

		if( $fee_total > $max_discount ) {
			$scale             = $max_discount / $fee_total;
			$subtotal_discount *= $scale;
			$total_discount    *= $scale;
			$fee_total         = $max_discount;

			foreach( $by_discount as $discount_id => $amounts ) {
				$by_discount[ $discount_id ]['fee'] = $amounts['fee'] * $scale;
			}
		}

		$dmfwc_public['cart_discounts']['subtotal']     = $subtotal_discount;
		$dmfwc_public['cart_discounts']['total']        = $total_discount;
		$dmfwc_public['cart_discounts']['descriptions'] = [];

		$fees = [];

		foreach( $by_discount as $discount_id => $amounts ) {
			$labels = $dmfwc_public['cart_discounts']['labels'][ $discount_id ] ?? [];
			$name   = !empty( $labels['title'] ) ? $labels['title'] : __( 'Discount', 'discount-master-for-woocommerce' );

			if( !isset( $fees[ $name ] ) ) {
				$fees[ $name ] = 0.0;
			}

			$fees[ $name ] += $amounts['fee'];

			if( !empty( $labels['description'] ) ) {
				$dmfwc_public['cart_discounts']['descriptions'][ sanitize_title( $name ) ] = $labels['description'];
			}
		}

		$dmfwc_public['cart_discounts']['fee_ids'] = array_map( 'sanitize_title', array_keys( $fees ) );

		WC()->session->set( 'dmfwc_public', $dmfwc_public );

		$this->you_saved_cache = null;

		foreach( $fees as $fee_name => $fee_amount ) {
			$cart->add_fee( $fee_name, -$fee_amount, false );
		}
	}

	/**
	 * Returns the cart's effective item tax rate as a fraction, so a figure that excludes tax can
	 * be converted to one that includes it and back again.
	 * Derived from item costs and item tax rather than from a rate lookup, so a cart mixing tax
	 * classes yields the cost-weighted average of those classes rather than whichever single rate
	 * happened to be read.
	 * Shipping is deliberately excluded from both sides of the ratio. A negative fee is taxed at
	 * the rate applying to the cart's items, not at a blend of items and shipping, so including an
	 * untaxed or differently-taxed shipping cost dilutes the divisor and makes the net fee larger
	 * than the amount the rule advertises - by more the larger the shipping cost is relative to the
	 * goods.
	 * Returns 0 when tax is off, the customer is VAT exempt or the cart is empty, at which point
	 * gross and net are the same figure.
	 *
	 * @param WC_Cart $cart The cart being calculated.
	 *
	 * @return float
	 */
	private function get_cart_tax_ratio( WC_Cart $cart ): float {
		$costs = (float) $cart->get_cart_contents_total();

		if( $costs <= 0.0 ) {
			return 0.0;
		}

		$taxes = (float) $cart->get_cart_contents_tax();

		return $taxes / $costs;
	}

	/**
	 * Appends the discount's customer-facing description to its fee amount as a tooltip.
	 * The fee's own label cell cannot carry it: both cart-totals.php and review-order.php print
	 * the name through esc_html(), so markup only survives in the amount cell this filter owns.
	 *
	 * @param string $fee_html The formatted fee amount.
	 * @param object $fee      The fee object, whose id is sanitize_title() of its name.
	 *
	 * @return string
	 */
	public function cart_totals_fee_html( string $fee_html, $fee ): string {
		if( empty( $fee->id ) ) {
			return $fee_html;
		}

		$dmfwc_public = WC()->session->get( 'dmfwc_public' );
		$fee_ids      = $dmfwc_public['cart_discounts']['fee_ids'] ?? [];

		if( !in_array( $fee->id, $fee_ids, true ) ) {
			return $fee_html;
		}

		$fee_html   .= $this->get_fee_price_suffix( $fee );
		$description = $dmfwc_public['cart_discounts']['descriptions'][ $fee->id ] ?? '';

		if( '' === $description ) {
			return $fee_html;
		}

		$allowed_html = DMFWC_Admin::get_allowed_description_html();

		return $fee_html . '<span class="dmfwc-fee-info" tabindex="0" role="note" aria-label="' . esc_attr( wp_strip_all_tags( $description ) ) . '"><span class="dmfwc-fee-info-tip">' . wp_kses( $description, $allowed_html ) . '</span></span>';
	}

	/**
	 * States the fee amount in both tax units, so the row agrees with the rule that produced it.
	 * On a store displaying prices excluding tax a cart-total rule advertising 10 shows its net 8.47
	 * in the fee row, with nothing to say the missing 1.53 arrives in the tax row below. This appends
	 * "(-10.00 incl. VAT)" and closes that gap. On a tax-inclusive store the row already reads -10.00
	 * and the net is the figure worth stating, so the default suffix flips to "(-8.47 excl. VAT)".
	 * WooCommerce has a setting of this shape already - Price display suffix, under Settings > Tax -
	 * and the same two placeholders are honoured here, but the value is read from this plugin's own
	 * option: the core one applies store-wide to every product price, so a merchant enabling it for
	 * the cart would be changing the shop as well.
	 * The suffix is skipped when the fee bears no tax, where both units are the same figure, and when
	 * a custom text carries neither placeholder - a bare "incl. VAT" appended to a net fee would state
	 * the opposite of the truth.
	 *
	 * @param object $fee The fee object, carrying its net total and the tax on it.
	 *
	 * @return string
	 */
	private function get_fee_price_suffix( $fee ): string {
		if( !wc_tax_enabled() ) {
			return '';
		}

		if( empty( get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_fee_tax_suffix_activated', 0 ) ) ) {
			return '';
		}

		$net = (float) $fee->total;
		$tax = (float) $fee->tax;

		if( 0.0 === round( $tax, wc_get_price_decimals() ) ) {
			return '';
		}

		$suffix = (string) get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_fee_tax_suffix_custom_text', '' );

		if( '' === $suffix ) {
			$suffix = $this->get_default_fee_tax_suffix();
		}

		if( false === strpos( $suffix, '{price_including_tax}' ) && false === strpos( $suffix, '{price_excluding_tax}' ) ) {
			return '';
		}

		$replacements = [
			'{price_including_tax}' => wc_price( $net + $tax ),
			'{price_excluding_tax}' => wc_price( $net ),
		];

		return str_replace( array_keys( $replacements ), array_values( $replacements ), ' <small class="woocommerce-price-suffix">' . wp_kses_post( $suffix ) . '</small>' );
	}

	/**
	 * Builds the suffix template used when the merchant has not written one.
	 * Always names the unit the row is not already showing, since repeating the figure beside itself
	 * tells the customer nothing. The tax word comes from WooCommerce rather than a hardcoded "VAT",
	 * so a store outside the VAT countries reads "Tax".
	 *
	 * @return string
	 */
	private function get_default_fee_tax_suffix(): string {
		if( WC()->cart->display_prices_including_tax() ) {
			/* translators: %s: the store's tax label, e.g. VAT. */
			return '({price_excluding_tax} ' . sprintf( __( 'excl. %s', 'discount-master-for-woocommerce' ), WC()->countries->tax_or_vat() ) . ')';
		}

		/* translators: %s: the store's tax label, e.g. VAT. */
		return '({price_including_tax} ' . sprintf( __( 'incl. %s', 'discount-master-for-woocommerce' ), WC()->countries->tax_or_vat() ) . ')';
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
	 * @param WC_Product|null $product Optional. The product being priced. On a product page, a
	 *                                 product other than the one viewed (related products, upsells,
	 *                                 cross sells) follows the 'product_archives' switch. Without a
	 *                                 product, every price on a product page follows 'single_product'.
	 *
	 * @return bool Returns true if all visibility conditions for the
	 *              discount are satisfied; otherwise, returns false.
	 */
	public function check_discount_visibility( array $discount, ?WC_Product $product = null ): bool {
		if( !apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_check_extra_conditions', true, $discount ) ) {
			return false;
		}

		if( is_product() ) {
			$context = ( null === $product || $this->is_viewed_product( $product ) ) ? 'single_product' : 'product_archives';

			if( !$discount['visibility'][ $context ] ) {
				return false;
			}
		}
		
		if( is_shop() || is_product_taxonomy() ) {
			if( !$discount['visibility']['product_archives'] ) {
				return false;
			}
		}
		
		$store_api_page = $this->get_store_api_page();
		
		if( is_cart() || 'cart' === $store_api_page ) {
			if( !$discount['visibility']['cart'] ) {
				return false;
			}
		}
		
		if( is_checkout() || 'checkout' === $store_api_page ) {
			if( !$discount['visibility']['checkout'] ) {
				return false;
			}
		}
		
		return true;
	}

	/**
	 * Tells whether a product is the one the current product page shows.
	 *
	 * The viewed product, its variations and the children of a viewed grouped product count.
	 * Related products, upsells and cross sells on the page do not.
	 *
	 * @param WC_Product $product The product being priced.
	 *
	 * @return bool True when the product belongs to the queried product.
	 */
	private function is_viewed_product( WC_Product $product ): bool {
		$viewed_id = get_queried_object_id();

		if( $viewed_id === $product->get_id() || $viewed_id === $product->get_parent_id() ) {
			return true;
		}

		$viewed = wc_get_product( $viewed_id );

		return $viewed instanceof WC_Product && $viewed->is_type( 'grouped' ) && in_array( $product->get_id(), array_map( 'absint', $viewed->get_children() ), true );
	}

	/**
	 * Tells which page a Store API request comes from.
	 *
	 * The Cart and Checkout blocks price the cart through the Store API, where is_cart() and
	 * is_checkout() are false. The checkout route is the checkout; any other Store API call is
	 * placed by the page in the referrer, so a mini cart on a shop page counts as neither.
	 *
	 * @return string 'cart', 'checkout', or an empty string outside the Store API or elsewhere.
	 */
	private function get_store_api_page(): string {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitised by sanitize_text_field() after decoding; it must run after rawurldecode() because it strips %XX octets.
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( rawurldecode( wp_unslash( $_SERVER['REQUEST_URI'] ) ) ) : '';
		
		if( !preg_match( '#/wc/store(/|\?|$)#', $request_uri ) ) {
			return '';
		}
		
		if( preg_match( '#/wc/store(/v\d+)?/checkout#', $request_uri ) ) {
			return 'checkout';
		}
		
		$referer = wp_get_raw_referer();
		
		if( !$referer ) {
			return '';
		}
		
		if( !isset( $this->referer_pages[ $referer ] ) ) {
			$this->referer_pages[ $referer ] = '';
			$referer_page                    = url_to_postid( $referer );
			
			foreach( [ 'cart', 'checkout' ] as $page ) {
				if( $referer_page > 0 && wc_get_page_id( $page ) === $referer_page ) {
					$this->referer_pages[ $referer ] = $page;
				}
			}
		}
		
		return $this->referer_pages[ $referer ];
	}
	
	/**
	 * Displays the "You Saved" information block on the cart totals section
	 * directly above the order total, if the related feature is activated and
	 * savings are calculated.
	 * @return void Returns nothing if the function is executed in the admin
	 *              area or if the "You Saved" feature is deactivated or
	 *              savings are empty.
	 */
	public function cart_totals_before_order_total() {
		if( is_admin() ) {
			return;
		}
		
		$display_settings = $this->get_display_settings();
		
		if( !$display_settings['you_saved_activated'] ) {
			return;
		}
		
		$dmfwc_you_saved = $this->calculate_displayed_savings();
		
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
		
		if( empty( $this->get_active_discounts() ) ) {
			return $order_total_html;
		}
		
		$dmfwc_public = WC()->session->get( 'dmfwc_public' );
		
		if( empty( $dmfwc_public['applied'] ) ) {
			return $order_total_html;
		}
		
		$gross_savings = $this->calculate_gross_savings();

		if( $gross_savings <= 0.0 ) {
			return $order_total_html;
		}

		$cart_total = WC()->cart->get_total( 'edit' );

		return wc_format_sale_price( $cart_total + $gross_savings, $cart_total );
	}
	
	/**
	 * Adds the "You Saved" information block to the review order section
	 * directly above the order total, if the corresponding feature is enabled
	 * and savings are successfully calculated.
	 * @return void Does not return anything if executed in the admin area,
	 *              the "You Saved" feature is disabled, or savings are not
	 *              available.
	 */
	public function review_order_before_order_total() {
		if( is_admin() ) {
			return;
		}
		
		$display_settings = $this->get_display_settings();
		
		if( !$display_settings['you_saved_activated'] ) {
			return;
		}
		
		$dmfwc_you_saved = $this->calculate_displayed_savings();
		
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
	/**
	 * Sums the savings that came from per-product price reductions only.
	 * Kept separate from the cart-level figures because the two land in different places on
	 * screen: product savings are already baked into the cart subtotal, while cart-level
	 * discounts are a fee line of their own and leave the subtotal untouched.
	 * A free gift line counts at its full shelf price, the same figure persist_item_savings()
	 * stores on the order. Rules never discount a gift line, so it has no products entry.
	 *
	 * @return float
	 */
	private function calculate_product_savings(): float {
		$dmfwc_public = WC()->session->get( 'dmfwc_public' );
		$savings      = 0.0;

		foreach( (array) ( $dmfwc_public['products'] ?? [] ) as $product ) {
			if( !empty( $product['discounted_price'] ) ) {
				$price   = '' !== (string) ( $product['sale_price'] ?? '' ) ? $product['sale_price'] : $product['original_price'];
				$savings += ( $price - $product['discounted_price'] ) * $product['quantity'];
			}
		}

		if( null === WC()->cart ) {
			return (float) $savings;
		}

		foreach( WC()->cart->get_cart() as $cart_item ) {
			if( empty( $cart_item['dmfwc_free_gift'] ) || !isset( $cart_item['data'] ) || !$cart_item['data'] instanceof WC_Product ) {
				continue;
			}

			$sale_price = DMFWC_Catalog_Price::get_active_sale_price( $cart_item['data'] );
			$shelf      = '' === $sale_price ? $cart_item['data']->get_regular_price() : $sale_price;
			$savings   += max( 0.0, ( (float) $shelf * (int) $cart_item['quantity'] ) - (float) ( $cart_item['line_subtotal'] ?? 0.0 ) );
		}

		return (float) $savings;
	}

	/**
	 * Sums the same per-product savings as calculate_product_savings(), including tax.
	 * Each line is priced the way WooCommerce prices it: the line at its shelf price, taxed and
	 * rounded per line by wc_get_price_including_tax(), less what the line actually costs
	 * including its tax. Grossing the net figure up by one blended rate instead drifts by a cent
	 * or two, because the cart's own tax is rounded per line before any rate can be read off it.
	 * The line subtotal is read rather than the line total so a coupon's share is not counted.
	 *
	 * @param bool $including_tax False to sum the savings without tax, for a cart shown without tax.
	 *
	 * @return float
	 */
	private function calculate_gross_product_savings( bool $including_tax = true ): float {
		if( null === WC()->cart ) {
			return 0.0;
		}

		$dmfwc_public = WC()->session->get( 'dmfwc_public' );
		$products     = (array) ( $dmfwc_public['products'] ?? [] );
		$savings      = 0.0;

		foreach( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
			if( !isset( $cart_item['data'] ) || !$cart_item['data'] instanceof WC_Product ) {
				continue;
			}

			if( !empty( $cart_item['dmfwc_free_gift'] ) ) {
				$sale_price = DMFWC_Catalog_Price::get_active_sale_price( $cart_item['data'] );
				$shelf      = '' === $sale_price ? $cart_item['data']->get_regular_price() : $sale_price;
			} elseif( !empty( $products[ $cart_item_key ]['discounted_price'] ) ) {
				$product = $products[ $cart_item_key ];
				$shelf   = '' !== (string) ( $product['sale_price'] ?? '' ) ? $product['sale_price'] : $product['original_price'];
			} else {
				continue;
			}

			$args     = [ 'price' => (float) $shelf, 'qty' => (int) $cart_item['quantity'] ];
			$regular  = $including_tax ? wc_get_price_including_tax( $cart_item['data'], $args ) : wc_get_price_excluding_tax( $cart_item['data'], $args );
			$charged  = (float) ( $cart_item['line_subtotal'] ?? 0.0 ) + ( $including_tax ? (float) ( $cart_item['line_subtotal_tax'] ?? 0.0 ) : 0.0 );
			$charged  = $including_tax ? $charged : round( $charged, wc_get_price_decimals() );
			$savings += max( 0.0, $regular - $charged );
		}

		return (float) $savings;
	}

	/**
	 * Records what this plugin's cart discount fees took off the grand total, tax included.
	 * Also records the same without tax, for a cart shown without tax.
	 * Runs on woocommerce_after_calculate_totals, the first point WooCommerce has set each fee's
	 * tax. The fees themselves are not kept in the session, so the figure is stored for the
	 * display callbacks, which can run on a request that never calculates the cart.
	 *
	 * @param WC_Cart $cart The cart that was calculated.
	 *
	 * @return void
	 */
	public function record_cart_discount_gross( WC_Cart $cart ): void {
		if( null === WC()->session ) {
			return;
		}

		$dmfwc_public = WC()->session->get( 'dmfwc_public' );

		if( empty( $dmfwc_public['cart_discounts'] ) ) {
			return;
		}

		$fee_ids = (array) ( $dmfwc_public['cart_discounts']['fee_ids'] ?? [] );
		$gross   = 0.0;
		$net     = 0.0;

		foreach( $cart->get_fees() as $fee ) {
			if( in_array( $fee->id, $fee_ids, true ) ) {
				$gross -= (float) $fee->total + (float) $fee->tax;
				$net   -= (float) $fee->total;
			}
		}

		$dmfwc_public['cart_discounts']['gross'] = max( 0.0, $gross );
		$dmfwc_public['cart_discounts']['net']   = max( 0.0, $net );

		WC()->session->set( 'dmfwc_public', $dmfwc_public );
	}

	/**
	 * Sums the savings in the same unit as the grand total, for the struck-through "was" price and,
	 * when the cart is shown with tax, for the "You Saved" row, so the two figures agree.
	 * dmfwc_calculate_you_saved() answers a different question and cannot be reused here: it
	 * reports each saving in the unit the customer was quoted, so a rule taking 10 off the
	 * subtotal reports 10 even though the grand total falls by 10 plus the tax on it. Adding
	 * that figure to the grand total produces a "was" price the cart never charged.
	 * Both parts are the exact amounts WooCommerce charged less, rounded the way it rounds them:
	 * the product lines from calculate_gross_product_savings(), the cart discounts from the
	 * fee totals and fee tax record_cart_discount_gross() stored.
	 *
	 * @return float
	 */
	private function calculate_gross_savings(): float {
		$dmfwc_public = WC()->session->get( 'dmfwc_public' );

		return $this->calculate_gross_product_savings() + (float) ( $dmfwc_public['cart_discounts']['gross'] ?? 0.0 );
	}

	/**
	 * Sums the savings for the "You Saved" row in the unit the cart shows its rows in: with tax
	 * when the cart is shown with tax, as calculate_gross_savings() does, and without it otherwise,
	 * so the row matches the Subtotal and the line prices next to it. The struck-through total
	 * keeps calculate_gross_savings(), because the Total row always includes tax.
	 * A session recorded before the net figure existed falls back to the gross one.
	 *
	 * @return float
	 */
	private function calculate_displayed_savings(): float {
		if( null === WC()->cart || WC()->cart->display_prices_including_tax() ) {
			return $this->calculate_gross_savings();
		}

		$dmfwc_public   = WC()->session->get( 'dmfwc_public' );
		$cart_discounts = (array) ( $dmfwc_public['cart_discounts'] ?? [] );

		return $this->calculate_gross_product_savings( false ) + (float) ( $cart_discounts['net'] ?? $cart_discounts['gross'] ?? 0.0 );
	}

	/**
	 * Sums what a free-shipping or flat-rate rule took off the shipping on an order.
	 *
	 * Neither savings figure could see this before: both are built from the dmfwc_public session
	 * record, which holds product prices and cart-level fee amounts, and the shipping actions are
	 * applied on woocommerce_package_rates instead - so an order whose only discount was on
	 * shipping stored a saving of zero however much the rate had cost.
	 *
	 * The figure is read off the order rather than the session because the session knows which
	 * rules matched, not which rate the customer finally chose. Both callbacks record the original
	 * cost on the rate before overwriting it, and WooCommerce copies rate meta onto the order's
	 * shipping line, so the order carries the only surviving record of what would have been paid.
	 * Rates neither rule touched have no meta at all, so nothing is invented.
	 *
	 * The saving is the original cost minus what the line actually charges, rather than the
	 * recorded cost outright. Free shipping ends at zero and so is unchanged by that, but a flat
	 * rate still charges something, and both rules can land on one rate in a single request - flat
	 * pricing it and free then waiving it. Reading the flat meta as the original in that case and
	 * subtracting the final total counts the whole reduction exactly once.
	 *
	 * Pro's partial shipping actions keep their own accounting and are not read here.
	 *
	 * @param WC_Order $order    The order being written to.
	 * @param bool     $with_tax Whether to include the tax saved along with the cost. True for the
	 *                           grand-total figure, false for the before-tax revenue figure.
	 *
	 * @return float
	 */
	private function calculate_shipping_savings( WC_Order $order, bool $with_tax ): float {
		$savings = 0.0;

		foreach( $order->get_items( 'shipping' ) as $item ) {
			$flat_cost = (float) $item->get_meta( '_dmfwc_flat_shipping' );
			$is_flat   = ( $flat_cost > 0.0 );
			$original  = $is_flat ? $flat_cost : (float) $item->get_meta( '_dmfwc_free_shipping' );

			if( $original <= 0.0 ) {
				continue;
			}

			$saved = $original - (float) $item->get_total();

			if( $with_tax ) {
				$tax_key = $is_flat ? '_dmfwc_flat_shipping_tax' : '_dmfwc_free_shipping_tax';
				$saved  += (float) $item->get_meta( $tax_key ) - (float) $item->get_total_tax();
			}

			if( $saved > 0.0 ) {
				$savings += $saved;
			}
		}

		return $savings;
	}

	/**
	 * Totals what the customer saved on the current cart, for the _dmfwc_you_saved order meta that
	 * feeds the confirmation email, the admin order screen and the savings reports.
	 *
	 * Each saving is reported in the unit the customer was quoted, so a rule taking 10 off the
	 * subtotal contributes 10 regardless of the tax that follows it - the revenue the merchant gave
	 * up, before tax. calculate_gross_savings() answers the question the cart display asks instead:
	 * the struck-through "was" price uses it, and so does the "You Saved" row through
	 * calculate_displayed_savings() when the cart is shown with tax. Memoized per request
	 * and filterable via dmfwc_calculate_you_saved.
	 *
	 * @return float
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
		
		$dmfwc_you_saved += $this->calculate_product_savings();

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
		
		if( empty( $this->get_active_discounts() ) ) {
			return $cart_subtotal;
		}
		
		$dmfwc_public = WC()->session->get( 'dmfwc_public' );
		
		if( empty( $dmfwc_public['applied'] ) ) {
			return $cart_subtotal;
		}
		
		$product_savings = $this->calculate_product_savings();

		if( $product_savings <= 0.0 ) {
			return $cart_subtotal;
		}

		$including_tax = $cart->display_prices_including_tax();
		$tax_label     = preg_match( '#<small class="tax_label">.*?</small>#s', $cart_subtotal, $matches ) ? ' ' . $matches[0] : '';
		$cart_subtotal = (float) $cart->get_subtotal( 'edit' );

		if( $including_tax ) {
			$cart_subtotal += (float) $cart->get_subtotal_tax( 'edit' );
		}

		return wc_format_sale_price( $cart_subtotal + $this->calculate_gross_product_savings( $including_tax ), $cart_subtotal ) . $tax_label;
	}

	/**
	 * Boots the Cart and Checkout block integration.
	 *
	 * The three display features above are bound to classic template hooks that the blocks never
	 * fire, so a store running the block-based cart or checkout saw none of them. The integration
	 * republishes the same figures through the Store API and draws them with the blocks' own
	 * totals components.
	 *
	 * The class is required here rather than in DMFWC::load_dependencies() because it implements
	 * IntegrationInterface, which only exists once WooCommerce Blocks has booted - declaring a
	 * class against a missing interface is a fatal error. The Cart and Checkout blocks always get
	 * the integration, because they also draw the spend more message, which is a setting on each
	 * rule, and the rules cannot be read this early. The Mini Cart only gets it when one of the
	 * three features is on, since it draws nothing else and its script watches the whole page.
	 * @return void
	 */
	public function register_blocks_integration(): void {
		$display_settings = $this->get_display_settings();

		require_once DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'includes/class-' . DMFWC::$DMFWC_PLUGIN_SLUG . '-blocks-integration.php';

		DMFWC_Blocks_Integration::register( !empty( $display_settings['you_saved_activated'] ) || !empty( $display_settings['cross_total_activated'] ) || !empty( $display_settings['cross_subtotal_activated'] ) );
	}

	/**
	 * Reports the savings figures the Cart and Checkout blocks draw their rows from.
	 *
	 * The three amounts mirror what the classic templates print, and each one repeats the guards
	 * its classic counterpart applies so the two checkouts agree: cart_totals_before_order_total()
	 * asks only whether the feature is on and something was saved, while
	 * cart_totals_order_total_html() and cart_subtotal() additionally require a rule to have
	 * actually fired on this cart.
	 *
	 * Amounts leave in the currency's minor unit, matching the rest of the Store API totals, so the
	 * block can pass them straight to its own price components. The subtotal figure follows the
	 * store's cart tax display setting, because the block prints its subtotal row in whichever unit
	 * that setting names and a struck-through "was" price in the other unit would contradict it.
	 *
	 * product_saved carries the same figure as you_saved with the cart-level discounts left out, for
	 * the Mini Cart. That block shows a subtotal and nothing else, and cart-level discounts are
	 * applied as fees, which no subtotal includes - quoting the gross figure there would name a
	 * saving the only number on screen cannot account for.
	 *
	 * spend_more_amount, spend_more_count and spend_more_text carry the spend more message, which
	 * does not depend on any of the three features or on a rule having applied. The text still
	 * holds {amount} or {count}, for the block to fill in, the amount formatted in the cart's
	 * currency. spend_more_count is the items left to add for a Cart quantity offer, else 0.
	 *
	 * rule_notes carries the customer-facing description of each cart-level rule currently in the
	 * cart, as plain text. The classic cart shows it as a tooltip on the fee row, which the blocks
	 * cannot carry, so the block script prints it as a line under the savings rows instead.
	 *
	 * shipping_savings carries, for each package, the chosen rate a free or flat shipping rule made
	 * cheaper: its name, the old and new cost and the rule name, which the classic cart appends to
	 * the shipping row label. It does not depend on the display settings, the same as the label.
	 *
	 * @return array{you_saved: int, product_saved: int, regular_subtotal: int, regular_total: int, label: string, spend_more_amount: int, spend_more_count: int, spend_more_text: string, rule_notes: string[], shipping_savings: array}
	 */
	public function get_blocks_savings_data(): array {
		$data = [
			'you_saved'         => 0,
			'product_saved'     => 0,
			'regular_subtotal'  => 0,
			'regular_total'     => 0,
			'label'             => '',
			'spend_more_amount' => 0,
			'spend_more_count'  => 0,
			'spend_more_text'   => '',
			'rule_notes'        => [],
			'shipping_savings'  => [],
		];

		if( is_admin() || empty( WC()->cart ) || empty( WC()->session ) ) {
			return $data;
		}

		$spend_more_offer = $this->get_spend_more_offer();

		if( null !== $spend_more_offer ) {
			$data['spend_more_amount'] = $this->to_minor_units( $this->get_spend_more_display_amount( $spend_more_offer ) );
			$data['spend_more_count']  = (int) $spend_more_offer['count'];
			$data['spend_more_text']   = $spend_more_offer['text'];
		}

		$display_settings = $this->get_display_settings();
		$gross_savings    = $this->calculate_gross_savings();
		$product_savings  = $this->calculate_product_savings();
		$round_savings    = (bool) get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_you_saved_round', false );
		$display_incl_tax = WC()->cart->display_prices_including_tax();

		if( $display_settings['you_saved_activated'] ) {
			$label = get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_you_saved_custom_text', '' );

			if( empty( $label ) ) {
				$label = __( 'You saved', 'discount-master-for-woocommerce' );
			}

			$data['label'] = (string) apply_filters( 'dmfwc_you_saved_custom_text', $label );

			$displayed_savings = $this->calculate_displayed_savings();

			if( $displayed_savings > 0.0 ) {
				if( $round_savings ) {
					$displayed_savings = round( $displayed_savings );
				}

				$data['you_saved'] = $this->to_minor_units( $displayed_savings );
			}

			if( $product_savings > 0.0 ) {
				$displayed_product_savings = $this->calculate_gross_product_savings( $display_incl_tax );

				if( $round_savings ) {
					$displayed_product_savings = round( $displayed_product_savings );
				}

				$data['product_saved'] = $this->to_minor_units( $displayed_product_savings );
			}
		}

		$dmfwc_public = WC()->session->get( 'dmfwc_public' );

		$data['rule_notes'] = $this->get_cart_rule_notes( (array) ( $dmfwc_public['cart_discounts']['descriptions'] ?? [] ) );

		$data['shipping_savings'] = $this->get_blocks_shipping_savings();

		if( empty( $this->get_active_discounts() ) || empty( $dmfwc_public['applied'] ) ) {
			return $data;
		}

		if( $display_settings['cross_total_activated'] && $gross_savings > 0.0 ) {
			$data['regular_total'] = $this->to_minor_units( (float) WC()->cart->get_total( 'edit' ) + $gross_savings );
		}

		if( $display_settings['cross_subtotal_activated'] && $product_savings > 0.0 ) {
			$subtotal                 = (float) WC()->cart->get_subtotal();

			if( $display_incl_tax ) {
				$subtotal += (float) WC()->cart->get_subtotal_tax();
			}

			$data['regular_subtotal'] = $this->to_minor_units( $subtotal + $this->calculate_gross_product_savings( $display_incl_tax ) );
		}

		return $data;
	}

	/**
	 * Lists the descriptions of the cart-level rules whose fee row is in the cart right now.
	 * The stored descriptions are only rewritten when fees are recalculated, so each is checked
	 * against the cart's fees rather than trusted.
	 *
	 * @param array $descriptions Rule descriptions keyed by fee ID.
	 *
	 * @return string[] Plain text descriptions, empty ones left out.
	 */
	private function get_cart_rule_notes( array $descriptions ): array {
		$notes = [];

		foreach( WC()->cart->get_fees() as $fee ) {
			$note = '';

			if( isset( $descriptions[ $fee->id ] ) ) {
				$text = preg_replace( '#<br\s*/?>|</(?:p|li)>#i', ' ', (string) $descriptions[ $fee->id ] );
				$note = trim( preg_replace( '/\s+/', ' ', html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES | ENT_HTML5, get_bloginfo( 'charset' ) ) ) );
			}

			if( '' !== $note ) {
				$notes[] = $note;
			}
		}

		return array_values( array_unique( $notes ) );
	}

	/**
	 * Lists the chosen shipping rates a free or flat shipping rule made cheaper, one per package,
	 * for the Cart and Checkout blocks. Reads the same rate meta as the classic label, through
	 * get_shipping_rate_saving(), so both show the same figures.
	 *
	 * Empty when the cart does not ship or hides shipping costs: WC_Cart::calculate_shipping()
	 * then returns early and leaves the packages of the last calculation in place.
	 *
	 * @return array<int, array{name: string, regular_price: int, price: int, rule: string}> Amounts
	 *         in the currency's minor unit, names as plain text.
	 */
	private function get_blocks_shipping_savings(): array {
		if( empty( WC()->customer ) || !WC()->cart->needs_shipping() || !WC()->cart->show_shipping() ) {
			return [];
		}

		$savings = [];
		$chosen  = (array) WC()->session->get( 'chosen_shipping_methods', [] );
		$charset = get_bloginfo( 'charset' );

		foreach( (array) WC()->shipping()->get_packages() as $package_key => $package ) {
			$rate_id = (string) ( $chosen[ $package_key ] ?? '' );
			$rate    = is_array( $package ) && is_array( $package['rates'] ?? null ) ? ( $package['rates'][ $rate_id ] ?? null ) : null;

			if( !( $rate instanceof WC_Shipping_Rate ) ) {
				continue;
			}

			$saving = $this->get_shipping_rate_saving( $rate );

			if( null === $saving ) {
				continue;
			}

			$savings[] = [
				'name'          => html_entity_decode( wp_strip_all_tags( $rate->get_label() ), ENT_QUOTES | ENT_HTML5, $charset ),
				'regular_price' => $this->to_minor_units( $saving['regular'] ),
				'price'         => $this->to_minor_units( $saving['price'] ),
				'rule'          => html_entity_decode( wp_strip_all_tags( $saving['rule'] ), ENT_QUOTES | ENT_HTML5, $charset ),
			];
		}

		/**
		 * Filters the shipping savings the Cart and Checkout blocks show, one line per entry.
		 *
		 * Not applied when the cart does not ship or hides shipping costs.
		 *
		 * @since 2.7.0
		 *
		 * @param array $savings Entries of name, regular_price and price (integers in the currency's
		 *                       minor unit) and rule, names as plain text.
		 */
		return (array) apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_blocks_shipping_savings', $savings );
	}

	/**
	 * Converts a money amount into the currency's minor unit, the form Store API totals take.
	 *
	 * @param float $amount The amount in the store currency.
	 *
	 * @return int The amount in the currency's minor unit.
	 */
	private function to_minor_units( float $amount ): int {
		return (int) round( $amount * ( 10 ** wc_get_price_decimals() ) );
	}

	/**
	 * Persists the "You Saved" total and the cart-level discount audit record onto the order.
	 *
	 * Shared by both checkout paths. Every write goes through the CRUD object rather than
	 * update_post_meta(): with HPOS enabled the order lives in wc_orders / wc_orders_meta, so a
	 * post-meta write would land in a table nothing reads back and every savings figure would come
	 * out empty. The data store routes this to whichever schema is active.
	 * Two figures are written because two audiences ask different questions. _dmfwc_you_saved holds
	 * the revenue the merchant gave up, before tax, and is what the reports and the admin order
	 * screen aggregate; _dmfwc_you_saved_gross holds the same savings in grand-total money, which is
	 * what the customer was shown at checkout and therefore what the confirmation email repeats.
	 *
	 * @param WC_Order $order The order to write to.
	 * @param bool     $save Whether to commit here. False when the caller saves the order itself
	 *                       immediately afterwards, as the Store API does.
	 *
	 * @return void
	 */
	private function persist_order_savings( WC_Order $order, bool $save ): void {
		if( !WC()->session ) {
			return;
		}

		$dmfwc_public = WC()->session->get( 'dmfwc_public' );

		if( empty( $dmfwc_public ) ) {
			$changed = DMFWC_Usage::record_applied_rules( $order, [] );

			foreach( [ '_dmfwc_you_saved', '_dmfwc_you_saved_gross', '_dmfwc_cart_applied_discounts', '_dmfwc_order_total_rows' ] as $meta_key ) {
				if( $order->meta_exists( $meta_key ) ) {
					$order->delete_meta_data( $meta_key );

					$changed = true;
				}
			}

			if( $changed && $save ) {
				$order->save();
			}

			return;
		}

		$order->update_meta_data( '_dmfwc_you_saved', $this->dmfwc_calculate_you_saved() + $this->calculate_shipping_savings( $order, false ) );

		if( WC()->cart instanceof WC_Cart ) {
			$order->update_meta_data( '_dmfwc_you_saved_gross', $this->calculate_gross_savings() + $this->calculate_shipping_savings( $order, true ) );
		}

		if( !empty( $dmfwc_public['cart_applied_discounts'] ) && is_array( $dmfwc_public['cart_applied_discounts'] ) ) {
			$order->update_meta_data( '_dmfwc_cart_applied_discounts', $dmfwc_public['cart_applied_discounts'] );
			$order->update_meta_data( '_dmfwc_order_total_rows', $this->build_order_total_rows( $dmfwc_public['cart_applied_discounts'] ) );
		} else {
			$order->delete_meta_data( '_dmfwc_cart_applied_discounts' );
			$order->delete_meta_data( '_dmfwc_order_total_rows' );
		}

		$applied_rules = $dmfwc_public['applied_rules'] ?? [];

		DMFWC_Usage::record_applied_rules( $order, is_array( $applied_rules ) ? $applied_rules : [] );

		if( $save ) {
			$order->save();
		}
	}

	/**
	 * Writes the savings meta during the classic (shortcode) checkout.
	 * Hooked to woocommerce_checkout_update_order_meta, which fires only from WC_Checkout.
	 *
	 * @param int   $order_id The ID of the order being created or updated.
	 * @param array $posted The posted data from the checkout process.
	 *
	 * @return void Returns nothing if executed in the admin area, if no related session
	 *              data is available, or if the order cannot be loaded.
	 */
	public function checkout_update_order_meta( int $order_id, array $posted ): void {
		if( is_admin() ) {
			return;
		}

		$order = wc_get_order( $order_id );

		if( !$order instanceof WC_Order ) {
			return;
		}

		$this->persist_order_savings( $order, true );
	}

	/**
	 * Writes the same savings meta during a Checkout-block / Store API checkout.
	 *
	 * woocommerce_checkout_update_order_meta has exactly one caller - WC_Checkout::create_order() -
	 * so it never fires for the block checkout, which is the default on new WooCommerce stores.
	 * Without this hook _dmfwc_you_saved is never written there and every savings figure reads zero.
	 * No save() call: the Store API commits the order itself immediately after this action.
	 *
	 * @param WC_Order $order The order the Store API is building.
	 *
	 * @return void
	 */
	public function store_api_checkout_update_order_meta( $order ): void {
		if( !$order instanceof WC_Order ) {
			return;
		}

		$this->persist_order_savings( $order, false );
	}
	
	/**
	 * Renders the per-cart-item discount label beneath the product title in the cart / checkout.
	 * Only appends the "Discount: ..." row when the discount's per-rule
	 * `visibility.action_as_cart_item_meta` toggle is ON.
	 *
	 * The label comes from get_discount_meta_label(), which returns an empty string when the
	 * rule hides it; the text was resolved from the rule's chosen source back when
	 * apply_product_discount() tagged the cart item.
	 *
	 * @param array $item_data Existing cart-item meta rows WooCommerce will render.
	 * @param array $cart_item The cart-item array; carries `dmfwc_applied_discounts` when
	 *                         apply_product_discount() tagged it during the current recalculation.
	 *
	 * @return array The item data array, possibly with extra discount rows appended.
	 */
	public function get_item_data( array $item_data, array $cart_item ): array {
		if( empty( $cart_item['dmfwc_applied_discounts'] ) || !is_array( $cart_item['dmfwc_applied_discounts'] ) ) {
			return $item_data;
		}
		
		$active_discounts = $this->get_active_discounts();
		
		foreach( $cart_item['dmfwc_applied_discounts'] as $discount_id => $label ) {
			$discount_id = (int) $discount_id;
			
			if( !isset( $active_discounts[ $discount_id ] ) ) {
				continue;
			}
			
			if( empty( $active_discounts[ $discount_id ]['visibility']['action_as_cart_item_meta'] ) ) {
				continue;
			}

			$meta_label = DMFWC_Helper::get_discount_meta_label( $active_discounts[ $discount_id ] );

			$item_data[] = [
				'key'     => $meta_label,
				'name'    => $meta_label,
				'value'   => wp_strip_all_tags( (string) $label ),
				'display' => '',
			];
		}

		return $item_data;
	}
	
	/**
	 * Persists applied-discount labels on the newly-created order line item.
	 * Always writes admin-only audit meta so the admin can see which discount fired for every order.
	 * Additionally writes a customer-visible meta entry when the per-discount
	 * `visibility.action_as_cart_item_meta` toggle is ON, keyed by the rule's own label.
	 *
	 * The key comes from get_discount_meta_key() rather than get_discount_meta_label(), because a
	 * rule that hides its label yields an empty label and add_metadata() silently discards any row
	 * whose key is empty. The sentinel key it returns instead is blanked again by
	 * order_item_display_meta_key() and display_item_meta() when the row is rendered.
	 *
	 * @param WC_Order_Item_Product $item The order line item being created.
	 * @param string                $cart_item_key The cart-item key the order item originated from.
	 * @param array                 $values The cart-item array at the moment of order creation.
	 * @param WC_Order              $order The order being created (unused but required by hook).
	 *
	 * @return void
	 */
	public function checkout_create_order_line_item( $item, $cart_item_key, $values, $order ): void {
		$this->persist_item_savings( $item, $values, (string) $cart_item_key );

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

			$item->add_meta_data( '_dmfwc_applied_discount_' . $discount_id, $label );

			if( $is_customer_visible ) {
				$item->add_meta_data( DMFWC_Helper::get_discount_meta_key( $active_discounts[ $discount_id ] ), $label );
			}
		}
	}

	/**
	 * Records how much this single line saved, on the line itself.
	 *
	 * Measured here rather than in apply_product_discount() because that method runs mid-pass: for a
	 * Pro free gift the engine first prices the line from its regular price and only then does Pro's
	 * dmfwc_product_discount_applied listener reset it to zero. Reading the product at order-creation
	 * time reads whatever survived the whole pass, so gifts record their full value and a line that
	 * several rules touched records the one reduction the customer actually got.
	 *
	 * Both tax bases are stored. wc_get_price_*_tax() resolve the store's "prices entered with tax"
	 * setting and the customer's rates, so neither figure depends on how the store is configured and
	 * the admin never has to guess which basis a stored number was written in.
	 *
	 * @param WC_Order_Item_Product $item The order line item being created.
	 * @param array                 $values The cart-item array at the moment of order creation.
	 * @param string                $cart_item_key The cart-item key, used to read the paid options extra
	 *                                             apply_product_discount() kept for this line.
	 *
	 * @return void
	 */
	private function persist_item_savings( $item, array $values, string $cart_item_key = '' ): void {
		if( empty( $values['dmfwc_applied_discounts'] ) && empty( $values['dmfwc_free_gift'] ) ) {
			return;
		}

		if( empty( $values['data'] ) || !$values['data'] instanceof WC_Product ) {
			return;
		}

		$product  = $values['data'];
		$quantity = (int) ( $values['quantity'] ?? 0 );

		if( $quantity < 1 ) {
			return;
		}

		$this->options_extras_paused = true;

		$sale_price     = DMFWC_Catalog_Price::get_active_sale_price( $product );
		$original_price = '' === $sale_price ? $product->get_regular_price() : $sale_price;

		$this->options_extras_paused = false;

		if( '' === $original_price || null === $original_price ) {
			return;
		}

		$original_price = (float) $original_price;
		$final_price    = (float) $product->get_price();

		$dmfwc_public = ( '' !== $cart_item_key && WC()->session ) ? WC()->session->get( 'dmfwc_public' ) : [];

		if( is_array( $dmfwc_public ) && isset( $dmfwc_public['products'][ $cart_item_key ]['options_extra'] ) ) {
			$original_price += (float) $dmfwc_public['products'][ $cart_item_key ]['options_extra'];
		}

		if( $final_price >= $original_price ) {
			return;
		}

		$saved_excluding_tax = wc_get_price_excluding_tax( $product, [ 'price' => $original_price, 'qty' => $quantity ] )
			- wc_get_price_excluding_tax( $product, [ 'price' => $final_price, 'qty' => $quantity ] );

		$saved_including_tax = wc_get_price_including_tax( $product, [ 'price' => $original_price, 'qty' => $quantity ] )
			- wc_get_price_including_tax( $product, [ 'price' => $final_price, 'qty' => $quantity ] );

		if( $saved_excluding_tax <= 0 ) {
			return;
		}

		$item->add_meta_data( '_dmfwc_item_saved', wc_format_decimal( $saved_excluding_tax, wc_get_price_decimals() ) );
		$item->add_meta_data( '_dmfwc_item_saved_incl_tax', wc_format_decimal( $saved_including_tax, wc_get_price_decimals() ) );
	}

	/**
	 * Blanks the sentinel key a hidden-label discount row is stored under.
	 *
	 * The row has to carry a non-empty key to survive add_metadata(), so the customer-facing
	 * label is removed here instead, at the last possible moment.
	 *
	 * @param string        $display_key The key WooCommerce is about to print.
	 * @param object        $meta The meta row being rendered.
	 * @param WC_Order_Item $item The line item the meta belongs to.
	 *
	 * @return string The label to print.
	 */
	public function order_item_display_meta_key( $display_key, $meta, $item ): string {
		if( DMFWC_Helper::HIDDEN_META_LABEL_KEY === (string) ( $meta->key ?? '' ) ) {
			return '';
		}

		return (string) $display_key;
	}

	/**
	 * Strips the orphaned label wc_display_item_meta() prints in front of our own hidden-label
	 * rows - the ones a discount with "Show the label" switched off stores.
	 *
	 * The colon lives in that function's own $args['label_after'], never in our data, so there
	 * is no element for CSS to target and no email client that would honour it if there were.
	 * Only the fragments belonging to our sentinel-keyed rows are rewritten: the exact string
	 * wc_display_item_meta() built for each one is reconstructed from the same arguments it
	 * used, so a blank label another plugin rendered on the same line item is left alone.
	 *
	 * @param string        $html The assembled meta list markup.
	 * @param WC_Order_Item $item The order item being rendered.
	 * @param array         $args The display arguments wc_display_item_meta() resolved.
	 *
	 * @return string
	 */
	public function display_item_meta( $html, $item, $args ): string {
		$html = (string) $html;

		if( '' === $html || !is_a( $item, 'WC_Order_Item' ) ) {
			return $html;
		}

		$label_before = (string) ( $args['label_before'] ?? '' );
		$label_after  = (string) ( $args['label_after'] ?? '' );

		if( '' === $label_before && '' === $label_after ) {
			return $html;
		}

		$autop = !empty( $args['autop'] );

		foreach( $item->get_formatted_meta_data() as $meta ) {
			if( DMFWC_Helper::HIDDEN_META_LABEL_KEY !== (string) ( $meta->key ?? '' ) ) {
				continue;
			}

			$value = $autop
				? wp_kses_post( $meta->display_value )
				: wp_kses_post( make_clickable( trim( $meta->display_value ) ) );

			$html = str_replace( $label_before . $label_after . $value, $value, $html );
		}

		return $html;
	}

	/**
	 * Freezes the order totals rows of the rules that applied, as they read at checkout.
	 *
	 * Only rules with "show on order" switched on get a row. The result is what
	 * get_order_item_totals() prints later, so turning a rule off or deleting it does not
	 * change an order that was already placed.
	 *
	 * @param array $applied Cart-level labels keyed by discount ID.
	 *
	 * @return array Rows keyed by discount ID, each with a "label" (no colon) and a "value".
	 */
	private function build_order_total_rows( array $applied ): array {
		$active_discounts = DMFWC_Helper::get_active_discounts();
		$rows             = [];

		foreach( $applied as $discount_id => $label ) {
			$discount_id = (int) $discount_id;

			if( empty( $active_discounts[ $discount_id ]['visibility']['action_as_order_meta'] ) ) {
				continue;
			}

			$rows[ $discount_id ] = [
				'label' => DMFWC_Helper::get_discount_meta_label( $active_discounts[ $discount_id ] ),
				'value' => (string) $label,
			];
		}

		return $rows;
	}

	/**
	 * Injects a "Discount: ..." row into the order totals table shown on the Thank You page,
	 * in the My Account order detail view, and in order emails - one row per cart-level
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
		
		$extra_rows = [];

		if( !$this->in_email_table ) {
			$you_saved = $this->get_order_you_saved( $order );

			if( !empty( $you_saved ) ) {
				$extra_rows['dmfwc_you_saved'] = [
					'label' => esc_html( $you_saved['label'] . ':' ),
					'value' => wp_kses_post( $you_saved['price'] ),
				];
			}
		}

		$applied = $order->get_meta( '_dmfwc_cart_applied_discounts' );

		if( empty( $applied ) || !is_array( $applied ) ) {
			return $this->insert_order_total_rows( $total_rows, $extra_rows );
		}

		$stored = $order->get_meta( '_dmfwc_order_total_rows' );

		if( is_array( $stored ) ) {
			foreach( $stored as $discount_id => $row ) {
				if( !is_array( $row ) || !isset( $row['value'] ) ) {
					continue;
				}
				
				$meta_label = (string) ( $row['label'] ?? '' );
				
				$extra_rows[ 'dmfwc_discount_' . (int) $discount_id ] = [
					'label' => ( '' === $meta_label ) ? '' : esc_html( $meta_label . ':' ),
					'value' => esc_html( (string) $row['value'] ),
				];
			}
		} else {
			$active_discounts = DMFWC_Helper::get_active_discounts();
			
			foreach( $applied as $discount_id => $label ) {
				$discount_id = (int) $discount_id;
				
				if( !isset( $active_discounts[ $discount_id ] ) ) {
					continue;
				}
				
				if( empty( $active_discounts[ $discount_id ]['visibility']['action_as_order_meta'] ) ) {
					continue;
				}
				
				$meta_label = DMFWC_Helper::get_discount_meta_label( $active_discounts[ $discount_id ] );
				
				$extra_rows[ 'dmfwc_discount_' . $discount_id ] = [
					'label' => ( '' === $meta_label ) ? '' : esc_html( $meta_label . ':' ),
					'value' => esc_html( (string) $label ),
				];
			}
		}
		
		return $this->insert_order_total_rows( $total_rows, $extra_rows );
	}

	/**
	 * Inserts extra rows before the order_total row, or appends them when there is none.
	 *
	 * @param array $total_rows Existing totals rows.
	 * @param array $extra_rows Rows to add.
	 *
	 * @return array The merged rows.
	 */
	private function insert_order_total_rows( array $total_rows, array $extra_rows ): array {
		if( empty( $extra_rows ) ) {
			return $total_rows;
		}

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
		
		if( !empty( $dmfwc_public['products'][ $cart_item_key ] ) ) {
			$current_price    = '' !== (string) ( $dmfwc_public['products'][ $cart_item_key ]['sale_price'] ?? '' ) ? $dmfwc_public['products'][ $cart_item_key ]['sale_price'] : $dmfwc_public['products'][ $cart_item_key ]['original_price'];
			$discounted_price = $dmfwc_public['products'][ $cart_item_key ]['discounted_price'] ?? '';

			if( '' !== $discounted_price ) {
				if( round( (float) $current_price, wc_get_price_decimals() ) !== round( (float) $discounted_price, wc_get_price_decimals() ) ) {
					$price_html = wc_format_sale_price( $this->get_cart_display_price( $cart_item, (float) $current_price, 1 ), $this->get_cart_display_price( $cart_item, (float) $discounted_price, 1 ) );
				} else {
					$price_html = wc_price( $this->get_cart_display_price( $cart_item, (float) $current_price, 1 ) );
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
		
		if( !empty( $dmfwc_public['products'][ $cart_item_key ] ) ) {
			$current_price    = '' !== (string) ( $dmfwc_public['products'][ $cart_item_key ]['sale_price'] ?? '' ) ? $dmfwc_public['products'][ $cart_item_key ]['sale_price'] : $dmfwc_public['products'][ $cart_item_key ]['original_price'];
			$discounted_price = $dmfwc_public['products'][ $cart_item_key ]['discounted_price'] ?? '';

			if( '' !== $discounted_price && round( (float) $current_price, wc_get_price_decimals() ) !== round( (float) $discounted_price, wc_get_price_decimals() ) ) {
				$quantity = (int) $cart_item['quantity'];
				$tax_label = preg_match( '#<small class="tax_label">.*?</small>#s', $product_subtotal, $matches ) ? ' ' . $matches[0] : '';

				$product_subtotal = wc_format_sale_price( $this->get_cart_display_price( $cart_item, (float) $current_price, $quantity ), $this->get_cart_display_price( $cart_item, (float) $discounted_price, $quantity ) ) . $tax_label;
			}
		}
		
		return apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_cart_item_subtotal', $product_subtotal, $cart_item, $cart_item_key );
	}

	/**
	 * Converts a cart line price the way WooCommerce does for 'Display prices during cart and checkout',
	 * so a discounted line shows the same tax treatment as every other line and as the totals.
	 *
	 * @param array $cart_item The cart item, whose product decides the tax class.
	 * @param float $price     The unit price as entered in the shop, before any tax conversion.
	 * @param int   $quantity  The number of units.
	 *
	 * @return float The price for display.
	 */
	private function get_cart_display_price( array $cart_item, float $price, int $quantity ): float {
		if( empty( $cart_item['data'] ) || !$cart_item['data'] instanceof WC_Product || null === WC()->cart ) {
			return $price * $quantity;
		}

		$args = [ 'price' => $price, 'qty' => $quantity ];

		if( WC()->cart->display_prices_including_tax() ) {
			return (float) wc_get_price_including_tax( $cart_item['data'], $args );
		}

		return (float) wc_get_price_excluding_tax( $cart_item['data'], $args );
	}
	
	/**
	 * Modifies the price HTML of a product based on any active discounts and their
	 * respective conditions and actions.
	 *
	 * The cascade is DMFWC_Catalog_Price's, which is the same registry walk apply_product_discount()
	 * runs, so the figure quoted here is the figure the cart goes on to charge. This method used to
	 * own a second implementation covering product-fixed and product-percentage only, and it summed
	 * every matching rule rather than letting the last one win - two rules on one product advertised
	 * a deeper price than the cart would honour, and tiered and BOGO rules were quoted at full price.
	 *
	 * The base is the sale price when one is set, falling back to the regular price and then to the
	 * product's own current price, which is the only figure a variable or grouped parent carries.
	 * Reading get_regular_price() alone had a 10% rule advertise 28.80 on a 32/26 product while the
	 * cart charged 23.40; parsing the figure back out of the formatted HTML, which is what the
	 * fallback used to do, read 1 out of a price of 1,299.00 on any store with a thousands separator.
	 *
	 * Both figures are converted with wc_get_price_to_display() before rendering, so the row honours
	 * woocommerce_tax_display_shop the way WooCommerce's own price HTML does. The raw prices this
	 * replaced were ex-tax numbers sitting in a column of tax-inclusive ones.
	 *
	 * @param string     $price_html The original HTML representation of the product price.
	 * @param WC_Product $product The product object whose price information is being processed.
	 *
	 * @return string The updated HTML representation of the product price, potentially adjusted
	 *                for discounts, or the original price HTML if no conditions are met.
	 */
	public function get_price_html( string $price_html, WC_Product $product ): string {
		if( $this->is_admin_request() ) {
			return $price_html;
		}

		if( empty( $this->get_active_discounts() ) && !DMFWC_Omnibus::is_active() ) {
			return $price_html;
		}

		$base_price = DMFWC_Catalog_Price::get_base_price( $product );

		if( empty( $this->get_active_discounts() ) ) {
			return DMFWC_Omnibus::filter_price_html( $price_html, $product, $base_price, null );
		}

		if( $product instanceof WC_Product_Variable || $product->is_type( 'grouped' ) ) {
			$range_html = $this->get_variable_price_range_html( $price_html, $product );

			if( null !== $range_html ) {
				if( $range_html !== $price_html ) {
					$price_html = apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_get_price_html', $range_html, $product );
				}

				return DMFWC_Omnibus::filter_price_html( $price_html, $product, $base_price, null );
			}
		}

		$new_price = DMFWC_Catalog_Price::get_display_price( $product, $base_price );

		if( null === $new_price ) {
			return DMFWC_Omnibus::filter_price_html( $price_html, $product, $base_price, null );
		}

		$price_html = wc_format_sale_price(
			(float) wc_get_price_to_display( $product, [ 'price' => $base_price ] ),
			(float) wc_get_price_to_display( $product, [ 'price' => $new_price ] )
		) . $product->get_price_suffix( $new_price );

		$price_html = apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_get_price_html', $price_html, $product );

		return DMFWC_Omnibus::filter_price_html( $price_html, $product, $base_price, $new_price );
	}

	/**
	 * Builds a variable or grouped product's shop price from each child's own discounted price.
	 *
	 * Each variation is priced by DMFWC_Catalog_Price, as available_variation() prices it, so the
	 * range matches the cart. A grouped product's children are the visible products in the group
	 * that have a price, as WC_Product_Grouped::get_price_html() picks them. One price is shown when
	 * every child ends on the same figure, a range otherwise. The loop shares the Omnibus note's cap
	 * (dmfwc_omnibus_max_variations) so an archive page stays cheap.
	 *
	 * @param string     $price_html The price HTML WooCommerce built.
	 * @param WC_Product $product    The variable or grouped product.
	 *
	 * @return string|null The new price HTML, $price_html unchanged when no rule moves any child,
	 *                     or null when the product has more children than the cap.
	 */
	private function get_variable_price_range_html( string $price_html, WC_Product $product ): ?string {
		$grouped  = $product->is_type( 'grouped' );
		$children = $grouped ? array_filter( array_map( 'absint', $product->get_children() ) ) : $product->get_visible_children();

		/** This filter is documented in includes/class-dmfwc-omnibus.php */
		$max = (int) apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_omnibus_max_variations', DMFWC_Omnibus::MAX_VARIATIONS, $product );

		if( count( $children ) > $max ) {
			return null;
		}

		_prime_post_caches( $children, false, false );
		update_meta_cache( 'post', $children );

		$moved = false;
		$bases = [];
		$news  = [];

		foreach( $children as $child_id ) {
			$variation = wc_get_product( $child_id );

			if( !$variation instanceof WC_Product ) {
				continue;
			}

			if( $grouped ? ( !wc_products_array_filter_visible_grouped( $variation ) || '' === $variation->get_price() ) : !$variation->is_purchasable() ) {
				continue;
			}

			$base_price = DMFWC_Catalog_Price::get_base_price( $variation );
			$new_price  = DMFWC_Catalog_Price::get_display_price( $variation, $base_price );

			if( null !== $new_price ) {
				$moved = true;
			}

			$bases[] = (float) wc_get_price_to_display( $variation, [ 'price' => $base_price ] );
			$news[]  = (float) wc_get_price_to_display( $variation, [ 'price' => null === $new_price ? $base_price : $new_price ] );
		}

		if( !$moved ) {
			return $price_html;
		}

		$min_new = min( $news );
		$max_new = max( $news );

		if( wc_format_decimal( $min_new, wc_get_price_decimals() ) !== wc_format_decimal( $max_new, wc_get_price_decimals() ) ) {
			return wc_format_price_range( $min_new, $max_new ) . $product->get_price_suffix();
		}

		if( wc_format_decimal( min( $bases ), wc_get_price_decimals() ) === wc_format_decimal( max( $bases ), wc_get_price_decimals() ) ) {
			return wc_format_sale_price( min( $bases ), $min_new ) . $product->get_price_suffix();
		}

		return wc_price( $min_new ) . $product->get_price_suffix();
	}

	/**
	 * Puts the discounted price into the product's structured data (JSON-LD) offer.
	 *
	 * Google compares the price in the structured data with the price on the page, and WooCommerce
	 * builds the offer from the stored prices. Each product is priced the way get_price_html() and
	 * available_variation() price it, through DMFWC_Catalog_Price::get_display_price() and
	 * wc_get_price_to_display(), so the figures follow the same tax display and currency as the page.
	 *
	 * A simple product, or a variation picked through the URL, gets the new price in price and in
	 * every current price entry of priceSpecification. When WooCommerce gave no ListPrice entry and the
	 * old price is higher, the old price is added as one, because the page shows it struck through. A
	 * variable product gets lowPrice and highPrice from its variations, capped by
	 * dmfwc_omnibus_max_variations like the shop range. Grouped products and offers no rule moves are
	 * left as WooCommerce built them.
	 *
	 * @param mixed $markup_offer The offer WooCommerce built.
	 * @param mixed $product      The product of the page. For a variation picked through the URL this is still the parent.
	 *
	 * @return mixed The offer, with the discounted price when a rule moves it.
	 */
	public function structured_data_product_offer( $markup_offer, $product ) {
		if( !is_array( $markup_offer ) || !$product instanceof WC_Product || $product->is_type( 'grouped' ) ) {
			return $markup_offer;
		}

		if( $this->is_admin_request() || empty( $this->get_active_discounts() ) ) {
			return $markup_offer;
		}

		$products = [ $product ];

		if( $product instanceof WC_Product_Variable ) {
			$offer_url = (string) ( $markup_offer['url'] ?? '' );

			if( 'Offer' === ( $markup_offer['@type'] ?? '' ) && '' !== $offer_url && $offer_url !== $product->get_permalink() ) {
				$products = [];
				$children = $product->get_children();

				_prime_post_caches( $children, false );

				foreach( $children as $child_id ) {
					$variation = wc_get_product( $child_id );

					if( $variation instanceof WC_Product && $variation->get_permalink() === $offer_url ) {
						$products = [ $variation ];
						break;
					}
				}

				if( empty( $products ) ) {
					return $markup_offer;
				}
			} else {
				$children = $product->get_visible_children();

				/** This filter is documented in includes/class-dmfwc-omnibus.php */
				$max = (int) apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_omnibus_max_variations', DMFWC_Omnibus::MAX_VARIATIONS, $product );

				if( count( $children ) > $max ) {
					return $markup_offer;
				}

				_prime_post_caches( $children, false );

				$products = [];

				foreach( $children as $child_id ) {
					$variation = wc_get_product( $child_id );

					if( $variation instanceof WC_Product && $variation->is_purchasable() ) {
						$products[] = $variation;
					}
				}
			}
		}

		$moved  = false;
		$prices = [];

		foreach( $products as $item ) {
			$base_price = DMFWC_Catalog_Price::get_base_price( $item );
			$new_price  = DMFWC_Catalog_Price::get_display_price( $item, $base_price );

			if( null !== $new_price ) {
				$moved = true;
			}

			$prices[] = (float) wc_get_price_to_display( $item, [ 'price' => null === $new_price ? $base_price : $new_price ] );
		}

		if( !$moved ) {
			return $markup_offer;
		}

		$decimals   = wc_get_price_decimals();
		$low_price  = wc_format_decimal( min( $prices ), $decimals );
		$high_price = wc_format_decimal( max( $prices ), $decimals );

		if( isset( $markup_offer['lowPrice'] ) ) {
			$markup_offer['lowPrice']  = $low_price;
			$markup_offer['highPrice'] = $high_price;
		}

		if( isset( $markup_offer['price'] ) ) {
			$markup_offer['price'] = $low_price;
		}

		if( empty( $markup_offer['priceSpecification'] ) || !is_array( $markup_offer['priceSpecification'] ) ) {
			return $markup_offer;
		}

		if( isset( $markup_offer['priceSpecification']['price'] ) ) {
			$markup_offer['priceSpecification']['price'] = $low_price;

			return $markup_offer;
		}

		$list_price = null;

		foreach( $markup_offer['priceSpecification'] as $key => $price_spec ) {
			if( !is_array( $price_spec ) || !isset( $price_spec['price'] ) ) {
				continue;
			}

			if( 'https://schema.org/ListPrice' === ( $price_spec['priceType'] ?? '' ) ) {
				$list_price = false;
				continue;
			}

			if( null === $list_price ) {
				$list_price = array_merge( $price_spec, [ 'priceType' => 'https://schema.org/ListPrice' ] );
			}

			$markup_offer['priceSpecification'][ $key ]['price'] = $low_price;
		}

		if( is_array( $list_price ) && 1 === count( $prices ) && 'Offer' === ( $markup_offer['@type'] ?? '' ) && (float) $list_price['price'] > (float) $low_price ) {
			$markup_offer['priceSpecification'][] = $list_price;
		}

		return $markup_offer;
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
		if( !empty( $this->get_active_discounts() ) ) {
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
	 * The "products already on sale" policy is a hard gate ahead of the condition rows rather
	 * than a row of its own, because under 'or' logic any single matching row would otherwise
	 * re-admit an item the rule was told to skip. Every caller therefore honours it from one
	 * place - before_calculate_totals() for the price charged, get_price_html() and
	 * available_variation() for the price displayed, and build_bulk_tiers() for the bulk table.
	 * A rule that has reached its usage limit is refused from the same place, so it stops showing
	 * a price it would no longer charge.
	 *
	 * A cart is normally required, because most condition types are answered from one. The
	 * `dmfwc_allow_cartless_conditions` filter lifts that requirement for callers that price a
	 * product outside a request with a cart, such as product feed generation. A caller lifting it
	 * takes on the job of only asking about rules whose conditions can be answered without one.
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
		if( !WC()->cart instanceof WC_Cart && !apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_allow_cartless_conditions', false, $active_discount ) ) {
			return false;
		}

		if( !DMFWC_Usage::is_available( $active_discount ) ) {
			return false;
		}

		if( !DMFWC_Helper::discount_includes_on_sale( $active_discount ) ) {
			$on_sale_product = is_array( $cart_item_or_product ) ? ( $cart_item_or_product['data'] ?? null ) : $cart_item_or_product;

			if( $on_sale_product instanceof WC_Product && $on_sale_product->is_on_sale() ) {
				return false;
			}
		}

		if( is_array( $cart_item_or_product ) ) {
			$product_id        = !empty( $cart_item_or_product['variation_id'] ) ? $cart_item_or_product['variation_id'] : $cart_item_or_product['product_id'];
			$parent_product_id = $cart_item_or_product['product_id'] ?? $product_id;
		} else {
			if( $cart_item_or_product->is_type( 'variation' ) ) {
				$product_id        = $cart_item_or_product->get_id();
				$parent_product_id = $cart_item_or_product->get_parent_id();
			} else {
				$product_id        = $cart_item_or_product->get_id();
				$parent_product_id = $product_id;
			}
		}

		$condition_rows = DMFWC_Helper::get_condition_rows( $active_discount );

		if( empty( $condition_rows ) ) {
			return true;
		}

		$context = new DMFWC_Discount_Context(
			DMFWC_Discount_Context::SCOPE_PRODUCT,
			[
				'product_id'        => $product_id,
				'parent_product_id' => $parent_product_id,
				'cart_product_ids'  => $prebuilt_cart_product_ids,
				'cart_subtotal'     => $prebuilt_cart_subtotal,
				'cart_total'        => $prebuilt_cart_total,
				'conditions_logic'  => $active_discount['conditions_logic'] ?? 'and',
			]
		);

		$passed = $this->evaluate_condition_rows( $condition_rows, $context, $active_discount );

		if( null === $passed ) {
			return false;
		}

		return apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_check_product_discount_conditions', $passed, $cart_item_or_product, $active_discount );
	}

	/**
	 * Scores a rule's condition rows and combines them with the rule's and/or logic.
	 *
	 * The single place any scope decides whether a rule's conditions are met. Each row is
	 * offered to the registered handler for its type, then to the
	 * `dmfwc_evaluate_condition_row` filter, which is the seam a third-party add-on uses to
	 * score a type it owns inside the same and/or pass rather than ANDing a separate verdict
	 * on afterwards. The PRO add-on registers handlers instead. A row nobody claims scores
	 * false, so a rule that names a condition this build cannot answer stops applying instead
	 * of applying to everyone.
	 *
	 * Start and end dates are gates rather than rows: they are not offered to handlers, they
	 * never join the and/or tally, and a rule outside its window is refused outright. Under
	 * 'or' logic a row scoring true would otherwise revive an expired rule.
	 *
	 * @param array                  $condition_rows  Rows from DMFWC_Helper::get_condition_rows().
	 * @param DMFWC_Discount_Context $context         What the rows are being scored against.
	 * @param array                  $active_discount The rule being evaluated, passed to the row filter.
	 *
	 * @return bool|null True or false for the combined rows, null when a date gate refused the rule.
	 *                   Callers must treat null as false, and must not run their result filter on it.
	 */
	public function evaluate_condition_rows( array $condition_rows, DMFWC_Discount_Context $context, array $active_discount ): ?bool {
		$conditions_registry = DMFWC_Engine_Bootstrap::conditions();
		$filter_results      = [];

		foreach( $condition_rows as $condition_row ) {
			$condition_name   = $condition_row['type'];
			$condition_values = $condition_row['values'];

			$handler = $conditions_registry->get( $condition_name );

			if( null !== $handler && null === $condition_values ) {
				$filter_results[] = false;

				continue;
			}

			if( null !== $handler ) {
				$filter_results[] = $handler->matches( $condition_values, $context );

				continue;
			}

			if( 'start_date' === $condition_name ) {
				if( current_time( 'timestamp' ) < strtotime( $condition_values ) ) {
					return null;
				}

				continue;
			}

			if( 'end_date' === $condition_name ) {
				if( current_time( 'timestamp' ) > strtotime( $condition_values ) ) {
					return null;
				}

				continue;
			}

			$external_result = apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_evaluate_condition_row', null, $condition_name, $condition_values, $context, $active_discount );

			$filter_results[] = ( null === $external_result ) ? false : (bool) $external_result;
		}

		if( empty( $filter_results ) ) {
			return true;
		}

		if( 'or' === $context->conditions_logic ) {
			return in_array( true, $filter_results, true );
		}

		return !in_array( false, $filter_results, true );
	}
	
	/**
	 * Checks the conditions for applying a cart discount based on predefined rules.
	 * The conditions include start or end dates, cart subtotal, and cart total.
	 * The function evaluates the conditions against the current cart details and returns
	 * whether they are satisfied. A rule that has reached its usage limit never passes.
	 *
	 * @param array    $active_discount The discount data, which contains conditions under which
	 *                                  the discount should apply. Conditions may include 'start_date',
	 *                                  'end_date', 'cart-subtotal', and 'cart-total' with various operators.
	 * @param float    $prebuilt_cart_subtotal The cart subtotal to check against.
	 * @param float    $prebuilt_cart_total    The cart total to check against.
	 * @param int|null $cart_quantity          Optional. The item count to check the Cart quantity
	 *                                         condition against. Null counts the cart.
	 *
	 * @return bool True if all the specified conditions for the discount are satisfied,
	 *              false otherwise.
	 */
	public function check_cart_discount_conditions( array $active_discount, float $prebuilt_cart_subtotal = 0.0, float $prebuilt_cart_total = 0.0, ?int $cart_quantity = null ): bool {
		if( !WC()->cart instanceof WC_Cart ) {
			return false;
		}

		if( !DMFWC_Usage::is_available( $active_discount ) ) {
			return false;
		}

		$condition_rows = DMFWC_Helper::get_condition_rows( $active_discount );

		if( empty( $condition_rows ) ) {
			return true;
		}

		$context = new DMFWC_Discount_Context(
			DMFWC_Discount_Context::SCOPE_CART,
			[
				'cart_subtotal'    => $prebuilt_cart_subtotal,
				'cart_total'       => $prebuilt_cart_total,
				'cart_quantity'    => $cart_quantity,
				'conditions_logic' => $active_discount['conditions_logic'] ?? 'and',
			]
		);

		$passed = $this->evaluate_condition_rows( $condition_rows, $context, $active_discount );

		if( null === $passed ) {
			return false;
		}

		return apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_check_cart_discount_conditions', $passed, $active_discount );
	}
	
	/**
	 * Evaluates a numeric comparison using an operator string.
	 * Delegates to DMFWC_Numeric_Comparator, which owns the operator semantics - notably that
	 * `equals` is a tolerance test rather than a float identity test.
	 *
	 * @param float  $actual The actual value (e.g. cart subtotal).
	 * @param string $operator One of equal, not_equals, greater_than, greater_than_or_equal_to, less_than, less_than_or_equal_to.
	 * @param float  $expected The threshold value.
	 *
	 * @return bool Result of the comparison.
	 */
	private function compare_numeric( float $actual, string $operator, float $expected ): bool {
		return DMFWC_Numeric_Comparator::compare( $actual, $operator, $expected );
	}
	
	/**
	 * Zeroes shipping package rates when a free-shipping discount is active.
	 * When specific methods are selected, only those rates are zeroed.
	 * When no specific methods are configured (or the old boolean `true` is stored), all rates are zeroed.
	 * Hooked to woocommerce_package_rates.
	 *
	 * What the rate cost was, and which rule waived it, are recorded on the rate itself before it
	 * is overwritten - shipping_method_full_label() has no other way back to either figure, and a
	 * rate that was already free is indistinguishable from one this plugin made free once the cost
	 * is gone. Rate meta rather than the session because WooCommerce caches calculated rates and
	 * only re-runs this filter when the package changes, so a session copy would go stale while
	 * the cached rate objects did not. The keys are underscore-prefixed so that
	 * WC_Order_Item::get_formatted_meta_data() keeps them off the order screen, since rate meta is
	 * copied onto the order's shipping line at checkout.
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
				$original_cost = (float) $rates[ $rate_id ]->cost;

				if( $original_cost > 0.0 ) {
					$rule_title = $this->get_free_shipping_rule_title( (string) $rate_id );

					$rates[ $rate_id ]->add_meta_data( '_dmfwc_free_shipping', wc_format_decimal( $original_cost ) );
					$rates[ $rate_id ]->add_meta_data( '_dmfwc_free_shipping_tax', wc_format_decimal( array_sum( (array) $rates[ $rate_id ]->taxes ) ) );

					if( '' !== $rule_title ) {
						$rates[ $rate_id ]->add_meta_data( '_dmfwc_free_shipping_rule', $rule_title );
					}
				}

				$rates[ $rate_id ]->cost  = 0;
				$rates[ $rate_id ]->taxes = [];
			}
		}

		return $rates;
	}

	/**
	 * Replaces matching shipping rate costs with a rule's flat amount.
	 * Hooked to woocommerce_package_rates ahead of apply_free_shipping(), so a rule that waives
	 * shipping entirely still wins over one that only caps it.
	 *
	 * A rate already cheaper than the flat amount is left alone. Shoppers are quoted the better of
	 * the two, and raising a quoted rate is not something a discount rule should ever do.
	 *
	 * Rate meta records what the rate cost before, for the same reason apply_free_shipping() does:
	 * WooCommerce caches calculated rates, so a session copy of the figure would go stale while the
	 * cached rate objects did not. Method matching is the free-shipping matcher, because the two
	 * actions store their method lists in the same "zone:method:instance" format.
	 *
	 * @param array $rates   Array of WC_Shipping_Rate objects keyed by rate ID.
	 * @param array $package The shipping package.
	 *
	 * @return array Modified rates array.
	 */
	public function apply_flat_shipping( array $rates, array $package ): array {
		if( !WC()->session ) {
			return $rates;
		}

		$rules = WC()->session->get( 'dmfwc_flat_shipping_rules' );

		if( empty( $rules ) || !is_array( $rules ) ) {
			return $rates;
		}

		foreach( $rates as $rate_id => $rate ) {
			$rule = $this->get_flat_shipping_rule( (string) $rate_id, $rules );

			if( null === $rule ) {
				continue;
			}

			$original_cost = (float) $rates[ $rate_id ]->cost;
			$flat_cost     = max( 0, (float) $rule['amount'] );

			if( $flat_cost >= $original_cost ) {
				continue;
			}

			$rates[ $rate_id ]->add_meta_data( '_dmfwc_flat_shipping', wc_format_decimal( $original_cost ) );
			$rates[ $rate_id ]->add_meta_data( '_dmfwc_flat_shipping_tax', wc_format_decimal( array_sum( (array) $rates[ $rate_id ]->taxes ) ) );

			if( '' !== (string) $rule['title'] ) {
				$rates[ $rate_id ]->add_meta_data( '_dmfwc_flat_shipping_rule', (string) $rule['title'] );
			}

			$this->set_flat_rate_cost( $rates[ $rate_id ], $original_cost, $flat_cost );
		}

		return $rates;
	}

	/**
	 * Picks the flat-rate rule that applies to a given shipping rate.
	 * The cheapest wins when several rules cover the same rate, which is both the answer the
	 * customer expects and a stable one - rule order in the list is not meaningful here.
	 *
	 * @param string $rate_id WooCommerce shipping rate ID.
	 * @param array  $rules   Recorded flat-rate rules, keyed by discount ID.
	 *
	 * @return array|null The winning rule, or null when none covers the rate.
	 */
	private function get_flat_shipping_rule( string $rate_id, array $rules ): ?array {
		$match = null;

		foreach( $rules as $rule ) {
			if( !$this->is_rate_in_free_shipping_methods( $rate_id, (array) ( $rule['methods'] ?? [] ) ) ) {
				continue;
			}

			if( null === $match || (float) $rule['amount'] < (float) $match['amount'] ) {
				$match = $rule;
			}
		}

		return $match;
	}

	/**
	 * Writes a new cost onto a shipping rate, scaling its tax rows to match.
	 *
	 * Shipping tax is calculated from the cost before this filter runs, so a rate whose cost is
	 * replaced without touching its taxes is quoted at the flat price and taxed at the old one.
	 * Scaling by the same ratio keeps each tax row's rate intact whatever the store's tax setup.
	 *
	 * @param WC_Shipping_Rate $rate          The rate being repriced.
	 * @param float            $original_cost The cost before this change.
	 * @param float            $new_cost      The cost to charge.
	 *
	 * @return void
	 */
	private function set_flat_rate_cost( WC_Shipping_Rate $rate, float $original_cost, float $new_cost ): void {
		$ratio = ( $original_cost > 0.0 ) ? $new_cost / $original_cost : 0.0;
		$taxes = (array) $rate->taxes;

		foreach( $taxes as $tax_id => $tax_amount ) {
			$taxes[ $tax_id ] = (float) $tax_amount * $ratio;
		}

		$rate->cost  = $new_cost;
		$rate->taxes = $taxes;
	}

	/**
	 * Names the rule that waived a given shipping rate.
	 * The first rule covering the rate wins - when several waive the same one the customer is
	 * only told once, and there is no meaningful order to prefer between them.
	 *
	 * @param string $rate_id WooCommerce shipping rate ID.
	 *
	 * @return string The rule title, or an empty string when no rule claims the rate.
	 */
	private function get_free_shipping_rule_title( string $rate_id ): string {
		$rules = WC()->session->get( 'dmfwc_free_shipping_rules' );

		if( !is_array( $rules ) ) {
			return '';
		}

		foreach( $rules as $rule ) {
			$methods = $rule['methods'] ?? true;

			if( true === $methods || $this->is_rate_in_free_shipping_methods( $rate_id, (array) $methods ) ) {
				return (string) ( $rule['title'] ?? '' );
			}
		}

		return '';
	}

	/**
	 * Marks a shipping row this plugin made free or capped, so the customer can see that an offer
	 * did it.
	 * Hooked to woocommerce_cart_shipping_method_full_label, the filter core applies at the exact
	 * point it would have appended the rate's cost (wc_cart_totals_shipping_method_label()) - and
	 * appends nothing to a zero-cost rate, which is why an offered rate and a genuinely free one
	 * render identically without this.
	 * Only rates carrying the meta written by apply_free_shipping() or apply_flat_shipping() are
	 * touched, so a Free shipping or Local pickup method that always cost nothing is left alone,
	 * and so is a rate Pro's partial shipping actions discounted - Pro renders those itself on this
	 * same filter and bails on anything already down to zero, so the two never both claim a row.
	 * The markup is deliberately the one Pro emits, down to rebuilding from get_label() rather
	 * than appending to the label core passed in.
	 *
	 * @param string $label The label core built for this rate.
	 * @param mixed  $rate  The rate being labelled.
	 *
	 * @return string
	 */
	public function shipping_method_full_label( string $label, $rate ): string {
		if( !$rate instanceof WC_Shipping_Rate ) {
			return $label;
		}

		$saving = $this->get_shipping_rate_saving( $rate );

		if( null === $saving ) {
			return $label;
		}

		$label = $rate->get_label() . ': ' . wc_format_sale_price( $saving['regular'], $saving['price'] );

		if( '' !== $saving['rule'] ) {
			$label .= ' <small class="dmfwc-shipping-rule">' . esc_html( $saving['rule'] ) . '</small>';
		}

		return $label;
	}

	/**
	 * Reads what a shipping rate cost before this plugin made it free or cheaper, what it costs
	 * now, and the rule that did it, from the meta apply_free_shipping() and apply_flat_shipping()
	 * left on the rate. Shared by the classic label and the Cart and Checkout blocks.
	 *
	 * Both costs include tax when the cart shows prices including tax.
	 *
	 * @param WC_Shipping_Rate $rate The rate to read.
	 *
	 * @return array{regular: float, price: float, rule: string}|null Null when no rule changed the rate.
	 */
	private function get_shipping_rate_saving( WC_Shipping_Rate $rate ): ?array {
		$meta    = $rate->get_meta_data();
		$is_free = !empty( $meta['_dmfwc_free_shipping'] );
		$is_flat = !empty( $meta['_dmfwc_flat_shipping'] );

		if( !$is_free && !$is_flat ) {
			return null;
		}

		$original_cost = $is_flat ? (float) $meta['_dmfwc_flat_shipping'] : (float) $meta['_dmfwc_free_shipping'];

		if( $original_cost <= 0.0 ) {
			return null;
		}

		$new_cost = (float) $rate->cost;

		if( WC()->cart && WC()->cart->display_prices_including_tax() ) {
			$tax_key       = $is_flat ? '_dmfwc_flat_shipping_tax' : '_dmfwc_free_shipping_tax';
			$original_cost += (float) ( $meta[ $tax_key ] ?? 0 );
			$new_cost      += (float) array_sum( (array) $rate->taxes );
		}

		$rule_key = $is_free ? '_dmfwc_free_shipping_rule' : '_dmfwc_flat_shipping_rule';

		return [
			'regular' => $original_cost,
			'price'   => $new_cost,
			'rule'    => !empty( $meta[ $rule_key ] ) ? (string) $meta[ $rule_key ] : '',
		];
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
			return true;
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
	 * Hooked to woocommerce_email_order_meta.
	 *
	 * Reads _dmfwc_you_saved_gross first, so the email repeats the figure the customer was shown at
	 * checkout rather than the ex-tax one the reports aggregate - on a store displaying prices
	 * excluding tax the two differ by the tax on the savings, and a customer told 11.80 at checkout
	 * should not be told 10.00 an hour later. Orders placed before that meta existed carry only
	 * _dmfwc_you_saved, which is why the older key is still read as a fallback.
	 * The rounding option and the label filter are applied here as well as in the cart partial, for
	 * the same reason: a customization that changes one figure should change both.
	 * Nothing is printed while the "You saved" switch is off, the same as in the cart and checkout.
	 *
	 * @param WC_Order $order The order object.
	 * @param bool     $sent_to_admin Whether the email is for the admin.
	 * @param bool     $plain_text Whether the email is plain text.
	 * @param WC_Email $email The email object.
	 *
	 * @return void
	 */
	public function email_order_meta( WC_Order $order, bool $sent_to_admin, bool $plain_text, WC_Email $email ): void {
		$data = $this->get_order_you_saved( $order );

		if( empty( $data ) ) {
			return;
		}

		if( $plain_text ) {
			echo esc_html( $data['label'] ) . ': ' . esc_html( wp_strip_all_tags( $data['price'] ) ) . "\n";
		} else {
			echo '<p><strong>' . esc_html( $data['label'] ) . ':</strong> ' . wp_kses_post( $data['price'] ) . '</p>';
		}
	}

	/**
	 * Works out the "You saved" label and formatted amount of an order.
	 *
	 * Shared by the email line and the order totals row so the two cannot drift apart.
	 * Returns an empty array while the switch is off or when nothing was saved.
	 *
	 * @param WC_Order $order The order object.
	 *
	 * @return array Empty, or [ 'label' => string, 'price' => string (wc_price HTML) ].
	 */
	private function get_order_you_saved( WC_Order $order ): array {
		if( !get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_you_saved_activated', false ) ) {
			return [];
		}

		$you_saved = (float) $order->get_meta( '_dmfwc_you_saved_gross', true );

		if( $you_saved <= 0 ) {
			$you_saved = (float) $order->get_meta( '_dmfwc_you_saved', true );
		}

		if( $you_saved <= 0 ) {
			return [];
		}

		if( get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_you_saved_round', false ) ) {
			$you_saved = round( $you_saved );
		}

		$label = get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_you_saved_custom_text', '' );

		if( empty( $label ) ) {
			$label = __( 'You saved', 'discount-master-for-woocommerce' );
		}

		return [
			'label' => (string) apply_filters( 'dmfwc_you_saved_custom_text', $label ),
			'price' => wc_price( $you_saved, [ 'currency' => $order->get_currency() ] ),
		];
	}

	/**
	 * Marks the start of an email order table, so get_order_item_totals() leaves out the
	 * "You saved" row there (the email prints its own line from email_order_meta()).
	 *
	 * @return void
	 */
	public function email_table_start(): void {
		$this->in_email_table = true;
	}

	/**
	 * Marks the end of an email order table.
	 *
	 * @return void
	 */
	public function email_table_end(): void {
		$this->in_email_table = false;
	}
	
	/**
	 * Modifies the available variations data by applying active discounts to the price.
	 *
	 * Each variation is scored against the rule's own conditions before its price is touched.
	 * Only visibility was checked before, so a rule limited to one category quoted a discount
	 * on every variation in the shop; the on-sale policy rides in on the same check, and asking
	 * it per variation is what keeps a part-discounted variable product accurate here, where
	 * get_price_html() only ever sees the parent.
	 *
	 * Pricing runs through DMFWC_Catalog_Price, the same registry cascade the cart uses. The inline
	 * arithmetic this replaced covered product-fixed and product-percentage only, so a tiered or
	 * BOGO rule quoted the variation at full price, and it computed from display_price - a figure
	 * already converted for woocommerce_tax_display_shop - while the cart computes from the raw
	 * sale or regular price, so the two disagreed by the tax on every tax-inclusive store.
	 *
	 * @param array $args An associative array containing variation data, including price
	 *                    and variation ID, passed for price modification based on discounts.
	 *
	 * @return array Returns the modified variation array. If executed in the admin area or
	 *               if there are no active discounts, the original array is returned.
	 */
	public function available_variation( array $args ): array {
		if( $this->is_admin_request() ) {
			return $args;
		}

		$active_discounts = $this->get_active_discounts();

		if( empty( $active_discounts ) && !DMFWC_Omnibus::is_active() ) {
			return $args;
		}

		$variation = wc_get_product( $args['variation_id'] ?? 0 );

		if( !$variation ) {
			return $args;
		}

		$base_price = DMFWC_Catalog_Price::get_base_price( $variation );
		$new_price  = empty( $active_discounts ) ? null : DMFWC_Catalog_Price::get_display_price( $variation, $base_price );

		if( null !== $new_price ) {
			$args['price_html'] = wc_format_sale_price(
				(float) wc_get_price_to_display( $variation, [ 'price' => $base_price ] ),
				(float) wc_get_price_to_display( $variation, [ 'price' => $new_price ] )
			) . $variation->get_price_suffix( $new_price );
		}

		if( empty( $active_discounts ) ) {
			return $args;
		}

		$args = apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_available_variation', $args, $active_discounts );

		if( null !== $new_price && isset( $args['price_html'] ) && '' !== $args['price_html'] ) {
			$args['price_html'] = DMFWC_Omnibus::filter_price_html( (string) $args['price_html'], $variation, $base_price, $new_price );
		}

		return $args;
	}
	
	/**
	 * Renders a bulk discount pricing table on single product pages.
	 * Simple products render one tier list. Variable products render one list per
	 * purchasable variation, all but the default hidden, which dmfwc-public.js swaps
	 * on found_variation - prices stay formatted server side so currency and tax
	 * display need no counterpart in JS.
	 * Hooked to woocommerce_single_product_summary at priority 25 and, for block theme
	 * product templates, to woocommerce_after_add_to_cart_form. Called by the
	 * [dmfwc_bulk_table] shortcode with the product it was given.
	 *
	 * @param WC_Product|mixed $product The product to show. Anything else (the hook passes an empty string) means the product page being viewed.
	 *
	 * @return void
	 */
	public function render_bulk_table( $product = null ): void {
		if( !$product instanceof WC_Product ) {
			if( !is_product() || get_the_ID() !== get_queried_object_id() || post_password_required() ) {
				return;
			}

			$product = wc_get_product( get_the_ID() );
		}

		if( !$product || array_key_exists( $product->get_id(), $this->bulk_tables_printed ) ) {
			return;
		}

		$tier_sets            = [];
		$default_variation_id = 0;
		$default_price        = null;

		if( $product->is_type( 'variable' ) ) {
			foreach( $product->get_children() as $variation_id ) {
				$variation = wc_get_product( $variation_id );

				if( !$variation || !$variation->is_purchasable() ) {
					continue;
				}

				$variation_price = (float) $variation->get_price();
				$variation_tiers = $this->build_bulk_tiers( $variation_price, [ $variation_id, $product->get_id() ] );

				if( empty( $variation_tiers ) ) {
					continue;
				}

				$tier_sets[ $variation_id ] = $variation_tiers;

				if( null === $default_price || $variation_price < $default_price ) {
					$default_price        = $variation_price;
					$default_variation_id = $variation_id;
				}
			}
		} else {
			$simple_tiers = $this->build_bulk_tiers( (float) $product->get_price(), [ $product->get_id() ] );

			if( !empty( $simple_tiers ) ) {
				$tier_sets[0] = $simple_tiers;
			}
		}

		if( empty( $tier_sets ) ) {
			$this->bulk_tables_printed[ $product->get_id() ] = false;

			return;
		}

		$this->bulk_tables_printed[ $product->get_id() ] = true;

		include DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'public/partials/bulk-table.php';
	}

	/**
	 * The [dmfwc_bulk_table] shortcode: prints the bulk pricing table anywhere, such as a page
	 * builder product template. Use id="123" to name a product, otherwise it shows the product of
	 * the page, or nothing when there is none.
	 *
	 * @param array|string $atts Shortcode attributes.
	 *
	 * @return string The table HTML, empty when no rule gives this product a table.
	 */
	public function bulk_table_shortcode( $atts = [] ): string {
		$atts       = shortcode_atts( [ 'id' => 0 ], (array) $atts, 'dmfwc_bulk_table' );
		$product_id = absint( $atts['id'] );

		if( !$product_id ) {
			$product_id = absint( get_the_ID() );
		}

		$product = $product_id ? wc_get_product( $product_id ) : null;

		if( !$product || $product->is_type( 'variation' ) || !$this->can_see_bulk_table_of( $product ) ) {
			return '';
		}

		ob_start();
		$this->render_bulk_table( $product );

		return (string) ob_get_clean();
	}

	/**
	 * Whether the current visitor may see the table of a product placed by the shortcode.
	 *
	 * Users who can edit the product always may. Everyone else needs it published and, when it
	 * has a password, to have entered it.
	 *
	 * @param WC_Product $product The product.
	 *
	 * @return bool
	 */
	private function can_see_bulk_table_of( WC_Product $product ): bool {
		$product_id = $product->get_id();

		if( current_user_can( 'edit_post', $product_id ) ) {
			return true;
		}

		return 'publish' === get_post_status( $product_id ) && !post_password_required( $product_id );
	}

	/**
	 * Resolves a discount action entry for the product a bulk table is being built for.
	 * Ids are matched in the order given, so a variation carrying no targeting of its own
	 * inherits the entry assigned to its parent product. A row targeting categories or tags is
	 * matched last, against the parent product, which is where the terms live.
	 *
	 * @param array  $actions     Action set of a single discount.
	 * @param string $action_type Action key to look up.
	 * @param array  $target_ids  Product ids to match, most specific first. The last is the
	 *                            product itself, never a variation.
	 *
	 * @return array|null Entry data, plus whether it matched an id rather than the "all" bucket.
	 */
	private function get_bulk_action_entry( array $actions, string $action_type, array $target_ids ): ?array {
		if( empty( $actions[ $action_type ] ) ) {
			return null;
		}

		if( isset( $actions[ $action_type ]['all'] ) ) {
			return [
				'data'  => $actions[ $action_type ]['all'],
				'by_id' => false,
			];
		}

		foreach( $target_ids as $target_id ) {
			if( isset( $actions[ $action_type ][ $target_id ] ) ) {
				return [
					'data'  => $actions[ $action_type ][ $target_id ],
					'by_id' => true,
				];
			}
		}

		$term_entry = DMFWC_Abstract_Action::term_entry( $actions[ $action_type ], (int) end( $target_ids ) );

		if( null !== $term_entry ) {
			return [
				'data'  => $term_entry,
				'by_id' => false,
			];
		}

		return null;
	}

	/**
	 * Builds one sorted bulk table tier list for a single price point.
	 * Prioritizes product-tiered actions, then tiered BOGO, then single BOGO actions.
	 * Each rule is scored against the product's own conditions first, so the table advertises
	 * only tiers the cart would honour - and stops advertising them for a product the rule
	 * excludes because it is already on sale. $target_ids is most-specific-first, so its head
	 * is the variation on a variable product and the product itself on a simple one.
	 *
	 * @param float $product_price Price the tier prices are calculated from.
	 * @param array $target_ids    Product ids to match discount targeting against, most specific first.
	 *
	 * @return array
	 */
	private function build_bulk_tiers( float $product_price, array $target_ids ): array {
		$tiers            = [];
		$has_tiered_tiers = false;
		$bulk_product     = wc_get_product( $target_ids[0] ?? 0 );

		if( !$bulk_product ) {
			return $tiers;
		}

		$to_display = static function( float $price ) use ( $bulk_product ): float {
			return (float) wc_get_price_to_display( $bulk_product, [ 'price' => $price ] );
		};

		foreach( $this->get_active_discounts() as $discount ) {
			if( empty( $discount['visibility']['bulk_table'] ) || empty( $discount['visibility']['single_product'] ) ) {
				continue;
			}

			if( !$this->check_product_discount_conditions( $discount, $bulk_product ) ) {
				continue;
			}

			if( DMFWC_Helper::is_product_excluded( $discount, (int) $bulk_product->get_id(), (int) $bulk_product->get_parent_id() ) ) {
				continue;
			}

			$actions = $discount['actions'] ?? [];

			$tiered_entry = $this->get_bulk_action_entry( $actions, 'product-tiered', $target_ids );

			if( null !== $tiered_entry && !empty( $tiered_entry['data']['tiers'] ) ) {
				if( !empty( $discount['max_units'] ) ) {
					continue;
				}

				foreach( $tiered_entry['data']['tiers'] as $tier ) {
					$tier_price = $product_price;

					if( 'percentage' === $tier['type'] ) {
						$discount_amount = $product_price * $tier['amount'] / 100;
						$tier_price      = max( 0, $product_price - $discount_amount );
						/* translators: %s: discount percentage amount */
						$discount_label = sprintf( __( '%s%% off', 'discount-master-for-woocommerce' ), DMFWC_Helper::format_percentage( (float) $tier['amount'] ) );
					} elseif( 'fixed' === $tier['type'] ) {
						$tier_price     = max( 0, $product_price - $tier['amount'] );
						$discount_label = wc_price( $to_display( (float) $tier['amount'] ) ) . ' ' . __( 'off', 'discount-master-for-woocommerce' );
					} else {
						continue;
					}

					$clamped_price = DMFWC_Helper::clamp_product_price( $product_price, (float) $tier_price, $discount );

					$was_clamped   = wc_format_decimal( $clamped_price, wc_get_price_decimals() ) !== wc_format_decimal( $tier_price, wc_get_price_decimals() );
					$tier_price    = DMFWC_Helper::round_discounted_price( $product_price, $clamped_price, $discount, 'product-tiered', $bulk_product );

					if( $was_clamped ) {
						$shown_base = $to_display( $product_price );
						$saving     = $shown_base - $to_display( $tier_price );

						if( 0 >= $saving ) {
							$discount_label = __( 'Regular price', 'discount-master-for-woocommerce' );
						} elseif( 'percentage' === $tier['type'] ) {
							/* translators: %s: discount percentage amount */
							$discount_label = sprintf( __( '%s%% off', 'discount-master-for-woocommerce' ), DMFWC_Helper::format_percentage( round( $saving / $shown_base * 100, wc_get_price_decimals() ) ) );
						} else {
							$discount_label = wc_price( $saving ) . ' ' . __( 'off', 'discount-master-for-woocommerce' );
						}
					}

					$tiers[] = [
						'min_qty'    => $tier['min_qty'],
						'label'      => $discount_label,
						'price_html' => $to_display( $tier_price ) >= $to_display( $product_price ) ? wc_price( $to_display( $product_price ) ) : wc_format_sale_price( $to_display( $product_price ), $to_display( $tier_price ) ),
						'unit_price' => $to_display( $tier_price ),
					];

					$has_tiered_tiers = true;
				}

				continue;
			}

			$bogo_tiered_entry = $this->get_bulk_action_entry( $actions, 'bogo-tiered', $target_ids );

			if( null !== $bogo_tiered_entry && !empty( $bogo_tiered_entry['data']['tiers'] ) ) {
				$bogo_tier_list  = $bogo_tiered_entry['data']['tiers'];
				$bogo_last_index = count( $bogo_tier_list ) - 1;

				foreach( $bogo_tier_list as $bogo_index => $bogo_tier ) {
					$bogo_qty  = max( 1, (int) $bogo_tier['bogo_quantity'] );
					$amount    = (float) $bogo_tier['amount'];
					$bogo_type = (string) ( $bogo_tier['type'] ?? 'percentage' );

					$free_unit         = ( 'fixed' === $bogo_type )
						? max( 0, $product_price - $amount )
						: max( 0, $product_price * ( 1.0 - $amount / 100.0 ) );
					$bundle_original   = ( $bogo_qty + 1 ) * $product_price;
					$bundle_discounted = $bogo_qty * $product_price + $free_unit;

					if( 'fixed' === $bogo_type ) {
						$discount_label = sprintf(
						/* translators: 1: buy quantity, 2: formatted money amount */
							__( 'Buy %1$d get 1 at %2$s off', 'discount-master-for-woocommerce' ),
							$bogo_qty,
							wc_price( $to_display( $amount ) )
						);
					} elseif( 100.0 === $amount ) {
						/* translators: %d: minimum buy quantity to trigger the free item */
						$discount_label = sprintf( __( 'Buy %d, get 1 free', 'discount-master-for-woocommerce' ), $bogo_qty );
					} else {
						$discount_label = sprintf(
						/* translators: 1: buy quantity, 2: discount percentage amount */
							__( 'Buy %1$d get 1 at %2$s%% off', 'discount-master-for-woocommerce' ),
							$bogo_qty,
							DMFWC_Helper::format_percentage( $amount )
						);
					}

					$tiers[] = [
						'min_qty'    => $bogo_qty + 1,
						'label'      => $discount_label,
						'price_html' => wc_format_sale_price( $to_display( $bundle_original ), $to_display( $bundle_discounted ) ),
						'bogo'       => $bogo_index !== $bogo_last_index,
					];
				}

				continue;
			}

			foreach( [ 'bogo-percentage', 'bogo-free' ] as $action_type ) {
				$bogo_entry = $this->get_bulk_action_entry( $actions, $action_type, $target_ids );

				if( null === $bogo_entry ) {
					continue;
				}

				$actions_list      = $bogo_entry['data'];
				$use_product_price = $bogo_entry['by_id'];

				foreach( $actions_list as $action_data ) {
					if( $use_product_price ) {
						$action_item_price = (float) ( $action_data['product_price'] ?? 0 );
						$base_price        = $action_item_price > 0 ? $action_item_price : $product_price;
					} else {
						$base_price = $product_price;
					}

					$bogo_qty = max( 1, (int) $action_data['bogo_quantity'] );
					$amount   = 'bogo-free' === $action_type ? 100.0 : (float) $action_data['amount'];

					$bundle_original   = ( $bogo_qty + 1 ) * $base_price;
					$bundle_discounted = $bogo_qty * $base_price + $base_price * ( 1.0 - $amount / 100.0 );

					if( 'bogo-free' === $action_type ) {
						/* translators: %d: minimum buy quantity to trigger the free item */
						$discount_label = sprintf( __( 'Buy %d, get 1 free', 'discount-master-for-woocommerce' ), $bogo_qty );
					} else {
						$discount_label = sprintf(
						/* translators: 1: buy quantity, 2: discount percentage amount */
							__( 'Buy %1$d get 1 at %2$s%% off', 'discount-master-for-woocommerce' ),
							$bogo_qty,
							DMFWC_Helper::format_percentage( $amount )
						);
					}

					$tiers[] = [
						'min_qty'    => $bogo_qty + 1,
						'label'      => $discount_label,
						'price_html' => wc_format_sale_price( $to_display( $bundle_original ), $to_display( $bundle_discounted ) ),
						'bogo'       => true,
					];
				}
			}
		}

		if( empty( $tiers ) ) {
			return [];
		}

		usort( $tiers, static function( array $a, array $b ): int {
			return $a['min_qty'] <=> $b['min_qty'];
		} );

		if( $has_tiered_tiers && 1 < (int) $tiers[0]['min_qty'] ) {
			array_unshift( $tiers, [
				'min_qty'    => 1,
				'label'      => __( 'Regular price', 'discount-master-for-woocommerce' ),
				'price_html' => wc_price( $to_display( $product_price ) ),
				'unit_price' => $to_display( $product_price ),
				'base'       => true,
			] );
		}

		return $tiers;
	}
}
