(() => {
  'use strict';
  const $=s=>document.querySelector(s),form=$('#tour-form');
  if(!form)return;
  const ui=form.elements, status=$('#tour-message'),cards=$('#tour-cards'),nav=$('#tour-links'),core=window.LandStandTour;
  const node=(tag,t)=>{const e=document.createElement(tag);if(t!==undefined)e.textContent=t;return e;};
  const button=(t,fn)=>{const b=node('button',t);b.type='button';b.onclick=fn;return b;};
  let initial=$('#tour-planner').dataset.initial, state=null,seq=0,request=null,map,pick=null,markers=[],mapReady=false,preserveMapView=false;
  const draft=new Map(),placeKey=c=>c.id+'|'+c.point.join(',');
  let inventory=[],inventorySeq=0;
  let pendingIds=null,groupPopup=null;
  const bike=window.LandStandBike,isBike=()=>ui.vehicle.value==='bike',isLoop=()=>isBike() && ui.kind.value==='loop';
  const speedBox=$('#tour-speed'),speed=()=>Number(speedBox.querySelector(':checked').value);
  function syncMode(){
    speedBox.hidden=!isBike();
    $('#tour-kind').hidden=!isBike();$('#bike-count').hidden=!isBike();ui.bikeCount.disabled=!isBike();$('#tour-length').hidden=!isLoop();ui.loopKm.disabled=!isLoop();
    $('#tour-end').closest('.tour-endpoint').hidden=isLoop();$('#tour-end').required=!isLoop();
  }
  form.addEventListener('change',e=>{if(['vehicle','kind'].includes(e.target.name))syncMode();});syncMode();
  async function sharePost(params){
    const r=await fetch('/api/routenplan',{method:'POST',cache:'no-store',body:new URLSearchParams({csrf_token:ui.csrf_token.value,...params})});
    const data=await r.json();if(!r.ok)throw Error(data.error||'Tour nicht verfügbar.');return data;
  }
  const saveShare=data=>sharePost({bike_share:'save',snapshot:JSON.stringify(data)});
  const chosen={start:'',end:''}, suggestions={start:new Map(),end:new Map()};
  const points={start:null,end:null}, timers={}, lookup={start:0,end:0};
  let directRequest=false;
  const endpoint=c=>points.start?.join()===c.point.join()||points.end?.join()===c.point.join();
  function autoCalculate(){if(directRequest&&points.start&&points.end){directRequest=false;queueMicrotask(()=>form.requestSubmit());}}
  function saveDraft(){try{sessionStorage.setItem('landstand.route.draft',JSON.stringify({points,chosen,stops:[...draft.values()],vehicle:ui.vehicle.value,kind:ui.kind.value,category:ui.category.value}));}catch{}}
  window.addEventListener('pagehide',saveDraft);
  const say=(t,error=false)=>{status.classList.toggle('is-error',error);status.textContent=t;}, km=n=>(n/1000).toLocaleString('de-DE',{maximumFractionDigits:1})+' km', minutes=core.formatDuration;
  function invalidate(){$('#tour-time-note').hidden=true;form.querySelector('.primary').textContent='Route berechnen';$('#tour-metrics').hidden=true;setPick(null);$('#tour-bike-note').hidden=true;groupPopup?.remove();groupPopup=null;$('#tour-map-help').hidden=$('#tour-list').hidden=true;pendingIds=null;seq++;request?.abort();nav.replaceChildren();if(state){say('Eingaben geändert. Bitte die Route neu berechnen.');cards.replaceChildren();state.dirty=true;paint();}}
  speedBox.addEventListener('change',()=>{
    if(state?.shared){metrics(state.route,true,state.shared.stops.length,speed(),state.shared.stayMinutes);return;}
    if(state && !state.dirty && state.vehicle==='bike'){state.ranked=bike.ranked(state.plan,new Set(ui.favor.checked?window.landStandFavoriteIds():[]),speed());render();}
  });
  form.addEventListener('input',e=>{if(e.target.name==='speed')return;invalidate();if(map && ['tour-start','tour-end'].includes(e.target.id) && e.target.value!==chosen[e.target.id.slice(5)])setPick(e.target.id.slice(5));});
  function fieldError(key,message=''){
    $('#error-'+key).textContent=message;
    const field=$('#tour-'+key);
    if(message)field.setAttribute('aria-invalid','true');else field.removeAttribute('aria-invalid');
  }
  function searching(key,active){$('#search-'+key).hidden=!active;}
  $('#tour-end').addEventListener('invalid',e=>{
    e.preventDefault();fieldError('end','Bitte ein Fahrtziel wählen.');e.target.focus();
  });
  function assign(key,p,label){
    invalidate();lookup[key]++;searching(key,false);points[key]=p;$('#tour-'+key).value=label||(p?'Mein Standort':'');
    chosen[key]=p?$('#tour-'+key).value:'';
    for(const [id,stop] of draft)if(endpoint(stop))draft.delete(id);
    saveDraft();autoCalculate();
    fieldError(key);$('#choices-'+key).replaceChildren();pick=null;paint();
    if(p && map){
      if(points.start && points.end && !isLoop()){
        const bounds=new maplibregl.LngLatBounds();bounds.extend(points.start);bounds.extend(points.end);
        map.fitBounds(bounds,{padding:40,maxZoom:13,duration:0});
      }else map.jumpTo({center:p,zoom:11});
    }
  }
  function placeLabel(place){
    if(place.kind==='stand')return place.label;
    const zip=(place.postal_code||'').trim();
    const detail=place.label.split(' · ').filter((part,i)=>i===0 || part!==zip).join(' · ');
    return zip?zip+' '+detail:detail;
  }
  const isAddress=core.looksLikeAddress;
  const findPlaces=(value,signal)=>post({mode:'locations',q:placeQuery(value)},signal);
  // Browser autofill may restore just the displayed text, without its coordinates.
  function placeQuery(value){
    if(!/(?:^\d{5}\s| · \d{5}$)/.test(value))return value;
    return value.replace(/^\d{5}\s+/,'').split(' · ')[0].replace(/ \([^()]*\)$/,'');
  }
  function restorePlace(key,value,rows){
    const hits=rows.filter(p=>/^\d{5}$/.test(p.postal_code) && (placeLabel(p)===value || p.label===value));
    if(hits.length!==1)return false;
    const p=hits[0];assign(key,[p.longitude,p.latitude],placeLabel(p));return true;
  }
  for(const key of ['start','end']){
    const field=$('#tour-'+key),box=$('#choices-'+key);
    field.oninput=()=>{
      if(points[key] && field.value===chosen[key])return;
      const hit=suggestions[key].get(field.value);
      if(hit){assign(key,[hit.longitude,hit.latitude],field.value);return;}
      const n=++lookup[key];searching(key,false);points[key]=null;chosen[key]='';fieldError(key);box.replaceChildren();clearTimeout(timers[key]);
      const value=field.value.trim(),m=/^(-?\d+(?:\.\d+)?)\s*[,;]\s*(-?\d+(?:\.\d+)?)$/.exec(value);
      if(m){if(Math.abs(+m[1])<=85 && Math.abs(+m[2])<=180)points[key]=[+m[2],+m[1]];else fieldError(key,'Koordinaten außerhalb des Bereichs.');return;}
      if(value.length<2)return;
      timers[key]=setTimeout(async()=>{
        searching(key,true);
        try{
          const {data}=await findPlaces(value);if(n!==lookup[key])return;
          if(restorePlace(key,value,data))return;
          if(isAddress(value) && data.length===1 && data[0].precision==='address'){
            const place=data[0],label=placeLabel(place);assign(key,[place.longitude,place.latitude],label);return;
          }
          suggestions[key].clear();
          for(const place of data.slice(0,14)){
            const label=placeLabel(place);
            suggestions[key].set(label,suggestions[key].has(label)?null:place);
            box.append(button((place.kind==='stand'?'Stand: ':place.kind==='address'?'Adresse: ':'Ort: ')+label,()=>assign(key,[place.longitude,place.latitude],label))); 
          }
          if(!box.children.length)fieldError(key,'Keine passende Adresse gefunden. Bitte Karte nutzen.');
        }catch{if(n===lookup[key])fieldError(key,'Adresssuche nicht erreichbar.');}
        finally{if(n===lookup[key])searching(key,false);}
      },300);
    };
  }
  $('#tour-gps').onclick=()=>{
    if(!navigator.geolocation){fieldError('start','Standort fehlt. Bitte Start wählen.');return;}
    fieldError('start');const n=++lookup.start;say('Standort wird bestimmt …');
    navigator.geolocation.getCurrentPosition(pos=>{if(n===lookup.start){assign('start',[pos.coords.longitude,pos.coords.latitude]);say('Start gesetzt.');}},()=>{if(n===lookup.start){say('');fieldError('start','Standort fehlt. Bitte Start wählen.');}},{timeout:10000,maximumAge:60000});
  };
  function setPick(value){
    pick=value;$('#tour-map').classList.toggle('tour-picking',typeof value==='string');
    for(const k of ['start','end'])$('#tour-'+k).closest('.tour-endpoint').classList.toggle('is-picking',value===k);
  }
  for(const key of ['start','end']){
    const field=$('#tour-'+key);
    const arm=()=>{if(map)setPick(key);};
    field.addEventListener('focus',arm);field.addEventListener('click',arm);
  }
  document.addEventListener('pointerdown',e=>{if(typeof pick==='string' && !e.target.closest('.tour-map-frame,#tour-start,#tour-end'))setPick(null);});
  document.addEventListener('keydown',e=>{if(e.key==='Escape')setPick(null);});
  async function fromMap(key,p){
    clearTimeout(timers[key]);const fallback=key==='start'?'Startpunkt auf der Karte':'Zielpunkt auf der Karte';
    assign(key,p,fallback);const n=lookup[key];searching(key,true);
    try{
      const res=await fetch('/api/reverse-geocode',{method:'POST',cache:'no-store',body:new URLSearchParams({csrf_token:ui.csrf_token.value,latitude:p[1].toFixed(7),longitude:p[0].toFixed(7)})});
      if(!res.ok)return;
      const {address:a}=await res.json();if(!a || n!==lookup[key] || points[key]!==p)return;
      const town=[a.postal_code,a.locality].filter(Boolean).join(' '),street=[a.street,a.house_number].filter(Boolean).join(' ');
      const label=street?[town,street].filter(Boolean).join(', '):town?'Nähe '+town:fallback;
      chosen[key]=$('#tour-'+key).value=label;
    }catch{/* The precise map point remains usable when its address is unknown. */}
    finally{if(n===lookup[key])searching(key,false);}
  }
  const feature=geometry=>({type:'Feature',properties:{},geometry});
  let stopLookup=0,stopTimer;
  $('#tour-stop').addEventListener('input',()=>{
    const n=++stopLookup,value=$('#tour-stop').value.trim(),box=$('#choices-stop');box.replaceChildren();clearTimeout(stopTimer);if(value.length<2)return;
    stopTimer=setTimeout(async()=>{try{const {data}=await findPlaces(value);if(n!==stopLookup)return;
      for(const place of data.filter(p=>p.kind==='stand'))box.append(button(place.label,()=>{const c={id:place.id,name:place.label,point:[place.longitude,place.latitude]};if(endpoint(c)){say('Dieser Stand ist bereits Start oder Ziel.');return;}invalidate();draft.set(c.id,c);saveDraft();$('#tour-stop').value='';box.replaceChildren();drawDraft();paint();}));
    }catch{if(n===stopLookup)box.textContent='Suche nicht verfügbar. Bitte erneut versuchen.';}},300);
  });
  function drawDraft(){
    const box=$('#tour-draft');box.replaceChildren();box.hidden=!draft.size;
    if(box.hidden)return;
    const rows=[...draft.values()];
    rows.forEach((c,pos)=>{const row=node('div');row.className='button-row';row.append(node('span',(pos+1)+'. '+c.name));
      row.append(button('Entfernen',()=>{invalidate();draft.delete(c.id);saveDraft();drawDraft();paint();}));
      const move=delta=>{if(state&&!state.dirty){reorder(pos,delta);return;}invalidate();[rows[pos],rows[pos+delta]]=[rows[pos+delta],rows[pos]];draft.clear();rows.forEach(item=>draft.set(item.id,item));saveDraft();drawDraft();paint();};
      if(pos>0)row.append(button('Nach oben',()=>move(-1)));if(pos<rows.length-1)row.append(button('Nach unten',()=>move(1)));box.append(row);
    });
  }
  async function loadInventory(){
    const n=++inventorySeq,info=$('#tour-map-inventory');
    try{
      const {data}=await post({mode:'map',category:ui.category.value});if(n!==inventorySeq)return;
      inventory=data;info.textContent=data.length?'Stand antippen, um ihn als Zwischenstopp zu wählen.':'Derzeit sind keine Stände für diese Auswahl eingetragen.';
      paint();
    }catch{if(n===inventorySeq){info.replaceChildren(node('span','Standorte konnten nicht geladen werden. '),button('Erneut laden',loadInventory));}}
  }
  ui.category.addEventListener('change',loadInventory);
  function chooser(title,subtitle,actions){
    groupPopup?.remove();
    const box=node('div');box.className='tour-group tour-map-chooser';box.append(node('strong',title));
    if(subtitle)box.append(node('span',subtitle));
    for(const [label,action] of actions)box.append(button(label,()=>{box.remove();groupPopup=null;action();}));
    box.append(button('Schließen',()=>{box.remove();groupPopup=null;}));
    $('#tour-map').parentElement.append(box);groupPopup=box;box.querySelector('button').focus({preventScroll:true});
  }
  function paint(fit=false){
    if(!map)return;
    drawDraft();
    markers.forEach(m=>m.remove());markers=[];
    const active=state && !state.dirty?state:null;
    const hasStops=active?.ids.length || active?.shared?.stops.length;
    for(const [id,route] of [['direct',active?.shared?.stops.length?null:hasStops?active.plan.route:active?.route],['tour',hasStops?active.route:null]]){
      if(mapReady)map.getSource(id)?.setData({type:'FeatureCollection',features:route?[feature(route.geometry)]:[]});
    }
    const occupied=[];
    function pin(p,label,title,fn,kind){
      if(!p)return;
      const b=fn?button(label,e=>{e.stopPropagation();fn();}):node('span',label);
      const single=kind==='regular'||kind==='closed';
      b.className=single?'map-marker':'tour-pin '+kind;
      if(single)b.dataset.operation=kind;
      b.title=title;b.setAttribute('aria-label',title);
      const xy=map.project(p),size=46;
      let offset=[0,0];
      if(map.getBounds().contains(p)){
        for(let k=1;occupied.some(q=>Math.hypot(q.x-xy.x-offset[0],q.y-xy.y-offset[1])<size);k++){
          const ring=Math.ceil((Math.sqrt(k+1)-1)/2),step=k-(2*ring-1)**2,side=2*ring;
          offset=[(step<side?ring:step<2*side?ring-(step-side):step<3*side?-ring:-ring+step-3*side)*size,(step<side?-ring+step:step<2*side?ring:step<3*side?ring-(step-2*side):-ring)*size];
        }
        occupied.push({x:xy.x+offset[0],y:xy.y+offset[1]});
      }
      markers.push(new maplibregl.Marker({element:b,offset}).setLngLat(p).addTo(map));
    }
    function endpoint(p,label,isEnd=false){
      if(!p)return;
      const {x,y}=map.project(p),width=map.getContainer().clientWidth;
      const left=x>width-115 || (isEnd && x>115),below=y<40;
      const b=node('span',label);
      b.setAttribute('role','img');b.setAttribute('aria-label',label);
      b.className='tour-end-bubble'+(left?' left':'')+(below?' below':'');
      markers.push(new maplibregl.Marker({element:b,anchor:(below?'top':'bottom')+'-'+(left?'right':'left'),offset:[left?-6:6,below?8:-8]}).setLngLat(p).addTo(map));
    }
    const loop=active?.shared?!!active.shared.km:isLoop();
    endpoint(points.start,loop?'Start und Ziel':'Start');
    if(!loop)endpoint(points.end,'Ziel',true);
    const stops=active?.shared?.stops || (active?active.ids.map(i=>active.plan.candidates[i-2]):[...draft.values()]);
    const stopKeys=new Set(stops.map(placeKeySafe));
    function placeKeySafe(c){return c.id?placeKey(c):c.point.join(',');}
    for(const [k,c] of stops.entries()){
      const num=k+1,title=(active?'Stopp '+num:'Vorgemerkt')+': '+c.name;
      pin(c.point,active?String(num):'✓',active?.shared?title:title+' – zum Entfernen antippen',()=>{
        if(typeof pick==='string'){assign(pick,c.point,c.name+' · '+c.locality);return;}
        if(active?.shared){chooser(title,c.locality || '',[]);return;}
        groupPopup?.remove();groupPopup=null;
        if(active){if((pendingIds??active.ids).includes(active.ids[k]))toggle(active.ids[k]);return;}
        draft.delete(c.id);say('Zwischenstopp entfernt.');paint();
      },'selected');
    }
    if(!active?.shared && !shared){
      const current=new Map((active?.plan.candidates||[]).map((c,k)=>[placeKey(c),k+2]));
      const groups=new Map(),bounds=map.getBounds();
      const rows=new Map(inventory.map(c=>[placeKey(c),c]));
      for(const c of active?.plan.candidates||[])rows.set(placeKey(c),c);
      // Group overlapping touch targets at the current zoom, not just identical coordinates.
      const cells=new Map(),gap=44;
      for(const c of rows.values()){
        if(stopKeys.has(placeKey(c)) || !bounds.contains(c.point))continue;
        const {x,y}=map.project(c.point),gx=Math.floor(x/gap),gy=Math.floor(y/gap);
        let group;
        for(let dx=-1;dx<=1 && !group;dx++)for(let dy=-1;dy<=1 && !group;dy++){
          group=cells.get((gx+dx)+':'+(gy+dy))?.find(g=>Math.hypot(x-g.x,y-g.y)<gap);
        }
        if(!group){
          const cell=gx+':'+gy;group={x,y,rows:[]};
          if(!cells.has(cell))cells.set(cell,[]);cells.get(cell).push(group);groups.set(group,group.rows);
        }
        group.rows.push(c);
      }
      function select(c){
        if(typeof pick==='string'){fromMap(pick,c.point);return;}
        const i=current.get(placeKey(c));
        if(c.closed){say(c.name+' ist vorübergehend geschlossen.',true);return;}
        if(active && pick?.replace){
          const old=pick.replace;
          if(active.ids.some(j=>j!==old && active.plan.candidates[j-2].id===c.id)){say('Dieser Stand ist schon eingeplant.');return;}
          change(async signal=>{
            let plan=active.plan,k=i;
            if(k===undefined){
              const extra=await post({mode:'browse',vehicle:active.vehicle,category:active.category,points:[active.start,active.end],...(active.loopKm?{loopKm:active.loopKm}:{}),wanted:[c.id]},signal);
              const row=extra.candidates.find(hit=>placeKey(hit)===placeKey(c));
              if(!row)throw Error('Dieser Stand ist nicht verfügbar.');
              k=plan.candidates.length+2;plan={...plan,candidates:[...plan.candidates,row]};
            }
            return replaced(active,old,k,plan,signal);
          },false);return;
        }
        if(active && i!==undefined){
          if(!active.ids.includes(i) && active.plan.matrix.usable[i]===false){say('Dieser Stand ist auf der Strecke nicht erreichbar.',true);return;}
          toggle(i);return;
        }
        const was=draft.get(c.id);
        if(was && placeKey(was)===placeKey(c))draft.delete(c.id);else draft.set(c.id,c);
        if(initial===c.id){initial=null;$('#tour-planner [data-initial-note]')?.remove();}
        if(active){invalidate();preserveMapView=true;form.requestSubmit();}
        else{say(draft.has(c.id)?c.name+' als Zwischenstopp vorgemerkt.':'Zwischenstopp entfernt.');}
        drawDraft();paint();
      }
      for(const entries of groups.values()){
        const c=entries[0],many=entries.length>1;
        pin(c.point,many?'+'+entries.length:'●',many?entries.length+' Stände in diesem Bereich':c.name+(c.closed?' · geschlossen':''),()=>{
          groupPopup?.remove();groupPopup=null;
          if(!many){select(c);return;}
          const box=new maplibregl.LngLatBounds();for(const row of entries)box.extend(row.point);
          if(map.getZoom()<17 && entries.some(row=>row.point.join()!==c.point.join()))map.fitBounds(box,{padding:60,maxZoom:Math.min(17,map.getZoom()+3),duration:0});
          chooser('Stand auswählen','',entries.map(row=>[(row.closed?'Geschlossen: ':'')+row.name,()=>select(row)]));
        },many?'cluster':c.closed?'closed':'regular');
      }
    }
    if(fit && active){
      const bounds=new maplibregl.LngLatBounds();
      for(const p of [...active.plan.route.geometry.coordinates,...active.route.geometry.coordinates,points.start,...stops.map(c=>c.point),points.end].filter(Boolean))bounds.extend(p);
      const view=map.getBounds();
      if(fit===true || !view.contains(bounds.getSouthWest()) || !view.contains(bounds.getNorthEast()))map.fitBounds(bounds,{padding:Math.min(48,map.getContainer().clientWidth/7),maxZoom:14,duration:0});
    }
  }
  try {
    map=new maplibregl.Map({container:'tour-map',attributionControl:false,style:$('#tour-map').dataset.styleUrl,bounds:[[11.2657,51.359],[14.7656,53.5587]],fitBoundsOptions:{padding:22},
      locale:{'Map.Title':'Karte','NavigationControl.ZoomIn':'Vergrößern','NavigationControl.ZoomOut':'Verkleinern','AttributionControl.ToggleAttribution':'Quellenangaben ein- oder ausblenden'}});
    window.landStandLocalizeMap?.(map);
    map.addControl(new maplibregl.AttributionControl({compact:false}),'bottom-right');
    // Keep all tile-provider credits accessible without covering pins on small screens.
    const credits=map.getContainer().querySelector('.maplibregl-ctrl-attrib');
    if(credits)$('#tour-attribution').append(credits);
    map.addControl(new maplibregl.NavigationControl({showCompass:false}),'top-right');
    map.on('style.load',()=>{
      map.addSource('brandenburg-boundary',{type:'geojson',data:'/assets/data/brandenburg-boundary.geojson',attribution:'Grenze © <a href="https://www.bkg.bund.de">BKG 2025</a> · <a href="https://www.govdata.de/dl-de/by-2-0">dl-de/by-2-0</a>'});
      map.addLayer({id:'brandenburg-area',type:'fill',source:'brandenburg-boundary',paint:{'fill-color':'#2E7D32','fill-opacity':0.055}});
      map.addLayer({id:'brandenburg-outline',type:'line',source:'brandenburg-boundary',paint:{'line-color':'#D96F4A','line-width':['interpolate',['linear'],['zoom'],5,2,10,4],'line-opacity':0.95}});

      for(const [id,color,width] of [['direct','#b72a32',6],['tour','#176840',4]]){
        map.addSource(id,{type:'geojson',data:{type:'FeatureCollection',features:[]}});
        map.addLayer({id,type:'line',source:id,paint:{'line-color':color,'line-width':width}});
      }
      const first=!mapReady;mapReady=true;paint(first && !!state);
    });
    map.on('moveend',()=>paint());
    if('ResizeObserver' in window){
      let last='',frame=0;const observer=new ResizeObserver(([entry])=>{
        const size=entry.contentRect.width+':'+entry.contentRect.height;
        if(size===last || !entry.contentRect.width)return;
        last=size;cancelAnimationFrame(frame);frame=requestAnimationFrame(()=>{map.resize();paint('needed');});
      });
      observer.observe(map.getContainer());window.addEventListener('pagehide',event=>{if(!event.persisted){observer.disconnect();cancelAnimationFrame(frame);map.remove();}},{capture:false});
    }
    map.on('click',e=>{if(typeof pick==='string')fromMap(pick,[e.lngLat.lng,e.lngLat.lat]);});
  } catch {$('#tour-map').textContent='Karte nicht verfügbar. Planung über Ort oder Koordinaten möglich.';}
  async function post(data,signal){
    const r=await fetch('/api/routenplan',{method:'POST',cache:'no-store',signal,body:new URLSearchParams({csrf_token:ui.csrf_token.value,plan:JSON.stringify(data)})});
    const body=await r.json();if(!r.ok)throw Error(body.error||'Planung nicht verfügbar.');return body;
  }
  async function exact(s,signal,fixed=null){
    delete s.otherRoute;delete s.isAlternative;delete s.noAlternative;
    delete s.viaItems;
    if(!s.ids.length){s.route=s.plan.route;return;}
    if(s.vehicle==='bike'){
      const items=fixed || bike.path(s);s.viaItems=items;
      s.route=await core.roadTrip(items.map(i=>i.point),async part=>(await post({mode:'route',vehicle:'bike',points:part},signal)).route);
      const miss=bike.outsideWindow(s.route,items,s.plan,speed());
      if(miss)throw Error('Fahrplanzeit passt nicht: '+miss.name);
      s.ids=items.filter(i=>i.id).map(i=>i.id);return;
    }
    const order=fixed?s.ids:core.orderStops(s.plan,s.ids);
    if(!order)throw Error('Für diese Auswahl ist keine passende Straßenverbindung oder Fahrplanzeit verfügbar.');
    const points=[s.start,...order.map(i=>s.plan.candidates[i-2].point),s.end];
    const route=await core.roadTrip(points,async part=>(await post({mode:'route',points:part},signal)).route);
    let eta=s.plan.now;
    order.forEach((id,i)=>{eta+=route.legDurations[i];const c=s.plan.candidates[id-2];
      if(c.from!=null && (eta<c.from || eta>c.until))throw Error('Die Auswahl passt nicht zur Fahrplanzeit von '+c.name+'.');
    });
    s.ids=order;s.route=route;
  }
  async function change(work,fit=false){
    const n=++seq;request?.abort();request=new AbortController();nav.replaceChildren();say('Straßenroute wird berechnet …');
    try{const next=await work(request.signal);if(n!==seq)return;state=next;if(fit===true)$('#tour-list').open=next.plan.candidates.length>0;draft.clear();for(const i of next.ids){const c=next.plan.candidates[i-2];draft.set(c.id,c);}pick=null;saveDraft();render();paint(fit);}
    catch(e){if(n===seq){if(state && !state.dirty)render();say(e.message||'Die Route konnte nicht geladen werden.',true);}}
    finally{if(n===seq)pendingIds=null;}
  }
  form.onsubmit=async e=>{
    setPick(null);
    e.preventDefault();
    if(state && !state.dirty && !state.shared && pendingIds===null){
      const s=state,items=s.vehicle==='bike'?bike.path(s):[{point:s.start},...s.ids.map(id=>({id,point:s.plan.candidates[id-2].point})),{point:s.end}];
      change(async signal=>{
        const valid=r=>{
          let eta=s.plan.now;
          if(s.vehicle==='bike')return !bike.outsideWindow(r,items,s.plan,speed());
          return items.slice(1).every((item,i)=>{
            eta+=r.legDurations[i];
            const c=item.id?s.plan.candidates[item.id-2]:null;
            return c?.from==null || (eta>=c.from && eta<=c.until);
          });
        };
        const other=(s.otherRoute && valid(s.otherRoute)?s.otherRoute:null) || await core.alternateTrip(items.map(item=>item.point),s.route,
          async points=>(await post({mode:'alternatives',vehicle:s.vehicle,points},signal)).routes,
          async points=>(await post({mode:'route',vehicle:s.vehicle,points},signal)).route,valid,!!s.loopKm);
        return other?{...s,route:other,otherRoute:s.route,isAlternative:!s.isAlternative,noAlternative:false}:{...s,noAlternative:true};
      },'needed');return;
    }
    for(const key of (isLoop()?['start']:['start','end'])){
      const field=$('#tour-'+key),value=field.value.trim(),query=placeQuery(value);
      if(!points[key] && value.length>=2){
        clearTimeout(timers[key]);const n=++lookup[key];
        searching(key,true);
        try{
          const {data}=await findPlaces(value);
          if(n!==lookup[key] || value!==field.value.trim())return;
          if(!restorePlace(key,value,data)){
            const address=data.find(p=>p.precision==='address');
            if(address){assign(key,[address.longitude,address.latitude],placeLabel(address));continue;}
            // Only resolve an unselected name if there is a single unambiguous match.
            const matches=data.filter(p=>(p.place_name||'').toLocaleLowerCase('de-DE')===value.toLocaleLowerCase('de-DE') || p.postal_code===value);
            if(data.length<7 && matches.length===1){
              const p=matches[0];assign(key,[p.longitude,p.latitude],placeLabel(p));
            }
          }
        }catch{if(n===lookup[key])fieldError(key,'Ortssuche nicht erreichbar.');return;}
        finally{if(n===lookup[key])searching(key,false);}
      }
    }
    if((points.end || isLoop()) && !points.start && !$('#tour-start').value.trim()){
      const n=++seq;say('Bitte den aktuellen Standort als Start freigeben oder einen Start eingeben.');
      try{
        const pos=await new Promise((ok,no)=>navigator.geolocation?navigator.geolocation.getCurrentPosition(ok,no,{timeout:12000,maximumAge:60000}):no());
        if(n!==seq)return;assign('start',[pos.coords.longitude,pos.coords.latitude]);
      }catch{if(n===seq){say('');fieldError('start','Bitte einen Start wählen.');}return;}
    }
    if(!points.start || (!isLoop() && !points.end)){for(const key of ['start','end'])if(!points[key])fieldError(key,'Treffer, Karte oder Koordinaten wählen.');$('#tour-'+(!points.start?'start':'end')).focus();return;}
    if(!isLoop() && points.start.join()===points.end.join()){fieldError('end','Ziel entspricht dem Start.');return;}
    fieldError('start');fieldError('end');
    const fitRoute=!preserveMapView;preserveMapView=false;
    change(async signal=>{
      const vehicle=ui.vehicle.value,loopKm=isLoop()?Number(ui.loopKm.value):0;
      const start=[...points.start],end=[...(loopKm?points.start:points.end)],category=ui.category.value;
      const same=state && state.vehicle===vehicle && state.loopKm===loopKm && state.start.join()===start.join() && state.end.join()===end.join();
      const wanted=[...draft.keys()];
      const plan=same && [...draft.values()].every(c=>state.plan.candidates.some(row=>placeKey(row)===placeKey(c))) && state.category===category && Date.now()/1000-state.plan.now<120?state.plan:
        await post({mode:'browse',vehicle,...(loopKm?{loopKm}:{}),category,wanted,points:[start,end]},signal);
      const selected=[...draft.values()].filter(c=>!endpoint(c));
      const ids=selected.map(c=>plan.candidates.findIndex(row=>row.id===c.id && row.point.join()===c.point.join())+2);
      
      if(ids.includes(1))throw Error('Ein ausgewählter Stand passt nicht mehr zur Strecke. Mit „Neue Planung“ kannst du ohne ihn beginnen.');
      const favs=new Set(ui.favor.checked?window.landStandFavoriteIds():[]);
      const ranked=vehicle==='bike'?bike.ranked(plan,favs,speed()):core.options({...plan,candidates:plan.candidates.slice(0,plan.matrix.usable.length-2)},[],Infinity,favs,new Set()).map(o=>o.index);
      const usableRanked=ranked.filter(i=>!endpoint(plan.candidates[i-2]));
      const s={plan,start,end,category,ids,ranked,vehicle,loopKm};
      let fixed=selected.length&&vehicle==='car'?true:null;
      if(selected.length&&vehicle==='bike'){const queue=[...s.ids];fixed=bike.path(s).map(item=>{if(!item.id)return item;const id=queue.shift();return {id,point:s.plan.candidates[id-2].point};});}
      await exact(s,signal,fixed);
      const count=isBike()?Number(ui.bikeCount.value):0;
      s.requested=count;
      if(vehicle==='bike' && (!same || state.requested!==count)){
        for(const i of usableRanked.slice(0,count+3)){
          if(s.ids.length>=count)break;
          const id=plan.candidates[i-2].id;
          if(s.ids.some(k=>plan.candidates[k-2].id===id))continue;
          const trial={...s,ids:[...s.ids,i]};
          try{await exact(trial,signal);Object.assign(s,trial);}catch(e){if(signal.aborted)throw e;}
        }
      }
      if(!signal.aborted){initial=null;$('#tour-planner [data-initial-note]')?.remove();}return s;
    },fitRoute);
  };
  function toggle(index){
    if(state&&endpoint(state.plan.candidates[index-2])){say('Dieser Stand ist bereits Start oder Ziel.');return;}
    if(!state || state.dirty)return;
    const c=state.plan.candidates[index-2],ids=pendingIds??state.ids;
    const next=ids.filter(i=>state.plan.candidates[i-2].id!==c.id);
    if(!ids.includes(index))next.push(index);
    pendingIds=next;
    change(async signal=>{const s={...state,ids:[...next]};const kept=!next.includes(index) && next.every(id=>state.ids.includes(id));const via=kept && state.vehicle==='bike'?bike.path(state).filter(item=>!item.id || next.includes(item.id)):kept;await exact(s,signal,via);return s;},false);
  }
  async function replaced(s,i,k,plan,signal){
    const next={...s,plan,ids:s.ids.map(id=>id===i?k:id)};
    const via=s.vehicle==='bike'?bike.path(s).map(item=>item.id===i?{...item,id:k,point:plan.candidates[k-2].point}:item):true;
    await exact(next,signal,via);return next;
  }
  function swap(i,direction){
    const s=state;if(!s||s.dirty)return;
    const used=new Set(s.ids.map(k=>s.plan.candidates[k-2].id));
    const pool=s.ranked.filter(k=>!endpoint(s.plan.candidates[k-2])&&(k===i || !used.has(s.plan.candidates[k-2].id)));
    if(!pool.includes(i))pool.push(i);
    if(pool.length<2){say('Kein passender Ersatz entlang dieser Tour.');return;}
    const k=pool[(pool.indexOf(i)+direction+pool.length)%pool.length];
    change(signal=>replaced(s,i,k,s.plan,signal),false);
  }
  function tile(c,title){
    const entry=node('article');entry.className='tour-tile';
    const img=node('img');img.alt='';img.loading='lazy';img.width=68;img.height=68;
    const fallback='/assets/brand/marke-farbig.svg';
    img.src=c.photoId>0?'/media/stand-photo/'+c.photoId+'/thumbnail.webp':fallback;
    img.onerror=()=>{img.onerror=null;img.src=fallback;};entry.append(img);
    const body=node('div');body.append(node('strong',title));
    if(c.locality)body.append(node('small',c.locality));
    if(c.hours)body.append(node('small',c.hours));entry.append(body);return entry;
  }
  function metrics(route,cycling,count,pace=19,stayMinutes=15){
    const box=$('#tour-metrics');box.replaceChildren();box.hidden=false;
    $('#tour-time-note').hidden=!cycling;
    const times=cycling?bike.timing(route.distance,pace,count,stayMinutes):null;
    const rows=cycling?[['Geschwindigkeit',bike.speedNames[pace]+' · '+pace+' km/h'],['Fahrzeit',minutes(times.ride)],['Aufenthalte',minutes(times.stay)+' · '+count+(count===1?' Stand':' Stände')],['Gesamtdauer',minutes(times.total)]]:[['Geschätzte Fahrdauer',minutes(route.duration)],['Zwischenstopps',String(count)]];
    for(const [label,value] of [['Strecke',km(route.distance)],...rows]){
      const cell=node('div');cell.append(node('small',label),node('strong',value));box.append(cell);
    }
  }
  function discover(){
    const a=node('a','Weitere Stände entdecken');a.href='/';a.className='button secondary';
    (nav.querySelector('.button-row')||nav).append(a);
  }
  function showOptions(limit=6){
    const list=$('#tour-options');list.replaceChildren();
    if(!state || state.dirty || !$('#tour-list').open)return;
    const order=new Set([...state.ranked,...state.plan.candidates.map((_,i)=>i+2)]);
    const used=new Set(state.ids.map(i=>state.plan.candidates[i-2].id));
    const options=[...order].filter(i=>state.plan.matrix.usable[i]!==false && !used.has(state.plan.candidates[i-2].id));
    for(const i of options.slice(0,limit)){
      const c=state.plan.candidates[i-2],entry=tile(c,c.name),b=button('Hinzufügen',()=>toggle(i));b.setAttribute('aria-label',c.name+' hinzufügen');entry.append(b);list.append(entry);
    }
    if(!options.length)list.append(node('small','Keine weiteren Vorschläge.'));
    if(options.length>limit)list.append(button('Weitere Vorschläge',()=>showOptions(limit+6)));
  }
  $('#tour-list').ontoggle=()=>showOptions();
  function reorder(pos,delta){
    change(async signal=>{const next={...state,ids:[...state.ids]};[next.ids[pos],next.ids[pos+delta]]=[next.ids[pos+delta],next.ids[pos]];
      // Keep loop guide points while replacing the stop slots in the requested order.
      const queue=[...next.ids];
      const items=next.vehicle==='bike'?bike.path(state).map(item=>{if(!item.id)return item;const id=queue.shift();return {id,point:next.plan.candidates[id-2].point};}):true;
      await exact(next,signal,items);return next;});
  }
  function render(){
    const s=state;form.querySelector('.primary').textContent=s.isAlternative?'Ursprüngliche Route anzeigen':'Alternativroute anzeigen';cards.replaceChildren();nav.replaceChildren();$('#tour-reset').hidden=false;
    $('#tour-map-help').hidden=!s.ids.length;$('#tour-list').hidden=!s.plan.candidates.length;showOptions();
    const d=Math.max(0,s.route.distance-s.plan.route.distance),t=Math.max(0,s.route.duration-s.plan.route.duration);
    if(s.vehicle==='bike')s.speed=speed();
    metrics(s.route,s.vehicle==='bike',s.ids.length,s.speed);
    say(s.ids.length?'Direkt: '+km(s.plan.route.distance)+' · Umweg: '+km(d)+' / ca. '+minutes(t):'Direktfahrt ohne Zwischenstopp');
    const note=$('#tour-bike-note');note.hidden=true;
    if(s.vehicle==='bike'){
      note.hidden=!!s.ids.length || s.plan.candidates.some((_,i)=>s.plan.matrix.usable[i+2]!==false);
      note.textContent='Auf dieser Tour haben wir aktuell noch keine passenden Verkaufsstände gefunden. Viel Spaß bei deiner Radtour!';
      const delta=s.route.distance-s.loopKm*1000;
      say(s.loopKm?'Rundtour · Wunsch: '+s.loopKm+' km ('+(delta>=0?'+':'−')+km(Math.abs(delta))+')':'Fahrrad · Streckentour');
    }
    if(s.isAlternative || s.noAlternative)say((s.noAlternative?'Keine andere Strecke gefunden. Die bisherige Route bleibt sichtbar.':'Alternativroute.')+' '+status.textContent);
    if(s.vehicle==='bike' && s.ids.length){
      const miss=bike.outsideWindow(s.route,bike.path(s),s.plan,s.speed);
      if(miss)say(status.textContent+' Mit diesem Tempo passt die geplante Besuchszeit bei „'+miss.name+'“ nicht zum Fahrplan.');
    }
    for(const [pos,i] of s.ids.entries()){
      const c=s.plan.candidates[i-2],li=node('li');
      const entry=tile(c,(pos+1)+'. '+c.name);li.append(entry);
      const row=node('div');row.className='button-row';if(s.vehicle==='bike' && s.ranked.some(k=>!s.ids.includes(k)))row.append(button('Vorheriger',()=>swap(i,-1)),button('Nächster',()=>swap(i,1)));
      if(pos>0)row.append(button('Stopp nach oben',()=>reorder(pos,-1)));
      if(pos<s.ids.length-1)row.append(button('Stopp nach unten',()=>reorder(pos,1)));
      row.append(button('Auf Karte austauschen',()=>{pick={replace:i};say('Für Stopp '+(pos+1)+' einen anderen Stand auf der Karte antippen.');$('#tour-map').scrollIntoView({block:'center'});}),button('Stopp entfernen',()=>toggle(i)));entry.append(row);cards.append(li);
    }
    if(s.vehicle==='bike'){
      bike.exports(nav,bike.snapshot(s),saveShare);discover();return;}
    const stops=s.ids.map(i=>s.plan.candidates[i-2].point),apple=core.sections([s.start,...stops,s.end],7).map(part=>core.apple(part[0],part.slice(1,-1),part.at(-1))),google=core.links(s.start,stops,s.end);
    const link=(label,href)=>{const a=node('a',label);a.href=href;a.className='button secondary';a.rel='noreferrer';return a;};

    const choices=node('div');choices.className='button-row';apple.forEach((part,k)=>choices.append(link(apple.length===1?'Apple Karten':'Apple Karten: Etappe '+(k+1)+' von '+apple.length,part.href)));
    google.forEach((href,k)=>choices.append(link(google.length===1?'Google Maps':'Google Maps: Etappe '+(k+1)+' von '+google.length,href)));
    nav.append(choices);discover();
    if(stops.length){
      const legacy=node('details');legacy.append(node('summary','Apple Karten: einzelne Etappen für ältere Geräte'));
      const ol=node('ol');apple.flatMap(part=>part.legs).forEach((href,k)=>{const li=node('li');li.append(link('Etappe '+(k+1)+' → '+(k<s.ids.length?s.plan.candidates[s.ids[k]-2].name:'Fahrtziel'),href));ol.append(li);});legacy.append(ol);nav.append(legacy);
    }
  }
  const shared=/^#rad=([a-f0-9]{40})$/.exec(location.hash);
  window.addEventListener('hashchange',()=>{if(shared || location.hash.startsWith('#rad='))location.reload();});
  if(!shared)loadInventory();else $('#tour-map-inventory').hidden=true;
  if(shared){
    form.hidden=true;say('Geteilte Fahrradtour wird geladen …');
    sharePost({bike_share:'load',token:shared[1]}).then(data=>{
      const route={geometry:{type:'LineString',coordinates:data.track},distance:data.distance,duration:data.duration};
      state={route,plan:{route,now:0,candidates:[],matrix:{usable:[]}},ids:[],shared:data};
      points.start=data.via[0];points.end=data.via.at(-1);
      speedBox.querySelector('[value="'+data.speed+'"]').checked=true;form.after(speedBox);speedBox.hidden=false;
      metrics(route,true,data.stops.length,data.speed,data.stayMinutes);say('Geteilte Fahrradtour'+(data.km?' · Wunsch: '+data.km+' km':''));
      data.stops.forEach((c,i)=>cards.append(node('li',(i+1)+'. '+c.name)));
      bike.exports(nav,data,null);discover();paint(true);
    }).catch(e=>say(e.message,true)).finally(()=>{
      const a=node('a','Eigene Tour planen');a.href='/routenplaner';nav.append(a);
    });
  }
  $('#tour-reset').hidden=!initial;
  $('#tour-reset').onclick=()=>{draft.clear();initial=null;$('#tour-planner [data-initial-note]')?.remove();invalidate();state=null;pick=null;form.reset();syncMode();loadInventory();for(const k of ['start','end']){suggestions[k].clear();assign(k,null,' ');}$('#tour-start').value=$('#tour-end').value='';cards.replaceChildren();nav.replaceChildren();$('#tour-reset').hidden=true;say('Neue Planung: Bitte Start und Ziel wählen.');paint();};
  if(!shared){
    try{const saved=JSON.parse(sessionStorage.getItem('landstand.route.draft')||'null');
      if(saved&&saved.points&&saved.chosen){for(const k of ['start','end']){const p=saved.points[k];if(Array.isArray(p)&&p.length===2&&p.every(Number.isFinite))assign(k,p,String(saved.chosen[k]||k));}
        for(const stop of saved.stops||[])if(stop.id&&Array.isArray(stop.point)&&stop.point.length===2&&stop.point.every(Number.isFinite)&&!endpoint(stop))draft.set(stop.id,stop);
        for(const key of ['vehicle','kind']){const input=form.querySelector('[name="'+key+'"][value="'+(key==='vehicle'?(saved[key]==='bike'?'bike':'car'):(saved[key]==='loop'?'loop':'line'))+'"]');if(input)input.checked=true;}
        syncMode();drawDraft();}
    }catch{}
    const destination=JSON.parse($('#tour-planner').dataset.destination||'null');
    if(initial&&Array.isArray(destination)){
      const incoming={id:initial,name:$('#tour-planner').dataset.destinationName,point:destination};
      const accept=()=>{directRequest=true;form.querySelector('[name="kind"][value="line"]').checked=true;syncMode();assign('end',incoming.point,incoming.name);void useGrantedLocation();};
      if(points.end&&points.end.join()!==destination.join()){directRequest=false;chooser('Ziel bereits gewählt',chosen.end,[['Als neues Ziel verwenden',accept],['Als Zwischenstopp hinzufügen',()=>{if(!endpoint(incoming))draft.set(incoming.id,incoming);initial=null;invalidate();drawDraft();if(points.start&&points.end)form.requestSubmit();}]]);groupPopup?.scrollIntoView({block:'center'});}else accept();
    }
  }
  async function useGrantedLocation(){
    if(points.start){autoCalculate();return;}
    try{if((await navigator.permissions.query({name:'geolocation'})).state!=='granted')return;
      navigator.geolocation.getCurrentPosition(pos=>{if(!points.start)assign('start',[pos.coords.longitude,pos.coords.latitude]);},()=>say('Bitte einen Start wählen.'),{timeout:12000,maximumAge:60000});
    }catch{/* Manual start remains available. */}
  }

})();
