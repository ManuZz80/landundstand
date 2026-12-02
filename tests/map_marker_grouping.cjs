const { chromium } = require('../QA/runtime-playwright-webmcp-2026-10-25/node_modules/playwright');

const assert = (condition, message) => { if (!condition) throw new Error(message); };

const stand = (id, name) => ({
  id, public_id: `01JGROUPMARKERTEST0000000${id}`, slug: `qa-${id}`, name, sale_type: 'market',
  locality: 'Jüterbog', postal_code: '14913', latitude: 51.995, longitude: 13.075,
  categories: ['Fisch'], verified: false, self_service: false, trust_box: false,
  accepts_paypal: false, accepts_wero: false, freshly_restocked: false, provider_type: 'Gewerblicher Anbieter',
  primary_photo_id: null, distance_km: null, review_count: 0, average_rating: null,
  map_points: [{label: 'Wochenmarkt Jüterbog', latitude: 51.995, longitude: 13.075}],
});

(async () => {
  const browser = await chromium.launch({headless: true, channel: 'chrome'});
  try {
    const page = await browser.newPage({viewport: {width: 1200, height: 900}});
    page.setDefaultTimeout(10000);
    await page.route('https://tiles.openfreemap.org/styles/liberty**', route => route.fulfill({status: 200, contentType: 'application/json', body: JSON.stringify({version: 8, sources: {}, layers: []})}));
    await page.route('**/api/stands**', route => route.fulfill({status: 200, contentType: 'application/json', body: JSON.stringify({data: [stand(1, 'Fischräucherei'), stand(2, 'Ölerei')], search_origin: null})}));
    await page.goto('http://127.0.0.1:8085/', {waitUntil: 'domcontentloaded'});
    const marker = page.locator('.map-marker-group');
    await marker.waitFor();
    assert(await marker.textContent() === '2', 'The coincident marker does not show both locations.');
    await marker.evaluate(button => button.click());
    const options = page.locator('.map-location-group-item');
    await options.first().waitFor();
    assert(await options.count() === 2, 'The grouped marker does not offer every dealer separately.');
    await options.first().evaluate(button => button.click());
    assert(await page.locator('.stand-card.is-map-selected').count() === 1, 'Selecting a dealer from the grouped marker did not select its result.');
    console.log('PASS coincident markers remain individually selectable');
  } finally { await browser.close(); }
})().catch(error => { console.error(`FAIL coincident marker grouping: ${error.message}`); process.exit(1); });
