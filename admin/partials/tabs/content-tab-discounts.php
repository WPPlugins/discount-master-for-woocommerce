<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}

$tab = sanitize_key( wp_unslash( $_GET['tab'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

if ( 'add-discount' === $tab ) {
	include DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/tabs/content-tab-add-discount.php';
} elseif ( 'edit-discount' === $tab ) {
	include DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/tabs/content-tab-edit-discount.php';
} else {
	include DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/tabs/content-tab-discounts-content.php';
}

