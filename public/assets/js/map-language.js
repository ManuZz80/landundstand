(() => {
  'use strict';

  const localizedGet = (original, sourceName) => sourceName.includes('latin')
    ? ['coalesce', ['get', 'name:de'], ['get', 'name_de'], original]
    : ['coalesce', ['get', 'name:de'], ['get', 'name_de'], ['get', 'name'], original];
  const localizableName = name => name === 'name' || /^name(?::|_)(?:en|latin)$/.test(name);

  const localizeExpression = value => {
    if (typeof value === 'string') {
      const token = value.match(/^\{(name(?::|_)(?:en|latin|nonlatin)|name)\}$/);
      return token ? localizedGet(['get', token[1]], token[1]) : value;
    }
    if (!Array.isArray(value)) return value;
    if (value[0] === 'get' && typeof value[1] === 'string' && localizableName(value[1])) return localizedGet(value, value[1]);
    return value.map((part, index) => index === 0 ? part : localizeExpression(part));
  };

  window.landStandLocalizeMap = map => {
    const applyGermanLabels = () => {
      const layers = map.getStyle()?.layers || [];
      layers.filter(layer => layer.type === 'symbol' && layer.layout?.['text-field'] !== undefined).forEach(layer => {
        const current = map.getLayoutProperty(layer.id, 'text-field');
        const localized = localizeExpression(current);
        if (JSON.stringify(localized) !== JSON.stringify(current)) map.setLayoutProperty(layer.id, 'text-field', localized);
      });
    };
    map.on('style.load', applyGermanLabels);
    if (map.isStyleLoaded?.()) applyGermanLabels();
  };
})();
