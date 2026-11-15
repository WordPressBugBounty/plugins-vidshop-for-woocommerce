<?php
/**
 * Automatic product page placement.
 *
 * @package vidshop-for-woocommerce
 */

namespace VSFW\Product_Videos;

use VSFW\Interfaces\Settings;
use VSFW\Frontend\Video_Feed;

/**
 * Adds a product's videos to its single product page through WooCommerce hooks.
 */
class Placement {

	/**
	 * Settings service.
	 *
	 * @var Settings
	 */
	protected $settings;

	/**
	 * Product shown on this page.
	 *
	 * @var int
	 */
	protected $product_id = 0;

	/**
	 * Settings for this page's product: global ones with the product's own choices applied.
	 *
	 * @var array
	 */
	protected $options = array();

	/**
	 * Contexts already printed on this page.
	 *
	 * @var array<string, bool>
	 */
	protected $printed = array();

	/**
	 * Whether the default WooCommerce gallery template is in use.
	 *
	 * @var bool
	 */
	protected $default_gallery = false;

	/**
	 * Whether the video was added inside the gallery.
	 *
	 * @var bool
	 */
	protected $injected = false;

	/**
	 * Whether the page has a VidShop shortcode or block for this product, or null before the first check.
	 *
	 * @var bool|null
	 */
	protected $manual = null;

	/**
	 * Constructor.
	 *
	 * @param Settings $settings Settings service.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;

		add_action( 'wp', array( $this, 'setup' ) );
	}

	/**
	 * Hook in on product pages whose product has videos.
	 *
	 * @return void
	 */
	public function setup() {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}

		$this->product_id = (int) get_queried_object_id();
		$this->options    = static::for_product( $this->product_id, Options::get( $this->settings ) );

		if ( ! $this->options['product_videos_enabled'] ) {
			return;
		}

		if ( empty( Video_Lookup::video_ids( $this->product_id ) ) ) {
			return;
		}

		// Enqueue in the head so the row is styled on first paint.
		add_action( 'wp_enqueue_scripts', array( Video_Feed::class, 'enqueue_assets' ), 20 );

		switch ( $this->options['product_videos_position'] ) {
			case Options::BELOW_ADD_TO_CART:
				add_action( 'woocommerce_after_add_to_cart_form', array( $this, 'print_below_add_to_cart' ) );
				// Products that cannot be bought have no add to cart form.
				add_action( 'woocommerce_single_product_summary', array( $this, 'print_without_cart_form' ), 31 );
				add_filter( 'render_block_woocommerce/add-to-cart-with-options', array( $this, 'append_below_add_to_cart' ) );
				break;

			case Options::IN_GALLERY:
				add_filter( 'woocommerce_single_product_image_gallery_classes', array( $this, 'gallery_classes' ) );
				add_filter( 'woocommerce_single_product_image_thumbnail_html', array( $this, 'inject_gallery_item' ), 20, 2 );
				// Themes with their own gallery get the row below it instead.
				$this->hook_below_gallery();
				break;

			default:
				$this->hook_below_gallery();
		}
	}

	/**
	 * Global settings with one product's own show, position and playback applied.
	 *
	 * @param int   $product_id Product id.
	 * @param array $site       Global settings from Options::get().
	 * @return array Same keys as Options::defaults().
	 */
	public static function for_product( $product_id, array $site ) {
		$resolved = Display::resolve( $product_id, $site );

		return array_merge(
			$site,
			array(
				'product_videos_enabled'  => $resolved['enabled'],
				'product_videos_position' => $resolved['position'],
				'product_videos_playback' => $resolved['playback'],
			)
		);
	}

	/**
	 * Hooks that place the row under the gallery in classic and block themes.
	 *
	 * @return void
	 */
	protected function hook_below_gallery() {
		add_action( 'woocommerce_before_single_product_summary', array( $this, 'print_below_gallery' ), 21 );
		add_filter( 'render_block_woocommerce/product-image-gallery', array( $this, 'append_below_gallery' ) );
		add_filter( 'render_block_woocommerce/product-gallery', array( $this, 'append_below_gallery' ) );
	}

	/**
	 * Whether a hook is running for this page's product.
	 *
	 * @return bool
	 */
	protected function is_page_product() {
		global $product;

		if ( is_object( $product ) && is_a( $product, 'WC_Product' ) ) {
			return (int) $product->get_id() === $this->product_id;
		}

		return true;
	}

	/**
	 * Whether the owner already placed this product's videos on the page by hand; checked once, at print time.
	 *
	 * @return bool
	 */
	protected function has_manual_output() {
		if ( null === $this->manual ) {
			// At print time the block template is known too.
			$this->manual = Manual_Output::on_page( $this->product_id );
		}

		return $this->manual;
	}

	/**
	 * Row markup for a context, once per page.
	 *
	 * @param string $context  Context key.
	 * @param bool   $relocate Let the bundle move it into the gallery.
	 * @return string
	 */
	protected function row_once( $context, $relocate = false ) {
		if ( ! empty( $this->printed[ $context ] ) || ! $this->is_page_product() || $this->has_manual_output() ) {
			return '';
		}

		$this->printed[ $context ] = true;

		// In-gallery mode: a hidden fallback the bundle drops when the gallery item made it to the page.
		$fallback = Options::IN_GALLERY === $this->options['product_videos_position'];

		return Renderer::row( $this->product_id, $context, $this->options['product_videos_playback'], $relocate, $fallback );
	}

	/**
	 * Print the row after the gallery; the bundle moves it inside the gallery column.
	 *
	 * @return void
	 */
	public function print_below_gallery() {
		echo $this->row_once( Options::BELOW_GALLERY, true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in Video_Feed::wrapper_html().
	}

	/**
	 * Append the row to a gallery block.
	 *
	 * @param string $content Block HTML.
	 * @return string
	 */
	public function append_below_gallery( $content ) {
		return $content . $this->row_once( Options::BELOW_GALLERY );
	}

	/**
	 * Print the row under the add to cart form.
	 *
	 * @return void
	 */
	public function print_below_add_to_cart() {
		echo $this->row_once( Options::BELOW_ADD_TO_CART ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in Video_Feed::wrapper_html().
	}

	/**
	 * Print the row where the add to cart form would be, for products that have none.
	 *
	 * @return void
	 */
	public function print_without_cart_form() {
		if ( ! $this->has_cart_form() ) {
			$this->print_below_add_to_cart();
		}
	}

	/**
	 * Whether WooCommerce prints an add to cart form for this page's product.
	 *
	 * @return bool
	 */
	protected function has_cart_form() {
		$product = wc_get_product( $this->product_id );

		if ( ! $product ) {
			return false;
		}

		// These templates always print the form; the simple one skips it when it cannot be bought.
		if ( $product->is_type( array( 'variable', 'grouped', 'external' ) ) ) {
			return true;
		}

		return $product->is_purchasable() && $product->is_in_stock();
	}

	/**
	 * Append the row to the add to cart block.
	 *
	 * @param string $content Block HTML.
	 * @return string
	 */
	public function append_below_add_to_cart( $content ) {
		return $content . $this->row_once( Options::BELOW_ADD_TO_CART );
	}

	/**
	 * Note that the default WooCommerce gallery template is rendering; classes are unchanged.
	 *
	 * @param array $classes Gallery classes.
	 * @return array
	 */
	public function gallery_classes( $classes ) {
		if ( $this->is_page_product() ) {
			$this->default_gallery = true;
		}

		return $classes;
	}

	/**
	 * Put the video before the main image of the default WooCommerce gallery.
	 *
	 * @param string $html          Main image HTML.
	 * @param int    $attachment_id Image id.
	 * @return string
	 */
	public function inject_gallery_item( $html, $attachment_id ) {
		if ( $this->injected || ! $this->default_gallery || ! $this->is_page_product() || $this->has_manual_output() ) {
			return $html;
		}

		// Only a single gallery image, not a theme's whole custom gallery.
		if ( ! preg_match( '/^\s*<div[^>]*class="(?:[^"]*\s)?woocommerce-product-gallery__image(?:\s[^"]*)?"/', (string) $html ) ) {
			return $html;
		}

		$item = Renderer::gallery_item( $this->product_id, (int) $attachment_id, $this->options['product_videos_playback'] );

		if ( '' === $item ) {
			return $html;
		}

		$this->injected = true;

		return $item . $html;
	}
}
