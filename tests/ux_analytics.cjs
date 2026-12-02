const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync(__dirname + '/../public/assets/js/ux-analytics-v2.js', 'utf8');
const assert = (condition, message) => { if (!condition) throw new Error(message); };

const runtime = ({ consent = false, pathname = '/', pageType = 'home', submissionCreated = false } = {}) => {
  const listeners = {};
  const config = { enabled: true, pageType, submissionCreated };
  const emptyElement = { addEventListener() {}, dataset: {}, querySelectorAll: () => [] };
  const document = {
    documentElement: { scrollHeight: 1000 },
    getElementById: id => id === 'landstand-ux-config' ? { textContent: JSON.stringify(config) } : null,
    querySelector: () => null,
    querySelectorAll: () => [],
    addEventListener: (name, callback) => { listeners['document:' + name] = callback; },
  };
  const window = {
    innerHeight: 500, scrollY: 0,
    LandStandConsent: { get: () => ({ analytics: consent }) },
    addEventListener: (name, callback) => { listeners['window:' + name] = callback; },
  };
  const context = { document, window, location: { pathname }, CustomEvent: function () {}, IntersectionObserver: undefined, Date, Set, WeakMap, console };
  vm.runInNewContext(source, context);
  return { window, listeners, emptyElement };
};

const denied = runtime({ consent: false, pageType: 'submission-form' });
assert(!denied.window._paq, 'An event was sent before analytics consent.');

const granted = runtime({ consent: true, pageType: 'submission-form' });
assert(granted.window._paq.length === 1, 'Submission opening was not sent exactly once.');
assert(granted.window._paq[0].join('|') === 'trackEvent|UX.Submission|opened|submission_form', 'Submission event taxonomy changed.');
assert(granted.window.LandStandUX.track('UX.Search', 'search_started', 'main_search') === true, 'Allowed event was rejected.');
assert(granted.window.LandStandUX.track('UX.Search', 'search_started', 'private-value') === false, 'Uncontrolled event name was accepted.');
assert(granted.window.LandStandUX.track('Unknown', 'anything') === false, 'Unknown taxonomy was accepted.');

const sensitive = runtime({ consent: true, pathname: '/bestaetigen/secret-token', pageType: 'submission-success', submissionCreated: true });
assert(!sensitive.window._paq, 'Sensitive route emitted UX analytics.');

const created = runtime({ consent: true, pageType: 'submission-success', submissionCreated: true });
assert(created.window._paq[0].join('|') === 'trackEvent|UX.Submission|stand_created|submission_form', 'Created signal missing.');

const fireSearch = w => w.listeners['window:landstand:ux']({detail:{category:'UX.Search',action:'search_started',name:'main_search'}});
const trip=runtime();fireSearch(trip);assert(!trip.window._paq,'Pre-consent queue');
trip.window.LandStandConsent.get=()=>({analytics:true});fireSearch(trip);
assert(trip.window._paq.length===1 && trip.window._paq[0].join('|')==='trackEvent|UX.Search|search_started|main_search','Search not measured after opt-in');
trip.window.LandStandConsent.get=()=>({analytics:false});fireSearch(trip);assert(trip.window._paq.length===1,'Search measured after withdrawal');
console.log('PASS UX analytics consent and taxonomy regression');
