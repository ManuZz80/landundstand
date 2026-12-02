const { chromium } = require('C:/Users/manue/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');

(async () => {
  const browser = await chromium.launch({ headless: true, executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe' });
  const page = await browser.newPage({ viewport: { width: 390, height: 844 } });
  await page.route('https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit', async (route) => {
    await route.fulfill({
      contentType: 'application/javascript',
      body: `window.__turnstileExecuteCount=0;window.turnstile={render:(container,options)=>{window.__turnstileOptions=options;window.__turnstileContainer=container;return 'qa-widget';},execute:(container)=>{window.__turnstileExecuteCount++;const input=document.createElement('input');input.type='hidden';input.name='cf-turnstile-response';input.value='qa-token';container.append(input);window.__turnstileOptions.callback('qa-token');},remove:()=>{}};`,
    });
  });
  await page.goto('http://localhost:8085/stand-melden', { waitUntil: 'domcontentloaded' });
  const button = page.getByRole('button', { name: 'Kurz bestätigen' });
  await button.click();
  await page.waitForFunction(() => window.__turnstileExecuteCount === 1);
  const state = await page.evaluate(() => ({
    executeCount: window.__turnstileExecuteCount,
    appearance: window.__turnstileOptions?.appearance,
    execution: window.__turnstileOptions?.execution,
    completed: document.querySelector('[data-turnstile-status]')?.textContent.includes('abgeschlossen'),
    response: document.querySelector('input[name="cf-turnstile-response"]')?.value,
  }));
  await browser.close();
  if (state.executeCount !== 1 || state.appearance !== 'execute' || state.execution !== 'execute' || !state.completed || state.response !== 'qa-token') {
    throw new Error(JSON.stringify(state));
  }
  console.log('TURNSTILE_EXECUTE_UI_QA=PASS');
})().catch((error) => {
  console.error('TURNSTILE_EXECUTE_UI_QA=FAIL', error.message);
  process.exit(1);
});
