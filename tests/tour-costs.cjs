'use strict';
const A=require('node:assert/strict');require('../public/assets/js/tour-costs.js');const {options,best,links}=LandStandTour;
const costs=[[0,100,55,40,22,null],[100,0,30,30,20,null],[55,50,0,80,30,null],[40,120,10,0,40,null],[20,90,33,31,0,null],[null,null,null,null,null,0]];
const p={route:{distance:100,duration:100},now:1000,matrix:{distances:costs,durations:costs,usable:[true,true,true,true,true,false]},candidates:[{id:'A'},{id:'B'},{id:'C',from:1400,until:1800},{id:'D'}]};
const opts=(other=[],limit=Infinity,favs=[],rejected=[])=>options(p,other,limit,new Set(favs),new Set(rejected));
A.deepEqual(opts().map(o=>o.index),[2,3]);A.deepEqual(opts([],10).map(o=>o.index),[2]);A.equal(opts([],Infinity,[],['A'])[0].index,3);
A.deepEqual(best(p,[2,3],Infinity).order,[3,2]);A.deepEqual(opts([2]).map(o=>o.index),[3]);
p.candidates[1].id='A';A.equal(opts([2]).length,0);
p.candidates[2].from=1000;p.candidates[2].until=2000;A.equal(opts([],Infinity,['C'])[0].index,4);
const s=[13,52],d=[14,53],stops=Array.from({length:5},(_,i)=>[13+i/10,52.2]);
for(let n=0;n<=5;n++){
 const u=links(s,stops.slice(0,n),d).map(x=>new URL(x).searchParams);
 A.equal(u.at(-1).get('destination'),'53,14');A.equal(u[0].get('origin'),'52,13');
 const mid=[];u.forEach((v,i)=>{const w=v.get('waypoints')?.split('|')||[];A.ok(w.length<=3);mid.push(...w);if(i<u.length-1){A.equal(v.get('destination'),u[i+1].get('origin'));mid.push(v.get('destination'));}});
 A.deepEqual(mid,stops.slice(0,n).map(([x,y])=>y+','+x));
}
console.log('PASS directed costs, windows, rejection, favorite tie break, duplicate prevention, caps, ordering and 0–5 stop navigation');
for(let n=0;n<=5;n++){
 const q=LandStandTour.apple(s,stops.slice(0,n),d),u=new URL(q.href),c=p=>p[1]+','+p[0];
 A.equal(u.host,'maps.apple.com');A.equal(u.searchParams.get(n?'source':'saddr'),c(s));A.equal(u.searchParams.get(n?'destination':'daddr'),c(d));
 A.deepEqual(u.searchParams.getAll('waypoint'),stops.slice(0,n).map(c));
 A.equal(q.legs.length,n+1);const seq=[s,...stops.slice(0,n),d];q.legs.forEach((url,i)=>{const p=new URL(url).searchParams;A.equal(p.get('saddr'),c(seq[i]));A.equal(p.get('daddr'),c(seq[i+1]));});
}
console.log('PASS Apple Maps route and legacy stages 0–5');
