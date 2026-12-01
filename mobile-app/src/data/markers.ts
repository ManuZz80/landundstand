import '../../../public/assets/js/map-presentation.js';
import type { Stand } from './types';
export interface MarkerGroup { key:string; latitude:number; longitude:number; operation:'regular'|'closed'|'mixed'; label:string; entries:{item:Stand;point:{label:string}}[] }
export const markers=(globalThis as unknown as {LandStandMarkers:{groups:(stands:Stand[])=>MarkerGroup[];presentation:{regular:{color:string;label:string};closed:{color:string;label:string};mixed:{label:string};help:string}}}).LandStandMarkers;
