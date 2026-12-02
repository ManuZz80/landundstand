'use strict';

const assert = require('node:assert/strict');
const core = require('../public/assets/js/label-designer.js');

const model = (changes = {}) => core.calculate(Object.assign(core.defaults(), changes));
const close = (actual, expected, epsilon = 0.001) => assert.ok(Math.abs(actual - expected) <= epsilon, `${actual} != ${expected}`);

let result = model({ physicalColumns: 1, physicalRows: 1, marginX: 0, marginY: 0, gapX: 0, gapY: 0 });
assert.deepEqual(result.errors, []);
close(result.physical.labelWidth, 210);
close(result.physical.labelHeight, 297);
assert.equal(result.labels.length, 1);

result = model({ physicalColumns: 3, physicalRows: 8, marginX: 3, marginY: 5, gapX: 2, gapY: 1 });
assert.deepEqual(result.errors, []);
assert.equal(result.labels.length, 24);
close(result.labels[0].x, 3);
close(result.labels[23].x + result.labels[23].width, 207);
close(result.labels[23].y + result.labels[23].height, 292);

result = model({ physicalColumns: 1, physicalRows: 1, contentColumns: 2, contentRows: 2, padding: 5, contentGap: 2 });
assert.equal(result.content.fieldsPerLabel, 4);
assert.equal(result.fields.length, 4);
assert.ok(result.fields[1].x > result.fields[0].x);
assert.ok(result.fields[2].y > result.fields[0].y);

result = model({ physicalColumns: 3, physicalRows: 8, marginX: 0, marginY: 0, gapX: 0, gapY: 0, contentColumns: 3, contentRows: 2, padding: 2 });
assert.equal(result.fields.length, 144);
assert.equal(result.content.fieldsPerLabel, 6);

result = model({ calculation: 'size', labelWidth: 70, labelHeight: 37.125, marginX: 0, marginY: 0, gapX: 0, gapY: 0 });
assert.equal(result.physical.columns, 3);
assert.equal(result.physical.rows, 8);
close(result.labels[23].y + result.labels[23].height, 297);

result = model({ mode: 'manufacturer', calculation: 'size', paperWidth: 210, paperHeight: 297, physicalColumns: 2, physicalRows: 7, labelWidth: 99.095, labelHeight: 38.1, marginX: 3.351, marginY: 15.169, gapX: 3.916, gapY: 0 });
assert.deepEqual(result.errors, []);
assert.equal(result.physical.columns, 2);
assert.equal(result.physical.rows, 7);
assert.equal(result.labels.length, 14);
assert.equal(result.labels[13].row, 6);
assert.ok(result.labels[13].y + result.labels[13].height <= 297);

assert.ok(model({ marginX: -1 }).errors.length > 0);
assert.ok(model({ gapX: 51 }).errors.some((error) => error.includes('Horizontaler Abstand')));
assert.ok(model({ contentGap: 21 }).errors.some((error) => error.includes('Feldabstand')));
assert.ok(model({ calculation: 'size', labelWidth: 4 }).errors.some((error) => error.includes('Etikettenbreite')));
assert.ok(model({ calculation: 'size', labelHeight: 401 }).errors.some((error) => error.includes('Etikettenhöhe')));
assert.ok(model({ physicalColumns: 20, physicalRows: 30, contentColumns: 12, contentRows: 12 }).errors.length > 0);
assert.ok(model({ physicalColumns: 20, physicalRows: 30, padding: 20, contentColumns: 12, contentRows: 12 }).errors.some((error) => error.includes('kleiner als 4')));
assert.ok(model({ calculation: 'size', labelWidth: 400, labelHeight: 400 }).errors.length > 0);

result = model({ physicalColumns: 2, physicalRows: 1, contentColumns: 2, contentRows: 2, skippedLabels: [0], disabledFields: [1], contentMode: 'individual', globalText: 'Äpfel', individual: { 1: 'Birnen' } });
assert.equal(result.fields.length, 8);
assert.ok(result.fields.slice(0, 4).every((field) => field.skipped && !field.disabled && field.text === 'Äpfel'));
assert.ok(result.fields.slice(4, 8).every((field) => field.skipped && field.disabled && field.text === 'Birnen'));
assert.equal(result.labels[1].disabled, true);

result = model({ physicalColumns: 3, physicalRows: 1, contentColumns: 3, contentRows: 3, contentMode: 'individual', globalText: '2,50 €', individual: { 0: '3,00 €', 1: '3,50 €', 2: '4,50 €' } });
assert.equal(result.fields.length, 27);
assert.ok(result.fields.slice(0, 9).every((field) => field.labelIndex === 0 && field.text === '3,00 €'));
assert.ok(result.fields.slice(9, 18).every((field) => field.labelIndex === 1 && field.text === '3,50 €'));
assert.ok(result.fields.slice(18, 27).every((field) => field.labelIndex === 2 && field.text === '4,50 €'));

result = model({ offsetX: 2, offsetY: 3 });
close(result.labels[0].printX, result.labels[0].x + 2);
close(result.labels[0].printWidth, result.labels[0].width);
result = model({ scaleX: 101, scaleY: 99 });
close(result.labels[0].printWidth, result.labels[0].width * 1.01);
close(result.labels[0].printHeight, result.labels[0].height * 0.99);

result = model({ physicalColumns: 1, physicalRows: 1, contentColumns: 3, contentRows: 2, cutMode: 'none' });
assert.equal(core.cutSegments(result).length, 0);
result.state.cutMode = 'lines';
const lines = core.cutSegments(result);
assert.equal(new Set(lines.map((line) => [line.x1, line.y1, line.x2, line.y2].join(':'))).size, lines.length);
result.state.cutMode = 'marks';
assert.ok(core.cutSegments(result).every((line) => Math.max(Math.abs(line.x2 - line.x1), Math.abs(line.y2 - line.y1)) <= 3.001));

assert.throws(() => core.sanitize(null));
assert.throws(() => core.sanitize([]));
assert.equal(core.sanitize({ globalText: 'x'.repeat(1000) }).globalText.length, 120);
assert.equal(core.sanitize({ manufacturerCode: 'x'.repeat(100) }).manufacturerCode.length, 80);
const uniformState = core.sanitize({ contentMode: 'same', globalText: '6,00 €', individual: { 0: '3,00 €', 1: '3,51 €' }, disabledFields: [2] });
assert.deepEqual(uniformState.individual, {});
assert.deepEqual(uniformState.disabledFields, []);
const migratedCurrentState = core.migrateCurrentState({ version: 1, contentMode: 'individual', globalText: '6,00 €', individual: { 0: '3,00 €', 1: '3,51 €' }, disabledFields: [2] });
assert.equal(migratedCurrentState.version, 3);
assert.equal(migratedCurrentState.contentMode, 'individual');
assert.equal(migratedCurrentState.globalText, '6,00 €');
assert.deepEqual(migratedCurrentState.individual, {});
assert.deepEqual(migratedCurrentState.disabledFields, []);
const incompatibleCurrentStateV2 = core.migrateCurrentState({ version: 2, contentMode: 'individual', contentColumns: 3, contentRows: 3, globalText: '6,00 €', individual: { 1: '4,00 €' }, disabledFields: [2] });
assert.deepEqual(incompatibleCurrentStateV2.individual, {});
assert.deepEqual(incompatibleCurrentStateV2.disabledFields, []);
const compatibleCurrentStateV2 = core.migrateCurrentState({ version: 2, contentMode: 'individual', contentColumns: 1, contentRows: 1, individual: { 1: 'Vorlage' }, disabledFields: [2] });
assert.deepEqual(compatibleCurrentStateV2.individual, { 1: 'Vorlage' });
assert.deepEqual(compatibleCurrentStateV2.disabledFields, [2]);
const currentStateV3 = core.migrateCurrentState({ version: 3, contentMode: 'individual', contentColumns: 3, contentRows: 3, individual: { 1: '4,00 €' }, disabledFields: [2] });
assert.deepEqual(currentStateV3.individual, { 1: '4,00 €' });
assert.deepEqual(currentStateV3.disabledFields, [2]);
const incompatibleStoredState = core.migrateStoredState({ version: 2, contentMode: 'individual', contentColumns: 3, contentRows: 3, individual: { 1: 'Alte Zelle' }, disabledFields: [2] });
assert.deepEqual(incompatibleStoredState.individual, {});
assert.deepEqual(incompatibleStoredState.disabledFields, []);
const compatibleStoredState = core.migrateStoredState({ version: 2, contentMode: 'individual', contentColumns: 1, contentRows: 1, individual: { 1: 'Vorlage' }, disabledFields: [2] });
assert.deepEqual(compatibleStoredState.individual, { 1: 'Vorlage' });
assert.deepEqual(compatibleStoredState.disabledFields, [2]);
assert.equal(core.labelIsSuppressed({ disabledFields: [], skippedLabels: [1] }, 1), true);
assert.equal(core.labelIsSuppressed({ disabledFields: [1], skippedLabels: [] }, 1), true);
assert.equal(core.labelIsSuppressed({ disabledFields: [], skippedLabels: [] }, 1), false);
const sequence = core.buildPriceSequence({ from: 1, to: 4, startPrice: '0,50', stepPrice: '0,50', repeat: 1, maxPrice: '', maxLabels: 40 });
assert.deepEqual(sequence.values, { 0: '0,50 €', 1: '1,00 €', 2: '1,50 €', 3: '2,00 €' });
assert.equal(sequence.lastText, '2,00 €');
assert.throws(() => core.buildPriceSequence({ from: 5, to: 4, startPrice: '1,00', stepPrice: '0,50', maxLabels: 40 }), /Etikettenbereich/);
assert.throws(() => core.buildPriceSequence({ from: 1, to: 4, startPrice: 'Text', stepPrice: '0,50', maxLabels: 40 }), /Startpreis/);
assert.throws(() => core.buildPriceSequence({ from: 1, to: 4, startPrice: '1,00', stepPrice: '0', maxLabels: 40 }), /mindestens 0,01/);
const repeatedCappedSequence = core.buildPriceSequence({ from: 1, to: 8, startPrice: '0,50', stepPrice: '0,50', repeat: 2, maxPrice: '1,50', maxLabels: 40 });
assert.deepEqual(repeatedCappedSequence.values, { 0: '0,50 €', 1: '0,50 €', 2: '1,00 €', 3: '1,00 €', 4: '1,50 €', 5: '1,50 €', 6: '0,50 €', 7: '0,50 €' });
assert.equal(repeatedCappedSequence.repeat, 2);
assert.equal(repeatedCappedSequence.maxText, '1,50 €');
assert.throws(() => core.buildPriceSequence({ from: 1, to: 4, startPrice: '2,00', stepPrice: '0,50', repeat: 2, maxPrice: '1,50', maxLabels: 40 }), /nicht unter dem Startpreis/);
assert.equal(core.displayCurrencyText('3,50 €', true), '3,50 Euro');
assert.equal(core.displayCurrencyText('3,50 €', false), '3,50 €');
assert.equal(core.displayCurrencyText('€ / €', true), 'Euro / Euro');
assert.equal(core.formControlValue('autoFit', true), '1');
assert.equal(core.formControlValue('autoFit', false), '0');
assert.equal(core.textExceedsBox(1217, 41, 35, 18), true);
assert.equal(core.textExceedsBox(30, 15, 35, 18), false);
assert.match(core.textOverflowMessage(true), /kleinsten Schriftgröße/);
assert.match(core.textOverflowMessage(false), /gewählten Schriftgröße/);

console.log('PASS label designer layout, calibration, cuts, validation and content tests');
