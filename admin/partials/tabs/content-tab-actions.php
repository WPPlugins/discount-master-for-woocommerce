<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="panel">
	<header class="panel-header">
		<div class="row end-xs bottom-xs animated fadeInUp">
			<div class="col-sm-9 col-xs-12 start-xs">
				<h2><?php esc_html_e( 'Actions', 'discount-master-for-woocommerce' ); ?></h2>
				
				<p class="description"><?php esc_html_e( 'Select the actions you want to make when the discount is applied.', 'discount-master-for-woocommerce' ); ?></p>
			</div>
			
			<div class="col-sm-3 col-xs-12 m-t-xs-20 start-xs end-sm">
				<div class="form-group">
					<button type="button" class="btn btn-primary repeater-add">
						<?php esc_html_e( 'Add action', 'discount-master-for-woocommerce' ); ?>
						<span class="dashicons dashicons-plus-alt"></span>
					</button>
				</div>
			</div>
		</div>
	</header>
	
	<article class="panel-content">
		<div class="row dmfwc-repeater">
			<div class="col-xs-12">
				<div class="row reverse-xs animated fadeInUp dmfwc-repeater-template">
					<div class="col-sm-11 col-xs-12 p-r-xs-0 p-l-xs-0">
						<div class="row">
							<?php
							do_action( 'dmfwc_before_fields_actions' );
							
							$args = [
								'type'          => 'select',
								'name'          => 'discount_actions[]',
								'wrapper_class' => 'col-sm-6 col-xs-12',
								'class'         => 'repeater-static',
								'label'         => __( 'Discount action', 'discount-master-for-woocommerce' ),
								'options'       => [
									'product'  => [
										'label'   => __( 'Product', 'discount-master-for-woocommerce' ),
										'options' => [
											'product-percentage' => [
												'name' => __( 'Percentage off product price', 'discount-master-for-woocommerce' ),
											],
											'product-fixed'      => [
												'name' => __( 'Fixed amount off product price', 'discount-master-for-woocommerce' ),
											],
										],
									],
									'cart'     => [
										'label'   => __( 'Cart', 'discount-master-for-woocommerce' ),
										'options' => [
											'cart-percentage-subtotal' => [
												'name' => __( 'Percentage off cart subtotal', 'discount-master-for-woocommerce' ),
											],
											'cart-fixed-subtotal'      => [
												'name' => __( 'Fixed amount off cart subtotal', 'discount-master-for-woocommerce' ),
											],
											'cart-percentage-total'    => [
												'name' => __( 'Percentage off cart total', 'discount-master-for-woocommerce' ),
											],
											'cart-fixed-total'         => [
												'name' => __( 'Fixed amount off cart total', 'discount-master-for-woocommerce' ),
											],
										],
									],
									'shipping' => [
										'label'   => __( 'Shipping', 'discount-master-for-woocommerce' ),
										'options' => [
											'shipping-percentage' => [
												'name'     => __( 'Percentage off shipping cost', 'discount-master-for-woocommerce' ),
												'disabled' => true,
											],
											'shipping-fixed'      => [
												'name'     => __( 'Fixed amount off shipping cost', 'discount-master-for-woocommerce' ),
												'disabled' => true,
											],
										],
									],
									'coupons'  => [
										'label'   => __( 'Coupons', 'discount-master-for-woocommerce' ),
										'options' => [
											'apply-coupon' => [
												'name'     => __( 'Apply coupon(s)', 'discount-master-for-woocommerce' ),
												'disabled' => true,
											],
										],
									],
									'gifts'    => [
										'label'   => __( 'Free gift(s)', 'discount-master-for-woocommerce' ),
										'options' => [
											'free-gifts' => [
												'name'     => __( 'Give free gift(s)', 'discount-master-for-woocommerce' ),
												'disabled' => true,
											],
										],
									],
								],
								'description'   => __( 'Select the action to apply', 'discount-master-for-woocommerce' ),
							];
							
							DMFWC_Admin::render_field( $args );
							
							$args = [
								'type'          => 'text',
								'name'          => 'discount_actions_amount[]',
								'wrapper_class' => 'col-sm-6 col-xs-12',
								'class'         => 'only-numeric repeater-static',
								'label'         => __( 'Discount amount', 'discount-master-for-woocommerce' ),
								'value'         => $post_meta[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_amount' ][0] ?? '',
								'attributes'    => [
									'inputmode' => 'decimal',
								],
								'description'   => __( 'Enter the discount amount', 'discount-master-for-woocommerce' ),
							];
							
							DMFWC_Admin::render_field( $args );
							
							$args = [
								'type'               => 'search',
								'name'               => 'discount_actions_products[]',
								'wrapper_class'      => 'col-xs-12 hide',
								'label'              => __( 'Products', 'discount-master-for-woocommerce' ),
								'attributes'         => [
									'data-callback' => 'search',
									'data-search'   => 'products',
									'data-delay'    => '500',
									'data-multiple' => 'true',
									'data-security' => wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_get_products' ),
								],
								'description'        => __( 'Apply discount to any of the selected products.', 'discount-master-for-woocommerce' ),
								'show_all_results'   => true,
								'select_all_results' => true,
							];
							
							DMFWC_Admin::render_field( $args );
							
							do_action( 'dmfwc_after_fields_actions' );
							?>
						</div>
					</div>
					
					<div class="col-sm-1 col-xs-12 p-r-xs-0 p-l-xs-0">
						<div class="btn-group flex-direction-column">
							<button type="button" class="btn btn-primary btn-small repeater-remove">
								<span class="dashicons dashicons-no-alt"></span>
							</button>
							
							<button type="button" class="btn btn-secondary btn-small repeater-clone">
								<span class="dashicons dashicons-admin-page"></span>
							</button>
							
							<button type="button" class="btn btn-secondary btn-small repeater-move">
								<span class="dashicons dashicons-move"></span>
							</button>
						</div>
					</div>
				</div>
				
				<div class="dmfwc-repeater-items" id="items"></div>
			</div>
		</div>
	</article>
	
	<footer class="panel-footer">
		<div class="row animated fadeInUp">
			<div class="col-xs-12 end-xs">
				<div class="form-group">
					<div class="btn-group">
						<button class="btn btn-secondary btn-prev">
							<?php esc_html_e( 'Previous', 'discount-master-for-woocommerce' ); ?>
						</button>
						
						<button class="btn btn-primary btn-next">
							<?php esc_html_e( 'Next', 'discount-master-for-woocommerce' ); ?>
						</button>
					</div>
				</div>
			</div>
		</div>
	</footer>
</section>