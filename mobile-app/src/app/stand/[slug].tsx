import { standNavigationUrl } from '../../data/navigation';
import { useCallback, useRef } from 'react';
import { Alert, Image, ScrollView, Share, Text, View } from 'react-native';
import { useFocusEffect, useLocalSearchParams } from 'expo-router';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Button, Status, openLink } from '../../components/common';
import { mediaUrl, SITE_URL } from '../../data/client';
import { nativeRequest } from '../../data/native';
import type { StandDetail } from '../../data/types';
import { useResource } from '../../data/useResource';
import { colors, ui } from '../../theme';
import { StandActions, StandFavorite, StandRouteAction, StandFurtherActions } from '../../components/StandActions';
import { RatingStars } from '../../components/RatingStars';
import { StandBadges } from '../../components/StandBadges';
import { useSearch } from '../../data/SearchProvider';
import { StandExtras } from '../../components/StandExtras';
import { NewsCard } from '../../components/NewsCard';
import { screenLink, externalBrowser } from '../../data/links';
export default function DetailScreen() {
  const scroll = useRef<React.ComponentRef<typeof ScrollView>>(null);
  const reviewsY = useRef(0);
  const { legacyAwards } = useSearch();
  const { slug } = useLocalSearchParams<{ slug: string }>();
  const loader = useCallback(async () => { const result = await nativeRequest<StandDetail>('/stand/' + encodeURIComponent(slug) + '?format=data'); if (result.meta.status >= 400 || !result.data.public_id) throw new Error('Dieser Stand ist derzeit nicht verfügbar.'); return { data: result.data }; }, [slug]);
  const resource = useResource('stand:' + slug, loader);
  const retry = resource.retry;
  useFocusEffect(useCallback(() => { retry(); }, [retry]));
  const stand = resource.data?.data;
  const navigate = (latitude: number, longitude: number) => void openLink(standNavigationUrl([longitude, latitude]));
  return <SafeAreaView edges={['bottom', 'left', 'right']} style={ui.screen}><ScrollView ref={scroll} contentContainerStyle={[ui.content, { gap: 8 }]}><Status {...resource}/>{stand && <>
    <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8 }}><Text accessibilityRole="header" style={[ui.title, { flex: 1 }]}>{stand.name}</Text><StandFavorite stand={stand}/></View><StandActions stand={stand} showReviews={() => scroll.current?.scrollTo({ y: reviewsY.current, animated: true })}/><Text style={ui.muted}>{stand.sale_type_label} · {stand.postal_code} {stand.locality}</Text>
    <StandBadges stand={stand} award={stand.award_label ?? legacyAwards?.[stand.public_id]}/>
    <StandRouteAction stand={stand}/>
    {(stand.website_url || stand.social_url) && <View style={ui.actionRow}>{stand.website_url && <Button title="Website des Betreibers" compact secondary onPress={() => void externalBrowser(stand.website_url!)}/ >}{stand.social_url && <Button title="Social-Media-Profil im Browser" compact secondary onPress={() => void externalBrowser(stand.social_url!)}/>}</View>}
    {stand.photos.length > 0 && <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }}>{stand.photos.map(photo => <View key={photo.url} style={{ width: '48%', aspectRatio: 1.25, maxHeight: 180, borderRadius: 8, overflow: 'hidden', backgroundColor: colors.cream }}><Image source={{ uri: mediaUrl(photo.url) }} accessible accessibilityLabel={photo.alt || 'Foto von ' + stand.name} style={{ width: '100%', height: '100%' }} resizeMode="contain"/></View>)}</View>}
    <View style={ui.panel}><Text style={ui.heading}>Was gibt es an diesem Stand?</Text><Text style={ui.body}>{stand.categories.join(' · ')}</Text>{stand.exact_offer && <Text style={ui.body}>{stand.exact_offer}</Text>}{stand.description && <Text style={ui.body}>{stand.description}</Text>}{stand.seasons.map(season => <Text key={season.key} style={ui.muted}>{season.name}: Saison {season.from_month}–{season.to_month}{season.in_season ? ' · jetzt Saison' : ''}</Text>)}</View>
    <StandExtras stand={stand} section="organic"/>
    {stand.news.length > 0 && <Text style={ui.heading}>Neuigkeiten von diesem Stand</Text>}
    {stand.news.map(item => <NewsCard key={item.id} item={item} slug={stand.slug} onChanged={resource.retry}/>)}
    <StandExtras stand={stand} section="events"/>
    <View style={ui.panel}><Text style={ui.heading}>Öffnungszeiten</Text><Text style={ui.body}>{stand.availability_text || 'Es sind keine verlässlichen Öffnungszeiten hinterlegt. Die Verfügbarkeit kann schwanken.'}</Text></View>
    <StandExtras stand={stand} section="payment"/>
    <View style={ui.panel}><Text style={ui.heading}>Standort & Anfahrt</Text><Text style={ui.body}>{[stand.street_public, stand.house_number_public].filter(Boolean).join(' ')}{'\n'}{stand.postal_code} {stand.locality}</Text>{stand.location_description && <Text style={ui.body}>{stand.location_description}</Text>}{stand.public_marker_precision === 'approximate' && <Text style={ui.muted}>Dieser Standort wird aus Rücksicht auf die Privatsphäre nur ungefähr angezeigt.</Text>}{stand.stops.length === 0 && <Button title="Navigation zum Stand" onPress={() => navigate(stand.latitude, stand.longitude)}/>}</View>
    {stand.stops.map(stop => <View style={ui.panel} key={stop.id}><Text style={ui.heading}>{stop.stop_name}</Text><Text style={ui.body}>{stop.weekday_label} · {stop.arrival_time}–{stop.departure_time} Uhr</Text><Text style={ui.muted}>{stop.recurrence_label}{stop.cancelled_today ? ' · Heute fällt dieser Halt aus' : ''}</Text><Button title="Navigation zu diesem Halt" onPress={() => navigate(stop.latitude, stop.longitude)}/></View>)}


    <View style={ui.panel} onLayout={event => { reviewsY.current = event.nativeEvent.layout.y; }}><Text style={ui.heading}>Erfahrungen</Text>{!stand.review_summary.count && <Text style={ui.muted}>Noch keine veröffentlichten Bewertungen.</Text>}{stand.reviews.map((review, index) => <View key={review.id} style={{ gap: 8, ...(index > 0 && { borderTopWidth: 1, borderTopColor: '#cbd5c8', paddingTop: 12 }) }}><RatingStars value={review.rating}/><Text style={ui.body}>{review.comment}</Text></View>)}{stand.reviews.length > 0 && <Button title="Eine Bewertung melden" secondary onPress={() => screenLink('/stand/' + stand.slug + '#bewertung-melden')}/>}</View>
    <StandFurtherActions stand={stand}/>
    <StandExtras stand={stand} section="other"/>
    <Button title="Stand teilen" onPress={() => { void Share.share({ message: stand.name + ' – Gutes vom Wegesrand: ' + SITE_URL + '/stand/' + stand.slug }).catch(() => Alert.alert('Teilen nicht möglich', 'Bitte versuche es erneut.')); }}/>
    <Button title="Stand auf der Website" secondary onPress={() => void externalBrowser(SITE_URL + '/stand/' + stand.slug)}/>
  </>}</ScrollView></SafeAreaView>;
}
