<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.

/**
 * The plugin page: the brand bar and tab rail, then one panel per tab.
 *
 * Every tab is printed here and only the active one is visible. dmfwc-admin.js shows another panel
 * when its tab is clicked or the address changes to #tab-<key>, with no page load.
 *
 * Expects $panels (tab key => [ 'callback' => callable ]) and $active_tab from
 * DMFWC_Admin::load_plugin_page().
 *
 * @package    DMFWC
 * @subpackage DMFWC/admin/partials
 */

include DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/content-dmfwc-header.php';

// An add-on callback written for the old one-page-per-tab layout still includes the header and
// footer. While the panels print, both do nothing, so the shell is never drawn twice.
$GLOBALS['dmfwc_app_printing_panels'] = true;
?>
<div id="content">
	<?php foreach( $panels as $panel_key => $panel ) { ?>
		<div id="dmfwc-tab-<?php echo esc_attr( $panel_key ); ?>" class="dmfwc-tab-panel" data-dmfwc-tab="<?php echo esc_attr( $panel_key ); ?>"<?php echo $panel_key === $active_tab ? '' : ' hidden'; ?>>
			<?php call_user_func( $panel['callback'] ); ?>
		</div>
	<?php } ?>
</div>
<?php
unset( $GLOBALS['dmfwc_app_printing_panels'] );

include DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/content-dmfwc-footer.php';
?>
