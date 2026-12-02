'use strict';

const path = require('node:path');
const fs = require('node:fs');
const { chromium } = require('../QA/runtime-playwright-webmcp-2026-10-25/node_modules/playwright');

const output = path.resolve(process.argv[2] || 'tmp/pdfs/label-designer');
fs.mkdirSync(output, { recursive: true });

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.LABEL_BROWSER_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
    const context = await browser.newContext({ locale: 'de-DE' });
    const page = await context.newPage({ viewport: { width: 1440, height: 1000 } });
    const errors = [];
    page.on('pageerror', (error) => errors.push(String(error)));
    page.on('console', (message) => { if (message.type() === 'error') errors.push(message.text()); });

    async function openFresh() {
        await page.goto('http://127.0.0.1:8085/etiketten-generator', { waitUntil: 'networkidle' });
        await page.evaluate(() => localStorage.clear());
        await page.reload({ waitUntil: 'networkidle' });
        await page.waitForFunction(() => document.documentElement.dataset.labelDesignerReady === 'ready');
    }

    async function writePdf(name) {
        await page.emulateMedia({ media: 'print' });
        const printState = await page.evaluate(() => {
            const root = document.querySelector('[data-label-print-root]');
            const style = getComputedStyle(root);
            const child = root.querySelector('.label-content-text');
            const childStyle = child ? getComputedStyle(child) : null;
            const childRect = child ? child.getBoundingClientRect() : null;
            return { className: root.className, inlineStyle: root.getAttribute('style'), display: style.display, visibility: style.visibility, computedWidth: style.width, computedHeight: style.height, width: root.getBoundingClientRect().width, height: root.getBoundingClientRect().height, children: root.children.length, text: root.innerText.slice(0, 30), child: child ? { inlineStyle: child.getAttribute('style'), display: childStyle.display, visibility: childStyle.visibility, opacity: childStyle.opacity, color: childStyle.color, fontSize: childStyle.fontSize, left: childRect.left, top: childRect.top, width: childRect.width, height: childRect.height } : null };
        });
        if (printState.display === 'none' || printState.children === 0 || !printState.text) throw new Error(name + ': print root is not visible or empty: ' + JSON.stringify(printState));
        await page.pdf({ path: path.join(output, name), printBackground: true, preferCSSPageSize: true, tagged: false, outline: false });
        await page.emulateMedia({ media: 'screen' });
    }

    await page.addInitScript(() => {
        Object.defineProperty(window, 'queryLocalFonts', {
            configurable: true,
            value: () => new Promise((resolve) => setTimeout(() => resolve([]), 150)),
        });
    });
    await openFresh();
    if (await page.locator('[data-system-fonts]').isHidden()) throw new Error('Local font access button is hidden although queryLocalFonts is available.');
    await page.click('[data-system-fonts]');
    const immediateSystemFontNote = await page.locator('[data-system-font-note]').textContent();
    if (!immediateSystemFontNote.includes('gelesen')) throw new Error('Local font access click has no immediate visible feedback: ' + immediateSystemFontNote);
    await page.waitForFunction(() => document.querySelector('[data-system-font-note]').textContent.includes('keine installierten Schriftarten'));
    await page.evaluate(() => {
        Object.defineProperty(window, 'queryLocalFonts', {
            configurable: true,
            value: async () => [{ family: 'Unreadable browser font', style: 'Regular', blob: async () => { throw new DOMException('Unreadable for browser test', 'NotReadableError'); } }],
        });
    });
    await page.click('[data-system-fonts]');
    await page.waitForFunction(() => document.querySelector('[data-system-font-note]').textContent.includes('konnten vom Browser nicht gelesen werden'));
    await page.evaluate(() => {
        Object.defineProperty(window, 'queryLocalFonts', {
            configurable: true,
            value: async () => { throw new DOMException('Denied for browser test', 'NotAllowedError'); },
        });
    });
    await page.click('[data-system-fonts]');
    await page.waitForFunction(() => document.querySelector('[data-system-font-note]').textContent.includes('nicht erteilt'));
    const preparationAlignment = await page.evaluate(() => {
        const form = document.querySelector('[data-label-form]');
        const top = (name) => form.elements[name].getBoundingClientRect().top;
        return { offsetDifference: Math.abs(top('offsetX') - top('offsetY')), scaleDifference: Math.abs(top('scaleX') - top('scaleY')) };
    });
    if (preparationAlignment.offsetDifference > 1 || preparationAlignment.scaleDifference > 1) throw new Error('Step 4 input rows are vertically shifted: ' + JSON.stringify(preparationAlignment));
    await page.locator('.consent-banner').evaluate((banner) => { banner.hidden = true; });
    await page.locator('#label-step-print').locator('..').screenshot({ path: path.join(output, 'step4-aligned.png') });
    const collapsedTemplates = await page.locator('.label-template-details').evaluateAll((items) => items.length === 2 && items.every((item) => !item.open));
    if (!collapsedTemplates) throw new Error('Template storage sections are not collapsed by default.');
    await page.locator('#label-step-save').locator('..').screenshot({ path: path.join(output, 'templates-collapsed.png') });
    await page.click('[data-help-open="calibration-help"]');
    await page.waitForSelector('#calibration-help[open]');
    if (!(await page.locator('#calibration-help').textContent()).includes('100 × 100 mm')) throw new Error('Calibration help is incomplete.');
    await page.locator('#calibration-help').screenshot({ path: path.join(output, 'calibration-help.png') });
    await page.click('#calibration-help [data-help-close]');
    await page.click('[data-help-open="font-permission-help"]');
    await page.waitForSelector('#font-permission-help[open]');
    if (!(await page.locator('#font-permission-help').textContent()).includes('Website-Einstellungen')) throw new Error('Font permission help is incomplete.');
    await page.click('#font-permission-help [data-help-close]');
    await page.fill('[name="templateName"]', 'Lokaler Browsertest');
    await page.locator('.label-template-details').nth(0).locator('summary').click();
    await page.click('[data-save-template]');
    await page.waitForFunction(() => Array.from(document.querySelector('[data-saved-templates]').options).some((option) => option.value === 'Lokaler Browsertest'));
    await page.locator('.label-template-details').nth(1).locator('summary').click();
    const [templateDownload] = await Promise.all([page.waitForEvent('download'), page.click('[data-export-template]')]);
    if (!templateDownload.suggestedFilename().endsWith('.json')) throw new Error('Template download does not use a JSON file.');
    const downloadedTemplate = JSON.parse(fs.readFileSync(await templateDownload.path(), 'utf8'));
    if (downloadedTemplate.templateName !== 'Lokaler Browsertest') throw new Error('Downloaded template does not contain the current named state.');
    await page.fill('[name="globalText"]', '9,99 €');
    await page.selectOption('[data-saved-templates]', 'Lokaler Browsertest');
    await page.waitForFunction(() => document.querySelector('[name="globalText"]').value === '3,50 €');
    await page.click('[data-delete-template]');
    await page.waitForFunction(() => !Array.from(document.querySelector('[data-saved-templates]').options).some((option) => option.value === 'Lokaler Browsertest') && document.querySelector('[name="globalText"]').value === '3,50 €');
    await page.fill('[name="globalText"]', '8,88 €');
    await page.click('[data-reset-designer]');
    await page.waitForFunction(() => document.querySelector('[name="globalText"]').value === '3,50 €');
    await page.evaluate(() => { window.__labelDesignerPrintCalls = 0; window.print = () => { window.__labelDesignerPrintCalls += 1; }; });
    let directPdfDownload;
    try {
        [directPdfDownload] = await Promise.all([
            page.waitForEvent('download', { timeout: 4000 }),
            page.click('[data-create-pdf]'),
        ]);
    } catch (error) {
        const printCalls = await page.evaluate(() => window.__labelDesignerPrintCalls);
        throw new Error('PDF action did not start a download and opened print instead (' + printCalls + ' print calls): ' + error.message);
    }
    if (!directPdfDownload.suggestedFilename().endsWith('.pdf')) throw new Error('Direct PDF download has no PDF filename.');
    await directPdfDownload.saveAs(path.join(output, 'direct-download.pdf'));
    if (await page.evaluate(() => window.__labelDesignerPrintCalls) !== 0) throw new Error('PDF download must not invoke the browser print dialog.');
    await page.click('[data-print]');
    await page.waitForFunction(() => window.__labelDesignerPrintCalls === 1);
    await page.evaluate(() => {
        const layout = document.querySelector('.label-designer-layout');
        window.scrollTo(0, layout.getBoundingClientRect().top + window.scrollY + 600);
    });
    const stickyPanel = await page.locator('.label-preview-column').boundingBox();
    if (!stickyPanel || stickyPanel.y < 90 || stickyPanel.y > 98) throw new Error('Whole preview panel is not sticky: ' + JSON.stringify(stickyPanel));
    await page.evaluate(() => window.scrollTo(0, 0));
    await page.waitForFunction(() => Array.from(document.querySelectorAll('.font-preview-choice span')).some((item) => item.textContent.includes('Dr Sugiyama')));
    const fontPolicies = await page.evaluate(async () => {
        const cards = Array.from(document.querySelectorAll('.font-preview-choice'));
        const dr = cards.find((card) => card.textContent.includes('Dr Sugiyama'));
        const abbeyline = cards.find((card) => card.textContent.includes('Abbeyline'));
        const family = dr ? dr.style.fontFamily.split(',')[0].replace(/["']/g, '').trim() : '';
        const abbeylineFamily = abbeyline ? abbeyline.style.fontFamily.split(',')[0].replace(/["']/g, '').trim() : '';
        const drAudit = family ? await window.LandStandLabelDesigner.inspectFontGlyphs(document, { id: family, label: 'Dr Sugiyama', face_family: family, weight: 400, style: 'normal' }) : null;
        const abbeylineAudit = abbeylineFamily ? await window.LandStandLabelDesigner.inspectFontGlyphs(document, { id: abbeylineFamily, label: 'Abbeyline', face_family: abbeylineFamily, weight: 400, style: 'normal' }) : null;
        return {
            drPreview: dr ? dr.querySelector('strong').textContent : '',
            abbeylinePreview: abbeyline ? abbeyline.querySelector('strong').textContent : '',
            drAudit,
            abbeylineAudit,
            freeMonogram: cards.some((card) => card.textContent.includes('Free Monogram')),
            lokiCola: cards.some((card) => card.textContent.includes('Loki Cola')),
        };
    });
    if (fontPolicies.drPreview !== '3,50 Euro' || fontPolicies.abbeylinePreview !== '3,50 Euro' || fontPolicies.freeMonogram || fontPolicies.lokiCola) throw new Error('Font glyph policies are not applied: ' + JSON.stringify(fontPolicies));
    await page.locator('.font-preview-choice', { hasText: 'Dr Sugiyama' }).click();
    await page.waitForFunction(() => document.querySelector('[data-label-sheet] .label-content-text')?.textContent === '3,50 Euro');
    await writePdf('a4-standard.pdf');

    await page.selectOption('[name="mode"]', 'manufacturer');
    await page.waitForFunction(() => document.querySelector('[data-paper-geometry]').hidden);
    const manufacturerFieldAlignment = await page.evaluate(() => {
        const manufacturer = document.querySelector('[name="manufacturer"]').getBoundingClientRect();
        const code = document.querySelector('[name="manufacturerCode"]').getBoundingClientRect();
        return { topDifference: Math.abs(manufacturer.top - code.top) };
    });
    if (manufacturerFieldAlignment.topDifference > 1) throw new Error('Manufacturer fields are vertically shifted: ' + JSON.stringify(manufacturerFieldAlignment));
    await page.selectOption('[name="manufacturer"]', 'Herlitz');
    for (const spelling of ['083230/3', '0832303', '083230', '08 3230/3', '08-3230/3']) {
        await page.fill('[name="manufacturerCode"]', spelling);
        await Promise.all([
            page.waitForResponse((response) => response.ok() && response.url().includes('/api/etiketten-vorlagen/suche?')),
            page.click('[data-find-template]'),
        ]);
        await page.waitForFunction(() => document.querySelector('[data-template-status]').textContent.includes('von dir angegebenen Maßen') && document.querySelector('[name="manufacturerCode"]').value === '083230/3');
        const herlitzState = await page.evaluate(() => ({
            width: document.querySelector('[name="labelWidth"]').value,
            height: document.querySelector('[name="labelHeight"]').value,
            columns: document.querySelector('[name="physicalColumns"]').value,
            rows: document.querySelector('[name="physicalRows"]').value,
            marginY: document.querySelector('[name="marginY"]').value,
        }));
        if (JSON.stringify(herlitzState) !== JSON.stringify({ width: '70', height: '37', columns: '3', rows: '8', marginY: '0.5' })) throw new Error('Herlitz layout is incorrect for ' + spelling + ': ' + JSON.stringify(herlitzState));
    }
    const herlitzSelection = { mode: await page.inputValue('[name="mode"]'), code: await page.inputValue('[name="manufacturerCode"]') };
    if (herlitzSelection.mode !== 'manufacturer' || herlitzSelection.code !== '083230/3') throw new Error('Unconfirmed Herlitz layout was not loaded as a manufacturer template: ' + JSON.stringify(herlitzSelection));
    if (!(await page.locator('[data-paper-geometry]').evaluate((element) => element.hidden))) throw new Error('Technical geometry fields remain visible for a manufacturer template.');
    await page.locator('[data-position-selector]').locator('..').evaluate((details) => { details.open = true; });
    const herlitzPositionGrid = await page.evaluate(() => {
        const selector = document.querySelector('[data-position-selector]');
        const buttons = Array.from(selector.querySelectorAll('button')).map((button) => button.getBoundingClientRect());
        return {
            columns: getComputedStyle(selector).gridTemplateColumns.split(' ').filter(Boolean).length,
            buttons: buttons.length,
            firstRowAligned: buttons.slice(0, 3).every((button) => Math.abs(button.top - buttons[0].top) < 1),
            fourthStartsNextRow: buttons[3].top > buttons[2].top + 1,
        };
    });
    if (herlitzPositionGrid.columns !== 3 || herlitzPositionGrid.buttons !== 24 || !herlitzPositionGrid.firstRowAligned || !herlitzPositionGrid.fourthStartsNextRow) throw new Error('Herlitz position selector does not mirror the 3 × 8 portrait sheet: ' + JSON.stringify(herlitzPositionGrid));
    await page.locator('[data-position-selector]').locator('..').screenshot({ path: path.join(output, 'herlitz-position-grid.png') });
    await writePdf('herlitz-083230.pdf');

    await page.fill('[name="manufacturerCode"]', '000000');
    await Promise.all([
        page.waitForResponse((response) => response.ok() && response.url().includes('/api/etiketten-vorlagen/suche?')),
        page.click('[data-find-template]'),
    ]);
    await page.waitForSelector('[data-use-custom-template]:not([hidden])');
    await page.click('[data-use-custom-template]');
    await page.waitForFunction(() => document.querySelector('[name="mode"]').value === 'custom' && !document.querySelector('[data-paper-geometry]').hidden);

    await page.selectOption('[name="mode"]', 'manufacturer');
    await page.selectOption('[name="manufacturer"]', 'HERMA');
    await page.fill('[name="manufacturerCode"]', '4464');
    await page.click('[data-find-template]');
    await page.fill('[name="contentColumns"]', '2');
    await page.fill('[name="contentRows"]', '2');
    await page.fill('[name="globalText"]', 'Äpfel 3,50 €');
    await page.waitForFunction(() => Array.from(document.querySelectorAll('.font-preview-choice span')).some((item) => item.textContent.includes('Allura')));
    await page.locator('.font-preview-choice', { hasText: 'Allura' }).click();
    await page.selectOption('[name="cutMode"]', 'lines');
    await page.waitForFunction(() => document.querySelectorAll('[data-label-print-root] .label-content-text').length === 96);
    await writePdf('herma-4464-2x2.pdf');

    await page.fill('[name="contentColumns"]', '3');
    await page.fill('[name="contentRows"]', '2');
    await page.fill('[name="globalText"]', '3,50 €');
    await page.waitForFunction(() => document.querySelectorAll('[data-label-print-root] .label-content-text').length === 144);
    await writePdf('herma-4464-3x2.pdf');

    await page.setViewportSize({ width: 1100, height: 900 });
    await page.emulateMedia({ media: 'screen' });
    await page.evaluate(() => window.scrollTo(0, 0));
    const mediumLayout = await page.evaluate(() => {
        const controls = document.querySelector('.label-controls').getBoundingClientRect();
        const preview = document.querySelector('.label-preview-column').getBoundingClientRect();
        return {
            sideBySide: preview.left >= controls.right - 1 && Math.abs(preview.top - controls.top) <= 1,
            horizontalOverflow: document.documentElement.scrollWidth > document.documentElement.clientWidth + 1,
        };
    });
    if (!mediumLayout.sideBySide || mediumLayout.horizontalOverflow) throw new Error('Desktop designer is not a clean two-column layout: ' + JSON.stringify(mediumLayout));
    await page.evaluate(() => {
        const layout = document.querySelector('.label-designer-layout');
        window.scrollTo(0, layout.getBoundingClientRect().top + window.scrollY + 600);
    });
    const mediumPanel = await page.evaluate(() => {
        const panel = document.querySelector('.label-preview-column');
        const panelRect = panel.getBoundingClientRect();
        const toolbar = document.querySelector('.label-preview-toolbar').getBoundingClientRect();
        const buttons = Array.from(document.querySelectorAll('.label-preview-toolbar button')).map((button) => button.getBoundingClientRect());
        const preview = document.querySelector('.label-preview-scroll');
        const style = getComputedStyle(panel);
        const before = panelRect.top;
        return {
            top: panelRect.top,
            bottom: panelRect.bottom,
            white: style.backgroundColor === 'rgb(255, 255, 255)',
            bordered: parseFloat(style.borderTopWidth) > 0,
            rounded: parseFloat(style.borderTopLeftRadius) > 0,
            toolbarInside: toolbar.top >= panelRect.top && toolbar.bottom <= panelRect.bottom,
            buttonsInside: buttons.every((button) => button.left >= panelRect.left && button.right <= panelRect.right),
            previewContained: preview.scrollHeight <= preview.clientHeight + 1 && preview.scrollWidth <= preview.clientWidth + 1,
            stableTop: before === panel.getBoundingClientRect().top,
        };
    });
    if (mediumPanel.top < 90 || mediumPanel.top > 98 || mediumPanel.bottom > 900 || !mediumPanel.white || !mediumPanel.bordered || !mediumPanel.rounded || !mediumPanel.toolbarInside || !mediumPanel.buttonsInside || !mediumPanel.previewContained || !mediumPanel.stableTop) throw new Error('Sticky preview panel is incomplete: ' + JSON.stringify(mediumPanel));
    await page.screenshot({ path: path.join(output, 'medium.png') });

    await page.setViewportSize({ width: 390, height: 844 });
    await page.emulateMedia({ media: 'screen' });
    await page.evaluate(() => window.scrollTo(0, 0));
    const mobileLayout = await page.evaluate(() => ({
        overflow: document.documentElement.scrollWidth > document.documentElement.clientWidth + 1,
        manufacturerPadding: getComputedStyle(document.querySelector('select[name="manufacturer"]').closest('label')).paddingTop,
    }));
    if (mobileLayout.overflow) errors.push('Mobile page has horizontal document overflow.');
    if (mobileLayout.manufacturerPadding !== '0px') errors.push('Manufacturer field has unexpected top padding in the one-column mobile layout: ' + mobileLayout.manufacturerPadding);
    await page.screenshot({ path: path.join(output, 'mobile.png'), fullPage: true });

    await browser.close();
    if (errors.length) throw new Error(errors.join('\n'));
    console.log('PASS browser runtime, responsive layout, direct PDF download and four print PDFs');
})().catch((error) => { console.error(error); process.exit(1); });
