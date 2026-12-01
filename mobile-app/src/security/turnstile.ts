export function isAllowedTurnstileRequest(url: string, apiUrl: string): boolean {
  try {
    const requestUrl = new URL(url);
    if (requestUrl.protocol === 'about:') {
      return requestUrl.pathname === 'blank' || requestUrl.pathname === 'srcdoc';
    }
    if (requestUrl.protocol !== 'https:') return false;
    const apiHost = new URL(apiUrl).hostname;
    return requestUrl.hostname === apiHost || requestUrl.hostname === 'challenges.cloudflare.com';
  } catch {
    return false;
  }
}
