<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.

if( !current_user_can( 'manage_woocommerce' ) ) {
	return;
}
?>
<div id="content">
    <div class="container-fluid">
		<?php
		if( !is_plugin_active( 'woocommerce/woocommerce.php' ) ) {
			?>
            <div class="row">
                <div class="col-xs-12 pwp-mb-5 animated fadeInUp">
                    <div class="pwp-alert pwp-alert-fail animated fadeInUp">
						<?php esc_html_e( 'WooCommerce is not active. Please activate WooCommerce in order to use Discounts Master for Woocommerce.', 'discount-master-for-woocommerce' ); ?>
                    </div>
                </div>
            </div>
			<?php
		}

		$discount_stats = DMFWC_Helper::get_discount_stats();
		$savings_stats  = DMFWC_Helper::get_savings_stats();
		?>
        <!-- Overview Cards -->
        <div class="row">
            <div class="col-xs-12 animated fadeInUp">
                <div class="pwp-overview-grid">

                    <!-- Active Now -->
                    <div class="pwp-overview-card">
                        <div class="pwp-card-label">
                            <svg class="dmfwc-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M4 14a1 1 0 0 1-.78-1.63l9.9-10.2a.5.5 0 0 1 .86.46l-1.92 6.02A1 1 0 0 0 13 10h7a1 1 0 0 1 .78 1.63l-9.9 10.2a.5.5 0 0 1-.86-.46l1.92-6.02A1 1 0 0 0 11 14z"/></svg>
							<?php esc_html_e( 'Active Now', 'discount-master-for-woocommerce' ); ?>
                        </div>
                        <div class="pwp-card-value"><?php echo esc_html( number_format_i18n( $discount_stats['active'] ) ); ?></div>
                        <div class="pwp-card-sub">
							<?php
							printf(
							/* translators: 1: total number of discounts. 2: number of deactivated discounts. */
								esc_html__( 'of %1$s total · %2$s inactive', 'discount-master-for-woocommerce' ),
								esc_html( number_format_i18n( $discount_stats['total'] ) ),
								esc_html( number_format_i18n( $discount_stats['inactive'] ) )
							);
							?>
                        </div>
						<?php if( $discount_stats['active'] > 0 ) { ?>
                            <div class="pwp-card-status-ok"><?php esc_html_e( 'Running', 'discount-master-for-woocommerce' ); ?></div>
						<?php } else { ?>
                            <div class="pwp-card-status-err"><?php esc_html_e( 'Nothing running', 'discount-master-for-woocommerce' ); ?></div>
						<?php } ?>
                    </div>

                    <!-- Customer Savings -->
                    <div class="pwp-overview-card">
                        <div class="pwp-card-label">
                            <svg class="dmfwc-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/></svg>
							<?php esc_html_e( 'Customer Savings', 'discount-master-for-woocommerce' ); ?>
                        </div>
						<?php if( $savings_stats['available'] ) { ?>
                            <div class="pwp-card-value"><?php echo wp_kses_post( wc_price( $savings_stats['saved_30d'] ) ); ?></div>
                            <div class="pwp-card-sub">
								<?php
								printf(
								/* translators: %s: total amount saved across every paid order. */
									esc_html__( 'Last 30 days · %s all time', 'discount-master-for-woocommerce' ),
									wp_kses_post( wc_price( $savings_stats['saved_total'] ) )
								);
								?>
                            </div>
						<?php } else { ?>
                            <div class="pwp-card-value">&mdash;</div>
                            <div class="pwp-card-sub"><?php esc_html_e( 'Requires WooCommerce to be active', 'discount-master-for-woocommerce' ); ?></div>
						<?php } ?>
                    </div>

                    <!-- Discounted Orders -->
                    <div class="pwp-overview-card">
                        <div class="pwp-card-label">
                            <svg class="dmfwc-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></svg>
							<?php esc_html_e( 'Discounted Orders', 'discount-master-for-woocommerce' ); ?>
                        </div>
						<?php if( $savings_stats['available'] ) { ?>
                            <div class="pwp-card-value"><?php echo esc_html( number_format_i18n( $savings_stats['orders_30d'] ) ); ?></div>
                            <div class="pwp-card-sub">
								<?php
								$orders_share = $savings_stats['orders_all'] > 0 ? round( ( $savings_stats['orders_30d'] / $savings_stats['orders_all'] ) * 100 ) : 0;

								printf(
								/* translators: 1: percentage of orders that carried a discount. 2: total paid orders in the period. */
									esc_html__( 'Last 30 days · %1$s%% of %2$s orders', 'discount-master-for-woocommerce' ),
									esc_html( number_format_i18n( $orders_share ) ),
									esc_html( number_format_i18n( $savings_stats['orders_all'] ) )
								);
								?>
                            </div>
						<?php } else { ?>
                            <div class="pwp-card-value">&mdash;</div>
                            <div class="pwp-card-sub"><?php esc_html_e( 'Requires WooCommerce to be active', 'discount-master-for-woocommerce' ); ?></div>
						<?php } ?>
                    </div>

                    <!-- Next Change -->
                    <div class="pwp-overview-card">
                        <div class="pwp-card-label">
                            <svg class="dmfwc-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M21 7.5V6a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h3.5"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h5"/><circle cx="16" cy="16" r="6"/><path d="M16 14v2l1 1"/></svg>
							<?php esc_html_e( 'Next Change', 'discount-master-for-woocommerce' ); ?>
                        </div>
						<?php if( null !== $discount_stats['next_ts'] ) { ?>
                            <div class="pwp-card-value dmfwc-card-date">
								<?php echo esc_html( date_i18n( get_option( 'date_format' ), $discount_stats['next_ts'] ) ); ?><br />
								<?php echo esc_html( date_i18n( get_option( 'time_format' ), $discount_stats['next_ts'] ) ); ?>
                            </div>
                            <div class="pwp-card-sub">
								<?php
								if( 'start' === $discount_stats['next_type'] ) {
									printf(
									/* translators: %s: discount title. */
										esc_html__( '“%s” starts', 'discount-master-for-woocommerce' ),
										esc_html( $discount_stats['next_title'] )
									);
								} else {
									printf(
									/* translators: %s: discount title. */
										esc_html__( '“%s” expires', 'discount-master-for-woocommerce' ),
										esc_html( $discount_stats['next_title'] )
									);
								}
								?>
                            </div>
						<?php } else { ?>
                            <div class="pwp-card-value dmfwc-card-date"><?php esc_html_e( 'None scheduled', 'discount-master-for-woocommerce' ); ?></div>
						<?php } ?>
                        <div class="pwp-card-sub">
							<?php
							printf(
							/* translators: 1: number of discounts waiting to start. 2: number of discounts past their end date. */
								esc_html__( 'Scheduled: %1$s · Expired: %2$s', 'discount-master-for-woocommerce' ),
								esc_html( number_format_i18n( $discount_stats['scheduled'] ) ),
								esc_html( number_format_i18n( $discount_stats['expired'] ) )
							);
							?>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <section class="pwp-form-card">
            <header class="pwp-form-card-head">
                <div class="row middle-xs end-xs">
                    <div class="col-xs-6 start-xs animated fadeInUp">
                        <h1 class="pwp-section-title"><svg class="dmfwc-icon" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"/></svg><?php esc_html_e( 'Discounts', 'discount-master-for-woocommerce' ); ?></h1>
                    </div>

                    <div class="col-xs-6 bottom-xs animated fadeInUp">
                        <a class="pwp-btn pwp-btn-primary" href="<?php echo esc_url( admin_url( '/admin.php?page=' . DMFWC::$DMFWC_PLUGIN_SLUG . '-discounts&tab=add-discount' ) ); ?>">
                            <?php esc_html_e( 'Add a discount', 'discount-master-for-woocommerce' ); ?>
                        </a>
                    </div>
                </div>
            </header>

            <div class="pwp-form-card-body">
				<?php
				/*
				 * Read-only list controls. No nonce: nothing here changes state, the whole partial
				 * is already behind current_user_can( 'manage_woocommerce' ), and a nonce on a GET filter
				 * would break bookmarking and the browser back button.
				 */
				// phpcs:disable WordPress.Security.NonceVerification.Recommended
				$per_page_options = [ 10, 20, 50, 100 ];
				$search_term      = sanitize_text_field( wp_unslash( $_GET['discount_search'] ?? '' ) );
				$per_page         = absint( $_GET['per_page'] ?? 0 );
				$paged            = max( 1, absint( $_GET['paged'] ?? 1 ) );
				// phpcs:enable WordPress.Security.NonceVerification.Recommended

				if( !in_array( $per_page, $per_page_options, true ) ) {
					$per_page = 10;
				}

				/*
				 * search_by_title is read by DMFWC_Admin::title_filter() on posts_where. WP_Query's
				 * own `s` is not used on purpose: it also searches post_content and post_excerpt,
				 * which a discount never fills in, and it reorders results by relevance - which
				 * would silently break the menu_order drag handles in the table below.
				 */
				$discounts_query = DMFWC_Helper::query_discounts( [
					'posts_per_page'  => $per_page,
					'paged'           => $paged,
					'search_by_title' => $search_term,
				] );

				$discounts   = $discounts_query->posts;
				$total_pages = (int) $discounts_query->max_num_pages;
				$list_url    = admin_url( 'admin.php?page=' . DMFWC::$DMFWC_PLUGIN_SLUG . '-discounts' );



				$pagination_args = [];

				if( '' !== $search_term ) {
					$pagination_args['discount_search'] = $search_term;
				}

				if( 10 !== $per_page ) {
					$pagination_args['per_page'] = $per_page;
				}
				?>
                <div class="row">
                    <div class="col-sm-5 col-xs-12 animated fadeInUp">
                        <div class="bulk-actions-wrapper">
                            <select class="discounts-bulk-actions">
                                <option value=""><?php esc_html_e( 'Bulk actions', 'discount-master-for-woocommerce' ); ?></option>
                                <option value="activate"><?php esc_html_e( 'Activate discounts', 'discount-master-for-woocommerce' ); ?></option>
                                <option value="deactivate"><?php esc_html_e( 'Deactivate discounts', 'discount-master-for-woocommerce' ); ?></option>
                                <option value="delete"><?php esc_html_e( 'Delete discounts', 'discount-master-for-woocommerce' ); ?></option>
                            </select>

                            <button class="pwp-btn pwp-btn-primary pwp-btn-sm" id="btn-discounts-bulk-actions" disabled><?php esc_html_e( 'Apply', 'discount-master-for-woocommerce' ); ?></button>
                        </div>
                    </div>
                    <div class="col-sm-7 col-xs-12 animated fadeInUp discount-search-wrapper">
                        <form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="discount-search-form">
                            <input type="hidden" name="page" value="<?php echo esc_attr( DMFWC::$DMFWC_PLUGIN_SLUG . '-discounts' ); ?>"/>

                            <label class="screen-reader-text" for="discount-search-filter"><?php esc_html_e( 'Search discounts', 'discount-master-for-woocommerce' ); ?></label>
                            <input type="search" id="discount-search-filter" class="dmfwc-list-search" name="discount_search" value="<?php echo esc_attr( $search_term ); ?>" placeholder="<?php esc_attr_e( 'Search discounts…', 'discount-master-for-woocommerce' ); ?>"/>

                            <button type="submit" class="pwp-btn pwp-btn-ghost"><?php esc_html_e( 'Search', 'discount-master-for-woocommerce' ); ?></button>

                            <div class="discount-per-page-wrapper">
                                <label for="discount-per-page"><?php esc_html_e( 'Per page:', 'discount-master-for-woocommerce' ); ?></label>
                                <select id="discount-per-page" name="per_page">
									<?php
									foreach( $per_page_options as $per_page_option ) {
										?>
                                        <option value="<?php echo esc_attr( $per_page_option ); ?>" <?php selected( $per_page, $per_page_option ); ?>><?php echo esc_html( number_format_i18n( $per_page_option ) ); ?></option>
										<?php
									}
									?>
                                </select>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="row">
                    <div class="col-xs-12 animated fadeInUp">
                        <div class="pwp-table-wrap"
                             data-delete_security="<?php echo esc_attr( wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_delete_discounts' ) ); ?>"
                             data-activate_security="<?php echo esc_attr( wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_activate_discounts' ) ); ?>"
                             data-deactivate_security="<?php echo esc_attr( wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_deactivate_discounts' ) ); ?>"
                             data-menu_order_security="<?php echo esc_attr( wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_menu_order_security' ) ); ?>"
                             data-duplicate_security="<?php echo esc_attr( wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_duplicate_discount' ) ); ?>"
                             data-list_security="<?php echo esc_attr( wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_list_discounts' ) ); ?>"
                             data-reorder_offset="<?php echo esc_attr( ( $paged - 1 ) * $per_page ); ?>"
                             data-reorder_locked="<?php echo esc_attr( ( '' !== $search_term ) ? 1 : 0 ); ?>">
                            <table class="pwp-data-table">
                                <thead>
                                <tr>
                                    <th scope="col" id="d-cb">
                                        <label for="cb-all">
                                            <input type="checkbox" name="cb-all" id="cb-all" value="">
                                        </label>
                                    </th>
                                    <th scope="col" id="d-menu-order" title="<?php echo esc_attr__( 'Rules are checked from 1 downwards. Drag a row by its Move handle to change the order.', 'discount-master-for-woocommerce' ); ?>"><?php esc_html_e( 'Priority', 'discount-master-for-woocommerce' ); ?></th>
                                    <th scope="col" id="d-title"><?php esc_html_e( 'Title', 'discount-master-for-woocommerce' ); ?></th>
                                    <th scope="col" id="d-start-date"><?php esc_html_e( 'Start date', 'discount-master-for-woocommerce' ); ?></th>
                                    <th scope="col" id="d-end-date"><?php esc_html_e( 'End date', 'discount-master-for-woocommerce' ); ?></th>
                                    <th scope="col" id="d-discount-action"><?php esc_html_e( 'Discount actions', 'discount-master-for-woocommerce' ); ?></th>
                                    <th scope="col" id="d-status"><?php esc_html_e( 'Status', 'discount-master-for-woocommerce' ); ?></th>
                                    <th scope="col" id="d-actions"><?php esc_html_e( 'Actions', 'discount-master-for-woocommerce' ); ?></th>
                                </tr>
                                </thead>
                                <tbody>
								<?php include DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/tabs/content-tab-discounts-rows.php'; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="pwp-table-footer">
							<?php include DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/tabs/content-tab-discounts-footer.php'; ?>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>