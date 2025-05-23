<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="panel">
	<header class="panel-header">
		<div class="row">
			<div class="col-xs-12">
				<h2><?php esc_html_e( 'Display', 'discount-master-for-woocommerce' ); ?></h2>
			</div>
		</div>
	</header>
	
	<article class="panel-content">
		<p><?php esc_html_e( 'Choose how the discount will be displayed to your customers.', 'discount-master-for-woocommerce' ); ?></p>
		
		<div class="row">
			<?php
			$args = [
				'type'          => 'checkbox',
				'id'            => 'discount_display_on_single_product_pages',
				'name'          => 'discount_display_on_single_product_pages',
				'wrapper_class' => 'col-sm-3 col-xs-12 switch',
				'label'         => __( 'Display on Single product pages', 'discount-master-for-woocommerce' ),
				'value'         => 1,
				'checked'       => true,
			];
			
			DMFWC_Admin::render_field( $args );
			
			$args = [
				'type'          => 'checkbox',
				'id'            => 'discount_display_on_product_archives',
				'name'          => 'discount_display_on_product_archives',
				'wrapper_class' => 'col-sm-3 col-xs-12 switch',
				'label'         => __( 'Display on Product archive pages', 'discount-master-for-woocommerce' ),
				'value'         => 1,
				'checked'       => true,
			];
			
			DMFWC_Admin::render_field( $args );
			
			$args = [
				'type'          => 'checkbox',
				'id'            => 'discount_display_on_cart',
				'name'          => 'discount_display_on_cart',
				'wrapper_class' => 'col-sm-3 col-xs-12 switch',
				'label'         => __( 'Display on Cart page', 'discount-master-for-woocommerce' ),
				'value'         => 1,
				'checked'       => true,
			];
			
			DMFWC_Admin::render_field( $args );
			
			$args = [
				'type'          => 'checkbox',
				'id'            => 'discount_display_on_checkout',
				'name'          => 'discount_display_on_checkout',
				'wrapper_class' => 'col-sm-3 col-xs-12 switch',
				'label'         => __( 'Display on Checkout page', 'discount-master-for-woocommerce' ),
				'value'         => 1,
				'checked'       => true,
			];
			
			DMFWC_Admin::render_field( $args );
			?>
		</div>
	</article>
	
	<footer class="panel-footer">
		<div class="row">
			<div class="col-xs-12 end-xs">
				<div class="form-group">
					<button class="btn btn-secondary btn-prev">
						<?php esc_html_e( 'Previous', 'discount-master-for-woocommerce' ); ?>
					</button>
				</div>
			</div>
		</div>
	</footer>
</section>