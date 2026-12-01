(() => {
  'use strict';
  const form = document.querySelector('#stand-report-form');
  if (!form) return;
  const type = form.querySelector('#report-type');
  const fields = form.querySelector('#deletion-proof-fields');
  const generalEmail = form.elements.email;
  const sync = () => {
    const deletion = type.value === 'deletion';
    fields.hidden = !deletion;
    fields.querySelectorAll('input').forEach(input => input.disabled = !deletion);
    fields.querySelectorAll('[data-deletion-required]').forEach(input => input.required = deletion);
    generalEmail.disabled = deletion;
  };
  type.addEventListener('change', sync);
  sync();
})();
