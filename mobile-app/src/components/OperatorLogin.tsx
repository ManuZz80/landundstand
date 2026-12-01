import { useCallback, useState } from 'react';
import { Text, View } from 'react-native';
import { useFocusEffect } from 'expo-router';
import { nativeRequest, type NativeResponse } from '../data/native';
import { useResource } from '../data/useResource';
import { followLink, screenLink } from '../data/links';
import { NativeNodes } from './NativeNodes';
import { Button, Status } from './common';
import { ui } from '../theme';
export function OperatorLogin() {
  const [submitted, setSubmitted] = useState<NativeResponse>();
  const loader = useCallback(() => nativeRequest('/betreiber-login'), []);
  const resource = useResource('operator-profile-login', loader);
  const retry = resource.retry;
  useFocusEffect(useCallback(() => { setSubmitted(undefined); retry(); }, [retry]));
  const complete = (response: NativeResponse) => {
    if (response.data.kind === 'redirect' && response.data.url) void followLink(response.data.url);
    else setSubmitted(response);
  };
  const response = submitted || resource.data;
  return <View style={{ gap: 16 }}><Text style={ui.heading}>Betreiberzugang</Text><Status {...resource}/>{!resource.loading && response?.data.kind === 'screen' && <NativeNodes nodes={response!.data.nodes || []} context={{ complete }}/ >}{!resource.loading && response?.data.kind === 'redirect' && <View style={ui.panel}><Text style={ui.heading}>Deine Betreiberverwaltung</Text><Text style={ui.body}>Du bist angemeldet. Hier kannst du deine freigegebenen Verkaufsstände verwalten.</Text><Button title="Meine Stände verwalten" onPress={() => screenLink(response!.data.url!)}/></View>}</View>;
}
