<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Provides a discount settings meta box.
 * This file is used to markup the admin-facing aspects of the plugin.
 * @package    DMFWC
 * @subpackage DMFWC/admin/partials
 */
global $post;

$page = isset( $_GET['page'] ) ?? ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$page = sanitize_key( str_replace( 'dmfwc-', '', $page ) );

include( DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/content-dmfwc-header.php' ); ?>

<div id="content">
	<?php include( DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/tabs/content-tab-' . $page . '.php' ); ?>
</div>
<?php include DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/content-dmfwc-footer.php'; ?>
