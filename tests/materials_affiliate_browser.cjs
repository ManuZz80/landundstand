'use strict';

const { chromium } = require('../QA/runtime-playwright-webmcp-2026-10-25/node_modules/playwright');

const pageUrl = 'http://127.0.0.1:8085/markenmaterial';
const directUrl = 'https://www.aufkleberdealer.de/Aufkleber-drucken-lassen';
const affiliateUrl = 'https://t.adcell.com/p/click?promoId=124931&slotId=161945&param0=https%3A%2F%2Fwww.aufkleberdealer.de%2FAufkleber-drucken-lassen';
const impressionUrl = 'https://t.adcell.com/p/view?promoId=124931&slotId=161945';

(async () => {
    const browser = await chromium.launch({ headless: true, channel: 'chrome' });
    const legacyConsent = await browser.newContext();
    await legacyConsent.addCookies([{ name: 'landstand_consent', value: encodeURIComponent('v3|analytics=1|advertising=1'), url: 'http://127.0.0.1:8085/' }]);
    const legacyPage = await legacyConsent.newPage();
    await legacyPage.goto(pageUrl, { waitUntil: 'domcontentloaded' });
    if (!await legacyPage.locator('#consent-banner').isVisible()) throw new Error('Legacy consent was not requested again for the new affiliate purpose.');
    if (!await legacyPage.locator('[data-print-affiliate-link]').evaluateAll((links, expected) => links.length === 2 && links.every(link => link.href === expected), directUrl)) throw new Error('Legacy consent activated affiliate tracking before renewed consent.');
    await legacyConsent.close();

    const serverRendered = await browser.newContext({ javaScriptEnabled: false });
    await serverRendered.addCookies([{ name: 'landstand_consent', value: encodeURIComponent('v6|analytics=1|advertising=0|affiliate=1'), url: 'http://127.0.0.1:8085/' }]);
    const serverPage = await serverRendered.newPage();
    await serverPage.goto(pageUrl, { waitUntil: 'domcontentloaded' });
    const serverHrefs = await serverPage.locator('[data-print-affiliate-link]').evaluateAll(links => links.map(link => link.href));
    if (serverHrefs.length !== 2 || serverHrefs.some(href => href !== affiliateUrl)) throw new Error(`Stored affiliate consent was not applied server-side: ${serverHrefs.join(', ')}`);
    const serverText = await serverPage.locator('.print-service-panel').textContent();
    if (serverText.includes('Direkter Link ohne Affiliate-Tracking') || serverText.includes('Mit deiner Werbeeinwilligung')) throw new Error('Internal consent status is still visible in the print panel.');
    await serverRendered.close();

    const context = await browser.newContext();
    const requests = [];
    await context.route('https://www.aufkleberdealer.de/**', route => route.fulfill({ status: 200, contentType: 'text/html', body: '<title>Direktes Ziel</title>' }));
    await context.route('https://t.adcell.com/**', route => {
        requests.push(route.request().url());
        return route.fulfill({ status: 200, contentType: 'text/html', body: '<title>Affiliate-Ziel</title>' });
    });
    const page = await context.newPage();
    page.setDefaultTimeout(8000);
    await page.goto(pageUrl, { waitUntil: 'domcontentloaded' });

    const roundLink = page.locator('[data-round-sticker-print-link]');
    const generalLink = page.getByRole('link', { name: 'Druckerei für andere Materialien öffnen' });
    const initial = await page.locator('[data-print-affiliate-link]').evaluateAll(links => links.map(element => ({ href: element.href, target: element.target, rel: element.rel, text: element.textContent.trim() })));
    if (initial.length !== 2 || initial.some(link => link.href !== directUrl || link.target !== '_blank' || !['sponsored', 'noopener', 'noreferrer'].every(token => link.rel.split(/\s+/).includes(token)))) {
        throw new Error(`Initial print links are invalid: ${JSON.stringify(initial)}`);
    }
    if (initial[0].text !== 'Runden 100-mm-Aufkleber drucken – PDF wird geladen' || initial[1].text !== 'Druckerei für andere Materialien öffnen') throw new Error('Print actions are not clearly named.');
    if (await roundLink.getAttribute('data-download-url') !== '/downloads/markenmaterial/01-aufkleber-rund-100mm.pdf') throw new Error('Round sticker action has the wrong print file.');
    await page.locator('.compact-info summary').click();
    if (!await page.locator('.compact-info p').isVisible() || !await page.locator('.compact-info p').textContent().then(text => text.includes('Schilder, Aufsteller, Flyer'))) throw new Error('Compact help for other materials is missing.');
    if (!await page.getByText('Werbung · Affiliate-Link', { exact: true }).isVisible()) throw new Error('Affiliate advertising label is not visible.');
    if (requests.includes(impressionUrl)) throw new Error('ADCELL impression pixel loaded without consent.');

    const directPopupPromise = context.waitForEvent('page');
    const pdfDownloadPromise = page.waitForEvent('download');
    await roundLink.click();
    const [directPopup, pdfDownload] = await Promise.all([directPopupPromise, pdfDownloadPromise]);
    await directPopup.waitForLoadState('domcontentloaded');
    if (directPopup.url() !== directUrl) throw new Error(`Direct fallback opened the wrong target: ${directPopup.url()}`);
    if (pdfDownload.suggestedFilename() !== 'Land-und-Stand-Aufkleber-rund-100mm.pdf') throw new Error(`Round sticker PDF was not downloaded: ${pdfDownload.suggestedFilename()}`);
    await directPopup.close();

    await page.locator('[data-consent-all]').click();
    await page.waitForFunction(expected => Array.from(document.querySelectorAll('[data-print-affiliate-link]')).every(link => link.href === expected), affiliateUrl);
    if (requests.includes(impressionUrl)) throw new Error('ADCELL impression pixel loaded after consent despite the documented open point.');

    const affiliatePopupPromise = context.waitForEvent('page');
    await generalLink.click();
    const affiliatePopup = await affiliatePopupPromise;
    await affiliatePopup.waitForLoadState('domcontentloaded');
    if (!requests.includes(affiliateUrl) || affiliatePopup.url() !== affiliateUrl) throw new Error('The unchanged ADCELL affiliate URL was not opened after consent.');
    await affiliatePopup.close();

    await page.evaluate(() => window.LandStandConsent.open());
    await page.locator('[data-consent-essential]').last().click();
    await page.waitForFunction(expected => Array.from(document.querySelectorAll('[data-print-affiliate-link]')).every(link => link.href === expected), directUrl);
    if (requests.includes(impressionUrl)) throw new Error('ADCELL impression pixel was requested.');

    await page.setViewportSize({ width: 390, height: 844 });
    await page.reload({ waitUntil: 'domcontentloaded' });
    await page.locator('.compact-info summary').click();
    const mobileLayout = await page.locator('.print-service-panel').evaluate(panel => {
        const panelRect = panel.getBoundingClientRect();
        const buttons = Array.from(panel.querySelectorAll('.button')).map(button => button.getBoundingClientRect());
        const help = panel.querySelector('.compact-info p').getBoundingClientRect();
        return {
            noHorizontalOverflow: document.documentElement.scrollWidth <= window.innerWidth,
            buttonsInside: buttons.every(rect => rect.left >= panelRect.left && rect.right <= panelRect.right),
            helpInside: help.left >= 0 && help.right <= window.innerWidth,
        };
    });
    if (!mobileLayout.noHorizontalOverflow || !mobileLayout.buttonsInside || !mobileLayout.helpInside) throw new Error(`Mobile print actions overflow: ${JSON.stringify(mobileLayout)}`);

    console.log('PASS round sticker PDF download, separate general print action, compact mobile help, direct fallback without consent, unchanged affiliate target after consent, and no unapproved impression pixel');
    await context.close();
    await browser.close();
})().catch(error => { console.error(error); process.exit(1); });
