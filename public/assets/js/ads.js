(() => {
  'use strict';
  const columns = [...document.querySelectorAll('[data-ad-column]')];
  let advertisingAllowed = Boolean(window.LandStandConsent?.get().advertising);
  const initialize = root => {
    if (!advertisingAllowed) return;
    root.querySelectorAll('.adsbygoogle').forEach(slot => {
      if (slot.dataset.lsAdsInitialized === '1') return;
      slot.dataset.lsAdsInitialized = '1';
      (window.adsbygoogle = window.adsbygoogle || []).push({});
    });
  };
  columns.filter(column => !column.dataset.adsDefer).forEach(initialize);
  window.addEventListener('landstand:consentchange', event => {
    advertisingAllowed = Boolean(event.detail?.advertising);
    if (advertisingAllowed) columns.filter(column => !column.hidden && !column.dataset.adsDefer).forEach(initialize);
  });
  window.addEventListener('landstand:results', event => {
    columns.filter(column => column.dataset.adsDefer === 'results').forEach(column => {
      const hasContent = Number(event.detail?.count || 0) > 0;
      column.hidden = !hasContent;
      if (hasContent) initialize(column);
    });
  });
})();
