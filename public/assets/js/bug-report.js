(() => {
  const upload = document.querySelector('[data-bug-report-upload]');
  if (!upload) return;

  const input = upload.querySelector('[data-bug-screenshot-input]');
  const pasteTarget = upload.querySelector('[data-bug-screenshot-paste]');
  const status = upload.querySelector('[data-bug-screenshot-status]');
  const acceptedTypes = ['image/jpeg', 'image/png', 'image/webp'];
  const maximumSize = 5 * 1024 * 1024;

  const showStatus = (message, isError = false) => {
    status.textContent = message;
    status.classList.toggle('is-error', isError);
  };

  const useScreenshot = (file, source) => {
    if (!file || !acceptedTypes.includes(file.type)) {
      showStatus('Bitte füge ein Bild im Format JPEG, PNG oder WebP ein.', true);
      return false;
    }
    if (file.size > maximumSize) {
      showStatus('Der Screenshot darf höchstens 5 MB groß sein.', true);
      return false;
    }

    const transfer = new DataTransfer();
    transfer.items.add(file);
    input.files = transfer.files;
    pasteTarget.replaceChildren(
      Object.assign(document.createElement('strong'), { textContent: 'Screenshot bereit' }),
      Object.assign(document.createElement('span'), { textContent: `${file.name || 'Eingefügtes Bild'} · ${source}` })
    );
    pasteTarget.classList.add('has-file');
    showStatus('Der Screenshot wird zusammen mit der Fehlermeldung gesendet.');
    return true;
  };

  pasteTarget.addEventListener('paste', (event) => {
    const imageItem = Array.from(event.clipboardData?.items || []).find((item) => item.kind === 'file' && acceptedTypes.includes(item.type));
    event.preventDefault();
    useScreenshot(imageItem?.getAsFile(), 'aus der Zwischenablage eingefügt');
  });

  pasteTarget.addEventListener('beforeinput', (event) => {
    if (event.inputType !== 'insertFromPaste') event.preventDefault();
  });

  pasteTarget.addEventListener('drop', (event) => {
    event.preventDefault();
    const file = Array.from(event.dataTransfer?.files || []).find((candidate) => acceptedTypes.includes(candidate.type));
    useScreenshot(file, 'per Ziehen und Ablegen eingefügt');
  });

  pasteTarget.addEventListener('dragover', (event) => event.preventDefault());

  input.addEventListener('change', () => {
    if (input.files?.[0]) useScreenshot(input.files[0], 'ausgewählt');
  });
})();
