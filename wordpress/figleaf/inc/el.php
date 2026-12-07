<?php
/**
 * The figleaf/el block: one element of the approved design, printed exactly.
 *
 * Attributes (all set by wordpress/build/convert.py from the approved HTML):
 *   tag   Element name, or "#text" for loose text, or "#raw" for a fixed piece (icons).
 *   a     The element's HTML attributes, in order.
 *   bare  Attributes written without a value (data-offsite, required...).
 *   text  Inner HTML of an element that holds only text and inline tags.
 *   html  The whole fixed piece, for "#raw".
 *   lead  Whitespace right after the opening tag; ws: whitespace after the element.
 *
 * Links and asset paths are stored as {{home:/path/}} and {{asset:assets/...}}
 * so the same pages work on any domain or subfolder.
 *
 * @package figleaf
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Replace {{home:...}} and {{asset:...}} with real addresses.
 *
 * @param string $s Text.
 * @return string
 */
function figleaf_tokens( $s ) {
	if ( ! is_string( $s ) || false === strpos( $s, '{{' ) ) {
		return (string) $s;
	}
	return preg_replace_callback(
		'/\{\{(asset|home):([^}]*)\}\}/',
		function ( $m ) {
			return 'asset' === $m[1] ? get_theme_file_uri( 'site/' . $m[2] ) : home_url( $m[2] );
		},
		$s
	);
}

/**
 * Render callback.
 *
 * @param array    $at      Block attributes.
 * @param string   $content Rendered inner blocks.
 * @param WP_Block $block   Block instance.
 * @return string
 */
function figleaf_el_render( $at, $content, $block ) {
	$tag = isset( $at['tag'] ) ? (string) $at['tag'] : 'div';
	$ws  = isset( $at['ws'] ) ? (string) $at['ws'] : '';
	if ( '#text' === $tag ) {
		return figleaf_tokens( isset( $at['text'] ) ? $at['text'] : '' ) . $ws;
	}
	if ( '#sprite' === $tag ) {
		// the line icons the page uses: the page's own set, or the shared one
		$id  = function_exists( 'figleaf_page_id' ) ? figleaf_page_id() : 0;
		$own = $id ? get_post_meta( $id, '_figleaf_sprite', true ) : '';
		return ( $own ? $own : (string) file_get_contents( get_theme_file_path( 'site/sprite.html' ) ) ) . $ws;
	}
	if ( '#raw' === $tag ) {
		return figleaf_tokens( isset( $at['html'] ) ? $at['html'] : '' ) . $ws;
	}
	if ( ! preg_match( '/^[a-zA-Z][a-zA-Z0-9-]*$/', $tag ) ) {
		return '';
	}
	$attrs = isset( $at['a'] ) && is_array( $at['a'] ) ? $at['a'] : array();
	$attrs = apply_filters( 'figleaf_el_attrs', $attrs, $tag, $block );
	$bare  = isset( $at['bare'] ) && is_array( $at['bare'] ) ? $at['bare'] : array();

	$html = '<' . $tag;
	foreach ( $attrs as $k => $v ) {
		if ( ! preg_match( '/^[^\s"\'>\/=]+$/', (string) $k ) ) {
			continue;
		}
		if ( '' === $v && in_array( $k, $bare, true ) ) {
			$html .= ' ' . $k;
			continue;
		}
		$html .= ' ' . $k . '="' . esc_attr( figleaf_tokens( (string) $v ) ) . '"';
	}
	$html .= '>';
	if ( in_array( strtolower( $tag ), array( 'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'source', 'track', 'wbr' ), true ) ) {
		return $html . $ws;
	}
	$inner = ( $block instanceof WP_Block && count( $block->inner_blocks ) ) ? $content : figleaf_tokens( isset( $at['text'] ) ? $at['text'] : '' );
	return $html . ( isset( $at['lead'] ) ? $at['lead'] : '' ) . $inner . '</' . $tag . '>' . $ws;
}

add_action(
	'init',
	function () {
		register_block_type( get_theme_file_path( 'blocks/el' ), array( 'render_callback' => 'figleaf_el_render' ) );
	}
);

/**
 * Whitespace between blocks is not part of the design (each block carries its
 * own), so drop it when blocks are read. Without this, saving a page in the
 * editor would add gaps between elements that sit side by side.
 */
class Figleaf_Block_Parser extends WP_Block_Parser {
	/**
	 * Parse, then tidy.
	 *
	 * @param string $document Post content.
	 * @return array
	 */
	public function parse( $document ) {
		return self::tidy( parent::parse( $document ) );
	}

	/**
	 * Remove whitespace-only chunks inside figleaf/el blocks.
	 *
	 * @param array $blocks Parsed blocks.
	 * @return array
	 */
	public static function tidy( $blocks ) {
		foreach ( $blocks as $i => $b ) {
			if ( ! empty( $b['innerBlocks'] ) ) {
				$blocks[ $i ]['innerBlocks'] = self::tidy( $b['innerBlocks'] );
			}
			if ( isset( $b['blockName'] ) && 'figleaf/el' === $b['blockName'] && ! empty( $b['innerContent'] ) ) {
				foreach ( $b['innerContent'] as $j => $chunk ) {
					if ( is_string( $chunk ) && '' === trim( $chunk ) ) {
						$blocks[ $i ]['innerContent'][ $j ] = '';
					}
				}
				if ( '' === trim( (string) $b['innerHTML'] ) ) {
					$blocks[ $i ]['innerHTML'] = '';
				}
			}
		}
		return $blocks;
	}
}
add_filter(
	'block_parser_class',
	function () {
		return 'Figleaf_Block_Parser';
	}
);
