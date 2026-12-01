<?php
/**
 * La scheda di un articolo nell'elenco del blog.
 */
if (!defined('ABSPATH')) {
    exit;
}
$cat = spit_categorie();
?>
<article <?php post_class('card blog-card'); ?>>
  <?php if (has_post_thumbnail()) : ?>
    <div class="blog-card__foto"><?php the_post_thumbnail('spit-card', ['loading' => 'lazy', 'decoding' => 'async']); ?></div>
  <?php endif; ?>
  <div class="blog-card__corpo">
    <?php if ($cat) : ?><p class="t-eyebrow blog-card__cat"><?php echo $cat; // già escapato in spit_categorie() ?></p><?php endif; ?>
    <h2 class="t-t1 blog-card__titolo"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
    <p class="t-piccolo blog-card__estratto"><?php echo esc_html(wp_strip_all_tags(get_the_excerpt())); ?></p>
    <p class="t-piccolo blog-card__meta">
      <time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date('j F Y')); ?></time>
      <span aria-hidden="true">·</span>
      <span><?php echo (int) spit_minuti_lettura(); ?> min di lettura</span>
    </p>
  </div>
</article>
