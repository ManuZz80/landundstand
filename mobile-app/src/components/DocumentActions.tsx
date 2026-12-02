import { useEffect, useState } from 'react';
import { Alert, Image, Platform, Text, View } from 'react-native';
import * as FileSystem from 'expo-file-system/legacy';
import * as Sharing from 'expo-sharing';
import * as Print from 'expo-print';
import { Button } from './common';
import { SITE_URL } from '../data/client';
import { ui } from '../theme';

export interface DocumentSource { url?: string; html?: string; base64?: string; text?: string; mime?: string; name?: string }
export async function prepareDocument(source: DocumentSource): Promise<{ uri: string; mime: string; name: string }> {
  if (source.html) { const result = await Print.printToFileAsync({ html: source.html }); return { uri: result.uri, name: source.name || 'Land-und-Stand-Zahlungsschild.pdf', mime: 'application/pdf' }; }
  const extension = source.mime === 'application/gpx+xml' ? 'gpx' : source.mime === 'image/webp' ? 'webp' : 'png';
  const name = (source.name || source.url?.split('/').pop()?.split('?')[0] || 'Land-und-Stand.' + extension).replace(/[^a-zA-Z0-9äöüÄÖÜß._-]/g, '-');
  if (!FileSystem.cacheDirectory) throw new Error('Der Dateispeicher ist nicht verfügbar.');
  const uri = FileSystem.cacheDirectory + Date.now() + '-' + name;
  let mime = source.mime || (name.endsWith('.pdf') ? 'application/pdf' : name.endsWith('.zip') ? 'application/zip' : name.endsWith('.svg') ? 'image/svg+xml' : 'image/png');
  if (source.url) {
    const url = new URL(source.url, SITE_URL);
    if (url.origin !== SITE_URL || !/^\/(downloads|qr|media|assets)\//.test(url.pathname)) throw new Error('Diese Datei kann nicht geladen werden.');
    const result = await FileSystem.downloadAsync(url.toString(), uri);
    if (result.status !== 200) { await FileSystem.deleteAsync(uri, { idempotent: true }); throw new Error('Die Datei ist gerade nicht verfügbar.'); }
    const type = result.headers['Content-Type'] || result.headers['content-type'];
    if (type?.includes('text/html')) { await FileSystem.deleteAsync(uri, { idempotent: true }); throw new Error('Der Server hat keine Datei geliefert.'); }
    mime = type?.split(';')[0] || mime;
  } else await FileSystem.writeAsStringAsync(uri, source.base64 || source.text || '', { encoding: source.base64 ? FileSystem.EncodingType.Base64 : FileSystem.EncodingType.UTF8 });
  return { uri, mime, name };
}
export function DocumentActions({ source }: { source: DocumentSource }) {
  return <DocumentResource key={JSON.stringify(source)} source={source}/>;
}
function DocumentResource({ source }: { source: DocumentSource }) {
  const [file, setFile] = useState<Awaited<ReturnType<typeof prepareDocument>>>();
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);
  const [revision, setRevision] = useState(0);
  const key = JSON.stringify(source);
  useEffect(() => { let live = true; let uri = ''; void prepareDocument(JSON.parse(key)).then(value => { uri = value.uri; if (live) setFile(value); else void FileSystem.deleteAsync(uri, { idempotent: true }); }).catch(e => { if (live) setError(e.message); }); return () => { live = false; if (uri) void FileSystem.deleteAsync(uri, { idempotent: true }); }; }, [key, revision]);
  const action = async (mode: 'save' | 'share' | 'print') => {
    if (!file || busy) return; setBusy(true);
    try {
      if (mode === 'share' || (mode === 'save' && Platform.OS === 'ios')) {
        await Sharing.shareAsync(file.uri, { mimeType: file.mime, dialogTitle: 'Datei teilen oder in einer App öffnen' });
      }
      else if (mode === 'print') {
        if (file.mime === 'application/pdf') await Print.printAsync({ uri: file.uri });
        else { const image = await FileSystem.readAsStringAsync(file.uri, { encoding: FileSystem.EncodingType.Base64 }); await Print.printAsync({ html: '<html><body><img style="max-width:100%" src="data:' + file.mime + ';base64,' + image + '"></body></html>' }); }
      } else {
        const permission = await FileSystem.StorageAccessFramework.requestDirectoryPermissionsAsync();
        if (!permission.granted) return;
        const destination = await FileSystem.StorageAccessFramework.createFileAsync(permission.directoryUri, file.name, file.mime);
        const bytes = await FileSystem.readAsStringAsync(file.uri, { encoding: FileSystem.EncodingType.Base64 });
        await FileSystem.writeAsStringAsync(destination, bytes, { encoding: FileSystem.EncodingType.Base64 });
        Alert.alert('Gespeichert', 'Die Datei liegt im ausgewählten Ordner.');
      }
    } catch { Alert.alert('Aktion nicht abgeschlossen', 'Bitte versuche es erneut oder wähle eine andere App.'); }
    finally { setBusy(false); }
  };
  return <View style={ui.panel}>{error ? <><Text style={ui.body}>{error}</Text><Button title="Erneut laden" onPress={() => { setError(''); setFile(undefined); setRevision(value => value + 1); }}/></> : !file ? <Text style={ui.body}>Datei wird vorbereitet …</Text> : <><Text style={ui.heading}>{file.name}</Text>{file.mime.startsWith('image/') && <Image source={{ uri: file.uri }} style={{ width: '100%', height: 240 }} resizeMode="contain" accessibilityLabel="Dateivorschau"/>}<Button title="Speichern" disabled={busy} onPress={() => void action('save')}/><Button title="Teilen / Öffnen mit" disabled={busy} secondary onPress={() => void action('share')}/>{(file.mime === 'application/pdf' || file.mime.startsWith('image/')) && <Button title="Drucken" disabled={busy} secondary onPress={() => void action('print')}/>}</>}</View>;
}
