<?php
/**
 * Divi 5 Visual Builder script for the native vsfw/feed module.
 *
 * @package vidshop-for-woocommerce
 */

namespace VSFW\Integrations\Divi;

use VSFW\Integrations\Feed_Choices;

/**
 * Registers the builder script and its data with Divi 5's package build manager.
 */
class Divi5_Assets {

	/**
	 * Script name; Divi prints its data as window.VsfwDivi5BuilderData.
	 */
	const HANDLE = 'vsfw-divi5-builder';

	/**
	 * Register the script and styles for the builder's app window.
	 *
	 * @return void
	 */
	public static function enqueue() {
		if ( ! class_exists( '\ET\Builder\VisualBuilder\Assets\PackageBuildManager' ) ) {
			return;
		}

		\ET\Builder\VisualBuilder\Assets\PackageBuildManager::register_package_build(
			array(
				'name'    => self::HANDLE,
				'version' => VSFW_VERSION,
				'script'  => array(
					'src'                => VSFW_PLUGIN_URL . 'assets/js/integrations/divi5-builder.js',
					'deps'               => array( 'divi-module-library', 'divi-vendor-wp-hooks' ),
					'enqueue_top_window' => false,
					'enqueue_app_window' => true,
					'data_app_window'    => self::data(),
				),
			)
		);

		\ET\Builder\VisualBuilder\Assets\PackageBuildManager::register_package_build(
			array(
				'name'    => self::HANDLE . '-style',
				'version' => VSFW_VERSION,
				'style'   => array(
					'src'                => VSFW_PLUGIN_URL . 'assets/css/integrations/divi5-builder.css',
					'deps'               => array(),
					'enqueue_top_window' => false,
					'enqueue_app_window' => true,
				),
			)
		);
	}

	/**
	 * Module metadata from module.json with its visible texts translated.
	 *
	 * @param bool $with_current Whether "This product's videos" is offered.
	 * @return array
	 */
	public static function metadata( $with_current ) {
		$metadata = json_decode( (string) file_get_contents( __DIR__ . '/divi-5/module.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local plugin file.
		if ( ! is_array( $metadata ) ) {
			return array();
		}

		$metadata['title']       = __( 'VidShop video feed', 'vidshop-for-woocommerce' );
		$metadata['titles']      = __( 'VidShop video feeds', 'vidshop-for-woocommerce' );
		$metadata['description'] = __( 'Shows a saved VidShop video feed.', 'vidshop-for-woocommerce' );

		$metadata['attributes']['module']['default']['meta']['adminLabel']['desktop']['value'] = $metadata['title'];
		$metadata['settings']['groups']['contentFeed']['component']['props']['groupLabel']     = __( 'Feed', 'vidshop-for-woocommerce' );

		$item                = &$metadata['attributes']['feed']['settings']['innerContent']['item'];
		$item['label']       = __( 'Feed', 'vidshop-for-woocommerce' );
		$item['description'] = $with_current
			? __( 'Pick a saved feed. "This product\'s videos" shows the videos of the product being viewed, for product page templates, and nothing on other pages.', 'vidshop-for-woocommerce' )
			: __( 'Pick a saved feed.', 'vidshop-for-woocommerce' );
		unset( $item );

		return $metadata;
	}

	/**
	 * Post or Theme Builder layout open in the builder's app window.
	 *
	 * @return int 0 when unknown.
	 */
	public static function post_id() {
		// Divi's main post: the edited post, not a layout or loop item rendered inside it.
		$id = class_exists( '\ET_Post_Stack' ) ? (int) \ET_Post_Stack::get_main_post_id() : 0;

		return $id ? $id : (int) get_the_ID();
	}

	/**
	 * Data for the builder script: module.json, feed options, links and labels.
	 *
	 * @return array
	 */
	public static function data() {
		// Divi 5 prints this data on every builder load, so it can follow the post being edited.
		$current = Feed_Choices::offers_current_product( self::post_id() );
		$options = array();
		foreach ( Module_View::options( $current ) as $key => $label ) {
			$options[ $key ] = array( 'label' => html_entity_decode( $label, ENT_QUOTES, 'UTF-8' ) );
		}

		$product_id = is_singular( 'product' ) ? (int) get_queried_object_id() : 0;

		return array(
			'metadata'    => self::metadata( $current ),
			'options'     => $options,
			'feeds'       => (object) Feed_Choices::feeds(),
			'choices'     => (object) Feed_Choices::extra_choices(),
			'previewUrl'  => Preview_Frame::base_url(),
			'productId'   => $product_id,
			'newFeedUrl'  => Feed_Choices::new_feed_url(),
			'editFeedUrl' => str_replace( '999999', '__ID__', Feed_Choices::edit_feed_url( 999999 ) ),
			'i18n'        => array(
				'title'      => __( 'VidShop video feed', 'vidshop-for-woocommerce' ),
				'choose'     => __( 'Choose a feed in this module\'s settings.', 'vidshop-for-woocommerce' ),
				'noFeeds'    => __( 'You have no video feeds yet. Create one, then pick it in this module\'s settings.', 'vidshop-for-woocommerce' ),
				'missing'    => __( 'This feed was not found. Pick another one in this module\'s settings.', 'vidshop-for-woocommerce' ),
				'noProduct'  => __( 'This product\'s videos show on product pages. There is no product with videos to preview here.', 'vidshop-for-woocommerce' ),
				'create'     => __( 'Create a new feed', 'vidshop-for-woocommerce' ),
				'edit'       => __( 'Edit this feed', 'vidshop-for-woocommerce' ),
				'current'    => __( 'This product\'s videos', 'vidshop-for-woocommerce' ),
				/* translators: %s: feed name. */
				'feedLabel'  => __( 'VidShop feed: %s', 'vidshop-for-woocommerce' ),
				'frameTitle' => __( 'VidShop feed preview', 'vidshop-for-woocommerce' ),
			),
		);
	}
}
