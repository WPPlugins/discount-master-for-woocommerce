<?php
/**
 * Lightweight autoloader for the discount engine classes.
 *
 * Follows the WordPress class-file naming convention: `DMFWC_Condition_Products`
 * resolves to `class-dmfwc-condition-products.php` (and `interface-...` for
 * interfaces). Scoped to `includes/engine/` only, so it never shadows the
 * existing explicitly-required framework classes.
 *
 * @package DMFWC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * SPL autoloader for the `includes/engine/` tree.
 */
final class DMFWC_Autoloader {

	/**
	 * Absolute path to the plugin root, with a trailing slash.
	 *
	 * @var string
	 */
	private string $base_dir;

	/**
	 * Engine subdirectories searched, in order.
	 *
	 * @var string[]
	 */
	private array $search_dirs = [
		'includes/engine/',
		'includes/engine/conditions/',
		'includes/engine/actions/',
	];

	/**
	 * @param string $base_dir Absolute path to the plugin root.
	 */
	public function __construct( string $base_dir ) {
		$this->base_dir = rtrim( $base_dir, '/\\' ) . '/';
	}

	/**
	 * Registers this autoloader with the SPL stack.
	 *
	 * @return void
	 */
	public function register(): void {
		spl_autoload_register( [ $this, 'load' ] );
	}

	/**
	 * Resolves and loads a DMFWC engine class or interface.
	 *
	 * @param string $class_name The fully qualified class name being loaded.
	 *
	 * @return void
	 */
	public function load( string $class_name ): void {
		if ( 0 !== strpos( $class_name, 'DMFWC_' ) ) {
			return;
		}

		$slug       = strtolower( str_replace( '_', '-', $class_name ) );
		$candidates = [ 'class-' . $slug . '.php', 'interface-' . $slug . '.php' ];

		foreach ( $this->search_dirs as $dir ) {
			foreach ( $candidates as $file ) {
				$path = $this->base_dir . $dir . $file;

				if ( is_readable( $path ) ) {
					require_once $path;

					return;
				}
			}
		}
	}
}
