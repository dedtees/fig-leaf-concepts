<?php
/*
 * Local stand-in for staging: renders build/specs (header, home, footer)
 * with the markup Beaver Builder 2.12 + Themer + bb-theme produce on
 * staging2, so the child theme CSS/JS can be compared with the approved
 * reference before Eric reruns the build.
 * Usage: php render.php > /tmp/mock/home.html
 */
define( 'ABSPATH', '/tmp/' );
define( 'FLS_DIR', '/home/user/fig-leaf-concepts/wordpress/figleaf-site/' );
define( 'FLB_DIR', '/home/user/fig-leaf-concepts/wordpress/figleaf-build/' );
define( 'CHILD', '/home/user/fig-leaf-concepts/wordpress/figleaf-bb-child/' );
foreach ( array( 'add_action', 'add_shortcode', 'register_setting', 'add_filter' ) as $f ) {
	eval( "function $f(){}" );
}
function get_option( $k, $d = false ) { return $d; }
function wp_parse_args( $a, $d ) { return array_merge( $d, (array) $a ); }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_url( $s, $p = null ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_url_raw( $s ) { return $s; }
function wp_kses_post( $s ) { return $s; }
function antispambot( $s ) { return $s; }
function wp_date( $f ) { return date( $f ); }
function home_url( $p = '/' ) { return 'https://staging.test' . $p; }
function get_stylesheet_directory_uri() { return 'http://127.0.0.1:8765' . rtrim( CHILD, '/' ); }
function wp_json_encode( $d ) { return json_encode( $d ); }
function is_admin() { return false; }
function is_user_logged_in() { return false; }
function current_user_can( $c ) { return false; }
function wp_list_pluck( $l, $f ) { return array_column( $l, $f ); }
function sanitize_key( $s ) { return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', $s ) ); }
function shortcode_atts( $d, $a, $t = "" ) { return array_merge( $d, array_intersect_key( (array) $a, $d ) ); }
function do_shortcode( $t ) { return do_sc( $t ); }
function shortcode_parse_atts( $t ) {
	preg_match_all( '/(\w+)="([^"]*)"/', $t, $m, PREG_SET_ORDER );
	$o = array();
	foreach ( $m as $x ) { $o[ $x[1] ] = $x[2]; }
	return $o;
}
require FLS_DIR . 'includes/class-fls-office.php';

function do_sc( $t ) {
	$t = preg_replace_callback(
		'/\[figleaf_link([^\]]*)\](.*?)\[\/figleaf_link\]/s',
		function ( $m ) { return FLS_Office::shortcode_link( shortcode_parse_atts( $m[1] ), $m[2] ); },
		$t
	);
	return preg_replace_callback(
		'/\[figleaf_(\w+)([^\]]*)\]/',
		function ( $m ) { return call_user_func( array( 'FLS_Office', 'shortcode_' . $m[1] ), shortcode_parse_atts( $m[2] ) ); },
		$t
	);
}

$IMAGES = json_decode( file_get_contents( FLB_DIR . 'build/specs/images.json' ), true );
$MENUS  = json_decode( file_get_contents( FLB_DIR . 'build/specs/menus.json' ), true );
$ATT    = array(); // id => key
$i      = 700;
foreach ( $IMAGES as $k => $v ) { $ATT[ ++$i ] = $k; $IMAGES[ $k ]['id'] = $i; }
function img_url( $k ) {
	global $IMAGES;
	$v = $IMAGES[ $k ];
	return isset( $v['file'] ) ? 'http://127.0.0.1:8765' . FLB_DIR . 'build/images/' . $v['file'] : $v['url'];
}
function get_post_meta( $id, $k, $s = false ) { global $ATT, $IMAGES; return $IMAGES[ $ATT[ $id ] ]['alt'] ?? ''; }
function wp_get_attachment_image( $id, $size, $icon, $attr ) {
	global $ATT;
	$a = '';
	foreach ( $attr as $k => $v ) { $a .= ' ' . $k . '="' . esc_attr( $v ) . '"'; }
	return '<img src="' . img_url( $ATT[ $id ] ) . '" alt="' . esc_attr( get_post_meta( $id, '' ) ) . '"' . $a . '>';
}
function resolve( $v ) {
	global $IMAGES;
	if ( is_array( $v ) ) {
		$o = array_map( 'resolve', $v );
		$assoc = array() !== $v && array_keys( $v ) !== range( 0, count( $v ) - 1 );
		return $assoc ? (object) $o : $o;
	}
	if ( ! is_string( $v ) ) { return $v; }
	if ( preg_match( '/^\{\{image:([\w-]+)\}\}$/', $v, $m ) ) { return (string) $IMAGES[ $m[1] ]['id']; }
	if ( preg_match( '/^\{\{image_url:([\w-]+)\}\}$/', $v, $m ) ) { return img_url( $m[1] ); }
	if ( preg_match( '/^\{\{menu:([\w-]+)\}\}$/', $v, $m ) ) { return $m[1]; }
	$v = preg_replace_callback( '/\{\{asset:([^}]*)\}\}/', fn( $m ) => get_stylesheet_directory_uri() . '/' . $m[1], $v );
	return preg_replace_callback( '/\{\{url:([^}]*)\}\}/', fn( $m ) => home_url( $m[1] ), $v );
}

$NODE = 0;
function nid() { global $NODE; return 'n' . str_pad( base_convert( ++$NODE, 10, 36 ), 11, '0', STR_PAD_LEFT ); }
$NODECSS = array();

function menu_items( $items, $depth = 0 ) {
	static $mid = 800;
	$h = '';
	foreach ( $items as $it ) {
		$id  = ++$mid;
		$sub = ! empty( $it['children'] );
		$cls = trim( ( ! empty( $it['label'] ) ? 'fls-menu-label ' : '' ) . ( isset( $it['class'] ) ? $it['class'] . ' ' : '' ) . 'menu-item menu-item-type-custom menu-item-object-custom' . ( $sub ? ' menu-item-has-children fl-has-submenu' : '' ) );
		$url = ! empty( $it['label'] ) ? '' : home_url( $it['url'] ?? '/' );
		$a   = '<a href="' . esc_url( $url ) . '">' . esc_html( $it['title'] ) . '</a>';
		$h  .= '<li id="menu-item-' . $id . '" class="' . $cls . '">';
		if ( $sub ) {
			$h .= '<div class="fl-has-submenu-container">' . $a . '<span class="fl-menu-toggle fl-content-ui-button" aria-label="' . esc_attr( $it['title'] ) . ' submenu toggle" role="button" tabindex="0" aria-controls="sub-menu-' . $id . '" aria-expanded="false"></span></div><ul id="sub-menu-' . $id . '" class="sub-menu">' . menu_items( $it['children'], $depth + 1 ) . '</ul>';
		} else {
			$h .= $a;
		}
		$h .= '</li>';
	}
	return $h;
}

function menu_css( $n, $s ) {
	global $NODECSS;
	$bp = 'medium-mobile' === ( $s->mobile_breakpoint ?? 'mobile' ) ? 992 : 768;
	$c  = ".fl-node-$n .fl-menu .sub-menu{background-color:#fff;box-shadow:0 1px 20px rgba(0,0,0,.1)}
.fl-node-$n .fl-menu .fl-menu-toggle:before{content:'';position:absolute;right:50%;top:50%;z-index:1;display:block;width:9px;height:9px;margin:-5px -5px 0 0;border-right:2px solid;border-bottom:2px solid;transform-origin:right bottom;transform:translateX(-5px) rotate(45deg)}
.fl-node-$n .fl-menu-horizontal.fl-toggle-arrows .fl-has-submenu-container a{padding-right:28px}
.fl-node-$n .fl-menu-horizontal.fl-toggle-arrows .fl-menu-toggle,.fl-node-$n .fl-menu-vertical.fl-toggle-arrows .fl-menu-toggle{width:28px}
.fl-node-$n .fl-menu li{border-top:1px solid transparent}.fl-node-$n .fl-menu li:first-child{border-top:none}
.fl-node-$n .menu .fl-has-submenu .sub-menu{display:none}
@media(max-width:{$bp}px){" . ( 'hamburger' === ( $s->mobile_toggle ?? '' ) ? ".fl-node-$n .fl-menu ul.menu{display:none;float:none}" : '' ) . ".fl-node-$n .fl-menu .sub-menu{box-shadow:none;background-color:transparent}.fl-node-$n .menu li.fl-has-submenu ul.sub-menu{padding-left:15px}.fl-node-$n .fl-menu:not(.no-hover) .fl-has-submenu:hover>.sub-menu{display:block!important}}
@media(min-width:" . ( $bp + 1 ) . "px){" . ( 'horizontal' === $s->menu_layout ? ".fl-node-$n .fl-menu .menu>li{display:inline-block}.fl-node-$n .menu .fl-has-submenu .sub-menu{position:absolute;top:100%;left:0;z-index:10;visibility:hidden;opacity:0;text-align:left}" : ".fl-node-$n .menu .fl-has-submenu .sub-menu{position:absolute;top:0;left:100%;z-index:10;visibility:hidden;opacity:0}.fl-node-$n .fl-menu .fl-menu-toggle{display:none}" ) . ".fl-node-$n .fl-menu .fl-has-submenu:hover>.sub-menu,.fl-node-$n .fl-menu .fl-has-submenu.focus>.sub-menu{display:block;visibility:visible;opacity:1}.fl-node-$n ul.sub-menu{padding:0}.fl-node-$n .fl-menu .fl-menu-mobile-toggle{display:none}}
.fl-node-$n .fl-menu .fl-menu-mobile-toggle{font-size:16px;text-transform:none;padding:14px;border-color:rgba(0,0,0,.1)}
.fl-node-$n .fl-menu .menu,.fl-node-$n .fl-menu .menu>li,.fl-node-$n .fl-menu .menu .sub-menu>li{font-size:16px;line-height:1}";
	$al = $s->menu_align ?? 'left';
	if ( 'right' === $al ) { $c .= ".fl-node-$n .fl-menu{text-align:right}.fl-node-$n .fl-menu .menu{justify-content:right}.fl-node-$n .fl-menu .fl-menu-mobile-toggle{float:right}@media(max-width:1200px){.fl-node-$n .fl-menu .fl-menu-mobile-toggle{float:none}}"; }
	$NODECSS[] = $c;
}

function module( $m ) {
	global $MENUS;
	$n    = nid();
	$type = $m['type'];
	$s    = resolve( $m['settings'] );
	$cls  = trim( 'fl-module fl-module-' . $type . ' fl-node-' . $n . ' ' . ( $s->class ?? '' ) );
	$o    = '<div class="' . esc_attr( $cls ) . '" data-node="' . $n . '"><div class="fl-module-content fl-node-content">';
	switch ( $type ) {
		case 'rich-text':
			$o .= '<div class="fl-rich-text">' . do_sc( $s->text ) . '</div>';
			break;
		case 'heading':
			$o .= '<' . $s->tag . ' class="fl-heading"><span class="fl-heading-text">' . esc_html( $s->heading ) . '</span></' . $s->tag . '>';
			break;
		case 'photo':
			if ( 'url' === ( $s->photo_source ?? '' ) ) {
				$src = $s->photo_url; $alt = ''; $ext = pathinfo( parse_url( $src, PHP_URL_PATH ), PATHINFO_EXTENSION );
				$img = '<img loading="lazy" decoding="async" class="fl-photo-img" src="' . esc_url( $src ) . '" alt="' . esc_attr( $alt ) . '" itemprop="image">';
			} else {
				global $ATT, $IMAGES;
				$k = $ATT[ (int) $s->photo ]; $ext = pathinfo( $IMAGES[ $k ]['file'] ?? $IMAGES[ $k ]['url'], PATHINFO_EXTENSION );
				$dim = isset( $IMAGES[ $k ]['file'] ) ? getimagesize( FLB_DIR . 'build/images/' . $IMAGES[ $k ]['file'] ) : false;
				$img = '<img loading="lazy" decoding="async" class="fl-photo-img wp-image-' . (int) $s->photo . ' size-full" src="' . esc_url( img_url( $k ) ) . '" alt="' . esc_attr( $IMAGES[ $k ]['alt'] ?? '' ) . '"' . ( $dim ? ' height="' . $dim[1] . '" width="' . $dim[0] . '"' : '' ) . ' itemprop="image">';
			}
			if ( ! empty( $s->link_url ) && 'url' === ( $s->link_type ?? '' ) ) {
				$img = '<a href="' . esc_url( $s->link_url ) . '" target="_self" itemprop="url">' . $img . '</a>';
			}
			$align = $s->align ?? 'center';
			$o .= '<div role="figure" class="fl-photo fl-photo-align-' . $align . '" itemscope itemtype="https://schema.org/ImageObject"><div class="fl-photo-content fl-photo-img-' . $ext . '">' . $img . '</div>';
			if ( ! empty( $s->show_caption ) && 'below' === $s->show_caption ) {
				$o .= '<div class="fl-photo-caption fl-photo-caption-below" itemprop="caption">' . esc_html( $s->caption ?? '' ) . '</div>';
			}
			$o .= '</div>';
			break;
		case 'button':
			$o .= '<div class="fl-button-wrap fl-button-width-auto fl-button-left"><a href="' . esc_url( $s->link ) . '" target="_self" class="fl-button"><span class="fl-button-text">' . esc_html( $s->text ) . '</span></a></div>';
			break;
		case 'numbers':
			$o .= '<div class="fl-number fl-number-default"><div class="fl-number-text"><div class="fl-number-string"><span class="fl-number-int" data-start-number="0" data-number="' . esc_attr( $s->number ) . '" data-total="100">' . esc_html( number_format( (float) $s->number ) ) . '</span>' . esc_html( $s->number_suffix ?? '' ) . '</div> <span class="fl-number-after-text">' . esc_html( $s->after_number_text ) . '</span></div></div>';
			break;
		case 'menu':
			$lay = $s->menu_layout;
			$tog = $s->mobile_toggle ?? 'none';
			$bp  = 'medium-mobile' === ( $s->mobile_breakpoint ?? '' ) ? 'medium-mobile' : 'mobile';
			$o  .= '<div class="fl-menu' . ( 'hamburger' === $tog ? ' fl-menu-responsive-toggle-' . $bp : '' ) . '">';
			if ( 'hamburger' === $tog ) {
				$o .= '<button class="fl-menu-mobile-toggle hamburger fl-content-ui-button" aria-haspopup="menu" aria-label="Menu" aria-controls="menu-' . $s->menu . '"><span class="fl-menu-icon svg-container"><svg version="1.1" class="hamburger-menu" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><rect class="fl-hamburger-menu-top" width="512" height="102"/><rect class="fl-hamburger-menu-middle" y="205" width="512" height="102"/><rect class="fl-hamburger-menu-bottom" y="410" width="512" height="102"/></svg></span></button>';
			}
			$o .= '<div class="fl-clear"></div><nav aria-label="Navigation Menu" itemscope="itemscope" itemtype="https://schema.org/SiteNavigationElement"><ul id="menu-' . $s->menu . '" class="menu fl-menu-' . $lay . ' fl-toggle-' . ( 'horizontal' === $lay ? 'arrows' : 'none' ) . '">' . menu_items( $MENUS[ $s->menu ]['items'] ) . '</ul></nav></div>';
			menu_css( $n, $s );
			break;
		case 'figleaf-office-status':
			$settings = $s;
			ob_start();
			include FLS_DIR . 'modules/figleaf-office-status/includes/frontend.php';
			$o .= ob_get_clean();
			break;
		case 'figleaf-hero-rotator':
			// the real module class, with Beaver Builder stubbed, so a renamed
			// or missing class fails here as it would on the site
			if ( ! class_exists( 'FLBuilderModule' ) ) {
				eval( 'class FLBuilderModule { public $node; public function __construct( $a = array() ) {} } class FLBuilder { public static function register_module( $c, $f ) {} public static function register_settings_form( $i, $f ) {} }' );
			}
			if ( ! defined( 'FLS_URL' ) ) {
				define( 'FLS_URL', 'http://127.0.0.1:8765' . FLS_DIR );
			}
			if ( ! function_exists( '__' ) ) {
				function __( $t, $d = '' ) { return $t; }
			}
			require_once FLS_DIR . 'modules/figleaf-hero-rotator/figleaf-hero-rotator.php';
			$module       = new FLS_Hero_Rotator_Module();
			$module->node = $n;
			$settings     = $s;
			ob_start();
			include FLS_DIR . 'modules/figleaf-hero-rotator/includes/frontend.php';
			$o .= ob_get_clean();
			break;
	}
	return $o . '</div></div>';
}

function rows( $file ) {
	global $NODECSS;
	$spec = json_decode( file_get_contents( FLB_DIR . 'build/specs/' . $file . '.json' ), true );
	$h    = '';
	foreach ( $spec['rows'] as $r ) {
		$s  = $r['settings'];
		$n  = nid();
		$fw = ( $s['width'] ?? 'fixed' ) === 'full' ? 'fl-row-full-width' : 'fl-row-fixed-width';
		$cw = ( $s['content_width'] ?? 'fixed' ) === 'full' ? 'fl-row-full-width' : 'fl-row-fixed-width';
		$h .= '<div' . ( ! empty( $s['id'] ) ? ' id="' . esc_attr( $s['id'] ) . '"' : '' ) . ' class="fl-row ' . $fw . ' fl-row-bg-none fl-node-' . $n . ' fl-row-default-height fl-row-align-center ' . esc_attr( $s['class'] ?? '' ) . '" data-node="' . $n . '"><div class="fl-row-content-wrap"><div class="fl-row-content ' . $cw . ' fl-node-content">';
		foreach ( $r['groups'] as $g ) {
			$gn  = nid();
			$def = floor( 10000 / count( $g ) ) / 100;
			$h  .= '<div class="fl-col-group fl-node-' . $gn . '" data-node="' . $gn . '">';
			foreach ( $g as $c ) {
				$cn   = nid();
				$size = isset( $c['size'] ) ? (float) $c['size'] : $def;
				$NODECSS[] = ".fl-node-$cn{width:{$size}%}";
				$h .= '<div class="fl-col fl-node-' . $cn . ' fl-col-bg-none' . ( $size <= 50 ? ' fl-col-small' : '' ) . ' ' . esc_attr( $c['settings']['class'] ?? '' ) . '" data-node="' . $cn . '"><div class="fl-col-content fl-node-content">';
				foreach ( $c['modules'] ?? array() as $m ) { $h .= module( $m ); }
				$h .= '</div></div>';
			}
			$h .= '</div>';
		}
		$h .= '</div></div></div>';
	}
	return $h;
}

$header = rows( 'header' );
$home   = rows( 'home' );
$footer = rows( 'footer' );
$H      = FLS_DIR . 'modules/figleaf-hero-rotator/';
$O      = FLS_DIR . 'modules/figleaf-office-status/';
$css    = array( '/tmp/mock/bb-core.css', CHILD . 'css/fonts.css', $O . 'css/frontend.css', $H . 'css/frontend.css' );
foreach ( array( 'site.css', 'home.css' ) as $f ) { if ( is_file( CHILD . 'css/' . $f ) ) { $css[] = CHILD . 'css/' . $f; } }
?><!DOCTYPE html>
<html lang="en-US">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Home – The Fig Leaf Agency</title>
<?php foreach ( $css as $c ) : ?><link rel="stylesheet" href="http://127.0.0.1:8765<?php echo $c; ?>">
<?php endforeach; ?>
<style id="fl-builder-layout-css"><?php echo implode( "\n", $NODECSS ); ?></style>
<script>window.FIG_LEAF_OFFICE = <?php echo json_encode( FLS_Office::js_config() ); ?>;</script>
</head>
<body class="home wp-singular page-template-default page page-id-809 wp-theme-bb-theme wp-child-theme-figleaf-bb-child fl-builder fl-builder-2-12 fl-themer-1-5 fl-theme-1-8 fl-no-js fl-theme-builder-header fl-theme-builder-footer fl-framework-base-4 fl-preset-default fl-full-width fl-search-active" itemscope itemtype="https://schema.org/WebPage">
<a aria-label="Skip to content" class="fl-screen-reader-text" href="#fl-main-content">Skip to content</a>
<div class="fl-page">
<header class="fl-builder-content fl-builder-content-812 fl-builder-global-templates-locked" data-post-id="812" data-type="header" data-sticky="0" data-sticky-on="" data-sticky-breakpoint="medium" data-shrink="0" data-overlay="0" data-overlay-bg="transparent" data-shrink-image-height="50px" role="banner" itemscope="itemscope" itemtype="http://schema.org/WPHeader"><?php echo $header; ?></header>
<div id="fl-main-content" class="fl-page-content" itemprop="mainContentOfPage" role="main">
<div class="fl-content-full container"><div class="row"><div class="fl-content col-md-12"><article class="fl-post post-809 page type-page status-publish hentry" id="fl-post-809" itemscope="itemscope" itemtype="https://schema.org/CreativeWork"><div class="fl-post-content clearfix" itemprop="text"><div class="fl-builder-content fl-builder-content-809 fl-builder-content-primary fl-builder-global-templates-locked" data-post-id="809"><?php echo $home; ?></div></div></article></div></div></div>
</div>
<footer class="fl-builder-content fl-builder-content-813 fl-builder-global-templates-locked" data-post-id="813" data-type="footer" itemscope="itemscope" itemtype="http://schema.org/WPFooter" role="contentinfo"><?php echo $footer; ?></footer>
</div>
<script src="http://127.0.0.1:8765<?php echo $O; ?>js/frontend.js"></script>
<script src="http://127.0.0.1:8765<?php echo $H; ?>js/frontend.js"></script>
<?php if ( is_file( CHILD . 'js/site.js' ) ) : ?><script src="http://127.0.0.1:8765<?php echo CHILD; ?>js/site.js"></script><?php endif; ?>
</body>
</html>
