<?php
/**
 * Pure string comparison used by the URL conditions.
 *
 * The counterpart to DMFWC_Numeric_Comparator. Every comparison is
 * case-insensitive, because URLs, campaign values and referrers are all things a
 * marketer types by hand into two different systems.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine
 */

if( !defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Evaluates a string comparison from an operator string.
 */
final class DMFWC_String_Comparator {

	/**
	 * Longest subject compared. Anything past this is truncated, which bounds the work
	 * a pathological regex can be made to do.
	 */
	const MAX_SUBJECT_LENGTH = 2048;

	/**
	 * Longest pattern accepted. Enforced at save time as a validation error and again
	 * here, so a pattern stored before this limit existed cannot slow down checkout.
	 */
	const MAX_PATTERN_LENGTH = 500;

	/**
	 * Negative operators and the positive operator each one inverts.
	 *
	 * @var array
	 */
	private const NEGATIVES = [
		'not_equals'   => 'equals',
		'not_contains' => 'contains',
		'not_in'       => 'in',
		'not_regex'    => 'regex',
		'not_exists'   => 'exists',
	];

	/**
	 * @param string $operator The operator key.
	 *
	 * @return bool Whether the operator is the negation of another.
	 */
	public static function is_negative( string $operator ): bool {
		return array_key_exists( $operator, self::NEGATIVES );
	}

	/**
	 * @param string $operator The operator key.
	 *
	 * @return bool Whether the operator tests presence alone and needs no value.
	 */
	public static function is_valueless( string $operator ): bool {
		return in_array( $operator, [ 'exists', 'not_exists' ], true );
	}

	/**
	 * @param string $operator The operator key.
	 *
	 * @return bool Whether the operator treats its value as a regular expression.
	 */
	public static function is_regex_operator( string $operator ): bool {
		return in_array( $operator, [ 'regex', 'not_regex' ], true );
	}

	/**
	 * Whether a pattern typed by an admin compiles.
	 *
	 * @param string $pattern The undelimited pattern.
	 *
	 * @return bool
	 */
	public static function is_valid_regex( string $pattern ): bool {
		if( '' === $pattern || self::MAX_PATTERN_LENGTH < strlen( $pattern ) ) {
			return false;
		}

		// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- A pattern that does not compile is the expected outcome here and is reported back as a validation error.
		return false !== @preg_match( self::build_regex( $pattern ), '' );
	}

	/**
	 * Compares a set of subjects, any one of which satisfying the test is enough.
	 *
	 * A negative operator is evaluated as the negation of its positive counterpart over
	 * the whole set, so "does not contain" means no subject contains it - not "some
	 * subject happens not to contain it". That also gives the right answer for an empty
	 * set: nothing was recorded, so no recorded value contains the term.
	 *
	 * @param array  $subjects The values to test.
	 * @param string $operator The operator key.
	 * @param string $expected The value to test against.
	 *
	 * @return bool
	 */
	public static function compare_any( array $subjects, string $operator, string $expected ): bool {
		if( self::is_negative( $operator ) ) {
			return !self::compare_any( $subjects, self::NEGATIVES[ $operator ], $expected );
		}

		foreach( $subjects as $subject ) {
			if( self::compare( (string) $subject, $operator, $expected ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * @param string $subject  The value to test.
	 * @param string $operator One of equals, contains, starts_with, ends_with, in, regex, exists.
	 * @param string $expected The value to test against.
	 *
	 * @return bool Result of the comparison; false for an unknown operator.
	 */
	public static function compare( string $subject, string $operator, string $expected ): bool {
		$subject = substr( $subject, 0, self::MAX_SUBJECT_LENGTH );

		if( 'exists' === $operator ) {
			return '' !== $subject;
		}

		if( '' === $expected ) {
			return false;
		}

		switch( $operator ) {
			case 'equals':
				return 0 === strcasecmp( $subject, $expected );
			case 'contains':
				return false !== stripos( $subject, $expected );
			case 'starts_with':
				return 0 === stripos( $subject, $expected );
			case 'ends_with':
				return self::ends_with( $subject, $expected );
			case 'in':
				return self::in_list( $subject, $expected );
			case 'regex':
				return self::matches_regex( $subject, $expected );
			default:
				return false;
		}
	}

	/**
	 * @param string $subject  The value to test.
	 * @param string $expected The suffix to look for.
	 *
	 * @return bool
	 */
	private static function ends_with( string $subject, string $expected ): bool {
		$length = strlen( $expected );

		if( strlen( $subject ) < $length ) {
			return false;
		}

		return 0 === strcasecmp( substr( $subject, -$length ), $expected );
	}

	/**
	 * @param string $subject  The value to test.
	 * @param string $expected Comma-separated list of accepted values.
	 *
	 * @return bool
	 */
	private static function in_list( string $subject, string $expected ): bool {
		foreach( explode( ',', $expected ) as $candidate ) {
			$candidate = trim( $candidate );

			if( '' !== $candidate && 0 === strcasecmp( $subject, $candidate ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * @param string $subject The value to test.
	 * @param string $pattern The undelimited pattern.
	 *
	 * @return bool
	 */
	private static function matches_regex( string $subject, string $pattern ): bool {
		if( self::MAX_PATTERN_LENGTH < strlen( $pattern ) ) {
			return false;
		}

		// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- A stored pattern that no longer compiles must fail the condition, never surface as a warning mid-checkout.
		return 1 === @preg_match( self::build_regex( $pattern ), $subject );
	}

	/**
	 * Wraps an admin-supplied pattern in delimiters.
	 *
	 * The delimiter is chosen here and never taken from the stored value, so a pattern
	 * cannot smuggle in its own modifiers.
	 *
	 * @param string $pattern The undelimited pattern.
	 *
	 * @return string The delimited, case-insensitive pattern.
	 */
	private static function build_regex( string $pattern ): string {
		return '#' . str_replace( '#', '\#', $pattern ) . '#i';
	}
}
