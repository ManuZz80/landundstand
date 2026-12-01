(() => {
  'use strict';

  const eggCategory = document.querySelector('[data-category-slug="eier"]');
  const eggConfirmation = document.querySelector('#operator-egg-confirmation');
  if (eggCategory && eggConfirmation) {
    const initiallySelected = eggCategory.checked;
    const syncEggConfirmation = () => {
      eggConfirmation.hidden = !eggCategory.checked || initiallySelected;
      const confirmationInput = eggConfirmation.querySelector('input[name="egg_rules_confirmed"]');
      if (confirmationInput) confirmationInput.required = !eggConfirmation.hidden;
    };
    eggCategory.addEventListener('change', syncEggConfirmation);
    syncEggConfirmation();
  }

  const collapsibleSections = [
    { selector: '#standstatus', eyebrow: 'Betriebsstatus', preview: 'Lege fest, ob dein Stand regulär geöffnet oder vorübergehend geschlossen ist.' },
    { selector: '#operator-master-data', eyebrow: 'Stammdaten', title: 'Adresse, Position und Betreiberdaten', preview: 'Sieh deine hinterlegten Betreiber- und Standortdaten ein oder reiche Änderungen zur Prüfung ein.' },
    { selector: '#verkaufstermine', eyebrow: 'Verkaufszeiten', title: 'Tour und Verkaufstermine', preview: 'Verwalte regelmäßige Stopps, Marktzeiten und einzelne Ausfälle.' },
    { selector: '#veranstaltungen', eyebrow: 'Hofladen-Kalender', title: 'Kommende Veranstaltungen', preview: 'Plane und verwalte die nächsten Veranstaltungen an deinem Hofladen.' },
    { selector: '.operator-newsletter-notice', eyebrow: 'Neuigkeiten für Betreiber', title: 'Über Plattformänderungen informiert bleiben', preview: 'Entscheide einmalig, ob du gelegentliche Hinweise zu neuen Funktionen erhalten möchtest.' },
    { selector: '#betreiber-newsletter', eyebrow: 'Newsletter', title: 'Betreiber-Newsletter', preview: 'Verwalte deine freiwillige Einwilligung für Informationen zu neuen Werkzeugen und Verbesserungen.' },
    { selector: '#standinformationen', eyebrow: 'Verkaufsstelle und Angebot', title: 'Standinformationen bearbeiten', preview: 'Pflege Produkte, Angebot, Öffnungszeiten, Beschreibung und Verkaufsmerkmale.' },
    { selector: '#bio-zertifizierung', eyebrow: 'Freiwillige Selbstauskunft', title: 'Bio-Zertifizierung angeben', preview: 'Pflege die Bio-Angaben, die du eigenverantwortlich veröffentlichen möchtest.' },
    { selector: '#saisonprodukte', eyebrow: 'Standsuche', title: 'Saisonprodukte für die Standsuche', preview: 'Ordne deinem Stand die passenden saisonalen Erzeugnisse zu.' },
    { selector: '#neuigkeiten-archiv', eyebrow: 'Archiv', title: 'Neuigkeiten-Archiv', preview: 'Reaktiviere entfernte oder automatisch abgelaufene Meldungen.' },
    { selector: '#bilder', eyebrow: 'Standfotos', title: 'Bilder verwalten', preview: 'Lade Standbilder hoch, bestimme das Hauptbild und ändere die Reihenfolge.' },
    { selector: '#zahlungen', eyebrow: 'Kasse des Vertrauens', title: 'PayPal und Wero', preview: 'Richte Zahlungsarten ein und erstelle passende Schilder für deinen Verkaufsstand.' },
    { selector: '#stand-qr', eyebrow: 'Stand teilen', title: 'QR-Code und Website-Einbindung', preview: 'Lade deinen Stand-QR-Code herunter oder binde ihn auf deiner Website ein.' },
    { selector: '#gemeinsam', eyebrow: 'Gemeinsame Verwaltung', title: 'Gemeinsam den Stand verwalten', preview: 'Lade bis zu vier Mitbetreiber ein und verwalte ihre eigenen Zugänge.' },
    { selector: '#massenimport', eyebrow: 'Mehrere Standorte', title: 'Weitere Stände gesammelt einreichen', preview: 'Reiche mehrere Verkaufsstellen per Datei oder einen weiteren Stand über das Meldeformular ein.' },
  ];

  document.querySelectorAll('.operator-dashboard > .panel').forEach(card => card.classList.add('dashboard-card'));

  const standStatus = document.querySelector('#standstatus');
  const masterData = document.querySelector('#operator-master-data');
  if (standStatus && masterData) masterData.before(standStatus);

  const standInformation = document.querySelector('#standinformationen');
  const seasonProducts = document.querySelector('#saisonprodukte');
  if (standInformation && seasonProducts) standInformation.after(seasonProducts);

  const organicForm = document.querySelector('[data-organic-form]');
  if (organicForm) {
    const toggle = organicForm.querySelector('[data-organic-toggle]');
    const fields = organicForm.querySelector('[data-organic-fields]');
    const syncOrganicFields = () => {
      const active = Boolean(toggle?.checked);
      fields.hidden = !active;
      fields.disabled = !active;
      fields.querySelectorAll('[data-organic-required]').forEach(input => { input.required = active; });
    };
    toggle?.addEventListener('change', syncOrganicFields);
    syncOrganicFields();
  }

  const payments = document.querySelector('#zahlungen');
  const standQr = document.querySelector('#stand-qr');
  if (payments && standQr) payments.after(standQr);

  const openSectionForHash = () => {
    if (!window.location.hash) return;
    const target = document.querySelector(window.location.hash);
    const details = target?.matches?.('.operator-section-disclosure')
      ? target
      : target?.querySelector?.('.operator-section-disclosure');
    if (details) details.open = true;
  };

  collapsibleSections.forEach(config => {
    document.querySelectorAll(config.selector).forEach(section => {
      if (section.querySelector(':scope > .operator-section-disclosure')) return;

      const originalHeading = section.querySelector(':scope > h2, :scope > div:first-child > h2, :scope > header:first-child > h2');
      const originalEyebrow = section.querySelector(':scope > .eyebrow, :scope > div:first-child > .eyebrow, :scope > header:first-child > .eyebrow');
      const originalHeadingContainer = originalHeading?.parentElement !== section ? originalHeading?.parentElement : null;
      const details = document.createElement('details');
      details.className = 'operator-section-disclosure';
      const summary = document.createElement('summary');
      summary.innerHTML = '<span class="eyebrow"></span><span class="operator-section-title"></span><span class="operator-section-preview"></span>';
      summary.querySelector('.eyebrow').textContent = config.eyebrow;
      summary.querySelector('.operator-section-title').textContent = config.title || originalHeading?.textContent.trim() || '';
      const newsletterStatus = section.querySelector('[data-newsletter-status]');
      summary.querySelector('.operator-section-preview').textContent = newsletterStatus?.textContent.trim() || config.preview;
      if (newsletterStatus) newsletterStatus.hidden = true;
      const content = document.createElement('div');
      content.className = 'operator-section-content';
      while (section.firstChild) content.append(section.firstChild);
      originalHeading?.remove();
      originalEyebrow?.remove();
      if (originalHeadingContainer && !originalHeadingContainer.textContent.trim() && originalHeadingContainer.children.length === 0) originalHeadingContainer.remove();
      details.append(summary, content);
      section.classList.add('operator-collapsible-panel');
      section.append(details);
      let pendingDisclosureScroll = null;
      const rememberDisclosureScroll = () => {
        if (!details.open) pendingDisclosureScroll = { left: window.scrollX, top: window.scrollY };
      };
      summary.addEventListener('click', rememberDisclosureScroll);
      const syncSectionState = () => {
        section.classList.toggle('operator-collapsible-open', details.open);
        if (details.open && pendingDisclosureScroll) {
          const scrollPosition = pendingDisclosureScroll;
          requestAnimationFrame(() => window.scrollTo({ left: scrollPosition.left, top: scrollPosition.top, behavior: 'auto' }));
        }
        pendingDisclosureScroll = null;
      };
      details.addEventListener('toggle', syncSectionState);
      syncSectionState();
    });
  });

  openSectionForHash();
  window.addEventListener('hashchange', openSectionForHash);
  document.addEventListener('click', event => {
    const link = event.target.closest('a[href^="#"]');
    if (!link) return;
    const target = document.querySelector(link.getAttribute('href'));
    const details = target?.querySelector?.('.operator-section-disclosure');
    if (details) details.open = true;
  });

  document.querySelectorAll('[data-photo-slider]').forEach(slider => {
    const track = slider.querySelector('[data-photo-track]');
    const cards = Array.from(track?.querySelectorAll('.operator-photo-card') ?? []);
    const previous = slider.querySelector('[data-photo-prev]');
    const next = slider.querySelector('[data-photo-next]');
    const position = slider.querySelector('[data-photo-position]');
    if (!track || !previous || !next || !position || !cards.length) return;

    let index = 0;
    let scrollTimer = 0;
    const pageSize = () => window.matchMedia('(max-width: 700px)').matches ? 1 : 2;
    const maximumIndex = () => Math.max(0, cards.length - pageSize());
    const update = () => {
      index = Math.max(0, Math.min(index, maximumIndex()));
      const end = Math.min(cards.length, index + pageSize());
      position.textContent = `Bilder ${index + 1}–${end} von ${cards.length}`;
      previous.disabled = index === 0;
      next.disabled = index >= maximumIndex();
    };
    const move = target => {
      index = Math.max(0, Math.min(target, maximumIndex()));
      track.scrollTo({
        left: cards[index].offsetLeft - track.offsetLeft,
        behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
      });
      update();
    };

    previous.addEventListener('click', () => move(index - pageSize()));
    next.addEventListener('click', () => move(index + pageSize()));
    track.addEventListener('scroll', () => {
      window.clearTimeout(scrollTimer);
      scrollTimer = window.setTimeout(() => {
        const left = track.scrollLeft;
        index = cards.reduce((best, card, cardIndex) => (
          Math.abs((card.offsetLeft - track.offsetLeft) - left)
            < Math.abs((cards[best].offsetLeft - track.offsetLeft) - left)
            ? cardIndex
            : best
        ), 0);
        update();
      }, 100);
    }, { passive: true });
    window.addEventListener('resize', () => move(index));
    update();
  });

  const fixedCreate = document.querySelector('[data-news-fixed-create]');
  const publishLabel = document.querySelector('[data-news-publish-label]');
  if (fixedCreate && publishLabel) {
    const syncPublishLabel = () => {
      publishLabel.textContent = fixedCreate.checked ? 'Festen Hinweis speichern' : 'Neuigkeit veröffentlichen';
    };
    fixedCreate.addEventListener('change', syncPublishLabel);
    syncPublishLabel();
  }

  document.querySelectorAll('[data-fixed-news-form]').forEach(form => {
    const checkbox = form.querySelector('input[type="checkbox"]');
    const feedback = form.querySelector('[data-fixed-news-feedback]');
    if (!checkbox || !feedback) return;

    checkbox.addEventListener('change', async () => {
      const previousState = !checkbox.checked;
      const payload = new FormData(form);
      checkbox.disabled = true;
      form.setAttribute('aria-busy', 'true');
      feedback.textContent = 'Speichert …';
      try {
        const response = await fetch(form.action, {
          method: 'POST',
          body: payload,
          headers: { Accept: 'application/json' },
          credentials: 'same-origin',
        });
        const result = await response.json();
        if (!response.ok || !result.ok) throw new Error(result.message || 'Die Auswahl konnte nicht gespeichert werden.');
        feedback.textContent = result.message;
        window.location.hash = form.matches('[data-fixed-news-toggle]') ? 'neuigkeiten' : 'neuigkeiten-verlauf';
        window.location.reload();
      } catch (error) {
        checkbox.checked = previousState;
        checkbox.disabled = false;
        form.removeAttribute('aria-busy');
        feedback.textContent = error instanceof Error ? error.message : 'Die Auswahl konnte nicht gespeichert werden.';
      }
    });
  });

  const dashboard = document.querySelector('[data-dashboard-save-endpoint]');
  if (dashboard) {
    const unifiedForms = new Map();
    const registerForm = (selector, section) => {
      const form = dashboard.querySelector(selector);
      if (form) unifiedForms.set(form, section);
    };
    registerForm('[data-dashboard-save-form="operation"]', 'operation');
    registerForm('[data-dashboard-save-form="season_products"]', 'season_products');
    registerForm('[data-dashboard-save-form="organic"]', 'organic');
    registerForm('form[action$="/verwalten/details"]', 'stand_details');
    registerForm('form[action$="/verwalten/zahlungen"]', 'payments');

    const newsForm = dashboard.querySelector('[data-dashboard-news-form]');
    const dirtyForms = new Set();
    const saveStatus = dashboard.querySelector('[data-dashboard-save-status]');
    [...unifiedForms.keys(), newsForm].filter(Boolean).forEach(form => {
      const markDirty = () => dirtyForms.add(form);
      form.addEventListener('input', markDirty);
      form.addEventListener('change', markDirty);
    });

    const appendForm = (payload, section, form) => {
      for (const [rawName, value] of new FormData(form).entries()) {
        if (rawName === 'csrf_token' || rawName === 'payment_action') continue;
        if (value instanceof File) {
          if (!value.size) continue;
          if (section === 'news_draft' && rawName === 'image') payload.set('news_image', value);
          if (section === 'payments' && rawName === 'wero_qr') payload.set('payment_wero_qr', value);
          continue;
        }
        const name = rawName.endsWith('[]') ? rawName.slice(0, -2) : rawName;
        if (section === 'season_products') payload.append('sections[season_products][]', value);
        else payload.append(`sections[${section}][${name}]${rawName.endsWith('[]') ? '[]' : ''}`, value);
      }
      if (section === 'season_products' && !form.querySelector('[name="season_products[]"]:checked')) payload.append('sections[season_products][]', '');
    };

    const runUnifiedSave = async (initiatingForm, publishNews) => {
      const payload = new FormData();
      const csrf = initiatingForm.querySelector('[name="csrf_token"]')?.value || dashboard.querySelector('[name="csrf_token"]')?.value;
      payload.set('csrf_token', csrf || '');
      payload.set('dashboard_action', publishNews ? 'publish_news' : 'save');
      const submittedForms = new Map();
      unifiedForms.forEach((section, form) => {
        if (dirtyForms.has(form) || form === initiatingForm) submittedForms.set(section, form);
      });
      if (newsForm && (dirtyForms.has(newsForm) || publishNews)) submittedForms.set('news_draft', newsForm);
      submittedForms.forEach((form, section) => appendForm(payload, section, form));

      const buttons = dashboard.querySelectorAll('[data-dashboard-save-trigger], [data-dashboard-publish-trigger]');
      buttons.forEach(button => { button.disabled = true; });
      if (saveStatus) {
        saveStatus.hidden = false;
        saveStatus.textContent = publishNews ? 'Speichert alle Änderungen und veröffentlicht die Neuigkeit …' : 'Speichert alle geänderten Bereiche …';
      }
      try {
        const response = await fetch(dashboard.dataset.dashboardSaveEndpoint, {
          method: 'POST', body: payload, headers: { Accept: 'application/json' }, credentials: 'same-origin',
        });
        const result = await response.json();
        const successful = new Set(result.saved || []);
        submittedForms.forEach((form, section) => {
          if (successful.has(section) || (section === 'news_draft' && successful.has('news_published'))) dirtyForms.delete(form);
        });
        if (!result.ok) {
          const details = Object.values(result.errors || {}).join(' ');
          throw new Error(`${result.message || 'Die Änderungen konnten nicht vollständig gespeichert werden.'}${details ? ` ${details}` : ''}`);
        }
        if (saveStatus) saveStatus.textContent = result.message;
        window.location.hash = publishNews ? 'neuigkeiten' : (initiatingForm.closest('section[id]')?.id || 'standinformationen');
        window.location.reload();
      } catch (error) {
        if (saveStatus) saveStatus.textContent = error instanceof Error ? error.message : 'Die Änderungen konnten nicht gespeichert werden. Deine Eingaben bleiben erhalten.';
        buttons.forEach(button => { button.disabled = false; });
      }
    };

    dashboard.addEventListener('submit', event => {
      const form = event.target;
      const submitter = event.submitter;
      const publishNews = form === newsForm && submitter?.matches('[data-dashboard-publish-trigger]');
      const unifiedSection = unifiedForms.get(form);
      const isSaveTrigger = submitter?.matches('[data-dashboard-save-trigger]')
        || unifiedSection === 'stand_details'
        || (unifiedSection === 'payments' && submitter?.value === 'save');
      if (!publishNews && !isSaveTrigger) return;
      event.preventDefault();
      runUnifiedSave(form, publishNews);
    });
  }

  const textareas = document.querySelectorAll('.operator-dashboard textarea');
  if (!textareas.length) return;

  const resize = textarea => {
    textarea.classList.add('is-autosized');
    textarea.style.height = 'auto';
    textarea.style.height = `${Math.max(120, textarea.scrollHeight + 2)}px`;
  };

  textareas.forEach(textarea => {
    resize(textarea);
    textarea.addEventListener('input', () => resize(textarea));
  });

  window.addEventListener('load', () => textareas.forEach(resize));

})();
