import { useEffect, useState } from 'react';
import { Image, Text } from 'react-native';
import { SITE_URL } from '../data/client';
import { nativeRequest } from '../data/native';
import { ui } from '../theme';
export function NativeImage({ url, label }: { url: string; label: string }) {
  const [resource, setResource] = useState<{ url: string; uri?: string; error?: string }>();
  const parsed = new URL(url, SITE_URL);
  const protectedImage = parsed.pathname.includes('/verwalten/');
  useEffect(() => {
    if (!protectedImage) return;
    let live = true;
    void nativeRequest(url).then(response => {
      if (response.data.kind !== 'file' || !response.data.base64) throw new Error('Bild nicht verfügbar. Bitte lade die Ansicht erneut.');
      if (live) setResource({ url, uri: 'data:' + response.data.mime + ';base64,' + response.data.base64 });
    }).catch(e => { if (live) setResource({ url, error: e.message }); });
    return () => { live = false; };
  }, [url, protectedImage]);
  if (parsed.origin !== SITE_URL) return null;
  const current = resource?.url === url ? resource : undefined;
  const uri = protectedImage ? current?.uri : parsed.toString();
  return uri ? <Image source={{ uri }} style={{ width: '100%', height: 220 }} resizeMode="contain" accessibilityLabel={label}/> : <Text style={ui.muted}>{current?.error || 'Bild wird geladen …'}</Text>;
}
