(() => {
  const copyButton = document.querySelector('[data-copy-admin-invitation]');
  if (copyButton) {
    const input = document.getElementById(copyButton.dataset.copyTarget || '');
    const status = document.querySelector('[data-copy-admin-invitation-status]');
    copyButton.addEventListener('click', async () => {
      if (!input) return;
      try {
        await navigator.clipboard.writeText(input.value);
        copyButton.textContent = 'Link kopiert';
        if (status) status.textContent = 'Der Einladungslink wurde in die Zwischenablage kopiert.';
      } catch (_) {
        input.focus();
        input.select();
        if (status) status.textContent = 'Der Link ist markiert. Bitte kopiere ihn mit Strg+C.';
      }
    });
  }

  document.querySelectorAll('[data-delete-administrator]').forEach((button) => {
    button.addEventListener('click', (event) => {
      if (!window.confirm('Diesen zusätzlichen Administrationszugang endgültig löschen?')) event.preventDefault();
    });
  });
})();
