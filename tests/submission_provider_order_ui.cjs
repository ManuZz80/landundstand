const { chromium } = require('../QA/runtime-playwright-webmcp-2026-10-25/node_modules/playwright');

const assert = (condition, message) => {
  if (!condition) throw new Error(message);
};

const viewports = [
  { name: 'desktop', width: 1366, height: 900 },
  { name: 'mobile', width: 390, height: 844 },
];

(async () => {
  const browser = await chromium.launch({ headless: true, channel: 'chrome' });
  try {
    for (const viewport of viewports) {
      const context = await browser.newContext({ viewport });
      const page = await context.newPage();
      page.setDefaultTimeout(10000);
      await page.route('https://tiles.openfreemap.org/styles/liberty**', route => route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({ version: 8, sources: {}, layers: [] }),
      }));

      await page.goto('http://127.0.0.1:8085/stand-melden', { waitUntil: 'domcontentloaded' });
      const providerBox = await page.locator('[name="provider_type_id"]').boundingBox();
      const saleTypeBox = await page.locator('[name="sale_type"]').boundingBox();
      const streetBox = await page.locator('[name="street"]').boundingBox();
      assert(providerBox && saleTypeBox && streetBox && providerBox.y < streetBox.y && saleTypeBox.y < streetBox.y, `${viewport.name}: Anbieterart und Standorttyp stehen nicht vor der Adresse.`);

      const selfServiceBox = await page.locator('[name="self_service"]').locator('..').boundingBox();
      const trustBox = await page.locator('[name="trust_box"]').locator('..').boundingBox();
      assert(selfServiceBox && trustBox, `${viewport.name}: Selbstbedienung oder Vertrauenskasse fehlt.`);
      if (viewport.name === 'desktop') {
        assert(Math.abs(selfServiceBox.y - trustBox.y) <= 1, `${viewport.name}: Selbstbedienung und Vertrauenskasse beginnen nicht auf derselben Höhe.`);
        assert(Math.abs(selfServiceBox.height - trustBox.height) <= 1, `${viewport.name}: Selbstbedienung und Vertrauenskasse sind nicht gleich hoch.`);
        assert(selfServiceBox.x < trustBox.x, `${viewport.name}: Selbstbedienung steht nicht direkt links neben der Vertrauenskasse.`);
      }

      await page.locator('[name="provider_type_id"]').selectOption({ label: 'Gewerblicher Anbieter' });
      await page.locator('[name="sale_type"]').selectOption('machine');
      await page.locator('[name="provider_type_id"]').selectOption({ label: 'Privater Stand' });
      assert(await page.locator('[name="sale_type"]').inputValue() === 'stand', `${viewport.name}: Eine unzulässige private Standortart wurde nicht auf Verkaufsstand zurückgesetzt.`);
      for (const unavailableType of ['machine', 'mobile', 'market', 'farm_shop']) {
        const state = await page.locator(`[name="sale_type"] option[value="${unavailableType}"]`).evaluate(option => ({ hidden: option.hidden, disabled: option.disabled }));
        assert(state.hidden && state.disabled, `${viewport.name}/${unavailableType}: Die Standortart bleibt für private Stände sichtbar oder auswählbar.`);
      }
      assert(await page.locator('#business-address-intro').isHidden(), `${viewport.name}: Ein privater Stand zeigt fälschlich die Geschäftsadresslogik.`);
      assert(await page.locator('#mobile-route-planner').isHidden(), `${viewport.name}: Ein privater Stand zeigt fälschlich die Mehrstandort-Funktion.`);

      await page.locator('[name="provider_type_id"]').selectOption({ label: 'Gewerblicher Anbieter' });
      for (const availableType of ['machine', 'mobile', 'market', 'farm_shop']) {
        const state = await page.locator(`[name="sale_type"] option[value="${availableType}"]`).evaluate(option => ({ hidden: option.hidden, disabled: option.disabled }));
        assert(!state.hidden && !state.disabled, `${viewport.name}/${availableType}: Die Standortart bleibt für gewerbliche Anbieter gesperrt.`);
      }
      assert(await page.getByText('Zusätzlich für gewerbliche Angebote', { exact: true }).isVisible(), `${viewport.name}: Gewerbliche Angebote werden nicht eingeblendet.`);
      await page.locator('[name="provider_type_id"]').selectOption({ label: 'Landwirtschaftlicher Betrieb' });
      const agriculturalFarmShop = await page.locator('[name="sale_type"] option[value="farm_shop"]').evaluate(option => ({ hidden: option.hidden, disabled: option.disabled }));
      assert(!agriculturalFarmShop.hidden && !agriculturalFarmShop.disabled, `${viewport.name}: Hofladen bleibt für landwirtschaftliche Betriebe gesperrt.`);
      const agriculturalMachine = await page.locator('[name="sale_type"] option[value="machine"]').evaluate(option => ({ hidden: option.hidden, disabled: option.disabled }));
      assert(!agriculturalMachine.hidden && !agriculturalMachine.disabled, `${viewport.name}: Automat bleibt für landwirtschaftliche Betriebe gesperrt.`);
      await page.locator('[name="provider_type_id"]').selectOption({ label: 'Sonstiger Anbieter' });
      for (const restrictedType of ['farm_shop', 'machine']) {
        const state = await page.locator(`[name="sale_type"] option[value="${restrictedType}"]`).evaluate(option => ({ hidden: option.hidden, disabled: option.disabled }));
        assert(state.hidden && state.disabled, `${viewport.name}/${restrictedType}: Die Verkaufsstellenart bleibt für sonstige Anbieter auswählbar.`);
      }
      await page.locator('[name="provider_type_id"]').selectOption({ label: 'Gewerblicher Anbieter' });
      await page.locator('[name="sale_type"]').selectOption('mobile');
      assert(await page.locator('#business-address-intro').isVisible(), `${viewport.name}: Die Geschäftsadresslogik für Verkaufswagen fehlt.`);
      assert((await page.locator('#business-address-intro').textContent()).includes('Geschäftsadresse eingeben'), `${viewport.name}: Der Hinweis benennt die Geschäftsadresse nicht eindeutig.`);
      assert((await page.locator('#business-address-intro').textContent()).includes('Direkt unter der Geschäftsadresse'), `${viewport.name}: Der Hinweis führt nicht unmittelbar zu den Verkaufsorten.`);
      assert(await page.locator('#business-country-field').isVisible(), `${viewport.name}: Das Land der Geschäftsanschrift fehlt.`);
      assert(await page.locator('#fixed-location-intro').isHidden(), `${viewport.name}: Die feste Standadresslogik bleibt beim Verkaufswagen sichtbar.`);
      assert(await page.locator('#mobile-route-planner').isVisible(), `${viewport.name}: Der Verkaufswagen-Halteplan fehlt.`);
      assert((await page.locator('#scheduled-locations-heading').textContent()) === 'Route und Haltezeiten des Verkaufswagens', `${viewport.name}: Der Routenbereich des Verkaufswagens ist falsch beschriftet.`);

      const businessAddressBox = await page.locator('#business-country-field').boundingBox();
      const routePlannerBox = await page.locator('#mobile-route-planner').boundingBox();
      const secondSectionBox = await page.locator('.form-section').nth(1).boundingBox();
      assert(businessAddressBox && routePlannerBox && routePlannerBox.y > businessAddressBox.y + businessAddressBox.height, `${viewport.name}: Die Verkaufsorte stehen nicht unter der Geschäftsadresse.`);
      assert(routePlannerBox && secondSectionBox && routePlannerBox.y < secondSectionBox.y, `${viewport.name}: Die Verkaufsorte stehen weiterhin erst im nachfolgenden Formularabschnitt.`);

      const route = page.locator('[data-route-stop]').first();
      const orderedFields = ['stop_name', 'postal_code', 'locality', 'notes', 'weekday', 'arrival_time', 'departure_time'];
      const positions = [];
      for (const fieldName of orderedFields) {
        const box = await route.locator(`[name$="[${fieldName}]"]`).boundingBox();
        assert(box, `${viewport.name}: Feld ${fieldName} fehlt.`);
        positions.push(box.y);
      }
      assert(positions.every((position, index) => index === 0 || position >= positions[index - 1]), `${viewport.name}: Haltefelder stehen nicht in der gewünschten Reihenfolge.`);

      const formGridBox = await route.locator('.form-grid').boundingBox();
      const mapActionBox = await route.locator('.button-row').boundingBox();
      const statusBox = await route.locator('[data-route-status]').boundingBox();
      const stopListBox = await page.locator('.mobile-route-stops').boundingBox();
      const addStopBox = await page.locator('#add-mobile-route-stop').boundingBox();
      assert(formGridBox && mapActionBox && mapActionBox.y - (formGridBox.y + formGridBox.height) >= 15, `${viewport.name}: Abstand vor der Kartenaktion ist zu klein.`);
      assert(mapActionBox && statusBox && statusBox.y - (mapActionBox.y + mapActionBox.height) >= 15, `${viewport.name}: Abstand vor dem Positionsstatus ist zu klein.`);
      assert(stopListBox && addStopBox && addStopBox.y - (stopListBox.y + stopListBox.height) >= 15, `${viewport.name}: Abstand vor „Weiteren Halt hinzufügen“ ist zu klein.`);

      await page.locator('[name="sale_type"]').selectOption('market');
      assert(await page.locator('#business-address-intro').isVisible(), `${viewport.name}: Die Geschäftsadresslogik für Markthändler fehlt.`);
      assert(await page.locator('#mobile-route-planner').isVisible(), `${viewport.name}: Die Marktstandorte und Verkaufszeiten fehlen.`);
      assert(await page.locator('#scheduled-locations-heading').textContent() === 'Marktstandorte und Verkaufszeiten', `${viewport.name}: Der Marktbereich ist falsch beschriftet.`);
      assert(await page.locator('#location-required-notice').isHidden(), `${viewport.name}: Die Geschäftsanschrift verlangt fälschlich einen öffentlichen Kartenpunkt.`);
      assert((await page.locator('[name="availability"]').getAttribute('placeholder'))?.includes('Dienstag 8–13 Uhr'), `${viewport.name}: Das vorhandene Öffnungszeitenfeld erklärt regelmäßige Verkaufstage nicht.`);

      for (const fixedType of ['stand', 'box', 'table', 'machine', 'farm_shop', 'other']) {
        await page.locator('[name="sale_type"]').selectOption(fixedType);
        assert(await page.locator('#fixed-location-intro').isVisible(), `${viewport.name}/${fixedType}: Die normale Standadresslogik fehlt.`);
        assert(await page.locator('#business-address-intro').isHidden(), `${viewport.name}/${fixedType}: Die Geschäftsadresslogik erscheint bei einem anderen Standorttyp.`);
        assert(await page.locator('#mobile-route-planner').isHidden(), `${viewport.name}/${fixedType}: Die Mehrstandort-Funktion erscheint bei einem anderen Standorttyp.`);
        assert((await page.locator('#street-field-label').textContent()) === 'Straße', `${viewport.name}/${fixedType}: Die Standadresse wurde fälschlich zur Geschäftsadresse.`);
      }

      console.log(`PASS ${viewport.name}`);
      await context.close();
    }
  } finally {
    await browser.close();
  }
})().catch(error => {
  console.error(error.message);
  process.exit(1);
});
