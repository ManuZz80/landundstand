import { useCallback, useState } from 'react';
import { useFocusEffect } from 'expo-router';
import { Alert, Text, View } from 'react-native';
import { Button, Page } from '../../components/common';
import { MenuRow } from '../../components/MenuRow';
import { screenLink } from '../../data/links';
import { nativeRequest } from '../../data/native';
import { clearCompletedLogins } from '../../data/magicLink';
import { useOperator } from '../../data/useOperator';
import { ui } from '../../theme';
export default function Profile() {
  const account = useOperator(); const [busy, setBusy] = useState(false);
  useFocusEffect(useCallback(() => { void nativeRequest('/betreiber-login').catch(() => undefined); }, []));
  const firstStand = account?.stands[0];
  const logout = async () => {
    if (!firstStand) return;
    setBusy(true);
    try { const response = await nativeRequest('/stand/' + firstStand.slug + '/verwalten/abmelden', {}); if (response.meta.operator) throw new Error('Abmelden nicht möglich. Bitte erneut versuchen.'); clearCompletedLogins(); }
    catch (error) { Alert.alert('Abmelden', error instanceof Error ? error.message : 'Keine Verbindung.'); }
    finally { setBusy(false); }
  };
  return <Page title="Profil">{account ? <>
    <View style={ui.compactPanel}><Text style={ui.heading}>{account.stands.length === 1 ? 'Mein Stand' : 'Meine Stände'}</Text>{account.stands.map(stand => <View key={stand.slug} style={{ gap: 4 }}><Text style={ui.heading}>{stand.name}</Text><Text style={ui.muted}>{stand.role === 'owner' ? 'Betreiber' : 'Mitbetreiber'} · {stand.status}</Text><MenuRow title="Stand verwalten" icon="profile" onPress={() => screenLink('/stand/' + stand.slug + '/verwalten')}/></View>)}</View>
    <View style={ui.compactPanel}><Text style={ui.heading}>Mein Betreiberkonto</Text><Text style={ui.muted}>Betreiber-Newsletter: {account.newsletter ? 'abonniert' : 'nicht abonniert'}</Text>{firstStand && <><MenuRow title="Kontoinformationen" icon="profile" onPress={() => screenLink('/stand/' + firstStand.slug + '/verwalten#operator-master-data')}/><MenuRow title="Newsletter-Einstellungen" icon="mail" onPress={() => screenLink('/stand/' + firstStand.slug + '/verwalten#betreiber-newsletter')}/><Button title={busy ? 'Abmelden …' : 'Abmelden'} compact secondary disabled={busy} onPress={() => void logout()}/></>}</View>
    <View style={ui.compactPanel}><Text style={ui.heading}>Du möchtest einen weiteren Stand eintragen?</Text><MenuRow title="Weiteren Stand anmelden" onPress={() => screenLink('/stand-melden')}/></View>
  </> : <>
    <View style={ui.compactPanel}><Text style={ui.heading}>Meine Stände verwalten</Text><Text style={ui.body}>Melde dich als Betreiber an, um deine Stände, Produkte, Öffnungszeiten und Neuigkeiten zu verwalten.</Text><Button title="Als Betreiber anmelden" compact onPress={() => screenLink('/betreiber-login')}/></View>
    <View style={ui.compactPanel}><Text style={ui.heading}>Deinen Stand mit Foto verifizieren</Text><Text style={ui.body}>Bringe offizielles Werbematerial von Land &amp; Stand gut sichtbar an deinem Stand an und reiche ein Foto davon ein. Nach erfolgreicher Prüfung erhält dein Stand die Kennzeichnung „Land &amp; Stand – verifiziert“.</Text><Button title="Stand verifizieren" compact secondary onPress={() => screenLink('/stand-verifizieren')}/></View>
  </>}</Page>;
}
