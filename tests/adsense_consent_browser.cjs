const { chromium } = require('C:/Users/manue/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const path = require('node:path');

const consentScript = path.resolve(__dirname, '../public/assets/js/consent.js');
const adsenseUrl = 'https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-4012135515995387';
const fixtureUrl = 'https://fixture.landstand.test/';

const html = `<!doctype html>
<html><head>
<script type="application/json" id="landstand-consent-config">${JSON.stringify({
  cookieName: 'landstand_consent',
  version: 5,
  maxAgeDays: 180,
  analytics: { enabled: false },
  googleAnalytics: { enabled: false },
  advertising: {
    enabled: true,
    googleCmpActive: false,
    publisherId: 'ca-pub-4012135515995387',
    scriptUrl: adsenseUrl,
  },
})}</script>
</head><body>
<aside id="consent-banner" hidden>
  <button data-consent-essential>Nur notwendige</button>
  <button data-consent-all>Alle akzeptieren</button>
  <button data-consent-settings>Auswahl festlegen</button>
</aside>
<dialog id="consent-dialog">
  <input id="consent-analytics" type="checkbox">
  <input id="consent-advertising" type="checkbox">
  <button data-consent-save>Auswahl speichern</button>
  <button data-consent-close>Schließen</button>
</dialog>
</body></html>`;

const openFixture = async (browser, failFirstRequest = false) => {
  const context = await browser.newContext();
  const page = await context.newPage();
  let requests = 0;
  await page.route('**/*', route => {
    if (route.request().url() === fixtureUrl) return route.fulfill({ status: 200, contentType: 'text/html', body: html });
    if (route.request().url() !== adsenseUrl) return route.continue();
    requests++;
    if (failFirstRequest && requests === 1) return route.abort('failed');
    return route.fulfill({ status: 200, contentType: 'application/javascript', body: 'window.adsbygoogle = window.adsbygoogle || [];' });
  });
  await page.goto(fixtureUrl, { waitUntil: 'domcontentloaded', timeout: 5000 });
  await page.addScriptTag({ path: consentScript });
  return { context, page, requestCount: () => requests };
};

(async () => {
  const browser = await chromium.launch({ headless: true, executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe' });
  try {
    const success = await openFixture(browser);
    if (success.requestCount() !== 0) throw new Error('AdSense requested before advertising consent.');
    if (await success.page.locator('script[src*="pagead2.googlesyndication.com/pagead/js/adsbygoogle.js"]').count()) throw new Error('AdSense tag exists before advertising consent.');
    if (!await success.page.locator('#consent-banner').isVisible()) throw new Error('Consent banner is not visible before a choice.');

    await success.page.locator('[data-consent-all]').click({ timeout: 5000 });
    await success.page.waitForFunction(() => window.adsbygoogle !== undefined, null, { timeout: 5000 });
    const tag = await success.page.locator('script[src*="pagead2.googlesyndication.com/pagead/js/adsbygoogle.js"]').evaluate(script => ({
      async: script.async,
      crossOrigin: script.crossOrigin,
      src: script.src,
      dataAttributes: [...script.attributes].filter(attribute => attribute.name.startsWith('data-')).map(attribute => [attribute.name, attribute.value]),
    }));
    if (!tag.async || tag.crossOrigin !== 'anonymous' || tag.src !== adsenseUrl || JSON.stringify(tag.dataAttributes) !== JSON.stringify([['data-overlays', 'bottom']])) throw new Error('AdSense tag is not the supported bottom-only Auto Ads tag.');
    await success.page.evaluate(() => window.LandStandConsent.open());
    await success.page.locator('[data-consent-save]').click({ timeout: 5000 });
    if (success.requestCount() !== 1) throw new Error('AdSense was requested more than once.');
    await success.context.close();

    const retry = await openFixture(browser, true);
    await retry.page.locator('[data-consent-all]').click({ timeout: 5000 });
    await retry.page.waitForFunction(() => !document.querySelector('script[src*="pagead2.googlesyndication.com/pagead/js/adsbygoogle.js"]'), null, { timeout: 5000 });
    await retry.page.evaluate(() => window.LandStandConsent.open());
    await retry.page.locator('[data-consent-save]').click({ timeout: 5000 });
    await retry.page.waitForFunction(() => window.adsbygoogle !== undefined, null, { timeout: 5000 });
    if (retry.requestCount() !== 2) throw new Error('AdSense did not retry exactly once after a load error.');
    await retry.context.close();

    console.log('PASS AdSense browser consent regression');
  } finally {
    await browser.close();
  }
})().catch(error => {
  console.error(error);
  process.exit(1);
});
