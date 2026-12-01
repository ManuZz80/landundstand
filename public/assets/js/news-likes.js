'use strict';

document.querySelectorAll('[data-news-like-form]').forEach((form) => {
    const button = form.querySelector('[data-news-like-button]');
    const heart = form.querySelector('[data-news-like-heart]');
    const counter = form.querySelector('[data-news-like-count]');
    const feedback = form.querySelector('[data-news-like-feedback]');
    if (!(button instanceof HTMLButtonElement) || !heart || !counter || !feedback) return;

    const render = (liked, count) => {
        const safeCount = Math.max(0, Number.parseInt(String(count), 10) || 0);
        button.setAttribute('aria-pressed', liked ? 'true' : 'false');
        button.classList.toggle('is-liked', liked);
        button.setAttribute('aria-label', `${liked ? 'Like entfernen' : 'Neuigkeit liken'}. ${safeCount} ${safeCount === 1 ? 'Like' : 'Likes'}`);
        heart.textContent = liked ? '♥' : '♡';
        counter.textContent = String(safeCount);
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (button.getAttribute('aria-busy') === 'true') return;
        button.setAttribute('aria-busy', 'true');
        feedback.textContent = '';
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new URLSearchParams(new FormData(form)),
                credentials: 'same-origin',
                headers: {'Accept': 'application/json'},
            });
            const payload = await response.json();
            if (!response.ok || payload.ok !== true) throw new Error(payload.message || 'Der Like konnte nicht gespeichert werden.');
            render(payload.liked === true, payload.count);
        } catch (error) {
            feedback.textContent = error instanceof Error ? error.message : 'Der Like konnte nicht gespeichert werden.';
        } finally {
            button.removeAttribute('aria-busy');
        }
    });
});
