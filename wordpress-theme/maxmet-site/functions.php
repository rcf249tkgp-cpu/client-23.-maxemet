<?php
/**
 * Maxmet theme – setup.
 *
 * inc/images.php       photos: built-in defaults + Media Library choices from Customize
 * inc/customizer.php   Appearance → Customize: "Maxmet: Photos" and "Maxmet: Quote form"
 * inc/quote-form.php   the quote form handler (wp_mail, reply-to, honeypot)
 * inc/site.php         a clean <head>, security headers, robots.txt + sitemap.xml
 */

defined( 'ABSPATH' ) || exit;

define( 'MAXMET_VERSION', wp_get_theme( get_template() )->get( 'Version' ) );

/** Default recipient of the quote form. Can be changed in Appearance → Customize → Maxmet: Quote form. */
define( 'MAXMET_DEFAULT_QUOTE_TO', 'haukerudmartin@gmail.com' );

require get_template_directory() . '/inc/images.php';
require get_template_directory() . '/inc/customizer.php';
require get_template_directory() . '/inc/quote-form.php';
require get_template_directory() . '/inc/site.php';

/** URL of a file inside the theme, e.g. maxmet_asset( 'img/maxmet-logo-white.png' ). */
function maxmet_asset( $path ) {
	return get_template_directory_uri() . '/assets/' . ltrim( $path, '/' );
}

/** CSS + JS, exactly the site's own files. */
add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style( 'maxmet', maxmet_asset( 'css/style.css' ), array(), MAXMET_VERSION );
		if ( is_404() ) {
			return; // the 404 page has no scripts
		}
		wp_enqueue_script( 'maxmet-i18n', maxmet_asset( 'js/i18n.js' ), array(), MAXMET_VERSION, array( 'strategy' => 'defer', 'in_footer' => false ) );
		wp_enqueue_script( 'maxmet-main', maxmet_asset( 'js/main.js' ), array( 'maxmet-i18n' ), MAXMET_VERSION, array( 'strategy' => 'defer', 'in_footer' => false ) );
	}
);
