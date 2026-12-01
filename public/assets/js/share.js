(() => {
  const panels = document.querySelectorAll('[data-share-panel]');
  if (!panels.length) return;

  const dialog = document.querySelector('[data-fediverse-share-dialog]');
  const dialogForm = dialog?.querySelector('[data-fediverse-share-form]');
  const dialogTitle = dialog?.querySelector('[data-fediverse-title]');
  const dialogHelp = dialog?.querySelector('[data-fediverse-help]');
  const dialogLabel = dialog?.querySelector('[data-fediverse-label]');
  const dialogInput = dialog?.querySelector('[data-fediverse-instance]');
  const dialogError = dialog?.querySelector('[data-fediverse-error]');
  const dialogSubmit = dialog?.querySelector('[data-fediverse-submit]');
  let activeFediversePanel = null;
  let activeFediverseService = '';

  const copyText = async (value) => {
    if (navigator.clipboard && window.isSecureContext) {
      await navigator.clipboard.writeText(value);
      return;
    }

    const input = document.createElement('textarea');
    input.value = value;
    input.setAttribute('readonly', '');
    input.style.position = 'fixed';
    input.style.opacity = '0';
    document.body.appendChild(input);
    input.select();
    const copied = document.execCommand('copy');
    input.remove();
    if (!copied) throw new Error('copy_failed');
  };

  const normalizeInstance = (value) => {
    const candidate = String(value || '').trim();
    if (!candidate || /\s/.test(candidate)) throw new Error('invalid_instance');

    let instance;
    if (/^https?:\/\//i.test(candidate)) {
      instance = new URL(candidate);
    } else if (candidate.includes('/')) {
      instance = new URL('https://' + candidate.replace(/^\/+/, ''));
    } else {
      const accountParts = candidate.split('@').filter(Boolean);
      const server = candidate.includes('@') ? accountParts.at(-1) : candidate;
      if (!server) throw new Error('invalid_instance');
      instance = new URL('https://' + server.replace(/\/$/, ''));
    }

    if (instance.protocol !== 'https:' || !instance.hostname.includes('.') || instance.username || instance.password) throw new Error('invalid_instance');
    return instance.origin;
  };

  const storedInstance = (service) => {
    try { return localStorage.getItem('landstand-share-instance-' + service) || ''; }
    catch (_) { return ''; }
  };

  const rememberInstance = (service, origin) => {
    try { localStorage.setItem('landstand-share-instance-' + service, origin); }
    catch (_) { /* Sharing remains usable when storage is unavailable. */ }
  };

  const openExternal = (destination) => {
    const opened = window.open(destination, '_blank', 'noopener,noreferrer');
    if (opened) opened.opener = null;
  };

  const closeFediverseMenus = () => {
    document.querySelectorAll('.fediverse-share[open]').forEach((menu) => menu.removeAttribute('open'));
  };

  const openFediverseDialog = (panel, service) => {
    if (!dialog || !dialogForm || !dialogInput || typeof dialog.showModal !== 'function') return false;
    activeFediversePanel = panel;
    activeFediverseService = service;
    const platform = service === 'mastodon' ? 'Mastodon' : 'Pixelfed';
    if (dialogTitle) dialogTitle.textContent = `Auf ${platform} teilen`;
    if (dialogHelp) dialogHelp.textContent = service === 'mastodon'
      ? 'Füge am einfachsten deinen vollständigen Accountnamen, zum Beispiel @name@mastodon.social, oder deinen Profil-Link ein. Den Server ermitteln wir daraus.'
      : 'Füge deinen vollständigen Accountnamen, zum Beispiel @name@pixelfed.social, oder deinen Profil-Link ein. Den Server ermitteln wir daraus und kopieren Text und Link für deinen Beitrag.';
    if (dialogLabel) dialogLabel.textContent = `${platform}-Account oder Profil`;
    dialogInput.placeholder = service === 'mastodon' ? '@name@mastodon.social oder Profil-Link' : '@name@pixelfed.social oder Profil-Link';
    dialogInput.value = storedInstance(service).replace(/^https:\/\//, '');
    if (dialogError) dialogError.textContent = '';
    if (dialogSubmit) dialogSubmit.textContent = service === 'mastodon' ? 'Beitrag öffnen' : 'Text kopieren und Pixelfed öffnen';
    closeFediverseMenus();
    dialog.showModal();
    dialogInput.focus();
    return true;
  };

  dialog?.querySelectorAll('[data-fediverse-cancel]').forEach((button) => button.addEventListener('click', () => dialog.close()));
  dialog?.addEventListener('click', (event) => {
    if (event.target === dialog) dialog.close();
  });

  dialogForm?.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (!activeFediversePanel || !dialogInput || !['mastodon', 'pixelfed'].includes(activeFediverseService)) return;
    let origin = '';
    try {
      origin = normalizeInstance(dialogInput.value);
    } catch (_) {
      if (dialogError) dialogError.textContent = 'Bitte gib einen vollständigen Accountnamen, einen Profil-Link oder die Serveradresse ein.';
      dialogInput.focus();
      return;
    }

    rememberInstance(activeFediverseService, origin);
    const shareData = {
      text: activeFediversePanel.dataset.shareText || '',
      url: activeFediversePanel.dataset.shareUrl || window.location.href
    };
    const message = `${shareData.text} ${shareData.url}`.trim();
    const status = activeFediversePanel.querySelector('[data-share-status]');
    const announce = (value) => { if (status) status.textContent = value; };
    const service = activeFediverseService;
    dialog.close();

    if (service === 'mastodon') {
      openExternal(origin + '/share?text=' + encodeURIComponent(message));
      announce('Mastodon-Beitrag geöffnet.');
      return;
    }

    openExternal(origin);
    try {
      await copyText(message);
      announce('Beitragstext und Link kopiert. Füge beides in Pixelfed ein.');
    } catch (_) {
      announce('Pixelfed wurde geöffnet. Bitte kopiere den Link aus der Adresszeile in deinen Beitrag.');
    }
  });

  document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element) || !event.target.closest('.fediverse-share')) closeFediverseMenus();
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') closeFediverseMenus();
  });

  panels.forEach((panel) => {
    const shareData = {
      title: panel.dataset.shareTitle || document.title,
      text: panel.dataset.shareText || '',
      url: panel.dataset.shareUrl || window.location.href
    };
    const status = panel.querySelector('[data-share-status]');

    const announce = (message) => {
      if (status) status.textContent = message;
    };

    const copyLink = async () => copyText(shareData.url);

    const shareOrCopy = async (fallbackMessage) => {
      if (typeof navigator.share === 'function') {
        try {
          await navigator.share(shareData);
          announce('Teilen-Menü geöffnet.');
          return;
        } catch (error) {
          if (error && error.name === 'AbortError') return;
        }
      }

      try {
        await copyLink();
        announce(fallbackMessage);
      } catch (_) {
        announce('Der Link konnte nicht automatisch kopiert werden. Bitte kopiere ihn aus der Adresszeile.');
      }
    };

    panel.querySelector('[data-share-native]')?.addEventListener('click', () => {
      void shareOrCopy('Link kopiert.');
    });

    panel.querySelectorAll('[data-share-service]').forEach((button) => {
      button.addEventListener('click', () => {
        const url = encodeURIComponent(shareData.url);
        const text = encodeURIComponent(shareData.text);
        const message = encodeURIComponent(`${shareData.text} ${shareData.url}`);
        const destinations = {
          wa: `https://wa.me/?text=${message}`,
          fb: `https://www.facebook.com/sharer/sharer.php?u=${url}`,
          pin: `https://www.pinterest.com/pin/create/button/?url=${url}&description=${text}`,
          tg: `https://t.me/share/url?url=${url}&text=${text}`,
        };
        const destination = destinations[button.dataset.shareService];
        if (!destination) return;
        openExternal(destination);
      });
    });

    panel.querySelectorAll('[data-share-fediverse]').forEach((button) => {
      button.addEventListener('click', () => {
        const service = button.dataset.shareFediverse;
        if (!['mastodon', 'pixelfed'].includes(service)) return;
        if (openFediverseDialog(panel, service)) return;
        announce('Dieser Browser kann den Fediverse-Dialog nicht öffnen. Nutze bitte „Über Gerät teilen“.');
      });
    });

    panel.querySelector('[data-share-copy]')?.addEventListener('click', async () => {
      try {
        await copyLink();
        announce('Link kopiert.');
      } catch (_) {
        announce('Der Link konnte nicht automatisch kopiert werden. Bitte kopiere ihn aus der Adresszeile.');
      }
    });
  });
})();
