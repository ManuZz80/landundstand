'use strict';

const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('../QA/runtime-playwright-webmcp-2026-10-25/node_modules/playwright');

const output = path.resolve(process.argv[2] || 'tmp/stand-detail-news-layout');
fs.mkdirSync(output, { recursive: true });

const fixtureDirectory = path.resolve('tests/fixtures/stand-images/honigtankstelle');
const newsFixtures = [
    { file: 'stand-news-2.webp', width: 1254, height: 1254 },
    { file: 'stand-news-1.webp', width: 1024, height: 1536 },
].map((fixture) => ({
    ...fixture,
    src: `data:image/webp;base64,${fs.readFileSync(path.join(fixtureDirectory, fixture.file)).toString('base64')}`,
}));

async function installNewsFixtures(page) {
    await page.locator('#neuigkeiten').evaluate((news, fixtures) => {
        news.querySelectorAll('article').forEach((article) => article.remove());
        for (const [index, fixture] of fixtures.entries()) {
            const article = document.createElement('article');
            article.innerHTML = `<time>QA ${index + 1}</time><img alt="QA Neuigkeitenbild ${index + 1}" width="${fixture.width}" height="${fixture.height}"><p>Layout-Fixture</p>`;
            article.querySelector('img').src = fixture.src;
            news.append(article);
        }
    }, newsFixtures);
    await page.locator('#neuigkeiten img').evaluateAll((images) => Promise.all(images.map((image) => image.decode())));
}

async function newsImageLayout(page) {
    return page.locator('#neuigkeiten img').evaluateAll((images) => images.map((image) => {
        const imageRect = image.getBoundingClientRect();
        const articleRect = image.closest('article').getBoundingClientRect();
        return {
            imageWidth: imageRect.width,
            articleWidth: articleRect.width,
            ratio: imageRect.width / imageRect.height,
            naturalRatio: image.naturalWidth / image.naturalHeight,
        };
    }));
}

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.LABEL_BROWSER_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
    const page = await browser.newPage({ viewport: { width: 1280, height: 900 } });
    await page.goto('http://127.0.0.1:8085/stand/markendorfer-honigtankstelle-flaming-nektar-14913', { waitUntil: 'networkidle' });
    if (await page.locator('h1').count() !== 1) throw new Error('Stand detail did not render.');
    await installNewsFixtures(page);

    const desktop = await page.evaluate(() => {
        const news = document.querySelector('#neuigkeiten');
        const photos = document.querySelector('.photo-grid');
        const facts = document.querySelector('.stand-facts-grid');
        return {
            newsTop: news?.getBoundingClientRect().top ?? null,
            photosTop: photos?.getBoundingClientRect().top ?? null,
            factsTop: facts?.getBoundingClientRect().top ?? null,
            verificationExplanation: Boolean(document.querySelector('.verification-badge')) || document.body.textContent.includes('Land & Stand – verifiziert'),
            heading: news?.querySelector('h2')?.textContent.trim() || '',
        };
    });
    if (desktop.newsTop === null || desktop.factsTop === null || desktop.newsTop >= desktop.factsTop || (desktop.photosTop !== null && desktop.newsTop >= desktop.photosTop)) throw new Error('News is not placed above photos and facts: ' + JSON.stringify(desktop));
    if (desktop.verificationExplanation || desktop.heading !== 'Neuigkeiten von diesem Stand') throw new Error('Removed verification box or news heading is incorrect: ' + JSON.stringify(desktop));
    const desktopImages = await newsImageLayout(page);
    if (desktopImages.some((image) => image.imageWidth > image.articleWidth + 1 || Math.abs(image.ratio - image.naturalRatio) > 0.01)) throw new Error('Desktop news image escaped its article or lost its aspect ratio: ' + JSON.stringify(desktopImages));
    await page.locator('.consent-banner').evaluateAll((items) => items.forEach((item) => { item.hidden = true; }));
    await page.screenshot({ path: path.join(output, 'desktop.png'), fullPage: true });

    await page.setViewportSize({ width: 390, height: 844 });
    await page.reload({ waitUntil: 'networkidle' });
    await installNewsFixtures(page);
    await page.locator('.consent-banner').evaluateAll((items) => items.forEach((item) => { item.hidden = true; }));
    const mobile = await page.evaluate(() => {
        const news = document.querySelector('#neuigkeiten')?.getBoundingClientRect();
        const facts = document.querySelector('.stand-facts-grid')?.getBoundingClientRect();
        return {
            newsBeforeFacts: Boolean(news && facts && news.top < facts.top),
            overflow: document.documentElement.scrollWidth > document.documentElement.clientWidth + 1,
        };
    });
    if (!mobile.newsBeforeFacts || mobile.overflow) throw new Error('Mobile stand detail order or width is incorrect: ' + JSON.stringify(mobile));
    const mobileImages = await newsImageLayout(page);
    if (mobileImages.some((image) => image.imageWidth > image.articleWidth + 1 || Math.abs(image.ratio - image.naturalRatio) > 0.01)) throw new Error('Mobile news image escaped its article or lost its aspect ratio: ' + JSON.stringify(mobileImages));
    await page.screenshot({ path: path.join(output, 'mobile.png'), fullPage: true });

    await browser.close();
    console.log('PASS stand news is prominent before photos and facts on desktop and mobile');
})().catch((error) => { console.error(error); process.exit(1); });
