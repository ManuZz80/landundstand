const { chromium } = require('C:/Users/manue/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');

(async () => {
  const browser = await chromium.launch({
    headless: true,
    executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe',
  });
  const page = await browser.newPage({ viewport: { width: 390, height: 844 } });
  const turnstileRequests = [];

  page.on('request', (request) => {
    if (request.url().startsWith('https://challenges.cloudflare.com/')) turnstileRequests.push(request.url());
  });
  await page.route('https://challenges.cloudflare.com/**', (route) => route.abort());
  await page.goto('http://localhost:8085/stand-melden', { waitUntil: 'domcontentloaded' });

  const button = page.getByRole('button', { name: 'Kurz bestätigen' });
  await button.scrollIntoViewIfNeeded();
  const beforeClick = {
    visible: await button.isVisible(),
    requests: turnstileRequests.length,
    externalScripts: await page.locator('script[src*="challenges.cloudflare.com"]').count(),
    status: await page.locator('[data-turnstile-status]').first().textContent(),
    cloudflareLogo: await page.locator('.turnstile-field--compact .turnstile-cloudflare-logo img[src="/assets/brand/cloudflare-logo.png"]').count(),
    compactButton: await button.evaluate((element) => element.getBoundingClientRect().width < element.parentElement.getBoundingClientRect().width),
    logoOnRight: await button.evaluate((element) => {
      const buttonBounds = element.getBoundingClientRect();
      const logoBounds = element.parentElement.querySelector('.turnstile-cloudflare-logo').getBoundingClientRect();
      return logoBounds.left > buttonBounds.right;
    }),
    horizontalOverflow: await page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth),
  };

  await button.click();
  await page.waitForFunction(() => document.querySelector('[data-turnstile-status]')?.textContent.includes('konnte nicht geladen'));
  const afterClick = {
    requests: turnstileRequests.length,
    externalScripts: await page.locator('script[src*="challenges.cloudflare.com"]').count(),
  };

  await browser.close();
  if (!beforeClick.visible || beforeClick.requests !== 0 || beforeClick.externalScripts !== 0 || !beforeClick.status.includes('Schutz vor automatisierten Eingaben') || beforeClick.cloudflareLogo !== 1 || !beforeClick.compactButton || !beforeClick.logoOnRight || beforeClick.horizontalOverflow || afterClick.requests < 1 || afterClick.externalScripts !== 1) {
    throw new Error(JSON.stringify({ beforeClick, afterClick }));
  }
  console.log('TURNSTILE_LAZY_UI_QA=PASS');
})().catch((error) => {
  console.error('TURNSTILE_LAZY_UI_QA=FAIL', error.message);
  process.exit(1);
});
