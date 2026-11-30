/* Fig Leaf element block, editor side.
 *
 * Each block is one HTML element of the approved design (or a piece of text,
 * or a fixed piece like an icon). WordPress prints it on the site exactly as
 * the approved HTML (see inc/el.php); here it shows the same element so the
 * page looks like the site, with its text editable in place and its link,
 * photo and other details in the sidebar. No build step: plain wp.* globals.
 */
( function ( wp ) {
	'use strict';
	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var be = wp.blockEditor;
	var c = wp.components;
	var __ = wp.i18n.__;

	var VOID = [ 'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'source', 'track', 'wbr' ];
	var THEME = ( window.figleafEditor && window.figleafEditor.theme ) || '';
	var HOME = ( window.figleafEditor && window.figleafEditor.home ) || '/';

	function tokens( s ) {
		if ( ! s || s.indexOf( '{{' ) === -1 ) return s;
		return s.replace( /\{\{(asset|home):([^}]*)\}\}/g, function ( m, kind, path ) {
			return kind === 'asset' ? THEME + '/site/' + path : HOME.replace( /\/$/, '' ) + path;
		} );
	}

	function styleObject( css ) {
		var out = {};
		( css || '' ).split( ';' ).forEach( function ( rule ) {
			var i = rule.indexOf( ':' );
			if ( i < 1 ) return;
			var prop = rule.slice( 0, i ).trim();
			var val = tokens( rule.slice( i + 1 ).trim() );
			if ( prop.indexOf( '--' ) !== 0 ) {
				prop = prop.replace( /-([a-z])/g, function ( m, ch ) { return ch.toUpperCase(); } );
			}
			out[ prop ] = val;
		} );
		return out;
	}

	var RENAME = { 'class': 'className', 'for': 'htmlFor', tabindex: 'tabIndex', readonly: 'readOnly', maxlength: 'maxLength',
		autocomplete: 'autoComplete', inputmode: 'inputMode', colspan: 'colSpan', rowspan: 'rowSpan', crossorigin: 'crossOrigin',
		srcset: 'srcSet', datetime: 'dateTime', enctype: 'encType', novalidate: 'noValidate', autoplay: 'autoPlay',
		playsinline: 'playsInline', allowfullscreen: 'allowFullScreen', frameborder: 'frameBorder', referrerpolicy: 'referrerPolicy',
		fetchpriority: 'fetchPriority', spellcheck: 'spellCheck', contenteditable: 'contentEditable' };

	// HTML attributes -> React props, leaving out anything that would act in the editor
	function toProps( a, tag ) {
		var props = {};
		Object.keys( a || {} ).forEach( function ( k ) {
			var v = a[ k ];
			if ( /^on/i.test( k ) ) return;
			if ( k === 'style' ) { props.style = styleObject( v ); return; }
			if ( k === 'value' ) { props.defaultValue = v; return; }
			if ( k === 'checked' ) { props.defaultChecked = true; return; }
			if ( k === 'href' ) { props.href = tokens( v ); return; }
			props[ RENAME[ k ] || k ] = tokens( v );
		} );
		if ( tag === 'form' ) props.onSubmit = function ( e ) { e.preventDefault(); };
		return props;
	}

	function textOf( html ) {
		var d = document.createElement( 'div' );
		d.innerHTML = html || '';
		return ( d.textContent || '' ).replace( /\s+/g, ' ' ).trim();
	}

	function label( attrs ) {
		var tag = attrs.tag;
		if ( tag === '#sprite' ) return __( 'Line icons (hidden)', 'figleaf' );
		if ( tag === '#text' ) return __( 'Text', 'figleaf' ) + ': ' + textOf( attrs.text ).slice( 0, 40 );
		if ( tag === '#raw' ) {
			var m = /^<([a-z0-9]+)/i.exec( attrs.html || '' );
			return ( m && m[ 1 ] === 'svg' ? __( 'Icon', 'figleaf' ) : __( 'Fixed HTML', 'figleaf' ) ) + ( m ? ' (' + m[ 1 ] + ')' : '' );
		}
		var a = attrs.a || {};
		var cls = ( a[ 'class' ] || '' ).split( /\s+/ )[ 0 ];
		var txt = attrs.text ? textOf( attrs.text ).slice( 0, 40 ) : '';
		var name = { a: 'Link', p: 'Paragraph', h1: 'Heading 1', h2: 'Heading 2', h3: 'Heading 3', h4: 'Heading 4', img: 'Image',
			li: 'List item', ul: 'List', ol: 'List', section: 'Section', button: 'Button', span: 'Text' }[ tag ] || tag;
		if ( tag === 'img' && a.alt ) txt = a.alt;
		return name + ( cls ? ' .' + cls : '' ) + ( txt ? ': ' + txt : '' );
	}

	var FIELDS = [ 'href', 'src', 'alt', 'title', 'aria-label', 'placeholder', 'target', 'rel', 'id' ];

	function Inspector( props ) {
		var attrs = props.attributes;
		var a = attrs.a || {};
		var set = function ( k, v ) {
			var next = Object.assign( {}, a );
			if ( v === '' && k !== 'alt' ) delete next[ k ]; else next[ k ] = v;
			props.setAttributes( { a: next } );
		};
		var rows = [];
		if ( attrs.tag === '#raw' ) {
			rows.push( el( c.TextareaControl, { key: 'html', label: __( 'HTML', 'figleaf' ), help: __( 'This piece (often an icon) is kept exactly as written here.', 'figleaf' ), value: attrs.html || '', rows: 8,
				onChange: function ( v ) { props.setAttributes( { html: v } ); } } ) );
		} else if ( attrs.tag !== '#text' ) {
			var keys = FIELDS.filter( function ( k ) { return k in a || ( k === 'href' && attrs.tag === 'a' ) || ( k === 'alt' && attrs.tag === 'img' ); } );
			keys.forEach( function ( k ) {
				rows.push( el( c.TextControl, { key: k, label: { href: __( 'Link address', 'figleaf' ), src: __( 'Image address', 'figleaf' ), alt: __( 'Alternative text', 'figleaf' ), 'aria-label': __( 'Label for screen readers', 'figleaf' ) }[ k ] || k,
					value: a[ k ] || '', onChange: function ( v ) { set( k, v ); } } ) );
			} );
			rows.push( el( c.TextControl, { key: 'class', label: __( 'CSS classes', 'figleaf' ), help: __( 'These set the look. Change them only to switch to another style from the design.', 'figleaf' ), value: a[ 'class' ] || '', onChange: function ( v ) { set( 'class', v ); } } ) );
			if ( typeof attrs.text === 'string' ) {
				rows.push( el( c.TextareaControl, { key: 'text', label: __( 'Content as HTML', 'figleaf' ), value: attrs.text, rows: 4, onChange: function ( v ) { props.setAttributes( { text: v } ); } } ) );
			}
		} else {
			rows.push( el( c.TextareaControl, { key: 'text', label: __( 'Text', 'figleaf' ), value: attrs.text || '', rows: 4, onChange: function ( v ) { props.setAttributes( { text: v } ); } } ) );
		}
		return el( be.InspectorControls, null, el( c.PanelBody, { title: __( 'Element', 'figleaf' ), initialOpen: true }, rows ) );
	}

	function ImageToolbar( props ) {
		var a = props.attributes.a || {};
		if ( ! be.MediaReplaceFlow ) return null;
		return el( be.BlockControls, { group: 'other' }, el( be.MediaReplaceFlow, {
			mediaURL: tokens( a.src ), allowedTypes: [ 'image' ], accept: 'image/*', name: __( 'Replace photo', 'figleaf' ),
			onSelect: function ( media ) {
				var next = Object.assign( {}, a, { src: media.url } );
				if ( media.alt ) next.alt = media.alt;
				delete next.srcset; delete next.sizes;
				props.setAttributes( { a: next } );
			},
			onSelectURL: function ( url ) {
				var next = Object.assign( {}, a, { src: url } );
				delete next.srcset; delete next.sizes;
				props.setAttributes( { a: next } );
			}
		} ) );
	}

	function Edit( props ) {
		var attrs = props.attributes;
		var tag = attrs.tag || 'div';
		var hasInner = wp.data.useSelect( function ( select ) {
			return select( 'core/block-editor' ).getBlockCount( props.clientId ) > 0;
		}, [ props.clientId ] );

		if ( tag === '#text' ) {
			var tp = be.useBlockProps( { className: 'fl-ed-text' } );
			return el( Fragment, null, el( Inspector, props ), el( be.RichText, Object.assign( {}, tp, {
				tagName: 'span', value: attrs.text || '', onChange: function ( v ) { props.setAttributes( { text: v } ); } } ) ) );
		}
		if ( tag === '#sprite' ) {
			return el( 'span', be.useBlockProps( { className: 'fl-ed-raw' } ) );
		}
		if ( tag === '#raw' ) {
			var rp = be.useBlockProps( { className: 'fl-ed-raw', dangerouslySetInnerHTML: { __html: tokens( attrs.html || '' ) } } );
			return el( Fragment, null, el( Inspector, props ), el( 'span', rp ) );
		}

		var base = toProps( attrs.a, tag );
		if ( VOID.indexOf( tag ) > -1 ) {
			var vp = be.useBlockProps( base );
			return el( Fragment, null, el( Inspector, props ), tag === 'img' ? el( ImageToolbar, props ) : null, el( tag, vp ) );
		}
		if ( typeof attrs.text === 'string' && ! hasInner ) {
			var lp = be.useBlockProps( base );
			return el( Fragment, null, el( Inspector, props ), el( be.RichText, Object.assign( {}, lp, {
				tagName: tag, value: attrs.text, onChange: function ( v ) { props.setAttributes( { text: v } ); },
				placeholder: '', withoutInteractiveFormatting: tag === 'a' || tag === 'button'
			} ) ) );
		}
		var bp = be.useBlockProps( base );
		var ip = be.useInnerBlocksProps( bp, { renderAppender: false } );
		return el( Fragment, null, el( Inspector, props ), el( tag, ip ) );
	}

	wp.blocks.registerBlockType( 'figleaf/el', {
		edit: Edit,
		save: function () { return el( be.InnerBlocks.Content ); },
		__experimentalLabel: function ( attrs ) { return label( attrs ); }
	} );
}( window.wp ) );
