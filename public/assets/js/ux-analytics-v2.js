(() => {
  'use strict';

  const configElement = document.getElementById('landstand-ux-config');
  if (!configElement) return;

  let config = {};
  try { config = JSON.parse(configElement.textContent || '{}'); } catch (_) { return; }

  const sensitivePath = /\/(?:admin|betreiber|verwalten|abmelden|bestaetigen|doppelmeldung|passwort|stand-aktualisierung|stand-verifizieren\/[^/]+)(?:\/|$)/i;
  const enabled = config.enabled === true && !sensitivePath.test(location.pathname);
  if (!enabled) return;
  const pageType = typeof config.pageType === 'string' ? config.pageType : '';
  const schema = {
    'UX.Navigation': new Set(['main_navigation_click', 'mobile_navigation_open', 'cta_click']),
    'UX.Search': new Set(['search_started', 'results_auto_shown', 'zero_results', 'result_opened', 'filter_used', 'view_changed', 'detail_opened']),
    'UX.Map': new Set(['marker_opened', 'interaction', 'init_failed']),
    'UX.Detail': new Set(['contact_clicked', 'route_clicked', 'share_clicked', 'follow_clicked']),
    'UX.Offer': new Set(['download_clicked', 'label_generator_opened', 'faq_opened']),
    'UX.Visibility': new Set(['element_visible', 'element_clicked']),
    'UX.Scroll': new Set(['depth_25', 'depth_50', 'depth_75', 'depth_100']),
    'UX.Submission': new Set(['opened', 'started', 'validation_succeeded', 'submit_clicked', 'submitted', 'stand_created', 'upload_succeeded', 'validation_error', 'upload_failed']),
    'UX.Problem': new Set(['rapid_repeat_click', 'action_failed', 'feature_init_failed']),
  };
  const names = new Set([
    '', 'main_navigation', 'mobile_navigation', 'main_search', 'stand_list', 'search_filters',
    'submission_cta', 'map_marker', 'detail_contact', 'detail_route', 'detail_share', 'detail_follow',
    'faq', 'advertising_materials', 'label_generator', 'filter_eggs', 'filter_milk', 'filter_meat',
    'filter_honey', 'category_eggs', 'category_milk', 'category_meat', 'category_honey',
    'category_other', 'radius_filter', 'sale_type_filter', 'open_now', 'organic', 'list', 'map',
    'submission_form', 'address_selection', 'required_fields', 'images', 'contact_details',
    'offer_details', 'server_validation', 'search_api'
  ]);
  const clickBindings = {
    navigation_main: ['UX.Navigation', 'main_navigation_click', 'main_navigation'],
    navigation_mobile: ['UX.Navigation', 'mobile_navigation_open', 'mobile_navigation'],
    submission_cta: ['UX.Navigation', 'cta_click', 'submission_cta'],
    detail_contact: ['UX.Detail', 'contact_clicked', 'detail_contact'],
    detail_route: ['UX.Detail', 'route_clicked', 'detail_route'],
    detail_share: ['UX.Detail', 'share_clicked', 'detail_share'],
    detail_follow: ['UX.Detail', 'follow_clicked', 'detail_follow'],
    advertising_materials: ['UX.Offer', 'download_clicked', 'advertising_materials'],
    label_generator: ['UX.Offer', 'label_generator_opened', 'label_generator'],
    faq: ['UX.Offer', 'faq_opened', 'faq'],
  };
  const visibilityNames = new Set(['main_search', 'stand_list', 'submission_cta', 'map_marker', 'detail_contact', 'detail_route', 'detail_share', 'detail_follow', 'faq', 'advertising_materials', 'label_generator', 'filter_eggs', 'filter_milk', 'filter_meat', 'filter_honey']);
  const repeatEligible = new Set(['submission_cta', 'detail_contact', 'detail_route', 'detail_share', 'detail_follow', 'advertising_materials', 'label_generator']);
  const once = new Set();

  const analyticsAllowed = () => enabled && window.LandStandConsent?.get?.().analytics === true;
  const track = (category, action, name = '') => {
    if (!analyticsAllowed() || !schema[category]?.has(action) || !names.has(name)) return false;
    window._paq = window._paq || [];
    const event = ['trackEvent', category, action];
    if (name) event.push(name);
    window._paq.push(event);
    return true;
  };
  const trackOnce = (key, category, action, name = '') => {
    if (once.has(key) || !track(category, action, name)) return false;
    once.add(key);
    return true;
  };

  const mark = (selector, attribute, value) => document.querySelectorAll(selector).forEach(element => {
    if (!element.hasAttribute(attribute)) element.setAttribute(attribute, value);
  });
  mark('#kontakt', 'data-ux-visible', 'detail_contact');
  mark('#kontakt > summary', 'data-ux-click', 'detail_contact');
  mark('[data-share-panel]', 'data-ux-visible', 'detail_share');
  mark('[data-share-panel] [data-share-native], [data-share-panel] [data-share-service], [data-share-panel] [data-share-copy]', 'data-ux-click', 'detail_share');
  mark('#folgen', 'data-ux-visible', 'detail_follow');
  mark('#folgen button[type="submit"], a[href="#folgen"]', 'data-ux-click', 'detail_follow');
  mark('#stand-map-open, .mobile-route-schedule-item a', 'data-ux-click', 'detail_route');
  mark('#stand-map-open, .mobile-route-public', 'data-ux-visible', 'detail_route');
  mark('.materials-page', 'data-ux-visible', 'advertising_materials');
  mark('.materials-page a[download]', 'data-ux-click', 'advertising_materials');
  mark('a[href*="etiketten-generator"]', 'data-ux-click', 'label_generator');
  mark('a[href*="etiketten-generator"]', 'data-ux-visible', 'label_generator');
  mark('.faq-page', 'data-ux-visible', 'faq');
  mark('a[href="/fragen-und-antworten"]', 'data-ux-click', 'faq');

  window.LandStandUX = Object.freeze({ track, trackOnce });
  window.addEventListener('landstand:ux', event => {
    const detail = event.detail || {};
    const category = String(detail.category || '');
    const action = String(detail.action || '');
    const name = String(detail.name || '');
    const dedupe = action === 'results_auto_shown' || (category === 'UX.Visibility' && action === 'element_visible');
    if (dedupe) trackOnce(`external-${category}-${action}-${name}`, category, action, name);
    else track(category, action, name);
  });

  const recordPageContext = () => {
    if (pageType === 'submission-form') trackOnce('submission-opened', 'UX.Submission', 'opened', 'submission_form');
    if (pageType === 'stand-detail') trackOnce('detail-opened', 'UX.Search', 'detail_opened');
    if (config.submissionReceived === true) trackOnce('submission-received', 'UX.Submission', 'submitted', 'submission_form');
    if (pageType === 'submission-success' && config.submissionCreated === true) trackOnce('submission-created', 'UX.Submission', 'stand_created', 'submission_form');
    if (pageType === 'submission-success' && config.submissionUploadSucceeded === true) trackOnce('submission-uploaded', 'UX.Submission', 'upload_succeeded', 'images');
    if (config.submissionUploadFailed === true) trackOnce('submission-upload-failed', 'UX.Submission', 'upload_failed', 'images');
    const areas = Array.isArray(config.submissionValidationAreas) ? config.submissionValidationAreas : [];
    areas.forEach(area => trackOnce(`server-validation-${area}`, 'UX.Submission', 'validation_error', String(area)));
  };

  const rapid = new WeakMap();
  document.querySelectorAll('[data-ux-click]').forEach(element => {
    const bindingName = element.dataset.uxClick || '';
    const binding = clickBindings[bindingName];
    if (!binding) return;
    element.addEventListener('click', () => {
      if (!analyticsAllowed()) return;
      track(...binding);
      const name = binding[2];
      if (visibilityNames.has(name)) track('UX.Visibility', 'element_clicked', name);
      if (!repeatEligible.has(name)) return;
      const now = Date.now();
      const recent = (rapid.get(element) || []).filter(time => now - time < 1200);
      recent.push(now);
      rapid.set(element, recent);
      if (recent.length >= 3) trackOnce(`rapid-${name}`, 'UX.Problem', 'rapid_repeat_click', name);
    });
  });

  const submission = document.querySelector('#submission-form');
  if (submission) {
    const start = () => trackOnce('submission-started', 'UX.Submission', 'started', 'submission_form');
    submission.addEventListener('input', start, { capture: true });
    submission.addEventListener('change', start, { capture: true });
    submission.addEventListener('invalid', event => {
      const field = String(event.target?.name || '');
      const area = /latitude|longitude|street|house_number|postal_code|locality|location|route_stops/.test(field) ? 'address_selection'
        : /photo|wero_qr/.test(field) ? 'images'
        : /email|phone|first_name|last_name|website|social|operator|co_operator/.test(field) ? 'contact_details'
        : /categories|offer|description|sale_type|provider|paypal|wero/.test(field) ? 'offer_details'
        : 'required_fields';
      track('UX.Submission', 'validation_error', area);
    }, true);
  }

  const recordVisibleElement = element => {
    const name = String(element.dataset.uxVisible || '');
    if (!visibilityNames.has(name)) return false;
    return trackOnce(`visible-${name}`, 'UX.Visibility', 'element_visible', name);
  };
  let observer = null;
  const visibleElements = [...document.querySelectorAll('[data-ux-visible]')];
  if ('IntersectionObserver' in window) {
    observer = new IntersectionObserver(entries => entries.forEach(entry => {
      if (!entry.isIntersecting || entry.intersectionRatio < 0.5) return;
      if (recordVisibleElement(entry.target)) observer.unobserve(entry.target);
    }), { threshold: 0.5 });
    visibleElements.forEach(element => observer.observe(element));
  }
  const currentElements=()=>[...visibleElements,...document.querySelectorAll('#map .map-marker[data-ux-visible]')];
  window.addEventListener('landstand:markers-rendered',()=>{
    if(once.has('visible-map_marker'))return;
    document.querySelectorAll('#map .map-marker[data-ux-visible]').forEach(el=>observer?.observe(el));
  });
  const scanVisible = () => currentElements().forEach(element => {
    const rect = element.getBoundingClientRect?.();
    if (!rect || rect.width <= 0 || rect.height <= 0 || rect.bottom <= 0 || rect.top >= window.innerHeight || rect.right <= 0 || rect.left >= window.innerWidth) return;
    if (recordVisibleElement(element)) observer?.unobserve(element);
  });

  const scrollDepths = [25, 50, 75, 100];
  const recordScroll = () => {
    const maximum = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
    const percentage = Math.min(100, Math.round((window.scrollY / maximum) * 100));
    scrollDepths.forEach(depth => {
      if (percentage >= depth) trackOnce(`scroll-${pageType}-${depth}`, 'UX.Scroll', `depth_${depth}`);
    });
  };
  window.addEventListener('scroll', recordScroll, { passive: true });

  recordPageContext();
  scanVisible();
  recordScroll();
  window.addEventListener('landstand:consentchange', event => {
    if (event.detail?.analytics !== true) return;
    recordPageContext();
    scanVisible();
    recordScroll();
  });
})();
