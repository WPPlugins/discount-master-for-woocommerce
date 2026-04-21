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
		<tbody>
			<?php foreach ( $tiers as $index => $tier ) { ?>
				<tr class="dmfwc-tier<?php echo 0 === $index ? ' dmfwc-tier-base' : ''; ?>">
					<td>
						<?php
						if ( ! empty( $tier['bogo'] ) ) {
							echo esc_html( $tier['min_qty'] );
						} elseif ( isset( $tiers[ $index + 1 ] ) ) {
							echo esc_html( $tier['min_qty'] ) . ' &ndash; ' . esc_html( $tiers[ $index + 1 ]['min_qty'] - 1 );
						} else {
							echo esc_html( $tier['min_qty'] ) . '+';
						}
						?>
					</td>
					<td><?php echo esc_html( $tier['label'] ); ?></td>
					<td><?php echo wp_kses_post( $tier['price_html'] ); ?></td>
				</tr>
			<?php } ?>
		</tbody>
	</table>
</div>
