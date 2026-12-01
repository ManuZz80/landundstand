(() => {
    const fields = [...document.querySelectorAll('[data-turnstile-lazy]')];
    if (!fields.length) return;

    let scriptPromise;

    const loadTurnstile = () => {
        if (window.turnstile) return Promise.resolve(window.turnstile);
        if (scriptPromise) return scriptPromise;

        scriptPromise = new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
            script.async = true;
            script.defer = true;
            script.onload = () => window.turnstile ? resolve(window.turnstile) : reject(new Error('Turnstile ist nicht verfügbar.'));
            script.onerror = () => reject(new Error('Turnstile konnte nicht geladen werden.'));
            document.head.append(script);
        });

        return scriptPromise;
    };

    fields.forEach((field) => {
        const button = field.querySelector('[data-turnstile-start]');
        const status = field.querySelector('[data-turnstile-status]');
        const container = field.querySelector('[data-turnstile-container]');
        const brand = field.querySelector('[data-turnstile-brand]');
        const form = field.closest('form');
        let started = false;
        let verified = false;
        let turnstileApi = null;
        let widgetId = null;

        const setRetry = (message) => {
            if (turnstileApi && widgetId !== null) {
                try {
                    turnstileApi.remove(widgetId);
                } catch (error) {
                    container.replaceChildren();
                }
                widgetId = null;
            }
            container.hidden = true;
            if (brand) brand.hidden = false;
            verified = false;
            started = false;
            status.textContent = message;
            button.disabled = false;
            button.hidden = false;
        };

        button.addEventListener('click', async () => {
            if (started) return;
            started = true;
            button.disabled = true;
            status.textContent = 'Sicherheitsprüfung wird geladen …';

            try {
                turnstileApi = await loadTurnstile();
                container.hidden = false;
                if (brand) brand.hidden = true;
                button.hidden = true;
                widgetId = turnstileApi.render(container, {
                    sitekey: field.dataset.sitekey,
                    action: field.dataset.action,
                    language: 'de',
                    theme: 'light',
                    size: 'flexible',
                    appearance: 'execute',
                    execution: 'execute',
                    callback: () => {
                        verified = true;
                        status.textContent = 'Sicherheitsprüfung abgeschlossen.';
                    },
                    'expired-callback': () => setRetry('Die Prüfung ist abgelaufen. Bitte erneut bestätigen.'),
                    'error-callback': () => setRetry('Die Prüfung konnte nicht abgeschlossen werden. Bitte erneut versuchen.'),
                    'timeout-callback': () => setRetry('Die Prüfung hat zu lange gedauert. Bitte erneut versuchen.')
                });
                status.textContent = 'Sicherheitsprüfung läuft …';
                turnstileApi.execute(container);
            } catch (error) {
                container.hidden = true;
                setRetry('Cloudflare konnte nicht geladen werden. Bitte erneut versuchen.');
            }
        });

        form?.addEventListener('submit', (event) => {
            if (verified) return;
            event.preventDefault();
            status.textContent = started
                ? 'Bitte schließe zuerst die Sicherheitsprüfung ab.'
                : 'Bitte starte zuerst die Sicherheitsprüfung mit „Kurz bestätigen“.';
            if (!started) button.focus();
        });
    });
})();
