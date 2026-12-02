import { useEffect, useRef, useState } from 'react';
import { Text, View } from 'react-native';
import { Camera, GeoJSONSource, Layer, Map, type CameraRef } from '@maplibre/maplibre-react-native';
import { deviceLocation } from '../data/deviceLocation';
import { Button, showLocationError, Status } from './common';
import { useSearch } from '../data/SearchProvider';
import type { FormValues } from '../data/native';
import { colors, ui } from '../theme';
export function PositionInput({ values, prefix = '', change }: { values: FormValues; prefix?: string; change: (values: Partial<FormValues>) => void }) {
  const { mapStyle } = useSearch();
  const camera = useRef<CameraRef>(null);
  const [busy, setBusy] = useState(false);
  const name = (field: string) => prefix ? prefix + '[' + field + ']' : field;
  const lat = Number(values[name('latitude')]); const lon = Number(values[name('longitude')]);
  const selected = !!values[name('latitude')] && !!values[name('longitude')];
  const geocoded = !prefix && values.coordinates_source === 'geocoding';
  const approximate = geocoded && values.geocode_precision === 'locality';
  useEffect(() => {
    if (geocoded && selected) void camera.current?.flyTo({ center: [lon, lat], zoom: approximate ? 12 : 16 });
  }, [geocoded, selected, lon, lat, approximate]);
  const select = (longitude: number, latitude: number) => change({ [name('latitude')]: String(latitude), [name('longitude')]: String(longitude), ...(!prefix ? { coordinates_source: 'map', location_confirmed: '1', location_adjusted: '1', geocode_precision: 'exact' } : {}) });
  const gps = async () => {
    setBusy(true);
    try {
      const position = await deviceLocation();
      select(position.point[0], position.point[1]); camera.current?.flyTo({ center: position.point, zoom: 16 });
    } catch (error) { showLocationError(error, () => void gps()); }
    finally { setBusy(false); }
  };
  return <View style={{ gap: 16 }}><Text style={ui.heading}>Standort auswählen</Text><Text style={ui.body}>Tippe auf den tatsächlichen Verkaufsort. Du kannst den Ausschnitt mit zwei Fingern verschieben und vergrößern.</Text>{geocoded && <Text style={ui.body}>{approximate ? 'Nur die Ortsmitte wurde gefunden. Tippe auf den genauen Verkaufsort.' : values.location_confirmed === '1' ? 'Kartenpunkt bestätigt.' : 'Adresse gefunden und auf der Karte markiert.'}</Text>}{geocoded && !approximate && values.location_confirmed !== '1' && <Button title="Kartenpunkt bestätigen" onPress={() => change({ location_confirmed: '1' })}/>}<Button title="Aktuelle GPS-Position übernehmen" secondary disabled={busy} onPress={() => void gps()}/><Status {...mapStyle}/>{mapStyle.data && <Map style={{ height: 300 }} mapStyle={mapStyle.data} onPress={event => { const point = event.nativeEvent.lngLat; select(point[0], point[1]); }}><Camera ref={camera} initialViewState={{ center: selected ? [lon, lat] : [13.2, 52.45], zoom: selected ? approximate ? 12 : 16 : 7 }}/>{selected && <GeoJSONSource id={'selected-' + prefix} data={{ type: 'Feature', properties: {}, geometry: { type: 'Point', coordinates: [lon, lat] } }}><Layer minzoom={0} maxzoom={24} layerIndex={10000} id={'selected-dot-' + prefix} type="circle" paint={{ 'circle-radius': 12, 'circle-color': colors.primary, 'circle-stroke-width': 3, 'circle-stroke-color': colors.surface }}/></GeoJSONSource>}</Map>}<Text style={ui.muted}>{selected ? 'Ausgewählt: ' + lat.toFixed(5) + ', ' + lon.toFixed(5) : 'Noch kein Standort ausgewählt.'}</Text></View>;
}
