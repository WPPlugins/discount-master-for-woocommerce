<?php
/**
 * WP-CLI help commands that describe what a rule can contain.
 *
 * Loaded only when WP-CLI is running. They read the live registries, so add-ons that register their
 * own action and condition types show up too.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Describe the building blocks of a discount rule.
 */
class DMFWC_CLI_Schema {

	/**
	 * Lists the action types a rule can use (the dmfwc_discount_actions values).
	 *
	 * ## OPTIONS
	 *
	 * [--format=<format>]
	 * : Output format.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - json
	 *   - csv
	 *   - yaml
	 * ---
	 *
	 * @param array $args       Unused.
	 * @param array $assoc_args Named arguments.
	 *
	 * @return void
	 */
	public function actions( $args, $assoc_args ): void {
		$labels = DMFWC_Admin::get_action_type_labels();
		$items  = [];

		foreach ( DMFWC_Engine_Bootstrap::actions()->all() as $slug => $handler ) {
			$items[] = [
				'type'            => $slug,
				'label'           => $labels[ $slug ] ?? '',
				'group'           => $handler->group(),
				'needs_an_amount' => $handler->requires_amount() ? 'yes' : 'no',
			];
		}

		\WP_CLI\Utils\format_items( (string) \WP_CLI\Utils\get_flag_value( $assoc_args, 'format', 'table' ), $items, 'type,label,group,needs_an_amount' );
	}

	/**
	 * Lists the condition types a rule can use (the dmfwc_discount_conditions values).
	 *
	 * ## OPTIONS
	 *
	 * [--format=<format>]
	 * : Output format.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - json
	 *   - csv
	 *   - yaml
	 * ---
	 *
	 * @param array $args       Unused.
	 * @param array $assoc_args Named arguments.
	 *
	 * @return void
	 */
	public function conditions( $args, $assoc_args ): void {
		$labels = DMFWC_Admin::get_condition_type_labels();
		$items  = [];

		foreach ( DMFWC_Engine_Bootstrap::conditions()->all() as $slug => $handler ) {
			$items[] = [
				'type'  => $slug,
				'label' => $labels[ $slug ] ?? '',
			];
		}

		\WP_CLI\Utils\format_items( (string) \WP_CLI\Utils\get_flag_value( $assoc_args, 'format', 'table' ), $items, 'type,label' );
	}

	/**
	 * Lists the fields a rule is made of, with what each one holds.
	 *
	 * Fields marked "per row" hold one entry per action or condition row, in row order. For the
	 * exact shape of a type you have not used before, build one rule of that kind in the admin and
	 * run `wp dmfwc rule get <id>`.
	 *
	 * ## OPTIONS
	 *
	 * [--format=<format>]
	 * : Output format.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - json
	 *   - csv
	 *   - yaml
	 * ---
	 *
	 * @param array $args       Unused.
	 * @param array $assoc_args Named arguments.
	 *
	 * @return void
	 */
	public function fields( $args, $assoc_args ): void {
		$p     = DMFWC::$DMFWC_PLUGIN_SLUG . '_';
		$items = [];

		$rows = [
			[ 'post_title', 'rule', 'The rule title (required).' ],
			[ 'post_content', 'rule', 'The description shown to the shop owner. A few HTML tags are kept.' ],
			[ 'discount_activated', 'rule', '1 on, 0 off. `rule create` saves 0 unless you pass --enable.' ],
			[ 'discount_start_date', 'schedule', 'Start date and time, or empty. Same format as the editor, YYYY-MM-DD HH:MM.' ],
			[ 'discount_end_date', 'schedule', 'End date and time, or empty.' ],
			[ 'discount_usage_limit', 'general', 'Whole number of orders the rule may be used on, or empty for no limit.' ],
			[ 'discount_on_sale_products', 'general', 'How products already on sale are treated. Same choices as the editor.' ],
			[ 'discount_notes', 'general', 'Private notes.' ],
			[ 'discount_actions', 'per row', 'The action type of each row. See `schema actions`. At least one row is required.' ],
			[ 'discount_actions_amount', 'per row', 'The amount of each row: a percentage or a money amount, depending on the type.' ],
			[ 'discount_actions_target_type', 'per row', 'What a product action applies to: all, products, categories or tags.' ],
			[ 'discount_actions_products', 'per row', 'Product ids of each row, comma separated, when the target is products.' ],
			[ 'discount_actions_product_categories', 'per row', 'Category ids of each row, comma separated.' ],
			[ 'discount_actions_product_tags', 'per row', 'Tag ids of each row, comma separated.' ],
			[ 'discount_actions_bogo_quantity', 'per row', 'The "buy" quantity of a BOGO row, or the number of items in one bundle of a bundle-price row.' ],
			[ 'discount_actions_bundle_units', 'per row', 'Which units fill a bundle-price bundle: cheapest (default) or expensive.' ],
			[ 'discount_actions_tier_min_qty / tier_type / tier_amount / tier_count', 'per row', 'Tiers of a tiered product action. Copy the shape from `rule get`.' ],
			[ 'discount_actions_bogo_tier_qty / bogo_tier_type / bogo_tier_amount', 'per row', 'Tiers of a tiered BOGO row. Copy the shape from `rule get`.' ],
			[ 'discount_actions_shipping_methods', 'per row', 'Shipping method ids, for the shipping actions.' ],
			[ 'discount_max_discount', 'actions', 'The most the rule may take off, or empty.' ],
			[ 'discount_min_price', 'actions', 'The lowest price the rule may leave an item at, or empty.' ],
			[ 'discount_max_units', 'actions', 'Whole number of units per cart line that get a product discount, or empty for no limit.' ],
			[ 'discount_actions_exclude_products', 'actions', 'Product ids the rule leaves at full price, comma separated, or empty. A parent id leaves out all its variations. Not per row.' ],
			[ 'discount_conditions', 'per row', 'The condition type of each row. See `schema conditions`. May be empty.' ],
			[ 'discount_conditions_logic', 'conditions', 'and or or: whether all the condition rows must pass or any one.' ],
			[ 'discount_conditions_products / product_categories / product_tags', 'per row', 'Ids of each row, comma separated.' ],
			[ 'discount_conditions_include_exclude / match_mode', 'per row', 'Whether the row includes or excludes, and how several items combine.' ],
			[ 'discount_conditions_cart_subtotal_operator / _value (also cart_total, cart_quantity, cart_distinct_items)', 'per row', 'An operator key (greater_than, greater_than_or_equal_to, less_than, less_than_or_equal_to, equals, not_equals; a symbol such as >= is not accepted) and the number it compares with.' ],
			[ 'discount_conditions_user_login_status', 'per row', 'Logged in or logged out.' ],
			[ 'discount_conditions_url_value / url_param / url_operator', 'per row', 'The values of the URL and campaign conditions.' ],
			[ 'discount_stop_processing', 'general', '1 to stop later rules from applying after this one.' ],
			[ 'discount_include_subcategories', 'general', '1 to let a picked category also cover its subcategories (off by default).' ],
			[ 'discount_bogo_repeat', 'general', '1 to repeat a BOGO offer for every full set in the cart.' ],
			[ 'discount_block_coupons', 'general', '1 to block coupons while this rule applies.' ],
			[ 'discount_display_*', 'display', 'The display switches and texts of the Display step (cart, checkout, product page, archives, bulk table, labels).' ],
		];

		foreach ( $rows as $row ) {
			$items[] = [
				'field' => $p . $row[0],
				'where' => $row[1],
				'holds' => $row[2],
			];
		}

		\WP_CLI\Utils\format_items( (string) \WP_CLI\Utils\get_flag_value( $assoc_args, 'format', 'table' ), $items, 'field,where,holds' );
	}
}
