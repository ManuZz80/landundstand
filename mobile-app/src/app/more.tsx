import appPackage from '../../package.json';
import { Alert, Linking, Platform, Text, View } from 'react-native';
import { Page } from '../components/common';
import { MenuRow } from '../components/MenuRow';
import { screenLink, externalBrowser } from '../data/links';
import { SITE_URL } from '../data/client';
import { ui } from '../theme';
export default function MoreScreen() {
  return <Page title="Mehr"><View style={ui.panel}><Text style={ui.heading}>Aktuelles & Einstellungen</Text><MenuRow title="Newsletter" icon="mail" onPress={() => screenLink('/newsletter')}/><MenuRow title="Einstellungen" icon="settings" onPress={() => void Linking.openSettings().catch(() => Alert.alert('Einstellungen', 'Die App-Einstellungen konnten nicht geöffnet werden.'))}/></View>
    <View style={ui.panel}><Text style={ui.heading}>Werkzeuge</Text><MenuRow title="Druckvorlagen & Markenmaterialien" onPress={() => screenLink('/markenmaterial')}/><MenuRow title="Etikettengenerator im Browser" onPress={() => void externalBrowser(SITE_URL + '/etiketten-generator')}/></View>
    <View style={ui.panel}><Text style={ui.heading}>Informationen</Text>{[['Hilfe & häufige Fragen','/fragen-und-antworten'],['Für Anbieter','/fuer-anbieter'],['Über Land & Stand','/ueber-uns'],['Neue Funktionen','/funktionen'],['Kontakt','/kontakt'],['Fehler melden','/fehler-melden']].map(([label,path]) => <MenuRow key={path} title={label!} icon="info" onPress={() => screenLink(path!)}/>)}</View>
    <View style={ui.panel}><Text style={ui.heading}>Rechtliches</Text>{[['Datenschutz','/rechtliches/datenschutz'],['Impressum','/rechtliches/impressum'],['Nutzungsbedingungen','/rechtliches/nutzungsbedingungen']].map(([label,path]) => <MenuRow key={path} title={label!} onPress={() => screenLink(path!)}/>)}</View><Text style={ui.muted}>Land & Stand · {Platform.OS === 'ios' ? 'iOS' : 'Android'} {appPackage.version} · Gutes vom Wegesrand</Text><Text style={ui.muted}>Produktsymbole von <Text accessibilityRole="link" style={{ textDecorationLine: 'underline' }} onPress={() => void externalBrowser('https://github.com/twitter/twemoji')}>Twitter und weiteren Mitwirkenden</Text> · <Text accessibilityRole="link" style={{ textDecorationLine: 'underline' }} onPress={() => void externalBrowser('https://creativecommons.org/licenses/by/4.0/')}>CC BY 4.0</Text></Text></Page>;
}
