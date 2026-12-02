const fs = require('fs');
const vm = require('vm');
const assert = (condition, message) => { if (!condition) throw new Error(message); };

const source = fs.readFileSync('public/assets/js/map-language.js', 'utf8');
const window = {};
vm.runInNewContext(source, {window});

const layers = [
  {id: 'state-label', type: 'symbol', layout: {'text-field': ['get', 'name:en']}},
  {id: 'city-label', type: 'symbol', layout: {'text-field': ['format', ['get', 'name:latin'], {'font-scale': 1.1}]}},
  {id: 'bilingual-city-label', type: 'symbol', layout: {'text-field': ['concat', ['get', 'name:latin'], ' ', ['get', 'name:nonlatin']]}},
  {id: 'road-number', type: 'symbol', layout: {'text-field': ['get', 'ref']}},
  {id: 'land', type: 'fill', layout: {}},
];
const applied = new Map();
let styleLoad;
const map = {
  getStyle: () => ({layers}),
  getLayoutProperty: id => layers.find(layer => layer.id === id).layout['text-field'],
  setLayoutProperty: (id, property, value) => applied.set(id, value),
  on: (event, listener) => { if (event === 'style.load') styleLoad = listener; },
  isStyleLoaded: () => false,
};

window.landStandLocalizeMap(map);
assert(typeof styleLoad === 'function', 'Localization must wait for the map style.');
styleLoad();
assert(applied.has('state-label') && JSON.stringify(applied.get('state-label')).includes('name:de'), 'State labels do not prefer German names.');
assert(applied.has('city-label') && JSON.stringify(applied.get('city-label')).includes('name:de'), 'Formatted place labels do not prefer German names.');
assert(JSON.stringify(applied.get('bilingual-city-label')).includes('["get","name:nonlatin"]') && !JSON.stringify(applied.get('bilingual-city-label')).includes('["get","name"],["get","name:nonlatin"]'), 'Non-Latin fallback labels must remain intact without duplicate localization.');
assert(!applied.has('road-number'), 'Road references must remain unchanged.');
assert(!applied.has('land'), 'Non-symbol layers must remain unchanged.');
assert(JSON.stringify(applied.get('state-label')).includes('name:en'), 'Original label must remain as fallback.');
const layout = fs.readFileSync('app/Views/layout.php', 'utf8');
assert(layout.includes("str_contains($content, 'data-style-url')") && layout.includes('/assets/js/map-language.js?v=1'), 'Map pages do not load the shared language helper.');
for (const file of ['public/assets/js/app.js', 'public/assets/js/tour.js', 'public/assets/js/submission.js', 'public/assets/js/stand-update.js', 'public/assets/js/stand-detail-map.js']) {
  assert(fs.readFileSync(file, 'utf8').includes('window.landStandLocalizeMap?.(map)'), `${file} does not activate German labels.`);
}
console.log('PASS Kartenbeschriftungen bevorzugen Deutsch mit sicherem Rückfall');
