<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.

$product_feed_manager_activated = get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_product_feed_manager_activated', 0 );

if( !class_exists( 'Rex_Product_Feed' ) && empty( $product_feed_manager_activated ) ) {
	return;
}
?>
<div class="dmfwc-setting" data-panel="product-feed-manager" id="panel-product-feed-manager">
	<div class="dmfwc-setting-head">
		<?php
		$args = [
			'type'          => 'checkbox',
			'id'            => 'product_feed_manager_activated',
			'name'          => 'product_feed_manager_activated',
			'wrapper_class' => 'switch',
			'checked'       => $product_feed_manager_activated,
			'attributes'    => [
				'data-panel_toggle' => 'true',
				'data-panel_target' => 'product-feed-manager',
			],
		];

		DMFWC_Admin::render_field( $args );
		?>

		<div class="dmfwc-setting-info">
			<h2 class="m-0" data-panel_toggle="true" data-panel_target="product-feed-manager"><?php echo esc_html__( 'Discounted prices in Product Feed Manager', 'discount-master-for-woocommerce' ); ?> <?php
			if( !empty( $product_feed_manager_activated ) ) {
				?><svg class="dmfwc-icon dmfwc-icon-chevron-up" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m18 15-6-6-6 6" /></svg><?php
			} else {
				?><svg class="dmfwc-icon dmfwc-icon-chevron-down" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6" /></svg><?php
			}
			?></h2>
			<p class="dmfwc-setting-desc"><?php echo esc_html__( 'Off by default. Turn this on to send your discounted prices to Product Feed Manager for WooCommerce by RexTheme, so shoppers see the same price in the ad as they do on your site.', 'discount-master-for-woocommerce' ); ?></p>
		</div>
	</div>

	<div class="pwp-form-card-body<?php echo empty( $product_feed_manager_activated ) ? ' hide' : ''; ?>">
		<div class="row">
			<div class="col-xs-12 animated fadeInUp">
				<p><?php echo esc_html__( 'Your discounted price is written into the sale price and the current price of every feed Product Feed Manager generates, for every merchant it supports, including Google Shopping, Facebook, Bing and Pinterest. The regular price is left alone, so the feed still shows what the product costs without the discount.', 'discount-master-for-woocommerce' ); ?></p>

				<div class="pwp-alert pwp-alert-warn"><?php echo esc_html__( 'Check your feed includes a Sale Price attribute. Product Feed Manager only writes out the attributes you have mapped, and most of its templates, including Google Shopping, map Regular Price but not Sale Price until you add it. Without that row your feed will not change, because the regular price is left alone by design.', 'discount-master-for-woocommerce' ); ?></div>

				<p><?php echo esc_html__( 'This also adds three options to the attribute list when you build a feed, under the Discount Master heading. Pick one of these when your channel has no sale price of its own, or when you want the discounted figure somewhere else in the feed:', 'discount-master-for-woocommerce' ); ?></p>
				<ul>
					<li><?php echo esc_html__( 'Discount Master - Price gives the price after your discount, or the normal price when no rule applies.', 'discount-master-for-woocommerce' ); ?></li>
					<li><?php echo esc_html__( 'Discount Master - Price Include Tax and Discount Master - Price Exclude Tax give the same figure with tax added or taken off, worked out for the country the feed is built for.', 'discount-master-for-woocommerce' ); ?></li>
				</ul>

				<p><?php echo esc_html__( 'Only discounts that can be worked out from the product on its own are included:', 'discount-master-for-woocommerce' ); ?></p>
				<ul>
					<li><?php echo esc_html__( 'Rules limited by product, category, tag or a start and end date are included.', 'discount-master-for-woocommerce' ); ?></li>
					<li><?php echo esc_html__( 'Rules that depend on the cart, the visitor or the page they arrived from are skipped, because a feed is built with no shopper and no cart to test them against.', 'discount-master-for-woocommerce' ); ?></li>
					<li><?php echo esc_html__( 'Rules hidden on the single product page are skipped, so the feed never advertises a price the landing page does not show.', 'discount-master-for-woocommerce' ); ?></li>
					<li><?php echo esc_html__( 'Buy one get one and quantity based rules only reach the feed if they already apply at a quantity of one.', 'discount-master-for-woocommerce' ); ?></li>
				</ul>

				<p><?php echo esc_html__( 'Products made up of other products are discounted through whichever one the feed took the price from:', 'discount-master-for-woocommerce' ); ?></p>
				<ul>
					<li><?php echo esc_html__( 'Variable products are priced from the variation set as the default, or from the cheapest variation when no default is set, matching the feed.', 'discount-master-for-woocommerce' ); ?></li>
					<li><?php echo esc_html__( 'Grouped products are priced from the cheapest product in the group, matching the feed.', 'discount-master-for-woocommerce' ); ?></li>
					<li><?php echo esc_html__( 'Composite and bundled products are left at their usual feed price, because their price is added up from the parts they are built from rather than taken from any one product.', 'discount-master-for-woocommerce' ); ?></li>
				</ul>

				<div class="pwp-alert pwp-alert-warn"><?php echo esc_html__( 'Feeds only change when they are next generated. Regenerate your feeds after turning this on, then check your merchant account for price warnings.', 'discount-master-for-woocommerce' ); ?></div>
			</div>
		</div>
	</div>
</div>
<?php
