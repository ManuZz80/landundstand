// Indices 0 and 1 are always the original start and destination.
(() => {
  const leg=(grid,a,b)=>grid[a]?.[b];
  function evaluate(plan,order,limit) {
    let distance=0,duration=0,last=0;
    for (const i of [...order,1]) {
      const d=leg(plan.matrix.distances,last,i), t=leg(plan.matrix.durations,last,i);
      if(!plan.matrix.usable[i] || !Number.isFinite(d)||!Number.isFinite(t))return null;
      distance+=d;duration+=t;
      const c=plan.candidates[i-2],eta=plan.now+duration;
      if(c && c.from!=null && (eta<c.from || eta>c.until))return null;
      last=i;
    }
    if(distance-plan.route.distance>limit)return null;
    return {order,distance,duration};
  }
  function best(plan,ids,limit) {
    let winner=null;
    function visit(path,rest){
      if(rest.length){rest.forEach((v,k)=>visit([...path,v],rest.filter((_,j)=>j!==k)));return;}
      const trip=evaluate(plan,path,limit);
      if(trip && (!winner||cost(trip)<cost(winner)))winner=trip;
    }
    visit([],ids);return winner;
  }
  // One minute extra counts as roughly 600 metres of detour.
  const cost=t=>t.duration+t.distance/10;
  function options(plan,other,limit,favs,rejected) {
    const used=new Set(other.map(i=>plan.candidates[i-2].id));
    return plan.candidates.flatMap((c,k)=>{
      if(used.has(c.id))return [];
      const index=k+2,trip=best(plan,[...other,index],limit);
      return trip?[{index,trip,score:cost(trip)-(favs.has(c.id)?45:0),rejected:rejected.has(c.id)}]:[];
    }).sort((a,b)=>Number(a.rejected)-Number(b.rejected)||a.score-b.score||a.index-b.index);
  }
  function links(start,stops,end) {
    const points=[start,...stops,end],result=[],coord=p=>p[1]+','+p[0];
    for(let i=0;i<points.length-1;i+=4){
      const part=points.slice(i,i+5),p=new URLSearchParams({api:'1',travelmode:'driving',origin:coord(part[0]),destination:coord(part.at(-1))});
      if(part.length>2)p.set('waypoints',part.slice(1,-1).map(coord).join('|'));
      result.push('https://www.google.com/maps/dir/?'+p);
    }
    return result;
  }
  function apple(start,stops,end) {
    const coord=([lon,lat])=>lat+','+lon;
    const p=new URLSearchParams({source:coord(start),destination:coord(end),mode:'driving'});
    for(const stop of stops)p.append('waypoint',coord(stop));
    const points=[start,...stops,end];
    const legs=points.slice(1).map((to,i)=>'https://maps.apple.com/?'+new URLSearchParams({saddr:coord(points[i]),daddr:coord(to),dirflg:'d'}));
    // The classic single-leg URL also works on older iPhones.
    return {href:stops.length?'https://maps.apple.com/directions?'+p:legs[0],legs};
  }
  // Overlap adjacent batches at their shared endpoint; no stop is dropped.
  function sections(points,maxPoints) {
    const result=[];
    for(let i=0;i<points.length-1;i+=maxPoints-1)result.push(points.slice(i,i+maxPoints));
    return result;
  }
  function orderStops(plan,ids){
    if(!ids.length)return [];
    if(ids.every(i=>i<plan.matrix.usable.length)){
      if(ids.length<=5)return best(plan,ids,Infinity)?.order??null;
      // Insert the new stop at the cheapest feasible position without factorial search.
      const index=ids.at(-1),prior=ids.slice(0,-1);
      let winner=null;
      for(let i=0;i<=prior.length;i++){
        const trip=evaluate(plan,[...prior.slice(0,i),index,...prior.slice(i)],Infinity);
        if(trip && (!winner || cost(trip)<cost(winner)))winner=trip;
      }
      if(winner)return winner.order;
    }
    // Outside the recommendation matrix, follow progress along the original road.
    return [...ids].sort((a,b)=>plan.candidates[a-2].along-plan.candidates[b-2].along);
  }
  async function roadTrip(points,request){
    let distance=0,duration=0;const coordinates=[],legDurations=[],legDistances=[];
    for(const section of sections(points,32)){
      const route=await request(section);
      distance+=route.distance;duration+=route.duration;
      for(const p of route.geometry.coordinates.slice(coordinates.length?1:0))coordinates.push(p);
      legDurations.push(...route.legDurations);
      legDistances.push(...(route.legDistances||[]));
    }
    return {distance,duration,geometry:{type:'LineString',coordinates},legDurations,legDistances};
  }
  // Try the longest legs first. Keep all fixed stops, including bicycle loop guides.
  function simpleLoop(route){
    const line=route?.geometry?.coordinates||[];
    if(line.length<4)return false;
    const key=p=>p.map(n=>Number(n).toFixed(5)).join(',');
    const start=key(line[0]);
    if(key(line.at(-1))!==start)return false;
    const seen=new Set([start]),edges=new Set();
    for(let i=1;i<line.length;i++){
      const next=key(line[i]),last=i===line.length-1;
      if((next===start)!==last || (!last && seen.has(next)))return false;
      const previous=key(line[i-1]),edge=previous<next?previous+'>'+next:next+'>'+previous;
      if(edges.has(edge))return false;
      edges.add(edge);if(!last)seen.add(next);
    }
    return true;
  }
  async function alternateTrip(points,current,alternatives,route,accept=()=>true,closedLoop=false){
    const legs=current.legDurations.map((t,i)=>({t,i})).sort((a,b)=>b.t-a.t).slice(0,3);
    for(const {i} of legs){
      const choices=await alternatives(points.slice(i,i+2));
      for(const choice of choices){
        let candidate=choice;
        if(points.length>2){
          const line=choice.geometry.coordinates;
          if(line.length<3)continue;
          const via=[...points.slice(0,i+1),line[Math.floor(line.length/2)],...points.slice(i+1)];
          candidate=await roadTrip(via,route);
          candidate.legDurations.splice(i,2,candidate.legDurations[i]+candidate.legDurations[i+1]);
          if(candidate.legDistances.length)candidate.legDistances.splice(i,2,candidate.legDistances[i]+candidate.legDistances[i+1]);
          if(Math.abs(candidate.distance-current.distance)<1 && Math.abs(candidate.duration-current.duration)<1)continue;
        }
        if(JSON.stringify(candidate.geometry.coordinates)!==JSON.stringify(current.geometry.coordinates) && (!closedLoop || simpleLoop(candidate)) && accept(candidate))return candidate;
      }
    }
    return null;
  }
  function formatDuration(seconds){
    const min=Math.max(0,Math.round(seconds/60)),hours=Math.floor(min/60);
    return hours?hours+' Std.'+(min%60?' '+min%60+' Min.':''):min+' Min.';
  }
  const looksLikeAddress=value=>/\p{L}[\p{L}\s.\/-]*\s+\d{1,4}[a-z]?(?=\s*(?:,|\d{5}\b|$))/ui.test(value);
  globalThis.LandStandTour={best,options,links,apple,sections,orderStops,roadTrip,alternateTrip,simpleLoop,formatDuration,looksLikeAddress};
})();
