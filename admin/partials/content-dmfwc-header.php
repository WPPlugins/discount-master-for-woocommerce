<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.

if( !empty( $GLOBALS['dmfwc_app_printing_panels'] ) ) {
	return; // An old-style add-on panel asking for the header: the page prints its own.
}

/**
 * Opens the PrecisionWP app shell and renders the brand bar + tab rail.
 *
 * This partial OPENS the .pwp-app wrapper; admin/partials/content-dmfwc-footer.php
 * closes it. Only admin/partials/content-dmfwc-app.php includes the pair: the plugin is
 * one admin page and every tab is a panel inside it, reached through #tab-<key>.
 *
 * @package    DMFWC
 * @subpackage DMFWC/admin/partials
 */

$disabled      = !is_plugin_active( 'woocommerce/woocommerce.php' ) ? ' disabled' : '';
$is_pro_active = is_plugin_active( 'discount-master-for-woocommerce-pro/dmfwc-pro.php' );



$tab_base         = admin_url( 'admin.php?page=' . DMFWC::$DMFWC_PLUGIN_SLUG );
$dmfwc_theme      = DMFWC_Admin::get_admin_theme();
$dmfwc_theme_attr = ( 'auto' === $dmfwc_theme ) ? '' : $dmfwc_theme;

// Lucide-style stroke SVGs - inlined so no external font dependency.



$svg_open  = '<svg class="dmfwc-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">';
$svg_close = '</svg>';

$menu_items = [
	'dashboard' => [
		'icon'   => $svg_open . '<path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"/><path d="M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>' . $svg_close,
		'text'   => __( 'Dashboard', 'discount-master-for-woocommerce' ),
		'link'   => $tab_base . '#tab-dashboard',
		'active' => '',
	],
	'discounts' => [
		'icon'   => $svg_open . '<path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"/>' . $svg_close,
		'text'   => __( 'Discounts', 'discount-master-for-woocommerce' ),
		'link'   => $tab_base . '#tab-discounts',
		'active' => '',
	],
	'settings'  => [
		'icon'   => $svg_open . '<path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/>' . $svg_close,
		'text'   => __( 'Settings', 'discount-master-for-woocommerce' ),
		'link'   => $tab_base . '#tab-settings',
		'active' => '',
	],
	'tools'     => [
		'icon'   => $svg_open . '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>' . $svg_close,
		'text'   => __( 'Tools', 'discount-master-for-woocommerce' ),
		'link'   => $tab_base . '#tab-tools',
		'active' => '',
	],
	'license'   => [
		'icon'   => $svg_open . '<circle cx="7.5" cy="15.5" r="5.5"/><path d="m21 2-9.6 9.6"/><path d="m15.5 7.5 3 3L22 8l-3-3"/>' . $svg_close,
		'text'   => __( 'License', 'discount-master-for-woocommerce' ),
		'link'   => $tab_base . '#tab-license',
		'active' => '',
	],
];

$menu_items = apply_filters( 'dmfwc_menu_items', $menu_items );


$app_classes = apply_filters( 'dmfwc_app_wrapper_classes', [ 'dmfwc-admin-page', 'pwp-app' ] );
?>
<section class="<?php echo esc_attr( implode( ' ', $app_classes ) ); ?>" data-theme="<?php echo esc_attr( $dmfwc_theme_attr ); ?>">
	<?php DMFWC_Review_Request::maybe_show_notice(); ?>

	<header class="pwp-header">
		<div class="pwp-brand">
			<img src="<?php echo esc_url( DMFWC::$DMFWC_PLUGIN_DIR_URL . 'admin/img/icon-dmfwc.png' ); // phpcs:ignore PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage ?>" alt="<?php echo esc_attr__( 'Discount Master for Woocommerce logo', 'discount-master-for-woocommerce' ); ?>" width="70" height="70"/>
			<span class="pwp-brand-name"><?php echo esc_html__( 'Discount Master', 'discount-master-for-woocommerce' ); ?></span>
			<span class="pwp-version">v<?php echo esc_html( DMFWC::$DMFWC_PLUGIN_VERSION ); ?></span>
		</div>

		<div class="pwp-header-actions">
			<button type="button" id="dmfwc-theme-toggle" class="pwp-theme-toggle" aria-label="<?php esc_attr_e( 'Toggle light / dark theme', 'discount-master-for-woocommerce' ); ?>" title="<?php esc_attr_e( 'Toggle light / dark theme', 'discount-master-for-woocommerce' ); ?>">
				<svg class="pwp-theme-icon-sun" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
					<circle cx="12" cy="12" r="4"/>
					<line x1="12" y1="2" x2="12" y2="5"/>
					<line x1="12" y1="19" x2="12" y2="22"/>
					<line x1="2" y1="12" x2="5" y2="12"/>
					<line x1="19" y1="12" x2="22" y2="12"/>
					<line x1="4.9" y1="4.9" x2="7" y2="7"/>
					<line x1="17" y1="17" x2="19.1" y2="19.1"/>
					<line x1="4.9" y1="19.1" x2="7" y2="17"/>
					<line x1="17" y1="7" x2="19.1" y2="4.9"/>
				</svg>
				<svg class="pwp-theme-icon-moon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
					<path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
				</svg>
			</button>
			<?php if( $is_pro_active ) { ?>
				<span class="pwp-badge pwp-badge-success">
					<span class="pwp-pulse" aria-hidden="true"></span>
					<?php esc_html_e( 'Pro Active', 'discount-master-for-woocommerce' ); ?>
				</span>
			<?php } else { ?>
				<a href="https://precisionwp.net/product/discount-master-for-woocommerce/" target="_blank" rel="noopener" class="pwp-badge pwp-badge-muted" title="<?php esc_attr_e( 'Upgrade to Discount Master Pro', 'discount-master-for-woocommerce' ); ?>">
					<span class="pwp-dot" aria-hidden="true"></span>
					<?php esc_html_e( 'Free', 'discount-master-for-woocommerce' ); ?>
				</a>
			<?php } ?>
		</div>
	</header>

	<nav class="pwp-tabs">
		<?php
		foreach( $menu_items as $key => $menu_item ) {
			// An item with no panel (an external link, another admin screen) is a plain link; a panel the user may not open is left out.
			if( !isset( $panels[ $key ] ) ) {
				if( isset( $menu_item['link'] ) && '' !== $menu_item['link'] && false === strpos( (string) $menu_item['link'], 'page=' . DMFWC::$DMFWC_PLUGIN_SLUG . '-' ) && false === strpos( (string) $menu_item['link'], 'page=' . DMFWC::$DMFWC_PLUGIN_SLUG . '#tab-' ) && !in_array( $key, [ 'dashboard', 'discounts', 'settings', 'tools', 'license' ], true ) ) {
					?>
					<a href="<?php echo esc_url( $menu_item['link'] ); ?>" class="pwp-tab <?php echo esc_attr( trim( $disabled ) ); ?>">
						<?php echo $menu_item['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?>
						<span class="text"><?php echo esc_html( $menu_item['text'] ); ?></span>
					</a>
					<?php
				}
				continue;
			}
			?>
			<a href="<?php echo esc_url( $tab_base . '#tab-' . $key ); ?>" class="pwp-tab <?php echo esc_attr( trim( ( $key === $active_tab ? 'active ' : '' ) . $disabled ) ); ?>" data-dmfwc-tab="<?php echo esc_attr( $key ); ?>">
				<?php echo $menu_item['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?>
				<span class="text"><?php echo esc_html( $menu_item['text'] ); ?></span>
			</a>
			<?php
		}
		?>
	</nav>