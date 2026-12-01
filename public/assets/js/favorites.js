(() => {
  'use strict';
  const key = 'landstand:lieblingsstaende:v1';
  const page = document.querySelector('#favorites-page');
  const list = page?.querySelector('[data-fav-list]');
  const message = page?.querySelector('[data-fav-message]');
  let generation = 0;
  window.landStandFavoriteIds = () => { try { return stored(); } catch { return []; } };
  const el = (tag,text) => {const n=document.createElement(tag); if(text!==undefined)n.textContent=text; return n;};
  const action = (label,handler) => {const n=el('button',label); n.type='button'; n.className='button secondary'; n.addEventListener('click',handler);return n;};
  function stored() {
    const ids=JSON.parse(localStorage.getItem(key)||'[]');
    return Array.isArray(ids)?[...new Set(ids.filter(id=>typeof id==='string' && /^[a-z0-9]{1,26}$/i.test(id)))]:[];
  }
  function hearts() {
    let ids; try {ids=new Set(stored());} catch {ids=new Set();}
    document.querySelectorAll('[data-favorite]').forEach(btn=>{
      btn.hidden=false;
      const saved=ids.has(btn.dataset.favorite);
      btn.setAttribute('aria-pressed',String(saved));btn.textContent=saved?'♥':'♡';
    });
  }
  function toggle(id,btn) {
    try {
      const ids=stored();
      localStorage.setItem(key,JSON.stringify(ids.includes(id)?ids.filter(i=>i!==id):[...ids,id]));
      hearts(); if(page)refresh();
    } catch {
      const info=message || el('span',''); info.setAttribute('role','status');
      info.textContent='Dein Browser erlaubt das Speichern der Lieblingsstände derzeit nicht.';
      if(!message)btn.after(info);
    }
  }
  async function refresh() {
    const serial=++generation;
    try {
      const ids=stored(), next=new Map();
      message.textContent=ids.length?'Lieblingsstände werden geladen …':'Du hast noch keine Lieblingsstände gemerkt.';
      for(let i=0;i<ids.length;i+=50){
        const response=await fetch('/api/lieblingsstaende?'+new URLSearchParams({ids:ids.slice(i,i+50).join(',')}),{cache:'no-store',credentials:'omit'});
        if (!response.ok)throw Error();
        for(const row of await response.json())next.set(row.public_id,row);
        if(serial!==generation)return;
      }
      list.replaceChildren();
      if(ids.length)message.textContent=next.size+' öffentliche Lieblingsstände';
      ids.forEach(id=>{
        const row=next.get(id), li=el('li');li.className='favorite-item';
        if(row){
          if(row.primary_photo_id){const img=el('img');img.alt='';img.width=72;img.height=64;img.loading='lazy';img.src='/media/stand-photo/'+encodeURIComponent(row.primary_photo_id)+'/thumbnail.webp?v='+encodeURIComponent(row.primary_photo_cache_key||'1');li.append(img);}
          const title=el('a',row.name);title.href='/stand/'+encodeURIComponent(row.slug);li.append(title,el('p',row.locality+(row.closed?' · '+row.operation_label:'')));

        }else li.append(el('p','Dieser Stand ist nicht mehr öffentlich verfügbar.'));
        const remove=action('Aus Lieblingsständen entfernen',()=>toggle(id,remove));li.append(remove);list.append(li);
      });

    } catch {if(serial===generation){message.textContent='Deine Liste konnte nicht geladen werden. Bitte prüfe Verbindung und Browserspeicher.';list.replaceChildren();}}
  }
  document.addEventListener('click',e=>{const b=e.target.closest('[data-favorite]');if(b){e.preventDefault();toggle(b.dataset.favorite,b);}});
  window.addEventListener('landstand:results',hearts);
  window.addEventListener('pageshow',()=>{hearts();if(page)refresh();});
  window.addEventListener('storage',e=>{if(e.key===key||e.key===null){hearts();if(page)refresh();}});
  hearts(); if(page)refresh();
})();
