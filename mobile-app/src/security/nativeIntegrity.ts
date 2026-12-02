import { storageSuffix } from '../data/environment';
import { Platform } from 'react-native';
import Constants from 'expo-constants';
import * as Integrity from '@expo/app-integrity';
import * as SecureStore from 'expo-secure-store';
import { CryptoDigestAlgorithm, digestStringAsync } from 'expo-crypto';
import { nativeRequest, type FormValues } from '../data/native';

const keySlot = 'landstand.app-attest.key.v1' + storageSuffix;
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

async function sendProtected(path: string, action: string, data: FormValues, progress: (percent: number) => void) {
  let proof: Record<string, string>;
  try {
    let key = '';
    if (Platform.OS === 'ios') {
      if (!Integrity.isSupported) throw new Error();
      key = await deviceKey();
    }
    const challenge = await nativeRequest<Challenge>('/native-integrity/challenge', { ...data,
      _ls_platform: Platform.OS, _ls_action: action, _ls_target: path, _ls_key: key });
    const { message, id, register, project } = challenge.data;
    if (challenge.meta.status !== 200 || !id || !message) throw new Error();
    proof = { id };
    if (Platform.OS === 'ios') {
      if (register) {
        try { proof.attestation = await Integrity.attestKeyAsync(key, 'register.' + message); }
        catch (error) {
          if ((error as { code?: string }).code === 'ERR_APP_INTEGRITY_INVALID_KEY') await SecureStore.deleteItemAsync(keySlot);
          throw error;
        }
      }
      try { proof.assertion = await Integrity.generateAssertionAsync(key, message); }
      catch (error) {
        if ((error as { code?: string }).code === 'ERR_APP_INTEGRITY_INVALID_KEY') await SecureStore.deleteItemAsync(keySlot);
        throw error;
      }
    } else {
      if (!project) throw new Error();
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
    }
  } catch {
    throw new Error('Die Sicherheitsprüfung konnte nicht abgeschlossen werden. Bitte prüfe die Verbindung und tippe erneut auf Senden.');
  }
  const response = await nativeRequest(path, { ...data, _ls_proof: JSON.stringify(proof) }, progress);
  if (response.meta.integrityRejected) throw new Error('Die Sicherheitsprüfung wurde abgelehnt. Bitte tippe erneut auf Senden.');
  return response;
}
