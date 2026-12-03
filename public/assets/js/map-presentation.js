(function(root){
  'use strict';
  const presentation={regular:{color:'#285743',label:'Ganzjährig geöffnet'},closed:{color:'#a13232',label:'Zeitweise geschlossen'},mixed:{label:'Unterschiedlicher Status'},help:'Öffnungszeiten bitte separat prüfen.'};
  function groups(items){
    const result=new Map();
    for(const item of items)for(const point of item.map_points?.length?item.map_points:[{label:item.name,latitude:item.latitude,longitude:item.longitude}]){
      const latitude=Number(point.latitude),longitude=Number(point.longitude);
      if(point.latitude==null||point.longitude==null||!Number.isFinite(latitude)||!Number.isFinite(longitude)||Math.abs(latitude)>90||Math.abs(longitude)>180)continue;
      const key=latitude.toFixed(5)+':'+longitude.toFixed(5);
      if(!result.has(key))result.set(key,{key,latitude,longitude,entries:[]});
      const group=result.get(key);
      if(!group.entries.some(entry=>entry.item.public_id===item.public_id&&entry.point.label===point.label))group.entries.push({item,point});
    }
    for(const group of result.values()){
      const closed=group.entries.filter(entry=>entry.item.closed).length;
      group.operation=!closed?'regular':closed===group.entries.length?'closed':'mixed';
      group.label=group.entries.length>1?String(group.entries.length):'●';
    }
    return [...result.values()];
  }
  root.LandStandMarkers={presentation,groups};
  if(typeof module!=='undefined')module.exports=root.LandStandMarkers;
})(globalThis);
