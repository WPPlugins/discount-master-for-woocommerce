<?php
// Exit if accessed directly
if( !defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolves the unit price a product would be charged at, without a cart.
 *
 * The cart pricing path in DMFWC_Public::apply_product_discount() needs a WC_Cart, a cart item
 * row and a session. A product feed is generated from cron or from an admin request where none
 * of those exist, so this class reproduces the same cascade headlessly: it reads the base price
 * off the product, evaluates each active rule in the same order the cart evaluates them, and
 * runs the registered product actions at a quantity of one.
 *
 * Only rules that can be decided from the product alone are considered. A rule carrying a cart,
 * session or customer condition is skipped, because its outcome depends on state the feed does
 * not have - guessing would put a price in the feed that the shopper never sees on the landing
 * page, which is the one error Google Merchant Center and Meta Commerce actively penalise.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes
 */
class DMFWC_Catalog_Price {

	/**
	 * Gate verdict: run this rule's actions against the product.
	 *
	 * @var string
	 */
	const GATE_APPLY = 'apply';

	/**
	 * Gate verdict: this rule does not apply, carry on with the next one.
	 *
	 * @var string
	 */
	const GATE_SKIP = 'skip';

	/**
	 * Gate verdict: no safe answer exists, leave the price alone entirely.
	 *
	 * @var string
	 */
	const GATE_ABORT = 'abort';

	/**
	 * True while the resolver is reading prices off a product.
	 *
	 * Reading the sale price re-enters whatever is filtering it, so the feed integration checks
	 * this flag and stands aside, letting the resolver see the stored value rather than its own
	 * output.
	 *
	 * @var bool
	 */
	private static bool $resolving = false;

	/**
	 * Condition types whose outcome depends only on the product being priced.
	 *
	 * @var array
	 */
	private static array $feed_safe_condition_types = [
		'products',
		'product-category',
		'product-tag',
		'start_date',
		'end_date',
	];

	/**
	 * The active rules, already converted to the visitor's currency, kept for this request.
	 *
	 * A shop page prices every product, up to four times each, and every call read and unpacked the
	 * rules transient again. Null until first use and after the rules change.
	 *
	 * @var array|null
	 */
	private static ?array $active_discounts = null;

	/**
	 * The exchange rate $active_discounts was converted at.
	 *
	 * A feed plugin can switch currency between products, so a different rate converts again.
	 *
	 * @var float
	 */
	private static float $active_discounts_rate = 0.0;

	/**
	 * When $active_discounts was read, as a Unix timestamp.
	 *
	 * A rule saved in another request does not reach this one, so a long feed run or WP-CLI job
	 * reads the rules again after a minute.
	 *
	 * @var int
	 */
	private static int $active_discounts_time = 0;

	/**
	 * Forgets the kept rules, so the next price reads them again.
	 *
	 * Runs on delete_transient_dmfwc_active_discounts, which every place that saves, trashes,
	 * imports or toggles a rule fires, so a long feed run in the same request sees the change.
	 *
	 * @return void
	 */
	public static function forget_active_discounts(): void {
		self::$active_discounts = null;
	}

	/**
	 * Returns the active rules in the visitor's currency, read once per request.
	 *
	 * Not kept while plugins are still loading, for the same reason the transient is not: PRO adds
	 * its actions to the rules later on plugins_loaded.
	 *
	 * @return array Active rules, keyed by post ID.
	 */
	private static function get_active_discounts(): array {
		$rate = DMFWC_Currency::get_rate();

		if( null !== self::$active_discounts && $rate === self::$active_discounts_rate && time() - self::$active_discounts_time < MINUTE_IN_SECONDS ) {
			return self::$active_discounts;
		}

		$discounts = DMFWC_Currency::convert_discounts( DMFWC_Helper::get_active_discounts() );

		if( did_action( 'plugins_loaded' ) && !doing_action( 'plugins_loaded' ) ) {
			self::$active_discounts      = $discounts;
			self::$active_discounts_rate = $rate;
			self::$active_discounts_time = time();
		}

		return $discounts;
	}

	/**
	 * Whether the resolver is mid-resolution.
	 *
	 * @return bool
	 */
	public static function is_resolving(): bool {
		return self::$resolving;
	}

	/**
	 * Returns the discounted unit price for a product, or null when no rule moves it.
	 *
	 * @param WC_Product $product The product to price.
	 *
	 * @return float|null The discounted price, or null when the price is unchanged or cannot be
	 *                    resolved safely.
	 */
	public static function get_discounted_price( WC_Product $product ): ?float {
		return self::resolve(
			$product,
			self::read_base_price( $product ),
			static function( array $discount ) use ( $product ): string {
				if( !self::is_feed_safe( $discount ) ) {
					return empty( $discount['stop_processing'] ) ? self::GATE_SKIP : self::GATE_ABORT;
				}

				if( !DMFWC_Public::get_instance()->check_product_discount_conditions( $discount, $product ) ) {
					return self::GATE_SKIP;
				}

				return self::GATE_APPLY;
			}
		);
	}

	/**
	 * Returns the discounted unit price a display surface should quote, or null when no rule moves it.
	 *
	 * The price shown on a shop archive, a single product page or a variation form has to be the
	 * price the cart will go on to charge, so this runs the same cascade against the same registry
	 * the cart does rather than reproducing the arithmetic per surface. Where the feed gate asks
	 * whether a rule can be decided from the product alone, this one asks the two questions every
	 * display surface already asked: is the rule shown on this page, and does the product qualify.
	 *
	 * The returned figure is a raw unit price in the store's stored tax basis. A caller rendering it
	 * must put it through wc_get_price_to_display() first.
	 *
	 * @param WC_Product $product    The product to price.
	 * @param float      $base_price The price the surface is quoting, before any rule is applied.
	 *
	 * @return float|null The discounted price, or null when no rule moves it.
	 */
	public static function get_display_price( WC_Product $product, float $base_price ): ?float {
		return self::resolve(
			$product,
			$base_price,
			static function( array $discount ) use ( $product ): string {
				$public = DMFWC_Public::get_instance();

				if( !$public->check_discount_visibility( $discount, $product ) ) {
					return self::GATE_SKIP;
				}

				if( !$public->check_product_discount_conditions( $discount, $product ) ) {
					return self::GATE_SKIP;
				}

				return self::GATE_APPLY;
			}
		);
	}

	/**
	 * Returns the lowest unit price any page shows every visitor, or null when no rule moves it.
	 *
	 * The Omnibus price history records this figure, so it must not change with the page or the
	 * visitor. The cascade runs once per page type a rule can be hidden on (product page, archives,
	 * cart, checkout, any other page) and the lowest result wins, so a reduction shown on one page
	 * only is still recorded and the figure errs low. A rule with a condition the product alone
	 * cannot answer (cart, customer, URL), or that dmfwc_discount_is_feed_safe refuses, is left out.
	 *
	 * @param WC_Product $product    The product to price.
	 * @param float      $base_price The price before any rule is applied.
	 *
	 * @return float|null The discounted price, or null when no rule moves it.
	 */
	public static function get_stable_price( WC_Product $product, float $base_price ): ?float {
		$pages = [ '' ];

		foreach( [ 'single_product', 'product_archives', 'cart', 'checkout' ] as $page ) {
			foreach( self::get_active_discounts() as $discount ) {
				if( empty( $discount['visibility'][ $page ] ) ) {
					$pages[] = $page;
					break;
				}
			}
		}

		$allow_cartless = static function(): bool {
			return true;
		};

		add_filter( DMFWC::$DMFWC_PLUGIN_SLUG . '_allow_cartless_conditions', $allow_cartless );

		$lowest = null;

		try {
			foreach( $pages as $page ) {
				$price = self::resolve(
					$product,
					$base_price,
					static function( array $discount ) use ( $product, $page ): string {
						if( '' !== $page && empty( $discount['visibility'][ $page ] ) ) {
							return self::GATE_SKIP;
						}

						/** This filter is documented in includes/class-dmfwc-catalog-price.php */
						if( !self::has_feed_safe_conditions( $discount ) || !apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_is_feed_safe', true, $discount ) ) {
							return self::GATE_SKIP;
						}

						if( !DMFWC_Public::get_instance()->check_product_discount_conditions( $discount, $product ) ) {
							return self::GATE_SKIP;
						}

						return self::GATE_APPLY;
					}
				);

				if( null !== $price && ( null === $lowest || $price < $lowest ) ) {
					$lowest = $price;
				}
			}
		} finally {
			remove_filter( DMFWC::$DMFWC_PLUGIN_SLUG . '_allow_cartless_conditions', $allow_cartless );
		}

		return $lowest;
	}

	/**
	 * Reads the base price with the resolving flag held.
	 *
	 * The feed integration filters the very getters this reads, and it stands aside while the flag is
	 * held. Reading the price before the flag is set therefore re-enters the integration, which asks
	 * for the discounted price, which reads the base price again: a loop with no bottom that hangs a
	 * feed run until the request is killed. The flag has to be up before the first getter is touched,
	 * which is earlier than resolve() can manage - its own argument is what does the reading.
	 *
	 * Released immediately afterwards, because resolve() takes the flag itself for the walk and a
	 * flag left up would make every later resolution in the request answer null.
	 *
	 * @param WC_Product $product The product to read.
	 *
	 * @return float The base price, or 0.0 when the product carries no usable one.
	 */
	private static function read_base_price( WC_Product $product ): float {
		if( self::$resolving ) {
			return self::get_base_price( $product );
		}

		self::$resolving = true;

		try {
			$base_price = self::get_base_price( $product );
		} finally {
			self::$resolving = false;
		}

		return $base_price;
	}

	/**
	 * The product's sale price, but only while the sale is running.
	 *
	 * A sale price saved with dates that have not started or have already ended is not what the shop
	 * charges, so a rule must not discount it. A sale price of 0 is a real price and is returned. An ended sale whose price WooCommerce
	 * has not reset yet is still the charged price and is returned too.
	 *
	 * @param WC_Product $product The product to read.
	 *
	 * @return string The sale price, or an empty string when the product is not on sale now.
	 */
	public static function get_active_sale_price( WC_Product $product ): string {
		$sale_price = $product->get_sale_price();

		if( '' === $sale_price || null === $sale_price ) {
			return '';
		}

		if( !$product->is_on_sale() && (float) $product->get_price() !== (float) $sale_price ) {
			return '';
		}

		return (string) $sale_price;
	}

	/**
	 * The unit price a rule computes from: the sale price when one is set, otherwise the regular one.
	 *
	 * Falls back to the product's own current price, which is the only figure a variable or grouped
	 * parent carries - WooCommerce stores the cheapest child's price there and leaves the regular and
	 * sale meta empty on those types.
	 *
	 * @param WC_Product $product The product to read.
	 *
	 * @return float The base price, or 0.0 when the product carries no usable one.
	 */
	public static function get_base_price( WC_Product $product ): float {
		$sale_price = self::get_active_sale_price( $product );

		if( '' !== $sale_price ) {
			return (float) $sale_price;
		}

		$regular_price = $product->get_regular_price();

		if( '' !== $regular_price && null !== $regular_price ) {
			return (float) $regular_price;
		}

		return (float) $product->get_price();
	}

	/**
	 * Walks the active rules and returns the resulting unit price.
	 *
	 * Mirrors before_calculate_totals(): rules are evaluated in stored order, each one computes
	 * from the same base price rather than from the running result, and the last rule to fire is
	 * the one that decides the price. A rule that fires and carries stop_processing ends the walk.
	 * With Best discount wins on, the lowest price any rule gives wins instead of the last one.
	 *
	 * @param WC_Product $product    The product to price.
	 * @param float      $base_price The price every rule computes from.
	 * @param callable   $gate       Receives one processed discount array, returns one of the
	 *                               GATE_* verdicts.
	 *
	 * @return float|null
	 */
	private static function resolve( WC_Product $product, float $base_price, callable $gate ): ?float {
		if( self::$resolving || $base_price <= 0 ) {
			return null;
		}

		$active_discounts = self::get_active_discounts();

		if( empty( $active_discounts ) ) {
			return null;
		}

		self::$resolving = true;

		try {
			$resolved_price = self::walk( $product, $base_price, $active_discounts, $gate );
		} finally {
			self::$resolving = false;
		}

		return $resolved_price;
	}

	/**
	 * The cascade itself, run with the resolving flag already held.
	 *
	 * @param WC_Product $product          The product to price.
	 * @param float      $base_price       The price every rule computes from.
	 * @param array      $active_discounts Active rules, keyed by post ID.
	 * @param callable   $gate             Returns one of the GATE_* verdicts per rule.
	 *
	 * @return float|null
	 */
	private static function walk( WC_Product $product, float $base_price, array $active_discounts, callable $gate ): ?float {
		$product_id      = $product->get_id();
		$decimals        = wc_get_price_decimals();
		$running_price   = $base_price;
		$product_actions = DMFWC_Engine_Bootstrap::actions()->product_actions_by_priority();
		$best_discount   = DMFWC_Helper::best_discount_wins();

		foreach( $active_discounts as $discount ) {
			$verdict = (string) call_user_func( $gate, $discount );

			if( self::GATE_ABORT === $verdict ) {
				return null;
			}

			if( self::GATE_APPLY !== $verdict ) {
				continue;
			}

			if( DMFWC_Helper::is_product_excluded( $discount, (int) $product_id, (int) $product->get_parent_id() ) ) {
				continue;
			}

			$item_context = new DMFWC_Item_Context(
				[
					'discount_id'   => (int) ( $discount['id'] ?? 0 ),
					'product_id'    => $product_id,
					'parent_id'     => (int) $product->get_parent_id(),
					'current_price' => $base_price,
					'quantity'      => 1,
					'bogo_repeat'   => !empty( $discount['bogo_repeat'] ),
				]
			);

			foreach( $product_actions as $action_slug => $handler ) {
				$action_data = $discount['actions'][ $action_slug ] ?? null;

				if( null === $action_data ) {
					continue;
				}

				$new_price = $handler->apply_to_item( $action_data, $item_context );

				if( null === $new_price ) {
					continue;
				}

				$new_price = DMFWC_Helper::clamp_product_price( $base_price, (float) $new_price, $discount );
				$new_price = DMFWC_Helper::round_discounted_price( $base_price, $new_price, $discount, (string) $action_slug, $product );

				if( $best_discount && round( $new_price, $decimals ) >= round( $running_price, $decimals ) ) {
					break;
				}

				$moved         =( wc_format_decimal( $new_price, $decimals ) !== wc_format_decimal( $running_price, $decimals ) );
				$running_price = (float) $new_price;

				if( $moved && !empty( $discount['stop_processing'] ) ) {
					break 2;
				}

				break;
			}
		}

		if( wc_format_decimal( $running_price, $decimals ) === wc_format_decimal( $base_price, $decimals ) ) {
			return null;
		}

		return max( 0.0, $running_price );
	}

	/**
	 * Whether a rule can be decided from the product alone.
	 *
	 * A rule hidden on the single product page is treated as unsafe: the shopper arriving from
	 * the ad lands on that page, so a discount they would not be shown there must not reach the
	 * feed. Unknown condition types are unsafe by default, which keeps rules added by PRO or by
	 * third parties out of the feed until they opt in through the filter.
	 *
	 * @param array $discount Processed discount array.
	 *
	 * @return bool
	 */
	private static function is_feed_safe( array $discount ): bool {
		if( empty( $discount['visibility']['single_product'] ) ) {
			return false;
		}

		if( !self::has_feed_safe_conditions( $discount ) ) {
			return false;
		}

		/**
		 * Filters whether a rule may contribute to feed prices.
		 *
		 * @param bool  $is_feed_safe Whether the rule is safe to evaluate headlessly.
		 * @param array $discount     The rule being tested.
		 */
		return (bool) apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_is_feed_safe', true, $discount );
	}

	/**
	 * Whether every condition row of a rule can be answered from the product alone.
	 *
	 * @param array $discount Processed discount array.
	 *
	 * @return bool
	 */
	private static function has_feed_safe_conditions( array $discount ): bool {
		/**
		 * Filters the condition types that can be evaluated during feed generation and for the Omnibus stable price.
		 *
		 * @param array $feed_safe_condition_types Condition type slugs.
		 * @param array $discount                  The rule being tested.
		 */
		$feed_safe_condition_types = (array) apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_feed_safe_condition_types', self::$feed_safe_condition_types, $discount );

		foreach( DMFWC_Helper::get_condition_rows( $discount ) as $condition_row ) {
			if( !in_array( $condition_row['type'], $feed_safe_condition_types, true ) ) {
				return false;
			}
		}

		return true;
	}
}
