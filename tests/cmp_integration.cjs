const fs = require('node:fs');
const vm = require('node:vm');

const source = fs.readFileSync(__dirname + '/../public/assets/js/consent.js', 'utf8');
const adsenseUrl = 'https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-4012135515995387';
const assert = (condition, message) => { if (!condition) throw new Error(message); };

const createTarget = initial => {
  const listeners = {};
  return Object.assign(initial, {
    addEventListener(name, callback) {
      listeners[name] = listeners[name] || [];
      listeners[name].push(callback);
    },
    dispatch(name) {
      (listeners[name] || []).forEach(callback => callback({ type: name, preventDefault() {} }));
    },
  });
};

const createRuntime = (initialCookie, initialSearch = '') => {
  let cookie = initialCookie;
  const controls = {};
  const scripts = [];
  const events = [];
  const status = { textContent: '' };
  const elements = {
    'landstand-consent-config': { textContent: JSON.stringify({
      cookieName: 'landstand_consent',
      version: 6,
      maxAgeDays: 180,
      analytics: { enabled: true, url: 'https://analytics.example.test/', siteId: '11', campaigns: [] },
      googleAnalytics: { enabled: true, measurementId: 'G-V62PBV33S3', pageEvent: '' },
      advertising: {
        enabled: true,
        adsenseEnabled: true,
        googleCmpActive: true,
        affiliateEnabled: true,
        publisherId: 'ca-pub-4012135515995387',
        scriptUrl: adsenseUrl,
      },
    }) },
    'consent-banner': { hidden: true },
    'consent-dialog': { showModal() {}, close() {}, setAttribute() {}, removeAttribute() {} },
    'consent-analytics': { checked: false },
    'consent-affiliate': { checked: false },
    'consent-google-status': status,
  };
  const document = {
    get cookie() { return cookie; },
    set cookie(value) { cookie = value.split(';')[0]; },
    getElementById: id => elements[id] || null,
    querySelectorAll(selector) {
      controls[selector] = controls[selector] || [createTarget({})];
      return controls[selector];
    },
    querySelector(selector) {
      if (!selector.includes('pagead2.googlesyndication.com')) return null;
      return scripts.find(script => !script.removed) || null;
    },
    createElement(tagName) {
      const element = createTarget({ tagName, dataset: {}, src: '', async: false, crossOrigin: '', removed: false });
      element.remove = () => { element.removed = true; };
      return element;
    },
    head: { append(element) { scripts.push(element); } },
  };
  const location = {
    protocol: 'https:',
    hostname: 'www.landundstand.de',
    origin: 'https://www.landundstand.de',
    pathname: '/',
    search: initialSearch,
    hash: '',
    href: 'https://www.landundstand.de/' + initialSearch,
  };
  const history = {
    state: null,
    replaceState(state, title, url) {
      this.state = state;
      const next = new URL(url, location.origin);
      location.pathname = next.pathname;
      location.search = next.search;
      location.hash = next.hash;
      location.href = next.href;
    },
  };
  const window = { history, dispatchEvent(event) { events.push(event.detail); } };
  const context = {
    document,
    window,
    location,
    URL,
    URLSearchParams,
    CustomEvent: function CustomEvent(name, init) { this.type = name; this.detail = init.detail; },
    console,
  };
  vm.runInNewContext(source, context);
  const click = selector => controls[selector][0].dispatch('click');
  return { context, document, window, controls, scripts, events, status, click, rerun: () => vm.runInNewContext(source, context) };
};

const runtime = createRuntime('');
assert(runtime.scripts.length === 1 && runtime.scripts[0].src === adsenseUrl, 'Central Google CMP did not start automatically.');
assert(runtime.document.getElementById('consent-banner').hidden === true, 'Legacy consent banner remained visible beside the central Google CMP.');
assert(runtime.document.cookie === '', 'Central Google CMP wrote a parallel Land & Stand consent cookie.');
assert(runtime.window.gtag_enable_tcf_support === true, 'TCF support was not initialized before a possible Google tag.');
assert(runtime.window.dataLayer.filter(call => call[0] === 'consent' && call[1] === 'default').length === 1, 'Consent defaults were not initialized exactly once.');
assert(runtime.window.LandStandConsent.get().googleTcfReady === false, 'TCF was reported ready without API evidence.');

const fallback = createRuntime('', '?google-consent=open');
assert(fallback.scripts.length === 1 && fallback.scripts[0].src === adsenseUrl, 'Fallback navigation did not start the Google CMP.');
assert(fallback.document.cookie === '', 'Fallback navigation wrote a parallel Land & Stand consent cookie.');
assert(fallback.context.location.search === '', 'Fallback navigation parameter remained in the visible URL.');

runtime.click('[data-consent-google]');
assert(runtime.scripts.length === 1 && runtime.scripts[0].src === adsenseUrl, 'Google CMP bootstrap did not start after the explicit advertising action.');
const updates = runtime.window.dataLayer.filter(call => call[0] === 'consent' && call[1] === 'update');
assert(updates.length === 0, 'Opening the Google CMP emitted a consent update before Google returned a decision.');
assert(runtime.window.LandStandConsent.get().advertising === false, 'Advertising was allowed before TCF consent evidence.');

let tcfCallback;
runtime.window.__tcfapi = (command, version, callback) => {
  assert(command === 'addEventListener' && version === 2, 'Unexpected TCF API registration.');
  tcfCallback = callback;
};
runtime.window.googlefc.getGoogleConsentModeValues = () => ({
  adStoragePurposeConsentStatus: 1,
  adUserDataPurposeConsentStatus: 1,
  adPersonalizationPurposeConsentStatus: 1,
  analyticsStoragePurposeConsentStatus: 1,
});
runtime.window.googlefc.callbackQueue.find(item => item.CONSENT_API_READY).CONSENT_API_READY();
runtime.window.googlefc.callbackQueue.find(item => item.CONSENT_MODE_DATA_READY).CONSENT_MODE_DATA_READY();
runtime.window.googlefc.callbackQueue.find(item => item.CONSENT_DATA_READY).CONSENT_DATA_READY();
assert(typeof tcfCallback === 'function', 'TCF listener was not registered through the live CMP API.');

tcfCallback({ eventStatus: 'useractioncomplete', gdprApplies: true, tcString: 'valid-tc-string', purpose: { consents: { 1: false } }, vendor: { consents: { 755: false } }, publisher: { consents: { 1: false, 7: false, 8: false } } }, true);
assert(runtime.window.LandStandConsent.get().advertising === false, 'Rejected TCF choice allowed advertising.');
assert(runtime.window.LandStandConsent.get().analytics === false && runtime.window.LandStandConsent.get().affiliate === false, 'Rejected publisher purposes enabled optional services.');
tcfCallback({ eventStatus: 'useractioncomplete', gdprApplies: true, tcString: 'valid-tc-string', purpose: { consents: { 1: true } }, vendor: { consents: { 755: true } }, publisher: { consents: { 1: true, 7: true, 8: true } } }, true);
assert(runtime.window.LandStandConsent.get().advertising === true, 'Accepted TCF choice did not unlock advertising.');
assert(runtime.window.LandStandConsent.get().analytics === true, 'Accepted analytics publisher purposes did not unlock Matomo and GA4.');
assert(runtime.window.LandStandConsent.get().affiliate === true, 'Accepted affiliate publisher purposes did not unlock the affiliate link.');
assert(runtime.scripts.some(script => script.src === 'https://analytics.example.test/matomo.js'), 'Matomo did not load after central CMP consent.');
assert(runtime.scripts.some(script => script.src.includes('googletagmanager.com/gtag/js')), 'GA4 did not load after central CMP consent.');
assert(runtime.window.LandStandConsent.get().googleTcfReady === true, 'Verified TCF and Consent Mode evidence was not exposed.');

runtime.rerun();
assert(runtime.window.dataLayer.filter(call => call[0] === 'consent' && call[1] === 'default').length === 1, 'Duplicate controller execution repeated consent defaults.');
assert(runtime.scripts.length === 3, 'Duplicate controller execution reloaded an optional tag.');

let revoked = false;
runtime.window.googlefc.showRevocationMessage = () => { revoked = true; };
runtime.click('[data-consent-google]');
const revocation = [...runtime.window.googlefc.callbackQueue].reverse().find(item => typeof item === 'function');
revocation();
assert(revoked, 'Existing Google consent cannot be reopened for revocation.');

const safariRuntime = createRuntime('');
let safariRevoked = false;
safariRuntime.window.googlefc.showRevocationMessage = () => { safariRevoked = true; };
safariRuntime.window.googlefc.callbackQueue = {
  push(item) {
    if (typeof item === 'function') item();
    return 1;
  },
};
safariRuntime.click('[data-consent-google]');
assert(safariRevoked, 'Safari-compatible Google revocation queue did not reopen the consent message.');

const failed = createRuntime('');
failed.click('[data-consent-google]');
failed.scripts[0].dispatch('error');
assert(failed.window.LandStandConsent.get().advertising === false, 'Google load failure granted advertising.');
assert(failed.status.textContent.includes('keine Werbeeinwilligung'), 'Google load failure is not communicated as fail-closed.');

console.log('PASS Google CMP integration regression');
