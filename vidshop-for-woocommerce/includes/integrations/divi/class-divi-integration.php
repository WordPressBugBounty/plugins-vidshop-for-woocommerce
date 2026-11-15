<?php
/**
 * Divi integration entry point: the native Divi 5 module and the Divi Builder plugin CSS fix.
 *
 * The module hooks are fired by Divi 5 itself, so they do nothing on Divi 4 or without Divi.
 *
 * @package vidshop-for-woocommerce
 */

namespace VSFW\Integrations\Divi;

/**
 * Wires the Divi 5 module, its builder assets, its preview page and the CSS fix.
 */
class Divi_Integration {

	/**
	 * Constructor.
	 */
	public function __construct() {
		// Any feed inside the Divi Builder plugin; after add-ons (Pro) enqueue their feed styles, so their copies are made too.
		add_action( 'vsfw_enqueue_additional_frontend_assets', array( Builder_Plugin_Styles::class, 'enqueue' ), 100 );
		// Divi 5 only: native module and its builder script.
		add_action( 'divi_module_library_modules_dependency_tree', array( $this, 'register_divi5_module' ) );
		add_action( 'divi_visual_builder_assets_before_enqueue_scripts', array( Divi5_Assets::class, 'enqueue' ) );
		add_action( 'template_redirect', array( $this, 'maybe_render_preview' ), 0 );
	}

	/**
	 * Whether the active Divi is Divi 5.
	 *
	 * @return bool
	 */
	public static function is_divi5() {
		return function_exists( 'et_builder_d5_enabled' ) && et_builder_d5_enabled();
	}

	/**
	 * Add the native Divi 5 module to Divi's module dependency tree.
	 *
	 * @param object $dependency_tree Divi 5 DependencyTree.
	 * @return void
	 */
	public function register_divi5_module( $dependency_tree ) {
		if ( interface_exists( '\ET\Builder\Framework\DependencyManagement\Interfaces\DependencyInterface' ) ) {
			$dependency_tree->add_dependency( new Divi5_Module() );
		}
	}

	/**
	 * Serve the builder's feed preview page, on Divi 5 sites only.
	 *
	 * @return void
	 */
	public function maybe_render_preview() {
		if ( self::is_divi5() ) {
			Preview_Frame::maybe_render();
		}
	}
}
