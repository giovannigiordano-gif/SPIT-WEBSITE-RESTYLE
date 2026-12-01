<?php
/**
 * Un articolo del blog.
 */
if (!defined('ABSPATH')) {
    exit;
}
get_header();
the_post();
$cat = spit_categorie();
?>
<article <?php post_class('articolo'); ?>>
  <header class="testa-pag blog-testa blog-testa--articolo">
    <div class="wrap wrap--ed">
      <div class="blog-testa__testo">
        <p class="pill-eyebrow apri-1"><?php echo $cat ?: 'Blog'; // già escapato ?></p>
        <h1 class="t-hero apri-2"><?php the_title(); ?></h1>
        <p class="t-piccolo articolo__meta apri-3">
          <time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date('j F Y')); ?></time>
          <span aria-hidden="true">·</span>
          <span><?php echo (int) spit_minuti_lettura(); ?> min di lettura</span>
        </p>
      </div>
    </div>
  </header>

  <?php if (has_post_thumbnail()) : ?>
    <div class="wrap wrap--ed articolo__copertina">
      <?php the_post_thumbnail('large', ['decoding' => 'async', 'fetchpriority' => 'low']); ?>
    </div>
  <?php endif; ?>

  <section class="sez sez--segue">
    <div class="wrap wrap--ed">
      <div class="entry"><?php the_content(); ?></div>

      <?php
      $prec = get_previous_post();
      $succ = get_next_post();
      if ($prec || $succ) :
      ?>
      <nav class="articolo__altri" aria-label="Altri articoli">
        <?php
        if ($prec) {
            echo '<a class="card articolo__altro" href="' . esc_url(get_permalink($prec)) . '"><span class="t-eyebrow">Precedente</span><span class="t-t2">' . esc_html(get_the_title($prec)) . '</span></a>';
        }
        if ($succ) {
            echo '<a class="card articolo__altro articolo__altro--dx" href="' . esc_url(get_permalink($succ)) . '"><span class="t-eyebrow">Successivo</span><span class="t-t2">' . esc_html(get_the_title($succ)) . '</span></a>';
        }
        ?>
      </nav>
      <?php endif; ?>

      <?php if (spit_blog_online()) : ?>
        <p class="articolo__torna"><a class="cta cta--out" href="<?php echo esc_url(get_permalink(spit_blog_id())); ?>">Tutti gli articoli</a></p>
      <?php endif; ?>
    </div>
  </section>
</article>
<?php get_footer();
