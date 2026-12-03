const test = require('node:test');
const assert = require('node:assert/strict');
const path = require('node:path');
const fs = require('node:fs');
const Module = require('node:module');
const ts = require('typescript');

function form(available) {
  const calls = [];
  const messages = [];
  const challenge = { kind: 'challenge', action: 'stand_submission', integrityPlatforms: ['android'] };
  const button = { kind: 'submit', text: 'Senden' };
  const nodes = [challenge, button];
  const react = {
    useCallback: f => f, useMemo: f => f(), useContext: () => undefined, useEffect: () => {},
    useState: initial => [typeof initial === 'function' ? initial() : initial, value => messages.push(value)],
    useRef: current => ({ current }),
  };
  const imports = {
    react, 'react-native': { View: 'View', Text: 'Text' },
    '../data/native': { flatten: list => list, initialValues: () => ({}), nativeRequest: () => calls.push('plain') },
    '../data/formRules': { createVisibility: () => () => true, formFields: () => [] },
    '../data/SearchProvider': { useSearch: () => ({ config: {} }) },
    '../security/nativeIntegrity': {
      canUseNativeProof: () => available,
      protectedRequest: async () => { calls.push('native'); return { meta: { status: 200 }, data: {} }; },
    },
    './NativeNodes': { NativeNodes: 'Nodes' }, './NativeField': {}, './PositionInput': {},
    './common': { Button: 'Button' }, '../data/submissionPresentation': {}, '../theme': { ui: {} },
  };
  const filename = path.resolve(__dirname, '../src/components/NativeForm.tsx');
  const mod = new Module(filename, module);
  mod.require = name => Object.hasOwn(imports, name) ? imports[name] : require(name);
  mod._compile(ts.transpileModule(fs.readFileSync(filename, 'utf8'), {
    compilerOptions: { module: ts.ModuleKind.CommonJS, jsx: ts.JsxEmit.ReactJSX, target: ts.ScriptTarget.ES2022 },
  }).outputText, filename);
  const component = mod.exports.NativeForm({ node: { nodes, action: '/stand-melden', method: 'POST' }, complete: () => calls.push('done') });
  const render = component.props.children.find(child => child?.type === 'Nodes').props.context.field;
  assert.equal(render(challenge), null);
  return { calls, messages, submit: () => render(button).props.children.find(child => child?.type === 'Button').props.onPress() };
}
test('protected forms use only the native proof on submission', async () => {
  const f = form(true); f.submit(); await new Promise(resolve => setImmediate(resolve));
  assert.deepEqual(f.calls, ['native', 'done']);
});
test('unavailable proof leaves the form unsent and anchors the explanation next to the submit button', async () => {
  const f = form(false); f.submit(); await new Promise(resolve => setImmediate(resolve));
  assert.deepEqual(f.calls, []);
  assert.ok(f.messages.some(value => value?.key === 'submit' && value.message.includes('nicht gesendet')));
});
