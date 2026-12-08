<?php
/**
 * Visitor attribution: the landing URL, campaign parameters, referrer and visited
 * paths recorded by the browser in a first-party cookie.
 *
 * Capture happens in JavaScript (public/js/dmfwc-attribution.js) rather than PHP
 * because the landing request is exactly the one a full-page cache serves without
 * ever booting WordPress. The browser therefore writes both a first-touch and a
 * last-touch record, and this class decides which of them applies at read time -
 * so changing the attribution model or window takes effect immediately instead of
 * waiting out a page-cache purge.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes
 */

if( !defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads and normalises the visitor attribution cookie.
 */
final class DMFWC_Attribution {

	/**
	 * Name of the first-party cookie the browser writes.
	 */
	const COOKIE_NAME = 'dmfwc_attribution';

	/**
	 * Payload schema version. A cookie carrying any other version is discarded rather
	 * than guessed at, so a future shape change never has to migrate stale cookies.
	 */
	const PAYLOAD_VERSION = 1;

	/**
	 * Longest string kept from any single captured value.
	 */
	const MAX_VALUE_LENGTH = 512;

	/**
	 * Most visited paths kept.
	 */
	const MAX_VISITED = 20;

	/**
	 * Most query parameters kept from one touch.
	 */
	const MAX_PARAMS = 20;

	/**
	 * Largest cookie accepted, in bytes. Browsers cap a cookie at roughly 4 KB and
	 * silently drop anything larger; staying under it keeps the payload parseable.
	 */
	const MAX_COOKIE_BYTES = 3800;

	/**
	 * Per-request parse cache. The cookie is read once however many discount rules
	 * and cart lines end up asking for it.
	 *
	 * @var array|null
	 */
	private static ?array $cache = null;

	/**
	 * Per-request cache for is_needed().
	 *
	 * @var bool|null
	 */
	private static ?bool $needed = null;

	/**
	 * Whether any active discount actually asks about the visitor's origin.
	 *
	 * Gates the capture script, so a store that never uses a URL condition never has a
	 * cookie written for it. The check runs against the active-discounts transient, which
	 * the discount engine already loads on the front end, so it costs nothing on a warm
	 * cache and is invalidated whenever a rule is saved.
	 *
	 * Rules that are activated but not yet within their schedule still count: the visit
	 * being recorded has to predate the promotion for the attribution to mean anything.
	 *
	 * @return bool
	 */
	public static function is_needed(): bool {
		if( null !== self::$needed ) {
			return self::$needed;
		}

		$needed = false;

		foreach( DMFWC_Helper::get_active_discounts() as $discount ) {
			foreach( DMFWC_Helper::get_condition_rows( (array) $discount ) as $row ) {
				if( 0 === strpos( (string) ( $row['type'] ?? '' ), 'url-' ) ) {
					$needed = true;

					break 2;
				}
			}
		}

		/**
		 * Filters whether the attribution capture script is loaded.
		 *
		 * Lets an add-on that evaluates its own origin-based conditions opt in, since the
		 * built-in scan only recognises the free plugin's `url-` condition slugs.
		 *
		 * @param bool $needed Whether any active rule needs visitor attribution.
		 */
		self::$needed = (bool) apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_attribution_is_needed', $needed );

		return self::$needed;
	}

	/**
	 * The attribution the current visitor should be credited with.
	 *
	 * Falls back to the request PHP is handling right now whenever the cookie yields no touch.
	 * That is always the case on the request the visitor actually arrives on: the capture
	 * script only writes the cookie once the page has been delivered, so on a campaign landing
	 * page the server has nothing to read and every URL condition fails. Without the fallback
	 * the landing page renders at full price and the discount only appears from the visitor's
	 * second pageview onwards - on the one page the campaign paid to send them to.
	 *
	 * The fallback fires only when the configured model selects no touch at all, so it can
	 * never overwrite a live record. Under first touch that is the point of the model: a
	 * returning visitor stays credited to the campaign they originally arrived on. Under last
	 * touch it leaves one gap - a returning visitor whose cookie still holds a live last touch
	 * is credited to a newly clicked campaign from their second pageview rather than their
	 * first, because there is nothing for the fallback to fill in. Closing that would mean
	 * reproducing the script's isNewTouch() heuristic here and keeping two copies in step.
	 *
	 * @return array {
	 *     @type string $landing  Path and query string of the attributed touch.
	 *     @type array  $params   Query parameters of the attributed touch, key => value.
	 *     @type string $referrer External referrer of the attributed touch.
	 *     @type array  $visited  Paths visited inside the attribution window.
	 * }
	 */
	public static function get(): array {
		if( null !== self::$cache ) {
			return self::$cache;
		}

		$payload = self::read_cookie();
		$window  = self::get_window();
		$cutoff  = ( 0 < $window ) ? ( time() - $window ) : 0;
		$touch   = empty( $payload ) ? [] : self::select_touch( $payload, $cutoff );

		if( empty( $touch ) ) {
			$touch = self::read_current_request();

			self::block_page_cache();
		}

		self::$cache = [
			'landing'  => (string) ( $touch['url'] ?? '' ),
			'params'   => (array) ( $touch['params'] ?? [] ),
			'referrer' => (string) ( $touch['ref'] ?? '' ),
			'visited'  => empty( $payload ) ? [] : self::normalize_visited( $payload['visited'] ?? [], $cutoff ),
		];

		return self::$cache;
	}

	/**
	 * Attribution models offered on the settings screen.
	 *
	 * @return array Model key => label.
	 */
	public static function get_model_options(): array {
		return [
			'first' => __( 'First touch - credit the source the visitor originally arrived from', 'discount-master-for-woocommerce' ),
			'last'  => __( 'Last touch - credit the most recent source the visitor arrived from', 'discount-master-for-woocommerce' ),
		];
	}

	/**
	 * The configured attribution model, validated against the closed set above.
	 *
	 * @return string Either 'first' or 'last'.
	 */
	public static function get_model(): string {
		$model = (string) get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_attribution_model', 'first' );

		if( !array_key_exists( $model, self::get_model_options() ) ) {
			return 'first';
		}

		return $model;
	}

	/**
	 * Attribution windows offered on the settings screen.
	 *
	 * Zero means "browser session only": the browser writes a session cookie that it
	 * discards when the window closes, and no server-side age check is applied because
	 * the cookie's existence is itself the proof that the session is still open.
	 *
	 * @return array Seconds => label.
	 */
	public static function get_window_options(): array {
		return [
			0                    => __( 'Browser session only', 'discount-master-for-woocommerce' ),
			DAY_IN_SECONDS       => __( '1 day', 'discount-master-for-woocommerce' ),
			3 * DAY_IN_SECONDS   => __( '3 days', 'discount-master-for-woocommerce' ),
			WEEK_IN_SECONDS      => __( '7 days', 'discount-master-for-woocommerce' ),
			14 * DAY_IN_SECONDS  => __( '14 days', 'discount-master-for-woocommerce' ),
			30 * DAY_IN_SECONDS  => __( '30 days', 'discount-master-for-woocommerce' ),
			60 * DAY_IN_SECONDS  => __( '60 days', 'discount-master-for-woocommerce' ),
			90 * DAY_IN_SECONDS  => __( '90 days', 'discount-master-for-woocommerce' ),
			180 * DAY_IN_SECONDS => __( '180 days', 'discount-master-for-woocommerce' ),
			YEAR_IN_SECONDS      => __( '1 year', 'discount-master-for-woocommerce' ),
		];
	}

	/**
	 * The default attribution window, used when the option is absent or tampered with.
	 *
	 * @return int Seconds.
	 */
	public static function get_default_window(): int {
		return 30 * DAY_IN_SECONDS;
	}

	/**
	 * The configured attribution window, validated against the closed set above.
	 *
	 * @return int Seconds; 0 for browser-session-only.
	 */
	public static function get_window(): int {
		$window = get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_attribution_window', null );

		if( null === $window || '' === $window ) {
			return self::get_default_window();
		}

		$window = absint( $window );

		if( !array_key_exists( $window, self::get_window_options() ) ) {
			return self::get_default_window();
		}

		return $window;
	}

	/**
	 * Query parameters that mark a request as a new marketing touch.
	 *
	 * A request already counts as a touch when it enters the site from outside, so this
	 * list only matters for the rarer case of a campaign link followed from an internal
	 * page. Filterable so a store can add whatever its own channels tag links with.
	 *
	 * @return array List of parameter names.
	 */
	public static function get_campaign_params(): array {
		$params = [
			'utm_source',
			'utm_medium',
			'utm_campaign',
			'utm_term',
			'utm_content',
			'utm_id',
			'gclid',
			'gbraid',
			'wbraid',
			'dclid',
			'fbclid',
			'msclkid',
			'ttclid',
			'twclid',
			'li_fat_id',
			'igshid',
			'epik',
			'irclickid',
			'mc_cid',
			'mc_eid',
			'ref',
			'aff',
			'affiliate',
		];

		/**
		 * Filters the query parameters that mark a request as a new marketing touch.
		 *
		 * @param array $params List of parameter names.
		 */
		$params = apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_attribution_campaign_params', $params );

		return array_values( array_filter( array_map( 'sanitize_key', (array) $params ) ) );
	}

	/**
	 * Configuration handed to the browser-side capture script.
	 *
	 * @return array
	 */
	public static function get_script_data(): array {
		return [
			'cookie'         => self::COOKIE_NAME,
			'version'        => self::PAYLOAD_VERSION,
			'window'         => self::get_window(),
			'maxVisited'     => self::MAX_VISITED,
			'maxParams'      => self::MAX_PARAMS,
			'maxLength'      => self::MAX_VALUE_LENGTH,
			'maxBytes'       => self::MAX_COOKIE_BYTES,
			'campaignParams' => self::get_campaign_params(),
			'secure'         => is_ssl(),
		];
	}

	/**
	 * Picks the touch the configured model credits.
	 *
	 * Deliberately does not fall back to the other touch when the configured one has
	 * expired: under first-touch the browser resets the record once the window elapses,
	 * so an expired first touch means the visitor has no live attribution at all.
	 *
	 * @param array $payload Decoded cookie payload.
	 * @param int   $cutoff  Oldest timestamp still inside the window, or 0 to skip the age check.
	 *
	 * @return array The normalised touch, or an empty array when there is none.
	 */
	private static function select_touch( array $payload, int $cutoff ): array {
		$key = ( 'last' === self::get_model() ) ? 'last' : 'first';

		return self::normalize_touch( $payload[ $key ] ?? null, $cutoff );
	}

	/**
	 * Validates and sanitises one touch record.
	 *
	 * @param mixed $touch  The raw record from the cookie.
	 * @param int   $cutoff Oldest timestamp still inside the window, or 0 to skip the age check.
	 *
	 * @return array The normalised touch, or an empty array when it is missing or expired.
	 */
	private static function normalize_touch( $touch, int $cutoff ): array {
		if( !is_array( $touch ) ) {
			return [];
		}

		if( 0 < $cutoff && self::read_timestamp( $touch['t'] ?? 0 ) < $cutoff ) {
			return [];
		}

		return [
			'url'    => self::sanitize_value( $touch['url'] ?? '' ),
			'ref'    => self::sanitize_value( $touch['ref'] ?? '' ),
			'params' => self::sanitize_params( $touch['params'] ?? [] ),
		];
	}

	/**
	 * Validates and sanitises the visited-path list, dropping anything outside the window.
	 *
	 * @param mixed $visited The raw list from the cookie.
	 * @param int   $cutoff  Oldest timestamp still inside the window, or 0 to skip the age check.
	 *
	 * @return array List of paths.
	 */
	private static function normalize_visited( $visited, int $cutoff ): array {
		if( !is_array( $visited ) ) {
			return [];
		}

		$paths = [];

		foreach( $visited as $entry ) {
			if( self::MAX_VISITED <= count( $paths ) ) {
				break;
			}

			if( !is_array( $entry ) ) {
				continue;
			}

			if( 0 < $cutoff && self::read_timestamp( $entry['t'] ?? 0 ) < $cutoff ) {
				continue;
			}

			$path = self::sanitize_value( $entry['p'] ?? '' );

			if( '' === $path ) {
				continue;
			}

			$paths[] = $path;
		}

		return array_values( array_unique( $paths ) );
	}

	/**
	 * Reads a timestamp written by the browser, whose clock is not trustworthy.
	 *
	 * A stamp in the future is clamped to now: left alone, a device whose clock runs a
	 * year fast would keep its attribution alive forever. Anything missing or
	 * non-numeric becomes 0, which reads as expired whenever a window is configured.
	 *
	 * @param mixed $value The raw value.
	 *
	 * @return int Unix timestamp.
	 */
	private static function read_timestamp( $value ): int {
		$timestamp = is_numeric( $value ) ? (int) $value : 0;
		$now       = time();

		return ( $timestamp > $now ) ? $now : $timestamp;
	}

	/**
	 * Sanitises and length-caps one captured string.
	 *
	 * @param mixed $value The raw value.
	 *
	 * @return string
	 */
	private static function sanitize_value( $value ): string {
		if( !is_scalar( $value ) ) {
			return '';
		}

		return substr( sanitize_text_field( (string) $value ), 0, self::MAX_VALUE_LENGTH );
	}

	/**
	 * Sanitises the captured query parameters.
	 *
	 * Keys go through sanitize_key() here and on the admin side, so the name an admin
	 * types into the condition and the name captured from the URL normalise identically.
	 *
	 * @param mixed $params The raw parameter map.
	 *
	 * @return array Key => value.
	 */
	private static function sanitize_params( $params ): array {
		if( !is_array( $params ) ) {
			return [];
		}

		$clean = [];

		foreach( $params as $key => $value ) {
			if( self::MAX_PARAMS <= count( $clean ) ) {
				break;
			}

			$key = sanitize_key( (string) $key );

			if( '' === $key || !is_scalar( $value ) ) {
				continue;
			}

			$clean[ $key ] = self::sanitize_value( $value );
		}

		return $clean;
	}

	/**
	 * The touch the request PHP is handling right now would produce.
	 *
	 * Deliberately mirrors what dmfwc-attribution.js records for this same request, down to
	 * discarding a referrer that points back at this site - internal navigation is not an
	 * arrival - so the price rendered on a landing page matches the one shown everywhere the
	 * visitor goes afterwards. Host comparison rather than the script's string prefix match,
	 * because a site reached over both http and https, or installed in a subdirectory, would
	 * defeat the prefix.
	 *
	 * Values are read straight from the request and normalised through the same two sanitisers
	 * the cookie payload goes through, so nothing reaches a condition in a shape the cookie
	 * path could not also have produced.
	 *
	 * @return array The normalised touch. `params` is empty when the URL carries no query string.
	 */
	private static function read_current_request(): array {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Normalised by sanitize_value() below.
		$path     = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		$referrer = isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( (string) wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '';

		$referrer_host = (string) wp_parse_url( $referrer, PHP_URL_HOST );
		$site_host     = (string) wp_parse_url( (string) home_url(), PHP_URL_HOST );

		if( '' === $referrer_host || 0 === strcasecmp( $referrer_host, $site_host ) ) {
			$referrer = '';
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read-only inspection of the visitor's own landing URL, not a form submission; every key and value is normalised by sanitize_params().
		$params = isset( $_GET ) ? self::sanitize_params( wp_unslash( $_GET ) ) : [];

		return [
			'url'    => self::sanitize_value( $path ),
			'ref'    => self::sanitize_value( $referrer ),
			'params' => $params,
		];
	}

	/**
	 * Marks the response uncacheable, because a URL condition was just evaluated against this
	 * visitor's own request rather than against a stored cookie.
	 *
	 * A full-page cache would otherwise store a render that depends on this visitor's query
	 * string or referrer and serve it to everyone who asks for the same path - a christmas
	 * price shown to shoppers who never saw the campaign. DONOTCACHEPAGE is the constant WP
	 * Rocket, W3 Total Cache, WP Super Cache, LiteSpeed and Batcache all honour.
	 *
	 * The cost is confined twice over: only visitors carrying no live attribution cookie reach
	 * this, and only on stores whose rules actually use a URL condition, since nothing else
	 * calls get().
	 *
	 * @return void
	 */
	private static function block_page_cache(): void {
		if( !defined( 'DONOTCACHEPAGE' ) ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Shared constant read by the caching plugins listed above; prefixing it would make it meaningless.
			define( 'DONOTCACHEPAGE', true );
		}
	}

	/**
	 * Decodes the attribution cookie.
	 *
	 * @return array The raw payload, or an empty array when the cookie is absent,
	 *               oversized, malformed, or written against another schema version.
	 */
	private static function read_cookie(): array {
		if( empty( $_COOKIE[ self::COOKIE_NAME ] ) ) {
			return [];
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Parsed as JSON below; every extracted value is sanitised individually.
		$raw = wp_unslash( $_COOKIE[ self::COOKIE_NAME ] );

		if( !is_string( $raw ) || self::MAX_COOKIE_BYTES < strlen( $raw ) ) {
			return [];
		}

		$payload = json_decode( $raw, true );

		if( !is_array( $payload ) || self::PAYLOAD_VERSION !== (int) ( $payload['v'] ?? 0 ) ) {
			return [];
		}

		return $payload;
	}
}
