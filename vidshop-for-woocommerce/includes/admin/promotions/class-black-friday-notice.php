<?php
/**
 * Black Friday 2026 admin notice on the Dashboard and the Plugins screen.
 *
 * @package vidshop-for-woocommerce
 */

namespace VSFW\Admin\Promotions;

/**
 * A dismissible WordPress notice for the Black Friday sale (wordpress.org guideline 11).
 *
 * Shows only on the Dashboard and the Plugins screen, only while {@see Black_Friday::is_visible()}
 * is true, and only until the user closes it. Each WPCreatix plugin shows its own notice.
 */
class Black_Friday_Notice {

	/** Per-user meta key set when the notice is closed (one key per campaign year). */
	const DISMISSED_META = 'vsfw_bf26_notice_dismissed';

	/** AJAX action and nonce name for the dismiss call. */
	const ACTION = 'vsfw_dismiss_bf26_notice';

	/** Flag (global + filter) set once this notice printed, so it never prints twice on one page. */
	const PRINTED_FLAG = 'vsfw_bf26_admin_notice_done';

	/** Screens the notice may show on. */
	const SCREENS = array( 'dashboard', 'plugins' );

	/** Asset handle for the CSS and the JS. */
	const HANDLE = 'vsfw-bf26-notice';

	/**
	 * Hooks the notice, its assets and the dismiss call.
	 */
	public function __construct() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'admin_notices', array( $this, 'render' ) );
		add_action( 'wp_ajax_' . self::ACTION, array( $this, 'ajax_dismiss' ) );
	}

	/**
	 * Whether the notice may show on this screen for the current user (all gates but the printed flag).
	 *
	 * @param string $screen_id Current screen ID.
	 * @return bool
	 */
	public static function can_show( $screen_id ) {
		if ( ! in_array( (string) $screen_id, self::SCREENS, true ) ) {
			return false;
		}

		return Black_Friday::is_visible() && ! self::is_dismissed( get_current_user_id() );
	}

	/**
	 * Whether the user has closed this year's notice.
	 *
	 * @param int $user_id User ID.
	 * @return bool
	 */
	public static function is_dismissed( $user_id ) {
		return (bool) get_user_meta( (int) $user_id, self::DISMISSED_META, true );
	}

	/**
	 * Whether this notice already printed on this page.
	 *
	 * @return bool
	 */
	public static function is_taken() {
		$done = ! empty( $GLOBALS[ self::PRINTED_FLAG ] );

		/**
		 * Lets code say the VidShop Black Friday notice already showed.
		 *
		 * @param bool $done Whether a notice already printed.
		 */
		return (bool) apply_filters( self::PRINTED_FLAG, $done );
	}

	/**
	 * Loads the small notice CSS and the dismiss script on the two allowed screens.
	 *
	 * @return void
	 */
	public function enqueue() {
		if ( ! self::can_show( self::screen_id() ) ) {
			return;
		}

		wp_enqueue_style( self::HANDLE, VSFW_PLUGIN_URL . 'assets/css/black-friday-notice.css', array(), VSFW_VERSION );
		wp_enqueue_script( self::HANDLE, VSFW_PLUGIN_URL . 'assets/js/black-friday-notice.js', array(), VSFW_VERSION, true );
	}

	/**
	 * Prints the notice unless a gate says no or it already printed.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! self::can_show( self::screen_id() ) || self::is_taken() ) {
			return;
		}

		// Never print twice on one page.
		$GLOBALS[ self::PRINTED_FLAG ] = true;

		$end  = Black_Friday::bounds()['end'];
		$ends = wp_date( 'D j M, g:i a', $end - MINUTE_IN_SECONDS, new \DateTimeZone( 'America/Los_Angeles' ) );
		?>
		<div class="notice notice-info is-dismissible vsfw-bf26-notice"
			data-action="<?php echo esc_attr( self::ACTION ); ?>"
			data-nonce="<?php echo esc_attr( wp_create_nonce( self::ACTION ) ); ?>"
			data-ajax-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">
			<img class="vsfw-bf26-notice__icon" src="<?php echo esc_url( VSFW_PLUGIN_URL . 'assets/images/logo-mark.webp' ); ?>" width="36" height="36" alt="" />
			<div class="vsfw-bf26-notice__text">
				<p class="vsfw-bf26-notice__title"><strong><?php esc_html_e( 'Black Friday: VidShop Pro is 30% off your first year', 'vidshop-for-woocommerce' ); ?></strong></p>
				<p><?php esc_html_e( 'One site is $34.99 for the first year, then $49.99 a year.', 'vidshop-for-woocommerce' ); ?></p>
				<p class="vsfw-bf26-notice__small">
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: coupon code, 2: end date and time in Pacific Time, e.g. "Tue 1 Dec, 11:59 pm". */
							__( 'Code %1$s is added at checkout. Ends %2$s PT.', 'vidshop-for-woocommerce' ),
							Black_Friday::CODE,
							$ends
						)
					);
					?>
				</p>
			</div>
			<p class="vsfw-bf26-notice__action">
				<a class="button button-primary" href="<?php echo esc_url( Black_Friday::deal_url( self::screen_id() . '-notice' ) ); ?>" target="_blank" rel="noopener noreferrer">
					<?php esc_html_e( 'Get This Deal', 'vidshop-for-woocommerce' ); ?>
					<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'vidshop-for-woocommerce' ); ?></span>
				</a>
			</p>
		</div>
		<?php
	}

	/**
	 * Saves the dismiss for the current user (nonce + capability checked).
	 *
	 * @return void
	 */
	public function ajax_dismiss() {
		check_ajax_referer( self::ACTION, 'nonce' );

		if ( ! current_user_can( Black_Friday::CAP ) ) {
			wp_send_json_error( null, 403 );
		}

		update_user_meta( get_current_user_id(), self::DISMISSED_META, 1 );
		wp_send_json_success();
	}

	/**
	 * The current screen ID, or an empty string before the screen is set.
	 *
	 * @return string
	 */
	private static function screen_id() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		return $screen ? (string) $screen->id : '';
	}
}
