import { storageSuffix } from './environment';
import * as FileSystem from 'expo-file-system/legacy';
export interface Cached<T> { key: string; value: T; time: number }
const directory = FileSystem.documentDirectory + 'public-cache-v1' + storageSuffix + '/';
function file(key: string) { let hash = 2166136261; for (const char of key) hash = Math.imul(hash ^ char.charCodeAt(0), 16777619); return directory + (hash >>> 0).toString(16) + '.json'; }
export async function readPublicCache<T>(key: string): Promise<Cached<T> | undefined> {
  try { const entry = JSON.parse(await FileSystem.readAsStringAsync(file(key))) as Cached<T>; return entry.key === key && Number.isFinite(entry.time) && entry.value !== undefined ? entry : undefined; } catch { return undefined; }
}
export async function writePublicCache<T>(entry: Cached<T>): Promise<void> {
  await FileSystem.makeDirectoryAsync(directory, { intermediates: true });
  const target = file(entry.key); const temporary = target + '.tmp';
  await FileSystem.writeAsStringAsync(temporary, JSON.stringify(entry));
  await FileSystem.moveAsync({ from: temporary, to: target });
}
