'use strict';

const { chromium } = require('../QA/runtime-playwright-webmcp-2026-10-25/node_modules/playwright');

const assert = (condition, message) => { if (!condition) throw new Error(message); };

(async () => {
    const browser = await chromium.launch({ headless: true });
    try {
        for (const viewport of [
            { width: 1100, height: 900, inline: true, normalInline: true, cardsInline: true, label: 'desktop' },
            { width: 760, height: 900, inline: false, normalInline: true, cardsInline: true, label: 'tablet' },
            { width: 390, height: 900, inline: false, normalInline: false, cardsInline: false, label: 'mobile' },
        ]) {
            const page = await browser.newPage({ viewport });
            await page.setContent(`<!doctype html><html><head><link rel="stylesheet" href="http://host.docker.internal:8085/assets/css/app.css?v=168"><link rel="stylesheet" href="http://host.docker.internal:8085/assets/css/design-system.css"></head><body><main class="operator-dashboard"><header class="operator-dashboard-heading"><p class="eyebrow">Deine Standorte – deine Verwaltung</p><p class="operator-dashboard-kicker">Aktuelle Verkaufsstelle</p><h1 class="operator-stand-title">Standgut</h1></header><section class="panel dashboard-card restock-panel"><h2>Frisch aufgefüllt</h2><p>Die Meldung wird öffentlich 24 Stunden hervorgehoben.</p></section><section id="neuigkeiten" class="panel dashboard-card news-management-card"><div class="news-management-top"><header class="dashboard-card__header"><p class="eyebrow">Neuigkeiten</p><h2>Neuigkeiten verwalten</h2><p>Veröffentliche neue Meldungen und verwalte deine bestehenden Neuigkeiten.</p></header><section class="news-fixed-master-section"><form class="fixed-news-toggle fixed-news-toggle--master"><label><input type="checkbox"><span><strong>Feste Hinweise generell erlauben</strong><small>Steuert die Anzeige fester Hinweise. Veröffentlichst du unten eine Meldung als festen Hinweis, wird diese Freigabe automatisch aktiviert. Das Abschalten entfernt einen aktuell festen Hinweis sofort; normale Neuigkeiten bleiben unverändert.</small></span></label></form></section></div><div class="dashboard-card__content"><div class="dashboard-card__section news-create-section"><form class="operator-news-form form-stack"><div class="news-field-heading"><div class="news-type-copy news-type-copy--normal"><label for="qa-news"><strong>Kurze Neuigkeit</strong></label><small class="muted news-lifetime-hint">Nach 24 Stunden automatisch ausgeblendet.</small></div><div class="news-type-copy news-type-copy--fixed"><label class="news-fixed-option"><input type="checkbox" data-news-fixed-create><span><strong>Fester Hinweis</strong> <small class="muted news-lifetime-hint">– läuft nicht nach 24 Stunden ab.</small></span></label></div></div><textarea id="qa-news">Eine neue Meldung</textarea></form></div><section id="neuigkeiten-verlauf" class="dashboard-card__section news-current-section"><div class="news-history-list news-current-list"><article class="operator-news-item"><strong>Neueste Neuigkeit</strong><p>Heute frisch aufgefüllt.</p></article><article class="operator-news-item is-fixed"><strong>Fester Hinweis</strong><p>Bleibt bis zur Deaktivierung sichtbar.</p></article></div></section></div></section><section id="neuigkeiten-archiv" class="panel dashboard-card operator-collapsible-panel"><details class="operator-section-disclosure"><summary><span class="eyebrow">Archiv</span><span class="operator-section-title">Neuigkeiten-Archiv</span><span class="operator-section-preview">Reaktiviere entfernte oder automatisch abgelaufene Meldungen.</span></summary><div class="operator-section-content"></div></details></section><section id="stand-bekannter-machen" class="panel"><h2>Mach deinen Stand bekannter</h2></section></main></body></html>`, { waitUntil: 'networkidle' });
            await page.evaluate(() => document.body.classList.add('design-system'));
            const layout = await page.evaluate(() => {
                const box = (selector) => {
                    const rect = document.querySelector(selector).getBoundingClientRect();
                    return { left: rect.left, right: rect.right, top: rect.top, bottom: rect.bottom, width: rect.width };
                };
                const textBox = (selector) => {
                    const range = document.createRange();
                    range.selectNodeContents(document.querySelector(selector));
                    const rect = range.getBoundingClientRect();
                    return { left: rect.left, right: rect.right, top: rect.top, bottom: rect.bottom, width: rect.width };
                };
                const firstTextLine = (selector) => {
                    const element = document.querySelector(selector);
                    const rect = element.getBoundingClientRect();
                    const lineHeight = parseFloat(getComputedStyle(element).lineHeight);
                    return { top: rect.top, bottom: rect.top + lineHeight, center: rect.top + lineHeight / 2 };
                };
                const cards = [...document.querySelectorAll('.news-current-list > .operator-news-item')].map((card) => {
                    const rect = card.getBoundingClientRect();
                    return { left: rect.left, right: rect.right, top: rect.top, bottom: rect.bottom };
                });
                const archivePreview = document.querySelector('#neuigkeiten-archiv .operator-section-preview');
                return {
                    dashboardHeading: box('.operator-dashboard-heading'),
                    restock: box('.restock-panel'),
                    heading: box('.news-management-top > header'),
                    master: box('.news-fixed-master-section'),
                    masterCheckbox: box('.news-fixed-master-section input'),
                    masterHintLine: firstTextLine('.news-fixed-master-section small'),
                    normal: box('.news-type-copy--normal'),
                    normalLabel: textBox('.news-type-copy--normal strong'),
                    normalHint: textBox('.news-type-copy--normal small'),
                    fixed: box('.news-type-copy--fixed'),
                    fixedCheckbox: box('.news-type-copy--fixed input'),
                    fixedLabel: textBox('.news-type-copy--fixed strong'),
                    fixedHint: textBox('.news-type-copy--fixed small'),
                    fixedCheckboxVisible: document.querySelector('[data-news-fixed-create]').getClientRects().length === 1,
                    textarea: box('.operator-news-form textarea'),
                    cards,
                    news: box('#neuigkeiten'),
                    archive: box('#neuigkeiten-archiv'),
                    archiveEyebrow: box('#neuigkeiten-archiv .eyebrow'),
                    archiveTitle: box('#neuigkeiten-archiv .operator-section-title'),
                    archivePreview: box('#neuigkeiten-archiv .operator-section-preview'),
                    archivePreviewLineHeight: parseFloat(getComputedStyle(archivePreview).lineHeight),
                    social: box('#stand-bekannter-machen'),
                    overflow: document.documentElement.scrollWidth - document.documentElement.clientWidth,
                };
            });
            const compactNormal = await page.evaluate(() => {
                const rect = (selector) => {
                    const box = document.querySelector(selector).getBoundingClientRect();
                    return { left: box.left, right: box.right, top: box.top, bottom: box.bottom, width: box.width };
                };
                return {
                    heading: rect('.news-field-heading'),
                    normal: rect('.news-type-copy--normal'),
                    label: rect('.news-type-copy--normal label'),
                    hint: rect('.news-type-copy--normal small'),
                };
            });
            assert(Math.max(layout.normal.bottom, layout.fixed.bottom) <= layout.textarea.top, 'Lifetime hints are not grouped above the text field: ' + JSON.stringify(layout));
            assert(layout.fixedCheckboxVisible, 'Per-message fixed-news checkbox is not visible while the global switch is off: ' + JSON.stringify(layout));
            const masterCheckboxCenter = (layout.masterCheckbox.top + layout.masterCheckbox.bottom) / 2;
            const fixedCheckboxCenter = (layout.fixedCheckbox.top + layout.fixedCheckbox.bottom) / 2;
            assert(Math.abs(masterCheckboxCenter - layout.masterHintLine.center) <= 3, `${viewport.label}: master checkbox does not sit on the first explanatory text line: ${JSON.stringify(layout)}`);
            assert(Math.abs(fixedCheckboxCenter - ((layout.fixedLabel.top + layout.fixedLabel.bottom) / 2)) <= 2, `${viewport.label}: fixed-news checkbox does not sit on its label text line: ${JSON.stringify(layout)}`);
            assert(layout.restock.top - layout.dashboardHeading.bottom <= 24, 'Dashboard heading leaves excessive space before the first card: ' + JSON.stringify(layout));
            assert(layout.news.bottom <= layout.archive.top && layout.archive.bottom <= layout.social.top, 'Archive and social cards are not in requested order: ' + JSON.stringify(layout));
            assert(Math.abs(layout.archive.left - layout.news.left) <= 1 && Math.abs(layout.archive.right - layout.news.right) <= 1, 'Collapsed archive does not use the full dashboard width: ' + JSON.stringify(layout));
            assert(layout.archiveTitle.top > layout.archiveEyebrow.bottom && layout.archivePreview.top > layout.archiveTitle.bottom, 'Archive summary is not arranged as eyebrow, title and description on three lines: ' + JSON.stringify(layout));
            if (viewport.normalInline) {
                assert(compactNormal.hint.top < compactNormal.label.bottom && compactNormal.hint.bottom > compactNormal.label.top, 'Desktop normal-news hint is not on one line with its label: ' + JSON.stringify(compactNormal));
            } else {
                assert(compactNormal.hint.top >= compactNormal.label.bottom - 1, 'Mobile normal-news hint does not wrap naturally: ' + JSON.stringify(compactNormal));
            }
            if (viewport.inline) {
                assert(Math.abs(layout.heading.top - layout.master.top) <= 1 && layout.master.left > layout.heading.right, 'Desktop heading and master switch are not side by side: ' + JSON.stringify(layout));
                assert(Math.abs(layout.fixed.top - layout.normal.top) <= 1, 'Desktop normal-news and fixed-news options are not on the same row: ' + JSON.stringify(layout));
                assert(Math.abs(layout.fixedLabel.top - layout.normalLabel.top) <= 1 && Math.abs(layout.fixedLabel.bottom - layout.normalLabel.bottom) <= 1, 'Desktop news-option labels do not share the same text line: ' + JSON.stringify(layout));
                assert(Math.abs(layout.fixedHint.top - layout.normalHint.top) <= 1 && Math.abs(layout.fixedHint.bottom - layout.normalHint.bottom) <= 1, 'Desktop news-option hints do not share the same text line: ' + JSON.stringify(layout));
                assert(layout.fixedHint.top < layout.fixedLabel.bottom && layout.fixedHint.bottom > layout.fixedLabel.top && layout.fixedCheckbox.top < layout.fixedLabel.bottom && layout.fixedCheckbox.bottom > layout.fixedLabel.top, 'Desktop fixed-news checkbox, label and hint do not form one line: ' + JSON.stringify(layout));
                assert(layout.archivePreview.bottom - layout.archivePreview.top <= layout.archivePreviewLineHeight * 1.25, 'Desktop archive description wraps instead of using one line: ' + JSON.stringify(layout));
            } else {
                assert(layout.master.top > layout.heading.bottom, 'Mobile heading and master switch do not stack cleanly: ' + JSON.stringify(layout));
                assert(layout.fixed.top >= layout.normal.bottom - 1, 'Mobile fixed-news checkbox overlaps the normal-news line: ' + JSON.stringify(layout));
                assert(layout.fixed.top - layout.normal.bottom <= 8, 'Mobile news options leave excessive vertical space: ' + JSON.stringify(layout));
            }
            if (viewport.cardsInline) assert(Math.abs(layout.cards[0].top - layout.cards[1].top) <= 1 && layout.cards[1].left > layout.cards[0].right, `${viewport.label}: online news are not side by side: ${JSON.stringify(layout)}`);
            else assert(layout.cards[1].top > layout.cards[0].bottom, 'Mobile online news do not stack cleanly: ' + JSON.stringify(layout));
            assert(layout.overflow <= 1, 'News management overflows horizontally: ' + JSON.stringify(layout));
            await page.close();
        }
        console.log('PASS one-line fixed-news control and full-width three-line archive summary');
    } finally {
        await browser.close();
    }
})().catch((error) => { console.error(error); process.exit(1); });
