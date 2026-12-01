(() => {
  'use strict';

  document.querySelectorAll('[data-reason-select]').forEach(select => {
    const form = select.closest('form');
    const customField = form?.querySelector('[data-reason-custom]');
    const customInput = customField?.querySelector('textarea, input');
    if (!customField || !customInput) return;

    const update = () => {
      const usesCustomReason = select.value === 'custom';
      customField.hidden = !usesCustomReason;
      customInput.required = usesCustomReason;
      if (!usesCustomReason) customInput.value = '';
    };

    select.addEventListener('change', update);
    update();
  });

  const reviewReasonOptions = {
    review: [
      ['review_publishable', 'Inhalt geprüft – Bewertung kann veröffentlicht werden.'],
      ['review_critical_but_fair', 'Sachliche Kritik – kein Ablehnungsgrund.'],
      ['review_unlawful_or_offensive', 'Rechtswidriger, beleidigender oder unangemessener Inhalt.'],
      ['review_personal_data', 'Personenbezogene Daten oder Datenschutzproblem.'],
      ['review_unrelated', 'Kein erkennbarer Bezug zum bewerteten Stand.'],
      ['review_insufficient', 'Erfahrungsbericht ist nicht ausreichend prüfbar.'],
    ],
    review_report: [
      ['report_no_violation', 'Meldung geprüft – keine Regelverletzung festgestellt.'],
      ['report_fair_criticism', 'Sachliche Kritik ist zulässig und bleibt veröffentlicht.'],
      ['report_violation_confirmed', 'Regelverletzung bestätigt und weitere Maßnahme dokumentiert.'],
      ['report_privacy_reviewed', 'Datenschutzhinweis geprüft und abschließend bearbeitet.'],
      ['report_not_verifiable', 'Beanstandung anhand der Angaben nicht nachvollziehbar.'],
    ],
  };


  document.querySelectorAll('form[action^="/admin/bewertungen/"] input[name="reason"]').forEach(input => {
    const form = input.closest('form');
    const context = form?.action.includes('/meldungen/') ? 'review_report' : 'review';
    const select = document.createElement('select');
    select.name = 'reason_choice';
    select.required = true;
    select.append(new Option('Bitte auswählen', ''));
    reviewReasonOptions[context].forEach(([value, label]) => select.append(new Option(label, value)));
    select.append(new Option('Sonstiges – eigene Begründung', 'custom'));

    const customField = document.createElement('label');
    customField.hidden = true;
    customField.append('Eigene Begründung');
    const customInput = document.createElement('textarea');
    customInput.name = 'reason_custom';
    customInput.maxLength = 500;
    customInput.rows = 3;
    customInput.placeholder = 'Prüfentscheidung kurz und nachvollziehbar begründen';
    customField.append(customInput);
    input.replaceWith(select);
    select.closest('label')?.after(customField);

    const update = () => {
      const isCustom = select.value === 'custom';
      customField.hidden = !isCustom;
      customInput.required = isCustom;
      if (!isCustom) customInput.value = '';
    };
    select.addEventListener('change', update);
    update();
  });

  const photoDialog = document.querySelector('[data-photo-dialog]');
  const dialogImage = photoDialog?.querySelector('img');
  document.querySelectorAll('[data-photo-dialog-src]').forEach(button => {
    button.addEventListener('click', event => {
      if (!photoDialog || !dialogImage || typeof photoDialog.showModal !== 'function') return;
      event.preventDefault();
      dialogImage.src = button.dataset.photoDialogSrc || '';
      dialogImage.alt = button.dataset.photoDialogAlt || 'Standfoto';
      photoDialog.showModal();
    });
  });
  photoDialog?.querySelector('[data-photo-dialog-close]')?.addEventListener('click', () => photoDialog.close());
  photoDialog?.addEventListener('click', event => {
    if (event.target === photoDialog) photoDialog.close();
  });
})();

document.querySelectorAll('[data-review-delete]').forEach(form => {
  form.addEventListener('submit', event => {
    if (!window.confirm('Diese abgelehnte Bewertung endgültig löschen?')) event.preventDefault();
  });
});
