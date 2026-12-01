import { Image, Pressable, Text, View } from 'react-native';
import { router } from 'expo-router';
import { Button } from './common';
import { mediaUrl } from '../data/client';
import type { Stand } from '../data/types';
import { ui } from '../theme';
import { StandBadges } from './StandBadges';
export function StandCard({ stand, onOpen }: { stand: Stand; onOpen?: () => void }) {
  return <View style={ui.compactPanel}>
    <Pressable accessibilityRole="button" accessibilityLabel={stand.name + ', ' + stand.locality + '. Details öffnen'} onPress={() => { onOpen?.(); router.push({ pathname: '/stand/[slug]', params: { slug: stand.slug } }); }}><View style={ui.row}>{stand.photo_url && <Image source={{ uri: mediaUrl(stand.photo_url) }} style={{ width: 64, height: 64, borderRadius: 8 }} accessibilityLabel={'Foto von ' + stand.name}/>}<View style={{ flex: 1, minWidth: 160 }}><Text style={ui.heading}>{stand.name}</Text><Text style={ui.muted}>{stand.sale_type_label} · {stand.locality}</Text></View></View></Pressable>
    <Text style={ui.body}>{stand.categories.join(' · ')}</Text>
    <StandBadges stand={stand}/>
    {typeof stand.distance_km === 'number' && <Text style={ui.muted}>{stand.distance_km.toFixed(1)} km entfernt</Text>}{Boolean(stand.review_count) && <Text style={ui.muted}>★ {stand.average_rating} von 5 · {stand.review_count} Bewertungen</Text>}
    <Button title="Stand ansehen" onPress={() => { onOpen?.(); router.push({ pathname: '/stand/[slug]', params: { slug: stand.slug } }); }}/>
    <Pressable accessibilityRole="link" accessibilityLabel="Route zu diesem Stand" onPress={() => { onOpen?.(); router.navigate({ pathname: '/tour', params: { stand: stand.public_id } }); }} style={({ pressed }) => [ui.textAction, { alignSelf: 'center', opacity: pressed ? 0.65 : 1 }]}><Text style={ui.actionText}>Route zu diesem Stand →</Text></Pressable>
  </View>;
}
