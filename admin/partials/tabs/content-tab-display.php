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

		<?php
		/*
		 * Three sections, each a .dmfwc-form-section as on the General tab. A switch that only
		 * means something while another one is on carries .dmfwc-switch-child, which indents it
		 * under its parent; dmfwc-admin.js hides it while the parent is off. Every field keeps
		 * its id and name, so nothing stored has to move.
		 */
		?>
		<div class="dmfwc-form-section">
			<h3 class="dmfwc-form-section-title"><?php esc_html_e( 'Show this discount on', 'discount-master-for-woocommerce' ); ?></h3>

			<p class="pwp-field-desc m-0"><?php esc_html_e( 'Turn a page off to leave this discount out of it.', 'discount-master-for-woocommerce' ); ?></p>

			<div class="row">
				<?php
				$args = [
					'type'          => 'checkbox',
					'id'            => 'discount_display_on_single_product_pages',
					'name'          => 'discount_display_on_single_product_pages',
					'wrapper_class' => 'col-xs-12 switch',
					'label'         => __( 'Single product pages', 'discount-master-for-woocommerce' ),
					'value'         => 1,
					'checked'       => true,
				];

				DMFWC_Admin::render_field( $args );

				$args = [
					'type'          => 'checkbox',
					'id'            => 'discount_display_bulk_table',
					'name'          => 'discount_display_bulk_table',
					'wrapper_class' => 'col-xs-12 switch dmfwc-switch-child dmfwc-bulk-table-field',
					'label'         => __( 'Show the bulk discount table', 'discount-master-for-woocommerce' ),
					'value'         => 1,
					'checked'       => true,
				];

				DMFWC_Admin::render_field( $args );

				$args = [
					'type'          => 'checkbox',
					'id'            => 'discount_display_on_product_archives',
					'name'          => 'discount_display_on_product_archives',
					'wrapper_class' => 'col-xs-12 switch',
					'label'         => __( 'Product archive pages', 'discount-master-for-woocommerce' ),
					'value'         => 1,
					'checked'       => true,
				];

				DMFWC_Admin::render_field( $args );

				$args = [
					'type'          => 'checkbox',
					'id'            => 'discount_display_on_cart',
					'name'          => 'discount_display_on_cart',
					'wrapper_class' => 'col-xs-12 switch',
					'label'         => __( 'Cart page', 'discount-master-for-woocommerce' ),
					'value'         => 1,
					'checked'       => true,
				];

				DMFWC_Admin::render_field( $args );

				$args = [
					'type'          => 'checkbox',
					'id'            => 'discount_display_on_checkout',
					'name'          => 'discount_display_on_checkout',
					'wrapper_class' => 'col-xs-12 switch',
					'label'         => __( 'Checkout page', 'discount-master-for-woocommerce' ),
					'value'         => 1,
					'checked'       => true,
				];

				DMFWC_Admin::render_field( $args );
				?>
			</div>
		</div>

		<div class="dmfwc-form-section">
			<h3 class="dmfwc-form-section-title"><?php esc_html_e( 'Discount row in the cart and orders', 'discount-master-for-woocommerce' ); ?></h3>

			<div class="row">
				<?php
				$args = [
					'type'          => 'checkbox',
					'id'            => 'discount_display_action_as_cart_item_meta',
					'name'          => 'discount_display_action_as_cart_item_meta',
					'wrapper_class' => 'col-xs-12 switch dmfwc-display-scope dmfwc-display-scope-product',
					'label'         => __( 'Show discount action as cart item meta', 'discount-master-for-woocommerce' ),
					'description'   => __( 'Adds a "Discount: ..." row under the product name in the cart, at checkout and in orders. Product-level actions only.', 'discount-master-for-woocommerce' ),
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
					'description'   => __( 'Adds a "Discount: ..." row to the order totals in orders and emails. Cart-level actions only.', 'discount-master-for-woocommerce' ),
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
					'value'         => 1,
					'checked'       => true,
				];

				DMFWC_Admin::render_field( $args );

				$args = [
					'type'          => 'text',
					'id'            => 'discount_display_meta_label',
					'name'          => 'discount_display_meta_label',
					'wrapper_class' => 'col-sm col-xs-12 dmfwc-meta-label-field',
					'label'         => __( 'Label', 'discount-master-for-woocommerce' ),
					'placeholder'   => __( 'Discount', 'discount-master-for-woocommerce' ),
				];

				DMFWC_Admin::render_field( $args );

				$args = [
					'type'          => 'select',
					'id'            => 'discount_display_meta_source',
					'name'          => 'discount_display_meta_source',
					'wrapper_class' => 'col-sm col-xs-12',
					'label'         => __( 'Discount text', 'discount-master-for-woocommerce' ),
					'description'   => __( 'Falls back to the discount action when the source is empty.', 'discount-master-for-woocommerce' ),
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
			</div>
		</div>

		<div class="dmfwc-form-section">
			<h3 class="dmfwc-form-section-title"><?php esc_html_e( 'Spend more message', 'discount-master-for-woocommerce' ); ?></h3>

			<div class="row">
				<?php
				$args = [
					'type'          => 'checkbox',
					'id'            => 'discount_display_spend_more',
					'name'          => 'discount_display_spend_more',
					'wrapper_class' => 'col-xs-12 switch',
					'label'         => __( 'Show a spend more message', 'discount-master-for-woocommerce' ),
					'description'   => __( 'Tells customers in the cart and at checkout how much more to spend, or how many more items to add, to get this discount. Needs a Cart subtotal or Cart quantity condition set to > or >=.', 'discount-master-for-woocommerce' ),
					'value'         => 0,
				];

				DMFWC_Admin::render_field( $args );

				$args = [
					'type'          => 'text',
					'id'            => 'discount_display_spend_more_text',
					'name'          => 'discount_display_spend_more_text',
					'wrapper_class' => 'col-xs-12 dmfwc-switch-child dmfwc-spend-more-text-field',
					'label'         => __( 'Spend more message', 'discount-master-for-woocommerce' ),
					'placeholder'   => DMFWC_Helper::get_spend_more_default_text(),
					/* translators: {amount} and {count} are placeholders the shop types into the message. Keep them as is. */
					'description'   => __( '{amount} is replaced with the amount left to spend, {count} with the number of items left to add. Leave empty to use the default wording.', 'discount-master-for-woocommerce' ),
				];

				DMFWC_Admin::render_field( $args );

				do_action( 'dmfwc_after_fields_spend_more' );
				?>
			</div>
		</div>

		<input type="hidden" name="dmfwc_discount_display_form_submitted" value="1" />
		<input type="hidden" name="dmfwc_discount_display_label_form_submitted" value="1" />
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
