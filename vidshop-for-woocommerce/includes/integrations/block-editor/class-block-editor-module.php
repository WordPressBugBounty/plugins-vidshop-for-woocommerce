<?php
/**
 * Block editor integration module.
 *
 * @package vidshop-for-woocommerce
 */

namespace VSFW\Integrations\Block_Editor;

use VSFW\Interfaces\Settings;

/**
 * Boots the "VidShop video feed" block.
 */
class Block_Editor_Module {

	/**
	 * Constructor.
	 *
	 * @param Settings $settings Settings service.
	 */
	public function __construct( Settings $settings ) {
		// The block renders on the front and in REST; the editor assets only act in admin.
		new Feed_Block();

		if ( is_admin() ) {
			new Editor_Assets( $settings );
		}
	}
}
