<?php
/**
 * Loads what the feed block needs in the block editor.
 *
 * @package vidshop-for-woocommerce
 */

namespace VSFW\Integrations\Block_Editor;

use VSFW\Frontend\Frontend_Loader;
use VSFW\Frontend\Video_Feed;
use VSFW\Integrations\Feed_Choices;
use VSFW\Interfaces\Settings;

/**
 * Puts the frontend bundle in the editor canvas and the feed list in the editor script.
 */
class Editor_Assets {

	/**
	 * Settings service.
	 *
	 * @var Settings
	 */
	protected $settings;

	/**
	 * Admin screens that can open a block editor.
	 */
	const EDITOR_BASES = array( 'post', 'site-editor', 'widgets', 'customize' );

	/**
	 * Constructor.
	 *
	 * @param Settings $settings Settings service.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;

		add_action( 'current_screen', array( $this, 'register_frontend' ) );
		add_action( 'enqueue_block_assets', array( $this, 'enqueue_canvas' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'localize' ) );
	}

	/**
	 * Register the frontend bundle on editor screens, before the canvas assets are collected.
	 *
	 * @param \WP_Screen $screen Current screen.
	 * @return void
	 */
	public function register_frontend( $screen ) {
		if ( ! $screen instanceof \WP_Screen || ! in_array( $screen->base, self::EDITOR_BASES, true ) ) {
			return;
		}

		// The frontend loader only boots off admin; its own hooks have run or never run here.
		if ( ! wp_script_is( 'vsfw-frontend', 'registered' ) ) {
			( new Frontend_Loader( $this->settings ) )->register_frontend_scripts();

			/** This action is documented in includes/integrations/class-builder-render.php */
			do_action( 'vsfw_builder_render_init', 'block-editor' );
		}
	}

	/**
	 * Load the frontend bundle in the editor canvas so previews can mount.
	 *
	 * @return void
	 */
	public function enqueue_canvas() {
		if ( ! is_admin() || ! wp_script_is( 'vsfw-frontend', 'registered' ) ) {
			return;
		}

		Video_Feed::enqueue_assets();
	}

	/**
	 * Hand the feed list and admin links to the editor script.
	 *
	 * @return void
	 */
	public function localize() {
		if ( ! wp_script_is( Feed_Block::SCRIPT, 'registered' ) ) {
			return;
		}

		$can_manage = current_user_can( 'manage_options' );
		$feeds      = array();

		foreach ( Feed_Choices::feeds() as $id => $name ) {
			$feeds[] = array(
				'id'      => (int) $id,
				'name'    => $name,
				'editUrl' => $can_manage ? Feed_Choices::edit_feed_url( $id ) : '',
			);
		}

		$choices = array();
		foreach ( Feed_Choices::extra_choices() as $key => $label ) {
			$choices[] = array(
				'key'   => $key,
				'label' => $label,
			);
		}

		$data = array(
			'feeds'          => $feeds,
			'choices'        => $choices,
			'canManage'      => $can_manage,
			'newFeedUrl'     => $can_manage ? Feed_Choices::new_feed_url() : '',
			// Lets the editor link feeds it fetched after load.
			'editUrlPattern' => $can_manage ? str_replace( '987654321', '%d', Feed_Choices::edit_feed_url( 987654321 ) ) : '',
		);

		wp_add_inline_script( Feed_Block::SCRIPT, 'window.vsfwFeedBlock = ' . wp_json_encode( $data ) . ';', 'before' );
	}
}
