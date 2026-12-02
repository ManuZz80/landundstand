import { site, hosts } from '../data/environment';

export function redirectSystemPath({ path }: { path: string; initial: boolean }) {
  try {
    const url = new URL(path, site);
    if (!hosts.some(host => url.origin === 'https://' + host) && url.protocol !== 'landundstand:') return '/profile';
    const target = url.protocol === 'landundstand:' ? ('/' + url.hostname + url.pathname).replace(/^\/+/, '/') : url.pathname;
    if (target === '/' || target === '') return '/';
    if (target.includes('/massenimport')) return '/browser?url=' + encodeURIComponent(url.toString());
    if (/^\/admin(?:[/-]|$)/.test(target)) return '/profile';
    if (/^\/stand\/[a-z0-9-]+$/.test(target) && !url.hash) return target;
    if (target === '/routenplaner') return '/tour' + (url.hash.startsWith('#rad=') ? '?shared=' + encodeURIComponent(url.hash.slice(5)) : url.search);
    if (/^\/(betreiber|folgen|newsletter|stand-verifizieren|bestaetigen|stand-aktualisierung|doppelmeldung|stand)\//.test(target)) return '/screen?path=' + encodeURIComponent(target + url.search + url.hash);
    return '/profile';
  } catch { return '/profile'; }
}
