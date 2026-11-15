<?php
/**
 * Finds VidShop shortcodes and blocks a store owner placed for a product by hand.
 *
 * @package vidshop-for-woocommerce
 */

namespace VSFW\Product_Videos;

use VSFW\Integrations\Block_Editor\Feed_Block;
use VSFW\Integrations\Feed_Choices;

/**
 * Lets the automatic placement step aside, so a product's videos never show twice on its page.
 */
class Manual_Output {

	/**
	 * Shortcodes that take a `product` attribute.
	 */
	const SHORTCODES = array( 'vidshop', 'vsfw-videos' );

	/**
	 * Whether the product's page already has a VidShop shortcode or block for it.
	 *
	 * Looks at the description, the short description and the block template being rendered.
	 *
	 * @param int $product_id Product id.
	 * @return bool
	 */
	public static function on_page( $product_id ) {
		$post    = get_post( $product_id );
		$sources = array(
			$post ? (string) $post->post_content : '',
			$post ? (string) $post->post_excerpt : '',
			isset( $GLOBALS['_wp_current_template_content'] ) ? (string) $GLOBALS['_wp_current_template_content'] : '',
		);

		foreach ( $sources as $content ) {
			if ( static::in_content( $content, $product_id ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether content holds a VidShop shortcode or block that shows this product's videos.
	 *
	 * @param string $content    Post or template content.
	 * @param int    $product_id Product id.
	 * @return bool
	 */
	public static function in_content( $content, $product_id ) {
		if ( '' === $content ) {
			return false;
		}

		return static::has_shortcode_for( $content, (int) $product_id ) || static::has_block_for( $content, (int) $product_id );
	}

	/**
	 * A `[vidshop product="current|ID"]` or `[vsfw-videos …]` for this product.
	 *
	 * @param string $content    Content.
	 * @param int    $product_id Product id.
	 * @return bool
	 */
	protected static function has_shortcode_for( $content, $product_id ) {
		if ( false === strpos( $content, '[' ) || ! preg_match_all( '/' . get_shortcode_regex( self::SHORTCODES ) . '/', $content, $matches, PREG_SET_ORDER ) ) {
			return false;
		}

		foreach ( $matches as $match ) {
			// [[vidshop]] is printed as text, not run.
			if ( '[' === $match[1] && ']' === $match[6] ) {
				continue;
			}

			$atts = shortcode_parse_atts( $match[3] );

			if ( is_array( $atts ) && isset( $atts['product'] ) && static::targets( $atts['product'], $product_id, false ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * A "VidShop product videos" block, or a feed block set to this product's videos, at any depth.
	 *
	 * @param string $content    Content.
	 * @param int    $product_id Product id.
	 * @return bool
	 */
	protected static function has_block_for( $content, $product_id ) {
		if ( false === strpos( $content, '<!-- wp:' . Product_Block::NAME ) && false === strpos( $content, '<!-- wp:' . Feed_Block::NAME ) ) {
			return false;
		}

		return static::blocks_have( parse_blocks( $content ), $product_id );
	}

	/**
	 * Walk parsed blocks for one that shows this product.
	 *
	 * @param array $blocks     Parsed blocks.
	 * @param int   $product_id Product id.
	 * @return bool
	 */
	protected static function blocks_have( array $blocks, $product_id ) {
		foreach ( $blocks as $block ) {
			if ( Product_Block::NAME === $block['blockName'] && static::targets( $block['attrs']['productId'] ?? 0, $product_id, true ) ) {
				return true;
			}

			if ( Feed_Block::NAME === $block['blockName'] && Feed_Choices::CURRENT_PRODUCT === ( $block['attrs']['feed'] ?? '' ) ) {
				return true;
			}

			if ( ! empty( $block['innerBlocks'] ) && static::blocks_have( $block['innerBlocks'], $product_id ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether a `product` value points at this product.
	 *
	 * @param mixed $value      "current", an id, or 0 for the block's current product.
	 * @param int   $product_id Product id.
	 * @param bool  $empty_is_current The block treats 0 as the current product.
	 * @return bool
	 */
	protected static function targets( $value, $product_id, $empty_is_current ) {
		$value = strtolower( trim( (string) $value ) );

		if ( 'current' === $value || ( $empty_is_current && in_array( $value, array( '', '0' ), true ) ) ) {
			return true;
		}

		return absint( $value ) === $product_id;
	}
}
