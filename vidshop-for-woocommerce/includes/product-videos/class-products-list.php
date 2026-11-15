<?php
/**
 * "VidShop videos" on the WooCommerce Products list: a column, Bulk edit and Quick edit.
 *
 * @package vidshop-for-woocommerce
 */

namespace VSFW\Product_Videos;

use VSFW\Database\Tables\Videos_Table;
use VSFW\Database\Tables\Video_Product_Relationship_Table;
use VSFW\Interfaces\Settings;

/**
 * Sets a product's "Show on this product" choice from the Products list.
 */
class Products_List {

	/**
	 * Column key.
	 */
	const COLUMN = 'vsfw_videos';

	/**
	 * Form field and nonce names.
	 */
	const FIELD       = 'vsfw_product_videos_show';
	const NONCE       = 'vsfw_product_videos_list';
	const NONCE_FIELD = 'vsfw_product_videos_list_nonce';

	/**
	 * Bulk edit value that leaves products as they are.
	 */
	const NO_CHANGE = '';

	/**
	 * Settings service.
	 *
	 * @var Settings
	 */
	protected $settings;

	/**
	 * Published tagged video ids per product on this page, or null before the batch query.
	 *
	 * @var array<int, int[]>|null
	 */
	protected $tagged = null;

	/**
	 * Store settings, read once per request.
	 *
	 * @var array|null
	 */
	protected $site = null;

	/**
	 * Constructor.
	 *
	 * @param Settings $settings Settings service.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;

		add_filter( 'manage_edit-product_columns', array( $this, 'add_column' ), 20 );
		add_action( 'manage_product_posts_custom_column', array( $this, 'render_column' ), 10, 2 );
		add_action( 'woocommerce_product_bulk_edit_end', array( $this, 'render_bulk_field' ) );
		add_action( 'woocommerce_product_quick_edit_end', array( $this, 'render_quick_field' ) );
		add_action( 'woocommerce_product_bulk_edit_save', array( $this, 'save_bulk' ) );
		add_action( 'woocommerce_product_quick_edit_save', array( $this, 'save_quick' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Add the "Videos" column before the date.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public function add_column( $columns ) {
		$label = __( 'Videos', 'vidshop-for-woocommerce' );
		$out   = array();

		foreach ( (array) $columns as $key => $title ) {
			if ( 'date' === $key ) {
				$out[ self::COLUMN ] = $label;
			}
			$out[ $key ] = $title;
		}

		if ( ! isset( $out[ self::COLUMN ] ) ) {
			$out[ self::COLUMN ] = $label;
		}

		return $out;
	}

	/**
	 * Quick edit prefill script on the Products list only.
	 *
	 * @param string $hook Admin page hook.
	 * @return void
	 */
	public function enqueue( $hook ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( 'edit.php' !== $hook || ! $screen || 'product' !== $screen->post_type ) {
			return;
		}

		wp_enqueue_style( 'vsfw-products-list', VSFW_PLUGIN_URL . 'assets/css/admin/products-list.css', array(), VSFW_VERSION );
		wp_enqueue_script( 'vsfw-products-list', VSFW_PLUGIN_URL . 'assets/js/admin/products-list.js', array( 'inline-edit-post' ), VSFW_VERSION, true );
	}

	/**
	 * Print the column cell and the hidden value Quick edit reads.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Product id.
	 * @return void
	 */
	public function render_column( $column, $post_id ) {
		if ( self::COLUMN !== $column ) {
			return;
		}

		$post_id = (int) $post_id;
		$status  = $this->column_status( $post_id );

		echo '<span class="vsfw-videos-col">' . esc_html( $status['text'] ) . '</span>';

		if ( '' !== $status['note'] ) {
			echo '<span class="vsfw-videos-col__note">' . esc_html( $status['note'] ) . '</span>';
		}

		printf(
			'<span class="hidden" id="vsfw-inline-%1$d" data-show="%2$s"></span>',
			absint( $post_id ),
			esc_attr( Display::get( $post_id )['show'] )
		);
	}

	/**
	 * What the column says for a product.
	 *
	 * @param int $post_id Product id.
	 * @return array{text:string, note:string}
	 */
	public function column_status( $post_id ) {
		$count = count( $this->shown_ids( $post_id ) );
		$show  = Display::get( $post_id )['show'];

		if ( ! $count ) {
			return array(
				'text' => '—',
				'note' => '',
			);
		}

		if ( Display::HIDE === $show ) {
			return array(
				'text' => __( 'Hidden', 'vidshop-for-woocommerce' ),
				'note' => '',
			);
		}

		$store_on = (bool) $this->site()['product_videos_enabled'];

		if ( ! $store_on && Display::USE_DEFAULT === $show ) {
			return array(
				'text' => __( 'Off (store default)', 'vidshop-for-woocommerce' ),
				'note' => '',
			);
		}

		return array(
			/* translators: %d: number of videos shown on the product page. */
			'text' => sprintf( _n( '%d video', '%d videos', $count, 'vidshop-for-woocommerce' ), $count ),
			'note' => $store_on ? '' : __( 'Shown (store default off)', 'vidshop-for-woocommerce' ),
		);
	}

	/**
	 * Published videos the product page would show, from the page's one batch query.
	 *
	 * @param int $post_id Product id.
	 * @return int[]
	 */
	protected function shown_ids( $post_id ) {
		if ( null === $this->tagged ) {
			$this->prime( $this->page_ids( $post_id ) );
		}

		if ( ! isset( $this->tagged[ $post_id ] ) ) {
			$this->prime( array( $post_id ) );
		}

		$tagged   = $this->tagged[ $post_id ];
		$override = Video_Lookup::get_override( $post_id );

		return Video_Lookup::MODE_CUSTOM === $override['mode'] ? array_values( array_intersect( $override['ids'], $tagged ) ) : $tagged;
	}

	/**
	 * Product ids in the list being rendered.
	 *
	 * @param int $post_id The row being rendered, used when the main query has no posts.
	 * @return int[]
	 */
	protected function page_ids( $post_id ) {
		global $wp_query;

		$ids = ( $wp_query && ! empty( $wp_query->posts ) ) ? wp_list_pluck( $wp_query->posts, 'ID' ) : array();

		return array_map( 'intval', $ids ? $ids : array( $post_id ) );
	}

	/**
	 * One query for the published tagged videos of many products.
	 *
	 * @param int[] $ids Product ids.
	 * @return void
	 */
	public function prime( array $ids ) {
		global $wpdb;

		$ids          = array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) );
		$this->tagged = (array) $this->tagged;

		foreach ( $ids as $id ) {
			$this->tagged[ $id ] = array();
		}

		if ( ! $ids ) {
			return;
		}

		$videos   = ( new Videos_Table() )->get_full_table_name();
		$relation = ( new Video_Product_Relationship_Table() )->get_full_table_name();
		$holders  = implode( ',', array_fill( 0, count( $ids ), '%d' ) );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.DirectDatabaseQuery -- Table names from our own schema; one %d per id.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT r.product_id, v.id
				 FROM {$relation} r
				 INNER JOIN {$videos} v ON v.id = r.video_id
				 WHERE r.product_id IN ({$holders}) AND v.status = 'published'
				 ORDER BY v.created_at DESC, v.id DESC",
				$ids
			)
		);
		// phpcs:enable

		foreach ( (array) $rows as $row ) {
			$this->tagged[ (int) $row->product_id ][] = (int) $row->id;
		}
	}

	/**
	 * Store settings, read once.
	 *
	 * @return array
	 */
	protected function site() {
		if ( null === $this->site ) {
			$this->site = Options::get( $this->settings );
		}

		return $this->site;
	}

	/**
	 * Labelled "Show on this product" options, from the box.
	 *
	 * @return array<int, array{value:string, label:string}>
	 */
	protected function show_options() {
		foreach ( Display::fields( $this->site() ) as $field ) {
			if ( 'show' === $field['key'] ) {
				return $field['options'];
			}
		}

		return array();
	}

	/**
	 * The select and nonce for Bulk edit, with "No change" first.
	 *
	 * @return void
	 */
	public function render_bulk_field() {
		$options = array_merge(
			array(
				array(
					'value' => self::NO_CHANGE,
					'label' => __( '— No change —', 'vidshop-for-woocommerce' ),
				),
			),
			$this->show_options()
		);

		$this->render_field( $options, 'vsfw-bulk-show' );
	}

	/**
	 * The select and nonce for Quick edit; the script fills in the product's value.
	 *
	 * @return void
	 */
	public function render_quick_field() {
		$this->render_field( $this->show_options(), 'vsfw-quick-show', 'alignleft' );
	}

	/**
	 * One labelled select in WooCommerce's edit panel markup.
	 *
	 * @param array  $options   Options.
	 * @param string $css_class Select class.
	 * @param string $wrap      Extra label class.
	 * @return void
	 */
	protected function render_field( array $options, $css_class, $wrap = '' ) {
		?>
		<label class="vsfw-list-field <?php echo esc_attr( $wrap ); ?>">
			<span class="title"><?php esc_html_e( 'VidShop videos', 'vidshop-for-woocommerce' ); ?></span>
			<span class="input-text-wrap">
				<select class="<?php echo esc_attr( $css_class ); ?>" name="<?php echo esc_attr( self::FIELD ); ?>">
					<?php foreach ( $options as $option ) : ?>
						<option value="<?php echo esc_attr( $option['value'] ); ?>"><?php echo esc_html( $option['label'] ); ?></option>
					<?php endforeach; ?>
				</select>
			</span>
		</label>
		<?php
		// No id: Bulk and Quick edit both print it on one page.
		printf( '<input type="hidden" name="%1$s" value="%2$s" />', esc_attr( self::NONCE_FIELD ), esc_attr( wp_create_nonce( self::NONCE ) ) );
	}

	/**
	 * Bulk edit save, once per product; "No change" leaves it.
	 *
	 * @param \WC_Product $product Saved product.
	 * @return void
	 */
	public function save_bulk( $product ) {
		$this->save_from_request( $product, true );
	}

	/**
	 * Quick edit save.
	 *
	 * @param \WC_Product $product Saved product.
	 * @return void
	 */
	public function save_quick( $product ) {
		$this->save_from_request( $product, false );
	}

	/**
	 * Save the sent choice after checking the nonce and that the user can edit this product.
	 *
	 * @param \WC_Product $product Product.
	 * @param bool        $bulk    Bulk edit, where an empty value means no change.
	 * @return void
	 */
	protected function save_from_request( $product, $bulk ) {
		if ( ! is_object( $product ) || ! is_callable( array( $product, 'get_id' ) ) ) {
			return;
		}

		$product_id = (int) $product->get_id();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Verified right below; bulk edit sends a GET.
		$nonce = isset( $_REQUEST[ self::NONCE_FIELD ] ) ? sanitize_text_field( wp_unslash( $_REQUEST[ self::NONCE_FIELD ] ) ) : '';
		$value = isset( $_REQUEST[ self::FIELD ] ) ? sanitize_key( wp_unslash( $_REQUEST[ self::FIELD ] ) ) : self::NO_CHANGE;
		// phpcs:enable

		if ( ! wp_verify_nonce( $nonce, self::NONCE ) || ! current_user_can( 'edit_post', $product_id ) ) {
			return;
		}

		if ( ( $bulk && self::NO_CHANGE === $value ) || ! in_array( $value, Display::allowed()['show'], true ) ) {
			return;
		}

		Display::save_show( $product_id, $value );
	}
}
