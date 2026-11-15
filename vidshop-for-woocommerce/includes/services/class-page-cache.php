<?php
/**
 * Clear the site's page cache after VidShop saves something shoppers see.
 *
 * @package vidshop-for-woocommerce
 */

namespace VSFW\Services;

use VSFW\Services\Page_Cache\Integrations;
use WP_REST_Response;

/**
 * Runs the purge at most once per request and tells the admin when it ran.
 */
class Page_Cache {

	/**
	 * Action that asks for a purge.
	 */
	const ACTION = 'vsfw_purge_page_cache';

	/**
	 * Response header set when a purge cleared something.
	 */
	const HEADER = 'X-VSFW-Page-Cache';

	/**
	 * Product meta of the "VidShop videos" box: videos (Video_Lookup::META_KEY) and display (Display::META_KEY).
	 */
	const PRODUCT_META = array( '_vsfw_product_videos', '_vsfw_product_videos_display' );

	/**
	 * Labels cleared in this request, or null before the first purge.
	 *
	 * @var string[]|null
	 */
	private $cleared = null;

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( self::ACTION, array( $this, 'purge' ), 10, 0 );
		add_filter( 'rest_post_dispatch', array( $this, 'flag_response' ), 999, 3 );

		// The product "VidShop videos" box writes these meta keys.
		foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $hook ) {
			add_action( $hook, array( $this, 'on_product_meta' ), 10, 3 );
		}
	}

	/**
	 * Clear the page cache of every present integration, once per request.
	 *
	 * @return string[] Labels of the caches cleared.
	 */
	public function purge() {
		if ( null !== $this->cleared ) {
			return $this->cleared;
		}

		if ( ! apply_filters( 'vsfw_purge_page_cache_enabled', true ) ) {
			return array();
		}

		$this->cleared = array();

		foreach ( $this->integrations() as $integration ) {
			try {
				if ( ! call_user_func( $integration['detect'] ) ) {
					continue;
				}

				call_user_func( $integration['purge'] );
				$this->cleared[] = (string) $integration['label'];
			} catch ( \Throwable $e ) {
				// A broken cache plugin must never break the save.
				continue;
			}
		}

		return $this->cleared;
	}

	/**
	 * Labels cleared in this request.
	 *
	 * @return string[]
	 */
	public function cleared() {
		return (array) $this->cleared;
	}

	/**
	 * Forget this request's purge (tests and long-running processes).
	 *
	 * @return void
	 */
	public function reset() {
		$this->cleared = null;
	}

	/**
	 * Known integrations, filterable.
	 *
	 * @return array
	 */
	private function integrations() {
		$integrations = apply_filters( 'vsfw_page_cache_integrations', Integrations::all() );

		return array_filter(
			(array) $integrations,
			static function ( $integration ) {
				return isset( $integration['label'], $integration['detect'], $integration['purge'] ) && is_callable( $integration['detect'] ) && is_callable( $integration['purge'] );
			}
		);
	}

	/**
	 * Purge when a product's VidShop videos choice changes.
	 *
	 * @param int|int[] $meta_id   Meta id(s).
	 * @param int       $object_id Post id.
	 * @param string    $meta_key  Meta key.
	 * @return void
	 */
	public function on_product_meta( $meta_id, $object_id, $meta_key ) {
		if ( in_array( $meta_key, self::PRODUCT_META, true ) ) {
			do_action( self::ACTION );
		}
	}

	/**
	 * Mark a VidShop REST response when this request cleared a page cache.
	 *
	 * @param mixed            $response Response.
	 * @param \WP_REST_Server  $server   Server.
	 * @param \WP_REST_Request $request  Request.
	 * @return mixed
	 */
	public function flag_response( $response, $server, $request ) {
		if ( empty( $this->cleared ) || ! $response instanceof WP_REST_Response || ! $request instanceof \WP_REST_Request ) {
			return $response;
		}

		if ( 0 !== strpos( (string) $request->get_route(), '/vsfw/v1/' ) || $response->is_error() ) {
			return $response;
		}

		$response->header( self::HEADER, 'cleared' );

		$data = $response->get_data();
		if ( is_array( $data ) && ( empty( $data ) || array_keys( $data ) !== range( 0, count( $data ) - 1 ) ) ) {
			$data['page_cache_cleared'] = true;
			$response->set_data( $data );
		}

		return $response;
	}
}
