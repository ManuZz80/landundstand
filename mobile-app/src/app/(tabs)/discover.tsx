import { FlatList, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Brand, Button, Status } from '../../components/common';
import { useEffect } from 'react';
import { router, useLocalSearchParams } from 'expo-router';
import { screenLink } from '../../data/links';
import type { Search } from '../../data/types';
import { SearchControls } from '../../components/SearchControls';
import { StandCard } from '../../components/StandCard';
import { useSearch } from '../../data/SearchProvider';
import { ui } from '../../theme';
export default function Discover() {
  const { stands, config, setSearch } = useSearch();
  const params = useLocalSearchParams<Search>();
  const paramKey = JSON.stringify(params);
  useEffect(() => { const selected = JSON.parse(paramKey); const allowed = ['q', 'place_id', 'category', 'sale_type', 'radius', 'lat', 'lon', 'stand_name', 'keyword', 'organic', 'saisonprodukt']; const input = Object.fromEntries(Object.entries(selected).filter(([key, value]) => allowed.includes(key) && typeof value === 'string')); if (Object.keys(input).length) setSearch(input); }, [paramKey, setSearch]);
  return <SafeAreaView edges={['top', 'left', 'right']} style={ui.screen}><Brand/><FlatList contentContainerStyle={ui.content} data={stands.data?.data || []} keyExtractor={item => item.public_id} ItemSeparatorComponent={() => <View style={{ height: 16 }}/>} renderItem={({ item }) => <StandCard stand={item}/>} ListHeaderComponent={<View style={{ gap: 16 }}><Text style={ui.title}>Am Wegesrand entdecken</Text><View style={ui.row}><Button title="Saisonkalender" secondary onPress={() => screenLink('/saisonkalender')}/><Button title="Tour planen" secondary onPress={() => router.push('/tour')}/><Button title="Stand des Monats" secondary onPress={() => screenLink('/stand-des-monats')}/></View><SearchControls/><Status {...config}/><Status {...stands}/>{stands.data && <Text style={ui.muted}>{stands.data.data.length} Stände</Text>}</View>} ListEmptyComponent={!stands.loading && !stands.error ? <Text style={ui.body}>Hier sind noch keine passenden veröffentlichten Stände. Versuche einen anderen Ort oder Filter.</Text> : undefined}/></SafeAreaView>;
}
