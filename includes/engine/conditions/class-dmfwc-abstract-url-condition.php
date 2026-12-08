<?php
/**
 * Shared parsing and evaluation for the URL condition family.
 *
 * All four URL conditions store the same three fields and differ only in which part
 * of the captured attribution they compare against, so the subclasses supply nothing
 * but a slug and a list of subjects.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine/conditions
 */

if( !defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Base class for the URL conditions.
 */
abstract class DMFWC_Abstract_Url_Condition extends DMFWC_Abstract_Condition {

	/**
	 * The captured values this condition compares against.
	 *
	 * @param array $condition_values The stored config for this condition.
	 * @param array $attribution      The current visitor's attribution.
	 *
	 * @return array List of strings; empty when nothing was captured.
	 */
	abstract protected function get_subjects( array $condition_values, array $attribution ): array;

	/**
	 * {@inheritDoc}
	 */
	public function parse( $key, array $form_data, string $slug, array &$conditions ): void {
		$operator = (string) ( $form_data[ $slug . '_discount_conditions_url_operator' ][ $key ] ?? '' );
		$value    = (string) ( $form_data[ $slug . '_discount_conditions_url_value' ][ $key ] ?? '' );
		$param    = sanitize_key( (string) ( $form_data[ $slug . '_discount_conditions_url_param' ][ $key ] ?? '' ) );

		if( '' === $operator ) {
			return;
		}

		if( '' === $value && !DMFWC_String_Comparator::is_valueless( $operator ) ) {
			return;
		}

		$conditions[ $this->slug() ] = [
			'operator' => $operator,
			'value'    => $value,
			'param'    => $param,
		];
	}

	/**
	 * {@inheritDoc}
	 */
	public function matches( $condition_values, DMFWC_Discount_Context $context ): bool {
		if( !is_array( $condition_values ) ) {
			return false;
		}

		$operator = (string) ( $condition_values['operator'] ?? '' );
		$value    = (string) ( $condition_values['value'] ?? '' );

		if( '' === $operator ) {
			return false;
		}

		if( '' === $value && !DMFWC_String_Comparator::is_valueless( $operator ) ) {
			return false;
		}

		return DMFWC_String_Comparator::compare_any(
			$this->get_subjects( $condition_values, DMFWC_Attribution::get() ),
			$operator,
			$value
		);
	}

	/**
	 * Reduces an absolute URL on this site to the path and query string that attribution
	 * actually records.
	 *
	 * The landing and visited subjects are captured as window.location.pathname plus
	 * window.location.search, so they never carry a scheme or a host. An admin pasting a
	 * full URL out of the address bar would therefore never match under any operator.
	 * Values carrying no host are returned untouched, which keeps a partial value such as
	 * shirt-green usable with the contains operator, and a host belonging to another site
	 * is left alone so the referrer condition is unaffected.
	 *
	 * @param string $value The value typed in the admin.
	 *
	 * @return string The value reduced to path and query string, or unchanged.
	 */
	public static function to_site_relative_path( string $value ): string {
		$value = trim( $value );

		if( '' === $value ) {
			return '';
		}

		$host = (string) wp_parse_url( $value, PHP_URL_HOST );

		if( '' === $host || !self::is_site_host( $host ) ) {
			return $value;
		}

		$path  = (string) wp_parse_url( $value, PHP_URL_PATH );
		$query = (string) wp_parse_url( $value, PHP_URL_QUERY );

		if( '' === $path ) {
			$path = '/';
		}

		return ( '' === $query ) ? $path : $path . '?' . $query;
	}

	/**
	 * Whether a host belongs to this site, ignoring case and a leading www.
	 *
	 * @param string $host The host parsed out of the admin-entered value.
	 *
	 * @return bool True when the host is this site's own.
	 */
	private static function is_site_host( string $host ): bool {
		$site_host = (string) wp_parse_url( (string) home_url(), PHP_URL_HOST );

		if( '' === $site_host ) {
			return false;
		}

		$host      = (string) preg_replace( '/^www\./', '', strtolower( $host ) );
		$site_host = (string) preg_replace( '/^www\./', '', strtolower( $site_host ) );

		return ( $host === $site_host );
	}
}
