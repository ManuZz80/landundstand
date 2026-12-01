'use strict';
const A=require('node:assert/strict');require('../public/assets/js/tour-costs.js');require('../public/assets/js/tour-bike.js');
const B=LandStandBike,start=[13,52],a=[13.01,52.01],b=[13.02,52],track=[start,a,b,start];
const plan={guides:[a,b],candidates:[],matrix:{usable:[],distances:[],durations:[]},route:{geometry:{coordinates:track},distance:25000,duration:4900,legDurations:[1400,1600,1900]}};
const s={start,end:start,ids:[],loopKm:25,route:plan.route,plan};
A.deepEqual(B.ranked(plan,new Set()),[]);
const d=B.snapshot(s);A.deepEqual(d.via,track);A.deepEqual(d.stops,[]);
const gpx=B.gpx(d);A.equal(gpx.match(/<trkpt /g).length,4);A.ok(gpx.includes('lat="52.01" lon="13.01"'));A.ok(!gpx.includes('<wpt'));
const n=B.navigation(d);A.equal(n.apple.length,3);A.equal(new URL(n.apple[2]).searchParams.get('destination'),'52,13');A.ok(n.apple.every(h=>new URL(h).searchParams.get('mode')==='cycling'));
const u=new URL(n.google[0]);A.equal(u.searchParams.get('travelmode'),'bicycling');A.equal(u.searchParams.get('destination'),'52,13');A.equal(u.searchParams.get('waypoints'),'52.01,13.01|52,13.02');
const m=[[0,100,60,null],[100,0,50,null],[60,50,0,null],[null,null,null,0]];
const p={now:100,route:{distance:100,legDurations:[100]},candidates:[{id:'ok'},{id:'no'}],matrix:{usable:[true,true,true,true],distances:m,durations:m}};
A.deepEqual(B.ranked(p,new Set()),[2]);p.candidates[0].from=900;A.deepEqual(B.ranked(p,new Set()),[]);
A.ok(B.gpx({...d,stops:[{name:'A & B',point:a}]}).includes('A &amp; B'));
console.log('PASS bicycle snapshots, no-stand loop, access filtering, GPX and bicycle navigation');

const fmt=LandStandTour.formatDuration;
for(const [sec,out] of [[0,'0 Min.'],[2700,'45 Min.'],[3569,'59 Min.'],[3570,'1 Std.'],[3600,'1 Std.'],[5400,'1 Std. 30 Min.'],[6240,'1 Std. 44 Min.'],[7200,'2 Std.']])A.equal(fmt(sec),out);
for(const speed of [14,19,24])for(let count=0;count<=5;count++){
  const t=B.timing(20800,speed,count);
  A.equal(Math.round(t.ride/60),Math.round(20.8/speed*60));
  A.equal(t.stay,count*900);
  A.equal(Math.round(t.total/60),Math.round(t.ride/60)+15*count);
}
A.equal(fmt(B.timing(20800,19,2).total),'1 Std. 36 Min.');
const timed={legDistances:[19000,0,19000,100]},items=[{}, {id:2}, {}, {id:3}, {}];
const timedPlan={now:0,candidates:[{}, {name:'Markt',from:0,until:8700}]};
A.equal(B.outsideWindow(timed,items,timedPlan,19)?.name,'Markt');
A.equal(B.outsideWindow(timed,items,timedPlan,24),null);
A.equal(B.outsideWindow(timed,items.map((v,i)=>i===1?{}:v),timedPlan,19),null);
for(const speed of [14,19,24]){
  const snap=B.snapshot({...s,speed});
  A.equal(snap.speed,speed);A.equal(snap.stayMinutes,15);
  A.equal(B.gpx(snap),gpx);A.deepEqual(B.navigation(snap),n);
}
console.log('PASS riding speeds, stop times, time windows, rounding, unchanged navigation and GPX');

class FakeElement{
  constructor(tag){this.tagName=tag;this.children=[];this.textContent='';this.className='';this.hidden=false;}
  append(...children){this.children.push(...children);}
  replaceChildren(...children){this.children=[...children];}
  setAttribute(name,value){this[name]=value;}
}
const find=(element,text)=>element.textContent===text?element:element.children.map(child=>find(child,text)).find(Boolean);
global.document={createElement:tag=>new FakeElement(tag)};
const panel=new FakeElement('section');
B.exports(panel,d,async()=>({url:'https://example.test/rad/example',qr:''}));
const createShare=find(panel,'Freigabelink erstellen');
createShare.onclick().then(()=>{
  const whatsapp=find(panel,'WhatsApp');
  A.equal(whatsapp.target,'_blank','WhatsApp sharing must preserve the route planner in its original tab.');
  A.match(whatsapp.rel,/noopener/);
  console.log('PASS WhatsApp share opens separately and preserves the planner');
});
