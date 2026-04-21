<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.

$page       = sanitize_key( wp_unslash( $_GET['page'] ?? '' ) );  // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$disabled   = !is_plugin_active( 'woocommerce/woocommerce.php' ) ? ' disabled' : '';
$menu_items = [
	'dashboard' => [
		'icon'   => 'dashicons-dashboard',
		'text'   => __( 'Dashboard', 'discount-master-for-woocommerce' ),
		'link'   => admin_url( 'admin.php?page=dmfwc' ),
		'active' => $page === 'dmfwc' ? 'active' : '',
	],
	'discounts' => [
		'icon'   => 'dashicons-shortcode',
		'text'   => __( 'Discounts', 'discount-master-for-woocommerce' ),
		'link'   => admin_url( 'admin.php?page=dmfwc-discounts' ),
		'active' => $page === 'dmfwc-discounts' ? 'active' : '',
	],
	'settings'  => [
		'icon'   => 'dashicons-admin-settings',
		'text'   => __( 'Settings', 'discount-master-for-woocommerce' ),
		'link'   => admin_url( 'admin.php?page=dmfwc-settings' ),
		'active' => $page === 'dmfwc-settings' ? 'active' : '',
	],
	'tools'     => [
		'icon'   => 'dashicons-admin-tools',
		'text'   => __( 'Tools', 'discount-master-for-woocommerce' ),
		'link'   => admin_url( 'admin.php?page=dmfwc-tools' ),
		'active' => $page === 'dmfwc-tools' ? 'active' : '',
	],
];

$menu_items = apply_filters( 'dmfwc_menu_items', $menu_items );
?>
<header class="main-header">
	<div class="site-logo">
		<img src="<?php echo esc_url( DMFWC::$DMFWC_PLUGIN_DIR_URL . 'admin/img/icon-dmfwc.svg' ); // phpcs:ignore PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage ?>" alt="<?php echo esc_html__( 'Discount Master for Woocommerce logo', 'discount-master-for-woocommerce' ); ?>"/>
	</div>

    <nav>
        <ul>
			<?php
			foreach( $menu_items as $key => $menu_item ) {
				?>
                <li class="<?php echo esc_attr( $menu_item['active'] ); ?>"<?php echo esc_attr( $disabled ); ?>>
                    <a href="<?php echo esc_url( $menu_item['link'] ); ?>">
                        <span class="dashicons <?php echo esc_attr( $menu_item['icon'] ); ?>"></span>
                        <span class="text"><?php echo esc_html( $menu_item['text'] ); ?></span>
                    </a>
                </li>
				<?php
			}
			?>
        </ul>
    </nav>
</header>