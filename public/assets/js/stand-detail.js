(() => {
    function openTarget(hash) {
        if (!['#stand-review-form', '#erfahrungen', '#folgen'].includes(hash)) return;
        const target = document.querySelector(hash);
        const disclosure = target?.closest('details');
        if (!disclosure) return;
        disclosure.open = true;
        requestAnimationFrame(() => {
            const header = document.querySelector('.site-header');
            const offset = (header?.getBoundingClientRect().height || 0) + 16;
            window.scrollTo({top: target.getBoundingClientRect().top + window.scrollY - offset, behavior: 'instant'});
        });
    }

    document.addEventListener('click', event => {
        const link = event.target.closest('a[href^="#"]');
        if (link) openTarget(link.getAttribute('href'));
    });
    window.addEventListener('hashchange', () => openTarget(location.hash));
    openTarget(location.hash);
})();
