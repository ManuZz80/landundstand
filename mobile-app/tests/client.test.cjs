const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const Module = require('node:module');
const ts = require('typescript');
const source = path.resolve(__dirname, '../src/data/client.ts');
const compiled = ts.transpileModule(fs.readFileSync(process.env.MAP_BEFORE ? path.resolve(__dirname, '../artifacts/qa/0.3.0/before-client.ts.txt') : source, 'utf8'), { compilerOptions: { module: ts.ModuleKind.CommonJS, target: ts.ScriptTarget.ES2022 } }).outputText;
const mod = new Module(source, module);
mod.paths = module.paths;
mod.filename = source;
mod._compile(compiled, source);
const client = mod.exports;
function response(data, meta = {}, status = 200) { return { ok: status === 200, status, headers: new Headers({ 'content-type': 'application/json' }), json: async () => ({ data, meta, error: null }) }; }
test('loads all search pages beyond the old three-page cutoff and preserves metadata', async t => {
  let calls = 0;
  const urls = [];
  t.mock.method(globalThis, 'fetch', async url => { calls++; urls.push(url); return response([{ public_id: String(calls) }], { has_more: calls < 5, limited: true }); });
  const result = await client.loadStands({ q: 'Potsdam', category: 'obst' });
  assert.deepEqual(result.data.map(row => row.public_id), ['1', '2', '3', '4', '5']);
  assert.equal(result.meta.limited, true);
  assert.equal(calls, 5);
  assert.equal(new URL(urls[1]).searchParams.get('page'), '2');
  assert.equal(new URL(urls[0]).searchParams.get('category'), 'obst');
});
test('stops after one page when no more data is available', async t => {
  let calls = 0;
  t.mock.method(globalThis, 'fetch', async () => { calls++; return response([], { has_more: false }); });
  assert.equal((await client.loadStands({})).data.length, 0);
  assert.equal(calls, 1);
});
test('surfaces service error without presenting stale success', async t => {
  t.mock.method(globalThis, 'fetch', async () => ({ ...response(null, {}, 503), json: async () => ({ data: null, meta: {}, error: { message: 'Bitte erneut versuchen.' } }) }));
  await assert.rejects(client.request('/config'), /Bitte erneut versuchen/);
});
test('handles unavailable JSON endpoint', async t => {
  t.mock.method(globalThis, 'fetch', async () => ({ ok: false, status: 404, headers: new Headers({ 'content-type': 'text/html' }) }));
  await assert.rejects(client.request('/config'), /Standdaten/);
});
test('handles offline failure with German recovery message', async t => {
  t.mock.method(globalThis, 'fetch', async () => { throw new TypeError('offline'); });
  await assert.rejects(client.request('/config'), /Keine Verbindung/);
});
test('passes caller cancellation to transport', async t => {
  const controller = new AbortController();
  controller.abort();
  t.mock.method(globalThis, 'fetch', async (_url, options) => { assert.equal(options.signal.aborted, true); throw new Error('cancelled'); });
  await assert.rejects(client.request('/config', controller.signal), /cancelled/);
});
test('media uses the configured backend and only its public media path', () => {
  assert.equal(client.mediaUrl('/media/stand-photo/1.webp'), client.API_URL + '/media/stand-photo/1.webp');
  assert.equal(client.mediaUrl(null), undefined);
  assert.equal(client.mediaUrl('https://example.org/picture'), undefined);
});
