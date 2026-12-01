<?php
/**
 * Sales Process — tema WordPress.
 *
 * Il tema è lo stesso sito che girava su Vercel: markup, fogli e script
 * vengono da tools/build-wp.mjs (header.php, footer.php, front-page.php e
 * templates/ sono generati). Qui c'è la parte scritta a mano.
 */
if (!defined('ABSPATH')) {
    exit;
}

define('SPIT_VERSION', '1.0.0');
define('SPIT_DIR', get_template_directory());
define('SPIT_URI', get_template_directory_uri());

require_once SPIT_DIR . '/inc/helpers.php';
require_once SPIT_DIR . '/inc/setup.php';
require_once SPIT_DIR . '/inc/assets.php';
require_once SPIT_DIR . '/inc/team.php';
require_once SPIT_DIR . '/inc/blog.php';
