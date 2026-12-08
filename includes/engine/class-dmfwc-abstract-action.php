<?php
/**
 * Base class for action handlers.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Abstract action handler with requires_amount() and label() defaults.
 */
abstract class DMFWC_Abstract_Action implements DMFWC_Action_Type {

	/**
	 * Target choice: every product in the cart.
	 */
	const TARGET_ALL = 'all';

	/**
	 * Target choice: the products named on the row. The default, and what every row saved
	 * before the target field existed means.
	 */
	const TARGET_PRODUCTS = 'products';

	/**
	 * Target choice: any product in the categories named on the row.
	 */
	const TARGET_CATEGORIES = 'categories';

	/**
	 * Target choice: any product carrying the tags named on the row.
	 */
	const TARGET_TAGS = 'tags';

	/**
	 * Prefix of a stored entry key that holds a product category term ID.
	 *
	 * Stored actions are keyed by product ID, so a term ID cannot simply be another number:
	 * category 12 and product 12 would be the same bucket. The prefix keeps them apart and
	 * makes the key a string, which a numeric ID lookup can never collide with.
	 */
	const KEY_CATEGORY = 'cat:';

	/**
	 * Entry key prefix for a category that also covers its subcategories (the rule's opt-in).
	 *
	 * @var string
	 */
	const KEY_CATEGORY_TREE = 'catsub:';

	/**
	 * Prefix of a stored entry key that holds a product tag term ID.
	 */
	const KEY_TAG = 'tag:';

	/**
	 * Most actions require an amount; amount-less actions (free shipping, BOGO free)
	 * override this to return false.
	 *
	 * @return bool
	 */
	public function requires_amount(): bool {
		return true;
	}

	/**
	 * Default: no label. Actions that surface to the customer override this.
	 *
	 * @param array  $discount Unused in the default handler.
	 * @param string $scope    Unused in the default handler.
	 *
	 * @return string
	 */
	public function label( array $discount, string $scope ): string {
		return '';
	}

	/**
	 * Default no-op parser, for an action whose row carries nothing to store.
	 *
	 * @param int|string $key       Unused in the default handler.
	 * @param array      $form_data Unused in the default handler.
	 * @param string     $slug      Unused in the default handler.
	 * @param array      $actions   Unused in the default handler.
	 *
	 * @return void
	 */
	public function parse( $key, array $form_data, string $slug, array &$actions ): void {
	}

	/**
	 * Reads the products field of an action row into a list of tokens.
	 *
	 * A token is either a product ID or the literal 'all', which the apply side treats as a
	 * wildcard covering every product in the cart.
	 *
	 * @param int|string $key       Index of the action row being processed.
	 * @param array      $form_data The full sanitized submitted form data.
	 * @param string     $slug      The plugin's form field prefix.
	 *
	 * @return array The tokens, trimmed, or an empty array when the row names no products.
	 */
	protected function read_product_ids( $key, array $form_data, string $slug ): array {
		return $this->read_list_field( '_discount_actions_products', $key, $form_data, $slug );
	}

	/**
	 * Reads one comma separated repeater field into a list of trimmed tokens.
	 *
	 * @param string     $field     Field name without the plugin prefix.
	 * @param int|string $key       Index of the action row being processed.
	 * @param array      $form_data The full sanitized submitted form data.
	 * @param string     $slug      The plugin's form field prefix.
	 *
	 * @return array The tokens, trimmed, or an empty array when the field is empty.
	 */
	private function read_list_field( string $field, $key, array $form_data, string $slug ): array {
		$raw = (string) ( $form_data[ $slug . $field ][ $key ] ?? '' );

		if ( empty( $raw ) ) {
			return [];
		}

		$tokens = false !== strpos( $raw, ',' ) ? explode( ',', $raw ) : [ $raw ];

		return array_map( 'trim', $tokens );
	}

	/**
	 * Reads an action row's targeting into the keys its entries are stored under.
	 *
	 * The row's Target choice decides which field is read: the whole shop, the products named,
	 * the categories named or the tags named. A row saved before the target field existed has
	 * no choice stored, and falls to the products field, which is what it has always meant.
	 *
	 * @param int|string $key       Index of the action row being processed.
	 * @param array      $form_data The full sanitized submitted form data.
	 * @param string     $slug      The plugin's form field prefix.
	 *
	 * @return array Entry keys: 'all', product IDs, or prefixed term keys. Empty when the row
	 *               targets nothing, which stops the action being stored at all.
	 */
	protected function read_target_keys( $key, array $form_data, string $slug ): array {
		$target_type = sanitize_key( (string) ( $form_data[ $slug . '_discount_actions_target_type' ][ $key ] ?? '' ) );

		if ( self::TARGET_ALL === $target_type ) {
			return [ 'all' ];
		}

		if ( self::TARGET_CATEGORIES === $target_type ) {
			$prefix = empty( $form_data[ $slug . '_discount_include_subcategories' ] ) ? self::KEY_CATEGORY : self::KEY_CATEGORY_TREE;

			return $this->read_term_keys( '_discount_actions_product_categories', $prefix, $key, $form_data, $slug );
		}

		if ( self::TARGET_TAGS === $target_type ) {
			return $this->read_term_keys( '_discount_actions_product_tags', self::KEY_TAG, $key, $form_data, $slug );
		}

		$entry_keys = [];

		foreach ( $this->read_product_ids( $key, $form_data, $slug ) as $product_id ) {
			$entry_keys[] = ( 'all' === $product_id ) ? 'all' : intval( $product_id );
		}

		return array_values( array_unique( $entry_keys, SORT_STRING ) );
	}

	/**
	 * Reads a term field into prefixed entry keys.
	 *
	 * @param string     $field     Field name without the plugin prefix.
	 * @param string     $prefix    Key prefix for the taxonomy the field holds.
	 * @param int|string $key       Index of the action row being processed.
	 * @param array      $form_data The full sanitized submitted form data.
	 * @param string     $slug      The plugin's form field prefix.
	 *
	 * @return array
	 */
	private function read_term_keys( string $field, string $prefix, $key, array $form_data, string $slug ): array {
		$entry_keys = [];

		foreach ( $this->read_list_field( $field, $key, $form_data, $slug ) as $term_id ) {
			$term_id = absint( $term_id );

			if ( 0 === $term_id ) {
				continue;
			}

			$entry_keys[] = $prefix . $term_id;
		}

		return array_values( array_unique( $entry_keys ) );
	}

	/**
	 * Names the targeting field a product-scope action row leaves empty.
	 *
	 * Which field has to be filled follows the row's Target choice, and a row targeting the whole
	 * shop has to fill none. Shared with PRO, which validates the action rows it unlocks.
	 *
	 * @param int|string $key       Index of the action row.
	 * @param array      $form_data The submitted form data.
	 * @param string     $slug      The plugin's form field prefix.
	 *
	 * @return string The field name without the plugin prefix, or an empty string when the row
	 *                names something to discount.
	 */
	public static function empty_target_field( $key, array $form_data, string $slug ): string {
		$target_type = sanitize_key( (string) ( $form_data[ $slug . '_discount_actions_target_type' ][ $key ] ?? '' ) );

		if ( self::TARGET_ALL === $target_type ) {
			return '';
		}

		$field = '_discount_actions_products';

		if ( self::TARGET_CATEGORIES === $target_type ) {
			$field = '_discount_actions_product_categories';
		} elseif ( self::TARGET_TAGS === $target_type ) {
			$field = '_discount_actions_product_tags';
		}

		return empty( $form_data[ $slug . $field ][ $key ] ) ? $field : '';
	}

	/**
	 * Finds the stored entry that covers the item being priced, or null when none does.
	 *
	 * Order of precedence, first match wins: the whole shop, then the line's own product,
	 * then its parent product, then any category or tag the row names. Every product action
	 * resolves its targeting through here, so "which products does this row cover" has one
	 * answer rather than one per action.
	 *
	 * @param array              $action_data The stored entries for one action slug.
	 * @param DMFWC_Item_Context $context     The item being priced.
	 *
	 * @return mixed The matching entry, or null.
	 */
	protected function scope_for_item( array $action_data, DMFWC_Item_Context $context ) {
		if ( isset( $action_data['all'] ) ) {
			return $action_data['all'];
		}

		foreach ( $context->target_ids() as $target_id ) {
			if ( isset( $action_data[ $target_id ] ) ) {
				return $action_data[ $target_id ];
			}
		}

		return self::term_entry( $action_data, $context->term_owner_id() );
	}

	/**
	 * Finds the stored entry whose category or tag the given product carries.
	 *
	 * Rows targeting a term are the only ones that cost a term lookup: a set of entries keyed
	 * purely by product ID never reaches has_term() at all. Shared with the bulk table, which
	 * resolves the same targeting for a product that is not in a cart.
	 *
	 * @param array $action_data The stored entries for one action slug.
	 * @param int   $product_id  The product whose terms are checked. Never a variation - terms
	 *                           live on the parent.
	 *
	 * @return mixed The matching entry, or null.
	 */
	public static function term_entry( array $action_data, int $product_id ) {
		if ( $product_id <= 0 ) {
			return null;
		}

		foreach ( [ false, true ] as $with_parents ) {
			foreach ( $action_data as $entry_key => $entry ) {
				$taxonomy = self::key_taxonomy( $entry_key );

				if ( '' === $taxonomy ) {
					continue;
				}

				$parts   = explode( ':', (string) $entry_key, 2 );
				$term_id = absint( $parts[1] ?? 0 );

				if ( 0 === $term_id ) {
					continue;
				}

				if ( ! $with_parents && has_term( $term_id, $taxonomy, $product_id ) ) {
					return $entry;
				}

				if ( $with_parents && 0 === strpos( (string) $entry_key, self::KEY_CATEGORY_TREE ) && DMFWC_Helper::product_has_term( $term_id, $taxonomy, $product_id ) ) {
					return $entry;
				}
			}
		}

		return null;
	}

	/**
	 * The taxonomy a stored entry key belongs to, or an empty string for a product ID key.
	 *
	 * @param int|string $entry_key The key an entry is stored under.
	 *
	 * @return string
	 */
	public static function key_taxonomy( $entry_key ): string {
		if ( ! is_string( $entry_key ) ) {
			return '';
		}

		if ( 0 === strpos( $entry_key, self::KEY_CATEGORY ) || 0 === strpos( $entry_key, self::KEY_CATEGORY_TREE ) ) {
			return 'product_cat';
		}

		if ( 0 === strpos( $entry_key, self::KEY_TAG ) ) {
			return 'product_tag';
		}

		return '';
	}

	/**
	 * Reads the shipping methods field of an action row into a list of method IDs.
	 *
	 * @param int|string $key       Index of the action row being processed.
	 * @param array      $form_data The full sanitized submitted form data.
	 * @param string     $slug      The plugin's form field prefix.
	 *
	 * @return array The method IDs, or an empty array meaning every method.
	 */
	protected function read_shipping_methods( $key, array $form_data, string $slug ): array {
		$shipping_methods_raw = (string) ( $form_data[ $slug . '_discount_actions_shipping_methods' ][ $key ] ?? '' );

		if ( empty( $shipping_methods_raw ) ) {
			return [];
		}

		$raw = false !== strpos( $shipping_methods_raw, ',' )
			? explode( ',', $shipping_methods_raw )
			: [ $shipping_methods_raw ];

		return array_values( array_filter( array_map( 'sanitize_text_field', $raw ) ) );
	}
}
