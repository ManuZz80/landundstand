import type { ExpoConfig } from 'expo/config';
const { hosts } = require('./src/data/environment') as { hosts: string[] };
const personal = process.env.IOS_PERSONAL_TEAM_TEST === '1';
const attestEnvironment = process.env.IOS_APP_ATTEST_ENVIRONMENT;
if (attestEnvironment && !['development', 'production'].includes(attestEnvironment)) throw new Error('Ungültige App-Attest-Umgebung.');
if (personal && attestEnvironment) throw new Error('App Attest erfordert ein Profil mit App-Attest-Berechtigung.');

const config: ExpoConfig = {
  name: 'Land & Stand', owner: 'it-services-manuel-mertineit', slug: 'landandstand', version: '0.4.8',
  scheme: 'landundstand', platforms: ['android', 'ios'], orientation: 'default',
  userInterfaceStyle: 'light', icon: './assets/icon.png',
  ios: {
    bundleIdentifier: personal ? 'de.landundstand.app.geraetetest' : 'de.landundstand.app',
    buildNumber: '7', supportsTablet: true,
    associatedDomains: personal ? undefined : hosts.map(host => 'applinks:' + host),
    entitlements: attestEnvironment ? { 'com.apple.developer.devicecheck.appattest-environment': attestEnvironment } : {},
    infoPlist: { CFBundleDevelopmentRegion: 'de', CFBundleLocalizations: ['de'] },
  },
  android: { package: 'de.landundstand.app', versionCode: 15,
    adaptiveIcon: { foregroundImage: './assets/icon.png', backgroundColor: '#F8F5EB' },
    blockedPermissions: ["android.permission.RECORD_AUDIO","android.permission.ACCESS_BACKGROUND_LOCATION","android.permission.READ_EXTERNAL_STORAGE","android.permission.WRITE_EXTERNAL_STORAGE","android.permission.SYSTEM_ALERT_WINDOW","android.permission.VIBRATE"],
    intentFilters: [{ action: 'VIEW', autoVerify: true, category: ['BROWSABLE', 'DEFAULT'], data: ['/stand/', '/betreiber/anmelden/', '/betreiber/einladung/', '/folgen/', '/newsletter/', '/stand-verifizieren/', '/bestaetigen/', '/doppelmeldung/', '/stand-aktualisierung/', '/routenplaner'].flatMap(pathPrefix => hosts.map(host => ({ scheme: 'https', host, pathPrefix }))) }],
  },
  plugins: ['./tools/with-ios-expo-jsi-compat.js', 'expo-router', '@maplibre/maplibre-react-native', ['expo-location', { locationWhenInUsePermission: 'Dein Standort wird nur zum Finden und Melden von Ständen verwendet.' }], 'expo-secure-store', ['expo-image-picker', { photosPermission: 'Wähle Fotos für deinen Stand oder deine Meldung aus.', cameraPermission: 'Nimm ein Foto für deinen Stand oder deine Meldung auf.', microphonePermission: false }]],
  extra: { iosAppAttest: Boolean(attestEnvironment), iosAppAttestKeyScope: process.env.IOS_APP_ATTEST_KEY_SCOPE, eas: { projectId: '54ed0aec-e4b7-4ce7-9790-5cc7ed8549e1' } },
  experiments: { typedRoutes: true },
};
export default config;
