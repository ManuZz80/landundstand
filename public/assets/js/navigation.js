(() => {
  'use strict';
  document.addEventListener('click', event => {
    const returnLink = event.target.closest('[data-search-return]');
    if (!returnLink) return;
    try {
      const target = new URL(returnLink.href, location.href);
      if (target.origin === location.origin) {
        sessionStorage.setItem('landstand:explicit-search-return', `${target.pathname}${target.search}`);
      }
    } catch (_) {}
  });

  const toggle = document.querySelector('.nav-toggle');
  const menu = document.querySelector('#primary-navigation');
  if (toggle && menu) {
    const close = (returnFocus = false) => {
      menu.classList.remove('is-open');
      toggle.setAttribute('aria-expanded', 'false');
      if (returnFocus) toggle.focus();
    };
    toggle.addEventListener('click', () => {
      const open = toggle.getAttribute('aria-expanded') !== 'true';
      toggle.setAttribute('aria-expanded', String(open));
      menu.classList.toggle('is-open', open);
    });
    menu.addEventListener('click', event => {
      if (event.target.closest('a')) close();
    });
    document.addEventListener('keydown', event => {
      if (event.key === 'Escape' && menu.classList.contains('is-open')) close(true);
    });
    document.addEventListener('click', event => {
      if (menu.classList.contains('is-open') && !menu.contains(event.target) && !toggle.contains(event.target)) close();
    });
    window.matchMedia('(min-width: 1201px)').addEventListener('change', event => {
      if (event.matches) close();
    });
  }

  const sideRailHeader = document.querySelector('.has-auto-side-rails .site-header[google-side-rail-overlap="false"]');
  if (sideRailHeader) {
    const syncSideRailHeaderHeight = () => {
      const height = Math.ceil(sideRailHeader.getBoundingClientRect().height);
      if (height > 0) document.documentElement.style.setProperty('--auto-side-rail-header-height', `${height}px`);
    };
    syncSideRailHeaderHeight();
    if (typeof ResizeObserver === 'function') new ResizeObserver(syncSideRailHeaderHeight).observe(sideRailHeader);
  }

  const stored = sessionStorage.getItem('landstand:search-state');
  if (!stored) return;
  try {
    const state = JSON.parse(stored);
    if (!state || typeof state.url !== 'string' || !state.url.startsWith('/')) return;
    document.querySelectorAll('[data-search-return]').forEach(link => {
      if (link.getAttribute('href') === '/') link.setAttribute('href', state.url);
    });
  } catch (_) {
    sessionStorage.removeItem('landstand:search-state');
  }
})();
