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
		$discount_url  = admin_url( 'admin.php?page=' . DMFWC::$DMFWC_PLUGIN_SLUG . '-discounts&tab=edit-discount&post_id=' . $discount_id );
		?>
        <tr>
            <td class="d-cb" data-post_id="<?php echo esc_attr( $discount_id ); ?>" data-label="<?php echo esc_attr__( 'ID', 'discount-master-for-woocommerce' ); ?>">
                <label for="cb<?php echo '-' . esc_attr( $discount_id ); ?>">
                    <input type="checkbox" name="cb[]" id="cb<?php echo '-' . esc_attr( $discount_id ); ?>" value="<?php echo esc_attr( $discount_id ); ?>">
                </label>
            </td>

            <td class="d-menu-order" data-label="<?php echo esc_attr__( 'Priority', 'discount-master-for-woocommerce' ); ?>"><?php echo esc_html( number_format_i18n( $row_offset + $row_index ) ); ?></td>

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
						} elseif ( 'product-percentage' === $discount_action ) {
							$actions['product-percentage'] = '<strong>' . __( 'Percentage off product price', 'discount-master-for-woocommerce' ) . '</strong>: ' . $discount_action_amount . '%';
						} elseif ( 'cart-fixed-subtotal' === $discount_action ) {
							$actions['cart-fixed-subtotal'] = '<strong>' . __( 'Fixed amount off cart subtotal', 'discount-master-for-woocommerce' ) . '</strong>: ' . wc_price( $discount_action_amount );
						} elseif ( 'cart-percentage-subtotal' === $discount_action ) {
							$actions['cart-percentage-subtotal'] = '<strong>' . __( 'Percentage off cart subtotal', 'discount-master-for-woocommerce' ) . '</strong>: ' . $discount_action_amount . '%';
						} elseif ( 'cart-fixed-total' === $discount_action ) {
							$actions['cart-fixed-total'] = '<strong>' . __( 'Fixed amount off cart total', 'discount-master-for-woocommerce' ) . '</strong>: ' . wc_price( $discount_action_amount );
						} elseif ( 'cart-percentage-total' === $discount_action ) {
							$actions['cart-percentage-total'] = '<strong>' . __( 'Percentage off cart total', 'discount-master-for-woocommerce' ) . '</strong>: ' . $discount_action_amount . '%';
						} elseif ( 'shipping-fixed' === $discount_action ) {
							$actions['shipping-fixed'] = '<strong>' . __( 'Fixed amount off shipping cost', 'discount-master-for-woocommerce' ) . '</strong>: ' . wc_price( $discount_action_amount );
						} elseif ( 'shipping-percentage' === $discount_action ) {
							$actions['shipping-percentage'] = '<strong>' . __( 'Percentage off shipping cost', 'discount-master-for-woocommerce' ) . '</strong>: ' . $discount_action_amount . '%';
						} elseif ( 'free-shipping' === $discount_action ) {
							$actions['free-shipping'] = '<strong>' . __( 'Free shipping', 'discount-master-for-woocommerce' ) . '</strong>';
						} elseif ( 'shipping-flat' === $discount_action ) {
							$actions['shipping-flat'] = '<strong>' . __( 'Flat shipping rate', 'discount-master-for-woocommerce' ) . '</strong>: ' . wc_price( $discount_action_amount );
						} elseif ( 'bogo-percentage' === $discount_action ) {
							$discount_action_bogo_qty   = maybe_unserialize( $discount_meta[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_bogo_quantity' ][0] ?? [] );
							$discount_action_bogo_qty   = $discount_action_bogo_qty[ $discount_actions_key ] ?? '';
							$actions['bogo-percentage'] = '<strong>' . __( 'Buy X get 1 at % off (BOGO)', 'discount-master-for-woocommerce' ) . '</strong>: ' . $discount_action_bogo_qty . ' × ' . $discount_action_amount . '%';
						} elseif ( 'bogo-free' === $discount_action ) {
							$discount_action_bogo_qty = maybe_unserialize( $discount_meta[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_bogo_quantity' ][0] ?? [] );
							$discount_action_bogo_qty = is_array( $discount_action_bogo_qty ) ? (int) ( $discount_action_bogo_qty[ $discount_actions_key ] ?? 0 ) : 0;
							$actions['bogo-free']     = '<strong>' . __( 'Buy X get 1 free (BOGO)', 'discount-master-for-woocommerce' ) . '</strong>: ' . sprintf(
								/* translators: %s: number of items the customer must buy. */
								__( 'Buy %s, get 1 free', 'discount-master-for-woocommerce' ),
								esc_html( (string) max( 1, $discount_action_bogo_qty ) )
							);
						} elseif ( 'bogo-tiered' === $discount_action ) {
							$discount_action_tier_qty    = maybe_unserialize( $discount_meta[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_bogo_tier_qty' ][0] ?? [] );
							$discount_action_tier_amount = maybe_unserialize( $discount_meta[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_bogo_tier_amount' ][0] ?? [] );
							$discount_action_tier_type   = maybe_unserialize( $discount_meta[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_bogo_tier_type' ][0] ?? [] );
							$discount_action_tier_qty    = is_array( $discount_action_tier_qty ) ? ( $discount_action_tier_qty[ $discount_actions_key ] ?? [] ) : [];
							$discount_action_tier_amount = is_array( $discount_action_tier_amount ) ? ( $discount_action_tier_amount[ $discount_actions_key ] ?? [] ) : [];
							$discount_action_tier_type   = is_array( $discount_action_tier_type ) ? ( $discount_action_tier_type[ $discount_actions_key ] ?? [] ) : [];
							$discount_action_tiers       = [];

							if( is_array( $discount_action_tier_qty ) && is_array( $discount_action_tier_amount ) ) {
								foreach( $discount_action_tier_qty as $tier_key => $tier_quantity ) {
									if( '' === $tier_quantity || !isset( $discount_action_tier_amount[ $tier_key ] ) || '' === $discount_action_tier_amount[ $tier_key ] ) {
										continue;
									}

									$tier_type  = is_array( $discount_action_tier_type ) ? ( $discount_action_tier_type[ $tier_key ] ?? 'percentage' ) : 'percentage';
									$tier_value = ( 'fixed' === $tier_type )
										? wc_price( (float) $discount_action_tier_amount[ $tier_key ] )
										: esc_html( $discount_action_tier_amount[ $tier_key ] ) . '%';

									$discount_action_tiers[] = esc_html( $tier_quantity ) . ' × ' . $tier_value;
								}
							}

							if( !empty( $discount_action_tiers ) ) {
								$actions['bogo-tiered'] = '<strong>' . __( 'Tiered: Buy X get 1 at % or fixed amount off (BOGO)', 'discount-master-for-woocommerce' ) . '</strong>: ' . implode( ', ', $discount_action_tiers );
							}
						} elseif ( 'product-tiered' === $discount_action ) {
							$discount_action_tier_min    = maybe_unserialize( $discount_meta[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_tier_min_qty' ][0] ?? [] );
							$discount_action_tier_type   = maybe_unserialize( $discount_meta[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_tier_type' ][0] ?? [] );
							$discount_action_tier_amount = maybe_unserialize( $discount_meta[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_tier_amount' ][0] ?? [] );
							$discount_action_tier_min    = is_array( $discount_action_tier_min ) ? ( $discount_action_tier_min[ $discount_actions_key ] ?? [] ) : [];
							$discount_action_tier_type   = is_array( $discount_action_tier_type ) ? ( $discount_action_tier_type[ $discount_actions_key ] ?? [] ) : [];
							$discount_action_tier_amount = is_array( $discount_action_tier_amount ) ? ( $discount_action_tier_amount[ $discount_actions_key ] ?? [] ) : [];
							$discount_action_tiers       = [];

							if( is_array( $discount_action_tier_min ) && is_array( $discount_action_tier_amount ) ) {
								foreach( $discount_action_tier_min as $tier_key => $tier_min_qty ) {
									if( empty( $tier_min_qty ) || !isset( $discount_action_tier_amount[ $tier_key ] ) || '' === $discount_action_tier_amount[ $tier_key ] ) {
										continue;
									}

									$tier_type  = is_array( $discount_action_tier_type ) ? ( $discount_action_tier_type[ $tier_key ] ?? 'percentage' ) : 'percentage';
									$tier_value = ( 'fixed' === $tier_type )
										? wc_price( (float) $discount_action_tier_amount[ $tier_key ] )
										: esc_html( $discount_action_tier_amount[ $tier_key ] ) . '%';

									$discount_action_tiers[] = esc_html( $tier_min_qty ) . '+ → ' . $tier_value;
								}
							}

							if( !empty( $discount_action_tiers ) ) {
								$actions['product-tiered'] = '<strong>' . __( 'Product tiered discount', 'discount-master-for-woocommerce' ) . '</strong>: ' . implode( ', ', $discount_action_tiers );
							}
						}

						$actions = array_unique( $actions );
					}
				}

				$actions = apply_filters( 'dmfwc_discount_table_actions', $actions, $discount_actions, $discount_meta );

				if( empty( $actions ) ) {
					$actions[] = sprintf( '<strong>%s</strong>', esc_html__( 'No actions', 'discount-master-for-woocommerce' ) );
				}


				echo wp_kses( implode( '<br>', $actions ), $action_allowed_html );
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
				?>
            </td>

            <td class="d-actions" data-label="<?php echo esc_attr__( 'Actions', 'discount-master-for-woocommerce' ); ?>">
                <div class="pwp-action-group">
                    <a class="pwp-btn pwp-btn-sm btn-actions" href="<?php echo esc_url( $discount_url ); ?>" title="<?php echo esc_attr__( 'Edit', 'discount-master-for-woocommerce' ); ?>" data-action="edit">
                        <svg class="dmfwc-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z"/><path d="m15 5 4 4"/></svg>
                    </a>

                    <button type="button" class="pwp-btn pwp-btn-secondary pwp-btn-sm btn-actions" title="<?php echo esc_attr__( 'Delete', 'discount-master-for-woocommerce' ); ?>" data-action="delete" data-post_id="<?php echo esc_attr( $discount_id ); ?>">
                        <svg class="dmfwc-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>
                    </button>

                    <button type="button" class="pwp-btn pwp-btn-secondary pwp-btn-sm btn-move" title="<?php echo esc_attr__( 'Move', 'discount-master-for-woocommerce' ); ?>" data-action="move">
                        <svg class="dmfwc-icon dmfwc-icon-grip" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="9" cy="12" r="1"/><circle cx="9" cy="5" r="1"/><circle cx="9" cy="19" r="1"/><circle cx="15" cy="12" r="1"/><circle cx="15" cy="5" r="1"/><circle cx="15" cy="19" r="1"/></svg>
                    </button>

                    <button type="button" class="pwp-btn pwp-btn-secondary pwp-btn-sm btn-actions" title="<?php echo esc_attr__( 'Duplicate', 'discount-master-for-woocommerce' ); ?>" data-action="duplicate" data-post_id="<?php echo esc_attr( $discount_id ); ?>">
                        <svg class="dmfwc-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect width="14" height="14" x="8" y="8" rx="2" ry="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/></svg>
                    </button>
                </div>
            </td>
        </tr>
		<?php
	}
} else {
	?>
    <tr>
        <td class="dmfwc-no-discounts" colspan="8"><?php esc_html_e( 'No discounts found.', 'discount-master-for-woocommerce' ); ?></td>
    </tr>
	<?php
}
