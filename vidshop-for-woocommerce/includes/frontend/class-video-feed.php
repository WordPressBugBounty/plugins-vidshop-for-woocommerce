<?php
/**
 * Shared helpers for rendering a VidShop video feed on the frontend.
 *
 * @package vidshop-for-woocommerce
 */

namespace VSFW\Frontend;

/**
 * Video feed helpers used by the shortcode, the product page placement and the block.
 */
class Video_Feed {

	/**
	 * Default shortcode attributes before the `vsfw_video_shortcode_atts` filter.
	 *
	 * @return array
	 */
	public static function default_atts() {
		return array(
			'videos'                    => '',
			'type'                      => 'grid',
			'color-schema'              => '#1e40af',
			'id'                        => '',
			'product'                   => '',
			'play-on-hover'             => 'yes',
			'add-to-cart-action'        => 'modal',
			'auto-open-product-details' => 'no',
			'post-add-to-cart-action'   => 'open_cart',
			'post-add-to-cart-url'      => '',
			'autoplay'                  => 'no',
			'loop'                      => 'no',
			'show-views'                => 'yes',
			'show-likes'                => 'yes',
			'orderby'                   => 'date',
			'order'                     => 'desc',
			'tags'                      => '',
			'tags-operator'             => 'OR',
		);
	}

	/**
	 * Fetch published videos for a feed.
	 *
	 * @param array|null   $ids           Optional explicit video ids, kept in this order.
	 * @param string       $orderby       Order by field.
	 * @param string       $order         Order direction.
	 * @param string|array $tags          Optional tag ids.
	 * @param string       $tags_operator AND or OR.
	 * @return array
	 */
	public static function get_videos( $ids, $orderby = 'date', $order = 'desc', $tags = '', $tags_operator = 'OR' ) {
		$params = array(
			'per_page' => 100,
			'frontend' => true,
			'status'   => 'published',
			'orderby'  => $orderby,
			'order'    => $order,
		);

		if ( $ids ) {
			$params['ids'] = implode( ',', $ids );
		}

		if ( ! empty( $tags ) ) {
			$params['tags']          = is_array( $tags ) ? implode( ',', $tags ) : $tags;
			$params['tags_operator'] = strtoupper( $tags_operator ) === 'AND' ? 'AND' : 'OR';
		}

		$request = new \WP_REST_Request( 'GET', '/vsfw/v1/videos' );
		$request->set_query_params( $params );
		$videos = self::videos_from( rest_do_request( $request ) );

		if ( $videos ) {
			return $videos;
		}

		// Fall back to a direct read.
		return self::videos_from( self::read_videos( $params ) );
	}

	/**
	 * Videos from a list response; empty when the read failed.
	 *
	 * @param mixed $response Response from the videos list.
	 * @return array
	 */
	private static function videos_from( $response ) {
		if ( ! ( $response instanceof \WP_REST_Response ) || $response->is_error() ) {
			return array();
		}

		$data   = $response->get_data();
		$videos = is_array( $data ) && isset( $data['data'] ) ? $data['data'] : array();

		return is_array( $videos ) && ( array() === $videos || wp_is_numeric_array( $videos ) ) ? $videos : array();
	}

	/**
	 * Read the videos list from the controller, with the route's defaults and checks.
	 *
	 * @param array $params Query params.
	 * @return \WP_REST_Response|\WP_Error
	 */
	private static function read_videos( $params ) {
		try {
			$resolver   = new \VSFW\Dependency_Resolver( \VSFW\Service_Container::instance() );
			$class      = \VSFW\REST_API\V1\Videos_Controller::class;
			$controller = ( new \ReflectionClass( $class ) )->newInstanceArgs( $resolver->resolve_dependencies( $class ) );
			$args       = $controller->get_collection_params();

			$request = new \WP_REST_Request( 'GET', '/vsfw/v1/videos' );
			$request->set_query_params( $params );
			$request->set_attributes( array( 'args' => $args ) );

			$defaults = array();
			foreach ( $args as $name => $arg ) {
				if ( is_array( $arg ) && array_key_exists( 'default', $arg ) ) {
					$defaults[ $name ] = $arg['default'];
				}
			}
			$request->set_default_params( $defaults );

			$valid = $request->has_valid_params();
			if ( is_wp_error( $valid ) ) {
				return $valid;
			}

			$sanitized = $request->sanitize_params();
			if ( is_wp_error( $sanitized ) ) {
				return $sanitized;
			}

			return rest_ensure_response( $controller->get_items( $request ) );
		} catch ( \Throwable $e ) {
			return new \WP_Error( 'vsfw_feed_read_failed', $e->getMessage() );
		}
	}

	/**
	 * Enqueue the frontend bundle and let add-ons add theirs.
	 *
	 * @return void
	 */
	public static function enqueue_assets() {
		wp_enqueue_script( 'vsfw-frontend' );
		wp_enqueue_style( 'vsfw-frontend' );

		// Allow developers to add custom scripts/styles if needed.
		do_action( 'vsfw_enqueue_additional_frontend_assets' );
	}

	/**
	 * Build the wrapper the frontend bundle mounts into.
	 *
	 * @param string $id      Unique element id.
	 * @param array  $data    Data blob read by the bundle.
	 * @param string $classes Extra wrapper classes.
	 * @return string
	 */
	public static function wrapper_html( $id, $data, $classes = '' ) {
		$class = trim( 'vsfw-videos-wrapper ' . $classes );

		return sprintf(
			'<div class="%1$s" id="%2$s"><script type="application/json" class="vsfw-shortcode-data">%3$s</script></div>',
			esc_attr( $class ),
			esc_attr( $id ),
			wp_json_encode( $data )
		);
	}
}
