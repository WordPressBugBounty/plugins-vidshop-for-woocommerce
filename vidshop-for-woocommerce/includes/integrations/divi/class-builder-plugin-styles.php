<?php
/**
 * Feed styles that survive the Divi Builder plugin's CSS reset.
 *
 * The Divi Builder plugin (not the Divi theme) wraps builder content in `#et-boc .et-l` and resets
 * every div, span, img and more there (`#et-boc .et-l div { background: transparent; border-radius: 0; ... }`).
 * That beats our `.vsfw-page .vsfw-*` rules. This mirrors the feed stylesheets with selectors that
 * only match inside that wrapper, so feeds elsewhere keep exactly the CSS they have today.
 *
 * @package vidshop-for-woocommerce
 */

namespace VSFW\Integrations\Divi;

/**
 * Builds and loads the scoped copies of the feed stylesheets.
 */
class Builder_Plugin_Styles {

	/**
	 * Inserted after `.vsfw-page`; the doubled id outranks Divi's one-id resets.
	 */
	const SCOPE = '#et-boc#et-boc .et-l';

	/**
	 * Feed stylesheet every mirrored handle starts from.
	 */
	const BASE_HANDLE = 'vsfw-frontend';

	/**
	 * Bump when the transform changes, so cached copies are rebuilt.
	 */
	const FORMAT = '1';

	/**
	 * Handle suffix of the copies.
	 */
	const SUFFIX = '-divi-builder';

	/**
	 * Handles already mirrored in this request.
	 *
	 * @var array<string, bool>
	 */
	private static $done = array();

	/**
	 * Load the scoped copies when the Divi Builder plugin is active.
	 *
	 * @return void
	 */
	public static function enqueue() {
		if ( ! defined( 'ET_BUILDER_PLUGIN_ACTIVE' ) ) {
			return;
		}

		foreach ( self::handles() as $handle ) {
			if ( empty( self::$done[ $handle ] ) ) {
				self::$done[ $handle ] = true;
				self::enqueue_copy( $handle );
			}
		}

		// Ends with SUFFIX, so it is never mirrored itself.
		wp_enqueue_style( 'vsfw-frontend-fixes' . self::SUFFIX, VSFW_PLUGIN_URL . 'assets/css/integrations/divi-builder-plugin.css', array( self::BASE_HANDLE ), VSFW_VERSION );
	}

	/**
	 * The feed stylesheet and every enqueued stylesheet built on it (add-ons such as Pro).
	 *
	 * @return string[]
	 */
	public static function handles() {
		$styles  = wp_styles();
		$handles = array();

		foreach ( $styles->queue as $handle ) {
			$style = isset( $styles->registered[ $handle ] ) ? $styles->registered[ $handle ] : null;
			// Skip missing handles and our own copies, which also depend on the base handle.
			if ( ! $style || self::SUFFIX === substr( $handle, -strlen( self::SUFFIX ) ) ) {
				continue;
			}
			if ( self::BASE_HANDLE === $handle || in_array( self::BASE_HANDLE, (array) $style->deps, true ) ) {
				$handles[] = $handle;
			}
		}

		return $handles;
	}

	/**
	 * Prefix every `.vsfw-page ...` selector with the Divi wrapper scope.
	 *
	 * @param string $css Feed stylesheet; every selector starts with `.vsfw-page `.
	 * @return string
	 */
	public static function scope_css( $css ) {
		// Comments could hold "{" or ","; the copy does not need them.
		$css = preg_replace( '#/\*.*?\*/#s', '', (string) $css );

		return (string) preg_replace( '/(^|[{},])(\s*)\.vsfw-page(?=[\s>+~])/', '$1$2.vsfw-page ' . self::SCOPE, $css );
	}

	/**
	 * Enqueue the scoped copy of one stylesheet, from the upload cache or inline.
	 *
	 * @param string $handle Style handle.
	 * @return void
	 */
	private static function enqueue_copy( $handle ) {
		$path = self::source_path( $handle );
		if ( '' === $path ) {
			return;
		}

		$copy = $handle . self::SUFFIX;
		$key  = md5( $path . '|' . filemtime( $path ) . '|' . filesize( $path ) . '|' . self::FORMAT );
		$file = self::cache_file( $handle, $key );

		if ( $file && ( file_exists( $file['path'] ) || self::write( $file['path'], $path ) ) ) {
			wp_enqueue_style( $copy, $file['url'], array( $handle ), null );
			return;
		}

		// No writable uploads folder: print the copy inline after the original.
		wp_add_inline_style( $handle, self::scope_css( (string) file_get_contents( $path ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local plugin file.
	}

	/**
	 * Local file behind a registered style, honouring the RTL swap.
	 *
	 * @param string $handle Style handle.
	 * @return string Empty when the file is not on this server.
	 */
	public static function source_path( $handle ) {
		$styles = wp_styles();
		if ( empty( $styles->registered[ $handle ]->src ) ) {
			return '';
		}

		$src = strtok( (string) $styles->registered[ $handle ]->src, '?' );
		if ( is_rtl() && 'replace' === $styles->get_data( $handle, 'rtl' ) ) {
			$src = preg_replace( '/\.css$/', '-rtl.css', $src );
		}

		$content_url = set_url_scheme( content_url() );
		$src         = set_url_scheme( $src );
		if ( 0 !== strpos( $src, $content_url ) ) {
			return '';
		}

		$path = wp_normalize_path( WP_CONTENT_DIR . substr( $src, strlen( $content_url ) ) );

		return ( '.css' === substr( $path, -4 ) && is_readable( $path ) ) ? $path : '';
	}

	/**
	 * Cache file location for a handle and version key.
	 *
	 * @param string $handle Style handle.
	 * @param string $key    Version key.
	 * @return array{path: string, url: string}|null
	 */
	private static function cache_file( $handle, $key ) {
		$uploads = wp_upload_dir( null, false );
		if ( ! empty( $uploads['error'] ) ) {
			return null;
		}

		$name = sanitize_file_name( $handle . '-' . substr( $key, 0, 12 ) . '.css' );

		return array(
			'path' => trailingslashit( $uploads['basedir'] ) . 'vidshop/divi-builder/' . $name,
			'url'  => trailingslashit( $uploads['baseurl'] ) . 'vidshop/divi-builder/' . $name,
		);
	}

	/**
	 * Write the scoped copy of a stylesheet.
	 *
	 * @param string $target Cache file path.
	 * @param string $source Original stylesheet path.
	 * @return bool
	 */
	private static function write( $target, $source ) {
		if ( ! wp_mkdir_p( dirname( $target ) ) || ! wp_is_writable( dirname( $target ) ) ) {
			return false;
		}

		$fs = self::filesystem( dirname( $target ) );
		if ( ! $fs ) {
			return false;
		}

		$css     = self::scope_css( (string) $fs->get_contents( $source ) );
		$written = $fs->put_contents( $target, $css, FS_CHMOD_FILE );
		if ( $written ) {
			self::prune_old( $target );
		}
		return (bool) $written;
	}

	/**
	 * The WordPress filesystem, or null when it needs credentials (no direct access).
	 *
	 * @param string $context Folder the cache is written to.
	 * @return \WP_Filesystem_Base|null
	 */
	private static function filesystem( $context ) {
		global $wp_filesystem;
		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		if ( 'direct' !== get_filesystem_method( array(), $context ) || ! WP_Filesystem() ) {
			return null;
		}
		return $wp_filesystem;
	}

	/**
	 * Deletes older cache copies of the same stylesheet, keeping only the target.
	 *
	 * @param string $target Cache file path just written.
	 * @return void
	 */
	private static function prune_old( $target ) {
		$prefix = preg_replace( '/[a-f0-9]{12}\.css$/', '', basename( $target ) );
		if ( '' === $prefix || basename( $target ) === $prefix ) {
			return;
		}
		$pattern = '/^' . preg_quote( $prefix, '/' ) . '[a-f0-9]{12}\.css$/';
		foreach ( (array) glob( dirname( $target ) . '/' . $prefix . '*.css' ) as $old ) {
			if ( $old !== $target && preg_match( $pattern, basename( $old ) ) ) {
				wp_delete_file( $old );
			}
		}
	}
}
