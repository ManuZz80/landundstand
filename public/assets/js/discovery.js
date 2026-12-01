(() => {
  let promptEvent;
  const install=document.querySelector('[data-install]');
  window.addEventListener('beforeinstallprompt',e=>{if(!install)return;e.preventDefault();promptEvent=e;install.hidden=false;});
  install?.addEventListener('click',async()=>{if(!promptEvent)return;const event=promptEvent;promptEvent=null;install.hidden=true;await event.prompt();});
  window.addEventListener('appinstalled',()=>{promptEvent=null;if(install)install.hidden=true;});
  if('serviceWorker' in navigator && window.isSecureContext) navigator.serviceWorker.register('/sw.js',{updateViaCache:'none'}).catch(()=>{});
  document.querySelectorAll('[data-copy]').forEach(btn=>btn.addEventListener('click',async()=>{
    const field=document.getElementById(btn.dataset.copy),status=document.querySelector('[data-copy-status]');
    try {await navigator.clipboard.writeText(field.value);status.textContent='Kopiert.';}
    catch {field.focus();field.select();status.textContent='Der Text ist markiert. Bitte über die Kopierfunktion deines Geräts kopieren.';}
  }));
})();
