'use strict';

const { chromium } = require('../QA/runtime-playwright-webmcp-2026-10-25/node_modules/playwright');

(async () => {
    const browser = await chromium.launch({ headless: true });
    try {
        const page = await browser.newPage({ viewport: { width: 1280, height: 900 } });
        await page.goto('http://host.docker.internal:8085/etiketten-generator', { waitUntil: 'networkidle' });
        await page.evaluate(() => localStorage.clear());
        await page.reload({ waitUntil: 'networkidle' });
        await page.waitForFunction(() => document.documentElement.dataset.labelFontFit === 'ready');

        await page.fill('[name="contentColumns"]', '3');
        await page.fill('[name="contentRows"]', '3');
        await page.fill('[name="globalText"]', '6,00 €');
        await page.selectOption('[name="contentMode"]', 'individual');
        await page.selectOption('[name="selectedLabel"]', '0');
        await page.check('[name="fieldDisabled"]');
        await page.waitForFunction(() => !document.querySelector('[data-label-sheet] [data-field-index="4"]'));

        await page.selectOption('[name="contentMode"]', 'same');
        await page.waitForFunction(() => document.documentElement.dataset.labelFontFit === 'ready');
        const readFirstGrid = (selector) => page.locator(selector + ' [data-field-index]').evaluateAll((elements) => elements
            .filter((element) => Number(element.dataset.fieldIndex) < 9)
            .map((element) => ({ index: Number(element.dataset.fieldIndex), text: element.textContent })));
        const assertFull = (fields, context) => {
            if (fields.length !== 9 || fields.some((field, index) => field.index !== index || field.text !== '6,00 €')) {
                throw new Error(context + ' still contains a hidden or empty field: ' + JSON.stringify(fields));
            }
        };
        assertFull(await readFirstGrid('[data-label-sheet]'), 'Uniform preview 3x3 content');
        assertFull(await readFirstGrid('[data-label-print-root]'), 'Uniform print 3x3 content');

        await page.reload({ waitUntil: 'networkidle' });
        await page.waitForFunction(() => document.documentElement.dataset.labelFontFit === 'ready');
        assertFull(await readFirstGrid('[data-label-sheet]'), 'Restored uniform 3x3 content');
        console.log('PASS uniform 3x3 content restores and fills all nine fields');
    } finally {
        await browser.close();
    }
})().catch((error) => { console.error(error); process.exit(1); });
