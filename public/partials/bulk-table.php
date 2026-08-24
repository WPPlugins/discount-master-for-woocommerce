<?php
// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within method scope.
?>
<div class="dmfwc-bulk-table-wrap">
	<table class="dmfwc-bulk-table">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Quantity', 'discount-master-for-woocommerce' ); ?></th>
				<th><?php esc_html_e( 'Discount', 'discount-master-for-woocommerce' ); ?></th>
				<th><?php esc_html_e( 'Price', 'discount-master-for-woocommerce' ); ?></th>
			</tr>
		</thead>
		<?php foreach ( $tier_sets as $set_variation_id => $tiers ) { ?>
			<tbody class="dmfwc-bulk-tiers<?php echo (int) $set_variation_id === (int) $default_variation_id ? ' dmfwc-bulk-tiers-default dmfwc-bulk-tiers-active' : ''; ?>"<?php echo 0 === (int) $set_variation_id ? '' : ' data-variation-id="' . esc_attr( $set_variation_id ) . '"'; ?>>
				<?php foreach ( $tiers as $index => $tier ) { ?>
					<tr class="dmfwc-tier<?php echo empty( $tier['base'] ) ? '' : ' dmfwc-tier-base'; ?>">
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
