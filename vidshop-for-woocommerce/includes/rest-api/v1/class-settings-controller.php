<?php
/**
 * Settings Controller
 *
 * @package VidShop
 */

namespace VSFW\REST_API\V1;

use VSFW\Interfaces\Settings;
use VSFW\Product_Videos\Options;
use VSFW\Services\Price_Format;
use WP_REST_Server;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Settings Controller
 */
class Settings_Controller extends REST_Controller {

	/**
	 * Settings service
	 *
	 * @var Settings
	 */
	protected $settings;

	/**
	 * Base route
	 *
	 * @var string
	 */
	protected $rest_base = 'settings';

	/**
	 * Constructor
	 *
	 * @param Settings $settings Settings service
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Register routes
	 */
	public function register_routes() {
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base,
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_items' ),
					'permission_callback' => array( $this, 'check_private_permission' ),
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_items' ),
					'permission_callback' => array( $this, 'check_private_permission' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_items' ),
					'permission_callback' => array( $this, 'check_private_permission' ),
				),
			)
		);
	}

	/**
	 * Get schema.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public function get_schema() {
		return array(
			'$schema'    => 'http://json-schema.org/draft-04/schema#',
			'title'      => 'vidshop-settings',
			'type'       => 'object',
			'properties' => array(
				'allow_anonymous_likes'   => array(
					'type'        => 'boolean',
					'description' => 'Allow anonymous likes',
				),
				'product_row_arrows'      => array(
					'type'        => 'boolean',
					'description' => 'Show arrows on the product row in the video player on desktop.',
				),
				'product_link_target'     => array(
					'type'        => 'string',
					'description' => 'Open product pages in the same tab or a new tab.',
					'enum'        => array( 'same', 'new' ),
				),
				'stock_message'           => array(
					'type'        => 'string',
					'description' => 'Stock message in the player: auto (VidShop look, respects WooCommerce never/low), woocommerce (exactly like WooCommerce) or never.',
					'enum'        => array( 'auto', 'woocommerce', 'never' ),
				),
				'currency_position'       => array(
					'type'        => 'string',
					'description' => 'Currency position. Empty string means inherit from WooCommerce.',
					'enum'        => array( '', 'left', 'right', 'left_space', 'right_space' ),
				),
				'price_thousand_sep'      => array(
					'type'        => array( 'string', 'null' ),
					'description' => 'Price thousand separator. Null means inherit from WooCommerce.',
				),
				'price_decimal_sep'       => array(
					'type'        => array( 'string', 'null' ),
					'description' => 'Price decimal separator. Null means inherit from WooCommerce.',
				),
				'price_num_decimals'      => array(
					'type'        => array( 'integer', 'null' ),
					'description' => 'Number of decimals. Null means inherit from WooCommerce.',
				),
				'product_videos_enabled'  => array(
					'type'        => 'boolean',
					'description' => 'Show tagged videos on single product pages.',
				),
				'product_videos_position' => array(
					'type'        => 'string',
					'description' => 'Where product videos appear on the product page.',
					'enum'        => array( Options::BELOW_GALLERY, Options::BELOW_ADD_TO_CART, Options::IN_GALLERY ),
				),
				'product_videos_playback' => array(
					'type'        => 'string',
					'description' => 'Play product videos muted when visible, or only on tap.',
					'enum'        => array( Options::PLAYBACK_AUTOPLAY, Options::PLAYBACK_TAP ),
				),
			),
			'default'    => array_merge(
				array(
					'allow_anonymous_likes' => false,
					'product_row_arrows'    => true,
					'product_link_target'   => 'new',
					'stock_message'         => 'auto',
					'currency_position'     => '',
					'price_thousand_sep'    => null,
					'price_decimal_sep'     => null,
					'price_num_decimals'    => null,
				),
				Options::defaults()
			),
		);
	}

	/**
	 * Get items.
	 *
	 * @since 1.0.0
	 *
	 * @param WP_REST_Request $request
	 *
	 * @return WP_REST_Response
	 */
	public function get_items( $request ) {
		$schema   = $this->get_schema();
		$default  = $schema['default'];
		$settings = $this->settings->get_all_settings();
		$settings = Price_Format::clean_all( wp_parse_args( $settings, $default ) );

		return new WP_REST_Response( $settings );
	}

	/**
	 * Clean one setting before it is saved.
	 *
	 * @param string $key   Setting key.
	 * @param mixed  $value Raw value.
	 * @return mixed
	 */
	private function sanitize_setting( $key, $value ) {
		if ( 'allow_anonymous_likes' === $key || 'product_row_arrows' === $key ) {
			return rest_sanitize_boolean( $value );
		}

		if ( 'product_link_target' === $key ) {
			return 'same' === $value ? 'same' : 'new';
		}

		if ( 'stock_message' === $key ) {
			return in_array( $value, array( 'woocommerce', 'never' ), true ) ? $value : 'auto';
		}

		if ( Price_Format::handles( $key ) ) {
			return Price_Format::sanitize( $key, $value );
		}

		return Options::sanitize( $key, $value );
	}

	/**
	 * Update items.
	 *
	 * @since 1.0.0
	 *
	 * @param WP_REST_Request $request
	 *
	 * @return WP_REST_Response
	 */
	public function update_items( $request ) {
		$schema   = $this->get_schema();
		$default  = $schema['default'];
		$settings = $this->settings->get_all_settings();
		$settings = wp_parse_args( $settings, $default );
		$params   = $request->get_param( 'settings' );
		foreach ( (array) $params as $key => $value ) {
			if ( array_key_exists( $key, $default ) ) {
				$settings[ $key ] = $this->sanitize_setting( $key, $value );
			}
		}

		$updated = $this->settings->update_all_settings( $settings );

		if ( $updated ) {
			do_action( 'vsfw_purge_page_cache' );
		}

		return new WP_REST_Response( $this->settings->get_all_settings() );
	}

	/**
	 * Delete items.
	 *
	 * @since 1.0.0
	 *
	 * @param WP_REST_Request $request
	 *
	 * @return WP_REST_Response
	 */
	public function delete_items( $request ) {
		$this->settings->delete_all_settings();

		return new WP_REST_Response( true );
	}
}
