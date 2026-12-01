<?php
/**
 * Pagina non trovata (e blog nascosto).
 */
if (!defined('ABSPATH')) {
    exit;
}
get_header();
?>
<section class="testa-pag blog-testa blog-testa--errore">
  <div class="wrap wrap--piena">
    <div class="blog-testa__testo">
      <p class="pill-eyebrow apri-1">Errore 404</p>
      <h1 class="t-hero apri-2">Questa pagina non <span class="ar">esiste</span>.</h1>
      <p class="t-deck apri-3">L'indirizzo è cambiato o non è mai esistito.</p>
      <div class="cta-riga apri-3">
        <a class="cta cta--bianco" href="/">Torna alla home</a>
        <a class="cta cta--out" href="/metodo/">Scopri il metodo</a>
      </div>
    </div>
  </div>
</section>
<?php get_footer();
