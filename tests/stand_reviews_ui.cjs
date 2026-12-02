'use strict';

const { chromium } = require('../QA/runtime-playwright-webmcp-2026-10-25/node_modules/playwright');

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.LABEL_BROWSER_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
    const page = await browser.newPage({ viewport: { width: 1280, height: 900 } });
    await page.goto('http://127.0.0.1:8085/stand/markendorfer-honigtankstelle-flaming-nektar-14913', { waitUntil: 'networkidle' });
    const desktop = await page.evaluate(() => {
        const challengeContainer = document.querySelector('.review-form [data-turnstile-container]');
        const mockChallenge = document.createElement('div');
        mockChallenge.style.cssText = 'width:300px;max-width:100%;height:65px';
        challengeContainer.hidden = false;
        challengeContainer.append(mockChallenge);
        const reviewLabels = document.querySelectorAll('.review-form>label');
        return {
        section: Boolean(document.querySelector('#erfahrungen')),
        stars: document.querySelectorAll('#erfahrungen input[name="rating"]').length,
        commentRequired: Boolean(document.querySelector('#erfahrungen textarea[name="comment"][required]')),
        submit: document.querySelector('#erfahrungen button[type="submit"]')?.textContent.trim() || '',
        publishedTop: document.querySelector('.published-reviews')?.getBoundingClientRect().top || 0,
        publishedWidth: document.querySelector('.published-reviews')?.getBoundingClientRect().width || 0,
        formTop: document.querySelector('.review-form')?.getBoundingClientRect().top || 0,
        formWidth: document.querySelector('.review-form')?.getBoundingClientRect().width || 0,
        formColumns: getComputedStyle(document.querySelector('.review-form')).gridTemplateColumns,
        turnstileLeft: document.querySelector('.review-form .turnstile-field')?.getBoundingClientRect().left || 0,
        turnstileTop: document.querySelector('.review-form .turnstile-field')?.getBoundingClientRect().top || 0,
        challengeRight: mockChallenge.getBoundingClientRect().right || 0,
        submitLeft: document.querySelector('.review-form .button-row')?.getBoundingClientRect().left || 0,
        submitTop: document.querySelector('.review-form .button-row')?.getBoundingClientRect().top || 0,
        experienceTop: reviewLabels[0]?.getBoundingClientRect().top || 0,
        visitDateTop: reviewLabels[1]?.getBoundingClientRect().top || 0,
        overflow: document.documentElement.scrollWidth > document.documentElement.clientWidth + 1,
        widest: [...document.querySelectorAll('body *')].map((element) => ({ tag: element.tagName, cls: element.className || '', right: element.getBoundingClientRect().right, width: element.getBoundingClientRect().width })).filter((item) => item.right > document.documentElement.clientWidth + 1).sort((a, b) => b.right - a.right).slice(0, 5),
        };
    });
    if (!desktop.section || desktop.stars !== 5 || !desktop.commentRequired || desktop.submit !== 'Bewertung zur Prüfung senden' || desktop.publishedTop >= desktop.formTop || Math.abs(desktop.publishedWidth - desktop.formWidth) > 2 || desktop.formColumns.split(' ').length !== 2 || Math.abs(desktop.experienceTop - desktop.visitDateTop) > 2 || desktop.turnstileLeft >= desktop.submitLeft || desktop.challengeRight >= desktop.submitLeft || Math.abs(desktop.turnstileTop - desktop.submitTop) > 3 || desktop.overflow) throw new Error('Desktop review UI is incomplete: ' + JSON.stringify(desktop));

    await page.setViewportSize({ width: 390, height: 844 });
    await page.reload({ waitUntil: 'networkidle' });
    const mobile = await page.evaluate(() => ({
        columns: getComputedStyle(document.querySelector('.review-form')).gridTemplateColumns,
        starWidth: document.querySelector('.review-star-options')?.getBoundingClientRect().width || 0,
        sectionWidth: document.querySelector('#erfahrungen')?.getBoundingClientRect().width || 0,
        overflow: document.documentElement.scrollWidth > document.documentElement.clientWidth + 1,
        widest: [...document.querySelectorAll('body *')].map((element) => ({ tag: element.tagName, cls: element.className || '', right: element.getBoundingClientRect().right, width: element.getBoundingClientRect().width })).filter((item) => item.right > document.documentElement.clientWidth + 1).sort((a, b) => b.right - a.right).slice(0, 5),
    }));
    if (mobile.columns.split(' ').length !== 1 || mobile.starWidth <= 0 || mobile.starWidth > mobile.sectionWidth || mobile.overflow) throw new Error('Mobile review UI overflows or is not single-column: ' + JSON.stringify(mobile));

    const adminPage = await browser.newPage();
    await adminPage.setContent('<main><section><h2 id="review-reports-heading">Gemeldete Bewertungen</h2><form action="/admin/bewertungen/meldungen/18"><label>Interne Prüfbegründung<input name="reason" required></label></form></section><section><h2 id="reviews-list-heading">Eingereichte Bewertungen</h2><form action="/admin/bewertungen/17"><label>Interne Prüfbegründung<input name="reason" required></label></form></section></main>');
    await adminPage.addScriptTag({ path: require('path').join(__dirname, '../public/assets/js/admin.js') });
    const adminReasons = await adminPage.evaluate(() => {
        const reviewSelect = document.querySelector('form[action="/admin/bewertungen/17"] select[name="reason_choice"]');
        const reportSelect = document.querySelector('form[action="/admin/bewertungen/meldungen/18"] select[name="reason_choice"]');
        reviewSelect.value = 'custom';
        reviewSelect.dispatchEvent(new Event('change'));
        const custom = reviewSelect.closest('label').nextElementSibling;
        return { count: document.querySelectorAll('select[name="reason_choice"]').length, reviewOptions: reviewSelect?.options.length || 0, reportOptions: reportSelect?.options.length || 0, customVisible: !custom?.hidden, customRequired: Boolean(custom?.querySelector('textarea')?.required), firstHeading: document.querySelector('main>section:first-child h2')?.textContent || '' };
    });
    if (adminReasons.count !== 2 || adminReasons.reviewOptions < 3 || adminReasons.reportOptions < 3 || !adminReasons.customVisible || !adminReasons.customRequired || adminReasons.firstHeading !== 'Gemeldete Bewertungen') throw new Error('Admin review reason dropdowns or section order are incomplete: ' + JSON.stringify(adminReasons));
    await adminPage.close();
    await browser.close();
    console.log('PASS review form and admin reason controls render accessibly without desktop or smartphone overflow');
})().catch((error) => { console.error(error); process.exit(1); });
