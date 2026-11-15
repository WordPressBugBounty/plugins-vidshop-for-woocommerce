<?php
/**
 * Product page videos module.
 *
 * @package vidshop-for-woocommerce
 */

namespace VSFW\Product_Videos;

use VSFW\Interfaces\Settings;

/**
 * Boots the product page placement, the product edit box and the block.
 */
class Product_Videos_Module {

	/**
	 * Constructor.
	 *
	 * @param Settings $settings Settings service.
	 */
	public function __construct( Settings $settings ) {
		new Product_Block( $settings );
		// Meta and the block product editor also need REST requests.
		new Product_Meta();
		new Product_Editor\Product_Editor_Module( $settings );

		if ( is_admin() ) {
			new Product_Metabox( $settings );
			new Products_List( $settings );
			return;
		}

		new Placement( $settings );
	}
}
