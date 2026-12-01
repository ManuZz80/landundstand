(() => {
    'use strict';

    const list = document.querySelector('.platform-news-list');
    if (!list) return;

    const cards = Array.from(list.children);
    const compact = window.matchMedia('(max-width: 700px)');
    let columns = [];

    const restoreList = () => {
        list.classList.remove('is-masonry');
        list.replaceChildren(...cards);
        columns = [];
    };

    const arrange = () => {
        if (compact.matches) {
            restoreList();
            return;
        }

        const left = document.createElement('div');
        const right = document.createElement('div');
        columns = [left, right];
        columns.forEach((column) => {
            column.className = 'platform-news-column';
            column.setAttribute('role', 'presentation');
        });

        cards.forEach((card, index) => columns[index % 2].append(card));
        list.replaceChildren(...columns);
        list.classList.add('is-masonry');
    };

    arrange();
    compact.addEventListener('change', arrange);
})();
