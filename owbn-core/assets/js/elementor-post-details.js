/**
 * OWBN Core — post details in the Elementor editor.
 *
 * The title the theme shows on the preview is editable in place on posts and pages: whatever Elementor's page title
 * selector matches, plus the first h1 in the header of the post's own <article id="post-N">. Clicking it opens Post
 * Settings; Enter or clicking away sets the document's Title, Escape puts the old text back, and Update saves it with
 * the post. A Title changed in Post Settings shows on that title too. Titles inside Elementor content (a Post Title
 * widget, a theme template) are left to Elementor. A tag typed into the Tags box is added to that box's options.
 */
( function ( $ ) {
	'use strict';

	var DOC_TYPES = [ 'wp-post', 'wp-page' ];
	var EDITABLE_CLASS = 'owc-title-editable';
	var STYLE_ID = 'owc-post-title-style';
	var SETTINGS_ROUTE = 'panel/page-settings/settings';
	var TAGS_KEY = 'owc_post_tags';
	var hint = ( window.owcPostDetails && window.owcPostDetails.hint ) || '';

	/** The current document's container when it is a post or page with a Title setting, else null. */
	function editableContainer() {
		var documents = window.elementor && window.elementor.documents;
		var current = documents && documents.getCurrent && documents.getCurrent();
		if ( ! current || ! current.config || DOC_TYPES.indexOf( current.config.type ) === -1 ) {
			return null;
		}
		var container = current.container;
		if ( ! container || ! container.settings || undefined === container.settings.get( 'post_title' ) ) {
			return null;
		}
		return container;
	}

	function titleSelector() {
		var selector = ( window.elementor && window.elementor.config && window.elementor.config.page_title_selector ) || '';
		var current = window.elementor.documents.getCurrent();
		var id = parseInt( current && current.id, 10 );
		var article = id > 0 ? '#post-' + id + ' > header h1, #post-' + id + ' > .entry-header h1' : '';
		return [ selector, article ].filter( Boolean ).join( ', ' );
	}

	function normalise( text ) {
		return String( text || '' ).replace( /\s+/g, ' ' ).trim();
	}

	/** The editable title holding a node, or null. */
	function titleOf( node ) {
		var element = node && ( 1 === node.nodeType ? node : node.parentElement );
		if ( ! element || ! element.closest ) {
			return null;
		}
		return element.closest( '.' + EDITABLE_CLASS );
	}

	function addStyle( doc ) {
		if ( doc.getElementById( STYLE_ID ) ) {
			return;
		}
		var style = doc.createElement( 'style' );
		style.id = STYLE_ID;
		style.textContent =
			'.' + EDITABLE_CLASS + '{cursor:text;outline:1px dashed transparent;outline-offset:6px;border-radius:2px}' +
			'.' + EDITABLE_CLASS + ':hover{outline-color:rgba(105,114,125,.75)}' +
			'.' + EDITABLE_CLASS + ':focus{outline:2px solid #2563eb}';
		( doc.head || doc.documentElement ).appendChild( style );
	}

	function markTitles( doc ) {
		var selector = titleSelector();
		var titles;
		if ( ! selector ) {
			return;
		}
		try {
			titles = doc.querySelectorAll( selector );
		} catch ( e ) {
			return;
		}
		Array.prototype.forEach.call( titles, function ( title ) {
			if ( title.classList.contains( EDITABLE_CLASS ) || title.closest( '[data-elementor-id]' ) ) {
				return;
			}
			title.classList.add( EDITABLE_CLASS );
			title.setAttribute( 'contenteditable', 'true' );
			title.setAttribute( 'spellcheck', 'true' );
			if ( hint ) {
				title.setAttribute( 'title', hint );
			}
		} );
	}

	function openPostSettings() {
		var commands = window.$e;
		if ( ! commands || ! commands.route ) {
			return;
		}
		try {
			if ( ! ( commands.routes && commands.routes.is && commands.routes.is( SETTINGS_ROUTE ) ) ) {
				commands.route( SETTINGS_ROUTE );
			}
		} catch ( e ) {}
	}

	function onMousedown( event ) {
		if ( titleOf( event.target ) && ! editableContainer() ) {
			event.preventDefault();
		}
	}

	function onClick( event ) {
		var title = titleOf( event.target );
		if ( ! title || ! editableContainer() ) {
			return;
		}
		event.preventDefault();
		event.stopPropagation();
		openPostSettings();
		if ( title.ownerDocument.activeElement !== title ) {
			title.focus();
		}
	}

	function onFocusin( event ) {
		var title = titleOf( event.target );
		if ( title && event.target === title && undefined === title.dataset.owcBefore ) {
			title.dataset.owcBefore = title.textContent;
		}
	}

	function onFocusout( event ) {
		var title = titleOf( event.target );
		if ( ! title || event.target !== title ) {
			return;
		}
		var before = title.dataset.owcBefore;
		var revert = '1' === title.dataset.owcRevert;
		var container = editableContainer();
		var text = normalise( title.innerText || title.textContent );
		delete title.dataset.owcBefore;
		delete title.dataset.owcRevert;

		if ( revert || ! container || ! text ) {
			if ( undefined !== before ) {
				title.textContent = before;
			}
			return;
		}
		if ( text === normalise( before ) ) {
			return;
		}
		window.$e.run( 'document/elements/settings', {
			container: container,
			settings: { post_title: text },
			options: { external: true },
		} );
	}

	function onKeydown( event ) {
		var title = titleOf( event.target );
		if ( ! title ) {
			return;
		}
		if ( ( event.ctrlKey || event.metaKey ) && 's' === String( event.key ).toLowerCase() ) {
			title.blur();
			return;
		}
		if ( 'Enter' === event.key ) {
			event.preventDefault();
			title.blur();
		} else if ( 'Escape' === event.key ) {
			event.preventDefault();
			title.dataset.owcRevert = '1';
			title.blur();
		}
		event.stopPropagation();
	}

	function onPaste( event ) {
		var title = titleOf( event.target );
		if ( ! title ) {
			return;
		}
		event.preventDefault();
		var data = event.clipboardData && event.clipboardData.getData( 'text/plain' );
		if ( data ) {
			title.ownerDocument.execCommand( 'insertText', false, normalise( data ) );
		}
	}

	function onDrop( event ) {
		if ( titleOf( event.target ) ) {
			event.preventDefault();
		}
	}

	/** Adds each typed tag in the Tags value to the Tags box's options. */
	function keepTypedTags( settings ) {
		var control = settings.controls && settings.controls[ TAGS_KEY ];
		var value = settings.get( TAGS_KEY );
		if ( ! control || ! Array.isArray( value ) ) {
			return;
		}
		if ( ! control.options || Array.isArray( control.options ) ) {
			control.options = {};
		}
		value.forEach( function ( item ) {
			if ( 'string' === typeof item && item && ! Object.prototype.hasOwnProperty.call( control.options, item ) ) {
				control.options[ item ] = item;
			}
		} );
	}

	/** Shows the document's Title on every editable title that isn't being typed in. */
	function showTitle( settings ) {
		var frame = window.elementor.$preview && window.elementor.$preview[ 0 ];
		var doc = frame && frame.contentDocument;
		var text = settings.get( 'post_title' );
		if ( ! doc || ! text ) {
			return;
		}
		Array.prototype.forEach.call( doc.querySelectorAll( '.' + EDITABLE_CLASS ), function ( title ) {
			if ( doc.activeElement !== title && title.textContent !== text ) {
				title.textContent = text;
			}
		} );
	}

	function watchTitle( container ) {
		var settings = container.settings;
		if ( settings.owcTitleWatched ) {
			return;
		}
		settings.owcTitleWatched = true;
		settings.on( 'change:post_title', function () {
			showTitle( settings );
		} );
	}

	function watchTags( container ) {
		var settings = container.settings;
		if ( settings.owcTagsWatched || ! settings.controls || ! settings.controls[ TAGS_KEY ] ) {
			return;
		}
		settings.owcTagsWatched = true;
		settings.on( 'change:' + TAGS_KEY, function () {
			keepTypedTags( settings );
		} );
	}

	function bindDocument( doc ) {
		if ( doc.owcTitleBound ) {
			return;
		}
		doc.owcTitleBound = true;
		doc.addEventListener( 'mousedown', onMousedown, true );
		doc.addEventListener( 'click', onClick, true );
		doc.addEventListener( 'focusin', onFocusin, true );
		doc.addEventListener( 'focusout', onFocusout, true );
		doc.addEventListener( 'keydown', onKeydown, true );
		doc.addEventListener( 'paste', onPaste, true );
		doc.addEventListener( 'drop', onDrop, true );
	}

	function attach() {
		var container = editableContainer();
		var frame = window.elementor && window.elementor.$preview && window.elementor.$preview[ 0 ];
		var doc = frame && frame.contentDocument;
		if ( ! container ) {
			return;
		}
		watchTags( container );
		watchTitle( container );
		if ( ! doc ) {
			return;
		}
		addStyle( doc );
		bindDocument( doc );
		markTitles( doc );
	}

	function start() {
		window.elementor.on( 'preview:loaded', attach );
		window.elementor.on( 'document:loaded', attach );
		attach();
	}

	if ( window.elementor && 'function' === typeof window.elementor.on ) {
		start();
	} else {
		$( window ).on( 'elementor:init', start );
	}
}( jQuery ) );
