<?php
// Exit if accessed directly
if( !defined( 'ABSPATH' ) ) {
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
		$transient = get_transient( DMFWC::$DMFWC_PLUGIN_SLUG . '_active_discounts' );
		
		if( !empty( $transient ) && $check_transient ) {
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
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
			'fields'                 => 'ids',
		];
		
		$posts = self::get_discounts( $args );
	
		$discounts = [];
		
		if( !empty( $posts ) ) {
			foreach( $posts as $post_id ) {
				$discounts[ $post_id ] = DMFWC_Helper::get_discount_post_meta( get_post( $post_id ) );
			}
		}
		
		set_transient( DMFWC::$DMFWC_PLUGIN_SLUG . '_active_discounts', $discounts, DAY_IN_SECONDS );
		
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
		
		if( !is_a( $post, 'WP_Post' ) ) {
			return $post_meta;
		}
		
		$post_meta = get_post_meta( $post->ID );
		
		if( empty( $post_meta ) ) {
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
		if( !empty( $meta_value[0] ) ) {
			$meta_value = maybe_unserialize( $meta_value[0] );
		}
		
		if( empty( $meta_value ) ) {
			return $meta_value;
		}
		
		switch( $meta_key ) {
			case 'dmfwc_discount_actions_products':
			case 'dmfwc_discount_conditions_products':
			{
				$new_returned_value = [];
				
				foreach( $meta_value as $value ) {
					if( empty( $value ) ) {
						$new_returned_value[] = [ $value => '' ];
						
						continue;
					}
					
					if( false !== strpos( $value, ',' ) ) {
						$value = explode( ',', $value );
					}
					
					if( !is_array( $value ) ) {
						$value = [ $value ];
					}
					
					$push = [];
					
					foreach( $value as $_value ) {
						if( 'all' === $_value ) {
							$push[] = [ 'all' => 'all' ];
						} else {
							$id      = intval( $_value );
							$product = wc_get_product( $id );
							
							if( !$product ) {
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
				
				foreach( $meta_value as $value ) {
					if( empty( $value ) ) {
						$new_returned_value[] = [ $value => '' ];
						
						continue;
					}
					
					if( false !== strpos( $value, ',' ) ) {
						$value = explode( ',', $value );
					}
					
					if( !is_array( $value ) ) {
						$value = [ $value ];
					}
					
					$push = [];
					
					foreach( $value as $_value ) {
						$id   = intval( $_value );
						$term = get_term_by( 'id', $id, 'product_cat' );
						
						if( $term ) {
							$push[] = [ $id => $term->name ];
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
				
				foreach( $meta_value as $value ) {
					if( empty( $value ) ) {
						$new_returned_value[] = [ $value => '' ];
						
						continue;
					}
					
					if( false !== strpos( $value, ',' ) ) {
						$value = explode( ',', $value );
					}
					
					if( !is_array( $value ) ) {
						$value = [ $value ];
					}
					
					$push = [];
					
					foreach( $value as $_value ) {
						$id   = intval( $_value );
						$term = get_term_by( 'id', $id, 'product_tag' );
						
						if( $term ) {
							$push[] = [ $id => $term->name ];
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
		
		if( is_serialized( $meta ) ) {
			$meta = unserialize( $meta );
		}
		
		$meta = $meta[ $index ] ?? '';
		
		if( false !== strpos( $meta, ',' ) ) {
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
		if( empty( $attributes ) || !is_array( $attributes ) ) {
			return '';
		}
		
		$output = [];
		
		foreach( $attributes as $attr => $value ) {
			if( is_string( $attr ) && is_scalar( $value ) ) {
				$output[] = $attr . '="' . $value . '"';
			}
		}
		
		return implode( ' ', $output );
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
}