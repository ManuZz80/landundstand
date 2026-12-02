'use strict';

const { chromium } = require('../QA/runtime-playwright-webmcp-2026-10-25/node_modules/playwright');

const resultPayload = {
    data: [{
        public_id: '01JQACLICKABLE0000000001', slug: 'qa-card-click', name: 'QA klickbare Karte', categories: ['Obst'],
        postal_code: '15936', locality: 'Dahme/Mark', distance_km: null, freshly_restocked: false, verified: false,
        sale_type: 'fixed', provider_type: 'Privater Stand', self_service: true, trust_box: false,
        latitude: 51.8709, longitude: 13.4277, primary_photo_id: null,
    }],
    search_origin: null,
};

(async () => {
    const browser = await chromium.launch({ headless: true, channel: 'chrome' });
    try {
        for (const viewport of [{ width: 1280, height: 900, label: 'desktop' }, { width: 390, height: 844, label: 'mobile' }]) {
            const page = await browser.newPage({ viewport });
            page.setDefaultTimeout(8000);
            await page.route('https://tiles.openfreemap.org/styles/liberty**', (route) => route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ version: 8, sources: {}, layers: [] }) }));
            await page.route('**/api/stands?**', (route) => route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify(resultPayload) }));
            await page.route('**/stand/qa-card-click**', (route) => route.fulfill({ status: 200, contentType: 'text/html', body: '<!doctype html><title>Detail</title><h1>QA Detailseite</h1>' }));
            await page.goto('http://127.0.0.1:8085/', { waitUntil: 'domcontentloaded' });
            await page.locator('.consent-banner').evaluateAll((items) => items.forEach((item) => { item.hidden = true; }));
            const card = page.locator('.stand-card').first();
            await card.waitFor();
            await card.scrollIntoViewIfNeeded();
            const geometry = await card.evaluate((element) => {
                const cardRect = element.getBoundingClientRect();
                const pseudo = getComputedStyle(element.querySelector('h3 a'), '::after');
                const hit = document.elementFromPoint(cardRect.right - 18, cardRect.bottom - 18);
                return {
                    card: { left: cardRect.left, top: cardRect.top, width: cardRect.width, height: cardRect.height },
                    pseudo: { position: pseudo.position, inset: [pseudo.top, pseudo.right, pseudo.bottom, pseudo.left] },
                    hit: hit ? { tag: hit.tagName, className: hit.className, href: hit.getAttribute('href') } : null,
                };
            });
            if (geometry.pseudo.position !== 'absolute' || geometry.pseudo.inset.some((value) => value !== '0px') || geometry.hit?.tag !== 'A') throw new Error(viewport.label + ': full-card link overlay is missing: ' + JSON.stringify(geometry));
            await Promise.all([
                page.waitForURL('**/stand/qa-card-click**', { timeout: 8000 }),
                page.mouse.click(geometry.card.left + geometry.card.width - 18, geometry.card.top + geometry.card.height - 18),
            ]);
            if (await page.locator('h1').textContent() !== 'QA Detailseite') throw new Error(viewport.label + ': card click did not open the detail page.');
            await page.close();
        }
        console.log('PASS whole result card opens detail page on desktop and mobile');
    } finally {
        await browser.close();
    }
})().catch((error) => { console.error(error); process.exit(1); });
