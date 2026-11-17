<?php
/**
 * Abstract class for REST controllers
 *
 * @package VidShop
 */

namespace VSFW\REST_API\V1;

use VSFW\Models\Storefront_Model;
use WP_REST_Controller;

/**
 * Abstract class for REST controllers
 */
abstract class REST_Controller extends WP_REST_Controller {

	/**
	 * Endpoint namespace.
	 *
	 * @var string
	 */
	protected $namespace = 'vsfw/v1';

	/**
	 * Base route
	 *
	 * @var string
	 */
	protected $rest_base = '';

	/**
	 * Check public permission
	 *
	 * @return bool
	 */
	public function check_public_permission() {
		return true;
	}

	/**
	 * Check private permission
	 *
	 * @param \WP_REST_Request $request Request object.
	 *
	 * @return bool
	 */
	public function check_private_permission( $request ) {
		return current_user_can( 'manage_options' ) && ! $request->get_param( 'frontend' );
	}

	/**
	 * Whether a shopper may see a product: published and not password-protected.
	 *
	 * Matches WooCommerce's public Store API, which only serves published products.
	 *
	 * @param \WC_Product|false|null $product Product.
	 * @return bool
	 */
	protected function is_public_product( $product ) {
		if ( ! is_object( $product ) || ! is_callable( array( $product, 'get_status' ) ) ) {
			return false;
		}

		$visible = 'publish' === $product->get_status() && '' === (string) $product->get_post_password();

		/**
		 * Filters whether a product may be shown to shoppers by the VidShop REST API.
		 *
		 * @param bool        $visible Whether the product is public.
		 * @param \WC_Product $product Product.
		 */
		return (bool) apply_filters( 'vsfw_is_public_product', $visible, $product );
	}

	/**
	 * A storefront id sent by a shopper, kept only when it is a published storefront.
	 *
	 * @param mixed $storefront_id Raw storefront id.
	 * @return int The id, or 0 for a missing, draft or trashed storefront.
	 */
	protected function public_storefront_id( $storefront_id ) {
		$storefront_id = absint( $storefront_id );

		if ( ! $storefront_id ) {
			return 0;
		}

		$storefront = Storefront_Model::find( $storefront_id );

		return ( $storefront && 'published' === $storefront->status ) ? $storefront_id : 0;
	}
}
