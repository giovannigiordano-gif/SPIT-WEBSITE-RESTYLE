<?php
/**
 * Piccole funzioni usate da header.php, footer.php e dai template.
 */
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Il «nome» della pagina in cui siamo: finisce in <body data-pagina="…">,
 * che è ciò che gli script e i fogli del sito leggono.
 */
function spit_slug(): string
{
    if (is_front_page()) {
        return 'home';
    }
    if (is_home()) {
        return 'blog';
    }
    if (is_page()) {
        $tpl = get_page_template_slug();
        if ($tpl && preg_match('#pagina-([a-z0-9]+)\.php$#', $tpl, $m)) {
            return $m[1];
        }
        $obj = get_queried_object();
        return ($obj && !empty($obj->post_name)) ? $obj->post_name : 'pagina';
    }
    if (is_singular('post')) {
        return 'articolo';
    }
    if (is_404()) {
        return 'errore';
    }
    return 'archivio';
}

/** aria-current sulla voce di menu della pagina in cui sei. */
function spit_cur(string $slug): string
{
    return spit_slug() === $slug ? ' aria-current="page"' : '';
}

/** Il bottone «Candida la tua azienda»: sulla candidatura porta al modulo. */
function spit_cand(): string
{
    return spit_slug() === 'candidatura' ? '#candidatura' : '/candidatura/';
}

/**
 * Le pagine con una foto d'apertura che «vola» dal menu: la pagina che
 * arriva aspetta che l'elemento esista prima del primo fotogramma
 * (View Transitions fra documenti).
 */
function spit_expect_link(): void
{
    $attesa = [
        'metodo' => 'foto-pagina',
        'risultati' => 'foto-pagina',
        'dna' => 'foto-pagina',
        'eventi' => 'foto-pagina',
        'fatturare' => 'foto-pagina',
        'candidatura' => 'foto-pagina',
        'team' => 'scala-volti',
    ];
    $slug = spit_slug();
    if (isset($attesa[$slug])) {
        echo '<link rel="expect" href="#' . esc_attr($attesa[$slug]) . '" blocking="render">' . "\n";
    }
}

/** Il numero di minuti di lettura di un articolo (circa 200 parole al minuto). */
function spit_minuti_lettura(?int $post_id = null): int
{
    $testo = wp_strip_all_tags(get_post_field('post_content', $post_id ?: get_the_ID()));
    $parole = preg_match_all('/\p{L}[\p{L}\p{N}\'’-]*/u', $testo);
    return max(1, (int) ceil($parole / 200));
}
