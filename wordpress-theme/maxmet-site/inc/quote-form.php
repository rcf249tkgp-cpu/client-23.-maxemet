<?php
/**
 * Quote form ("Begär offert" / "Pyydä tarjous").
 *
 * The form posts to admin-ajax.php (action=maxmet_quote). The request is emailed with
 * WordPress's own wp_mail() to the address set in Appearance → Customize → Maxmet: Quote form,
 * with the visitor's email as Reply-To. Answers JSON, which js/main.js turns into the same
 * success / error messages as before.
 *
 * Spam: the hidden "_gotcha" field (honeypot) must be empty. Bots that fill it get a normal
 * "success" answer, but nothing is sent.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_ajax_maxmet_quote', 'maxmet_handle_quote' );
add_action( 'wp_ajax_nopriv_maxmet_quote', 'maxmet_handle_quote' );

/** Where quote requests go. */
function maxmet_quote_recipient() {
	$to = sanitize_email( (string) get_theme_mod( 'maxmet_quote_to', MAXMET_DEFAULT_QUOTE_TO ) );
	return is_email( $to ) ? $to : MAXMET_DEFAULT_QUOTE_TO;
}

/**
 * Where the form posts. In Appearance → Customize (also "Live Preview" before the theme is
 * activated) the request carries the preview's theme, so the form can be tested there too.
 */
function maxmet_quote_action_url() {
	global $wp_customize;
	$url = admin_url( 'admin-ajax.php', 'relative' );
	if ( is_customize_preview() && $wp_customize instanceof WP_Customize_Manager ) {
		$url = add_query_arg(
			array(
				'customize_changeset_uuid' => $wp_customize->changeset_uuid(),
				'customize_theme'          => $wp_customize->get_stylesheet(),
			),
			$url
		);
	}
	return $url;
}

/** One posted field, trimmed and cut to $max characters. */
function maxmet_quote_field( $key, $max = 200, $multiline = false ) {
	$raw   = isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : ''; // phpcs:ignore WordPress.Security
	$raw   = is_string( $raw ) ? $raw : '';
	$clean = $multiline ? sanitize_textarea_field( $raw ) : sanitize_text_field( $raw );
	return trim( mb_substr( $clean, 0, $max ) );
}

function maxmet_handle_quote() {
	// Honeypot filled in → a bot. Pretend it worked.
	if ( '' !== maxmet_quote_field( '_gotcha' ) ) {
		wp_send_json_success();
	}

	$fi      = 'fi' === maxmet_quote_field( 'language', 5 );
	$name    = maxmet_quote_field( 'name' );
	$company = maxmet_quote_field( 'company' );
	$email   = sanitize_email( maxmet_quote_field( 'email' ) );
	$phone   = maxmet_quote_field( 'phone', 60 );
	$type    = maxmet_quote_field( 'project_type', 100 );
	$message = str_replace( array( "\r\n", "\r" ), "\n", maxmet_quote_field( 'message', 5000, true ) );

	if ( '' === $name || ! is_email( $email ) || '' === $message ) {
		wp_send_json_error( array( 'code' => 'invalid' ), 400 );
	}

	$subject = ( $fi ? 'Tarjouspyyntö maxmet.fi-sivustolta' : 'Offertförfrågan via maxmet.fi' ) . ' – ' . $name;

	$rows = array(
		'Namn / Nimi'                        => $name,
		'Företag / Yritys'                   => $company,
		'E-post / Sähköposti'                => $email,
		'Telefon / Puhelin'                  => $phone,
		'Typ av projekt / Projektin tyyppi'  => $type,
		'Språk / Kieli'                      => $fi ? 'suomi' : 'svenska',
	);
	$body = '';
	foreach ( $rows as $label => $value ) {
		if ( '' !== $value ) {
			$body .= $label . ': ' . $value . "\n";
		}
	}
	$body .= "\nMeddelande / Viesti:\n" . $message . "\n\n—\n"
		. 'Skickat från offertformuläret på / Lähetetty tarjouslomakkeelta: ' . home_url( '/' ) . "\n"
		. 'Svara på det här mejlet för att svara kunden. / Vastaa tähän viestiin vastataksesi asiakkaalle.' . "\n";

	// Name without characters that could break the header
	$reply_name = trim( str_replace( array( '"', ',', ';', '<', '>', "\r", "\n" ), ' ', $name ) );
	$headers    = array(
		'Content-Type: text/plain; charset=UTF-8',
		'Reply-To: ' . ( '' !== $reply_name ? $reply_name . ' ' : '' ) . '<' . $email . '>',
	);

	if ( wp_mail( maxmet_quote_recipient(), $subject, $body, $headers ) ) {
		wp_send_json_success();
	}
	wp_send_json_error( array( 'code' => 'mail' ), 500 );
}

/** Log wp_mail errors to the PHP error log (helps when testing the form). */
add_action(
	'wp_mail_failed',
	function ( $error ) {
		if ( is_wp_error( $error ) ) {
			error_log( 'Maxmet quote form: wp_mail failed: ' . $error->get_error_message() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
		}
	}
);
