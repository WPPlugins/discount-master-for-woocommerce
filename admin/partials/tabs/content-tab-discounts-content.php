<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.

if( !current_user_can( 'edit_posts' ) ) {
	return;
}
?>
<div id="content">
    <header class="page-header m-b-30">
        <div class="row middle-xs end-xs">
            <div class="col-xs-6 start-xs animated fadeInUp">
                <h1 class="m-0"><?php esc_html_e( 'Discounts', 'discount-master-for-woocommerce' ); ?></h1>
            </div>

            <div class="col-xs-6 bottom-xs animated fadeInUp">
                <button class="btn btn-primary">
                    <a href="<?php echo esc_url( admin_url( '/admin.php?page=' . DMFWC::$DMFWC_PLUGIN_SLUG . '-discounts&tab=add-discount' ) ); ?>">
						<?php esc_html_e( 'Add a discount', 'discount-master-for-woocommerce' ); ?>
                    </a>
                </button>
            </div>
        </div>
		
		<?php
		if( !is_plugin_active( 'woocommerce/woocommerce.php' ) ) {
			?>
            <div class="row">
                <div class="col-xs-12 m-t-10 animated fadeInUp">
                    <div class="alert alert-danger animated fadeInUp">
						<?php esc_html_e( 'WooCommerce is not active. Please activate WooCommerce in order to use Discounts Master for Woocommerce.', 'discount-master-for-woocommerce' ); ?>
                    </div>
                </div>
            </div>
			<?php
		}
		?>
    </header>

    <div class="container-fluid">
        <section class="panel">
            <header class="panel-header">
                <div class="row">
                    <div class="col-sm-8 col-xs-12 animated fadeInUp">
                        <div class="bulk-actions-wrapper">
                            <select class="discounts-bulk-actions">
                                <option value=""><?php esc_html_e( 'Bulk actions', 'discount-master-for-woocommerce' ); ?></option>
                                <option value="activate"><?php esc_html_e( 'Activate discounts', 'discount-master-for-woocommerce' ); ?></option>
                                <option value="deactivate"><?php esc_html_e( 'Deactivate discounts', 'discount-master-for-woocommerce' ); ?></option>
                                <option value="delete"><?php esc_html_e( 'Delete discounts', 'discount-master-for-woocommerce' ); ?></option>
                            </select>

                            <button class="btn btn-primary btn-small btn-disabled" id="btn-discounts-bulk-actions"><?php esc_html_e( 'Apply', 'discount-master-for-woocommerce' ); ?></button>
                        </div>
                    </div>
                    <div class="col-sm-4 col-xs-12 animated fadeInUp discount-search-wrapper">
                        <input type="search" id="discount-search-filter" placeholder="<?php esc_attr_e( 'Search discounts…', 'discount-master-for-woocommerce' ); ?>"/>
                    </div>
                </div>
            </header>

            <div class="panel-content">
				<?php
				$args = [
					'posts_per_page' => '10',
					'paged'          => '1',
				];
				
				$discounts        = DMFWC_Helper::get_discounts( $args );
				$active_discounts = 0;
				?>
                <div class="row">
                    <div class="col-xs-12 animated fadeInUp">
                        <div class="discounts-table-wrapper"
                             data-delete_security="<?php echo esc_attr( wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_delete_discounts' ) ); ?>"
                             data-activate_security="<?php echo esc_attr( wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_activate_discounts' ) ); ?>"
                             data-deactivate_security="<?php echo esc_attr( wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_deactivate_discounts' ) ); ?>"
                             data-menu_order_security="<?php echo esc_attr( wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_menu_order_security' ) ); ?>"
                             data-duplicate_security="<?php echo esc_attr( wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_duplicate_discount' ) ); ?>">
                            <table class="m-b-10">
                                <thead>
                                <tr>
                                    <th scope="col" id="d-cb">
                                        <label for="cb-all">
                                            <input type="checkbox" name="cb-all" id="cb-all" value="">
                                        </label>
                                    </th>
                                    <th scope="col" id="d-title"><?php esc_html_e( 'Title', 'discount-master-for-woocommerce' ); ?></th>
                                    <th scope="col" id="d-start-date"><?php esc_html_e( 'Start date', 'discount-master-for-woocommerce' ); ?></th>
                                    <th scope="col" id="d-end-date"><?php esc_html_e( 'End date', 'discount-master-for-woocommerce' ); ?></th>
                                    <th scope="col" id="d-discount-action"><?php esc_html_e( 'Discount actions', 'discount-master-for-woocommerce' ); ?></th>
                                    <th scope="col" id="d-status"><?php esc_html_e( 'Status', 'discount-master-for-woocommerce' ); ?></th>
                                    <th scope="col" id="d-actions"><?php esc_html_e( 'Actions', 'discount-master-for-woocommerce' ); ?></th>
                                </tr>
                                </thead>
                                <tbody>
								<?php
								if( !empty( $discounts ) ) {
									foreach( $discounts as $discount ) {
										$discount_id   = $discount->ID;
										$discount_meta = get_post_meta( $discount_id );
										$discount_url  = admin_url( 'admin.php?page=' . DMFWC::$DMFWC_PLUGIN_SLUG . '-discounts&tab=edit-discount&post_id=' . $discount_id );
										?>
                                        <tr>
                                            <td class="d-cb" data-post_id="<?php echo esc_attr( $discount_id ); ?>" data-label="<?php echo esc_attr__( 'ID', 'discount-master-for-woocommerce' ); ?>">
                                                <label for="cb<?php echo '-' . esc_attr( $discount_id ); ?>">
                                                    <input type="checkbox" name="cb[]" id="cb<?php echo '-' . esc_attr( $discount_id ); ?>" value="<?php echo esc_attr( $discount_id ); ?>">
                                                </label>
                                            </td>

                                            <td class="d-title" data-label="<?php echo esc_attr__( 'Title', 'discount-master-for-woocommerce' ); ?>">
                                                <a href="<?php echo esc_url( $discount_url ); ?>">
													<?php echo esc_html( $discount->post_title ); ?>
                                                </a>
                                            </td>

                                            <td class="d-start-date" data-label="<?php echo esc_attr__( 'Start date', 'discount-master-for-woocommerce' ); ?>">
												<?php
												$wp_date_format = get_option( 'date_format' );
												$wp_time_format = get_option( 'time_format' );
												$start_date     = get_post_meta( $discount_id, DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_start_date', true );
												
												if( !empty( $start_date ) ) {
													echo esc_html( wp_date( $wp_date_format, strtotime( $start_date ) ) );
													?>
                                                    <br>
													<?php
													echo esc_html( wp_date( $wp_time_format, strtotime( $start_date ) ) );
												}
												?>
                                            </td>

                                            <td class="d-end-date" data-label="<?php echo esc_attr__( 'End date', 'discount-master-for-woocommerce' ); ?>">
												<?php
												$end_date = get_post_meta( $discount_id, DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_end_date', true );
												
												if( !empty( $end_date ) ) {
													echo esc_html( wp_date( $wp_date_format, strtotime( $end_date ) ) );
													?>
                                                    <br>
													<?php
													echo esc_html( wp_date( $wp_time_format, strtotime( $end_date ) ) );
												}
												?>
                                            </td>

                                            <td class="d-discount-action" data-label="<?php echo esc_attr__( 'Discount action', 'discount-master-for-woocommerce' ); ?>">
												<?php
												$actions          = [];
												$discount_actions = maybe_unserialize( $discount_meta[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions' ][0] ?? [] );
												
												if( !empty( $discount_actions ) ) {
													foreach( $discount_actions as $discount_actions_key => $discount_action ) {
														if( empty( $discount_actions_key ) ) {
															continue;
														}
														
														$discount_action_amount = maybe_unserialize( $discount_meta[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_amount' ][0] ?? [] );
														$discount_action_amount = $discount_action_amount[ $discount_actions_key ] ?? '';
														
														if( 'product-fixed' === $discount_action ) {
															$actions['product-fixed'] = '<strong>' . __( 'Fixed amount off product price', 'discount-master-for-woocommerce' ) . '</strong>: ' . wc_price( $discount_action_amount );
														} else if( 'product-percentage' === $discount_action ) {
															$actions['product-percentage'] = '<strong>' . __( 'Percentage off product price', 'discount-master-for-woocommerce' ) . '</strong>: ' . $discount_action_amount . '%';
														} else if( 'cart-fixed-subtotal' === $discount_action ) {
															$actions['cart-fixed-subtotal'] = '<strong>' . __( 'Fixed amount off cart subtotal', 'discount-master-for-woocommerce' ) . '</strong>: ' . wc_price( $discount_action_amount );
														} else if( 'cart-percentage-subtotal' === $discount_action ) {
															$actions['cart-percentage-subtotal'] = '<strong>' . __( 'Percentage off cart subtotal', 'discount-master-for-woocommerce' ) . '</strong>: ' . $discount_action_amount . '%';
														} else if( 'cart-fixed-total' === $discount_action ) {
															$actions['cart-fixed-total'] = '<strong>' . __( 'Fixed amount off cart total', 'discount-master-for-woocommerce' ) . '</strong>: ' . wc_price( $discount_action_amount );
														} else if( 'cart-percentage-total' === $discount_action ) {
															$actions['cart-percentage-total'] = '<strong>' . __( 'Percentage off cart total', 'discount-master-for-woocommerce' ) . '</strong>: ' . $discount_action_amount . '%';
														} else if( 'shipping-fixed' === $discount_action ) {
															$actions['shipping-fixed'] = '<strong>' . __( 'Fixed amount off shipping cost', 'discount-master-for-woocommerce' ) . '</strong>: ' . wc_price( $discount_action_amount );
														} else if( 'shipping-percentage' === $discount_action ) {
															$actions['shipping-percentage'] = '<strong>' . __( 'Percentage off shipping cost', 'discount-master-for-woocommerce' ) . '</strong>: ' . $discount_action_amount . '%';
														} else if( 'free-shipping' === $discount_action ) {
															$actions['free-shipping'] = '<strong>' . __( 'Free shipping', 'discount-master-for-woocommerce' ) . '</strong>';
														} else if( 'bogo-percentage' === $discount_action ) {
															$discount_action_bogo_qty   = maybe_unserialize( $discount_meta[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_bogo_quantity' ][0] ?? [] );
															$discount_action_bogo_qty   = $discount_action_bogo_qty[ $discount_actions_key ] ?? '';
															$actions['bogo-percentage'] = '<strong>' . __( 'Buy X get 1 at % off (BOGO)', 'discount-master-for-woocommerce' ) . '</strong>: ' . $discount_action_bogo_qty . ' × ' . $discount_action_amount . '%';
														}
														
														$actions = array_unique( $actions );
													}
												}
												
												$actions = apply_filters( 'dmfwc_discount_table_actions', $actions, $discount_actions, $discount_meta );
												
												if( empty( $actions ) ) {
													$actions[] = wp_kses_post( sprintf( '<strong>%s</strong>', esc_html__( 'No actions', 'discount-master-for-woocommerce' ) ) );
												}
												
												// Escape each item before output
												echo wp_kses_post( implode( '<br>', array_map( 'wp_kses_post', $actions ) ) );
												?>
                                            </td>

                                            <td class="d-status" data-label="<?php echo esc_attr__( 'Status', 'discount-master-for-woocommerce' ); ?>">
												<?php
												$activated = $discount_meta[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_activated' ][0] ?? false;
												$now       = current_time( 'timestamp' );
												$start_ts  = isset( $start_date ) && !empty( $start_date ) ? strtotime( $start_date ) : false;
												$end_ts    = isset( $end_date ) && !empty( $end_date ) ? strtotime( $end_date ) : false;
												
												if( $activated ) {
													if( false !== $end_ts && $now > $end_ts ) {
														?>
                                                        <div class="badge-info animated fadeInUp"><p><?php esc_html_e( 'Expired', 'discount-master-for-woocommerce' ); ?></p></div>
														<?php
													} elseif( false !== $start_ts && $now < $start_ts ) {
														?>
                                                        <div class="badge-info animated fadeInUp"><p><?php esc_html_e( 'Scheduled', 'discount-master-for-woocommerce' ); ?></p></div>
														<?php
													} else {
														$active_discounts ++;
														?>
                                                        <div class="badge badge-primary animated fadeInUp"><p><?php esc_html_e( 'Active', 'discount-master-for-woocommerce' ); ?></p></div>
														<?php
													}
												} else {
													?>
                                                    <div class="badge badge-danger animated fadeInUp"><p><?php esc_html_e( 'Inactive', 'discount-master-for-woocommerce' ); ?></p></div>
													<?php
												}
												?>
                                            <td class="d-actions" data-label="<?php echo esc_attr__( 'Actions', 'discount-master-for-woocommerce' ); ?>">
                                                <div class="btn-group">
                                                    <button type="button" class="btn btn-primary btn-small btn-actions" title="<?php echo esc_attr__( 'Edit', 'discount-master-for-woocommerce' ); ?>" data-action="edit">
                                                        <a href="<?php echo esc_url( $discount_url ); ?>">
                                                            <span class="dashicons dashicons-edit"></span>
                                                        </a>
                                                    </button>

                                                    <button type="button" class="btn btn-secondary btn-small btn-actions" title="<?php echo esc_attr__( 'Delete', 'discount-master-for-woocommerce' ); ?>" data-action="delete">
                                                        <a href="javascript:void(0);" data-post_id="<?php echo esc_attr( $discount_id ); ?>">
                                                            <span class="dashicons dashicons-trash"></span>
                                                        </a>

                                                        <span class="loader"></span>
                                                    </button>

                                                    <button type="button" class="btn btn-secondary btn-small btn-move" title="<?php echo esc_attr__( 'Move', 'discount-master-for-woocommerce' ); ?>" data-action="move">
                                                        <a href="javascript:void(0);">
                                                            <span class="dashicons dashicons-move"></span>
                                                        </a>
                                                    </button>

                                                    <button type="button" class="btn btn-secondary btn-small btn-actions" title="<?php echo esc_attr__( 'Duplicate', 'discount-master-for-woocommerce' ); ?>" data-action="duplicate">
                                                        <a href="javascript:void(0);" data-post_id="<?php echo esc_attr( $discount_id ); ?>">
                                                            <span class="dashicons dashicons-admin-page"></span>
                                                        </a>
                                                        <span class="loader"></span>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
										<?php
									}
								}
								?>
                                </tbody>
                            </table>

                            <p>
								<?php
								// translators: %d is the number of active discounts
								$pattern = _n( 'You have <span class="active-discounts-count">%d</span> active discount', 'You have <span class="active-discounts-count">%d</span> active discounts', $active_discounts, 'discount-master-for-woocommerce' );
								
								printf( wp_kses_post( $pattern ), wp_kses_post( $active_discounts ) );
								?>
                            </p>

                            <div class="discount-actions-result"></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>