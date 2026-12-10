<?php
/**
 * Hero output: the approved homepage hero ("We cover your car / home /
 * business / boat" with the stacked photo panels), with the approved class
 * names so the approved styles (css/frontend.css) apply unchanged. Every
 * value comes from the module settings and is escaped.
 *
 * @package FigLeafSite
 *
 * @var FLS_Hero_Rotator_Module $module
 * @var object                  $settings
 */

defined( 'ABSPATH' ) || exit;

// Every item gets every field, so a half-filled item can't cause PHP
// warnings. An item without a headline word is left out until it has one:
// "We cover your" with nothing after it would read as a mistake.
$flt_items = array();
foreach ( is_array( $settings->items ) ? $settings->items : array() as $flt_raw ) {
	if ( ! is_object( $flt_raw ) ) {
		continue;
	}
	foreach ( array( 'word', 'label', 'key', 'photo', 'card_title', 'card_text', 'link_text', 'link' ) as $flt_field ) {
		$flt_raw->$flt_field = isset( $flt_raw->$flt_field ) && is_scalar( $flt_raw->$flt_field ) ? (string) $flt_raw->$flt_field : '';
	}
	if ( '' !== rtrim( trim( $flt_raw->word ), '.' ) ) {
		$flt_items[] = $flt_raw;
	}
}
unset( $flt_raw, $flt_field );
$flt_seconds = is_numeric( $settings->seconds ) ? (float) $settings->seconds : 3.6;
$flt_resume  = is_numeric( $settings->resume_after ) ? (float) $settings->resume_after : 2.5;
$flt_title   = 'hero-title-' . $module->node;
$flt_prefix  = trim( (string) $settings->prefix );
$flt_spoken  = array();
$flt_alts    = array();

foreach ( $flt_items as $flt_i => $flt_item ) {
	$flt_item->key       = FLS_Hero_Rotator_Module::scene_key( $flt_item, $flt_i );
	$flt_word            = rtrim( trim( $flt_item->word ), '.' );
	$flt_spoken[]        = trim( $flt_prefix . ' ' . $flt_word );
	$flt_item->alt       = ! empty( $flt_item->photo ) ? (string) get_post_meta( (int) $flt_item->photo, '_wp_attachment_image_alt', true ) : '';
	$flt_alts[]          = $flt_item->alt;
	$flt_items[ $flt_i ] = $flt_item;
}

// "your car, your home, your business and your boat."
$flt_sentence = $flt_spoken;
if ( count( $flt_sentence ) > 1 ) {
	$flt_last     = array_pop( $flt_sentence );
	$flt_sentence = implode( ', ', $flt_sentence ) . ' and ' . $flt_last . '.';
} elseif ( $flt_sentence ) {
	$flt_sentence = $flt_sentence[0] . '.';
} else {
	$flt_sentence = '';
}
$flt_group_label = $settings->scene_label ? $settings->scene_label : implode( ', ', array_filter( $flt_alts ) );
?>
<section class="hero hero--scene hero--stack" aria-labelledby="<?php echo esc_attr( $flt_title ); ?>">

	<div class="hero__content">
		<h1 class="hero__title" id="<?php echo esc_attr( $flt_title ); ?>">
			<span class="hero__eyebrow"><?php echo esc_html( $settings->lead ); ?></span>
			<span class="scene-line" aria-hidden="true">
				<?php foreach ( $flt_items as $flt_i => $flt_item ) : ?>
					<span class="scene-word<?php echo 0 === $flt_i ? ' is-active' : ''; ?>" data-scene="<?php echo esc_attr( $flt_item->key ); ?>"><?php echo esc_html( $flt_prefix ); ?> <em><?php echo esc_html( $flt_item->word ); ?></em></span>
				<?php endforeach; ?>
			</span>
			<span class="visually-hidden"><?php echo esc_html( $flt_sentence ); ?></span>
		</h1>
		<span class="hero__rule" aria-hidden="true"></span>
		<?php if ( $settings->subhead ) : ?>
			<p class="hero__subhead"><?php echo esc_html( $settings->subhead ); ?></p>
		<?php endif; ?>
		<div class="hero__actions">
			<?php
			// Empty links fall back to Settings > Fig Leaf Office, so the phone
			// number and quote page are kept in one place.
			$flt_office    = class_exists( 'FLS_Office' ) ? FLS_Office::get() : array( 'phone' => '' );
			$flt_cta_link  = $settings->cta_link ? $settings->cta_link : '#get-a-quote';
			$flt_call_text = $settings->call_text ? $settings->call_text : ( $flt_office['phone'] ? 'Call ' . $flt_office['phone'] : '' );
			$flt_call_link = $settings->call_link ? $settings->call_link : '#call';
			?>
			<?php if ( $settings->cta_text ) : ?>
				<a class="hero__cta" href="<?php echo esc_url( $flt_cta_link ); ?>"><?php echo esc_html( $settings->cta_text ); ?></a>
			<?php endif; ?>
			<?php if ( $flt_call_text ) : ?>
				<a class="hero__call" href="<?php echo esc_url( $flt_call_link, array( 'http', 'https', 'tel', 'mailto' ) ); ?>"><?php echo esc_html( $flt_call_text ); ?></a>
			<?php endif; ?>
		</div>
	</div>

	<div class="scene hx hx--panels" data-hx data-count="<?php echo esc_attr( count( $flt_items ) ); ?>"
		data-auto="<?php echo esc_attr( 'no' === $settings->animate ? '0' : '1' ); ?>"
		data-auto-ms="<?php echo esc_attr( (int) round( $flt_seconds * 1000 ) ); ?>"
		data-resume-ms="<?php echo esc_attr( (int) round( $flt_resume * 1000 ) ); ?>"
		role="group" aria-label="<?php echo esc_attr( $flt_group_label ); ?>">
		<?php foreach ( $flt_items as $flt_i => $flt_item ) : ?>
			<?php $flt_body = 'hx-' . $module->node . '-' . $flt_item->key; ?>
			<div class="hx__item<?php echo 0 === $flt_i ? ' is-active' : ''; ?>" data-scene="<?php echo esc_attr( $flt_item->key ); ?>">
				<?php
				if ( ! empty( $flt_item->photo ) ) {
					echo wp_get_attachment_image(
						(int) $flt_item->photo,
						'full',
						false,
						array(
							'class'    => 'hx__img',
							'decoding' => 'async',
							'loading'  => 0 === $flt_i ? 'eager' : 'lazy',
							'sizes'    => '(max-width: 760px) 100vw, 50vw',
						)
					);
				}
				?>
				<span class="hx__tag" aria-hidden="true"><span class="hx__num"><?php echo esc_html( sprintf( '%02d', $flt_i + 1 ) ); ?></span><span class="hx__label"><?php echo esc_html( $flt_item->label ); ?></span></span>
				<button class="hx__hit" type="button" aria-pressed="<?php echo 0 === $flt_i ? 'true' : 'false'; ?>" aria-controls="<?php echo esc_attr( $flt_body ); ?>"><span class="visually-hidden"><?php echo esc_html( $flt_item->card_title ); ?></span></button>
				<div class="hx__body" id="<?php echo esc_attr( $flt_body ); ?>">
					<span class="hx__num" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $flt_i + 1 ) ); ?></span>
					<p class="hx__title"><?php echo esc_html( $flt_item->card_title ); ?></p>
					<p class="hx__text"><?php echo esc_html( $flt_item->card_text ); ?></p>
					<?php if ( ! empty( $flt_item->link ) && ! empty( $flt_item->link_text ) ) : ?>
						<a class="hx__link" href="<?php echo esc_url( $flt_item->link ); ?>"><?php echo esc_html( $flt_item->link_text ); ?> <span aria-hidden="true">&rarr;</span></a>
					<?php elseif ( ! empty( $flt_item->link_text ) ) : ?>
						<?php // No address yet: the text keeps the link's look but goes nowhere. ?>
						<span class="hx__link fls-link-pending"><?php echo esc_html( $flt_item->link_text ); ?> <span aria-hidden="true">&rarr;</span></span>
					<?php endif; ?>
				</div>
				<span class="hx__bar" aria-hidden="true"></span>
			</div>
		<?php endforeach; ?>
	</div>
</section>
