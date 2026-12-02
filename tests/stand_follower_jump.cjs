'use strict';

const { chromium } = require('../QA/runtime-playwright-webmcp-2026-10-25/node_modules/playwright');

(async () => {
    const browser = await chromium.launch({ headless: true, channel: 'chrome' });
    try {
        for (const viewport of [{ width: 1280, height: 900, label: 'desktop' }, { width: 390, height: 844, label: 'mobile' }]) {
            const page = await browser.newPage({ viewport });
            await page.goto('http://127.0.0.1:8085/stand/markendorfer-honigtankstelle-flaming-nektar-14913', { waitUntil: 'networkidle' });
            await page.locator('.consent-banner').evaluateAll((items) => items.forEach((item) => { item.hidden = true; }));
            const followerLink = page.locator('a.stand-follower-count');
            if (await followerLink.getAttribute('href') !== '#folgen') throw new Error(viewport.label + ': follower badge is not linked to the follow form.');
            if (!(await followerLink.getAttribute('aria-label'))?.includes('Diesem Stand folgen')) throw new Error(viewport.label + ': follower badge has no useful accessible label.');
            await followerLink.click();
            await page.waitForFunction(() => location.hash === '#folgen');
            const position = await page.locator('#folgen').evaluate((panel) => {
                const rect = panel.getBoundingClientRect();
                const headerBottom = document.querySelector('.site-header')?.getBoundingClientRect().bottom || 0;
                return { top: rect.top, bottom: rect.bottom, height: rect.height, headerBottom, viewport: innerHeight, scrollY };
            });
            if (position.scrollY <= 0 || position.top < position.headerBottom + 12 || position.top >= position.viewport || position.bottom <= 0) throw new Error(viewport.label + ': follow panel heading is hidden after badge click: ' + JSON.stringify(position));
            if (position.height <= position.viewport - position.headerBottom - 24 && position.bottom > position.viewport + 1) throw new Error(viewport.label + ': follow panel would fit but is not fully visible after badge click: ' + JSON.stringify(position));
            await page.close();
        }
        console.log('PASS follower badge jumps to follow form on desktop and mobile');
    } finally {
        await browser.close();
    }
})().catch((error) => { console.error(error); process.exit(1); });
