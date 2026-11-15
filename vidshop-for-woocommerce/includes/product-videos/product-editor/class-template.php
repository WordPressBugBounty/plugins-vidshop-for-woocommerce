<?php
/**
 * Adds the "VidShop videos" section to the product form template.
 *
 * @package vidshop-for-woocommerce
 */

namespace VSFW\Product_Videos\Product_Editor;

use VSFW\Interfaces\Settings;
use VSFW\Product_Videos\Display;
use VSFW\Product_Videos\Options;

/**
 * Places the section in the General tab, right after Images.
 */
class Template {

	/**
	 * Ids of the section and the block inside it.
	 */
	const SECTION_ID = 'vsfw-product-videos-section';
	const BLOCK_ID   = 'vsfw-product-videos';

	/**
	 * Block template the section follows.
	 */
	const AFTER_BLOCK = 'product-images-section';

	/**
	 * Settings service.
	 *
	 * @var Settings
	 */
	protected $settings;

	/**
	 * Constructor.
	 *
	 * @param Settings $settings Settings service.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;

		// Fires only while WooCommerce builds the product form, so it costs nothing elsewhere.
		add_action( 'woocommerce_block_template_area_product-form_after_add_block_' . self::AFTER_BLOCK, array( $this, 'add_section' ) );
	}

	/**
	 * Add the section next to the Images section.
	 *
	 * @param object $images_section The Images section (WooCommerce BlockInterface).
	 * @return void
	 */
	public function add_section( $images_section ) {
		if ( ! is_object( $images_section ) || ! method_exists( $images_section, 'get_parent' ) ) {
			return;
		}

		$group = $images_section->get_parent();

		if ( ! $group instanceof \Automattic\WooCommerce\Admin\Features\ProductBlockEditor\ProductTemplates\GroupInterface || $group->get_block( self::SECTION_ID ) ) {
			return;
		}

		$section = $group->add_section(
			array(
				'id'         => self::SECTION_ID,
				'order'      => $images_section->get_order() + 5,
				'attributes' => array(
					'title'       => __( 'VidShop videos', 'vidshop-for-woocommerce' ),
					'description' => __( 'Choose whether and where this product’s videos show on its page, and which ones in what order.', 'vidshop-for-woocommerce' ),
				),
			)
		);

		$section->add_block(
			array(
				'id'         => self::BLOCK_ID,
				'blockName'  => Editor_Block::NAME,
				'order'      => 10,
				'attributes' => array(
					'videosUrl'     => admin_url( 'admin.php?page=vsfw&path=videos' ),
					'settingsUrl'   => Display::settings_url(),
					// Labels name what the product gets, e.g. "Store default (Shown)".
					'displayFields' => Display::fields( Options::get( $this->settings ) ),
				),
			)
		);
	}
}
