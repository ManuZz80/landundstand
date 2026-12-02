'use strict';

const { chromium } = require('../QA/runtime-playwright-webmcp-2026-10-25/node_modules/playwright');
const baseUrl = process.env.QA_BASE_URL || 'http://127.0.0.1:8085';

const stands = Array.from({ length: 7 }, (_, index) => ({
    public_id: `01JQAMOBILE${String(index + 1).padStart(14, '0')}`,
    slug: `qa-mobile-${index + 1}`,
    name: `QA Mobilstand ${index + 1}`,
    categories: ['Obst'],
    postal_code: '15936',
    locality: 'Dahme/Mark',
    distance_km: null,
    freshly_restocked: false,
    verified: false,
    sale_type: 'stand',
    provider_type: 'Privater Stand',
    self_service: false,
    trust_box: false,
    latitude: 51.87 + index / 1000,
    longitude: 13.42 + index / 1000,
    primary_photo_id: null,
    review_count: 0,
    average_rating: null,
}));

function assert(condition, message) {
    if (!condition) throw new Error(message);
}

(async () => {
    const browser = await chromium.launch({ headless: true });
    try {
        for (const viewport of [{ width: 1280, height: 900, visibleInitial: 7, label: 'desktop' }, { width: 390, height: 844, visibleInitial: 3, label: 'mobile' }]) {
            const page = await browser.newPage({ viewport });
            page.setDefaultTimeout(8000);
            await page.route('https://tiles.openfreemap.org/styles/liberty**', route => route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ version: 8, sources: {}, layers: [] }) }));
            await page.route('**/api/stands?**', route => route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ data: stands, search_origin: null }) }));
            await page.goto(`${baseUrl}/`, { waitUntil: 'domcontentloaded' });
            await page.locator('.consent-banner').evaluateAll(items => items.forEach(item => { item.hidden = true; }));
            await page.locator('.stand-card').nth(6).waitFor({ state: 'attached' });
            const actionLayout = await page.evaluate(() => ({
                sectionGap: getComputedStyle(document.querySelector('.home-page')).gap,
                overflow: document.documentElement.scrollWidth - document.documentElement.clientWidth,
                links: [...document.querySelectorAll('.home-section-link a')].map(link => ({
                    border: getComputedStyle(link).borderStyle,
                    decoration: getComputedStyle(link).textDecorationLine,
                    height: link.getBoundingClientRect().height,
                })),
            }));
            assert(actionLayout.sectionGap === '32px', `${viewport.label}: section gap is ${actionLayout.sectionGap} instead of 32px.`);
            assert(actionLayout.overflow <= 1, `${viewport.label}: homepage overflows horizontally by ${actionLayout.overflow}px.`);
            assert(actionLayout.links.length === 3 && actionLayout.links.every(link => link.border === 'none' && link.decoration.includes('underline') && link.height >= 44), `${viewport.label}: continuing actions are not consistent accessible text links.`);
            const initialVisible = await page.locator('.stand-card:visible').count();
            assert(initialVisible === viewport.visibleInitial, `${viewport.label}: ${initialVisible} initial stands are visible instead of ${viewport.visibleInitial}.`);
            const noteVisible = await page.locator('.initial-sample-note:visible').count();
            assert(noteVisible === (viewport.label === 'mobile' ? 1 : 0), `${viewport.label}: preview note visibility is incorrect.`);

            await page.locator('.home-news').evaluate(section => {
                section.innerHTML = '<p class="eyebrow">Aktuelles</p><h2>Neues</h2><div class="content-card-grid home-news-list"><article class="panel">1</article><article class="panel">2</article><article class="panel">3</article><article class="panel">4</article></div><p class="home-section-link"><a href="/neuigkeiten">Mehr Neuigkeiten</a></p>';
            });
            const visibleNews = await page.locator('.home-news-list > article:visible').count();
            assert(visibleNews === (viewport.label === 'mobile' ? 1 : 4), `${viewport.label}: ${visibleNews} news tiles are visible.`);
            assert(await page.locator('.home-news .home-section-link a:visible').count() === 1, `${viewport.label}: news overview link visibility is incorrect.`);

            await page.locator('#search-query').fill('Dahme');
            await page.locator('#search-form button[type="submit"]').click();
            await page.waitForTimeout(200);
            const searchVisible = await page.locator('.stand-card:visible').count();
            assert(searchVisible === 7, `${viewport.label}: an executed search shows only ${searchVisible} of 7 stands.`);
            assert(await page.locator('.initial-sample-note:visible').count() === 0, `${viewport.label}: preview note remains visible after searching.`);
            await page.close();
        }
        console.log('PASS mobile homepage limits the unfiltered stand preview and news section');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exit(1); });
