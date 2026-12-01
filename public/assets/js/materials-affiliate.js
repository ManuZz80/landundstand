(() => {
  const links = Array.from(document.querySelectorAll('[data-print-affiliate-link]'));
  if (!links.length) return;

  const applyConsent = (choice) => {
    const affiliateAllowed = Boolean(choice && choice.affiliate);
    links.forEach((link) => {
      link.href = affiliateAllowed ? link.dataset.affiliateUrl : link.dataset.directUrl;
      link.dataset.linkMode = affiliateAllowed ? 'affiliate' : 'direct';
    });
  };

  document.querySelector('[data-round-sticker-print-link]')?.addEventListener('click', () => {
    const download = document.createElement('a');
    download.href = document.querySelector('[data-round-sticker-print-link]').dataset.downloadUrl;
    download.download = 'Land-und-Stand-Aufkleber-rund-100mm.pdf';
    download.hidden = true;
    document.body.append(download);
    download.click();
    download.remove();
  });

  applyConsent(window.LandStandConsent?.get?.() || { affiliate: false });
  window.addEventListener('landstand:consentchange', (event) => applyConsent(event.detail));
})();
