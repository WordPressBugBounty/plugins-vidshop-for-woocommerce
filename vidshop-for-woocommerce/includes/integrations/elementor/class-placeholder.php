<?php
/**
 * Editor-only empty state for the feed widget.
 *
 * @package vidshop-for-woocommerce
 */

namespace VSFW\Integrations\Elementor;

use VSFW\Integrations\Feed_Choices;

/**
 * Builds the placeholder shown in the Elementor editor when the widget has nothing to show.
 */
class Placeholder {

	/**
	 * Placeholder markup.
	 *
	 * @param string $message   Why nothing shows.
	 * @param bool   $show_link Whether to add the "Create a new feed" button.
	 * @return string
	 */
	public static function html( $message, $show_link = true ) {
		$link = '';
		if ( $show_link ) {
			$link = sprintf(
				'<a class="vsfw-el-placeholder__button" href="%1$s" target="_blank" rel="noopener noreferrer">%2$s<span class="elementor-screen-only"> %3$s</span></a>',
				esc_url( Feed_Choices::new_feed_url() ),
				esc_html__( 'Create a new feed', 'vidshop-for-woocommerce' ),
				esc_html__( '(opens in a new tab)', 'vidshop-for-woocommerce' )
			);
		}

		return sprintf(
			'<div class="vsfw-el-placeholder"><span class="vsfw-el-placeholder__icon eicon-video-playlist" aria-hidden="true"></span><p class="vsfw-el-placeholder__title">%1$s</p><p class="vsfw-el-placeholder__text">%2$s</p>%3$s</div>',
			esc_html__( 'VidShop video feed', 'vidshop-for-woocommerce' ),
			esc_html( $message ),
			$link
		);
	}

	/**
	 * Message for the current widget state.
	 *
	 * @param int|string $choice    Feed id, CURRENT_PRODUCT or 0.
	 * @param bool       $has_feeds Whether any feed exists.
	 * @return string
	 */
	public static function message( $choice, $has_feeds ) {
		if ( Feed_Choices::CURRENT_PRODUCT === $choice ) {
			return __( 'This shows the videos of the product being viewed. Use it in a single product template, or tag videos with this product.', 'vidshop-for-woocommerce' );
		}

		if ( $choice ) {
			return __( 'This feed has no videos to show yet.', 'vidshop-for-woocommerce' );
		}

		if ( ! $has_feeds ) {
			return __( 'You have no video feeds yet. Create one, then pick it in the Feed setting.', 'vidshop-for-woocommerce' );
		}

		return __( 'Pick a feed in the Feed setting of this widget.', 'vidshop-for-woocommerce' );
	}
}
