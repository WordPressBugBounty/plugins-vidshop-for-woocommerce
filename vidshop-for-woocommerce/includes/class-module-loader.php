<?php
/**
 * Module Loader for VidShop for WooCommerce.
 *
 * @package vidshop-for-woocommerce
 */

namespace VSFW;

use VSFW\Traits\Singleton;
use VSFW\Admin\Admin_Loader;
use VSFW\Database\Database_Module;
use VSFW\REST_API\REST_API_Module;
use VSFW\Frontend\Frontend_Loader;
use VSFW\AI\Ai_Module;
use VSFW\Abilities\Abilities_Module;
use VSFW\Services\Order_Attribution;
use VSFW\Bridge\Bridge_Module;
use VSFW\Product_Videos\Product_Videos_Module;
use VSFW\Services\Page_Cache;

/**
 * Module loader for managing application modules/loaders (not services).
 */
class Module_Loader {
	use Singleton;

	/**
	 * Service container instance.
	 *
	 * @var Service_Container
	 */
	private $container;

	/**
	 * Dependency resolver instance.
	 *
	 * @var Dependency_Resolver
	 */
	private $resolver;

	/**
	 * Loaded modules.
	 *
	 * @var array
	 */
	private $modules = array();

	/**
	 * Module definitions.
	 *
	 * @var array
	 */
	private $module_definitions = array();

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->container = Service_Container::instance();
		$this->resolver  = new Dependency_Resolver( $this->container );
		$this->register_default_modules();
	}

	/**
	 * Register a module.
	 *
	 * @param string $name Module name.
	 * @param string $class Module class.
	 * @param array  $conditions Conditions for loading (e.g., ['admin' => true]).
	 * @param bool   $singleton Whether to treat as singleton.
	 */
	public function register_module( $name, $class, $conditions = array(), $singleton = true ) {
		$this->module_definitions[ $name ] = array(
			'class'      => $class,
			'conditions' => $conditions,
			'singleton'  => $singleton,
		);
	}

	/**
	 * Load a module with dependency injection.
	 *
	 * @param string $name Module name.
	 * @return mixed Module instance.
	 * @throws \Exception If module not found.
	 */
	public function load_module( $name ) {
		if ( ! isset( $this->module_definitions[ $name ] ) ) {
			throw new \Exception( "Module '{$name}' not found." );
		}

		$definition = $this->module_definitions[ $name ];

		// Return existing instance if singleton
		if ( $definition['singleton'] && isset( $this->modules[ $name ] ) ) {
			return $this->modules[ $name ];
		}

		// Check conditions
		if ( ! $this->check_conditions( $definition['conditions'] ) ) {
			return null;
		}

		// Resolve dependencies and create instance
		$dependencies = $this->resolver->resolve_dependencies( $definition['class'] );
		$reflection   = new \ReflectionClass( $definition['class'] );
		$instance     = $reflection->newInstanceArgs( $dependencies );

		// Store instance if singleton
		if ( $definition['singleton'] ) {
			$this->modules[ $name ] = $instance;
		}

		return $instance;
	}

	/**
	 * Load all registered modules.
	 */
	public function load_all_modules() {
		foreach ( $this->module_definitions as $name => $definition ) {
			$this->load_module( $name );
		}
	}

	/**
	 * Check if a module is loaded.
	 *
	 * @param string $name Module name.
	 * @return bool
	 */
	public function is_loaded( $name ) {
		return isset( $this->modules[ $name ] );
	}

	/**
	 * Get a loaded module.
	 *
	 * @param string $name Module name.
	 * @return mixed|null Module instance or null if not loaded.
	 */
	public function get_module( $name ) {
		return isset( $this->modules[ $name ] ) ? $this->modules[ $name ] : null;
	}



	/**
	 * Check if conditions are met for loading a module.
	 *
	 * @param array $conditions Conditions to check.
	 * @return bool
	 */
	private function check_conditions( $conditions ) {
		foreach ( $conditions as $condition => $value ) {
			switch ( $condition ) {
				case 'admin':
					if ( $value && ! is_admin() ) {
						return false;
					}
					if ( ! $value && is_admin() ) {
						return false;
					}
					break;
				case 'frontend':
					if ( $value && is_admin() ) {
						return false;
					}
					if ( ! $value && ! is_admin() ) {
						return false;
					}
					break;
				case 'ajax':
					if ( $value && ! wp_doing_ajax() ) {
						return false;
					}
					if ( ! $value && wp_doing_ajax() ) {
						return false;
					}
					break;
				case 'cron':
					if ( $value && ! wp_doing_cron() ) {
						return false;
					}
					if ( ! $value && wp_doing_cron() ) {
						return false;
					}
					break;
			}
		}

		return true;
	}

	/**
	 * Register default modules.
	 */
	private function register_default_modules() {
		$this->register_module( 'admin_loader', Admin_Loader::class, array( 'admin' => true ), true );
		$this->register_module( 'database', Database_Module::class, array(), true );
		$this->register_module( 'rest_api', REST_API_Module::class, array(), true );
		$this->register_module( 'frontend_loader', Frontend_Loader::class, array( 'frontend' => true ), true );
		// Block and edit box need admin and REST requests too, so no conditions.
		$this->register_module( 'product_videos', Product_Videos_Module::class, array(), true );
		$this->register_module( 'ai', Ai_Module::class, array(), true );
		// No conditions: abilities must exist on REST, WP-CLI and MCP requests alike, and is_admin()
		// is false for all three.
		$this->register_module( 'abilities', Abilities_Module::class, array(), true );
		// Attribution captures on every request — the widget's add-to-cart, the cart pipeline and
		// the checkout hooks all live outside admin — so it is not condition-gated.
		$this->register_module( 'order_attribution', Order_Attribution::class, array(), true );
		// Feature counters for the opt-in usage report, which also runs from cron.
		$this->register_module( 'bridge', Bridge_Module::class, array(), true );
		// Page cache purge after saves; admin, REST and cron alike.
		$this->register_module( 'page_cache', Page_Cache::class, array(), true );
		// "VidShop video feed" block; renders on the front and REST, editor assets in admin.
		$this->register_module( 'block_editor', Integrations\Block_Editor\Block_Editor_Module::class, array(), true );
		// Elementor widget; boots only when Elementor is loaded.
		$this->register_module( 'elementor', Integrations\Elementor\Elementor_Module::class, array(), true );
		// Divi 5 module (its hooks fire only on Divi 5) and the Divi Builder plugin CSS fix.
		$this->register_module( 'divi', Integrations\Divi\Divi_Integration::class, array(), true );

		// Allow developers to register modules.
		do_action( 'svfw_register_modules', $this );
	}
}
