import { useEffect, useState } from 'react';
import { Alert, Image, Share, Text, TextInput, View } from 'react-native';
import * as Clipboard from 'expo-clipboard';
import { useLocalSearchParams } from 'expo-router';
import { Button, Page, Status } from '../components/common';
import { PhotoInput } from '../components/PhotoInput';
import { DocumentActions } from '../components/DocumentActions';
import { nativeRequest, type Upload } from '../data/native';
import { mediaUrl } from '../data/client';
import { ui } from '../theme';
interface Campaign { url: string; templates: Record<string, { id: string; body: string }[]>; photos: { id: number; width: number; height: number }[]; error?: string }
export default function SocialScreen() {
  const { slug } = useLocalSearchParams<{ slug: string }>(); const base = '/stand/' + slug + '/verwalten/social';
  const [data, setData] = useState<Campaign>(); const [channel, setChannel] = useState('facebook_personal'); const [index, setIndex] = useState(0); const [text, setText] = useState('');
  const [photo, setPhoto] = useState<{ kind: string; id: number }>(); const [file, setFile] = useState<{ base64: string; mime: string }>(); const [uploads, setUploads] = useState<Upload[]>([]); const [rights, setRights] = useState(false);
  const [loading, setLoading] = useState(true); const [error, setError] = useState('');
  const [revision, setRevision] = useState(0);
  const load = () => { setLoading(true); setError(''); setRevision(value => value + 1); };
  useEffect(() => {
    let live = true;
    void nativeRequest<Campaign>(base + '/daten').then(response => {
      if (response.data.error) throw new Error(response.data.error);
      if (live) { setData(response.data); setChannel('facebook_personal'); setIndex(0); setText(response.data.templates.facebook_personal?.[0]?.body || ''); }
    }).catch(e => { if (live) setError(e.message); }).finally(() => { if (live) setLoading(false); });
    return () => { live = false; };
  }, [base, revision]);
  const selectTemplate = (nextChannel: string, nextIndex: number) => { setChannel(nextChannel); setIndex(nextIndex); setText(data?.templates[nextChannel]?.[nextIndex]?.body || ''); };
  const chooseImage = async (kind: string, id: number) => { setLoading(true); setError(''); try { const response = await nativeRequest<{ kind: string; base64: string; mime: string; error?: string }>(base + '/bild/' + kind + '/' + id + '.png'); if (!response.data.base64) throw new Error(response.data.error || 'Bild nicht verfügbar.'); setPhoto({ kind, id }); setFile(response.data); } catch (e) { setError((e as Error).message); } finally { setLoading(false); } };
  const upload = async () => { if (!uploads.length || !rights) return; setLoading(true); setError(''); try { const response = await nativeRequest<{ id: number; error?: string }>(base + '/upload', { photo: uploads, rights_confirmed: '1' }); if (!response.data.id) throw new Error(response.data.error || 'Das Bild konnte nicht hochgeladen werden.'); await chooseImage('upload', response.data.id); setUploads([]); } catch (e) { setError((e as Error).message); } finally { setLoading(false); } };
  return <Page title="Deinen Stand weiterempfehlen"><Status loading={loading} error={error} retry={() => void load()}/>{data && <><Text style={ui.body}>Wähle einen Vorschlag, passe den Text an und übergib ihn an deine Social-Media-App.</Text><View style={ui.row}>{[['facebook_personal', 'Facebook'], ['whatsapp_status', 'WhatsApp'], ['instagram', 'Instagram'], ['facebook_groups', 'Facebook-Gruppen']].map(([key, label]) => <Button key={key} title={(channel === key ? '✓ ' : '') + label} secondary onPress={() => selectTemplate(key!, 0)}/>)}</View><TextInput accessibilityLabel="Beitragstext" multiline style={[ui.input, { minHeight: 200, textAlignVertical: 'top' }]} maxLength={5000} value={text} onChangeText={setText}/><View style={ui.row}><Button title="Vorheriger Vorschlag" secondary disabled={index === 0} onPress={() => selectTemplate(channel, index - 1)}/><Button title="Nächster Vorschlag" secondary disabled={index + 1 >= (data.templates[channel]?.length || 0)} onPress={() => selectTemplate(channel, index + 1)}/><Button title="Zufälliger Vorschlag" secondary onPress={() => selectTemplate(channel, Math.floor(Math.random() * (data.templates[channel]?.length || 1)))}/></View><Button title="Text kopieren" onPress={() => void Clipboard.setStringAsync(text).then(() => Alert.alert('Kopiert', 'Du kannst den Text in deiner Social-Media-App einfügen.')).catch(() => setError('Der Text konnte nicht kopiert werden.'))}/><Button title="Text über Social-Media-App teilen" secondary onPress={() => void Share.share({ message: text }).catch(() => setError('Das Teilen konnte nicht geöffnet werden.'))}/><Text style={ui.heading}>Bild für den Beitrag</Text>{data.photos.map(item => <View key={item.id} style={ui.panel}><Image source={{ uri: mediaUrl('/media/stand-photo/' + item.id + '.webp') }} style={{ width: '100%', height: 160 }} resizeMode="contain" accessibilityLabel="Standbild"/><Button title={photo?.kind === 'gallery' && photo.id === item.id ? '✓ Ausgewähltes Bild' : 'Dieses Bild auswählen'} secondary disabled={loading} onPress={() => void chooseImage('gallery', item.id)}/></View>)}<PhotoInput value={uploads} onChange={setUploads}/><Button title={(rights ? '✓ ' : '') + 'Ich darf dieses Bild veröffentlichen und habe erforderliche Einwilligungen.'} secondary onPress={() => setRights(value => !value)}/><Button title="Eigenes Bild für diesen Beitrag vorbereiten" disabled={loading || !rights || !uploads.length} onPress={() => void upload()}/>{file && <><Text style={ui.muted}>Kopiere bei Bedarf zuerst deinen Text. Die Ziel-App entscheidet, ob sie Bild und Text gemeinsam übernimmt.</Text><DocumentActions source={{ base64: file.base64, mime: file.mime, name: 'Mein-Stand.png' }}/></>}<Text style={ui.muted}>Hochgeladene Kampagnenbilder werden nach 24 Stunden gelöscht. Deine Standgalerie bleibt unverändert.</Text></>}</Page>;
}
