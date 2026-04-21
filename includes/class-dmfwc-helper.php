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
		$transient_key = DMFWC::$DMFWC_PLUGIN_SLUG . '_active_discounts';
		$transient     = get_transient( $transient_key );

		if ( ! empty( $transient ) && $check_transient ) {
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

		set_transient( $transient_key, $discounts, DAY_IN_SECONDS );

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
					
					// Collect all IDs for a single batch query instead of one get_term_by() per ID.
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

					// Collect all IDs for a single batch query instead of one get_term_by() per ID.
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
	 *                        Allowed values are 'datetime', 'numeric', 'email', 'meta_query',
	 *                        and 'tax_query_operator'.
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
	 * Transforms raw post meta (keyed by dmfwc_* meta keys) into the structured discount
	 * array expected by DMFWC_Public for condition checking and action application.
	 *
	 * @param int   $post_id  The discount post ID.
	 * @param array $raw_meta Raw meta returned by get_discount_post_meta().
	 *
	 * @return array Structured discount array with 'visibility', 'conditions', 'actions',
	 *               'conditions_logic', and 'stop_processing' keys.
	 */
	public static function process_discount_meta( int $post_id, array $raw_meta ): array {
		$slug      = DMFWC::$DMFWC_PLUGIN_SLUG;
		$form_data = [];

		foreach ( $raw_meta as $meta_key => $meta_value ) {
			$form_data[ $meta_key ] = maybe_unserialize( $meta_value[0] ?? '' );
		}

		// Discounts saved before the action-meta toggles existed default ON so upgraders
		// immediately see the new meta rows without re-saving each rule.
		$form_was_submitted_with_new_fields = ! empty( $form_data[ $slug . '_discount_display_form_submitted' ] );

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
			],
			'conditions'       => [],
			'actions'          => [],
			'conditions_logic' => $form_data[ $slug . '_discount_conditions_logic' ] ?? 'and',
			'stop_processing'  => ! empty( $form_data[ $slug . '_discount_stop_processing' ] ),
		];

		// Scheduling conditions — always present when set.
		if ( ! empty( $form_data[ $slug . '_discount_start_date' ] ) ) {
			$discount['conditions']['start_date'] = $form_data[ $slug . '_discount_start_date' ];
		}

		if ( ! empty( $form_data[ $slug . '_discount_end_date' ] ) ) {
			$discount['conditions']['end_date'] = $form_data[ $slug . '_discount_end_date' ];
		}

		// Repeater conditions.
		$raw_conditions = $form_data[ $slug . '_discount_conditions' ] ?? [];

		if ( is_array( $raw_conditions ) ) {
			foreach ( $raw_conditions as $k => $condition_type ) {
				if ( empty( $k ) || empty( $condition_type ) ) {
					continue;
				}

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

						// 'all' + include means no product restriction; omit the condition.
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

						// Use a string key for the mode marker so it never collides with numeric product IDs.
						$entry['mode'] = $include_exclude;

						$discount['conditions']['products'] = $entry;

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

						$discount['conditions']['product-category'] = $entry;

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

						$discount['conditions']['product-tag'] = $entry;

						break;
					}
					case 'cart-subtotal':
					{
						$operator = $form_data[ $slug . '_discount_conditions_cart_subtotal_operator' ][ $k ] ?? '';
						$value    = $form_data[ $slug . '_discount_conditions_cart_subtotal_value' ][ $k ] ?? '';

						if ( empty( $operator ) || '' === $value ) {
							break;
						}

						$discount['conditions']['cart-subtotal'] = [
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

						$discount['conditions']['cart-total'] = [
							'operator' => $operator,
							'value'    => $value,
						];

						break;
					}
					case 'user-logged-in':
					{
						$include_exclude                          = $form_data[ $slug . '_discount_conditions_include_exclude' ][ $k ] ?? 'include';
						$discount['conditions']['user-logged-in'] = $include_exclude;

						break;
					}
					case 'cart-quantity':
					{
						$operator = $form_data[ $slug . '_discount_conditions_cart_quantity_operator' ][ $k ] ?? '';
						$value    = $form_data[ $slug . '_discount_conditions_cart_quantity_value' ][ $k ] ?? '';

						if ( empty( $operator ) || '' === $value ) {
							break;
						}

						$discount['conditions']['cart-quantity'] = [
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

						$discount['conditions']['cart-distinct-items'] = [
							'operator' => $operator,
							'value'    => $value,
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

						$discount['conditions']['user-roles'] = [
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

						$discount['conditions']['users'] = [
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

						$discount['conditions']['first-purchase'] = [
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

						if ( empty( $operator ) || '' === $value ) {
							break;
						}

						$discount['conditions']['total-orders-made'] = [
							'operator'      => $operator,
							'value'         => $value,
							'statuses'      => is_array( $statuses ) ? $statuses : explode( ',', (string) $statuses ),
							'user_or_email' => $user_or_email,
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

						$discount['conditions']['total-spent'] = [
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

						$discount['conditions']['purchased-products'] = [
							'products' => $product_ids,
						];

						break;
					}
					case 'shipping-methods':
					{
						$shipping_methods = $form_data[ $slug . '_discount_conditions_shipping_methods' ][ $k ] ?? '';

						if ( empty( $shipping_methods ) ) {
							break;
						}

						$shipping_methods = is_array( $shipping_methods ) ? $shipping_methods : explode( ',', (string) $shipping_methods );
						$shipping_methods = array_filter( array_map( 'sanitize_text_field', $shipping_methods ) );

						if ( empty( $shipping_methods ) ) {
							break;
						}

						$discount['conditions']['shipping-methods'] = [
							'methods'            => array_values( $shipping_methods ),
							'include_or_exclude' => $include_exclude,
						];

						break;
					}
					case 'payment-gateways':
					{
						$gateways = $form_data[ $slug . '_discount_conditions_payment_gateways' ][ $k ] ?? '';

						if ( empty( $gateways ) ) {
							break;
						}

						$gateways = is_array( $gateways ) ? $gateways : explode( ',', (string) $gateways );
						$gateways = array_filter( array_map( 'sanitize_key', $gateways ) );

						if ( empty( $gateways ) ) {
							break;
						}

						$discount['conditions']['payment-gateways'] = [
							'gateways'           => array_values( $gateways ),
							'include_or_exclude' => $include_exclude,
						];

						break;
					}
					case 'coupon-applied':
					case 'coupon-not-applied':
					{
						$coupon_ids = $form_data[ $slug . '_discount_conditions_coupons' ][ $k ] ?? '';

						if ( empty( $coupon_ids ) ) {
							break;
						}

						$coupon_ids = is_array( $coupon_ids ) ? $coupon_ids : explode( ',', (string) $coupon_ids );
						$coupon_ids = array_filter( array_map( 'absint', $coupon_ids ) );

						if ( empty( $coupon_ids ) ) {
							break;
						}

						// Convert IDs to coupon codes.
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

						$discount['conditions'][ $condition_type ] = [
							'codes' => $coupon_codes,
						];

						break;
					}
					case 'product-attribute':
					{
						$taxonomy = $form_data[ $slug . '_discount_conditions_product_attributes' ][ $k ] ?? '';
						$terms    = $form_data[ $slug . '_discount_conditions_product_attribute_values' ][ $k ] ?? '';

						if ( empty( $taxonomy ) || empty( $terms ) ) {
							break;
						}

						// Convert attribute ID to taxonomy name.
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

						$discount['conditions']['product-attribute'] = [
							'taxonomy'           => sanitize_key( $taxonomy_name ),
							'terms'              => array_values( $terms ),
							'include_or_exclude' => $include_exclude,
						];

						break;
					}
				}
			}
		}

		// Repeater actions.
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
								$product_id    = intval( $pid );
								$product       = wc_get_product( $product_id );
								$product_price = $product ? (float) $product->get_price() : 0.0;

								$discount['actions'][ $action_type ][ $product_id ] = [
									'amount'        => (float) $amount,
									'product_price' => $product_price,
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

						// Empty array = apply to all methods (backward-compatible with old stored `true` value).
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
								$product_id    = intval( $pid );
								$product       = wc_get_product( $product_id );
								$product_price = $product ? (float) $product->get_price() : 0.0;

								$discount['actions']['bogo-percentage'][ $product_id ][] = [
									'amount'        => (float) $amount,
									'product_price' => $product_price,
									'bogo_quantity' => max( 1, intval( $bogo_quantity ) ),
								];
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
								$product_id    = intval( $pid );
								$product       = wc_get_product( $product_id );
								$product_price = $product ? (float) $product->get_price() : 0.0;

								$discount['actions']['bogo-free'][ $product_id ][] = [
									'amount'        => 100.0,
									'product_price' => $product_price,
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

						// Parse tier data
						$tier_min_qty = is_array( $tier_min_qty_raw ) ? $tier_min_qty_raw : [];
						$tier_type    = is_array( $tier_type_raw ) ? $tier_type_raw : [];
						$tier_amount  = is_array( $tier_amount_raw ) ? $tier_amount_raw : [];

						// Build tiers array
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

						// Sort tiers by min_qty ascending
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

						// Store as a single entry. Empty shipping_methods = apply to all methods.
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
	 * Returns a human-readable one-line summary of the discount's action for the requested scope.
	 * Used as the value rendered in cart-item / order-item / order-level "Discount:" meta rows.
	 *
	 * @param array  $discount Processed discount array (as returned by process_discount_meta()).
	 * @param string $scope    Either 'product' (product-level actions: percentage, fixed, tiered, BOGO)
	 *                         or 'cart' (cart-level actions: subtotal / total, percentage / fixed).
	 *
	 * @return string Human-readable label — e.g. "10% off", "Buy 2, get 1 free", "10% off subtotal".
	 *                Returns the discount post title as a fallback when no matching action is present.
	 */
	public static function get_discount_action_label( array $discount, string $scope ): string {
		$actions = $discount['actions'] ?? [];
		$label   = '';

		if ( 'product' === $scope ) {
			if ( isset( $actions['product-percentage'] ) ) {
				$entry = reset( $actions['product-percentage'] );
				$pct   = isset( $entry['amount'] ) ? (float) $entry['amount'] : 0.0;

				if ( $pct > 0 ) {
					/* translators: %s: percentage amount. */
					$label = sprintf( __( '%s%% off', 'discount-master-for-woocommerce' ), number_format_i18n( $pct ) );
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
						$label = sprintf( __( 'Tiered: buy %1$d+ for %2$s%% off', 'discount-master-for-woocommerce' ), (int) $tier['min_qty'], number_format_i18n( (float) $tier['amount'] ) );
					} elseif ( 'fixed' === ( $tier['type'] ?? '' ) ) {
						/* translators: 1: minimum quantity, 2: formatted money amount. */
						$label = sprintf( __( 'Tiered: buy %1$d+ for %2$s off', 'discount-master-for-woocommerce' ), (int) $tier['min_qty'], wp_strip_all_tags( wc_price( (float) $tier['amount'] ) ) );
					}
				}
			} elseif ( isset( $actions['bogo-percentage'] ) ) {
				$entry = reset( $actions['bogo-percentage'] );
				$qty   = isset( $entry['bogo_quantity'] ) ? (int) $entry['bogo_quantity'] : 1;
				$pct   = isset( $entry['amount'] ) ? (float) $entry['amount'] : 0.0;

				if ( (int) $pct === 100 ) {
					/* translators: %d: trigger quantity. */
					$label = sprintf( __( 'Buy %d, get 1 free', 'discount-master-for-woocommerce' ), $qty );
				} else {
					/* translators: 1: trigger quantity, 2: percentage amount. */
					$label = sprintf( __( 'Buy %1$d, get 1 at %2$s%% off', 'discount-master-for-woocommerce' ), $qty, number_format_i18n( $pct ) );
				}
			} elseif ( isset( $actions['bogo-free'] ) ) {
				$entry = reset( $actions['bogo-free'] );
				$qty   = isset( $entry['bogo_quantity'] ) ? (int) $entry['bogo_quantity'] : 1;
				/* translators: %d: trigger quantity. */
				$label = sprintf( __( 'Buy %d, get 1 free', 'discount-master-for-woocommerce' ), $qty );
			}
		} elseif ( 'cart' === $scope ) {
			if ( isset( $actions['cart-percentage-subtotal']['amount'] ) ) {
				/* translators: %s: percentage amount. */
				$label = sprintf( __( '%s%% off subtotal', 'discount-master-for-woocommerce' ), number_format_i18n( (float) $actions['cart-percentage-subtotal']['amount'] ) );
			} elseif ( isset( $actions['cart-fixed-subtotal']['amount'] ) ) {
				/* translators: %s: formatted money amount. */
				$label = sprintf( __( '%s off subtotal', 'discount-master-for-woocommerce' ), wp_strip_all_tags( wc_price( (float) $actions['cart-fixed-subtotal']['amount'] ) ) );
			} elseif ( isset( $actions['cart-percentage-total']['amount'] ) ) {
				/* translators: %s: percentage amount. */
				$label = sprintf( __( '%s%% off total', 'discount-master-for-woocommerce' ), number_format_i18n( (float) $actions['cart-percentage-total']['amount'] ) );
			} elseif ( isset( $actions['cart-fixed-total']['amount'] ) ) {
				/* translators: %s: formatted money amount. */
				$label = sprintf( __( '%s off total', 'discount-master-for-woocommerce' ), wp_strip_all_tags( wc_price( (float) $actions['cart-fixed-total']['amount'] ) ) );
			}
		}

		if ( '' === $label && ! empty( $discount['id'] ) ) {
			$label = get_the_title( (int) $discount['id'] );
		}

		return (string) apply_filters( 'dmfwc_discount_action_label', $label, $discount, $scope );
	}
}