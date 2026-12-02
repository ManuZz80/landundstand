'use strict';

const { chromium } = require('../QA/runtime-playwright-webmcp-2026-10-25/node_modules/playwright');

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.LABEL_BROWSER_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
    const page = await browser.newPage({ viewport: { width: 1200, height: 800 } });
    await page.goto('http://127.0.0.1:8085/etiketten-generator', { waitUntil: 'networkidle' });
    await page.evaluate(() => localStorage.clear());
    await page.reload({ waitUntil: 'networkidle' });
    await page.waitForFunction(() => document.documentElement.dataset.labelDesignerReady === 'ready');
    await page.waitForFunction(() => document.documentElement.dataset.labelFontFit === 'ready');

    const measure = () => page.evaluate(() => {
        const viewport = document.querySelector('.label-preview-scroll');
        const sheet = document.querySelector('[data-label-sheet]');
        const text = sheet.querySelector('.label-content-text');
        const viewportRect = viewport.getBoundingClientRect();
        const sheetRect = sheet.getBoundingClientRect();
        const effectivePt = Number(text.dataset.effectiveFontSize);
        const expectedFontPx = effectivePt * (25.4 / 72) * (sheetRect.width / 210);
        return {
            hasZoom: Boolean(document.querySelector('[data-preview-zoom]')),
            viewport: { width: viewportRect.width, height: viewportRect.height },
            sheet: { left: sheetRect.left, top: sheetRect.top, right: sheetRect.right, bottom: sheetRect.bottom, width: sheetRect.width, height: sheetRect.height },
            inside: sheetRect.left >= viewportRect.left - 1 && sheetRect.top >= viewportRect.top - 1 && sheetRect.right <= viewportRect.right + 1 && sheetRect.bottom <= viewportRect.bottom + 1,
            noScrollbars: viewport.scrollWidth <= viewport.clientWidth + 1 && viewport.scrollHeight <= viewport.clientHeight + 1,
            fontPx: parseFloat(getComputedStyle(text).fontSize),
            expectedFontPx,
        };
    });

    const compact = await measure();
    await page.setViewportSize({ width: 1200, height: 1100 });
    await page.waitForTimeout(500);
    await page.waitForFunction(() => document.documentElement.dataset.labelFontFit === 'ready');
    const tall = await measure();

    const failures = [];
    if (compact.hasZoom || tall.hasZoom) failures.push('Zoom control still exists.');
    if (!compact.inside || !tall.inside || !compact.noScrollbars || !tall.noScrollbars) failures.push('The complete A4 sheet is not contained in the preview box: ' + JSON.stringify({ compact, tall }));
    if (Math.abs(compact.fontPx - compact.expectedFontPx) > 0.6 || Math.abs(tall.fontPx - tall.expectedFontPx) > 0.6) failures.push('Preview font does not scale with the sheet: ' + JSON.stringify({ compact, tall }));
    if (tall.sheet.width <= compact.sheet.width + 10) failures.push('Automatic preview scale does not react to available box height.');

    await browser.close();
    if (failures.length) throw new Error(failures.join('\n'));
    console.log('PASS complete A4 preview and proportional font scaling');
})().catch((error) => { console.error(error); process.exit(1); });
