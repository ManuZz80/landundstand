'use strict';

const { chromium } = require('../QA/runtime-playwright-webmcp-2026-10-25/node_modules/playwright');

(async () => {
    const browser = await chromium.launch({ headless: true, channel: 'chrome' });
    try {
        for (const viewport of [{ width: 1280, height: 900, label: 'desktop' }, { width: 390, height: 844, label: 'mobile' }]) {
            const page = await browser.newPage({ viewport });
            await page.goto('http://127.0.0.1:8085/newsletter?source=homepage', { waitUntil: 'domcontentloaded' });
            const state = await page.evaluate(() => {
                const panel = document.querySelector('#newsletter-anmeldung');
                const form = panel?.querySelector('form');
                const email = form?.querySelector('input[type="email"]');
                const consent = form?.querySelector('.check');
                const button = form?.querySelector('button[type="submit"]');
                const panelBox = panel?.getBoundingClientRect();
                const emailBox = email?.getBoundingClientRect();
                const consentBox = consent?.getBoundingClientRect();
                const buttonBox = button?.getBoundingClientRect();
                return {
                    source: form?.querySelector('input[name="source"]')?.value,
                    inside: Boolean(panelBox && emailBox && buttonBox && emailBox.left >= panelBox.left && emailBox.right <= panelBox.right && buttonBox.left >= panelBox.left && buttonBox.right <= panelBox.right),
                    spaced: Boolean(emailBox && consentBox && buttonBox && consentBox.top - emailBox.bottom >= 12 && buttonBox.top - consentBox.bottom >= 12),
                    overflow: document.documentElement.scrollWidth > innerWidth,
                };
            });
            if (state.source !== 'homepage' || !state.inside || !state.spaced || state.overflow) throw new Error(`${viewport.label}: newsletter form layout is invalid: ${JSON.stringify(state)}`);
            await page.close();
        }
        console.log('PASS public newsletter form is accessible, spaced and responsive');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exit(1); });
