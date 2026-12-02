'use strict';

const { chromium } = require('../QA/runtime-playwright-webmcp-2026-10-25/node_modules/playwright');

const baseUrl = process.env.QA_BASE_URL || 'http://127.0.0.1:8085';

function assert(condition, message) {
    if (!condition) throw new Error(message);
}

async function measure(page, viewport) {
    await page.setViewportSize(viewport);
    await page.goto(`${baseUrl}/`, { waitUntil: 'domcontentloaded' });
    await page.locator('.hero .eyebrow').waitFor();

    return page.evaluate(() => {
        const header = document.querySelector('.site-header');
        const hero = document.querySelector('.hero');
        const eyebrow = hero.querySelector('.eyebrow');
        const headerRect = header.getBoundingClientRect();
        const eyebrowRect = eyebrow.getBoundingClientRect();

        return {
            heroPaddingTop: Number.parseFloat(getComputedStyle(hero).paddingTop),
            headerToEyebrow: eyebrowRect.top - headerRect.bottom,
            overflow: document.documentElement.scrollWidth - document.documentElement.clientWidth,
        };
    });
}

(async () => {
    const browser = await chromium.launch({ headless: true });
    try {
        const page = await browser.newPage();
        page.setDefaultTimeout(10000);

        const desktop = await measure(page, { width: 1496, height: 800 });
        assert(desktop.heroPaddingTop >= 24 && desktop.heroPaddingTop <= 32, `Desktop hero keeps excessive top padding: ${JSON.stringify(desktop)}`);
        assert(desktop.headerToEyebrow <= 44, `Desktop hero content starts too far below the header: ${JSON.stringify(desktop)}`);
        assert(desktop.overflow <= 1, `Desktop hero causes horizontal overflow: ${JSON.stringify(desktop)}`);

        const mobile = await measure(page, { width: 390, height: 844 });
        assert(mobile.heroPaddingTop >= 24 && mobile.heroPaddingTop <= 40, `Mobile hero spacing changed outside its compact range: ${JSON.stringify(mobile)}`);
        assert(mobile.overflow <= 1, `Mobile hero causes horizontal overflow: ${JSON.stringify(mobile)}`);

        console.log('PASS home hero starts compactly below the header on desktop and mobile');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exit(1); });
