'use strict';

const { chromium } = require('../QA/runtime-playwright-webmcp-2026-10-25/node_modules/playwright');

const baseUrl = process.env.QA_BASE_URL || 'http://127.0.0.1:8085';

function assert(condition, message) {
    if (!condition) throw new Error(message);
}

(async () => {
    const browser = await chromium.launch({ headless: true });
    try {
        const page = await browser.newPage({ viewport: { width: 390, height: 844 } });
        page.setDefaultTimeout(10000);
        await page.goto(`${baseUrl}/`, { waitUntil: 'domcontentloaded' });
        await page.locator('.site-footer').waitFor();

        const layout = await page.evaluate(() => {
            const navs = [...document.querySelectorAll('.footer-links .footer-nav')];
            const columns = [...document.querySelectorAll('.footer-links .footer-nav-column')];
            const compactLinkLabels = new Set(['Saisonkalender', 'Neue Funktionen', 'Kontakt', 'Datenschutz']);
            const links = [...document.querySelectorAll('.footer-links .footer-nav a')];
            const rects = navs.map(nav => {
                const rect = nav.getBoundingClientRect();
                return { top: rect.top, bottom: rect.bottom, left: rect.left };
            });
            return {
                navCount: navs.length,
                wrapperCount: columns.length,
                columnCount: new Set(rects.map(rect => Math.round(rect.left))).size,
                groupGaps: columns.map(column => {
                    const groups = [...column.querySelectorAll(':scope > .footer-nav')];
                    if (groups.length !== 2) return null;
                    return groups[1].getBoundingClientRect().top - groups[0].getBoundingClientRect().bottom;
                }),
                compactLinkHeights: links
                    .filter(link => compactLinkLabels.has(link.textContent.trim()))
                    .map(link => link.getBoundingClientRect().height),
                overflow: document.documentElement.scrollWidth - document.documentElement.clientWidth,
            };
        });

        assert(layout.navCount === 4 && layout.wrapperCount === 2 && layout.columnCount === 2, `Mobile footer does not keep four groups in two independent columns: ${JSON.stringify(layout)}`);
        assert(layout.groupGaps.every(gap => gap >= 0 && gap <= 16), `Footer columns have excessive group gaps: ${JSON.stringify(layout)}`);
        assert(layout.compactLinkHeights.length === 4, `Compact footer link fixtures are incomplete: ${JSON.stringify(layout)}`);
        assert(layout.compactLinkHeights.every(height => height >= 28 && height <= 32), `Footer links still use inflated row heights: ${JSON.stringify(layout)}`);
        assert(layout.overflow <= 1, `Footer causes horizontal overflow: ${JSON.stringify(layout)}`);

        console.log('PASS mobile footer columns and link rows are compact and independent');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exit(1); });
