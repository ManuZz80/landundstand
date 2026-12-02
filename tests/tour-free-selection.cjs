'use strict';
const assert=require('node:assert/strict');
require('../public/assets/js/tour-costs.js');
const {roadTrip,sections,links,apple,orderStops}=LandStandTour;
(async()=>{
  const points=Array.from({length:84},(_,i)=>[12+i/1000,52+i/1000]);
  const trip=await roadTrip(points,async part=>{
    assert.ok(part.length<=32 && part.length>=2);
    return {distance:(part.length-1)*60,duration:(part.length-1)*10,legDurations:part.slice(1).map(()=>10),geometry:{coordinates:part}};
  });
  assert.deepEqual(trip.geometry.coordinates,points);
  assert.equal(trip.distance,83*60);assert.equal(trip.duration,830);assert.equal(trip.legDurations.length,83);
  const navPoints=points.map(([x,y])=>y+','+x);
  const google=links(points[0],points.slice(1,-1),points.at(-1)).map(u=>new URL(u).searchParams);
  const googlePath=[google[0].get('origin')];for(const g of google){assert.equal(googlePath.at(-1),g.get('origin'));googlePath.push(...(g.get('waypoints')?.split('|')||[]),g.get('destination'));}
  assert.deepEqual(googlePath,navPoints);
  const applePath=[navPoints[0]];for(const part of sections(points,7)){
    const u=new URL(apple(part[0],part.slice(1,-1),part.at(-1)).href).searchParams;
    assert.equal(applePath.at(-1),u.get('source')||u.get('saddr'));applePath.push(...u.getAll('waypoint'),u.get('destination')||u.get('daddr'));
  }
  assert.deepEqual(applePath,navPoints);
  const candidates=points.slice(1,-1).map((point,along)=>({point,along}));
  const matrix=Array.from({length:47},(_,i)=>Array.from({length:47},(_,j)=>Math.abs(i-j)));
  const plan={route:{distance:1},now:0,matrix:{usable:Array(47).fill(true),distances:matrix,durations:matrix},candidates};
  for(const n of [0,1,5,6,45,46,82]){
    const ids=Array.from({length:n},(_,i)=>i+2);
    assert.deepEqual(orderStops(plan,[...ids]).sort((a,b)=>a-b),ids);
  }
  console.log('PASS free selection, road batches, continuous navigation and original destination (82 stops)');
  const [a,stop,z]=points,detour=[12.5,52.5];
  const leg=(line,d)=>({distance:d,duration:d,geometry:{type:'LineString',coordinates:line},legDurations:line.slice(1).map(()=>d/(line.length-1))});
  const {alternateTrip}=LandStandTour,original=leg([a,stop,z],20),alt=leg([a,detour,stop],15);
  assert.equal(LandStandTour.looksLikeAddress('Breite Straße 1, 14467 Potsdam'),true);
  assert.equal(LandStandTour.looksLikeAddress('Breite Straße 1 14467 Potsdam'),true);
  assert.equal(LandStandTour.looksLikeAddress('Schwebendorf 5'),true);
  assert.equal(LandStandTour.looksLikeAddress('15936 Dahme/Mark'),false);
  assert.equal(LandStandTour.looksLikeAddress('Potsdam'),false);
  const result=await alternateTrip([a,stop,z],original,async pair=>pair[0]===a?[alt]:[],async via=>leg(via,33));
  assert.deepEqual(result.geometry.coordinates,[a,detour,stop,z]);
  assert.deepEqual(result.legDurations,[22,11]);
  const direct=leg([a,stop],10);
  assert.equal(await alternateTrip([a,stop],direct,async()=>[],null),null);
  assert.equal(await alternateTrip([a,stop],direct,async()=>[direct],null),null);
  assert.equal(await alternateTrip([a,stop],direct,async()=>[alt],null,()=>false),null);
  assert.equal(await alternateTrip([a,stop],direct,async()=>[alt],null),alt);
  const loopPoint=[13,52],east=[13.1,52],north=[13.1,52.1],west=[13,52.1],hook=[13.05,52.05];
  const cleanLoop=leg([loopPoint,east,north,west,loopPoint],40);
  cleanLoop.legDurations=[20,20];
  const hookedLoop=leg([loopPoint,east,hook,north,hook,west,loopPoint],44);
  hookedLoop.legDurations=[22,22];
  assert.equal(await alternateTrip([loopPoint,north,loopPoint],cleanLoop,async()=>[hookedLoop],async()=>hookedLoop,()=>true,true),null,
    'A roundtrip alternative must reject every repeated point except the shared start/end.');
  console.log('PASS distinct alternatives, fixed waypoint order, leg durations and unavailable alternatives');
})().catch(e=>{console.error(e);process.exitCode=1;});
