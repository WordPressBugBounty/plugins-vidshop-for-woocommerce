<?php
/**
 * REST access to a product's "VidShop videos" choices.
 *
 * @package vidshop-for-woocommerce
 */

namespace VSFW\Product_Videos;

/**
 * Registers the videos and display meta and routes REST saves through Video_Lookup and Display.
 */
class Product_Meta {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register' ) );
		add_filter( 'woocommerce_rest_pre_insert_product_object', array( $this, 'clean_wc_request' ), 10, 2 );
		add_action( 'woocommerce_rest_insert_product_object', array( $this, 'save_wc_request' ), 10, 2 );
		add_action( 'rest_after_insert_product', array( $this, 'save_wp_request' ), 10, 2 );
	}

	/**
	 * Register both meta keys for wp/v2 REST and every meta write.
	 *
	 * @return void
	 */
	public function register() {
		$this->register_display();

		register_post_meta(
			'product',
			Video_Lookup::META_KEY,
			array(
				'type'              => 'object',
				'description'       => __( 'Which VidShop videos show on this product page, and their order.', 'vidshop-for-woocommerce' ),
				'single'            => true,
				'default'           => array(
					'mode' => Video_Lookup::MODE_AUTO,
					'ids'  => array(),
				),
				'sanitize_callback' => array( $this, 'sanitize' ),
				'auth_callback'     => array( $this, 'can_edit' ),
				'show_in_rest'      => array(
					'schema' => array(
						'type'                 => 'object',
						'additionalProperties' => false,
						'properties'           => array(
							'mode' => array(
								'type' => 'string',
								'enum' => array( Video_Lookup::MODE_AUTO, Video_Lookup::MODE_CUSTOM, Video_Lookup::MODE_HIDDEN ),
							),
							'ids'  => array(
								'type'  => 'array',
								'items' => array( 'type' => 'integer' ),
							),
						),
					),
				),
			)
		);
	}

	/**
	 * Register the display meta: show and position, each "default" or the product's own value.
	 *
	 * @return void
	 */
	public function register_display() {
		$properties = array();

		foreach ( Display::allowed() as $key => $values ) {
			$properties[ $key ] = array(
				'type' => 'string',
				'enum' => $values,
			);
		}

		register_post_meta(
			'product',
			Display::META_KEY,
			array(
				'type'              => 'object',
				'description'       => __( 'Whether, where and how VidShop videos show on this product page; "default" follows VidShop > Settings.', 'vidshop-for-woocommerce' ),
				'single'            => true,
				'default'           => Display::defaults(),
				'sanitize_callback' => array( $this, 'sanitize_display' ),
				'auth_callback'     => array( $this, 'can_edit' ),
				'show_in_rest'      => array(
					'schema' => array(
						'type'                 => 'object',
						'additionalProperties' => false,
						'properties'           => $properties,
					),
				),
			)
		);
	}

	/**
	 * Display meta sanitize callback.
	 *
	 * @param mixed $value Raw value.
	 * @return array{show:string, position:string}
	 */
	public function sanitize_display( $value ) {
		return Display::sanitize( $value );
	}

	/**
	 * Meta sanitize callback.
	 *
	 * @param mixed $value Raw value.
	 * @return array{mode:string, ids:int[]}
	 */
	public function sanitize( $value ) {
		return Video_Lookup::sanitize_override( $value );
	}

	/**
	 * Meta auth callback: only users who can edit the product.
	 *
	 * @param bool   $allowed  Current decision.
	 * @param string $meta_key Meta key.
	 * @param int    $post_id  Product id.
	 * @param int    $user_id  User being checked.
	 * @return bool
	 */
	public function can_edit( $allowed, $meta_key, $post_id, $user_id = 0 ) {
		return user_can( $user_id ? (int) $user_id : get_current_user_id(), 'edit_post', (int) $post_id );
	}

	/**
	 * Our values in a WooCommerce REST `meta_data` list.
	 *
	 * @param mixed $meta_data Request meta_data.
	 * @return array<string, mixed> Sent values keyed by meta key.
	 */
	protected function submitted( $meta_data ) {
		$sent = array();

		foreach ( is_array( $meta_data ) ? $meta_data : array() as $meta ) {
			if ( is_array( $meta ) && isset( $meta['key'] ) && in_array( $meta['key'], array( Video_Lookup::META_KEY, Display::META_KEY ), true ) ) {
				$sent[ $meta['key'] ] = isset( $meta['value'] ) ? $meta['value'] : null;
			}
		}

		return $sent;
	}

	/**
	 * Clean sent values; an older "hidden" videos value turns into Hide unless display was sent too.
	 *
	 * @param int                  $product_id Product id.
	 * @param array<string, mixed> $sent       Sent values keyed by meta key.
	 * @return array{0:array|null, 1:array|null} Videos choice and display choices, null when not sent.
	 */
	protected function clean_sent( $product_id, array $sent ) {
		$videos  = array_key_exists( Video_Lookup::META_KEY, $sent ) ? Video_Lookup::clean_for_product( $product_id, $sent[ Video_Lookup::META_KEY ] ) : null;
		$display = array_key_exists( Display::META_KEY, $sent ) ? Display::sanitize( $sent[ Display::META_KEY ] ) : null;

		if ( $videos && Video_Lookup::MODE_HIDDEN === $videos['mode'] ) {
			$videos  = Video_Lookup::sanitize_override( array() );
			$display = null === $display ? Display::hidden_from_legacy( $product_id ) : $display;
		}

		return array( $videos, $display );
	}

	/**
	 * Set or remove one meta value on a product object.
	 *
	 * @param \WC_Product $product Product.
	 * @param string      $key     Meta key.
	 * @param array|null  $value   Value, null to remove.
	 * @return void
	 */
	protected function set_object_meta( $product, $key, $value ) {
		if ( null === $value ) {
			$product->delete_meta_data( $key );
		} else {
			$product->update_meta_data( $key, $value );
		}
	}

	/**
	 * Clean the values on the product before WooCommerce saves it, so the response matches what is stored.
	 *
	 * @param \WC_Product      $product Product about to be saved.
	 * @param \WP_REST_Request $request Request.
	 * @return \WC_Product
	 */
	public function clean_wc_request( $product, $request ) {
		$sent = $this->submitted( $request['meta_data'] );

		if ( ! $sent || ! is_object( $product ) || ! is_callable( array( $product, 'update_meta_data' ) ) ) {
			return $product;
		}

		list( $videos, $display ) = $this->clean_sent( $product->get_id(), $sent );

		if ( null !== $videos ) {
			$this->set_object_meta( $product, Video_Lookup::META_KEY, Video_Lookup::MODE_AUTO === $videos['mode'] ? null : $videos );
		}

		if ( null !== $display ) {
			$this->set_object_meta( $product, Display::META_KEY, Display::is_default( $display ) ? null : $display );
		}

		return $product;
	}

	/**
	 * After a WooCommerce REST save (the new product editor), run the shared save points.
	 *
	 * @param \WC_Product      $product Saved product.
	 * @param \WP_REST_Request $request Request.
	 * @return void
	 */
	public function save_wc_request( $product, $request ) {
		$sent = $this->submitted( $request['meta_data'] );

		if ( $sent && is_object( $product ) && is_callable( array( $product, 'get_id' ) ) ) {
			$this->save( $product->get_id(), $sent );
		}
	}

	/**
	 * After a wp/v2 REST save that sent our meta, drop untagged ids and run the shared save points.
	 *
	 * @param \WP_Post         $post    Saved product.
	 * @param \WP_REST_Request $request Request.
	 * @return void
	 */
	public function save_wp_request( $post, $request ) {
		$meta = $request['meta'];
		$sent = array();

		if ( ! is_array( $meta ) ) {
			return;
		}

		// WordPress already wrote the sanitized values; read them back.
		if ( array_key_exists( Video_Lookup::META_KEY, $meta ) ) {
			$sent[ Video_Lookup::META_KEY ] = Video_Lookup::get_override( $post->ID );
		}

		if ( array_key_exists( Display::META_KEY, $meta ) ) {
			$sent[ Display::META_KEY ] = Display::stored( $post->ID );
		}

		if ( $sent ) {
			$this->save( $post->ID, $sent );
		}
	}

	/**
	 * Save sent values: videos through Video_Lookup::save_override(), then display, so a sent display wins.
	 *
	 * @param int                  $product_id Product id.
	 * @param array<string, mixed> $sent       Sent values keyed by meta key.
	 * @return void
	 */
	protected function save( $product_id, array $sent ) {
		list( $videos, $display ) = $this->clean_sent( $product_id, $sent );

		if ( null !== $videos ) {
			Video_Lookup::save_override( $product_id, $videos );
		}

		if ( null !== $display ) {
			Display::save( $product_id, $display );
		}
	}
}
