<?php
/**
 * Elementor preview assets.
 *
 * @package vidshop-for-woocommerce
 */

namespace VSFW\Integrations\Elementor;

use VSFW\Frontend\Video_Feed;

/**
 * Loads the feed bundle and the widget's preview script in the Elementor preview iframe.
 */
class Assets {

	/**
	 * Preview script and style handle.
	 */
	const HANDLE = 'vsfw-elementor-preview';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'elementor/preview/enqueue_scripts', array( $this, 'enqueue_scripts' ) );
		add_action( 'elementor/preview/enqueue_styles', array( $this, 'enqueue_styles' ) );
	}

	/**
	 * Enqueue the feed bundle and the re-mount script, even before any shortcode ran.
	 *
	 * @return void
	 */
	public function enqueue_scripts() {
		Video_Feed::enqueue_assets();

		wp_enqueue_script(
			self::HANDLE,
			VSFW_PLUGIN_URL . 'assets/js/integrations/elementor-preview.js',
			array( 'vsfw-frontend', 'elementor-frontend' ),
			VSFW_VERSION,
			true
		);
	}

	/**
	 * Enqueue the feed styles and the editor placeholder styles.
	 *
	 * @return void
	 */
	public function enqueue_styles() {
		wp_enqueue_style( 'vsfw-frontend' );

		wp_enqueue_style(
			self::HANDLE,
			VSFW_PLUGIN_URL . 'assets/css/integrations/elementor-preview.css',
			array(),
			VSFW_VERSION
		);
	}
}
