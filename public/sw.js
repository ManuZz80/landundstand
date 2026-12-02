// No CacheStorage: live pages, maps and private responses always come from the network.
self.addEventListener('fetch', event => {
  const request=event.request, url=new URL(request.url);
  if(request.method!=='GET' || request.mode!=='navigate' || url.origin!==self.location.origin ||
    !['/','/saisonkalender','/lieblingsstaende','/stand-des-monats'].includes(url.pathname)) return;
  event.respondWith(fetch(request).catch(()=>new Response(
    '<!doctype html><html lang="de"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Land &amp; Stand · Offline</title><main><h1>Du bist offline</h1><p>Für aktuelle Standangaben und Karten brauchst du eine Internetverbindung.</p><a href="/">Erneut versuchen</a></main></html>',
    {status:503,headers:{'Content-Type':'text/html; charset=utf-8','Cache-Control':'no-store'}})));
});
