import { storageSuffix } from './environment';
import { createContext, useContext, useEffect, useRef, useState, type ReactNode } from 'react';
import * as SecureStore from 'expo-secure-store';
import { Alert } from 'react-native';
const KEY = 'landstand.favorites.v1' + storageSuffix;
type Favorites = { ids: string[]; ready: boolean; toggle: (id: string) => void; onlyFavorites: boolean; setOnlyFavorites: (value: boolean) => void };
const Context = createContext<Favorites | null>(null);
export function FavoritesProvider({ children }: { children: ReactNode }) {
  const [ids, setIds] = useState<string[]>([]);
  const [ready, setReady] = useState(false);
  const [onlyFavorites, setOnlyFavorites] = useState(false);
  const write = useRef<Promise<unknown>>(Promise.resolve());
  useEffect(() => { let live = true; void SecureStore.getItemAsync(KEY).then(raw => { const parsed = JSON.parse(raw || '[]'); if (live && Array.isArray(parsed)) setIds(parsed.filter(id => typeof id === 'string' && /^[a-zA-Z0-9]{1,26}$/.test(id)).slice(0, 200)); }).catch(() => Alert.alert('Favoriten', 'Gespeicherte Favoriten konnten nicht geladen werden.')).finally(() => { if (live) setReady(true); }); return () => { live = false; }; }, []);
  const toggle = (id: string) => {
    if (!ready) return;
    const current = ids;
    {
      if (!current.includes(id) && current.length >= 200) { Alert.alert('Favoriten', 'Du kannst bis zu 200 Lieblingsstände speichern.'); return; }
      const next = current.includes(id) ? current.filter(item => item !== id) : [...current, id];
      write.current = write.current.catch(() => undefined).then(() => SecureStore.setItemAsync(KEY, JSON.stringify(next))).catch(() => Alert.alert('Nicht gespeichert', 'Deine Favoriten konnten auf dem Gerät nicht gespeichert werden.'));
      setIds(next);
    }
  };
  return <Context.Provider value={{ ids, ready, toggle, onlyFavorites, setOnlyFavorites }}>{children}</Context.Provider>;
}
export function useFavorites() { const value = useContext(Context); if (!value) throw new Error('FavoritesProvider fehlt'); return value; }
