import { createContext, useRef, type ComponentRef, type ReactNode } from 'react';
import { useSegments } from 'expo-router';
import { MoreAccess } from './MoreAccess';
import { ActivityIndicator, Alert, Image, Linking, Platform, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { colors, ui } from '../theme';
export function Button({ title, onPress, secondary = false, cancel = false, accessibilityLabel, disabled = false, compact = false }: { title: string; onPress: () => void; secondary?: boolean; cancel?: boolean; accessibilityLabel?: string; disabled?: boolean; compact?: boolean }) {
  return <Pressable accessibilityRole="button" accessibilityLabel={accessibilityLabel} accessibilityState={{ disabled }} disabled={disabled} onPress={onPress} style={({ pressed }) => [styles.button, compact && { paddingHorizontal: 6, paddingVertical: 10 }, secondary && styles.secondary, cancel && styles.cancel, (pressed || disabled) && { opacity: 0.65 }]}><Text style={[styles.buttonText, compact && { fontSize: 14 }, secondary && { color: colors.primary }, cancel && { color: colors.surface }]}>{title}</Text></Pressable>;
}
export const ScrollToControl = createContext<(control: ComponentRef<typeof View>) => void>(() => {});
export function Page({ title, children, showTitle = true }: { title: string; showTitle?: boolean; children: ReactNode }) {
  const scroll = useRef<ComponentRef<typeof ScrollView>>(null);
  const reveal = (control: ComponentRef<typeof View>) => {
    const inner = scroll.current?.getInnerViewRef();
    if (inner) control.measureLayout(inner, (_x, y) => scroll.current?.scrollTo({ y: Math.max(0, y - 16), animated: true }), () => {});
  };
  const inTabs = useSegments()[0] === '(tabs)';
  return <SafeAreaView style={ui.screen} edges={inTabs ? ['top', 'left', 'right'] : ['bottom', 'left', 'right']}>
    {inTabs && <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8, paddingHorizontal: 16, paddingVertical: 4 }}><Text accessibilityRole="header" style={[ui.title, { flex: 1 }]}>{title}</Text><MoreAccess/></View>}
    <ScrollToControl.Provider value={reveal}><ScrollView ref={scroll} keyboardShouldPersistTaps="handled" contentContainerStyle={ui.content}>{!inTabs && showTitle && title !== 'Mehr' && <Text accessibilityRole="header" style={ui.title}>{title}</Text>}{children}</ScrollView></ScrollToControl.Provider>
  </SafeAreaView>;
}
export function Brand() { return <View style={styles.brand}><Image source={require('../../assets/icon.png')} style={styles.icon} accessibilityLabel="Land & Stand"/><View style={{ flex: 1 }}><Text style={styles.brandName}>Land & Stand</Text><Text style={ui.muted}>Gutes vom Wegesrand</Text></View><MoreAccess/></View>; }
export function Status({ loading, error, stale, retry }: { loading: boolean; error?: string; stale?: boolean; retry: () => void }) {
  if (!loading && !error) return null;
  return <View style={ui.panel} accessibilityLiveRegion="polite">{loading && <><ActivityIndicator color={colors.primary} accessibilityLabel="Daten werden geladen"/><Text style={ui.body}>Daten werden geladen …</Text></>}{error && <><Text style={ui.body}>{error}</Text>{stale && <Text style={ui.muted}>Du siehst zuletzt geladene Angaben. Sie können inzwischen veraltet sein.</Text>}<Button title="Erneut versuchen" onPress={retry}/></>}</View>;
}
export function showLocationError(error: unknown, retry: () => void) {
  if (error instanceof Error && 'canAskAgain' in error) {
    const settings = Platform.OS === 'ios' ? 'iOS-Einstellungen auf deinem iPhone' : 'Android-Einstellungen';
    Alert.alert('Standort nicht freigegeben', error.canAskAgain
      ? 'Für die GPS-Position benötigt Land & Stand deine Freigabe.'
      : 'Öffne die ' + settings + ' für Land & Stand und erlaube den Standortzugriff beim Verwenden der App.', [
      { text: 'Abbrechen', style: 'cancel' },
      error.canAskAgain ? { text: 'Erneut versuchen', onPress: retry }
        : { text: 'Einstellungen öffnen', onPress: () => void Linking.openSettings().catch(() => Alert.alert('Einstellungen', 'Bitte öffne die ' + settings + ' für Land & Stand.')) },
    ]);
  } else Alert.alert('Standort nicht verfügbar', error instanceof Error ? error.message : 'Bitte versuche es erneut.');
}
export async function openLink(url: string) {
  try { await Linking.openURL(url); } catch { Alert.alert('Link nicht geöffnet', 'Auf diesem Gerät konnte keine passende App geöffnet werden.'); }
}
const styles = StyleSheet.create({ button: { minHeight: 48, paddingHorizontal: 18, paddingVertical: 12, borderRadius: 8, justifyContent: 'center', alignItems: 'center', backgroundColor: colors.primary }, secondary: { backgroundColor: colors.pale }, cancel: { backgroundColor: '#963838' }, buttonText: { fontSize: 16, fontWeight: '700', color: colors.surface, textAlign: 'center' }, brand: { paddingHorizontal: 16, paddingVertical: 12, flexDirection: 'row', gap: 12, alignItems: 'center', backgroundColor: colors.surface }, icon: { width: 46, height: 46 }, brandName: { fontSize: 24, fontFamily: 'serif', fontWeight: '700', color: colors.dark } });
