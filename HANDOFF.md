# HANDOFF — Restyling salesprocess.it

**Progetto:** nuovo sito Sales Process Italia, restyling del sito statico
**Cartella:** `C:\Users\UTENTE\Desktop\Nuovo sito spit`
**Ramo di lavoro:** `restyling-wow` (il `main` locale è il sito originale e non si tocca)
**Repository:** https://github.com/giovannigiordano-gif/SPIT-WEBSITE-RESTYLE (**pubblico**): `restyling-wow`
e `main` remoto hanno lo stesso contenuto
**Online:** **https://salesprocess.it** (tema WordPress `spit`, §13) e, come anteprima statica,
https://spit-restyle.vercel.app (Vercel, si aggiorna da solo a ogni push in circa 30 s;
`noindex` sul dominio vercel.app)
**Stato:** otto pagine complete, verificate e online. Ultimo lavoro: 20.10.2026 (numero verde).
Restano i dati del cliente (§7) e le decisioni di `WORKLOG.md` §6.
**Ultimo aggiornamento di questo file:** 1 dicembre 2026 (§13: il sito su WordPress)

> **Se riprendi da un'altra sessione o da un altro account:** leggi questo file per intero,
> soprattutto **§0** (come si lavora) e **§6** (regole non negoziabili). Poi `WORKLOG.md` §6 «Da
> decidere insieme» e le ultime voci di §3, poi `DESIGN.md`, che è il design system vigente.
> Il prompt pronto da incollare è in **§12**.

---

## 0 · Come si lavora — le regole dell'utente (vincolanti)

L'utente è l'agenzia che segue Sales Process. Le regole che ha dato, con le sue parole:

- «Lavora dall'inizio alla fine senza fermarti a chiedermi conferme.»
- «Non fare domande a meno che sia impossibile procedere (es. credenziali mancanti o file
  indispensabile assente). In quel caso: annota il blocco, passa alla parte successiva e riprendi dopo.»
- «Se un'azione è distruttiva o irreversibile (cancellare file, riscrivere la history git, toccare
  produzione o deploy), NON farla: annotala in fondo come "da decidere insieme".» → in `WORKLOG.md` §6.
  I push e il deploy su Vercel li ha chiesti lui: quelli si fanno.
- «Usa un task list e aggiornalo man mano.»
- «Tieni un file `WORKLOG.md` nella root con: fasi completate, scelte fatte, problemi trovati, cosa resta.»
- «Lavora su un branch dedicato (`restyling-wow`), non su main.»
- «Committa ogni modifica che fai»: **un commit per ogni modifica**, anche piccola (una foto cambiata),
  messaggio chiaro in italiano; mai lasciare modifiche non committate a fine turno.
- «Pusha il sito live su questa repo sempre»: **dopo ogni commit, push su entrambi i rami.**

  ```bash
  git push origin restyling-wow
  git push origin restyling-wow:main
  ```

  Mai force-push. Il repository è pubblico: niente segreti, niente documenti privati del cliente,
  niente visura camerale.

Abitudini del progetto, da tenere:

- Ogni giro si chiude aggiornando `WORKLOG.md` (§3 la fase con la verifica, §4/§5 se servono, §6 cosa
  resta da decidere), `DESIGN.md` se cambia il design system, e `.impeccable/design.json` (il file
  laterale del design) se cambiano motion, colori o componenti. Di solito il codice va in un commit e la
  documentazione in un secondo commit «WORKLOG e DESIGN: …».
- Prima di dire «fatto» si verifica (§11): build, catture a desktop e telefono, test, movimento
  ridotto, e Lighthouse se il lavoro tocca il caricamento.
- L'utente segue anche dal telefono: video e catture dei risultati si mandano in chat.
- Le risposte sono in italiano, brevi: cosa si vede, dove, cosa è stato verificato.
- Non si inventano testi né dati. Il logo vero e il badge del numero verde non si ridisegnano mai.

---

## 1 · Avvio in trenta secondi

```bash
cd "C:\Users\UTENTE\Desktop\Nuovo sito spit"
node tools/build.mjs
node tools/serve.mjs        # http://localhost:4321
```

Nessuna dipendenza da installare: niente `npm install`, niente `node_modules`. Serve solo Node
(testato su 24.x). FFmpeg serve per preparare asset e video di verifica, non per far girare il sito.

In Claude Code c'è `.claude/launch.json`: il preview si avvia con il tool del browser usando il nome
**`salesprocess`** (porta 4321).

---

## 2 · Architettura — la cosa più importante da capire

**Si modifica `pages/` e i fogli in `src/css/`, non `src/*.html` né `src/css/sito.css`.** Quelli sono
**generati** e vengono sovrascritti a ogni build. Il sito costruito è committato: Vercel pubblica
`src/` così com'è, senza build.

```
pages/*.html          ← SORGENTE. Solo il <main>, senza head/nav/footer.
                        Prima riga: un commento con title: e desc:
pages/_nascoste/      ← pagine tenute da parte: il build ignora le sottocartelle
                        (oggi c'è la pagina Eventi completa, vedi §5)
tools/build.mjs       ← avvolge ogni frammento con head, barra, nav, menu, footer, script e
                        scrive src/*.html. Qui dentro stanno anche:
                          · VOCI_MENU: le sette voci della card del menu
                          · il footer, i social, le sedi, la riga legale
                          · const TEL   → il numero verde (badge nel footer + «Chiama» in nav)
                          · const SITO  → il dominio per og:image (da confermare)
                          · il cancello del 3D (html.vuole-3d, script inline nel <head>)
                          · GSAP da CDN solo nella home
                          · FOGLI: l'ordine di cascata dei CSS → src/css/sito.css?v=impronta
src/*.html            ← GENERATO. Non modificare a mano.
src/css/*.css         ← sorgente, dodici fogli (§4); sito.css è il bundle GENERATO
src/js/dati.js        ← tutti i contenuti strutturati + il loro rendering (?v= al build)
src/js/motion.js      ← interazione: menu, caroselli, contatori, GSAP, caricatori del 3D (?v=)
src/js/scena3d.js     ← WebGL: i contatti 3D dell'hero (desktop e telefono)
src/js/elica3d.js     ← WebGL: l'elica del DNA (solo desktop con puntatore fine)
src/js/cubi3d.js      ← WebGL: i cubi lungo la home (cadono, arrivano; «crescono» esiste nel codice ma dal 01.12 non ha più un'ancora in pagina)
src/js/menu-polvere.js← le particelle della card del menu (tela 2D)
src/js/vendor/three-sp.min.js ← three r170 ridotto alle classi usate (esbuild, da
                        tools/three-sp.entry.js: il comando è in testa a quel file)
src/assets/           ← solo ciò che viene servito
src/_dev/             ← pagine di prova per isolare una sezione (non linkate)
assets-src/           ← originali pesanti FUORI dall'albero servito
docs/                 ← ricerca iniziale, spec, coppie prima/dopo
qa/                   ← catture di verifica, ignorate da git (rigenerabili)
tools/serve.mjs       ← dev server statico, porta 4321
tools/qa/             ← test funzionali, audit visivo, riassunto (§11)
vercel.json           ← pubblica src/, noindex su spit-restyle.vercel.app
```

**Flusso tipico:** modifichi `pages/qualcosa.html`, un foglio CSS o un JS → `node tools/build.mjs` →
ricarichi → verifichi → commit → push sui due rami.

### Perché un build e non un framework

Niente React, niente Astro, niente bundler: HTML statico, CSS nativo (molte animazioni legate allo
scroll), un po' di JS, GSAP solo in home, three.js servito dal sito solo dove c'è il 3D. Nav e footer
stanno nel markup **servito** (non iniettati da JS) perché LCP e indicizzazione non devono dipendere
dal bundle. Se serve un CMS, `dati.js` è già il livello dei contenuti.

---

## 3 · La direzione di design

Riferimento indicato dal cliente: **sharpify.io**. La prima consegna era stata respinta perché ne
prendeva la *struttura* ma non *l'aspetto*: la pelle attuale è allineata al riferimento (near-black
freddo, una sola famiglia, DM Sans al display a peso 500, raggi 2/8/12/999px) con il DNA di Sales
Process: l'arancio `#FF8200`, il marchio a quadrati, il payoff FATTURARE ×3, le foto con le mani in
bianco e nero e l'oggetto arancione.

**Stella polare:** «Dal buio dei contatti alla luce del fatturato». Un palco scuro unico; l'arancio è
**luce**, non vernice. Il quadrato del marchio è il modulo di tutto e nella home diventa un oggetto: il
cubo arancione, sparso nell'hero, che cade fra due mani nel problema, passa di mano nel metodo e viene
alzato come un trofeo nel finale. La home si legge **a capitoli** (01–06) con copertina e chiusura.

**La fonte di verità è `DESIGN.md`** (panoramica, colori, tipografia, componenti, do e don't).

### L'arancio non è il verde

`#FF8200` satura al massimo e non ha margine verso il chiaro. Tre conseguenze cablate nei token:

1. gli aloni non sono `#FF8200` ad alta opacità (darebbe fango): sono un nucleo caldo profondo
   (`#B85B00`/`#8A4300`) con un cuore più brillante;
2. **non esiste un arancio più brillante per l'hover**: l'hover *scurisce* il fill (`#E87300`);
3. **testo bianco su fill arancione = 2,49:1 → vietato.** Sul fill si usa sempre `#100F12`.

---

## 4 · Il design system

I dodici fogli, nell'ordine di cascata (`FOGLI` in `tools/build.mjs`; l'ordine conta):

| Foglio | Cosa contiene |
|---|---|
| `font.css` | DM Sans variabile ospitata in casa |
| `tokens.css` | **unica fonte di verità**: colori, tipografia, spazi, raggi, durate, curve, z-index |
| `type.css` | la scala tipografica |
| `base.css` | reset, contenitori, CTA, card, particella, maschera a scalinata, tocco |
| `chrome.css` | barra annuncio, nav, card del menu, piastra CTA del telefono, footer |
| `sfondi.css` | **il palco**: le sette atmosfere, la torcia, la polvere, la lama di luce, la tela dei cubi |
| `sections.css` | le sezioni della home e i componenti condivisi |
| `infografica.css` | il contro-esempio (la caduta in tre strati, il conto 4 → 3 → 0) |
| `racconto.css` | la staffetta (il metodo), il nastro, il finale |
| `pagine.css` | le pagine interne (aperture, DNA, Team, Fatturare³, Candidatura…) |
| `motion.css` | ingressi, titoli che salgono, sipario, passaggi fra le pagine |
| `interazioni.css` | cursore ad anello, luce al passaggio, barra di avanzamento |

### Il palco

Un solo fondo fisso (`.palco`, z-index −1) dietro tutta la pagina; le sezioni sono trasparenti e
**dichiarano** la loro luce (`sf--fuoco`, `data-atmo`…). Sette atmosfere in dissolvenza incrociata:
nero, brace, alba, radente, notte (l'unica fredda), pozzo, fuoco (una sola, sotto il problema). Nella
home cambia luce una volta per capitolo. Ad alto contrasto le atmosfere si spengono.

### Il motion

- **Tre gesti**: il gradino (foto e pannelli scoperti da quattro colonne sfalsate), la riga (il testo
  sale in verticale dentro una maschera o si accende alla linea di lettura), la luce (segue il cursore,
  la superficie resta ferma). Una curva d'ingresso: `--ease-salita`.
- Molto CSS nativo legato allo scroll (`animation-timeline: view()`), GSAP **solo in home** (tetto e
  staffetta), **nessuno smooth scroll** globale (il pubblico è su desktop Windows con la rotella).
- **3D WebGL** (three.js ridotto, una build sola per tutte le scene): i contatti dell'hero, l'elica del
  DNA, i cubi della home. Si scaricano dopo il load o quando servono, si fermano fuori schermo, sotto il
  menu e a scheda nascosta. **Cancello** `html.vuole-3d`: mai con movimento ridotto, risparmio dati o
  poca memoria (`deviceMemory < 3`); l'elica del DNA solo desktop con puntatore fine.
- **3D di CSS** legato allo scroll, mai al cursore: titoli che si alzano ruotando, pannelli che si
  alzano dal tavolo, ventagli di card, il cubo della staffetta.
- Passaggi fra le pagine con View Transitions fra documenti; dove mancano, il sipario a quattro gradini.
- `prefers-reduced-motion` è gestito **a token** (`--travel` a zero, la dissolvenza resta). **Mai**
  `*{animation:none!important}`: farebbe sparire ogni elemento con `fill-mode: both` che parte da
  `opacity: 0`. A movimento ridotto il sito è fermo e il 3D non si scarica.

---

## 5 · Le pagine

Otto pagine. Il menu è una card gigante (anche su desktop) con sette voci: Metodo · Risultati · DNA ·
Team · Eventi · Podcast (con il logo) · Candidatura.

| Pagina | Contenuto |
|---|---|
| `index.html` | copertina, sei capitoli, Dove siamo, finale (sotto) |
| `metodo.html` | i quattro reparti e i tre passaggi; tabella di cosa entra e cosa esce, filtrabile per reparto (sul telefono parte da Pubblicità) |
| `risultati.html` | i numeri, le schede, i fascicoli, i 33 settori, le recensioni video (quattro) |
| `dna.html` | storia, politica della qualità, **i dieci principi** (presi parola per parola da `/dna/` del cliente) come scala a chiocciola attorno all'elica |
| `team.html` | il marchio fatto di volti che cambiano da soli, i fondatori, l'ufficio, lavora con noi |
| `eventi.html` | **in lavorazione** («Work in progress»); la pagina completa del Sales Process Day è in `pages/_nascoste/eventi.html` |
| `fatturare.html` | il podcast Fatturare³ e i due libri con il link ad Amazon (gli articoli li ha tolti il cliente) |
| `candidatura.html` | chi entra e chi no, form con squalifica in tempo reale (sotto 1 M€ porta al podcast), Dove siamo |

### La sequenza della home

1. **Copertina** — hero con i contatti 3D attorno al titolo, poi i loghi dei clienti
2. **01 Il problema** — la caduta (due mani, il cubo che cade) e il conto 4 → 3 → 0; accanto al titolo
   alcuni cubi 3D cadono davvero
3. **02 La soluzione** — il tetto (i quattro reparti sotto la trave) e cosa facciamo
4. **03 Il metodo** — la staffetta: il percorso dei passaggi con il cubo che li accende
5. **04 I risultati** — i cartelli, i numeri a unità, le testimonianze video (il nastro delle schede dei clienti
   è stato tolto il 01.12, da home e da Risultati)
6. **05 Le persone** — la squadra (carosello a ventaglio; la giostra 3D provata il 01.12 è stata tolta) (sotto i 700px: tre per vista, scorrimento continuo con pausa)
7. **06 Il podcast**
8. **Dove siamo** — centrata, mappa vera, le sedi
9. **Finale** — FATTURARE ×3 a filo sinistro con il braccio che alza il cubo; i contatti arancioni
   ci volano dentro, poi la luce va ad accendere il CTA (su desktop la scena resta ferma per uno schermo)

L'ordine e le ragioni sono scritti nel commento in testa a `pages/index.html`.

---

## 6 · Regole non negoziabili

### Decisioni prese **con il cliente** (non disfarle senza chiedere)

| Regola | Quando, perché |
|---|---|
| **Niente parentesi quadre** negli occhielli | erano la firma del riferimento, il cliente le ha fatte togliere |
| **Mai IBM Plex Mono** — «non voglio mai più vederlo» | tutto è DM Sans, anche le meta |
| **Il logo è il file vero**, mai ridisegnato | un logo non si ridisegna: si usa |
| **Nessun nome di persona** nella sezione metodo | i referenti stanno solo sulla pagina Team |
| **Niente quadratini arancioni** sulle card del team e dei reparti | etichetta tipografica con filetto; icona + numero fantasma |
| **Mai testo bianco su arancione** | 2,49:1 |
| **Un solo bottone arancione per schermo**: è la candidatura | gli altri inviti primari sono bianchi; il sito lo fa rispettare da solo (`html.cta-gemello`) |
| **Niente elementi fluttuanti «senza casa»** | «gli elementi fluttuanti senza casa rendono tutto disordinato»: ogni oggetto decorativo ha un posto nel racconto |
| **I cubi 3D**: l'hero più due momenti della home (cadono, arrivano), «senza esagerare» | 16.10: non aggiungerne altrove |
| **Non inventare testi né dati** | i segnaposto sono dichiarati (§7) |
| Francesco Piergianni rimosso; Paola Russo tolta dal team (16.10) | dati, asset e copy ripuliti (la foto di Paola resta in `src/assets/team-webp/`) |
| Fascia ISO rimossa | conteneva solo segnaposto |
| Footer senza i quattro pallini della chiusa | «togli quei pallini» (16.10) |
| «Dove siamo» centrata e con quel titolo; **la mappa si carica da sola, sempre** | 16.10 (⚠ cookie: WORKLOG §6) |
| Podcast nel menu con il logo; i libri portano ad Amazon; articoli tolti | 16.10 |
| Eventi: pagina «Work in progress», l'originale nascosta | 16.10 |
| Il badge del numero verde è l'immagine del cliente, mai ridisegnato | 20.10 |
| Il finale: era il **muro FATTURARE centrato** (decisione del cliente); su richiesta dell'agenzia («questa parte non mi piace») è il finale con la foto, payoff a filo sinistro | da confermare con il cliente finale |
| La staffetta con card e linea (agenzia, 15.10) | il cliente aveva bocciato la «macchina» del giro 3: da confermare |
| Le schede-risultato senza la riga della fonte (agenzia, 15.10) | ⚠ vedi §7 |

> **Filippo Farronato** non è mai stato nei dati: la pagina `/team-2/` del cliente non lo include.
> Se è in azienda, va aggiunto — non è stato "rimosso".

### Regole tecniche (scoperte sul campo, costano tempo se si riscoprono)

- **`animation-delay` è IGNORATO sulle timeline scroll-driven.** Lo stagger si fa spostando
  `animation-range-start`.
- **Mai animare `width`, `height`, `font-size`, `font-weight`, `font-variation-settings`**: non sono
  compositabili; `font-variation-settings` fa rifloware il testo e produce CLS.
- **Il reset `img{max-width:100%}` clampa il `width:400%`** della maschera a scalinata: lì serve
  `max-width: none`.
- **Con `aspect-ratio`, un `min-height` si trasferisce alla larghezza**: la mappa di Dove siamo
  sporgeva dallo schermo. Solo proporzioni, mai un'altezza minima.
- **Una `<canvas>` è un elemento sostituito**: con `height: auto` resta alta 150px (la misura di
  default). Altezza esplicita.
- **Griglia CSS:** una colonna non scende sotto il `min-content` dei figli. Serve `min-width: 0`.
- **Media query duplicate fra fogli diversi**: a parità di specificità vince l'ultimo nella cascata
  (`FOGLI`). `sections.css` arriva dopo `chrome.css`: una regola del footer va ripetuta lì.
- **`document.fonts.ready.then(() => ScrollTrigger.refresh())`** è obbligatorio, o start/end sono
  calcolati sulle metriche del fallback. **Mai `.set({display:'none'})` dentro una timeline pinnata.**
- **WebGL:** three.js arriva **solo** da `/js/vendor/three-sp.min.js` (un modulo, in cache per tutte le
  scene; mai dal CDN). I programmi si compilano con `renderer.compileAsync` **prima** del primo
  fotogramma: senza, il primo fotogramma bloccava il thread (sul telefono TBT ~220 ms, contro 8–17 ms). Se
  serve una classe di three che non c'è, si aggiunge in `tools/three-sp.entry.js` e si rifà il bundle.
- **`fetchpriority="high"` sulle foto d'apertura peggiora l'LCP** (2,3 → 3,0 s): provato, lasciato basso.
- **`Intl.NumberFormat('it-IT')` non raggruppa i numeri di quattro cifre** («1000»): i contatori usano
  un formattatore con la regex `/\B(?=(\d{3})+(?!\d))/g`.
- **Le immagini `loading="lazy"`** non sono caricate finché non si avvicinano: test e catture devono
  portarle in vista prima di controllarle.
- **Modifiche con script:** per sostituzioni su più righe conviene uno script Node con `split/join`
  scritto su file; un heredoc di bash può perdere le barre rovesciate delle regex.
- **Il pane del browser di Claude Code non segue lo scroll sotto emulazione del viewport** e i suoi
  `clientWidth`/`innerWidth` diventano incoerenti. Per gli sbordi e le sezioni lontane si usa
  Playwright CLI (§11), o una pagina temporanea in `src/_dev/`.

### Regole di contenuto

- **Un solo valore per concetto.** Il sito vecchio dichiara numeri diversi per la stessa cosa: qui si
  pubblica quello **verificabile** (le persone sono quelle della pagina Team).
- **Ogni cifra in formato italiano** (punto delle migliaia, virgola dei decimali). Il simbolo `$` non
  esiste nel sito.
- **Le schede-risultato:** nei dati restano `prov: true`. Dal 15.10 non mostrano più la fonte
  (decisione dell'agenzia): online vanno solo con i numeri veri e la liberatoria firmata (§7).
- I segnaposto nel codice sono marcati `prov: true` in `dati.js` e `[da cliente]` / `.todo` nelle
  pagine: è così che si trova cosa manca.

---

## 7 · Cosa manca dal cliente — i bloccanti

Il **numero verde è arrivato il 20.10**: 800 411 001, con il suo badge (§8). Si cambia in un solo
punto, `const TEL` in cima a `tools/build.mjs`; con `null` spariscono badge e «Chiama».

Ancora aperti (dettaglio e stato in `WORKLOG.md` §6):

| Cosa | Dove serve |
|---|---|
| **Schede-risultato reali con liberatoria firmata** ⚠ prima di andare online | `PROVE` in `dati.js` — oggi sembrano definitive |
| **I tre passaggi di consegna**: chi passa cosa a chi, SLA, strumento, responsabile | la scena del metodo |
| **Fascicoli clienti**, candidature per trimestre, **elenco reale dei 33 settori**, durata media del rapporto | Risultati, Candidatura |
| **Certificato ISO**: norma, ente, numero, scadenza + PDF | il link «Certificazione» è un segnaposto dichiarato |
| Ragione sociale, P.IVA, REA, capitale | nel footer da fonti pubbliche: da confermare sulla visura |
| **Copertine dei libri**; podcast: ID dell'ultimo episodio, link Spotify e Apple Podcasts | Fatturare³ |
| **Data della prossima edizione** del Sales Process Day | menu e pagina Eventi |
| **Invio vero dei moduli** (CRM o servizio) + una riga sulla privacy accanto al bottone | Candidatura (oggi controlla ma non spedisce) |
| Il reparto di **Andrea Berrini** (messo in Marketing) | Team |
| Il **logo con i punti** («FATTURARE. FATTURARE. FATTURARE.») o il vettoriale | il file HD consegnato ha le virgole |

### Decisioni da prendere con il cliente

- **Mappa e cookie:** la mappa di Google si carica da sola (richiesta del cliente) e scrive cookie di
  terze parti. Serve il blocco preventivo (es. iubenda, già usato per le policy) o tornare al clic.
- **Dominio:** quando e come salesprocess.it passa al progetto Vercel; `const SITO` per og:image.
- **Lo stack:** deciso il 01.12, il sito vive su WordPress: tema `spit` su salesprocess.it, vedi §13.
- **Le foto generate** (Higgsfield, sedici, nessun volto riconoscibile): dichiararle o sostituirle con
  scatti veri; gli originali 2k (64 MB) sono nella storia di git (lasciarli, LFS o fuori).
- **Il repository è pubblico:** se HANDOFF, WORKLOG, documenti e originali non devono esserlo, va reso
  privato.

---

## 8 · Provenienza degli asset

Tutto dal cliente, niente stock, tranne le sedici foto generate (dichiarate sopra).

| Asset | Origine | Note |
|---|---|---|
| `brand/logo*.webp` | PNG 4118×1001 fornito dal cliente | varianti ritagliate dallo stesso file |
| `brand/mark.svg` | **ricostruito** misurando il PNG | 5 quadrati in scalinata. ⚠ serve il vettoriale originale |
| `favicon.ico`, `brand/favicon.svg`, `apple-touch-icon.png` | l'icona del marchio (16.10) | |
| `brand/numero-verde.webp` | badge fornito il 20.10 | 162×58, ritagliato solo il margine trasparente; originale in `assets-src/brand/` |
| `podcast/fatturare-logo.webp` | allegato in chat (15.10), 300×300 | originale in `assets-src/podcast/` |
| `webp/hand-*`, `webp/extra-*` | foto del sito attuale | mani nere su trasparente con oggetto arancione |
| `foto/*` | in parte generate (Higgsfield) | elenco, uso e prompt in `assets-src/higgsfield/provenienza.json` |
| `clients-white/*.png` | 25 loghi clienti dal sito | ricolorati in bianco |
| `team-webp/*.webp` | ritratti da `/team-2/`; Berrini dal 16.10 | originali in `assets-src/team*/` |
| `video/*.webp` | locandine dei 4 video reali | 3 YouTube + 1 Vimeo |

**I video sono reali**, con il nome giusto accanto a ciascuno:

| Cliente | Piattaforma | ID |
|---|---|---|
| Alessandro Cianflone | Vimeo | `1135278717` |
| Roberto Straniero | YouTube | `nw8QUpAVD-4` |
| Alessandro Scuderi | YouTube | `7yS2POkFDb4` |
| Claudia Petrazzuolo | YouTube | `y47Ho--fc28` |

I video si caricano **solo al click** (facciata con la locandina). La mappa invece si carica da sola,
per decisione del cliente (§7).

---

## 9 · Accessibilità e prestazioni — stato

- **Lighthouse mobile** (16–20.10): tutte le pagine fra 95 e 99 di prestazioni (Home 96, Metodo 99),
  accessibilità, buone pratiche e SEO 100, CLS 0. Su spit-restyle.vercel.app la SEO segna 63 solo per
  il `noindex` voluto.
- Contrasti verificati sui token; `--c-t4` (3,8:1) solo per testo ≥ 24px o glifi decorativi.
- Una sola `h1` per pagina, un solo `<main>`, `lang="it"`, due livelli di titolo senza salti.
- Tutte le immagini hanno `alt`; i campi hanno `<label>` visibile.
- Focus ring arancione 2px; il menu è un dialogo (fuoco intrappolato, Esc chiude e rende il fuoco).
- Bottoni di pausa veri sui movimenti automatici (il nastro delle schede, la squadra, i volti del Team);
  i loghi si fermano al passaggio del cursore e fuori schermo. A movimento ridotto il sito è fermo e il
  3D non si scarica.
- Bersagli touch ≥ 44px sui puntatori grossolani; nessun testo sotto 12px.
- Skip link, e uno per saltare la scena pinnata; nessun `href="#"`.

**Non verificato:** LCP e INP su hardware reale; la tastiera dentro la scena pinnata.

---

## 10 · Dove trovare il resto

| File | Cosa |
|---|---|
| `WORKLOG.md` | **il diario**: §1 audit iniziale, §2 direzione, §3 tutte le fasi con la verifica, §4 scelte, §5 problemi, §6 **da decidere insieme** |
| `DESIGN.md` | **il design system vigente**: panoramica, colori, tipografia, elevazione, componenti, do e don't |
| `PRODUCT.md` | il contesto del prodotto: pubblico, obiettivi, cosa c'è e cosa manca |
| `.impeccable/design.json` | il file laterale di DESIGN.md (token, motion, componenti, in forma di dati) |
| `docs/superpowers/specs/2026-09-09-…-design.md` | la spec iniziale: processo, decisione, vincoli |
| `docs/research/` | la ricerca iniziale (SINTESI descrive una direzione superata: valgono la legge dell'arancio, il contrasto, le ricette di motion) |
| `docs/prima-dopo/` | le coppie prima/dopo scelte |
| `tools/qa/` | test e audit (§11) |

---

## 11 · Verifica e comandi utili

```bash
node tools/build.mjs                               # ricostruisce src/ da pages/ e dai fogli
node tools/serve.mjs                               # http://localhost:4321

# test funzionali (46): una riga OK/FAIL per test, devono essere tutti OK
playwright-cli open about:blank                    # solo se la sessione di Playwright è chiusa
playwright-cli --raw run-code --filename=tools/qa/funzioni.js

# audit visivo a tutte le larghezze, poi il riassunto (sbordi, tocco < 44px, testo < 12px, alt, console)
bash tools/qa/run-audit.sh qa/audit-xx 1440 1024 768 390 360
node tools/qa/riassunto.mjs qa/audit-xx

# Lighthouse mobile
npx -y lighthouse@12.6.1 http://localhost:4321/ --form-factor=mobile --output=json \
  --output-path=lh.json --chrome-flags="--headless=new" --quiet

grep -rn "prov: true" src/js/dati.js               # i dati provvisori
grep -rn "da cliente\|\.todo" pages/               # i segnaposto nelle pagine
grep -n "const TEL" tools/build.mjs                # il numero verde
```

Come si chiude un giro: build → catture con Playwright a 1440 e 390 (e 1024/360 se il layout cambia),
con uno script `run-code` e `isMobile/hasTouch` per il telefono → test funzionali → controllo a
movimento ridotto (`reducedMotion: 'reduce'`: niente movimento, niente 3D) → Lighthouse se cambia il
caricamento → WORKLOG/DESIGN → commit e push sui due rami → controllo che spit-restyle.vercel.app sia
aggiornato. Le catture vanno in `qa/` o nella cartella temporanea della sessione, non nel repository.

---

## 12 · Prompt per la nuova sessione

Da incollare nella prima richiesta della nuova sessione di Claude Code, aperta su questa cartella:

```text
Riprendi il restyling del sito Sales Process Italia in questa cartella
(C:\Users\UTENTE\Desktop\Nuovo sito spit, ramo restyling-wow).

Prima di toccare qualsiasi cosa:
1. Leggi HANDOFF.md per intero. Il §0 contiene le mie regole di lavoro e sono vincolanti: lavori
   dall'inizio alla fine senza chiedermi conferme, un commit per ogni modifica, dopo ogni commit
   push su restyling-wow e su main (git push origin restyling-wow && git push origin
   restyling-wow:main), niente azioni distruttive o irreversibili (le annoti in WORKLOG.md §6).
   Il §6 contiene le decisioni del cliente da non disfare.
2. Leggi WORKLOG.md: il §6 «Da decidere insieme» e le voci del §3 dal 15.10 in poi.
3. Leggi DESIGN.md (il design system vigente) e PRODUCT.md.
4. Controlla lo stato: git status e git log -5; node tools/build.mjs; avvia il server
   (node tools/serve.mjs, porta 4321); lancia i test con
   playwright-cli --raw run-code --filename=tools/qa/funzioni.js (devono essere 46 OK;
   se Playwright dice che la sessione è chiusa, prima playwright-cli open about:blank).

Poi rispondimi in italiano con: lo stato in cinque righe, l'ultimo commit, l'esito dei test e le tre
cose aperte più importanti del WORKLOG §6. Non cambiare niente finché non ti do la prossima richiesta.
```

---

## 13 · WordPress — dove vive il sito adesso

Dal 01.12.2026 il sito è un **tema WordPress** su **https://salesprocess.it** (installazione GoDaddy, gestita
con **Novamira**: connettore MCP `novamira-salesprocess-it`). Vercel (`spit-restyle.vercel.app`) resta come
anteprima statica finché il flusso di lavoro non passa del tutto a WordPress.

**Come si lavora (vale da ora, insieme alle regole del §0):** le modifiche al sito vanno **su WordPress**.
Si scrive nei sorgenti di sempre (`pages/`, i fogli in `src/css/`, gli script in `src/js/`), si rigenera, si
carica sul sito. Un commit per ogni modifica e il push sui due rami continuano a valere.

```bash
node tools/build-wp.mjs        # ricostruisce src/ e scrive wordpress/dist/spit/ e wordpress/dist/spit.zip
```

Poi il **deploy** (lo fa Claude con il connettore Novamira; lo zip non si carica a mano):
1. `novamira/create-upload-link` con `path: wp-content/uploads/spit-deploy/spit.zip`, `overwrite: true`;
2. `curl -X PUT -H "X-Novamira-Upload-Token: …" --data-binary @wordpress/dist/spit.zip <upload_url>`;
3. `novamira/execute-php`: `WP_Filesystem(); unzip_file(zip, get_theme_root());` e, finito, cancellare
   `wp-content/uploads/spit-deploy/`.
4. **Svuotare la cache dell'hosting** (GoDaddy + Cloudflare), altrimenti il sito pubblico resta quello vecchio:
   nello stesso `execute-php` `$GLOBALS['wpaas_cache_class']->do_ban_no_flush();` (parte a fine richiesta;
   `ban()` chiamato a mano non fa nulla). Verifica: `curl -sI https://salesprocess.it/` → `CF-Cache-Status: MISS`
   e la nuova versione nel `sito.css?ver=`. Attenzione: l'hosting dice ai browser di tenere l'HTML per 31 giorni
   (`max-age=2678400`, non modificabile dal tema): per guardare una modifica subito, finestra in incognito o
   ricarica forzata. Con Playwright su salesprocess.it usare `waitUntil: 'load'` (`networkidle` non arriva mai).

Per un ritocco ai soli CSS/JS/immagini basta lo stesso giro; i file PHP non si scrivono con `write-file`
(WordPress li accetta solo nella sandbox): vanno nello zip.

### Com'è fatto il tema (`wordpress/`)

| Cosa | Dove |
|---|---|
| Header, footer, home e template delle pagine | **generati** da `tools/build-wp.mjs` (non si modificano in `dist/`) |
| `functions.php`, `inc/` (`setup`, `assets`, `team`, `blog`, `helpers`) | scritti a mano in `wordpress/tema/` |
| Blog: `index.php`, `home.php`, `single.php`, `page.php`, `404.php`, `parts/`, `css/blog.css` | scritti a mano in `wordpress/tema/` |
| Foglio, script, asset | copiati da `src/` con i percorsi riscritti (`/assets/…` → `/wp-content/themes/spit/assets/…`) |

Cosa cambia rispetto al sito statico: indirizzi `/metodo/` (non `.html`, con 301 dai vecchi); titoli, meta e
og/twitter li scrive **Yoast** (titolo e descrizione di ogni pagina sono nei commenti `title:`/`desc:` di
`pages/*.html` e stanno nei campi Yoast delle pagine: cambiando il commento si aggiorna anche Yoast a mano);
`body[data-pagina]` lo dà `spit_slug()`; la pagina in cui sei nel menu (`aria-current`) e il bottone di
candidatura li decidono `spit_cur()` e `spit_cand()`.

### Pagine e contenuti in WordPress

- **Pagine** (slug = template `templates/pagina-<slug>.php`): home (`front-page.php`), `metodo`, `risultati`,
  `dna`, `team`, `eventi`, `fatturare` (si chiama «Podcast»), `candidatura`. Il testo sta nei template,
  non nell'editor: si cambia in `pages/*.html` e si fa il deploy.
- **Team**: tipo di contenuto «Team» (campi personalizzati di `inc/team.php`, nessun plugin di campi):
  ritratto, ruolo, reparto, avvicinamento e centro del volto, spunta «fondatore» con qualifica, punti e nota.
  Aggiungere o togliere una persona si fa dal menu **Team** di WordPress, senza deploy.
  Il rendering resta in `dati.js` (`window.SPIT_VOLTI`, con l'elenco di prima come ripiego).
- **Blog**: pagina «Blog» **privata** e impostata come pagina degli articoli; elenca da sola gli «Articoli».
  **Nascosto** finché la pagina non è pubblicata: 404 per chi non è amministratore, noindex, nessun link.
  Per metterlo online: pubblicare la pagina Blog e togliere il noindex dalla sua scheda Yoast. Permalink
  degli articoli `/blog/nome/`. Nessun testo inventato: titolo e sommario sono quelli della pagina Blog.
- **Yoast SEO** configurato (organizzazione, social, immagine di default `og.jpg`, archivi autore e data
  spenti, tracciamento spento). Indicizzazione dei motori **attiva** (richiesta del 01.12).
- **Non c'è un menu di WordPress**: la card del menu è nel codice, come prima (`VOCI_MENU` in `build.mjs`).
- Non portata: la pagina Eventi completa (`pages/_nascoste/eventi.html`): il generatore legge `src/`, che
  non la contiene.

### Approvazioni di Novamira

Le azioni che installano plugin o cambiano molto il sito aspettano l'approvazione dell'utente in
*Novamira → AI Activity*; Claude non approva mai da solo. Il 01.12 l'utente ha abbassato il livello, quindi
oggi le chiamate partono senza attesa; ogni chiamata che cambia il sito porta comunque la sua
descrizione (`review`).

### Da guardare ancora

- Prestazioni su WordPress (Lighthouse), con i due script che l'hosting aggiunge (`wsimg.com`).
- Hero 3D e scena pinnata su un browser vero (nel browser di prova il 3D si spegne come su Vercel).
- Cookie e mappa, il dominio `www`, i bloccanti del cliente del §7: valgono come prima, adesso sono
  anche problemi del sito pubblico su salesprocess.it.
