<?php
/**
 * REST route listing a product's tagged videos for the product editor block.
 *
 * @package vidshop-for-woocommerce
 */

namespace VSFW\Product_Videos\Product_Editor;

use VSFW\Product_Videos\Video_Lookup;
use VSFW\REST_API\V1\REST_Controller;
use WP_Error;
use WP_REST_Request;
use WP_REST_Server;

/**
 * GET /vsfw/v1/product-videos/{id}: tagged videos, newest first.
 */
class Videos_Route extends REST_Controller {

	/**
	 * Base route.
	 *
	 * @var string
	 */
	protected $rest_base = 'product-videos';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'maybe_register_routes' ) );
	}

	/**
	 * Register the route only while the block product editor is on.
	 *
	 * @return void
	 */
	public function maybe_register_routes() {
		if ( Product_Editor_Module::is_active() ) {
			$this->register_routes();
		}
	}

	/**
	 * Register the route.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/(?P<id>[\d]+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_items' ),
					'permission_callback' => array( $this, 'get_items_permissions_check' ),
					'args'                => array(
						'id' => array(
							'description' => __( 'Product ID.', 'vidshop-for-woocommerce' ),
							'type'        => 'integer',
							'required'    => true,
						),
					),
				),
			)
		);
	}

	/**
	 * Only users who can edit this product.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return bool|WP_Error
	 */
	public function get_items_permissions_check( $request ) {
		$id = absint( $request['id'] );

		if ( ! $id || 'product' !== get_post_type( $id ) ) {
			return new WP_Error( 'vsfw_product_not_found', __( 'Product not found.', 'vidshop-for-woocommerce' ), array( 'status' => 404 ) );
		}

		return current_user_can( 'edit_post', $id );
	}

	/**
	 * Tagged videos with what the block draws.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function get_items( $request ) {
		$charset = get_bloginfo( 'charset' );
		$items   = array();

		foreach ( Video_Lookup::tagged_videos( absint( $request['id'] ) ) as $video ) {
			$thumb   = $video->thumbnail_id ? wp_get_attachment_image_url( (int) $video->thumbnail_id, 'medium' ) : '';
			$items[] = array(
				'id'        => (int) $video->id,
				'title'     => html_entity_decode( (string) $video->title, ENT_QUOTES, $charset ),
				'published' => 'published' === $video->status,
				'thumbnail' => $thumb ? $thumb : '',
			);
		}

		return rest_ensure_response( $items );
	}
}
