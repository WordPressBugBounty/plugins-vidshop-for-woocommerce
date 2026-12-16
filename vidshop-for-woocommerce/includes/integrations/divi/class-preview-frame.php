<?php
/**
 * Live feed preview document for the Divi 5 Visual Builder.
 *
 * The feed bundle must not run next to the builder's own React, so the module preview is an
 * iframe pointing here: a bare page with only the feed and its own scripts.
 *
 * @package vidshop-for-woocommerce
 */

namespace VSFW\Integrations\Divi;

use VSFW\Integrations\Feed_Choices;

/**
 * Builds preview URLs and prints the preview document.
 */
class Preview_Frame {

	/**
	 * Query flag and nonce action.
	 */
	const QUERY = 'vsfw_divi_preview';

	/**
	 * Signed preview URL without a feed; the builder script adds feed= or product=.
	 *
	 * @return string
	 */
	public static function base_url() {
		return add_query_arg(
			array(
				self::QUERY => 1,
				'_wpnonce'  => wp_create_nonce( self::QUERY ),
			),
			home_url( '/' )
		);
	}

	/**
	 * Shortcode for the preview request's query args.
	 *
	 * @param array $query Request args.
	 * @return string Empty when the args are not valid.
	 */
	public static function shortcode_from_query( $query ) {
		$product = isset( $query['product'] ) ? absint( $query['product'] ) : 0;
		if ( $product ) {
			return sprintf( '[vidshop product="%d"]', $product );
		}

		$feed = isset( $query['feed'] ) && is_scalar( $query['feed'] ) ? sanitize_key( (string) $query['feed'] ) : '';
		if ( Feed_Choices::is_extra_choice( $feed ) ) {
			return Feed_Choices::shortcode( $feed );
		}

		return Feed_Choices::shortcode( absint( $feed ) );
	}

	/**
	 * Print the preview document when this is a valid preview request.
	 *
	 * @return void
	 */
	public static function maybe_render() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Nonce checked below.
		if ( empty( $_GET[ self::QUERY ] ) ) {
			return;
		}

		$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
		if ( ! current_user_can( 'edit_posts' ) || ! wp_verify_nonce( $nonce, self::QUERY ) ) {
			wp_die( esc_html__( 'This preview link has expired. Reload the builder.', 'vidshop-for-woocommerce' ), 403 );
		}

		$shortcode = self::shortcode_from_query( wp_unslash( $_GET ) );
		// phpcs:enable

		self::drop_page_buffers();
		nocache_headers();
		if ( ! headers_sent() ) {
			header( 'Content-Type: text/html; charset=' . get_option( 'blog_charset' ) );
		}
		self::print_document( $shortcode );
		exit;
	}

	/**
	 * Close page buffers other plugins opened to inject widgets (language switchers, chat bubbles).
	 *
	 * @return void
	 */
	private static function drop_page_buffers() {
		while ( ob_get_level() > 0 ) {
			$status = ob_get_status();
			// Server compression must stay.
			if ( isset( $status['name'] ) && 'zlib output compression' === $status['name'] ) {
				break;
			}
			ob_end_clean();
		}
	}

	/**
	 * Mark feed data as preview, so views and likes are not counted.
	 *
	 * @param array $data Shortcode data.
	 * @return array
	 */
	public static function mark_preview( $data ) {
		$data['preview'] = true;

		return $data;
	}

	/**
	 * Print a bare HTML page with the feed and only the scripts it queued; print hooks are skipped on purpose.
	 *
	 * @param string $shortcode Shortcode to render.
	 * @return void
	 */
	private static function print_document( $shortcode ) {
		// Register every handle, then start from an empty queue so only the feed's assets print.
		ob_start();
		do_action( 'wp_enqueue_scripts' );
		// Some themes echo inline CSS here; it does not belong in this page.
		ob_end_clean();
		wp_scripts()->queue = array();
		wp_styles()->queue  = array();

		add_filter( 'vsfw_shortcode_data', array( self::class, 'mark_preview' ), 99 );
		$html = '' !== $shortcode ? do_shortcode( $shortcode ) : '';

		wp_enqueue_script( 'vsfw-divi-preview', VSFW_PLUGIN_URL . 'assets/js/integrations/divi-preview.js', array(), VSFW_VERSION, true );
		wp_enqueue_style( 'vsfw-divi-preview', VSFW_PLUGIN_URL . 'assets/css/integrations/divi-preview.css', array(), VSFW_VERSION );
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?php esc_html_e( 'VidShop feed preview', 'vidshop-for-woocommerce' ); ?></title>
		<?php wp_styles()->do_items(); ?>
</head>
<body class="vsfw-divi-preview">
		<?php
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Shortcode output, escaped by its renderer.
		wp_scripts()->do_items();
		?>
</body>
</html>
		<?php
	}
}
