(() => {
  'use strict';

  const modelContext = navigator.modelContext || document.modelContext;
  if (!modelContext || typeof modelContext.registerTool !== 'function') return;

  const protectedPath = [
    /^\/admin(?:\/|$)/,
    /^\/betreiber(?:\/|$)/,
    /^\/bestaetigen(?:\/|$)/,
    /^\/folgen(?:\/|$)/,
    /^\/stand-verifizieren(?:\/|$)/,
    /^\/stand-aktualisierung(?:\/|$)/,
    /^\/stand\/[^/]+\/(?:aktualisieren|verwalten)(?:\/|$)/
  ].some(pattern => pattern.test(location.pathname));
  if (protectedPath) return;

  let registrationController = null;

  const jsonRequest = async (url, signal) => {
    const response = await fetch(url, {
      method: 'GET',
      credentials: 'omit',
      headers: {'Accept': 'application/json'},
      signal
    });
    let payload = null;
    try {
      payload = await response.json();
    } catch (_) {
      payload = null;
    }
    if (!response.ok) {
      return {
        ok: false,
        status: response.status,
        error: payload?.error || 'Die öffentliche Land-&-Stand-API konnte die Anfrage nicht beantworten.'
      };
    }
    return {ok: true, status: response.status, ...payload};
  };

  const tools = [
    {
      name: 'search_public_stands',
      title: 'Öffentliche Verkaufsstände suchen',
      description: 'Durchsucht ausschließlich veröffentlichte Verkaufsstände und Hofangebote in Brandenburg. Die Aktion ist anonym und rein lesend.',
      inputSchema: {
        type: 'object',
        properties: {
          q: {type: 'string', minLength: 2, maxLength: 100, description: 'Ortsname oder fünfstellige Postleitzahl.'},
          stand_name: {type: 'string', minLength: 2, maxLength: 100, description: 'Vollständiger Name, Namensteil oder ähnliche Schreibweise eines Verkaufsstands oder Anbieters.'},
          place_id: {type: 'string', pattern: '^\\d{12}$', description: 'Offizielle zwölfstellige Ortskennung als Alternative zu q.'},
          lat: {type: 'number', minimum: -90, maximum: 90, description: 'Breitengrad des Suchzentrums; nur zusammen mit lon.'},
          lon: {type: 'number', minimum: -180, maximum: 180, description: 'Längengrad des Suchzentrums; nur zusammen mit lat.'},
          radius: {type: 'integer', enum: [5, 10, 20, 50, 100], default: 20, description: 'Suchradius in Kilometern.'},
          category: {type: 'string', minLength: 1, maxLength: 100, description: 'Optionaler Kategorie-Filter.'},
          bbox: {type: 'string', maxLength: 120, description: 'Optionaler Kartenausschnitt als west,süd,ost,nord.'}
        },
        additionalProperties: false
      },
      annotations: {readOnlyHint: true, untrustedContentHint: true, consequentialHint: false},
      execute: async (input, {signal}) => {
        const hasLatitude = typeof input.lat === 'number';
        const hasLongitude = typeof input.lon === 'number';
        if (hasLatitude !== hasLongitude) throw new TypeError('lat und lon müssen gemeinsam angegeben werden.');

        const params = new URLSearchParams();
        for (const key of ['q', 'stand_name', 'place_id', 'lat', 'lon', 'radius', 'category', 'bbox']) {
          if (input[key] !== undefined && input[key] !== '') params.set(key, String(input[key]));
        }
        const query = params.toString();
        return jsonRequest(`/api/stands${query ? `?${query}` : ''}`, signal);
      }
    },
    {
      name: 'suggest_public_places',
      title: 'Orte in Brandenburg vorschlagen',
      description: 'Liefert öffentliche Ortsvorschläge für eine Verkaufsstandsuche in Brandenburg. Die Aktion ist anonym und rein lesend.',
      inputSchema: {
        type: 'object',
        properties: {
          q: {type: 'string', minLength: 2, maxLength: 100, description: 'Ortsname oder Beginn eines Ortsnamens.'}
        },
        required: ['q'],
        additionalProperties: false
      },
      annotations: {readOnlyHint: true, untrustedContentHint: true, consequentialHint: false},
      execute: async (input, {signal}) => jsonRequest(`/api/places?q=${encodeURIComponent(input.q)}`, signal)
    },
    {
      name: 'navigate_public_page',
      title: 'Öffentliche Land-&-Stand-Seite öffnen',
      description: 'Öffnet eine ausgewählte öffentliche Informations- oder Suchseite von Land & Stand im aktuellen Browserfenster.',
      inputSchema: {
        type: 'object',
        properties: {
          path: {
            type: 'string',
            enum: ['/', '/fuer-anbieter', '/ueber-uns', '/fragen-und-antworten', '/kontakt', '/api-dokumentation'],
            description: 'Öffentlicher Zielpfad.'
          }
        },
        required: ['path'],
        additionalProperties: false
      },
      annotations: {readOnlyHint: false, untrustedContentHint: false, consequentialHint: false},
      execute: async (input, {signal}) => {
        if (signal.aborted) throw signal.reason;
        const target = new URL(input.path, location.origin);
        window.setTimeout(() => {
          if (!signal.aborted) location.assign(target.href);
        }, 0);
        return {ok: true, url: target.href};
      }
    }
  ];

  const registerTools = () => {
    if (registrationController && !registrationController.signal.aborted) return;
    registrationController = new AbortController();
    for (const tool of tools) {
      void modelContext.registerTool(tool, {signal: registrationController.signal}).catch(() => {});
    }
  };

  registerTools();
  window.addEventListener('pagehide', () => registrationController?.abort());
  window.addEventListener('pageshow', event => {
    if (event.persisted) registerTools();
  });
})();
