import boundaryData from '../../assets/brandenburg-boundary.json';
export const brandenburgBoundary = boundaryData as GeoJSON.FeatureCollection;
export type Bounds = [number, number, number, number];
function boundsOf(data: GeoJSON.FeatureCollection): Bounds {
  const result: Bounds = [Infinity, Infinity, -Infinity, -Infinity];
  const visit = (value: unknown): void => {
    if (!Array.isArray(value)) return;
    if (typeof value[0] === 'number' && typeof value[1] === 'number') {
      result[0] = Math.min(result[0], value[0]); result[1] = Math.min(result[1], value[1]);
      result[2] = Math.max(result[2], value[0]); result[3] = Math.max(result[3], value[1]);
    } else value.forEach(visit);
  };
  data.features.forEach(feature => { if ('coordinates' in feature.geometry) visit(feature.geometry.coordinates); });
  return result;
}
export const brandenburgBounds = boundsOf(brandenburgBoundary);
const mercatorY = (latitude: number) => (1 - Math.asinh(Math.tan(latitude * Math.PI / 180)) / Math.PI) / 2;
export function overviewCamera(width: number, height: number) {
  const [west, south, east, north] = brandenburgBounds;
  const padding = Math.round(Math.max(8, Math.min(24, Math.min(width, height) * 0.035)));
  const northY = mercatorY(north), southY = mercatorY(south);
  const zoom = Math.log2(Math.min(Math.max(1, width - 2 * padding) / (512 * (east - west) / 360), Math.max(1, height - 2 * padding) / (512 * (southY - northY))));
  return { center: [(west + east) / 2, Math.atan(Math.sinh(Math.PI * (1 - northY - southY))) * 180 / Math.PI] as [number, number], zoom };
}
