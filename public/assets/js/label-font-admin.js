(() => {
  'use strict';
  document.querySelectorAll('[data-font-preview]').forEach(async preview => {
    try {
      const face = new FontFace(preview.dataset.fontFamily, `url("${preview.dataset.fontUrl}")`, {
        weight: preview.dataset.fontWeight || '400',
        style: preview.dataset.fontStyle || 'normal',
      });
      await face.load();
      document.fonts.add(face);
      const designer = window.LandStandLabelDesigner;
      if (designer && typeof designer.inspectFontGlyphs === 'function') {
        const audit = await designer.inspectFontGlyphs(document, {
          id: preview.dataset.fontFamily,
          label: preview.dataset.fontLabel,
          face_family: preview.dataset.fontFamily,
          weight: preview.dataset.fontWeight || 400,
          style: preview.dataset.fontStyle || 'normal',
        });
        preview.textContent = designer.displayCurrencyText('3,50 €', audit.euroWord);
        if (!audit.hasAllDigits) preview.title = 'Diese Schrift enthält nicht alle Ziffern und wird im Generator nicht angeboten.';
      }
    } catch (_) {
      preview.title = 'Diese Schrift konnte im Browser nicht geladen werden.';
    }
  });
})();
