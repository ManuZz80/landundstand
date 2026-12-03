import { bicycleNavigationUrl, standNavigationUrl } from '../data/navigation';
import { useEffect, useEffectEvent, useRef, useState } from 'react';
import { Alert, Linking, Platform, Pressable, Share, Text, TextInput, View } from 'react-native';
import { useLocalSearchParams } from 'expo-router';
import { Camera, GeoJSONSource, Layer, Map, type CameraRef, type InitialViewState } from '@maplibre/maplibre-react-native';
import { Button, Page, Status } from '../components/common';
import { SharedTour } from '../components/SharedTour';
import { TourPointPicker } from '../components/TourPointPicker';
import { TourStop, RemoveStopButton } from '../components/TourStop';
import { DocumentActions } from '../components/DocumentActions';
import { bikeCore, routeRequest, tourCore, type Plan, type Point, type Route, type TourState, type Waypoint } from '../data/tour';
import { deviceLocation } from '../data/deviceLocation';
import { nativeRequest } from '../data/native';
import { request } from '../data/client';
import { useSearch } from '../data/SearchProvider';
import { useFavorites } from '../data/FavoritesProvider';
import type { Stand } from '../data/types';
import { colors, ui } from '../theme';

let savedDraft:{start?:Waypoint;end?:Waypoint;stops:Waypoint[];vehicle:'car'|'bike';loopKm:number}={stops:[],vehicle:'car',loopKm:0};
export default function TourScreen() {
  const { shared } = useLocalSearchParams<{ shared?: string }>();
  return shared ? <SharedTour key={shared} token={shared}/> : <TourPlanner/>;
}
const routeMapPadding = { top: 40, right: 40, bottom: 40, left: 40 };
function routeBounds(coordinates: number[][]): [number, number, number, number] {
  const longitudes = coordinates.map(point => point[0]!);
  const latitudes = coordinates.map(point => point[1]!);
  return [Math.min(...longitudes), Math.min(...latitudes), Math.max(...longitudes), Math.max(...latitudes)];
}

function routeCamera(tour: TourState): InitialViewState {
  // Moving the iOS camera during style loading can cancel the first tile requests.
  return Platform.OS === 'ios'
    ? { bounds: routeBounds(tour.route.geometry.coordinates), padding: routeMapPadding }
    : { center: tour.start, zoom: 10 };
}

function TourPlanner() {
  const params = useLocalSearchParams<{ stand?: string }>();
  const { config, mapStyle } = useSearch(); const favorites = useFavorites(); const camera = useRef<CameraRef>(null);
  const [start, setStart] = useState<Waypoint | undefined>(savedDraft.start); const [end, setEnd] = useState<Waypoint | undefined>(savedDraft.end);
  const [vehicle, setVehicle] = useState<'car' | 'bike'>(savedDraft.vehicle); const [loopKm, setLoopKm] = useState(savedDraft.loopKm); const [speed, setSpeed] = useState(19);
  const [loopDraft, setLoopDraft] = useState('25'); const [favor, setFavor] = useState(false); const [autoCount, setAutoCount] = useState('0');
  const [productsOpen, setProductsOpen] = useState(false);
  const [category, setCategory] = useState(''); const [plan, setPlan] = useState<Plan>(); const [ids, setIds] = useState<number[]>([]);
  const [tour, setTour] = useState<TourState>(); const [busy, setBusy] = useState(false); const [error, setError] = useState(''); const [gpx, setGpx] = useState(false);
  const [extraStops,setExtraStops]=useState<Waypoint[]>(savedDraft.stops);
  const [autoCalculate,setAutoCalculate]=useState(false);const generation=useRef(0);
  const current=useRef({start,end});useEffect(()=>{current.current={start,end};},[start,end]);
  useEffect(()=>{savedDraft={start,end,stops:extraStops,vehicle,loopKm};},[start,end,extraStops,vehicle,loopKm]);
  const invalidate = () => { generation.current++;setBusy(false);setPlan(undefined); setTour(undefined); setIds([]); setGpx(false); };
  const isEndpoint=(point:Point)=>point.join()===start?.point.join()||point.join()===end?.point.join();
  useEffect(()=>{if(!params.stand)return;let live=true;
    void request<Stand[]>('/favorites?ids='+encodeURIComponent(params.stand)).then(result=>{
      if(!live)return;const stand=result.data[0];if(!stand)throw new Error('Dieser Stand ist derzeit nicht verfügbar.');
      const incoming:Waypoint={id:stand.public_id,name:stand.name+' · '+stand.locality,point:[stand.longitude,stand.latitude]};
      const accept=()=>{invalidate();setLoopKm(0);setEnd(incoming);setExtraStops(rows=>rows.filter(row=>row.point.join()!==incoming.point.join()));setAutoCalculate(true);
        if(!current.current.start)void deviceLocation(false).then(location=>{if(live&&!current.current.start)setStart({name:'Mein Standort',point:location.point});}).catch(()=>undefined);};
      if(current.current.end&&current.current.end.point.join()!==incoming.point.join())Alert.alert('Ziel bereits gewählt',current.current.end.name,[{text:'Abbrechen',style:'cancel'},{text:'Neues Ziel',onPress:accept},{text:'Als Zwischenstopp',onPress:()=>{invalidate();setExtraStops(rows=>rows.some(row=>row.point.join()===incoming.point.join())?rows:[...rows,incoming]);setAutoCalculate(true);}}]);else accept();
    }).catch(e=>{if(live)setError(e.message);});return()=>{live=false;};
  },[params.stand]);
  const calculate = async () => {
    if (!start || (!loopKm && !end) || busy) return; const run=++generation.current;setBusy(true); setError(''); setTour(undefined); setGpx(false);
    try {
      await nativeRequest('/routenplaner');
      const result = await routeRequest<Plan>({ mode: 'browse', vehicle, category, points: [start.point, loopKm ? start.point : end!.point], wanted: [...new Set([...(favor ? favorites.ids : []),...extraStops.flatMap(stop=>stop.id?[stop.id]:[])])], ...(loopKm ? { loopKm } : {}) });
      const selected=extraStops.filter(stop=>!isEndpoint(stop.point)).map(stop=>result.candidates.findIndex(candidate=>candidate.id===stop.id&&candidate.point.join()===stop.point.join())+2);
      if(selected.includes(1))throw new Error('Ein gewählter Zwischenstopp ist für diese Strecke nicht verfügbar. Bitte entferne ihn oder wähle einen anderen Stand.');
      if(vehicle==='bike')for(const id of bikeCore.ranked(result,new Set(favor?favorites.ids:[]),speed).filter(id=>!isEndpoint(result.candidates[id-2]!.point)).slice(0,Math.max(0,Math.min(45,Number(autoCount)||0))))if(!selected.includes(id))selected.push(id);
      const state: TourState = { plan: result, start: start.point, end: loopKm ? start.point : end!.point, ids: selected, loopKm, speed, route: result.route };
      if(selected.length&&vehicle==='bike'&&extraStops.length){const queue=[...selected];state.viaItems=bikeCore.path(state).map(item=>{if(!item.id)return item;const id=queue.shift()!;return {id,point:result.candidates[id-2]!.point};});}
      if (selected.length) state.route = await tourCore.roadTrip(vehicle==='bike'?bikeCore.path(state).map(item=>item.point):[state.start,...selected.map(id=>result.candidates[id-2]!.point),state.end], async points => (await routeRequest<{ route: Route }>({ mode: 'route', vehicle, points })).route);
      if(run!==generation.current)return;setPlan(result); setIds(selected); setTour(state);setExtraStops(selected.map(id=>{const candidate=result.candidates[id-2]!;return {id:candidate.id,name:candidate.name,point:candidate.point};}));
      const coords = result.route.geometry.coordinates; const middle = coords[Math.floor(coords.length / 2)]; if (middle) camera.current?.flyTo({ center: [middle[0]!, middle[1]!], zoom: 10 });
    } catch (e) { if(run===generation.current)setError((e as Error).message); }
    finally { if(run===generation.current)setBusy(false); }
  };
  const autoRoute=useEffectEvent(()=>{setAutoCalculate(false);void calculate();});
  useEffect(()=>{if(autoCalculate&&start&&(end||loopKm)&&!busy){const timer=setTimeout(()=>autoRoute(),0);return()=>clearTimeout(timer);}},[autoCalculate,start,end,loopKm,busy]);
  const routeStops = async (selected: number[], fixed=false) => {
    if (!plan || !start || (!loopKm && !end) || busy) return; const run=++generation.current;selected=selected.filter(id=>plan.candidates[id-2]&&!isEndpoint(plan.candidates[id-2]!.point));setBusy(true); setError(''); setGpx(false);
    try {
      const ordered = fixed || vehicle === 'bike' || selected.some(id => id >= 47) ? selected : tourCore.orderStops(plan, selected);
      if (!ordered) throw new Error('Die ausgewählten Stopps lassen sich nicht zu einer passenden Route verbinden.');
      const state: TourState = { plan, start: start.point, end: loopKm ? start.point : end!.point, ids: ordered, loopKm, speed, route: plan.route };
      if(fixed&&vehicle==='bike'){const queue=[...ordered];state.viaItems=bikeCore.path(tour || state).filter(item=>!item.id||queue.length>0).map(item=>{if(!item.id)return item;const id=queue.shift()!;return {id,point:plan.candidates[id-2]!.point};});}
      const points: Point[] = vehicle === 'bike' ? bikeCore.path(state).map(item => item.point) : [state.start, ...ordered.map(id => plan.candidates[id - 2]!.point), state.end];
      state.route = await tourCore.roadTrip(points, async section => (await routeRequest<{ route: Route }>({ mode: 'route', vehicle, points: section })).route);
      if(run!==generation.current)return;setTour(state); setIds(ordered);setExtraStops(ordered.map(id=>{const candidate=plan.candidates[id-2]!;return {id:candidate.id,name:candidate.name,point:candidate.point};}));
    } catch (e) { if(run===generation.current)setError((e as Error).message); }
    finally { if(run===generation.current)setBusy(false); }
  };
  const recommend = () => { if (!plan) return; const selected = vehicle === 'bike' ? bikeCore.ranked(plan, new Set(favor ? favorites.ids : []), speed).slice(0, 3) : tourCore.options(plan, [], 10000, new Set(favor ? favorites.ids : []), new Set()).slice(0, 3).map(option => option.index); void routeStops(selected); };
  const alternative = async () => {
    if (!tour || busy) return; const run=++generation.current;setBusy(true); setError('');
    try {
      const points = vehicle === 'bike' ? bikeCore.path(tour).map(item => item.point) : [tour.start, ...tour.ids.map(id => tour.plan.candidates[id - 2]!.point), tour.end];
      const route = await tourCore.alternateTrip(points, tour.route, async section => (await routeRequest<{ routes: Route[] }>({ mode: 'alternatives', vehicle, points: section })).routes, async section => (await routeRequest<{ route: Route }>({ mode: 'route', vehicle, points: section })).route, undefined, !!loopKm);
      if (!route) throw new Error('Für diese Auswahl wurde keine andere geeignete Strecke gefunden.');
      if(run!==generation.current)return;setTour({ ...tour, route }); setGpx(false);
    } catch (e) { if(run===generation.current)setError((e as Error).message); } finally { if(run===generation.current)setBusy(false); }
  };
  const shareTour = async () => {
    if (!tour) return; setBusy(true);
    try { const result = await nativeRequest<{ url: string; error?: string }>('/api/routenplan', { bike_share: 'save', snapshot: JSON.stringify(bikeCore.snapshot(tour)) }); if (result.data.error) throw new Error(result.data.error); await Share.share({ message: 'Meine Fahrradtour mit Land & Stand: ' + result.data.url }); }
    catch (e) { setError((e as Error).message); }
    finally { setBusy(false); }
  };
  const navigate = async () => {
    if (!tour) return;
    const items = vehicle === 'bike' ? bikeCore.path(tour).map(item => item.point) : [tour.start, ...tour.ids.map(id => tour.plan.candidates[id - 2]!.point), tour.end];
    const next = items[1]!;
    try { if (vehicle === 'bike') await Linking.openURL(bicycleNavigationUrl(next)); else await Linking.openURL(tourCore.links(tour.start, items.slice(1, -1), tour.end)[0]!); }
    catch { Alert.alert('Navigation', 'Keine passende Navigations-App gefunden. Du kannst die GPX-Datei speichern oder mit einer App öffnen.'); setGpx(true); }
  };
  return <Page title="Deine Tour am Wegesrand"><Text style={ui.body}>Plane eine Strecke oder Fahrradrunde und ergänze passende Verkaufsstände.</Text><View style={ui.row}>{(['car', 'bike'] as const).map(mode => <Button key={mode} title={(vehicle === mode ? '✓ ' : '') + (mode === 'car' ? 'Auto' : 'Fahrrad')} secondary onPress={() => { invalidate(); setVehicle(mode); setLoopKm(0); }}/>)}</View><TourPointPicker label="Start" value={start} onChange={value => { invalidate(); setStart(value); }}/><View style={{ gap: 8 }}><Text style={ui.heading}>{extraStops.length ? 'Zwischenstopps (' + extraStops.length + ')' : 'Zwischenstopps'}</Text><Text style={ui.muted}>{extraStops.length ? 'Diese Stände liegen in deiner geplanten Reihenfolge zwischen Start und Ziel.' : 'Optional: Ergänze einen Stand auf dem Weg zu deinem Ziel.'}</Text>{extraStops.map((stop,index)=><TourStop key={stop.id+':'+index} stop={stop} index={index} count={extraStops.length} disabled={busy} onRemove={()=>{invalidate();setExtraStops(rows=>rows.filter((_,i)=>i!==index));}} onMove={direction=>{if(tour){const next=[...ids];[next[index],next[index+direction]]=[next[index+direction]!,next[index]!];void routeStops(next,true);}else{invalidate();setExtraStops(rows=>{const next=[...rows];[next[index],next[index+direction]]=[next[index+direction]!,next[index]!];return next;});}}}/>)}</View><TourPointPicker label={extraStops.length ? 'Weiteren Zwischenstopp hinzufügen' : 'Zwischenstopp hinzufügen'} standsOnly onChange={value=>{if(isEndpoint(value.point)){setError('Dieser Stand ist bereits Start oder Ziel.');return;}invalidate();setExtraStops(rows=>rows.some(row=>row.point.join()===value.point.join())?rows:[...rows,value]);}}/><View style={ui.compactPanel}>
      <Pressable accessibilityRole="button" accessibilityState={{ expanded: productsOpen }}
        onPress={() => setProductsOpen(open => !open)} style={{ minHeight: 44, flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' }}>
        <Text style={ui.actionText}>Produkte unterwegs{category ? ' · ' + (config.data?.data.categories.find(item => item.slug === category)?.name || category) : ''}</Text>
        <Text accessible={false} style={ui.actionText}>{productsOpen ? '⌃' : '⌄'}</Text>
      </Pressable>
      {productsOpen && <View style={ui.row}>{[{ slug: '', name: 'Alle Produkte' }, ...(config.data?.data.categories || [])].map(item => <Button key={item.slug} title={(category === item.slug ? '✓ ' : '') + item.name} secondary onPress={() => { invalidate(); setCategory(item.slug); }}/>)}</View>}
    </View>{!loopKm && <TourPointPicker label="Ziel" value={end} onChange={value => { invalidate(); setEnd(value); }}/ >}{vehicle === 'bike' && <><Text style={ui.heading}>Streckentour oder Rundtour</Text><View style={ui.row}>{[0, 5, 10, 20, 30, 50, 75, 100].map(km => <Button key={km} title={(loopKm === km ? '✓ ' : '') + (km ? km + ' km Runde' : 'Streckentour')} secondary onPress={() => { invalidate(); setLoopKm(km); }}/>)}</View><View style={ui.row}>{[14, 19, 24].map(pace => <Button key={pace} title={(speed === pace ? '✓ ' : '') + pace + ' km/h'} secondary onPress={() => { setSpeed(pace); if (tour) setTour({ ...tour, speed: pace }); }}/>)}</View></>}<Button title="Tour berechnen" disabled={busy || !start || (!loopKm && !end)} onPress={() => void calculate()}/><Button title={(favor ? '✓ ' : '') + 'Lieblingsstände bei Vorschlägen bevorzugen'} secondary onPress={() => { invalidate(); setFavor(value => !value); }}/>{vehicle === 'bike' && <View style={{ gap: 8 }}><Text style={ui.body}>Stände automatisch einplanen (0–45)</Text><TextInput accessibilityLabel="Anzahl automatisch eingeplanter Stände" style={ui.input} keyboardType="number-pad" value={autoCount} onChangeText={value => { invalidate(); setAutoCount(value.replace(/[^0-9]/g, '').slice(0, 2)); }}/>{loopKm > 0 && <><Text style={ui.body}>Gewünschte Rundtourlänge (5–100 km)</Text><TextInput accessibilityLabel="Rundtourlänge in Kilometern" style={ui.input} keyboardType="number-pad" value={loopDraft} onChangeText={value => setLoopDraft(value.replace(/[^0-9]/g, '').slice(0, 3))}/><Button title="Eigene Länge übernehmen" secondary disabled={Number(loopDraft) < 5 || Number(loopDraft) > 100} onPress={() => { invalidate(); setLoopKm(Number(loopDraft)); }}/></>}</View>}<Status loading={busy} error={error} retry={() => void calculate()}/>{tour && <><View style={ui.panel}><Text style={ui.heading}>{(tour.route.distance / 1000).toFixed(1)} km · {tourCore.formatDuration(vehicle === 'bike' ? tour.route.distance * 3.6 / speed + ids.length * 900 : tour.route.duration)}</Text><Text style={ui.muted}>{ids.length} Zwischenstopps{vehicle === 'bike' ? ' · einschließlich 15 Minuten Aufenthalt je Stand' : ''}</Text><Button title="Navigation starten" disabled={busy} onPress={() => void navigate()}/><Status {...mapStyle}/>{mapStyle.data && <Map key={JSON.stringify(tour.route.geometry.coordinates)} style={{ height: 300 }} mapStyle={mapStyle.data} onDidFinishLoadingStyle={Platform.OS === 'ios' ? undefined : () => { void camera.current?.fitBounds(routeBounds(tour.route.geometry.coordinates), { padding: routeMapPadding, duration: 0 }); }}><Camera ref={camera} initialViewState={routeCamera(tour)}/><GeoJSONSource id="tour-route" data={{ type: 'Feature', properties: {}, geometry: tour.route.geometry }}><Layer minzoom={0} maxzoom={24} layerIndex={10000} id="tour-route-line" type="line" paint={{ 'line-color': colors.primary, 'line-width': 5 }}/></GeoJSONSource></Map>}<Button title="Andere Strecke versuchen" secondary disabled={busy} onPress={() => void alternative()}/><Text style={ui.muted}>{vehicle === 'bike' ? 'Die Navigation öffnet die nächste Etappe in einer Fahrrad-Navigations-App. Die vollständige Strecke kannst du als GPX übernehmen.' : 'Die Navigations-App berechnet die Strecke selbst. Öffne bei längeren Touren die folgenden Abschnitte nacheinander.'}</Text>{vehicle === 'car' && tourCore.links(tour.start, tour.ids.map(id => tour.plan.candidates[id - 2]!.point), tour.end).map((link, index, all) => all.length > 1 ? <Button key={index} title={'Navigationsabschnitt ' + (index + 1) + ' von ' + all.length} secondary onPress={() => void Linking.openURL(link).catch(() => setGpx(true))}/> : null)}{tour.ids.map(id => { const stop = tour.plan.candidates[id - 2]!; return <Button key={id} title={'Navigation: ' + stop.name} secondary onPress={() => void Linking.openURL(standNavigationUrl(stop.point)).catch(() => setGpx(true))}/>; })}<Button title="GPX speichern / in Fahrrad-App öffnen" secondary onPress={() => setGpx(value => !value)}/>{gpx && <DocumentActions source={{ text: bikeCore.gpx(bikeCore.snapshot(tour)), mime: 'application/gpx+xml', name: 'Land-und-Stand-Tour.gpx' }}/ >}{vehicle === 'bike' && <><Text style={ui.muted}>Beim Erstellen eines Freigabelinks wird die Tour mit Start, Ziel und Stopps für 14 Tage gespeichert. Wer den Link hat, kann sie öffnen.</Text><Button title="Freigabelink erstellen & teilen" secondary disabled={busy} onPress={() => void shareTour()}/></>}</View><Button title="Bis zu drei passende Stopps vorschlagen" secondary disabled={busy} onPress={recommend}/>{plan?.candidates.map((candidate, index) => isEndpoint(candidate.point)?null: <View key={candidate.id + ':' + index} style={ui.panel}><Text style={ui.heading}>{candidate.name}</Text><Text style={ui.muted}>{candidate.locality}{candidate.hours ? ' · ' + candidate.hours : ''}</Text>{ids.includes(index + 2) ? <View style={ui.row}><Text style={[ui.muted,{flex:1}]}>Als Zwischenstopp eingeplant</Text><RemoveStopButton name={candidate.name} disabled={busy} onPress={() => void routeStops(ids.filter(id => id !== index + 2))}/></View> : <Button title="Als Zwischenstopp hinzufügen" secondary disabled={busy} onPress={() => void routeStops([...ids,index + 2])}/ >}</View>)}</>}</Page>;
}
