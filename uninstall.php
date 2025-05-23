<?php
/**
 * Fired when the plugin is uninstalled.
 * @since      1.0.0
 * @package    DMFWC
 * @subpackage DMFWC/includes
 * @author     PrecisionWP <contact@precisionwp.net>
 */
// If uninstall not called from WordPress, then exit.
if( !defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}