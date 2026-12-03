import { router, useFocusEffect } from 'expo-router';
import { useCallback, useEffect, useRef, useState } from 'react';
import { Modal, Pressable, ScrollView, Text, TextInput, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useSearch } from '../data/SearchProvider';
import { Button } from './common';
import { colors, ui } from '../theme';
import { ApiError, request } from '../data/client';
import { useFavorites } from '../data/FavoritesProvider';
export function SearchControls({ onShowMap, onSearchComplete }: { onShowMap?: () => void; onSearchComplete?: () => void }) {
  const { search, setSearch, config } = useSearch();
  const [query, setQuery] = useState(search.q || '');
  const [chosenPlace, setChosenPlace] = useState(search.place_id);
  const [open, setOpen] = useState(false);
  const [draft, setDraft] = useState({ applied: search.stand_name, text: search.stand_name || '' });
  const name = draft.applied === search.stand_name ? draft.text : search.stand_name || '';
  const setName = (text: string) => setDraft({ applied: search.stand_name, text });
  const [keyword, setKeyword] = useState(search.keyword || '');
  const [suggestions, setSuggestions] = useState<{ official_place_id: string; place_name: string; postal_code: string }[]>([]);
  const [suggestOpen, setSuggestOpen] = useState(false);
  const { onlyFavorites, setOnlyFavorites } = useFavorites();
  useEffect(() => { if (query.trim().length < 2 || !suggestOpen) { return; } const controller = new AbortController(); const timer = setTimeout(() => { void request<typeof suggestions>('/places?q=' + encodeURIComponent(query.trim()), controller.signal).then(result => { if (!controller.signal.aborted) setSuggestions(result.data); }).catch(() => { if (!controller.signal.aborted) setSuggestions([]); }); }, 300); return () => { clearTimeout(timer); controller.abort(); }; }, [query, suggestOpen]);
  const [focused, setFocused] = useState<'place' | 'name'>();
  const [error, setError] = useState('');
  const [checking, setChecking] = useState(false);
  const pending = useRef<AbortController | undefined>(undefined);
  const cancel = useCallback(() => {
    pending.current?.abort();
    pending.current = undefined;
    setChecking(false);
  }, []);
  useFocusEffect(useCallback(() => cancel, [cancel]));
  const applySearch = async (after?: () => void) => {
    cancel();
    const controller = new AbortController();
    pending.current = controller;
    const place = query.trim();
    setError('');
    setSuggestOpen(false);
    try {
      if (place && (place !== search.q || chosenPlace !== search.place_id)) {
        setChecking(true);
        // Validate with the same resolver as the map, including exact postcodes.
        const params = new URLSearchParams({ q: place, per_page: '1' });
        if (chosenPlace) params.set('place_id', chosenPlace);
        await request('/map-stands?' + params, controller.signal);
      }
      if (controller.signal.aborted) return;
      setSearch(current => ({ ...current, q: place, place_id: chosenPlace,
        stand_name: name.trim() || undefined, keyword: keyword.trim() || undefined,
        lat: !place && !chosenPlace ? current.lat : undefined,
        lon: !place && !chosenPlace ? current.lon : undefined, bbox: undefined }));
      after?.();
    } catch (cause) {
      if (!controller.signal.aborted) setError(cause instanceof ApiError && cause.status === 404
        ? 'Diesen Ort haben wir nicht gefunden. Prüfe die Schreibweise oder gib eine Postleitzahl ein.'
        : cause instanceof Error ? cause.message : 'Der Ort konnte nicht geprüft werden.');
    } finally {
      if (pending.current === controller) { pending.current = undefined; setChecking(false); }
    }
  };
  const submit = () => void applySearch(onSearchComplete);
  const reset = () => {
    cancel(); setError(''); setQuery(''); setChosenPlace(undefined); setName(''); setKeyword('');
    setSuggestOpen(false); setSuggestions([]); setOnlyFavorites(false); setSearch({});
  };
  return <><View style={{ padding: 12, gap: 12 }}>
    <TextInput accessibilityLabel="Ort / Postleitzahl" placeholder={focused === 'place' ? '' : 'Ort / Postleitzahl'}
      placeholderTextColor={colors.muted} style={[ui.input, !!error && { borderColor: colors.rust }]} value={query}
      onFocus={() => setFocused('place')} onBlur={() => setFocused(undefined)}
      onChangeText={text => { cancel(); setError(''); setSuggestions([]); setChosenPlace(undefined); setQuery(text); setSuggestOpen(true); }}
      onSubmitEditing={submit} returnKeyType="search" maxLength={100}/>
    {!!error && <Text accessibilityRole="alert" style={{ color: colors.rust }}>{error}</Text>}
    {(suggestOpen ? suggestions : []).map(place => <Button key={place.official_place_id}
      title={place.place_name + ' · ' + place.postal_code} secondary onPress={() => {
        cancel(); setError(''); setQuery(place.place_name); setChosenPlace(place.official_place_id); setSuggestOpen(false);
      }}/>)}
    <TextInput accessibilityLabel="Standname" placeholder={focused === 'name' ? '' : 'Standname'}
      placeholderTextColor={colors.muted} style={ui.input} value={name} onChangeText={text => { cancel(); setName(text); }}
      onFocus={() => { setFocused('name'); setSuggestOpen(false); }} onBlur={() => setFocused(undefined)}
      onSubmitEditing={submit} returnKeyType="search" maxLength={100}/>
    <View style={{ flexDirection: 'row', gap: 8, alignItems: 'stretch' }}>
      <View style={{ flex: 1.05 }}><Button compact title="Zur Karte" secondary onPress={onShowMap || (() => router.navigate('/'))}/></View>
      <View style={{ flex: 0.8 }}><Button compact title="Filter" secondary onPress={() => setOpen(true)}/></View>
      <View style={{ flex: 1.35 }}><Button compact title="Zurücksetzen" secondary onPress={reset}/></View>
    </View>
    <Button title={checking ? 'Ort wird geprüft …' : 'Suchen'} disabled={checking} onPress={submit}/>
  </View>
  <Modal visible={open} animationType="slide" onRequestClose={() => setOpen(false)}><SafeAreaView style={ui.screen}><ScrollView contentContainerStyle={ui.content}><Text accessibilityRole="header" style={ui.title}>Passende Stände finden</Text><Button title="Filter schließen" cancel onPress={() => setOpen(false)}/>
    {!!error && <Text accessibilityRole="alert" style={{color:colors.rust}}>{error}</Text>}<Text style={ui.heading}>Konkretes Angebot</Text><TextInput accessibilityLabel="Produkt oder Suchbegriff" placeholder="Zum Beispiel Linda-Kartoffeln" value={keyword} onChangeText={setKeyword} maxLength={100} style={ui.input}/><Button title="Suchbegriffe anwenden" onPress={() => void applySearch(() => setOpen(false))}/><Button title={search.organic === 'yes' ? '✓ Nur Stände mit Bio-Angaben' : 'Nur Stände mit Bio-Angaben'} secondary onPress={() => setSearch(current => ({ ...current, organic: current.organic === 'yes' ? undefined : 'yes' }))}/><Button title={onlyFavorites ? '✓ Nur meine Favoriten' : 'Nur meine Favoriten'} secondary onPress={() => setOnlyFavorites(!onlyFavorites)}/>
    <Text style={ui.heading}>Produkte</Text><View style={ui.row}>{[{ slug: '', name: 'Alle Produkte' }, ...(config.data?.data.categories || [])].map(item => <Pressable key={item.slug} accessibilityRole="button" accessibilityState={{ selected: (search.category || '') === item.slug }} style={[ui.chip, (search.category || '') === item.slug && ui.selected]} onPress={() => setSearch(current => ({ ...current, category: item.slug }))}><Text style={ui.body}>{item.name}</Text></Pressable>)}</View>
    <Text style={ui.heading}>Standorttyp</Text><View style={ui.row}>{[{ key: '', label: 'Alle Standorttypen' }, ...(config.data?.data.sale_types || [])].map(item => <Pressable key={item.key} accessibilityRole="button" accessibilityState={{ selected: (search.sale_type || '') === item.key }} style={[ui.chip, (search.sale_type || '') === item.key && ui.selected]} onPress={() => setSearch(current => ({ ...current, sale_type: item.key }))}><Text style={ui.body}>{item.label}</Text></Pressable>)}</View>
    <Text style={ui.heading}>Umkreis um Suchort oder GPS-Position</Text><View style={ui.row}>{(config.data?.data.radii || []).map(radius => <Pressable key={radius} accessibilityRole="button" accessibilityState={{ selected: Number(search.radius || 20) === radius }} style={[ui.chip, Number(search.radius || 20) === radius && ui.selected]} onPress={() => setSearch(current => ({ ...current, radius: String(radius) }))}><Text style={ui.body}>{radius} km</Text></Pressable>)}</View><Button title="Filter übernehmen" onPress={() => void applySearch(() => setOpen(false))}/>
  </ScrollView></SafeAreaView></Modal></>;
}
