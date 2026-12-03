import { useEffect, useMemo, useRef, useState } from 'react';
import { ActivityIndicator, Modal, Platform, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Camera, GeoJSONSource, Layer, Map, Marker, ViewAnnotation, type CameraRef, type MapRef } from '@maplibre/maplibre-react-native';
import { deviceLocation } from '../data/deviceLocation';
import { router } from 'expo-router';
import { markers, type MarkerGroup } from '../data/markers';
import { brandenburgBoundary, brandenburgBounds, overviewCamera } from '../data/mapBounds';
import { useSearch } from '../data/SearchProvider';
import type { Stand } from '../data/types';
import { colors, ui } from '../theme';
import { Brand, Button, showLocationError, Status } from './common';
import { SearchControls } from './SearchControls';
import { StandCard } from './StandCard';

// The installed overview needs no network. The live map takes over as its style becomes available.
const overviewStyle: import('@maplibre/maplibre-react-native').StyleSpecification = {
  version: 8,
  sources: {
    overview: {
      type: 'geojson',
      data: require('../../assets/brandenburg-overview.json') as GeoJSON.FeatureCollection,
      attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> · OpenFreeMap',
    },
  },
  layers: [
    { id: 'regional-background', type: 'background', paint: { 'background-color': '#f5f2e8' } },
    { id: 'regional-lakes', type: 'fill', source: 'overview', filter: ['==', ['get', 'kind'], 'water'], paint: { 'fill-color': '#a7ccdf' } },
    { id: 'regional-rivers', type: 'line', source: 'overview', filter: ['==', ['get', 'kind'], 'waterway'], paint: { 'line-color': '#96bfd3', 'line-width': 1.5 } },
    { id: 'regional-roads', type: 'line', source: 'overview', filter: ['==', ['get', 'kind'], 'transportation'], paint: { 'line-color': '#cdad88', 'line-width': 1.2 } },
  ],
};
export function StandMap() {
  const { config, mapStyle, stands, search } = useSearch();
  const camera = useRef<CameraRef>(null);
  const map = useRef<MapRef>(null);
  const [mapSize, setMapSize] = useState({ width: 0, height: 0 });
  const overview = useMemo(() => overviewCamera(mapSize.width, mapSize.height), [mapSize]);
  const [atOverview, setAtOverview] = useState(true);
  const pendingCamera = useRef<{ center: [number, number]; zoom: number } | null>(null);
  const lastSearchOrigin = useRef('');
  const viewport = useRef({ center: [13.4, 52.4] as [number, number], zoom: 6.7 });
  const [group, setGroup] = useState<MarkerGroup | null>(null);
  const [selected, setSelected] = useState<Stand | null>(null);
  const [searchOpen, setSearchOpen] = useState(false);
  const [legendOpen, setLegendOpen] = useState(false);
  const [gpsPosition, setGpsPosition] = useState<[number, number]>();
  const [locating, setLocating] = useState(false);
  const [mapError, setMapError] = useState(false);
  const [mapRevision, setMapRevision] = useState(0);
  const [initialView, setInitialView] = useState<{ center: [number, number]; zoom: number } | undefined>();
  const [ready, setReady] = useState(false);
  const [tileWarning, setTileWarning] = useState(false);
  const [locationNotice, setLocationNotice] = useState('');
  const originLatitude = stands.data?.meta.search_origin?.latitude;
  const originLongitude = stands.data?.meta.search_origin?.longitude;
  const searchKey = JSON.stringify([search.q, search.place_id, search.lat, search.lon]);
  useEffect(() => {
    if (!ready || originLatitude === undefined || originLongitude === undefined || lastSearchOrigin.current === searchKey) return;
    lastSearchOrigin.current = searchKey;
    void camera.current?.setStop({ center: [originLongitude, originLatitude], zoom: 10, duration: 600 }).catch(() => setLocationNotice('Der Suchort konnte noch nicht zentriert werden.'));
  }, [ready, searchKey, originLatitude, originLongitude]);
  // Android draws ViewAnnotation into the map renderer instead of moving a sibling view on each frame.
  const StandPin = Platform.OS === 'android' ? ViewAnnotation : Marker;
  const groups = useMemo(() => markers.groups(stands.data?.data || []), [stands.data]);
  const activeStyle = mapStyle.data || overviewStyle;
  const topLayer = activeStyle.layers.at(-1)?.id;
  const locate = async () => {
    if (locating) return;
    setLocating(true); setLocationNotice('');
    try {
      const location = await deviceLocation();
      setGpsPosition(location.point);
      const target = { center: location.point, zoom: location.approximate ? 12 : 13 };
      // This button is a camera action, never a stand filter or backend request.
      lastSearchOrigin.current = searchKey;
      if (ready && camera.current) await camera.current.setStop({ ...target, duration: 650 });
      else pendingCamera.current = target;
      setLocationNotice(location.recent ? 'Letzte kürzlich ermittelte Position.' : location.approximate ? 'Dein Standort ist nur ungefähr freigegeben.' : '');
    } catch (error) { showLocationError(error, () => void locate()); }
    finally { setLocating(false); }
  };
  const styleLoaded = () => {
    setReady(true); setMapError(false); setTileWarning(false);
    if (pendingCamera.current) {
      const target = pendingCamera.current; pendingCamera.current = null;
      void camera.current?.setStop({ ...target, duration: 650 }).catch(() => setLocationNotice('Bitte tippe erneut auf Mein Standort.'));
    }
  };
  return <SafeAreaView edges={['top', 'left', 'right']} style={ui.screen}><Brand/>
    <View style={styles.toolbar}><Button title="Ort & Filter" onPress={() => setSearchOpen(true)}/><Button title={locating ? 'GPS …' : 'Mein Standort'} secondary disabled={locating} onPress={() => void locate()}/></View>
    <View style={styles.map} onLayout={event => setMapSize({ width: event.nativeEvent.layout.width, height: event.nativeEvent.layout.height })}>
      {mapSize.width > 0 && mapSize.height > 0 && <Map key={mapRevision} ref={map} mapStyle={activeStyle} style={styles.map} attribution compass dragPan={!atOverview} onRegionDidChange={event => {
        viewport.current = { center: event.nativeEvent.center, zoom: event.nativeEvent.zoom };
        const isOverview = event.nativeEvent.zoom <= overview.zoom + 0.02;
        setAtOverview(isOverview);
        if (isOverview && (Math.abs(event.nativeEvent.center[0] - overview.center[0]) > 0.0001 || Math.abs(event.nativeEvent.center[1] - overview.center[1]) > 0.0001)) void camera.current?.setStop({ ...overview, duration: 0 });
      }} onWillStartLoadingMap={() => setReady(false)} onDidFinishLoadingStyle={styleLoaded} onDidFinishLoadingMap={() => setTileWarning(false)} onDidFailLoadingMap={() => { if (ready) setTileWarning(true); else setMapError(true); }}>
        <Camera ref={camera} initialViewState={initialView || overview} minZoom={overview.zoom} maxZoom={19} maxBounds={brandenburgBounds}/>
        {ready && <GeoJSONSource id="brandenburg-boundary" data={brandenburgBoundary}>
          <Layer id="brandenburg-area" afterId={topLayer} minzoom={0} maxzoom={24} type="fill" paint={{ 'fill-color': '#2E7D32', 'fill-opacity': 0.055 }}/>
          <Layer id="brandenburg-outline" afterId="brandenburg-area" minzoom={0} maxzoom={24} type="line" paint={{ 'line-color': '#D96F4A', 'line-width': ['interpolate', ['linear'], ['zoom'], 5, 2, 10, 4], 'line-opacity': 0.95 }}/>
        </GeoJSONSource>}
        {ready && groups.map(item => <StandPin key={item.key + ':' + item.operation + ':' + item.label} id={'stand-' + item.key} lngLat={[item.longitude, item.latitude]} onPress={() => {
          if (item.entries.length === 1) setSelected(item.entries[0]!.item); else setGroup(item);
        }}><View collapsable={false} accessibilityLabel={item.entries.length > 1 ? item.entries.length + ' Verkaufsstellen an diesem Ort' : item.entries[0]!.item.name} style={[styles.marker, { backgroundColor: item.operation === 'closed' ? markers.presentation.closed.color : markers.presentation.regular.color }]}>
          {item.operation === 'mixed' && <View style={[StyleSheet.absoluteFill, { flexDirection: 'row' }]}><View style={{ flex: 1 }}/><View style={{ flex: 1, backgroundColor: markers.presentation.closed.color }}/></View>}
          {item.label === '●' ? <View style={styles.markerDot}/> : <Text style={styles.markerCount}>{item.label}</Text>}
        </View></StandPin>)}
        {ready && gpsPosition && <GeoJSONSource id="my-location" data={{ type: 'Point', coordinates: gpsPosition }}><Layer id="gps-dot" type="circle" paint={{ 'circle-radius': 7, 'circle-color': '#2467a6', 'circle-stroke-width': 3, 'circle-stroke-color': '#ffffff' }}/></GeoJSONSource>}
      </Map>}
      {(stands.loading || config.loading || (config.data && mapStyle.loading)) && <View style={styles.spinner}><ActivityIndicator color={colors.primary} accessibilityLabel="Stände werden geladen"/></View>}
      {!mapStyle.data && !mapStyle.loading && <View style={styles.notice}><Status {...(config.error ? config : mapStyle)}/></View>}
      {mapError && !ready && <View style={styles.notice}><Text style={ui.body}>Der Kartenstil ist nicht verfügbar. Deine Standliste bleibt erhalten.</Text><Button title="Karte erneut laden" onPress={() => { setMapError(false); setInitialView(viewport.current); mapStyle.retry(); setMapRevision(value => value + 1); }}/></View>}

    </View>
    <View style={styles.footer}>{(stands.error || mapStyle.error || tileWarning) && <Text accessibilityLiveRegion="polite" style={ui.muted}>{stands.data ? 'Gespeicherte Stände verfügbar. Aktualisierung derzeit nicht möglich.' : stands.error || 'Einzelne Kartenbereiche konnten nicht geladen werden.'}</Text>}{locationNotice !== '' && <Text style={ui.muted}>{locationNotice}</Text>}{!stands.loading && !stands.error && stands.data?.data.length === 0 && <Text style={ui.body}>{search.lat || search.q || search.place_id ? 'Keine passenden Stände im Umkreis von ' + (search.radius || '20') + ' km. Vergrößere den Umkreis oder prüfe die Filter.' : 'Keine passenden veröffentlichten Stände. Prüfe die Filter.'}</Text>}<Text style={ui.muted}>{stands.data ? stands.data.data.length + ' Stände' + (search.lat ? ' · ' + (search.radius || '20') + ' km um deinen Standort' : '') : 'Stände in Brandenburg'}</Text><View style={ui.row}>{stands.error && <Button title="Stände erneut laden" compact secondary disabled={stands.loading} onPress={stands.retry}/>}<Button title="Legende" secondary onPress={() => setLegendOpen(true)}/><Button title="Als Liste" secondary onPress={() => router.navigate('/discover')}/></View></View>
    <Modal visible={searchOpen} animationType="slide" onRequestClose={() => setSearchOpen(false)}><SafeAreaView style={ui.screen}><ScrollView contentContainerStyle={ui.content}><Text style={ui.title}>Stände suchen</Text><Status {...config}/><SearchControls onShowMap={() => setSearchOpen(false)} onSearchComplete={() => setSearchOpen(false)}/></ScrollView></SafeAreaView></Modal>
    <Modal visible={legendOpen} animationType="slide" onRequestClose={() => setLegendOpen(false)}><SafeAreaView style={ui.screen}><ScrollView contentContainerStyle={ui.content}><Text style={ui.title}>Kartenlegende</Text>{(['regular','closed','mixed'] as const).map(operation=><View key={operation} style={ui.row}><View style={{width:20,height:20,borderRadius:10,borderWidth:2,borderColor:'#fff',overflow:'hidden',flexDirection:'row'}}><View style={{flex:1,backgroundColor:operation==='closed'?markers.presentation.closed.color:markers.presentation.regular.color}}/><View style={{flex:1,backgroundColor:operation==='regular'?markers.presentation.regular.color:markers.presentation.closed.color}}/>{operation!=='mixed'&&<Text style={{position:'absolute',width:16,height:16,textAlign:'center',color:'#fff',fontSize:9,lineHeight:16}}>●</Text>}</View><Text style={ui.body}>{markers.presentation[operation].label}</Text></View>)}<Text style={ui.muted}>{markers.presentation.help}</Text><Text style={ui.muted}>Grundkarte: © OpenStreetMap-Mitwirkende (ODbL), OpenFreeMap. Landesgrenze: © BKG 2025 · Datenlizenz Deutschland – Namensnennung 2.0 (dl-de/by-2-0).</Text><Button title="Legende schließen" cancel onPress={() => setLegendOpen(false)}/></ScrollView></SafeAreaView></Modal>
    <Modal visible={Boolean(group)} transparent animationType="slide" onRequestClose={()=>setGroup(null)}><View style={styles.backdrop}><Pressable style={StyleSheet.absoluteFill} accessibilityRole="button" accessibilityLabel="Zurück zur Karte" onPress={() => setGroup(null)}/><SafeAreaView style={styles.sheet} edges={['bottom','left','right']}><ScrollView contentContainerStyle={ui.content}><Text style={ui.heading}>Verkaufsstellen an diesem Ort</Text>{group?.entries.map(({item,point},i)=><Button key={item.public_id+'-'+i} title={item.name+' · '+(point.label || item.locality)} secondary onPress={()=>{setGroup(null);setSelected(item);}}/>)}<Button title="Schließen" cancel secondary onPress={()=>setGroup(null)}/></ScrollView></SafeAreaView></View></Modal>
    <Modal visible={Boolean(selected)} transparent animationType="slide" onRequestClose={() => setSelected(null)}><View style={styles.backdrop}><Pressable style={StyleSheet.absoluteFill} accessibilityRole="button" accessibilityLabel="Zurück zur Karte" onPress={() => setSelected(null)}/><SafeAreaView style={styles.sheet} edges={['bottom', 'left', 'right']}><ScrollView contentContainerStyle={ui.content}>{selected && <StandCard stand={selected} onOpen={() => setSelected(null)}/>}<Button title="Zurück zur Karte" secondary onPress={() => setSelected(null)}/></ScrollView></SafeAreaView></View></Modal>
  </SafeAreaView>;
}
const styles = StyleSheet.create({ marker: { width: 44, height: 44, borderRadius: 22, borderWidth: 3, borderColor: '#ffffff', overflow: 'hidden', alignItems: 'center', justifyContent: 'center' }, markerDot: { width: 6, height: 6, borderRadius: 3, backgroundColor: '#ffffff' }, markerCount: { color: '#ffffff', fontSize: 14, fontWeight: '900', textAlign: 'center' }, map: { flex: 1, overflow: 'hidden', minHeight: 120, backgroundColor: colors.pale }, toolbar: { flexDirection: 'row', flexWrap: 'wrap', padding: 12, gap: 12 }, footer: { padding: 12, gap: 8, backgroundColor: colors.surface }, spinner: { position: 'absolute', top: 12, right: 12, backgroundColor: colors.surface, borderRadius: 24, padding: 12 }, notice: { position: 'absolute', top: 12, left: 12, right: 12 }, backdrop: { flex: 1, justifyContent: 'flex-end', backgroundColor: '#00000055' }, sheet: { backgroundColor: colors.background, maxHeight: '75%', borderTopLeftRadius: 20, borderTopRightRadius: 20 } });
