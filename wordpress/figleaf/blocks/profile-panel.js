/* "Fig Leaf page style" in the page sidebar: which of the approved site's
   stylesheet sets this page uses. Plain wp.* globals, no build step. */
( function ( wp ) {
	'use strict';
	var el = wp.element.createElement;
	var Panel = ( wp.editor && wp.editor.PluginDocumentSettingPanel ) || ( wp.editPost && wp.editPost.PluginDocumentSettingPanel );
	if ( ! Panel || ! wp.plugins ) return;
	var labels = ( window.figleafEditor && window.figleafEditor.profiles ) || {};

	function StylePanel() {
		var postType = wp.data.useSelect( function ( s ) { return s( 'core/editor' ).getCurrentPostType(); }, [] );
		var meta = wp.data.useSelect( function ( s ) { return s( 'core/editor' ).getEditedPostAttribute( 'meta' ) || {}; }, [] );
		var edit = wp.data.useDispatch( 'core/editor' ).editPost;
		if ( postType !== 'page' ) return null;
		var options = [ { label: wp.i18n.__( 'Choose automatically', 'figleaf' ), value: '' } ].concat(
			Object.keys( labels ).map( function ( k ) { return { label: labels[ k ], value: k }; } ) );
		return el( Panel, { name: 'figleaf-style', title: wp.i18n.__( 'Fig Leaf page style', 'figleaf' ) },
			el( wp.components.SelectControl, {
				label: wp.i18n.__( 'Stylesheets and scripts from the approved site', 'figleaf' ),
				help: wp.i18n.__( 'Pick the kind of page this is. Save and reload the editor to see the change here.', 'figleaf' ),
				value: meta._figleaf_profile || '',
				options: options,
				onChange: function ( v ) { edit( { meta: Object.assign( {}, meta, { _figleaf_profile: v } ) } ); }
			} ) );
	}
	wp.plugins.registerPlugin( 'figleaf-style', { render: StylePanel } );
}( window.wp ) );
