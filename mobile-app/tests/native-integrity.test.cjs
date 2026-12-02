const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const Module = require('node:module');
const ts = require('typescript');

function load(platform, SDK, request) {
  const filename = path.resolve(__dirname, '../src/security/nativeIntegrity.ts');
  const mod = new Module(filename, module);
  const imports = {
    'react-native': { Platform: { OS: platform } },
    'expo-constants': { __esModule: true, default: { expoConfig: { extra: { iosAppAttest: true } } } },
    '@expo/app-integrity': SDK,
    'expo-crypto': { CryptoDigestAlgorithm: { SHA256: 'SHA-256' }, digestStringAsync: async () => 'request-hash' },
    'expo-secure-store': { getItemAsync: async () => 'test-key' },
    '../data/native': { nativeRequest: request },
    '../data/environment': require('../src/data/environment'),
  };
  mod.require = name => imports[name];
  mod._compile(ts.transpileModule(fs.readFileSync(filename, 'utf8'), {
    compilerOptions: { module: ts.ModuleKind.CommonJS, target: ts.ScriptTarget.ES2022 }
  }).outputText, filename);
  return mod.exports;
}

for (const platform of ['ios', 'android']) {
  test(platform + ' provider outage keeps the protected operation unsent', async () => {
    const calls = [];
    const fail = async () => { throw Error('provider unavailable'); };
    const client = load(platform, { isSupported: true, attestKeyAsync: fail, prepareIntegrityTokenProviderAsync: fail }, async path => {
      calls.push(path);
      return { meta: { status: 200 }, data: { id: 'id', message: 'challenge', register: true, project: '123' } };
    });
    assert.equal(client.canUseNativeProof([]), false);
    assert.equal(client.canUseNativeProof([platform]), true);
    await assert.rejects(client.protectedRequest('/stand-melden', 'stand_submission', {}, () => {}), /erneut auf Senden/);
    assert.deepEqual(calls, ['/native-integrity/challenge']);
  });
}
test('an Android rejection offers a retry and reuses the prepared provider', async () => {
  let preparations = 0;
  let submits = 0;
  const client = load('android', {
    prepareIntegrityTokenProviderAsync: async () => { preparations++; },
    requestIntegrityCheckAsync: async hash => { assert.equal(hash, 'request-hash'); return 'token'; },
  }, async (path, body) => {
    if (path === '/native-integrity/challenge') return { meta: { status: 200 }, data: { id: 'id', message: 'challenge', project: '123' } };
    assert.deepEqual(JSON.parse(body._ls_proof), { id: 'id', token: 'token' });
    return { meta: { status: 200, integrityRejected: ++submits === 1 }, data: {} };
  });
  const send = () => client.protectedRequest('/stand-melden', 'stand_submission', {}, () => {});
  await assert.rejects(send(), /erneut auf Senden/);
  await send();
  assert.equal(preparations, 1);
});
