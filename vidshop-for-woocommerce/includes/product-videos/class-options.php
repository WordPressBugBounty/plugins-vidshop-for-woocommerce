<?php
/**
 * Product page video settings.
 *
 * @package vidshop-for-woocommerce
 */

namespace VSFW\Product_Videos;

use VSFW\Interfaces\Settings;
use VSFW\Services\Settings as Settings_Service;

/**
 * Keys, defaults and cleaning for the product page video settings.
 */
class Options {

	/**
	 * Positions on the product page.
	 */
	const BELOW_GALLERY     = 'below_gallery';
	const BELOW_ADD_TO_CART = 'below_add_to_cart';
	const IN_GALLERY        = 'in_gallery';

	/**
	 * Playback modes.
	 */
	const PLAYBACK_AUTOPLAY = 'autoplay';
	const PLAYBACK_TAP      = 'tap';

	/**
	 * Most videos on one product page; change it with the vsfw_product_videos_max filter.
	 */
	const MAX_VIDEOS = 8;

	/**
	 * Default values, stored inside the main settings option.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'product_videos_enabled'  => true,
			'product_videos_position' => self::BELOW_ADD_TO_CART,
			'product_videos_playback' => self::PLAYBACK_AUTOPLAY,
		);
	}

	/**
	 * Position labels, same wording as the settings screen.
	 *
	 * @return array<string, string>
	 */
	public static function position_labels() {
		return array(
			self::BELOW_GALLERY     => __( 'Under the product images', 'vidshop-for-woocommerce' ),
			self::BELOW_ADD_TO_CART => __( 'Under the Add to cart button', 'vidshop-for-woocommerce' ),
			self::IN_GALLERY        => __( 'Inside the product images', 'vidshop-for-woocommerce' ),
		);
	}

	/**
	 * Clean one product page setting.
	 *
	 * @param string $key   Setting key.
	 * @param mixed  $value Raw value.
	 * @return mixed
	 */
	public static function sanitize( $key, $value ) {
		$defaults = static::defaults();

		switch ( $key ) {
			case 'product_videos_enabled':
				return rest_sanitize_boolean( $value );
			case 'product_videos_position':
				return in_array( $value, array( self::BELOW_GALLERY, self::BELOW_ADD_TO_CART, self::IN_GALLERY ), true ) ? $value : $defaults[ $key ];
			case 'product_videos_playback':
				return in_array( $value, array( self::PLAYBACK_AUTOPLAY, self::PLAYBACK_TAP ), true ) ? $value : $defaults[ $key ];
		}

		return $value;
	}

	/**
	 * First plugin version with product page videos.
	 */
	const SINCE = '1.10.0';

	/**
	 * Turn product page videos off on sites updating from an older version, so their pages stay as they were.
	 *
	 * @param string|false $previous Plugin version the site ran before, or false on a fresh install.
	 * @return void
	 */
	public static function maybe_default_off( $previous ) {
		if ( false === $previous || version_compare( (string) $previous, self::SINCE, '>=' ) ) {
			return;
		}

		$stored = get_option( Settings_Service::OPTION_NAME );
		$stored = is_array( $stored ) ? $stored : array();

		// A choice the owner already saved wins.
		if ( array_key_exists( 'product_videos_enabled', $stored ) ) {
			return;
		}

		$stored['product_videos_enabled'] = false;
		update_option( Settings_Service::OPTION_NAME, $stored );
	}

	/**
	 * Current product page settings merged with defaults.
	 *
	 * @param Settings $settings Settings service.
	 * @return array
	 */
	public static function get( Settings $settings ) {
		$stored = $settings->get_all_settings();
		$values = array();

		foreach ( static::defaults() as $key => $default ) {
			$values[ $key ] = ( is_array( $stored ) && array_key_exists( $key, $stored ) ) ? static::sanitize( $key, $stored[ $key ] ) : $default;
		}

		return $values;
	}
}
