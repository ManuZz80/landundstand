const { chromium } = require('C:/Users/manue/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const path = require('path');
const fs = require('fs');

(async () => {
  const browser = await chromium.launch({headless: true, executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe'});
  const output = path.resolve('tmp/seo-visual-qa');
  fs.mkdirSync(output, {recursive: true});

  for (const viewport of [{width: 1440, height: 1000}, {width: 390, height: 844}]) {
    const page = await browser.newPage({viewport});
    await page.goto('http://localhost:8085/', {waitUntil: 'domcontentloaded'});
    await page.waitForTimeout(1200);
    const state = await page.evaluate(() => ({
      overflow: document.documentElement.scrollWidth > document.documentElement.clientWidth,
      h1: document.querySelectorAll('h1').length,
      canonical: document.querySelector('link[rel="canonical"]')?.href || '',
      description: document.querySelector('meta[name="description"]')?.content || '',
      twitterCard: document.querySelector('meta[name="twitter:card"]')?.content || '',
    }));
    if (state.overflow || state.h1 !== 1 || !state.canonical || !state.description || state.twitterCard !== 'summary_large_image') {
      throw new Error(`Home SEO or responsive contract failed at ${viewport.width}px.`);
    }
    await page.screenshot({path: path.join(output, `home-${viewport.width}.png`), fullPage: true});
    await page.close();
  }

  const discovery = await browser.newPage();
  await discovery.goto('http://localhost:8085/', {waitUntil: 'domcontentloaded'});
  await discovery.waitForTimeout(1200);
  const discoveredDetailHref = await discovery.locator('#stand-list a[href^="/stand/"]').first().getAttribute('href').catch(() => null);
  await discovery.close();

  const noScript = await browser.newContext({javaScriptEnabled: false, viewport: {width: 390, height: 844}});
  const home = await noScript.newPage();
  await home.goto('http://localhost:8085/', {waitUntil: 'domcontentloaded'});
  const serverDetailHref = await home.locator('#stand-list a[href^="/stand/"]').first().getAttribute('href').catch(() => null);
  const detailHref = serverDetailHref || discoveredDetailHref;
  if (detailHref) {
    const detail = await noScript.newPage();
    await detail.goto('http://localhost:8085' + detailHref, {waitUntil: 'domcontentloaded'});
    const detailState = await detail.evaluate(() => ({
      overflow: document.documentElement.scrollWidth > document.documentElement.clientWidth,
      h1: document.querySelectorAll('h1').length,
      breadcrumb: Boolean(document.querySelector('[aria-label="Breadcrumb"]')),
      jsonLd: Boolean(document.querySelector('script[type="application/ld+json"]')),
    }));
    if (detailState.overflow || detailState.h1 !== 1 || !detailState.breadcrumb || !detailState.jsonLd) throw new Error('No-JavaScript stand detail contract failed.');
    await detail.screenshot({path: path.join(output, 'stand-detail-390.png'), fullPage: true});
    await detail.close();
  }
  await noScript.close();

  for (const url of ['/admin/login', '/stand-verifizieren', '/stand-melden/erfolg']) {
    const page = await browser.newPage();
    await page.goto('http://localhost:8085' + url, {waitUntil: 'domcontentloaded'});
    const robots = await page.locator('meta[name="robots"]').getAttribute('content');
    if (robots !== 'noindex,nofollow') throw new Error(`Private/workflow page is indexable: ${url}`);
    await page.close();
  }

  await browser.close();
  console.log('SEO_VISUAL_QA=PASS');
})().catch(error => {
  console.error('SEO_VISUAL_QA=FAIL', error.message);
  process.exit(1);
});
