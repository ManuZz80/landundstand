const { chromium } = require('C:/Users/manue/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');

const expectedLabels = [
  'Über Gerät teilen',
  'Über WhatsApp teilen',
  'Auf Facebook teilen',
  'Auf Pinterest teilen',
  'Über Telegram teilen',
  'Im Fediverse teilen',
  'Standlink kopieren',
];

(async () => {
  const browser = await chromium.launch({
    headless: true,
    executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe',
  });
  const context = await browser.newContext({
    viewport: { width: 390, height: 844 },
    deviceScaleFactor: 3,
    isMobile: true,
    hasTouch: true,
    userAgent: 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_6 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.6 Mobile/15E148 Safari/604.1',
  });
  const page = await context.newPage();
  await page.goto('http://localhost:8085/stand/markendorfer-honigtankstelle-flaming-nektar-14913', { waitUntil: 'domcontentloaded' });

  const state = await page.evaluate(() => {
    const panel = document.querySelector('.stand-share');
    const panelBox = panel.getBoundingClientRect();
    return {
    labels: Array.from(document.querySelectorAll('.stand-share .stand-share-button')).filter((element) => {
      const style = getComputedStyle(element);
      const rect = element.getBoundingClientRect();
      return style.display !== 'none' && style.visibility !== 'hidden' && rect.width > 0 && rect.height > 0;
    }).map((element) => element.getAttribute('aria-label')),
    iconSizes: Array.from(document.querySelectorAll('.stand-share .stand-share-button svg')).map((icon) => icon.getBoundingClientRect().width),
    platformButtons: document.querySelectorAll('button[data-share-service]').length,
    shareOverflow: panelBox.left < 0 || panelBox.right > innerWidth,
  }});

  await browser.close();
  if (state.shareOverflow || state.platformButtons !== 4 || state.iconSizes.some((size) => size < 24) || JSON.stringify(state.labels) !== JSON.stringify(expectedLabels)) {
    throw new Error(`iPhone share controls invalid: ${JSON.stringify(state)}`);
  }
  console.log('IPHONE_SHARE_QA=PASS');
})().catch((error) => {
  console.error('IPHONE_SHARE_QA=FAIL', error.message);
  process.exit(1);
});
