import { FlatList, ScrollView, Text, View } from 'react-native';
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
  const { stands, config, setSearch, legacyAwards } = useSearch();
  const params = useLocalSearchParams<Search>();
  const paramKey = JSON.stringify(params);
  useEffect(() => { const selected = JSON.parse(paramKey); const allowed = ['q', 'place_id', 'category', 'sale_type', 'radius', 'lat', 'lon', 'stand_name', 'keyword', 'organic', 'saisonprodukt']; const input = Object.fromEntries(Object.entries(selected).filter(([key, value]) => allowed.includes(key) && typeof value === 'string')); if (Object.keys(input).length) setSearch(input); }, [paramKey, setSearch]);
  const sorted = [...(stands.data?.data || [])].sort((a, b) =>
    Number(Boolean(b.award_label ?? legacyAwards?.[b.public_id])) - Number(Boolean(a.award_label ?? legacyAwards?.[a.public_id]))
  );
  return <SafeAreaView edges={['top', 'left', 'right']} style={ui.screen}><Brand/><FlatList contentContainerStyle={ui.content} data={sorted} keyExtractor={item => item.public_id} ItemSeparatorComponent={() => <View style={{ height: 16 }}/>} renderItem={({ item }) => <StandCard stand={item} favorite/>} ListHeaderComponent={<View style={{ gap: 16 }}><Text style={ui.title}>Am Wegesrand entdecken</Text><ScrollView horizontal contentContainerStyle={{ gap: 6 }}><Button compact title="Saisonkalender" secondary onPress={() => screenLink('/saisonkalender')}/><Button compact title="Tour planen" secondary onPress={() => router.push('/tour')}/><Button compact title="Stand des Monats" secondary onPress={() => screenLink('/stand-des-monats')}/></ScrollView><SearchControls/><Status {...config}/><Status {...stands}/>{stands.data && <Text style={ui.muted}>{stands.data.data.length} Stände</Text>}</View>} ListEmptyComponent={!stands.loading && !stands.error ? <Text style={ui.body}>Hier sind noch keine passenden veröffentlichten Stände. Versuche einen anderen Ort oder Filter.</Text> : undefined}/></SafeAreaView>;
}
