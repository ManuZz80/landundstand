const { chromium } = require('C:/Users/manue/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');

(async () => {
  const browser = await chromium.launch({
    headless: true,
    executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe',
  });
  const page = await browser.newPage({ viewport: { width: 390, height: 844 } });
  await page.goto('http://localhost:8085/', { waitUntil: 'domcontentloaded' });
  const standHref = await page.locator('.stand-card a[href^="/stand/"]').first().getAttribute('href');
  if (!standHref) throw new Error('Kein lokaler Teststand gefunden.');
  await page.goto(new URL(standHref, 'http://localhost:8085/').href, { waitUntil: 'domcontentloaded' });

  const panel = page.locator('#folgen');
  const field = panel.locator('.turnstile-field--follow');
  const button = field.getByRole('button', { name: 'Kurz bestätigen' });
  const logo = field.locator('[data-turnstile-brand]');
  const consent = panel.locator('.follow-consent');
  const submit = panel.getByRole('button', { name: 'Stand folgen' });
  await field.scrollIntoViewIfNeeded();

  const state = await page.evaluate(() => {
    const panel = document.querySelector('#folgen');
    const form = panel.querySelector('.follow-form');
    const field = panel.querySelector('.turnstile-field--follow');
    const button = field.querySelector('[data-turnstile-start]');
    const logo = field.querySelector('[data-turnstile-brand]');
    const consent = panel.querySelector('.follow-consent');
    const submit = [...panel.querySelectorAll('button')].find(item => item.textContent.trim() === 'Stand folgen');
    const fieldRect = field.getBoundingClientRect();
    const formRect = form.getBoundingClientRect();
    const buttonRect = button.getBoundingClientRect();
    const logoRect = logo.getBoundingClientRect();
    const fieldStyle = getComputedStyle(field);
    const buttonStyle = getComputedStyle(button);
    const submitStyle = getComputedStyle(submit);
    return {
      fieldFullWidth: Math.abs(fieldRect.width - formRect.width) < 1,
      fieldBackground: fieldStyle.backgroundColor,
      fieldBorder: fieldStyle.borderTopWidth,
      compactButton: buttonRect.width < fieldRect.width * 0.65,
      logoOnRight: logoRect.left > buttonRect.right,
      buttonGreen: buttonStyle.backgroundColor === submitStyle.backgroundColor,
      consentGrid: getComputedStyle(consent).display === 'grid',
      consentColumns: getComputedStyle(consent).gridTemplateColumns,
      statusInside: field.contains(field.querySelector('[data-turnstile-status]')),
      noOverflow: document.documentElement.scrollWidth <= document.documentElement.clientWidth,
    };
  });

  const visible = await field.isVisible() && await button.isVisible() && await logo.isVisible() && await consent.isVisible() && await submit.isVisible();
  await browser.close();
  if (!visible || !state.fieldFullWidth || state.fieldBackground === 'rgba(0, 0, 0, 0)' || state.fieldBorder === '0px' || !state.compactButton || !state.logoOnRight || !state.buttonGreen || !state.consentGrid || state.consentColumns === 'none' || !state.statusInside || !state.noOverflow) {
    throw new Error(JSON.stringify({ visible, state }));
  }
  console.log('STAND_FOLLOW_TURNSTILE_UI_QA=PASS');
})().catch((error) => {
  console.error('STAND_FOLLOW_TURNSTILE_UI_QA=FAIL', error.message);
  process.exit(1);
});
