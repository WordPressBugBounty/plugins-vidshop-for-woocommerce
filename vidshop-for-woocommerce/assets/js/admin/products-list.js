/**
 * Products list: prefill the "VidShop videos" Quick edit select with the product's saved choice.
 */
( function () {
	if ( ! window.inlineEditPost || 'function' !== typeof window.inlineEditPost.edit ) {
		return;
	}

	const edit = window.inlineEditPost.edit;

	/**
	 * Open Quick edit as WordPress does, then set our select from the row's hidden value.
	 *
	 * @param {number|HTMLElement} id Post id or an element in its row.
	 * @return {*} What WordPress returns.
	 */
	window.inlineEditPost.edit = function ( id ) {
		const result = edit.apply( this, arguments );
		const postId = 'object' === typeof id ? parseInt( this.getId( id ), 10 ) : parseInt( id, 10 );
		const saved = document.getElementById( 'vsfw-inline-' + postId );
		const select = document.querySelector( '#edit-' + postId + ' select[name="vsfw_product_videos_show"]' );

		if ( saved && select ) {
			select.value = saved.getAttribute( 'data-show' ) || 'default';
		}

		return result;
	};
} )();
