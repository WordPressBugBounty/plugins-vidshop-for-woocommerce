<?php
/**
 * Per-product display choices for product page videos.
 *
 * @package vidshop-for-woocommerce
 */

namespace VSFW\Product_Videos;

/**
 * A product's show and position choices, each one "default" (the store setting) or its own value.
 *
 * Playback stays a store-wide setting.
 */
class Display {

	/**
	 * Post meta key holding the product's display choices.
	 */
	const META_KEY = '_vsfw_product_videos_display';

	/**
	 * Follow the store setting.
	 */
	const USE_DEFAULT = 'default';

	/**
	 * Show choices.
	 */
	const SHOW = 'show';
	const HIDE = 'hide';

	/**
	 * Groups in the "Display" part of the box: always visible, or under "More display options".
	 */
	const GROUP_MAIN = 'main';
	const GROUP_MORE = 'more';

	/**
	 * Allowed values per choice; the first one is the default.
	 *
	 * @return array<string, string[]>
	 */
	public static function allowed() {
		return array(
			'show'     => array( self::USE_DEFAULT, self::SHOW, self::HIDE ),
			'position' => array( self::USE_DEFAULT, Options::BELOW_GALLERY, Options::BELOW_ADD_TO_CART, Options::IN_GALLERY ),
		);
	}

	/**
	 * Every choice set to "default".
	 *
	 * @return array{show:string, position:string}
	 */
	public static function defaults() {
		return array_map(
			static function ( $values ) {
				return $values[0];
			},
			static::allowed()
		);
	}

	/**
	 * Clean a raw value into known choices; anything unknown becomes "default".
	 *
	 * @param mixed $raw Raw value.
	 * @return array{show:string, position:string}
	 */
	public static function sanitize( $raw ) {
		$raw   = is_array( $raw ) ? $raw : array();
		$clean = array();

		foreach ( static::allowed() as $key => $values ) {
			$value         = isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) ? sanitize_key( (string) $raw[ $key ] ) : '';
			$clean[ $key ] = in_array( $value, $values, true ) ? $value : $values[0];
		}

		return $clean;
	}

	/**
	 * Whether every choice follows the store setting.
	 *
	 * @param array $clean Clean choices.
	 * @return bool
	 */
	public static function is_default( array $clean ) {
		return static::defaults() === static::sanitize( $clean );
	}

	/**
	 * The product's stored choices, cleaned.
	 *
	 * @param int $product_id Product id.
	 * @return array{show:string, position:string}
	 */
	public static function stored( $product_id ) {
		return static::sanitize( get_post_meta( absint( $product_id ), self::META_KEY, true ) );
	}

	/**
	 * The product's choices, reading the older "hide videos on this product" value as Hide.
	 *
	 * @param int $product_id Product id.
	 * @return array{show:string, position:string}
	 */
	public static function get( $product_id ) {
		$display = static::stored( $product_id );

		if ( self::USE_DEFAULT === $display['show'] && Video_Lookup::MODE_HIDDEN === Video_Lookup::get_override( $product_id )['mode'] ) {
			$display['show'] = self::HIDE;
		}

		return $display;
	}

	/**
	 * The product's stored choices with Show set to Hide, for an older "hidden" value being saved.
	 *
	 * @param int $product_id Product id.
	 * @return array{show:string, position:string}
	 */
	public static function hidden_from_legacy( $product_id ) {
		return array_merge( static::stored( $product_id ), array( 'show' => self::HIDE ) );
	}

	/**
	 * Save the product's choices; all "default" deletes the meta.
	 *
	 * @param int   $product_id Product id.
	 * @param mixed $raw        Raw choices.
	 * @return array{show:string, position:string} Saved choices.
	 */
	public static function save( $product_id, $raw ) {
		$product_id = absint( $product_id );
		$clean      = static::sanitize( $raw );

		if ( static::is_default( $clean ) ) {
			delete_post_meta( $product_id, self::META_KEY );
		} else {
			update_post_meta( $product_id, self::META_KEY, $clean );
		}

		return $clean;
	}

	/**
	 * Save only the Show choice, keeping the product's position; used by Bulk and Quick edit.
	 *
	 * @param int    $product_id Product id.
	 * @param string $show       default, show or hide.
	 * @return array{show:string, position:string} Saved choices.
	 */
	public static function save_show( $product_id, $show ) {
		// An older "hidden" value would win over "default"; drop it so the new choice applies.
		if ( Video_Lookup::MODE_HIDDEN === Video_Lookup::get_override( $product_id )['mode'] ) {
			Video_Lookup::save_override( $product_id, array() );
		}

		return static::save( $product_id, array_merge( static::stored( $product_id ), array( 'show' => $show ) ) );
	}

	/**
	 * Settings that apply on this product's page: the product's choice, else the store setting.
	 *
	 * @param int   $product_id Product id.
	 * @param array $site       Store settings from Options::get().
	 * @return array{enabled:bool, position:string, playback:string}
	 */
	public static function resolve( $product_id, array $site ) {
		$site     = array_merge( Options::defaults(), $site );
		$override = static::get( $product_id );
		$enabled  = (bool) $site['product_videos_enabled'];

		if ( self::USE_DEFAULT !== $override['show'] ) {
			$enabled = self::SHOW === $override['show'];
		}

		$resolved = array(
			'enabled'  => $enabled,
			'position' => self::USE_DEFAULT === $override['position'] ? $site['product_videos_position'] : $override['position'],
			'playback' => $site['product_videos_playback'],
		);

		/**
		 * Filters the product page video settings that apply to one product.
		 *
		 * @since 1.10.0
		 *
		 * @param array $resolved   enabled (bool), position and playback.
		 * @param int   $product_id Product id.
		 * @param array $override   The product's own choices: show and position ("default" = store setting).
		 * @param array $site       Store product_videos_* settings.
		 */
		$resolved = apply_filters( 'vsfw_product_videos_display', $resolved, (int) $product_id, $override, $site );
		$resolved = is_array( $resolved ) ? $resolved : array();

		return array(
			'enabled'  => ! empty( $resolved['enabled'] ),
			'position' => Options::sanitize( 'product_videos_position', $resolved['position'] ?? '' ),
			'playback' => Options::sanitize( 'product_videos_playback', $resolved['playback'] ?? '' ),
		);
	}

	/**
	 * VidShop > Settings, where the store defaults live.
	 *
	 * @return string
	 */
	public static function settings_url() {
		return admin_url( 'admin.php?page=vsfw&path=settings' );
	}

	/**
	 * Labels, options and group of each "Display" select, for both product editors.
	 *
	 * @param array $site Store settings from Options::get().
	 * @return array<int, array{key:string, label:string, group:string, options:array<int, array{value:string, label:string}>}>
	 */
	public static function fields( array $site ) {
		$site      = array_merge( Options::defaults(), $site );
		$positions = Options::position_labels();
		$shown     = $site['product_videos_enabled'] ? __( 'Shown', 'vidshop-for-woocommerce' ) : __( 'Hidden', 'vidshop-for-woocommerce' );

		return array(
			array(
				'key'     => 'show',
				'label'   => __( 'Show on this product', 'vidshop-for-woocommerce' ),
				'group'   => self::GROUP_MAIN,
				'options' => array(
					array(
						'value' => self::USE_DEFAULT,
						'label' => static::default_label( $shown ),
					),
					array(
						'value' => self::SHOW,
						'label' => __( 'Show', 'vidshop-for-woocommerce' ),
					),
					array(
						'value' => self::HIDE,
						'label' => __( 'Hide', 'vidshop-for-woocommerce' ),
					),
				),
			),
			array(
				'key'     => 'position',
				'label'   => __( 'Position', 'vidshop-for-woocommerce' ),
				'group'   => self::GROUP_MORE,
				'options' => static::options_with_default( $positions, $site['product_videos_position'] ),
			),
		);
	}

	/**
	 * "Store default (…)" label naming what the product gets.
	 *
	 * @param string $current Label of the store value.
	 * @return string
	 */
	protected static function default_label( $current ) {
		/* translators: %s: the store setting this product gets, for example "Shown" or "Under the product images". */
		return sprintf( __( 'Store default (%s)', 'vidshop-for-woocommerce' ), $current );
	}

	/**
	 * A "Store default (…)" option followed by every value.
	 *
	 * @param array<string, string> $labels  Value => label.
	 * @param string                $current Store value.
	 * @return array<int, array{value:string, label:string}>
	 */
	protected static function options_with_default( array $labels, $current ) {
		$options = array(
			array(
				'value' => self::USE_DEFAULT,
				'label' => static::default_label( $labels[ $current ] ?? reset( $labels ) ),
			),
		);

		foreach ( $labels as $value => $label ) {
			$options[] = array(
				'value' => (string) $value,
				'label' => $label,
			);
		}

		return $options;
	}
}
