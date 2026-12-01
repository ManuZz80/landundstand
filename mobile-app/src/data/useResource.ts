import { useCallback, useEffect, useState } from 'react';
const cache = new Map<string, { value: unknown; time: number }>();
export function useResource<T>(key: string, loader: (signal: AbortSignal) => Promise<T>, enabled = true) {
  const [revision, setRevision] = useState(0);
  const [state, setState] = useState<{ key: string; revision: number; data?: T; loading: boolean; error?: string; stale: boolean }>({ key: '', revision: -1, loading: true, stale: false });
  useEffect(() => {
    if (!enabled) return;
    const controller = new AbortController();
    const existing = cache.get(key);
    const fromCache = existing && revision === 0 && Date.now() - existing.time < 60000;
    const pending = fromCache
      ? Promise.resolve(existing.value as T) : loader(controller.signal);
    pending.then(data => {
      if (controller.signal.aborted) return;
      if (!fromCache) cache.set(key, { value: data, time: Date.now() });
      if (cache.size > 40) cache.delete(cache.keys().next().value!);
      setState({ key, revision, data, loading: false, stale: false });
    }).catch(error => {
      if (controller.signal.aborted) return;
      setState({ key, revision, data: existing?.value as T | undefined, loading: false, stale: Boolean(existing), error: error instanceof Error ? error.message : 'Laden fehlgeschlagen.' });
    });
    return () => controller.abort();
  }, [key, loader, revision, enabled]);
  const current = state.key === key && state.revision === revision ? state : { data: cache.get(key)?.value as T | undefined, loading: true, stale: cache.has(key), error: undefined };
  return { ...current, retry: useCallback(() => setRevision(value => value + 1), []) };
}
