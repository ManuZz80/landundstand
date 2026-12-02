const { chromium } = require('C:/Users/manue/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');

(async () => {
  const browser = await chromium.launch({
    headless: true,
    executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe',
  });
  const page = await browser.newPage({ viewport: { width: 390, height: 844 } });
  await page.goto('http://localhost:8085/stand-melden', { waitUntil: 'domcontentloaded' });

  await page.getByLabel('Das ist mein eigener Verkaufsstand.').check();
  const ownerState = await page.evaluate(() => {
    const panel = document.querySelector('#operator-payment-fields');
    const cards = [...panel.querySelectorAll('.payment-method-card')].map(card => card.getBoundingClientRect());
    return {
      visible: !panel.hidden,
      cards: cards.length,
      stacked: cards.length === 2 && cards[1].top > cards[0].bottom,
      disclosuresClosed: [...panel.querySelectorAll('details')].every(item => !item.open),
    };
  });

  await page.getByLabel('PayPal anbieten').check();
  const paypalRequired = await page.getByLabel('PayPal-Name oder PayPal.Me-Link').getAttribute('required');
  await page.getByLabel('Ich möchte einen gefundenen Stand melden.').check();
  const visitorState = await page.evaluate(() => ({
    hidden: document.querySelector('#operator-payment-fields').hidden,
    disabled: [...document.querySelectorAll('#operator-payment-fields input')].every(input => input.disabled),
  }));

  await browser.close();
  if (!ownerState.visible || ownerState.cards !== 2 || !ownerState.stacked || !ownerState.disclosuresClosed || paypalRequired === null || !visitorState.hidden || !visitorState.disabled) {
    throw new Error(JSON.stringify({ ownerState, paypalRequired, visitorState }));
  }
  console.log('PAYMENT_METHODS_UI_QA=PASS');
})().catch((error) => {
  console.error('PAYMENT_METHODS_UI_QA=FAIL', error.message);
  process.exit(1);
});
