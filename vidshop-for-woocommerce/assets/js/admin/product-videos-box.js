/**
 * "VidShop videos" box on the product edit screen: show the list in "choose" mode and reorder rows.
 */
( function () {
	/**
	 * Wire one box.
	 *
	 * @param {HTMLElement} box The box root.
	 * @return {void}
	 */
	function init( box ) {
		const list = box.querySelector( '[data-vsfw-pvb-list]' );

		if ( ! list ) {
			return;
		}

		/**
		 * Show the list only while "choose videos" is selected.
		 *
		 * @return {void}
		 */
		function syncMode() {
			const picked = box.querySelector( 'input[type="radio"]:checked' );
			list.hidden = ! picked || 'custom' !== picked.value;
		}

		box.addEventListener( 'change', function ( event ) {
			if ( 'radio' === event.target.type ) {
				syncMode();
			}
		} );

		list.addEventListener( 'click', function ( event ) {
			const button = event.target.closest( '[data-vsfw-move]' );

			if ( ! button ) {
				return;
			}

			const item = button.closest( 'li' );
			const up = 'up' === button.getAttribute( 'data-vsfw-move' );
			const sibling = up ? item.previousElementSibling : item.nextElementSibling;

			if ( ! sibling ) {
				return;
			}

			list.insertBefore( item, up ? sibling : sibling.nextElementSibling );
			// Keep keyboard focus on the moved row's button.
			button.focus();
		} );

		syncMode();
	}

	document.querySelectorAll( '[data-vsfw-pvb]' ).forEach( init );
} )();
