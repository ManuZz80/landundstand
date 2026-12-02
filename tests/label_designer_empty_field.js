'use strict';

const { chromium } = require('../QA/runtime-playwright-webmcp-2026-10-25/node_modules/playwright');

(async () => {
    const browser = await chromium.launch({ headless: true });
    const page = await browser.newPage({ viewport: { width: 1200, height: 900 } });
    await page.goto(process.env.LABEL_BASE_URL || 'http://host.docker.internal:8085/etiketten-generator', { waitUntil: 'networkidle' });
    await page.evaluate(() => localStorage.clear());
    await page.reload({ waitUntil: 'networkidle' });
    await page.waitForFunction(() => document.documentElement.dataset.labelFontFit === 'ready');

    await page.fill('[name="contentColumns"]', '2');
    await page.fill('[name="contentRows"]', '3');
    await page.fill('[name="globalText"]', '4,00 €');
    await page.selectOption('[name="contentMode"]', 'individual');
    await page.selectOption('[name="selectedLabel"]', '0');
    await page.fill('[name="individualText"]', '');
    await page.waitForFunction(() => document.documentElement.dataset.labelFontFit === 'ready');
    await page.waitForFunction(() => Array.from(document.querySelectorAll('.font-preview-choice span')).some((item) => item.textContent.includes('Abbeyline')));
    await page.locator('.font-preview-choice', { hasText: 'Abbeyline' }).click();
    await page.locator('.font-preview-choice', { hasText: 'Arial / Standardschrift' }).click();
    await page.waitForFunction(() => document.documentElement.dataset.labelFontFit === 'ready');

    const firstLabelTexts = await page.locator('[data-label-sheet] .label-content-text').evaluateAll((fields) => fields.slice(0, 6).map((field) => ({ index: field.dataset.fieldIndex, text: field.textContent })));
    if (firstLabelTexts.length !== 6 || firstLabelTexts.some((field) => field.text !== '4,00 €')) throw new Error('One field stays empty instead of inheriting the general text: ' + JSON.stringify(firstLabelTexts));

    await page.reload({ waitUntil: 'networkidle' });
    await page.waitForFunction(() => document.documentElement.dataset.labelFontFit === 'ready');
    const persistedTexts = await page.locator('[data-label-sheet] .label-content-text').evaluateAll((fields) => fields.slice(0, 6).map((field) => field.textContent));
    if (persistedTexts.length !== 6 || persistedTexts.some((text) => text !== '4,00 €')) throw new Error('Empty override returns after restoring browser state: ' + JSON.stringify(persistedTexts));

    await page.selectOption('[name="selectedLabel"]', '0');
    await page.check('[name="fieldDisabled"]');
    await page.waitForFunction(() => Array.from(document.querySelectorAll('[data-label-sheet] [data-field-index]')).every((field) => Number(field.dataset.fieldIndex) >= 6));
    const disabledFirstLabel = await page.locator('[data-label-sheet] [data-field-index]').evaluateAll((fields) => fields.filter((field) => Number(field.dataset.fieldIndex) < 6).length);
    if (disabledFirstLabel !== 0) throw new Error('Explicitly disabled physical label still contains visible fields.');

    await browser.close();
    console.log('PASS empty individual value inherits global text; explicit disable remains blank');
})().catch((error) => { console.error(error); process.exit(1); });
