<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.

$product_catalog_feed_activated   = get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_product_catalog_feed_activated', 0 );
$product_catalog_feed_price_field = get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_product_catalog_feed_price_field', 'sale_price' );

if( !class_exists( 'WPwoofGenerator' ) && empty( $product_catalog_feed_activated ) ) {
	return;
}
?>
<div class="dmfwc-setting" data-panel="product-catalog-feed" id="panel-product-catalog-feed">
	<div class="dmfwc-setting-head">
		<?php
		$args = [
			'type'          => 'checkbox',
			'id'            => 'product_catalog_feed_activated',
			'name'          => 'product_catalog_feed_activated',
			'wrapper_class' => 'switch',
			'checked'       => $product_catalog_feed_activated,
			'attributes'    => [
				'data-panel_toggle' => 'true',
				'data-panel_target' => 'product-catalog-feed',
			],
		];

		DMFWC_Admin::render_field( $args );
		?>

		<div class="dmfwc-setting-info">
			<h2 class="m-0" data-panel_toggle="true" data-panel_target="product-catalog-feed"><?php echo esc_html__( 'Discounted prices in Product Catalog Feed', 'discount-master-for-woocommerce' ); ?> <?php
			if( !empty( $product_catalog_feed_activated ) ) {
				?><svg class="dmfwc-icon dmfwc-icon-chevron-up" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m18 15-6-6-6 6" /></svg><?php
			} else {
				?><svg class="dmfwc-icon dmfwc-icon-chevron-down" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6" /></svg><?php
			}
			?></h2>
			<p class="dmfwc-setting-desc"><?php echo esc_html__( 'Off by default. Turn this on to send your discounted prices to Product Catalog Feed by PixelYourSite, so shoppers see the same price in the ad as they do on your site.', 'discount-master-for-woocommerce' ); ?></p>
		</div>
	</div>

	<div class="pwp-form-card-body<?php echo empty( $product_catalog_feed_activated ) ? ' hide' : ''; ?>">
		<div class="row">
			<div class="col-xs-12 animated fadeInUp">
				<p><?php echo esc_html__( 'Your discounted price is written into every feed Product Catalog Feed generates, for every provider it supports, including Google Merchant, Facebook, Pinterest and TikTok. Nothing needs remapping in the feed itself, because every feed it builds already carries a price and a sale price for you.', 'discount-master-for-woocommerce' ); ?></p>

				<?php
				$args = [
					'type'        => 'select',
					'id'          => 'product_catalog_feed_price_field',
					'name'        => 'product_catalog_feed_price_field',
					'label'       => esc_html__( 'Write the discounted price into', 'discount-master-for-woocommerce' ),
					'value'       => $product_catalog_feed_price_field,
					'options'     => DMFWC_Product_Feed_Integration::get_price_field_options(),
					'description' => esc_html__( 'Sale price is the usual choice: the feed keeps the full price as the price and puts your discounted price in as the sale price, which is what gives you the crossed out price in Google and Facebook. Price puts the discounted figure in as the only price and leaves no sale price at all, so the ad shows one plain price with no sale badge.', 'discount-master-for-woocommerce' ),
				];

				DMFWC_Admin::render_field( $args );
				?>

				<p><?php echo esc_html__( 'A product you discount here is sent with no sale dates attached, so an old or upcoming sale schedule left on the product can no longer knock your discounted price back out of the feed.', 'discount-master-for-woocommerce' ); ?></p>

				<p><?php echo esc_html__( 'Only discounts that can be worked out from the product on its own are included:', 'discount-master-for-woocommerce' ); ?></p>
				<ul>
					<li><?php echo esc_html__( 'Rules limited by product, category, tag or a start and end date are included.', 'discount-master-for-woocommerce' ); ?></li>
					<li><?php echo esc_html__( 'Rules that depend on the cart, the visitor or the page they arrived from are skipped, because a feed is built with no shopper and no cart to test them against.', 'discount-master-for-woocommerce' ); ?></li>
					<li><?php echo esc_html__( 'Rules hidden on the single product page are skipped, so the feed never advertises a price the landing page does not show.', 'discount-master-for-woocommerce' ); ?></li>
					<li><?php echo esc_html__( 'Buy one get one and quantity based rules only reach the feed if they already apply at a quantity of one.', 'discount-master-for-woocommerce' ); ?></li>
				</ul>

				<div class="pwp-alert pwp-alert-warn"><?php echo esc_html__( 'Feeds only change when they are next generated. Regenerate your feeds after turning this on, then check your merchant account for price warnings.', 'discount-master-for-woocommerce' ); ?></div>
			</div>
		</div>
	</div>
</div>
<?php
