<?php
/**
 * Rule usage: how many orders each discount rule has been used on, and whether it may be used again.
 *
 * A rule counts as used once per order it applied to, the way WooCommerce counts a coupon. The
 * count follows the order's status rather than the moment of checkout, on the same hooks and by
 * the same rule as wc_update_coupon_usage_counts(): it goes up the first time the order reaches a
 * live status, and back down if the order is later cancelled, fails or is trashed. The order keeps
 * a record of exactly which rules it added to the counts, so an order moving from pending to
 * processing to completed is counted once, and a release takes back what was added even if the
 * order's rules were rewritten in between.
 *
 * Refunds do not give a use back, for the same reason they do not give a coupon use back: the
 * order still happened.
 *
 * Both order records carry the ID of the order they were written for, and a record found on any
 * other order is ignored. Subscription renewals, and plugins that duplicate orders, copy an
 * order's meta onto a new order. Without the ID the copy would be counted again, or released by
 * a failed renewal that never added to the counts.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Counts rule usage and answers whether a rule is under its limit.
 */
final class DMFWC_Usage {

	/**
	 * Rule meta holding the number of orders the rule is counted on.
	 *
	 * The leading underscore keeps it out of the rule's form data: saving, duplicating, exporting
	 * and importing a rule all skip underscored keys, so the count is never copied or overwritten.
	 */
	const COUNT_META_KEY = '_dmfwc_usage_count';

	/**
	 * Order meta recording the rules that applied to the order at checkout.
	 *
	 * Shaped [ 'order_id' => int, 'rule_ids' => int[] ].
	 */
	const ORDER_RULES_META_KEY = '_dmfwc_applied_rules';

	/**
	 * Order meta recording the rules the order is currently counted on, in the same shape, plus
	 * 'resets' => [ rule ID => the rule's reset number when the order was counted ].
	 */
	const ORDER_COUNTED_META_KEY = '_dmfwc_counted_rules';

	/**
	 * Rule meta holding how many times the rule's count was reset. Underscored like the count.
	 *
	 * A release only takes a use back from a rule whose number has not moved since the order was
	 * counted, so an order from before a reset cannot take away a use of an order placed after it.
	 */
	const RESETS_META_KEY = '_dmfwc_usage_resets';

	/**
	 * Order statuses that give the uses back. The same list WooCommerce uses for coupons.
	 */
	const RELEASED_STATUSES = [ 'cancelled', 'failed', 'trash' ];

	/**
	 * The rules the cart had when the shopper placed a classic checkout order, before the
	 * checkout recalculated it.
	 *
	 * @since 2.4.0
	 *
	 * @var int[]
	 */
	private $checkout_rule_ids = [];

	/**
	 * Reads how many orders a rule has been used on.
	 *
	 * @param int $rule_id The rule's post ID.
	 *
	 * @return int
	 */
	public static function get_usage_count( int $rule_id ): int {
		if ( $rule_id <= 0 ) {
			return 0;
		}

		return absint( get_post_meta( $rule_id, self::COUNT_META_KEY, true ) );
	}

	/**
	 * Sets a rule's usage count back to zero, so a rule that reached its limit runs again.
	 *
	 * Also moves the rule's reset number on, so an order counted before the reset gives no use
	 * back if it is cancelled after it.
	 *
	 * @param int $rule_id The rule's post ID.
	 *
	 * @return bool False when the ID is not a discount rule.
	 */
	public static function reset_usage_count( int $rule_id ): bool {
		if ( $rule_id <= 0 || DMFWC::$DMFWC_PLUGIN_SLUG . '_discounts' !== get_post_type( $rule_id ) ) {
			return false;
		}

		update_post_meta( $rule_id, self::COUNT_META_KEY, 0 );
		update_post_meta( $rule_id, self::RESETS_META_KEY, self::get_reset_number( $rule_id ) + 1 );

		return true;
	}

	/**
	 * Whether a rule may still apply, as far as usage goes.
	 *
	 * The count is read from the rule's meta every time rather than from the cached rule list,
	 * which can be five minutes old: a rule that reached its limit has to stop at once. A rule
	 * without a limit never reads it.
	 *
	 * @param array $discount A rule as returned by DMFWC_Helper::process_discount_meta().
	 *
	 * @return bool
	 */
	public static function is_available( array $discount ): bool {
		$limit     = absint( $discount['usage_limit'] ?? 0 );
		$available = 0 === $limit || self::get_usage_count( (int) ( $discount['id'] ?? 0 ) ) < $limit;

		/**
		 * Filters whether a rule may still apply, as far as usage goes.
		 *
		 * Runs every time a rule is checked, which can be once per product on a shop page, so a
		 * callback that does real work should keep its answer for the rest of the request.
		 *
		 * @param bool  $available Whether the rule is under its own usage limit.
		 * @param array $discount  The rule.
		 */
		return (bool) apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_rule_usage_available', $available, $discount );
	}

	/**
	 * Records on an order which rules applied to it at checkout. Does not save the order.
	 *
	 * The order must already have an ID, which both checkouts give it before this runs. An empty
	 * list deletes the record, because a checkout can reuse an order from an earlier attempt, and
	 * that attempt's rules must not be counted for this one.
	 *
	 * @param WC_Order $order    The order.
	 * @param int[]    $rule_ids The rules that applied.
	 *
	 * @return bool Whether the order's meta changed.
	 */
	public static function record_applied_rules( WC_Order $order, array $rule_ids ): bool {
		$rule_ids = self::clean_rule_ids( $rule_ids );

		if ( empty( $rule_ids ) ) {
			if ( '' === $order->get_meta( self::ORDER_RULES_META_KEY ) ) {
				return false;
			}

			$order->delete_meta_data( self::ORDER_RULES_META_KEY );

			return true;
		}

		$order->update_meta_data( self::ORDER_RULES_META_KEY, self::stamp( $order, $rule_ids ) );

		return true;
	}

	/**
	 * Adds an order's rules to their counts, or takes them back out, following the order's status.
	 *
	 * Hooked to the same status changes WooCommerce counts coupon usage on. The order is loaded
	 * fresh rather than taken from the hook, because the trash hook only passes an ID.
	 *
	 * @param int $order_id The order ID.
	 *
	 * @return void
	 */
	public function update_usage_counts( $order_id ): void {
		$order = wc_get_order( $order_id );

		if ( ! $order instanceof WC_Order ) {
			return;
		}

		$counted_ids = self::read_rule_ids( $order, self::ORDER_COUNTED_META_KEY );
		$released    = $order->has_status( self::RELEASED_STATUSES );

		if ( $released && ! empty( $counted_ids ) ) {
			$counted_resets = (array) ( $order->get_meta( self::ORDER_COUNTED_META_KEY )['resets'] ?? [] );

			$order->delete_meta_data( self::ORDER_COUNTED_META_KEY );
			$order->save_meta_data();

			foreach ( $counted_ids as $rule_id ) {
				if ( absint( $counted_resets[ $rule_id ] ?? 0 ) !== self::get_reset_number( $rule_id ) ) {
					continue;
				}

				self::adjust_usage_count( $rule_id, -1 );
			}

			/**
			 * Fires after an order's rules are taken back out of their usage counts.
			 *
			 * Rules counted before their last reset are listed but were not taken back out.
			 *
			 * @param int[]    $rule_ids The rules the order was counted on.
			 * @param WC_Order $order    The order.
			 */
			do_action( DMFWC::$DMFWC_PLUGIN_SLUG . '_rule_usage_released', $counted_ids, $order );

			return;
		}

		if ( $released || ! empty( $counted_ids ) ) {
			return;
		}

		$rule_ids = self::read_rule_ids( $order, self::ORDER_RULES_META_KEY );

		if ( empty( $rule_ids ) ) {
			return;
		}

		$record           = self::stamp( $order, $rule_ids );
		$record['resets'] = array_combine( $rule_ids, array_map( [ self::class, 'get_reset_number' ], $rule_ids ) );

		$order->update_meta_data( self::ORDER_COUNTED_META_KEY, $record );
		$order->save_meta_data();

		foreach ( $rule_ids as $rule_id ) {
			self::adjust_usage_count( $rule_id, 1 );
		}

		/**
		 * Fires after an order's rules are added to their usage counts.
		 *
		 * @param int[]    $rule_ids The rules the order used.
		 * @param WC_Order $order    The order.
		 */
		do_action( DMFWC::$DMFWC_PLUGIN_SLUG . '_rule_usage_recorded', $rule_ids, $order );
	}

	/**
	 * Notes which rules the cart had when the shopper pressed Place order on the classic checkout.
	 *
	 * Hooked to woocommerce_checkout_process, which runs before the checkout recalculates the cart.
	 * The cart was last calculated when the shopper's totals were shown, so these are the rules the
	 * shopper saw.
	 *
	 * @since 2.4.0
	 *
	 * @return void
	 */
	public function remember_checkout_rules(): void {
		$this->checkout_rule_ids = [];

		if ( ! WC()->session ) {
			return;
		}

		$dmfwc_public = WC()->session->get( 'dmfwc_public' );
		$rule_ids     = is_array( $dmfwc_public ) ? ( $dmfwc_public['applied_rules'] ?? [] ) : [];

		$this->checkout_rule_ids = self::clean_rule_ids( is_array( $rule_ids ) ? $rule_ids : [] );
	}

	/**
	 * Stops a classic checkout order when a discount the shopper saw has since reached a usage limit.
	 *
	 * The recalculation leaves that discount out, so the order would otherwise go through at a
	 * higher total than the one on screen. The shopper gets a message and fresh totals instead, the
	 * way WooCommerce handles a coupon that stops being valid at the last moment. The block checkout
	 * needs no help: it already refuses an order whose total went up after the shopper saw it.
	 *
	 * @since 2.4.0
	 *
	 * @param array    $data   The posted checkout data.
	 * @param WP_Error $errors The checkout's errors.
	 *
	 * @return void
	 */
	public function check_usage_at_checkout( $data, $errors ): void {
		if ( empty( $this->checkout_rule_ids ) || ! $errors instanceof WP_Error ) {
			return;
		}

		$discounts = DMFWC_Helper::get_active_discounts();

		foreach ( $this->checkout_rule_ids as $rule_id ) {
			if ( ! isset( $discounts[ $rule_id ] ) || self::is_available( $discounts[ $rule_id ] ) ) {
				continue;
			}

			$errors->add( DMFWC::$DMFWC_PLUGIN_SLUG . '_rule_usage_limit', __( 'A discount in your cart can no longer be used, so your total has changed. Please check the new total and place your order again.', 'discount-master-for-woocommerce' ) );

			if ( WC()->session ) {
				WC()->session->set( 'refresh_totals', true );
			}

			return;
		}
	}

	/**
	 * Reads the rule IDs from one of the order's records, or none if the record was written for
	 * another order and copied onto this one.
	 *
	 * @param WC_Order $order    The order.
	 * @param string   $meta_key The meta key holding the record.
	 *
	 * @return int[]
	 */
	private static function read_rule_ids( WC_Order $order, string $meta_key ): array {
		$record = $order->get_meta( $meta_key );

		if ( ! is_array( $record ) || absint( $record['order_id'] ?? 0 ) !== $order->get_id() ) {
			return [];
		}

		return self::clean_rule_ids( (array) ( $record['rule_ids'] ?? [] ) );
	}

	/**
	 * Reads how many times a rule's count was reset.
	 *
	 * @param int $rule_id The rule's post ID.
	 *
	 * @return int
	 */
	private static function get_reset_number( int $rule_id ): int {
		return absint( get_post_meta( $rule_id, self::RESETS_META_KEY, true ) );
	}

	/**
	 * Builds a record of rule IDs for an order.
	 *
	 * @param WC_Order $order    The order the record is for.
	 * @param int[]    $rule_ids The rule IDs.
	 *
	 * @return array
	 */
	private static function stamp( WC_Order $order, array $rule_ids ): array {
		return [
			'order_id' => $order->get_id(),
			'rule_ids' => $rule_ids,
		];
	}

	/**
	 * Turns a list of rule IDs into unique positive integers.
	 *
	 * @param array $rule_ids The rule IDs.
	 *
	 * @return int[]
	 */
	private static function clean_rule_ids( array $rule_ids ): array {
		return array_values( array_unique( array_filter( array_map( 'absint', $rule_ids ) ) ) );
	}

	/**
	 * Moves one rule's count up or down by one, never below zero.
	 *
	 * One UPDATE adds the change inside the database, so two orders landing in the same instant
	 * cannot both read the same count and lose a use. The first use of a rule has no row to update
	 * and adds one. If another request has added it by then, the add is refused and the UPDATE runs
	 * again. The table has no unique index on post and key, so two first uses landing in the very same
	 * instant can still both add a row; that one moment, once per rule, is the only gap left.
	 *
	 * @param int $rule_id The rule's post ID.
	 * @param int $change  1 or -1.
	 *
	 * @return void
	 */
	private static function adjust_usage_count( int $rule_id, int $change ): void {
		global $wpdb;

		if ( DMFWC::$DMFWC_PLUGIN_SLUG . '_discounts' !== get_post_type( $rule_id ) ) {
			return;
		}

		$update = static function () use ( $wpdb, $rule_id, $change ) {
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One atomic UPDATE is the point, the cache is cleared by the caller.
			$result = $wpdb->query(
				$wpdb->prepare(
					"UPDATE {$wpdb->postmeta} SET meta_value = GREATEST( 0, CAST( meta_value AS SIGNED ) + %d ) WHERE post_id = %d AND meta_key = %s",
					$change,
					$rule_id,
					self::COUNT_META_KEY
				)
			);
			// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

			return $result;
		};

		$rows = $update();

		if ( 0 === (int) $rows ) {
			wp_cache_delete( $rule_id, 'post_meta' );

			if ( metadata_exists( 'post', $rule_id, self::COUNT_META_KEY ) ) {
				return;
			}

			if ( ! add_post_meta( $rule_id, self::COUNT_META_KEY, max( 0, $change ), true ) ) {
				$update();
			}
		}

		wp_cache_delete( $rule_id, 'post_meta' );
	}
}
