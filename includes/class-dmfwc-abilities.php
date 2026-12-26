<?php
/**
 * WordPress abilities for discount rules, settings and import/export.
 *
 * Registers the abilities with the WordPress Abilities API (WordPress 6.9 and later) so an AI
 * agent or the MCP adapter can manage Discount Master without a terminal. Each ability calls the
 * same DMFWC_Admin methods the editor's AJAX handlers and the WP-CLI commands call.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and runs the Discount Master abilities.
 */
class DMFWC_Abilities {

	/**
	 * The ability category slug.
	 *
	 * @var string
	 */
	const CATEGORY = 'dmfwc-discounts';

	/**
	 * The most CSV text an import ability accepts, in bytes.
	 *
	 * @var int
	 */
	const MAX_IMPORT_BYTES = 2097152;

	/**
	 * The most rules one import ability call creates.
	 *
	 * @var int
	 */
	const MAX_IMPORT_RECORDS = 500;

	/**
	 * Hooks the registration. Does nothing on a WordPress without the Abilities API.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'wp_abilities_api_categories_init', [ __CLASS__, 'register_category' ] );
		add_action( 'wp_abilities_api_init', [ __CLASS__, 'register_abilities' ] );
	}

	/**
	 * Registers the category the abilities sit in.
	 *
	 * @return void
	 */
	public static function register_category(): void {
		if ( ! function_exists( 'wp_register_ability_category' ) ) {
			return;
		}

		wp_register_ability_category(
			self::CATEGORY,
			[
				'label'       => __( 'Discount Master', 'discount-master-for-woocommerce' ),
				'description' => __( 'Manage Discount Master discount rules and settings.', 'discount-master-for-woocommerce' ),
			]
		);
	}

	/**
	 * Registers every ability.
	 *
	 * @return void
	 */
	public static function register_abilities(): void {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}

		$id_schema  = [
			'type'       => 'object',
			'properties' => [
				'id' => [
					'type'        => 'integer',
					'description' => __( 'The rule id.', 'discount-master-for-woocommerce' ),
				],
			],
			'required'   => [ 'id' ],
		];
		$ids_schema = [
			'type'       => 'object',
			'properties' => [
				'ids' => [
					'type'        => 'array',
					'items'       => [ 'type' => 'integer' ],
					'minItems'    => 1,
					'description' => __( 'The rule ids.', 'discount-master-for-woocommerce' ),
				],
			],
			'required'   => [ 'ids' ],
		];
		$data_desc  = __( 'The rule fields, named as the editor form names them. Run get-rule on an existing rule to see the shape. The actions and conditions fields are objects keyed by row number: row 0 is the editor\'s blank template, so real rows start at key 1.', 'discount-master-for-woocommerce' );

		$abilities = [
			'list-rules'       => [
				__( 'List discount rules', 'discount-master-for-woocommerce' ),
				__( 'Lists the discount rules with their status and dates, optionally only one status.', 'discount-master-for-woocommerce' ),
				'list_rules',
				[
					'type'       => 'object',
					'default'    => [],
					'properties' => [
						'status' => [
							'type' => 'string',
							'enum' => DMFWC_Helper::get_discount_statuses(),
						],
					],
				],
				[ 'readonly' => true ],
			],
			'get-rule'         => [
				__( 'Get a discount rule', 'discount-master-for-woocommerce' ),
				__( 'Returns one rule in the shape create-rule and update-rule accept.', 'discount-master-for-woocommerce' ),
				'get_rule',
				$id_schema,
				[ 'readonly' => true ],
			],
			'create-rule'      => [
				__( 'Create a discount rule', 'discount-master-for-woocommerce' ),
				__( 'Creates a rule, checked like a save in the editor. The rule starts disabled unless dmfwc_discount_activated is "1".', 'discount-master-for-woocommerce' ),
				'create_rule',
				[
					'type'       => 'object',
					'properties' => [
						'data' => [
							'type'        => 'object',
							'description' => $data_desc,
						],
					],
					'required'   => [ 'data' ],
				],
				[
					'readonly'    => false,
					'destructive' => false,
				],
			],
			'update-rule'      => [
				__( 'Update a discount rule', 'discount-master-for-woocommerce' ),
				__( 'Replaces only the fields sent. A field holding rows (actions, conditions, tiers) is replaced as a whole.', 'discount-master-for-woocommerce' ),
				'update_rule',
				[
					'type'       => 'object',
					'properties' => [
						'id'   => [ 'type' => 'integer' ],
						'data' => [
							'type'        => 'object',
							'description' => $data_desc,
						],
					],
					'required'   => [ 'id', 'data' ],
				],
				[
					'readonly'    => false,
					'destructive' => false,
					'idempotent'  => true,
				],
			],
			'activate-rules'   => [
				__( 'Activate discount rules', 'discount-master-for-woocommerce' ),
				__( 'Switches the given rules on.', 'discount-master-for-woocommerce' ),
				'activate_rules',
				$ids_schema,
				[
					'readonly'    => false,
					'destructive' => false,
					'idempotent'  => true,
				],
			],
			'deactivate-rules' => [
				__( 'Deactivate discount rules', 'discount-master-for-woocommerce' ),
				__( 'Switches the given rules off.', 'discount-master-for-woocommerce' ),
				'deactivate_rules',
				$ids_schema,
				[
					'readonly'    => false,
					'destructive' => false,
					'idempotent'  => true,
				],
			],
			'duplicate-rule'   => [
				__( 'Duplicate a discount rule', 'discount-master-for-woocommerce' ),
				__( 'Creates a disabled copy of a rule.', 'discount-master-for-woocommerce' ),
				'duplicate_rule',
				$id_schema,
				[
					'readonly'    => false,
					'destructive' => false,
				],
			],
			'delete-rules'     => [
				__( 'Delete discount rules', 'discount-master-for-woocommerce' ),
				__( 'Permanently deletes the given rules.', 'discount-master-for-woocommerce' ),
				'delete_rules',
				$ids_schema,
				[
					'readonly'    => false,
					'destructive' => true,
					'idempotent'  => true,
				],
			],
			'get-settings'     => [
				__( 'Get Discount Master settings', 'discount-master-for-woocommerce' ),
				__( 'Returns every setting name and its current value.', 'discount-master-for-woocommerce' ),
				'get_settings',
				null,
				[ 'readonly' => true ],
			],
			'update-settings'  => [
				__( 'Update Discount Master settings', 'discount-master-for-woocommerce' ),
				__( 'Changes settings from an object of name and value, checked like a save on the Settings screen. Switches take "1" or "0".', 'discount-master-for-woocommerce' ),
				'update_settings',
				[
					'type'       => 'object',
					'properties' => [
						'settings' => [
							'type'                 => 'object',
							'additionalProperties' => [ 'type' => [ 'string', 'number', 'boolean' ] ],
						],
					],
					'required'   => [ 'settings' ],
				],
				[
					'readonly'    => false,
					'destructive' => false,
					'idempotent'  => true,
				],
			],
			'export-rules'     => [
				__( 'Export discount rules as CSV', 'discount-master-for-woocommerce' ),
				__( 'Returns every rule as CSV text, the same format the Tools tab exports. No file is written.', 'discount-master-for-woocommerce' ),
				'export_rules',
				null,
				[ 'readonly' => true ],
			],
			'import-rules'     => [
				__( 'Import discount rules from CSV', 'discount-master-for-woocommerce' ),
				__( 'Creates a rule for every record of CSV text written by export-rules (up to 500). Imported rules start switched off. Existing rules are not touched. No file is written.', 'discount-master-for-woocommerce' ),
				'import_rules',
				[
					'type'       => 'object',
					'properties' => [
						'csv' => [
							'type'        => 'string',
							'description' => __( 'The CSV text.', 'discount-master-for-woocommerce' ),
						],
					],
					'required'   => [ 'csv' ],
				],
				[
					'readonly'    => false,
					'destructive' => true,
				],
			],
		];

		foreach ( $abilities as $name => $ability ) {
			$args = [
				'label'               => $ability[0],
				'description'         => $ability[1],
				'category'            => self::CATEGORY,
				'execute_callback'    => [ __CLASS__, $ability[2] ],
				'permission_callback' => [ __CLASS__, 'can_manage' ],
				'meta'                => [
					'annotations'  => $ability[4],
					'show_in_rest' => true,
					'mcp'          => [ 'public' => true ],
				],
			];

			if ( null !== $ability[3] ) {
				$args['input_schema'] = $ability[3];
			}

			wp_register_ability( 'dmfwc/' . $name, $args );
		}
	}

	/**
	 * Every ability needs the same capability the Discount Master screens need.
	 *
	 * @return bool
	 */
	public static function can_manage(): bool {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Lists the rules.
	 *
	 * @param mixed $input The ability input.
	 *
	 * @return array|WP_Error
	 */
	public static function list_rules( $input = null ) {
		$status = is_array( $input ) ? (string) ( $input['status'] ?? '' ) : '';
		$prefix = DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_';
		$items  = [];

		if ( '' !== $status && ! in_array( $status, DMFWC_Helper::get_discount_statuses(), true ) ) {
			return new WP_Error( 'dmfwc_invalid_status', __( 'Unknown status.', 'discount-master-for-woocommerce' ) );
		}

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

		return [ 'rules' => $items ];
	}

	/**
	 * Returns one rule.
	 *
	 * @param mixed $input The ability input.
	 *
	 * @return array|WP_Error
	 */
	public static function get_rule( $input = null ) {
		$rule_id = self::require_rule( $input['id'] ?? 0 );

		if ( is_wp_error( $rule_id ) ) {
			return $rule_id;
		}

		return [
			'id'   => $rule_id,
			'data' => self::get_form( $rule_id ),
		];
	}

	/**
	 * Creates a rule.
	 *
	 * @param mixed $input The ability input.
	 *
	 * @return array|WP_Error
	 */
	public static function create_rule( $input = null ) {
		$slug = DMFWC::$DMFWC_PLUGIN_SLUG;
		$data = self::read_data( $input );

		if ( is_wp_error( $data ) ) {
			return $data;
		}

		$form = $data;

		foreach ( [ 'start_date', 'end_date' ] as $field ) {
			$form += [ $slug . '_discount_' . $field => '' ];
		}

		foreach ( [ 'display_on_single_product_pages', 'display_on_product_archives', 'display_on_cart', 'display_on_checkout', 'display_bulk_table' ] as $field ) {
			$form += [ $slug . '_discount_' . $field => '1' ];
		}

		$result = ( new DMFWC_Admin() )->save_discount( 0, wp_slash( $form ) );

		if ( is_wp_error( $result ) ) {
			return self::flatten_error( $result );
		}

		if ( ! is_array( $result ) || empty( $result['data']['postId'] ) ) {
			return new WP_Error( 'dmfwc_not_saved', __( 'The rule was not saved.', 'discount-master-for-woocommerce' ) );
		}

		return [ 'id' => (int) $result['data']['postId'] ];
	}

	/**
	 * Changes a rule.
	 *
	 * @param mixed $input The ability input.
	 *
	 * @return array|WP_Error
	 */
	public static function update_rule( $input = null ) {
		$rule_id = self::require_rule( $input['id'] ?? 0 );
		$data    = self::read_data( $input );

		if ( is_wp_error( $rule_id ) ) {
			return $rule_id;
		}

		if ( is_wp_error( $data ) ) {
			return $data;
		}

		$form   = array_replace( self::get_form( $rule_id ), $data );
		$result = ( new DMFWC_Admin() )->save_discount( $rule_id, wp_slash( $form ) );

		if ( is_wp_error( $result ) ) {
			return self::flatten_error( $result );
		}

		return [ 'id' => $rule_id ];
	}

	/**
	 * Switches rules on.
	 *
	 * @param mixed $input The ability input.
	 *
	 * @return array|WP_Error
	 */
	public static function activate_rules( $input = null ) {
		return self::change_rules( $input, 'activate_discounts' );
	}

	/**
	 * Switches rules off.
	 *
	 * @param mixed $input The ability input.
	 *
	 * @return array|WP_Error
	 */
	public static function deactivate_rules( $input = null ) {
		return self::change_rules( $input, 'deactivate_discounts' );
	}

	/**
	 * Deletes rules permanently.
	 *
	 * @param mixed $input The ability input.
	 *
	 * @return array|WP_Error
	 */
	public static function delete_rules( $input = null ) {
		return self::change_rules( $input, 'delete_discounts', true );
	}

	/**
	 * Duplicates a rule. The copy is disabled.
	 *
	 * @param mixed $input The ability input.
	 *
	 * @return array|WP_Error
	 */
	public static function duplicate_rule( $input = null ) {
		$rule_id = self::require_rule( $input['id'] ?? 0 );

		if ( is_wp_error( $rule_id ) ) {
			return $rule_id;
		}

		$result = ( new DMFWC_Admin() )->duplicate_discount( $rule_id );

		if ( is_wp_error( $result ) ) {
			return self::flatten_error( $result );
		}

		return [ 'id' => (int) $result['data']['newPostId'] ];
	}

	/**
	 * Returns every setting.
	 *
	 * @return array
	 */
	public static function get_settings(): array {
		$items = [];

		foreach ( self::allowed_settings() as $name ) {
			$value          = get_option( $name, '' );
			$items[ $name ] = is_scalar( $value ) ? (string) $value : (string) wp_json_encode( $value );
		}

		return [ 'settings' => $items ];
	}

	/**
	 * Changes settings through the Settings screen's own handler.
	 *
	 * @param mixed $input The ability input.
	 *
	 * @return array|WP_Error
	 */
	public static function update_settings( $input = null ) {
		$settings = is_array( $input ) ? ( $input['settings'] ?? null ) : null;

		if ( ! is_array( $settings ) || empty( $settings ) ) {
			return new WP_Error( 'dmfwc_empty_settings', __( 'Pass the settings as an object of name and value.', 'discount-master-for-woocommerce' ) );
		}

		foreach ( $settings as $name => $value ) {
			if ( ! in_array( (string) $name, self::allowed_settings(), true ) ) {
				/* translators: %s: setting name. */
				return new WP_Error( 'dmfwc_unknown_setting', sprintf( __( '%s is not a Discount Master setting.', 'discount-master-for-woocommerce' ), (string) $name ) );
			}

			if ( ! is_scalar( $value ) ) {
				/* translators: %s: setting name. */
				return new WP_Error( 'dmfwc_invalid_setting', sprintf( __( 'The value of %s must be text, a number, true or false.', 'discount-master-for-woocommerce' ), (string) $name ) );
			}
		}

		$result = ( new DMFWC_Admin() )->save_settings( map_deep( $settings, 'sanitize_text_field' ) );

		if ( is_wp_error( $result ) ) {
			return self::flatten_error( $result );
		}

		return [ 'saved' => true ];
	}

	/**
	 * Returns every rule as CSV text.
	 *
	 * @return array
	 */
	public static function export_rules(): array {
		return [ 'csv' => ( new DMFWC_Admin() )->export_discounts_csv() ];
	}

	/**
	 * Creates rules from CSV text.
	 *
	 * @param mixed $input The ability input.
	 *
	 * @return array|WP_Error
	 */
	public static function import_rules( $input = null ) {
		$csv = is_array( $input ) ? $input['csv'] ?? '' : '';

		if ( ! is_string( $csv ) || '' === trim( $csv ) ) {
			return new WP_Error( 'dmfwc_empty_csv', __( 'Pass the CSV text.', 'discount-master-for-woocommerce' ) );
		}

		if ( strlen( $csv ) > self::MAX_IMPORT_BYTES ) {
			return new WP_Error( 'dmfwc_csv_too_large', __( 'The CSV text is too large.', 'discount-master-for-woocommerce' ) );
		}

		$header = strtok( $csv, "\r\n" );

		if ( false === $header || false === strpos( $header, 'post_title' ) || false === strpos( $header, DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_' ) ) {
			return new WP_Error( 'dmfwc_invalid_csv', __( 'The text is not a Discount Master export.', 'discount-master-for-woocommerce' ) );
		}

		$admin  = new DMFWC_Admin();
		$result = $admin->import_discounts_from_csv( $csv, self::MAX_IMPORT_RECORDS );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		if ( ! empty( $result['data']['ids'] ) ) {
			$admin->deactivate_discounts( $result['data']['ids'] );
		}

		delete_transient( DMFWC::$DMFWC_PLUGIN_SLUG . '_active_discounts' );
		DMFWC_Helper::clear_shipping_rates_cache();

		return [ 'ids' => $result['data']['ids'] ];
	}

	/**
	 * Runs an admin bulk method on rule ids after checking each one is a discount rule.
	 *
	 * @param mixed  $input  The ability input.
	 * @param string $method The DMFWC_Admin method.
	 * @param bool   $force  Optional. Passed to delete_discounts() so the ability deletes permanently.
	 *
	 * @return array|WP_Error
	 */
	private static function change_rules( $input, string $method, bool $force = false ) {
		$ids = [];

		foreach ( (array) ( is_array( $input ) ? ( $input['ids'] ?? [] ) : [] ) as $id ) {
			$rule_id = self::require_rule( $id );

			if ( is_wp_error( $rule_id ) ) {
				return $rule_id;
			}

			$ids[] = $rule_id;
		}

		$result = $force ? ( new DMFWC_Admin() )->$method( $ids, true ) : ( new DMFWC_Admin() )->$method( $ids );

		if ( is_wp_error( $result ) ) {
			return self::flatten_error( $result );
		}

		return [ 'ids' => $ids ];
	}

	/**
	 * The setting names, including the ones add-ons name through the filter the Settings save reads.
	 *
	 * @return string[]
	 */
	private static function allowed_settings(): array {
		return (array) apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_allowed_settings', DMFWC_Admin::get_allowed_settings() );
	}

	/**
	 * Returns the id of a rule of any status but trash, or an error. Only discount posts pass.
	 *
	 * @param mixed $id The id from the input.
	 *
	 * @return int|WP_Error
	 */
	private static function require_rule( $id ) {
		$rule_id = is_numeric( $id ) ? (int) $id : 0;

		if ( 0 >= $rule_id || DMFWC::$DMFWC_PLUGIN_SLUG . '_discounts' !== get_post_type( $rule_id ) || 'trash' === get_post_status( $rule_id ) ) {
			/* translators: %s: the id that was sent. */
			return new WP_Error( 'dmfwc_invalid_rule', sprintf( __( '%s is not a discount rule.', 'discount-master-for-woocommerce' ), is_scalar( $id ) ? (string) $id : '' ) );
		}

		return $rule_id;
	}

	/**
	 * A rule as the editor form, named the way save_discount() expects.
	 *
	 * @param int $rule_id The rule id.
	 *
	 * @return array
	 */
	private static function get_form( int $rule_id ): array {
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
	 * Reads the rule fields from the input and sanitises them the way the editor's form is.
	 *
	 * @param mixed $input The ability input.
	 *
	 * @return array|WP_Error
	 */
	private static function read_data( $input ) {
		$data = is_array( $input ) ? ( $input['data'] ?? null ) : null;

		if ( ! is_array( $data ) || empty( $data ) ) {
			return new WP_Error( 'dmfwc_empty_data', __( 'Pass the rule fields as an object in data.', 'discount-master-for-woocommerce' ) );
		}

		return map_deep( $data, 'sanitize_text_field' );
	}

	/**
	 * Turns a refused save's list of errors into one error with every message.
	 *
	 * @param WP_Error $error The error from the admin method.
	 *
	 * @return WP_Error
	 */
	private static function flatten_error( WP_Error $error ): WP_Error {
		$data = $error->get_error_data();

		if ( ! isset( $data['errors'] ) ) {
			return $error;
		}

		$message = implode( ' ', wp_list_pluck( $data['errors'], 'message' ) );

		if ( in_array( 'empty_discount_actions', wp_list_pluck( $data['errors'], 'code' ), true ) ) {
			/* translators: %s: a JSON example, do not translate it. */
			$message .= ' ' . sprintf( __( 'The actions and conditions fields must keep the editor layout: an object keyed by row number where key 0 is the blank template row and the first real row is key 1, for example %s. Run get-rule on an existing rule to see it.', 'discount-master-for-woocommerce' ), '{"1": "product-percentage"}' );
		}

		return new WP_Error( $error->get_error_code(), $message );
	}
}
