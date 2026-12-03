import { storageSuffix } from '../data/environment';
import { Platform } from 'react-native';
import Constants from 'expo-constants';
import * as Integrity from '@expo/app-integrity';
import * as SecureStore from 'expo-secure-store';
import { CryptoDigestAlgorithm, digestStringAsync } from 'expo-crypto';
import { nativeRequest, type FormValues } from '../data/native';

const storeScope = Constants.expoConfig?.extra?.iosAppAttestKeyScope === 'store' ? '.store' : '';
const keySlot = 'landstand.app-attest.key.v1' + storageSuffix + storeScope;
export function canUseNativeProof(platforms: string[]): boolean {
  return platforms.includes(Platform.OS) && (Platform.OS === 'android' || (Platform.OS === 'ios' && Constants.expoConfig?.extra?.iosAppAttest === true));
}

type Challenge = { id: string; message: string; register?: boolean; project?: string };
let preparedProject: string | undefined;
let pending: Promise<unknown> = Promise.resolve();
async function deviceKey() {
  const saved = await SecureStore.getItemAsync(keySlot);
  if (saved) return saved;
  const key = await Integrity.generateKeyAsync();
  await SecureStore.setItemAsync(keySlot, key, { keychainAccessible: SecureStore.WHEN_UNLOCKED_THIS_DEVICE_ONLY });
  return key;
}

export function protectedRequest(path: string, action: string, data: FormValues, progress: (percent: number) => void) {
  // Serialize registration and assertions so counters reach the server in signing order.
  const next = pending.then(() => sendProtected(path, action, data, progress));
  pending = next.catch(() => undefined);
  return next;
}

class AppleProofError extends Error {}

const attestedKeySlot = keySlot + '.attested';
const secureOptions = { keychainAccessible: SecureStore.WHEN_UNLOCKED_THIS_DEVICE_ONLY };

async function appleProof(path: string, action: string, data: FormValues): Promise<Record<string, string>> {
  if (!Integrity.isSupported) throw new AppleProofError('Dieses Gerät unterstützt Apple App Attest nicht.');
  for (let attempt = 0; attempt < 2; attempt++) {
    const key = await deviceKey();
    const challenge = await nativeRequest<Challenge>('/native-integrity/challenge', {
      ...data, _ls_platform: 'ios', _ls_action: action, _ls_target: path, _ls_key: key,
    });
    const { id, message, register } = challenge.data;
    if (challenge.meta.status !== 200 || !id || !message) throw new AppleProofError('Die Sicherheitsanfrage wurde vom Server nicht bestätigt. Bitte öffne das Formular erneut.');
    const stale = register && await SecureStore.getItemAsync(attestedKeySlot) === key;
    if (!stale) {
      try {
        const proof: Record<string, string> = { id };
        if (register) {
          proof.attestation = await Integrity.attestKeyAsync(key, 'register.' + message);
          await SecureStore.setItemAsync(attestedKeySlot, key, secureOptions);
        }
        proof.assertion = await Integrity.generateAssertionAsync(key, message);
        return proof;
      } catch (error) {
        const code = (error as { code?: string }).code;
        if (code === 'ERR_APP_INTEGRITY_SERVER_UNAVAILABLE') throw new AppleProofError('Apple ist für die Geräteprüfung gerade nicht erreichbar. Bitte versuche es später erneut.');
        if (code !== 'ERR_APP_INTEGRITY_INVALID_KEY' && !(register && code === 'ERR_APP_INTEGRITY_INVALID_INPUT')) throw error;
      }
    }
    // Apple attests a key only once. A lost registration needs a fresh key and challenge.
    await SecureStore.deleteItemAsync(keySlot);
    await SecureStore.deleteItemAsync(attestedKeySlot);
  }
  throw new AppleProofError('Das iPhone konnte seinen Sicherheitsschlüssel nicht registrieren. Bitte versuche es später erneut.');
}

async function sendProtected(path: string, action: string, data: FormValues, progress: (percent: number) => void) {
  let proof: Record<string, string>;
  if (Platform.OS === 'ios') {
    try {
      proof = await appleProof(path, action, data);
    } catch (error) {
      if (error instanceof AppleProofError) throw error;
      throw new Error('Die Apple-Geräteprüfung ist derzeit nicht verfügbar. Bitte tippe später erneut auf Senden.');
    }
  } else {
    try {
      const challenge = await nativeRequest<Challenge>('/native-integrity/challenge', {
        ...data, _ls_platform: Platform.OS, _ls_action: action, _ls_target: path, _ls_key: '',
      });
      const { id, message, project } = challenge.data;
      if (challenge.meta.status !== 200 || !id || !message || !project) throw new Error();
      proof = { id };
      if (project !== preparedProject) {
        await Integrity.prepareIntegrityTokenProviderAsync(project);
        preparedProject = project;
      }
      try {
        const hash = await digestStringAsync(CryptoDigestAlgorithm.SHA256, message);
        proof.token = await Integrity.requestIntegrityCheckAsync(hash);
      } catch (error) {
        if ((error as { code?: string }).code === 'ERR_APP_INTEGRITY_PROVIDER_INVALID') preparedProject = undefined;
        throw error;
      }
    } catch {
      throw new Error('Die Sicherheitsprüfung konnte nicht abgeschlossen werden. Bitte prüfe die Verbindung und tippe erneut auf Senden.');
    }
  }
  const response = await nativeRequest(path, { ...data, _ls_proof: JSON.stringify(proof) }, progress);
  if (response.meta.integrityRejected) throw new Error('Die Sicherheitsprüfung wurde abgelehnt. Bitte tippe erneut auf Senden.');
  return response;
}
