const { chromium } = require('../QA/runtime-playwright-webmcp-2026-10-25/node_modules/playwright');
const baseUrl = process.env.QA_BASE_URL || 'http://127.0.0.1:8085';

const assert = (condition, message) => {
  if (!condition) throw new Error(message);
};

(async () => {
  const browser = await chromium.launch({ headless: true });
  try {
    for (const viewport of [
      { name: 'desktop', width: 1366, height: 900 },
      { name: 'mobile', width: 390, height: 844 },
    ]) {
      const context = await browser.newContext({ viewport });
      const page = await context.newPage();
      const errors = [];
      page.on('pageerror', error => errors.push(error.message));
      page.on('console', message => { if (message.type() === 'error') errors.push(message.text()); });
      page.on('response', response => { if (response.status() >= 400) errors.push(`${response.status()} ${response.url()}`); });
      page.setDefaultTimeout(10000);
      await page.goto(`${baseUrl}/ueber-uns`, { waitUntil: 'domcontentloaded' });

      const main = page.locator('main');
      const heading = main.getByRole('heading', { name: 'Land & Stand – Die Geschichte hinter der Idee', exact: true });
      const identityHeading = main.getByRole('heading', { name: 'Technik, Regionalität und eine einfache Idee', exact: true });
      const officialWebsite = main.getByRole('link', { name: 'www.landundstand.de', exact: true });
      const operator = main.getByRole('link', { name: 'Manuel Mertineit IT-Services', exact: true });
      const contact = main.getByRole('link', { name: 'kontakt@landundstand.de', exact: true });
      const startDate = main.getByText('25. Oktober 2026', { exact: true }).first();
      const discover = main.getByRole('link', { name: 'Stände entdecken', exact: true });
      const submit = main.getByRole('link', { name: 'Stand eintragen', exact: true });
      const getInTouch = main.getByRole('link', { name: 'Kontakt aufnehmen', exact: true });

      assert(await heading.isVisible(), `${viewport.name}: Hauptüberschrift ist nicht sichtbar.`);
      assert(await identityHeading.isVisible(), `${viewport.name}: Projektsteckbrief ist nicht sichtbar.`);
      assert(await officialWebsite.getAttribute('href') === 'https://www.landundstand.de/', `${viewport.name}: Offizielle Website ist nicht eindeutig verknüpft.`);
      assert(await operator.getAttribute('href') === '/rechtliches/impressum', `${viewport.name}: Betreiber ist nicht mit dem Impressum verknüpft.`);
      assert(await contact.getAttribute('href') === 'mailto:kontakt@landundstand.de', `${viewport.name}: Kontaktadresse ist nicht direkt erreichbar.`);
      assert(await startDate.isVisible(), `${viewport.name}: Verifiziertes Veröffentlichungsdatum ist nicht sichtbar.`);
      assert(await discover.getAttribute('href') === '/#results-heading', `${viewport.name}: Ständesuche ist nicht korrekt verknüpft.`);
      assert(await submit.getAttribute('href') === '/stand-melden', `${viewport.name}: Meldeformular ist nicht korrekt verknüpft.`);
      assert(await getInTouch.getAttribute('href') === '/kontakt', `${viewport.name}: Kontaktseite ist nicht korrekt verknüpft.`);
      assert(await page.locator('link[href="/assets/css/about.css?v=4"]').count() === 1, `${viewport.name}: Seitenspezifische Gestaltung fehlt.`);
      assert((await page.locator('footer a[href="/ueber-uns"]').textContent()).trim() === 'Über uns', `${viewport.name}: Footer-Navigation ist nicht konsistent.`);
      assert(await page.locator('.footer-links .footer-nav').count() === 4, `${viewport.name}: Footer enthält nicht vier Navigationsspalten.`);
      assert(await page.locator('.footer-nav[aria-label="Werkzeuge und Entwicklung"] a[href="/funktionen"]').count() === 1, `${viewport.name}: Neue Funktionen fehlen in der Werkzeugspalte.`);
      assert(await page.locator('.footer-nav[aria-label="Werkzeuge und Entwicklung"] a[href="/markenmaterial"]').count() === 1, `${viewport.name}: Markenmaterialien fehlen in der Werkzeugspalte.`);
      assert(await page.locator('.footer-nav[aria-label="Werkzeuge und Entwicklung"] a[href="/etiketten-generator"]').count() === 1, `${viewport.name}: Etiketten-Generator fehlt in der Werkzeugspalte.`);
      for (const href of ['/', '/stand-melden', '/fragen-und-antworten', '/fehler-melden']) {
        assert(await page.locator(`footer nav a[href="${href}"]`).count() === 0, `${viewport.name}: Der bereits prominent vorhandene Link ${href} wird im Footer unnötig wiederholt.`);
      }
      for (const href of ['/eier-kaufen-brandenburg', '/honig-kaufen-brandenburg', '/marmelade-kaufen-brandenburg', '/gemuese-kaufen-brandenburg']) {
        assert(await page.locator(`footer a[href="${href}"]`).count() === 1, `${viewport.name}: Produktlink ${href} fehlt im Footer.`);
      }

      const layout = await page.evaluate(() => ({
        viewportWidth: document.documentElement.clientWidth,
        documentWidth: document.documentElement.scrollWidth,
        contentWidth: document.querySelector('main').getBoundingClientRect().width,
        storyColumns: getComputedStyle(document.querySelector('.about-story-grid')).gridTemplateColumns.split(' ').filter(Boolean).length,
        factColumns: getComputedStyle(document.querySelector('.about-facts-grid')).gridTemplateColumns.split(' ').filter(Boolean).length,
        identityLines: Math.round(document.querySelector('.about-identity').getBoundingClientRect().height / parseFloat(getComputedStyle(document.querySelector('.about-identity')).lineHeight)),
        footerColumns: getComputedStyle(document.querySelector('.footer-links')).gridTemplateColumns.split(' ').filter(Boolean).length,
      }));
      assert(layout.documentWidth <= layout.viewportWidth + 1, `${viewport.name}: Die Seite erzeugt horizontalen Überlauf.`);
      assert(layout.contentWidth > 0 && layout.contentWidth <= layout.viewportWidth, `${viewport.name}: Der Hauptinhalt liegt außerhalb des sichtbaren Bereichs.`);
      assert(layout.storyColumns === (viewport.width <= 820 ? 1 : 2), `${viewport.name}: Geschichtenraster reagiert nicht wie vorgesehen.`);
      assert(layout.factColumns === (viewport.width <= 820 ? 1 : 3), `${viewport.name}: Faktenraster reagiert nicht wie vorgesehen.`);
      if (viewport.width > 820) assert(layout.identityLines === 1, `${viewport.name}: Website und Kontakt stehen nicht in einer Zeile.`);
      assert(layout.footerColumns === (viewport.width <= 700 ? 2 : 4), `${viewport.name}: Footer-Spalten reagieren nicht wie vorgesehen.`);
      assert(errors.length === 0, `${viewport.name}: Browserfehler: ${errors.join(' | ')}`);
      console.log(`PASS ${viewport.name}`);
      await context.close();
    }
  } finally {
    await browser.close();
  }
})().catch(error => {
  console.error(error.message);
  process.exit(1);
});
