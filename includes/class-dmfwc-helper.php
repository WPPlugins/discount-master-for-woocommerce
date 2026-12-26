<?php
// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Helper class for Discounts Master for Woocommerce plugin, providing various utility methods including sanitation,
 * discount retrieval, meta handling, and operator options.
 * @package    DMFWC
 * @subpackage DMFWC/includes
 * @author     PrecisionWP <contact@precisionwp.net>
 */
class DMFWC_Helper {
	/**
	 * Meta key written to an order line item when the rule is set to hide its label.
	 *
	 * add_metadata() refuses to store a row with an empty key, so a hidden label cannot simply
	 * be written as an empty string - the row would never reach the database and the discount
	 * would vanish from the order, the emails and the admin screen. The row is stored under
	 * this sentinel instead and the key is blanked at render time.
	 *
	 * @var string
	 */
	const HIDDEN_META_LABEL_KEY = 'dmfwc_discount_no_label';

	/**
	 * Makes WooCommerce quote shipping again.
	 *
	 * WooCommerce keeps the rates it quoted, after the rate filters ran, until its shipping cache
	 * version moves, so a rule that was switched off or edited would otherwise keep its free or flat
	 * shipping for a shopper whose cart has not changed.
	 *
	 * @return void
	 */
	public static function clear_shipping_rates_cache(): void {
		if( class_exists( 'WC_Cache_Helper' ) ) {
			WC_Cache_Helper::get_transient_version( 'shipping', true );
		}
	}
	
	/**
	 * Retrieves the active discounts.
	 * This function fetches and returns a list of active discounts. If the transient
	 * cache is valid and `$check_transient` is set to true, it will return the cached
	 * discounts. Otherwise, it queries the discounts from the database and updates the transient cache.
	 *
	 * @param bool $check_transient Optional. Whether to check for and use transient cache. Default is true.
	 *
	 * @return array An associative array of active discounts where the key is the discount ID
	 *               and the value is the discount metadata.
	 */
	public static function get_active_discounts( bool $check_transient = true ): array {
		$is_cacheable  = did_action( 'plugins_loaded' ) && !doing_action( 'plugins_loaded' );
		$transient_key = DMFWC::$DMFWC_PLUGIN_SLUG . '_active_discounts';
		$transient     = get_transient( $transient_key );

		if ( $check_transient && false !== $transient ) {
			return $transient;
		}

		$args = [
			'meta_query'             => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				[
					'key'     => DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_activated',
					'value'   => '1',
					'compare' => '=',
				],
			],
			'no_found_rows'          => true,
			'update_post_meta_cache' => true,
			'update_post_term_cache' => false,
		];

		$posts = self::get_discounts( $args );

		$discounts = [];

		if ( ! empty( $posts ) ) {
			foreach ( $posts as $post ) {
				$raw_meta               = DMFWC_Helper::get_discount_post_meta( $post );
				$discounts[ $post->ID ] = DMFWC_Helper::process_discount_meta( $post->ID, $raw_meta );
			}
		}

		if ( $is_cacheable ) {
			set_transient( $transient_key, $discounts, 5 * MINUTE_IN_SECONDS );
		}

		return $discounts;
	}
	
	/**
	 * Whether a product is in a product category or in one of its subcategories.
	 *
	 * `has_term()` only matches the exact category, so a rule for Clothing gave nothing on a
	 * product filed only under Clothing > Shirts. WooCommerce's own coupons count the children,
	 * and so does this. Other taxonomies keep the exact match.
	 *
	 * @param int    $term_id    The term picked in the rule.
	 * @param string $taxonomy   The taxonomy.
	 * @param int    $product_id The product (never a variation, terms live on the parent).
	 *
	 * @return bool
	 */
	public static function product_has_term( int $term_id, string $taxonomy, int $product_id ): bool {
		if ( 'product_cat' !== $taxonomy ) {
			return has_term( $term_id, $taxonomy, $product_id );
		}

		return in_array( $term_id, array_map( 'intval', wc_get_product_cat_ids( $product_id ) ), true );
	}

	/**
	 * Retrieves a list of discounts based on provided arguments.
	 * This function queries and returns discounts with specified query parameters,
	 * combining defaults with the arguments passed.
	 *
	 * @param array $args Arguments to filter the discounts query, including parameters
	 *                    such as post type, post status, order, and pagination.
	 *
	 * @return array An array of discount posts matching the provided query arguments.
	 */
	public static function get_discounts( array $args ): array {
		$defaults = [
			'post_type'      => DMFWC::$DMFWC_PLUGIN_SLUG . '_discounts',
			'post_status'    => 'publish',
			'posts_per_page' => '-1',
			'orderby'        => 'menu_order',
			'order'          => 'ASC',
		];

		return get_posts( wp_parse_args( $args, $defaults ) );
	}

	/**
	 * Runs the same discount query as get_discounts(), but hands back the WP_Query itself.
	 *
	 * Pagination needs a total, and get_discounts() cannot supply one: it goes through
	 * get_posts(), which forces `no_found_rows => true` and then discards the query object, so
	 * `found_posts` and `max_num_pages` are gone by the time the caller sees the result. Callers
	 * that only want the rows should keep using get_discounts().
	 *
	 * `suppress_filters` is left at WP_Query's default of false, unlike get_posts(), so the
	 * `posts_where` filter runs and DMFWC_Admin::title_filter() can act on a `search_by_title`
	 * argument.
	 *
	 * `discount_status` is not a WP_Query argument. A discount's state is worked out from its toggle
	 * and dates, which a query cannot read, so it is turned into a `post__in` of the matching IDs
	 * here. `[ 0 ]` stands for no match, because an empty `post__in` matches everything.
	 * The `trash` status is the one real post status: it lists the rules in the Trash.
	 *
	 * @param array $args Query arguments, merged over the discount defaults. May carry `discount_status`.
	 *
	 * @return WP_Query The executed query, carrying ->posts, ->found_posts and ->max_num_pages.
	 */
	public static function query_discounts( array $args ): WP_Query {
		$status = (string) ( $args['discount_status'] ?? '' );

		unset( $args['discount_status'] );

		if ( 'trash' === $status ) {
			$args['post_status'] = 'trash';
		} elseif ( '' !== $status ) {
			$status_ids       = self::get_discount_ids_by_status( $status );
			$args['post__in'] = ( ! empty( $status_ids ) ) ? $status_ids : [ 0 ];
		}

		$defaults = [
			'post_type'              => DMFWC::$DMFWC_PLUGIN_SLUG . '_discounts',
			'post_status'            => 'publish',
			'posts_per_page'         => 10,
			'paged'                  => 1,
			'orderby'                => 'menu_order',
			'order'                  => 'ASC',
			'update_post_meta_cache' => true,
			'update_post_term_cache' => false,
		];

		return new WP_Query( wp_parse_args( $args, $defaults ) );
	}

	/**
	 * Resolves the lifecycle state of a single discount.
	 *
	 * This is the rule the Discounts list table applies inline (see
	 * admin/partials/tabs/content-tab-discounts-content.php): a discount is Active when it is
	 * activated and inside its window, Scheduled before that window opens, Expired once it has
	 * closed, and Inactive whenever the activation toggle is off. It lives here so the dashboard
	 * counters and the dashboard table cannot drift away from the list.
	 *
	 * @param int $discount_id The discount post ID.
	 *
	 * @return string One of 'active', 'scheduled', 'expired' or 'inactive'.
	 */
	public static function get_discount_status( int $discount_id ): string {
		$prefix    = DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_';
		$activated = get_post_meta( $discount_id, $prefix . 'activated', true );

		if ( empty( $activated ) ) {
			return 'inactive';
		}

		$now        = current_time( 'timestamp' ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- Matches the comparison the Discounts list already makes.
		$start_date = get_post_meta( $discount_id, $prefix . 'start_date', true );
		$end_date   = get_post_meta( $discount_id, $prefix . 'end_date', true );
		$start_ts   = empty( $start_date ) ? false : strtotime( $start_date );
		$end_ts     = empty( $end_date ) ? false : strtotime( $end_date );

		if ( false !== $end_ts && $now > $end_ts ) {
			return 'expired';
		}

		if ( false !== $start_ts && $now < $start_ts ) {
			return 'scheduled';
		}

		return 'active';
	}

	/**
	 * Counts published discounts by lifecycle state and finds the next scheduled change.
	 *
	 * Deliberately not cached. get_discounts() is a single query that primes the meta cache, so
	 * the whole loop costs one round trip and the counters can never go stale behind an edit.
	 *
	 * @return array {
	 *     @type int      $total      Published discounts.
	 *     @type int      $active     Activated and inside the schedule window.
	 *     @type int      $inactive   Activation toggle off.
	 *     @type int      $scheduled  Activated, but the start date has not arrived.
	 *     @type int      $expired    Activated, but the end date has passed.
	 *     @type int      $ending_soon Active, and ending within the next seven days.
	 *     @type int      $unused     Active for over 30 days and never used on an order.
	 *     @type int|null $next_ts    Timestamp of the next start or end, null when nothing is pending.
	 *     @type string   $next_type  Either 'start' or 'end'.
	 *     @type string   $next_title Title of the discount that changes next.
	 * }
	 */
	public static function get_discount_stats(): array {
		$stats = [
			'total'       => 0,
			'active'      => 0,
			'inactive'    => 0,
			'scheduled'   => 0,
			'expired'     => 0,
			'ending_soon' => 0,
			'unused'      => 0,
			'next_ts'     => null,
			'next_type'   => '',
			'next_title'  => '',
		];

		$discounts = self::get_discounts( [] );

		if ( empty( $discounts ) ) {
			return $stats;
		}

		$now    = current_time( 'timestamp' ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- Matches the comparison the Discounts list already makes.
		$prefix = DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_';

		foreach ( $discounts as $discount ) {
			$status = self::get_discount_status( $discount->ID );

			$stats['total'] ++;
			$stats[ $status ] ++;

			if ( 'inactive' === $status ) {
				continue;
			}

			$start_date = get_post_meta( $discount->ID, $prefix . 'start_date', true );
			$end_date   = get_post_meta( $discount->ID, $prefix . 'end_date', true );

			$boundaries = [
				'start' => empty( $start_date ) ? false : strtotime( $start_date ),
				'end'   => empty( $end_date ) ? false : strtotime( $end_date ),
			];

			if ( 'active' === $status && false !== $boundaries['end'] && $boundaries['end'] > $now && $boundaries['end'] <= $now + WEEK_IN_SECONDS ) {
				$stats['ending_soon'] ++;
			}

			if ( 'active' === $status && 0 === DMFWC_Usage::get_usage_count( (int) $discount->ID ) && strtotime( $discount->post_date_gmt . ' UTC' ) < time() - ( 30 * DAY_IN_SECONDS ) ) {
				$stats['unused'] ++;
			}

			foreach ( $boundaries as $type => $timestamp ) {
				if ( false === $timestamp || $timestamp <= $now ) {
					continue;
				}

				if ( null === $stats['next_ts'] || $timestamp < $stats['next_ts'] ) {
					$stats['next_ts']    = $timestamp;
					$stats['next_type']  = $type;
					$stats['next_title'] = $discount->post_title;
				}
			}
		}

		return $stats;
	}

	/**
	 * The lifecycle states a discount can be filtered by on the Discounts list.
	 *
	 * @return string[] Slugs, in the order the list's filter links show them.
	 */
	public static function get_discount_statuses(): array {
		return [ 'active', 'scheduled', 'expired', 'inactive' ];
	}

	/**
	 * Counts the discount rules in the Trash.
	 *
	 * @return int Trashed rules. wp_count_posts() caches the figure and core clears it on every status change.
	 */
	public static function count_trashed_discounts(): int {
		$counts = wp_count_posts( DMFWC::$DMFWC_PLUGIN_SLUG . '_discounts' );

		return (int) ( $counts->trash ?? 0 );
	}

	/**
	 * Finds the discounts that are in one lifecycle state.
	 *
	 * The state is worked out from the activation toggle and the dates, so it cannot be put in a
	 * WP_Query. The Discounts list asks for the IDs here and hands them to `post__in`.
	 *
	 * @param string $status One of get_discount_statuses().
	 *
	 * @return int[] Discount post IDs, in list order. Empty for an unknown state.
	 */
	public static function get_discount_ids_by_status( string $status ): array {
		if ( ! in_array( $status, self::get_discount_statuses(), true ) ) {
			return [];
		}

		$ids = [];

		foreach ( self::get_discounts( [] ) as $discount ) {
			if ( $status === self::get_discount_status( $discount->ID ) ) {
				$ids[] = (int) $discount->ID;
			}
		}

		return $ids;
	}

	/**
	 * Builds the lines that describe what a discount does, one per action, as the Discounts list prints them.
	 *
	 * The markup carries <strong> and, for amounts, wc_price() output with <bdi>, so print it through
	 * wp_kses() with the post allow-list plus `bdi`. Pro adds its own actions through the
	 * `dmfwc_discount_table_actions` filter.
	 *
	 * @param array $discount_meta The discount's meta as returned by get_post_meta( $id ) with no key.
	 *
	 * @return string[] One entry per action. Never empty: a discount without actions gets a "No actions" line.
	 */
	public static function get_discount_action_lines( array $discount_meta ): array {
		$actions          = [];
		$discount_actions = maybe_unserialize( $discount_meta[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions' ][0] ?? [] );

		if( !empty( $discount_actions ) ) {
			foreach( $discount_actions as $discount_actions_key => $discount_action ) {
				if( empty( $discount_actions_key ) ) {
					continue;
				}

				$discount_action_amount = maybe_unserialize( $discount_meta[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_amount' ][0] ?? [] );
				$discount_action_amount = $discount_action_amount[ $discount_actions_key ] ?? '';

				if( 'product-fixed' === $discount_action ) {
					$actions['product-fixed'] = '<strong>' . __( 'Fixed amount off product price', 'discount-master-for-woocommerce' ) . '</strong>: ' . wc_price( $discount_action_amount );
				} elseif ( 'product-percentage' === $discount_action ) {
					$actions['product-percentage'] = '<strong>' . __( 'Percentage off product price', 'discount-master-for-woocommerce' ) . '</strong>: ' . $discount_action_amount . '%';
				} elseif ( 'cart-fixed-subtotal' === $discount_action ) {
					$actions['cart-fixed-subtotal'] = '<strong>' . __( 'Fixed amount off cart subtotal', 'discount-master-for-woocommerce' ) . '</strong>: ' . wc_price( $discount_action_amount );
				} elseif ( 'cart-percentage-subtotal' === $discount_action ) {
					$actions['cart-percentage-subtotal'] = '<strong>' . __( 'Percentage off cart subtotal', 'discount-master-for-woocommerce' ) . '</strong>: ' . $discount_action_amount . '%';
				} elseif ( 'cart-fixed-total' === $discount_action ) {
					$actions['cart-fixed-total'] = '<strong>' . __( 'Fixed amount off cart total', 'discount-master-for-woocommerce' ) . '</strong>: ' . wc_price( $discount_action_amount );
				} elseif ( 'cart-percentage-total' === $discount_action ) {
					$actions['cart-percentage-total'] = '<strong>' . __( 'Percentage off cart total', 'discount-master-for-woocommerce' ) . '</strong>: ' . $discount_action_amount . '%';
				} elseif ( 'shipping-fixed' === $discount_action ) {
					$actions['shipping-fixed'] = '<strong>' . __( 'Fixed amount off shipping cost', 'discount-master-for-woocommerce' ) . '</strong>: ' . wc_price( $discount_action_amount );
				} elseif ( 'shipping-percentage' === $discount_action ) {
					$actions['shipping-percentage'] = '<strong>' . __( 'Percentage off shipping cost', 'discount-master-for-woocommerce' ) . '</strong>: ' . $discount_action_amount . '%';
				} elseif ( 'free-shipping' === $discount_action ) {
					$actions['free-shipping'] = '<strong>' . __( 'Free shipping', 'discount-master-for-woocommerce' ) . '</strong>';
				} elseif ( 'shipping-flat' === $discount_action ) {
					$actions['shipping-flat'] = '<strong>' . __( 'Flat shipping rate', 'discount-master-for-woocommerce' ) . '</strong>: ' . wc_price( $discount_action_amount );
				} elseif ( 'bogo-percentage' === $discount_action ) {
					$discount_action_bogo_qty   = maybe_unserialize( $discount_meta[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_bogo_quantity' ][0] ?? [] );
					$discount_action_bogo_qty   = $discount_action_bogo_qty[ $discount_actions_key ] ?? '';
					$actions['bogo-percentage'] = '<strong>' . __( 'Buy X get 1 at % off (BOGO)', 'discount-master-for-woocommerce' ) . '</strong>: ' . $discount_action_bogo_qty . ' × ' . $discount_action_amount . '%';
				} elseif ( 'bundle-price' === $discount_action ) {
					$discount_action_bogo_qty = maybe_unserialize( $discount_meta[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_bogo_quantity' ][0] ?? [] );
					$discount_action_bogo_qty = is_array( $discount_action_bogo_qty ) ? (int) ( $discount_action_bogo_qty[ $discount_actions_key ] ?? 0 ) : 0;
					$actions['bundle-price']  = '<strong>' . __( 'Bundle price (any N for a fixed price)', 'discount-master-for-woocommerce' ) . '</strong>: ' . sprintf(
						/* translators: 1: number of items in a bundle, 2: formatted bundle price. */
						__( 'Any %1$s for %2$s', 'discount-master-for-woocommerce' ),
						esc_html( (string) max( 1, $discount_action_bogo_qty ) ),
						wc_price( $discount_action_amount )
					);
				} elseif ( 'bogo-free' === $discount_action ) {
					$discount_action_bogo_qty = maybe_unserialize( $discount_meta[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_bogo_quantity' ][0] ?? [] );
					$discount_action_bogo_qty = is_array( $discount_action_bogo_qty ) ? (int) ( $discount_action_bogo_qty[ $discount_actions_key ] ?? 0 ) : 0;
					$actions['bogo-free']     = '<strong>' . __( 'Buy X get 1 free (BOGO)', 'discount-master-for-woocommerce' ) . '</strong>: ' . sprintf(
						/* translators: %s: number of items the customer must buy. */
						__( 'Buy %s, get 1 free', 'discount-master-for-woocommerce' ),
						esc_html( (string) max( 1, $discount_action_bogo_qty ) )
					);
				} elseif ( 'bogo-tiered' === $discount_action ) {
					$discount_action_tier_qty    = maybe_unserialize( $discount_meta[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_bogo_tier_qty' ][0] ?? [] );
					$discount_action_tier_amount = maybe_unserialize( $discount_meta[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_bogo_tier_amount' ][0] ?? [] );
					$discount_action_tier_type   = maybe_unserialize( $discount_meta[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_bogo_tier_type' ][0] ?? [] );
					$discount_action_tier_qty    = is_array( $discount_action_tier_qty ) ? ( $discount_action_tier_qty[ $discount_actions_key ] ?? [] ) : [];
					$discount_action_tier_amount = is_array( $discount_action_tier_amount ) ? ( $discount_action_tier_amount[ $discount_actions_key ] ?? [] ) : [];
					$discount_action_tier_type   = is_array( $discount_action_tier_type ) ? ( $discount_action_tier_type[ $discount_actions_key ] ?? [] ) : [];
					$discount_action_tiers       = [];

					if( is_array( $discount_action_tier_qty ) && is_array( $discount_action_tier_amount ) ) {
						foreach( $discount_action_tier_qty as $tier_key => $tier_quantity ) {
							if( '' === $tier_quantity || !isset( $discount_action_tier_amount[ $tier_key ] ) || '' === $discount_action_tier_amount[ $tier_key ] ) {
								continue;
							}

							$tier_type  = is_array( $discount_action_tier_type ) ? ( $discount_action_tier_type[ $tier_key ] ?? 'percentage' ) : 'percentage';
							$tier_value = ( 'fixed' === $tier_type )
								? wc_price( (float) $discount_action_tier_amount[ $tier_key ] )
								: esc_html( $discount_action_tier_amount[ $tier_key ] ) . '%';

							$discount_action_tiers[] = esc_html( $tier_quantity ) . ' × ' . $tier_value;
						}
					}

					if( !empty( $discount_action_tiers ) ) {
						$actions['bogo-tiered'] = '<strong>' . __( 'Tiered: Buy X get 1 at % or fixed amount off (BOGO)', 'discount-master-for-woocommerce' ) . '</strong>: ' . implode( ', ', $discount_action_tiers );
					}
				} elseif ( 'product-tiered' === $discount_action ) {
					$discount_action_tier_min    = maybe_unserialize( $discount_meta[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_tier_min_qty' ][0] ?? [] );
					$discount_action_tier_type   = maybe_unserialize( $discount_meta[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_tier_type' ][0] ?? [] );
					$discount_action_tier_amount = maybe_unserialize( $discount_meta[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_tier_amount' ][0] ?? [] );
					$discount_action_tier_min    = is_array( $discount_action_tier_min ) ? ( $discount_action_tier_min[ $discount_actions_key ] ?? [] ) : [];
					$discount_action_tier_type   = is_array( $discount_action_tier_type ) ? ( $discount_action_tier_type[ $discount_actions_key ] ?? [] ) : [];
					$discount_action_tier_amount = is_array( $discount_action_tier_amount ) ? ( $discount_action_tier_amount[ $discount_actions_key ] ?? [] ) : [];
					$discount_action_tiers       = [];

					if( is_array( $discount_action_tier_min ) && is_array( $discount_action_tier_amount ) ) {
						foreach( $discount_action_tier_min as $tier_key => $tier_min_qty ) {
							if( empty( $tier_min_qty ) || !isset( $discount_action_tier_amount[ $tier_key ] ) || '' === $discount_action_tier_amount[ $tier_key ] ) {
								continue;
							}

							$tier_type  = is_array( $discount_action_tier_type ) ? ( $discount_action_tier_type[ $tier_key ] ?? 'percentage' ) : 'percentage';
							$tier_value = ( 'fixed' === $tier_type )
								? wc_price( (float) $discount_action_tier_amount[ $tier_key ] )
								: esc_html( $discount_action_tier_amount[ $tier_key ] ) . '%';

							$discount_action_tiers[] = esc_html( $tier_min_qty ) . '+ → ' . $tier_value;
						}
					}

					if( !empty( $discount_action_tiers ) ) {
						$actions['product-tiered'] = '<strong>' . __( 'Product tiered discount', 'discount-master-for-woocommerce' ) . '</strong>: ' . implode( ', ', $discount_action_tiers );
					}
				}

				$actions = array_unique( $actions );
			}
		}

		$actions = apply_filters( 'dmfwc_discount_table_actions', $actions, $discount_actions, $discount_meta );

		if( empty( $actions ) ) {
			$actions[] = sprintf( '<strong>%s</strong>', esc_html__( 'No actions', 'discount-master-for-woocommerce' ) );
		}

		return $actions;
	}

	/**
	 * The discounts that have been used on the most orders.
	 *
	 * Reads the usage count DMFWC_Usage keeps on each rule, so it costs one query and never touches
	 * the orders table. The count follows the order's status, which means an order that is later
	 * cancelled or refunded stops counting.
	 *
	 * @param int $limit How many to return.
	 *
	 * @return array[] Each `[ 'id' => int, 'title' => string, 'count' => int, 'status' => string ]`, most used first.
	 *                 Discounts that have never been used are left out.
	 */
	public static function get_top_discounts( int $limit = 5 ): array {
		$posts = self::get_discounts(
			[
				'posts_per_page' => max( 1, $limit ),
				'meta_key'       => DMFWC_Usage::COUNT_META_KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- A handful of rules; ordering by the usage count is the point.
				'meta_value_num' => 0,
				'meta_compare'   => '>',
				'orderby'        => 'meta_value_num',
				'order'          => 'DESC',
			]
		);

		$top = [];

		foreach ( $posts as $post ) {
			$top[] = [
				'id'     => (int) $post->ID,
				'title'  => $post->post_title,
				'count'  => DMFWC_Usage::get_usage_count( (int) $post->ID ),
				'status' => self::get_discount_status( (int) $post->ID ),
			];
		}

		return $top;
	}

	/**
	 * Things on the Dashboard that want the shop owner's attention.
	 *
	 * Only what the discounts themselves say is looked at, so it costs nothing beyond the stats the
	 * Dashboard already has. Pro and add-ons add their own through the `dmfwc_dashboard_notices`
	 * filter, which is how an invalid license reaches this panel.
	 *
	 * @param array $stats The result of get_discount_stats().
	 *
	 * @return array[] Each `[ 'level' => 'warn'|'info', 'message' => string, 'url' => string, 'link' => string ]`.
	 *                 `url` and `link` may be empty.
	 */
	public static function get_dashboard_notices( array $stats ): array {
		$list_url = admin_url( 'admin.php?page=' . DMFWC::$DMFWC_PLUGIN_SLUG . '-discounts' );
		$notices  = [];

		if ( ! empty( $stats['ending_soon'] ) ) {
			$notices[] = [
				'level'   => 'warn',
				'message' => sprintf(
					/* translators: %s: number of discounts. */
					_n( '%s active discount ends within the next 7 days.', '%s active discounts end within the next 7 days.', (int) $stats['ending_soon'], 'discount-master-for-woocommerce' ),
					number_format_i18n( (int) $stats['ending_soon'] )
				),
				'url'     => add_query_arg( 'discount_status', 'active', $list_url ),
				'link'    => __( 'View discounts', 'discount-master-for-woocommerce' ),
			];
		}

		if ( ! empty( $stats['expired'] ) ) {
			$notices[] = [
				'level'   => 'info',
				'message' => sprintf(
					/* translators: %s: number of discounts. */
					_n( '%s discount has ended but is still switched on.', '%s discounts have ended but are still switched on.', (int) $stats['expired'], 'discount-master-for-woocommerce' ),
					number_format_i18n( (int) $stats['expired'] )
				),
				'url'     => add_query_arg( 'discount_status', 'expired', $list_url ),
				'link'    => __( 'View discounts', 'discount-master-for-woocommerce' ),
			];
		}

		if ( ! empty( $stats['unused'] ) ) {
			$notices[] = [
				'level'   => 'info',
				'message' => sprintf(
					/* translators: %s: number of discounts. */
					_n( '%s active discount has not been used on any order in over 30 days.', '%s active discounts have not been used on any order in over 30 days.', (int) $stats['unused'], 'discount-master-for-woocommerce' ),
					number_format_i18n( (int) $stats['unused'] )
				),
				'url'     => add_query_arg( 'discount_status', 'active', $list_url ),
				'link'    => __( 'View discounts', 'discount-master-for-woocommerce' ),
			];
		}

		/**
		 * Filters the notices shown in the Dashboard's attention panel.
		 *
		 * @param array[] $notices Each `[ 'level' => 'warn'|'info', 'message' => string, 'url' => string, 'link' => string ]`.
		 * @param array   $stats   The result of DMFWC_Helper::get_discount_stats().
		 */
		$notices = apply_filters( 'dmfwc_dashboard_notices', $notices, $stats );

		return is_array( $notices ) ? array_values( $notices ) : [];
	}

	/**
	 * Resolves the HPOS orders table name.
	 *
	 * Read from the data store rather than concatenated onto $wpdb->prefix by hand, so a rename or
	 * a non-default prefix cannot silently point the savings aggregates at a table that does not
	 * exist. Falls back to the documented name on installs predating the public accessor.
	 *
	 * @return string Fully-prefixed table name.
	 */
	private static function get_hpos_orders_table(): string {
		global $wpdb;

		if ( is_callable( [ '\Automattic\WooCommerce\Internal\DataStores\Orders\OrdersTableDataStore', 'get_orders_table_name' ] ) ) {
			return \Automattic\WooCommerce\Internal\DataStores\Orders\OrdersTableDataStore::get_orders_table_name();
		}

		return $wpdb->prefix . 'wc_orders';
	}

	/**
	 * Resolves the HPOS order meta table name. See get_hpos_orders_table() for the rationale.
	 *
	 * @return string Fully-prefixed table name.
	 */
	private static function get_hpos_meta_table(): string {
		global $wpdb;

		if ( is_callable( [ '\Automattic\WooCommerce\Internal\DataStores\Orders\OrdersTableDataStore', 'get_meta_table_name' ] ) ) {
			return \Automattic\WooCommerce\Internal\DataStores\Orders\OrdersTableDataStore::get_meta_table_name();
		}

		return $wpdb->prefix . 'wc_orders_meta';
	}

	/**
	 * Copies pre-2.0.0 savings meta out of wp_postmeta into wc_orders_meta.
	 *
	 * Earlier builds wrote _dmfwc_you_saved with update_post_meta(), which always targets
	 * wp_postmeta. On a store that already had HPOS enabled, that history landed in a table the
	 * dashboard no longer reads, and WooCommerce's own migration runs only once at enable time so
	 * it will never pick those rows up.
	 *
	 * Idempotent. The LEFT JOIN skips any order that already carries the key, which makes this a
	 * no-op on a store running HPOS in compatibility mode, where WooCommerce keeps both tables in
	 * sync itself. Runs in batches across admin page loads so a large order table cannot time out,
	 * and marks itself complete on the first run where every key comes back short of a full batch.
	 *
	 * One query per meta key rather than one IN () pass, so that meta_key is only ever compared
	 * against a bound literal. wp_postmeta and wc_orders_meta are not guaranteed to share a
	 * collation - a cross-server migration is enough to split them - and MySQL refuses a
	 * column-to-column comparison across collations outright, where a literal adapts to whichever
	 * column it is measured against.
	 *
	 * @return void
	 */
	public static function backfill_hpos_savings_meta(): void {
		$option_key = DMFWC::$DMFWC_PLUGIN_SLUG . '_hpos_meta_backfill_done';

		if ( '1' === get_option( $option_key, '' ) ) {
			return;
		}

		$hpos_active = class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' )
			&& \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();

		if ( ! $hpos_active ) {
			return;
		}

		global $wpdb;

		$orders_table = self::get_hpos_orders_table();
		$meta_table   = self::get_hpos_meta_table();
		$batch_size   = 2000;
		$copied       = 0;
		$complete     = true;

		foreach ( [ '_dmfwc_you_saved', '_dmfwc_cart_applied_discounts' ] as $meta_key ) {
			// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table names are resolved from the WooCommerce data store above; every value is passed to prepare().
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time schema migration; there is no CRUD equivalent for a bulk meta copy.
			$inserted = $wpdb->query(
				$wpdb->prepare(
					"INSERT INTO {$meta_table} ( order_id, meta_key, meta_value )
					SELECT legacy.post_id, legacy.meta_key, legacy.meta_value
					FROM {$wpdb->postmeta} AS legacy
					INNER JOIN {$orders_table} AS orders ON orders.id = legacy.post_id
					LEFT JOIN {$meta_table} AS existing
						ON existing.order_id = legacy.post_id AND existing.meta_key = %s
					WHERE legacy.meta_key = %s
					AND existing.id IS NULL
					LIMIT %d",
					$meta_key,
					$meta_key,
					$batch_size
				)
			);
			// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
			// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

			if ( false === $inserted ) {
				$complete = false;
				break;
			}

			$copied += $inserted;

			if ( $inserted >= $batch_size ) {
				$complete = false;
			}
		}

		if ( $copied > 0 ) {
			delete_transient( DMFWC::$DMFWC_PLUGIN_SLUG . '_savings_stats_v3' );
		}

		if ( $complete ) {
			update_option( $option_key, '1', false );
		}
	}

	/**
	 * Aggregates what the plugin has actually saved customers, for the dashboard money cards.
	 *
	 * Reads the `_dmfwc_you_saved` order meta written at checkout by
	 * DMFWC_Public::persist_order_savings(), on either checkout path. Which tables hold that meta
	 * depends on how the
	 * store is configured, so the table and column names are resolved from
	 * OrderUtil::custom_orders_table_usage_is_enabled() before the queries are built: HPOS keeps
	 * orders in `wc_orders` / `wc_orders_meta`, legacy storage keeps them in `posts` / `postmeta`.
	 * Only identifiers differ between the two - the query shape is identical.
	 *
	 * `_dmfwc_you_saved` is written for every order that had a plugin session, including ones
	 * where nothing was discounted, so the order counter tests for a value above zero instead of
	 * merely for the key existing.
	 *
	 * The direct query is deliberate: the alternative is loading every paid order into memory to
	 * add up a single meta value. Successful results are cached for an hour.
	 *
	 * Only a *successful* aggregate is cached. Caching the degraded `available => false` result
	 * would pin a transient failure - WooCommerce still booting, a plugin conflict - onto the
	 * screen for an hour after the cause has gone. The `_v2` suffix on the key exists for the same
	 * reason: an earlier build cached `available => false` whenever HPOS was detected, and that
	 * value has to be stepped over rather than waited out.
	 *
	 * @return array {
	 *     @type bool  $available   False when WooCommerce is not loaded.
	 *     @type float $saved_30d   Total saved across paid orders in the last 30 days.
	 *     @type float $saved_total Total saved across all paid orders.
	 *     @type int   $orders_30d  Paid orders in the last 30 days that carried a discount.
	 *     @type int   $orders_all  All paid orders in the last 30 days.
	 * }
	 */
	/**
	 * Allowed refresh intervals (seconds) for the savings-stats transient, keyed
	 * by TTL and valued by the admin-facing label. Shared by the settings panel
	 * (renders the options) and get_savings_stats() (validates the stored one),
	 * so the two can never drift apart.
	 * @return array
	 */
	public static function get_savings_cache_duration_options(): array {
		return [
			900   => __( '15 minutes', 'discount-master-for-woocommerce' ),
			1800  => __( '30 minutes', 'discount-master-for-woocommerce' ),
			3600  => __( '1 hour', 'discount-master-for-woocommerce' ),
			10800 => __( '3 hours', 'discount-master-for-woocommerce' ),
			21600 => __( '6 hours', 'discount-master-for-woocommerce' ),
			43200 => __( '12 hours', 'discount-master-for-woocommerce' ),
			86400 => __( '24 hours', 'discount-master-for-woocommerce' ),
		];
	}

	/**
	 * Allowed values for the per-discount "Products already on sale" select, keyed by
	 * stored value and valued by the admin-facing label. The empty key defers to the
	 * global setting, which is why it is stored rather than resolved at save time -
	 * see discount_includes_on_sale().
	 * @return array
	 */
	public static function get_on_sale_policy_options(): array {
		return [
			''        => __( 'Use global setting', 'discount-master-for-woocommerce' ),
			'include' => __( 'Include products already on sale', 'discount-master-for-woocommerce' ),
			'exclude' => __( 'Exclude products already on sale', 'discount-master-for-woocommerce' ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- Settings label map, not query args; no get_posts() call involved.
		];
	}

	/**
	 * Allowed values for the per-discount "Discount text" select, keyed by stored value and
	 * valued by the admin-facing label. Shared by the Display tab (renders the options) and
	 * process_discount_meta() (validates the stored one), so the two can never drift apart.
	 *
	 * 'action' is the default and reproduces the wording the plugin has always used - see
	 * get_discount_action_label(). The other three read the rule's own title, its description,
	 * or a free-text string, and fall back to 'action' when the source they name is empty.
	 * @return array
	 */
	public static function get_discount_meta_source_options(): array {
		return [
			'action'      => __( 'Discount action, e.g. "10% off"', 'discount-master-for-woocommerce' ),
			'title'       => __( 'Discount title', 'discount-master-for-woocommerce' ),
			'description' => __( 'Discount description', 'discount-master-for-woocommerce' ),
			'custom'      => __( 'Custom text', 'discount-master-for-woocommerce' ),
		];
	}

	/**
	 * Allowed values for the global "Products already on sale" setting. The same map minus
	 * the deferring option, since there is nothing above it to defer to. Shared by the
	 * settings panel (renders the options) and save_settings() (validates the submitted
	 * one), so the two can never drift apart.
	 * @return array
	 */
	public static function get_global_on_sale_policy_options(): array {
		$options = self::get_on_sale_policy_options();

		unset( $options[''] );

		return $options;
	}

	/**
	 * Whether a rule may discount a product that WooCommerce already has on sale.
	 *
	 * The per-rule value wins; an empty one falls back to the global option, which defaults
	 * to 'include' so an install that predates this setting keeps behaving exactly as it did.
	 * The global is read here rather than folded into process_discount_meta() on purpose:
	 * that array is cached in the dmfwc_active_discounts transient, so baking the option in
	 * would leave a settings change invisible until the transient expired, or force a delete
	 * on every settings save. The option is autoloaded, so reading it per call is cheap.
	 *
	 * @param array $discount Processed discount array (as returned by process_discount_meta()).
	 *
	 * @return bool True when products on sale still qualify for the rule.
	 */
	public static function discount_includes_on_sale( array $discount ): bool {
		$policy = $discount['on_sale_products'] ?? '';

		if ( ! array_key_exists( $policy, self::get_on_sale_policy_options() ) ) {
			$policy = '';
		}

		if ( '' === $policy ) {
			$policy = (string) get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_on_sale_products', 'include' );
		}

		$includes = ( 'exclude' !== $policy );

		return (bool) apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_includes_on_sale', $includes, $discount );
	}

	/**
	 * Whether Best discount wins is on in the Pricing settings.
	 *
	 * Off, a product takes the price of the last rule that discounts it and every cart discount
	 * comes off. On, a product takes the lowest price any rule gives it and only the biggest cart
	 * discount comes off.
	 *
	 * @since 2.4.0
	 *
	 * @return bool
	 */
	public static function best_discount_wins(): bool {
		return ! empty( get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_best_discount_activated', 0 ) );
	}

	/**
	 * Choices for the "Round discounted prices" setting on the Pricing panel. Shared by the
	 * panel and save_settings(), so the two cannot drift apart. The empty key is Off, which is
	 * also what an install that never saved the setting reads.
	 *
	 * @return array<string, string> Saved value to label.
	 */
	public static function get_round_prices_options(): array {
		return [
			''        => __( 'Off', 'discount-master-for-woocommerce' ),
			'nearest' => __( 'Nearest whole number', 'discount-master-for-woocommerce' ),
			'up'      => __( 'Round up to a whole number', 'discount-master-for-woocommerce' ),
			'end_99'  => __( 'End in .99', 'discount-master-for-woocommerce' ),
			'end_95'  => __( 'End in .95', 'discount-master-for-woocommerce' ),
		];
	}

	/**
	 * Rounds a discounted unit price the way the "Round discounted prices" setting asks.
	 *
	 * Runs right after clamp_product_price(), at every place a product action's price is taken,
	 * so the cart, the shop page, the feeds and the price history agree. Only the plain product
	 * actions (`product-*`: percentage, fixed, set price, tiered) are rounded. BOGO and bundle
	 * price return a blended price over several units, and rounding that would change the deal.
	 *
	 * The endings go to the nearer of the two prices with that ending (13.33 becomes 12.99), and
	 * do nothing in a shop with fewer than 2 price decimals. A rounded price is not used, and the
	 * unrounded price stands, when it is not below the price the rule started from, makes a paid
	 * product free, breaks the rule's price floor or discount cap, or rounds up so far that less
	 * than half of the saving is left (a cheap item at 0.50 is never sold at 0.95).
	 *
	 * With a product given, the rounding is done on the price the shop shows (with or without tax,
	 * per "Display prices in the shop"), then turned back into the stored price (a whole-cent one
	 * when it shows the same), so a shop that enters prices without tax and shows them with tax
	 * still shows 16.99. The guards above keep
	 * their stored-price meaning. WooCommerce rounds the tax on one item to the cent, so a few shown
	 * prices cannot be reached by any stored price (at 20% VAT, 15.99 never shows); then the other
	 * neighbouring price one unit away is tried (16.99), under the same guards, and only when that
	 * cannot be shown either does the unrounded price stand. Without a product the stored price is
	 * rounded, as before.
	 *
	 * @param float           $baseline    The unit price the action computed from.
	 * @param float           $new_price   The discounted unit price, after the rule's cap and floor.
	 * @param array           $discount    Processed discount array (as returned by process_discount_meta()).
	 * @param string          $action_slug The action that produced the price.
	 * @param WC_Product|null $product     Optional. The product priced, to round the price the shop shows.
	 *
	 * @return float The unit price to charge.
	 */
	public static function round_discounted_price( float $baseline, float $new_price, array $discount, string $action_slug, ?WC_Product $product = null ): float {
		$mode = (string) get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_round_prices', '' );

		if ( '' === $mode || 0 !== strpos( $action_slug, 'product-' ) || $new_price >= $baseline ) {
			return $new_price;
		}

		$tax_factor = ( null !== $product ) ? (float) wc_get_price_to_display( $product, [ 'price' => 10000 ] ) / 10000 : 1.0;

		if ( $tax_factor <= 0 || abs( $tax_factor - 1 ) < 0.000001 ) {
			$tax_factor = 1.0;
		}

		$shown_price = ( 1.0 === $tax_factor ) ? $new_price : (float) wc_get_price_to_display( $product, [ 'price' => $new_price ] );
		$rounded     = self::round_to_price_mode( $shown_price, $mode );

		if ( null === $rounded ) {
			return $new_price;
		}

		if ( 1.0 !== $tax_factor ) {
			$decimals = wc_get_price_decimals();

			$other   = ( 'up' === $mode || $rounded <= $shown_price ) ? $rounded + 1 : $rounded - 1;
			$targets = [ $rounded, $other ];
			$rounded = null;

			foreach ( $targets as $target ) {
				$wanted = wc_format_decimal( $target, $decimals );
				$exact  = round( $target / $tax_factor, wc_get_rounding_precision() );

				foreach ( [ round( $exact, $decimals ), $exact ] as $candidate ) {
					if ( wc_format_decimal( wc_get_price_to_display( $product, [ 'price' => $candidate ] ), $decimals ) === $wanted ) {
						$rounded = $candidate;
						break 2;
					}
				}
			}

			if ( null === $rounded ) {
				return $new_price;
			}
		}

		$min_price    = $discount['min_price'] ?? null;
		$max_discount = $discount['max_discount'] ?? null;

		if ( $rounded >= $baseline || ( $rounded <= 0 && $new_price > 0 ) ) {
			return $new_price;
		}

		if ( null !== $min_price && $rounded < (float) $min_price ) {
			return $new_price;
		}

		if ( null !== $max_discount && $baseline - $rounded > (float) $max_discount + 0.000001 ) {
			return $new_price;
		}

		if ( $rounded > $new_price && $baseline - $rounded < ( $baseline - $new_price ) / 2 ) {
			return $new_price;
		}

		return (float) $rounded;
	}

	/**
	 * Rounds one price the way a "Round discounted prices" mode asks, with no guards.
	 *
	 * @param float  $price The price to round.
	 * @param string $mode  The saved mode: nearest, up, end_99 or end_95.
	 *
	 * @return float|null The rounded price, or null when the mode does not apply (an ending in a shop with fewer than 2 price decimals).
	 */
	private static function round_to_price_mode( float $price, string $mode ): ?float {
		if ( 'nearest' === $mode ) {
			return (float) round( $price );
		}

		if ( 'up' === $mode ) {
			return (float) ceil( round( $price, 6 ) );
		}

		if ( ( 'end_99' === $mode || 'end_95' === $mode ) && wc_get_price_decimals() >= 2 ) {
			$ending = ( 'end_99' === $mode ) ? 0.99 : 0.95;
			$lower  = floor( $price - $ending ) + $ending;
			$upper  = $lower + 1;

			return round( ( $price - $lower <= $upper - $price ) ? $lower : $upper, 2 );
		}

		return null;
	}

	/**
	 * Aggregates _dmfwc_you_saved across paid orders for the Discounts-tab money cards.
	 *
	 * Resolves the live order schema before building the SQL, so the same figures come back on
	 * HPOS and on the legacy posts tables. The result is cached in the dmfwc_savings_stats_v3
	 * transient for the admin-configured duration; an unavailable result is returned uncached so
	 * a transient failure cannot pin an empty dashboard for the length of the TTL.
	 *
	 * @return array {
	 *     @type bool  $available   False when WooCommerce is not loaded; the cards render an em dash.
	 *     @type float $saved_30d   Saved in the shop currency across paid orders in the last 30 days.
	 *     @type float $saved_total Saved in the shop currency across all paid orders.
	 *     @type array $other_30d   Saved in the last 30 days in other order currencies, as code => amount.
	 *     @type array $other_total Saved over all time in other order currencies, as code => amount.
	 *     @type int   $orders_30d  Count of discounted paid orders in the last 30 days.
	 *     @type int   $orders_all  Count of discounted paid orders overall.
	 * }
	 */
	public static function get_savings_stats(): array {
		$transient_key = DMFWC::$DMFWC_PLUGIN_SLUG . '_savings_stats_v3';
		$cached        = get_transient( $transient_key );

		if ( false !== $cached ) {
			return $cached;
		}

		$stats = [
			'available'   => false,
			'saved_30d'   => 0.0,
			'saved_total' => 0.0,
			'orders_30d'  => 0,
			'orders_all'  => 0,
			'other_30d'   => [],
			'other_total' => [],
		];

		if ( ! function_exists( 'wc_get_is_paid_statuses' ) ) {
			return $stats;
		}

		global $wpdb;

		$hpos_active = class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' )
			&& \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();

		if ( $hpos_active ) {
			$orders_table = self::get_hpos_orders_table();
			$meta_table   = self::get_hpos_meta_table();
			$order_key    = 'order_id';
			$id_column    = 'id';
			$type_column  = 'type';
			$status_col   = 'status';
			$date_column  = 'date_created_gmt';
		} else {
			$orders_table = $wpdb->posts;
			$meta_table   = $wpdb->postmeta;
			$order_key    = 'post_id';
			$id_column    = 'ID';
			$type_column  = 'post_type';
			$status_col   = 'post_status';
			$date_column  = 'post_date_gmt';
		}

		$paid_statuses = [];

		foreach ( wc_get_is_paid_statuses() as $paid_status ) {
			$paid_statuses[] = 'wc-' . $paid_status;
		}

		$placeholders = implode( ', ', array_fill( 0, count( $paid_statuses ), '%s' ) );
		$since        = gmdate( 'Y-m-d H:i:s', time() - ( 30 * DAY_IN_SECONDS ) );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table and column names are resolved from the schema above; $placeholders is built from a count and every value is passed to prepare().
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Aggregate over order meta; the result is cached in a transient below.
		$main_currency = get_woocommerce_currency();

		if ( $hpos_active ) {
			$currency_expr = 'orders.currency';
		} else {
			$currency_expr = "( SELECT MAX( cur.meta_value ) FROM {$meta_table} AS cur WHERE cur.{$order_key} = orders.{$id_column} AND cur.meta_key = '_order_currency' )";
		}

		$total_rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT COALESCE( NULLIF( {$currency_expr}, '' ), %s ) AS currency,
				SUM( CAST( meta.meta_value AS DECIMAL( 20, 4 ) ) ) AS saved
				FROM {$meta_table} AS meta
				INNER JOIN {$orders_table} AS orders ON orders.{$id_column} = meta.{$order_key}
				WHERE meta.meta_key = '_dmfwc_you_saved'
				AND orders.{$type_column} = 'shop_order'
				AND orders.{$status_col} IN ( {$placeholders} )
				GROUP BY currency",
				array_merge( [ $main_currency ], $paid_statuses )
			),
			ARRAY_A
		);

		$recent_rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT COALESCE( NULLIF( {$currency_expr}, '' ), %s ) AS currency,
				SUM( CAST( meta.meta_value AS DECIMAL( 20, 4 ) ) ) AS saved,
				COUNT( DISTINCT CASE WHEN CAST( meta.meta_value AS DECIMAL( 20, 4 ) ) > 0 THEN meta.{$order_key} END ) AS orders
				FROM {$meta_table} AS meta
				INNER JOIN {$orders_table} AS orders ON orders.{$id_column} = meta.{$order_key}
				WHERE meta.meta_key = '_dmfwc_you_saved'
				AND orders.{$type_column} = 'shop_order'
				AND orders.{$status_col} IN ( {$placeholders} )
				AND orders.{$date_column} >= %s
				GROUP BY currency",
				array_merge( [ $main_currency ], $paid_statuses, [ $since ] )
			),
			ARRAY_A
		);

		$orders_all = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT( {$id_column} )
				FROM {$orders_table}
				WHERE {$type_column} = 'shop_order'
				AND {$status_col} IN ( {$placeholders} )
				AND {$date_column} >= %s",
				array_merge( $paid_statuses, [ $since ] )
			)
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$stats['available']   = true;
		$stats['orders_all']  = (int) $orders_all;

		foreach ( (array) $total_rows as $row ) {
			$amount = (float) $row['saved'];

			if ( $row['currency'] === $main_currency ) {
				$stats['saved_total'] += $amount;
			} elseif ( 0.0 !== $amount ) {
				$stats['other_total'][ $row['currency'] ] = ( $stats['other_total'][ $row['currency'] ] ?? 0.0 ) + $amount;
			}
		}

		foreach ( (array) $recent_rows as $row ) {
			$amount = (float) $row['saved'];

			$stats['orders_30d'] += (int) $row['orders'];

			if ( $row['currency'] === $main_currency ) {
				$stats['saved_30d'] += $amount;
			} elseif ( 0.0 !== $amount ) {
				$stats['other_30d'][ $row['currency'] ] = ( $stats['other_30d'][ $row['currency'] ] ?? 0.0 ) + $amount;
			}
		}

		$cache_duration = absint( get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_savings_cache_duration', HOUR_IN_SECONDS ) );

		if ( ! array_key_exists( $cache_duration, self::get_savings_cache_duration_options() ) ) {
			$cache_duration = HOUR_IN_SECONDS;
		}

		set_transient( $transient_key, $stats, $cache_duration );

		return $stats;
	}

	/**
	 * Retrieves and filters the metadata associated with a given post.
	 * This function fetches all post metadata and filters them to include
	 * only metadata keys that match a specific prefix.
	 *
	 * Underscored keys are left out. They hold what the plugin records about a rule, such as
	 * its usage count, rather than anything the editor form sets, so they must not be exported
	 * or sent to the editor as fields.
	 *
	 * @param WP_Post $post The post object for which metadata should be retrieved.
	 *
	 * @return array An associative array of filtered post metadata where the key is the metadata key
	 *               and the value is the metadata value.
	 */
	public static function get_discount_post_meta( WP_Post $post ): array {
		$post_meta = [];
		
		if ( ! is_a( $post, 'WP_Post' ) ) {
			return $post_meta;
		}
		
		$post_meta = get_post_meta( $post->ID );
		
		if ( empty( $post_meta ) ) {
			return $post_meta;
		}
		
		return array_filter(
			$post_meta,
			function( $key ) {
				return false !== strpos( $key, DMFWC::$DMFWC_PLUGIN_SLUG ) && 0 !== strpos( $key, '_' );
			},
			ARRAY_FILTER_USE_KEY
		);
	}
	
	/**
	 * Processes and populates the discount field metadata based on the provided meta key and value.
	 * This function reformats metadata for specific keys (e.g., products, product categories, and tags),
	 * and applies necessary transformations before returning the updated metadata.
	 *
	 * @param string $meta_key The meta key for the discount field.
	 * @param mixed  $meta_value The raw meta value retrieved for the given meta key.
	 * @param array  $discount_meta An associative array of all discount metadata for contextual reference.
	 *
	 * @return mixed The processed and reformatted metadata for the specified meta key.
	 */
	public static function populate_discount_field_meta( string $meta_key, $meta_value, array $discount_meta ) {
		if ( ! empty( $meta_value[0] ) ) {
			$meta_value = maybe_unserialize( $meta_value[0] );
		}
		
		if ( empty( $meta_value ) ) {
			return $meta_value;
		}
		
		switch( $meta_key ) {
			case 'dmfwc_discount_actions_exclude_products':
			{
				$returned_value = [];

				foreach ( self::read_id_list( $meta_value ) as $id ) {
					$product = wc_get_product( $id );

					if ( ! $product ) {
						continue;
					}

					$returned_value[ $id ] = ucwords( str_replace( '_', ' ', $product->get_type() ) ) . ': ' . $product->get_name();
				}

				break;
			}
			case 'dmfwc_discount_actions_products':
			case 'dmfwc_discount_conditions_products':
			{
				$new_returned_value = [];
				
				foreach ( $meta_value as $value ) {
					if ( empty( $value ) ) {
						$new_returned_value[] = [ $value => '' ];
						
						continue;
					}
					
					if ( false !== strpos( $value, ',' ) ) {
						$value = explode( ',', $value );
					}
					
					if ( ! is_array( $value ) ) {
						$value = [ $value ];
					}
					
					$push = [];
					
					foreach ( $value as $_value ) {
						if ( 'all' === $_value ) {
							$push[] = [ 'all' => 'all' ];
						} else {
							$id      = intval( $_value );
							$product = wc_get_product( $id );
							
							if ( ! $product ) {
								continue;
							}
							
							$product_type = $product->get_type();
							$product_type = str_replace( '_', ' ', $product_type );
							$product_type = ucwords( $product_type );
							$post_title   = $product->get_name();
							
							$push[ $id ] = $product_type . ': ' . $post_title;
						}
					}
					
					$new_returned_value[] = $push;
				}
				
				$returned_value = $new_returned_value;
				
				break;
			}
			case 'dmfwc_discount_actions_product_categories':
			case 'dmfwc_discount_conditions_product_categories':
			{
				$new_returned_value = [];
				
				foreach ( $meta_value as $value ) {
					if ( empty( $value ) ) {
						$new_returned_value[] = [ $value => '' ];
						
						continue;
					}
					
					if ( false !== strpos( $value, ',' ) ) {
						$value = explode( ',', $value );
					}
					
					if ( ! is_array( $value ) ) {
						$value = [ $value ];
					}
					
					$ids = array_map( 'intval', $value );
					$terms_batch = get_terms( [
						'taxonomy'   => 'product_cat',
						'include'    => $ids,
						'hide_empty' => false,
					] );
					$terms_by_id = [];
					if ( ! is_wp_error( $terms_batch ) ) {
						foreach ( $terms_batch as $t ) {
							$terms_by_id[ $t->term_id ] = $t->name;
						}
					}

					$push = [];
					foreach ( $ids as $id ) {
						if ( isset( $terms_by_id[ $id ] ) ) {
							$push[] = [ $id => $terms_by_id[ $id ] ];
						}
					}

					$new_returned_value[] = $push;
				}

				$returned_value = $new_returned_value;

				break;
			}
			case 'dmfwc_discount_actions_product_tags':
			case 'dmfwc_discount_conditions_product_tags':
			{
				$new_returned_value = [];

				foreach ( $meta_value as $value ) {
					if ( empty( $value ) ) {
						$new_returned_value[] = [ $value => '' ];

						continue;
					}

					if ( false !== strpos( $value, ',' ) ) {
						$value = explode( ',', $value );
					}

					if ( ! is_array( $value ) ) {
						$value = [ $value ];
					}

					$ids = array_map( 'intval', $value );
					$terms_batch = get_terms( [
						'taxonomy'   => 'product_tag',
						'include'    => $ids,
						'hide_empty' => false,
					] );
					$terms_by_id = [];
					if ( ! is_wp_error( $terms_batch ) ) {
						foreach ( $terms_batch as $t ) {
							$terms_by_id[ $t->term_id ] = $t->name;
						}
					}

					$push = [];
					foreach ( $ids as $id ) {
						if ( isset( $terms_by_id[ $id ] ) ) {
							$push[] = [ $id => $terms_by_id[ $id ] ];
						}
					}

					$new_returned_value[] = $push;
				}

				$returned_value = $new_returned_value;

				break;
			}
			case 'dmfwc_discount_actions_shipping_methods':
			{
				if ( ! class_exists( 'WC_Shipping_Zones' ) ) {
					$returned_value = $meta_value;

					break;
				}

				$shipping_zones     = self::get_shipping_zones();
				$new_returned_value = [];

				foreach ( $meta_value as $value ) {
					if ( empty( $value ) ) {
						$new_returned_value[] = [ $value => '' ];

						continue;
					}

					if ( false !== strpos( $value, ',' ) ) {
						$value = explode( ',', $value );
					}

					if ( ! is_array( $value ) ) {
						$value = [ $value ];
					}

					$push = [];

					foreach ( $value as $_value ) {
						$parts = explode( ':', (string) $_value );

						if ( 3 !== count( $parts ) ) {
							continue;
						}

						$shipping_zone        = $shipping_zones[ $parts[0] ] ?? null;
						$shipping_zone_method = $shipping_zone['shipping_methods'][ (int) $parts[2] ] ?? null;

						if ( null === $shipping_zone_method ) {
							continue;
						}

						$push[] = [
							'key'   => $_value,
							'value' => self::get_shipping_method_label( $shipping_zone, $shipping_zone_method ),
						];
					}

					$new_returned_value[] = $push;
				}

				$returned_value = $new_returned_value;

				break;
			}
			default:
			{
				$returned_value = $meta_value;
				
				break;
			}
		}
		
		return apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_populate_discount_field_meta', $returned_value, $meta_key, $meta_value, $discount_meta );
	}
	
	/**
	 * Retrieves a set of operator options based on the given comparison type.
	 * This function provides an associative array of available operators for a specified
	 * comparison context (e.g., numeric, datetime, email, meta query, or taxonomy query).
	 *
	 * @param string $compare The type of comparison defining the context for the operator options.
	 *                        Allowed values are 'datetime', 'numeric', 'string', 'email',
	 *                        'meta_query', and 'tax_query_operator'.
	 *
	 * @return array An associative array where the keys represent operator names (as strings)
	 *               and the values are their corresponding symbolic representations.
	 */
	public static function get_operator_options( string $compare ): array {
		$options = [];
		
		switch( $compare ) {
			case 'datetime':
			case 'numeric':
			{
				$options = [
					'equals'                   => '=',
					'not_equals'               => '!=',
					'greater_than'             => '>',
					'greater_than_or_equal_to' => '>=',
					'less_than'                => '<',
					'less_than_or_equal_to'    => '<=',
				];
				
				break;
			}
			case 'string':
			{
				$options = [
					'contains'     => __( 'Contains', 'discount-master-for-woocommerce' ),
					'not_contains' => __( 'Does not contain', 'discount-master-for-woocommerce' ),
					'equals'       => __( 'Is exactly', 'discount-master-for-woocommerce' ),
					'not_equals'   => __( 'Is not', 'discount-master-for-woocommerce' ),
					'starts_with'  => __( 'Starts with', 'discount-master-for-woocommerce' ),
					'ends_with'    => __( 'Ends with', 'discount-master-for-woocommerce' ),
					'in'           => __( 'Is one of (comma separated)', 'discount-master-for-woocommerce' ),
					'not_in'       => __( 'Is none of (comma separated)', 'discount-master-for-woocommerce' ),
					'regex'        => __( 'Matches regex', 'discount-master-for-woocommerce' ),
					'not_regex'    => __( 'Does not match regex', 'discount-master-for-woocommerce' ),
					'exists'       => __( 'Has any value', 'discount-master-for-woocommerce' ),
					'not_exists'   => __( 'Has no value', 'discount-master-for-woocommerce' ),
				];

				break;
			}
			case 'email':
			{
				$options = [
					'equals'     => '=',
					'not_equals' => '!=',
					'in'         => 'IN',
					'not_in'     => 'NOT IN',
				];

				break;
			}
			case 'meta_query':
			{
				$options = [
					'equals'                   => '=',
					'not_equals'               => '!=',
					'greater_than'             => '>',
					'greater_than_or_equal_to' => '>=',
					'less_than'                => '<',
					'less_than_or_equal_to'    => '<=',
					'like'                     => 'LIKE',
					'not_like'                 => 'NOT LIKE',
					'in'                       => 'IN',
					'not_in'                   => 'NOT IN',
					'between'                  => 'BETWEEN',
					'not_between'              => 'NOT BETWEEN',
					'exists'                   => 'EXISTS',
				];
				
				break;
			}
			case 'tax_query_operator':
			{
				$options = [
					'in'         => 'IN',
					'not_in'     => 'NOT IN',
					'exists'     => 'EXISTS',
					'not_exists' => 'NOT EXISTS',
					'and'        => 'AND',
				];
				
				break;
			}
		}
		
		return $options;
	}
	
	/**
	 * Retrieves the discount actions that require a specified amount.
	 * This function returns a list of predefined discount actions that depend
	 * on an amount for their calculation. The list can be modified via the
	 * relevant filter.
	 * @return array An array of discount actions that require an amount, where each element
	 *               represents a supported discount action type.
	 */
	public static function get_discount_actions_require_amount(): array {
		$actions = [
			'product-percentage',
			'product-fixed',
			'cart-percentage-subtotal',
			'cart-fixed-subtotal',
			'cart-percentage-total',
			'cart-fixed-total',
			'bogo-percentage',
		];

		return apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_require_amount', $actions );
	}
	
	/**
	 * Prepares and retrieves specific metadata for a discount.
	 * This function processes a given discount meta key and extracts the metadata at
	 * the specified index. It also handles serialization and converts comma-separated
	 * values to an array if applicable.
	 *
	 * @param string     $meta_key The meta key to retrieve the metadata for.
	 * @param int|string $index The index or key within the metadata to retrieve.
	 * @param array      $discount_meta An array of discount meta information where meta keys map to their values.
	 *
	 * @return mixed The processed metadata value at the specified index, or an empty string if not found.
	 */
	public static function prepare_discount_meta( string $meta_key, $index, array $discount_meta ) {
		$meta = $discount_meta[ $meta_key ][0] ?? '';
		
		if ( is_serialized( $meta ) ) {
			$meta = maybe_unserialize( $meta );
		}
		
		$meta = $meta[ $index ] ?? '';
		
		if ( false !== strpos( $meta, ',' ) ) {
			$meta = explode( ',', $meta );
		}
		
		return $meta;
	}
	
	/**
	 * Returns every shipping zone a customer can actually be rated against, newest-first order
	 * preserved, each with its configured shipping methods.
	 *
	 * `WC_Shipping_Zones::get_zones()` reads the `woocommerce_shipping_zones` table, and zone 0 -
	 * *"Locations not covered by your other zones"* - has no row there, so it never appeared in any
	 * of the three pickers built on it. It is not a placeholder: `get_zone_matching_package()`
	 * returns it for every customer no configured zone matches, and its methods are the ones those
	 * customers are charged, so a rule could not be scoped to them at all.
	 *
	 * @return array Zone rows shaped like get_zones()' own: zone_id, zone_name, shipping_methods.
	 */
	public static function get_shipping_zones(): array {
		$zones         = WC_Shipping_Zones::get_zones();
		$rest_of_world = new WC_Shipping_Zone( 0 );

		$zones[0] = [
			'zone_id'          => 0,
			'zone_name'        => $rest_of_world->get_zone_name(),
			'shipping_methods' => $rest_of_world->get_shipping_methods( false, 'admin' ),
		];

		return $zones;
	}

	/**
	 * Builds the label a shipping method is listed under in the admin pickers.
	 *
	 * Shared so that the string the user reads is the same string the search term is matched
	 * against - a result can then always be explained by what is on screen. Both the free
	 * plugin's free-shipping action picker and PRO's shipping-methods condition picker use it.
	 *
	 * @param array  $zone            A zone row from get_shipping_zones().
	 * @param object $shipping_method A WC_Shipping_Method instance from that zone.
	 *
	 * @return string The label, unescaped.
	 */
	public static function get_shipping_method_label( array $zone, $shipping_method ): string {
		return sprintf(
			'[(%1$s) %2$s] [(%3$s:%4$s) %5$s]',
			$zone['zone_id'],
			$zone['zone_name'],
			$shipping_method->id,
			$shipping_method->instance_id,
			$shipping_method->get_title()
		);
	}

	/**
	 * Resolves stored shipping method tokens into the labels the admin pickers display.
	 *
	 * A selection is stored as `zone_id:method_id:instance_id`, which reads as
	 * `1:flat_rate:2,0:flat_rate:10` anywhere the raw meta is printed and tells nobody which
	 * methods those are. This returns the same label the picker offered, so a saved rule reads
	 * back the way it was chosen. A token whose zone or method has since been deleted is kept
	 * verbatim rather than dropped, so an audit still shows that something was configured there.
	 *
	 * The zone list is resolved once per request: it costs a query and every row on the order
	 * screen's applied-discounts panel would otherwise repeat it.
	 *
	 * @param mixed $raw Comma-separated string or array of stored tokens.
	 *
	 * @return string Comma-separated labels, or an empty string when nothing is stored.
	 */
	public static function describe_shipping_methods( $raw ): string {
		static $zones = null;

		$tokens = is_array( $raw ) ? $raw : ( '' === (string) $raw ? [] : explode( ',', (string) $raw ) );
		$tokens = array_filter( array_map( 'trim', array_map( 'strval', $tokens ) ), 'strlen' );

		if ( empty( $tokens ) ) {
			return '';
		}

		if ( ! class_exists( 'WC_Shipping_Zones' ) ) {
			return implode( ', ', $tokens );
		}

		if ( null === $zones ) {
			$zones = self::get_shipping_zones();
		}

		$labels = [];

		foreach ( $tokens as $token ) {
			$parts  = explode( ':', $token );
			$zone   = ( 3 === count( $parts ) ) ? ( $zones[ $parts[0] ] ?? null ) : null;
			$method = ( null === $zone ) ? null : ( $zone['shipping_methods'][ (int) $parts[2] ] ?? null );

			$labels[] = ( null === $method ) ? $token : self::get_shipping_method_label( $zone, $method );
		}

		return implode( ', ', $labels );
	}

	/**
	 * Tests a picker label against a search term.
	 * Case-insensitive substring match on the whole visible label, so typing a zone name narrows
	 * to that zone and typing a method name narrows to that method. An empty term matches
	 * everything, which is what the "Show all results" button submits.
	 *
	 * @param string $label The label being offered.
	 * @param string $term  The submitted search term.
	 *
	 * @return bool Whether the row should be listed.
	 */
	public static function label_matches_term( string $label, string $term ): bool {
		$term = trim( $term );

		if ( '' === $term ) {
			return true;
		}

		return false !== stripos( $label, $term );
	}

	/**
	 * Generates an HTML-compliant string of attributes from an associative array.
	 * This function iterates through the provided attributes, validates each attribute and its value,
	 * and converts them into a properly formatted HTML attribute string.
	 *
	 * @param array $attributes An associative array of attributes where the key is the attribute name
	 *                          and the value is the attribute value.
	 *
	 * @return string A string containing the formatted HTML attributes. Returns an empty string if the input array is empty or invalid.
	 */
	public static function output_attrs( array $attributes ): string {
		if ( empty( $attributes ) || ! is_array( $attributes ) ) {
			return '';
		}
		
		$output = [];
		
		foreach ( $attributes as $attr => $value ) {
			if ( is_string( $attr ) && is_scalar( $value ) ) {
				$output[] = esc_attr( $attr ) . '="' . esc_attr( (string) $value ) . '"';
			}
		}
		
		return implode( ' ', $output );
	}
	
	/**
	 * Returns a discount's conditions as an ordered list of rows, one entry per repeater row.
	 *
	 * The single seam every evaluator goes through, in both the free plugin and PRO. It exists
	 * because two representations are in circulation and neither caller should have to know
	 * which one it has:
	 *
	 * - `condition_rows` - the list built by process_discount_meta(). Preserves every row,
	 *    including several of the same type.
	 * - `conditions` - the legacy slug-keyed map, last row of a type wins. Still written for
	 *    older PRO builds, and still the only thing present in an `dmfwc_active_discounts`
	 *    transient cached before this change. Rebuilt into rows here so a stale cache degrades
	 *    to the old behaviour instead of evaluating nothing.
	 *
	 * @param array $discount Processed discount array (as returned by process_discount_meta()).
	 *
	 * @return array List of [ 'type' => string, 'values' => mixed ] rows, in admin order.
	 */
	public static function get_condition_rows( array $discount ): array {
		if ( ! empty( $discount['condition_rows'] ) && is_array( $discount['condition_rows'] ) ) {
			return $discount['condition_rows'];
		}

		if ( empty( $discount['conditions'] ) || ! is_array( $discount['conditions'] ) ) {
			return [];
		}

		$rows = [];

		foreach ( $discount['conditions'] as $type => $values ) {
			$rows[] = [
				'type'   => $type,
				'values' => $values,
			];
		}

		return $rows;
	}

	/**
	 * Transforms raw post meta (keyed by dmfwc_* meta keys) into the structured discount
	 * array expected by DMFWC_Public for condition checking and action application.
	 *
	 * @param int   $post_id  The discount post ID.
	 * @param array $raw_meta Raw meta returned by get_discount_post_meta().
	 *
	 * @return array Structured discount array with 'visibility', 'conditions', 'condition_rows',
	 *               'actions', 'conditions_logic', and 'stop_processing' keys.
	 *
	 * 'condition_rows' is the authoritative list: one entry per repeater row, in admin order,
	 * shaped [ 'type' => slug, 'values' => mixed ]. It preserves several rows of the same
	 * condition type, which 'conditions' cannot - that one is keyed by slug, so a second row
	 * of a type overwrites the first. 'conditions' is kept, unchanged and last-row-wins, only
	 * so an older PRO build that still reads it keeps working. Evaluators must go through
	 * get_condition_rows().
	 *
	 * Reading a row is delegated to its registered handler's parse(). This method used to carry a
	 * switch with a case per condition type and per action type, PRO's included, which meant every
	 * type was written twice: once here to read the form and once in the handler to score it. The
	 * two copies were free to drift, and a type whose handler lived in PRO could not be read at all
	 * unless the free plugin was changed to know about it. A row whose type has no registered
	 * handler is skipped, which is what an unrecognised type did before.
	 */
	public static function process_discount_meta( int $post_id, array $raw_meta ): array {
		$slug      = DMFWC::$DMFWC_PLUGIN_SLUG;
		$form_data = [];

		foreach ( $raw_meta as $meta_key => $meta_value ) {
			$form_data[ $meta_key ] = maybe_unserialize( $meta_value[0] ?? '' );
		}

		$form_was_submitted_with_new_fields = ! empty( $form_data[ $slug . '_discount_display_form_submitted' ] );

		$label_form_was_submitted = ! empty( $form_data[ $slug . '_discount_display_label_form_submitted' ] );
		$meta_source              = (string) ( $form_data[ $slug . '_discount_display_meta_source' ] ?? 'action' );

		if ( ! array_key_exists( $meta_source, self::get_discount_meta_source_options() ) ) {
			$meta_source = 'action';
		}

		$discount = [
			'id'               => $post_id,
			'visibility'       => [
				'single_product'           => ! empty( $form_data[ $slug . '_discount_display_on_single_product_pages' ] ),
				'product_archives'         => ! empty( $form_data[ $slug . '_discount_display_on_product_archives' ] ),
				'cart'                     => ! empty( $form_data[ $slug . '_discount_display_on_cart' ] ),
				'checkout'                 => ! empty( $form_data[ $slug . '_discount_display_on_checkout' ] ),
				'bulk_table'               => ! empty( $form_data[ $slug . '_discount_display_bulk_table' ] ),
				'action_as_cart_item_meta' => $form_was_submitted_with_new_fields
					? ! empty( $form_data[ $slug . '_discount_display_action_as_cart_item_meta' ] )
					: true,
				'action_as_order_meta'     => $form_was_submitted_with_new_fields
					? ! empty( $form_data[ $slug . '_discount_display_action_as_order_meta' ] )
					: true,
				'meta_show_label'          => $label_form_was_submitted
					? ! empty( $form_data[ $slug . '_discount_display_meta_show_label' ] )
					: true,
				'meta_label'               => (string) ( $form_data[ $slug . '_discount_display_meta_label' ] ?? '' ),
				'meta_source'              => $meta_source,
				'meta_custom_text'         => (string) ( $form_data[ $slug . '_discount_display_meta_custom_text' ] ?? '' ),
				'spend_more'               => ! empty( $form_data[ $slug . '_discount_display_spend_more' ] ),
				'spend_more_text'          => (string) ( $form_data[ $slug . '_discount_display_spend_more_text' ] ?? '' ),
			],
			'conditions'       => [],
			'condition_rows'   => [],
			'actions'          => [],
			'conditions_logic' => $form_data[ $slug . '_discount_conditions_logic' ] ?? 'and',
			'stop_processing'  => ! empty( $form_data[ $slug . '_discount_stop_processing' ] ),
			'block_coupons'    => ! empty( $form_data[ $slug . '_discount_block_coupons' ] ),
			'bogo_repeat'      => ! empty( $form_data[ $slug . '_discount_bogo_repeat' ] ),
			'on_sale_products' => (string) ( $form_data[ $slug . '_discount_on_sale_products' ] ?? '' ),
			'max_discount'     => self::read_optional_amount( $form_data[ $slug . '_discount_max_discount' ] ?? '' ),
			'min_price'        => self::read_optional_amount( $form_data[ $slug . '_discount_min_price' ] ?? '' ),
			'max_units'        => self::read_usage_limit( $form_data[ $slug . '_discount_max_units' ] ?? '' ),
			'exclude_products' => self::read_id_list( $form_data[ $slug . '_discount_actions_exclude_products' ] ?? '' ),
			'usage_limit'      => self::read_usage_limit( $form_data[ $slug . '_discount_usage_limit' ] ?? '' ),
		];

		if ( ! empty( $form_data[ $slug . '_discount_start_date' ] ) ) {
			$discount['conditions']['start_date'] = $form_data[ $slug . '_discount_start_date' ];
			$discount['condition_rows'][]         = [
				'type'   => 'start_date',
				'values' => $form_data[ $slug . '_discount_start_date' ],
			];
		}

		if ( ! empty( $form_data[ $slug . '_discount_end_date' ] ) ) {
			$discount['conditions']['end_date'] = $form_data[ $slug . '_discount_end_date' ];
			$discount['condition_rows'][]       = [
				'type'   => 'end_date',
				'values' => $form_data[ $slug . '_discount_end_date' ],
			];
		}

		$raw_conditions = $form_data[ $slug . '_discount_conditions' ] ?? [];

		if ( is_array( $raw_conditions ) ) {
			foreach ( $raw_conditions as $k => $condition_type ) {
				if ( empty( $k ) || empty( $condition_type ) ) {
					continue;
				}

				$row_conditions = [];
				$handler        = DMFWC_Engine_Bootstrap::conditions()->get( $condition_type );

				if ( null !== $handler ) {
					$handler->parse( $k, $form_data, $slug, $row_conditions );
				} else {
					$discount['condition_rows'][] = [
						'type'   => (string) $condition_type,
						'values' => null,
					];
				}

				foreach ( $row_conditions as $row_type => $row_values ) {
					$discount['condition_rows'][] = [
						'type'   => $row_type,
						'values' => $row_values,
					];

					$discount['conditions'][ $row_type ] = $row_values;
				}
			}
		}

		$raw_actions = $form_data[ $slug . '_discount_actions' ] ?? [];

		if ( is_array( $raw_actions ) ) {
			foreach ( $raw_actions as $k => $action_type ) {
				if ( empty( $k ) || empty( $action_type ) ) {
					continue;
				}

				$handler = DMFWC_Engine_Bootstrap::actions()->get( $action_type );

				if ( null !== $handler ) {
					$handler->parse( $k, $form_data, $slug, $discount['actions'] );
				}
			}
		}

		if ( ! empty( $discount['exclude_products'] ) && ! self::has_broad_product_target( $discount['actions'] ) ) {
			$discount['exclude_products'] = [];
		}

		return apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_process_discount_meta', $discount, $post_id, $raw_meta );
	}

	/**
	 * Retrieves a list of allowed HTML tags and their attributes for use with wp_kses.
	 * This function returns an array of permissible HTML elements and attributes that
	 * can be safely included in user input. It is commonly used to sanitize and restrict
	 * the scope of acceptable HTML content.
	 * @return array An associative array where the keys are the allowed HTML tags, and
	 *               the values are arrays of allowed attributes for those tags. Attribute
	 *               values are set to `true` to mark them as permissible.
	 */
	public static function get_wp_kses_allowed_html(): array {
		return [
			'select' => [
				'name'     => true,
				'value'    => true,
				'id'       => true,
				'class'    => true,
				'multiple' => true,
				'selected' => true,
				'required' => true,
				'style'    => true,
				'data-*'   => true,
			],
			'option' => [
				'value'    => true,
				'selected' => true,
				'id'       => true,
				'data-*'   => true,
			],
			'input'  => [
				'type'        => true,
				'name'        => true,
				'value'       => true,
				'id'          => true,
				'class'       => true,
				'placeholder' => true,
				'checked'     => true,
				'disabled'    => true,
				'readonly'    => true,
				'required'    => true,
				'style'       => true,
				'data-*'      => true,
			],
			'label'  => [
				'for'    => true,
				'style'  => true,
				'class'  => true,
				'id'     => true,
				'data-*' => true,
			],
			'ul'     => [
				'class' => true,
				'id'    => true,
				'style' => true,
			],
			'li'     => [
				'class' => true,
				'id'    => true,
				'style' => true,
			],
			'a'      => [
				'href'   => true,
				'title'  => true,
				'rel'    => true,
				'target' => true,
				'class'  => true,
				'id'     => true,
				'style'  => true,
			],
			'span'   => [
				'class' => true,
				'id'    => true,
				'style' => true,
			],
			'div'    => [
				'class' => true,
				'id'    => true,
				'style' => true,
			],
		];
	}

	/**
	 * Formats a percentage amount for display inside a discount label.
	 *
	 * number_format_i18n() defaults to zero decimals, which turns a 12.5% rule into "13% off" and
	 * misquotes the saving to the customer. Whole numbers stay whole so the common case reads
	 * "10% off" rather than "10.00% off", and fractional amounts fall back to the store's own
	 * price precision.
	 *
	 * @param float $amount Percentage amount as stored on the action.
	 *
	 * @return string Localised number, without the percent sign.
	 */
	public static function format_percentage( float $amount ): string {
		$decimals = ( floor( $amount ) === $amount ) ? 0 : wc_get_price_decimals();

		return number_format_i18n( $amount, $decimals );
	}

	/**
	 * Reads an optional money field into a float, or null when the admin left it blank.
	 *
	 * Blank and zero have to stay distinct. A blank cap means "no cap", while a cap of zero means
	 * the rule may take nothing off - reading both as 0.0 would turn every rule that has never
	 * been given a cap into one that discounts nothing.
	 *
	 * @param mixed $raw The submitted value.
	 *
	 * @return float|null
	 */
	private static function read_optional_amount( $raw ): ?float {
		if ( is_array( $raw ) || null === $raw || '' === trim( (string) $raw ) ) {
			return null;
		}

		return max( 0, (float) $raw );
	}

	/**
	 * Reads the usage limit field into a whole number, where 0 means no limit.
	 *
	 * A list is read as no limit rather than handed to absint(), which would turn any non-empty
	 * list into a limit of one. Only a hand edited import file can store one.
	 *
	 * @param mixed $raw The stored value.
	 *
	 * @return int
	 */
	private static function read_usage_limit( $raw ): int {
		if ( ! is_scalar( $raw ) ) {
			return 0;
		}

		return absint( $raw );
	}

	/**
	 * Applies a rule's discount cap and price floor to a price one of its actions produced.
	 *
	 * The cap is a saving per unit and the floor is a unit price, so both read the same way on a
	 * single item and on a line of twenty. Blended per-unit prices - what the BOGO handlers
	 * return - are covered by the same arithmetic: the saving is still the gap between the price
	 * the rule started from and the price it produced.
	 *
	 * Called from every place a product action's price is taken, so the cart price and the
	 * catalog price a shopper is quoted cannot disagree about the limits.
	 *
	 * @param float $baseline  The price the action computed from.
	 * @param float $new_price The price the action returned.
	 * @param array $discount  Processed discount array (as returned by process_discount_meta()).
	 *
	 * @return float The price after the rule's limits, never above the baseline or below zero.
	 */
	public static function clamp_product_price( float $baseline, float $new_price, array $discount ): float {
		$max_discount = $discount['max_discount'] ?? null;
		$min_price    = $discount['min_price'] ?? null;

		if ( null !== $max_discount && $baseline - $new_price > (float) $max_discount ) {
			$new_price = $baseline - (float) $max_discount;
		}

		if ( null !== $min_price && $new_price < (float) $min_price ) {
			$new_price = (float) $min_price;
		}

		return max( 0, min( $baseline, $new_price ) );
	}

	/**
	 * Limits a rule's discount to the first N units of a cart line ("Max units discounted").
	 *
	 * A cart line carries one unit price, so the limit is expressed as a blended price: N units at
	 * the discounted price and the rest at the price the action started from, averaged over the
	 * line. The line total is then exactly what charging the two groups separately would give.
	 *
	 * Only the plain product actions (`product-*`: percentage, fixed, set price, tiered) are
	 * limited. BOGO and bundle price already decide themselves which units are discounted.
	 *
	 * @param float  $baseline    The unit price the action computed from.
	 * @param float  $new_price   The discounted unit price, after the rule's other limits.
	 * @param int    $quantity    Units on the cart line.
	 * @param array  $discount    Processed discount array (as returned by process_discount_meta()).
	 * @param string $action_slug The action that produced the price.
	 *
	 * @return float The unit price to charge for the whole line.
	 */
	public static function limit_discounted_units( float $baseline, float $new_price, int $quantity, array $discount, string $action_slug ): float {
		$max_units = (int) ( $discount['max_units'] ?? 0 );

		if ( $max_units <= 0 || $quantity <= $max_units || 0 !== strpos( $action_slug, 'product-' ) ) {
			return $new_price;
		}

		return ( $new_price * $max_units + $baseline * ( $quantity - $max_units ) ) / $quantity;
	}

	/**
	 * Whether a rule leaves a product out ("Except these products").
	 *
	 * A product picked in the list is left out, and a parent picked there leaves all its variations
	 * out too. A rule without the list leaves nothing out.
	 *
	 * @param array $discount   Processed discount array (as returned by process_discount_meta()).
	 * @param int   $product_id The product, or the variation, being priced.
	 * @param int   $parent_id  The variation's parent, or 0.
	 *
	 * @return bool
	 */
	public static function is_product_excluded( array $discount, int $product_id, int $parent_id = 0 ): bool {
		$excluded = $discount['exclude_products'] ?? [];

		if ( empty( $excluded ) || ! is_array( $excluded ) ) {
			return false;
		}

		return in_array( $product_id, $excluded, true ) || ( $parent_id > 0 && in_array( $parent_id, $excluded, true ) );
	}

	/**
	 * Whether any product action targets all products, a category or a tag.
	 *
	 * @param array $actions The `$discount['actions']` map.
	 *
	 * @return bool
	 */
	private static function has_broad_product_target( array $actions ): bool {
		foreach ( $actions as $action_slug => $action_data ) {
			if ( ! is_array( $action_data ) || ! ( DMFWC_Engine_Bootstrap::actions()->get( $action_slug ) instanceof DMFWC_Product_Action ) ) {
				continue;
			}

			foreach ( array_keys( $action_data ) as $entry_key ) {
				if ( 'all' === $entry_key || '' !== DMFWC_Abstract_Action::key_taxonomy( $entry_key ) ) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Reads a list of product ids saved as a comma separated string (or an array) into whole numbers.
	 *
	 * @param mixed $value The saved value.
	 *
	 * @return int[] The ids, without zeros or repeats.
	 */
	public static function read_id_list( $value ): array {
		if ( is_string( $value ) ) {
			$value = explode( ',', $value );
		}

		if ( ! is_array( $value ) ) {
			return [];
		}

		return array_values( array_unique( array_filter( array_map( 'absint', $value ) ) ) );
	}

	/**
	 * Picks the product action a label should describe.
	 *
	 * A rule may hold several product actions, but only one of them ever prices an item:
	 * apply_product_discount() walks product_actions_by_priority() and stops at the first handler
	 * that returns a price. A label written from any other action names a discount the customer
	 * did not get - a rule holding both a percentage and a fixed amount used to read "50% off"
	 * while charging the fixed amount, because the old label chain tested percentage first and the
	 * cascade runs fixed first.
	 *
	 * $applied is the slug that actually won, passed in by the cart path, and is authoritative.
	 * Callers with no item in hand - the order-level row, anything reading a rule outside a cart -
	 * pass an empty string and get the first action present in cascade order, which is the one that
	 * wins in every case except where an earlier handler declines by returning null.
	 *
	 * @param array  $actions The `$discount['actions']` map.
	 * @param string $applied Slug of the action that priced the item, or '' when not known.
	 *
	 * @return string Action slug, or '' when the rule carries no product action.
	 */
	private static function resolve_labelled_product_action( array $actions, string $applied ): string {
		if ( '' !== $applied && isset( $actions[ $applied ] ) ) {
			return $applied;
		}

		foreach ( DMFWC_Engine_Bootstrap::actions()->product_actions_by_priority() as $slug => $handler ) {
			if ( isset( $actions[ $slug ] ) ) {
				return $slug;
			}
		}

		return '';
	}

	/**
	 * Formats a stored money amount for a label the way the shop shows prices.
	 *
	 * Without a product the amount is formatted as stored. With one, it is converted with the
	 * cart's tax display when a cart exists (as get_cart_display_price() does for the line), and
	 * with the shop's tax display otherwise, so "Now $108" matches the $108 on the line.
	 *
	 * @param float            $amount  The amount as stored on the rule.
	 * @param WC_Product|null  $product The product the label is for, when known.
	 *
	 * @return string Plain-text formatted amount.
	 */
	private static function money_for_label( float $amount, ?WC_Product $product ): string {
		if ( null !== $product ) {
			$args = [ 'price' => $amount ];

			if ( function_exists( 'WC' ) && null !== WC()->cart ) {
				$amount = WC()->cart->display_prices_including_tax()
					? (float) wc_get_price_including_tax( $product, $args )
					: (float) wc_get_price_excluding_tax( $product, $args );
			} else {
				$amount = (float) wc_get_price_to_display( $product, $args );
			}
		}

		return wp_strip_all_tags( wc_price( $amount ) );
	}

	/**
	 * Picks the stored row that priced a line, with the same lookup the price uses: the "all"
	 * row, then the line's product and parent IDs, then a category or tag row it carries.
	 *
	 * @param array                   $rows The stored rows of one action slug.
	 * @param DMFWC_Item_Context|null $item The cart line, or null when the caller has none.
	 *
	 * @return mixed The matching row; the first row when no line is given or none matches.
	 */
	private static function pick_labelled_entry( array $rows, ?DMFWC_Item_Context $item ) {
		if ( null !== $item ) {
			if ( isset( $rows['all'] ) ) {
				return $rows['all'];
			}

			foreach ( $item->target_ids() as $target_id ) {
				if ( isset( $rows[ $target_id ] ) ) {
					return $rows[ $target_id ];
				}
			}

			$entry = DMFWC_Abstract_Action::term_entry( $rows, $item->term_owner_id() );

			if ( null !== $entry ) {
				return $entry;
			}
		}

		return reset( $rows );
	}

	/**
	 * Returns a human-readable one-line summary of the discount's action for the requested scope.
	 * Used as the value rendered in cart-item / order-item / order-level "Discount:" meta rows.
	 *
	 * @param array  $discount Processed discount array (as returned by process_discount_meta()).
	 * @param string $scope    Either 'product' (product-level actions: percentage, fixed, tiered, BOGO)
	 *                         or 'cart' (cart-level actions: subtotal / total, percentage / fixed).
	 * @param int    $quantity Cart-item quantity, so tiered and BOGO wording names the tier the
	 *                         customer actually hit.
	 * @param string $applied  Slug of the product action that priced the item, when the caller knows
	 *                         it. See resolve_labelled_product_action().
	 * @param WC_Product|null $product The product the label is for. When given, money amounts are shown
	 *                         the way the shop shows prices (with or without tax).
	 *
	 * @param DMFWC_Item_Context|null $item The cart line being labelled. With it, a rule holding several
	 *                         rows names the row (and tier) that priced this line; without it the
	 *                         first row is named.
	 *
	 * @return string Human-readable label - e.g. "10% off", "Buy 2, get 1 free", "10% off subtotal".
	 *                Returns the discount post title as a fallback when no matching action is present.
	 */
	public static function get_discount_action_label( array $discount, string $scope, int $quantity = 0, string $applied = '', ?DMFWC_Item_Context $item = null, ?WC_Product $product = null ): string {
		$actions = $discount['actions'] ?? [];
		$label   = '';

		if ( 'product' === $scope ) {
			switch ( self::resolve_labelled_product_action( $actions, $applied ) ) {
				case 'product-price':
					$entry  = self::pick_labelled_entry( $actions['product-price'], $item );
					$amount = isset( $entry['amount'] ) ? (float) $entry['amount'] : 0.0;

					/* translators: %s: formatted money amount. */
					$label = sprintf( __( 'Now %s', 'discount-master-for-woocommerce' ), self::money_for_label( $amount, $product ) );

					break;
				case 'bundle-price':
					$entry = reset( $actions['bundle-price'] );
					$qty   = isset( $entry['bundle_quantity'] ) ? (int) $entry['bundle_quantity'] : 1;

					/* translators: 1: number of items in a bundle, 2: formatted bundle price. */
					$label = sprintf( __( 'Any %1$d for %2$s', 'discount-master-for-woocommerce' ), $qty, self::money_for_label( isset( $entry['amount'] ) ? (float) $entry['amount'] : 0.0, $product ) );

					break;
				case 'product-percentage':
					$entry = self::pick_labelled_entry( $actions['product-percentage'], $item );
					$pct   = isset( $entry['amount'] ) ? (float) $entry['amount'] : 0.0;

					if ( $pct > 0 ) {
						/* translators: %s: percentage amount. */
						$label = sprintf( __( '%s%% off', 'discount-master-for-woocommerce' ), self::format_percentage( $pct ) );
					}

					break;
				case 'product-fixed':
					$entry  = self::pick_labelled_entry( $actions['product-fixed'], $item );
					$amount = isset( $entry['amount'] ) ? (float) $entry['amount'] : 0.0;

					if ( $amount > 0 ) {
						$label = self::money_for_label( $amount, $product ) . ' ' . __( 'off', 'discount-master-for-woocommerce' );
					}

					break;
				case 'product-tiered':
					$entry = self::pick_labelled_entry( $actions['product-tiered'], $item );

					if ( ! empty( $entry['tiers'] ) ) {
						$tier = reset( $entry['tiers'] );

							if ( null !== $item ) {
								$tier = ( new DMFWC_Action_Product_Tiered() )->applicable_tier( $actions['product-tiered'], $item ) ?? $tier;
							} else {
								foreach ( $entry['tiers'] as $candidate ) {
									if ( $quantity >= (int) ( $candidate['min_qty'] ?? 0 ) ) {
										$tier = $candidate;
									} else {
										break;
									}
								}
							}

						if ( 'percentage' === ( $tier['type'] ?? '' ) ) {
							/* translators: 1: minimum quantity, 2: percentage amount. */
							$label = sprintf( __( 'Tiered: buy %1$d+ for %2$s%% off', 'discount-master-for-woocommerce' ), (int) $tier['min_qty'], self::format_percentage( (float) $tier['amount'] ) );
						} elseif ( 'fixed' === ( $tier['type'] ?? '' ) ) {
							/* translators: 1: minimum quantity, 2: formatted money amount. */
							$label = sprintf( __( 'Tiered: buy %1$d+ for %2$s off', 'discount-master-for-woocommerce' ), (int) $tier['min_qty'], self::money_for_label( (float) $tier['amount'], $product ) );
						}
					}

					break;
				case 'bogo-tiered':
					$rows  = self::flatten_bogo_tier_rows( $actions['bogo-tiered'] );
					$entry = DMFWC_Action_Bogo_Percentage::select_row( $rows, $quantity );

					if ( null === $entry ) {
						$entry = reset( $rows );
					}

					$qty  = ( is_array( $entry ) && isset( $entry['bogo_quantity'] ) ) ? (int) $entry['bogo_quantity'] : 1;
					$amt  = ( is_array( $entry ) && isset( $entry['amount'] ) ) ? (float) $entry['amount'] : 0.0;
					$type = ( is_array( $entry ) && isset( $entry['type'] ) ) ? (string) $entry['type'] : 'percentage';

					if ( 'fixed' === $type ) {
						/* translators: 1: trigger quantity, 2: formatted money amount. */
						$label = sprintf( __( 'Buy %1$d, get 1 at %2$s off', 'discount-master-for-woocommerce' ), $qty, self::money_for_label( $amt, $product ) );
					} elseif ( 100 === (int) $amt ) {
						/* translators: %d: trigger quantity. */
						$label = sprintf( __( 'Buy %d, get 1 free', 'discount-master-for-woocommerce' ), $qty );
					} else {
						/* translators: 1: trigger quantity, 2: percentage amount. */
						$label = sprintf( __( 'Buy %1$d, get 1 at %2$s%% off', 'discount-master-for-woocommerce' ), $qty, self::format_percentage( $amt ) );
					}

					break;
				case 'bogo-percentage':
					$rows  = self::flatten_bogo_rows( $actions['bogo-percentage'] );
					$entry = DMFWC_Action_Bogo_Percentage::select_row( $rows, $quantity );

					if ( null === $entry ) {
						$entry = reset( $rows );
					}

					$qty = ( is_array( $entry ) && isset( $entry['bogo_quantity'] ) ) ? (int) $entry['bogo_quantity'] : 1;
					$pct = ( is_array( $entry ) && isset( $entry['amount'] ) ) ? (float) $entry['amount'] : 0.0;

					if ( (int) $pct === 100 ) {
						/* translators: %d: trigger quantity. */
						$label = sprintf( __( 'Buy %d, get 1 free', 'discount-master-for-woocommerce' ), $qty );
					} else {
						/* translators: 1: trigger quantity, 2: percentage amount. */
						$label = sprintf( __( 'Buy %1$d, get 1 at %2$s%% off', 'discount-master-for-woocommerce' ), $qty, self::format_percentage( $pct ) );
					}

					break;
				case 'bogo-free':
					$rows  = self::flatten_bogo_rows( $actions['bogo-free'] );
					$entry = DMFWC_Action_Bogo_Percentage::select_row( $rows, $quantity );

					if ( null === $entry ) {
						$entry = reset( $rows );
					}

					$qty = ( is_array( $entry ) && isset( $entry['bogo_quantity'] ) ) ? (int) $entry['bogo_quantity'] : 1;
					/* translators: %d: trigger quantity. */
					$label = sprintf( __( 'Buy %d, get 1 free', 'discount-master-for-woocommerce' ), $qty );

					break;
			}
		} elseif ( 'cart' === $scope ) {
			if ( isset( $actions['cart-percentage-subtotal']['amount'] ) ) {
				/* translators: %s: percentage amount. */
				$label = sprintf( __( '%s%% off subtotal', 'discount-master-for-woocommerce' ), self::format_percentage( (float) $actions['cart-percentage-subtotal']['amount'] ) );
			} elseif ( isset( $actions['cart-fixed-subtotal']['amount'] ) ) {
				/* translators: %s: formatted money amount. */
				$label = sprintf( __( '%s off subtotal', 'discount-master-for-woocommerce' ), wp_strip_all_tags( wc_price( (float) $actions['cart-fixed-subtotal']['amount'] ) ) );
			} elseif ( isset( $actions['cart-percentage-total']['amount'] ) ) {
				/* translators: %s: percentage amount. */
				$label = sprintf( __( '%s%% off total', 'discount-master-for-woocommerce' ), self::format_percentage( (float) $actions['cart-percentage-total']['amount'] ) );
			} elseif ( isset( $actions['cart-fixed-total']['amount'] ) ) {
				/* translators: %s: formatted money amount. */
				$label = sprintf( __( '%s off total', 'discount-master-for-woocommerce' ), wp_strip_all_tags( wc_price( (float) $actions['cart-fixed-total']['amount'] ) ) );
			} elseif ( isset( $actions['free-shipping'] ) ) {
				$label = __( 'Free shipping', 'discount-master-for-woocommerce' );
			} elseif ( isset( $actions['shipping-flat']['amount'] ) ) {
				/* translators: %s: formatted money amount. */
				$label = sprintf( __( 'Shipping for %s', 'discount-master-for-woocommerce' ), wp_strip_all_tags( wc_price( (float) $actions['shipping-flat']['amount'] ) ) );
			}
		}

		if ( '' === $label && ! empty( $discount['id'] ) ) {
			$label = get_the_title( (int) $discount['id'] );
		}

		return (string) apply_filters( 'dmfwc_discount_action_label', $label, $discount, $scope );
	}

	/**
	 * Returns the label shown in front of the discount text in cart-item, order-item and
	 * order-level meta rows - "Discount" unless the rule carries wording of its own, or an
	 * empty string when the rule switches the label off entirely.
	 *
	 * Only an explicit false hides it. A missing key means the array predates this setting -
	 * a discount cached in the five-minute active-discounts transient across a plugin update,
	 * say - and those rules keep their label rather than losing it until the cache turns over.
	 *
	 * No trailing colon. Every destination adds its own: the classic cart template and
	 * wc_display_item_meta() hardcode one, and get_order_item_totals() appends it.
	 *
	 * @param array $discount Processed discount array (as returned by process_discount_meta()).
	 *
	 * @return string Plain-text label, empty when the rule hides it.
	 */
	public static function get_discount_meta_label( array $discount ): string {
		$label = '';

		if ( false !== ( $discount['visibility']['meta_show_label'] ?? true ) ) {
			$label = trim( (string) ( $discount['visibility']['meta_label'] ?? '' ) );

			if ( '' === $label ) {
				$label = __( 'Discount', 'discount-master-for-woocommerce' );
			}
		}

		return (string) apply_filters( 'dmfwc_discount_meta_label', $label, $discount );
	}

	/**
	 * Resolves the key an order line item meta row is stored under.
	 *
	 * Returns the visible label when the rule has one. When the label is hidden it returns the
	 * HIDDEN_META_LABEL_KEY sentinel rather than an empty string, because add_metadata() drops
	 * rows with an empty key outright. DMFWC_Public blanks the sentinel again when the row is
	 * rendered, so the customer still sees the value on its own.
	 *
	 * @param array $discount Processed discount array (as returned by process_discount_meta()).
	 *
	 * @return string
	 */
	public static function get_discount_meta_key( array $discount ): string {
		$label = self::get_discount_meta_label( $discount );

		return ( '' === $label ) ? self::HIDDEN_META_LABEL_KEY : $label;
	}

	/**
	 * Resolves the customer-facing text of the discount meta row from the source the admin
	 * picked on the Display tab - the rule's title, its description, or a custom string.
	 *
	 * An empty source falls through to get_discount_action_label(), so a rule set to
	 * "Discount description" whose description was never filled in still reads "10% off"
	 * rather than rendering an empty row.
	 *
	 * The description is stripped of the HTML it is allowed to carry (see
	 * DMFWC_Admin::get_allowed_description_html()) and of its line breaks, because both
	 * destinations - the cart-item row and the order totals row - are single-line cells.
	 *
	 * @param array  $discount Processed discount array (as returned by process_discount_meta()).
	 * @param string $scope    Either 'product' or 'cart', forwarded to the fallback.
	 * @param int    $quantity Cart-item quantity, forwarded to the fallback so tiered and BOGO
	 *                         wording still names the tier the customer actually hit.
	 * @param string $applied  Slug of the product action that priced the item, forwarded to the
	 *                         fallback so the wording names the action that actually applied.
	 * @param WC_Product|null $product The product the label is for, forwarded to the fallback so money
	 *                         amounts follow the shop's tax display.
	 *
	 * @param DMFWC_Item_Context|null $item The cart line, forwarded so the wording names the row
	 *                         and tier that priced it.
	 *
	 * @return string
	 */
	public static function get_discount_meta_text( array $discount, string $scope, int $quantity = 0, string $applied = '', ?DMFWC_Item_Context $item = null, ?WC_Product $product = null ): string {
		$source      = (string) ( $discount['visibility']['meta_source'] ?? 'action' );
		$discount_id = (int) ( $discount['id'] ?? 0 );
		$text        = '';

		if ( 'title' === $source && $discount_id > 0 ) {
			$text = get_the_title( $discount_id );
		} elseif ( 'description' === $source && $discount_id > 0 ) {
			$text = wp_strip_all_tags( (string) get_post_field( 'post_content', $discount_id ), true );
		} elseif ( 'custom' === $source ) {
			$text = (string) ( $discount['visibility']['meta_custom_text'] ?? '' );
		}

		$text = trim( $text );

		if ( '' === $text ) {
			$text = self::get_discount_action_label( $discount, $scope, $quantity, $applied, $item, $product );
		}

		return (string) apply_filters( 'dmfwc_discount_meta_text', $text, $discount, $scope, $quantity );
	}

	/**
	 * The spend more message used when a rule leaves its own wording empty.
	 *
	 * @return string The message, with {amount} where the amount left to spend goes.
	 */
	public static function get_spend_more_default_text(): string {
		/* translators: {amount} is replaced with the amount left to spend, for example "Spend $20.00 more to get a discount." Keep {amount} as is. */
		return __( 'Spend {amount} more to get a discount.', 'discount-master-for-woocommerce' );
	}

	/**
	 * The spend more message used for a Cart quantity offer when a rule leaves its own wording
	 * empty, or wrote it for an amount.
	 *
	 * @param int $count The number of items left to add, which picks the plural form.
	 *
	 * @return string The message, with {count} where the number of items goes.
	 */
	public static function get_spend_more_count_default_text( int $count ): string {
		/* translators: {count} is replaced with the number of items left to add, for example "Add 2 more items to get a discount." Keep {count} as is. */
		return _n( 'Add {count} more item to get a discount.', 'Add {count} more items to get a discount.', $count, 'discount-master-for-woocommerce' );
	}

	/**
	 * Flattens a stored BOGO action into a flat list of tier rows.
	 *
	 * `process_discount_meta()` stores BOGO actions two levels deep - keyed by product ID
	 * (or `'all'`), each mapping to a list of `[ 'amount', 'bogo_quantity' ]` rows. This
	 * collapses that structure into a single flat list so callers can pick a tier without
	 * knowing the product keying.
	 *
	 * @param array $bogo_action The `$actions['bogo-percentage']` / `$actions['bogo-free']` structure.
	 *
	 * @return array Flat list of tier rows.
	 */
	private static function flatten_bogo_rows( array $bogo_action ): array {
		$rows = [];

		foreach ( $bogo_action as $group ) {
			if ( ! is_array( $group ) ) {
				continue;
			}

			foreach ( $group as $row ) {
				if ( is_array( $row ) && isset( $row['bogo_quantity'] ) ) {
					$rows[] = $row;
				}
			}
		}

		return $rows;
	}

	/**
	 * Flattens a stored tiered-BOGO action into a flat list of tier rows.
	 *
	 * `process_discount_meta()` stores the tiered action as `[ product_id | 'all' ] =>
	 * [ 'tiers' => [ [ 'bogo_quantity', 'type', 'amount' ], ... ] ]`. This collapses every
	 * product's tier list into a single flat list, passing each row through whole so the tier's
	 * `type` reaches the caller - a tier saved before that key existed simply has none.
	 *
	 * @param array $bogo_action The `$actions['bogo-tiered']` structure.
	 *
	 * @return array Flat list of tier rows.
	 */
	private static function flatten_bogo_tier_rows( array $bogo_action ): array {
		$rows = [];

		foreach ( $bogo_action as $group ) {
			if ( ! is_array( $group ) || empty( $group['tiers'] ) || ! is_array( $group['tiers'] ) ) {
				continue;
			}

			foreach ( $group['tiers'] as $row ) {
				if ( is_array( $row ) && isset( $row['bogo_quantity'] ) ) {
					$rows[] = $row;
				}
			}
		}

		return $rows;
	}
}