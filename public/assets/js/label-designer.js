(function (root, factory) {
    const api = factory(root);
    if (typeof module === 'object' && module.exports) module.exports = api;
    root.LandStandLabelDesigner = api;
})(typeof globalThis !== 'undefined' ? globalThis : this, function (root) {
    'use strict';

    const LIMITS = Object.freeze({ paperMin: 50, paperMax: 500, physicalMax: 600, contentPerLabelMax: 144, totalFieldsMax: 2400, textMax: 120 });
    const STORAGE_KEY = 'landstand.labelTemplates.v1';
    const ACTIVE_TEMPLATE_KEY = 'landstand.activeLabelTemplate.v1';
    const AUTO_FIT_SAFE_PADDING_MM = 1;
    const CSS_PIXELS_PER_MM = 96 / 25.4;
    const POINTS_TO_MM = 25.4 / 72;
    const AUTO_FIT_ERROR = 'Mindestens ein Text passt auch mit der kleinsten Schriftgröße nicht vollständig in sein Feld. Bitte kürze ihn oder vergrößere das Feld.';
    const FIXED_SIZE_ERROR = 'Mindestens ein Text passt mit der gewählten Schriftgröße nicht vollständig in sein Feld. Bitte verkleinere die Schrift, kürze den Text oder aktiviere die automatische Anpassung.';
    const SYSTEM_FONT_MESSAGE = 'Dein Browser unterstützt das automatische Laden installierter Schriftarten leider nicht. Verwende dafür bitte die aktuelle Desktop-Version von Google Chrome, Microsoft Edge oder Opera. Alternativ kannst du eine Schriftdatei manuell auswählen.';

    const defaults = () => ({
        version: 3,
        mode: 'free',
        calculation: 'count',
        paperWidth: 210,
        paperHeight: 297,
        physicalColumns: 4,
        physicalRows: 10,
        labelWidth: 45,
        labelHeight: 25,
        marginX: 8,
        marginY: 10,
        gapX: 2,
        gapY: 2,
        contentColumns: 1,
        contentRows: 1,
        padding: 2,
        contentGap: 0,
        contentMode: 'same',
        globalText: '3,50 €',
        individual: {},
        disabledFields: [],
        skippedLabels: [],
        fontFamily: 'Arial, sans-serif',
        fontKey: 'system-arial',
        fontSize: 18,
        autoFit: true,
        textAlign: 'center',
        verticalAlign: 'center',
        bold: false,
        italic: false,
        wrap: true,
        cutMode: 'lines',
        offsetX: 0,
        offsetY: 0,
        scaleX: 100,
        scaleY: 100,
        manufacturer: '',
        manufacturerCode: '',
        templateName: '',
    });

    const number = (value, fallback) => {
        const parsed = Number(value);
        return Number.isFinite(parsed) ? parsed : fallback;
    };
    const integer = (value, fallback) => Math.trunc(number(value, fallback));
    const clipText = (value) => String(value == null ? '' : value).slice(0, LIMITS.textMax);
    const listOfIndexes = (value, max) => Array.from(new Set((Array.isArray(value) ? value : []).map((item) => integer(item, -1)).filter((item) => item >= 0 && item < max))).sort((a, b) => a - b);
    const oneOf = (value, allowed, fallback) => allowed.includes(value) ? value : fallback;
    const displayCurrencyText = (value, writeEuroWord) => writeEuroWord ? String(value).replace(/€/g, 'Euro') : String(value);
    const formControlValue = (name, value) => name === 'autoFit' ? (value ? '1' : '0') : String(value);
    const textExceedsBox = (textWidth, textHeight, boxWidth, boxHeight) => textWidth > boxWidth + 0.5 || textHeight > boxHeight + 0.5;
    const textOverflowMessage = (autoFit) => autoFit ? AUTO_FIT_ERROR : FIXED_SIZE_ERROR;

    const glyphSample = (doc, declaration, glyph) => {
        const canvas = doc.createElement('canvas');
        canvas.width = 180;
        canvas.height = 120;
        const context = canvas.getContext('2d', { willReadFrequently: true });
        if (!context) throw new Error('Canvas ist nicht verfügbar.');
        context.clearRect(0, 0, canvas.width, canvas.height);
        context.fillStyle = '#000';
        context.textBaseline = 'alphabetic';
        context.font = declaration;
        context.fillText(glyph, 12, 90);
        const pixels = context.getImageData(0, 0, canvas.width, canvas.height).data;
        let hash = 2166136261;
        let visible = 0;
        let minX = canvas.width;
        let minY = canvas.height;
        let maxX = -1;
        let maxY = -1;
        for (let index = 3; index < pixels.length; index += 4) {
            const alpha = pixels[index];
            if (alpha) {
                visible += 1;
                const pixel = (index - 3) / 4;
                const x = pixel % canvas.width;
                const y = Math.floor(pixel / canvas.width);
                minX = Math.min(minX, x); minY = Math.min(minY, y); maxX = Math.max(maxX, x); maxY = Math.max(maxY, y);
            }
            hash ^= alpha;
            hash = Math.imul(hash, 16777619);
        }
        const mask = [];
        const width = Math.max(1, maxX - minX + 1);
        const height = Math.max(1, maxY - minY + 1);
        for (let targetY = 0; targetY < 32; targetY += 1) {
            for (let targetX = 0; targetX < 32; targetX += 1) {
                const sourceX = minX + Math.min(width - 1, Math.floor(((targetX + 0.5) / 32) * width));
                const sourceY = minY + Math.min(height - 1, Math.floor(((targetY + 0.5) / 32) * height));
                mask.push(maxX < 0 ? 0 : pixels[((sourceY * canvas.width + sourceX) * 4) + 3] > 48 ? 1 : 0);
            }
        }
        return { signature: [hash >>> 0, visible, Math.round(context.measureText(glyph).width * 1000)].join(':'), mask, visible };
    };
    const glyphSignature = (doc, declaration, glyph) => glyphSample(doc, declaration, glyph).signature;
    const glyphSimilarity = (left, right) => {
        let intersection = 0;
        let union = 0;
        for (let index = 0; index < left.length; index += 1) {
            if (left[index] || right[index]) union += 1;
            if (left[index] && right[index]) intersection += 1;
        }
        return union ? intersection / union : 0;
    };

    async function inspectFontGlyphs(doc, font) {
        const family = String(font.face_family || '').replace(/["\\]/g, '');
        const customFamily = font.id === 'system-arial' ? 'Arial, sans-serif' : '"' + family + '", monospace';
        const style = /^(italic|oblique)$/.test(font.style || '') ? font.style : 'normal';
        const weight = Math.max(100, Math.min(900, Number(font.weight) || 400));
        const declaration = style + ' ' + weight + ' 72px ' + customFamily;
        const fallbackDeclaration = style + ' ' + weight + ' 72px monospace';
        if (doc.fonts && doc.fonts.load) await doc.fonts.load(declaration, '0123456789€e');
        const digitSignatures = Array.from('0123456789').map((digit) => glyphSignature(doc, declaration, digit));
        const fallbackDigits = Array.from('0123456789').map((digit) => glyphSignature(doc, fallbackDeclaration, digit));
        const hasAllDigits = digitSignatures.every((signature, index) => signature !== fallbackDigits[index]) && new Set(digitSignatures).size === 10;
        const euroSample = glyphSample(doc, declaration, '€');
        const euro = euroSample.signature;
        const fallbackEuro = glyphSignature(doc, fallbackDeclaration, '€');
        const lowercaseESample = glyphSample(doc, declaration, 'e');
        const euroSimilarity = glyphSimilarity(euroSample.mask, lowercaseESample.mask);
        const knownMisleadingEuro = /dr\s*sugiyama/i.test(String(font.label || font.face_family || ''));
        return { hasAllDigits, euroWord: euroSample.visible === 0 || euro === fallbackEuro || euro === lowercaseESample.signature || euroSimilarity >= 0.72 || knownMisleadingEuro, euroSimilarity, euroVisible: euroSample.visible };
    }

    function sanitize(input) {
        if (!input || typeof input !== 'object' || Array.isArray(input)) throw new Error('Die Vorlage enthält kein gültiges Objekt.');
        const base = defaults();
        const state = Object.assign(base, input);
        state.version = 3;
        state.mode = oneOf(state.mode, ['free', 'custom', 'manufacturer'], 'free');
        state.calculation = oneOf(state.calculation, ['count', 'size'], 'count');
        state.paperWidth = number(state.paperWidth, 210);
        state.paperHeight = number(state.paperHeight, 297);
        state.physicalColumns = integer(state.physicalColumns, 4);
        state.physicalRows = integer(state.physicalRows, 10);
        state.labelWidth = number(state.labelWidth, 45);
        state.labelHeight = number(state.labelHeight, 25);
        state.marginX = number(state.marginX, 8);
        state.marginY = number(state.marginY, 10);
        state.gapX = number(state.gapX, 2);
        state.gapY = number(state.gapY, 2);
        state.contentColumns = integer(state.contentColumns, 1);
        state.contentRows = integer(state.contentRows, 1);
        state.padding = number(state.padding, 2);
        state.contentGap = number(state.contentGap, 0);
        state.contentMode = oneOf(state.contentMode, ['same', 'individual'], 'same');
        state.globalText = clipText(state.globalText);
        state.fontFamily = clipText(state.fontFamily || 'Arial, sans-serif');
        state.fontKey = clipText(state.fontKey || 'system-arial');
        state.fontSize = number(state.fontSize, 18);
        state.autoFit = Boolean(state.autoFit === true || state.autoFit === 1 || state.autoFit === '1');
        state.textAlign = oneOf(state.textAlign, ['left', 'center', 'right'], 'center');
        state.verticalAlign = oneOf(state.verticalAlign, ['start', 'center', 'end'], 'center');
        state.bold = Boolean(state.bold);
        state.italic = Boolean(state.italic);
        state.wrap = state.wrap !== false;
        state.cutMode = oneOf(state.cutMode, ['none', 'lines', 'marks'], 'lines');
        state.offsetX = number(state.offsetX, 0);
        state.offsetY = number(state.offsetY, 0);
        state.scaleX = number(state.scaleX, 100);
        state.scaleY = number(state.scaleY, 100);
        state.manufacturer = clipText(state.manufacturer);
        state.manufacturerCode = String(state.manufacturerCode || '').slice(0, 80);
        state.templateName = String(state.templateName || '').slice(0, 80);
        state.skippedLabels = listOfIndexes(state.skippedLabels, LIMITS.physicalMax);
        // A uniform layout promises the same content in every field. Hidden
        // per-field choices from an earlier individual layout must not leak
        // into this mode where their controls are no longer visible.
        state.disabledFields = state.contentMode === 'individual' ? listOfIndexes(state.disabledFields, LIMITS.physicalMax) : [];
        state.individual = {};
        if (state.contentMode === 'individual' && input.individual && typeof input.individual === 'object' && !Array.isArray(input.individual)) {
            Object.entries(input.individual).slice(0, LIMITS.physicalMax).forEach(([key, value]) => {
                const index = integer(key, -1);
                const text = clipText(value);
                if (index >= 0 && index < LIMITS.physicalMax && text.trim() !== '') state.individual[index] = text;
            });
        }
        return state;
    }

    function migrateCurrentState(input) {
        const sourceVersion = input && typeof input === 'object' ? integer(input.version, 1) : 1;
        const state = sanitize(input);
        const fieldsPerLabel = Math.max(1, state.contentColumns * state.contentRows);
        if (sourceVersion < 2 || (sourceVersion < 3 && fieldsPerLabel > 1)) {
            state.individual = {};
            state.disabledFields = [];
        }
        return state;
    }

    function migrateStoredState(input) {
        const sourceVersion = input && typeof input === 'object' ? integer(input.version, 1) : 1;
        const state = sanitize(input);
        if (sourceVersion < 3 && state.contentColumns * state.contentRows > 1) {
            state.individual = {};
            state.disabledFields = [];
        }
        return state;
    }

    const labelIsSuppressed = (state, index) => state.disabledFields.includes(index) || state.skippedLabels.includes(index);

    const euroCents = (value, fieldName) => {
        const normalized = String(value == null ? '' : value).trim().replace(/\s*€\s*$/, '').replace(',', '.');
        if (!/^\d+(?:\.\d{1,2})?$/.test(normalized)) throw new Error(fieldName + ' muss ein gültiger positiver Eurobetrag mit höchstens zwei Nachkommastellen sein.');
        const cents = Math.round(Number(normalized) * 100);
        if (!Number.isSafeInteger(cents) || cents < 0 || cents > 9999999) throw new Error(fieldName + ' liegt außerhalb des erlaubten Bereichs.');
        return cents;
    };
    const formatEuroCents = (cents) => (cents / 100).toFixed(2).replace('.', ',') + ' €';
    function buildPriceSequence(input) {
        const maxLabels = integer(input.maxLabels, 0);
        const from = integer(input.from, 0);
        const to = integer(input.to, 0);
        if (maxLabels < 1 || from < 1 || to < from || to > maxLabels) throw new Error('Der Etikettenbereich muss innerhalb des vorhandenen Bogens liegen.');
        const startCents = euroCents(input.startPrice, 'Der Startpreis');
        const stepCents = euroCents(input.stepPrice, 'Die Staffelung');
        if (stepCents < 1) throw new Error('Die Staffelung muss mindestens 0,01 € betragen.');
        const repeat = integer(input.repeat, 1);
        if (repeat < 1 || repeat > maxLabels) throw new Error('Etiketten je Preis muss zwischen 1 und der Etikettenanzahl liegen.');
        const maxInput = String(input.maxPrice == null ? '' : input.maxPrice).trim();
        const maxCents = maxInput === '' ? null : euroCents(maxInput, 'Der Höchstpreis');
        if (maxCents !== null && maxCents < startCents) throw new Error('Der Höchstpreis darf nicht unter dem Startpreis liegen.');
        const tierCount = maxCents === null ? null : Math.floor((maxCents - startCents) / stepCents) + 1;
        const values = {};
        for (let label = from; label <= to; label += 1) {
            const tier = Math.floor((label - from) / repeat);
            const effectiveTier = tierCount === null ? tier : tier % tierCount;
            const cents = startCents + (effectiveTier * stepCents);
            if (cents > 9999999) throw new Error('Der berechnete Endpreis liegt außerhalb des erlaubten Bereichs.');
            values[label - 1] = formatEuroCents(cents);
        }
        return { values, from, to, count: to - from + 1, repeat, maxText: maxCents === null ? null : formatEuroCents(maxCents), firstText: formatEuroCents(startCents), lastText: values[to - 1] };
    }

    function calculate(source) {
        const state = sanitize(source);
        const errors = [];
        const warnings = [];
        const positive = (value, name, min, max, allowZero) => {
            if (!Number.isFinite(value) || value < (allowZero ? 0 : min) || value > max) errors.push(name + ' liegt außerhalb des erlaubten Bereichs.');
        };
        positive(state.paperWidth, 'Papierbreite', LIMITS.paperMin, LIMITS.paperMax, false);
        positive(state.paperHeight, 'Papierhöhe', LIMITS.paperMin, LIMITS.paperMax, false);
        positive(state.marginX, 'Rand links/rechts', 0, 100, true);
        positive(state.marginY, 'Rand oben/unten', 0, 100, true);
        positive(state.gapX, 'Horizontaler Abstand', 0, 50, true);
        positive(state.gapY, 'Vertikaler Abstand', 0, 50, true);
        positive(state.padding, 'Innenabstand', 0, 20, true);
        positive(state.contentGap, 'Feldabstand', 0, 20, true);
        if (state.physicalColumns < 1 || state.physicalColumns > 20 || state.physicalRows < 1 || state.physicalRows > 30) errors.push('Das physische Raster ist zu groß oder ungültig.');
        if (state.contentColumns < 1 || state.contentColumns > 12 || state.contentRows < 1 || state.contentRows > 12) errors.push('Das Inhaltsraster ist zu groß oder ungültig.');
        if (state.fontSize < 5 || state.fontSize > 120) errors.push('Die Schriftgröße muss zwischen 5 und 120 pt liegen.');
        if (state.offsetX < -20 || state.offsetX > 20 || state.offsetY < -20 || state.offsetY > 20) errors.push('Der Druckversatz darf höchstens 20 mm betragen.');
        if (state.scaleX < 95 || state.scaleX > 105 || state.scaleY < 95 || state.scaleY > 105) errors.push('Die Kalibrierung muss zwischen 95 % und 105 % liegen.');

        const availableWidth = state.paperWidth - (2 * state.marginX);
        const availableHeight = state.paperHeight - (2 * state.marginY);
        let columns = state.physicalColumns;
        let rows = state.physicalRows;
        let labelWidth;
        let labelHeight;
        if (state.mode === 'manufacturer') {
            columns = state.physicalColumns;
            rows = state.physicalRows;
            labelWidth = state.labelWidth;
            labelHeight = state.labelHeight;
            positive(labelWidth, 'Etikettenbreite', 5, 400, false);
            positive(labelHeight, 'Etikettenhöhe', 5, 400, false);
        } else if (state.calculation === 'count') {
            labelWidth = (availableWidth - ((columns - 1) * state.gapX)) / Math.max(1, columns);
            labelHeight = (availableHeight - ((rows - 1) * state.gapY)) / Math.max(1, rows);
        } else {
            labelWidth = state.labelWidth;
            labelHeight = state.labelHeight;
            positive(labelWidth, 'Etikettenbreite', 5, 400, false);
            positive(labelHeight, 'Etikettenhöhe', 5, 400, false);
            if (labelWidth < 5 || labelWidth > 400 || labelHeight < 5 || labelHeight > 400) {
                columns = 0;
                rows = 0;
            } else {
                columns = Math.floor((availableWidth + state.gapX + 1e-7) / (labelWidth + state.gapX));
                rows = Math.floor((availableHeight + state.gapY + 1e-7) / (labelHeight + state.gapY));
            }
        }
        if (columns < 1 || rows < 1 || labelWidth <= 0 || labelHeight <= 0) errors.push('In die gewählte Papierfläche passt kein Etikett.');
        if (columns * rows > LIMITS.physicalMax) errors.push('Höchstens ' + LIMITS.physicalMax + ' physische Etiketten sind erlaubt.');
        const usedWidth = (columns * labelWidth) + (Math.max(0, columns - 1) * state.gapX);
        const usedHeight = (rows * labelHeight) + (Math.max(0, rows - 1) * state.gapY);
        const exceedsPaper = state.mode === 'manufacturer'
            ? state.marginX + usedWidth > state.paperWidth + 0.001 || state.marginY + usedHeight > state.paperHeight + 0.001
            : usedWidth > availableWidth + 0.001 || usedHeight > availableHeight + 0.001;
        if (exceedsPaper) errors.push('Das Etikettenraster liegt außerhalb der Papiergrenzen.');

        const fieldsPerLabel = state.contentColumns * state.contentRows;
        if (fieldsPerLabel > LIMITS.contentPerLabelMax || columns * rows * fieldsPerLabel > LIMITS.totalFieldsMax) errors.push('Das Inhaltsraster erzeugt zu viele Felder.');
        const innerWidth = labelWidth - (2 * state.padding);
        const innerHeight = labelHeight - (2 * state.padding);
        const fieldWidth = (innerWidth - ((state.contentColumns - 1) * state.contentGap)) / Math.max(1, state.contentColumns);
        const fieldHeight = (innerHeight - ((state.contentRows - 1) * state.contentGap)) / Math.max(1, state.contentRows);
        if (fieldWidth < 4 || fieldHeight < 4) errors.push('Mindestens ein Inhaltsfeld ist kleiner als 4 × 4 mm. Verkleinere Raster, Abstand oder Innenabstand.');

        const labels = [];
        const fields = [];
        const skipped = new Set(state.skippedLabels);
        const disabled = new Set(state.disabledFields);
        const sx = state.scaleX / 100;
        const sy = state.scaleY / 100;
        for (let row = 0; row < Math.max(0, rows); row += 1) {
            for (let column = 0; column < Math.max(0, columns); column += 1) {
                const labelIndex = row * columns + column;
                const x = state.marginX + column * (labelWidth + state.gapX);
                const y = state.marginY + row * (labelHeight + state.gapY);
                const label = { index: labelIndex, row, column, x, y, width: labelWidth, height: labelHeight, printX: state.offsetX + (x * sx), printY: state.offsetY + (y * sy), printWidth: labelWidth * sx, printHeight: labelHeight * sy, skipped: skipped.has(labelIndex), disabled: disabled.has(labelIndex) };
                labels.push(label);
                for (let contentRow = 0; contentRow < state.contentRows; contentRow += 1) {
                    for (let contentColumn = 0; contentColumn < state.contentColumns; contentColumn += 1) {
                        const localIndex = contentRow * state.contentColumns + contentColumn;
                        const index = labelIndex * fieldsPerLabel + localIndex;
                        const fieldX = x + state.padding + contentColumn * (fieldWidth + state.contentGap);
                        const fieldY = y + state.padding + contentRow * (fieldHeight + state.contentGap);
                        const text = state.contentMode === 'individual' && Object.prototype.hasOwnProperty.call(state.individual, labelIndex) ? state.individual[labelIndex] : state.globalText;
                        fields.push({ index, labelIndex, localIndex, x: fieldX, y: fieldY, width: fieldWidth, height: fieldHeight, printX: state.offsetX + (fieldX * sx), printY: state.offsetY + (fieldY * sy), printWidth: fieldWidth * sx, printHeight: fieldHeight * sy, text, skipped: label.skipped || disabled.has(labelIndex), disabled: disabled.has(labelIndex) });
                    }
                }
            }
        }
        if (labels.some((label) => label.printX < -0.001 || label.printY < -0.001 || label.printX + label.printWidth > state.paperWidth + 0.001 || label.printY + label.printHeight > state.paperHeight + 0.001)) errors.push('Die Kalibrierung verschiebt Teile des Rasters außerhalb des Papiers.');
        if (!state.wrap && state.globalText.length > 20) warnings.push('Langer Text ohne Zeilenumbruch kann abgeschnitten werden.');
        return { state, errors: Array.from(new Set(errors)), warnings, paper: { width: state.paperWidth, height: state.paperHeight }, physical: { columns, rows, labelWidth, labelHeight, usedWidth, usedHeight }, content: { columns: state.contentColumns, rows: state.contentRows, fieldsPerLabel, fieldWidth, fieldHeight }, labels, fields };
    }

    function cutSegments(model) {
        if (model.state.cutMode === 'none' || model.errors.length) return [];
        const map = new Map();
        const add = (x1, y1, x2, y2, kind) => {
            const values = [x1, y1, x2, y2].map((value) => Math.round(value * 1000) / 1000);
            const key = values.join(':');
            if (!map.has(key)) map.set(key, { x1: values[0], y1: values[1], x2: values[2], y2: values[3], kind });
        };
        model.labels.filter((label) => !label.skipped).forEach((label) => {
            const scaleX = model.state.scaleX / 100;
            const scaleY = model.state.scaleY / 100;
            const x = label.printX;
            const y = label.printY;
            const w = label.printWidth;
            const h = label.printHeight;
            if (model.state.mode !== 'manufacturer') {
                add(x, y, x + w, y, 'outer'); add(x + w, y, x + w, y + h, 'outer'); add(x, y + h, x + w, y + h, 'outer'); add(x, y, x, y + h, 'outer');
            }
            for (let column = 1; column < model.content.columns; column += 1) {
                const lineX = model.state.offsetX + ((label.x + model.state.padding + column * model.content.fieldWidth + (column - 0.5) * model.state.contentGap) * scaleX);
                add(lineX, y + model.state.padding * scaleY, lineX, y + h - model.state.padding * scaleY, 'inner');
            }
            for (let row = 1; row < model.content.rows; row += 1) {
                const lineY = model.state.offsetY + ((label.y + model.state.padding + row * model.content.fieldHeight + (row - 0.5) * model.state.contentGap) * scaleY);
                add(x + model.state.padding * scaleX, lineY, x + w - model.state.padding * scaleX, lineY, 'inner');
            }
        });
        const segments = Array.from(map.values());
        if (model.state.cutMode !== 'marks') return segments;
        const marks = new Map();
        const addMark = (segment) => {
            const key = [segment.x1, segment.y1, segment.x2, segment.y2].join(':');
            if (!marks.has(key)) marks.set(key, segment);
        };
        segments.forEach((segment) => {
            const length = 3;
            if (segment.x1 === segment.x2) {
                addMark({ x1: segment.x1, y1: segment.y1, x2: segment.x2, y2: Math.min(segment.y2, segment.y1 + length), kind: 'mark' });
                addMark({ x1: segment.x1, y1: Math.max(segment.y1, segment.y2 - length), x2: segment.x2, y2: segment.y2, kind: 'mark' });
            } else {
                addMark({ x1: segment.x1, y1: segment.y1, x2: Math.min(segment.x2, segment.x1 + length), y2: segment.y2, kind: 'mark' });
                addMark({ x1: Math.max(segment.x1, segment.x2 - length), y1: segment.y1, x2: segment.x2, y2: segment.y2, kind: 'mark' });
            }
        });
        return Array.from(marks.values());
    }

    function initDesigner(doc) {
        const page = doc.querySelector('[data-label-designer]');
        if (!page) return;
        const form = page.querySelector('[data-label-form]');
        const sheet = page.querySelector('[data-label-sheet]');
        const previewViewport = page.querySelector('.label-preview-scroll');
        const printRoot = doc.querySelector('[data-label-print-root]');
        const pageStyle = doc.querySelector('[data-label-page-style]');
        const errorsBox = page.querySelector('[data-label-errors]');
        const statusBox = page.querySelector('[data-label-status]');
        const calculated = page.querySelector('[data-calculated-size]');
        const positionSelector = page.querySelector('[data-position-selector]');
        const selectedLabel = form.elements.selectedLabel;
        const selectedLabelSkipNote = page.querySelector('[data-selected-label-skip-note]');
        const priceSequenceFrom = page.querySelector('[data-price-sequence-from]');
        const priceSequenceTo = page.querySelector('[data-price-sequence-to]');
        const priceSequenceStart = page.querySelector('[data-price-sequence-start]');
        const priceSequenceStep = page.querySelector('[data-price-sequence-step]');
        const priceSequenceRepeat = page.querySelector('[data-price-sequence-repeat]');
        const priceSequenceMax = page.querySelector('[data-price-sequence-max]');
        const priceSequencePreview = page.querySelector('[data-price-sequence-preview]');
        const priceSequenceButton = page.querySelector('[data-apply-price-sequence]');
        let currentLabelCount = 0;
        let fonts = [{ id: 'system-arial', family: 'Arial', label: 'Arial / Standardschrift', face_family: 'Arial, sans-serif', weight: 400, style: 'normal', source: 'builtin' }];
        const fontLoads = new Map();
        const fontAudits = new Map();
        const fontFaces = new Map();
        let state = defaults();

        const setStatus = (message, error) => {
            statusBox.hidden = !message;
            statusBox.textContent = message || '';
            statusBox.classList.toggle('error', Boolean(error));
        };
        page.querySelectorAll('[data-help-open]').forEach((button) => {
            button.addEventListener('click', () => {
                const dialog = doc.getElementById(button.dataset.helpOpen || '');
                if (!dialog) return;
                if (typeof dialog.showModal === 'function') dialog.showModal();
                else dialog.setAttribute('open', '');
            });
        });
        doc.querySelectorAll('[data-help-dialog]').forEach((dialog) => {
            dialog.querySelector('[data-help-close]')?.addEventListener('click', () => typeof dialog.close === 'function' ? dialog.close() : dialog.removeAttribute('open'));
            dialog.addEventListener('click', (event) => { if (event.target === dialog && typeof dialog.close === 'function') dialog.close(); });
        });
        const contentMethods = Array.from(page.querySelectorAll('[data-content-method]'));
        contentMethods.forEach((details) => details.addEventListener('toggle', () => {
            if (!details.open) return;
            contentMethods.forEach((other) => { if (other !== details) other.open = false; });
        }));
        const setInput = (name, value) => {
            const field = form.elements[name];
            if (!field) return;
            if (field.type === 'checkbox') field.checked = Boolean(value);
            else field.value = formControlValue(name, value);
        };
        const fillForm = () => {
            Object.keys(defaults()).forEach((key) => {
                if (['individual', 'disabledFields', 'skippedLabels', 'fontFamily', 'fontKey'].includes(key)) return;
                setInput(key, state[key]);
            });
        };
        let requestedFontSize = state.fontSize;
        let renderRevision = 0;
        let lastFitPromise = Promise.resolve();
        const readForm = () => {
            const previous = state;
            const data = {};
            Object.keys(defaults()).forEach((key) => {
                const field = form.elements[key];
                if (!field || ['individual', 'disabledFields', 'skippedLabels', 'fontFamily', 'fontKey'].includes(key)) return;
                data[key] = field.type === 'checkbox' ? field.checked : field.value;
            });
            data.individual = previous.individual;
            data.disabledFields = previous.disabledFields;
            data.skippedLabels = previous.skippedLabels;
            data.fontFamily = previous.fontFamily;
            data.fontKey = previous.fontKey;
            state = sanitize(data);
            state.fontSize = requestedFontSize;
        };
        const toggleLabelPrinting = (index) => {
            const disabledValues = new Set(state.disabledFields);
            if (labelIsSuppressed(state, index)) {
                disabledValues.delete(index);
                state.skippedLabels = state.skippedLabels.filter((value) => value !== index);
            } else {
                disabledValues.add(index);
            }
            state.disabledFields = Array.from(disabledValues);
            selectedLabel.value = String(index);
            update();
        };
        const applyLogicalFontSize = (element, size) => {
            const previewScale = Number(element.dataset.previewScale || 0);
            element.style.fontSize = previewScale > 0 ? (size * POINTS_TO_MM * previewScale) + 'px' : size + 'pt';
        };
        const contentStyle = (element, print, scale) => {
            element.style.fontFamily = state.fontFamily;
            if (!print) element.dataset.previewScale = String(scale);
            applyLogicalFontSize(element, state.fontSize);
            element.style.fontWeight = state.bold ? '700' : '400';
            element.style.fontStyle = state.italic ? 'italic' : 'normal';
            element.style.textAlign = state.textAlign;
            element.style.alignItems = state.verticalAlign === 'center' ? 'center' : (state.verticalAlign === 'end' ? 'flex-end' : 'flex-start');
            element.style.justifyContent = state.textAlign === 'center' ? 'center' : (state.textAlign === 'right' ? 'flex-end' : 'flex-start');
            element.style.whiteSpace = state.wrap ? 'pre-wrap' : 'nowrap';
            element.style.overflow = 'hidden';
            element.style.padding = print ? AUTO_FIT_SAFE_PADDING_MM + 'mm' : (AUTO_FIT_SAFE_PADDING_MM * scale) + 'px';
            if (print) element.dataset.printField = '1';
        };
        const renderSheet = (target, model, scale, print) => {
            target.replaceChildren();
            target.style.width = (print ? model.paper.width + 'mm' : model.paper.width * scale + 'px');
            target.style.height = (print ? Math.max(0, model.paper.height - 0.2) + 'mm' : model.paper.height * scale + 'px');
            target.classList.toggle('is-print-sheet', print);
            const unit = (value) => print ? value + 'mm' : value * scale + 'px';
            model.labels.forEach((label) => {
                const element = doc.createElement('div');
                element.className = 'label-physical' + (label.skipped || label.disabled ? ' is-skipped' : '');
                const x = label.printX;
                const y = label.printY;
                const w = label.printWidth;
                const h = label.printHeight;
                Object.assign(element.style, { left: unit(x), top: unit(y), width: unit(w), height: unit(h) });
                element.setAttribute('aria-label', 'Etikett ' + (label.index + 1));
                target.appendChild(element);
            });
            model.fields.filter((field) => !field.skipped).forEach((field) => {
                const element = doc.createElement('div');
                element.className = 'label-content-text';
                const x = field.printX;
                const y = field.printY;
                const w = field.printWidth;
                const h = field.printHeight;
                Object.assign(element.style, { left: unit(x), top: unit(y), width: unit(w), height: unit(h) });
                contentStyle(element, print, scale);
                const selectedFont = fonts.find((font) => font.id === state.fontKey);
                element.textContent = displayCurrencyText(field.text, Boolean(selectedFont && selectedFont.glyphAudit && selectedFont.glyphAudit.euroWord));
                element.dataset.fieldIndex = String(field.index);
                target.appendChild(element);
            });
            cutSegments(model).forEach((segment) => {
                const line = doc.createElement('span');
                line.className = 'label-cut-line ' + (model.state.cutMode === 'marks' ? 'is-mark' : 'is-line');
                const x = segment.x1;
                const y = segment.y1;
                const w = Math.max(0, segment.x2 - segment.x1);
                const h = Math.max(0, segment.y2 - segment.y1);
                Object.assign(line.style, { left: unit(x), top: unit(y), width: unit(w), height: unit(h) });
                target.appendChild(line);
            });
            if (!print && state.contentMode === 'individual') {
                model.labels.forEach((label) => {
                    const suppressed = label.skipped || label.disabled;
                    const button = doc.createElement('button');
                    button.type = 'button';
                    button.className = 'label-toggle-overlay';
                    button.dataset.labelIndex = String(label.index);
                    button.setAttribute('aria-pressed', suppressed ? 'true' : 'false');
                    button.setAttribute('aria-label', 'Etikett ' + (label.index + 1) + (suppressed ? ' wieder bedrucken' : ' nicht bedrucken'));
                    button.title = suppressed ? 'Etikett ' + (label.index + 1) + ' wieder bedrucken' : 'Etikett ' + (label.index + 1) + ' nicht bedrucken';
                    Object.assign(button.style, { left: unit(label.printX), top: unit(label.printY), width: unit(label.printWidth), height: unit(label.printHeight) });
                    button.addEventListener('click', () => toggleLabelPrinting(label.index));
                    target.appendChild(button);
                });
            }
        };
        const autoFit = (rootNode) => {
            const elements = Array.from(rootNode.querySelectorAll('.label-content-text'));
            let effectiveSize = state.fontSize;
            const overflows = (element) => {
                const style = root.getComputedStyle(element);
                const horizontalPadding = (parseFloat(style.paddingLeft) || 0) + (parseFloat(style.paddingRight) || 0);
                const verticalPadding = (parseFloat(style.paddingTop) || 0) + (parseFloat(style.paddingBottom) || 0);
                const boxWidth = Math.max(0, element.clientWidth - horizontalPadding);
                const boxHeight = Math.max(0, element.clientHeight - verticalPadding);
                let textWidth = Math.max(0, element.scrollWidth - horizontalPadding);
                let textHeight = Math.max(0, element.scrollHeight - verticalPadding);
                if (doc.createRange && element.firstChild) {
                    const range = doc.createRange();
                    range.selectNodeContents(element);
                    const bounds = range.getBoundingClientRect();
                    textWidth = Math.max(textWidth, bounds.width);
                    textHeight = Math.max(textHeight, bounds.height);
                }
                return textExceedsBox(textWidth, textHeight, boxWidth, boxHeight);
            };
            if (state.autoFit) {
                elements.forEach((element) => {
                    let size = effectiveSize;
                    applyLogicalFontSize(element, size);
                    while (size > 5 && overflows(element)) {
                        size = Math.max(5, size - 0.5);
                        applyLogicalFontSize(element, size);
                    }
                    effectiveSize = Math.min(effectiveSize, size);
                });
            }
            elements.forEach((element) => {
                applyLogicalFontSize(element, effectiveSize);
                element.dataset.effectiveFontSize = String(effectiveSize);
                element.classList.toggle('has-overflow', overflows(element));
            });
            if (rootNode.querySelector('.has-overflow')) setStatus(textOverflowMessage(state.autoFit), true);
            else if ([AUTO_FIT_ERROR, FIXED_SIZE_ERROR].includes(statusBox.textContent)) setStatus('', false);
            return effectiveSize;
        };
        const syncPrintFontSizes = () => {
            sheet.querySelectorAll('[data-field-index]').forEach((preview) => {
                const print = printRoot.querySelector('[data-field-index="' + preview.dataset.fieldIndex + '"]');
                if (print && preview.dataset.effectiveFontSize) print.style.fontSize = preview.dataset.effectiveFontSize + 'pt';
            });
        };
        const updatePriceSequencePreview = () => {
            try {
                const sequence = buildPriceSequence({ from: priceSequenceFrom.value, to: priceSequenceTo.value, startPrice: priceSequenceStart.value, stepPrice: priceSequenceStep.value, repeat: priceSequenceRepeat.value, maxPrice: priceSequenceMax.value, maxLabels: currentLabelCount });
                priceSequencePreview.textContent = sequence.count + ' Etiketten: Start ' + sequence.firstText + ', jeweils ' + sequence.repeat + ' Etikett' + (sequence.repeat === 1 ? '' : 'en') + ' je Preis.' + (sequence.maxText ? ' Nach spätestens ' + sequence.maxText + ' beginnt die Staffel wieder beim Startpreis.' : ' Letzter Preis ' + sequence.lastText + '.');
                priceSequencePreview.classList.remove('error');
                priceSequenceButton.disabled = false;
            } catch (error) {
                priceSequencePreview.textContent = error.message;
                priceSequencePreview.classList.add('error');
                priceSequenceButton.disabled = true;
            }
        };
        const rebuildSelectors = (model) => {
            positionSelector.style.setProperty('--position-columns', String(Math.max(1, model.physical.columns)));
            positionSelector.setAttribute('aria-label', model.physical.columns + ' Spalten und ' + model.physical.rows + ' Reihen wie auf dem Etikettenbogen');
            const currentButtons = positionSelector.querySelectorAll('button').length;
            if (currentButtons !== model.labels.length) {
                positionSelector.replaceChildren();
                model.labels.forEach((label) => {
                    const button = doc.createElement('button');
                    button.type = 'button';
                    button.dataset.labelIndex = String(label.index);
                    button.addEventListener('click', () => {
                        const values = new Set(state.skippedLabels);
                        values.has(label.index) ? values.delete(label.index) : values.add(label.index);
                        state.skippedLabels = Array.from(values);
                        update();
                    });
                    positionSelector.appendChild(button);
                });
            }
            positionSelector.querySelectorAll('button').forEach((button) => {
                const index = Number(button.dataset.labelIndex);
                const skipped = state.skippedLabels.includes(index);
                button.textContent = String(index + 1);
                button.classList.toggle('is-skipped', skipped);
                button.setAttribute('aria-pressed', skipped ? 'true' : 'false');
                button.title = skipped ? 'Position wird nicht bedruckt' : 'Position wird bedruckt';
            });
            const totalLabels = model.labels.length;
            currentLabelCount = totalLabels;
            priceSequenceFrom.max = String(totalLabels);
            priceSequenceTo.max = String(totalLabels);
            if (!priceSequenceFrom.value) priceSequenceFrom.value = '1';
            if (!priceSequenceTo.value || Number(priceSequenceTo.value) > totalLabels) priceSequenceTo.value = String(totalLabels);
            updatePriceSequencePreview();
            const oldValue = Number(selectedLabel.value || 0);
            if (selectedLabel.options.length !== totalLabels) {
                selectedLabel.replaceChildren();
                for (let index = 0; index < totalLabels; index += 1) {
                    const option = new Option('Etikett ' + (index + 1), String(index));
                    selectedLabel.add(option);
                }
                selectedLabel.value = String(Math.min(oldValue, Math.max(0, totalLabels - 1)));
            }
            const selected = Number(selectedLabel.value || 0);
            form.elements.individualText.value = Object.prototype.hasOwnProperty.call(state.individual, selected) ? state.individual[selected] : state.globalText;
            const skippedAsUsed = state.skippedLabels.includes(selected);
            form.elements.fieldDisabled.checked = labelIsSuppressed(state, selected);
            selectedLabelSkipNote.hidden = !skippedAsUsed;
        };
        const updateVisibility = () => {
            page.querySelector('[data-paper-geometry]').hidden = state.mode === 'manufacturer';
            page.querySelector('[data-count-fields]').hidden = state.calculation !== 'count';
            page.querySelector('[data-size-fields]').hidden = state.calculation !== 'size';
            page.querySelector('[data-manufacturer-fields]').hidden = state.mode !== 'manufacturer';
            page.querySelectorAll('[data-individual-fields]').forEach((element) => { element.hidden = state.contentMode !== 'individual'; });
            if (state.contentMode !== 'individual') {
                const manualMethod = page.querySelector('[data-content-method="manual"]');
                const sequenceMethod = page.querySelector('[data-content-method="sequence"]');
                if (manualMethod) manualMethod.open = true;
                if (sequenceMethod) sequenceMethod.open = false;
            }
        };
        const previewScale = (model) => {
            const style = root.getComputedStyle(previewViewport);
            const horizontalPadding = (parseFloat(style.paddingLeft) || 0) + (parseFloat(style.paddingRight) || 0);
            const verticalPadding = (parseFloat(style.paddingTop) || 0) + (parseFloat(style.paddingBottom) || 0);
            const availableWidth = Math.max(1, previewViewport.clientWidth - horizontalPadding);
            const availableHeight = Math.max(1, previewViewport.clientHeight - verticalPadding);
            return Math.max(0.05, Math.min(CSS_PIXELS_PER_MM, availableWidth / model.paper.width, availableHeight / model.paper.height));
        };
        const update = () => {
            const revision = ++renderRevision;
            readForm();
            updateVisibility();
            const model = calculate(state);
            errorsBox.hidden = model.errors.length === 0;
            errorsBox.textContent = model.errors.join(' ');
            calculated.textContent = model.errors.length ? '' : model.physical.columns + ' × ' + model.physical.rows + ' Etiketten · je ' + model.physical.labelWidth.toFixed(2).replace('.', ',') + ' × ' + model.physical.labelHeight.toFixed(2).replace('.', ',') + ' mm · ' + model.content.fieldsPerLabel + ' Inhaltsfeld(er) je Etikett';
            rebuildSelectors(model);
            renderSheet(sheet, model, previewScale(model), false);
            renderSheet(printRoot, model, 1, true);
            pageStyle.textContent = '@page { size: ' + model.paper.width + 'mm ' + model.paper.height + 'mm; margin: 0; }';
            doc.documentElement.dataset.labelFontFit = 'pending';
            const fitAfterFontLoad = async () => {
                const selectedFont = fonts.find((font) => font.id === state.fontKey);
                if (selectedFont && fontLoads.has(selectedFont.id)) await fontLoads.get(selectedFont.id).catch(() => {});
                if (doc.fonts && doc.fonts.load) {
                    const sample = Array.from(sheet.querySelectorAll('.label-content-text')).slice(0, 12).map((element) => element.textContent).join(' ') || '3,50 Euro';
                    await doc.fonts.load((state.italic ? 'italic ' : '') + (state.bold ? '700 ' : '400 ') + state.fontSize + 'pt ' + state.fontFamily, sample).catch(() => {});
                }
                await new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve)));
                if (revision !== renderRevision) return;
                const effectiveSize = autoFit(sheet);
                syncPrintFontSizes();
                state.fontSize = effectiveSize;
                setInput('fontSize', effectiveSize);
                doc.documentElement.dataset.labelFontFit = 'ready';
            };
            lastFitPromise = fitAfterFontLoad();
            doc.documentElement.dataset.labelDesignerReady = model.errors.length ? 'error' : 'ready';
            return lastFitPromise;
        };

        form.addEventListener('input', (event) => {
            if (event.target === form.elements.fontSize) requestedFontSize = number(event.target.value, requestedFontSize);
            if (event.target === form.elements.individualText) {
                const index = Number(selectedLabel.value || 0);
                state.individual[index] = clipText(event.target.value);
            } else if (event.target === form.elements.fieldDisabled) {
                const index = Number(selectedLabel.value || 0);
                const values = new Set(state.disabledFields);
                event.target.checked ? values.add(index) : values.delete(index);
                state.disabledFields = Array.from(values);
                if (!event.target.checked) state.skippedLabels = state.skippedLabels.filter((value) => value !== index);
            }
            update();
        });
        form.addEventListener('change', (event) => {
            if (event.target === selectedLabel) {
                const index = Number(selectedLabel.value || 0);
                form.elements.individualText.value = Object.prototype.hasOwnProperty.call(state.individual, index) ? state.individual[index] : state.globalText;
                form.elements.fieldDisabled.checked = labelIsSuppressed(state, index);
            }
            update();
        });
        priceSequenceButton.addEventListener('click', async () => {
            try {
                const sequence = buildPriceSequence({ from: priceSequenceFrom.value, to: priceSequenceTo.value, startPrice: priceSequenceStart.value, stepPrice: priceSequenceStep.value, repeat: priceSequenceRepeat.value, maxPrice: priceSequenceMax.value, maxLabels: currentLabelCount });
                state.individual = Object.assign({}, state.individual, sequence.values);
                await update();
                const skippedCount = Object.keys(sequence.values).filter((index) => state.skippedLabels.includes(Number(index))).length;
                setStatus('Preisstaffel auf Etikett ' + sequence.from + ' bis ' + sequence.to + ' angewendet.' + (skippedCount ? ' ' + skippedCount + ' davon bleiben als bereits verbraucht markiert und werden nicht bedruckt.' : ''), false);
            } catch (error) {
                setStatus(error.message, true);
            }
        });

        const wrapCanvasText = (context, text, maxWidth, allowWrap) => {
            const lines = [];
            String(text).split('\n').forEach((paragraph) => {
                if (!allowWrap) { lines.push(paragraph); return; }
                if (paragraph === '') { lines.push(''); return; }
                let current = '';
                paragraph.split(/\s+/).forEach((word) => {
                    const candidate = current ? current + ' ' + word : word;
                    if (context.measureText(candidate).width <= maxWidth) { current = candidate; return; }
                    if (current) { lines.push(current); current = ''; }
                    if (context.measureText(word).width <= maxWidth) { current = word; return; }
                    let fragment = '';
                    Array.from(word).forEach((character) => {
                        if (fragment && context.measureText(fragment + character).width > maxWidth) { lines.push(fragment); fragment = character; }
                        else fragment += character;
                    });
                    current = fragment;
                });
                lines.push(current);
            });
            return lines.length ? lines : [''];
        };
        const renderPdfCanvas = (model) => {
            const pixelsPerMm = Math.min(300 / 25.4, 4000 / Math.max(model.paper.width, model.paper.height));
            const canvas = doc.createElement('canvas');
            canvas.width = Math.max(1, Math.round(model.paper.width * pixelsPerMm));
            canvas.height = Math.max(1, Math.round(model.paper.height * pixelsPerMm));
            const context = canvas.getContext('2d', { alpha: false });
            if (!context) throw new Error('PDF-Zeichenfläche konnte nicht erstellt werden.');
            context.scale(pixelsPerMm, pixelsPerMm);
            context.fillStyle = '#fff';
            context.fillRect(0, 0, model.paper.width, model.paper.height);
            const selectedFont = fonts.find((font) => font.id === state.fontKey);
            model.fields.filter((field) => !field.skipped).forEach((field) => {
                const preview = sheet.querySelector('[data-field-index="' + field.index + '"]');
                const fontSizePt = Number(preview && preview.dataset.effectiveFontSize) || state.fontSize;
                const fontSizeMm = fontSizePt * 25.4 / 72;
                const innerPadding = AUTO_FIT_SAFE_PADDING_MM;
                const innerX = field.printX + innerPadding;
                const innerY = field.printY + innerPadding;
                const innerWidth = Math.max(0.1, field.printWidth - (2 * innerPadding));
                const innerHeight = Math.max(0.1, field.printHeight - (2 * innerPadding));
                context.save();
                context.beginPath();
                context.rect(innerX, innerY, innerWidth, innerHeight);
                context.clip();
                context.fillStyle = '#111';
                context.font = (state.italic ? 'italic ' : '') + (state.bold ? '700 ' : '400 ') + fontSizeMm + 'px ' + state.fontFamily;
                context.textBaseline = 'top';
                context.textAlign = state.textAlign;
                const value = displayCurrencyText(field.text, Boolean(selectedFont && selectedFont.glyphAudit && selectedFont.glyphAudit.euroWord));
                const lines = wrapCanvasText(context, value, innerWidth, state.wrap);
                const lineHeight = fontSizeMm * 1.05;
                const textHeight = lines.length * lineHeight;
                const startY = state.verticalAlign === 'center' ? innerY + Math.max(0, (innerHeight - textHeight) / 2) : (state.verticalAlign === 'end' ? innerY + Math.max(0, innerHeight - textHeight) : innerY);
                const textX = state.textAlign === 'center' ? innerX + (innerWidth / 2) : (state.textAlign === 'right' ? innerX + innerWidth : innerX);
                lines.forEach((line, index) => context.fillText(line, textX, startY + (index * lineHeight)));
                context.restore();
            });
            const segments = cutSegments(model);
            if (segments.length) {
                context.save();
                context.strokeStyle = model.state.cutMode === 'marks' ? '#666' : '#9ca39f';
                context.lineWidth = model.state.cutMode === 'marks' ? 0.18 : 0.12;
                context.beginPath();
                segments.forEach((segment) => { context.moveTo(segment.x1, segment.y1); context.lineTo(segment.x2, segment.y2); });
                context.stroke();
                context.restore();
            }
            return canvas;
        };
        const downloadPdf = async () => {
            await update();
            const model = calculate(state);
            if (model.errors.length) { setStatus('Bitte korrigiere zuerst die markierten Layoutfehler.', true); return; }
            if (!root.PDFLib || !root.PDFLib.PDFDocument) { setStatus('Die PDF-Funktion konnte nicht geladen werden. Bitte lade die Seite neu oder verwende vorübergehend „Direkt drucken“.', true); return; }
            setStatus('PDF wird erstellt …', false);
            if (doc.fonts && doc.fonts.ready) await doc.fonts.ready;
            await new Promise((resolve) => root.requestAnimationFrame(() => root.requestAnimationFrame(resolve)));
            const canvas = renderPdfCanvas(model);
            const pngBlob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/png'));
            if (!pngBlob) throw new Error('Die PDF-Vorschau konnte nicht umgewandelt werden.');
            const pdf = await root.PDFLib.PDFDocument.create();
            pdf.setTitle('Land & Stand Etiketten');
            pdf.setCreator('Land & Stand Etiketten-Generator');
            const pointsPerMm = 72 / 25.4;
            const pdfPage = pdf.addPage([model.paper.width * pointsPerMm, model.paper.height * pointsPerMm]);
            const image = await pdf.embedPng(new Uint8Array(await pngBlob.arrayBuffer()));
            pdfPage.drawImage(image, { x: 0, y: 0, width: model.paper.width * pointsPerMm, height: model.paper.height * pointsPerMm });
            const blob = new Blob([await pdf.save()], { type: 'application/pdf' });
            const link = doc.createElement('a');
            const baseName = (state.templateName || 'land-und-stand-etiketten').normalize('NFKD').replace(/[^a-zA-Z0-9_-]+/g, '-').replace(/^-+|-+$/g, '').toLowerCase() || 'land-und-stand-etiketten';
            link.href = URL.createObjectURL(blob);
            link.download = baseName + '.pdf';
            doc.body.appendChild(link); link.click(); link.remove();
            root.setTimeout(() => URL.revokeObjectURL(link.href), 1000);
            setStatus('PDF wurde erstellt und heruntergeladen. Öffne die Datei zum Drucken und verwende dabei 100 % beziehungsweise „Tatsächliche Größe“.', false);
        };
        const printCurrent = async () => {
            await update();
            const model = calculate(state);
            if (model.errors.length) { setStatus('Bitte korrigiere zuerst die markierten Layoutfehler.', true); return; }
            setStatus('Browserdruck wird vorbereitet. Wähle den Drucker und 100 % beziehungsweise „Tatsächliche Größe“.', false);
            if (doc.fonts && doc.fonts.ready) await doc.fonts.ready;
            root.print();
        };
        const pdfButton = page.querySelector('[data-create-pdf]');
        pdfButton.addEventListener('click', async () => {
            pdfButton.disabled = true;
            try { await downloadPdf(); } catch (_) { setStatus('Die PDF konnte nicht erstellt werden. Bitte versuche es erneut oder verwende „Direkt drucken“.', true); }
            finally { pdfButton.disabled = false; }
        });
        page.querySelector('[data-print]').addEventListener('click', printCurrent);
        root.addEventListener('beforeprint', update);

        page.querySelector('[data-calibration]').addEventListener('click', async () => {
            const saved = printRoot.innerHTML;
            printRoot.innerHTML = '<div class="label-calibration-sheet"><div class="label-calibration-box"><strong>100 × 100 mm</strong></div><span class="calibration-horizontal">100 mm</span><span class="calibration-vertical">100 mm</span><p>Nach dem Druck bei 100 % die markierten Strecken messen. Abweichungen anschließend als Versatz oder Skalierung eintragen.</p></div>';
            pageStyle.textContent = '@page { size: ' + state.paperWidth + 'mm ' + state.paperHeight + 'mm; margin: 0; }';
            if (doc.fonts && doc.fonts.ready) await doc.fonts.ready;
            root.print();
            printRoot.innerHTML = saved;
        });

        const savedTemplates = () => {
            try { const value = JSON.parse(localStorage.getItem(STORAGE_KEY) || '{}'); return value && typeof value === 'object' && !Array.isArray(value) ? value : {}; } catch (_) { return {}; }
        };
        const activeTemplateName = () => {
            try { return String(localStorage.getItem(ACTIVE_TEMPLATE_KEY) || ''); } catch (_) { return ''; }
        };
        const rememberActiveTemplate = (name) => {
            try { if (name) localStorage.setItem(ACTIVE_TEMPLATE_KEY, name); else localStorage.removeItem(ACTIVE_TEMPLATE_KEY); return true; } catch (_) { return false; }
        };
        const templateStorageStatus = page.querySelector('[data-template-storage-status]');
        const paperResetStatus = page.querySelector('[data-paper-reset-status]');
        const setTemplateStorageStatus = (message, error) => {
            templateStorageStatus.hidden = !message;
            templateStorageStatus.textContent = message || '';
            templateStorageStatus.classList.toggle('error', Boolean(error));
        };
        const setPaperResetStatus = (message, error) => {
            paperResetStatus.hidden = !message;
            paperResetStatus.textContent = message || '';
            paperResetStatus.classList.toggle('error', Boolean(error));
        };
        const storeTemplates = (values) => {
            try { localStorage.setItem(STORAGE_KEY, JSON.stringify(values)); return true; } catch (_) { return false; }
        };
        const refreshSaved = () => {
            const select = page.querySelector('[data-saved-templates]');
            const current = select.value;
            select.innerHTML = '<option value="">Bitte auswählen</option>';
            Object.keys(savedTemplates()).sort((a, b) => a.localeCompare(b, 'de')).forEach((name) => select.add(new Option(name, name)));
            if (Array.from(select.options).some((option) => option.value === current)) select.value = current;
        };
        page.querySelector('[data-save-template]').addEventListener('click', async () => {
            await update();
            const name = state.templateName.trim();
            if (!name) { setTemplateStorageStatus('Bitte gib der Vorlage zuerst einen Namen.', true); return; }
            const values = savedTemplates();
            values[name] = state;
            if (!storeTemplates(values)) { setTemplateStorageStatus('Die Vorlage konnte in diesem Browser nicht gespeichert werden. Bitte prüfe, ob Website-Daten blockiert sind, oder nutze den JSON-Export.', true); return; }
            refreshSaved();
            page.querySelector('[data-saved-templates]').value = name;
            rememberActiveTemplate(name);
            setTemplateStorageStatus('Vorlage „' + name + '“ wurde auf diesem Gerät gespeichert. Du findest sie direkt darunter in „Auf diesem Gerät gespeicherte Vorlage“. Für eine Sicherung oder ein anderes Gerät nutze zusätzlich „Vorlagendatei herunterladen“.', false);
        });
        page.querySelector('[data-saved-templates]').addEventListener('change', (event) => {
            const value = savedTemplates()[event.target.value];
            if (!value) return;
            try { state = migrateStoredState(value); requestedFontSize = state.fontSize; rememberActiveTemplate(event.target.value); fillForm(); restoreSelectedManufacturer(); renderFonts(); update(); setTemplateStorageStatus('Vorlage „' + event.target.value + '“ wurde geladen.', false); } catch (error) { setTemplateStorageStatus(error.message, true); }
        });
        const resetDesigner = (message) => {
            state = defaults();
            requestedFontSize = state.fontSize;
            rememberActiveTemplate('');
            fillForm();
            page.querySelector('[data-saved-templates]').value = '';
            renderFonts();
            update();
            setTemplateStorageStatus(message, false);
        };
        page.querySelector('[data-delete-template]').addEventListener('click', () => {
            const select = page.querySelector('[data-saved-templates]');
            if (!select.value) { setTemplateStorageStatus('Bitte wähle zuerst eine gespeicherte Vorlage aus.', true); return; }
            const deletedName = select.value;
            const values = savedTemplates();
            delete values[select.value];
            if (!storeTemplates(values)) { setTemplateStorageStatus('Die gespeicherte Vorlage konnte nicht gelöscht werden.', true); return; }
            refreshSaved();
            resetDesigner('Vorlage „' + deletedName + '“ wurde gelöscht und die Vorschau zurückgesetzt.');
        });
        page.querySelector('[data-delete-active-template]').addEventListener('click', () => {
            const select = page.querySelector('[data-saved-templates]');
            const name = select.value || activeTemplateName();
            if (!name) {
                resetDesigner('Alle Eingaben und die Vorschau wurden auf den Ausgangszustand zurückgesetzt.');
                setPaperResetStatus('Es war keine gespeicherte Vorlage aktiv. Der Generator wurde vollständig zurückgesetzt.', false);
                return;
            }
            const values = savedTemplates();
            delete values[name];
            if (!storeTemplates(values)) {
                setPaperResetStatus('Die gespeicherte Vorlage konnte nicht gelöscht werden. Bitte prüfe, ob Website-Daten blockiert sind.', true);
                return;
            }
            refreshSaved();
            resetDesigner('Vorlage „' + name + '“ wurde gelöscht und die Vorschau zurückgesetzt.');
            setPaperResetStatus('Vorlage „' + name + '“ wurde aus diesem Browser gelöscht. Der Generator ist vollständig zurückgesetzt.', false);
        });
        page.querySelectorAll('[data-reset-designer]').forEach((button) => button.addEventListener('click', () => resetDesigner('Alle Eingaben und die Vorschau wurden auf den Ausgangszustand zurückgesetzt.')));
        page.querySelector('[data-export-template]').addEventListener('click', async () => {
            await update();
            const blob = new Blob([JSON.stringify(state, null, 2)], { type: 'application/json' });
            const link = doc.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = (state.templateName.trim() || 'land-und-stand-etiketten').replace(/[^a-z0-9_-]+/gi, '-') + '.json';
            link.click();
            setTimeout(() => URL.revokeObjectURL(link.href), 1000);
        });
        page.querySelector('[data-import-template]').addEventListener('change', async (event) => {
            const file = event.target.files && event.target.files[0];
            if (!file || file.size > 200000) { setStatus('Die JSON-Datei fehlt oder ist zu groß.', true); return; }
            try { state = migrateStoredState(JSON.parse(await file.text())); requestedFontSize = state.fontSize; fillForm(); restoreSelectedManufacturer(); update(); setTemplateStorageStatus('Die Vorlagendatei wurde geprüft und geladen. Du kannst sie jetzt bearbeiten oder zusätzlich auf diesem Gerät speichern.', false); } catch (error) { setTemplateStorageStatus('Vorlagendatei konnte nicht geladen werden: ' + error.message, true); }
            event.target.value = '';
        });

        const fontList = page.querySelector('[data-font-list]');
        const fontSource = page.querySelector('[data-font-source]');
        const fontProperty = page.querySelector('[data-font-property]');
        const fontSort = page.querySelector('[data-font-sort]');
        const unloadLocalFontsButton = page.querySelector('[data-unload-local-fonts]');
        const isLocalFont = (font) => font.source === 'file' || font.source === 'system';
        const isDecorativeFont = (font) => /script|calligraph|kalligraf|hand|brush|cursive|chancery|monogram|signature|lettering/i.test([font.family, font.label].filter(Boolean).join(' '));
        const updateLocalFontAction = () => {
            const count = fonts.filter(isLocalFont).length;
            unloadLocalFontsButton.hidden = count === 0;
            unloadLocalFontsButton.textContent = count ? 'Lokale Schriften entladen (' + count + ')' : 'Lokale Schriften entladen';
        };
        const chooseFont = async (font) => {
            state.fontKey = font.id;
            state.fontFamily = '"' + font.face_family.replace(/["\\]/g, '') + '", sans-serif';
            fontList.querySelectorAll('button').forEach((button) => button.classList.toggle('is-selected', button.dataset.fontId === font.id));
            await installFont(font).catch(() => {});
            update();
        };
        const installFont = (font) => {
            if (fontLoads.has(font.id)) return fontLoads.get(font.id);
            if (!font.url || typeof FontFace !== 'function') return Promise.resolve();
            const loading = (async () => {
                const face = new FontFace(font.face_family, 'url("' + font.url.replace(/["\\]/g, '') + '")', { weight: String(font.weight || 400), style: font.style || 'normal' });
                await face.load();
                doc.fonts.add(face);
                fontFaces.set(font.id, face);
            })();
            fontLoads.set(font.id, loading);
            return loading;
        };
        const auditFont = (font) => {
            if (fontAudits.has(font.id)) return fontAudits.get(font.id);
            const audit = installFont(font)
                .then(() => inspectFontGlyphs(doc, font))
                .catch(() => ({ hasAllDigits: false, euroWord: true }));
            fontAudits.set(font.id, audit);
            return audit;
        };
        let fontRenderQueued = false;
        const scheduleFontRender = () => {
            if (fontRenderQueued) return;
            fontRenderQueued = true;
            requestAnimationFrame(() => { fontRenderQueued = false; renderFonts(); });
        };
        const renderFonts = () => {
            const search = page.querySelector('[data-font-search]').value.trim().toLocaleLowerCase('de');
            fontList.replaceChildren();
            const sourceFilter = fontSource.value;
            const propertyFilter = fontProperty.value;
            const propertyMatches = (font) => {
                if (propertyFilter === 'italic') return /italic|oblique/i.test(font.style || '');
                if (propertyFilter === 'bold') return Number(font.weight || 400) >= 600;
                if (propertyFilter === 'regular') return !/italic|oblique/i.test(font.style || '') && Number(font.weight || 400) < 600;
                if (propertyFilter === 'decorative') return isDecorativeFont(font);
                return true;
            };
            const visibleFonts = fonts.filter((font) => {
                const sourceMatches = sourceFilter === 'all' || (sourceFilter === 'local' ? isLocalFont(font) : !isLocalFont(font));
                return sourceMatches && propertyMatches(font) && (!search || font.label.toLocaleLowerCase('de').includes(search));
            });
            visibleFonts.sort((left, right) => {
                if (fontSort.value === 'family-desc') return String(right.family || right.label).localeCompare(String(left.family || left.label), 'de', { numeric: true });
                if (fontSort.value === 'property') {
                    const leftProperty = [isDecorativeFont(left) ? 1 : 0, /italic|oblique/i.test(left.style || '') ? 1 : 0, Number(left.weight || 400)];
                    const rightProperty = [isDecorativeFont(right) ? 1 : 0, /italic|oblique/i.test(right.style || '') ? 1 : 0, Number(right.weight || 400)];
                    const propertyOrder = leftProperty[0] - rightProperty[0] || leftProperty[1] - rightProperty[1] || leftProperty[2] - rightProperty[2];
                    if (propertyOrder) return propertyOrder;
                }
                return String(left.family || left.label).localeCompare(String(right.family || right.label), 'de', { numeric: true }) || left.label.localeCompare(right.label, 'de', { numeric: true });
            });
            visibleFonts.forEach((font) => {
                if (!font.glyphAudit) {
                    auditFont(font).then((audit) => {
                        font.glyphAudit = audit;
                        if (!audit.hasAllDigits && state.fontKey === font.id) chooseFont(fonts[0]);
                        scheduleFontRender();
                        if (state.fontKey === font.id) update();
                    });
                    return;
                }
                if (!font.glyphAudit.hasAllDigits) return;
                const button = doc.createElement('button');
                button.type = 'button';
                button.dataset.fontId = font.id;
                button.className = 'font-preview-choice' + (state.fontKey === font.id ? ' is-selected' : '');
                button.style.fontFamily = '"' + font.face_family + '", sans-serif';
                button.style.fontWeight = String(font.weight || 400);
                button.style.fontStyle = font.style || 'normal';
                const label = doc.createElement('span'); label.textContent = font.label;
                const preview = doc.createElement('strong'); preview.textContent = displayCurrencyText('3,50 €', font.glyphAudit.euroWord);
                button.append(label, preview);
                button.addEventListener('click', () => chooseFont(font));
                fontList.appendChild(button);
            });
            if (!fontList.children.length) fontList.textContent = 'Keine passende Schrift gefunden.';
            updateLocalFontAction();
        };
        page.querySelector('[data-font-search]').addEventListener('input', renderFonts);
        [fontSource, fontProperty, fontSort].forEach((control) => control.addEventListener('change', renderFonts));
        fetch('/api/etiketten-schriften', { headers: { Accept: 'application/json' } }).then((response) => response.ok ? response.json() : Promise.reject()).then((payload) => {
            if (Array.isArray(payload.data)) fonts = fonts.concat(payload.data.map((font) => Object.assign({ source: 'web' }, font)));
            renderFonts();
        }).catch(() => { renderFonts(); setStatus('Die Webschrift-Bibliothek konnte nicht geladen werden. Die Standardschrift und lokale Dateien funktionieren weiterhin.', true); });

        page.querySelector('[data-local-font]').addEventListener('change', async (event) => {
            const file = event.target.files && event.target.files[0];
            const extension = file ? file.name.split('.').pop().toLowerCase() : '';
            if (!file || !['ttf', 'otf', 'woff', 'woff2'].includes(extension) || file.size < 512 || file.size > 10485760) { setStatus('Bitte wähle eine gültige TTF-, OTF-, WOFF- oder WOFF2-Datei bis 10 MB.', true); return; }
            try {
                const family = 'LandStandLocal-' + Date.now();
                const face = new FontFace(family, await file.arrayBuffer());
                await face.load(); doc.fonts.add(face);
                const font = { id: family, family: file.name.replace(/\.[^.]+$/, ''), label: file.name, face_family: family, weight: 400, style: 'normal', source: 'file' };
                fontFaces.set(font.id, face);
                font.glyphAudit = await auditFont(font);
                if (!font.glyphAudit.hasAllDigits) { doc.fonts.delete(face); fontFaces.delete(font.id); setStatus('Diese Schrift enthält nicht alle Ziffern von 0 bis 9 und wurde deshalb nicht aufgenommen.', true); event.target.value = ''; return; }
                fonts.push(font); renderFonts(); chooseFont(font);
                setStatus('Die Schrift wird nur lokal in diesem Browser verwendet und nicht hochgeladen.', false);
            } catch (_) { setStatus('Die Schriftdatei konnte vom Browser nicht gelesen werden.', true); }
            event.target.value = '';
        });

        const systemButton = page.querySelector('[data-system-fonts]');
        const systemNote = page.querySelector('[data-system-font-note]');
        unloadLocalFontsButton.addEventListener('click', () => {
            const localIds = new Set(fonts.filter(isLocalFont).map((font) => font.id));
            localIds.forEach((id) => {
                const face = fontFaces.get(id);
                if (face && doc.fonts && doc.fonts.delete) doc.fonts.delete(face);
                fontFaces.delete(id);
                fontLoads.delete(id);
                fontAudits.delete(id);
            });
            fonts = fonts.filter((font) => !localIds.has(font.id));
            if (localIds.has(state.fontKey)) chooseFont(fonts[0]);
            renderFonts();
            systemNote.textContent = 'Alle lokal geladenen Schriften wurden aus dieser Sitzung entfernt.';
        });
        if (typeof root.queryLocalFonts === 'function') {
            systemButton.hidden = false;
            systemNote.textContent = 'Der Browser fragt erst nach deinem Klick um Erlaubnis. Schriftdateien werden nicht an Land & Stand übertragen.';
            systemButton.addEventListener('click', async () => {
                if (systemButton.disabled) return;
                const idleText = systemButton.textContent;
                systemButton.disabled = true;
                systemButton.textContent = 'Schriftarten werden geladen …';
                systemNote.setAttribute('aria-busy', 'true');
                systemNote.textContent = 'Installierte Schriftarten werden gelesen …';
                try {
                    const localRequest = root.queryLocalFonts();
                    await new Promise((resolve) => root.requestAnimationFrame(resolve));
                    const local = Array.from(await localRequest);
                    let accepted = 0;
                    let rejected = 0;
                    let unreadable = 0;
                    for (let index = 0; index < local.length; index += 1) {
                        const item = local[index];
                        try {
                            const id = 'LandStandSystem-' + Math.random().toString(36).slice(2);
                            const family = id;
                            const face = new FontFace(family, await (await item.blob()).arrayBuffer(), { style: item.style && /italic|oblique/i.test(item.style) ? 'italic' : 'normal' });
                            await face.load(); doc.fonts.add(face);
                            const font = { id, family: item.family || 'Lokale Schrift', label: [item.family, item.style].filter(Boolean).join(' – '), face_family: family, weight: /bold/i.test(item.style || '') ? 700 : 400, style: /italic|oblique/i.test(item.style || '') ? 'italic' : 'normal', source: 'system' };
                            fontFaces.set(font.id, face);
                            font.glyphAudit = await auditFont(font);
                            if (font.glyphAudit.hasAllDigits) { fonts.push(font); accepted += 1; } else { doc.fonts.delete(face); fontFaces.delete(font.id); rejected += 1; }
                        } catch (_) {
                            unreadable += 1;
                        }
                        if ((index + 1) % 10 === 0 && index + 1 < local.length) {
                            systemNote.textContent = (index + 1) + ' von ' + local.length + ' installierten Schriftschnitten wurden geprüft …';
                            await new Promise((resolve) => root.requestAnimationFrame(resolve));
                        }
                    }
                    renderFonts();
                    systemNote.textContent = local.length ? accepted + ' installierte Schriftschnitte wurden lokal geladen.' + (rejected ? ' ' + rejected + ' ohne vollständige Ziffern wurden ausgelassen.' : '') + (unreadable ? ' ' + unreadable + ' konnten vom Browser nicht gelesen werden.' : '') : 'Der Browser hat keine installierten Schriftarten bereitgestellt.';
                } catch (error) {
                    systemNote.textContent = error && error.name === 'NotAllowedError' ? 'Die Berechtigung wurde nicht erteilt. Du kannst sie in den Website-Einstellungen ändern oder eine Schriftdatei manuell auswählen.' : 'Installierte Schriftarten konnten wegen einer Browser- oder Sicherheitseinstellung nicht gelesen werden. Der manuelle Import bleibt verfügbar.';
                } finally {
                    systemButton.disabled = false;
                    systemButton.textContent = idleText;
                    systemNote.removeAttribute('aria-busy');
                }
            });
        } else {
            systemButton.hidden = true;
            systemNote.textContent = SYSTEM_FONT_MESSAGE;
        }

        const manufacturerSelect = form.elements.manufacturer;
        const templateStatus = page.querySelector('[data-template-status]');
        const customTemplateButton = page.querySelector('[data-use-custom-template]');
        const restoreSelectedManufacturer = () => {
            if (state.manufacturer && Array.from(manufacturerSelect.options).some((option) => option.value === state.manufacturer)) manufacturerSelect.value = state.manufacturer;
        };
        fetch('/api/etiketten-vorlagen', { headers: { Accept: 'application/json' } }).then((response) => response.ok ? response.json() : Promise.reject()).then((payload) => {
            const manufacturers = Array.isArray(payload.data) ? payload.data : [];
            Array.from(new Set(['Herlitz', 'Avery Zweckform', 'HERMA'].concat(manufacturers))).forEach((name) => manufacturerSelect.add(new Option(name, name)));
            restoreSelectedManufacturer();
        }).catch(() => { ['Herlitz', 'Avery Zweckform', 'HERMA'].forEach((name) => manufacturerSelect.add(new Option(name, name))); restoreSelectedManufacturer(); });
        const showTemplateResult = (message, error, matches) => {
            templateStatus.replaceChildren();
            const text = doc.createElement('p');
            text.textContent = message;
            templateStatus.appendChild(text);
            if (Array.isArray(matches) && matches.length > 1) {
                const list = doc.createElement('ul');
                matches.forEach((match) => { const item = doc.createElement('li'); item.textContent = match.manufacturer + ' ' + match.code + ' – ' + match.label; list.appendChild(item); });
                templateStatus.appendChild(list);
            }
            templateStatus.classList.toggle('error', Boolean(error));
        };
        page.querySelector('[data-find-template]').addEventListener('click', async () => {
            const manufacturer = manufacturerSelect.value.trim();
            const code = form.elements.manufacturerCode.value.trim();
            customTemplateButton.hidden = true;
            if (!manufacturer || !code) { showTemplateResult('Bitte wähle einen Hersteller und gib eine Artikelnummer ein.', true); return; }
            let result;
            try {
                const response = await fetch('/api/etiketten-vorlagen/suche?manufacturer=' + encodeURIComponent(manufacturer) + '&code=' + encodeURIComponent(code), { headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error('search failed');
                result = (await response.json()).data;
            } catch (_) {
                showTemplateResult('Der lokale Vorlagenkatalog konnte gerade nicht durchsucht werden. Du kannst die Etikettenmaße trotzdem selbst eingeben und als eigene Vorlage speichern.', true);
                customTemplateButton.hidden = false;
                templateStatus.classList.add('error');
                return;
            }
            if (result.status === 'ambiguous') {
                showTemplateResult('Die verkürzte Artikelnummer ist nicht eindeutig. Bitte verwende die vollständige Nummer einschließlich Variantenkennzeichnung.', true, result.matches);
                return;
            }
            if (result.status === 'not_found' || !result.matches.length) {
                showTemplateResult('Diese Artikelnummer ist noch nicht in unserem Vorlagenkatalog vorhanden. Du kannst die Etikettenmaße selbst eingeben oder eine vorhandene Vorlage anpassen.', true);
                customTemplateButton.hidden = false;
                return;
            }
            const found = result.matches[0];
            if (!found.has_layout) {
                showTemplateResult('Die Nummer ' + found.code + ' ist als unbestätigte Angabe zu ' + found.manufacturer + ' hinterlegt. Es sind noch keine verifizierten Maße zugeordnet. Du kannst eigene Maße eingeben und diese Vorlage anschließend auf deinem Gerät speichern oder herunterladen.', false);
                customTemplateButton.hidden = false;
                return;
            }
            Object.assign(state, { mode: 'manufacturer', calculation: 'size', manufacturer: found.manufacturer, manufacturerCode: found.code, paperWidth: found.paper_width, paperHeight: found.paper_height, labelWidth: found.label_width, labelHeight: found.label_height, marginX: found.margin_x, marginY: found.margin_y, gapX: found.gap_x, gapY: found.gap_y, physicalColumns: found.columns, physicalRows: found.rows });
            fillForm(); update();
            if (result.status === 'verified') showTemplateResult(found.label + ' wurde aus dem herstellerverifizierten Katalog übernommen. Das Inhaltsraster bleibt frei anpassbar.', false);
            else if (result.status === 'technical') showTemplateResult(found.label + ' wurde aus dem technisch geprüften Katalog übernommen. Die Geometrie ist rechnerisch konsistent, aber nicht vom Hersteller oder durch einen physischen Testdruck bestätigt. Teste den Ausdruck deshalb zuerst auf Normalpapier und drucke ohne Seitenskalierung.', false);
            else showTemplateResult(found.label + ' wurde mit den von dir angegebenen Maßen übernommen. Die Artikelnummer bleibt unbestätigt; teste den Ausdruck deshalb zuerst auf Normalpapier.', false);
        });
        customTemplateButton.addEventListener('click', () => {
            readForm();
            state.mode = 'custom';
            state.calculation = 'size';
            fillForm();
            update();
            setStatus('Trage jetzt die gemessenen Papier-, Etiketten-, Rand- und Abstandswerte ein. Danach kannst du die Vorlage im Abschnitt „Vorlage speichern oder herunterladen“ sichern.', false);
        });

        refreshSaved();
        const rememberedTemplate = activeTemplateName();
        const rememberedState = savedTemplates()[rememberedTemplate];
        if (rememberedState) {
            try {
                state = migrateStoredState(rememberedState);
                requestedFontSize = state.fontSize;
                page.querySelector('[data-saved-templates]').value = rememberedTemplate;
                setTemplateStorageStatus('Die zuletzt verwendete Vorlage „' + rememberedTemplate + '“ wurde wieder geladen.', false);
            } catch (_) {
                rememberActiveTemplate('');
            }
        } else if (rememberedTemplate) {
            rememberActiveTemplate('');
        }
        fillForm();
        renderFonts();
        update();
        let previewResizeFrame = 0;
        let previewWidth = previewViewport.clientWidth;
        let previewHeight = previewViewport.clientHeight;
        const handlePreviewResize = () => {
            const nextWidth = previewViewport.clientWidth;
            const nextHeight = previewViewport.clientHeight;
            if (Math.abs(nextWidth - previewWidth) < 1 && Math.abs(nextHeight - previewHeight) < 1) return;
            previewWidth = nextWidth;
            previewHeight = nextHeight;
            if (previewResizeFrame) root.cancelAnimationFrame(previewResizeFrame);
            previewResizeFrame = root.requestAnimationFrame(() => { previewResizeFrame = 0; update(); });
        };
        if (typeof root.ResizeObserver === 'function') new root.ResizeObserver(handlePreviewResize).observe(previewViewport);
        else root.addEventListener('resize', handlePreviewResize);
    }

    if (typeof document !== 'undefined') {
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => initDesigner(document));
        else initDesigner(document);
    }
    return { LIMITS, SYSTEM_FONT_MESSAGE, defaults, sanitize, migrateCurrentState, migrateStoredState, labelIsSuppressed, buildPriceSequence, calculate, cutSegments, displayCurrencyText, formControlValue, textExceedsBox, textOverflowMessage, inspectFontGlyphs, initDesigner };
});
