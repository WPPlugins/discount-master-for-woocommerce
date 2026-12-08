<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.

// Shop managers reach the Settings tab, but this switch wipes every rule on uninstall, so it is for administrators.
if( !current_user_can( 'manage_options' ) ) {
	return;
}

$delete_data_on_uninstall = get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_delete_data_on_uninstall', 0 );
?>
<div class="dmfwc-setting" data-panel="delete-data-on-uninstall" id="panel-delete-data-on-uninstall">
	<div class="dmfwc-setting-head">
		<?php
		$args = [
			'type'          => 'checkbox',
			'id'            => 'delete_data_on_uninstall',
			'name'          => 'delete_data_on_uninstall',
			'wrapper_class' => 'switch',
			'checked'       => $delete_data_on_uninstall,
			'attributes'    => [
				'data-panel_toggle' => 'true',
				'data-panel_target' => 'delete-data-on-uninstall',
			],
		];

		DMFWC_Admin::render_field( $args );
		?>

		<div class="dmfwc-setting-info">
			<h2 class="m-0" data-panel_toggle="true" data-panel_target="delete-data-on-uninstall"><?php echo esc_html__( 'Delete all data on uninstall', 'discount-master-for-woocommerce' ); ?> <?php
			if( !empty( $delete_data_on_uninstall ) ) {
				?><svg class="dmfwc-icon dmfwc-icon-chevron-up" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m18 15-6-6-6 6" /></svg><?php
			} else {
				?><svg class="dmfwc-icon dmfwc-icon-chevron-down" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6" /></svg><?php
			}
			?></h2>
			<p class="dmfwc-setting-desc"><?php echo esc_html__( 'Off by default, so nothing is lost unless you ask for it. Deactivating never deletes anything - this only runs when the plugin is deleted from the Plugins screen.', 'discount-master-for-woocommerce' ); ?></p>
		</div>
	</div>

	<div class="pwp-form-card-body<?php echo empty( $delete_data_on_uninstall ) ? ' hide' : ''; ?>">
		<div class="row">
			<div class="col-xs-12 animated fadeInUp">
				<div class="pwp-alert pwp-alert-warn"><?php echo esc_html__( 'This cannot be undone. Export your discounts before deleting the plugin if you may want them back.', 'discount-master-for-woocommerce' ); ?></div>

				<p><?php echo esc_html__( 'Deleting the plugin will then remove:', 'discount-master-for-woocommerce' ); ?></p>
				<ul>
					<li><?php echo esc_html__( 'Every discount rule, including trashed ones, and everything saved on them.', 'discount-master-for-woocommerce' ); ?></li>
					<li><?php echo esc_html__( 'Every setting on this screen, and the cached dashboard figures.', 'discount-master-for-woocommerce' ); ?></li>
					<li><?php echo esc_html__( 'The savings recorded against past orders, which is what the dashboard reports are built from.', 'discount-master-for-woocommerce' ); ?></li>
				</ul>

				<p><?php echo esc_html__( 'Your orders themselves are left alone, as is the PRO licence key, so a reinstall only costs you the rules and the reports.', 'discount-master-for-woocommerce' ); ?></p>
			</div>
		</div>
	</div>
</div>
<?php
