(() => {
  'use strict';
  const core=globalThis.LandStandTour;
  const num=n=>Number(n.toFixed(6));
  const coord=p=>p[1]+','+p[0];
  // RouteCorridor uses the same local kilometre projection for its along-distance.
  function anchors(plan){
    const result=[],guides=plan.guides||[],line=plan.route.geometry.coordinates;
    let along=0,last=line[0],k=0;
    for(const p of line){
      along+=Math.hypot((p[0]-last[0])*68,(p[1]-last[1])*111);last=p;
      if(k<guides.length && Math.hypot(p[0]-guides[k][0],p[1]-guides[k][1])<.00004)
        result.push({point:guides[k++],along});
    }
    if(k!==guides.length)throw Error('Die Rundtour konnte nicht zuverlässig zusammengesetzt werden.');
    return result;
  }
  function ranked(plan,favs,speed=19){
    const m=plan.matrix,gs=plan.guides||[],n=Math.min(45,plan.candidates.length);
    const edges=[0,...gs.map((_,i)=>2+n+i),1];
    return plan.candidates.slice(0,n).flatMap((c,k)=>{
      const i=k+2;if(!m.usable[i])return [];
      let score=Infinity,elapsed=0;
      for(let j=1;j<edges.length;j++){
        const a=edges[j-1],b=edges[j],d=m.distances,t=m.durations;
        if([d[a][i],d[i][b],d[a][b],t[a][i],t[i][b],t[a][b]].every(Number.isFinite)){
          const eta=plan.now+elapsed+ridingTime(d[a][i],speed),extra=d[a][i]+d[i][b]-d[a][b];
          if(extra<=Math.max(3000,plan.route.distance*.25) && (c.from==null || (eta>=c.from && eta+15*60<=c.until)))
            score=Math.min(score,t[a][i]+t[i][b]-t[a][b]+extra/4-(favs.has(c.id)?120:0));
        }
        elapsed+=ridingTime(plan.route.legDistances?.[j-1]||0,speed);
      }
      return Number.isFinite(score)?[{i,score}]:[];
    }).sort((a,b)=>a.score-b.score).map(x=>x.i);
  }
  function path(s){
    if(s.viaItems)return s.viaItems;
    const items=s.ids.map(id=>({id,point:s.plan.candidates[id-2].point,along:s.plan.candidates[id-2].along}));
    return [{point:s.start},...[...items,...anchors(s.plan)].sort((a,b)=>a.along-b.along),{point:s.end}];
  }
  function snapshot(s){
    const items=path(s);
    return {km:s.loopKm||0,speed:s.speed||19,stayMinutes:15,via:items.map(i=>i.point),track:s.route.geometry.coordinates,
      distance:s.route.distance,duration:s.route.duration,
      stops:items.filter(i=>i.id).map(i=>({name:s.plan.candidates[i.id-2].name,locality:s.plan.candidates[i.id-2].locality||'',point:i.point}))};
  }
  function gpx(data){
    const xml=s=>String(s).replace(/[&<>"']/g,ch=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&apos;'}[ch]));
    const pos=p=>'lat="'+num(p[1])+'" lon="'+num(p[0])+'"';
    return '<?xml version="1.0" encoding="UTF-8"?><gpx version="1.1" creator="Land &amp; Stand" xmlns="http://www.topografix.com/GPX/1/1">'+
      data.stops.map(s=>'<wpt '+pos(s.point)+'><name>'+xml(s.name)+'</name></wpt>').join('')+'<trk><name>Land &amp; Stand – Fahrradtour</name><trkseg>'+
      data.track.map(p=>'<trkpt '+pos(p)+'/>').join('')+'</trkseg></trk></gpx>';
  }
  function navigation(data){
    const google=core.links(data.via[0],data.via.slice(1,-1),data.via.at(-1)).map(h=>{const u=new URL(h);u.searchParams.set('travelmode','bicycling');return u.href;});
    const apple=data.via.slice(1).map((p,i)=>'https://maps.apple.com/directions?'+new URLSearchParams({source:coord(data.via[i]),destination:coord(p),mode:'cycling'}));
    return {google,apple};
  }
  const speedNames={14:'Gemütlich',19:'Normal',24:'Sportlich'};
  const ridingTime=(metres,speed=19)=>metres*3.6/speed;
  function timing(distance,speed,count,stayMinutes=15){
    const ride=ridingTime(distance,speed),stay=count*stayMinutes*60;
    return {ride,stay,total:ride+stay};
  }
  function outsideWindow(route,items,plan,speed){
    let eta=plan.now;
    for(let k=1;k<items.length;k++){
      eta+=ridingTime(route.legDistances[k-1],speed);
      if(!items[k].id)continue;
      const c=plan.candidates[items[k].id-2];
      if(c.from!=null && (eta<c.from || eta+15*60>c.until))return c;
      eta+=15*60;
    }
    return null;
  }
  function exports(panel,data,share){
    const el=(tag,t)=>{const e=document.createElement(tag);if(t)e.textContent=t;return e;};
    const link=(text,href,newTab=false)=>{const a=el('a',text);a.href=href;a.className='button secondary';a.rel='noreferrer';if(newTab){a.target='_blank';a.rel='noopener noreferrer';}return a;};
    const btn=(text,fn)=>{const b=el('button',text);b.type='button';b.onclick=fn;return b;};
    const row=el('div');row.className='button-row';panel.append(row);
    row.append(btn('GPX herunterladen',()=>{
      const href=URL.createObjectURL(new Blob([gpx(data)],{type:'application/gpx+xml'}));
      const a=link('',href);a.download='land-und-stand-fahrradtour.gpx';a.click();setTimeout(()=>URL.revokeObjectURL(href),1000);
    }));
    const details=el('details'),nav=navigation(data);details.append(el('summary','In Karten-App öffnen'));
    details.append(el('p','Karten-Apps berechnen neu. Google kann Zwischenpunkte je nach Gerät ignorieren. Apple Karten öffnet jede Fahrradetappe einzeln (ab iOS 18.4). Für den genauen Verlauf nutze GPX.'));
    for(const [label,links] of [['Apple Karten',nav.apple],['Google Maps',nav.google]]){
      const list=el('div');list.className='button-row';
      links.forEach((h,i)=>list.append(link(label+(links.length>1?' · '+(i+1)+'/'+links.length:''),h)));details.append(list);
    }
    row.append(details);
    if(!share)return;
    const area=el('div');area.className='tour-share-info';panel.append(area);
    const make=btn('Freigabelink erstellen',async()=>{
      make.disabled=true;
      try{
        const {url,qr}=await share(data);const input=el('input');input.readOnly=true;input.value=url;input.setAttribute('aria-label','Freigabelink');
        const actions=el('div');actions.className='button-row';
        actions.append(btn('Link kopieren',async()=>{try{await navigator.clipboard.writeText(url);area.querySelector('[role=status]').textContent='Link kopiert.';}catch{input.focus();input.select();}}),
          link('WhatsApp','https://wa.me/?text='+encodeURIComponent(url),true),link('E-Mail','mailto:?'+new URLSearchParams({subject:'Meine Fahrradtour',body:url}).toString().replaceAll('+','%20')));
        const box=el('details'),img=el('img');img.src='data:image/png;base64,'+qr;img.alt='QR-Code zur geteilten Fahrradtour';img.className='bike-share-qr';
        box.append(el('summary','QR-Code anzeigen'),img);const msg=el('span');msg.setAttribute('role','status');make.hidden=true;area.replaceChildren(input,actions,box,msg);
      }catch(e){make.disabled=false;note.textContent=e.message;}
    });const note=el('p','Erst beim Teilen wird die Tour mit Start, Ziel und Stopps für 14 Tage gespeichert. Wer den Link hat, kann sie öffnen.');
    row.append(make);area.append(note);
  }
  globalThis.LandStandBike={ranked,path,snapshot,gpx,navigation,ridingTime,timing,speedNames,outsideWindow,exports};
})();
