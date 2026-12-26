<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.

if( !current_user_can( 'manage_woocommerce' ) ) {
	return;
}
?>
<div class="dmfwc-tab-content">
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
		?>
        <section class="pwp-form-card">
            <header class="pwp-form-card-head">
                <div class="row middle-xs end-xs">
                    <div class="col-xs-6 start-xs animated fadeInUp">
                        <h1 class="pwp-section-title"><svg class="dmfwc-icon" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"/></svg><?php esc_html_e( 'Discounts', 'discount-master-for-woocommerce' ); ?></h1>
                    </div>

                    <div class="col-xs-6 bottom-xs animated fadeInUp">
                        <a class="pwp-btn pwp-btn-primary" href="<?php echo esc_url( admin_url( '/admin.php?page=' . DMFWC::$DMFWC_PLUGIN_SLUG . '&tab=add-discount#tab-discounts' ) ); ?>">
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
				$status_filter    = sanitize_key( wp_unslash( $_GET['discount_status'] ?? '' ) );
				// phpcs:enable WordPress.Security.NonceVerification.Recommended

				if( !in_array( $per_page, $per_page_options, true ) ) {
					$per_page = 10;
				}

				if( 'trash' !== $status_filter && !in_array( $status_filter, DMFWC_Helper::get_discount_statuses(), true ) ) {
					$status_filter = '';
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
					'discount_status' => $status_filter,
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

				if( '' !== $status_filter ) {
					$pagination_args['discount_status'] = $status_filter;
				}

				$status_links = [
					''          => [ 'label' => __( 'All', 'discount-master-for-woocommerce' ), 'count' => $discount_stats['total'] ],
					'active'    => [ 'label' => __( 'Active', 'discount-master-for-woocommerce' ), 'count' => $discount_stats['active'] ],
					'scheduled' => [ 'label' => __( 'Scheduled', 'discount-master-for-woocommerce' ), 'count' => $discount_stats['scheduled'] ],
					'expired'   => [ 'label' => __( 'Expired', 'discount-master-for-woocommerce' ), 'count' => $discount_stats['expired'] ],
					'inactive'  => [ 'label' => __( 'Inactive', 'discount-master-for-woocommerce' ), 'count' => $discount_stats['inactive'] ],
					'trash'     => [ 'label' => __( 'Trash', 'discount-master-for-woocommerce' ), 'count' => DMFWC_Helper::count_trashed_discounts() ],
				];
				?>
                <ul class="dmfwc-status-links animated fadeInUp">
					<?php
					// The list lives on the main plugin page; the #tab-discounts hash tells the JS which tab to open.
					$status_base = admin_url( 'admin.php?page=' . DMFWC::$DMFWC_PLUGIN_SLUG );

					foreach( $status_links as $status_slug => $status_link ) {
						$link_url = ( '' === $status_slug ) ? $status_base : add_query_arg( 'discount_status', $status_slug, $status_base );
						?>
                        <li>
                            <a href="<?php echo esc_url( $link_url . '#tab-discounts' ); ?>"<?php echo ( $status_filter === $status_slug ) ? ' class="current" aria-current="page"' : ''; ?>>
								<?php echo esc_html( $status_link['label'] ); ?>
                                <span class="dmfwc-status-count">(<span data-status-count="<?php echo esc_attr( ( '' === $status_slug ) ? 'total' : $status_slug ); ?>"><?php echo esc_html( number_format_i18n( $status_link['count'] ) ); ?></span>)</span>
                            </a>
                        </li>
						<?php
					}
					?>
                </ul>
                <div class="row">
                    <div class="col-sm-5 col-xs-12 animated fadeInUp">
                        <div class="bulk-actions-wrapper">
                            <select class="discounts-bulk-actions">
                                <option value=""><?php esc_html_e( 'Bulk actions', 'discount-master-for-woocommerce' ); ?></option>
								<?php if( 'trash' === $status_filter ) { ?>
                                <option value="restore"><?php esc_html_e( 'Restore', 'discount-master-for-woocommerce' ); ?></option>
                                <option value="delete_permanently"><?php esc_html_e( 'Delete permanently', 'discount-master-for-woocommerce' ); ?></option>
								<?php } else { ?>
                                <option value="activate"><?php esc_html_e( 'Activate discounts', 'discount-master-for-woocommerce' ); ?></option>
                                <option value="deactivate"><?php esc_html_e( 'Deactivate discounts', 'discount-master-for-woocommerce' ); ?></option>
                                <option value="delete"><?php esc_html_e( 'Move to Trash', 'discount-master-for-woocommerce' ); ?></option>
								<?php } ?>
                            </select>

                            <button class="pwp-btn pwp-btn-primary pwp-btn-sm" id="btn-discounts-bulk-actions" disabled><?php esc_html_e( 'Apply', 'discount-master-for-woocommerce' ); ?></button>
                        </div>
                    </div>
                    <div class="col-sm-7 col-xs-12 animated fadeInUp discount-search-wrapper">
                        <form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="discount-search-form">
                            <input type="hidden" name="page" value="<?php echo esc_attr( DMFWC::$DMFWC_PLUGIN_SLUG . '-discounts' ); ?>"/>
							<?php if( '' !== $status_filter ) { ?>
                                <input type="hidden" name="discount_status" value="<?php echo esc_attr( $status_filter ); ?>"/>
							<?php } ?>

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
                             data-restore_security="<?php echo esc_attr( wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_restore_discounts' ) ); ?>"
                             data-activate_security="<?php echo esc_attr( wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_activate_discounts' ) ); ?>"
                             data-deactivate_security="<?php echo esc_attr( wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_deactivate_discounts' ) ); ?>"
                             data-menu_order_security="<?php echo esc_attr( wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_menu_order_security' ) ); ?>"
                             data-duplicate_security="<?php echo esc_attr( wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_duplicate_discount' ) ); ?>"
                             data-reset_usage_security="<?php echo esc_attr( wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_reset_rule_usage' ) ); ?>"
                             data-list_security="<?php echo esc_attr( wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_list_discounts' ) ); ?>"
                             data-reorder_offset="<?php echo esc_attr( ( $paged - 1 ) * $per_page ); ?>"
                             data-reorder_filtered="<?php echo esc_attr( ( '' !== $search_term || '' !== $status_filter ) ? 1 : 0 ); ?>">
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
                                    <th scope="col" id="d-orders" title="<?php echo esc_attr__( 'Orders this rule has been used on.', 'discount-master-for-woocommerce' ); ?>"><?php esc_html_e( 'Orders', 'discount-master-for-woocommerce' ); ?></th>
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