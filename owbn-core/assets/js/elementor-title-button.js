/**
 * OWBN Core — a labelled Title button in the Elementor editor's top bar, beside the document's name.
 *
 * Clicking it opens Post Settings with the Title box selected. It shows while the post or page being edited is the
 * active document. It joins the top bar's page indication slot before the top bar is drawn.
 */
( function () {
	'use strict';

	var v2 = window.elementorV2;
	var React = window.React;
	var settings = window.owcTitleButton || {};
	var DOC_TYPES = [ 'wp-post', 'wp-page' ];

	if ( ! React || ! v2 || ! v2.ui || ! v2.ui.Button || ! v2.editorAppBar || ! v2.editorAppBar.injectIntoPageIndication ) {
		return;
	}

	var useActiveDocument = v2.editorDocuments && v2.editorDocuments.__useActiveDocument;

	function selectTitle() {
		var input = document.querySelector( '#elementor-panel .elementor-control-post_title input' );
		if ( input ) {
			input.focus();
			input.select();
		}
	}

	function openTitle() {
		var commands = window.$e;
		if ( ! commands || ! commands.route ) {
			return;
		}
		try {
			commands.route( 'panel/page-settings/settings' );
		} catch ( e ) {
			return;
		}
		window.requestAnimationFrame( selectTitle );
	}

	function TitleButton() {
		var active = useActiveDocument ? useActiveDocument() : null;
		if ( useActiveDocument ) {
			var type = active && active.type && active.type.value;
			if ( ! active || Number( active.id ) !== Number( settings.postId ) || DOC_TYPES.indexOf( type ) === -1 ) {
				return null;
			}
		}
		var icon = v2.icons && v2.icons.PencilIcon ? React.createElement( v2.icons.PencilIcon, { fontSize: 'small' } ) : null;
		return React.createElement(
			v2.ui.Button,
			{
				color: 'inherit',
				size: 'small',
				variant: 'outlined',
				startIcon: icon,
				onClick: openTitle,
				className: 'owc-title-button',
			},
			settings.label || 'Title'
		);
	}

	v2.editorAppBar.injectIntoPageIndication( {
		id: 'owc-title-button',
		component: TitleButton,
		options: { priority: 20 },
	} );
}() );
