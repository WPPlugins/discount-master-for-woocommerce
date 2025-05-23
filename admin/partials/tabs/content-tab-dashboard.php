<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}

include( DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/content-dmfwc-header.php' );
?>
<div id="content">
	<header class="page-header m-b-30">
		<div class="row bottom-xs">
			<div class="col-xs-12 animated fadeInUp">
				<h1 class="m-0"><?php esc_html_e( 'Dashboard', 'discount-master-for-woocommerce' ); ?></h1>
			</div>
		</div>
		<?php
		if( !is_plugin_active( 'woocommerce/woocommerce.php' ) ) {
			?>
			<div class="row">
				<div class="col-xs-12 m-t-10 animated fadeInUp">
					<div class="alert alert-danger animated fadeInUp">
						<?php esc_html_e( 'WooCommerce is not active. Please activate WooCommerce in order to use Discounts Master for Woocommerce.', 'discount-master-for-woocommerce' ); ?>
					</div>
				</div>
			</div>
			<?php
		}
		?>
	</header>
	
	<div class="container-fluid">
		<div class="row">
			<div class="col-md-8 col-xs-12 animated fadeInUp" id="col-getting-started">
				<div class="panel">
					<header class="panel-header">
						<h2 class="m-0"><?php esc_html_e( 'Discount Master for Woocommerce', 'discount-master-for-woocommerce' ); ?></h2>
					</header>
					
					<div class="panel-content">
						<h3><?php esc_html_e( "Slash Through Prices and Boost Sales with Discounts Master for Woocommerce", 'discount-master-for-woocommerce' ); ?></h3>
						
						<p><?php esc_html_e( "Effortlessly create powerful discounts and watch your WooCommerce store conversions soar. Discounts Master for Woocommerce empowers you to design strategic promotions that entice customers, clear inventory, and maximize your profits.", 'discount-master-for-woocommerce' ); ?></p>
						
						<p class="m-t-20"><strong><?php esc_html_e( 'Unleash the Deal-Making Power of Discounts Master for Woocommerce:', 'discount-master-for-woocommerce' ); ?></strong></p>
						
						<ul>
							<li>
								<?php
								/* translators: %1$s and %2$s are placeholders for the strong tag. */
								$translated = __( '%1$s🔢 Percentage Discounts:%2$s Offer customers enticing savings with a specific percentage off a product\'s price. Perfect for seasonal sales or limited-time promotions.', 'discount-master-for-woocommerce' );
								
								echo wp_kses_post( sprintf( $translated, '<strong>', '</strong>' ) );
								?>
							</li>
							<li>
								<?php
								/* translators: %1$s and %2$s are placeholders for the strong tag. */
								$translated = __( '%1$s💵 Fixed Amount Discounts:%2$s Reduce the price of a product by a set value, ideal for highlighting specific items or attracting budget-conscious shoppers.', 'discount-master-for-woocommerce' );
								
								echo wp_kses_post( sprintf( $translated, '<strong>', '</strong>' ) );
								?>
							</li>
							<li>
								<?php
								/* translators: %1$s and %2$s are placeholders for the strong tag. */
								$translated = __( '%1$s🛍️ Buy One Get One (BOGO):%2$s Encourage customers to buy more with BOGO deals, where they can get a free or discounted product when purchasing another.', 'discount-master-for-woocommerce' );
								
								echo wp_kses_post( sprintf( $translated, '<strong>', '</strong>' ) );
								?>
							</li>
							<li>
								<?php
								/* translators: %1$s and %2$s are placeholders for the strong tag. */
								$translated = __( '%1$s🚚 Free Shipping Frenzy:%2$s Incentivize purchases and increase average order value by offering free shipping on orders that meet a minimum spend requirement.', 'discount-master-for-woocommerce' );
								
								echo wp_kses_post( sprintf( $translated, '<strong>', '</strong>' ) );
								?>
							</li>
							<li>
								<?php
								/* translators: %1$s and %2$s are placeholders for the strong tag. */
								$translated = __( '%1$s🛒 Category-Wide Savings:%2$s Apply discounts to all products within a chosen category. Great for category-specific sales or promoting new product lines.', 'discount-master-for-woocommerce' );
								
								echo wp_kses_post( sprintf( $translated, '<strong>', '</strong>' ) );
								?>
							</li>
							<li>
								<?php
								/* translators: %1$s and %2$s are placeholders for the strong tag. */
								$translated = __( '%1$s🛍️ Product-Specific Discounts:%2$s Create targeted discounts for specific products in your store. Useful for highlighting special offers or clearing out excess inventory.', 'discount-master-for-woocommerce' );
								
								echo wp_kses_post( sprintf( $translated, '<strong>', '</strong>' ) );
								?>
							</li>
							<li>
								<?php
								/* translators: %1$s and %2$s are placeholders for the strong tag. */
								$translated = __( '%1$s🛒 Cart Subtotal Magic:%2$s Discounts Master for Woocommerce lets you reward customers for spending more by offering discounts based on their cart total. A fantastic way to encourage larger purchases and boost your bottom line.', 'discount-master-for-woocommerce' );
								
								echo wp_kses_post( sprintf( $translated, '<strong>', '</strong>' ) );
								?>
							</li>
						</ul>
						
						<button class="btn btn-primary">
							<a href="https://precisionwp.net/product/dmfwc-pro" target="_blank"><?php esc_html_e( 'Get Discount Master for Woocommerce Pro', 'discount-master-for-woocommerce' ); ?></a>
						</button>
					</div>
				</div>
			</div>
			
			<div class="col-md-4 col-xs-12 animated fadeInUp">
				<div class="row">
					<div class="col-md-12 col-xs-12 animated fadeInUp" id="col-help-and-support">
						<div class="panel">
							<header class="panel-header">
								<h2 class="m-0"><?php esc_html_e( 'Help & Support', 'discount-master-for-woocommerce' ); ?></h2>
							</header>
							
							<div class="panel-content">
								<ul class="icons-list">
									<li>
										<span class="dashicons icon">📚</span>
										
										<a href="https://precisionwp.net/documentation/dmfwc-pro/" target="_blank">
											<?php esc_html_e( 'Documentation', 'discount-master-for-woocommerce' ); ?>
										</a>
									</li>
									
									<li>
										<span class="dashicons icon">🔄</span>
										
										<a href="https://precisionwp.net/documentation/dmfwc-pro/changelog" target="_blank">
											<?php esc_html_e( 'Changelog', 'discount-master-for-woocommerce' ); ?>
										</a>
									</li>
									
									<li>
										<span class="dashicons">🆘</span>
										
										<a href="https://precisionwp.net/product/dmfwc-pro/#support" target="_blank">
											<?php esc_html_e( 'Support', 'discount-master-for-woocommerce' ); ?>
										</a>
									</li>
								</ul>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>