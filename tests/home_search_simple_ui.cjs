'use strict';

const { chromium } = require('../QA/runtime-playwright-webmcp-2026-10-25/node_modules/playwright');

function assert(condition, message) {
    if (!condition) throw new Error(message);
}

(async () => {
    const browser = await chromium.launch({ headless: true });
    try {
        for (const viewport of [{ width: 1280, height: 900, columns: 4, label: 'desktop' }, { width: 390, height: 844, columns: 1, label: 'mobile' }]) {
            const context = await browser.newContext({ viewport, geolocation: { latitude: 52.4, longitude: 13.05 }, permissions: ['geolocation'] });
            const page = await context.newPage();
            page.setDefaultTimeout(8000);
            await page.addInitScript(() => {
                window.__landStandMapFocus = null;
                window.addEventListener('landstand:map-focus', event => { window.__landStandMapFocus = event.detail; });
            });
            const pageErrors = [];
            page.on('pageerror', error => pageErrors.push(error.message));
            const searchUrls = [];
            let locationSearchCount = 0;
            await page.route('https://tiles.openfreemap.org/styles/liberty**', route => route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ version: 8, sources: {}, layers: [] }) }));
            await page.route('**/api/places?**', route => route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ data: [{ official_place_id: null, place_name: 'Alt Drewitz', postal_code: '14480', label: 'Alt Drewitz · 14480', latitude: 52.36345, longitude: 13.12689 }] }) }));
            await page.route('**/api/stands?**', route => {
                const requestUrl = new URL(route.request().url());
                searchUrls.push(requestUrl.toString());
                const hasCoordinates = requestUrl.searchParams.has('lat') && requestUrl.searchParams.has('lon');
                const latitude = hasCoordinates ? Number(requestUrl.searchParams.get('lat')) : Number.NaN;
                const longitude = hasCoordinates ? Number(requestUrl.searchParams.get('lon')) : Number.NaN;
                if (hasCoordinates && Number.isFinite(latitude) && Number.isFinite(longitude)) locationSearchCount++;
                return route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({
                    data: Number.isFinite(latitude) && Number.isFinite(longitude) ? [{public_id: 'location-result', slug: 'location-result', name: 'Stand am Standort', categories: [], latitude, longitude, locality: 'Potsdam', postal_code: '14467', distance_km: 0.2, map_points: []}] : [],
                    search_origin: Number.isFinite(latitude) && Number.isFinite(longitude) ? {latitude, longitude, place_name: 'Mein Standort', postal_code: ''} : null,
                }) });
            });
            await page.goto('http://127.0.0.1:8085/?category=eier&keyword=Hof&sale_type=market', { waitUntil: 'domcontentloaded' });
            await page.locator('.consent-banner').evaluateAll(items => items.forEach(item => { item.hidden = true; }));
            await page.waitForTimeout(750);
            assert(pageErrors.length === 0, `${viewport.label}: JavaScript error: ${pageErrors.join(' | ')}`);

            assert(await page.locator('#search-category').count() === 1, `${viewport.label}: product category field is missing.`);
            assert(await page.locator('#search-stand-name').count() === 1, `${viewport.label}: stand-name field is missing.`);
            assert(await page.locator('#search-keyword').count() === 0, `${viewport.label}: keyword field is still visible.`);
            assert(await page.locator('#search-sale-type').count() === 1, `${viewport.label}: sale-type field is missing.`);
            const formState = await page.locator('#search-form').evaluate(form => ({
                columns: getComputedStyle(form).gridTemplateColumns.split(' ').filter(Boolean).length,
                names: [...form.elements].map(element => element.name).filter(Boolean),
            }));
            assert(formState.columns === viewport.columns, `${viewport.label}: search form has ${formState.columns} columns instead of ${viewport.columns}.`);
            assert(JSON.stringify(formState.names) === JSON.stringify(['q', 'place_id', 'stand_name', 'category', 'radius', 'sale_type', 'lat', 'lon']), `${viewport.label}: name, product or location controls are incomplete.`);
            const compactLayout = await page.locator('#standsuche').evaluate(section => {
                const query = section.querySelector('#search-query').getBoundingClientRect();
                const standName = section.querySelector('#search-stand-name').getBoundingClientRect();
                const category = section.querySelector('#search-category').getBoundingClientRect();
                const radius = section.querySelector('#search-radius').getBoundingClientRect();
                const saleType = section.querySelector('#search-sale-type').getBoundingClientRect();
                const submit = section.querySelector('button[type="submit"]').getBoundingClientRect();
                const location = section.querySelector('#use-location').getBoundingClientRect();
                return { queryWidth: query.width, standNameWidth: standName.width, productDelta: Math.abs(category.top - radius.top), filterRowDelta: Math.abs(radius.top - saleType.top), actionRowDelta: Math.abs(submit.top - location.top) };
            });
            assert(compactLayout.queryWidth <= 301, `${viewport.label}: location input is wider than 300px.`);
            assert(compactLayout.standNameWidth <= 301, `${viewport.label}: stand-name input is wider than 300px.`);
            if (viewport.label === 'desktop') assert(compactLayout.productDelta < 2 && compactLayout.filterRowDelta < 2, `${viewport.label}: product, radius and sale type do not share one row.`);
            else assert(compactLayout.productDelta > 2 && compactLayout.filterRowDelta > 2, `${viewport.label}: mobile product filters are not stacked.`);
            assert(compactLayout.actionRowDelta < 2, `${viewport.label}: primary actions do not share one row.`);
            assert(await page.locator('#search-category').inputValue() === 'eier', `${viewport.label}: product URL value was not restored.`);
            assert(await page.locator('#search-sale-type').inputValue() === 'market', `${viewport.label}: sale-type URL value was not restored.`);
            assert(new URL(page.url()).searchParams.get('category') === 'eier' && !new URL(page.url()).searchParams.has('keyword') && new URL(page.url()).searchParams.get('sale_type') === 'market', `${viewport.label}: URL filters were not normalized correctly.`);

            const requestsBeforeNameInput = searchUrls.length;
            await page.locator('#search-stand-name').fill('Sonnenhof');
            await page.waitForTimeout(250);
            assert(searchUrls.length === requestsBeforeNameInput, `${viewport.label}: typing a stand name triggered a server search.`);

            await page.locator('#search-query').fill('Alt Drewitz');
            await page.waitForTimeout(250);
            await page.locator('#search-query').fill('Alt Drewitz · 14480');
            assert(await page.locator('#search-place-id').inputValue() === '', `${viewport.label}: legacy place unexpectedly received an official ID.`);
            assert(await page.locator('#search-latitude').inputValue() === '52.36345' && await page.locator('#search-longitude').inputValue() === '13.12689', `${viewport.label}: selected place without official ID lost its coordinates.`);
            const legacyPlaceRequest = page.waitForRequest(request => request.url().includes('/api/stands?') && request.url().includes('lat=52.36345'));
            await page.locator('#search-form button[type="submit"]').click();
            const legacyPlaceUrl = new URL((await legacyPlaceRequest).url());
            assert(legacyPlaceUrl.searchParams.get('q') === 'Alt Drewitz · 14480' && legacyPlaceUrl.searchParams.get('lon') === '13.12689' && legacyPlaceUrl.searchParams.get('stand_name') === 'Sonnenhof', `${viewport.label}: selected place or stand name was not searched.`);

            const requestPromise = page.waitForRequest(request => request.url().includes('/api/stands?') && request.url().includes('lat='));
            await page.locator('#use-location').click();
            const locationRequest = await requestPromise;
            const locationUrl = new URL(locationRequest.url());
            assert(locationUrl.searchParams.has('lat') && locationUrl.searchParams.has('lon') && locationUrl.searchParams.has('radius'), `${viewport.label}: location search is incomplete.`);
            assert(locationUrl.searchParams.get('category') === 'eier' && !locationUrl.searchParams.has('keyword') && locationUrl.searchParams.get('sale_type') === 'market' && locationUrl.searchParams.get('stand_name') === 'Sonnenhof', `${viewport.label}: location search did not preserve the stand name, product and sale type.`);
            await page.waitForFunction(() => document.querySelector('#result-count')?.textContent.includes('1 Verkaufsstand'));
            await page.waitForFunction(() => !document.querySelector('#search-radius-label')?.hidden);
            assert(await page.locator('#search-latitude').inputValue() === '52.4' && await page.locator('#search-longitude').inputValue() === '13.05', `${viewport.label}: selected location is not stored in the form.`);
            assert(await page.locator('.stand-card[data-id="location-result"]').count() === 1, `${viewport.label}: location results were not rendered automatically.`);
            await page.waitForFunction(() => window.__landStandMapFocus !== null);
            const mapState = await page.evaluate(() => window.__landStandMapFocus);
            assert(Math.abs(mapState.longitude - 13.05) < 0.25 && Math.abs(mapState.latitude - 52.4) < 0.25 && mapState.zoom > 6.7, `${viewport.label}: map did not focus the selected location: ${JSON.stringify(mapState)}`);

            const repeatRequest = page.waitForRequest(request => request.url().includes('/api/stands?') && request.url().includes('lat='));
            await page.locator('#search-form button[type="submit"]').click();
            await repeatRequest;
            assert(locationSearchCount >= 2, `${viewport.label}: submitting the form lost the selected location.`);
            await context.close();
        }
        console.log('PASS compact home search with sale type renders and searches correctly on desktop and mobile');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exit(1); });
