import { useCallback } from 'react';
import { Text, View } from 'react-native';
import { router } from 'expo-router';
import { Button, Page, Status } from '../../components/common';
import { StandCard } from '../../components/StandCard';
import { useFavorites } from '../../data/FavoritesProvider';
import { request } from '../../data/client';
import { useResource } from '../../data/useResource';
import type { Stand } from '../../data/types';
import { ui } from '../../theme';
export default function Favorites() {
  const { ids, ready, toggle } = useFavorites(); const key = ids.join(',');
  const load = useCallback(async (signal: AbortSignal) => { const list = key ? key.split(',') : []; const result: Stand[] = []; for (let index = 0; index < list.length; index += 50) result.push(...(await request<Stand[]>('/favorites?ids=' + encodeURIComponent(list.slice(index, index + 50).join(',')), signal)).data); return { data: result, meta: {}, error: null }; }, [key]);
  const resource = useResource('favorites:' + key, load);
  return <Page title="Meine Lieblingsstände"><Text style={ui.muted}>Deine Auswahl wird auf diesem Gerät gespeichert.</Text><Status {...resource}/>{ready && !ids.length && <View style={ui.panel}><Text style={ui.body}>Tippe auf das Herz bei einem Stand, um ihn hier zu speichern. Dann findest du sie hier wieder.</Text><Button title="Stände entdecken" onPress={() => router.navigate('/discover')}/></View>}{resource.data?.data.map(stand => <View key={stand.public_id} style={{ gap: 12 }}><StandCard stand={stand}/><Button title="Aus Favoriten entfernen" secondary onPress={() => toggle(stand.public_id)}/></View>)}{!!ids.length && resource.data && resource.data.data.length < ids.length && <Text style={ui.muted}>Einige gespeicherte Stände sind derzeit nicht veröffentlicht.</Text>}</Page>;
}
