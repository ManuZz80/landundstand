const { chromium } = require('C:/Users/manue/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');

const baseUrl = 'http://127.0.0.1:8085';
const adsensePattern = '**/pagead/js/adsbygoogle.js?client=*';
const fundingPattern = 'https://fundingchoicesmessages.google.com/**';
const assert = (condition, message) => { if (!condition) throw new Error(message); };

const configureGoogleRoutes = async (page, accepted) => {
  await page.route(adsensePattern, route => route.fulfill({
    status: 200,
    contentType: 'application/javascript',
    body: "window.adsbygoogle=window.adsbygoogle||[];const s=document.createElement('script');s.src='https://fundingchoicesmessages.google.com/i/test.js';document.head.append(s);",
  }));
  await page.route(fundingPattern, route => route.fulfill({
    status: 200,
    contentType: 'application/javascript',
    body: `window.__tcfapi=(command,version,callback)=>{if(command==='addEventListener')callback({eventStatus:'tcloaded',gdprApplies:true,tcString:'browser-tc-string',purpose:{consents:{1:${accepted}}},vendor:{consents:{755:${accepted}}}},true)};window.googlefc=window.googlefc||{};window.googlefc.getGoogleConsentModeValues=()=>({adStoragePurposeConsentStatus:${accepted ? 1 : 2},adUserDataPurposeConsentStatus:${accepted ? 1 : 2},adPersonalizationPurposeConsentStatus:${accepted ? 1 : 2},analyticsStoragePurposeConsentStatus:4});window.googlefc.showRevocationMessage=()=>{window.__revocationShown=true};const q=window.googlefc.callbackQueue||[];const run=item=>{for(const key of ['CONSENT_API_READY','CONSENT_DATA_READY','CONSENT_MODE_DATA_READY'])if(typeof item[key]==='function')item[key]()};q.forEach(run);const originalPush=q.push.bind(q);q.push=item=>{const result=originalPush(item);run(item);return result};`,
  }));
};

const verifyPage = async (browser, accepted) => {
  const context = await browser.newContext();
  const page = await context.newPage();
  const violations = [];
  const googleRequests = [];
  page.on('console', message => { if (message.type() === 'error' && /content security policy/i.test(message.text())) violations.push(message.text()); });
  page.on('request', request => { if (/google|doubleclick/.test(request.url())) googleRequests.push(request.url()); });
  await configureGoogleRoutes(page, accepted);
  const response = await page.goto(baseUrl + '/', { waitUntil: 'domcontentloaded', timeout: 10000 });
  const headers = response.headers();
  assert(headers['content-security-policy'] && headers['content-security-policy'].includes("'strict-dynamic'"), 'Strict CSP enforcement header missing.');
  assert(!headers['content-security-policy-report-only'], 'Report-only header remained during enforcement.');
  assert(googleRequests.length === 0, 'Google request occurred before explicit advertising action.');
  assert(await page.locator('#consent-banner').isVisible(), 'Consent banner is not visible for a fresh profile.');
  assert(await page.locator('script:not([src*="google"]):not([nonce])').count() === 0, 'A first-party script is missing its nonce.');
  const defaults = await page.evaluate(() => window.dataLayer.filter(call => call[0] === 'consent' && call[1] === 'default').length);
  assert(defaults === 1, 'Consent defaults were not initialized exactly once.');
  if (accepted) {
    await page.locator('[data-consent-settings]').click();
    await page.screenshot({ path: 'work/cmp-consent-desktop.png', fullPage: true });
    await page.locator('[data-consent-close]').click();
    await page.setViewportSize({ width: 390, height: 844 });
    await page.locator('[data-consent-settings]').click();
    await page.screenshot({ path: 'work/cmp-consent-mobile.png', fullPage: true });
    await page.locator('[data-consent-close]').click();
  }
  await page.locator('[data-consent-google]').first().click();
  await page.waitForFunction(() => window.LandStandConsent.get().googleTcfReady === true, null, { timeout: 10000 });
  const state = await page.evaluate(() => ({ choice: window.LandStandConsent.get(), updates: window.dataLayer.filter(call => call[0] === 'consent' && call[1] === 'update').map(call => call[2]) }));
  assert(state.choice.advertising === accepted, 'TCF decision was not reflected in advertising state.');
  assert(state.updates.every(update => Object.keys(update).every(key => key === 'analytics_storage')), 'Local code emitted conflicting advertising consent signals.');
  assert(googleRequests.some(url => url.includes('pagead2.googlesyndication.com')), 'AdSense bootstrap request missing after explicit action.');
  assert(googleRequests.some(url => url.includes('fundingchoicesmessages.google.com')), 'Google CMP request missing after explicit action.');
  assert(violations.length === 0, 'Strict CSP blocked a required resource.');
  if (accepted) {
    await page.reload({ waitUntil: 'domcontentloaded', timeout: 10000 });
    await page.waitForFunction(() => window.LandStandConsent.get().googleTcfReady === true, null, { timeout: 10000 });
    assert(!await page.locator('#consent-banner').isVisible(), 'Returning visitor saw the local banner again.');
    await page.locator('[data-consent-google]').first().click();
    await page.waitForFunction(() => window.__revocationShown === true, null, { timeout: 5000 });
  }
  await context.close();
};

(async () => {
  const browser = await chromium.launch({ headless: true, executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe' });
  try {
    await verifyPage(browser, true);
    await verifyPage(browser, false);
    const affiliateContext = await browser.newContext();
    const affiliatePage = await affiliateContext.newPage();
    const affiliateGoogleRequests = [];
    affiliatePage.on('request', request => { if (/google|doubleclick/.test(request.url())) affiliateGoogleRequests.push(request.url()); });
    await configureGoogleRoutes(affiliatePage, true);
    await affiliatePage.goto(baseUrl + '/markenmaterial', { waitUntil: 'domcontentloaded', timeout: 10000 });
    await affiliatePage.locator('[data-consent-settings]').click();
    assert(await affiliatePage.locator('#consent-affiliate').count() === 1, 'Separate affiliate consent control is missing.');
    await affiliatePage.locator('#consent-affiliate').check();
    await affiliatePage.locator('[data-consent-save]').click();
    const affiliateState = await affiliatePage.evaluate(() => window.LandStandConsent.get());
    assert(affiliateState.affiliate === true && affiliateState.advertising === false, 'Affiliate consent was not kept separate from Google advertising consent.');
    assert(affiliateGoogleRequests.length === 0, 'Separate affiliate consent triggered a Google request.');
    assert(await affiliatePage.locator('[data-print-affiliate-link][href^="https://t.adcell.com/"]').count() === 2, 'Affiliate links did not activate after the separate consent.');
    await affiliateContext.close();
    const context = await browser.newContext();
    const page = await context.newPage();
    const violations = [];
    page.on('console', message => { if (message.type() === 'error' && /content security policy/i.test(message.text())) violations.push(message.text()); });
    await page.route('https://challenges.cloudflare.com/**', route => route.fulfill({ status: 200, contentType: 'application/javascript', body: "window.turnstile={render:()=>1,execute:()=>{},remove:()=>{}};" }));
    await page.goto(baseUrl + '/kontakt', { waitUntil: 'domcontentloaded', timeout: 10000 });
    const start = page.locator('[data-turnstile-start]').first();
    if (await start.count()) {
      await start.click();
      await page.waitForFunction(() => window.turnstile !== undefined, null, { timeout: 5000 });
    }
    assert(violations.length === 0, 'Strict CSP blocked Turnstile or local contact-page scripts.');
    await page.goto(baseUrl + '/', { waitUntil: 'domcontentloaded', timeout: 10000 });
    assert(await page.evaluate(() => typeof window.maplibregl === 'object'), 'MapLibre did not initialize under strict CSP.');
    assert(violations.length === 0, 'Strict CSP blocked MapLibre or another first-party function.');
    await context.close();
    console.log('PASS CMP and strict CSP browser regression');
  } finally {
    await browser.close();
  }
})().catch(error => {
  console.error(error);
  process.exit(1);
});
