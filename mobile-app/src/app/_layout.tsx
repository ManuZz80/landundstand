import { useEffect } from 'react';
import { MoreAccess } from '../components/MoreAccess';
import { OfflineManager } from '@maplibre/maplibre-react-native';
import { Stack } from 'expo-router';
import { StatusBar } from 'expo-status-bar';
import { SafeAreaProvider } from 'react-native-safe-area-context';
import { SearchProvider } from '../data/SearchProvider';
import { colors } from '../theme';
import { FavoritesProvider } from '../data/FavoritesProvider';
export { ErrorBoundary } from 'expo-router';
export default function RootLayout() { useEffect(() => { void OfflineManager.setMaximumAmbientCacheSize(50 * 1024 * 1024).catch(() => undefined); }, []); return <SafeAreaProvider><FavoritesProvider><SearchProvider><StatusBar style="dark"/><Stack screenOptions={{ headerBackTitle: 'Zurück', headerRight: () => <MoreAccess/>, headerTintColor: colors.primary, headerStyle: { backgroundColor: colors.cream }, contentStyle: { backgroundColor: colors.background } }}><Stack.Screen name="(tabs)" options={{ headerShown: false }}/><Stack.Screen name="more" options={{ title: 'Mehr', headerRight: () => null }}/><Stack.Screen name="stand/[slug]" options={{ title: 'Stand entdecken' }}/><Stack.Screen name="screen" options={{ title: 'Land & Stand' }}/><Stack.Screen name="tour" options={{ title: 'Tour planen' }}/><Stack.Screen name="social" options={{ title: 'Stand weiterempfehlen' }}/><Stack.Screen name="document" options={{ title: 'Datei' }}/></Stack></SearchProvider></FavoritesProvider></SafeAreaProvider>; }
