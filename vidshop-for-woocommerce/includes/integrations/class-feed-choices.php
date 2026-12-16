<?php
/**
 * Shared feed list and shortcode builder for the page builder widgets.
 *
 * @package VidShop
 */

namespace VSFW\Integrations;

use VSFW\Models\Storefront_Model;

/**
 * Feeds a widget can show, and the shortcode it renders.
 */
class Feed_Choices {

	/**
	 * Value that means "the videos of the product being viewed".
	 */
	const CURRENT_PRODUCT = 'current-product';

	/**
	 * Elementor template types that edit a single product.
	 */
	const ELEMENTOR_PRODUCT_TEMPLATES = array( 'product', 'single-product' );

	/**
	 * Divi Theme Builder layout post types and their template meta keys.
	 */
	const DIVI_LAYOUTS = array(
		'et_header_layout' => '_et_header_layout_id',
		'et_body_layout'   => '_et_body_layout_id',
		'et_footer_layout' => '_et_footer_layout_id',
	);

	/**
	 * Published and draft feeds, newest first, as id => name.
	 *
	 * @return array<int, string>
	 */
	public static function feeds() {
		$choices = array();
		foreach ( Storefront_Model::query()->where( 'status', '!=', 'trash' )->order_by( 'created_at', 'desc' )->get() as $feed ) {
			$name                       = (string) $feed->name;
			$choices[ (int) $feed->id ] = '' !== $name ? $name : sprintf( /* translators: %d: feed id. */ __( 'Feed #%d', 'vidshop-for-woocommerce' ), (int) $feed->id );
		}

		return $choices;
	}

	/**
	 * Extra choices add-ons list after the saved feeds, as key => label.
	 *
	 * Keys are lowercase words (letters, digits, dashes), never a number and never CURRENT_PRODUCT.
	 *
	 * @return array<string, string>
	 */
	public static function extra_choices() {
		/**
		 * Filters the extra choices the block, Elementor and Divi feed lists show after the saved feeds.
		 *
		 * @param array<string, string> $choices Key => label, for example 'video-shop' => 'Video shop page'.
		 */
		$raw     = (array) apply_filters( 'vsfw_builder_feed_choices', array() );
		$choices = array();

		foreach ( $raw as $key => $label ) {
			$key = is_string( $key ) ? sanitize_key( $key ) : '';
			if ( '' === $key || ctype_digit( $key ) || self::CURRENT_PRODUCT === $key || ! is_scalar( $label ) ) {
				continue;
			}
			$choices[ $key ] = wp_strip_all_tags( (string) $label );
		}

		return $choices;
	}

	/**
	 * Whether a value is one of the extra choices.
	 *
	 * @param mixed $value Widget value.
	 * @return bool
	 */
	public static function is_extra_choice( $value ) {
		return is_string( $value ) && '' !== $value && array_key_exists( $value, self::extra_choices() );
	}

	/**
	 * Shortcode for a widget value: a feed id, CURRENT_PRODUCT or an extra choice key.
	 *
	 * @param int|string $value Feed id, CURRENT_PRODUCT or extra choice key.
	 * @return string Empty when nothing is chosen.
	 */
	public static function shortcode( $value ) {
		if ( self::CURRENT_PRODUCT === $value ) {
			$shortcode = '[vidshop product="current"]';
		} elseif ( is_string( $value ) && ! ctype_digit( $value ) ) {
			// Extra choices have no shortcode of their own; the add-on gives it below.
			$shortcode = '';
		} else {
			$id        = absint( $value );
			$shortcode = $id ? sprintf( '[vidshop id="%d"]', $id ) : '';
		}

		/**
		 * Filters the shortcode a builder widget renders for its chosen value.
		 *
		 * @param string     $shortcode Shortcode, or '' for nothing.
		 * @param int|string $value     Feed id, CURRENT_PRODUCT or an extra choice key.
		 */
		return (string) apply_filters( 'vsfw_builder_choice_shortcode', $shortcode, $value );
	}

	/**
	 * Whether a builder offers "This product's videos" while editing this post.
	 *
	 * @param int $post_id Post or template being edited.
	 * @return bool True in product contexts, or when the post already uses it.
	 */
	public static function offers_current_product( $post_id ) {
		return self::is_product_context( $post_id ) || self::uses_current_product( $post_id );
	}

	/**
	 * Whether this post is a product or a template that can show a product.
	 *
	 * @param int $post_id Post or template being edited.
	 * @return bool
	 */
	public static function is_product_context( $post_id ) {
		$post = $post_id ? get_post( absint( $post_id ) ) : null;
		if ( ! $post instanceof \WP_Post ) {
			return false;
		}

		switch ( $post->post_type ) {
			case 'product':
			case 'wp_template':
			case 'wp_template_part':
				$result = true;
				break;
			case 'elementor_library':
				$result = in_array( get_post_meta( $post->ID, '_elementor_template_type', true ), self::ELEMENTOR_PRODUCT_TEMPLATES, true );
				break;
			default:
				$result = isset( self::DIVI_LAYOUTS[ $post->post_type ] ) && self::is_divi_product_layout( $post );
		}

		/**
		 * Filters whether builders offer "This product's videos" while editing a post.
		 *
		 * @param bool     $result Whether the post is a product or a product template.
		 * @param \WP_Post $post   Post being edited.
		 */
		return (bool) apply_filters( 'vsfw_builder_is_product_context', $result, $post );
	}

	/**
	 * Whether the saved content (post content or Elementor data) already picks "This product's videos".
	 *
	 * @param int $post_id Post id.
	 * @return bool
	 */
	public static function uses_current_product( $post_id ) {
		$post = $post_id ? get_post( absint( $post_id ) ) : null;
		if ( ! $post instanceof \WP_Post ) {
			return false;
		}

		$elementor = get_post_meta( $post->ID, '_elementor_data', true );

		return false !== strpos( (string) $post->post_content, self::CURRENT_PRODUCT )
			|| ( is_string( $elementor ) && false !== strpos( $elementor, self::CURRENT_PRODUCT ) );
	}

	/**
	 * Whether a Divi Theme Builder layout can show a product: unassigned, used by the default template, or by a product template.
	 *
	 * @param \WP_Post $layout Layout post.
	 * @return bool
	 */
	private static function is_divi_product_layout( $layout ) {
		$templates = get_posts(
			array(
				'post_type'        => 'et_template',
				'post_status'      => 'any',
				'fields'           => 'ids',
				'posts_per_page'   => 50,
				'no_found_rows'    => true,
				'meta_key'         => self::DIVI_LAYOUTS[ $layout->post_type ], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Editor-only lookup.
				'meta_value'       => $layout->ID, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Editor-only lookup.
			)
		);

		// Not in any template yet: we cannot tell where it will show.
		if ( empty( $templates ) ) {
			return true;
		}

		foreach ( $templates as $template_id ) {
			if ( '1' === get_post_meta( $template_id, '_et_default', true ) ) {
				return true;
			}
			foreach ( (array) get_post_meta( $template_id, '_et_use_on', false ) as $condition ) {
				if ( preg_match( '/^singular:(post_type:product:|taxonomy:product_)/', (string) $condition ) ) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Admin link to create a new feed.
	 *
	 * @return string
	 */
	public static function new_feed_url() {
		return admin_url( 'admin.php?page=vsfw&path=storefronts/new' );
	}

	/**
	 * Admin link to edit one feed.
	 *
	 * @param int $id Feed id.
	 * @return string
	 */
	public static function edit_feed_url( $id ) {
		return admin_url( 'admin.php?page=vsfw&path=storefronts/' . absint( $id ) . '/edit' );
	}
}
