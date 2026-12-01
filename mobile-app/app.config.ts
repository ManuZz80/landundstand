import type { ExpoConfig } from 'expo/config';
const config: ExpoConfig = {
  name: 'Land & Stand', slug: 'landandstand', version: '0.4.4',
  scheme: 'landundstand', platforms: ['android'], orientation: 'default',
  userInterfaceStyle: 'light', icon: './assets/icon.png',
  android: { package: 'de.landundstand.app', versionCode: 9,
    adaptiveIcon: { foregroundImage: './assets/icon.png', backgroundColor: '#F8F5EB' },
    blockedPermissions: ["android.permission.RECORD_AUDIO","android.permission.ACCESS_BACKGROUND_LOCATION","android.permission.READ_EXTERNAL_STORAGE","android.permission.WRITE_EXTERNAL_STORAGE","android.permission.SYSTEM_ALERT_WINDOW","android.permission.VIBRATE"],
    intentFilters: [{ action: 'VIEW', autoVerify: true, category: ['BROWSABLE', 'DEFAULT'], data: ['/stand/', '/betreiber/anmelden/', '/betreiber/einladung/', '/folgen/', '/newsletter/', '/stand-verifizieren/', '/bestaetigen/', '/doppelmeldung/', '/stand-aktualisierung/', '/routenplaner'].flatMap(pathPrefix => ['www.landundstand.de', 'landundstand.de'].map(host => ({ scheme: 'https', host, pathPrefix }))) }],
  },
  plugins: ['expo-router', '@maplibre/maplibre-react-native', ['expo-location', { locationWhenInUsePermission: 'Dein Standort wird nur zum Finden und Melden von Ständen verwendet.' }], 'expo-secure-store', ['expo-image-picker', { photosPermission: 'Wähle Fotos für deinen Stand oder deine Meldung aus.', cameraPermission: 'Nimm ein Foto für deinen Stand oder deine Meldung auf.', microphonePermission: false }]],
  extra: { eas: { projectId: '54ed0aec-e4b7-4ce7-9790-5cc7ed8549e1' } },
  experiments: { typedRoutes: true },
};
export default config;
