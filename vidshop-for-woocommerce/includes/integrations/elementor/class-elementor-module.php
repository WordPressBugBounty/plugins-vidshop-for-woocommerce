<?php
/**
 * Elementor integration: the "VidShop video feed" widget.
 *
 * @package vidshop-for-woocommerce
 */

namespace VSFW\Integrations\Elementor;

use VSFW\Integrations\Builder_Render;
use VSFW\Interfaces\Settings;

/**
 * Boots the Elementor widget, its category and its editor preview assets.
 */
class Elementor_Module {

	/**
	 * Lowest Elementor version with the `elementor/widgets/register` API.
	 */
	const MIN_ELEMENTOR_VERSION = '3.5.0';

	/**
	 * Widget category slug.
	 */
	const CATEGORY = 'vidshop';

	/**
	 * Settings service, kept for registering the shortcode during a render.
	 *
	 * @var Settings|null
	 */
	protected static $settings;

	/**
	 * Constructor.
	 *
	 * @param Settings $settings Settings service.
	 */
	public function __construct( Settings $settings ) {
		self::$settings = $settings;

		if ( did_action( 'elementor/loaded' ) ) {
			$this->boot();
			return;
		}

		add_action( 'elementor/loaded', array( $this, 'boot' ) );
	}

	/**
	 * Hook into Elementor once it is loaded and new enough.
	 *
	 * @return void
	 */
	public function boot() {
		if ( ! self::is_supported() ) {
			return;
		}

		add_action( 'elementor/elements/categories_registered', array( $this, 'register_category' ) );
		add_action( 'elementor/widgets/register', array( $this, 'register_widget' ) );

		new Assets();
	}

	/**
	 * Whether the running Elementor has the API this widget uses.
	 *
	 * @return bool
	 */
	public static function is_supported() {
		return defined( 'ELEMENTOR_VERSION' ) && version_compare( ELEMENTOR_VERSION, self::MIN_ELEMENTOR_VERSION, '>=' );
	}

	/**
	 * Add the "VidShop" widget category.
	 *
	 * @param \Elementor\Elements_Manager $elements_manager Elementor elements manager.
	 * @return void
	 */
	public function register_category( $elements_manager ) {
		$elements_manager->add_category(
			self::CATEGORY,
			array(
				'title' => esc_html__( 'VidShop', 'vidshop-for-woocommerce' ),
				'icon'  => 'eicon-video-playlist',
			)
		);
	}

	/**
	 * Register the feed widget.
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Elementor widgets manager.
	 * @return void
	 */
	public function register_widget( $widgets_manager ) {
		// Elementor loads its base classes late, so check here.
		if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
			return;
		}

		$widgets_manager->register( new Feed_Widget() );
	}

	/**
	 * Register the feed shortcode on admin renders (editor load, AJAX), where the front end loader does not run.
	 *
	 * @return void
	 */
	public static function ensure_shortcode() {
		if ( self::$settings ) {
			Builder_Render::prepare( self::$settings, 'elementor' );
		}
	}

	/**
	 * Post or template open in the Elementor editor, also on its AJAX calls.
	 *
	 * @return int 0 when unknown.
	 */
	public static function document_id() {
		$plugin = class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance ) ? \Elementor\Plugin::$instance : null;

		$document = $plugin && isset( $plugin->documents ) ? $plugin->documents->get_current() : null;
		if ( $document && method_exists( $document, 'get_main_id' ) ) {
			return (int) $document->get_main_id();
		}

		$editor_id = $plugin && isset( $plugin->editor ) && method_exists( $plugin->editor, 'get_post_id' ) ? (int) $plugin->editor->get_post_id() : 0;

		// AJAX calls switch the global post to editor_post_id.
		return $editor_id ? $editor_id : (int) get_the_ID();
	}

	/**
	 * Whether Elementor is editing or previewing right now.
	 *
	 * @return bool
	 */
	public static function is_editor() {
		if ( ! class_exists( '\Elementor\Plugin' ) || ! isset( \Elementor\Plugin::$instance ) ) {
			return false;
		}

		$plugin = \Elementor\Plugin::$instance;

		return ( isset( $plugin->editor ) && $plugin->editor->is_edit_mode() )
			|| ( isset( $plugin->preview ) && $plugin->preview->is_preview_mode() );
	}
}
