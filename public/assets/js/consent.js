(() => {
  'use strict';

  const configElement = document.getElementById('landstand-consent-config');
  if (!configElement) return;

  let config;
  try {
    config = JSON.parse(configElement.textContent || '{}');
  } catch {
    return;
  }
  if (window.__landstandConsentControllerInitialized) return;
  window.__landstandConsentControllerInitialized = true;

  const googleCmpActive = Boolean(config.advertising && config.advertising.googleCmpActive);
  const consentAcceptLabels = [
    '🍪 Cookies? Na gut!',
    '🍪 Her mit den Keksen!',
    '🍪 Ich liebe Kekse!',
    '🍪 Kekse gehen immer!',
    '🍪 Die Keksdose darf bleiben!',
    '🍪 Ein Keks geht noch!',
    '🍪 Okay, überzeugt mich mit Keksen!',
    '🍪 Kekse? Immer her damit!',
    '🍪 Ohne Kekse? Ohne mich!',
    '🍪 Ich nehm die ganze Keksdose!',
    '🍪 Ja, ich bin ein Krümelmonster!',
    '🍪 Kekse sind meine Schwäche!',
    '🍪 Einmal Kekse für alle, bitte!',
    '🍪 Ich sag Ja zur Keksdose!',
    '🍪 Na los, füttert das Krümelmonster!',
  ];
  const consentEssentialLabels = [
    'Nur die nötigen Kekse',
    'Nur ein Krümel, bitte!',
    'Kekse? Nur das Nötigste!',
    'Die Pflichtkekse reichen',
    'Nur die Grundversorgung 🍪',
    'Keksdiät – nur das Nötigste',
    'Nur die unvermeidbaren Krümel',
    'Heute nur Pflichtkekse',
    'Die kleine Keksration reicht',
    'Ohne Extra-Kekse, bitte!',
    'Nur Kekse, die sein müssen',
    'Extras? Nein, danke! 🍪',
    'Nur die Kekse fürs Nötigste',
    'Keine Kekse extra, danke!',
    'Nur die notwendigen Krümel',
  ];
  const consentSettingsLabels = [
    'Ich such mir Kekse aus',
    'Ich stelle meine Keksdose zusammen',
    'Ich bin wählerisch bei Keksen',
    'Ich entscheide, was in die Dose kommt',
    'Meine Kekse, meine Regeln!',
    'Ich mixe meine Kekse selbst',
    'Ich bestimme die Keksmischung',
    'Ich nehme die Keks-Auswahl',
    'Ich stelle mein Keksmenü zusammen',
    'Ich wähle meine Lieblingskekse',
    'Ich sortiere die Keksdose',
    'Ich will meine Kekse selbst wählen',
    'Ich entscheide über die Extras',
    'Ich stelle meinen Keksteller zusammen',
    'Ich habe eigene Kekswünsche',
  ];
  const randomConsentIndex = (length) => {
    if (window.crypto && typeof window.crypto.getRandomValues === 'function') {
      const randomValue = new Uint32Array(1);
      window.crypto.getRandomValues(randomValue);
      return randomValue[0] % length;
    }
    return Math.floor(Math.random() * length);
  };
  const setConsentLabel = (selector, label) => {
    document.querySelectorAll(selector).forEach(button => {
      if (typeof button.querySelector !== 'function') return;
      const humorLabel = button.querySelector('[data-consent-humor]');
      if (humorLabel) humorLabel.textContent = label;
    });
  };
  if (!googleCmpActive) {
    const acceptIndex = randomConsentIndex(consentAcceptLabels.length);
    const essentialIndex = randomConsentIndex(consentEssentialLabels.length);
    const settingsIndex = randomConsentIndex(consentSettingsLabels.length);
    setConsentLabel('[data-consent-all]', consentAcceptLabels[acceptIndex]);
    setConsentLabel('[data-consent-essential]', consentEssentialLabels[essentialIndex]);
    setConsentLabel('[data-consent-settings]', consentSettingsLabels[settingsIndex]);
  }
  const emptyChoice = () => ({ analytics: false, advertising: false, affiliate: false, googleCmpRequested: false });
  const analyticsAvailable = () => Boolean((config.analytics && config.analytics.enabled) || (config.googleAnalytics && config.googleAnalytics.enabled));
  const readChoice = () => {
    const prefix = config.cookieName + '=';
    const raw = document.cookie.split(';').map(value => value.trim()).find(value => value.startsWith(prefix));
    if (!raw) return null;
    const parts = decodeURIComponent(raw.slice(prefix.length)).split('|');
    if (parts[0] !== 'v' + config.version) return null;
    return {
      analytics: parts.includes('analytics=1') && analyticsAvailable(),
      advertising: parts.includes('advertising=1') && Boolean(config.advertising && config.advertising.enabled),
      affiliate: parts.includes('affiliate=1') && Boolean(config.advertising && config.advertising.affiliateEnabled),
      googleCmpRequested: false,
    };
  };
  const writeChoice = choice => {
    const value = 'v' + config.version
      + '|analytics=' + (choice.analytics ? '1' : '0')
      + '|advertising=' + (choice.advertising ? '1' : '0')
      + '|affiliate=' + (choice.affiliate ? '1' : '0');
    const secure = location.protocol === 'https:' ? '; Secure' : '';
    document.cookie = config.cookieName + '=' + encodeURIComponent(value) + '; Max-Age=' + (Number(config.maxAgeDays || 180) * 86400) + '; Path=/; SameSite=Lax' + secure;
  };

  window.dataLayer = window.dataLayer || [];
  window.gtag = window.gtag || function () { window.dataLayer.push(arguments); };
  if (!window.__landstandConsentDefaultsInitialized) {
    window.__landstandConsentDefaultsInitialized = true;
    window.gtag('consent', 'default', {
      ad_storage: 'denied',
      ad_user_data: 'denied',
      ad_personalization: 'denied',
      analytics_storage: 'denied',
      wait_for_update: 500,
    });
    window.gtag('set', 'ads_data_redaction', true);
  }
  if (googleCmpActive) window.gtag_enable_tcf_support = true;

  let matomoLoaded = false;
  let googleAnalyticsLoaded = false;
  let googleAnalyticsConfigured = false;
  let googleAnalyticsPageViewSent = false;
  let adsLoadState = 'idle';
  let googleCallbacksRegistered = false;
  let tcfListenerRegistered = false;
  let choice = googleCmpActive ? null : readChoice();
  const googleState = {
    apiReady: false,
    dataReady: false,
    modeReady: false,
    tcfValid: false,
    adsAllowed: false,
    analyticsModeAllowed: false,
    publisherAnalyticsAllowed: false,
    publisherAffiliateAllowed: false,
    analyticsAllowed: false,
    affiliateAllowed: false,
  };

  const banner = document.getElementById('consent-banner');
  const dialog = document.getElementById('consent-dialog');
  const desktopConsentLayout = window.matchMedia('(min-width: 761px)');
  const syncBannerActionOrder = () => {
    const actions = banner && banner.querySelector('.consent-actions');
    const acceptAll = actions && actions.querySelector('[data-consent-all]');
    const settings = actions && actions.querySelector('[data-consent-settings]');
    const essential = actions && actions.querySelector('[data-consent-essential]');
    if (!actions || !acceptAll || !settings || !essential) return;
    actions.append(...(desktopConsentLayout.matches
      ? [essential, settings, acceptAll]
      : [acceptAll, settings, essential]));
  };
  syncBannerActionOrder();
  if (typeof desktopConsentLayout.addEventListener === 'function') desktopConsentLayout.addEventListener('change', syncBannerActionOrder);
  else if (typeof desktopConsentLayout.addListener === 'function') desktopConsentLayout.addListener(syncBannerActionOrder);
  const analyticsToggle = document.getElementById('consent-analytics');
  const advertisingToggle = document.getElementById('consent-advertising');
  const affiliateToggle = document.getElementById('consent-affiliate');
  const googleStatus = document.getElementById('consent-google-status');
  const googleAnalyticsId = String(config.googleAnalytics && config.googleAnalytics.measurementId || '');
  const googleAnalyticsReady = Boolean(config.googleAnalytics && config.googleAnalytics.enabled && /^G-[A-Z0-9]+$/.test(googleAnalyticsId));
  const safeAnalyticsPath = () => location.pathname
    .replace(/^\/bestaetigen\/[^/]+$/, '/bestaetigen')
    .replace(/^\/doppelmeldung\/[^/]+$/, '/doppelmeldung')
    .replace(/^\/stand-aktualisierung\/bestaetigen\/[^/]+$/, '/stand-aktualisierung/bestaetigen')
    .replace(/^\/stand-verifizieren\/[^/]+$/, '/stand-verifizieren/zugang');
  const setGoogleStatus = message => { if (googleStatus) googleStatus.textContent = message; };
  const publicChoice = () => ({
    ...(choice || emptyChoice()),
    analytics: googleCmpActive ? googleState.analyticsAllowed : Boolean(choice && choice.analytics),
    advertising: googleCmpActive ? googleState.adsAllowed : Boolean(choice && choice.advertising),
    affiliate: googleCmpActive ? googleState.affiliateAllowed : Boolean(choice && choice.affiliate),
    googleCmpRequested: googleCmpActive,
    googleTcfReady: Boolean(googleState.tcfValid && googleState.modeReady),
  });
  const notifyChoice = () => window.dispatchEvent(new CustomEvent('landstand:consentchange', { detail: publicChoice() }));

  const deleteGoogleAnalyticsCookies = () => {
    const names = document.cookie.split(';').map(value => value.trim().split('=')[0]).filter(name => name === '_ga' || name === '_gid' || name === '_gat' || name.startsWith('_ga_'));
    const labels = location.hostname.split('.').filter(Boolean);
    const domains = [''];
    for (let index = 0; index < Math.max(1, labels.length - 1); index++) {
      const domain = labels.slice(index).join('.');
      domains.push(domain, '.' + domain);
    }
    [...new Set(names)].forEach(name => domains.forEach(domain => {
      document.cookie = name + '=; Max-Age=0; Path=/; SameSite=Lax' + (domain ? '; Domain=' + domain : '');
    }));
  };

  const loadGoogleAnalytics = () => {
    if (!googleAnalyticsReady) return;
    window['ga-disable-' + googleAnalyticsId] = false;
    if (!googleAnalyticsConfigured) {
      googleAnalyticsConfigured = true;
      const pagePath = safeAnalyticsPath();
      window.gtag('js', new Date());
      window.gtag('config', googleAnalyticsId, {
        send_page_view: false,
        allow_google_signals: false,
        allow_ad_personalization_signals: false,
        page_location: location.origin + pagePath,
        page_path: pagePath,
        page_referrer: '',
        page_title: 'Land & Stand',
      });
    }
    if (!googleAnalyticsPageViewSent) {
      googleAnalyticsPageViewSent = true;
      const pagePath = safeAnalyticsPath();
      window.gtag('event', 'page_view', {
        page_location: location.origin + pagePath,
        page_path: pagePath,
        page_referrer: '',
        page_title: 'Land & Stand',
      });
      const pageEvent = String(config.googleAnalytics.pageEvent || '');
      if (pageEvent === 'stand_view') window.gtag('event', pageEvent);
    }
    if (googleAnalyticsLoaded || document.querySelector('script[src^="https://www.googletagmanager.com/gtag/js"]')) return;
    googleAnalyticsLoaded = true;
    const script = document.createElement('script');
    script.async = true;
    script.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(googleAnalyticsId);
    script.dataset.landstandService = 'google-analytics';
    document.head.append(script);
  };

  const loadMatomo = () => {
    if (!config.analytics?.enabled) return;
    if (matomoLoaded) { window._paq.push(['setConsentGiven']); return; }
    matomoLoaded = true;
    window._paq = window._paq || [];
    window._paq.push(['requireConsent']);
    window._paq.push(['setConsentGiven']);
    window._paq.push(['setDoNotTrack', true]);
    window._paq.push(['setTrackerUrl', config.analytics.url + 'matomo.php']);
    window._paq.push(['setSiteId', String(config.analytics.siteId)]);
    const trackedUrl = new URL(location.origin + location.pathname);
    const campaign = new URLSearchParams(location.search).get('mtm_campaign');
    if (campaign && Array.isArray(config.analytics.campaigns) && config.analytics.campaigns.includes(campaign)) trackedUrl.searchParams.set('mtm_campaign', campaign);
    window._paq.push(['setCustomUrl', trackedUrl.toString()]);
    window._paq.push(['trackPageView']);
    window._paq.push(['enableLinkTracking']);
    const script = document.createElement('script');
    script.async = true;
    script.src = config.analytics.url + 'matomo.js';
    script.dataset.landstandService = 'matomo';
    document.head.append(script);
  };

  const syncGoogleChoice = () => {
    if (!googleCmpActive) return;
    googleState.analyticsAllowed = Boolean(googleState.modeReady && googleState.analyticsModeAllowed && googleState.publisherAnalyticsAllowed);
    googleState.affiliateAllowed = Boolean(googleState.tcfValid && googleState.publisherAffiliateAllowed);
    window.gtag('consent', 'update', { analytics_storage: googleState.analyticsAllowed ? 'granted' : 'denied' });
    if (googleState.analyticsAllowed) {
      loadMatomo();
      loadGoogleAnalytics();
    } else {
      if (window._paq) {
        window._paq.push(['forgetConsentGiven']);
        window._paq.push(['deleteCookies']);
      }
      if (googleAnalyticsReady) {
        window['ga-disable-' + googleAnalyticsId] = true;
        deleteGoogleAnalyticsCookies();
      }
    }
    notifyChoice();
  };

  const registerTcfListener = () => {
    if (tcfListenerRegistered || typeof window.__tcfapi !== 'function') return;
    tcfListenerRegistered = true;
    window.__tcfapi('addEventListener', 2, (tcData, success) => {
      if (!success || !tcData || !['tcloaded', 'cmpuishown', 'useractioncomplete'].includes(tcData.eventStatus)) return;
      const notApplicable = tcData.gdprApplies === false;
      const hasString = typeof tcData.tcString === 'string' && tcData.tcString.length > 0;
      googleState.tcfValid = notApplicable || hasString;
      if (tcData.eventStatus === 'tcloaded' || tcData.eventStatus === 'useractioncomplete') {
        const purposeOne = Boolean(tcData.purpose && tcData.purpose.consents && tcData.purpose.consents[1]);
        const googleVendor = Boolean(tcData.vendor && tcData.vendor.consents && tcData.vendor.consents[755]);
        const publisherConsents = tcData.publisher && tcData.publisher.consents ? tcData.publisher.consents : {};
        googleState.adsAllowed = notApplicable || (purposeOne && googleVendor);
        googleState.publisherAnalyticsAllowed = notApplicable || (Boolean(publisherConsents[1]) && Boolean(publisherConsents[8]));
        googleState.publisherAffiliateAllowed = notApplicable || (Boolean(publisherConsents[1]) && Boolean(publisherConsents[7]));
        googleState.dataReady = true;
        setGoogleStatus(googleState.adsAllowed ? 'Google-Werbeeinwilligung ist aktiv.' : 'Google-Werbeeinwilligung ist nicht erteilt.');
        syncGoogleChoice();
      }
    });
  };

  const registerGoogleCallbacks = () => {
    if (!googleCmpActive || googleCallbacksRegistered) return;
    googleCallbacksRegistered = true;
    window.googlefc = window.googlefc || {};
    window.googlefc.callbackQueue = window.googlefc.callbackQueue || [];
    window.googlefc.callbackQueue.push({ CONSENT_API_READY: () => {
      googleState.apiReady = true;
      registerTcfListener();
    } });
    window.googlefc.callbackQueue.push({ CONSENT_DATA_READY: () => {
      googleState.dataReady = true;
      registerTcfListener();
    } });
    window.googlefc.callbackQueue.push({ CONSENT_MODE_DATA_READY: () => {
      if (typeof window.googlefc.getGoogleConsentModeValues !== 'function') return;
      const values = window.googlefc.getGoogleConsentModeValues();
      googleState.modeReady = Boolean(values && ['adStoragePurposeConsentStatus', 'adUserDataPurposeConsentStatus', 'adPersonalizationPurposeConsentStatus', 'analyticsStoragePurposeConsentStatus'].every(key => [1, 2, 3, 4].includes(values[key])));
      googleState.analyticsModeAllowed = Boolean(values && [1, 3].includes(values.analyticsStoragePurposeConsentStatus));
      syncGoogleChoice();
    } });
  };

  const loadAdvertising = () => {
    if (adsLoadState !== 'idle' || !config.advertising || !config.advertising.enabled || !config.advertising.scriptUrl) return;
    registerGoogleCallbacks();
    const existing = document.querySelector('script[src^="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client="]');
    if (existing) {
      if (window.adsbygoogle) {
        adsLoadState = 'loaded';
        return;
      }
      adsLoadState = 'loading';
      existing.addEventListener('load', () => { adsLoadState = 'loaded'; }, { once: true });
      existing.addEventListener('error', () => {
        adsLoadState = 'idle';
        setGoogleStatus('Google-Werbeeinstellungen sind derzeit nicht erreichbar. Es wurde keine Werbeeinwilligung angenommen.');
        existing.remove();
      }, { once: true });
      return;
    }
    const script = document.createElement('script');
    script.async = true;
    script.crossOrigin = 'anonymous';
    script.src = config.advertising.scriptUrl;
    script.dataset.overlays = 'bottom';
    script.addEventListener('load', () => { adsLoadState = 'loaded'; }, { once: true });
    script.addEventListener('error', () => {
      adsLoadState = 'idle';
      setGoogleStatus('Google-Werbeeinstellungen sind derzeit nicht erreichbar. Es wurde keine Werbeeinwilligung angenommen.');
      script.remove();
    }, { once: true });
    adsLoadState = 'loading';
    setGoogleStatus('Google-Werbeeinstellungen werden geladen.');
    try {
      document.head.append(script);
    } catch {
      adsLoadState = 'idle';
      setGoogleStatus('Google-Werbeeinstellungen sind derzeit nicht erreichbar. Es wurde keine Werbeeinwilligung angenommen.');
      script.remove();
    }
  };

  const applyChoice = current => {
    window.gtag('consent', 'update', {
      analytics_storage: current.analytics ? 'granted' : 'denied',
      ad_storage: current.advertising ? 'granted' : 'denied',
      ad_user_data: current.advertising ? 'granted' : 'denied',
      ad_personalization: current.advertising ? 'granted' : 'denied',
    });
    if (current.analytics) {
      loadMatomo();
      loadGoogleAnalytics();
    } else if (window._paq) {
      window._paq.push(['forgetConsentGiven']);
      window._paq.push(['deleteCookies']);
    }
    if (!current.analytics && googleAnalyticsReady) {
      window['ga-disable-' + googleAnalyticsId] = true;
      deleteGoogleAnalyticsCookies();
    }
    if (current.advertising) loadAdvertising();
    notifyChoice();
  };

  const closeBanner = () => { if (banner) banner.hidden = true; };
  const openSettings = () => {
    const current = choice || emptyChoice();
    if (analyticsToggle) analyticsToggle.checked = current.analytics;
    if (advertisingToggle) advertisingToggle.checked = current.advertising;
    if (affiliateToggle) affiliateToggle.checked = current.affiliate;
    if (dialog && dialog.showModal) dialog.showModal();
    else if (dialog) dialog.setAttribute('open', '');
  };
  const closeSettings = () => {
    if (dialog && dialog.close) dialog.close();
    else if (dialog) dialog.removeAttribute('open');
  };
  const save = next => {
    choice = {
      analytics: Boolean(next.analytics && analyticsAvailable()),
      advertising: Boolean(next.advertising && config.advertising && config.advertising.enabled),
      affiliate: Boolean(next.affiliate && config.advertising && config.advertising.affiliateEnabled),
      googleCmpRequested: false,
    };
    writeChoice(choice);
    applyChoice(choice);
    closeBanner();
    closeSettings();
  };
  const activateGoogleCmp = () => {
    if (!googleCmpActive) return;
    registerGoogleCallbacks();
    loadAdvertising();
    const queueRevocationMessage = () => {
      if (typeof window.googlefc.showRevocationMessage !== 'function') return false;
      window.googlefc.callbackQueue.push(window.googlefc.showRevocationMessage);
      return true;
    };
    if (!queueRevocationMessage()) {
      window.googlefc.callbackQueue.push({ CONSENT_API_READY: queueRevocationMessage });
    }
    closeBanner();
    closeSettings();
  };

  registerGoogleCallbacks();
  document.querySelectorAll('[data-consent-open]').forEach(link => link.addEventListener('click', event => { event.preventDefault(); openSettings(); }));
  document.querySelectorAll('[data-consent-essential]').forEach(button => button.addEventListener('click', () => save({ analytics: false, advertising: false, affiliate: false, googleCmpRequested: Boolean(googleCmpActive && choice && choice.googleCmpRequested) })));
  document.querySelectorAll('[data-consent-all]').forEach(button => button.addEventListener('click', () => save({ analytics: true, advertising: googleCmpActive ? false : true, affiliate: googleCmpActive ? Boolean(choice && choice.affiliate) : Boolean(config.advertising && config.advertising.affiliateEnabled), googleCmpRequested: Boolean(googleCmpActive && choice && choice.googleCmpRequested) })));
  document.querySelectorAll('[data-consent-settings]').forEach(button => button.addEventListener('click', openSettings));
  document.querySelectorAll('[data-consent-close]').forEach(button => button.addEventListener('click', closeSettings));
  document.querySelectorAll('[data-consent-save]').forEach(button => button.addEventListener('click', () => save({ analytics: Boolean(analyticsToggle && analyticsToggle.checked), advertising: googleCmpActive ? false : Boolean(advertisingToggle && advertisingToggle.checked), affiliate: googleCmpActive ? Boolean(affiliateToggle && affiliateToggle.checked) : Boolean(advertisingToggle && advertisingToggle.checked && config.advertising && config.advertising.affiliateEnabled), googleCmpRequested: Boolean(googleCmpActive && choice && choice.googleCmpRequested) })));
  document.querySelectorAll('[data-consent-google]').forEach(button => button.addEventListener('click', event => { event.preventDefault(); activateGoogleCmp(); }));

  window.LandStandConsent = { get: publicChoice, open: openSettings, openGoogle: activateGoogleCmp };
  if (googleCmpActive) loadAdvertising();
  else if (choice) applyChoice(choice);
  else if (banner) banner.hidden = false;
  const fallbackUrl = new URL(location.href);
  if (googleCmpActive && fallbackUrl.searchParams.get('google-consent') === 'open') {
    fallbackUrl.searchParams.delete('google-consent');
    const cleanUrl = fallbackUrl.pathname + fallbackUrl.search + fallbackUrl.hash;
    if (window.history && typeof window.history.replaceState === 'function') window.history.replaceState(window.history.state, '', cleanUrl);
    activateGoogleCmp();
  }
})();
