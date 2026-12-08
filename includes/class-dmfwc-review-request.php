<?php
// Exit if accessed directly
if( !defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DMFWC_Review_Request
 * Displays a dismissible, time-delayed admin notice asking satisfied users for a WordPress.org review.
 *
 * Not wired into the DMFWC_Loader on purpose: it isn't a settings feature, it's a one-off
 * marketing touchpoint, so it self-registers its own hooks directly, exactly like the source
 * feature this was ported from (AdminEase's Features\ReviewRequest). Instantiated directly from
 * DMFWC::define_admin_hooks(), guarded by is_admin() - see the note there.
 * @package    DMFWC
 */
class DMFWC_Review_Request {
	const OPTION_KEY        = 'dmfwc_review_request';
	const DELAY_DAYS        = 14;
	const SNOOZE_DAYS       = 14;
	const REVIEW_URL        = 'https://wordpress.org/support/plugin/discount-master-for-woocommerce/reviews/#new-post';
	const DISMISS_ACTION    = 'dmfwc_review_request_dismiss';
	const PREVIEW_QUERY_ARG = 'dmfwc_preview_review_notice';

	/**
	 * Constructor
	 */
	public function __construct() {
		add_action( 'admin_init', [ $this, 'maybe_record_install_time' ] );
		add_action( 'admin_post_' . self::DISMISS_ACTION, [ $this, 'handle_dismiss' ] );
	}

	/**
	 * Records the first time this site was seen active, if not already recorded.
	 * Safe to call on every admin_init request; a no-op after the first run.
	 * @return void
	 */
	public function maybe_record_install_time(): void {
		if( false !== get_option( self::OPTION_KEY ) ) {
			return;
		}

		add_option( self::OPTION_KEY, [
			'installed_at'  => time(),
			'status'        => 'pending',
			'snoozed_until' => 0,
		] );
	}

	/**
	 * Decides whether to render the notice on the current request.
	 * Called directly from admin/partials/content-dmfwc-header.php - not hooked
	 * to admin_notices, so the notice renders above the plugin's own header
	 * instead of WP's native top-of-page notices stack.
	 * @return void
	 */
	public static function maybe_show_notice(): void {
		if( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if( ! $screen || 'toplevel_page_dmfwc' !== $screen->id ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only preview flag behind a manage_options check; its presence only renders a notice and changes nothing.
		if( isset( $_GET[ self::PREVIEW_QUERY_ARG ] ) ) {
			self::render_notice();
			return;
		}

		$state  = get_option( self::OPTION_KEY );
		$status = is_array( $state ) ? ( $state['status'] ?? '' ) : '';

		if( 'pending' !== $status && 'snoozed' !== $status ) {
			return;
		}

		$ready_at = 'snoozed' === $status
			? (int) ( $state['snoozed_until'] ?? PHP_INT_MAX )
			: (int) ( $state['installed_at'] ?? time() ) + ( self::DELAY_DAYS * DAY_IN_SECONDS );

		if( time() < $ready_at ) {
			return;
		}

		self::render_notice();
	}

	/**
	 * Renders the review request notice markup.
	 * @return void
	 */
	private static function render_notice(): void {
		?>
		<div class="dmfwc-review-notice">
			<p>
				<strong><?php esc_html_e( 'Enjoying Discount Master?', 'discount-master-for-woocommerce' ); ?></strong>
				<?php esc_html_e( "You've been running it for a couple of weeks now. If it's saved you time, a quick review would genuinely help other WordPress admins find it.", 'discount-master-for-woocommerce' ); ?>
			</p>
			<p class="dmfwc-rr-actions">
				<a class="dmfwc-rr-btn dmfwc-rr-btn-primary" href="<?php echo esc_url( self::REVIEW_URL ); ?>" target="_blank" rel="noopener noreferrer">
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
					<?php esc_html_e( 'Leave a review', 'discount-master-for-woocommerce' ); ?>
				</a>
				<a class="dmfwc-rr-btn dmfwc-rr-btn-secondary" href="<?php echo esc_url( self::dismiss_url( 'snooze' ) ); ?>">
					<?php esc_html_e( 'Remind me later', 'discount-master-for-woocommerce' ); ?>
				</a>
				<a class="dmfwc-rr-btn dmfwc-rr-btn-text" href="<?php echo esc_url( self::dismiss_url( 'dismiss' ) ); ?>">
					<?php esc_html_e( "No thanks, don't ask again", 'discount-master-for-woocommerce' ); ?>
				</a>
			</p>
		</div>
		<?php
	}

	/**
	 * Builds a nonced admin-post.php URL for a given dismiss action.
	 * Carries the current page as a relative _wp_http_referer so handle_dismiss()
	 * can send the user back here instead of falling back to the dashboard - the
	 * HTTP_REFERER header alone isn't reliable (stripped by privacy settings, or
	 * rejected by wp_validate_redirect() behind a proxy / www mismatch).
	 * @param string $review_action Either 'snooze' or 'dismiss'.
	 * @return string
	 */
	private static function dismiss_url( string $review_action ): string {
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$referer     = $request_uri ? remove_query_arg( self::PREVIEW_QUERY_ARG, $request_uri ) : '';

		$url = add_query_arg(
			[
				'action'              => self::DISMISS_ACTION,
				'dmfwc_review_action' => $review_action,
				'_wp_http_referer'    => $referer,
			],
			admin_url( 'admin-post.php' )
		);

		return wp_nonce_url( $url, 'dmfwc_review_request' );
	}

	/**
	 * Handles both the "Remind me later" and "No thanks" links via admin-post.php.
	 * (Using real links rather than the notice's own JS dismiss button so the
	 * choice persists server-side instead of just hiding client-side for one page load.)
	 * @return void
	 */
	public function handle_dismiss(): void {
		if( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'dmfwc_review_request' ) ) {
			wp_die( esc_html__( 'Invalid request.', 'discount-master-for-woocommerce' ) );
		}

		$action = isset( $_GET['dmfwc_review_action'] ) ? sanitize_key( wp_unslash( $_GET['dmfwc_review_action'] ) ) : '';
		$state  = get_option( self::OPTION_KEY, [] );

		if( 'snooze' === $action ) {
			$state['status']        = 'snoozed';
			$state['snoozed_until'] = time() + ( self::SNOOZE_DAYS * DAY_IN_SECONDS );
		} elseif( 'dismiss' === $action ) {
			$state['status'] = 'dismissed';
		}

		update_option( self::OPTION_KEY, $state );

		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
		exit;
	}
}
