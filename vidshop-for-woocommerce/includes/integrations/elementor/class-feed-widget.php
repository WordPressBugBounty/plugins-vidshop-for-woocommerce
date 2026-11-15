<?php
/**
 * "VidShop video feed" Elementor widget.
 *
 * @package vidshop-for-woocommerce
 */

namespace VSFW\Integrations\Elementor;

use Elementor\Controls_Manager;
use Elementor\Widget_Base;
use VSFW\Integrations\Feed_Choices;

/**
 * Picks a saved feed and renders it through the [vidshop] shortcode.
 */
class Feed_Widget extends Widget_Base {

	/**
	 * Widget slug.
	 */
	const NAME = 'vidshop-feed';

	/**
	 * Widget slug.
	 *
	 * @return string
	 */
	public function get_name() {
		return self::NAME;
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'VidShop video feed', 'vidshop-for-woocommerce' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-video-playlist';
	}

	/**
	 * Panel categories.
	 *
	 * @return string[]
	 */
	public function get_categories() {
		return array( Elementor_Module::CATEGORY, 'woocommerce-elements' );
	}

	/**
	 * Search keywords.
	 *
	 * @return string[]
	 */
	public function get_keywords() {
		return array( 'vidshop', 'video', 'feed', 'shoppable', 'reels', 'stories', 'woocommerce', 'product' );
	}

	/**
	 * Output depends on the product and the feed, so Elementor must not cache it.
	 *
	 * @return bool
	 */
	protected function is_dynamic_content(): bool {
		return true;
	}

	/**
	 * No inner .elementor-widget-container; nothing here styles it (optimized markup).
	 *
	 * @return bool
	 */
	public function has_widget_inner_wrapper(): bool {
		return false;
	}

	/**
	 * Content tab controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$feeds   = Feed_Choices::feeds();
		$current = Feed_Choices::offers_current_product( Elementor_Module::document_id() );

		$this->start_controls_section(
			'section_feed',
			array(
				'label' => esc_html__( 'Video feed', 'vidshop-for-woocommerce' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'feed',
			array(
				'label'   => esc_html__( 'Feed', 'vidshop-for-woocommerce' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '',
				'options' => Controls::feed_options( $feeds, $current ),
			)
		);

		foreach ( array_keys( $feeds ) as $id ) {
			$this->add_control(
				'edit_feed_' . $id,
				array(
					'type'      => Controls_Manager::RAW_HTML,
					'raw'       => Controls::edit_link( $id ),
					'condition' => array( 'feed' => Controls::feed_key( $id ) ),
				)
			);
		}

		$this->add_control(
			'new_feed',
			array(
				'type' => Controls_Manager::RAW_HTML,
				'raw'  => Controls::new_feed_link(),
			)
		);

		$this->add_control(
			'feed_help',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => Controls::help( ! empty( $feeds ), $current ),
				'content_classes' => 'elementor-descriptor',
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Render the chosen feed, or the editor placeholder.
	 *
	 * @return void
	 */
	protected function render() {
		$choice    = Controls::choice( $this->get_settings_for_display( 'feed' ) );
		$shortcode = Feed_Choices::shortcode( $choice );

		Elementor_Module::ensure_shortcode();
		$html = '' !== $shortcode ? do_shortcode( $shortcode ) : '';

		if ( '' === trim( $html ) ) {
			// Nothing on the front; a hint in the editor.
			if ( Elementor_Module::is_editor() ) {
				echo Placeholder::html( Placeholder::message( $choice, ! empty( Feed_Choices::feeds() ) ), Feed_Choices::CURRENT_PRODUCT !== $choice ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in Placeholder::html().
			}
			return;
		}

		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Shortcode output, escaped where it is built.
	}
}
