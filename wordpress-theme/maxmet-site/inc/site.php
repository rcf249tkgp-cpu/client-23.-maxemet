<?php
/**
 * Keeps the page identical to the static site:
 * - no WordPress block/emoji styles or extra <head> tags (the theme writes its own canonical etc.)
 * - no admin bar on the front end (it would push the fixed header down)
 * - the same security headers as the static site's _headers file
 * - robots.txt + /sitemap.xml with the two language URLs (sv = /, fi = /?lang=fi)
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	function () {
		// The theme prints its own <title>, canonical, favicon and share tags.
		remove_action( 'wp_head', 'rel_canonical' );
		remove_action( 'wp_head', 'wp_shortlink_wp_head' );
		remove_action( 'wp_head', 'feed_links', 2 );
		remove_action( 'wp_head', 'feed_links_extra', 3 );
		remove_action( 'wp_head', 'rsd_link' );
		remove_action( 'wp_head', 'wlwmanifest_link' );
		remove_action( 'wp_head', 'wp_generator' );
		remove_action( 'wp_head', 'adjacent_posts_rel_link_wp_head' );
		remove_action( 'wp_head', 'rest_output_link_wp_head' );
		remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
		remove_action( 'wp_head', 'wp_site_icon', 99 );
		// Emoji
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
		// Block editor styles (the site has no block content)
		remove_action( 'wp_enqueue_scripts', 'wp_enqueue_global_styles' );
		remove_action( 'wp_footer', 'wp_enqueue_global_styles', 1 );
		remove_action( 'wp_enqueue_scripts', 'wp_enqueue_classic_theme_styles' );
		remove_action( 'wp_head', 'wp_global_styles_render_svg_filters' );
		remove_action( 'wp_body_open', 'wp_global_styles_render_svg_filters' );
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		foreach ( array( 'wp-block-library', 'wp-block-library-theme', 'classic-theme-styles', 'global-styles', 'core-block-supports' ) as $handle ) {
			wp_dequeue_style( $handle );
		}
	},
	100
);

// No admin bar on the site itself (logged-in admins see the page exactly like visitors).
add_filter( 'show_admin_bar', '__return_false' );

/* ---------- Security headers (same as the static site's _headers) ---------- */
add_action(
	'send_headers',
	function () {
		if ( is_admin() || headers_sent() ) {
			return;
		}
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Referrer-Policy: strict-origin-when-cross-origin' );
		header( 'X-Frame-Options: SAMEORIGIN' );
		header( 'Permissions-Policy: camera=(), microphone=(), geolocation=()' );
		if ( is_ssl() ) {
			header( 'Strict-Transport-Security: max-age=31536000' );
		}
	}
);

/* ---------- Other URLs ----------
   The site is one page. Anything else WordPress still has (old pages, posts, archives)
   goes to the front page; unknown URLs get the branded 404 page (404.php). */
add_action(
	'template_redirect',
	function () {
		if ( is_front_page() || is_404() || is_customize_preview() || is_robots() || is_feed() ) {
			return;
		}
		wp_safe_redirect( home_url( '/' ), 302 );
		exit;
	}
);

/* ---------- robots.txt + sitemap.xml ---------- */

// Replace WordPress's own sitemap (which would list unused pages/posts) with the site's.
add_filter( 'wp_sitemaps_enabled', '__return_false' );

add_filter(
	'robots_txt',
	function ( $output, $public ) {
		if ( $public ) {
			$output .= "\nSitemap: " . home_url( '/sitemap.xml' ) . "\n";
		}
		return $output;
	},
	10,
	2
);

add_action(
	'init',
	function () {
		$path = isset( $_SERVER['REQUEST_URI'] ) ? wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : ''; // phpcs:ignore WordPress.Security
		if ( ! $path || wp_parse_url( home_url( '/sitemap.xml' ), PHP_URL_PATH ) !== $path ) {
			return;
		}
		$sv  = esc_url( home_url( '/' ) );
		$fi  = esc_url( add_query_arg( 'lang', 'fi', home_url( '/' ) ) );
		$alt = "    <xhtml:link rel=\"alternate\" hreflang=\"sv\" href=\"$sv\"/>\n"
			. "    <xhtml:link rel=\"alternate\" hreflang=\"fi\" href=\"$fi\"/>\n"
			. "    <xhtml:link rel=\"alternate\" hreflang=\"x-default\" href=\"$sv\"/>\n";
		status_header( 200 );
		header( 'Content-Type: application/xml; charset=UTF-8' );
		echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
			. '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n"
			. "  <url>\n    <loc>$sv</loc>\n$alt  </url>\n"
			. "  <url>\n    <loc>$fi</loc>\n$alt  </url>\n"
			. "</urlset>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	},
	0
);
