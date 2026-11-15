/**
 * Starts VidShop feeds that the Elementor preview renders after page load.
 *
 * @package vidshop-for-woocommerce
 */
( function () {
	/**
	 * Mounts the feeds inside one rendered widget.
	 *
	 * @param {jQuery} $scope Widget element.
	 * @return {void}
	 */
	function mountWidget( $scope ) {
		if ( window.vsfw && typeof window.vsfw.mount === 'function' && $scope && $scope[ 0 ] ) {
			window.vsfw.mount( $scope[ 0 ] );
		}
	}

	/**
	 * Hooks the mount into Elementor's element ready action.
	 *
	 * @return {void}
	 */
	function addHook() {
		window.elementorFrontend.hooks.addAction( 'frontend/element_ready/vidshop-feed.default', mountWidget );
	}

	if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
		addHook();
		return;
	}

	window.addEventListener( 'elementor/frontend/init', addHook );
} )();
