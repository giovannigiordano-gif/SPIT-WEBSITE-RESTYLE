<?php
/**
 * Fogli e script del sito.
 *
 * Il foglio è uno solo (css/sito.css, il bundle dei dodici fogli di
 * src/css). Gli script sono dati.js (i contenuti), GSAP solo in home,
 * motion.js (l'interazione); i moduli del 3D si caricano da soli, quando
 * servono. Come sul sito statico, tutto è «defer» e porta nell'indirizzo
 * l'impronta del file: cambia solo se cambia il contenuto.
 */
if (!defined('ABSPATH')) {
    exit;
}

function spit_impronta(string $relativo): string
{
    $file = SPIT_DIR . $relativo;
    return file_exists($file) ? substr(md5_file($file), 0, 10) : SPIT_VERSION;
}

add_action('wp_enqueue_scripts', function () {
    // Gli stili che WordPress carica da solo non servono al disegno del sito.
    // Restano nei soli articoli, dove il testo usa i blocchi dell'editor.
    if (!is_singular('post')) {
        wp_dequeue_style('wp-block-library');
        wp_dequeue_style('wp-block-library-theme');
        wp_dequeue_style('classic-theme-styles');
    }
    wp_dequeue_style('global-styles');
    wp_dequeue_script('wp-embed');
    // Fogli che WordPress 7 e l'hosting (GoDaddy) aggiungono a ogni pagina del sito:
    // il disegno non li usa, e sono richieste in più nel percorso critico.
    foreach (['wp-theme', 'wp-components', 'godaddy-styles', 'site-designer-shared-pattern-classes'] as $handle) {
        wp_dequeue_style($handle);
    }

    wp_enqueue_style('spit', SPIT_URI . '/css/sito.css', [], spit_impronta('/css/sito.css'));

    $slug = spit_slug();
    if (in_array($slug, ['blog', 'articolo', 'archivio', 'errore', 'pagina'], true)) {
        wp_enqueue_style('spit-blog', SPIT_URI . '/css/blog.css', ['spit'], spit_impronta('/css/blog.css'));
    }

    $defer = ['in_footer' => true, 'strategy' => 'defer'];

    // I contenuti strutturati: il team arriva dai campi personalizzati.
    wp_enqueue_script('spit-dati', SPIT_URI . '/js/dati.js', [], spit_impronta('/js/dati.js'), $defer);
    wp_add_inline_script('spit-dati', 'window.SPIT_VOLTI=' . spit_team_json() . ';', 'before');

    $dipende = ['spit-dati'];
    if ($slug === 'home') {
        // GSAP serve al tetto e alla staffetta, che stanno solo in home.
        wp_enqueue_script('gsap', 'https://cdnjs.cloudflare.com/ajax/libs/gsap/3.13.0/gsap.min.js', ['spit-dati'], null, $defer);
        wp_enqueue_script('gsap-scrolltrigger', 'https://cdnjs.cloudflare.com/ajax/libs/gsap/3.13.0/ScrollTrigger.min.js', ['gsap'], null, $defer);
        $dipende = ['gsap-scrolltrigger'];
    }
    wp_enqueue_script('spit-motion', SPIT_URI . '/js/motion.js', $dipende, spit_impronta('/js/motion.js'), $defer);
}, 100);
