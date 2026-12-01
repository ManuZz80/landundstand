import { useEffect, useEffectEvent, useState } from 'react';
import { Modal, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { WebView } from 'react-native-webview';
import { API_URL } from '../data/client';
import { isAllowedTurnstileRequest } from '../security/turnstile';
import { Button } from './common';
import { ui } from '../theme';
export function Challenge({ action, value, onChange }: { action: string; value: string; onChange: (value: string) => void }) {
  const [open, setOpen] = useState(false);
  const [error, setError] = useState(false);
  const expire = useEffectEvent(() => onChange(''));
  useEffect(() => { if (!value) return; const timer = setTimeout(() => expire(), 240000); return () => clearTimeout(timer); }, [value]);
  return <View style={{ gap: 16 }}><Text style={ui.muted}>Schutz vor automatisierten Eingaben durch Cloudflare.</Text><Button title={value ? 'Prüfung bestätigt ✓' : 'Kurz bestätigen'} secondary onPress={() => { setError(false); setOpen(true); }}/><Modal visible={open} onRequestClose={() => setOpen(false)} animationType="slide"><SafeAreaView style={ui.screen}><View style={ui.content}><Button title="Zurück zum Formular" secondary onPress={() => setOpen(false)}/>{error && <Text style={ui.body}>Die Prüfung konnte nicht geladen werden. Bitte schließe sie und versuche es erneut.</Text>}</View><WebView source={{ uri: API_URL + '/app-pruefung?action=' + encodeURIComponent(action) }} originWhitelist={['https://*', 'about:blank', 'about:srcdoc']} javaScriptEnabled={true} domStorageEnabled={true} thirdPartyCookiesEnabled={true} sharedCookiesEnabled={true} allowsInlineMediaPlayback={true} mediaPlaybackRequiresUserAction={false} mixedContentMode="never" allowFileAccess={false} setSupportMultipleWindows={false} onShouldStartLoadWithRequest={request => isAllowedTurnstileRequest(request.url, API_URL)} onError={() => setError(true)} onHttpError={() => setError(true)} onMessage={event => { try { const data = JSON.parse(event.nativeEvent.data); if (typeof data.token === 'string' && data.token.length <= 4096) { onChange(data.token); if (data.token) setOpen(false); else setError(true); } } catch { setError(true); } }}/></SafeAreaView></Modal></View>;
}
