// Reuse the website's tested road-cost, stop-order and GPX implementation.
import '../../../public/assets/js/tour-costs.js';
import '../../../public/assets/js/tour-bike.js';
import { nativeRequest } from './native';
export type Point = [number, number];
export interface Waypoint { id?: string; name: string; point: Point }
export interface Route { distance: number; duration: number; geometry: GeoJSON.LineString; legDurations: number[]; legDistances: number[] }
export interface Candidate { id: string; name: string; locality: string; point: Point; along: number; hours?: string; from?: number; until?: number }
export interface Plan { route: Route; candidates: Candidate[]; guides: Point[]; matrix: { distances: number[][]; durations: number[][]; usable: boolean[] }; now: number }
export interface TourState { viaItems?: {point:Point;id?:number}[]; plan: Plan; start: Point; end: Point; ids: number[]; loopKm: number; speed: number; route: Route }
export interface Snapshot { km: number; speed: number; stayMinutes: number; via: Point[]; track: Point[]; distance: number; duration: number; stops: (Waypoint & { locality: string })[] }
interface Core {
  orderStops(plan: Plan, ids: number[]): number[] | null;
  options(plan: Plan, other: number[], limit: number, favorites: Set<string>, rejected: Set<string>): { index: number }[];
  roadTrip(points: Point[], request: (points: Point[]) => Promise<Route>): Promise<Route>;
  alternateTrip(points: Point[], current: Route, alternatives: (points: Point[]) => Promise<Route[]>, route: (points: Point[]) => Promise<Route>, accept?: (route: Route) => boolean, closedLoop?: boolean): Promise<Route | null>;
  links(start: Point, stops: Point[], end: Point): string[];
  formatDuration(seconds: number): string;
}
interface Bike { path(state: TourState): { point: Point; id?: number }[]; ranked(plan: Plan, favs: Set<string>, speed: number): number[]; snapshot(state: TourState): Snapshot; gpx(data: Snapshot): string }
export const tourCore = (globalThis as unknown as { LandStandTour: Core }).LandStandTour;
export const bikeCore = (globalThis as unknown as { LandStandBike: Bike }).LandStandBike;
export async function routeRequest<T>(plan: Record<string, unknown>): Promise<T> {
  const response = await nativeRequest<T & { error?: string }>('/api/routenplan', { plan: JSON.stringify(plan) });
  if (response.meta.status >= 400 || response.data.error) throw new Error(response.data.error || 'Die Route konnte nicht berechnet werden.');
  return response.data;
}
