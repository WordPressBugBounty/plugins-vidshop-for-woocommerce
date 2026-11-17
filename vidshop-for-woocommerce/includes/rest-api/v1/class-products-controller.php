<?php
/**
 * Products controller
 *
 * @package VidShop
 */

namespace VSFW\REST_API\V1;

use VSFW\Database\Tables\Video_Product_Relationship_Table;
use VSFW\Interfaces\WooCommerce;
use VSFW\Models\Video_Product_Stats_Model;
use VSFW\Models\Video_Event_Model;
use VSFW\Services\Order_Attribution;
use VSFW\Models\Video_Model;
use WP_REST_Server;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * Products controller
 */
class Products_Controller extends REST_Controller {

	/**
	 * WooCommerce service
	 *
	 * @var WooCommerce
	 */
	protected $woocommerce;

	/**
	 * Base route
	 *
	 * @var string
	 */
	protected $rest_base = 'products';

	/**
	 * Constructor
	 *
	 * @param WooCommerce $woocommerce WooCommerce service.
	 */
	public function __construct( WooCommerce $woocommerce ) {
		$this->woocommerce = $woocommerce;
	}

	/**
	 * Register routes
	 */
	public function register_routes() {

		// Get product by ID
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/(?P<id>[\d]+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_item' ),
					'permission_callback' => array( $this, 'check_public_permission' ),
					'args'                => array(
						'video_id' => array(
							'required'    => true,
							'type'        => 'integer',
							'description' => __( 'Video ID.', 'vidshop-for-woocommerce' ),
						),
					),
				),
			)
		);

		// Add to cart
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/add-to-cart',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'add_to_cart' ),
					'permission_callback' => array( $this, 'check_public_permission' ),
					'args'                => array(
						'id'           => array(
							'required'    => true,
							'type'        => 'integer',
							'description' => __( 'Product ID.', 'vidshop-for-woocommerce' ),
						),
						'quantity'     => array(
							'type'        => 'integer',
							'default'     => 1,
							'description' => __( 'Quantity.', 'vidshop-for-woocommerce' ),
						),
						'variation_id' => array(
							'type'        => 'integer',
							'default'     => 0,
							'description' => __( 'Variation ID.', 'vidshop-for-woocommerce' ),
						),
						'video_id'     => array(
							'required'    => true,
							'type'        => 'integer',
							'description' => __( 'Video ID.', 'vidshop-for-woocommerce' ),
						),
						'session_token' => array(
							'type'              => 'string',
							'description'       => __( 'Analytics session token, when the viewer already has one.', 'vidshop-for-woocommerce' ),
							'sanitize_callback' => 'sanitize_text_field',
						),
						'visitor_id'    => array(
							'type'              => 'string',
							'description'       => __( 'Visitor fingerprint, used to open a session when there is none yet.', 'vidshop-for-woocommerce' ),
							'sanitize_callback' => 'sanitize_text_field',
						),
					),
				),
			)
		);

		// Remove from cart
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/remove-from-cart',
			array(
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'remove_from_cart' ),
					'permission_callback' => array( $this, 'check_public_permission' ),
					'args'                => array(
						'item_key' => array(
							'required'    => true,
							'type'        => 'string',
							'description' => __( 'Item key.', 'vidshop-for-woocommerce' ),
						),
					),
				),
			)
		);

		// Update quantity
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/update-quantity',
			array(
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_quantity' ),
					'permission_callback' => array( $this, 'check_public_permission' ),
					'args'                => array(
						'item_key' => array(
							'required'    => true,
							'type'        => 'string',
							'description' => __( 'Item key.', 'vidshop-for-woocommerce' ),
						),
						'quantity' => array(
							'required'    => true,
							'type'        => 'integer',
							'description' => __( 'Quantity.', 'vidshop-for-woocommerce' ),
						),
					),
				),
			)
		);
	}

	/**
	 * Get product by ID
	 *
	 * @param WP_REST_Request $request Request object.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_item( $request ) {
		$product_id = $request->get_param( 'id' );
		$video_id   = $request->get_param( 'video_id' );
		$valid      = $this->get_product_and_video( $request );

		if ( is_wp_error( $valid ) ) {
			return $valid;
		}

		// Skip the view increment for admin storefront-builder previews.
		if ( ! $request->get_param( 'preview' ) ) {
			Video_Product_Stats_Model::increment_view( $video_id, $product_id, $this->public_storefront_id( $request->get_param( 'storefront_id' ) ) );
		}

		return new WP_REST_Response( $this->woocommerce->prepare_product( $product_id ) );
	}

	/**
	 * Add to cart
	 *
	 * @param WP_REST_Request $request Request object.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function add_to_cart( $request ) {
		$product_id           = $request->get_param( 'id' );
		$video_id             = $request->get_param( 'video_id' );
		$quantity             = $request->get_param( 'quantity' );
		$variation_id         = $request->get_param( 'variation_id' );
		$variation_attributes = $request->get_param( 'variation_attributes' );
		$data                 = $this->get_product_and_video( $request );

		if ( is_wp_error( $data ) ) {
			return $data;
		}

		$product = $data['product'];

		if ( ! $this->woocommerce->validate_product_variation( $product, $variation_id ) ) {
			return new WP_Error( 'variation_id_required', __( 'Variation ID is required for variable products.', 'vidshop-for-woocommerce' ), array( 'status' => 400 ) );
		}

		$storefront_id = $this->public_storefront_id( $request->get_param( 'storefront_id' ) );

		// Resolve the viewing session and queue the attribution BEFORE adding to the cart — the
		// stamp is applied by a filter that WooCommerce runs inside add_to_cart().
		$attribution = new Order_Attribution();
		$session     = $attribution->resolve_session(
			(string) $request->get_param( 'session_token' ),
			(string) $request->get_param( 'visitor_id' ),
			$storefront_id
		);

		if ( ! empty( $session['id'] ) ) {
			$attribution->set_pending_attribution(
				array(
					'session_id'    => $session['id'],
					'session_token' => $session['token'],
					'video_id'      => (int) $video_id,
					'storefront_id' => $storefront_id,
				)
			);
		}

		$cart_item_key = $this->woocommerce->add_to_cart( $product_id, $quantity, $variation_id, $variation_attributes );

		if ( ! $cart_item_key ) {
			// Hand back WooCommerce's own wording ("You cannot add that amount ... we have 3 in
			// stock") so the shopper learns why, instead of a generic retry prompt.
			$reason = $this->woocommerce->get_last_cart_error();

			return new WP_Error(
				'product_not_added_to_cart',
				$reason ? $reason : __( 'Product not added to cart.', 'vidshop-for-woocommerce' ),
				array( 'status' => 400 )
			);
		}

		Video_Product_Stats_Model::increment_add_to_cart( $video_id, $product_id, $storefront_id );

		/*
		 * The counter above is the per-product lifetime total, and it is not dated — one cumulative
		 * row per video+product, stamped `created_at` when the pairing was first made and never
		 * touched again. Reporting filtered that column by date, which asks when the *pairing* was
		 * created rather than when the add-to-carts happened, so every window after that day
		 * returned zero and the dashboard's Conversion Rate read 0% on every range but All time.
		 *
		 * This row is the dated fact. Unlike the view and checkout events it is deliberately not
		 * deduplicated per session: adding the same product twice is two add-to-carts.
		 */
		if ( ! empty( $session['id'] ) ) {
			Video_Event_Model::create_without_validation(
				array(
					'session_id' => (int) $session['id'],
					'video_id'   => (int) $video_id,
					'event_type' => 'add_to_cart',
				)
			);
		}

		$cart_data = $this->woocommerce->get_cart_data();

		// Hand back the token when we minted one, so the widget adopts it instead of opening a
		// second session on its next tracking batch.
		if ( ! empty( $session['token'] ) ) {
			$cart_data['session_token'] = $session['token'];
		}

		return new WP_REST_Response( $cart_data, 200 );
	}

	/**
	 * Get product and video.
	 *
	 *  @param WP_REST_Request $request Request object.
	 *
	 * @return array|WP_Error
	 */
	protected function get_product_and_video( $request ) {
		$product_id = $request->get_param( 'id' );
		$video_id   = $request->get_param( 'video_id' );
		$product    = $this->woocommerce->get_product( $product_id );
		$video      = Video_Model::find( $video_id );
		$is_private = $this->check_private_permission( $request );

		// Shoppers only reach products the store shows them; others answer like a missing id.
		if ( ! $product || ( ! $is_private && ! $this->is_public_product( $product ) ) ) {
			return new WP_Error( 'product_not_found', __( 'Product not found.', 'vidshop-for-woocommerce' ), array( 'status' => 404 ) );
		}

		// Shoppers only reach published videos, like GET /videos/{id}.
		if ( ! $video || ( ! $is_private && 'published' !== $video->status ) ) {
			return new WP_Error( 'video_not_found', __( 'Video not found.', 'vidshop-for-woocommerce' ), array( 'status' => 404 ) );
		}

		// Shoppers only reach products tagged on that video, so product ids cannot be walked.
		if ( ! $is_private && ! $this->is_video_product( (int) $video_id, (int) $product_id ) ) {
			return new WP_Error( 'product_not_found', __( 'Product not found.', 'vidshop-for-woocommerce' ), array( 'status' => 404 ) );
		}

		return array(
			'product' => $product,
			'video'   => $video,
		);
	}

	/**
	 * Whether the product is tagged on the video.
	 *
	 * @param int $video_id   Video id.
	 * @param int $product_id Product id.
	 * @return bool
	 */
	protected function is_video_product( $video_id, $product_id ) {
		global $wpdb;

		$table = ( new Video_Product_Relationship_Table() )->get_full_table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is ours; one indexed lookup per shopper request.
		$found = $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$table} WHERE video_id = %d AND product_id = %d LIMIT 1", $video_id, $product_id ) );

		return null !== $found;
	}

	/**
	 * Remove from cart
	 *
	 * @param WP_REST_Request $request Request object.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function remove_from_cart( $request ) {
		$item_key = $request->get_param( 'item_key' );

		$result = $this->woocommerce->remove_from_cart( $item_key );

		if ( ! $result ) {
			return new WP_Error( 'product_not_removed_from_cart', __( 'Failed to remove item from cart.', 'vidshop-for-woocommerce' ), array( 'status' => 400 ) );
		}

		return new WP_REST_Response( $this->woocommerce->get_cart_data(), 200 );
	}

	/**
	 * Update quantity
	 *
	 * @param WP_REST_Request $request Request object.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function update_quantity( $request ) {
		$item_key = $request->get_param( 'item_key' );
		$quantity = $request->get_param( 'quantity' );

		$result = $this->woocommerce->update_quantity( $item_key, $quantity );

		if ( ! $result ) {
			$reason = $this->woocommerce->get_last_cart_error();

			return new WP_Error(
				'quantity_not_updated',
				$reason ? $reason : __( 'Failed to update quantity.', 'vidshop-for-woocommerce' ),
				array( 'status' => 400 )
			);
		}

		return new WP_REST_Response( $this->woocommerce->get_cart_data(), 200 );
	}
}
