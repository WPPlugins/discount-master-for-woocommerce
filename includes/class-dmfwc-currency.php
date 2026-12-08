<?php
/**
 * Multi-currency support for the money amounts saved on a rule.
 *
 * A rule stores its fixed amounts, thresholds and caps in the store's base currency. A multi
 * currency plugin (WPML's WooCommerce Multilingual, WOOCS, Aelia) converts product prices to the
 * visitor's currency, so a fixed 5 off would otherwise take 5 of whatever currency the visitor
 * sees. This class scales those amounts by the current exchange rate, at read time and per
 * request, because the cached rule list is shared by every visitor and every currency.
 *
 * Percentages, quantities and the BOGO fixed amount are left alone.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Converts the money amounts of a parsed rule into the visitor's currency.
 */
class DMFWC_Currency {

	/**
	 * Cart line products whose price the engine set, each with the price it set.
	 *
	 * @var SplObjectStorage|null
	 */
	private static $cart_prices = null;

	/**
	 * The exchange rate from the base currency to the visitor's currency.
	 *
	 * 1.0 on a single currency store. Read from the first multi currency plugin found, and
	 * filterable so any other plugin can supply it.
	 *
	 * @return float The rate, never zero or negative.
	 */
	public static function get_rate(): float {
		$rate  = 1.0;
		$probe = 1000000.0;

		if ( has_filter( 'wcml_raw_price_amount' ) ) {
			$rate = (float) str_replace( ',', '.', (string) apply_filters( 'wcml_raw_price_amount', $probe ) ) / $probe; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		} elseif ( has_filter( 'woocs_exchange_value' ) && self::woocs_converts_cart() ) {
			$rate = (float) str_replace( ',', '.', (string) apply_filters( 'woocs_exchange_value', $probe ) ) / $probe; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		} elseif ( has_filter( 'wc_aelia_cs_convert' ) ) {
			$base = (string) get_option( 'woocommerce_currency' );
			$rate = (float) apply_filters( 'wc_aelia_cs_convert', $probe, $base, get_woocommerce_currency() ) / $probe; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		}

		/**
		 * Filters the exchange rate from the base currency to the visitor's currency.
		 *
		 * @since 2.5.0
		 *
		 * @param float $rate The rate. 1.0 when no multi currency plugin was found.
		 */
		$rate = (float) apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_currency_rate', $rate );

		return $rate > 0.0 ? $rate : 1.0;
	}

	/**
	 * Whether WOOCS charges the cart in the visitor's currency.
	 *
	 * With "multiple currencies at checkout" off it keeps the cart in the base currency and only
	 * converts what is displayed, so the rules must not be scaled.
	 *
	 * @return bool
	 */
	private static function woocs_converts_cart(): bool {
		global $WOOCS; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

		return ! is_object( $WOOCS ) || ! isset( $WOOCS->is_multiple_allowed ) || ! empty( $WOOCS->is_multiple_allowed );
	}

	/**
	 * Sets a cart line's discounted price and keeps WOOCS from converting it again.
	 *
	 * The engine works from prices already in the visitor's currency, so the price it sets is
	 * final. WOOCS with multiple currencies allowed converts whatever the price getter returns,
	 * so without this the cart subtotal and total were converted a second time.
	 *
	 * @param WC_Product $product The cart line's product.
	 * @param float      $price   The discounted price, in the visitor's currency.
	 *
	 * @return void
	 */
	public static function set_cart_price( WC_Product $product, float $price ): void {
		$product->set_price( $price );

		if ( null === self::$cart_prices ) {
			self::$cart_prices = new SplObjectStorage();
		}

		if ( false === has_filter( 'woocs_skip_conversion', [ __CLASS__, 'skip_woocs_conversion' ] ) ) {
			add_filter( 'woocs_skip_conversion', [ __CLASS__, 'skip_woocs_conversion' ], 10, 3 );
		}

		self::$cart_prices[ $product ] = (float) $product->get_price( 'edit' );
	}

	/**
	 * Tells WOOCS (1.5.5 and later) to leave a price set by set_cart_price() as it is.
	 *
	 * Only the price getter is skipped, and only while the product still holds the price the
	 * engine set, so its regular and sale prices and any price set later are still converted.
	 *
	 * @param mixed $skip    Whether WOOCS should skip the conversion.
	 * @param mixed $price   The price being converted.
	 * @param mixed $product The product, when WOOCS passes one.
	 *
	 * @return bool
	 */
	public static function skip_woocs_conversion( $skip, $price, $product = null ): bool {
		if ( $skip ) {
			return true;
		}

		if ( ! $product instanceof WC_Product || null === self::$cart_prices || ! isset( self::$cart_prices[ $product ] ) ) {
			return false;
		}

		global $wp_current_filter;
		$stack  = (array) $wp_current_filter;
		$parent = count( $stack ) >= 2 ? $stack[ count( $stack ) - 2 ] : '';

		if ( ! in_array( $parent, [ 'woocommerce_product_get_price', 'woocommerce_product_variation_get_price' ], true ) ) {
			return false;
		}

		return is_numeric( $price ) && abs( (float) $price - self::$cart_prices[ $product ] ) < 0.000001;
	}

	/**
	 * Converts the money amounts of every rule, when the visitor's rate is not 1.
	 *
	 * @param array $discounts Parsed rules keyed by ID.
	 *
	 * @return array The rules, unchanged on a single currency store.
	 */
	public static function convert_discounts( array $discounts ): array {
		if ( empty( $discounts ) ) {
			return $discounts;
		}

		$rate = self::get_rate();

		if ( abs( $rate - 1.0 ) < 0.0000001 ) {
			return $discounts;
		}

		foreach ( $discounts as $id => $discount ) {
			$discounts[ $id ] = self::convert_discount( $discount, $rate );
		}

		return $discounts;
	}

	/**
	 * Converts the money amounts of one rule.
	 *
	 * @param array $discount A parsed rule.
	 * @param float $rate     The exchange rate.
	 *
	 * @return array The rule with its money amounts scaled.
	 */
	public static function convert_discount( array $discount, float $rate ): array {
		foreach ( [ 'max_discount', 'min_price' ] as $key ) {
			if ( isset( $discount[ $key ] ) ) {
				$discount[ $key ] = (float) $discount[ $key ] * $rate;
			}
		}

		foreach ( [ 'cart-subtotal', 'cart-total' ] as $type ) {
			if ( isset( $discount['conditions'][ $type ]['value'] ) && is_numeric( $discount['conditions'][ $type ]['value'] ) ) {
				$discount['conditions'][ $type ]['value'] = round( (float) $discount['conditions'][ $type ]['value'] * $rate, wc_get_price_decimals() );
			}
		}

		foreach ( $discount['condition_rows'] ?? [] as $index => $row ) {
			if ( in_array( $row['type'] ?? '', [ 'cart-subtotal', 'cart-total' ], true ) && isset( $row['values']['value'] ) && is_numeric( $row['values']['value'] ) ) {
				$discount['condition_rows'][ $index ]['values']['value'] = round( (float) $row['values']['value'] * $rate, wc_get_price_decimals() );
			}
		}

		$actions = $discount['actions'] ?? [];

		foreach ( [ 'product-fixed', 'product-price', 'bundle-price' ] as $type ) {
			foreach ( $actions[ $type ] ?? [] as $key => $entry ) {
				if ( isset( $entry['amount'] ) ) {
					$actions[ $type ][ $key ]['amount'] = (float) $entry['amount'] * $rate;
				}
			}
		}

		foreach ( [ 'cart-fixed-subtotal', 'cart-fixed-total' ] as $type ) {
			if ( isset( $actions[ $type ] ) && is_numeric( $actions[ $type ] ) ) {
				$actions[ $type ] = (float) $actions[ $type ] * $rate;
			}
		}

		foreach ( [ 'shipping-fixed', 'shipping-flat' ] as $type ) {
			if ( isset( $actions[ $type ]['amount'] ) ) {
				$actions[ $type ]['amount'] = (float) $actions[ $type ]['amount'] * $rate;
			}
		}

		foreach ( [ 'product-tiered', 'bogo-tiered' ] as $type ) {
			foreach ( $actions[ $type ] ?? [] as $key => $entry ) {
				foreach ( $entry['tiers'] ?? [] as $t => $tier ) {
					if ( 'fixed' === ( $tier['type'] ?? '' ) && isset( $tier['amount'] ) ) {
						$actions[ $type ][ $key ]['tiers'][ $t ]['amount'] = (float) $tier['amount'] * $rate;
					}
				}
			}
		}

		$discount['actions'] = $actions;

		/**
		 * Filters a rule after its money amounts were scaled, so an add-on can scale its own.
		 *
		 * @since 2.5.0
		 *
		 * @param array $discount The rule.
		 * @param float $rate     The exchange rate.
		 */
		return (array) apply_filters( 'dmfwc_convert_discount', $discount, $rate );
	}
}
