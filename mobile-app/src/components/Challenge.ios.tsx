import { useEffect, useEffectEvent, useState } from 'react';
import { Text, View } from 'react-native';
import { WebView } from 'react-native-webview';
import { isAllowedTurnstileRequest } from '../security/turnstile';
import { API_URL } from '../data/client';
import { Button } from './common';
import { ui } from '../theme';

export function Challenge({ action, value, onChange }: { action: string; value: string; onChange: (value: string) => void }) {
  const [attempt, setAttempt] = useState(0);
  const [error, setError] = useState(false);
  const expire = useEffectEvent(() => onChange(''));
  useEffect(() => {
    if (!value) return;
    const timer = setTimeout(() => expire(), 240000);
    return () => clearTimeout(timer);
  }, [value]);
  const uri = API_URL + '/app-pruefung?action=' + encodeURIComponent(action);
  return <View style={{ gap: 12 }}>
    <Text style={ui.muted} accessibilityLiveRegion="polite">{value ? 'Prüfung bestätigt.' : 'Sicherheitsprüfung durch Cloudflare'}</Text>
    {!value && !error && <WebView key={attempt} source={{ uri }} containerStyle={{ flex: 0, height: 160 }} style={{ flex: 0, height: 160 }}
      originWhitelist={['https://*']} mixedContentMode="never" allowFileAccess={false} setSupportMultipleWindows={false}
      onShouldStartLoadWithRequest={request => isAllowedTurnstileRequest(request.url, API_URL)}
      onError={() => setError(true)} onHttpError={() => setError(true)}
      onMessage={event => {
        if (event.nativeEvent.url !== uri) return;
        try {
          const data = JSON.parse(event.nativeEvent.data);
          if (typeof data.token === 'string' && data.token.length <= 4096) {
            onChange(data.token);
            setError(!data.token);
          }
        } catch { setError(true); }
      }}/>}
    {error && <><Text style={ui.body}>Die Sicherheitsprüfung konnte nicht abgeschlossen werden.</Text><Button secondary title="Prüfung erneut laden" onPress={() => { setError(false); setAttempt(current => current + 1); }}/></>}
  </View>;
}
