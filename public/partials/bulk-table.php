<?php
// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within method scope.
?>
<div class="dmfwc-bulk-table-wrap" data-product-id="<?php echo esc_attr( $product->get_id() ); ?>">
	<table class="dmfwc-bulk-table">
		<caption class="screen-reader-text"><?php esc_html_e( 'Quantity discounts', 'discount-master-for-woocommerce' ); ?></caption>
		<thead>
			<tr>
				<th scope="col"><?php esc_html_e( 'Quantity', 'discount-master-for-woocommerce' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Discount', 'discount-master-for-woocommerce' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Price', 'discount-master-for-woocommerce' ); ?></th>
			</tr>
		</thead>
		<?php foreach ( $tier_sets as $set_variation_id => $tiers ) { ?>
			<tbody class="dmfwc-bulk-tiers<?php echo (int) $set_variation_id === (int) $default_variation_id ? ' dmfwc-bulk-tiers-default dmfwc-bulk-tiers-active' : ''; ?>"<?php echo 0 === (int) $set_variation_id ? '' : ' data-variation-id="' . esc_attr( $set_variation_id ) . '"'; ?>>
				<?php foreach ( $tiers as $index => $tier ) { ?>
					<tr class="dmfwc-tier<?php echo empty( $tier['base'] ) ? '' : ' dmfwc-tier-base'; ?>" data-min-qty="<?php echo esc_attr( $tier['min_qty'] ); ?>"<?php echo isset( $tier['unit_price'] ) ? ' data-unit-price="' . esc_attr( wc_format_decimal( $tier['unit_price'], 6, true ) ) . '"' : ''; ?>>
						<td>
							<?php
							$range_end = isset( $tiers[ $index + 1 ] ) ? (int) $tiers[ $index + 1 ]['min_qty'] - 1 : null;

							if ( ! empty( $tier['bogo'] ) ) {
								echo esc_html( $tier['min_qty'] );
							} elseif ( null === $range_end ) {
								echo esc_html( $tier['min_qty'] ) . '+';
							} elseif ( $range_end > (int) $tier['min_qty'] ) {
								echo esc_html( $tier['min_qty'] ) . ' &ndash; ' . esc_html( $range_end );
							} else {
								echo esc_html( $tier['min_qty'] );
							}
							?>
						</td>
						<td><?php echo wp_kses_post( $tier['label'] ); ?></td>
						<td><?php echo wp_kses_post( $tier['price_html'] ); ?></td>
					</tr>
				<?php } ?>
			</tbody>
		<?php } ?>
	</table>
</div>
<?php if ( ! isset( $tier_sets[0] ) ) { ?>
	<?php // Read out by screen readers when a variation pick swaps the tiers (dmfwc-public.js showBulkTiers()). ?>
	<p class="dmfwc-bulk-table-status screen-reader-text" role="status" data-shown="<?php esc_attr_e( 'Quantity discounts updated for this option.', 'discount-master-for-woocommerce' ); ?>" data-empty="<?php esc_attr_e( 'No quantity discounts for this option.', 'discount-master-for-woocommerce' ); ?>"></p>
<?php } ?>
