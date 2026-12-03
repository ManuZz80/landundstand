import { Image, Pressable, Text, View } from 'react-native';
import { router } from 'expo-router';
import { Button } from './common';
import { mediaUrl } from '../data/client';
import type { Stand } from '../data/types';
import { ui } from '../theme';
import { StandFavorite } from './StandActions';
import { useSearch } from '../data/SearchProvider';
import { RatingStars } from './RatingStars';
import { StandBadges } from './StandBadges';
export function StandCard({ stand, onOpen, favorite = false }: { stand: Stand; favorite?: boolean; onOpen?: () => void }) {
  const { legacyAwards } = useSearch();
  return <View style={ui.compactPanel}>
    <View style={{ flexDirection: 'row', alignItems: 'center', gap: 6 }}>
    <Pressable style={{ flex: 1 }} accessibilityRole="button" accessibilityLabel={stand.name + ', ' + stand.locality + '. Details öffnen'} onPress={() => { onOpen?.(); router.push({ pathname: '/stand/[slug]', params: { slug: stand.slug } }); }}><View style={ui.row}>{stand.photo_url && <Image source={{ uri: mediaUrl(stand.photo_url) }} style={{ width: 64, height: 64, borderRadius: 8 }} accessibilityLabel={'Foto von ' + stand.name}/>}<View style={{ flex: 1, minWidth: 0 }}><Text style={ui.heading}>{stand.name}</Text><Text style={ui.muted}>{stand.sale_type_label} · {stand.locality}</Text></View></View></Pressable>{favorite && <StandFavorite stand={stand}/>}</View>
    <Text style={ui.body}>{stand.categories.join(' · ')}</Text>
    <StandBadges stand={stand} award={stand.award_label ?? legacyAwards?.[stand.public_id]}/>
    {typeof stand.distance_km === 'number' && <Text style={ui.muted}>{stand.distance_km.toFixed(1)} km entfernt</Text>}{Boolean(stand.review_count) && <RatingStars value={stand.display_rating ?? stand.average_rating ?? 0} count={stand.review_count}/>}
    <Button title="Stand ansehen" onPress={() => { onOpen?.(); router.push({ pathname: '/stand/[slug]', params: { slug: stand.slug } }); }}/>
    <Pressable accessibilityRole="link" accessibilityLabel="Route zu diesem Stand" onPress={() => { onOpen?.(); router.navigate({ pathname: '/tour', params: { stand: stand.public_id } }); }} style={({ pressed }) => [ui.textAction, { alignSelf: 'center', opacity: pressed ? 0.65 : 1 }]}><Text style={ui.actionText}>Route zu diesem Stand →</Text></Pressable>
  </View>;
}
