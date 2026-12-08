<?php
/**
 * WP-CLI commands for Discount Master settings.
 *
 * Loaded only when WP-CLI is running, next to DMFWC_CLI.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manage Discount Master settings.
 */
class DMFWC_CLI_Settings {

	/**
	 * Lists every setting and its current value.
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
	 * @subcommand list
	 *
	 * @param array $args       Positional arguments (unused).
	 * @param array $assoc_args Named arguments.
	 *
	 * @return void
	 */
	public function list_settings( $args, $assoc_args ): void {
		$items = [];

		foreach ( $this->allowed() as $name ) {
			$items[] = [
				'name'  => $name,
				'value' => (string) get_option( $name, '' ),
			];
		}

		\WP_CLI\Utils\format_items( \WP_CLI\Utils\get_flag_value( $assoc_args, 'format', 'table' ), $items, [ 'name', 'value' ] );
	}

	/**
	 * Prints the value of one setting.
	 *
	 * ## OPTIONS
	 *
	 * <name>
	 * : The setting name, for example dmfwc_omnibus_activated.
	 *
	 * @param array $args The setting name.
	 *
	 * @return void
	 */
	public function get( $args ): void {
		\WP_CLI::line( (string) get_option( $this->require_setting( $args[0] ), '' ) );
	}

	/**
	 * Changes one setting. It is checked like a save on the Settings screen.
	 *
	 * ## OPTIONS
	 *
	 * <name>
	 * : The setting name.
	 *
	 * <value>
	 * : The new value. Switches take 1 or 0.
	 *
	 * ## EXAMPLES
	 *
	 *     wp dmfwc settings set dmfwc_omnibus_activated 1
	 *
	 * @param array $args The setting name and value.
	 *
	 * @return void
	 */
	public function set( $args ): void {
		$this->save( [ $this->require_setting( $args[0] ) => $args[1] ] );
	}

	/**
	 * Changes several settings from a JSON object of name and value.
	 *
	 * ## OPTIONS
	 *
	 * --data=<json>
	 * : The settings as a JSON object.
	 *
	 * ## EXAMPLES
	 *
	 *     wp dmfwc settings update --data='{"dmfwc_omnibus_activated":"1","dmfwc_best_discount_activated":"1"}'
	 *
	 * @param array $args       Positional arguments (unused).
	 * @param array $assoc_args Named arguments.
	 *
	 * @return void
	 */
	public function update( $args, $assoc_args ): void {
		$settings = json_decode( (string) \WP_CLI\Utils\get_flag_value( $assoc_args, 'data', '' ), true );

		if ( ! is_array( $settings ) || empty( $settings ) ) {
			\WP_CLI::error( 'Pass the settings as a JSON object with --data.' );
		}

		foreach ( $settings as $name => $value ) {
			$this->require_setting( (string) $name );

			if ( ! is_scalar( $value ) ) {
				\WP_CLI::error( sprintf( 'The value of %s must be text, a number, true or false.', $name ) );
			}
		}

		$this->save( $settings );
	}

	/**
	 * The setting names, including the ones add-ons name through the same filter the Settings
	 * screen's save reads.
	 *
	 * @return string[]
	 */
	private function allowed(): array {
		return (array) apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_allowed_settings', DMFWC_Admin::get_allowed_settings() );
	}

	/**
	 * Stops with an error unless the name is a Discount Master setting.
	 *
	 * @param string $name The setting name.
	 *
	 * @return string The name.
	 */
	private function require_setting( string $name ): string {
		if ( ! in_array( $name, $this->allowed(), true ) ) {
			\WP_CLI::error( sprintf( '%s is not a Discount Master setting. See: wp dmfwc settings list', $name ) );
		}

		return $name;
	}

	/**
	 * Saves through the Settings screen's own handler, so every check it makes applies.
	 *
	 * @param array $settings Setting name to value.
	 *
	 * @return void
	 */
	private function save( array $settings ): void {
		$result = ( new DMFWC_Admin() )->save_settings( map_deep( $settings, 'sanitize_text_field' ) );

		if ( is_wp_error( $result ) ) {
			$data     = $result->get_error_data();
			$messages = isset( $data['errors'] ) ? wp_list_pluck( $data['errors'], 'message' ) : [ $result->get_error_message() ];

			\WP_CLI::error( implode( ' ', $messages ) );
		}

		\WP_CLI::success( 'Settings saved.' );
	}
}
