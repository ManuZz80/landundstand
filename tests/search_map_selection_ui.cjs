const { chromium } = require('../QA/runtime-playwright-webmcp-2026-10-25/node_modules/playwright');

const assert = (condition, message) => {
  if (!condition) throw new Error(message);
};

(async () => {
  const browser = await chromium.launch({ headless: true, channel: 'chrome' });
  try {
    const page = await browser.newPage({ viewport: { width: 1366, height: 900 } });
    page.setDefaultTimeout(10000);
    await page.route('https://tiles.openfreemap.org/styles/liberty**', route => route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({ version: 8, sources: {}, layers: [] }),
    }));
    await page.goto('http://127.0.0.1:8085/', { waitUntil: 'domcontentloaded' });
    const markers = page.locator('.map-marker');
    await markers.first().waitFor();
    assert(await markers.count() >= 2, 'Not enough map markers for selection switching.');
    await markers.first().click({ force: true });
    const selected = page.locator('.stand-card.is-map-selected');
    await selected.waitFor();
    assert(await selected.count() === 1, 'Map click did not select exactly one result card.');
    assert(await selected.locator('.map-selection-label').textContent() === 'Auf der Karte ausgewählt', 'Visible map selection label is missing.');
    const firstId = await selected.getAttribute('data-id');
    const style = await selected.evaluate(element => ({ border: getComputedStyle(element).borderTopWidth, background: getComputedStyle(element).backgroundColor }));
    assert(style.border === '2px' && style.background !== 'rgb(255, 255, 255)', 'Selected result card is not visibly highlighted.');
    await markers.nth(1).click({ force: true });
    await page.waitForFunction(previous => document.querySelector('.stand-card.is-map-selected')?.dataset.id !== previous, firstId);
    assert(await selected.count() === 1, 'Previous result card remained selected after another marker click.');
    await page.waitForTimeout(1000);
    const visibility = await selected.evaluate(element => {
      const list = element.closest('.stand-list');
      const listRect = list.getBoundingClientRect();
      const cardRect = element.getBoundingClientRect();
      return {fullyVisible: cardRect.top >= listRect.top && cardRect.bottom <= listRect.bottom};
    });
    assert(visibility.fullyVisible, 'Selected map result was highlighted outside the visible list area.');
    console.log('PASS search map selection highlight and visible list position');
  } finally {
    await browser.close();
  }
})().catch(error => {
  console.error(`FAIL search map selection highlight: ${error.message}`);
  process.exit(1);
});
