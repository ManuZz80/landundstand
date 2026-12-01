const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync(__dirname + '/../public/assets/js/consent.js', 'utf8');

const assert = (condition, message) => {
  if (!condition) throw new Error(message);
};

const createRuntime = (initialCookie, pathname = '/stand/test') => {
  const listeners = {};
  const scripts = [];
  const cookieWrites = [];
  let cookie = initialCookie;
  const elements = {
    'landstand-consent-config': { textContent: JSON.stringify({
      cookieName: 'landstand_consent',
      version: 6,
      maxAgeDays: 180,
      analytics: { enabled: true, url: 'https://analytics.example.test/', siteId: '11', campaigns: [] },
      googleAnalytics: { enabled: true, measurementId: 'G-V62PBV33S3', pageEvent: 'stand_view' },
      advertising: { enabled: false },
    }) },
    'consent-banner': { hidden: true },
    'consent-dialog': { showModal() {}, close() {}, setAttribute() {}, removeAttribute() {} },
    'consent-analytics': { checked: false },
    'consent-advertising': { checked: false },
  };
  const document = {
    get cookie() { return cookie; },
    set cookie(value) {
      cookieWrites.push(value);
      const [pair] = value.split(';');
      if (value.includes('Max-Age=0')) {
        const name = pair.split('=')[0];
        cookie = cookie.split(';').map(part => part.trim()).filter(part => !part.startsWith(name + '=')).join('; ');
      } else {
        cookie = pair;
      }
    },
    getElementById: id => elements[id] || null,
    querySelectorAll: selector => [{ addEventListener: (name, callback) => { listeners[selector + ':' + name] = callback; } }],
    querySelector: selector => selector.includes('googletagmanager.com') && scripts.some(script => script.src.includes('googletagmanager.com')) ? scripts[0] : null,
    createElement: () => ({ dataset: {} }),
    head: { append: element => scripts.push(element) },
  };
  const window = { dispatchEvent() {} };
  const context = {
    document,
    window,
    location: { protocol: 'https:', hostname: 'www.landundstand.de', origin: 'https://www.landundstand.de', pathname, search: '?email=private%40example.test', hash: '', href: 'https://www.landundstand.de' + pathname + '?email=private%40example.test' },
    URL,
    URLSearchParams,
    CustomEvent: function CustomEvent() {},
    console,
  };
  vm.runInNewContext(source, context);
  return { context, elements, listeners, scripts, cookieWrites };
};

const denied = createRuntime('');
assert(denied.scripts.length === 0, 'Optional scripts loaded before consent.');
assert(denied.elements['consent-banner'].hidden === false, 'Consent banner did not open.');

const granted = createRuntime('landstand_consent=v6%7Canalytics%3D1%7Cadvertising%3D0');
assert(granted.scripts.filter(script => script.src.includes('googletagmanager.com')).length === 1, 'Google tag was not loaded exactly once.');
const calls = granted.context.window.dataLayer;
const pageViews = calls.filter(call => call[0] === 'event' && call[1] === 'page_view');
assert(pageViews.length === 1, 'GA4 page view was not sent exactly once.');
assert(pageViews[0][2].page_location === 'https://www.landundstand.de/stand/test', 'Query data reached GA4.');
assert(calls.filter(call => call[0] === 'event' && call[1] === 'stand_view').length === 1, 'Stand view event missing.');
const configCall = calls.find(call => call[0] === 'config');
assert(configCall && configCall[1] === 'G-V62PBV33S3' && configCall[2].send_page_view === false, 'GA4 configuration is incorrect.');

granted.listeners['[data-consent-settings]:click']();
granted.elements['consent-analytics'].checked = false;
granted.listeners['[data-consent-save]:click']();
assert(granted.context.window['ga-disable-G-V62PBV33S3'] === true, 'GA4 was not disabled after withdrawal.');
granted.elements['consent-analytics'].checked = true;
granted.listeners['[data-consent-save]:click']();
assert(calls.filter(call => call[0] === 'event' && call[1] === 'page_view').length === 1, 'GA4 page view was duplicated after consent update.');
assert(granted.scripts.filter(script => script.src.includes('googletagmanager.com')).length === 1, 'Google tag was loaded more than once.');

const sensitive = createRuntime('landstand_consent=v6%7Canalytics%3D1%7Cadvertising%3D0', '/bestaetigen/0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef');
const sensitivePageView = sensitive.context.window.dataLayer.find(call => call[0] === 'event' && call[1] === 'page_view');
assert(sensitivePageView[2].page_location === 'https://www.landundstand.de/bestaetigen', 'A confirmation token reached GA4.');
assert(sensitivePageView[2].page_referrer === '', 'Referrer data reached GA4.');

const duplicateSensitive = createRuntime('landstand_consent=v6%7Canalytics%3D1%7Cadvertising%3D0', '/doppelmeldung/0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef');
const duplicatePageView = duplicateSensitive.context.window.dataLayer.find(call => call[0] === 'event' && call[1] === 'page_view');
assert(duplicatePageView[2].page_location === 'https://www.landundstand.de/doppelmeldung', 'A duplicate clarification token reached GA4.');
assert(duplicatePageView[2].page_referrer === '', 'Duplicate clarification referrer data reached GA4.');

const pq=granted.context.window._paq.map(c=>c[0]);
assert(pq.lastIndexOf('setConsentGiven')>pq.lastIndexOf('forgetConsentGiven') && pq.filter(k=>k==='trackPageView').length===1,'Matomo re-consent must resume without duplicate page view.');
console.log('PASS GA4 consent regression');
