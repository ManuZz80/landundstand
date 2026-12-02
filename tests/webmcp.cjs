const fs = require('fs');
const vm = require('vm');

const source = fs.readFileSync(__dirname + '/../public/assets/js/webmcp.js', 'utf8');
const registrations = [];
const listeners = new Map();
const requests = [];

const context = {
  AbortController,
  TypeError,
  URL,
  URLSearchParams,
  navigator: {
    modelContext: {
      registerTool(tool, options) {
        registrations.push({tool, options});
        return Promise.resolve();
      }
    }
  },
  document: {},
  location: {
    pathname: '/',
    origin: 'https://www.landundstand.de',
    assign() {}
  },
  window: {
    addEventListener(name, callback) { listeners.set(name, callback); },
    setTimeout(callback) { callback(); }
  },
  fetch: async (url, options) => {
    requests.push({url, options});
    return {
      ok: true,
      status: 200,
      async json() { return {data: [{name: 'Öffentlicher Teststand'}]}; }
    };
  }
};

vm.createContext(context);
vm.runInContext(source, context);

const assert = (condition, message) => {
  if (!condition) throw new Error(message);
};

(async () => {
  assert(registrations.length === 3, 'Expected exactly three WebMCP tools.');
  const names = registrations.map(entry => entry.tool.name);
  assert(new Set(names).size === names.length, 'WebMCP tool names must be unique.');

  for (const {tool, options} of registrations) {
    assert(tool.name && tool.description && tool.inputSchema && typeof tool.execute === 'function', 'A WebMCP tool definition is incomplete.');
    assert(options.signal && options.signal.aborted === false, 'Registration AbortSignal is missing.');
  }

  const search = registrations.find(entry => entry.tool.name === 'search_public_stands').tool;
  const executionController = new AbortController();
  const result = await search.execute({q: 'Potsdam', radius: 20}, {signal: executionController.signal});
  assert(result.ok === true, 'Public stand search did not return a successful result.');
  assert(requests[0].url === '/api/stands?q=Potsdam&radius=20', 'Public stand search constructed the wrong URL.');
  assert(requests[0].options.method === 'GET' && requests[0].options.credentials === 'omit', 'Public stand search must stay anonymous and read-only.');
  assert(requests[0].options.signal === executionController.signal, 'Execution AbortSignal was not forwarded.');

  let invalidCoordinatesRejected = false;
  try {
    await search.execute({lat: 52.4}, {signal: executionController.signal});
  } catch (_) {
    invalidCoordinatesRejected = true;
  }
  assert(invalidCoordinatesRejected, 'Incomplete coordinates must be rejected.');

  listeners.get('pagehide')();
  assert(registrations.every(entry => entry.options.signal.aborted), 'Registered tools were not unregistered on pagehide.');

  const protectedRegistrations = [];
  const protectedContext = {
    AbortController,
    URL,
    URLSearchParams,
    navigator: {modelContext: {registerTool(tool, options) { protectedRegistrations.push({tool, options}); return Promise.resolve(); }}},
    document: {},
    location: {pathname: '/admin', origin: 'https://www.landundstand.de'},
    window: {addEventListener() {}, setTimeout() {}},
    fetch: async () => { throw new Error('Protected pages must not expose tools.'); }
  };
  vm.createContext(protectedContext);
  vm.runInContext(source, protectedContext);
  assert(protectedRegistrations.length === 0, 'Protected pages must not register WebMCP tools.');

  console.log('WebMCP checks passed');
})().catch(error => {
  console.error(error.message);
  process.exitCode = 1;
});
