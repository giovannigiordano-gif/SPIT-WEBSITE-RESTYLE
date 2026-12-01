<?php
/**
 * L'elenco degli articoli: la pagina Blog, le categorie, i tag, la ricerca.
 * (Il blog è nascosto finché la pagina Blog non è pubblicata: inc/blog.php.)
 */
if (!defined('ABSPATH')) {
    exit;
}
get_header();

$pagina_blog = spit_blog_id() ? get_post(spit_blog_id()) : null;
if (is_home()) {
    // post_title e non get_the_title(): finché la pagina è privata WordPress aggiunge «Privato:»
    $titolo = $pagina_blog ? get_post_field('post_title', $pagina_blog) : 'Blog';
    $deck = $pagina_blog ? get_the_excerpt($pagina_blog) : '';
    $occhiello = 'Blog';
} elseif (is_search()) {
    $titolo = 'Risultati per «' . get_search_query() . '»';
    $deck = '';
    $occhiello = 'Cerca';
} else {
    $titolo = wp_strip_all_tags(get_the_archive_title());
    $titolo = preg_replace('/^[^:]+:\s*/u', '', $titolo);
    $deck = wp_strip_all_tags(get_the_archive_description());
    $occhiello = 'Blog';
}
?>
<section class="testa-pag blog-testa">
  <div class="wrap wrap--piena">
    <div class="blog-testa__testo">
      <p class="pill-eyebrow apri-1"><?php echo esc_html($occhiello); ?></p>
      <h1 class="t-hero apri-2"><?php echo esc_html($titolo); ?></h1>
      <?php if ($deck) : ?><p class="t-deck apri-3"><?php echo esc_html($deck); ?></p><?php endif; ?>
    </div>
  </div>
</section>

<section class="sez sez--segue blog-elenco">
  <div class="wrap wrap--piena">
    <?php if (have_posts()) : ?>
      <div class="blog-griglia">
        <?php
        while (have_posts()) {
            the_post();
            get_template_part('parts/card-articolo');
        }
        ?>
      </div>
      <?php
      the_posts_pagination([
          'mid_size' => 1,
          'prev_text' => 'Più recenti',
          'next_text' => 'Più vecchi',
          'screen_reader_text' => 'Pagine degli articoli',
          'class' => 'blog-pagine',
      ]);
      ?>
    <?php else : ?>
      <p class="t-deck blog-vuoto">Non ci sono ancora articoli.</p>
    <?php endif; ?>
  </div>
</section>
<?php get_footer();
