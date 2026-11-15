<?php
/**
 * Registers the "VidShop videos" product editor block.
 *
 * @package vidshop-for-woocommerce
 */

namespace VSFW\Product_Videos\Product_Editor;

/**
 * Block registered through WooCommerce's product editor BlockRegistry.
 */
class Editor_Block {

	/**
	 * Block name, matches dist/product-editor/block.json.
	 */
	const NAME = 'vidshop/product-editor-videos';

	/**
	 * Editor style handle named in block.json.
	 */
	const STYLE = 'vsfw-product-editor-videos';

	/**
	 * Constructor.
	 */
	public function __construct() {
		// After WooCommerce has booted its features on init.
		add_action( 'init', array( $this, 'register' ), 20 );
	}

	/**
	 * Register the block on admin requests while the block product editor is on.
	 *
	 * @return void
	 */
	public function register() {
		$dir = VSFW_PLUGIN_DIR . 'dist/product-editor';

		if ( ! is_admin() || ! Product_Editor_Module::is_active() || ! file_exists( $dir . '/block.json' ) ) {
			return;
		}

		wp_register_style( self::STYLE, VSFW_PLUGIN_URL . 'assets/css/admin/product-editor-videos.css', array(), VSFW_VERSION );

		$block = \Automattic\WooCommerce\Admin\Features\ProductBlockEditor\BlockRegistry::get_instance()->register_block_type_from_metadata( $dir );

		if ( $block && function_exists( 'generate_block_asset_handle' ) ) {
			wp_set_script_translations( generate_block_asset_handle( self::NAME, 'editorScript' ), 'vidshop-for-woocommerce', VSFW_PLUGIN_DIR . 'languages' );
		}
	}
}
