/* Build del tema WordPress «spit» a partire dal sito statico.
   Non è un secondo sito: è lo stesso sito. Il generatore legge ciò che
   tools/build.mjs ha già scritto in src/ (head, barra, nav, menu, footer,
   frammenti delle pagine) e lo spezza in file di tema:

     header.php · footer.php · front-page.php · templates/pagina-*.php

   più i fogli, gli script e gli asset, con i soli ritocchi che WordPress
   richiede (indirizzi senza .html, percorsi dentro al tema, titoli e
   meta gestiti da Yoast, il team letto dai campi personalizzati).

   Uso:   node tools/build-wp.mjs         (ricostruisce anche src/)
   Esce:  wordpress/dist/spit/  e  wordpress/dist/spit.zip
   A mano restano wordpress/tema/ (functions.php, inc/, template del blog…):
   il generatore le copia nel tema così come sono.                         */
import { readFile, writeFile, readdir, mkdir, cp, rm, stat } from 'node:fs/promises'
import { execFileSync } from 'node:child_process'
import { existsSync } from 'node:fs'
import { fileURLToPath } from 'node:url'
import { join } from 'node:path'

const ROOT = fileURLToPath(new URL('../', import.meta.url))
const SRC = join(ROOT, 'src')
const MANO = join(ROOT, 'wordpress', 'tema')
const DIST = join(ROOT, 'wordpress', 'dist')
const TEMA = join(DIST, 'spit')

/* Il tema vive in wp-content/themes/spit: tutti i percorsi del sito
   (che erano /assets/…, /js/…) diventano root-relative dentro il tema,
   come erano root-relative sul sito statico. */
const URL_TEMA = '/wp-content/themes/spit'
const PAGINE = ['metodo', 'risultati', 'dna', 'team', 'eventi', 'fatturare', 'candidatura']
const NOMI = { metodo: 'Metodo', risultati: 'Risultati', dna: 'DNA', team: 'Team', eventi: 'Eventi', fatturare: 'Fatturare³ (podcast)', candidatura: 'Candidatura' }

const assert = (c, m) => { if (!c) { console.error('✖ ' + m); process.exit(1) } }
const una = (s, da, a, dove) => { assert(s.includes(da), 'manca «' + da.slice(0, 60) + '» in ' + dove); return s.replace(da, () => a) }

/* 1 · il sito statico aggiornato */
execFileSync(process.execPath, [join(ROOT, 'tools', 'build.mjs')], { stdio: 'inherit' })

await rm(DIST, { recursive: true, force: true })
await mkdir(join(TEMA, 'templates'), { recursive: true })

const leggi = (f) => readFile(join(SRC, f), 'utf8')
const home = await leggi('index.html')
const dna = await leggi('dna.html')

/* ── riscritture comuni a tutto l'HTML ─────────────────────────────────── */
const percorsi = (h) => h
  .replace(/(?<![\w.\-])\/assets\//g, URL_TEMA + '/assets/')
  .replace(/(?<![\w.\-])\/(metodo|risultati|dna|team|eventi|fatturare|candidatura)\.html/g, '/$1/')
  .replaceAll('href="/favicon.ico"', 'href="/favicon.ico"')

/* ── 2 · header.php ────────────────────────────────────────────────────── */
const head = home.slice(home.indexOf('<head>') + 6, home.indexOf('</head>'))
let h = head
  .replace(/<title>[\s\S]*?<\/title>\s*/, '')
  .replace(/<meta name="description"[^>]*>\s*/, '')
  .replace(/<meta (?:property="og:|name="twitter:)[^>]*>\s*/g, '')
  .replace(/<link rel="stylesheet"[^>]*>\s*/, '')
  .replace(/<!--[\s\S]*?-->\s*/g, '')
  .replace(/<meta charset="utf-8">\s*<meta name="viewport"[^>]*>\s*/, '')
/* il cancello del 3D: due varianti, una per la home e una per il DNA */
const m3 = (html) => html.match(/<script>try\{(?:var c=|if\(matchMedia\('\(min-width:1024px\))[\s\S]*?<\/script>/)?.[0]
const s3home = m3(home), s3dna = m3(dna)
assert(s3home && s3dna, 'cancello 3D non trovato')
h = h.replace(s3home, '')
assert(!h.includes("add('vuole-3d')"), 'cancello 3D ancora in head')
/* il sipario sul percorso della candidatura */
h = una(h, "location.pathname==='/candidatura.html'", "location.pathname==='/candidatura/'", 'sipario')
/* le regole di prefetch: le pagine non finiscono più in .html */
h = una(h, '{"href_matches":"/*.html"}', '{"href_matches":"/(metodo|risultati|dna|team|eventi|fatturare|candidatura)/"}', 'speculationrules')
h = una(h, '<link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>', '', 'preconnect')
/* il favicon .ico sta alla radice del sito (lo scrive il deploy), il resto nel tema */
h = percorsi(h).trim()

const scriptPrimaCheArrivi = h.indexOf('<script>(function(){function n(){}')
assert(scriptPrimaCheArrivi > 0, 'script pageswap non trovato')
/* rel=expect prima dello script pageswap (la pagina che arriva aspetta l'elemento) */
h = h.slice(0, scriptPrimaCheArrivi) + '<?php spit_expect_link(); ?>\n' + h.slice(scriptPrimaCheArrivi)
/* il 3D: subito dopo, solo dove serve */
const dopoPageswap = h.indexOf('</script>', scriptPrimaCheArrivi) + 9
h = h.slice(0, dopoPageswap) + `
<?php if ($spit_slug === 'home') : ?>
${s3home}
<?php elseif ($spit_slug === 'dna') : ?>
${s3dna}
<?php endif; ?>
<?php if ($spit_slug === 'home') : ?><link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin><?php endif; ?>` + h.slice(dopoPageswap)

/* la chrome del sito: dal <body> al <main> */
const iBody = home.indexOf('<body data-pagina="home">')
const iMain = home.indexOf('<main id="main">')
assert(iBody > 0 && iMain > iBody, 'body/main non trovati')
let chrome = home.slice(iBody + '<body data-pagina="home">'.length, iMain).trim()
chrome = percorsi(chrome)
const CAND = '<?= esc_url(spit_cand()) ?>'
chrome = una(chrome, '<a class="barra__link" href="/candidatura/">', `<a class="barra__link" href="${CAND}">`, 'barra')
chrome = una(chrome, '<a class="cta cta--ar cta--luce cta--nav" href="/candidatura/">', `<a class="cta cta--ar cta--luce cta--nav" href="${CAND}">`, 'nav')
/* la voce di menu della pagina in cui sei (aria-current) */
let nVoci = 0
chrome = chrome.replace(/<a href="\/(\w+)\/" data-foto="([^"]*)" style="--i:(\d+)">/g, (_, slug, foto, i) => {
  nVoci++
  return `<a href="/${slug}/" data-foto="${foto}" style="--i:${i}"<?= spit_cur('${slug}') ?>>`
})
assert(nVoci === 7, 'voci di menu trovate: ' + nVoci)

const header = `<?php
/**
 * Testata del sito: head, palco, sipario, barra, nav e card del menu.
 * GENERATO da tools/build-wp.mjs: non si modifica qui.
 */
if (!defined('ABSPATH')) exit;
$spit_slug = spit_slug();
?><!doctype html>
<html lang="it" data-atmo="nero">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
${h}
<?php wp_head(); ?>
</head>
<body data-pagina="<?= esc_attr($spit_slug) ?>">
<?php wp_body_open(); ?>
${chrome}

<main id="main">
`

/* ── 3 · footer.php ────────────────────────────────────────────────────── */
const iFine = home.indexOf('</main>')
const iOrd = home.indexOf('<!-- Ordine voluto')
assert(iFine > 0 && iOrd > iFine, 'fine main non trovata')
let piede = percorsi(home.slice(iFine + '</main>'.length, iOrd).trim())
piede = una(piede, '<a class="cta cta--ar" href="/candidatura/">Candida la tua azienda</a>\n</div>', `<?php if (!empty($GLOBALS['spit_posti'])) : ?><a class="cta cta--ar" href="#posti">Prenota il posto</a><?php else : ?><a class="cta cta--ar" href="${CAND}">Candida la tua azienda</a><?php endif; ?>\n</div>`, 'piastra')
const footer = `</main>
${piede}

<?php wp_footer(); ?>
</body>
</html>
`

/* ── 4 · i template delle pagine ───────────────────────────────────────── */
const mainDi = (html) => {
  const a = html.indexOf('<main id="main">') + '<main id="main">'.length
  const b = html.indexOf('</main>')
  return html.slice(a, b).trim()
}
const titoloDi = (html) => html.match(/<title>([\s\S]*?)<\/title>/)[1]
const descDi = (html) => html.match(/<meta name="description" content="([^"]*)"/)?.[1] || ''

const meta = {}      /* titolo e descrizione di ogni pagina, per Yoast */
const scrivi = async (nome, slug, html, intestazione) => {
  let corpo = percorsi(mainDi(html))
  if (slug === 'team') {
    /* i fondatori escono dai campi personalizzati, non dal markup */
    const a = corpo.indexOf('<div class="fondatori">')
    assert(a > 0, 'blocco fondatori non trovato')
    let b = corpo.indexOf('</article>', a); b = corpo.indexOf('</article>', b + 1); b = corpo.indexOf('</div>', b) + 6
    corpo = corpo.slice(0, a) + '<?php spit_render_fondatori(); ?>' + corpo.slice(b)
  }
  meta[slug] = { title: titoloDi(html), desc: descDi(html) }
  await writeFile(join(TEMA, nome), `<?php
${intestazione}
/* GENERATO da tools/build-wp.mjs (sorgente: pages/${slug === 'home' ? 'index' : slug}.html) */
if (!defined('ABSPATH')) exit;
get_header();
?>
${corpo}
<?php get_footer();
`)
}
await scrivi('front-page.php', 'home', home, '/* Home */')
for (const s of PAGINE) await scrivi(`templates/pagina-${s}.php`, s, await leggi(s + '.html'), `/**\n * Template Name: ${NOMI[s]}\n */`)
await writeFile(join(TEMA, 'header.php'), header)
await writeFile(join(TEMA, 'footer.php'), footer)
/* i meta delle pagine, per chi popola Yoast (lo legge il deploy) */
await writeFile(join(TEMA, 'meta-pagine.json'), JSON.stringify(meta, null, 2))

/* ── 5 · fogli, script, asset ──────────────────────────────────────────── */
await mkdir(join(TEMA, 'css'), { recursive: true })
await mkdir(join(TEMA, 'js'), { recursive: true })
/* nel foglio: gli asset sono accanto, il tema ha css/ e assets/ */
let css = await leggi('css/sito.css')
css = css.replace(/(?<![\w.\-])\/assets\//g, '../assets/')
assert(!/url\(['"]?\/(?!\/)/.test(css), 'url() assoluti rimasti nel CSS')
await writeFile(join(TEMA, 'css', 'sito.css'), css)

await cp(join(SRC, 'assets'), join(TEMA, 'assets'), { recursive: true })
await cp(join(SRC, 'js', 'vendor'), join(TEMA, 'js', 'vendor'), { recursive: true })
for (const f of ['dati.js', 'motion.js', 'scena3d.js', 'elica3d.js', 'cubi3d.js', 'menu-polvere.js']) {
  let js = await leggi('js/' + f)
  js = js
    .replace(/(?<![\w.\-])\/assets\//g, URL_TEMA + '/assets/')
    .replace(/(['"`])\/js\//g, `$1${URL_TEMA}/js/`)
    .replace(/(?<![\w.\-])\/(team|candidatura)\.html/g, '/$1/')
  if (f === 'motion.js') {
    /* i link alle pagine finiscono con una barra, non con .html */
    js = una(js, "if (!/(\\.html|\\/)$/.test(u.pathname)) return;", "if (!/\\/$/.test(u.pathname)) return;", f)
  }
  if (f === 'dati.js') {
    /* il team arriva da WordPress (campi personalizzati del tipo «Team»);
       l'elenco qui sotto resta come ripiego se i dati mancano */
    js = una(js, 'const VOLTI = [', 'const VOLTI_RIPIEGO = [', f)
    js = una(js, '/* ── LA TABELLA — pagina Metodo', `/* dal tema: window.SPIT_VOLTI (functions.php → inc/team.php) */
const VOLTI = (Array.isArray(window.SPIT_VOLTI) && window.SPIT_VOLTI.length) ? window.SPIT_VOLTI : VOLTI_RIPIEGO;
/* il ritratto: dalla libreria media se c'è, altrimenti dal tema */
const imgV = (v, w) => (w === 400 ? v.u400 : v.u640) || \`${URL_TEMA}/assets/team-webp/\${v.f}\${w === 400 ? '-400' : ''}.webp\`;

/* ── LA TABELLA — pagina Metodo`, f)
    const vecchio = `src="${URL_TEMA}/assets/team-webp/\${v.f}-400.webp" srcset="${URL_TEMA}/assets/team-webp/\${v.f}-400.webp 400w, ${URL_TEMA}/assets/team-webp/\${v.f}.webp 640w"`
    assert(js.split(vecchio).length === 3, 'img del team in dati.js: ' + (js.split(vecchio).length - 1))
    js = js.split(vecchio).join('src="${imgV(v, 400)}" srcset="${imgV(v, 400)} 400w, ${imgV(v, 640)} 640w"')
  }
  if (f === 'motion.js' || f === 'dati.js') {
    /* il nome del volto in un quadrato: da v.f, anche se il file ha un altro nome */
    js = js.replace("const nomeFile = (img) => (img.getAttribute('src') || '').split('/').pop().split('-')[0];",
      "const nomeFile = (img) => { const s = img.getAttribute('src') || '', v = VOLTI.find(x => x.u400 === s); return v ? v.f : s.split('/').pop().split('-')[0]; };")
  }
  if (f === 'dati.js') {
    const src780 = `src = '${URL_TEMA}/assets/team-webp/' + v.f + '-400.webp'`
    js = una(js, src780, 'src = imgV(v, 400)', f)
  }
  await writeFile(join(TEMA, 'js', f), js)
}

/* ── 6 · la parte scritta a mano ───────────────────────────────────────── */
await cp(MANO, TEMA, { recursive: true })

/* ── 7 · la radice del sito: il favicon ────────────────────────────────── */
await mkdir(join(DIST, 'radice'), { recursive: true })
await cp(join(SRC, 'favicon.ico'), join(DIST, 'radice', 'favicon.ico'))

/* ── 8 · lo zip (con le barre giuste: lo apre PHP su Linux) ────────────── */
try {
  /* su Windows il tar di Git non scrive zip: serve bsdtar di sistema */
  const tarWin = join(process.env.SystemRoot || 'C:\\Windows', 'System32', 'tar.exe')
  const tar = existsSync(tarWin) ? tarWin : 'tar'
  execFileSync(tar, ['-a', '-c', '-f', join(DIST, 'spit.zip'), '-C', DIST, 'spit'], { stdio: 'inherit' })
  const z = await stat(join(DIST, 'spit.zip'))
  console.log('→ wordpress/dist/spit.zip  (' + (z.size / 1048576).toFixed(1) + ' MB)')
} catch (e) { console.log('⚠ zip non creato (serve tar con -a): ' + e.message) }
console.log('→ wordpress/dist/spit/  (' + (await readdir(TEMA)).length + ' voci)')
