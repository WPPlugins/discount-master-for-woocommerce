<?php
/**
 * WP-CLI commands for discount rules.
 *
 * Loaded only when WP-CLI is running. Lets agencies list, enable and disable rules from scripts
 * and staging syncs without opening the admin screen.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manage Discount Master rules.
 */
class DMFWC_CLI {

	/**
	 * Lists discount rules.
	 *
	 * ## OPTIONS
	 *
	 * [--status=<status>]
	 * : Only rules in this state. One of active, scheduled, expired, inactive.
	 *
	 * [--fields=<fields>]
	 * : Comma separated fields to show. Default: id,title,status,start_date,end_date.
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
	 *   - ids
	 *   - count
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp dmfwc rule list --status=active --format=json
	 *
	 * @subcommand list
	 *
	 * @param array $args       Positional arguments (unused).
	 * @param array $assoc_args Named arguments.
	 *
	 * @return void
	 */
	public function list_rules( $args, $assoc_args ): void {
		$status = (string) \WP_CLI\Utils\get_flag_value( $assoc_args, 'status', '' );
		$format = (string) \WP_CLI\Utils\get_flag_value( $assoc_args, 'format', 'table' );
		$fields = (string) \WP_CLI\Utils\get_flag_value( $assoc_args, 'fields', 'id,title,status,start_date,end_date' );

		if ( '' !== $status && ! in_array( $status, DMFWC_Helper::get_discount_statuses(), true ) ) {
			\WP_CLI::error( 'Unknown status. Use one of: ' . implode( ', ', DMFWC_Helper::get_discount_statuses() ) . '.' );
		}

		$prefix = DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_';
		$items  = [];

		foreach ( DMFWC_Helper::get_discounts( [] ) as $rule ) {
			$rule_status = DMFWC_Helper::get_discount_status( (int) $rule->ID );

			if ( '' !== $status && $status !== $rule_status ) {
				continue;
			}

			$items[] = [
				'id'         => (int) $rule->ID,
				'title'      => $rule->post_title,
				'status'     => $rule_status,
				'start_date' => (string) get_post_meta( $rule->ID, $prefix . 'start_date', true ),
				'end_date'   => (string) get_post_meta( $rule->ID, $prefix . 'end_date', true ),
			];
		}

		if ( 'ids' === $format ) {
			if ( ! empty( $items ) ) {
				echo esc_html( implode( ' ', wp_list_pluck( $items, 'id' ) ) ) . "\n";
			}
			return;
		}

		if ( 'count' === $format ) {
			echo (int) count( $items ) . "\n";
			return;
		}

		\WP_CLI\Utils\format_items( $format, $items, $fields );
	}

	/**
	 * Enables one or more discount rules.
	 *
	 * ## OPTIONS
	 *
	 * <id>...
	 * : One or more rule ids.
	 *
	 * ## EXAMPLES
	 *
	 *     wp dmfwc rule enable 12 15
	 *
	 * @param array $args Rule ids.
	 *
	 * @return void
	 */
	public function enable( $args ): void {
		$this->set_activated( $args, true );
	}

	/**
	 * Disables one or more discount rules.
	 *
	 * ## OPTIONS
	 *
	 * <id>...
	 * : One or more rule ids.
	 *
	 * ## EXAMPLES
	 *
	 *     wp dmfwc rule disable 12 15
	 *
	 * @param array $args Rule ids.
	 *
	 * @return void
	 */
	public function disable( $args ): void {
		$this->set_activated( $args, false );
	}

	/**
	 * Prints one rule as JSON, in the shape `create` and `update` accept.
	 *
	 * ## OPTIONS
	 *
	 * <id>
	 * : The rule id.
	 *
	 * [--format=<format>]
	 * : Output format.
	 * ---
	 * default: json
	 * options:
	 *   - json
	 *   - yaml
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp dmfwc rule get 12
	 *
	 * @param array $args       The rule id.
	 * @param array $assoc_args Named arguments.
	 *
	 * @return void
	 */
	public function get( $args, $assoc_args ): void {
		$rule_id = $this->require_rule( $args[0] );

		\WP_CLI::print_value( $this->get_form( $rule_id ), [ 'format' => \WP_CLI\Utils\get_flag_value( $assoc_args, 'format', 'json' ) ] );
	}

	/**
	 * Creates a rule from JSON, the same form the editor saves.
	 *
	 * The rule is checked exactly like a save in the editor and nothing is saved if a check fails.
	 * Use `wp dmfwc rule get <id>` on an existing rule to see the shape. Rows of actions and
	 * conditions start at 1 (index 0 is the editor's empty template row), for example
	 * {"dmfwc_discount_actions":["","product-percentage"]}. A new rule is created disabled and
	 * shown everywhere unless the data says otherwise; set `dmfwc_discount_activated` to "1" to
	 * enable it. Fields it does not know are saved as they are, so check the spelling.
	 *
	 * ## OPTIONS
	 *
	 * [--data=<json>]
	 * : The rule as a JSON object.
	 *
	 * [--file=<path>]
	 * : A file holding the JSON object. Use instead of --data.
	 *
	 * [--porcelain]
	 * : Print only the new rule id.
	 *
	 * ## EXAMPLES
	 *
	 *     wp dmfwc rule create --file=rule.json
	 *
	 * @param array $args       Positional arguments (unused).
	 * @param array $assoc_args Named arguments.
	 *
	 * @return void
	 */
	public function create( $args, $assoc_args ): void {
		$slug   = DMFWC::$DMFWC_PLUGIN_SLUG;
		$form   = $this->read_form( $assoc_args ) + [
			$slug . '_discount_start_date'                      => '',
			$slug . '_discount_end_date'                        => '',
			$slug . '_discount_display_on_single_product_pages' => '1',
			$slug . '_discount_display_on_product_archives'     => '1',
			$slug . '_discount_display_on_cart'                 => '1',
			$slug . '_discount_display_on_checkout'             => '1',
			$slug . '_discount_display_bulk_table'              => '1',
		];
		$result = $this->admin()->save_discount( 0, wp_slash( $form ) );

		$this->fail_on_error( $result );

		if ( ! is_array( $result ) || empty( $result['data']['postId'] ) ) {
			\WP_CLI::error( 'The rule was not saved.' );
		}

		$rule_id = (int) $result['data']['postId'];

		if ( \WP_CLI\Utils\get_flag_value( $assoc_args, 'porcelain', false ) ) {
			\WP_CLI::line( (string) $rule_id );
			return;
		}

		\WP_CLI::success( sprintf( 'Created rule %d.', $rule_id ) );
	}

	/**
	 * Changes a rule. Only the fields in the JSON are replaced, the rest stay as they are.
	 *
	 * A field holding rows (actions, conditions, tiers) is replaced as a whole, so send the
	 * complete field. The rule is checked like a save in the editor and nothing is saved if a
	 * check fails.
	 *
	 * ## OPTIONS
	 *
	 * <id>
	 * : The rule id.
	 *
	 * [--data=<json>]
	 * : The fields to change as a JSON object.
	 *
	 * [--file=<path>]
	 * : A file holding the JSON object. Use instead of --data.
	 *
	 * ## EXAMPLES
	 *
	 *     wp dmfwc rule update 12 --data='{"dmfwc_post_title":"Spring sale"}'
	 *
	 * @param array $args       The rule id.
	 * @param array $assoc_args Named arguments.
	 *
	 * @return void
	 */
	public function update( $args, $assoc_args ): void {
		$rule_id = $this->require_rule( $args[0] );
		$form    = array_replace( $this->get_form( $rule_id ), $this->read_form( $assoc_args ) );

		$this->fail_on_error( $this->admin()->save_discount( $rule_id, wp_slash( $form ) ) );

		\WP_CLI::success( sprintf( 'Updated rule %d.', $rule_id ) );
	}

	/**
	 * Deletes rules permanently. The Discounts list moves them to the Trash instead.
	 *
	 * ## OPTIONS
	 *
	 * <id>...
	 * : One or more rule ids.
	 *
	 * [--yes]
	 * : Do not ask for confirmation.
	 *
	 * ## EXAMPLES
	 *
	 *     wp dmfwc rule delete 12 15 --yes
	 *
	 * @param array $args       Rule ids.
	 * @param array $assoc_args Named arguments.
	 *
	 * @return void
	 */
	public function delete( $args, $assoc_args ): void {
		$ids = array_map( [ $this, 'require_rule' ], $args );

		\WP_CLI::confirm( sprintf( 'Delete %d rule(s)?', count( $ids ) ), $assoc_args );

		$this->fail_on_error( $this->admin()->delete_discounts( $ids, true ) );

		\WP_CLI::success( 'Rules deleted.' );
	}

	/**
	 * Duplicates a rule. The copy is created disabled.
	 *
	 * ## OPTIONS
	 *
	 * <id>
	 * : The rule id.
	 *
	 * [--porcelain]
	 * : Print only the new rule id.
	 *
	 * @param array $args       The rule id.
	 * @param array $assoc_args Named arguments.
	 *
	 * @return void
	 */
	public function duplicate( $args, $assoc_args ): void {
		$result = $this->admin()->duplicate_discount( $this->require_rule( $args[0] ) );

		$this->fail_on_error( $result );

		$new_id = (int) $result['data']['newPostId'];

		if ( \WP_CLI\Utils\get_flag_value( $assoc_args, 'porcelain', false ) ) {
			\WP_CLI::line( (string) $new_id );
			return;
		}

		\WP_CLI::success( sprintf( 'Created rule %d.', $new_id ) );
	}

	/**
	 * Sets the order rules are applied in, first id first.
	 *
	 * ## OPTIONS
	 *
	 * <id>...
	 * : Rule ids in the order wanted.
	 *
	 * ## EXAMPLES
	 *
	 *     wp dmfwc rule reorder 15 12 9
	 *
	 * @param array $args Rule ids.
	 *
	 * @return void
	 */
	public function reorder( $args ): void {
		$this->fail_on_error( $this->admin()->update_discounts_menu_order( array_map( [ $this, 'require_rule' ], $args ) ) );

		delete_transient( DMFWC::$DMFWC_PLUGIN_SLUG . '_active_discounts' );
		DMFWC_Helper::clear_shipping_rates_cache();

		\WP_CLI::success( 'Rules reordered.' );
	}

	/**
	 * Switches the activation toggle of each rule, the same meta the admin screen writes.
	 *
	 * @param array $ids     Rule ids from the command line.
	 * @param bool  $enabled True to enable, false to disable.
	 *
	 * @return void
	 */
	private function set_activated( array $ids, bool $enabled ): void {
		$failed = 0;

		foreach ( $ids as $id ) {
			$rule_id = ctype_digit( (string) $id ) ? (int) $id : 0;

			if ( 0 === $rule_id || DMFWC::$DMFWC_PLUGIN_SLUG . '_discounts' !== get_post_type( $rule_id ) || 'publish' !== get_post_status( $rule_id ) ) {
				\WP_CLI::warning( sprintf( '%s is not a published discount rule.', $id ) );
				++$failed;
				continue;
			}

			update_post_meta( $rule_id, DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_activated', $enabled );

			\WP_CLI::log( sprintf( '%s rule %d.', $enabled ? 'Enabled' : 'Disabled', $rule_id ) );
		}

		delete_transient( DMFWC::$DMFWC_PLUGIN_SLUG . '_active_discounts' );
		DMFWC_Helper::clear_shipping_rates_cache();

		if ( 0 < $failed ) {
			\WP_CLI::error( sprintf( '%d id(s) were not published discount rules. Valid ids were still changed.', $failed ) );
		}

		\WP_CLI::success( $enabled ? 'Rules enabled.' : 'Rules disabled.' );
	}

	/**
	 * Shows which rules pick up a product and why, like the rule checker in the admin.
	 *
	 * ## OPTIONS
	 *
	 * <product_id>
	 * : A product or variation id.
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
	 * ## EXAMPLES
	 *
	 *     wp dmfwc rule test 34
	 *
	 * @param array $args       The product id.
	 * @param array $assoc_args Named arguments.
	 *
	 * @return void
	 */
	public function test( $args, $assoc_args ): void {
		$product_id = ctype_digit( (string) ( $args[0] ?? '' ) ) ? (int) $args[0] : 0;
		$result     = $this->admin()->check_product_rules( $product_id );

		$this->fail_on_error( $result );

		$data   = $result['data'];
		$format = (string) \WP_CLI\Utils\get_flag_value( $assoc_args, 'format', 'table' );
		$items  = [];

		foreach ( (array) ( $data['rules'] ?? [] ) as $rule ) {
			$items[] = [
				'id'      => $rule['id'],
				'title'   => $rule['title'],
				'status'  => $rule['status'],
				'applies' => ! empty( $rule['applies'] ) ? 'yes' : 'no',
				'note'    => $rule['note'],
				'checks'  => implode( '; ', array_map( static function ( $row ) {
					return trim( ( $row['label'] ?? '' ) . ' ' . ( $row['value'] ?? '' ) . ' ' . ( $row['status'] ?? '' ) );
				}, (array) ( $rule['rows'] ?? [] ) ) ),
			];
		}

		if ( 'table' === $format ) {
			\WP_CLI::log( (string) ( $data['summary'] ?? '' ) );
		}

		\WP_CLI\Utils\format_items( $format, $items, 'id,title,status,applies,note,checks' );
	}

	/**
	 * Writes every rule as a JSON list, each in the shape `rule get` prints.
	 *
	 * ## OPTIONS
	 *
	 * [--file=<path>]
	 * : Write to this file instead of printing.
	 *
	 * ## EXAMPLES
	 *
	 *     wp dmfwc rule export --file=rules.json
	 *
	 * @param array $args       Unused.
	 * @param array $assoc_args Named arguments.
	 *
	 * @return void
	 */
	public function export( $args, $assoc_args ): void {
		$rules = [];

		foreach ( DMFWC_Helper::get_discounts( [] ) as $rule ) {
			$rules[] = $this->get_form( (int) $rule->ID );
		}

		$json = (string) wp_json_encode( $rules, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );

		if ( isset( $assoc_args['file'] ) ) {
			if ( false === file_put_contents( (string) $assoc_args['file'], $json . "\n" ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- A local file named on the command line.
				\WP_CLI::error( 'Cannot write the file.' );
			}

			\WP_CLI::success( sprintf( 'Exported %d rule(s).', count( $rules ) ) );
			return;
		}

		\WP_CLI::line( $json );
	}

	/**
	 * Creates a rule for every entry of a file written by `rule export`. Existing rules are not touched.
	 *
	 * ## OPTIONS
	 *
	 * <file>
	 * : The JSON file.
	 *
	 * ## EXAMPLES
	 *
	 *     wp dmfwc rule import rules.json
	 *
	 * @param array $args The file path.
	 *
	 * @return void
	 */
	public function import( $args ): void {
		$path = (string) ( $args[0] ?? '' );

		if ( '' === $path || ! is_file( $path ) || ! is_readable( $path ) ) {
			\WP_CLI::error( 'Cannot read the file.' );
		}

		$list = json_decode( (string) file_get_contents( $path ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local file named on the command line.

		if ( ! is_array( $list ) || empty( $list ) || ! isset( $list[0] ) || ! is_array( $list[0] ) ) {
			\WP_CLI::error( 'The file is not a list of rules written by `rule export`.' );
		}

		$slug = DMFWC::$DMFWC_PLUGIN_SLUG;
		$made = 0;

		foreach ( $list as $form ) {
			if ( ! is_array( $form ) ) {
				\WP_CLI::error( 'The file is not a list of rules written by `rule export`.' );
			}

			$form = map_deep( $form, 'sanitize_text_field' ) + [
				$slug . '_discount_start_date' => '',
				$slug . '_discount_end_date'   => '',
				$slug . '_post_content'        => '',
			];
			$result = $this->admin()->save_discount( 0, wp_slash( $form ) );

			$this->fail_on_error( $result );

			\WP_CLI::log( sprintf( 'Created rule %d.', (int) $result['data']['postId'] ) );
			++$made;
		}

		\WP_CLI::success( sprintf( 'Imported %d rule(s).', $made ) );
	}

	/**
	 * The admin class that owns the save, delete and duplicate logic the editor uses.
	 *
	 * @return DMFWC_Admin
	 */
	private function admin(): DMFWC_Admin {
		return new DMFWC_Admin();
	}

	/**
	 * Returns the id of a rule of any status but trash, or stops with an error.
	 *
	 * @param string|int $id The id from the command line.
	 *
	 * @return int
	 */
	private function require_rule( $id ): int {
		$rule_id = ctype_digit( (string) $id ) ? (int) $id : 0;

		if ( 0 === $rule_id || DMFWC::$DMFWC_PLUGIN_SLUG . '_discounts' !== get_post_type( $rule_id ) || 'trash' === get_post_status( $rule_id ) ) {
			\WP_CLI::error( sprintf( '%s is not a discount rule.', $id ) );
		}

		return $rule_id;
	}

	/**
	 * A rule as the editor form: the title, the description and the saved fields, named the way
	 * `save_discount()` expects.
	 *
	 * @param int $rule_id The rule id.
	 *
	 * @return array
	 */
	private function get_form( int $rule_id ): array {
		$slug = DMFWC::$DMFWC_PLUGIN_SLUG;
		$rule = get_post( $rule_id );
		$form = [];

		foreach ( array_keys( DMFWC_Helper::get_discount_post_meta( $rule ) ) as $meta_key ) {
			$form[ $meta_key ] = get_post_meta( $rule_id, $meta_key, true );
		}

		$form[ $slug . '_post_title' ]   = $rule->post_title;
		$form[ $slug . '_post_content' ] = $rule->post_content;

		return $form;
	}

	/**
	 * Reads the JSON from --data or --file and sanitises it the way the editor's form is.
	 *
	 * @param array $assoc_args Named arguments.
	 *
	 * @return array
	 */
	private function read_form( array $assoc_args ): array {
		$json = (string) \WP_CLI\Utils\get_flag_value( $assoc_args, 'data', '' );
		$file = (string) \WP_CLI\Utils\get_flag_value( $assoc_args, 'file', '' );

		if ( '' !== $file ) {
			if ( ! is_readable( $file ) ) {
				\WP_CLI::error( 'Cannot read the file.' );
			}

			$json = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local file named on the command line.
		}

		$form = json_decode( $json, true );

		if ( ! is_array( $form ) || empty( $form ) ) {
			\WP_CLI::error( 'Pass the rule as a JSON object with --data or --file.' );
		}

		return map_deep( $form, 'sanitize_text_field' );
	}

	/**
	 * Stops with every message of a refused save, or does nothing when the result is fine.
	 *
	 * @param mixed $result What the admin method returned.
	 *
	 * @return void
	 */
	private function fail_on_error( $result ): void {
		if ( ! is_wp_error( $result ) ) {
			return;
		}

		$data     = $result->get_error_data();
		$messages = isset( $data['errors'] ) ? wp_list_pluck( $data['errors'], 'message' ) : [ $result->get_error_message() ];

		\WP_CLI::error( implode( ' ', $messages ) );
	}
}
