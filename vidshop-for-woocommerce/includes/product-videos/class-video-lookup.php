<?php
/**
 * Finds the videos tagged with a product.
 *
 * @package vidshop-for-woocommerce
 */

namespace VSFW\Product_Videos;

use VSFW\Database\Tables\Videos_Table;
use VSFW\Database\Tables\Video_Product_Relationship_Table;

/**
 * Product to video lookup, including the per-product override.
 */
class Video_Lookup {

	/**
	 * Post meta key holding the per-product override.
	 */
	const META_KEY = '_vsfw_product_videos';

	/**
	 * Override modes.
	 */
	const MODE_AUTO   = 'auto';
	const MODE_CUSTOM = 'custom';

	/**
	 * Older "hide videos on this product" mode; read and saved as Display::HIDE now.
	 */
	const MODE_HIDDEN = 'hidden';

	/**
	 * Per-request cache of resolved ids, keyed by product id.
	 *
	 * @var array<int, int[]>
	 */
	protected static $cache = array();

	/**
	 * Ordered ids of the published videos to show for a product.
	 *
	 * @param int $product_id Product id.
	 * @return int[]
	 */
	public static function video_ids( $product_id ) {
		$product_id = absint( $product_id );

		if ( ! $product_id ) {
			return array();
		}

		if ( isset( static::$cache[ $product_id ] ) ) {
			return static::$cache[ $product_id ];
		}

		$tagged   = static::published_ids( $product_id );
		$override = static::get_override( $product_id );

		// Hiding is a page display choice (Display), so the shortcode and block still get the videos.
		if ( self::MODE_CUSTOM === $override['mode'] ) {
			$ids = array_values( array_intersect( $override['ids'], $tagged ) );
		} else {
			$ids = $tagged;
		}

		/**
		 * Filters the ordered video ids shown for a product.
		 *
		 * @param int[] $ids        Published video ids, in display order.
		 * @param int   $product_id Product id.
		 */
		$ids = array_values( array_filter( array_map( 'absint', (array) apply_filters( 'vsfw_product_video_ids', $ids, $product_id ) ) ) );

		static::$cache[ $product_id ] = $ids;

		return $ids;
	}

	/**
	 * Published videos tagged with a product, newest first.
	 *
	 * @param int $product_id Product id.
	 * @return int[]
	 */
	public static function published_ids( $product_id ) {
		return array_map(
			'intval',
			wp_list_pluck( static::tagged_videos( $product_id, true ), 'id' )
		);
	}

	/**
	 * Videos tagged with a product, newest first.
	 *
	 * @param int  $product_id     Product id.
	 * @param bool $published_only Only published videos.
	 * @return object[] Rows with id, title, status and thumbnail_id.
	 */
	public static function tagged_videos( $product_id, $published_only = false ) {
		global $wpdb;

		$videos   = ( new Videos_Table() )->get_full_table_name();
		$relation = ( new Video_Product_Relationship_Table() )->get_full_table_name();
		$status   = $published_only ? "v.status = 'published'" : "v.status <> 'trash'";

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- Table names from our own schema.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT v.id, v.title, v.status, v.thumbnail_id
				 FROM {$relation} r
				 INNER JOIN {$videos} v ON v.id = r.video_id
				 WHERE r.product_id = %d AND {$status}
				 ORDER BY v.created_at DESC, v.id DESC",
				absint( $product_id )
			)
		);
		// phpcs:enable

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Read the per-product override.
	 *
	 * @param int $product_id Product id.
	 * @return array{mode:string, ids:int[]}
	 */
	public static function get_override( $product_id ) {
		return static::sanitize_override( get_post_meta( absint( $product_id ), self::META_KEY, true ) );
	}

	/**
	 * Save the per-product override; auto mode deletes the meta. Every editor saves through here.
	 *
	 * @param int   $product_id Product id.
	 * @param mixed $override   Raw override value.
	 * @return void
	 */
	public static function save_override( $product_id, $override ) {
		$product_id = absint( $product_id );
		$clean      = static::sanitize_override( $override );

		// The older hidden mode becomes the product's Hide display choice.
		if ( self::MODE_HIDDEN === $clean['mode'] ) {
			Display::save( $product_id, Display::hidden_from_legacy( $product_id ) );
			$clean = static::sanitize_override( array() );
		}

		if ( self::MODE_AUTO === $clean['mode'] ) {
			delete_post_meta( $product_id, self::META_KEY );
		} else {
			update_post_meta( $product_id, self::META_KEY, $clean );
		}

		unset( static::$cache[ $product_id ] );

		/**
		 * Fires after a product's "VidShop videos" choice is saved, from either product editor or REST.
		 *
		 * @since 1.10.0
		 *
		 * @param int   $product_id Product id.
		 * @param array $clean      Saved value: mode (auto or custom) and ordered video ids.
		 */
		do_action( 'vsfw_product_videos_saved', $product_id, $clean );
	}

	/**
	 * Clean a raw override for one product: known mode, and only ids tagged with that product.
	 *
	 * @param int   $product_id Product id.
	 * @param mixed $override   Raw value.
	 * @return array{mode:string, ids:int[]}
	 */
	public static function clean_for_product( $product_id, $override ) {
		$clean = static::sanitize_override( $override );

		if ( $clean['ids'] ) {
			$tagged       = array_map( 'intval', wp_list_pluck( static::tagged_videos( $product_id ), 'id' ) );
			$clean['ids'] = array_values( array_intersect( $clean['ids'], $tagged ) );
		}

		return $clean;
	}

	/**
	 * Clean a raw override into a known mode and unique positive ids.
	 *
	 * @param mixed $override Raw value.
	 * @return array{mode:string, ids:int[]}
	 */
	public static function sanitize_override( $override ) {
		$override = is_array( $override ) ? $override : array();
		$mode     = isset( $override['mode'] ) ? sanitize_key( $override['mode'] ) : self::MODE_AUTO;

		if ( ! in_array( $mode, array( self::MODE_AUTO, self::MODE_CUSTOM, self::MODE_HIDDEN ), true ) ) {
			$mode = self::MODE_AUTO;
		}

		$ids = isset( $override['ids'] ) ? (array) $override['ids'] : array();
		$ids = array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) );

		return array(
			'mode' => $mode,
			'ids'  => self::MODE_CUSTOM === $mode ? $ids : array(),
		);
	}

	/**
	 * The product shown on the current request, or 0.
	 *
	 * @return int
	 */
	public static function current_product_id() {
		global $product;

		if ( function_exists( 'wc_get_product' ) && is_object( $product ) && is_a( $product, 'WC_Product' ) ) {
			return (int) $product->get_id();
		}

		if ( is_singular( 'product' ) ) {
			return (int) get_queried_object_id();
		}

		return 0;
	}

	/**
	 * Resolve a `product` shortcode value to a product id.
	 *
	 * @param string|int $value "current" or a product id.
	 * @return int
	 */
	public static function resolve_product_attr( $value ) {
		$value = strtolower( trim( (string) $value ) );

		if ( 'current' === $value ) {
			return static::current_product_id();
		}

		$id = absint( $value );

		return ( $id && 'product' === get_post_type( $id ) && static::can_show_product( $id ) ) ? $id : 0;
	}

	/**
	 * Whether the current visitor may see a product picked by id: published, or one they can read.
	 *
	 * @param int $product_id Product id.
	 * @return bool
	 */
	public static function can_show_product( $product_id ) {
		$post = get_post( $product_id );

		if ( ! $post ) {
			return false;
		}

		// read_post is only "read" on a published post, so a password needs the password or edit rights.
		if ( '' !== (string) $post->post_password ) {
			return ! post_password_required( $post ) || current_user_can( 'edit_post', $post->ID );
		}

		return 'publish' === $post->post_status || current_user_can( 'read_post', $post->ID );
	}

	/**
	 * Drop the per-request cache.
	 *
	 * @return void
	 */
	public static function flush() {
		static::$cache = array();
	}
}
