import { useEffect, useMemo, useRef, useState } from 'react';
import { Text, View } from 'react-native';
import { router, Stack, useLocalSearchParams } from 'expo-router';
import { Button, Page, Status } from '../components/common';
import { NativeNodes } from '../components/NativeNodes';
import { DocumentActions } from '../components/DocumentActions';
import { nativeRequest, type NativeResponse, type NativeScreen } from '../data/native';
import { externalBrowser } from '../data/links';
import { finishLogin } from '../data/magicLink';
import { ui } from '../theme';

import { editorialNodes, isEditorialPage } from '../data/editorialPresentation';
import { submissionNodes } from '../data/submissionPresentation';

export default function Screen({initialPath}:{initialPath?:string}={}) {
  const params = useLocalSearchParams<{ path: string }>();
  const path=initialPath || params.path;
  const previousPath=useRef(path);
  const [screen, setScreen] = useState<NativeScreen>();
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [revision, setRevision] = useState(0);
  const [target, setTarget] = useState({ path, revision: 0 });
  const load = (path: string) => { setLoading(true); setError(''); setTarget(value => ({ path, revision: value.revision + 1 })); };
  useEffect(() => {
    let live = true;
    const fetchScreen = async () => {
      let response = await (/^\/betreiber\/anmelden\/[a-f0-9]{64}(?:[?#]|$)/.test(target.path) ? finishLogin(target.path) : nativeRequest(target.path));
      if (target.path.startsWith('/betreiber/anmelden/') && response.meta.operator && response.data.kind === 'redirect'
        && /^\/stand\/[^/]+\/verwalten$/.test(response.data.url || '') && live) {
        router.replace('/profile');
        return response.data;
      }
      for (let redirects = 0; response.data.kind === 'redirect'; redirects++) {
        if (redirects >= 5) throw new Error('Die Ansicht konnte nicht geöffnet werden. Bitte melde dich erneut an.');
        response = await nativeRequest(response.data.url!);
      }
      return response.data;
    };
    void fetchScreen().then(data => { if (live) { setScreen(data); setRevision(value => value + 1); } }).catch(e => { if (live) setError(e.message); }).finally(() => { if (live) setLoading(false); });
    return () => { live = false; };
  }, [target]);
  useEffect(() => { if(path && previousPath.current!==path){previousPath.current=path;load(path);} }, [path]);
  const complete = (response: NativeResponse) => {
    if (response.data.kind === 'redirect') { void load(response.data.url!); return; }
    if (!response.data.kind) { setScreen({ kind: 'message', message: response.data.message || 'Die Änderung wurde gespeichert.' }); return; }
    setScreen(response.data); setRevision(value => value + 1);
  };
  const nodes = useMemo(() => {
    const source = screen?.nodes || [];
    return screen?.path?.split(/[?#]/)[0] === '/stand-melden'
      ? submissionNodes(source, screen.title || 'Verkaufsstand melden')
      : editorialNodes(screen?.path || '', source);
  }, [screen]);
  return <Page title={screen?.title || 'Land & Stand'} showTitle={!(screen?.kind === 'screen' && isEditorialPage(screen.path))}><Stack.Screen options={{ title: screen?.title || 'Land & Stand' }}/><Status loading={loading} error={error} retry={() => void load(screen?.path || path)}/>{!loading && screen?.kind === 'screen' && <NativeNodes key={revision} nodes={nodes} context={{ complete, editorial: isEditorialPage(screen.path) }}/ >}{!loading && screen?.kind === 'print' && <DocumentActions source={{ html: screen.html, name: 'Land-und-Stand-Zahlungsschild.pdf' }}/ >}{!loading && screen?.kind === 'file' && <DocumentActions source={{ base64: screen.base64, mime: screen.mime }}/ >}{screen?.kind === 'external' && <View style={ui.panel}><Text style={ui.body}>Dieses Angebot öffnet sich im Browser.</Text><Button title="Im Browser öffnen" onPress={() => void externalBrowser(screen.url!)}/></View>}{screen?.kind === 'message' && <View style={ui.panel}><Text accessibilityLiveRegion="polite" style={ui.body}>{screen.message}</Text><Button title="Zurück zur Übersicht" secondary onPress={() => void load(path)}/></View>}</Page>;
}
