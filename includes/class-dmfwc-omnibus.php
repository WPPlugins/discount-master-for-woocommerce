<?php
// Exit if accessed directly
if( !defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * EU Omnibus note: the lowest price of the last 30 days, shown next to a price reduction.
 *
 * Off by default. While it is on, the product's stable price (DMFWC_Catalog_Price::get_stable_price(),
 * the same on every page and for every visitor) is written to a small history on the product, but
 * only when it differs from the last figure written, so the history grows with price changes rather
 * than with page views. A reduction only some visitors get (a cart or customer rule) is never
 * written; its note looks back 30 days from now over the stored prices instead.
 *
 * The history is a list of [ timestamp, price ] pairs in the product meta `_dmfwc_price_history`,
 * oldest first, each price valid until the next entry. It is trimmed to the 30 days that lead up to
 * the current price, so it stays a handful of rows per product. A product with no earlier entry
 * shows no note, because quoting a figure that was never observed would be a false claim.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes
 */
class DMFWC_Omnibus {

	/**
	 * Product meta holding the price history.
	 *
	 * @var string
	 */
	const META_KEY = '_dmfwc_price_history';

	/**
	 * Days the note looks back over.
	 *
	 * @var int
	 */
	const WINDOW_DAYS = 30;

	/**
	 * Most entries kept per product.
	 *
	 * @var int
	 */
	const MAX_ENTRIES = 60;

	/**
	 * Most variations a variable product may have for the range note to be worked out.
	 *
	 * @var int
	 */
	const MAX_VARIATIONS = 30;

	/**
	 * Whether the setting is switched on.
	 *
	 * @return bool
	 */
	public static function is_active(): bool {
		return (bool) get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_omnibus_activated', 0 );
	}

	/**
	 * The note's label, from the setting or the default.
	 *
	 * @return string
	 */
	public static function get_label(): string {
		$label = (string) get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_omnibus_custom_text', '' );

		if( '' === trim( $label ) ) {
			$label = __( 'Lowest price in the last 30 days:', 'discount-master-for-woocommerce' );
		}

		return $label;
	}

	/**
	 * Records the quoted price and appends the note to the price HTML when it is a reduction.
	 *
	 * @param string     $price_html The price HTML about to be shown.
	 * @param WC_Product $product    The product being priced.
	 * @param float      $base_price The price a rule computes from.
	 * @param float|null $new_price  The discounted price, or null when no rule moves it.
	 *
	 * @return string
	 */
	public static function filter_price_html( string $price_html, WC_Product $product, float $base_price, ?float $new_price ): string {
		if( !self::is_active() ) {
			return $price_html;
		}

		if( $product instanceof WC_Product_Variable ) {
			return self::filter_variable_price_html( $price_html, $product );
		}

		if( $product->is_type( 'grouped' ) ) {
			return $price_html;
		}

		$lowest = self::lowest_for_reduction( $product, $base_price, $new_price );

		return null === $lowest ? $price_html : $price_html . self::note_html( $lowest, $product );
	}

	/**
	 * Appends one note to a variable product's price range when any variation is reduced.
	 *
	 * Each variation is priced and recorded on its own, as on the single product page. The note
	 * quotes the lowest figure across the reduced variations, which errs on the low side. A product
	 * with more than MAX_VARIATIONS variations is left alone so an archive page stays cheap.
	 *
	 * @param string              $price_html The price range HTML.
	 * @param WC_Product_Variable $product    The variable product.
	 *
	 * @return string
	 */
	private static function filter_variable_price_html( string $price_html, WC_Product_Variable $product ): string {
		$children = $product->get_visible_children();

		/**
		 * Filters the most variations a variable product may have for its range to get the note.
		 *
		 * @param int                 $max     Default 30.
		 * @param WC_Product_Variable $product The variable product.
		 */
		$max = (int) apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_omnibus_max_variations', self::MAX_VARIATIONS, $product );

		if( empty( $children ) || count( $children ) > $max ) {
			return $price_html;
		}

		update_meta_cache( 'post', $children );

		$has_rules = !empty( DMFWC_Helper::get_active_discounts() );
		$lowest    = null;

		foreach( $children as $child_id ) {
			$variation = wc_get_product( $child_id );

			if( !$variation instanceof WC_Product ) {
				continue;
			}

			$base_price = DMFWC_Catalog_Price::get_base_price( $variation );

			if( $base_price <= 0 ) {
				continue;
			}

			$new_price = $has_rules ? DMFWC_Catalog_Price::get_display_price( $variation, $base_price ) : null;
			$found     = self::lowest_for_reduction( $variation, $base_price, $new_price );

			if( null !== $found ) {
				$display = (float) wc_get_price_to_display( $variation, [ 'price' => $found ] );
				$lowest  = ( null === $lowest ) ? $display : min( $lowest, $display );
			}
		}

		return null === $lowest ? $price_html : $price_html . self::note_html( $lowest, $product, true );
	}

	/**
	 * Records the stable price and returns the lowest earlier price when the product is reduced now.
	 *
	 * @param WC_Product $product    A simple product or a variation.
	 * @param float      $base_price The price a rule computes from.
	 * @param float|null $new_price  The discounted price, or null when no rule moves it.
	 *
	 * @return float|null Null when there is no reduction or no earlier price to quote.
	 */
	private static function lowest_for_reduction( WC_Product $product, float $base_price, ?float $new_price ): ?float {
		if( $base_price <= 0 ) {
			return null;
		}

		if( null !== $new_price ) {
			$current = $new_price;
			$before  = $base_price;
		} elseif( $product->is_on_sale() ) {
			$current = (float) $product->get_price();
			$before  = (float) $product->get_regular_price();
		} else {
			$current = (float) $product->get_price();
			$before  = $current;
		}

		if( $current <= 0 ) {
			return null;
		}

		$stable  = DMFWC_Catalog_Price::get_stable_price( $product, $base_price ) ?? $base_price;
		$history = self::record( $product, $stable );

		if( $current >= $before ) {
			return null;
		}

		if( abs( $current - $stable ) >= 0.000001 ) {
			$now     = time();
			$history = array_values(
				array_filter(
					$history,
					static function( array $entry ) use ( $now ): bool {
						return $entry[0] < $now;
					}
				)
			);

			if( empty( $history ) ) {
				return null;
			}

			$history[] = [ $now, $current ];
		}

		return self::lowest_before_current( $history );
	}

	/**
	 * Builds the note markup.
	 *
	 * @param float      $lowest  The lowest earlier price, or an already display-ready one when $display_ready.
	 * @param WC_Product $product The product shown.
	 * @param bool       $display_ready True when $lowest already went through wc_get_price_to_display().
	 *
	 * @return string
	 */
	private static function note_html( float $lowest, WC_Product $product, bool $display_ready = false ): string {
		$shown = $display_ready ? $lowest : (float) wc_get_price_to_display( $product, [ 'price' => $lowest ] );
		$note  = sprintf(
			'<small class="dmfwc-omnibus-note">%s %s</small>',
			esc_html( self::get_label() ),
			wc_price( $shown )
		);

		return apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_omnibus_note_html', ' ' . $note, $lowest, $product, $display_ready );
	}

	/**
	 * Writes the price to the product's history when it changed, and returns the history.
	 *
	 * @param WC_Product $product The product being priced.
	 * @param float      $price   The price currently quoted for it.
	 *
	 * @return array List of [ timestamp, price ] pairs, oldest first.
	 */
	public static function record( WC_Product $product, float $price ): array {
		$history = self::get_history( $product->get_id() );
		$last    = end( $history );

		if( false !== $last && abs( $last[1] - $price ) < 0.000001 ) {
			return $history;
		}

		$history[] = [ time(), $price ];
		$history   = self::trim( $history );

		update_post_meta( $product->get_id(), self::META_KEY, $history );

		return $history;
	}

	/**
	 * Records a product's stable price when it is saved, so a change nobody views is not lost.
	 *
	 * Hooked to woocommerce_update_product and woocommerce_update_product_variation. A variable parent
	 * or a grouped product has no price of its own; its variations are recorded by their own save.
	 *
	 * @param int $product_id The product or variation ID.
	 *
	 * @return void
	 */
	public static function record_on_save( $product_id ): void {
		if( !self::is_active() ) {
			return;
		}

		$product = wc_get_product( (int) $product_id );

		if( !$product instanceof WC_Product || $product->is_type( [ 'variable', 'grouped' ] ) ) {
			return;
		}

		$base = DMFWC_Catalog_Price::get_base_price( $product );

		if( $base <= 0 ) {
			return;
		}

		self::record( $product, DMFWC_Catalog_Price::get_stable_price( $product, $base ) ?? $base );
	}

	/**
	 * Reads and cleans a product's stored history.
	 *
	 * @param int $product_id The product or variation ID.
	 *
	 * @return array
	 */
	private static function get_history( int $product_id ): array {
		$stored  = get_post_meta( $product_id, self::META_KEY, true );
		$history = [];

		if( !is_array( $stored ) ) {
			return $history;
		}

		$since = (int) get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_omnibus_since', 0 );

		foreach( $stored as $entry ) {
			if( is_array( $entry ) && isset( $entry[0], $entry[1] ) && is_numeric( $entry[0] ) && is_numeric( $entry[1] ) && (int) $entry[0] >= $since ) {
				$history[] = [ (int) $entry[0], (float) $entry[1] ];
			}
		}

		return $history;
	}

	/**
	 * Drops entries that can no longer matter.
	 *
	 * The last entry starts the current price, and the note looks 30 days back from it. The entry in
	 * force at the start of that window is kept as its baseline, everything older goes.
	 *
	 * @param array $history List of [ timestamp, price ] pairs, oldest first.
	 *
	 * @return array
	 */
	private static function trim( array $history ): array {
		$count = count( $history );

		if( $count < 2 ) {
			return $history;
		}

		$cutoff = $history[ $count - 1 ][0] - self::WINDOW_DAYS * DAY_IN_SECONDS;
		$first  = 0;

		foreach( $history as $index => $entry ) {
			if( $entry[0] <= $cutoff ) {
				$first = $index;
			}
		}

		return array_slice( array_slice( $history, $first ), -self::MAX_ENTRIES );
	}

	/**
	 * The lowest price quoted in the 30 days before the current price took effect.
	 *
	 * @param array $history List of [ timestamp, price ] pairs, oldest first.
	 *
	 * @return float|null Null when there is no earlier price to quote.
	 */
	public static function lowest_before_current( array $history ): ?float {
		$count = count( $history );

		if( $count < 2 ) {
			return null;
		}

		$start  = $history[ $count - 1 ][0];
		$cutoff = $start - self::WINDOW_DAYS * DAY_IN_SECONDS;
		$lowest = null;

		for( $i = 0; $i < $count - 1; $i++ ) {
			if( $history[ $i + 1 ][0] <= $cutoff ) {
				continue;
			}

			if( null === $lowest || $history[ $i ][1] < $lowest ) {
				$lowest = $history[ $i ][1];
			}
		}

		return $lowest;
	}
}
