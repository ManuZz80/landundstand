const fs = require('node:fs');
const vm = require('node:vm');

const source = fs.readFileSync(__dirname + '/../public/assets/js/app.js', 'utf8');
const helperMatch = source.match(/\/\* Brandenburg viewport limit \*\/[\s\S]*?\/\* End Brandenburg viewport limit \*\//);
if (!helperMatch) throw new Error('Responsive Brandenburg zoom-limit helpers are missing.');

const context = {};
vm.runInNewContext(`${helperMatch[0]}; this.geographicBoundsFromGeoJson = geographicBoundsFromGeoJson; this.brandenburgMapPadding = brandenburgMapPadding; this.brandenburgPanBounds = typeof brandenburgPanBounds === 'function' ? brandenburgPanBounds : null; this.applyBrandenburgZoomLimit = applyBrandenburgZoomLimit;`, context);

const bounds = context.geographicBoundsFromGeoJson({
  type: 'FeatureCollection',
  features: [{type: 'Feature', geometry: {type: 'Polygon', coordinates: [[[11.3, 51.3], [14.8, 51.3], [14.8, 53.6], [11.3, 53.6], [11.3, 51.3]]]}}],
});
if (JSON.stringify(bounds) !== JSON.stringify([[11.3, 51.3], [14.8, 53.6]])) {
  throw new Error('GeoJSON bounds are not derived from all Brandenburg coordinates.');
}

const mobilePadding = context.brandenburgMapPadding({clientWidth: 320, clientHeight: 360});
const desktopPadding = context.brandenburgMapPadding({clientWidth: 1180, clientHeight: 500});
if (!(mobilePadding >= 8 && desktopPadding <= 24 && mobilePadding < desktopPadding)) {
  throw new Error('Overview padding must respond to the actual map size without creating excessive surroundings.');
}

if (!context.brandenburgPanBounds) {
  throw new Error('Responsive pan bounds must keep Brandenburg fully visible by using the fitted viewport instead of the narrow state rectangle.');
}

const wideOverviewBounds = [[8.5, 50.9], [17.6, 54.0]];
const lockedOverviewBounds = context.brandenburgPanBounds(bounds, wideOverviewBounds, true);
if (JSON.stringify(lockedOverviewBounds) !== JSON.stringify(wideOverviewBounds)) {
  throw new Error('At minimum zoom, the pan limit must use the complete height-fitted viewport so north and south Brandenburg stay visible.');
}

const zoomedViewportBounds = [[12.5, 52.1], [13.5, 52.7]];
const zoomedPanBounds = context.brandenburgPanBounds(bounds, zoomedViewportBounds, false);
const halfVisibleWidth = (zoomedViewportBounds[1][0] - zoomedViewportBounds[0][0]) / 2;
const halfVisibleHeight = (zoomedViewportBounds[1][1] - zoomedViewportBounds[0][1]) / 2;
if (Math.abs((zoomedPanBounds[0][0] + halfVisibleWidth) - bounds[0][0]) > 1e-9
  || Math.abs((zoomedPanBounds[1][0] - halfVisibleWidth) - bounds[1][0]) > 1e-9
  || Math.abs((zoomedPanBounds[0][1] + halfVisibleHeight) - bounds[0][1]) > 1e-9
  || Math.abs((zoomedPanBounds[1][1] - halfVisibleHeight) - bounds[1][1]) > 1e-9) {
  throw new Error('After zooming in, the permitted map center must remain inside Brandenburg instead of opening the rest of Germany.');
}

const calls = [];
const map = {
  zoom: 5,
  minZoom: 0,
  maxBounds: null,
  viewportBounds: [[10.8, 50.8], [15.3, 54.1]],
  getZoom() { return this.zoom; },
  getMinZoom() { return this.minZoom; },
  cameraForBounds(receivedBounds, options) {
    calls.push({type: 'camera', receivedBounds, options});
    return {center: {lng: 13.05, lat: 52.45}, zoom: options.padding === mobilePadding ? 6.2 : 6.7};
  },
  setMinZoom(zoom) { this.minZoom = zoom; calls.push({type: 'min', zoom}); },
  setMaxBounds(receivedBounds) { this.maxBounds = receivedBounds; calls.push({type: 'max-bounds', receivedBounds}); },
  getBounds() { return this.viewportBounds; },
  jumpTo(camera) {
    this.zoom = camera.zoom;
    this.viewportBounds = wideOverviewBounds;
    calls.push({type: 'jump', camera});
  },
};

const camera = context.applyBrandenburgZoomLimit(map, bounds, {clientWidth: 320, clientHeight: 360});
if (camera.zoom !== 6.2 || map.minZoom !== 6.2 || map.zoom !== 6.2) {
  throw new Error('MapLibre minZoom must use the fitted Brandenburg camera and clamp an overly wide view.');
}
if (JSON.stringify(map.maxBounds) !== JSON.stringify(wideOverviewBounds)) {
  throw new Error('MapLibre maxBounds must retain the full height-fitted overview instead of cropping Brandenburg to its narrow bounding rectangle.');
}
if (calls[0].receivedBounds !== bounds || calls[0].options.padding !== mobilePadding) {
  throw new Error('Camera calculation must use the real Brandenburg bounds and responsive padding.');
}

map.zoom = 8;
map.viewportBounds = zoomedViewportBounds;
calls.length = 0;
context.applyBrandenburgZoomLimit(map, bounds, {clientWidth: 1180, clientHeight: 500});
if (map.minZoom !== 6.7 || map.zoom !== 8 || calls.some(call => call.type === 'jump')) {
  throw new Error('Recalculation must preserve an intentionally zoomed-in map view.');
}
if (JSON.stringify(map.maxBounds) !== JSON.stringify(zoomedPanBounds)) {
  throw new Error('A zoomed-in map must allow normal panning while keeping its center inside Brandenburg.');
}

if (!source.includes('new ResizeObserver(')
  || !source.includes('.setMinZoom(')
  || !source.includes('.setMaxBounds(')
  || !source.includes("map.on('zoomstart'")
  || !source.includes("map.on('zoomend', updateBrandenburgPanLimit)")) {
  throw new Error('The production map must recalculate the shared MapLibre zoom and pan limits after size changes.');
}

console.log('PASS Brandenburg bounds define responsive MapLibre zoom and pan limits without limiting zoom-in');
