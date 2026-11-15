/**
 * Runs inside the Divi 5 builder's feed preview iframe: reports the page height to the builder.
 *
 * @package vidshop-for-woocommerce
 */
( function () {
	var last = 0;

	/**
	 * Sends the document height to the parent when it changes.
	 *
	 * @return {void}
	 */
	function report() {
		var height = document.body.scrollHeight;
		if ( height === last || window.parent === window ) {
			return;
		}
		last = height;
		// Only a height is sent, so any parent may read it.
		window.parent.postMessage( { type: 'vsfw-divi-preview-height', height: height }, '*' );
	}

	if ( window.ResizeObserver ) {
		new window.ResizeObserver( report ).observe( document.body );
	}
	window.addEventListener( 'load', report );
	report();
}() );
