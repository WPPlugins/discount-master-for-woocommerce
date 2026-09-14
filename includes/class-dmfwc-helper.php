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
	 * @param array $args Query arguments, merged over the discount defaults.
	 *
	 * @return WP_Query The executed query, carrying ->posts, ->found_posts and ->max_num_pages.
	 */
	public static function query_discounts( array $args ): WP_Query {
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
	 *     @type int|null $next_ts    Timestamp of the next start or end, null when nothing is pending.
	 *     @type string   $next_type  Either 'start' or 'end'.
	 *     @type string   $next_title Title of the discount that changes next.
	 * }
	 */
	public static function get_discount_stats(): array {
		$stats = [
			'total'      => 0,
			'active'     => 0,
			'inactive'   => 0,
			'scheduled'  => 0,
			'expired'    => 0,
			'next_ts'    => null,
			'next_type'  => '',
			'next_title' => '',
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
			delete_transient( DMFWC::$DMFWC_PLUGIN_SLUG . '_savings_stats_v2' );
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
	 * Aggregates _dmfwc_you_saved across paid orders for the Discounts-tab money cards.
	 *
	 * Resolves the live order schema before building the SQL, so the same figures come back on
	 * HPOS and on the legacy posts tables. The result is cached in the dmfwc_savings_stats_v2
	 * transient for the admin-configured duration; an unavailable result is returned uncached so
	 * a transient failure cannot pin an empty dashboard for the length of the TTL.
	 *
	 * @return array {
	 *     @type bool  $available   False when WooCommerce is not loaded; the cards render an em dash.
	 *     @type float $saved_30d   Total saved across paid orders in the last 30 days.
	 *     @type float $saved_total Total saved across all paid orders.
	 *     @type int   $orders_30d  Count of discounted paid orders in the last 30 days.
	 *     @type int   $orders_all  Count of discounted paid orders overall.
	 * }
	 */
	public static function get_savings_stats(): array {
		$transient_key = DMFWC::$DMFWC_PLUGIN_SLUG . '_savings_stats_v2';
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

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table and column names are resolved from the schema above; $placeholders is built from a count and every value is passed to prepare().
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Aggregate over order meta; the result is cached in a transient below.
		$saved_total = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT SUM( CAST( meta.meta_value AS DECIMAL( 20, 4 ) ) )
				FROM {$meta_table} AS meta
				INNER JOIN {$orders_table} AS orders ON orders.{$id_column} = meta.{$order_key}
				WHERE meta.meta_key = '_dmfwc_you_saved'
				AND orders.{$type_column} = 'shop_order'
				AND orders.{$status_col} IN ( {$placeholders} )",
				$paid_statuses
			)
		);

		$recent = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT SUM( CAST( meta.meta_value AS DECIMAL( 20, 4 ) ) ) AS saved,
				COUNT( DISTINCT CASE WHEN CAST( meta.meta_value AS DECIMAL( 20, 4 ) ) > 0 THEN meta.{$order_key} END ) AS orders
				FROM {$meta_table} AS meta
				INNER JOIN {$orders_table} AS orders ON orders.{$id_column} = meta.{$order_key}
				WHERE meta.meta_key = '_dmfwc_you_saved'
				AND orders.{$type_column} = 'shop_order'
				AND orders.{$status_col} IN ( {$placeholders} )
				AND orders.{$date_column} >= %s",
				array_merge( $paid_statuses, [ $since ] )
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
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, PluginCheck.Security.DirectDB.UnescapedDBParameter
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$stats['available']   = true;
		$stats['saved_total'] = (float) $saved_total;
		$stats['saved_30d']   = (float) ( $recent['saved'] ?? 0 );
		$stats['orders_30d']  = (int) ( $recent['orders'] ?? 0 );
		$stats['orders_all']  = (int) $orders_all;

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
				return false !== strpos( $key, DMFWC::$DMFWC_PLUGIN_SLUG );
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
			],
			'conditions'       => [],
			'condition_rows'   => [],
			'actions'          => [],
			'conditions_logic' => $form_data[ $slug . '_discount_conditions_logic' ] ?? 'and',
			'stop_processing'  => ! empty( $form_data[ $slug . '_discount_stop_processing' ] ),
			'bogo_repeat'      => ! empty( $form_data[ $slug . '_discount_bogo_repeat' ] ),
			'on_sale_products' => (string) ( $form_data[ $slug . '_discount_on_sale_products' ] ?? '' ),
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

				switch ( $condition_type ) {
					case 'products':
					{
						$products_raw    = (string) ( $form_data[ $slug . '_discount_conditions_products' ][ $k ] ?? '' );
						$include_exclude = $form_data[ $slug . '_discount_conditions_include_exclude' ][ $k ] ?? 'include';

						if ( empty( $products_raw ) ) {
							break;
						}

						$product_ids = false !== strpos( $products_raw, ',' )
							? explode( ',', $products_raw )
							: [ $products_raw ];

						if ( in_array( 'all', $product_ids, true ) && 'include' === $include_exclude ) {
							break;
						}

						$entry = [];

						foreach ( $product_ids as $pid ) {
							$pid = trim( $pid );

							if ( 'all' === $pid ) {
								$entry['all'] = 1;
							} else {
								$entry[ intval( $pid ) ] = 1;
							}
						}

						$entry['mode'] = $include_exclude;

						$row_conditions['products'] = $entry;

						break;
					}
					case 'product-category':
					{
						$cats_raw        = (string) ( $form_data[ $slug . '_discount_conditions_product_categories' ][ $k ] ?? '' );
						$include_exclude = $form_data[ $slug . '_discount_conditions_include_exclude' ][ $k ] ?? 'include';

						if ( empty( $cats_raw ) ) {
							break;
						}

						$cat_ids = false !== strpos( $cats_raw, ',' )
							? explode( ',', $cats_raw )
							: [ $cats_raw ];

						$entry = [];

						foreach ( $cat_ids as $cat_id ) {
							$entry[ intval( trim( $cat_id ) ) ] = $include_exclude;
						}

						$row_conditions['product-category'] = $entry;

						break;
					}
					case 'product-tag':
					{
						$tags_raw        = (string) ( $form_data[ $slug . '_discount_conditions_product_tags' ][ $k ] ?? '' );
						$include_exclude = $form_data[ $slug . '_discount_conditions_include_exclude' ][ $k ] ?? 'include';

						if ( empty( $tags_raw ) ) {
							break;
						}

						$tag_ids = false !== strpos( $tags_raw, ',' )
							? explode( ',', $tags_raw )
							: [ $tags_raw ];

						$entry = [];

						foreach ( $tag_ids as $tag_id ) {
							$entry[ intval( trim( $tag_id ) ) ] = $include_exclude;
						}

						$row_conditions['product-tag'] = $entry;

						break;
					}
					case 'cart-subtotal':
					{
						$operator = $form_data[ $slug . '_discount_conditions_cart_subtotal_operator' ][ $k ] ?? '';
						$value    = $form_data[ $slug . '_discount_conditions_cart_subtotal_value' ][ $k ] ?? '';

						if ( empty( $operator ) || '' === $value ) {
							break;
						}

						$row_conditions['cart-subtotal'] = [
							'operator' => $operator,
							'value'    => $value,
						];

						break;
					}
					case 'cart-total':
					{
						$operator = $form_data[ $slug . '_discount_conditions_cart_total_operator' ][ $k ] ?? '';
						$value    = $form_data[ $slug . '_discount_conditions_cart_total_value' ][ $k ] ?? '';

						if ( empty( $operator ) || '' === $value ) {
							break;
						}

						$row_conditions['cart-total'] = [
							'operator' => $operator,
							'value'    => $value,
						];

						break;
					}
					case 'user-logged-in':
					{
						$row_conditions['user-logged-in'] = [
							'include_exclude' => $form_data[ $slug . '_discount_conditions_include_exclude' ][ $k ] ?? 'include',
							'login_status'    => $form_data[ $slug . '_discount_conditions_user_login_status' ][ $k ] ?? 'logged-in',
						];

						break;
					}
					case 'cart-quantity':
					{
						$operator = $form_data[ $slug . '_discount_conditions_cart_quantity_operator' ][ $k ] ?? '';
						$value    = $form_data[ $slug . '_discount_conditions_cart_quantity_value' ][ $k ] ?? '';

						if ( empty( $operator ) || '' === $value ) {
							break;
						}

						$row_conditions['cart-quantity'] = [
							'operator' => $operator,
							'value'    => $value,
						];

						break;
					}
					case 'cart-distinct-items':
					{
						$operator = $form_data[ $slug . '_discount_conditions_cart_distinct_items_operator' ][ $k ] ?? '';
						$value    = $form_data[ $slug . '_discount_conditions_cart_distinct_items_value' ][ $k ] ?? '';

						if ( empty( $operator ) || '' === $value ) {
							break;
						}

						$row_conditions['cart-distinct-items'] = [
							'operator' => $operator,
							'value'    => $value,
						];

						break;
					}
					case 'url-landing':
					case 'url-query-param':
					case 'url-visited':
					case 'url-referrer':
					{
						$operator = (string) ( $form_data[ $slug . '_discount_conditions_url_operator' ][ $k ] ?? '' );
						$value    = (string) ( $form_data[ $slug . '_discount_conditions_url_value' ][ $k ] ?? '' );
						$param    = sanitize_key( (string) ( $form_data[ $slug . '_discount_conditions_url_param' ][ $k ] ?? '' ) );

						if ( '' === $operator ) {
							break;
						}

						if ( '' === $value && ! DMFWC_String_Comparator::is_valueless( $operator ) ) {
							break;
						}

						$row_conditions[ $condition_type ] = [
							'operator' => $operator,
							'value'    => $value,
							'param'    => $param,
						];

						break;
					}
					case 'user-roles':
					{
						$roles = $form_data[ $slug . '_discount_conditions_user_roles' ][ $k ] ?? '';

						if ( empty( $roles ) ) {
							break;
						}

						$roles = is_array( $roles ) ? $roles : explode( ',', (string) $roles );
						$roles = array_filter( array_map( 'sanitize_key', $roles ) );

						if ( empty( $roles ) ) {
							break;
						}

						$row_conditions['user-roles'] = [
							'user_roles' => array_values( $roles ),
						];

						break;
					}
					case 'users':
					{
						$users = $form_data[ $slug . '_discount_conditions_users' ][ $k ] ?? '';

						if ( empty( $users ) ) {
							break;
						}

						$users = is_array( $users ) ? $users : explode( ',', (string) $users );
						$users = array_filter( array_map( 'absint', $users ) );

						if ( empty( $users ) ) {
							break;
						}

						$row_conditions['users'] = [
							'users' => array_values( $users ),
						];

						break;
					}
					case 'first-purchase':
					{
						$users = $form_data[ $slug . '_discount_conditions_users' ][ $k ] ?? '';
						$users = ! empty( $users ) ? ( is_array( $users ) ? $users : explode( ',', (string) $users ) ) : [ 'all' ];

						if ( empty( $users ) ) {
							$users = [ 'all' ];
						}

						$row_conditions['first-purchase'] = [
							'users' => $users,
						];

						break;
					}
					case 'total-orders-made':
					{
						$operator      = $form_data[ $slug . '_discount_conditions_total_orders_made_operator' ][ $k ] ?? '';
						$value         = $form_data[ $slug . '_discount_conditions_total_orders_made_value' ][ $k ] ?? '';
						$statuses      = $form_data[ $slug . '_discount_conditions_total_orders_made_statuses' ][ $k ] ?? [];
						$user_or_email = $form_data[ $slug . '_discount_conditions_total_orders_made_user_or_email' ][ $k ] ?? 'user';
						$billing_email = $form_data[ $slug . '_discount_conditions_total_orders_made_billing_email' ][ $k ] ?? '';

						$users = $form_data[ $slug . '_discount_conditions_users' ][ $k ] ?? '';

						if ( empty( $operator ) || '' === $value ) {
							break;
						}

						$row_conditions['total-orders-made'] = [
							'operator'      => $operator,
							'value'         => $value,
							'statuses'      => is_array( $statuses ) ? $statuses : explode( ',', (string) $statuses ),
							'user_or_email' => $user_or_email,
							'users'         => is_array( $users ) ? $users : explode( ',', (string) $users ),
							'billing_email' => sanitize_email( $billing_email ),
						];

						break;
					}
					case 'total-spent':
					{
						$operator = $form_data[ $slug . '_discount_conditions_total_spent_operator' ][ $k ] ?? '';
						$value    = $form_data[ $slug . '_discount_conditions_total_spent_value' ][ $k ] ?? '';

						if ( empty( $operator ) || '' === $value ) {
							break;
						}

						$row_conditions['total-spent'] = [
							'operator' => $operator,
							'value'    => $value,
						];

						break;
					}
					case 'purchased-products':
					{
						$products_raw = (string) ( $form_data[ $slug . '_discount_conditions_products' ][ $k ] ?? '' );

						if ( empty( $products_raw ) ) {
							break;
						}

						$product_ids = false !== strpos( $products_raw, ',' )
							? explode( ',', $products_raw )
							: [ $products_raw ];

						$product_ids = array_values( array_filter( array_map( 'intval', $product_ids ) ) );

						if ( empty( $product_ids ) ) {
							break;
						}

						$row_conditions['purchased-products'] = [
							'products' => $product_ids,
						];

						break;
					}
					case 'shipping-methods':
					{
						$include_exclude  = $form_data[ $slug . '_discount_conditions_include_exclude' ][ $k ] ?? 'include';
						$shipping_methods = $form_data[ $slug . '_discount_conditions_shipping_methods' ][ $k ] ?? '';

						if ( empty( $shipping_methods ) ) {
							break;
						}

						$shipping_methods = is_array( $shipping_methods ) ? $shipping_methods : explode( ',', (string) $shipping_methods );
						$shipping_methods = array_filter( array_map( 'sanitize_text_field', $shipping_methods ) );

						if ( empty( $shipping_methods ) ) {
							break;
						}

						$row_conditions['shipping-methods'] = [
							'methods'            => array_values( $shipping_methods ),
							'include_or_exclude' => $include_exclude,
						];

						break;
					}
					case 'payment-gateways':
					{
						$include_exclude = $form_data[ $slug . '_discount_conditions_include_exclude' ][ $k ] ?? 'include';
						$gateways        = $form_data[ $slug . '_discount_conditions_payment_gateways' ][ $k ] ?? '';

						if ( empty( $gateways ) ) {
							break;
						}

						$gateways = is_array( $gateways ) ? $gateways : explode( ',', (string) $gateways );
						$gateways = array_filter( array_map( 'sanitize_key', $gateways ) );

						if ( empty( $gateways ) ) {
							break;
						}

						$row_conditions['payment-gateways'] = [
							'gateways'           => array_values( $gateways ),
							'include_or_exclude' => $include_exclude,
						];

						break;
					}
					case 'coupon-applied':
					case 'coupon-not-applied':
					{
						$coupon_field = ( 'coupon-applied' === $condition_type ) ? '_discount_conditions_shop_coupon_applied' : '_discount_conditions_shop_coupon_not_applied';
						$coupon_ids   = $form_data[ $slug . $coupon_field ][ $k ] ?? '';

						if ( empty( $coupon_ids ) ) {
							break;
						}

						$coupon_ids = is_array( $coupon_ids ) ? $coupon_ids : explode( ',', (string) $coupon_ids );
						$coupon_ids = array_filter( array_map( 'absint', $coupon_ids ) );

						if ( empty( $coupon_ids ) ) {
							break;
						}

						$coupon_codes = [];
						foreach ( $coupon_ids as $coupon_id ) {
							$coupon = get_post( $coupon_id );
							if ( $coupon && 'shop_coupon' === $coupon->post_type ) {
								$coupon_codes[] = strtolower( $coupon->post_title );
							}
						}

						if ( empty( $coupon_codes ) ) {
							break;
						}

						$row_conditions[ $condition_type ] = [
							'codes' => $coupon_codes,
						];

						break;
					}
					case 'product-taxonomy':
					{
						$taxonomy = $form_data[ $slug . '_discount_conditions_product_taxonomies' ][ $k ] ?? '';
						$values   = $form_data[ $slug . '_discount_conditions_product_taxonomies_values' ][ $k ] ?? '';

						if ( empty( $taxonomy ) || empty( $values ) ) {
							break;
						}

						$values = is_array( $values ) ? $values : explode( ',', (string) $values );
						$values = array_filter( array_map( 'sanitize_text_field', $values ) );

						if ( empty( $values ) ) {
							break;
						}

						$row_conditions['product-taxonomy'] = [
							'product_taxonomy'        => sanitize_key( $taxonomy ),
							'product_taxonomy_values' => array_values( $values ),
							'include_exclude'         => $form_data[ $slug . '_discount_conditions_include_exclude' ][ $k ] ?? 'include',
						];

						break;
					}
					case 'product-meta':
					{
						$meta_key = $form_data[ $slug . '_discount_conditions_product_meta_key' ][ $k ] ?? '';

						if ( empty( $meta_key ) ) {
							break;
						}

						$row_conditions['product-meta'] = [
							'product_meta_key'      => sanitize_text_field( $meta_key ),
							'product_meta_operator' => $form_data[ $slug . '_discount_conditions_product_meta_operator' ][ $k ] ?? 'equals',
							'product_meta_value'    => sanitize_text_field( $form_data[ $slug . '_discount_conditions_product_meta_value' ][ $k ] ?? '' ),
						];

						break;
					}
					case 'user-not-loggedin':
					{
						$row_conditions['user-not-loggedin'] = [
							'is_logged_in' => false,
						];

						break;
					}
					case 'user-email':
					{
						$emails = $form_data[ $slug . '_discount_conditions_user_email_value' ][ $k ] ?? '';

						if ( empty( $emails ) ) {
							break;
						}

						$emails = is_array( $emails ) ? $emails : explode( ',', (string) $emails );
						$emails = array_filter( array_map( 'sanitize_email', $emails ) );

						if ( empty( $emails ) ) {
							break;
						}

						$row_conditions['user-email'] = [
							'user_email_value'    => array_values( $emails ),
							'user_email_operator' => $form_data[ $slug . '_discount_conditions_user_email_operator' ][ $k ] ?? 'in',
						];

						break;
					}
					case 'user-meta':
					{
						$meta_key = $form_data[ $slug . '_discount_conditions_user_meta_key' ][ $k ] ?? '';

						if ( empty( $meta_key ) ) {
							break;
						}

						$row_conditions['user-meta'] = [
							'user_meta_key'      => sanitize_text_field( $meta_key ),
							'user_meta_operator' => $form_data[ $slug . '_discount_conditions_user_meta_operator' ][ $k ] ?? 'equals',
							'user_meta_value'    => sanitize_text_field( $form_data[ $slug . '_discount_conditions_user_meta_value' ][ $k ] ?? '' ),
						];

						break;
					}
					case 'reviewed-products':
					{
						$products_raw = (string) ( $form_data[ $slug . '_discount_conditions_products' ][ $k ] ?? '' );

						if ( empty( $products_raw ) ) {
							break;
						}

						$product_ids = array_values( array_filter( array_map( 'intval', explode( ',', $products_raw ) ) ) );

						if ( empty( $product_ids ) ) {
							break;
						}

						$row_conditions['reviewed-products'] = [
							'products' => $product_ids,
						];

						break;
					}
					case 'num-of-reviews':
					{
						$operator = $form_data[ $slug . '_discount_conditions_num_of_reviews_operator' ][ $k ] ?? '';
						$value    = $form_data[ $slug . '_discount_conditions_num_of_reviews_value' ][ $k ] ?? '';

						if ( empty( $operator ) || '' === $value ) {
							break;
						}

						$row_conditions['num-of-reviews'] = [
							'operator' => $operator,
							'value'    => $value,
						];

						break;
					}
					case 'shipping-zones':
					{
						$zones = $form_data[ $slug . '_discount_conditions_shipping_zones' ][ $k ] ?? '';
						$zones = is_array( $zones ) ? $zones : explode( ',', (string) $zones );
						$zones = array_filter( array_map( 'trim', array_map( 'strval', $zones ) ), 'is_numeric' );
						$zones = array_map( 'absint', $zones );

						if ( empty( $zones ) ) {
							break;
						}

						$row_conditions['shipping-zones'] = [
							'shipping_zones'  => array_values( $zones ),
							'include_exclude' => $form_data[ $slug . '_discount_conditions_include_exclude' ][ $k ] ?? 'include',
						];

						break;
					}
					case 'product-attribute':
					{
						$include_exclude = $form_data[ $slug . '_discount_conditions_include_exclude' ][ $k ] ?? 'include';
						$taxonomy        = $form_data[ $slug . '_discount_conditions_product_attributes' ][ $k ] ?? '';
						$terms           = $form_data[ $slug . '_discount_conditions_product_attribute_values' ][ $k ] ?? '';

						if ( empty( $taxonomy ) || empty( $terms ) ) {
							break;
						}

						$taxonomy_ids  = wc_get_attribute_taxonomy_ids();
						$taxonomy_name = (string) array_search( (int) $taxonomy, $taxonomy_ids, true );

						if ( empty( $taxonomy_name ) ) {
							break;
						}

						$taxonomy_name = wc_attribute_taxonomy_name( $taxonomy_name );

						$terms = is_array( $terms ) ? $terms : explode( ',', (string) $terms );
						$terms = array_filter( array_map( 'absint', $terms ) );

						if ( empty( $terms ) ) {
							break;
						}

						$row_conditions['product-attribute'] = [
							'taxonomy'           => sanitize_key( $taxonomy_name ),
							'terms'              => array_values( $terms ),
							'include_or_exclude' => $include_exclude,
						];

						break;
					}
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

				switch ( $action_type ) {
					case 'product-percentage':
					case 'product-fixed':
					{
						$amount       = $form_data[ $slug . '_discount_actions_amount' ][ $k ] ?? '';
						$products_raw = (string) ( $form_data[ $slug . '_discount_actions_products' ][ $k ] ?? '' );

						if ( '' === $amount || empty( $products_raw ) ) {
							break;
						}

						$product_ids = false !== strpos( $products_raw, ',' )
							? explode( ',', $products_raw )
							: [ $products_raw ];

						if ( ! isset( $discount['actions'][ $action_type ] ) ) {
							$discount['actions'][ $action_type ] = [];
						}

						foreach ( $product_ids as $pid ) {
							$pid = trim( $pid );

							if ( 'all' === $pid ) {
								$discount['actions'][ $action_type ]['all'] = [
									'amount' => (float) $amount,
								];
							} else {
								$product_id = intval( $pid );

								$discount['actions'][ $action_type ][ $product_id ] = [
									'amount'        => (float) $amount,
								];
							}
						}

						break;
					}
					case 'cart-percentage-subtotal':
					case 'cart-fixed-subtotal':
					case 'cart-percentage-total':
					case 'cart-fixed-total':
					{
						$amount = $form_data[ $slug . '_discount_actions_amount' ][ $k ] ?? '';

						if ( '' === $amount ) {
							break;
						}

						$discount['actions'][ $action_type ] = (float) $amount;

						break;
					}
					case 'free-shipping':
					{
						$shipping_methods_raw = (string) ( $form_data[ $slug . '_discount_actions_shipping_methods' ][ $k ] ?? '' );
						$shipping_methods     = [];

						if ( ! empty( $shipping_methods_raw ) ) {
							$raw              = false !== strpos( $shipping_methods_raw, ',' )
								? explode( ',', $shipping_methods_raw )
								: [ $shipping_methods_raw ];
							$shipping_methods = array_values( array_filter( array_map( 'sanitize_text_field', $raw ) ) );
						}

						$discount['actions']['free-shipping'] = $shipping_methods;

						break;
					}
					case 'bogo-percentage':
					{
						$amount        = $form_data[ $slug . '_discount_actions_amount' ][ $k ] ?? '';
						$bogo_quantity = $form_data[ $slug . '_discount_actions_bogo_quantity' ][ $k ] ?? 1;
						$products_raw  = (string) ( $form_data[ $slug . '_discount_actions_products' ][ $k ] ?? '' );

						if ( '' === $amount || empty( $products_raw ) ) {
							break;
						}

						$product_ids = false !== strpos( $products_raw, ',' )
							? explode( ',', $products_raw )
							: [ $products_raw ];

						if ( ! isset( $discount['actions']['bogo-percentage'] ) ) {
							$discount['actions']['bogo-percentage'] = [];
						}

						foreach ( $product_ids as $pid ) {
							$pid = trim( $pid );

							if ( 'all' === $pid ) {
								$discount['actions']['bogo-percentage']['all'][] = [
									'amount'        => (float) $amount,
									'bogo_quantity' => max( 1, intval( $bogo_quantity ) ),
								];
							} else {
								$product_id = intval( $pid );

								$discount['actions']['bogo-percentage'][ $product_id ][] = [
									'amount'        => (float) $amount,
									'bogo_quantity' => max( 1, intval( $bogo_quantity ) ),
								];
							}
						}

						break;
					}
					case 'bogo-tiered':
					{
						$tier_qty_raw    = $form_data[ $slug . '_discount_actions_bogo_tier_qty' ][ $k ] ?? [];
						$tier_amount_raw = $form_data[ $slug . '_discount_actions_bogo_tier_amount' ][ $k ] ?? [];
						$products_raw    = (string) ( $form_data[ $slug . '_discount_actions_products' ][ $k ] ?? '' );

						if ( empty( $products_raw ) ) {
							break;
						}

						$tier_qty    = is_array( $tier_qty_raw ) ? $tier_qty_raw : [];
						$tier_amount = is_array( $tier_amount_raw ) ? $tier_amount_raw : [];

						$tiers = [];

						foreach ( $tier_qty as $t => $qty ) {
							if ( '' === $qty || ! isset( $tier_amount[ $t ] ) || '' === $tier_amount[ $t ] ) {
								continue;
							}

							$tiers[] = [
								'bogo_quantity' => max( 1, absint( $qty ) ),
								'amount'        => (float) $tier_amount[ $t ],
							];
						}

						if ( empty( $tiers ) ) {
							break;
						}

						usort(
							$tiers,
							static function ( array $a, array $b ): int {
								return $a['bogo_quantity'] <=> $b['bogo_quantity'];
							}
						);

						$product_ids = false !== strpos( $products_raw, ',' )
							? explode( ',', $products_raw )
							: [ $products_raw ];

						if ( ! isset( $discount['actions']['bogo-tiered'] ) ) {
							$discount['actions']['bogo-tiered'] = [];
						}

						foreach ( $product_ids as $pid ) {
							$pid = trim( $pid );

							if ( 'all' === $pid ) {
								$discount['actions']['bogo-tiered']['all'] = [ 'tiers' => $tiers ];
							} else {
								$discount['actions']['bogo-tiered'][ intval( $pid ) ] = [ 'tiers' => $tiers ];
							}
						}

						break;
					}
					case 'bogo-free':
					{
						$bogo_quantity = $form_data[ $slug . '_discount_actions_bogo_quantity' ][ $k ] ?? 1;
						$products_raw  = (string) ( $form_data[ $slug . '_discount_actions_products' ][ $k ] ?? '' );

						if ( empty( $products_raw ) ) {
							break;
						}

						$product_ids = false !== strpos( $products_raw, ',' )
							? explode( ',', $products_raw )
							: [ $products_raw ];

						if ( ! isset( $discount['actions']['bogo-free'] ) ) {
							$discount['actions']['bogo-free'] = [];
						}

						foreach ( $product_ids as $pid ) {
							$pid = trim( $pid );

							if ( 'all' === $pid ) {
								$discount['actions']['bogo-free']['all'][] = [
									'amount'        => 100.0,
									'bogo_quantity' => max( 1, intval( $bogo_quantity ) ),
								];
							} else {
								$product_id = intval( $pid );

								$discount['actions']['bogo-free'][ $product_id ][] = [
									'amount'        => 100.0,
									'bogo_quantity' => max( 1, intval( $bogo_quantity ) ),
								];
							}
						}

						break;
					}
					case 'product-tiered':
					{
						$tier_min_qty_raw = $form_data[ $slug . '_discount_actions_tier_min_qty' ][ $k ] ?? [];
						$tier_type_raw    = $form_data[ $slug . '_discount_actions_tier_type' ][ $k ] ?? [];
						$tier_amount_raw  = $form_data[ $slug . '_discount_actions_tier_amount' ][ $k ] ?? [];
						$products_raw     = (string) ( $form_data[ $slug . '_discount_actions_products' ][ $k ] ?? '' );

						if ( empty( $products_raw ) ) {
							break;
						}

						$tier_min_qty = is_array( $tier_min_qty_raw ) ? $tier_min_qty_raw : [];
						$tier_type    = is_array( $tier_type_raw ) ? $tier_type_raw : [];
						$tier_amount  = is_array( $tier_amount_raw ) ? $tier_amount_raw : [];

						$tiers = [];
						foreach ( $tier_min_qty as $t => $min_qty ) {
							if ( ! empty( $min_qty ) && isset( $tier_amount[ $t ] ) && '' !== $tier_amount[ $t ] ) {
								$tiers[] = [
									'min_qty' => max( 1, intval( $min_qty ) ),
									'type'    => sanitize_key( $tier_type[ $t ] ?? 'percentage' ),
									'amount'  => (float) $tier_amount[ $t ],
								];
							}
						}

						if ( ! empty( $tiers ) ) {
							usort(
								$tiers,
								function ( $a, $b ) {
									return $a['min_qty'] - $b['min_qty'];
								}
							);
						}

						if ( empty( $tiers ) ) {
							break;
						}

						$product_ids = false !== strpos( $products_raw, ',' )
							? explode( ',', $products_raw )
							: [ $products_raw ];

						if ( ! isset( $discount['actions']['product-tiered'] ) ) {
							$discount['actions']['product-tiered'] = [];
						}

						foreach ( $product_ids as $pid ) {
							$pid = trim( $pid );

							if ( 'all' === $pid ) {
								$discount['actions']['product-tiered']['all'] = [
									'tiers' => $tiers,
								];
							} else {
								$product_id = intval( $pid );
								$discount['actions']['product-tiered'][ $product_id ] = [
									'tiers' => $tiers,
								];
							}
						}

						break;
					}
					case 'shipping-percentage':
					case 'shipping-fixed':
					{
						$amount               = isset( $form_data[ $slug . '_discount_actions_amount' ][ $k ] ) ? (float) $form_data[ $slug . '_discount_actions_amount' ][ $k ] : 0;
						$shipping_methods_raw = (string) ( $form_data[ $slug . '_discount_actions_shipping_methods' ][ $k ] ?? '' );

						if ( empty( $amount ) ) {
							break;
						}

						$shipping_methods = [];

						if ( ! empty( $shipping_methods_raw ) ) {
							$raw              = false !== strpos( $shipping_methods_raw, ',' )
								? explode( ',', $shipping_methods_raw )
								: [ $shipping_methods_raw ];
							$shipping_methods = array_values( array_filter( array_map( 'trim', $raw ) ) );
						}

						$discount['actions'][ $action_type ] = [
							'amount'           => $amount,
							'shipping_methods' => $shipping_methods,
						];

						break;
					}
				}
			}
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
	 * Returns a human-readable one-line summary of the discount's action for the requested scope.
	 * Used as the value rendered in cart-item / order-item / order-level "Discount:" meta rows.
	 *
	 * @param array  $discount Processed discount array (as returned by process_discount_meta()).
	 * @param string $scope    Either 'product' (product-level actions: percentage, fixed, tiered, BOGO)
	 *                         or 'cart' (cart-level actions: subtotal / total, percentage / fixed).
	 *
	 * @return string Human-readable label - e.g. "10% off", "Buy 2, get 1 free", "10% off subtotal".
	 *                Returns the discount post title as a fallback when no matching action is present.
	 */
	public static function get_discount_action_label( array $discount, string $scope, int $quantity = 0 ): string {
		$actions = $discount['actions'] ?? [];
		$label   = '';

		if ( 'product' === $scope ) {
			if ( isset( $actions['product-percentage'] ) ) {
				$entry = reset( $actions['product-percentage'] );
				$pct   = isset( $entry['amount'] ) ? (float) $entry['amount'] : 0.0;

				if ( $pct > 0 ) {
					/* translators: %s: percentage amount. */
					$label = sprintf( __( '%s%% off', 'discount-master-for-woocommerce' ), self::format_percentage( $pct ) );
				}
			} elseif ( isset( $actions['product-fixed'] ) ) {
				$entry  = reset( $actions['product-fixed'] );
				$amount = isset( $entry['amount'] ) ? (float) $entry['amount'] : 0.0;

				if ( $amount > 0 ) {
					$label = wp_strip_all_tags( wc_price( $amount ) ) . ' ' . __( 'off', 'discount-master-for-woocommerce' );
				}
			} elseif ( isset( $actions['product-tiered'] ) ) {
				$entry = reset( $actions['product-tiered'] );

				if ( ! empty( $entry['tiers'] ) ) {
					$tier = reset( $entry['tiers'] );

					if ( 'percentage' === ( $tier['type'] ?? '' ) ) {
						/* translators: 1: minimum quantity, 2: percentage amount. */
						$label = sprintf( __( 'Tiered: buy %1$d+ for %2$s%% off', 'discount-master-for-woocommerce' ), (int) $tier['min_qty'], self::format_percentage( (float) $tier['amount'] ) );
					} elseif ( 'fixed' === ( $tier['type'] ?? '' ) ) {
						/* translators: 1: minimum quantity, 2: formatted money amount. */
						$label = sprintf( __( 'Tiered: buy %1$d+ for %2$s off', 'discount-master-for-woocommerce' ), (int) $tier['min_qty'], wp_strip_all_tags( wc_price( (float) $tier['amount'] ) ) );
					}
				}
			} elseif ( isset( $actions['bogo-tiered'] ) ) {
				$rows  = self::flatten_bogo_tier_rows( $actions['bogo-tiered'] );
				$entry = DMFWC_Action_Bogo_Percentage::select_row( $rows, $quantity );

				if ( null === $entry ) {
					$entry = reset( $rows );
				}

				$qty = ( is_array( $entry ) && isset( $entry['bogo_quantity'] ) ) ? (int) $entry['bogo_quantity'] : 1;
				$pct = ( is_array( $entry ) && isset( $entry['amount'] ) ) ? (float) $entry['amount'] : 0.0;

				if ( 100 === (int) $pct ) {
					/* translators: %d: trigger quantity. */
					$label = sprintf( __( 'Buy %d, get 1 free', 'discount-master-for-woocommerce' ), $qty );
				} else {
					/* translators: 1: trigger quantity, 2: percentage amount. */
					$label = sprintf( __( 'Buy %1$d, get 1 at %2$s%% off', 'discount-master-for-woocommerce' ), $qty, self::format_percentage( $pct ) );
				}
			} elseif ( isset( $actions['bogo-percentage'] ) ) {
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
			} elseif ( isset( $actions['bogo-free'] ) ) {
				$rows  = self::flatten_bogo_rows( $actions['bogo-free'] );
				$entry = DMFWC_Action_Bogo_Percentage::select_row( $rows, $quantity );

				if ( null === $entry ) {
					$entry = reset( $rows );
				}

				$qty = ( is_array( $entry ) && isset( $entry['bogo_quantity'] ) ) ? (int) $entry['bogo_quantity'] : 1;
				/* translators: %d: trigger quantity. */
				$label = sprintf( __( 'Buy %d, get 1 free', 'discount-master-for-woocommerce' ), $qty );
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
	 *
	 * @return string
	 */
	public static function get_discount_meta_text( array $discount, string $scope, int $quantity = 0 ): string {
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
			$text = self::get_discount_action_label( $discount, $scope, $quantity );
		}

		return (string) apply_filters( 'dmfwc_discount_meta_text', $text, $discount, $scope, $quantity );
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
	 * [ 'tiers' => [ [ 'bogo_quantity', 'amount' ], ... ] ]`. This collapses every product's
	 * tier list into a single flat list of `[ 'amount', 'bogo_quantity' ]` rows.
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