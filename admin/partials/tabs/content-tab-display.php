<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.
?>
<section class="pwp-form-card">
	<header class="pwp-form-card-head">
		<div class="row">
			<div class="col-xs-12">
				<h2><?php esc_html_e( 'Display', 'discount-master-for-woocommerce' ); ?></h2>
			</div>
		</div>
	</header>
	
	<article class="pwp-form-card-body">
		<p><?php esc_html_e( 'Choose how the discount will be displayed to your customers.', 'discount-master-for-woocommerce' ); ?></p>
		
		<div class="row">
			<?php
			$args = [
				'type'          => 'checkbox',
				'id'            => 'discount_display_on_single_product_pages',
				'name'          => 'discount_display_on_single_product_pages',
				'wrapper_class' => 'col-xs-12 switch',
				'label'         => __( 'Display on Single product pages', 'discount-master-for-woocommerce' ),
				'value'         => 1,
				'checked'       => true,
			];
			
			DMFWC_Admin::render_field( $args );
			
			$args = [
				'type'          => 'checkbox',
				'id'            => 'discount_display_on_product_archives',
				'name'          => 'discount_display_on_product_archives',
				'wrapper_class' => 'col-xs-12 switch',
				'label'         => __( 'Display on Product archive pages', 'discount-master-for-woocommerce' ),
				'value'         => 1,
				'checked'       => true,
			];
			
			DMFWC_Admin::render_field( $args );
			
			$args = [
				'type'          => 'checkbox',
				'id'            => 'discount_display_on_cart',
				'name'          => 'discount_display_on_cart',
				'wrapper_class' => 'col-xs-12 switch',
				'label'         => __( 'Display on Cart page', 'discount-master-for-woocommerce' ),
				'value'         => 1,
				'checked'       => true,
			];
			
			DMFWC_Admin::render_field( $args );
			
			$args = [
				'type'          => 'checkbox',
				'id'            => 'discount_display_on_checkout',
				'name'          => 'discount_display_on_checkout',
				'wrapper_class' => 'col-xs-12 switch',
				'label'         => __( 'Display on Checkout page', 'discount-master-for-woocommerce' ),
				'value'         => 1,
				'checked'       => true,
			];

			DMFWC_Admin::render_field( $args );

			$args = [
				'type'          => 'checkbox',
				'id'            => 'discount_display_bulk_table',
				'name'          => 'discount_display_bulk_table',
				'wrapper_class' => 'col-xs-12 switch',
				'label'         => __( 'Show Bulk Discount Table', 'discount-master-for-woocommerce' ),
				'description'   => __( 'Display a pricing table on single product pages showing quantity tiers and their discounts.', 'discount-master-for-woocommerce' ),
				'value'         => 1,
				'checked'       => true,
			];

			DMFWC_Admin::render_field( $args );

			$args = [
				'type'          => 'checkbox',
				'id'            => 'discount_display_action_as_cart_item_meta',
				'name'          => 'discount_display_action_as_cart_item_meta',
				'wrapper_class' => 'col-xs-12 switch dmfwc-display-scope dmfwc-display-scope-product',
				'label'         => __( 'Show discount action as cart item meta', 'discount-master-for-woocommerce' ),
				'description'   => __( 'Adds a "Discount: ..." row beneath the product title in the cart, checkout, Thank You page, emails, and My Account. Only applies when a product-level action is selected (percentage, fixed, tiered, BOGO).', 'discount-master-for-woocommerce' ),
				'value'         => 1,
				'checked'       => true,
			];

			DMFWC_Admin::render_field( $args );

			$args = [
				'type'          => 'checkbox',
				'id'            => 'discount_display_action_as_order_meta',
				'name'          => 'discount_display_action_as_order_meta',
				'wrapper_class' => 'col-xs-12 switch dmfwc-display-scope dmfwc-display-scope-cart',
				'label'         => __( 'Show discount action as order meta', 'discount-master-for-woocommerce' ),
				'description'   => __( 'Adds a "Discount: ..." row to the order totals on the Thank You page, emails, and My Account. Only applies when a cart-level action is selected (subtotal or total, percentage or fixed).', 'discount-master-for-woocommerce' ),
				'value'         => 1,
				'checked'       => true,
			];

			DMFWC_Admin::render_field( $args );

			$args = [
				'type'          => 'checkbox',
				'id'            => 'discount_display_meta_show_label',
				'name'          => 'discount_display_meta_show_label',
				'wrapper_class' => 'col-xs-12 switch',
				'label'         => __( 'Show the label before the discount text', 'discount-master-for-woocommerce' ),
				'description'   => __( 'Turn this off to show only the discount text, with no label in front of it.', 'discount-master-for-woocommerce' ),
				'value'         => 1,
				'checked'       => true,
			];

			DMFWC_Admin::render_field( $args );

			$args = [
				'type'          => 'text',
				'id'            => 'discount_display_meta_label',
				'name'          => 'discount_display_meta_label',
				'wrapper_class' => 'col-xs-12 dmfwc-meta-label-field',
				'label'         => __( 'Label', 'discount-master-for-woocommerce' ),
				'placeholder'   => __( 'Discount', 'discount-master-for-woocommerce' ),
				'description'   => __( 'Leave empty to use the default "Discount" wording.', 'discount-master-for-woocommerce' ),
			];

			DMFWC_Admin::render_field( $args );

			$args = [
				'type'          => 'select',
				'id'            => 'discount_display_meta_source',
				'name'          => 'discount_display_meta_source',
				'wrapper_class' => 'col-xs-12',
				'label'         => __( 'Discount text', 'discount-master-for-woocommerce' ),
				'description'   => __( 'Where the text after the label comes from. If the source you pick is empty, the discount action is used instead.', 'discount-master-for-woocommerce' ),
				'options'       => DMFWC_Helper::get_discount_meta_source_options(),
				'value'         => 'action',
			];

			DMFWC_Admin::render_field( $args );

			$args = [
				'type'          => 'text',
				'id'            => 'discount_display_meta_custom_text',
				'name'          => 'discount_display_meta_custom_text',
				'wrapper_class' => 'col-xs-12 dmfwc-meta-custom-text-field',
				'label'         => __( 'Custom text', 'discount-master-for-woocommerce' ),
				'placeholder'   => __( 'e.g. Summer Sale', 'discount-master-for-woocommerce' ),
			];

			DMFWC_Admin::render_field( $args );
			?>
			<input type="hidden" name="dmfwc_discount_display_form_submitted" value="1" />
			<input type="hidden" name="dmfwc_discount_display_label_form_submitted" value="1" />
		</div>
	</article>
	
	<footer class="pwp-form-card-foot">
		<div class="row">
			<div class="col-xs-12 end-xs">
				<div class="pwp-field-group">
					<button class="pwp-btn pwp-btn-secondary btn-prev">
						<?php esc_html_e( 'Previous', 'discount-master-for-woocommerce' ); ?>
					</button>
				</div>
			</div>
		</div>
	</footer>
</section>