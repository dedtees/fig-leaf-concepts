<?php
/**
 * Office status output: an empty bar that js/frontend.js fills from the
 * office settings. Without JavaScript the office phone number and hours show.
 *
 * @package FigLeafSite
 *
 * @var object $settings
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="fls-office<?php echo 'no' === $settings->show_bell ? ' fls-office--no-bell' : ''; ?>">
	<div class="fls-office__bar"><noscript><?php echo FLS_Office::shortcode_phone(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the shortcode. ?> · <?php echo esc_html( FLS_Office::hours_text() ); ?></noscript></div>
</div>
