'use strict';

const { chromium } = require('../QA/runtime-playwright-webmcp-2026-10-25/node_modules/playwright');

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.LABEL_BROWSER_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
    const context = await browser.newContext({ locale: 'de-DE' });
    const page = await context.newPage({ viewport: { width: 1440, height: 1000 } });
    const errors = [];
    page.on('pageerror', (error) => errors.push(String(error)));
    page.on('console', (message) => { if (message.type() === 'error') errors.push(message.text()); });

    await page.addInitScript(() => {
        Object.defineProperty(window, 'queryLocalFonts', { configurable: true, value: async () => [] });
    });
    await page.goto('http://127.0.0.1:8085/etiketten-generator', { waitUntil: 'networkidle' });
    await page.evaluate(() => localStorage.clear());
    await page.reload({ waitUntil: 'networkidle' });
    await page.waitForFunction(() => document.documentElement.dataset.labelDesignerReady === 'ready');
    await page.waitForFunction(() => Array.from(document.querySelectorAll('.font-preview-choice span')).some((item) => item.textContent.includes('Abbeyline')));

    await page.fill('[name="contentColumns"]', '3');
    await page.fill('[name="contentRows"]', '3');
    await page.fill('[name="fontSize"]', '18');
    await page.selectOption('[name="autoFit"]', '1');
    await page.locator('.font-preview-choice', { hasText: 'Abbeyline' }).click();
    await page.locator('.font-preview-choice', { hasText: 'Arial / Standardschrift' }).click();
    await page.locator('.font-preview-choice', { hasText: 'Abbeyline' }).click();
    await page.waitForFunction(() => document.querySelector('[data-label-sheet] .label-content-text')?.dataset.effectiveFontSize);

    const fitted = await page.evaluate(() => {
        const input = document.querySelector('[name="fontSize"]');
        const fields = Array.from(document.querySelectorAll('[data-label-sheet] .label-content-text'));
        const sheet = document.querySelector('[data-label-sheet]').getBoundingClientRect();
        const sizes = fields.map((field) => Number(field.dataset.effectiveFontSize));
        const paddings = fields.map((field) => parseFloat(getComputedStyle(field).paddingLeft));
        return {
            input: Number(input.value),
            sizes,
            paddings,
            expectedPadding: sheet.width / 210,
            textsComplete: fields.every((field) => field.textContent === '3,50 Euro'),
            overflowFree: fields.every((field) => field.scrollWidth <= field.clientWidth && field.scrollHeight <= field.clientHeight),
        };
    });
    if (!fitted.textsComplete) throw new Error('A field lost its text after switching back to Abbeyline.');
    if (!fitted.overflowFree) throw new Error('Auto-fit leaves content outside its field.');
    if (!fitted.sizes.length || new Set(fitted.sizes).size !== 1) throw new Error('Auto-fit does not use one reliable size for all fields: ' + JSON.stringify(fitted.sizes));
    if (fitted.input !== fitted.sizes[0]) throw new Error('Visible font-size input does not show the fitted size: ' + JSON.stringify(fitted));
    if (fitted.paddings.some((padding) => Math.abs(padding - fitted.expectedPadding) > 0.2)) throw new Error('Safe inset does not scale as one millimetre with the sheet: ' + JSON.stringify(fitted));

    const apiFonts = await page.evaluate(async () => (await (await fetch('/api/etiketten-schriften')).json()).data);
    const sourceFont = apiFonts.find((font) => /abbeyline/i.test(font.label));
    if (!sourceFont) throw new Error('Abbeyline test font is unavailable.');
    await page.evaluate(async (font) => {
        const blob = await (await fetch(font.url)).blob();
        Object.defineProperty(window, 'queryLocalFonts', {
            configurable: true,
            value: async () => [{ family: 'QA Local Family', style: 'Italic', blob: async () => blob }],
        });
    }, sourceFont);
    await page.click('[data-system-fonts]');
    await page.waitForFunction(() => document.querySelector('[data-system-font-note]').textContent.includes('1 installierte'));
    if (await page.locator('[data-unload-local-fonts]').isHidden()) throw new Error('Unload action stays hidden after loading a local font.');
    await page.selectOption('[data-font-source]', 'local');
    await page.selectOption('[data-font-property]', 'italic');
    const filteredLabels = await page.locator('.font-preview-choice span').allTextContents();
    if (filteredLabels.length !== 1 || !filteredLabels[0].includes('QA Local Family')) throw new Error('Local/source/style filters are ineffective: ' + JSON.stringify(filteredLabels));
    await page.click('[data-unload-local-fonts]');
    await page.waitForFunction(() => document.querySelector('[data-unload-local-fonts]').hidden);
    if ((await page.locator('.font-preview-choice').count()) !== 0) throw new Error('Unloaded local fonts remain in the filtered library.');

    await browser.close();
    if (errors.length) throw new Error(errors.join('\n'));
    console.log('PASS label auto-fit, font switching, filters and local-font unloading');
})().catch((error) => { console.error(error); process.exit(1); });
