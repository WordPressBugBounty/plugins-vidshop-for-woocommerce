<?php
/**
 * "VidShop videos" in the WooCommerce block product editor.
 *
 * @package vidshop-for-woocommerce
 */

namespace VSFW\Product_Videos\Product_Editor;

use VSFW\Interfaces\Settings;

/**
 * Boots the product editor section, its block and the videos route.
 *
 * Classic edit screens keep the Product_Metabox box; nothing here runs unless WooCommerce
 * has the block product editor and it is turned on.
 */
class Product_Editor_Module {

	/**
	 * WooCommerce feature id of the block product editor.
	 */
	const FEATURE = 'product_block_editor';

	/**
	 * Constructor.
	 *
	 * @param Settings $settings Settings service.
	 */
	public function __construct( Settings $settings ) {
		new Template( $settings );
		new Editor_Block();
		new Videos_Route();
	}

	/**
	 * Whether this WooCommerce has the block product editor APIs and the editor is on.
	 *
	 * @return bool
	 */
	public static function is_active() {
		$util     = '\Automattic\WooCommerce\Utilities\FeaturesUtil';
		$registry = '\Automattic\WooCommerce\Admin\Features\ProductBlockEditor\BlockRegistry';

		if ( ! class_exists( $util ) || ! class_exists( $registry ) || ! method_exists( $registry, 'register_block_type_from_metadata' ) ) {
			return false;
		}

		return (bool) call_user_func( array( $util, 'feature_is_enabled' ), self::FEATURE );
	}
}
