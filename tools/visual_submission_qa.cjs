const { chromium } = require('C:/Users/manue/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const path = require('path');
const fs = require('fs');

(async () => {
  const browser = await chromium.launch({headless: true, executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe'});
  const out = path.resolve('tmp/visual-qa');
  fs.mkdirSync(out, {recursive: true});
  for (const viewport of [{width: 1440, height: 1000}, {width: 768, height: 900}, {width: 390, height: 844}]) {
    const page = await browser.newPage({viewport});
    await page.goto('http://localhost:8085/stand-melden', {waitUntil: 'domcontentloaded'});
    const necessaryCookies = page.getByRole('button', {name: 'Nur notwendige'});
    if (await necessaryCookies.isVisible()) await necessaryCookies.click();
    await page.waitForSelector('#submission-map canvas', {timeout: 10000});
    if (await page.locator('#geocode-address, #enable-submission-map').count()) throw new Error('Obsolete location controls are still present.');
    const locationOrder = await page.evaluate(() => {
      const confirm = document.querySelector('#confirm-location');
      const map = document.querySelector('#submission-map');
      return Boolean(confirm && map && (confirm.compareDocumentPosition(map) & Node.DOCUMENT_POSITION_FOLLOWING));
    });
    if (!locationOrder) throw new Error('Location confirmation is not above the map.');
    await page.fill('[name="location_description"]', 'Hinter der Scheune, bitte das kleine Hoftor benutzen');
    await page.fill('[name="street"]', 'Schwebendorf');
    await page.fill('[name="house_number"]', '5');
    await page.fill('[name="postal_code"]', '15936');
    await page.fill('[name="locality"]', 'Dahme/Mark');
    await page.waitForFunction(() => document.querySelector('#geocode-status')?.textContent.includes('Ortsmitte'), {timeout: 5000});
    if (!await page.locator('#confirm-location').isDisabled() || await page.locator('.maplibregl-marker').count() !== 1) throw new Error('Locality marker precision is not communicated safely.');
    const locatedCoordinates = await page.evaluate(() => ({
      latitude: Number(document.querySelector('[name="latitude"]').value),
      longitude: Number(document.querySelector('[name="longitude"]').value),
    }));
    if (Math.abs(locatedCoordinates.latitude - 51.8537185) > 0.000001 || Math.abs(locatedCoordinates.longitude - 13.4365940) > 0.000001) throw new Error('Schwebendorf 5 was not positioned at the matching local Ortsteil.');
    const addressMapBox = await page.locator('#submission-map').boundingBox();
    await page.locator('#submission-map').click({position: {x: addressMapBox.width * 0.62, y: addressMapBox.height * 0.5}});
    await page.waitForFunction(() => !document.querySelector('#confirm-location').disabled, {timeout: 5000});
    await page.click('#confirm-location');
    if (!await page.locator('#location-confirmed-message').isVisible()) throw new Error('Address location confirmation did not appear.');
    if (await page.locator('[name="location_description"]').inputValue() !== 'Hinter der Scheune, bitte das kleine Hoftor benutzen' || await page.locator('[name="location_description"]').getAttribute('required') !== null) throw new Error('Optional access description was changed or made mandatory by the location method.');
    await page.check('[data-category-slug="gemuese"]');
    await page.check('[data-category-slug="honig"]');
    const preview = await page.locator('#stand-name-preview').textContent();
    if (preview.trim() !== 'Gemüse & Honig in Dahme/Mark') throw new Error('Automatic name preview failed.');
    await page.check('[data-category-slug="eier"]');
    if (!await page.locator('#egg-confirmation').isVisible()) throw new Error('Egg confirmation did not appear.');
    const state = await page.evaluate(() => ({
      overflow: document.documentElement.scrollWidth > document.documentElement.clientWidth,
      visibleCoordinateLabels: document.body.innerText.includes('Breitengrad') || document.body.innerText.includes('Längengrad'),
      privacyLink: Boolean(document.querySelector('a[href="/rechtliches/datenschutz"]')),
    }));
    if (state.overflow || state.visibleCoordinateLabels || !state.privacyLink) throw new Error('Responsive or accessibility contract failed.');
    await page.screenshot({path: path.join(out, `submission-${viewport.width}.png`), fullPage: true});
    if (viewport.width === 1440) {
      await page.fill('[name="house_number"]', '6');
      if (await page.locator('#location-confirmed-message').isVisible()) throw new Error('Address change did not reset location confirmation.');
      await page.waitForFunction(() => document.querySelector('#geocode-status')?.textContent.includes('Ortsmitte'), {timeout: 5000});
      if (!await page.locator('#confirm-location').isDisabled()) throw new Error('Changed address did not require a fresh position correction.');
      const changedMapBox = await page.locator('#submission-map').boundingBox();
      await page.locator('#submission-map').click({position: {x: changedMapBox.width * 0.58, y: changedMapBox.height * 0.48}});
      await page.waitForFunction(() => !document.querySelector('#confirm-location').disabled, {timeout: 5000});
      await page.click('#confirm-location');
      if (!await page.locator('#location-confirmed-message').isVisible()) throw new Error('Changed address could not be reconfirmed.');

      const direct = await browser.newPage({viewport});
      await direct.goto('http://localhost:8085/stand-melden', {waitUntil: 'domcontentloaded'});
      const directCookies = direct.getByRole('button', {name: 'Nur notwendige'});
      if (await directCookies.isVisible()) await directCookies.click();
      await direct.waitForSelector('#submission-map canvas', {timeout: 10000});
      const mapBox = await direct.locator('#submission-map').boundingBox();
      await direct.locator('#submission-map').click({position: {x: mapBox.width / 2, y: mapBox.height / 2}});
      await direct.waitForFunction(() => !document.querySelector('#confirm-location').disabled, {timeout: 5000});
      if (!(await direct.locator('[name="postal_code"]').inputValue()) || !(await direct.locator('[name="locality"]').inputValue())) throw new Error('Map selection did not add local postal data.');
      if (await direct.locator('[name="street"]').getAttribute('required') !== null || await direct.locator('[name="house_number"]').getAttribute('required') !== null) throw new Error('Map-only selection still requires a street address.');
      if (await direct.locator('[name="location_description"]').getAttribute('required') !== null) throw new Error('Description became mandatory without the no-address choice.');
      await direct.click('#confirm-location');
      if (!await direct.locator('#location-confirmed-message').isVisible()) throw new Error('Map location confirmation did not appear.');
      await direct.locator('#no-official-address').check();
      if (await direct.locator('[name="location_description"]').getAttribute('required') === null) throw new Error('No-address description is not mandatory.');
      await direct.screenshot({path: path.join(out, 'submission-location-confirmed-1440.png'), fullPage: true});
      await direct.close();
    }
    if (viewport.width === 390) {
      const buttonBox = await page.locator('#confirm-location').boundingBox();
      const panelBox = await page.locator('.location-map-heading').boundingBox();
      if (!buttonBox || !panelBox || Math.abs(buttonBox.width - panelBox.width) > 2) throw new Error('Mobile confirmation button is not full width.');
    }
    await page.close();
  }
  await browser.close();
  console.log('VISUAL_QA=PASS');
})().catch(error => { console.error('VISUAL_QA=FAIL', error.message); process.exit(1); });
