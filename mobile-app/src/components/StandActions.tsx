import { router } from 'expo-router';
import { Pressable, Text, View } from 'react-native';
import { Button } from './common';
import { MenuRow } from './MenuRow';
import { useFavorites } from '../data/FavoritesProvider';
import { screenLink } from '../data/links';
import type { Stand, StandDetail } from '../data/types';
import { colors, ui } from '../theme';
export function StandFavorite({ stand }: { stand: Stand }) {
  const favorites = useFavorites(); const saved = favorites.ids.includes(stand.public_id);
  return <Pressable accessibilityRole="button" accessibilityLabel={saved ? 'Als Lieblingsstand gespeichert' : 'Als Lieblingsstand speichern'} accessibilityState={{ disabled: !favorites.ready, selected: saved }} disabled={!favorites.ready} onPress={() => favorites.toggle(stand.public_id)} style={({ pressed }) => [ui.textAction, { minWidth: 48, alignItems: 'center', opacity: pressed ? 0.65 : 1 }]}><Text style={{ fontSize: 27, color: saved ? colors.rust : colors.primary }}>{saved ? '♥' : '♡'}</Text></Pressable>;
}
export function StandActions({ stand }: { stand: StandDetail }) {
  const path = '/stand/' + stand.slug;
  return <View style={ui.actionRow}>
    <Pressable accessibilityRole="link" onPress={() => screenLink(path + (stand.review_summary.count ? '#stand-published-reviews' : '#erfahrungen'))} style={ui.textAction}><Text style={ui.actionText}>{stand.review_summary.count ? '★ ' + stand.review_summary.average + ' (' + stand.review_summary.count + ')' : '☆ Stand bewerten'}</Text></Pressable>
    <Pressable accessibilityRole="link" onPress={() => screenLink(path + '#folgen')} style={ui.textAction}><Text style={ui.actionText}>♡ Stand folgen</Text></Pressable>
  </View>;
}
export function StandRouteAction({ stand }: { stand: Stand }) {
  return <View style={ui.actionRow}><Button title="Route zu diesem Stand" compact onPress={() => router.navigate({ pathname: '/tour', params: { stand: stand.public_id } })}/></View>;
}
export function StandFurtherActions({ stand }: { stand: Stand }) {
  const path = '/stand/' + stand.slug;
  return <View><MenuRow title="Bewertung schreiben" onPress={() => screenLink(path + '#erfahrungen')}/><MenuRow title="Stand folgen" onPress={() => screenLink(path + '#folgen')}/><MenuRow title="Betreiber kontaktieren" icon="mail" onPress={() => screenLink(path + '#kontakt')}/><MenuRow title="Problem melden" onPress={() => screenLink(path + '#melden')}/><MenuRow title="Angaben korrigieren" onPress={() => screenLink(path + '/aktualisieren')}/><MenuRow title="Stand verwalten" icon="profile" onPress={() => screenLink(path + '/verwalten')}/><MenuRow title="Stand-QR-Code speichern oder teilen" onPress={() => router.push({ pathname: '/document', params: { url: '/qr/stand/' + stand.public_id + '.png?download=1' } })}/></View>;
}
