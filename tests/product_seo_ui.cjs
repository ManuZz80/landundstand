'use strict';

const { chromium } = require('../QA/runtime-playwright-webmcp-2026-10-25/node_modules/playwright');

function assert(condition, message) { if (!condition) throw new Error(message); }

(async () => {
    const browser = await chromium.launch({headless: true, channel: 'chrome'});
    try {
        for (const viewport of [{width: 1280, height: 900, label: 'desktop'}, {width: 390, height: 844, label: 'mobile'}]) {
            const context = await browser.newContext({viewport});
            const page = await context.newPage();
            const errors = [];
            page.on('pageerror', error => errors.push(error.message));
            page.on('console', message => { if (message.type() === 'error') errors.push(message.text()); });
            page.on('response', response => { if (response.status() >= 400) errors.push(`${response.status()} ${response.url()}`); });
            await page.route('https://tiles.openfreemap.org/styles/liberty**', route => route.fulfill({status: 200, contentType: 'application/json', body: JSON.stringify({version: 8, sources: {}, layers: []})}));
            await page.route('**/media/stand-photo/**', route => route.fulfill({status: 200, contentType: 'image/gif', body: Buffer.from('R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=', 'base64')}));
            await page.goto('http://127.0.0.1:8085/marmelade-kaufen-brandenburg', {waitUntil: 'networkidle'});
            assert((await page.locator('h1').count()) === 1, `${viewport.label}: product page does not have exactly one H1.`);
            assert((await page.locator('.stand-card').count()) >= 1, `${viewport.label}: product page has no visible stand results.`);
            assert((await page.locator('#product-map .map-marker').count()) >= 1, `${viewport.label}: product map has no marker.`);
            assert((await page.locator('.product-locality-links a').count()) >= 1, `${viewport.label}: regional links are missing.`);
            assert(errors.length === 0, `${viewport.label}: JavaScript error: ${errors.join(' | ')}`);
            const layout = await page.locator('.product-map-list').evaluate(element => ({columns: getComputedStyle(element).gridTemplateColumns.split(' ').filter(Boolean).length, width: element.getBoundingClientRect().width, viewport: innerWidth}));
            assert(layout.width <= layout.viewport, `${viewport.label}: product results overflow horizontally.`);
            assert(layout.columns === (viewport.width <= 900 ? 1 : 2), `${viewport.label}: unexpected map/list columns.`);
            await context.close();
        }
        console.log('PASS product SEO landing renders responsively with map and results');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exit(1); });
