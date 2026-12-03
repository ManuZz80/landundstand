import { createContext, useCallback, useContext, useMemo, useState, type ReactNode } from 'react';
import { loadGermanMapStyle } from './mapStyle';
import { loadStands, loadWebsiteAwards, request } from './client';
import type { Configuration, Search } from './types';
import { usePersistentResource } from './usePersistentResource';
import { useFavorites } from './FavoritesProvider';
function useSearchState() {
  const { ids, onlyFavorites } = useFavorites();
  const [search, setSearch] = useState<Search>({});
  const key = JSON.stringify(search);
  const configLoader = useCallback((signal: AbortSignal) => request<Configuration>('/config', signal), []);
  const loader = useCallback((signal: AbortSignal) => loadStands(JSON.parse(key), signal), [key]);
  const config = usePersistentResource('config', configLoader);
  const styleUrl = config.data?.data.map_style || '';
  const styleLoader = useCallback((signal: AbortSignal) => loadGermanMapStyle(styleUrl, signal), [styleUrl]);
  const mapStyle = usePersistentResource('map-style:' + styleUrl, styleLoader, Boolean(styleUrl));
  const stands = usePersistentResource('stands:' + key, loader);
  const needsAwards = stands.data?.data.some(stand => stand.award_label === undefined) === true;
  const awards = usePersistentResource('website-awards', loadWebsiteAwards, needsAwards);
  const legacyAwards = needsAwards ? awards.data : undefined;
  const filtered = useMemo(() => onlyFavorites && stands.data ? { ...stands, data: { ...stands.data, data: stands.data.data.filter(stand => ids.includes(stand.public_id)) } } : stands, [stands, ids, onlyFavorites]);
  return useMemo(() => ({ search, setSearch, config, mapStyle, stands: filtered, legacyAwards }), [search, config, mapStyle, filtered, legacyAwards]);
}
const Context = createContext<ReturnType<typeof useSearchState> | null>(null);
export function SearchProvider({ children }: { children: ReactNode }) { return <Context.Provider value={useSearchState()}>{children}</Context.Provider>; }
export function useSearch() { const value = useContext(Context); if (!value) throw new Error('SearchProvider fehlt'); return value; }
