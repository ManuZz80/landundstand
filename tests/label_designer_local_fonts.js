'use strict';

const { chromium } = require('../QA/runtime-playwright-webmcp-2026-10-25/node_modules/playwright');

(async () => {
    const executablePath = process.env.LABEL_BROWSER_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
    const browser = await chromium.launch({ executablePath, headless: true, timeout: 15000 });
    try {
        const page = await browser.newPage();
        await page.addInitScript(() => {
            window.__nativeLocalFontAccess = typeof window.queryLocalFonts === 'function';
            Object.defineProperty(window, 'queryLocalFonts', {
                configurable: true,
                value: () => new Promise((resolve) => setTimeout(() => resolve([]), 150)),
            });
        });
        await page.goto('http://127.0.0.1:8085/etiketten-generator', { waitUntil: 'networkidle', timeout: 15000 });
        await page.waitForFunction(() => document.documentElement.dataset.labelDesignerReady === 'ready', null, { timeout: 10000 });

        const button = page.locator('[data-system-fonts]');
        const note = page.locator('[data-system-font-note]');
        if (await button.isHidden()) throw new Error('Local font access button is hidden although queryLocalFonts is available.');
        await button.click();
        const immediate = await note.textContent();
        if (!immediate.includes('gelesen')) throw new Error('Local font access click has no immediate visible feedback: ' + immediate);
        await page.waitForFunction(() => document.querySelector('[data-system-font-note]').textContent.includes('keine installierten Schriftarten'), null, { timeout: 3000 });

        await page.evaluate(() => {
            Object.defineProperty(window, 'queryLocalFonts', {
                configurable: true,
                value: async () => [{ family: 'Unreadable browser font', style: 'Regular', blob: async () => { throw new DOMException('Unreadable for browser test', 'NotReadableError'); } }],
            });
        });
        await button.click();
        await page.waitForFunction(() => document.querySelector('[data-system-font-note]').textContent.includes('konnten vom Browser nicht gelesen werden'), null, { timeout: 3000 });

        await page.evaluate(() => {
            Object.defineProperty(window, 'queryLocalFonts', {
                configurable: true,
                value: async () => { throw new DOMException('Denied for browser test', 'NotAllowedError'); },
            });
        });
        await button.click();
        await page.waitForFunction(() => document.querySelector('[data-system-font-note]').textContent.includes('nicht erteilt'), null, { timeout: 3000 });
        if (await button.isDisabled()) throw new Error('Local font access button stays disabled after an error.');

        console.log('PASS local font access feedback, partial failure and permission denial');
    } finally {
        await browser.close();
    }
})().catch((error) => { console.error(error); process.exit(1); });
