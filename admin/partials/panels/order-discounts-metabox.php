<?php
// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Applied-discounts metabox on the Edit Order screen.
 *
 * Contains no queries: everything is prepared by DMFWC_Admin::collect_order_discounts(), which the
 * including method leaves in $dmfwc_order_discounts. This file only escapes and prints.
 *
 * @var array $dmfwc_order_discounts Prepared panel data.
 *
 * @package    DMFWC
 * @subpackage DMFWC/admin/partials/panels
 */

$dmfwc_status_labels = [
	'active'    => __( 'Active', 'discount-master-for-woocommerce' ),
	'scheduled' => __( 'Scheduled', 'discount-master-for-woocommerce' ),
	'expired'   => __( 'Expired', 'discount-master-for-woocommerce' ),
	'inactive'  => __( 'Inactive', 'discount-master-for-woocommerce' ),
];

$dmfwc_scope_labels = [
	'cart'    => __( 'Cart level', 'discount-master-for-woocommerce' ),
	'product' => __( 'Product level', 'discount-master-for-woocommerce' ),
];
?>
<div class="dmfwc-order-discounts">

	<?php if ( null !== $dmfwc_order_discounts['total_saved'] ) { ?>
		<p class="dmfwc-order-discounts-total">
			<span><?php esc_html_e( 'Total saved on this order', 'discount-master-for-woocommerce' ); ?></span>
			<strong><?php echo wp_kses_post( wc_price( $dmfwc_order_discounts['total_saved'], [ 'currency' => $dmfwc_order_discounts['currency'] ] ) ); ?></strong>
		</p>
	<?php } ?>

	<?php foreach ( $dmfwc_order_discounts['discounts'] as $dmfwc_discount ) { ?>
		<div class="dmfwc-order-discount">

			<div class="dmfwc-order-discount-head">
				<?php if ( $dmfwc_discount['exists'] ) { ?>
					<a class="dmfwc-order-discount-title" href="<?php echo esc_url( $dmfwc_discount['edit_url'] ); ?>"><?php echo esc_html( $dmfwc_discount['title'] ); ?></a>
					<span class="dmfwc-order-discount-badge dmfwc-status-<?php echo esc_attr( $dmfwc_discount['status'] ); ?>"><?php echo esc_html( $dmfwc_status_labels[ $dmfwc_discount['status'] ] ?? $dmfwc_discount['status'] ); ?></span>
				<?php } else { ?>
					<span class="dmfwc-order-discount-title"><?php echo esc_html( $dmfwc_discount['labels'][0] ?? __( 'Unknown discount', 'discount-master-for-woocommerce' ) ); ?></span>
					<span class="dmfwc-order-discount-badge dmfwc-status-deleted"><?php esc_html_e( 'Rule no longer exists', 'discount-master-for-woocommerce' ); ?></span>
				<?php } ?>

				<?php foreach ( $dmfwc_discount['scopes'] as $dmfwc_scope ) { ?>
					<span class="dmfwc-order-discount-scope"><?php echo esc_html( $dmfwc_scope_labels[ $dmfwc_scope ] ?? $dmfwc_scope ); ?></span>
				<?php } ?>

				<span class="dmfwc-order-discount-id">#<?php echo esc_html( (string) $dmfwc_discount['id'] ); ?></span>
			</div>

			<?php if ( ! empty( $dmfwc_discount['labels'] ) ) { ?>
				<p class="dmfwc-order-discount-applied">
					<strong><?php esc_html_e( 'Applied as', 'discount-master-for-woocommerce' ); ?>:</strong>
					<?php echo esc_html( implode( ', ', $dmfwc_discount['labels'] ) ); ?>
				</p>
			<?php } ?>

			<?php if ( $dmfwc_discount['modified'] ) { ?>
				<p class="dmfwc-order-discount-notice">
					<?php esc_html_e( 'This rule has been edited since this order was placed. The configuration below is the current one, not the one that applied.', 'discount-master-for-woocommerce' ); ?>
				</p>
			<?php } ?>

			<?php if ( ! empty( $dmfwc_discount['items'] ) ) { ?>
				<p class="dmfwc-order-discount-items">
					<strong><?php esc_html_e( 'Items discounted', 'discount-master-for-woocommerce' ); ?>:</strong>
					<?php
					$dmfwc_item_labels = [];

					foreach ( $dmfwc_discount['items'] as $dmfwc_item ) {
						$dmfwc_line = $dmfwc_item['name'] . ' × ' . $dmfwc_item['qty'];



						if ( ! empty( $dmfwc_item['gift'] ) ) {
							$dmfwc_line .= ' (' . __( 'free gift', 'discount-master-for-woocommerce' ) . ')';
						}



						if ( '' !== $dmfwc_item['saved'] ) {
							/* translators: %s: formatted amount saved on one order line. */
							$dmfwc_line .= ' - ' . sprintf( __( '%s saved', 'discount-master-for-woocommerce' ), $dmfwc_item['saved'] );

							if ( '' !== $dmfwc_item['alt'] ) {
								$dmfwc_line .= ' (' . $dmfwc_item['alt'] . ')';
							}
						}

						$dmfwc_item_labels[] = $dmfwc_line;
					}

					echo esc_html( implode( ', ', $dmfwc_item_labels ) );
					?>
				</p>
			<?php } ?>

			<?php if ( $dmfwc_discount['exists'] ) { ?>
				<dl class="dmfwc-order-discount-config">

					<?php if ( ! empty( $dmfwc_discount['config']['actions'] ) ) { ?>
						<dt><?php esc_html_e( 'Actions', 'discount-master-for-woocommerce' ); ?></dt>
						<dd>
							<ul>
								<?php foreach ( $dmfwc_discount['config']['actions'] as $dmfwc_action ) { ?>
									<li>
										<span class="dmfwc-order-discount-key"><?php echo esc_html( $dmfwc_action['label'] ); ?></span>
										<?php if ( '' !== $dmfwc_action['value'] ) { ?>
											<span class="dmfwc-order-discount-val"><?php echo esc_html( $dmfwc_action['value'] ); ?></span>
										<?php } ?>
										<?php if ( '' !== $dmfwc_action['target'] ) { ?>
											<span class="dmfwc-order-discount-sub"><?php echo esc_html( $dmfwc_action['target'] ); ?></span>
										<?php } ?>
									</li>
								<?php } ?>
							</ul>
						</dd>
					<?php } ?>

					<?php if ( ! empty( $dmfwc_discount['config']['conditions'] ) ) { ?>
						<dt><?php esc_html_e( 'Conditions', 'discount-master-for-woocommerce' ); ?></dt>
						<dd>
							<ul>
								<?php foreach ( $dmfwc_discount['config']['conditions'] as $dmfwc_condition ) { ?>
									<li>
										<span class="dmfwc-order-discount-key"><?php echo esc_html( $dmfwc_condition['label'] ); ?></span>
										<?php if ( '' !== $dmfwc_condition['value'] ) { ?>
											<span class="dmfwc-order-discount-val"><?php echo esc_html( $dmfwc_condition['value'] ); ?></span>
										<?php } ?>
									</li>
								<?php } ?>
							</ul>
							<span class="dmfwc-order-discount-sub"><?php echo esc_html( $dmfwc_discount['config']['logic'] ); ?></span>
						</dd>
					<?php } ?>

					<?php if ( '' !== $dmfwc_discount['config']['start_date'] || '' !== $dmfwc_discount['config']['end_date'] ) { ?>
						<dt><?php esc_html_e( 'Schedule', 'discount-master-for-woocommerce' ); ?></dt>
						<dd>
							<?php
							$dmfwc_from = ( '' === $dmfwc_discount['config']['start_date'] ) ? __( 'always', 'discount-master-for-woocommerce' ) : $dmfwc_discount['config']['start_date'];
							$dmfwc_to   = ( '' === $dmfwc_discount['config']['end_date'] ) ? __( 'no end', 'discount-master-for-woocommerce' ) : $dmfwc_discount['config']['end_date'];

							printf(
								'<strong>%1$s</strong> %2$s<br /><strong>%3$s</strong> %4$s',
								esc_html_x( 'From', 'start of a discount schedule window', 'discount-master-for-woocommerce' ),
								esc_html( $dmfwc_from ),
								esc_html_x( 'To', 'end of a discount schedule window', 'discount-master-for-woocommerce' ),
								esc_html( $dmfwc_to )
							);
							?>
						</dd>
					<?php } ?>

				</dl>
			<?php } ?>

		</div>
	<?php } ?>

</div>