const fs = require('node:fs');
const vm = require('node:vm');

const source = fs.readFileSync(__dirname + '/../public/assets/js/consent.js', 'utf8');
const adsenseUrl = 'https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-4012135515995387';

const assert = (condition, message) => {
  if (!condition) throw new Error(message);
};

const createEventTarget = initial => {
  const listeners = {};
  return Object.assign(initial, {
    addEventListener(name, callback) {
      listeners[name] = listeners[name] || [];
      listeners[name].push(callback);
    },
    dispatch(name) {
      (listeners[name] || []).forEach(callback => callback({ type: name }));
    },
  });
};

const createRuntime = initialCookie => {
  const listeners = {};
  const scripts = [];
  const operations = [];
  let cookie = initialCookie;
  const elements = {
    'landstand-consent-config': { textContent: JSON.stringify({
      cookieName: 'landstand_consent',
      version: 6,
      maxAgeDays: 180,
      analytics: { enabled: false },
      googleAnalytics: { enabled: false },
      advertising: {
        enabled: true,
        googleCmpActive: false,
        publisherId: 'ca-pub-4012135515995387',
        scriptUrl: adsenseUrl,
      },
    }) },
    'consent-banner': { hidden: true },
    'consent-dialog': { showModal() {}, close() {}, setAttribute() {}, removeAttribute() {} },
    'consent-analytics': { checked: false },
    'consent-advertising': { checked: false },
  };
  const controls = selector => [{
    addEventListener(name, callback) {
      listeners[selector + ':' + name] = callback;
    },
  }];
  const document = {
    get cookie() { return cookie; },
    set cookie(value) { cookie = value.split(';')[0]; },
    getElementById: id => elements[id] || null,
    querySelectorAll: controls,
    querySelector(selector) {
      if (!selector.includes('pagead2.googlesyndication.com/pagead/js/adsbygoogle.js')) return null;
      return scripts.find(script => !script.removed && script.src.startsWith('https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=')) || null;
    },
    createElement(tagName) {
      const element = createEventTarget({ tagName, dataset: {}, async: false, crossOrigin: '', src: '', removed: false });
      element.remove = () => { element.removed = true; };
      return element;
    },
    head: {
      append(element) {
        scripts.push(element);
        operations.push({
          type: 'append',
          src: element.src,
          advertisingGranted: window.dataLayer.some(call => call[0] === 'consent' && call[1] === 'update' && call[2].ad_storage === 'granted'),
        });
      },
    },
  };
  const window = {
    dispatchEvent() {},
  };
  const context = {
    document,
    window,
    location: { protocol: 'https:', hostname: 'www.landundstand.de', origin: 'https://www.landundstand.de', pathname: '/', search: '', hash: '', href: 'https://www.landundstand.de/' },
    URL,
    URLSearchParams,
    CustomEvent: function CustomEvent() {},
    console,
  };
  vm.runInNewContext(source, context);
  return { context, document, elements, listeners, operations, scripts };
};

const denied = createRuntime('');
assert(denied.scripts.length === 0, 'AdSense loaded before advertising consent.');
assert(denied.context.window.dataLayer[0][0] === 'consent' && denied.context.window.dataLayer[0][1] === 'default', 'Consent default was not sent first.');
assert(denied.context.window.dataLayer[0][2].ad_storage === 'denied', 'Advertising consent did not default to denied.');

denied.listeners['[data-consent-all]:click']();
assert(denied.scripts.length === 1, 'AdSense was not loaded after advertising consent.');
const firstScript = denied.scripts[0];
assert(firstScript.async === true, 'AdSense script is not async.');
assert(firstScript.crossOrigin === 'anonymous', 'AdSense script does not use anonymous CORS.');
assert(firstScript.src === adsenseUrl, 'AdSense script URL or client query is incorrect.');
assert(firstScript.dataset.overlays === 'bottom', 'AdSense anchor ads are not restricted to the bottom edge.');
assert(Object.keys(firstScript.dataset).length === 1, 'AdSense script contains unsupported data attributes.');
assert(denied.operations[0].advertisingGranted === true, 'AdSense was appended before the granted Consent Mode update.');

denied.listeners['[data-consent-all]:click']();
assert(denied.scripts.length === 1, 'AdSense script was inserted more than once while loading.');
firstScript.dispatch('load');
denied.listeners['[data-consent-all]:click']();
assert(denied.scripts.length === 1, 'AdSense script was inserted more than once after loading.');

const retry = createRuntime('');
retry.listeners['[data-consent-all]:click']();
const failedScript = retry.scripts[0];
failedScript.dispatch('error');
retry.listeners['[data-consent-all]:click']();
assert(failedScript.removed === true, 'Failed AdSense script was not removed.');
assert(retry.scripts.length === 2, 'AdSense load failure permanently blocked a retry.');
assert(retry.scripts[1].src === adsenseUrl, 'AdSense retry used a different script URL.');
assert(retry.scripts[1].dataset.overlays === 'bottom', 'AdSense retry lost the bottom-only anchor restriction.');

const granted = createRuntime('landstand_consent=v6%7Canalytics%3D0%7Cadvertising%3D1');
assert(granted.scripts.length === 1, 'Stored advertising consent did not load AdSense exactly once.');

console.log('PASS AdSense consent loader regression');
