'use strict';

const { chromium } = require('../QA/runtime-playwright-webmcp-2026-10-25/node_modules/playwright');

const assert = (condition, message) => {
    if (!condition) throw new Error(message);
};

const stands = Array.from({ length: 6 }, (_, index) => ({
    public_id: `01JQALAYOUT${String(index + 1).padStart(14, '0')}`,
    slug: `qa-layout-${index + 1}`,
    name: index % 2 ? `Kurzer Stand ${index + 1}` : `Regionaler Verkaufsstand mit längerem Namen ${index + 1}`,
    categories: index % 2 ? ['Obst'] : ['Obst', 'Gemüse', 'Marmelade und Eingemachtes'],
    postal_code: '15936',
    locality: 'Dahme/Mark',
    distance_km: null,
    freshly_restocked: index === 0,
    verified: index === 1,
    sale_type: 'stand',
    provider_type: 'Privater Stand',
    self_service: true,
    trust_box: true,
    accepts_paypal: false,
    accepts_wero: false,
    closed: false,
    award_label: index === 0 ? 'Aktivster Stand – Oktober 2026' : null,
    latitude: 51.87 + index / 1000,
    longitude: 13.42 + index / 1000,
    primary_photo_id: null,
    review_count: 0,
    average_rating: null,
}));

(async () => {
    const browser = await chromium.launch({ headless: true });
    try {
        for (const viewport of [
            { width: 1280, height: 900, mobile: false, columns: 3, label: 'Desktop' },
            { width: 1080, height: 900, mobile: false, columns: 3, label: 'Narrow desktop with room for three cards' },
            { width: 900, height: 900, mobile: false, columns: 2, label: 'Tablet' },
            { width: 390, height: 844, mobile: true, columns: 0, label: 'Mobile' },
        ]) {
            const page = await browser.newPage({ viewport });
            page.setDefaultTimeout(10000);
            await page.route('https://tiles.openfreemap.org/**', route => route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ version: 8, sources: {}, layers: [] }) }));
            await page.route('**/api/stands?**', route => route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ data: stands, search_origin: null }) }));
            await page.goto('http://host.docker.internal:8085/', { waitUntil: 'domcontentloaded' });
            await page.locator('.stand-card').nth(5).waitFor({ state: 'attached' });

            assert(await page.locator('.tour-stop-link').count() === 0, 'Homepage still shows the incomplete route shortcut.');
            const layout = await page.locator('#stand-list').evaluate(element => ({
                masonry: element.classList.contains('is-masonry'),
                columns: element.querySelectorAll(':scope > .stand-card-column').length,
                ids: [...element.querySelectorAll('.stand-card')].map(card => card.dataset.id),
            }));
            assert(layout.masonry === !viewport.mobile, `${viewport.label} masonry state is incorrect.`);
            assert(layout.columns === viewport.columns, `${viewport.label} column count is incorrect.`);
            if (!viewport.mobile) {
                const columnIds = await page.locator('.stand-card-column').evaluateAll(columns => columns.map(column => [...column.querySelectorAll('.stand-card')].map(card => card.dataset.id)));
                assert(columnIds.every(column => column.length > 0), `${viewport.label} contains an empty result column.`);
                assert(columnIds.every((column, columnIndex) => column[0] === stands[columnIndex].public_id), `${viewport.label} cards do not alternate across every available column.`);
            }

            const award = await page.locator('.activity-badge').evaluate(element => ({
                text: element.textContent.trim(),
                background: getComputedStyle(element).backgroundImage,
                radius: parseFloat(getComputedStyle(element).borderRadius),
                star: getComputedStyle(element, '::before').content,
            }));
            assert(award.text === stands[0].award_label && award.background !== 'none' && award.radius >= 40 && award.star.includes('★'), `${viewport.label} award is not presented as a distinct badge.`);

            const chipLayout = await page.locator('.stand-card:visible').nth(1).locator('.chips').evaluate(element => ({
                display: getComputedStyle(element).display,
                tops: [...element.children].slice(0, 3).map(chip => Math.round(chip.getBoundingClientRect().top)),
            }));
            assert(chipLayout.display === 'flex', 'Stand characteristics are not laid out as a flexible row.');
            assert(chipLayout.tops.length >= 2 && chipLayout.tops[0] === chipLayout.tops[1], `${viewport.label} stand characteristics do not share a row when space is available.`);
            await page.close();
        }

        for (const viewport of [{ width: 1280, height: 900 }, { width: 390, height: 844 }]) {
            const page = await browser.newPage({ viewport });
            page.setDefaultTimeout(10000);
            await page.goto('http://host.docker.internal:8085/stand/standgut-15936', { waitUntil: 'domcontentloaded' });
            await page.locator('.stand-detail h1').waitFor();
            await page.locator('.stand-detail > .stand-name-row .favorite-toggle').waitFor({ state: 'visible' });
            const result = await page.evaluate(() => {
                const title = document.querySelector('.stand-detail > .stand-name-row h1');
                const heart = document.querySelector('.stand-detail > .stand-name-row .favorite-toggle');
                const photo = document.querySelector('.stand-detail .photo-grid');
                const offer = document.querySelector('#angebot');
                const ids = ['erfahrungen', 'folgen', 'kontakt', 'bewertung-melden', 'melden'];
                const positions = Object.fromEntries(ids.map(id => [id, document.querySelector(`#${id}`)?.getBoundingClientRect().top ?? null]));
                const headings = [...document.querySelectorAll('#erfahrungen > summary h2, #folgen > summary h2, #kontakt > summary h2, #bewertung-melden > summary h2, #melden > summary h2')];
                return {
                    meta: document.querySelector('.stand-heading-meta .intro')?.textContent.trim(),
                    titleLeft: title?.getBoundingClientRect().left,
                    heartLeft: heart?.getBoundingClientRect().left,
                    heartWidth: heart?.getBoundingClientRect().width,
                    heartHeight: heart?.getBoundingClientRect().height,
                    heartBorder: heart ? getComputedStyle(heart).borderTopWidth : null,
                    photoBeforeOffer: Boolean(photo && offer && (photo.compareDocumentPosition(offer) & Node.DOCUMENT_POSITION_FOLLOWING)),
                    positions,
                    headingSizes: Object.fromEntries(headings.map(heading => [heading.textContent.trim(), getComputedStyle(heading).fontSize])),
                    overflow: document.documentElement.scrollWidth - document.documentElement.clientWidth,
                };
            });
            assert(result.meta === 'Privater Stand in 15936 Dahme/Mark', `Unexpected stand meta line: ${result.meta}`);
            assert(result.titleLeft < result.heartLeft, 'Favorite heart is not positioned to the right of the title.');
            assert(result.heartWidth >= 44 && result.heartHeight >= 44 && result.heartBorder === '0px', 'Favorite heart does not keep a borderless 44px touch target.');
            assert(result.photoBeforeOffer, 'Stand photos are not placed before the offer section.');
            assert(result.positions.erfahrungen < result.positions.folgen && result.positions.folgen < result.positions.kontakt, 'Review, follow and contact order is incorrect.');
            assert(result.positions['bewertung-melden'] === null || result.positions.kontakt < result.positions['bewertung-melden'], 'Review report order is incorrect.');
            const primarySizes = [result.headingSizes['Diesen Stand bewerten'], result.headingSizes['Diesem Stand folgen']].filter(Boolean).map(parseFloat);
            const secondarySizes = [result.headingSizes['Betreiber kontaktieren'], result.headingSizes['Eine veröffentlichte Bewertung melden'], result.headingSizes['Stimmt etwas nicht?']].filter(Boolean).map(parseFloat);
            assert(new Set(primarySizes).size === 1, 'Primary disclosure headings do not share one visual size.');
            assert(new Set(secondarySizes).size === 1 && secondarySizes[0] < primarySizes[0], 'Secondary disclosure headings are not consistently smaller than primary actions.');
            assert(result.overflow <= 1, `Stand detail overflows horizontally by ${result.overflow}px.`);
            await page.close();
        }

        console.log('PASS responsive public stand cards and stand-detail hierarchy');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exit(1); });
