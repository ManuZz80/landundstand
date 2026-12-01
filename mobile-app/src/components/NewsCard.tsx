import { useState } from 'react';
import { Alert, Image, Share, Text, View } from 'react-native';
import { Button } from './common';
import { followLink } from '../data/links';
import { nativeRequest } from '../data/native';
import { mediaUrl, SITE_URL } from '../data/client';
import type { News } from '../data/types';
import { ui } from '../theme';
export function NewsCard({ item, slug, onChanged }: { item: News; slug?: string; onChanged?: () => void }) {
  const standSlug = slug || item.slug;
  const [reaction, setReaction] = useState<{ base: News; liked: boolean; count: number }>();
  const liked = reaction?.base === item ? reaction.liked : item.viewer_liked;
  const count = reaction?.base === item ? reaction.count : item.like_count; const [busy, setBusy] = useState(false);
  const like = async () => {
    if (!standSlug || busy) return; setBusy(true);
    try { await nativeRequest('/stand/' + standSlug + '#neuigkeit-' + item.id); const result = await nativeRequest<{ ok: boolean; liked: boolean; count: number; message?: string }>('/stand/' + standSlug + '/neuigkeiten/' + item.id + '/like', {}); if (!result.data.ok) throw new Error(result.data.message); setReaction({ base: item, liked: result.data.liked, count: result.data.count }); onChanged?.(); }
    catch (e) { Alert.alert('Gefällt mir', (e as Error).message || 'Bitte versuche es erneut.'); }
    finally { setBusy(false); }
  };
  return <View style={ui.panel}><Text style={ui.heading}>{item.stand_name || 'Neuigkeit vom Stand'}</Text><Text style={ui.muted}>{item.published_at.slice(0, 10).split('-').reverse().join('.')} · {item.published_at.slice(11,16)} Uhr{item.locality ? ' · ' + (item.postal_code || '') + ' ' + item.locality : ''}</Text>{item.verified && <Text style={ui.muted}>Verifizierter Stand</Text>}{item.freshly_restocked && <Text style={ui.heading}>Frisch aufgefüllt</Text>}{Boolean(item.is_fixed) && <Text style={ui.muted}>Fester Hinweis</Text>}{item.stand_photo_url && <Image source={{ uri: mediaUrl(item.stand_photo_url) }} style={{ width: '100%', height: 160, borderRadius: 8 }} resizeMode="cover" accessibilityLabel={'Standbild: ' + (item.stand_name || '')}/ >}{item.photo_url && <Image source={{ uri: mediaUrl(item.photo_url) }} style={{ width: '100%', height: 240 }} resizeMode="contain" accessibilityLabel="Bild zur Neuigkeit"/>}<Text style={ui.body}>{item.body}</Text>{standSlug && <><Button title={((liked ?? item.viewer_liked) ? '♥ Gefällt dir · Like entfernen' : '♡ Gefällt mir') + ' · ' + (count ?? item.like_count ?? 0)} secondary disabled={busy} onPress={() => void like()}/><Button title="Neuigkeit teilen" secondary onPress={() => { void Share.share({ message: item.body + '\n' + SITE_URL + '/stand/' + standSlug + '#neuigkeit-' + item.id }).catch(() => Alert.alert('Teilen', 'Bitte versuche es erneut.')); }}/><Button title="Stand ansehen" secondary onPress={() => void followLink('/stand/' + standSlug)}/></>}</View>;
}
