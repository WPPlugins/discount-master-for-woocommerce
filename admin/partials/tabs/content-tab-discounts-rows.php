<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.

/*
 * Renders the <tr> rows of the discounts table only - no <table>/<thead>/<tbody> wrapper.
 * Shared by the initial server render (content-tab-discounts-content.php) and the
 * list_discounts AJAX handler (DMFWC_Admin::list_discounts()) so both paths produce
 * identical markup. Expects $discounts (array of WP_Post) in scope.
 */

/*
 * The Discount action column prints wc_price() output, which wraps the amount in <bdi> to isolate
 * it from the direction of the surrounding text. wp_kses_post() does not allow that tag and would
 * strip it, scrambling a price rendered inside RTL text, so the column escapes against this
 * allow-list instead.
 */
$action_allowed_html        = wp_kses_allowed_html( 'post' );
$action_allowed_html['bdi'] = [];

/*
 * The Priority column numbers the rules the way the engine reads them, counting from the start of
 * the list rather than the start of the page. Both callers put the current page and page size in
 * scope before including this file.
 */
$row_offset = ( max( 1, (int) ( $paged ?? 1 ) ) - 1 ) * max( 1, (int) ( $per_page ?? 10 ) );
$row_index  = 0;

if( !empty( $discounts ) ) {
	foreach( $discounts as $discount ) {
		$row_index++;
		$discount_id   = $discount->ID;
		$discount_meta = get_post_meta( $discount_id );
		$discount_url  = admin_url( 'admin.php?page=' . DMFWC::$DMFWC_PLUGIN_SLUG . '&tab=edit-discount&post_id=' . $discount_id . '#tab-discounts' );
		$is_trashed    = 'trash' === $discount->post_status;
		?>
        <tr>
            <td class="d-cb" data-post_id="<?php echo esc_attr( $discount_id ); ?>" data-label="<?php echo esc_attr__( 'ID', 'discount-master-for-woocommerce' ); ?>">
                <label for="cb<?php echo '-' . esc_attr( $discount_id ); ?>">
                    <input type="checkbox" name="cb[]" id="cb<?php echo '-' . esc_attr( $discount_id ); ?>" value="<?php echo esc_attr( $discount_id ); ?>">
                </label>
            </td>

            <td class="d-menu-order" data-label="<?php echo esc_attr__( 'Priority', 'discount-master-for-woocommerce' ); ?>"><?php echo esc_html( number_format_i18n( $row_offset + $row_index ) ); ?></td>

            <td class="d-title" data-label="<?php echo esc_attr__( 'Title', 'discount-master-for-woocommerce' ); ?>">
				<?php
				// The editor refuses a trashed rule, so a rule in the Trash shows its title without a link.
				if( $is_trashed ) {
					echo esc_html( $discount->post_title );
				} else {
					?>
                <a href="<?php echo esc_url( $discount_url ); ?>">
					<?php echo esc_html( $discount->post_title ); ?>
                </a>
					<?php
				}
				?>
            </td>

            <td class="d-start-date" data-label="<?php echo esc_attr__( 'Start date', 'discount-master-for-woocommerce' ); ?>">
				<?php
				$wp_date_format = get_option( 'date_format' );
				$wp_time_format = get_option( 'time_format' );
				$start_date     = get_post_meta( $discount_id, DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_start_date', true );

				if( !empty( $start_date ) ) {
					echo esc_html( DMFWC_Admin::format_schedule_date( (string) $start_date, $wp_date_format ) );
					?>
                    <br>
					<?php
					echo esc_html( DMFWC_Admin::format_schedule_date( (string) $start_date, $wp_time_format ) );
				}
				?>
            </td>

            <td class="d-end-date" data-label="<?php echo esc_attr__( 'End date', 'discount-master-for-woocommerce' ); ?>">
				<?php
				$end_date = get_post_meta( $discount_id, DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_end_date', true );

				if( !empty( $end_date ) ) {
					echo esc_html( DMFWC_Admin::format_schedule_date( (string) $end_date, $wp_date_format ) );
					?>
                    <br>
					<?php
					echo esc_html( DMFWC_Admin::format_schedule_date( (string) $end_date, $wp_time_format ) );
				}
				?>
            </td>

            <td class="d-discount-action" data-label="<?php echo esc_attr__( 'Discount action', 'discount-master-for-woocommerce' ); ?>">
				<?php
				$actions = DMFWC_Helper::get_discount_action_lines( $discount_meta );

				echo wp_kses( implode( '<br>', $actions ), $action_allowed_html );
				?>
            </td>

            <td class="d-status" data-label="<?php echo esc_attr__( 'Status', 'discount-master-for-woocommerce' ); ?>">
				<?php
				$activated = $discount_meta[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_activated' ][0] ?? false;
				$now       = current_time( 'timestamp' );
				$start_ts  = isset( $start_date ) && !empty( $start_date ) ? strtotime( $start_date ) : false;
				$end_ts    = isset( $end_date ) && !empty( $end_date ) ? strtotime( $end_date ) : false;

				if( $is_trashed ) {
					// A trashed rule never applies, whatever its activated meta says.
					?>
                    <span class="pwp-badge pwp-badge-danger animated fadeInUp"><?php esc_html_e( 'In Trash', 'discount-master-for-woocommerce' ); ?></span>
					<?php
				} elseif( $activated ) {
					if( false !== $end_ts && $now > $end_ts ) {
						?>
                        <span class="pwp-badge pwp-badge-info animated fadeInUp"><?php esc_html_e( 'Expired', 'discount-master-for-woocommerce' ); ?></span>
						<?php
					} elseif( false !== $start_ts && $now < $start_ts ) {
						?>
                        <span class="pwp-badge pwp-badge-info animated fadeInUp"><?php esc_html_e( 'Scheduled', 'discount-master-for-woocommerce' ); ?></span>
						<?php
					} else {
						?>
                        <span class="pwp-badge pwp-badge-primary animated fadeInUp"><?php esc_html_e( 'Active', 'discount-master-for-woocommerce' ); ?></span>
						<?php
					}
				} else {
					?>
                    <span class="pwp-badge pwp-badge-danger animated fadeInUp"><?php esc_html_e( 'Inactive', 'discount-master-for-woocommerce' ); ?></span>
					<?php
				}

				$usage_limit = absint( $discount_meta[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_usage_limit' ][0] ?? 0 );

				if( $usage_limit > 0 ) {
					$usage_count = DMFWC_Usage::get_usage_count( (int) $discount_id );
					?>
					<div class="pwp-t-desc dmfwc-usage-count">
						<span class="dmfwc-usage-count-text">
						<?php
						/* translators: 1: number of orders the rule has been used on, 2: the rule's usage limit. */
						echo esc_html( sprintf( __( 'Used %1$s of %2$s', 'discount-master-for-woocommerce' ), number_format_i18n( $usage_count ), number_format_i18n( $usage_limit ) ) );
						?>
						</span>
						<?php
						if( $usage_count > 0 ) {
							?>
							<button type="button" class="button-link dmfwc-reset-usage" data-post_id="<?php echo esc_attr( $discount_id ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: discount title */ __( 'Reset usage count: %s', 'discount-master-for-woocommerce' ), '' !== $discount->post_title ? $discount->post_title : '#' . $discount_id ) ); ?>"><?php esc_html_e( 'Reset', 'discount-master-for-woocommerce' ); ?></button>
							<?php
						}
						?>
					</div>
					<?php
				}
				?>
            </td>

            <td class="d-orders" data-label="<?php echo esc_attr__( 'Orders', 'discount-master-for-woocommerce' ); ?>"><?php echo esc_html( number_format_i18n( DMFWC_Usage::get_usage_count( (int) $discount_id ) ) ); ?></td>

            <td class="d-actions" data-label="<?php echo esc_attr__( 'Actions', 'discount-master-for-woocommerce' ); ?>">
                <div class="pwp-action-group">
					<?php
					if( $is_trashed ) {
						?>
                    <button type="button" class="pwp-btn pwp-btn-secondary pwp-btn-sm btn-actions" title="<?php echo esc_attr__( 'Restore', 'discount-master-for-woocommerce' ); ?>" aria-label="<?php echo esc_attr__( 'Restore', 'discount-master-for-woocommerce' ); ?>" data-action="restore" data-post_id="<?php echo esc_attr( $discount_id ); ?>">
                        <svg class="dmfwc-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 0 11H11"/></svg>
                    </button>

                    <button type="button" class="pwp-btn pwp-btn-secondary pwp-btn-sm btn-actions" title="<?php echo esc_attr__( 'Delete permanently', 'discount-master-for-woocommerce' ); ?>" aria-label="<?php echo esc_attr__( 'Delete permanently', 'discount-master-for-woocommerce' ); ?>" data-action="delete" data-force="1" data-post_id="<?php echo esc_attr( $discount_id ); ?>">
                        <svg class="dmfwc-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>
                    </button>
						<?php
					} else {
						?>
                    <a class="pwp-btn pwp-btn-sm btn-actions" href="<?php echo esc_url( $discount_url ); ?>" title="<?php echo esc_attr__( 'Edit', 'discount-master-for-woocommerce' ); ?>" data-action="edit">
                        <svg class="dmfwc-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z"/><path d="m15 5 4 4"/></svg>
                    </a>

                    <label class="pwp-switch dmfwc-rule-switch" title="<?php echo esc_attr__( 'Turn this discount on or off', 'discount-master-for-woocommerce' ); ?>">
                        <input type="checkbox" class="dmfwc-rule-toggle" role="switch" data-post_id="<?php echo esc_attr( $discount_id ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: discount title */ __( 'Active: %s', 'discount-master-for-woocommerce' ), '' !== $discount->post_title ? $discount->post_title : '#' . $discount_id ) ); ?>"<?php checked( ! empty( $activated ) ); ?>>
                        <span class="pwp-switch-track" aria-hidden="true"></span>
                    </label>

                    <button type="button" class="pwp-btn pwp-btn-secondary pwp-btn-sm btn-actions" title="<?php echo esc_attr__( 'Move to Trash', 'discount-master-for-woocommerce' ); ?>" aria-label="<?php echo esc_attr__( 'Move to Trash', 'discount-master-for-woocommerce' ); ?>" data-action="delete" data-post_id="<?php echo esc_attr( $discount_id ); ?>">
                        <svg class="dmfwc-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>
                    </button>

                    <button type="button" class="pwp-btn pwp-btn-secondary pwp-btn-sm btn-move" title="<?php echo esc_attr__( 'Move', 'discount-master-for-woocommerce' ); ?>" data-action="move">
                        <svg class="dmfwc-icon dmfwc-icon-grip" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="9" cy="12" r="1"/><circle cx="9" cy="5" r="1"/><circle cx="9" cy="19" r="1"/><circle cx="15" cy="12" r="1"/><circle cx="15" cy="5" r="1"/><circle cx="15" cy="19" r="1"/></svg>
                    </button>

                    <button type="button" class="pwp-btn pwp-btn-secondary pwp-btn-sm btn-actions" title="<?php echo esc_attr__( 'Duplicate', 'discount-master-for-woocommerce' ); ?>" data-action="duplicate" data-post_id="<?php echo esc_attr( $discount_id ); ?>">
                        <svg class="dmfwc-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect width="14" height="14" x="8" y="8" rx="2" ry="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/></svg>
                    </button>
						<?php
					}
					?>
                </div>
            </td>
        </tr>
		<?php
	}
} else {
	?>
    <tr>
        <td class="dmfwc-no-discounts" colspan="9"><?php esc_html_e( 'No discounts found.', 'discount-master-for-woocommerce' ); ?></td>
    </tr>
	<?php
}
