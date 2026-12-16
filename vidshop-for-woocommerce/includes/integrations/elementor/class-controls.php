<?php
/**
 * Option lists and panel markup for the feed widget controls.
 *
 * @package vidshop-for-woocommerce
 */

namespace VSFW\Integrations\Elementor;

use VSFW\Integrations\Feed_Choices;

/**
 * Builds the Feed select options and the panel links.
 */
class Controls {

	/**
	 * Prefix of a feed option key; numeric keys would be re-sorted by the editor JS.
	 */
	const KEY_PREFIX = 'feed-';

	/**
	 * Options for the Feed select; Elementor prints titles unescaped, so escape here.
	 *
	 * @param array<int, string> $feeds        Saved feeds as id => name.
	 * @param bool               $with_current Add "This product's videos".
	 * @return array<string, string>
	 */
	public static function feed_options( $feeds, $with_current ) {
		$options = array( '' => esc_html__( '— Choose a feed —', 'vidshop-for-woocommerce' ) );

		foreach ( $feeds as $id => $name ) {
			$options[ self::feed_key( $id ) ] = esc_html( $name );
		}

		if ( $with_current ) {
			$options[ Feed_Choices::CURRENT_PRODUCT ] = esc_html__( "This product's videos", 'vidshop-for-woocommerce' );
		}

		foreach ( Feed_Choices::extra_choices() as $key => $label ) {
			$options[ $key ] = esc_html( $label );
		}

		return $options;
	}

	/**
	 * Select key for one feed.
	 *
	 * @param int $id Feed id.
	 * @return string
	 */
	public static function feed_key( $id ) {
		return self::KEY_PREFIX . absint( $id );
	}

	/**
	 * Feed id or CURRENT_PRODUCT for a saved select value.
	 *
	 * @param mixed $value Saved value: "feed-12", "current-product" or a bare id.
	 * @return int|string
	 */
	public static function choice( $value ) {
		$value = (string) $value;

		if ( Feed_Choices::CURRENT_PRODUCT === $value || Feed_Choices::is_extra_choice( $value ) ) {
			return $value;
		}

		if ( 0 === strpos( $value, self::KEY_PREFIX ) ) {
			$value = substr( $value, strlen( self::KEY_PREFIX ) );
		}

		return ctype_digit( $value ) ? absint( $value ) : 0;
	}

	/**
	 * "Edit this feed" link for one feed.
	 *
	 * @param int $id Feed id.
	 * @return string
	 */
	public static function edit_link( $id ) {
		return self::link( Feed_Choices::edit_feed_url( $id ), __( 'Edit this feed', 'vidshop-for-woocommerce' ) );
	}

	/**
	 * "Create a new feed" link for the panel.
	 *
	 * @return string
	 */
	public static function new_feed_link() {
		return self::link( Feed_Choices::new_feed_url(), __( 'Create a new feed', 'vidshop-for-woocommerce' ) );
	}

	/**
	 * Panel hint under the links.
	 *
	 * @param bool $has_feeds    Whether any feed exists.
	 * @param bool $with_current Whether "This product's videos" is offered.
	 * @return string
	 */
	public static function help( $has_feeds, $with_current ) {
		$first = $has_feeds
			? esc_html__( 'Layout, colors and videos come from the feed builder, so edit the feed to change how it looks.', 'vidshop-for-woocommerce' )
			: esc_html__( 'You have no video feeds yet. Create one, then reload this page to pick it.', 'vidshop-for-woocommerce' );

		if ( ! $with_current ) {
			return $first;
		}

		return $first . '<br><br>' . esc_html__( '"This product\'s videos" is for single product templates. Outside a product page it shows nothing.', 'vidshop-for-woocommerce' );
	}

	/**
	 * Link that opens in a new tab.
	 *
	 * @param string $url   Link target.
	 * @param string $label Link text.
	 * @return string
	 */
	private static function link( $url, $label ) {
		return sprintf(
			'<a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s<span class="elementor-screen-only"> %3$s</span> <span aria-hidden="true">&#8599;</span></a>',
			esc_url( $url ),
			esc_html( $label ),
			esc_html__( '(opens in a new tab)', 'vidshop-for-woocommerce' )
		);
	}
}
