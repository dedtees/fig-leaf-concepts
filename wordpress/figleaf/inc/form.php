<?php
/**
 * The quote request and contact form: [figleaf_form].
 *
 * Put it on any page with a Shortcode block, for example
 *   [figleaf_form topic="Boat Insurance" topics="personal" button="Send My Request"]
 *
 * Attributes:
 *   topic    The option picked in the "Insurance type" list when the page opens.
 *   topics   Which list to show: personal, business or contact.
 *   message  Placeholder text in the message box.
 *   button   Text on the send button.
 *
 * Messages are emailed to the address set under Appearance > Fig Leaf Setup
 * (quotes@figleafagency.com unless changed). An SMTP plugin such as WP Mail SMTP
 * makes delivery reliable on most hosts.
 *
 * @package figleaf
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The lists shown in the "Insurance type" / "What it's about" dropdown.
 *
 * @return array<string, string[]>
 */
function figleaf_form_topics() {
	return array(
		'personal' => array( 'Boat Insurance', 'Personal Umbrella Insurance', 'Life Insurance', 'Health Insurance', 'Pet Insurance', 'Auto Insurance', 'Homeowners Insurance', 'Renters Insurance', 'Condo Owners Insurance', 'Something else' ),
		'business' => array( 'Commercial Auto Insurance', 'Workers Comp Insurance', 'General Liability Insurance', 'Commercial Umbrella', 'Employee Benefits', 'Contractors Policies', 'Something else' ),
		'contact'  => array( 'General question', 'A policy I have', 'A claim', 'A new quote', 'Something else' ),
	);
}

/**
 * Where form messages go.
 *
 * @return string
 */
function figleaf_form_recipient() {
	$email = get_option( 'figleaf_form_email', 'quotes@figleafagency.com' );
	return is_email( $email ) ? $email : get_option( 'admin_email' );
}

/**
 * Render the form.
 *
 * @param array $atts Shortcode attributes.
 * @return string
 */
function figleaf_form_shortcode( $atts ) {
	static $count = 0;
	$count++;
	$atts = shortcode_atts(
		array(
			'topic'   => '',
			'topics'  => 'personal',
			'message' => 'Anything else we should know?',
			'button'  => 'Send My Request',
		),
		$atts,
		'figleaf_form'
	);

	$lists   = figleaf_form_topics();
	$options = isset( $lists[ $atts['topics'] ] ) ? $lists[ $atts['topics'] ] : $lists['personal'];
	$label   = 'contact' === $atts['topics'] ? __( 'What it’s about', 'figleaf' ) : __( 'Insurance type', 'figleaf' );
	$id      = 'fl-form-' . $count;
	$status  = isset( $_GET['fl_sent'] ) ? sanitize_key( wp_unslash( $_GET['fl_sent'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	ob_start();
	?>
	<form class="fl-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="<?php echo esc_attr( $id ); ?>">
		<?php if ( 'yes' === $status ) : ?>
			<p class="fl-form__status is-ok" role="status"><?php esc_html_e( 'Thank you. Your message is on its way and an agent will get back to you, usually the same business day.', 'figleaf' ); ?></p>
		<?php elseif ( 'no' === $status ) : ?>
			<p class="fl-form__status is-error" role="alert"><?php esc_html_e( 'Sorry, that didn’t send. Please check the fields and try again, or call us at (908) 862-3447.', 'figleaf' ); ?></p>
		<?php endif; ?>
		<input type="hidden" name="action" value="figleaf_form">
		<input type="hidden" name="fl_page" value="<?php echo esc_url( get_permalink() ); ?>">
		<input type="hidden" name="fl_anchor" value="<?php echo esc_attr( $id ); ?>">
		<input type="hidden" name="fl_kind" value="<?php echo esc_attr( $atts['topics'] ); ?>">
		<?php wp_nonce_field( 'figleaf_form', 'fl_nonce' ); ?>
		<div class="fl-form__grid">
			<p class="fl-field"><label for="<?php echo esc_attr( $id ); ?>-name"><?php esc_html_e( 'Full name', 'figleaf' ); ?></label>
				<input id="<?php echo esc_attr( $id ); ?>-name" name="fl_name" type="text" autocomplete="name" required></p>
			<p class="fl-field"><label for="<?php echo esc_attr( $id ); ?>-type"><?php echo esc_html( $label ); ?></label>
				<select id="<?php echo esc_attr( $id ); ?>-type" name="fl_type" data-fl-type>
					<?php foreach ( $options as $option ) : ?>
						<option <?php selected( $option, $atts['topic'] ); ?>><?php echo esc_html( $option ); ?></option>
					<?php endforeach; ?>
				</select></p>
			<p class="fl-field"><label for="<?php echo esc_attr( $id ); ?>-email"><?php esc_html_e( 'Email', 'figleaf' ); ?></label>
				<input id="<?php echo esc_attr( $id ); ?>-email" name="fl_email" type="email" autocomplete="email" required></p>
			<p class="fl-field"><label for="<?php echo esc_attr( $id ); ?>-phone"><?php esc_html_e( 'Phone', 'figleaf' ); ?></label>
				<input id="<?php echo esc_attr( $id ); ?>-phone" name="fl_phone" type="tel" autocomplete="tel" required></p>
			<?php if ( in_array( 'Boat Insurance', $options, true ) ) : ?>
			<fieldset class="fl-field fl-field--wide fl-form__boat" data-fl-boat <?php echo 'Boat Insurance' === $atts['topic'] ? '' : 'hidden'; ?>>
				<legend><?php esc_html_e( 'Your boat', 'figleaf' ); ?></legend>
				<label><?php esc_html_e( 'Year', 'figleaf' ); ?> <input name="fl_boat_year" type="text" inputmode="numeric" maxlength="4"></label>
				<label><?php esc_html_e( 'Make', 'figleaf' ); ?> <input name="fl_boat_make" type="text"></label>
				<label><?php esc_html_e( 'Model', 'figleaf' ); ?> <input name="fl_boat_model" type="text"></label>
			</fieldset>
			<?php endif; ?>
			<p class="fl-field fl-field--wide"><label for="<?php echo esc_attr( $id ); ?>-message"><?php esc_html_e( 'Message', 'figleaf' ); ?></label>
				<textarea id="<?php echo esc_attr( $id ); ?>-message" name="fl_message" rows="4" placeholder="<?php echo esc_attr( $atts['message'] ); ?>"></textarea></p>
		</div>
		<p class="fl-form__trap" aria-hidden="true"><label><?php esc_html_e( 'Leave this empty', 'figleaf' ); ?> <input name="fl_website" type="text" tabindex="-1" autocomplete="off"></label></p>
		<p class="fl-form__foot"><button class="wp-element-button" type="submit"><?php echo esc_html( $atts['button'] ); ?></button></p>
	</form>
	<?php
	return ob_get_clean();
}
add_shortcode( 'figleaf_form', 'figleaf_form_shortcode' );

/**
 * Handle a submitted form: check it, email it, send the visitor back.
 */
function figleaf_form_submit() {
	$back = isset( $_POST['fl_page'] ) ? esc_url_raw( wp_unslash( $_POST['fl_page'] ) ) : home_url( '/' );
	$back = wp_validate_redirect( $back, home_url( '/' ) );
	$hash = '#' . ( isset( $_POST['fl_anchor'] ) ? sanitize_key( wp_unslash( $_POST['fl_anchor'] ) ) : 'quote' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

	$ok = isset( $_POST['fl_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['fl_nonce'] ) ), 'figleaf_form' );

	// Spam trap: real visitors never fill this in. Pretend it worked.
	if ( ! empty( $_POST['fl_website'] ) ) {
		wp_safe_redirect( add_query_arg( 'fl_sent', 'yes', $back ) . $hash );
		exit;
	}

	$field = function ( $key ) {
		return isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	};
	$name    = $field( 'fl_name' );
	$email   = sanitize_email( $field( 'fl_email' ) );
	$phone   = $field( 'fl_phone' );
	$type    = $field( 'fl_type' );
	$kind    = $field( 'fl_kind' );
	$message = isset( $_POST['fl_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['fl_message'] ) ) : '';

	if ( ! $ok || '' === $name || ! is_email( $email ) || '' === $phone ) {
		wp_safe_redirect( add_query_arg( 'fl_sent', 'no', $back ) . $hash );
		exit;
	}

	$lines = array(
		'Name: ' . $name,
		'Email: ' . $email,
		'Phone: ' . $phone,
		( 'contact' === $kind ? 'About: ' : 'Insurance type: ' ) . $type,
	);
	if ( 'Boat Insurance' === $type ) {
		$lines[] = 'Boat: ' . trim( $field( 'fl_boat_year' ) . ' ' . $field( 'fl_boat_make' ) . ' ' . $field( 'fl_boat_model' ) );
	}
	$lines[] = '';
	$lines[] = $message ? $message : '(no message)';
	$lines[] = '';
	$lines[] = 'Sent from ' . $back;

	$subject = 'contact' === $kind
		? sprintf( 'Message from the website: %s', $type )
		: sprintf( '%s quote request: %s', $type, $name );

	$sent = wp_mail(
		figleaf_form_recipient(),
		$subject,
		implode( "\n", $lines ),
		array( 'Reply-To: ' . $name . ' <' . $email . '>' )
	);

	wp_safe_redirect( add_query_arg( 'fl_sent', $sent ? 'yes' : 'no', $back ) . $hash );
	exit;
}
add_action( 'admin_post_nopriv_figleaf_form', 'figleaf_form_submit' );
add_action( 'admin_post_figleaf_form', 'figleaf_form_submit' );
