<?php
/**
 * Black Friday 2026 sale window and who sees the card.
 *
 * @package vidshop-for-woocommerce
 */

namespace VSFW\Admin\Promotions;

/**
 * The one source of truth for the Black Friday card in VidShop's own admin app.
 *
 * Dates are fixed in UTC. The card shows only to admins, only when VidShop Pro is not active, and
 * only inside VidShop's own screens (the React app reads {@see localized()}). Outside the window
 * {@see localized()} is null and nothing renders.
 *
 * Preview locally from a mu-plugin, for example:
 * add_filter( 'vsfw_black_friday_window', fn( $w ) => array( 'start' => '2026-11-01T00:00:00Z', 'end' => $w['end'] ) );
 */
class Black_Friday {

	/** Sale start, UTC (Mon 16 Nov 2026, 00:00). */
	const START = '2026-11-16T00:00:00Z';

	/** Sale end, UTC (Wed 2 Dec 2026, 08:00 = Tue 1 Dec, 11:59 pm PT). */
	const END = '2026-12-02T08:00:00Z';

	/** The sale coupon, shown as a backup to the checkout auto-apply. */
	const CODE = 'BFDROP26';

	/** Where "Get This Deal" goes (UTM tags are added by deal_url()). */
	const DEAL_URL = 'https://wpcreatix.com/vidshop/#pricing';

	/** UTM campaign for this sale. */
	const UTM_CAMPAIGN = 'black-friday-2026';

	/** Capability needed to see the card. */
	const CAP = 'manage_options';

	/**
	 * The start and end as Unix timestamps, after the `vsfw_black_friday_window` preview filter.
	 *
	 * @return array{start:int,end:int}
	 */
	public static function bounds() {
		$default = array(
			'start' => (int) strtotime( self::START ),
			'end'   => (int) strtotime( self::END ),
		);

		/**
		 * Moves the sale window, for a local preview only. Values may be timestamps or date strings.
		 *
		 * @param array $window array( 'start' => int|string, 'end' => int|string ).
		 */
		$bounds = apply_filters( 'vsfw_black_friday_window', $default );

		if ( ! is_array( $bounds ) || ! isset( $bounds['start'], $bounds['end'] ) ) {
			return $default;
		}

		$start = self::to_timestamp( $bounds['start'] );
		$end   = self::to_timestamp( $bounds['end'] );

		// A broken override falls back to the real dates.
		if ( null === $start || null === $end || $start >= $end ) {
			return $default;
		}

		return array(
			'start' => $start,
			'end'   => $end,
		);
	}

	/**
	 * Whether the sale is running at the given time (now by default).
	 *
	 * @param int|null $now Unix timestamp to test, or null for the current time.
	 * @return bool
	 */
	public static function is_live( $now = null ) {
		$now    = null === $now ? time() : (int) $now;
		$bounds = self::bounds();

		return $now >= $bounds['start'] && $now < $bounds['end'];
	}

	/**
	 * Whether VidShop Pro is active on this site (loaded, or reporting itself through the gate).
	 *
	 * @return bool
	 */
	public static function is_pro_active() {
		return defined( 'VIDSHOP_PRO_VERSION' ) || (bool) apply_filters( 'vsfw_is_pro', false );
	}

	/**
	 * Whether the card shows for the current user right now. The date check runs first.
	 *
	 * @return bool
	 */
	public static function is_visible() {
		return self::is_live() && ! self::is_pro_active() && current_user_can( self::CAP );
	}

	/**
	 * The deal link with UTM tags for one placement, keeping the #pricing anchor last.
	 *
	 * @param string $placement Where the link sits: plugin-card, dashboard-notice or plugins-notice.
	 * @return string
	 */
	public static function deal_url( $placement ) {
		$parts = explode( '#', self::DEAL_URL, 2 );
		$url   = add_query_arg(
			array(
				'utm_source'   => 'vidshop-plugin',
				'utm_medium'   => 'wp-admin',
				'utm_campaign' => self::UTM_CAMPAIGN,
				'utm_content'  => sanitize_key( $placement ),
			),
			$parts[0]
		);

		return isset( $parts[1] ) ? $url . '#' . $parts[1] : $url;
	}

	/**
	 * What the admin app needs to draw the card, or null when it must not show.
	 *
	 * @return array{end:int,code:string,url:string}|null
	 */
	public static function localized() {
		if ( ! self::is_visible() ) {
			return null;
		}

		return array(
			'end'  => self::bounds()['end'],
			'code' => self::CODE,
			'url'  => self::deal_url( 'plugin-card' ),
		);
	}

	/**
	 * Reads a timestamp or a date string from the filter; null when it is neither.
	 *
	 * @param mixed $value Raw value.
	 * @return int|null
	 */
	private static function to_timestamp( $value ) {
		if ( is_int( $value ) ) {
			return $value;
		}

		if ( is_string( $value ) && '' !== $value ) {
			$time = is_numeric( $value ) ? (int) $value : strtotime( $value );

			return false === $time ? null : (int) $time;
		}

		return null;
	}
}
