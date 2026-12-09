<?php
/**
 * Hero rotator output. Every value is escaped.
 *
 * @package FigLeafSite
 *
 * @var FLT_Hero_Rotator_Module $module
 * @var object                  $settings
 */

defined( 'ABSPATH' ) || exit;

$flt_items   = is_array( $settings->items ) ? array_values( array_filter( $settings->items, 'is_object' ) ) : array();
$flt_seconds = is_numeric( $settings->seconds ) ? (float) $settings->seconds : 3.6;
$flt_resume  = is_numeric( $settings->resume_after ) ? (float) $settings->resume_after : 2.5;
$flt_words   = wp_list_pluck( $flt_items, 'word' );
$flt_title   = 'fltc-' . $module->node;
?>
<section class="flt-hero" aria-labelledby="<?php echo esc_attr( $flt_title ); ?>"
	data-auto="<?php echo esc_attr( 'no' === $settings->animate ? '0' : '1' ); ?>"
	data-ms="<?php echo esc_attr( (int) round( $flt_seconds * 1000 ) ); ?>"
	data-resume="<?php echo esc_attr( (int) round( $flt_resume * 1000 ) ); ?>">
	<div class="flt-hero__content">
		<h1 class="flt-hero__title" id="<?php echo esc_attr( $flt_title ); ?>">
			<span class="flt-hero__lead"><?php echo esc_html( $settings->lead ); ?></span>
			<span class="flt-hero__line" aria-hidden="true">
				<?php foreach ( $flt_items as $flt_i => $flt_item ) : ?>
					<span class="flt-hero__word<?php echo 0 === $flt_i ? ' is-active' : ''; ?>"><?php echo esc_html( $settings->prefix ); ?> <em><?php echo esc_html( $flt_item->word ); ?></em></span>
				<?php endforeach; ?>
			</span>
			<span class="screen-reader-text"><?php echo esc_html( $settings->prefix . ' ' . implode( ', ', $flt_words ) ); ?></span>
		</h1>
		<span class="flt-hero__rule" aria-hidden="true"></span>
		<?php if ( $settings->subhead ) : ?>
			<p class="flt-hero__subhead"><?php echo esc_html( $settings->subhead ); ?></p>
		<?php endif; ?>
		<p class="flt-hero__actions">
			<?php if ( $settings->cta_text && $settings->cta_link ) : ?>
				<a class="flt-hero__cta" href="<?php echo esc_url( $settings->cta_link ); ?>"><?php echo esc_html( $settings->cta_text ); ?></a>
			<?php endif; ?>
			<?php if ( $settings->call_text && $settings->call_link ) : ?>
				<a class="flt-hero__call" href="<?php echo esc_url( $settings->call_link, array( 'http', 'https', 'tel', 'mailto' ) ); ?>"><?php echo esc_html( $settings->call_text ); ?></a>
			<?php endif; ?>
		</p>
	</div>
	<div class="flt-hero__panels" role="group" aria-label="<?php echo esc_attr( implode( ', ', wp_list_pluck( $flt_items, 'card_title' ) ) ); ?>">
		<?php foreach ( $flt_items as $flt_i => $flt_item ) : ?>
			<div class="flt-hero__item<?php echo 0 === $flt_i ? ' is-active' : ''; ?>">
				<?php
				if ( ! empty( $flt_item->photo ) ) {
					echo wp_get_attachment_image( (int) $flt_item->photo, 'large', false, array( 'class' => 'flt-hero__img' ) );
				}
				?>
				<button type="button" class="flt-hero__hit" aria-pressed="<?php echo 0 === $flt_i ? 'true' : 'false'; ?>">
					<span class="flt-hero__num"><?php echo esc_html( sprintf( '%02d', $flt_i + 1 ) ); ?></span>
					<span class="flt-hero__label"><?php echo esc_html( $flt_item->label ); ?></span>
				</button>
				<div class="flt-hero__card">
					<p class="flt-hero__card-title"><?php echo esc_html( $flt_item->card_title ); ?></p>
					<p class="flt-hero__card-text"><?php echo esc_html( $flt_item->card_text ); ?></p>
					<?php if ( ! empty( $flt_item->link ) && ! empty( $flt_item->link_text ) ) : ?>
						<a class="flt-hero__card-link" href="<?php echo esc_url( $flt_item->link ); ?>"><?php echo esc_html( $flt_item->link_text ); ?> <span aria-hidden="true">&rarr;</span></a>
					<?php endif; ?>
				</div>
			</div>
		<?php endforeach; ?>
	</div>
</section>
