/* Test funzionali per `playwright-cli run-code --filename=tools/qa/funzioni.js`.
   Verifica che il restyling non abbia rotto niente di ciò che il sito FA:
   form con squalifica, filtri della tabella, facciate di video e mappa,
   comandi dei caroselli, chiusura della barra, link interni.            */
async page => {
  const B = 'http://localhost:4321';
  const esiti = [];
  const ok = (nome, cond, info = '') => esiti.push((cond ? 'OK   ' : 'FAIL ') + nome + (info ? ' · ' + info : ''));
  const ctx = await page.context().browser().newContext({ viewport: { width: 1440, height: 900 } });
  const p = await ctx.newPage();
  const errori = [];
  p.on('pageerror', e => errori.push(String(e).slice(0, 160)));
  /* «unload is not allowed»: lo scrive Chrome per gli embed di terze parti (Vimeo, YouTube, mappa);
     il nostro codice non usa unload. Escluso solo questo messaggio, tutti gli altri errori contano. */
  p.on('console', m => {
    if (m.type() !== 'error') return;
    if (/Permissions policy violation: unload is not allowed/.test(m.text())) return;
    errori.push(m.text().slice(0, 160));
  });

  /* 1 · candidatura: squalifica in tempo reale e invio */
  await p.goto(B + '/candidatura.html', { waitUntil: 'networkidle' });
  await p.selectOption('#f-fatturato', 'sotto1');
  ok('candidatura: squalifica visibile sotto 1 M€', await p.isVisible('#squalifica'));
  ok('candidatura: etichetta → podcast', (await p.textContent('#form-submit .cta__label')).includes('podcast'));
  await p.selectOption('#f-fatturato', '2-3');
  ok('candidatura: squalifica nascosta a 2–3 M€', !(await p.isVisible('#squalifica')));
  await p.fill('#f-azienda', 'Prova Srl'); await p.fill('#f-settore', 'Test'); await p.fill('#f-nome', 'Test, titolare'); await p.fill('#f-tel', '0000000');
  await p.click('#form-submit');
  ok('candidatura: invio blocca il bottone', await p.isDisabled('#form-submit'), await p.textContent('#form-submit'));

  /* 2 · eventi (16.10): la pagina in lavorazione; quella del Sales Process
     Day è nascosta (pages/_nascoste/eventi.html) */
  await p.goto(B + '/eventi.html', { waitUntil: 'networkidle' });
  ok('eventi: la pagina è in lavorazione, senza form', (await p.textContent('h1')).replace(/\s+/g, ' ').includes('Work in progress') && (await p.locator('#form').count()) === 0);
  ok('eventi: si va alla candidatura e al podcast', (await p.locator('.testa-pag a[href="/candidatura.html"]').count()) === 1 && (await p.locator('.testa-pag a[href="/fatturare.html"]').count()) === 1);

  /* 3 · metodo: filtri della tabella */
  await p.goto(B + '/metodo.html', { waitUntil: 'networkidle' });
  const righe0 = await p.locator('#tabella-body tr').count();
  await p.click('#tab-filtri .chip[data-f="marketing"]');
  await p.waitForTimeout(400);
  const righe1 = await p.locator('#tabella-body tr').count();
  ok('metodo: filtro Marketing', righe0 === 12 && righe1 === 3, `${righe0} → ${righe1} · "${await p.textContent('#tab-conta')}"`);
  ok('metodo: aria-pressed sul filtro', (await p.getAttribute('#tab-filtri .chip[data-f="marketing"]', 'aria-pressed')) === 'true');

  /* 4 · home: video a facciata, mappa a facciata, pausa, barra */
  await p.goto(B + '/', { waitUntil: 'networkidle' });
  ok('home: nessun video caricato prima del clic', (await p.locator('.vid iframe').count()) === 0);
  await p.locator('.vid').first().scrollIntoViewIfNeeded();
  await p.locator('.vid').first().click();
  await p.waitForTimeout(300);
  ok('home: il video entra al click', (await p.locator('.vid iframe').count()) === 1, await p.locator('.vid iframe').first().getAttribute('src').catch(() => ''));
  /* 16.10: «la mappa deve caricarsi da sola, sempre» */
  ok('home: la mappa è in pagina, senza clic', (await p.locator('#mappa iframe').count()) === 1 && (await p.locator('.mappa__btn').count()) === 0);
  await p.locator('#squadra-pausa').scrollIntoViewIfNeeded();
  await p.click('#squadra-pausa');
  ok('home: pausa della giostra', (await p.getAttribute('#squadra-pausa', 'aria-pressed')) === 'true', await p.getAttribute('#squadra-pausa', 'aria-label'));
  await p.click('#squadra-pausa');
  await p.locator('#sq-next').scrollIntoViewIfNeeded();
  const t0 = await p.evaluate(() => getComputedStyle(document.querySelector('#squadra-pista')).transform);
  await p.click('#sq-next'); await p.waitForTimeout(600);
  const t1 = await p.evaluate(() => getComputedStyle(document.querySelector('#squadra-pista')).transform);
  ok('home: freccia della squadra sposta la pista', t0 !== t1);
  await p.evaluate(() => scrollTo(0, 0));
  await p.click('#barra-x');
  ok('home: chiusura barra', await p.evaluate(() => document.documentElement.classList.contains('barra-off') && localStorage.getItem('barra-collabora') === 'off'));

  /* 4a · il numero verde (20.10): il badge nel piè di pagina e «Chiama»
     nella nav portano allo stesso numero */
  await p.locator('.footer .verde img').scrollIntoViewIfNeeded();
  await p.waitForFunction(() => { const i = document.querySelector('.footer .verde img'); return i && i.complete && i.naturalWidth > 0; }, null, { timeout: 6000 }).catch(() => {});
  const verde = await p.evaluate(() => {
    const a = document.querySelector('.footer .verde'), i = a && a.querySelector('img'), n = document.querySelector('.nav__login');
    return { badge: a && a.getAttribute('href'), img: !!(i && i.complete && i.naturalWidth > 0), alt: i && i.alt, nav: n && n.getAttribute('href') };
  });
  ok('footer: il numero verde è il badge e chiama 800 411 001', verde.badge === 'tel:800411001' && verde.img && verde.alt === 'Numero Verde 800 411 001', JSON.stringify(verde));
  ok('nav: «Chiama» porta allo stesso numero', verde.nav === 'tel:800411001');
  await p.evaluate(() => scrollTo({ top: 0, behavior: 'instant' }));

  /* 4b · il menu a card (giro 4): apre, tiene il fuoco, chiude con Esc e
     con un clic sul velo, rende il fuoco al bottone, blocca lo scroll */
  await p.click('#burger'); await p.waitForTimeout(800);
  ok('menu: si apre', await p.evaluate(() => !document.querySelector('#menu').hidden && document.querySelector('#menu').classList.contains('is-on')
    && document.querySelector('#burger').getAttribute('aria-expanded') === 'true'));
  ok('menu: blocca lo scroll della pagina', await p.evaluate(() => getComputedStyle(document.documentElement).overflow === 'hidden'));
  for (let i = 0; i < 16; i++) await p.keyboard.press('Tab');
  ok('menu: il Tab resta nella card', await p.evaluate(() => document.querySelector('.menu__card').contains(document.activeElement)));
  await p.hover('.menu__voci a[data-foto="eventi-biglietto"]'); await p.waitForTimeout(500);
  ok('menu: anteprima della voce', await p.evaluate(() => document.querySelector('.menu__ant.is-on')?.dataset.foto === 'eventi-biglietto'));
  await p.keyboard.press('Escape'); await p.waitForTimeout(600);
  ok('menu: Esc chiude e rende il fuoco', await p.evaluate(() => document.querySelector('#menu').hidden && document.activeElement?.id === 'burger'
    && getComputedStyle(document.documentElement).overflow !== 'hidden'));
  await p.click('#burger'); await p.waitForTimeout(800);
  await p.mouse.click(4, 450); await p.waitForTimeout(600);
  ok('menu: clic sul velo chiude', await p.evaluate(() => document.querySelector('#menu').hidden));
  await p.click('#burger'); await p.waitForTimeout(800);
  await p.click('.menu__voci a[href="/metodo.html"]');
  await p.waitForLoadState('domcontentloaded');
  ok('menu: la voce porta alla pagina', p.url().endsWith('/metodo.html'));

  /* 4c · risultati: le recensioni video (16.10), lo stesso lettore della
     home: niente iframe al caricamento, dalla scaletta si sceglie e parte */
  await p.goto(B + '/risultati.html', { waitUntil: 'networkidle' });
  ok('risultati: le recensioni video ci sono', (await p.locator('#testimonianze .video__voce').count()) === 4);
  ok('risultati: nessun video caricato prima del clic', (await p.locator('#testimonianze iframe').count()) === 0);
  await p.locator('#testimonianze .video__voce[data-i="2"]').scrollIntoViewIfNeeded();
  await p.click('#testimonianze .video__voce[data-i="2"]'); await p.waitForTimeout(500);
  ok('risultati: la scaletta fa partire il video scelto',
    (await p.locator('#testimonianze .video__palco iframe').count()) === 1
    && (await p.getAttribute('#testimonianze .video__voce[data-i="2"]', 'aria-pressed')) === 'true',
    await p.locator('#testimonianze .video__palco iframe').first().getAttribute('src').catch(() => ''));
  /* 4d · team: il marchio fatto di volti si rinnova da solo (16.10) */
  await p.goto(B + '/team.html', { waitUntil: 'networkidle' });
  await p.mouse.move(4, 300);
  const facce0 = await p.$$eval('#scala-volti img', a => a.map(i => i.getAttribute('src')).join());
  await p.waitForTimeout(7000);
  const facce1 = await p.$$eval('#scala-volti img', a => a.map(i => i.getAttribute('src')).join());
  const doppie = await p.$$eval('#scala-volti img', a => a.length - new Set(a.map(i => i.getAttribute('src'))).size);
  ok('team: i volti del marchio cambiano da soli, senza doppioni', facce0 !== facce1 && doppie === 0, facce1.replace(/\/assets\/team-webp\//g, '').replace(/-400\.webp/g, ''));
  await p.click('#scala-volti .scala-volti__pausa');
  /* un giro già partito finisce: si conta da dopo */
  await p.mouse.move(4, 300); await p.waitForTimeout(900);
  const facce2 =await p.$$eval('#scala-volti img', a => a.map(i => i.getAttribute('src')).join());
  await p.mouse.move(4, 300); await p.waitForTimeout(3600);
  const facce3 = await p.$$eval('#scala-volti img', a => a.map(i => i.getAttribute('src')).join());
  ok('team: il bottone ferma i volti', (await p.getAttribute('#scala-volti .scala-volti__pausa', 'aria-pressed')) === 'true' && facce2 === facce3);
  await p.goto(B + '/', { waitUntil: 'networkidle' });

  /* 5 · tutti i link interni rispondono 200 */
  const link = new Set();
  for (const pg of ['/', '/metodo.html', '/risultati.html', '/dna.html', '/team.html', '/eventi.html', '/fatturare.html', '/candidatura.html']) {
    await p.goto(B + pg, { waitUntil: 'domcontentloaded' });
    for (const h of await p.$$eval('a[href^="/"]', as => as.map(a => a.getAttribute('href')))) link.add(h);
    for (const id of await p.$$eval('a[href^="#"]', as => as.map(a => a.getAttribute('href')))) {
      if (id.length > 1) ok(`ancora ${pg}${id}`, await p.$(id) !== null);
    }
  }
  const rotti = [];
  for (const h of link) {
    const [url, hash] = h.split('#');
    const r = await p.request.get(B + url);
    if (r.status() !== 200) rotti.push(h + ' → ' + r.status());
    if (hash) { await p.goto(B + url, { waitUntil: 'domcontentloaded' }); if (!(await p.$('#' + hash))) rotti.push(h + ' → ancora mancante'); }
  }
  ok(`link interni (${link.size})`, rotti.length === 0, rotti.join(', '));
  ok('nessun errore JS durante i test', errori.length === 0, errori.slice(0, 2).join(' | '));
  await ctx.close();
  return esiti.join('\n');
}
