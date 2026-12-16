/**
 * Registers the native Divi 5 module "VidShop video feed" (vsfw/feed) in the Visual Builder.
 *
 * Plain script on Divi 5's own globals, so it needs no build step. The live preview is an iframe
 * with the real feed, kept apart from the builder's React.
 *
 * @package vidshop-for-woocommerce
 */
( function () {
	var data = window.VsfwDivi5BuilderData;
	var vendor = window.vendor;
	var divi = window.divi;

	if ( ! data || ! vendor || ! vendor.React || ! divi || ! divi.module || ! divi.moduleLibrary ) {
		return;
	}

	var React = vendor.React;
	var h = React.createElement;
	var CURRENT = 'current-product';
	var PREFIX = 'feed-';

	/**
	 * Feed id string, CURRENT, an add-on choice key or '' for a saved value ("feed-12", "12" or CURRENT).
	 *
	 * @param {*} value Saved value.
	 * @return {string} Normalized value.
	 */
	function normalize( value ) {
		value = 'string' === typeof value || 'number' === typeof value ? String( value ).trim() : '';
		if ( CURRENT === value || ( data.choices && data.choices[ value ] ) ) {
			return value;
		}
		if ( 0 === value.indexOf( PREFIX ) ) {
			value = value.slice( PREFIX.length );
		}
		return /^[1-9][0-9]*$/.test( value ) ? value : '';
	}

	/**
	 * Link that opens in a new tab.
	 *
	 * @param {string} href      URL.
	 * @param {string} label     Text.
	 * @param {string} className Class.
	 * @return {Object} React element.
	 */
	function link( href, label, className ) {
		return h( 'a', { className: className, href: href, target: '_blank', rel: 'noopener noreferrer' }, label );
	}

	/**
	 * Builder card with a message and an optional link.
	 *
	 * @param {string} text  Message.
	 * @param {string} href  Optional URL.
	 * @param {string} label Optional link text.
	 * @return {Object} React element.
	 */
	function card( text, href, label ) {
		return h(
			'div',
			{ className: 'vsfw-divi-placeholder' },
			h( 'p', { className: 'vsfw-divi-placeholder__title' }, data.i18n.title ),
			h( 'p', { className: 'vsfw-divi-placeholder__text' }, text ),
			href ? link( href, label, 'vsfw-divi-placeholder__link' ) : null
		);
	}

	/**
	 * Live preview iframe that grows to the feed's height.
	 *
	 * @param {Object} props     Props.
	 * @param {string} props.src Preview URL.
	 * @return {Object} React element.
	 */
	function Frame( props ) {
		var ref = React.useRef( null );
		var state = React.useState( 420 );

		React.useEffect( function () {
			/**
			 * Takes the height the preview document reports.
			 *
			 * @param {MessageEvent} event Message.
			 * @return {void}
			 */
			function onMessage( event ) {
				var msg = event.data;
				if ( ! msg || 'vsfw-divi-preview-height' !== msg.type ) {
					return;
				}
				if ( ref.current && ref.current.contentWindow === event.source ) {
					state[ 1 ]( Math.max( 120, Math.ceil( Number( msg.height ) || 0 ) ) );
				}
			}
			window.addEventListener( 'message', onMessage );
			return function () {
				window.removeEventListener( 'message', onMessage );
			};
		}, [] );

		return h( 'iframe', { ref: ref, className: 'vsfw-divi-frame', src: props.src, title: data.i18n.frameTitle, style: { height: state[ 0 ] + 'px' } } );
	}

	/**
	 * Preview, toolbar or empty state for a value.
	 *
	 * @param {string} value Normalized value.
	 * @return {Object} React element.
	 */
	function body( value ) {
		var feeds = data.feeds || {};
		var hasFeeds = Object.keys( feeds ).length > 0;

		if ( '' === value ) {
			return card( hasFeeds ? data.i18n.choose : data.i18n.noFeeds, data.newFeedUrl, data.i18n.create );
		}

		if ( CURRENT === value ) {
			// wp_localize_script() sends numbers as strings, so "0" must not count as a product.
			if ( ! Number( data.productId ) ) {
				return card( data.i18n.noProduct );
			}
			return h(
				'div',
				null,
				h( 'div', { className: 'vsfw-divi-toolbar' }, h( 'span', null, data.i18n.feedLabel.replace( '%s', data.i18n.current ) ) ),
				h( Frame, { src: data.previewUrl + '&product=' + data.productId } )
			);
		}

		// An add-on choice previews through its own shortcode.
		if ( data.choices && data.choices[ value ] ) {
			return h(
				'div',
				null,
				h( 'div', { className: 'vsfw-divi-toolbar' }, h( 'span', null, data.i18n.feedLabel.replace( '%s', data.choices[ value ] ) ) ),
				h( Frame, { src: data.previewUrl + '&feed=' + encodeURIComponent( value ) } )
			);
		}

		if ( ! feeds[ value ] ) {
			return card( data.i18n.missing, data.newFeedUrl, data.i18n.create );
		}

		return h(
			'div',
			null,
			h(
				'div',
				{ className: 'vsfw-divi-toolbar' },
				h( 'span', null, data.i18n.feedLabel.replace( '%s', feeds[ value ] ) ),
				link( data.editFeedUrl.replace( '__ID__', value ), data.i18n.edit, 'vsfw-divi-link' )
			),
			h( Frame, { src: data.previewUrl + '&feed=' + value } )
		);
	}

	/**
	 * Visual Builder renderer for vsfw/feed.
	 *
	 * @param {Object} props Divi edit props.
	 * @return {Object} React element.
	 */
	function FeedEdit( props ) {
		var attrs = props.attrs || {};
		var saved = attrs.feed && attrs.feed.innerContent && attrs.feed.innerContent.desktop ? attrs.feed.innerContent.desktop.value : '';

		return h(
			divi.module.ModuleContainer,
			{ attrs: attrs, elements: props.elements, id: props.id, name: props.name },
			props.elements.styleComponents( { attrName: 'module' } ),
			body( normalize( saved ) )
		);
	}

	/**
	 * Opens the module's links in a new tab; the builder blocks normal link clicks.
	 *
	 * @param {MouseEvent} event Click.
	 * @return {void}
	 */
	function onClick( event ) {
		var target = event.target.closest && event.target.closest( '.vsfw-divi-link, .vsfw-divi-placeholder__link' );
		if ( ! target ) {
			return;
		}
		event.preventDefault();
		event.stopPropagation();
		window.open( target.href, '_blank', 'noopener' );
	}

	document.addEventListener( 'click', onClick, true );

	vendor.wp.hooks.addAction( 'divi.moduleLibrary.registerModuleLibraryStore.after', 'vsfwFeed', function () {
		var metadata = data.metadata;
		metadata.attributes.feed.settings.innerContent.item.component.props.options = data.options;

		divi.moduleLibrary.registerModule( metadata, {
			renderers: { edit: FeedEdit },
		} );
	} );
}() );
