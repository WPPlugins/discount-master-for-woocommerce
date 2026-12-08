<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * Runs on delete only, never on deactivate, and only for a site whose "Delete all data on
 * uninstall" setting was switched on beforehand. None of the plugin's own classes are loaded at
 * this point, so every name it needs is written out in full rather than read from DMFWC.
 *
 * The two functions are declared behind function_exists() so that this file can be included more
 * than once in one process, which is how the test suite exercises it.
 *
 * @since      1.0.0
 * @package    DMFWC
 * @subpackage DMFWC/includes
 * @author     PrecisionWP <contact@precisionwp.net>
 */

// If uninstall not called from WordPress, then exit.
if ( ! defined( 'ABSPATH' ) || ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( ! function_exists( 'dmfwc_uninstall_get_order_meta_tables' ) ) {
	/**
	 * Lists the WooCommerce meta tables that carry this plugin's order data on this site.
	 *
	 * WooCommerce may already be gone by the time an uninstall runs, and the HPOS meta table only
	 * exists on stores that enabled it, so each name is confirmed against the database before it is
	 * written to. The name itself comes from the data store where that is available, for the same
	 * reason DMFWC_Helper resolves it that way: a store on a renamed table must still be cleaned.
	 *
	 * @return array Fully-prefixed table names that exist.
	 */
	function dmfwc_uninstall_get_order_meta_tables(): array {
		global $wpdb;

		$hpos_meta_table = $wpdb->prefix . 'wc_orders_meta';

		if ( is_callable( [ '\Automattic\WooCommerce\Internal\DataStores\Orders\OrdersTableDataStore', 'get_meta_table_name' ] ) ) {
			$hpos_meta_table = \Automattic\WooCommerce\Internal\DataStores\Orders\OrdersTableDataStore::get_meta_table_name();
		}

		$tables = [];

		foreach ( [ $wpdb->prefix . 'woocommerce_order_itemmeta', $hpos_meta_table ] as $candidate ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Table discovery, no core API covers it.
			if ( $candidate === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $candidate ) ) ) ) {
				$tables[] = $candidate;
			}
		}

		return $tables;
	}
}

if ( ! function_exists( 'dmfwc_uninstall_delete_site_data' ) ) {
	/**
	 * Removes every trace of the plugin from the site currently in scope.
	 *
	 * Reads the opt-in setting itself rather than trusting the caller, so that on multisite each
	 * site keeps its own answer: a network where one site opted in and another did not must only
	 * lose the data belonging to the site that asked for it.
	 *
	 * The PRO licence options are spared. PRO writes them under this plugin's prefix, but they
	 * belong to a separate plugin with its own lifecycle, and clearing a key locally does not
	 * release the activation on the licence server - so deleting them would cost the merchant a
	 * seat rather than free one.
	 *
	 * @return bool True when the site had opted in and was cleaned, false when it was left alone.
	 */
	function dmfwc_uninstall_delete_site_data(): bool {
		if ( empty( get_option( 'dmfwc_delete_data_on_uninstall', 0 ) ) ) {
			return false;
		}

		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- get_posts() would skip trashed and auto-draft rules.
		$discount_ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s", 'dmfwc_discounts' ) );

		foreach ( $discount_ids as $discount_id ) {
			wp_delete_post( (int) $discount_id, true );
		}

		$meta_key_like = $wpdb->esc_like( '_dmfwc_' ) . '%';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Keys are dynamic, so delete_metadata() cannot address them.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s", $meta_key_like ) );

		foreach ( dmfwc_uninstall_get_order_meta_tables() as $meta_table ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table name is resolved from the WooCommerce data store and confirmed against SHOW TABLES above, never user input.
			$wpdb->query( $wpdb->prepare( "DELETE FROM `{$meta_table}` WHERE meta_key LIKE %s", $meta_key_like ) );
		}

		delete_transient( 'dmfwc_active_discounts' );
		delete_transient( 'dmfwc_savings_stats_v2' );

		$option_name_like = $wpdb->esc_like( 'dmfwc_' ) . '%';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Names are collected here so that delete_option() can do the removal and keep the cache honest.
		$option_names = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
				$option_name_like,
				'_transient_' . $option_name_like,
				'_transient_timeout_' . $option_name_like
			)
		);

		$licence_options = [
			'dmfwc_license_key',
			'dmfwc_license_status',
			'dmfwc_license_expiry_date',
			'dmfwc_pro_license_data',
		];

		foreach ( $option_names as $option_name ) {
			if ( in_array( $option_name, $licence_options, true ) ) {
				continue;
			}

			delete_option( $option_name );
		}

		return true;
	}
}

$dmfwc_cleaned_a_site = false;

if ( is_multisite() ) {
	$dmfwc_site_ids = get_sites(
		[
			'fields' => 'ids',
			'number' => 0,
		]
	);

	foreach ( $dmfwc_site_ids as $dmfwc_site_id ) {
		switch_to_blog( (int) $dmfwc_site_id );

		if ( dmfwc_uninstall_delete_site_data() ) {
			$dmfwc_cleaned_a_site = true;
		}

		restore_current_blog();
	}
} else {
	$dmfwc_cleaned_a_site = dmfwc_uninstall_delete_site_data();
}

if ( $dmfwc_cleaned_a_site ) {
	delete_metadata( 'user', 0, 'dmfwc_admin_theme', '', true );

	wp_cache_flush();
}
