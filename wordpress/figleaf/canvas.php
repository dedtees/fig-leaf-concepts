<?php
/**
 * The page shell: WordPress's own block-theme shell (template-canvas.php),
 * without the extra <div class="wp-site-blocks"> around the page, so the
 * page's HTML is the approved site's HTML.
 *
 * @package figleaf
 */

$figleaf_html = get_the_block_template_html();
$figleaf_html = trim( $figleaf_html );
if ( 0 === strpos( $figleaf_html, '<div class="wp-site-blocks">' ) && '</div>' === substr( $figleaf_html, -6 ) ) {
	$figleaf_html = substr( $figleaf_html, strlen( '<div class="wp-site-blocks">' ), -6 );
}
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<?php echo $figleaf_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
<?php wp_footer(); ?>
</body>
</html>
