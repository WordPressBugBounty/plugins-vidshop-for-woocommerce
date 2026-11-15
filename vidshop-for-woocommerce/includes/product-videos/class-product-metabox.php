<?php
/**
 * "VidShop videos" box on the product edit screen.
 *
 * @package vidshop-for-woocommerce
 */

namespace VSFW\Product_Videos;

use VSFW\Interfaces\Settings;

/**
 * Lets the store owner set how a product shows its videos, and choose and order them.
 */
class Product_Metabox {

	/**
	 * Nonce action and field name.
	 */
	const NONCE = 'vsfw_product_videos_box';

	/**
	 * Form field names: videos choice and display choices.
	 */
	const FIELD         = 'vsfw_product_videos';
	const DISPLAY_FIELD = 'vsfw_product_videos_display';

	/**
	 * Settings service.
	 *
	 * @var Settings
	 */
	protected $settings;

	/**
	 * Constructor.
	 *
	 * @param Settings $settings Settings service.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;

		add_action( 'add_meta_boxes_product', array( $this, 'register' ) );
		add_action( 'save_post_product', array( $this, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Register the box.
	 *
	 * @return void
	 */
	public function register() {
		add_meta_box(
			'vsfw_product_videos',
			__( 'VidShop videos', 'vidshop-for-woocommerce' ),
			array( $this, 'render' ),
			'product',
			'side',
			'default'
		);
	}

	/**
	 * Load the box script and style on the product editor only.
	 *
	 * @param string $hook Admin page hook.
	 * @return void
	 */
	public function enqueue( $hook ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! $screen || 'product' !== $screen->post_type ) {
			return;
		}

		wp_enqueue_style( 'vsfw-product-videos-box', VSFW_PLUGIN_URL . 'assets/css/admin/product-videos-box.css', array(), VSFW_VERSION );
		wp_enqueue_script( 'vsfw-product-videos-box', VSFW_PLUGIN_URL . 'assets/js/admin/product-videos-box.js', array(), VSFW_VERSION, true );
	}

	/**
	 * Tagged videos in display order: chosen ones first, in their saved order.
	 *
	 * @param object[] $videos   Tagged videos.
	 * @param int[]    $ordered  Saved order.
	 * @return object[]
	 */
	protected function sort_videos( $videos, $ordered ) {
		$position = array_flip( $ordered );

		usort(
			$videos,
			function ( $a, $b ) use ( $position ) {
				$pa = isset( $position[ (int) $a->id ] ) ? $position[ (int) $a->id ] : PHP_INT_MAX;
				$pb = isset( $position[ (int) $b->id ] ) ? $position[ (int) $b->id ] : PHP_INT_MAX;
				return $pa <=> $pb;
			}
		);

		return $videos;
	}

	/**
	 * Render the box.
	 *
	 * @param \WP_Post $post Product post.
	 * @return void
	 */
	public function render( $post ) {
		$videos   = Video_Lookup::tagged_videos( $post->ID );
		$override = Video_Lookup::get_override( $post->ID );
		// The older hidden mode shows as Hide in the display group.
		$mode = Video_Lookup::MODE_CUSTOM === $override['mode'] ? Video_Lookup::MODE_CUSTOM : Video_Lookup::MODE_AUTO;

		wp_nonce_field( self::NONCE, self::NONCE );

		if ( empty( $videos ) ) {
			printf(
				'<p class="vsfw-pvb__empty">%1$s <a href="%2$s">%3$s</a></p>',
				esc_html__( 'No VidShop videos show this product yet.', 'vidshop-for-woocommerce' ),
				esc_url( admin_url( 'admin.php?page=vsfw&path=videos' ) ),
				esc_html__( 'Tag it in a video', 'vidshop-for-woocommerce' )
			);
			return;
		}

		$videos = $this->sort_videos( $videos, $override['ids'] );

		// Until a choice is saved, every video starts ticked.
		$checked = Video_Lookup::MODE_CUSTOM === $mode ? array_map( 'intval', $override['ids'] ) : array_map( 'intval', wp_list_pluck( $videos, 'id' ) );
		$modes   = array(
			Video_Lookup::MODE_AUTO   => __( 'Show all its videos', 'vidshop-for-woocommerce' ),
			Video_Lookup::MODE_CUSTOM => __( 'Choose videos and order', 'vidshop-for-woocommerce' ),
		);
		?>
		<div class="vsfw-pvb" data-vsfw-pvb>
			<?php $this->render_display( $post ); ?>

			<fieldset class="vsfw-pvb__group vsfw-pvb__modes">
				<legend class="vsfw-pvb__legend"><?php esc_html_e( 'Videos', 'vidshop-for-woocommerce' ); ?></legend>
				<?php foreach ( $modes as $value => $label ) : ?>
					<label class="vsfw-pvb__mode">
						<input type="radio" name="<?php echo esc_attr( self::FIELD ); ?>[mode]" value="<?php echo esc_attr( $value ); ?>" <?php checked( $mode, $value ); ?> />
						<?php echo esc_html( $label ); ?>
					</label>
				<?php endforeach; ?>
			</fieldset>

			<ol class="vsfw-pvb__list" data-vsfw-pvb-list <?php echo Video_Lookup::MODE_CUSTOM === $mode ? '' : 'hidden'; ?>>
				<?php foreach ( $videos as $video ) : ?>
					<?php
					$video_id = (int) $video->id;
					$is_draft = 'published' !== $video->status;
					$thumb    = $video->thumbnail_id ? wp_get_attachment_image_url( (int) $video->thumbnail_id, 'thumbnail' ) : '';
					?>
					<li class="vsfw-pvb__item">
						<label class="vsfw-pvb__pick">
							<input type="checkbox" name="<?php echo esc_attr( self::FIELD ); ?>[ids][]" value="<?php echo esc_attr( $video_id ); ?>" <?php checked( in_array( $video_id, $checked, true ) ); ?> />
							<?php if ( $thumb ) : ?>
								<img src="<?php echo esc_url( $thumb ); ?>" alt="" width="28" height="40" loading="lazy" />
							<?php endif; ?>
							<span class="vsfw-pvb__title">
								<?php echo esc_html( $video->title ); ?>
								<?php if ( $is_draft ) : ?>
									<em class="vsfw-pvb__status"><?php esc_html_e( 'Draft, not shown', 'vidshop-for-woocommerce' ); ?></em>
								<?php endif; ?>
							</span>
						</label>
						<span class="vsfw-pvb__move">
							<button type="button" class="button-link" data-vsfw-move="up">
								<span aria-hidden="true">&uarr;</span>
								<span class="screen-reader-text">
									<?php
									/* translators: %s: video title. */
									echo esc_html( sprintf( __( 'Move up: %s', 'vidshop-for-woocommerce' ), $video->title ) );
									?>
								</span>
							</button>
							<button type="button" class="button-link" data-vsfw-move="down">
								<span aria-hidden="true">&darr;</span>
								<span class="screen-reader-text">
									<?php
									/* translators: %s: video title. */
									echo esc_html( sprintf( __( 'Move down: %s', 'vidshop-for-woocommerce' ), $video->title ) );
									?>
								</span>
							</button>
						</span>
					</li>
				<?php endforeach; ?>
			</ol>
		</div>
		<?php
	}

	/**
	 * The "Display" group: Show, then the rarer choices under "More display options".
	 *
	 * @param \WP_Post $post Product post.
	 * @return void
	 */
	protected function render_display( $post ) {
		$current = Display::get( $post->ID );
		$main    = array();
		$more    = array();

		foreach ( Display::fields( Options::get( $this->settings ) ) as $field ) {
			if ( Display::GROUP_MORE === $field['group'] ) {
				$more[] = $field;
			} else {
				$main[] = $field;
			}
		}

		// Open when one of its choices is overridden, so the override is never out of sight.
		$open = false;
		foreach ( $more as $field ) {
			$open = $open || Display::USE_DEFAULT !== $current[ $field['key'] ];
		}
		?>
		<fieldset class="vsfw-pvb__group">
			<legend class="vsfw-pvb__legend"><?php esc_html_e( 'Display', 'vidshop-for-woocommerce' ); ?></legend>
			<?php
			foreach ( $main as $field ) {
				$this->render_select( $field, $current[ $field['key'] ] );
			}
			?>
			<?php if ( $more ) : ?>
				<details class="vsfw-pvb__more" <?php echo $open ? 'open' : ''; ?>>
					<summary><?php esc_html_e( 'More display options', 'vidshop-for-woocommerce' ); ?></summary>
					<?php
					foreach ( $more as $field ) {
						$this->render_select( $field, $current[ $field['key'] ] );
					}
					?>
				</details>
			<?php endif; ?>
			<p class="vsfw-pvb__note"><?php esc_html_e( 'The VidShop shortcode and block show these videos either way.', 'vidshop-for-woocommerce' ); ?></p>
			<p class="vsfw-pvb__links">
				<?php $this->render_link( Display::settings_url(), __( 'Change store default', 'vidshop-for-woocommerce' ) ); ?>
				<?php if ( 'publish' === $post->post_status ) : ?>
					<?php $this->render_link( get_permalink( $post ), __( 'View on product page', 'vidshop-for-woocommerce' ) ); ?>
				<?php endif; ?>
			</p>
		</fieldset>
		<?php
	}

	/**
	 * One labelled select of the "Display" group.
	 *
	 * @param array  $field   Field from Display::fields().
	 * @param string $current Saved value.
	 * @return void
	 */
	protected function render_select( $field, $current ) {
		$id = 'vsfw-pvb-' . $field['key'];
		?>
		<p class="vsfw-pvb__field">
			<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $field['label'] ); ?></label>
			<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( self::DISPLAY_FIELD . '[' . $field['key'] . ']' ); ?>">
				<?php foreach ( $field['options'] as $option ) : ?>
					<option value="<?php echo esc_attr( $option['value'] ); ?>" <?php selected( $current, $option['value'] ); ?>><?php echo esc_html( $option['label'] ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<?php
	}

	/**
	 * A link that opens in a new tab, so unsaved product changes stay.
	 *
	 * @param string $url  Link URL.
	 * @param string $text Link text.
	 * @return void
	 */
	protected function render_link( $url, $text ) {
		printf(
			'<a href="%1$s" target="_blank" rel="noopener">%2$s<span class="screen-reader-text"> %3$s</span></a>',
			esc_url( $url ),
			esc_html( $text ),
			esc_html__( '(opens in a new tab)', 'vidshop-for-woocommerce' )
		);
	}

	/**
	 * Save the box.
	 *
	 * @param int $post_id Product id.
	 * @return void
	 */
	public function save( $post_id ) {
		if ( ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE ] ) ), self::NONCE ) ) {
			return;
		}

		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Cleaned by Video_Lookup::sanitize_override().
		$raw = isset( $_POST[ self::FIELD ] ) && is_array( $_POST[ self::FIELD ] ) ? wp_unslash( $_POST[ self::FIELD ] ) : array();

		// Keep only videos tagged with this product, in the submitted order.
		Video_Lookup::save_override( $post_id, Video_Lookup::clean_for_product( $post_id, $raw ) );

		// The display group is only in the box when the product has videos.
		if ( isset( $_POST[ self::DISPLAY_FIELD ] ) && is_array( $_POST[ self::DISPLAY_FIELD ] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Cleaned by Display::sanitize().
			Display::save( $post_id, wp_unslash( $_POST[ self::DISPLAY_FIELD ] ) );
		}
	}
}
