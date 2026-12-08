<?php
// Exit if accessed directly
if( !defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register all actions and filters for the plugin.
 * Maintain a list of all hooks that are registered throughout
 * the plugin, and register them with the WordPress API. Call the
 * run function to execute the list of actions and filters.
 * @package    DMFWC
 * @subpackage DMFWC/includes
 * @author     PrecisionWP <contact@precisionwp.net>
 */
class DMFWC_Loader {
	protected array $actions;
	protected array $filters;
	protected array $shortcodes;
	
	/**
	 * Initializes the object properties for actions, filters, and shortcodes.
	 * @return void
	 */
	public function __construct() {
		$this->actions    = [];
		$this->filters    = [];
		$this->shortcodes = [];
	}
	
	/**
	 * Add a new action to the collection to be registered with WordPress.
	 * @param string $hook The name of the WordPress action that is being registered.
	 * @param object $component A reference to the instance of the object on which the action is defined.
	 * @param string $callback The name of the function definition on the $component.
	 * @param int    $priority Optional. The priority at which the function should be fired. Default is 10.
	 * @param int    $accepted_args Optional. The number of arguments that should be passed to the $callback. Default is 1.
	 */
	public function add_action( string $hook, object $component, string $callback, int $priority = 10, int $accepted_args = 1 ) {
		$this->actions = $this->add( $this->actions, $hook, $component, $callback, $priority, $accepted_args );
	}
	
	/**
	 * Add a new filter to the collection to be registered with WordPress.
	 * @param string $hook The name of the WordPress filter that is being registered.
	 * @param object $component A reference to the instance of the object on which the filter is defined.
	 * @param string $callback The name of the function definition on the $component.
	 * @param int    $priority Optional. The priority at which the function should be fired. Default is 10.
	 * @param int    $accepted_args Optional. The number of arguments that should be passed to the $callback. Default is 1
	 */
	public function add_filter( string $hook, object $component, string $callback, int $priority = 10, int $accepted_args = 1 ) {
		$this->filters = $this->add( $this->filters, $hook, $component, $callback, $priority, $accepted_args );
	}
	
	/**
	 * Add a new shortcode to the collection to be registered with WordPress
	 * @param string $tag The name of the new shortcode.
	 * @param object $component A reference to the instance of the object on which the shortcode is defined.
	 * @param string $callback The name of the function that defines the shortcode.
	 * @since     1.0.0
	 */
	public function add_shortcode( string $tag, object $component, string $callback ) {
		$this->shortcodes = $this->add( $this->shortcodes, $tag, $component, $callback, 0, 0 );
	}
	
	/**
	 * Adds a new hook configuration to the provided hooks array.
	 * @param array  $hooks The array of existing hooks to which the new hook will be added.
	 * @param string $hook The name of the hook to be registered.
	 * @param object $component The component that owns the callback.
	 * @param string $callback The callback method to be executed when the hook is triggered.
	 * @param int    $priority The priority at which the callback will be triggered.
	 * @param int    $accepted_args The number of arguments that the callback accepts.
	 * @return array The updated array of hooks including the newly added hook.
	 */
	private function add( array $hooks, string $hook, object $component, string $callback, int $priority, int $accepted_args ): array {
		$hooks[] = [
			'hook'          => $hook,
			'component'     => $component,
			'callback'      => $callback,
			'priority'      => $priority,
			'accepted_args' => $accepted_args,
		];
		
		return $hooks;
	}
	
	/**
	 * Registers all hooks, actions, and shortcodes stored in the respective properties.
	 * @return void
	 */
	public function run() {
		foreach( $this->filters as $hook ) {
			add_filter( $hook['hook'], [ $hook['component'], $hook['callback'] ], $hook['priority'], $hook['accepted_args'] );
		}
		
		foreach( $this->actions as $hook ) {
			add_action( $hook['hook'], [ $hook['component'], $hook['callback'] ], $hook['priority'], $hook['accepted_args'] );
		}
		
		foreach( $this->shortcodes as $hook ) {
			add_shortcode( $hook['hook'], [ $hook['component'], $hook['callback'] ] );
		}
	}
}