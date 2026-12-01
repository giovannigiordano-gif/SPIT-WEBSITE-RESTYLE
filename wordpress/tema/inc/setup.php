<?php
/**
 * Impostazioni del tema, pulizia di ciò che WordPress aggiunge da solo
 * e passaggio dai vecchi indirizzi .html a quelli di WordPress.
 */
if (!defined('ABSPATH')) {
    exit;
}

add_action('after_setup_theme', function () {
    add_theme_support('title-tag');           // il titolo lo scrive Yoast (o WordPress)
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script']);

    // I ritratti del team: quadrati, a due misure (400 e 640), come sul sito statico.
    add_image_size('spit-team-400', 400, 400, true);
    add_image_size('spit-team-640', 640, 640, true);
    // La copertina delle schede del blog.
    add_image_size('spit-card', 960, 640, true);
});

/* La barra di amministrazione sposta tutta la pagina (il sito ha una nav fissa):
   si lavora da /wp-admin. */
add_filter('show_admin_bar', '__return_false');

/* Meno rumore nel <head>: il sito ha già il suo foglio e i suoi script. */
add_action('init', function () {
    remove_action('wp_head', 'print_emoji_detection_script', 7);
    remove_action('wp_print_styles', 'print_emoji_styles');
    remove_action('admin_print_scripts', 'print_emoji_detection_script');
    remove_action('admin_print_styles', 'print_emoji_styles');
    remove_action('wp_head', 'wp_generator');
    remove_action('wp_head', 'rsd_link');
    remove_action('wp_head', 'wlwmanifest_link');
    remove_action('wp_head', 'wp_shortlink_wp_head');
    remove_action('wp_head', 'wp_oembed_add_discovery_links');
    remove_action('wp_head', 'rest_output_link_wp_head');
    remove_action('template_redirect', 'rest_output_link_header', 11);
    remove_action('wp_enqueue_scripts', 'wp_enqueue_global_styles');
    remove_action('wp_footer', 'wp_enqueue_global_styles', 1);
    remove_action('wp_body_open', 'wp_global_styles_render_svg_filters');
    // Le regole di prefetch le dà il <head> del tema (solo le pagine del sito, mai il prerender).
    remove_action('wp_footer', 'wp_print_speculation_rules');
    remove_action('wp_head', 'wp_print_speculation_rules');
    // Il ritocco «auto sizes» di WordPress per le immagini: il sito dichiara già width, height e sizes.
    remove_action('wp_head', 'wp_print_auto_sizes_contain_css_fix', 1);
    add_filter('wp_img_tag_add_auto_sizes', '__return_false');
});

/* Gli indirizzi del sito statico (/metodo.html …) portano a quelli nuovi (/metodo/). */
add_action('template_redirect', function () {
    $percorso = (string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    if (preg_match('#^/(metodo|risultati|dna|team|eventi|fatturare|candidatura)\.html$#', $percorso, $m)) {
        wp_safe_redirect(home_url('/' . $m[1] . '/'), 301);
        exit;
    }
    if ($percorso === '/index.html') {
        wp_safe_redirect(home_url('/'), 301);
        exit;
    }
}, 1);

/* Niente commenti, né pingback: il sito non li usa. */
add_filter('comments_open', '__return_false', 20);
add_filter('pings_open', '__return_false', 20);
add_filter('comments_array', '__return_empty_array', 10);
add_action('admin_menu', function () {
    remove_menu_page('edit-comments.php');
});
add_action('init', function () {
    remove_post_type_support('post', 'comments');
    remove_post_type_support('page', 'comments');
});
