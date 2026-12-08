<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.

// The abilities this box describes all need manage_options, so shop managers would only read about something they cannot use.
if( !current_user_can( 'manage_options' ) ) {
	return;
}

// Information only: no field, no option. The body stays open because there is nothing to switch on.
$connector_name = '';

if( class_exists( 'WP\\MCP\\Core\\McpAdapter' ) ) {
	$connector_name = 'WordPress MCP Adapter';
} elseif( class_exists( 'Meow_MWAI_Core' ) ) {
	$connector_name = 'AI Engine';
}

$allowed_link = [
	'a' => [
		'href'   => [],
		'target' => [],
		'rel'    => [],
	],
];
?>
<div class="dmfwc-setting" data-panel="use-with-claude" id="panel-use-with-claude">
	<div class="dmfwc-setting-head">
		<div class="dmfwc-setting-info">
			<h2 class="m-0"><?php echo esc_html__( 'Use with Claude', 'discount-master-for-woocommerce' ); ?></h2>
			<p class="dmfwc-setting-desc"><?php echo esc_html__( 'Discount Master shares its main actions with AI assistants through the WordPress Abilities API: list, create, update, turn on or off, duplicate and delete rules, read and change settings, and export or import rules as CSV.', 'discount-master-for-woocommerce' ); ?></p>
		</div>
	</div>

	<div class="pwp-form-card-body">
		<div class="row">
			<div class="col-xs-12 animated fadeInUp">
				<?php
				if( !function_exists( 'wp_register_ability' ) ) {
					?>
					<div class="pwp-alert pwp-alert-info"><?php echo esc_html__( 'This needs WordPress 6.9 or later. Update WordPress to use Discount Master with Claude.', 'discount-master-for-woocommerce' ); ?></div>
					<?php
				} else {
					?>
					<p><?php echo esc_html__( 'To connect this site to Claude:', 'discount-master-for-woocommerce' ); ?></p>
					<ol>
						<li>
							<?php
							echo wp_kses(
								sprintf(
									/* translators: 1: link to the AI Engine plugin, 2: link to the WordPress MCP Adapter. */
									__( 'Install a connector plugin, such as %1$s or the %2$s.', 'discount-master-for-woocommerce' ),
									'<a href="' . esc_url( 'https://wordpress.org/plugins/ai-engine/' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'AI Engine', 'discount-master-for-woocommerce' ) . '</a>',
									'<a href="' . esc_url( 'https://github.com/WordPress/mcp-adapter' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'WordPress MCP Adapter', 'discount-master-for-woocommerce' ) . '</a>'
								),
								$allowed_link
							);
							?>
						</li>
						<li><?php echo esc_html__( 'Activate it and turn on its MCP server, following its own instructions.', 'discount-master-for-woocommerce' ); ?></li>
						<li><?php echo esc_html__( 'In Claude, add the MCP server address shown by the connector plugin as a custom connector.', 'discount-master-for-woocommerce' ); ?></li>
					</ol>

					<p><?php echo esc_html__( 'Your site must be reachable on public HTTPS. A local or password-protected site will not work. The connector acts as the user it signs in with, who must be an Administrator, so Claude can do anything these abilities allow.', 'discount-master-for-woocommerce' ); ?></p>

					<?php
					if( '' !== $connector_name ) {
						?>
						<div class="pwp-alert pwp-alert-success">
							<?php
							/* translators: %s: name of the connector plugin, such as AI Engine. */
							echo esc_html( sprintf( __( 'Connector plugin found: %s', 'discount-master-for-woocommerce' ), $connector_name ) );
							?>
						</div>
						<?php
					} else {
						?>
						<div class="pwp-alert pwp-alert-info"><?php echo esc_html__( 'No connector plugin found.', 'discount-master-for-woocommerce' ); ?></div>
						<?php
					}
				}
				?>
			</div>
		</div>
	</div>
</div>
<?php
