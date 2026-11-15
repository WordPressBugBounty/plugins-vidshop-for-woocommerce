<?php
/**
 * Markup for product videos.
 *
 * @package vidshop-for-woocommerce
 */

namespace VSFW\Product_Videos;

use VSFW\Frontend\Video_Feed;

/**
 * Builds the row and gallery-item markup the frontend bundle mounts into.
 */
class Renderer {

	/**
	 * Videos fetched on this request, keyed by the id list.
	 *
	 * @var array<string, array>
	 */
	protected static $videos = array();

	/**
	 * Drop the per-request videos cache.
	 *
	 * @return void
	 */
	public static function flush() {
		static::$videos = array();
	}

	/**
	 * A row of video tiles for a product.
	 *
	 * @param int    $product_id Product id.
	 * @param string $context    Where it is shown: below_gallery, below_add_to_cart or block.
	 * @param string $playback   Playback mode.
	 * @param bool   $relocate   Let the bundle move it into the product gallery.
	 * @param bool   $fallback   Shown only if no gallery item reached the page.
	 * @return string
	 */
	public static function row( $product_id, $context, $playback, $relocate = false, $fallback = false ) {
		$data = static::data( $product_id, 'row', $context, $playback );

		if ( ! $data ) {
			return '';
		}

		$classes = 'vsfw-product-videos vsfw-product-videos--row vsfw-product-videos--' . sanitize_html_class( $context );

		if ( $relocate ) {
			$classes .= ' vsfw-product-videos--relocate';
		}

		if ( $fallback ) {
			$classes .= ' vsfw-product-videos--fallback';
		}

		Video_Feed::enqueue_assets();

		return Video_Feed::wrapper_html( uniqid( 'vsfw-product-videos-' ), $data, $classes );
	}

	/**
	 * A WooCommerce gallery item that shows the product's first video.
	 *
	 * @param int    $product_id  Product id.
	 * @param int    $featured_id Featured image id, used to match the gallery's image ratio.
	 * @param string $playback    Playback mode.
	 * @return string
	 */
	public static function gallery_item( $product_id, $featured_id, $playback ) {
		$data = static::data( $product_id, 'gallery', Options::IN_GALLERY, $playback );

		if ( ! $data ) {
			return '';
		}

		$first    = $data['videos'][0];
		$thumb_id = (int) ( $first['thumbnail_id'] ?? 0 );
		$alt      = sprintf(
			/* translators: %s: video title. */
			__( 'Video: %s', 'vidshop-for-woocommerce' ),
			wp_strip_all_tags( (string) ( $first['title'] ?? '' ) )
		);

		$thumb  = $thumb_id ? wp_get_attachment_image_src( $thumb_id, 'woocommerce_gallery_thumbnail' ) : false;
		$single = $thumb_id ? wp_get_attachment_image_src( $thumb_id, 'woocommerce_single' ) : false;
		$full   = $thumb_id ? wp_get_attachment_image_src( $thumb_id, 'full' ) : false;
		$poster = $single ? $single[0] : (string) ( $first['thumbnail_url'] ?? '' );
		$ratio  = static::image_ratio( $featured_id );

		Video_Feed::enqueue_assets();

		// The poster carries the lightbox attributes WooCommerce reads from every gallery item.
		$poster_html = sprintf(
			'<img class="vsfw-gallery-video__poster" src="%1$s" alt="%2$s" data-large_image="%3$s" data-large_image_width="%4$d" data-large_image_height="%5$d" decoding="async" />',
			esc_url( $poster ),
			esc_attr( $alt ),
			esc_url( $full ? $full[0] : $poster ),
			$full ? (int) $full[1] : 1080,
			$full ? (int) $full[2] : 1920
		);

		return sprintf(
			'<div class="woocommerce-product-gallery__image vsfw-gallery-video" data-thumb="%1$s" data-thumb-alt="%2$s" style="%3$s">%4$s%5$s</div>',
			esc_url( $thumb ? $thumb[0] : $poster ),
			esc_attr( $alt ),
			esc_attr( '--vsfw-gallery-ratio:' . $ratio ),
			$poster_html,
			Video_Feed::wrapper_html( uniqid( 'vsfw-product-videos-' ), $data, 'vsfw-product-videos vsfw-product-videos--gallery' )
		);
	}

	/**
	 * Data blob for the bundle, or null when the product has nothing to show.
	 *
	 * @param int    $product_id Product id.
	 * @param string $placement  row or gallery.
	 * @param string $context    Where it is shown.
	 * @param string $playback   Playback mode.
	 * @return array|null
	 */
	protected static function data( $product_id, $placement, $context, $playback ) {
		$ids = Video_Lookup::video_ids( $product_id );

		/**
		 * Filters the most videos a product page row or gallery item shows; 0 shows them all.
		 *
		 * @since 1.10.0
		 *
		 * @param int    $max        Most videos, 8 by default.
		 * @param int    $product_id Product id.
		 * @param string $context    below_gallery, below_add_to_cart, in_gallery or block.
		 */
		$max = (int) apply_filters( 'vsfw_product_videos_max', Options::MAX_VIDEOS, (int) $product_id, $context );

		if ( $max > 0 ) {
			$ids = array_slice( $ids, 0, $max );
		}

		if ( empty( $ids ) ) {
			return null;
		}

		// Gallery item and its fallback row share one fetch.
		$key = implode( ',', $ids );
		if ( ! isset( static::$videos[ $key ] ) ) {
			static::$videos[ $key ] = Video_Feed::get_videos( $ids );
		}
		$videos = static::$videos[ $key ];

		if ( empty( $videos ) ) {
			return null;
		}

		$data = array(
			'videos'                    => array_values( $videos ),
			'layout'                    => 'product',
			'placement'                 => $placement,
			'context'                   => $context,
			'playback'                  => Options::PLAYBACK_TAP === $playback ? Options::PLAYBACK_TAP : Options::PLAYBACK_AUTOPLAY,
			'product_id'                => (int) $product_id,
			'title'                     => __( 'Product videos', 'vidshop-for-woocommerce' ),
			'color_schema'              => '#1e40af',
			'play_on_hover'             => 'no',
			'add_to_cart_action'        => 'modal',
			'auto_open_product_details' => 'no',
			'post_add_to_cart_action'   => 'open_cart',
			'post_add_to_cart_url'      => '',
			'autoplay'                  => 'no',
			'loop'                      => 'no',
			'show_views'                => 'yes',
			'show_likes'                => 'yes',
			'storefront_id'             => 0,
		);

		/**
		 * Filters the data a product video row or gallery item is drawn from.
		 *
		 * @param array  $data       Data blob read by the frontend bundle.
		 * @param int    $product_id Product id.
		 * @param string $context    below_gallery, below_add_to_cart, in_gallery or block.
		 */
		$data = apply_filters( 'vsfw_product_videos_data', $data, (int) $product_id, $context );

		return ( is_array( $data ) && ! empty( $data['videos'] ) ) ? $data : null;
	}

	/**
	 * Width / height of an image at the single product size, as a CSS ratio.
	 *
	 * @param int $attachment_id Image id.
	 * @return string
	 */
	protected static function image_ratio( $attachment_id ) {
		$src = $attachment_id ? wp_get_attachment_image_src( (int) $attachment_id, 'woocommerce_single' ) : false;

		if ( $src && ! empty( $src[1] ) && ! empty( $src[2] ) ) {
			return (int) $src[1] . ' / ' . (int) $src[2];
		}

		return '1 / 1';
	}
}
