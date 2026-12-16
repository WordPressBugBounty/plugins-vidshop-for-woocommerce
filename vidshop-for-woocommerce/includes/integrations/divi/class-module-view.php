<?php
/**
 * Feed options and front-end output of the Divi 5 module, kept free of Divi classes.
 *
 * @package vidshop-for-woocommerce
 */

namespace VSFW\Integrations\Divi;

use VSFW\Integrations\Feed_Choices;

/**
 * Builds the select options and the front-end HTML for the Divi 5 module.
 */
class Module_View {

	/**
	 * Prefix for feed option keys; builders re-sort plain numeric keys.
	 */
	const KEY_PREFIX = 'feed-';

	/**
	 * Select options: none, saved feeds, then "This product's videos" when offered.
	 *
	 * @param bool $with_current Add "This product's videos".
	 * @return array<string, string>
	 */
	public static function options( $with_current ) {
		$options = array( '' => esc_html__( '— Choose a feed —', 'vidshop-for-woocommerce' ) );

		foreach ( Feed_Choices::feeds() as $id => $name ) {
			$options[ self::KEY_PREFIX . $id ] = esc_html( $name );
		}

		if ( $with_current ) {
			$options[ Feed_Choices::CURRENT_PRODUCT ] = esc_html__( 'This product\'s videos', 'vidshop-for-woocommerce' );
		}

		foreach ( Feed_Choices::extra_choices() as $key => $label ) {
			$options[ $key ] = esc_html( $label );
		}

		return $options;
	}

	/**
	 * Front-end HTML for a chosen value.
	 *
	 * @param mixed $value Feed id, Feed_Choices::CURRENT_PRODUCT or empty.
	 * @return string Empty when there is nothing to show.
	 */
	public static function render( $value ) {
		$shortcode = Feed_Choices::shortcode( self::normalize( $value ) );
		if ( '' === $shortcode ) {
			return '';
		}

		$html = (string) do_shortcode( $shortcode );

		return '' === trim( $html ) ? '' : $html;
	}

	/**
	 * Clean a stored value ("feed-12", "12" or CURRENT_PRODUCT) into a feed id string, CURRENT_PRODUCT or ''.
	 *
	 * @param mixed $value Raw module attribute.
	 * @return string
	 */
	public static function normalize( $value ) {
		$value = is_scalar( $value ) ? trim( (string) $value ) : '';

		if ( Feed_Choices::CURRENT_PRODUCT === $value || Feed_Choices::is_extra_choice( $value ) ) {
			return $value;
		}

		if ( 0 === strpos( $value, self::KEY_PREFIX ) ) {
			$value = substr( $value, strlen( self::KEY_PREFIX ) );
		}

		return ctype_digit( $value ) && absint( $value ) > 0 ? (string) absint( $value ) : '';
	}
}
