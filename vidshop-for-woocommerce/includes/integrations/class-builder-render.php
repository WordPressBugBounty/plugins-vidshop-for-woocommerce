<?php
/**
 * Gets a page builder's admin request ready to render a feed.
 *
 * @package vidshop-for-woocommerce
 */

namespace VSFW\Integrations;

use VSFW\Frontend\Frontend_Loader;
use VSFW\Interfaces\Settings;

/**
 * Registers the feed shortcode and front end scripts where the front end loader did not run.
 */
class Builder_Render {

	/**
	 * Register [vidshop] and the front end scripts once, then tell add-ons.
	 *
	 * Builders render feeds on admin requests (editor load, admin-ajax), where the front end loader does not run.
	 *
	 * @param Settings $settings Settings service.
	 * @param string   $builder  Builder slug, passed to vsfw_builder_render_init.
	 * @return bool True when it registered the shortcode on this call.
	 */
	public static function prepare( Settings $settings, $builder ) {
		if ( shortcode_exists( 'vidshop' ) ) {
			return false;
		}

		$loader = new Frontend_Loader( $settings );
		$loader->init();

		// Add-ons enqueue assets that depend on these handles while the shortcode renders.
		if ( ! wp_script_is( 'vsfw-frontend', 'registered' ) ) {
			$loader->register_frontend_scripts();
		}

		/**
		 * Fires when a page builder renders a feed on an admin request, so add-ons can add their feed filters.
		 *
		 * @param string $builder Builder slug.
		 */
		do_action( 'vsfw_builder_render_init', $builder );

		return true;
	}
}
