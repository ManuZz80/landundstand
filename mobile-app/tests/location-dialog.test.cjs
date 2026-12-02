const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const Module = require('node:module');
const ts = require('typescript');

function dialog(platform) {
  const calls = [];
  let settings = 0;
  const filename = path.resolve(__dirname, '../src/components/common.tsx');
  const mod = new Module(filename, module);
  mod.require = id => ({
    react: { createContext: () => ({}) },
    'react/jsx-runtime': {},
    'expo-router': {}, './MoreAccess': {}, 'react-native-safe-area-context': {},
    '../theme': { colors: {}, ui: {} },
    'react-native': { Platform: { OS: platform }, StyleSheet: { create: value => value },
      Alert: { alert: (...args) => calls.push(args) },
      Linking: { openSettings: async () => { settings++; } } },
  })[id];
  mod._compile(ts.transpileModule(fs.readFileSync(filename, 'utf8'), {
    compilerOptions: { module: ts.ModuleKind.CommonJS, jsx: ts.JsxEmit.ReactJSX }
  }).outputText, filename);
  return { show: mod.exports.showLocationError, calls, settings: () => settings };
}
for (const [platform, expected, other] of [['android','Android-Einstellungen','iPhone'],['ios','iOS-Einstellungen auf deinem iPhone','Android']]) {
  test(platform + ': dauerhaft abgelehnte Standortberechtigung nennt und öffnet die passenden Einstellungen', async () => {
    const view = dialog(platform);
    view.show(Object.assign(new Error(), { canAskAgain: false }), assert.fail);
    const [, message, actions] = view.calls[0];
    assert.ok(message.includes(expected));
    assert.ok(!message.includes(other));
    await actions.find(action => action.text === 'Einstellungen öffnen').onPress();
    assert.equal(view.settings(), 1);
  });
  test(platform + ': erneute Berechtigungsabfrage ist bei vorläufiger Ablehnung möglich', () => {
    const view = dialog(platform);
    let attempts = 0;
    view.show(Object.assign(new Error(), { canAskAgain: true }), () => attempts++);
    view.calls[0][2].find(action => action.text === 'Erneut versuchen').onPress();
    assert.equal(attempts, 1);
    assert.equal(view.settings(), 0);
  });
}
