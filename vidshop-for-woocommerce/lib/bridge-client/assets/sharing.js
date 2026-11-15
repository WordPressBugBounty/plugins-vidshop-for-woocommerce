/**
 * WPCreatix Bridge client: Opt out / Opt in link and dialog on the Plugins screen (vanilla, no build step).
 */
( function () {
	'use strict';

	var config = window.wpcreatixBridgeClient || {};
	var root = document.querySelector( '[data-wcxbc-sharing-dialog]' );
	var announcer = document.querySelector( '[data-wcxbc-sharing-announce]' );
	var box = root ? root.querySelector( '[data-wcxbc-sharing-box]' ) : null;
	var opener = null;
	var mode = 'out';
	var previewFor = '';

	if ( ! root || ! box ) {
		return;
	}

	/**
	 * A UI string printed on the dialog.
	 *
	 * @param {string} key Text key.
	 * @return {string} Text.
	 */
	function text( key ) {
		return root.getAttribute( 'data-text-' + key ) || '';
	}

	/**
	 * POST a dialog form to admin-ajax and read the JSON reply.
	 *
	 * @param {HTMLFormElement} form  Form to send.
	 * @param {Object}          extra Extra fields to set.
	 * @return {Promise<Object>} Reply data; rejects on a refused or broken reply.
	 */
	function post( form, extra ) {
		var data = new FormData( form );

		data.set( 'js', '1' );
		Object.keys( extra || {} ).forEach( function ( key ) {
			data.set( key, extra[ key ] );
		} );

		return fetch( config.ajax || form.getAttribute( 'action' ), {
			method: 'POST',
			credentials: 'same-origin',
			body: data,
		} )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( reply ) {
				if ( ! reply || ! reply.success || ! reply.data ) {
					throw new Error( 'refused' );
				}

				return reply.data;
			} );
	}

	/**
	 * Show one step of the dialog (main or delete) and point the dialog name at its title.
	 *
	 * @param {string} name Step name.
	 * @return {void}
	 */
	function step( name ) {
		var key = 'main' === name ? mode : name;

		root.querySelectorAll( '[data-wcxbc-sharing-step]' ).forEach( function ( node ) {
			node.hidden = node.getAttribute( 'data-wcxbc-sharing-step' ) !== name;
		} );
		box.setAttribute( 'aria-labelledby', 'wcxbc-sh-title-' + key );
		box.setAttribute( 'aria-describedby', 'wcxbc-sh-desc-' + key );
	}

	/**
	 * Switch between Opt out mode (sharing is on) and Opt in mode (sharing is off).
	 *
	 * @param {string} next out or in.
	 * @return {void}
	 */
	function setMode( next ) {
		mode = next;
		root.querySelectorAll( '[data-wcxbc-sharing-mode]' ).forEach( function ( node ) {
			node.hidden = node.getAttribute( 'data-wcxbc-sharing-mode' ) !== mode;
		} );
		root.querySelector( '[data-wcxbc-sharing-usage]' ).value = 'in' === mode ? '1' : '0';
	}

	/**
	 * Enable or disable the dialog buttons while a request runs.
	 *
	 * @param {HTMLFormElement} form  Form being sent.
	 * @param {boolean}         state Whether a request is running.
	 * @return {void}
	 */
	function busy( form, state ) {
		box.setAttribute( 'aria-busy', state ? 'true' : 'false' );
		box.querySelectorAll( 'button' ).forEach( function ( button ) {
			button.disabled = state;
		} );
		form.querySelectorAll( '[data-wcxbc-sharing-submit]' ).forEach( function ( button ) {
			if ( state ) {
				button.setAttribute( 'data-label', button.textContent );
				button.textContent = text( 'busy' );
			} else if ( button.hasAttribute( 'data-label' ) ) {
				button.textContent = button.getAttribute( 'data-label' );
			}
		} );
	}

	/**
	 * Put the dialog back to its first look (no message, buttons and Cancel restored).
	 *
	 * @return {void}
	 */
	function reset() {
		var panel = root.querySelector( '[data-wcxbc-sharing-sent-panel]' );

		box.removeAttribute( 'data-done' );
		root.querySelectorAll( '[data-wcxbc-sharing-message]' ).forEach( function ( node ) {
			node.textContent = '';
		} );
		root.querySelectorAll( '[data-wcxbc-sharing-submit]' ).forEach( function ( node ) {
			node.classList.remove( 'wcxbc-sh-gone' );
		} );
		root.querySelectorAll( '[data-wcxbc-sharing-cancel]' ).forEach( function ( node ) {
			node.textContent = node.getAttribute( 'data-label-cancel' ) || node.textContent;
		} );
		panel.hidden = true;
		root.querySelector( '[data-wcxbc-sharing-sent]' ).setAttribute( 'aria-expanded', 'false' );
	}

	/**
	 * Open the dialog for one plugin row.
	 *
	 * @param {HTMLElement} link Row link that was clicked.
	 * @return {void}
	 */
	function open( link ) {
		var intro = root.querySelector( '[data-wcxbc-sharing-intro]' );

		opener = link;
		setMode( 'on' === link.getAttribute( 'data-wcxbc-sharing' ) ? 'out' : 'in' );
		root.querySelectorAll( '[data-wcxbc-sharing-via]' ).forEach( function ( input ) {
			input.value = link.getAttribute( 'data-via' ) || '';
		} );
		intro.textContent = intro.getAttribute( 'data-template' ).split( '{plugin_name}' ).join( link.getAttribute( 'data-name' ) || '' );
		reset();
		step( 'main' );
		root.hidden = false;
		box.focus();
	}

	/**
	 * Close the dialog and return focus to the row link.
	 *
	 * @return {void}
	 */
	function close() {
		root.hidden = true;

		if ( opener ) {
			opener.focus();
		}
	}

	/**
	 * Say something to screen readers after the dialog closed.
	 *
	 * @param {string} message Text.
	 * @return {void}
	 */
	function announce( message ) {
		if ( ! announcer ) {
			return;
		}

		announcer.textContent = '';
		window.setTimeout( function () {
			announcer.textContent = message;
		}, 100 );
	}

	/**
	 * Copy the new state to every row link and swap the dialog parts that changed.
	 *
	 * @param {string} html Live parts from the server.
	 * @return {void}
	 */
	function apply( html ) {
		var holder = document.createElement( 'div' );
		var live;

		holder.innerHTML = html || '';
		live = holder.querySelector( '[data-wcxbc-sharing-live]' );

		if ( ! live ) {
			return;
		}

		document.querySelectorAll( '[data-wcxbc-sharing]' ).forEach( function ( link ) {
			link.setAttribute( 'data-wcxbc-sharing', live.getAttribute( 'data-state' ) );
			link.setAttribute( 'aria-label', live.getAttribute( 'data-aria' ) );
			link.textContent = live.getAttribute( 'data-text' );
		} );

		[ '[data-wcxbc-sharing-last]', '[data-wcxbc-sharing-erase]' ].forEach( function ( selector ) {
			var fresh = live.querySelector( selector );
			var old = root.querySelector( selector );

			if ( fresh && old ) {
				old.replaceWith( fresh );
			}
		} );
		previewFor = '';
	}

	/**
	 * Keep the dialog open with a message and only a Close button.
	 *
	 * @param {HTMLFormElement} form    Form that was sent.
	 * @param {string}          message Message.
	 * @return {void}
	 */
	function finish( form, message ) {
		box.setAttribute( 'data-done', '1' );
		form.querySelector( '[data-wcxbc-sharing-message]' ).textContent = message;
		form.querySelectorAll( '[data-wcxbc-sharing-submit]' ).forEach( function ( node ) {
			node.classList.add( 'wcxbc-sh-gone' );
		} );
		form.querySelectorAll( '[data-wcxbc-sharing-cancel]' ).forEach( function ( node ) {
			node.textContent = text( 'close' );
		} );
		form.querySelector( '[data-wcxbc-sharing-cancel]' ).focus();
	}

	/**
	 * Send Opt out, Allow or Delete.
	 *
	 * @param {HTMLFormElement} form Dialog form.
	 * @return {void}
	 */
	function submit( form ) {
		var erase = 'erase' === form.querySelector( 'input[name="op"]' ).value;
		var wasMode = mode;

		busy( form, true );
		post( form, {} )
			.then( function ( data ) {
				busy( form, false );
				apply( data.html );

				if ( erase || data.message ) {
					finish( form, data.message || '' );
					return;
				}

				close();
				announce( text( 'out' === wasMode ? 'done-off' : 'done-on' ) );
			} )
			.catch( function () {
				busy( form, false );
				form.querySelector( '[data-wcxbc-sharing-message]' ).textContent = text( 'error' );
			} );
	}

	/**
	 * Show or hide "See exactly what is sent"; Opt in mode loads the exact bodies once per plugin.
	 *
	 * @param {HTMLElement} button The toggle.
	 * @return {void}
	 */
	function toggleSent( button ) {
		var panel = root.querySelector( '[data-wcxbc-sharing-sent-panel]' );
		var form = root.querySelector( '[data-wcxbc-sharing-step="main"] form' );
		var via = form.querySelector( '[data-wcxbc-sharing-via]' ).value;
		var json = panel.querySelector( '[data-wcxbc-sharing-preview]' );
		var ext = panel.querySelector( '[data-wcxbc-sharing-preview-ext]' );

		panel.hidden = ! panel.hidden;
		button.setAttribute( 'aria-expanded', panel.hidden ? 'false' : 'true' );

		if ( panel.hidden || 'in' !== mode || previewFor === via ) {
			return;
		}

		previewFor = via;
		json.textContent = '';
		ext.textContent = '';
		post( form, { op: 'preview', plain: '1' } )
			.then( function ( data ) {
				var parts = ( data.extensions || [] ).map( function ( part ) {
					return JSON.stringify( part, null, 2 );
				} );

				json.textContent = data.body ? JSON.stringify( data.body, null, 2 ) : '';
				ext.textContent = parts.join( '\n\n' );
				panel.querySelector( '[data-wcxbc-sharing-preview-ext-wrap]' ).hidden = ! parts.length;
			} )
			.catch( function () {
				previewFor = '';
				json.textContent = text( 'error' );
			} );
	}

	/**
	 * Visible elements that take keyboard focus inside the dialog.
	 *
	 * @return {Array<HTMLElement>} Elements in order.
	 */
	function focusables() {
		var nodes = box.querySelectorAll( 'button, a[href], summary, [tabindex]:not([tabindex="-1"])' );

		return Array.prototype.filter.call( nodes, function ( node ) {
			return ! node.disabled && node.getClientRects().length > 0;
		} );
	}

	/**
	 * Keep Tab inside the open dialog.
	 *
	 * @param {KeyboardEvent} event Keydown.
	 * @return {void}
	 */
	function trap( event ) {
		var list = focusables();
		var first = list[ 0 ];
		var last = list[ list.length - 1 ];

		if ( ! list.length ) {
			event.preventDefault();
			return;
		}

		if ( event.shiftKey && ( document.activeElement === first || document.activeElement === box ) ) {
			event.preventDefault();
			last.focus();
		} else if ( ! event.shiftKey && document.activeElement === last ) {
			event.preventDefault();
			first.focus();
		}
	}

	root.querySelectorAll( '[data-wcxbc-sharing-cancel]' ).forEach( function ( node ) {
		node.setAttribute( 'data-label-cancel', node.textContent );
	} );

	document.addEventListener( 'click', function ( event ) {
		var target = event.target.closest ? event.target : null;
		var link = target ? target.closest( '[data-wcxbc-sharing]' ) : null;
		var remove;

		if ( link ) {
			event.preventDefault();
			open( link );
			return;
		}

		if ( ! target || root.hidden ) {
			return;
		}

		if ( target === root || target.closest( '[data-wcxbc-sharing-close]' ) ) {
			close();
		} else if ( target.closest( '[data-wcxbc-sharing-sent]' ) ) {
			toggleSent( target.closest( '[data-wcxbc-sharing-sent]' ) );
		} else if ( target.closest( '[data-wcxbc-sharing-delete]' ) ) {
			reset();
			step( 'delete' );
			box.focus();
		} else if ( target.closest( '[data-wcxbc-sharing-back]' ) ) {
			if ( box.hasAttribute( 'data-done' ) ) {
				close();
				return;
			}

			step( 'main' );
			remove = root.querySelector( '[data-wcxbc-sharing-delete]' );
			( remove || box ).focus();
		}
	} );

	root.addEventListener( 'submit', function ( event ) {
		event.preventDefault();
		submit( event.target );
	} );

	document.addEventListener( 'keydown', function ( event ) {
		if ( root.hidden ) {
			return;
		}

		if ( 'Escape' === event.key ) {
			event.preventDefault();
			close();
		} else if ( 'Tab' === event.key ) {
			trap( event );
		}
	} );
}() );
