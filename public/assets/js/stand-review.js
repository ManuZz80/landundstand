(() => {
  const form = document.querySelector('#stand-review-form');
  if (!form || !window.fetch || !window.FormData) return;

  const button = form.querySelector('button[type="submit"]');
  if (!button) return;
  const buttonLabel = button.textContent;
  let status = null;

  function showStatus(message, error = false) {
    if (!status) {
      status = document.createElement('div');
      status.setAttribute('role', 'status');
      status.setAttribute('aria-live', 'polite');
      form.prepend(status);
    }
    status.className = `status-message${error ? ' error' : ''}`;
    status.textContent = message;
  }

  function resetTurnstile() {
    const widget = form.querySelector('.cf-turnstile');
    if (widget && window.turnstile?.reset) window.turnstile.reset(widget);
  }

  form.addEventListener('submit', async event => {
    if (!form.reportValidity()) return;
    event.preventDefault();
    button.disabled = true;
    button.textContent = 'Bewertung wird gesendet …';
    form.setAttribute('aria-busy', 'true');
    showStatus('Deine Bewertung wird sicher übermittelt. Du kannst auf dieser Seite bleiben.');

    try {
      const response = await fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        headers: {'Accept': 'application/json'},
        credentials: 'same-origin',
      });
      const payload = await response.json();
      if (!response.ok || payload.ok !== true) throw new Error(payload.message || 'Die Bewertung konnte gerade nicht gespeichert werden.');
      form.reset();
      form.querySelectorAll('fieldset, label, .turnstile-field, .button-row').forEach(element => { element.hidden = true; });
      showStatus(payload.message);
    } catch (error) {
      showStatus(error instanceof Error ? error.message : 'Die Bewertung konnte gerade nicht gespeichert werden.', true);
      button.disabled = false;
      button.textContent = buttonLabel;
      resetTurnstile();
    } finally {
      form.removeAttribute('aria-busy');
    }
  });
})();
