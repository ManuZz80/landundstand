'use strict';

const { chromium } = require('../QA/runtime-playwright-webmcp-2026-10-25/node_modules/playwright');

const stands = Array.from({ length: 30 }, (_, index) => ({
    public_id: `01JQASCROLL${String(index + 1).padStart(14, '0')}`,
    slug: `qa-scroll-${index + 1}`,
    name: `QA Verkaufsstand ${index + 1}`,
    categories: ['Obst'],
    postal_code: '15936',
    locality: 'Dahme/Mark',
    distance_km: null,
    freshly_restocked: false,
    verified: false,
    sale_type: 'fixed',
    provider_type: 'Privater Stand',
    self_service: true,
    trust_box: false,
    latitude: 51.87 + index / 1000,
    longitude: 13.42 + index / 1000,
    primary_photo_id: null,
}));

const resultPayload = { data: stands, search_origin: null };

async function prepare(page) {
    await page.route('https://tiles.openfreemap.org/styles/liberty**', route => route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ version: 8, sources: {}, layers: [] }) }));
    await page.route('**/api/stands?**', route => route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify(resultPayload) }));
    await page.route('**/stand/qa-scroll-**', route => {
        const url = new URL(route.request().url());
        const returnUrl = url.searchParams.get('return') || '/';
        return route.fulfill({
            status: 200,
            contentType: 'text/html',
            body: `<!doctype html><html lang="de"><body><h1>QA Detailseite</h1><a id="back-to-search" data-search-return href="${returnUrl.replace(/&/g, '&amp;').replace(/"/g, '&quot;')}">Zurück zur Suche</a><script src="/assets/js/navigation.js?v=3"></script></body></html>`,
        });
    });
    await page.goto('http://127.0.0.1:8085/?radius=20', { waitUntil: 'domcontentloaded' });
    await page.locator('.consent-banner').evaluateAll(items => items.forEach(item => { item.hidden = true; }));
    await page.locator('.stand-card').nth(29).waitFor();
}

async function moveToResult(page, mobile) {
    if (mobile) {
        await page.locator('.stand-card').nth(18).scrollIntoViewIfNeeded();
        return page.evaluate(() => ({ windowY: window.scrollY, listY: document.querySelector('#stand-list').scrollTop }));
    }
    await page.locator('#stand-list').evaluate(element => { element.scrollTop = Math.min(900, element.scrollHeight - element.clientHeight); });
    await page.locator('.stand-card').nth(8).scrollIntoViewIfNeeded();
    return page.evaluate(() => ({ windowY: window.scrollY, listY: document.querySelector('#stand-list').scrollTop }));
}

async function restoredPosition(page) {
    await page.locator('.stand-card').nth(29).waitFor();
    await page.waitForTimeout(150);
    return page.evaluate(() => ({ windowY: window.scrollY, listY: document.querySelector('#stand-list').scrollTop }));
}

function assertRestored(label, before, after, mobile) {
    const key = mobile ? 'windowY' : 'listY';
    if (before[key] < 200 || Math.abs(after[key] - before[key]) > 12) {
        throw new Error(`${label}: scroll position was not restored (${key} before=${before[key]}, after=${after[key]}).`);
    }
}

(async () => {
    const browser = await chromium.launch({ headless: true, channel: 'chrome' });
    try {
        for (const viewport of [{ width: 1280, height: 900, label: 'desktop', mobile: false }, { width: 390, height: 844, label: 'mobile', mobile: true }]) {
            for (const method of ['browser-back', 'return-link']) {
                const page = await browser.newPage({ viewport });
                page.setDefaultTimeout(8000);
                await prepare(page);
                const before = await moveToResult(page, viewport.mobile);
                const link = viewport.mobile ? page.locator('.stand-card').nth(18).locator('[data-stand-link]').first() : page.locator('.stand-card').nth(8).locator('[data-stand-link]').first();
                await Promise.all([page.waitForURL('**/stand/qa-scroll-**'), link.click()]);
                if (method === 'browser-back') {
                    await page.goBack({ waitUntil: 'domcontentloaded' });
                } else {
                    await page.locator('#back-to-search').click();
                    await page.waitForURL(url => url.pathname === '/');
                }
                const after = await restoredPosition(page);
                assertRestored(`${viewport.label}/${method}`, before, after, viewport.mobile);
                await page.close();
            }
        }
        console.log('PASS search result scroll position is restored for browser back and return link on desktop and mobile');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exit(1); });
