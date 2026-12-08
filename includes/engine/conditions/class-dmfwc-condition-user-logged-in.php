<?php
/**
 * Condition: customer logged-in state.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine/conditions
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * User-logged-in condition. The row stores a login state to look for and whether to include or
 * exclude it, so exclude + logged-in and include + guest are two ways of saying the same thing.
 * Rows saved before the login state existed carry only include / exclude, and default to
 * logged-in, which is exactly what include / exclude used to mean on its own.
 */
final class DMFWC_Condition_User_Logged_In extends DMFWC_Abstract_Condition {

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		return 'user-logged-in';
	}

	/**
	 * {@inheritDoc}
	 */
	public function parse( $key, array $form_data, string $slug, array &$conditions ): void {
		$conditions['user-logged-in'] = [
			'include_exclude' => $form_data[ $slug . '_discount_conditions_include_exclude' ][ $key ] ?? 'include',
			'login_status'    => $form_data[ $slug . '_discount_conditions_user_login_status' ][ $key ] ?? 'logged-in',
		];
	}

	/**
	 * {@inheritDoc}
	 */
	public function matches( $condition_values, DMFWC_Discount_Context $context ): bool {
		$include_exclude = is_array( $condition_values ) ? ( $condition_values['include_exclude'] ?? 'include' ) : (string) $condition_values;
		$login_status    = is_array( $condition_values ) ? ( $condition_values['login_status'] ?? 'logged-in' ) : 'logged-in';
		$expected        = ( 'guest' !== $login_status );

		if ( 'exclude' === $include_exclude ) {
			$expected = ! $expected;
		}

		return is_user_logged_in() === $expected;
	}
}
