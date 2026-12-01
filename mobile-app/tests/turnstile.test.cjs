const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const Module = require('node:module');
const ts = require('typescript');

const helperFile = path.resolve(__dirname, '../src/security/turnstile.ts');
const helperModule = new Module(helperFile, module);
helperModule.paths = module.paths;
helperModule._compile(ts.transpileModule(fs.readFileSync(helperFile, 'utf8'), {
  compilerOptions: { module: ts.ModuleKind.CommonJS, target: ts.ScriptTarget.ES2022 },
}).outputText, helperFile);
const { isAllowedTurnstileRequest } = helperModule.exports;
const challengeSource = fs.readFileSync(path.resolve(__dirname, '../src/components/Challenge.tsx'), 'utf8');

test('Turnstile WebView permits only the backend, Cloudflare and required internal documents', () => {
  const apiUrl = 'https://www.landundstand.de';
  assert.equal(isAllowedTurnstileRequest('https://www.landundstand.de/app-pruefung', apiUrl), true);
  assert.equal(isAllowedTurnstileRequest('https://challenges.cloudflare.com/turnstile/v0/api.js', apiUrl), true);
  assert.equal(isAllowedTurnstileRequest('about:blank', apiUrl), true);
  assert.equal(isAllowedTurnstileRequest('about:srcdoc', apiUrl), true);
  assert.equal(isAllowedTurnstileRequest('about:config', apiUrl), false);
  assert.equal(isAllowedTurnstileRequest('http://www.landundstand.de/app-pruefung', apiUrl), false);
  assert.equal(isAllowedTurnstileRequest('https://example.org/', apiUrl), false);
});

test('Android WebView exposes the browser features required by Turnstile', () => {
  for (const requiredSetting of [
    'javaScriptEnabled={true}',
    'domStorageEnabled={true}',
    'thirdPartyCookiesEnabled={true}',
    'sharedCookiesEnabled={true}',
    "originWhitelist={['https://*', 'about:blank', 'about:srcdoc']}",
  ]) assert.equal(challengeSource.includes(requiredSetting), true, requiredSetting);
  assert.equal(challengeSource.includes('if (data.token) setOpen(false); else setError(true);'), true);
});
