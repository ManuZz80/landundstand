import { storageSuffix } from './environment';
import * as SecureStore from 'expo-secure-store';
import { API_URL } from './client';

export interface NativeNode {
  kind: 'text' | 'heading' | 'group' | 'section' | 'image' | 'link' | 'field' | 'form' | 'submit' | 'challenge' | 'position' | 'addStop' | 'removeStop';
  integrityPlatforms?: string[];
  classes?: string; id?: string; text?: string; tag?: string; nodes?: NativeNode[]; url?: string; download?: boolean;
  name?: string; type?: string; label?: string; value?: string; required?: boolean; checked?: boolean;
  multiple?: boolean; maxLength?: number; minLength?: number; placeholder?: string; accept?: string;
  options?: { value: string; label: string; provider?: string; allowedProviders?: string; privateUnavailable?: boolean }[];
  method?: string; action?: string; width?: number; height?: number;
  when?: string[]; routeIndex?: number; prefix?: string; categorySlug?: string; min?: string; max?: string;
}
export interface NativeScreen {
  kind: 'screen' | 'redirect' | 'external' | 'message' | 'print' | 'file'; title?: string; path?: string;
  nodes?: NativeNode[]; url?: string; message?: string;
  html?: string; mime?: string; base64?: string; ok?: boolean; error?: string; errors?: string[]; fieldErrors?: Record<string, string>;
}
export interface OperatorProfile { stands:{name:string;slug:string;role:'owner'|'co_operator';status:string}[];newsletter:boolean }
let operator:OperatorProfile|null=null;
const listeners=new Set<()=>void>();
export const operatorSnapshot=()=>operator;
export const subscribeOperator=(listener:()=>void)=>{listeners.add(listener);return ()=>{listeners.delete(listener);};};
function updateOperator(value:OperatorProfile|null){if(JSON.stringify(operator)!==JSON.stringify(value)){operator=value;listeners.forEach(listener=>listener());}}
export interface NativeResponse<T = NativeScreen> { data: T; meta: { session: string; csrf: string; status: number; integrityRejected?: boolean; operator?:OperatorProfile|null }; error?: { message: string } | null }
export interface Upload { uri: string; name: string; type: string }
export type FormValues = Record<string, string | string[] | Upload[]>;
let csrf = '';
let tail: Promise<unknown> = Promise.resolve();
const SESSION_KEY = 'landstand.native.session.v1' + storageSuffix;

export function nativeRequest<T = NativeScreen>(path: string, values?: FormValues, progress?: (percent: number) => void): Promise<NativeResponse<T>> {
  const operation = tail.catch(() => undefined).then(() => send<T>(path, values, progress));
  tail = operation.then(() => undefined, () => undefined);
  return operation;
}

async function send<T>(path: string, values?: FormValues, progress?: (percent: number) => void): Promise<NativeResponse<T>> {
  if (!path.startsWith('/') || path.startsWith('//') || /^\/admin(?:[/-]|$)/.test(path)) throw new Error('Diese Ansicht gehört nicht zur App.');
  const session = await SecureStore.getItemAsync(SESSION_KEY);
  const form = new FormData();
  if (values) {
    for (const [key, value] of Object.entries({ ...values, csrf_token: csrf || values.csrf_token })) {
      if (typeof value === 'string') form.append(key, value);
      else for (const item of value || []) {
        if (typeof item === 'string') form.append(key, item);
        else form.append(key, item as unknown as Blob);
      }
    }
  }
  const result = await new Promise<NativeResponse<T>>((resolve, reject) => {
    const xhr = new XMLHttpRequest();
    xhr.open(values ? 'POST' : 'GET', API_URL + '/api/v1/screen?path=' + encodeURIComponent(path));
    xhr.timeout = values ? 90000 : 25000;
    xhr.setRequestHeader('Accept', 'application/json');
    if (session) xhr.setRequestHeader('X-Landstand-Session', session);
    xhr.upload.onprogress = event => { if (event.lengthComputable) progress?.(Math.round(event.loaded / event.total * 100)); };
    xhr.onerror = () => reject(new Error('Keine Verbindung. Deine Eingaben bleiben erhalten. Bitte versuche es erneut.'));
    xhr.ontimeout = () => reject(new Error(values ? 'Die Antwort dauert zu lange. Prüfe vor erneutem Absenden, ob die Änderung bereits übernommen wurde.' : 'Die Antwort dauert zu lange. Bitte versuche es erneut.'));
    xhr.onload = () => {
      try {
        const parsed = JSON.parse(xhr.responseText) as NativeResponse<T>;
        if (!parsed.meta || !parsed.data) throw new Error(parsed.error?.message || 'Die Verbindung zu Land & Stand ist momentan nicht verfügbar. Bitte versuche es später erneut.');
        resolve(parsed);
      } catch (error) { reject(new Error(error instanceof SyntaxError ? 'Die Verbindung zu Land & Stand ist momentan nicht verfügbar. Bitte versuche es später erneut.' : (error as Error).message)); }
    };
    xhr.send(values ? form : null);
  });
  if (result.meta.session) await SecureStore.setItemAsync(SESSION_KEY, result.meta.session);
  csrf = result.meta.csrf;
  if ('operator' in result.meta) updateOperator(result.meta.operator || null);
  return result;
}

export async function getSession() { return SecureStore.getItemAsync(SESSION_KEY); }
export async function forgetSession() { csrf = ''; updateOperator(null); await SecureStore.deleteItemAsync(SESSION_KEY); }
export function flatten(nodes: NativeNode[]): NativeNode[] { return nodes.flatMap(node => [node, ...flatten(node.nodes || [])]); }
export function initialValues(nodes: NativeNode[]): FormValues {
  const values: FormValues = {};
  for (const node of flatten(nodes)) {
    if (node.kind !== 'field' || !node.name || node.type === 'file') continue;
    if (node.type === 'checkbox' || node.type === 'radio') {
      if (!node.checked) continue;
      if (node.name.endsWith('[]')) values[node.name] = [...(values[node.name] as string[] || []), node.value || 'on'];
      else values[node.name] = node.value || 'on';
    } else values[node.name] = node.value || '';
  }
  return values;
}
