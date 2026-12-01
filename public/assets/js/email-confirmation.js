(() => {
    const message = 'Die E-Mail-Adressen stimmen nicht überein.';

    document.querySelectorAll('[data-email-manual]').forEach((input) => {
        ['copy', 'cut', 'paste', 'drop'].forEach((eventName) => {
            input.addEventListener(eventName, (event) => event.preventDefault());
        });
        input.addEventListener('beforeinput', (event) => {
            if (event.inputType === 'insertFromPaste' || event.inputType === 'insertFromDrop') {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('[data-email-confirmation]').forEach((confirmation) => {
        const source = confirmation.form?.elements.namedItem(confirmation.dataset.emailConfirmation);
        if (!(source instanceof HTMLInputElement)) return;

        const validate = () => {
            const email = source.value.trim().toLocaleLowerCase('de-DE');
            const repeated = confirmation.value.trim().toLocaleLowerCase('de-DE');
            confirmation.setCustomValidity(email === repeated ? '' : message);
        };

        source.addEventListener('input', validate);
        confirmation.addEventListener('input', validate);
        confirmation.form?.addEventListener('submit', validate);
    });
})();
