import { markers } from './markers';
import type { Search, Stand } from './types';
export function gpsSearch(search: Search, latitude: number, longitude: number): Search {
  return { ...search, q: undefined, place_id: undefined, bbox: undefined, lat: String(latitude), lon: String(longitude), radius: search.radius || '20' };
}
export function standFeatures(stands: Stand[]): GeoJSON.FeatureCollection {
  return {type:'FeatureCollection',features:markers.groups(stands).map(group=>({type:'Feature',id:group.key,geometry:{type:'Point',coordinates:[group.longitude,group.latitude]},properties:{key:group.key,label:group.label,operation:group.operation}}))};
}
