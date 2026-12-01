(() => {
    const menus = [...document.querySelectorAll('[data-home-social-menu]')];
    const mapTarget = document.querySelector('#stand-karte');
    const mapHeading = document.querySelector('#results-heading');

    menus.forEach(menu => {
        menu.addEventListener('toggle', () => {
            if (!menu.open) return;
            menus.forEach(other => {
                if (other !== menu) other.open = false;
            });
            requestAnimationFrame(() => menu.querySelector('a, button')?.focus({preventScroll: true}));
        });
    });

    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape') return;
        const openMenu = menus.find(menu => menu.open);
        if (!openMenu) return;
        openMenu.open = false;
        openMenu.querySelector('summary')?.focus();
    });

    document.addEventListener('click', event => {
        menus.forEach(menu => {
            if (menu.open && !menu.contains(event.target)) menu.open = false;
        });
    });

    function focusMap(updateHistory = false) {
        if (!mapTarget || !mapHeading) return;
        const headerHeight = document.querySelector('.site-header')?.getBoundingClientRect().height || 0;
        const top = mapTarget.getBoundingClientRect().top + window.scrollY - headerHeight - 12;
        mapHeading.focus({preventScroll: true});
        window.scrollTo({
            top,
            behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
        });
        if (updateHistory && location.hash !== '#stand-karte') history.pushState(null, '', '#stand-karte');
    }

    document.querySelector('.home-map-jump')?.addEventListener('click', event => {
        event.preventDefault();
        focusMap(true);
    });

    if (location.hash === '#stand-karte') requestAnimationFrame(() => focusMap(false));
})();
