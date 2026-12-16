<?php
/**
 * "VidShop video feed" block: shows a saved feed or the current product's videos.
 *
 * @package vidshop-for-woocommerce
 */

namespace VSFW\Integrations\Block_Editor;

use VSFW\Integrations\Feed_Choices;
use VSFW\Models\Storefront_Model;

/**
 * Dynamic block that renders a feed shortcode on the server.
 */
class Feed_Block {

	/**
	 * Block name.
	 */
	const NAME = 'vidshop/feed';

	/**
	 * Built block folder that holds block.json.
	 */
	const DIR = 'dist/blocks/feed';

	/**
	 * Editor script handle WordPress makes from block.json's editorScript.
	 */
	const SCRIPT = 'vidshop-feed-editor-script';

	/**
	 * Attribute that holds a feed id or Feed_Choices::CURRENT_PRODUCT.
	 */
	const ATTR = 'feed';

	/**
	 * Wrapper attribute the editor reads when the preview has nothing to show.
	 */
	const STATUS_ATTR = 'data-vsfw-feed-status';

	/**
	 * True while the editor's block-renderer request runs.
	 *
	 * @var bool
	 */
	protected $preview = false;

	/**
	 * Post the editor preview is for (0 when none).
	 *
	 * @var int
	 */
	protected $preview_post_id = 0;

	/**
	 * Video count of the last feed rendered in preview mode.
	 *
	 * @var int|null
	 */
	protected $preview_videos = null;

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register' ) );
		add_filter( 'rest_request_before_callbacks', array( $this, 'start_preview' ), 10, 3 );
		add_filter( 'rest_request_after_callbacks', array( $this, 'end_preview' ), 10, 3 );
	}

	/**
	 * Register the block from its built block.json (assets, attributes and supports live there).
	 *
	 * @return void
	 */
	public function register() {
		if ( ! function_exists( 'register_block_type' ) || ! file_exists( VSFW_PLUGIN_DIR . self::DIR . '/block.json' ) ) {
			return;
		}

		register_block_type( VSFW_PLUGIN_DIR . self::DIR, array( 'render_callback' => array( $this, 'render' ) ) );

		// Core sets the text domain only; point it at the plugin's bundled translations too.
		wp_set_script_translations( self::SCRIPT, 'vidshop-for-woocommerce', VSFW_PLUGIN_DIR . 'languages' );
	}

	/**
	 * Turn on preview mode for the editor's render request of this block.
	 *
	 * @param mixed            $response Response so far (passed through).
	 * @param array            $handler  Route handler.
	 * @param \WP_REST_Request $request  Request.
	 * @return mixed
	 */
	public function start_preview( $response, $handler, $request ) {
		if ( self::is_render_request( $request ) ) {
			$this->preview         = true;
			$this->preview_post_id = absint( $request->get_param( 'post_id' ) );
		}

		return $response;
	}

	/**
	 * Turn preview mode off after that request (nested REST calls leave it on).
	 *
	 * @param mixed            $response Response (passed through).
	 * @param array            $handler  Route handler.
	 * @param \WP_REST_Request $request  Request.
	 * @return mixed
	 */
	public function end_preview( $response, $handler, $request ) {
		if ( self::is_render_request( $request ) ) {
			$this->preview         = false;
			$this->preview_post_id = 0;
		}

		return $response;
	}

	/**
	 * Whether a REST request is the editor rendering this block.
	 *
	 * @param mixed $request Request.
	 * @return bool
	 */
	protected static function is_render_request( $request ) {
		return $request instanceof \WP_REST_Request && '/wp/v2/block-renderer/' . self::NAME === $request->get_route();
	}

	/**
	 * Render callback.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public function render( $attributes ) {
		$value = self::value( $attributes );

		if ( $this->preview ) {
			return $this->render_preview( $value, $this->preview_post_id );
		}

		$html = '' === $value ? '' : do_shortcode( Feed_Choices::shortcode( $value ) );

		if ( '' === trim( $html ) ) {
			return '';
		}

		$wrapper = \WP_Block_Supports::$block_to_render ? get_block_wrapper_attributes( array( 'class' => 'vsfw-feed-block' ) ) : 'class="vsfw-feed-block"';

		return sprintf( '<div %1$s>%2$s</div>', $wrapper, $html );
	}

	/**
	 * Editor preview: the feed in read-only mode, or a status marker when it cannot show.
	 *
	 * @param int|string $value   Feed id, CURRENT_PRODUCT or ''.
	 * @param int        $post_id Post being edited (0 when none).
	 * @return string
	 */
	public function render_preview( $value, $post_id = 0 ) {
		if ( '' === $value ) {
			return '';
		}

		if ( Feed_Choices::CURRENT_PRODUCT === $value ) {
			$product = ( $post_id && function_exists( 'wc_get_product' ) && 'product' === get_post_type( $post_id ) ) ? wc_get_product( $post_id ) : null;

			if ( ! $product ) {
				return self::status( 'no-product' );
			}

			// The shortcode reads the global product, so point it at the product being edited.
			$previous           = $GLOBALS['product'] ?? null;
			$GLOBALS['product'] = $product; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- restored below.
			$html               = $this->preview_shortcode( $value );
			$GLOBALS['product'] = $previous; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- restore.

			return '' === trim( $html ) ? self::status( 'no-videos' ) : $html;
		}

		// An add-on choice previews through its own shortcode.
		if ( Feed_Choices::is_extra_choice( $value ) ) {
			$html = $this->preview_shortcode( $value );

			return '' === trim( $html ) ? self::status( 'no-videos' ) : $html;
		}

		$feed = Storefront_Model::find( (int) $value );

		if ( ! $feed || 'trash' === $feed->status ) {
			return self::status( 'missing' );
		}

		if ( 'published' !== $feed->status ) {
			return self::status( 'draft' );
		}

		$html = $this->preview_shortcode( $value );

		return 0 === $this->preview_videos ? self::status( 'no-videos' ) : $html;
	}

	/**
	 * Run the shortcode with the feed's preview flag on (no cart, no stats).
	 *
	 * @param int|string $value Feed id or CURRENT_PRODUCT.
	 * @return string
	 */
	protected function preview_shortcode( $value ) {
		$this->preview_videos = null;
		$mark                 = function ( $data ) {
			$data['preview']      = true;
			$this->preview_videos = is_array( $data['videos'] ?? null ) ? count( $data['videos'] ) : 0;

			return $data;
		};

		add_filter( 'vsfw_shortcode_data', $mark, PHP_INT_MAX );
		$html = do_shortcode( Feed_Choices::shortcode( $value ) );
		remove_filter( 'vsfw_shortcode_data', $mark, PHP_INT_MAX );

		return (string) $html;
	}

	/**
	 * Clean block value: a feed id, CURRENT_PRODUCT, an extra choice key or ''.
	 *
	 * @param array $attributes Block attributes.
	 * @return int|string
	 */
	public static function value( $attributes ) {
		$raw = isset( $attributes[ self::ATTR ] ) && is_scalar( $attributes[ self::ATTR ] ) ? trim( (string) $attributes[ self::ATTR ] ) : '';

		if ( Feed_Choices::CURRENT_PRODUCT === $raw || Feed_Choices::is_extra_choice( $raw ) ) {
			return $raw;
		}

		return ctype_digit( $raw ) && (int) $raw > 0 ? (int) $raw : '';
	}

	/**
	 * Marker the editor turns into a notice.
	 *
	 * @param string $status missing, draft, no-product or no-videos.
	 * @return string
	 */
	protected static function status( $status ) {
		return sprintf( '<div %1$s="%2$s"></div>', self::STATUS_ATTR, esc_attr( $status ) );
	}
}
