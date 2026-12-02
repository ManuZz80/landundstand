import { router } from 'expo-router';
import * as WebBrowser from 'expo-web-browser';
import { Alert, Linking } from 'react-native';
import { hosts } from './environment';
import { SITE_URL } from './client';

export async function externalBrowser(url: string) {
  const parsed = new URL(url, SITE_URL);
  if (!['https:', 'http:'].includes(parsed.protocol)) { Alert.alert('Link', 'Dieser Link kann nicht im Browser geöffnet werden.'); return; }
  try { await WebBrowser.openBrowserAsync(parsed.toString()); } catch { Alert.alert('Browser nicht verfügbar', 'Bitte installiere oder aktiviere einen Browser.'); }
}

export function screenLink(path: string) { router.push({ pathname: '/screen', params: { path } }); }
export async function followLink(url: string, download = false) {
  const parsed = new URL(url, SITE_URL);
  if (['mailto:', 'tel:'].includes(parsed.protocol)) { await Linking.openURL(parsed.toString()).catch(() => Alert.alert('Nicht verfügbar', 'Auf dem Gerät ist keine passende App eingerichtet.')); return; }
  if (!hosts.some(host => parsed.origin === 'https://' + host)) { await externalBrowser(parsed.toString()); return; }
  const path = parsed.pathname;
  if (/^\/admin(?:[/-]|$)/.test(path)) return;
  if (path === '/etiketten-generator' || path.includes('/massenimport') || path.startsWith('/angebote/')) { await externalBrowser(parsed.toString()); return; }
  if (download || path.startsWith('/downloads/') || path.startsWith('/qr/')) { router.push({ pathname: '/document', params: { url: parsed.toString() } }); return; }
  if (path === '/routenplaner') { router.push({ pathname: '/tour', params: { stand: parsed.searchParams.get('stand') || '', shared: parsed.hash.startsWith('#rad=') ? parsed.hash.slice(5) : '' } }); return; }
  if (path.startsWith('/native-social/')) { router.push({ pathname: '/social', params: { slug: path.split('/')[2] } }); return; }
  if (path === '/') { router.navigate({ pathname: '/discover', params: Object.fromEntries(parsed.searchParams) }); return; }
  if (/^\/stand\/[a-z0-9-]+$/.test(path) && !parsed.hash) { router.push({ pathname: '/stand/[slug]', params: { slug: path.split('/')[2] } }); return; }
  screenLink(path + parsed.search + parsed.hash);
}
