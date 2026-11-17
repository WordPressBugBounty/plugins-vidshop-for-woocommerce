<?php
/**
 * Cleaning for the price format settings.
 *
 * @package vidshop-for-woocommerce
 */

namespace VSFW\Services;

/**
 * Keeps the price format overrides to plain, short values on save and on read.
 */
class Price_Format {

	/**
	 * Setting keys this class cleans.
	 */
	const KEYS = array( 'currency_position', 'price_thousand_sep', 'price_decimal_sep', 'price_num_decimals' );

	/**
	 * Allowed currency positions; empty means "use the WooCommerce setting".
	 */
	const POSITIONS = array( '', 'left', 'right', 'left_space', 'right_space' );

	/**
	 * Longest separator kept, in characters.
	 */
	const MAX_SEPARATOR_LENGTH = 3;

	/**
	 * Most decimals kept; more would only slow down price formatting.
	 */
	const MAX_DECIMALS = 10;

	/**
	 * Whether a setting key is a price format key.
	 *
	 * @param string $key Setting key.
	 * @return bool
	 */
	public static function handles( $key ) {
		return in_array( $key, self::KEYS, true );
	}

	/**
	 * Clean one price format setting.
	 *
	 * @param string $key   Setting key.
	 * @param mixed  $value Raw value.
	 * @return string|int|null Null means "use the WooCommerce setting".
	 */
	public static function sanitize( $key, $value ) {
		switch ( $key ) {
			case 'currency_position':
				return is_string( $value ) && in_array( $value, self::POSITIONS, true ) ? $value : '';
			case 'price_thousand_sep':
			case 'price_decimal_sep':
				return static::separator( $value );
			case 'price_num_decimals':
				return static::decimals( $value );
		}

		return $value;
	}

	/**
	 * Clean a separator to short plain text.
	 *
	 * @param mixed $value Raw value.
	 * @return string|null
	 */
	public static function separator( $value ) {
		if ( null === $value || ! is_scalar( $value ) || is_bool( $value ) ) {
			return null;
		}

		// Same as wp_strip_all_tags() without its trim, so a space separator stays.
		$text = (string) preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', (string) $value );
		$text = strip_tags( $text ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- wp_strip_all_tags() would trim a space separator.

		// No markup characters or control characters left.
		$text = (string) preg_replace( '/[<>\x00-\x1F\x7F]/u', '', $text );

		return mb_substr( $text, 0, self::MAX_SEPARATOR_LENGTH );
	}

	/**
	 * Clean the number of decimals.
	 *
	 * @param mixed $value Raw value.
	 * @return int|null
	 */
	public static function decimals( $value ) {
		if ( null === $value || '' === $value || ! is_numeric( $value ) ) {
			return null;
		}

		return min( absint( $value ), self::MAX_DECIMALS );
	}

	/**
	 * Clean every price format key in a settings array.
	 *
	 * @param mixed $settings Stored settings.
	 * @return array
	 */
	public static function clean_all( $settings ) {
		$settings = is_array( $settings ) ? $settings : array();

		foreach ( self::KEYS as $key ) {
			if ( array_key_exists( $key, $settings ) ) {
				$settings[ $key ] = static::sanitize( $key, $settings[ $key ] );
			}
		}

		return $settings;
	}
}
