<?php
/**
 * Fallback template. The site is a single page (front-page.php) and other URLs are
 * redirected to it in inc/site.php, so this only runs in unusual cases: show the front page.
 */
defined( 'ABSPATH' ) || exit;

require get_template_directory() . '/front-page.php';
