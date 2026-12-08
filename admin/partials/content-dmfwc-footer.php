<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Closes the PrecisionWP app shell opened by content-dmfwc-header.php.
 *
 * Every entry point that includes content-dmfwc-header.php must include this
 * file last, otherwise the .pwp-app <section> is left unclosed and the theme
 * scope leaks into the rest of wp-admin.
 *
 * @package    DMFWC
 * @subpackage DMFWC/admin/partials
 */

if( !empty( $GLOBALS['dmfwc_app_printing_panels'] ) ) {
	return; // An old-style add-on panel asking for the footer: the page prints its own.
}
?>
</section>
