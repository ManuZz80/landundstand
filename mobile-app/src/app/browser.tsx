import { useEffect } from 'react';
import { Text } from 'react-native';
import { useLocalSearchParams } from 'expo-router';
import { Button, Page } from '../components/common';
import { externalBrowser } from '../data/links';
import { ui } from '../theme';
export default function BrowserDestination() {
  const { url } = useLocalSearchParams<{ url: string }>();
  useEffect(() => { if (url) void externalBrowser(url); }, [url]);
  return <Page title="Im Browser fortsetzen"><Text style={ui.body}>Dieses Werkzeug öffnet sich im Browser. Dort kannst du dich mit deinem Betreiberzugang anmelden.</Text><Button title="Browser öffnen" onPress={() => void externalBrowser(url)}/></Page>;
}
