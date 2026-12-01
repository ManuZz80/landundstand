import { useCallback, useEffect, useRef, useState } from 'react';
import { AppState } from 'react-native';
import { readPublicCache, writePublicCache, type Cached } from './publicCache';
const memory = new Map<string, Cached<unknown>>();
// Public data only. Authenticated pages and session tokens never enter this cache.
export function usePersistentResource<T>(key: string, loader: (signal: AbortSignal) => Promise<T>, enabled = true) {
  const [revision, setRevision] = useState(0);
  const [state, setState] = useState<{ key: string; data?: T; loading: boolean; error?: string; stale: boolean; updatedAt?: number }>({ key: '', loading: true, stale: false });
  const lastAttempt = useRef(0);
  const retry = useCallback(() => setRevision(value => value + 1), []);
  useEffect(() => {
    if (!enabled) return;
    const subscription = AppState.addEventListener('change', next => { if (next === 'active' && Date.now() - lastAttempt.current > 60000) retry(); });
    return () => subscription.remove();
  }, [enabled, retry]);
  useEffect(() => {
    if (!enabled) return;
    const controller = new AbortController(); lastAttempt.current = Date.now();
    let existing = memory.get(key) as Cached<T> | undefined;
    const run = async () => {
      existing ||= await readPublicCache<T>(key);
      if (controller.signal.aborted) return;
      if (existing) memory.set(key, existing);
      setState({ key, data: existing?.value, loading: true, stale: Boolean(existing), updatedAt: existing?.time });
      try {
        const value = await loader(controller.signal);
        if (controller.signal.aborted) return;
        const entry: Cached<T> = { key, value, time: Date.now() };
        // Keep object identity when the map style/data has not changed.
        if (existing && JSON.stringify(existing.value) === JSON.stringify(value)) entry.value = existing.value;
        memory.set(key, entry);
        setState({ key, data: entry.value, loading: false, stale: false, updatedAt: entry.time });
        try { await writePublicCache(entry); } catch { /* Storage can be full; current data remains usable. */ }
      } catch (error) {
        if (!controller.signal.aborted) setState({ key, data: existing?.value, loading: false, stale: Boolean(existing), updatedAt: existing?.time, error: error instanceof Error ? error.message : 'Aktualisierung nicht möglich.' });
      }
    };
    void run(); return () => controller.abort();
  }, [key, loader, enabled, revision]);
  const cached = memory.get(key) as Cached<T> | undefined;
  return { ...(state.key === key ? state : { key, data: cached?.value, loading: enabled, stale: Boolean(cached), error: undefined, updatedAt: cached?.time }), retry };
}
