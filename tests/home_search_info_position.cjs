const { chromium } = require('../QA/runtime-playwright-webmcp-2026-10-25/node_modules/playwright');
const assert = require('node:assert/strict');

const baseUrl = process.env.QA_BASE_URL || 'http://localhost:8085';

async function measure(page, viewport) {
    await page.setViewportSize(viewport);
    await page.goto(baseUrl, { waitUntil: 'domcontentloaded' });
    await page.locator('summary[aria-label="Hinweis zum Suchmittelpunkt"]').click();

    return page.evaluate(() => {
        const label = document.querySelector('label[for="search-query"]');
        const info = document.querySelector('summary[aria-label="Hinweis zum Suchmittelpunkt"]');
        const radiusLabel = document.querySelector('label[for="search-radius"]');
        const helpText = document.querySelector('.search-location-help p');

        if (!label || !info || !radiusLabel || !helpText) {
            return { found: false };
        }

        const textNode = [...label.childNodes].find(
            (node) => node.nodeType === Node.TEXT_NODE && node.textContent.trim()
        );
        const range = document.createRange();
        range.selectNodeContents(textNode || label);

        const textRect = range.getBoundingClientRect();
        const infoRect = info.getBoundingClientRect();
        const radiusRect = radiusLabel.getBoundingClientRect();
        const helpRect = helpText.getBoundingClientRect();

        return {
            found: true,
            gapLabelToInfo: infoRect.left - textRect.right,
            gapInfoToRadius: radiusRect.left - infoRect.right,
            centerDelta: Math.abs(
                (infoRect.top + infoRect.height / 2) - (textRect.top + textRect.height / 2)
            ),
            infoRight: infoRect.right,
            viewportWidth: window.innerWidth,
            documentWidth: document.documentElement.scrollWidth,
            helpLeft: helpRect.left,
            helpRight: helpRect.right,
        };
    });
}

(async () => {
    const browser = await chromium.launch({ headless: true });

    try {
        const page = await browser.newPage();
        const desktop = await measure(page, { width: 1270, height: 944 });

        assert.equal(desktop.found, true, 'Suchlabel und Infohinweis müssen vorhanden sein');
        assert.ok(
            desktop.gapLabelToInfo >= 4 && desktop.gapLabelToInfo <= 12,
            `Desktop: Das i muss direkt hinter dem Ortslabel stehen (Abstand: ${desktop.gapLabelToInfo}px)`
        );
        assert.ok(
            desktop.gapInfoToRadius >= 24,
            `Desktop: Das i muss klar vom Umkreis getrennt sein (Abstand: ${desktop.gapInfoToRadius}px)`
        );
        assert.ok(desktop.centerDelta <= 3, 'Desktop: Label und i müssen auf einer Linie stehen');
        assert.ok(desktop.helpLeft >= 0 && desktop.helpRight <= desktop.viewportWidth, 'Desktop: Der aufgeklappte Hinweis muss vollständig sichtbar bleiben');

        const mobile = await measure(page, { width: 390, height: 844 });
        assert.equal(mobile.found, true, 'Mobile: Suchlabel und Infohinweis müssen vorhanden sein');
        assert.ok(
            mobile.gapLabelToInfo >= 4 && mobile.gapLabelToInfo <= 12,
            `Mobile: Das i muss direkt hinter dem Ortslabel stehen (Abstand: ${mobile.gapLabelToInfo}px)`
        );
        assert.ok(mobile.centerDelta <= 3, 'Mobile: Label und i müssen auf einer Linie stehen');
        assert.ok(mobile.infoRight <= mobile.viewportWidth, 'Mobile: Der Infohinweis darf nicht abgeschnitten werden');
        assert.ok(mobile.documentWidth <= mobile.viewportWidth, 'Mobile: Das Suchformular darf nicht horizontal überlaufen');
        assert.ok(mobile.helpLeft >= 0 && mobile.helpRight <= mobile.viewportWidth, 'Mobile: Der aufgeklappte Hinweis muss vollständig sichtbar bleiben');

        console.log('OK: Ortslabel und Infohinweis bleiben auf Desktop und Mobile eindeutig zusammen.');
    } finally {
        await browser.close();
    }
})().catch((error) => {
    console.error(error.message);
    process.exit(1);
});
