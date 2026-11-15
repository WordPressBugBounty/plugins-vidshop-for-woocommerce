<?php
/**
 * "VidShop product videos" block.
 *
 * @package vidshop-for-woocommerce
 */

namespace VSFW\Product_Videos;

use VSFW\Interfaces\Settings;

/**
 * Block that shows a product's videos where WooCommerce hooks do not run.
 */
class Product_Block {

	/**
	 * Block name.
	 */
	const NAME = 'vidshop/product-videos';

	/**
	 * Built block folder that holds block.json.
	 */
	const DIR = 'dist/blocks/product-videos';

	/**
	 * Editor script handle WordPress makes from block.json's editorScript.
	 */
	const SCRIPT = 'vidshop-product-videos-editor-script';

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

		add_action( 'init', array( $this, 'register' ) );
	}

	/**
	 * Register the block from its built block.json (assets, attributes and supports live there).
	 *
	 * @return void
	 */
	public function register() {
		if ( ! function_exists( 'register_block_type' ) || ! file_exists( VSFW_PLUGIN_DIR . self::DIR . '/block.json' ) ) {
			return;
		}

		register_block_type( VSFW_PLUGIN_DIR . self::DIR, array( 'render_callback' => array( $this, 'render' ) ) );

		// Core sets the text domain only; point it at the plugin's bundled translations too.
		wp_set_script_translations( self::SCRIPT, 'vidshop-for-woocommerce', VSFW_PLUGIN_DIR . 'languages' );
	}

	/**
	 * Render the block on the frontend.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public function render( $attributes ) {
		$product_id = ! empty( $attributes['productId'] )
			? Video_Lookup::resolve_product_attr( (int) $attributes['productId'] )
			: Video_Lookup::current_product_id();

		if ( ! $product_id ) {
			return '';
		}

		// The block always shows; playback goes through the vsfw_product_videos_display filter like the page.
		$options = Display::resolve( $product_id, Options::get( $this->settings ) );
		$row     = Renderer::row( $product_id, 'block', $options['playback'] );

		if ( '' === $row ) {
			return '';
		}

		return sprintf( '<div %1$s>%2$s</div>', get_block_wrapper_attributes(), $row );
	}
}
