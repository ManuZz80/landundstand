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
    await page.route('**/api/stands?**', route => route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({
        data: [
          {
            public_id: '01JQAPRIMARYPHOTO000000001', slug: 'qa-hauptbild', name: 'QA Hauptbild', categories: ['Gemüse'],
            postal_code: '15936', locality: 'Dahme/Mark', distance_km: null, freshly_restocked: false, verified: false,
            sale_type: 'fixed', provider_type: null, self_service: true, trust_box: false, latitude: 51.8709, longitude: 13.4277,
            primary_photo_id: 987, primary_photo_width: 900, primary_photo_height: 600, primary_photo_cache_key: 'abcdef123456',
            review_count: 12, average_rating: 4.6,
          },
          {
            public_id: '01JQANOPHOTO00000000001', slug: 'qa-ohne-bild', name: 'QA ohne Bild', categories: ['Honig'],
            postal_code: '15936', locality: 'Dahme/Mark', distance_km: null, freshly_restocked: false, verified: false,
            sale_type: 'fixed', provider_type: null, self_service: false, trust_box: true, latitude: 51.871, longitude: 13.428,
            primary_photo_id: null, primary_photo_width: null, primary_photo_height: null,
          },
        ],
        search_origin: null,
      }),
    }));
    await page.route('**/media/stand-photo/987/thumbnail.webp?v=abcdef123456', route => route.fulfill({
      status: 200,
      contentType: 'image/svg+xml',
      body: '<svg xmlns="http://www.w3.org/2000/svg" width="900" height="600"><rect width="900" height="600" fill="#356b52"/></svg>',
    }));

    await page.goto('http://127.0.0.1:8085/', { waitUntil: 'domcontentloaded' });
    const cards = page.locator('.stand-card');
    await cards.first().waitFor();
    assert(await cards.count() === 2, 'Mocked search cards were not rendered.');
    assert(await cards.nth(0).locator('.stand-card-thumb img').count() === 1, 'Primary photo thumbnail is missing.');
    assert(await cards.nth(1).locator('.stand-card-thumb').count() === 0, 'Card without a photo received an empty thumbnail.');
    const thumbnail = await cards.nth(0).locator('.stand-card-thumb').evaluate(element => ({
      width: getComputedStyle(element).width,
      height: getComputedStyle(element).height,
      overflow: getComputedStyle(element).overflow,
    }));
    assert(thumbnail.width === '104px' && thumbnail.height === '88px' && thumbnail.overflow === 'hidden', 'Desktop thumbnail is not compact or cropped.');
    assert(await cards.nth(0).locator('img').getAttribute('alt') === 'Hauptbild von QA Hauptbild', 'Primary photo alternative text is missing.');
    assert((await cards.nth(0).locator('img').getAttribute('src')).includes('/thumbnail.webp?v=abcdef123456'), 'Result card still requests the full-size stand photo.');
    assert(await cards.nth(0).locator('img').getAttribute('loading') === 'lazy', 'Result card thumbnail is not lazy-loaded.');
    assert(await cards.nth(0).locator('img').getAttribute('width') === '208' && await cards.nth(0).locator('img').getAttribute('height') === '176', 'Thumbnail intrinsic dimensions are missing.');
    const rating = cards.nth(0).locator('.stand-card-media > .stand-card-rating');
    assert(await rating.count() === 1 && (await rating.textContent()).includes('4,6') && (await rating.textContent()).includes('(12)'), 'Approved rating average and count are missing below the thumbnail.');
    assert((await rating.getAttribute('aria-label')).includes('Gesamtbewertung 4,6 von 5 Sternen aus 12 Bewertungen'), 'Rating summary is not accessible.');
    assert(await rating.locator('.rating-stars-empty').textContent() === '★★★★★' && await rating.locator('.rating-stars-fill').textContent() === '★★★★★', 'The result card does not render five visual stars.');
    assert((await rating.locator('.rating-stars-visual').getAttribute('style')).includes('--rating-percent:90%'), 'The 4.6 average was not rounded to a half-star display.');
    await page.setViewportSize({ width: 390, height: 844 });
    assert(await page.locator('.stand-card-media').evaluate(element => getComputedStyle(element).width) === '88px', 'Mobile rating and thumbnail column is not compact.');
    assert(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1), 'Rating summary causes horizontal mobile overflow.');
    console.log('PASS primary photo result card rendering');
  } finally {
    await browser.close();
  }
})().catch(error => {
  console.error(`FAIL primary photo result card rendering: ${error.message}`);
  process.exit(1);
});
