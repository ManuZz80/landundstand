import { useEffect, useState } from 'react';
import { Linking, Text, View } from 'react-native';
import { Camera, GeoJSONSource, Layer, Map } from '@maplibre/maplibre-react-native';
import { nativeRequest } from '../data/native';
import { bikeCore, tourCore, type Snapshot } from '../data/tour';
import { useSearch } from '../data/SearchProvider';
import { Button, Page, Status } from './common';
import { DocumentActions } from './DocumentActions';
import { colors, ui } from '../theme';
export function SharedTour({ token }: { token: string }) {
  const { mapStyle } = useSearch();
  const [data, setData] = useState<Snapshot>();
  const [error, setError] = useState('');
  const [revision, setRevision] = useState(0);
  useEffect(() => {
    let live = true;
    const load = async () => { await nativeRequest('/routenplaner'); const response = await nativeRequest<Snapshot & { error?: string }>('/api/routenplan', { bike_share: 'load', token }); if (response.data.error) throw new Error(response.data.error); return response.data; };
    void load().then(value => { if (live) setData(value); }).catch(e => { if (live) setError(e.message); });
    return () => { live = false; };
  }, [token, revision]);
  const open = async (url: string) => { try { await Linking.openURL(url); } catch { setError('Keine passende App gefunden. Bitte speichere die GPX-Datei oder öffne sie über „Teilen / Öffnen mit“.'); } };
  return <Page title="Geteilte Fahrradtour"><Status loading={!data && !error} error={error} retry={() => { setError(''); setRevision(value => value + 1); }}/>{data && <><Text style={ui.heading}>{(data.distance / 1000).toFixed(1)} km · {tourCore.formatDuration(data.distance * 3.6 / data.speed + data.stops.length * 900)}</Text><Status {...mapStyle}/>{mapStyle.data && <Map style={{ height: 320 }} mapStyle={mapStyle.data}><Camera initialViewState={{ center: data.via[0]!, zoom: 11 }}/><GeoJSONSource id="shared-tour" data={{ type: 'Feature', properties: {}, geometry: { type: 'LineString', coordinates: data.track } }}><Layer minzoom={0} maxzoom={24} layerIndex={10000} id="shared-tour-line" type="line" paint={{ 'line-color': colors.primary, 'line-width': 5 }}/></GeoJSONSource></Map>}{data.stops.map((stop, index) => <View key={index} style={ui.panel}><Text style={ui.heading}>{index + 1}. {stop.name}</Text><Text style={ui.muted}>{stop.locality}</Text><Button title="Fahrradnavigation zu diesem Stopp" secondary onPress={() => void open('google.navigation:q=' + stop.point[1] + ',' + stop.point[0] + '&mode=b')}/></View>)}<Button title="Fahrradnavigation zum Ziel" onPress={() => { const point = data.via[data.via.length - 1]!; void open('google.navigation:q=' + point[1] + ',' + point[0] + '&mode=b'); }}/><Text style={ui.body}>Die vollständige geplante Strecke kannst du als GPX speichern und in eine Fahrrad-Navigations-App übernehmen.</Text><DocumentActions source={{ text: bikeCore.gpx(data), mime: 'application/gpx+xml', name: 'Land-und-Stand-Fahrradtour.gpx' }}/></>}</Page>;
}
