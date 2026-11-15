/**
 * Saves the Black Friday notice dismiss when the core X is clicked.
 *
 * @package vidshop-for-woocommerce
 */
( function () {
	/**
	 * Sends the nonce-checked dismiss call for the closed notice.
	 *
	 * @param {MouseEvent} event Click anywhere in the document.
	 * @return {void}
	 */
	function onClick( event ) {
		var button = event.target.closest( '.vsfw-bf26-notice .notice-dismiss' );
		if ( ! button ) {
			return;
		}

		var notice = button.closest( '.vsfw-bf26-notice' );
		var body = new window.FormData();
		body.append( 'action', notice.dataset.action );
		body.append( 'nonce', notice.dataset.nonce );

		window.fetch( notice.dataset.ajaxUrl, { method: 'POST', body: body, credentials: 'same-origin' } );
	}

	document.addEventListener( 'click', onClick );
} )();
