<?php
/**
 * Il blog.
 *
 * Gli articoli sono gli «Articoli» di WordPress; la pagina «Blog» (impostata
 * come pagina degli articoli) li elenca da sola, dal più recente. Finché la
 * pagina Blog non è pubblicata il blog è NASCOSTO: chi non è
 * amministratore vede un 404, i motori di ricerca ricevono noindex e il
 * sito non linka il blog da nessuna parte. Per metterlo online basta
 * pubblicare la pagina Blog e togliere il noindex dalla sua scheda Yoast.
 */
if (!defined('ABSPATH')) {
    exit;
}

/** La pagina degli articoli (la pagina «Blog»), o 0. */
function spit_blog_id(): int
{
    return (int) get_option('page_for_posts');
}

/** Il blog è online? Solo se la pagina Blog è pubblicata. */
function spit_blog_online(): bool
{
    $id = spit_blog_id();
    return $id > 0 && get_post_status($id) === 'publish';
}

/** Il blog nascosto non si vede: 404 per tutti tranne chi può modificare le pagine. */
add_action('template_redirect', function () {
    if (spit_blog_online() || current_user_can('edit_pages')) {
        return;
    }
    $nascosto = (is_home() && !is_front_page())
        || is_singular('post')
        || is_category() || is_tag() || is_date() || is_author();
    if ($nascosto) {
        global $wp_query;
        $wp_query->set_404();
        status_header(404);
        nocache_headers();
    }
}, 5);

/** Per sicurezza, anche il blog che si vede (a un amministratore) non si indicizza finché è nascosto. */
add_filter('wp_robots', function (array $robots) {
    if (!spit_blog_online() && (is_home() || is_singular('post') || is_category() || is_tag() || is_date() || is_author() || is_search())) {
        $robots['noindex'] = true;
        $robots['nofollow'] = true;
        unset($robots['index'], $robots['follow']);
    }
    return $robots;
});
add_filter('wpseo_robots', function ($robots) {
    if (!spit_blog_online() && (is_home() || is_singular('post') || is_category() || is_tag() || is_date() || is_author() || is_search())) {
        return 'noindex, nofollow';
    }
    return $robots;
});

/* Nove articoli a pagina: tre file da tre. */
add_action('pre_get_posts', function (WP_Query $q) {
    if (!is_admin() && $q->is_main_query() && ($q->is_home() || $q->is_category() || $q->is_tag() || $q->is_search())) {
        $q->set('posts_per_page', 9);
    }
});

/* L'estratto: breve, senza «[…]». */
add_filter('excerpt_length', function () {
    return 28;
});
add_filter('excerpt_more', function () {
    return '…';
});

/** Le categorie di un articolo, come testo (per l'occhiello della scheda). */
function spit_categorie(?int $post_id = null): string
{
    $cat = get_the_category($post_id ?: get_the_ID());
    // la categoria di default («Senza categoria») non è un'informazione per il lettore
    $default = (int) get_option('default_category');
    $cat = array_values(array_filter((array) $cat, function ($c) use ($default) {
        return (int) $c->term_id !== $default;
    }));
    if (!$cat) {
        return '';
    }
    return implode(' · ', array_map(function ($c) {
        return esc_html($c->name);
    }, array_slice($cat, 0, 2)));
}
