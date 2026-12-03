import type { Envelope, Search, Stand } from './types';
import { api, site } from './environment';
export const API_URL = api;
export const SITE_URL = site;
export class ApiError extends Error { constructor(message: string, public status: number) { super(message); } }
export async function request<T>(path: string, signal?: AbortSignal): Promise<Envelope<T>> {
  const controller = new AbortController();
  const cancel = () => controller.abort();
  if (signal?.aborted) controller.abort();
  signal?.addEventListener('abort', cancel);
  const timeout = setTimeout(cancel, 15000);
  try {
    const response = await fetch(API_URL + '/api/v1' + path, { headers: { Accept: 'application/json' }, signal: controller.signal, credentials: 'omit' });
    if (!response.headers.get('content-type')?.includes('application/json')) throw new ApiError('Die Standdaten sind momentan nicht erreichbar. Bitte versuche es später erneut.', response.status);
    const result: Envelope<T> = await response.json();
    if (!response.ok || result.error) throw new ApiError(result.error?.message || 'Die Daten konnten nicht geladen werden.', response.status);
    if (!('data' in result) || !result.meta) throw new ApiError('Die Antwort konnte nicht gelesen werden.', 502);
    return result;
  } catch (error) {
    if (signal?.aborted) throw error;
    if (error instanceof ApiError) throw error;
    throw new ApiError('Keine Verbindung. Prüfe dein Internet und versuche es erneut.', 0);
  } finally { clearTimeout(timeout); signal?.removeEventListener('abort', cancel); }
}
export function mediaUrl(path: string | null): string | undefined {
  if (!path || !path.startsWith('/media/')) return undefined;
  return API_URL + path;
}
// Older mobile APIs omit the award. Their public website API already exposes the official label.
export async function loadWebsiteAwards(signal: AbortSignal): Promise<Record<string, string>> {
  const response = await fetch(API_URL + '/api/stands', { signal, credentials: 'omit', headers: { Accept: 'application/json' } });
  if (!response.ok) throw new Error('Die Monatsauszeichnung ist derzeit nicht erreichbar.');
  const result: { data: Stand[] } = await response.json();
  return Object.fromEntries(result.data.filter(stand => stand.award_label).map(stand => [stand.public_id, stand.award_label!]));
}

export async function loadStands(search: Search, signal?: AbortSignal): Promise<Envelope<Stand[]>> {
  const params = new URLSearchParams();
  Object.entries(search).forEach(([key, value]) => { if (value) params.set(key, value); });
  params.set('per_page', '100');
  const all: Stand[] = [];
  let result: Envelope<Stand[]>;
  for (let page = 1; ; page++) {
    params.set('page', String(page));
    result = await request<Stand[]>('/map-stands?' + params, signal);
    if (result.meta.has_more && result.data.length === 0) throw new ApiError('Die Standliste konnte nicht vollständig geladen werden.', 502);
    all.push(...result.data);
    if (!result.meta.has_more) return { ...result, data: all };
  }
}
