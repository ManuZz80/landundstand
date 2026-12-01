import type { StyleSpecification } from '@maplibre/maplibre-react-native';

export function germanLabel(value: unknown): unknown {
  if (typeof value === 'string') {
    const token = value.match(/^\{(name(?::|_)(?:en|latin|nonlatin)|name)\}$/);
    return token ? germanLabel(['get', token[1]]) : value;
  }
  if (!Array.isArray(value)) return value;
  if (value[0] === 'get' && typeof value[1] === 'string' && /^(name|name(?::|_)(en|latin))$/.test(value[1])) {
    return ['coalesce', ['get', 'name:de'], ['get', 'name_de'], ['get', 'name'], value];
  }
  // Literal arrays hold data rather than style expressions.
  return value[0] === 'literal' ? value : value.map((part, index) => index === 0 ? part : germanLabel(part));
}
export function germanStyle(style: StyleSpecification): StyleSpecification {
  return { ...style, layers: style.layers.map(layer => layer.type === 'symbol' && layer.layout?.['text-field'] !== undefined ? { ...layer, layout: { ...layer.layout, 'text-field': JSON.stringify(germanLabel(layer.layout['text-field'])) === JSON.stringify(layer.layout['text-field']) ? layer.layout['text-field'] : ['coalesce', ['get', 'name:de'], ['get', 'name_de'], germanLabel(layer.layout['text-field'])] } } : layer) } as StyleSpecification;
}
export async function loadGermanMapStyle(url: string, signal: AbortSignal): Promise<StyleSpecification> {
  const controller = new AbortController(); const cancel = () => controller.abort();
  if (signal.aborted) controller.abort(); signal.addEventListener('abort', cancel);
  const timer = setTimeout(cancel, 15000);
  try {
    const response = await fetch(url, { signal: controller.signal, credentials: 'omit' });
    if (!response.ok) throw new Error('Kartenstil nicht verfügbar');
    const style = await response.json() as StyleSpecification;
    if (style.version !== 8 || !Array.isArray(style.layers)) throw new Error('Ungültiger Kartenstil');
    return germanStyle(style);
  } catch (error) { if (signal.aborted) throw error; throw new Error('Die Karte konnte nicht geladen werden. Bitte versuche es erneut.'); }
  finally { clearTimeout(timer); signal.removeEventListener('abort', cancel); }
}
