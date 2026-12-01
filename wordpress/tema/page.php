<?php
/**
 * Una pagina semplice (testo libero): l'informativa, una pagina di servizio.
 */
if (!defined('ABSPATH')) {
    exit;
}
get_header();
the_post();
?>
<article <?php post_class('articolo'); ?>>
  <header class="testa-pag blog-testa">
    <div class="wrap wrap--ed">
      <div class="blog-testa__testo">
        <h1 class="t-hero apri-1"><?php the_title(); ?></h1>
      </div>
    </div>
  </header>
  <section class="sez sez--segue">
    <div class="wrap wrap--ed">
      <div class="entry"><?php the_content(); ?></div>
    </div>
  </section>
</article>
<?php get_footer();
