const { chromium } = require('../QA/runtime-playwright-webmcp-2026-10-25/node_modules/playwright');

const assert = (condition, message) => {
  if (!condition) throw new Error(message);
};

const viewports = [
  { name: 'desktop', width: 1366, height: 900 },
  { name: 'mobile', width: 390, height: 844 },
];

let step = 'browser start';
(async () => {
  const browser = await chromium.launch({ headless: true, channel: 'chrome' });
  try {
    for (const viewport of viewports) {
      step = `${viewport.name}: page setup`;
      const context = await browser.newContext({ viewport });
      const page = await context.newPage();
      page.setDefaultTimeout(10000);
      await page.route('https://tiles.openfreemap.org/styles/liberty**', route => route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({ version: 8, sources: {}, layers: [] }),
      }));
      await page.route('**/api/geocode', route => route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({ results: [{
          label: 'Schwebendorf 5, 15936 Dahme/Mark',
          latitude: 51.8551776,
          longitude: 13.436791,
          precision: 'address',
          requires_manual_position: false,
        }] }),
      }));
      await page.route('**/api/reverse-geocode', route => route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({ address: {
          street: 'Schwebendorf',
          house_number: '5',
          postal_code: '15936',
          locality: 'Dahme/Mark',
          complete: true,
        } }),
      }));

      await page.goto('http://127.0.0.1:8085/stand-melden', { waitUntil: 'domcontentloaded' });
      step = `${viewport.name}: initial layout`;
      const map = page.locator('#submission-map');
      const confirm = page.locator('#confirm-location');
      const mapBox = await map.boundingBox();
      const confirmBox = await confirm.boundingBox();
      assert(mapBox && mapBox.height >= 300, `${viewport.name}: map is not permanently visible`);
      assert(confirmBox && confirmBox.y < mapBox.y, `${viewport.name}: confirmation button is not above map`);
      assert(await page.locator('#geocode-address, #enable-submission-map').count() === 0, `${viewport.name}: obsolete map controls are visible`);
      assert(await page.getByText('Powered by Geoapify').count() === 1, `${viewport.name}: Geoapify attribution is missing`);
      const confirmationBoxes = page.locator('.submission-confirmations > .check');
      assert(await confirmationBoxes.count() === 2, `${viewport.name}: final confirmation boxes are not grouped`);
      const firstConfirmationBox = await confirmationBoxes.nth(0).boundingBox();
      const secondConfirmationBox = await confirmationBoxes.nth(1).boundingBox();
      assert(
        firstConfirmationBox && secondConfirmationBox
          && secondConfirmationBox.y - (firstConfirmationBox.y + firstConfirmationBox.height) >= 15,
        `${viewport.name}: final confirmation boxes have no visible spacing`,
      );

      await page.locator('[name="street"]').fill('Schwebendorf');
      await page.locator('[name="house_number"]').fill('5');
      await page.locator('[name="postal_code"]').fill('15936');
      await page.locator('[name="locality"]').fill('Dahme/Mark');
      step = `${viewport.name}: automatic address marker`;
      await page.waitForFunction(() => document.querySelector('[name="latitude"]').value === '51.8551776');
      assert(await confirm.isEnabled(), `${viewport.name}: address result cannot be confirmed`);
      await confirm.click();
      assert(await page.locator('[name="location_confirmed"]').inputValue() === '1', `${viewport.name}: address confirmation was not stored in form state`);
      await page.locator('[name="house_number"]').fill('6');
      assert(await page.locator('[name="location_confirmed"]').inputValue() === '0', `${viewport.name}: changed address did not reset confirmation`);

      await page.reload({ waitUntil: 'domcontentloaded' });
      step = `${viewport.name}: direct map marker`;
      const canvas = page.locator('#submission-map canvas');
      await canvas.scrollIntoViewIfNeeded();
      const canvasBox = await canvas.boundingBox();
      assert(canvasBox, `${viewport.name}: interactive map canvas is missing`);
      await canvas.click({ position: { x: canvasBox.width / 2, y: canvasBox.height / 2 } });
      await page.waitForFunction(() => document.querySelector('[name="coordinates_source"]').value === '' && document.querySelector('#confirm-location').disabled === false);
      await confirm.click();
      assert(await page.locator('[name="location_confirmed"]').inputValue() === '1', `${viewport.name}: direct map selection cannot be confirmed`);
      assert(await page.locator('[name="coordinates_source"]').inputValue() === 'map', `${viewport.name}: direct map selection source was not retained`);
      await context.close();
    }
    console.log('PASS geocoding desktop and mobile UI flows');
  } finally {
    await browser.close();
  }
})().catch(error => {
  console.error(`FAIL geocoding UI at ${step}: ${error.message}`);
  process.exit(1);
});
