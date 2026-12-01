(() => {
  'use strict';
  const form = document.querySelector('#search-form');
  if (!form) return;
  const ux = (category, action, name = '') => window.dispatchEvent(new CustomEvent('landstand:ux', {detail: {category, action, name}}));
  const list = document.querySelector('#stand-list');
  const count = document.querySelector('#result-count');
  const status = document.querySelector('#status-message');
  const mapElement = document.querySelector('#map');
  const resetMap = document.querySelector('#reset-map');
  const radiusLabel = document.querySelector('#search-radius-label');
  const searchInput = document.querySelector('#search-query');
  const standNameInput = document.querySelector('#search-stand-name');
  const categoryInput = document.querySelector('#search-category');
  const saleTypeInput = document.querySelector('#search-sale-type');
  const organicInput = document.querySelector('#search-organic');
  const latitudeInput = document.querySelector('#search-latitude');
  const longitudeInput = document.querySelector('#search-longitude');
  const placeIdInput = document.querySelector('#search-place-id');
  const placeSuggestions = document.querySelector('#place-suggestions');
  let placeSuggestionsByLabel = new Map();
  let autocompleteTimer = null;
  let map = null;
  let markers = [];
  let markerPopup = null;
  let currentData = [];
  let selectedStandId = null;
  let currentSearchArea = null;
  let lastMapInteractionAt = 0;
  let brandBounds = null;
  let brandOverviewCamera = null;
  let mapResizeFrame = 0;
  let mapResizeNeedsReframe = false;
  let mapResizeObserver = null;
  let mapViewportListenersInstalled = false;
  const brandCenter = [13.40, 52.40];
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const resultCardMinWidth = 320;
  let resultLayoutFrame = 0;
  const searchStateKey = 'landstand:search-state';
  const explicitSearchReturnKey = 'landstand:explicit-search-return';
  const currentSearchUrl = () => `${location.pathname}${location.search}`;
  const navigationType = performance.getEntriesByType('navigation')[0]?.type || 'navigate';
  const explicitSearchReturn = sessionStorage.getItem(explicitSearchReturnKey) === currentSearchUrl();
  sessionStorage.removeItem(explicitSearchReturnKey);
  let restoredState = null;
  let restorePending = false;
  if (organicInput) organicInput.checked = new URLSearchParams(location.search).get('organic') === 'yes';

  function restoreStandCardLayout() {
    const columns = [...list.querySelectorAll(':scope > .stand-card-column')];
    if (!columns.length) {
      list.classList.remove('is-masonry');
      return;
    }
    const cards = columns
      .flatMap(column => [...column.children])
      .sort((left, right) => Number(left.dataset.resultOrder) - Number(right.dataset.resultOrder));
    const trailing = [...list.children].filter(child => !child.classList.contains('stand-card-column'));
    list.replaceChildren(...cards, ...trailing);
    list.classList.remove('is-masonry');
  }

  function arrangeStandCardLayout() {
    restoreStandCardLayout();
    const cards = [...list.children].filter(child => child.classList.contains('stand-card'));
    const initialSample = list.classList.contains('is-initial-sample');
    cards.forEach((card, index) => {
      card.dataset.resultOrder = String(index);
      card.classList.toggle('is-initially-hidden', initialSample && index >= 3);
    });
    const listStyle = window.getComputedStyle(list);
    const columnGap = Number.parseFloat(listStyle.columnGap || listStyle.gap) || 12;
    const columnCount = Math.max(1, Math.min(3, Math.floor((list.clientWidth + columnGap) / (resultCardMinWidth + columnGap))));
    if (columnCount < 2 || cards.length < 2) return;
    const columns = Array.from({ length: columnCount }, () => document.createElement('div'));
    columns.forEach(column => {
      column.className = 'stand-card-column';
      column.setAttribute('role', 'presentation');
    });
    cards.forEach((card, index) => columns[index % columnCount].append(card));
    const trailing = [...list.children].filter(child => !child.classList.contains('stand-card'));
    list.replaceChildren(...columns, ...trailing);
    list.classList.add('is-masonry');
  }
  try {
    const saved = JSON.parse(sessionStorage.getItem(searchStateKey) || 'null');
    if (saved && saved.url === currentSearchUrl() && saved.restorePending === true && (navigationType === 'back_forward' || explicitSearchReturn)) {
      restoredState = saved;
    } else if (saved && saved.url === currentSearchUrl()) {
      sessionStorage.removeItem(searchStateKey);
    }
  } catch (_) {
    sessionStorage.removeItem(searchStateKey);
  }

  /* Brandenburg viewport limit */
  function geographicBoundsFromGeoJson(data) {
    let west = Infinity;
    let south = Infinity;
    let east = -Infinity;
    let north = -Infinity;
    const visit = value => {
      if (!Array.isArray(value)) return;
      if (value.length >= 2 && Number.isFinite(value[0]) && Number.isFinite(value[1])) {
        west = Math.min(west, value[0]);
        south = Math.min(south, value[1]);
        east = Math.max(east, value[0]);
        north = Math.max(north, value[1]);
        return;
      }
      value.forEach(visit);
    };
    const features = data?.type === 'FeatureCollection' ? data.features : [data];
    features?.forEach(feature => visit(feature?.geometry?.coordinates || feature?.coordinates));
    return [west, south, east, north].every(Number.isFinite) ? [[west, south], [east, north]] : null;
  }

  function brandenburgMapPadding(element) {
    const shortestSide = Math.min(Number(element?.clientWidth) || 0, Number(element?.clientHeight) || 0);
    return Math.round(Math.max(8, Math.min(24, shortestSide * 0.035)));
  }

  function mapBoundsArray(value) {
    if (Array.isArray(value) && value.length === 2) return value;
    if (!value || typeof value.getWest !== 'function') return null;
    const normalized = [[value.getWest(), value.getSouth()], [value.getEast(), value.getNorth()]];
    return normalized.flat().every(Number.isFinite) ? normalized : null;
  }

  function brandenburgPanBounds(bounds, viewportBounds, lockOverview = false) {
    const normalizedViewport = mapBoundsArray(viewportBounds);
    if (!bounds || !normalizedViewport) return bounds;
    if (lockOverview) return normalizedViewport;
    const halfVisibleWidth = Math.abs(normalizedViewport[1][0] - normalizedViewport[0][0]) / 2;
    const halfVisibleHeight = Math.abs(normalizedViewport[1][1] - normalizedViewport[0][1]) / 2;
    return [
      [bounds[0][0] - halfVisibleWidth, bounds[0][1] - halfVisibleHeight],
      [bounds[1][0] + halfVisibleWidth, bounds[1][1] + halfVisibleHeight],
    ];
  }

  function applyBrandenburgPanLimit(mapInstance, bounds, lockOverview = false) {
    const panBounds = brandenburgPanBounds(bounds, mapInstance.getBounds(), lockOverview);
    mapInstance.setMaxBounds(panBounds);
    return panBounds;
  }

  function applyBrandenburgZoomLimit(mapInstance, bounds, element, forceOverview = false) {
    if (!mapInstance || !bounds || !element?.clientWidth || !element?.clientHeight) return null;
    const camera = mapInstance.cameraForBounds(bounds, {padding: brandenburgMapPadding(element)});
    if (!camera || !Number.isFinite(camera.zoom)) return null;
    const currentZoom = mapInstance.getZoom();
    const previousMinZoom = mapInstance.getMinZoom();
    const wasAtMinimum = previousMinZoom > 0 && currentZoom <= previousMinZoom + 0.02;
    const needsClamp = currentZoom < camera.zoom;
    mapInstance.setMaxBounds(null);
    mapInstance.setMinZoom(camera.zoom);
    if (forceOverview || wasAtMinimum || needsClamp) mapInstance.jumpTo({center: camera.center, zoom: camera.zoom});
    applyBrandenburgPanLimit(mapInstance, bounds, forceOverview || wasAtMinimum || needsClamp || mapInstance.getZoom() <= camera.zoom + 0.02);
    return camera;
  }
  /* End Brandenburg viewport limit */

  function updateBrandenburgZoomLimit(forceOverview = false) {
    if (!map || !brandBounds) return null;
    brandOverviewCamera = applyBrandenburgZoomLimit(map, brandBounds, mapElement, forceOverview);
    return brandOverviewCamera;
  }

  function updateBrandenburgPanLimit() {
    if (!map || !brandBounds) return null;
    return applyBrandenburgPanLimit(map, brandBounds, map.getZoom() <= map.getMinZoom() + 0.02);
  }

  function showBrandenburgOverview() {
    if (!map || !brandBounds) {
      map?.flyTo({center: brandCenter, zoom: 6.7, ...(reduceMotion ? {duration: 0} : {})});
      return;
    }
    const camera = map.cameraForBounds(brandBounds, {padding: brandenburgMapPadding(mapElement)});
    if (!camera || !Number.isFinite(camera.zoom)) return;
    brandOverviewCamera = camera;
    map.setMaxBounds(null);
    map.setMinZoom(camera.zoom);
    map.easeTo({center: camera.center, zoom: camera.zoom, duration: reduceMotion ? 0 : 600});
  }

  function scheduleMapResize(reframe = false) {
    if (!map) return;
    mapResizeNeedsReframe = mapResizeNeedsReframe || reframe;
    window.cancelAnimationFrame(mapResizeFrame);
    mapResizeFrame = window.requestAnimationFrame(() => {
      const shouldReframe = mapResizeNeedsReframe;
      mapResizeNeedsReframe = false;
      map.resize();
      if (!shouldReframe || !brandBounds) return;
      map.setMaxBounds(null);
      updateBrandenburgZoomLimit();
    });
  }

  function observeMapSize() {
    if (!map) return;
    if (!mapResizeObserver && 'ResizeObserver' in window) {
      let previousWidth = mapElement.clientWidth;
      let previousHeight = mapElement.clientHeight;
      mapResizeObserver = new ResizeObserver(() => {
        const width = mapElement.clientWidth;
        const height = mapElement.clientHeight;
        if (!width || !height || (width === previousWidth && height === previousHeight)) return;
        previousWidth = width;
        previousHeight = height;
        scheduleMapResize(true);
      });
      mapResizeObserver.observe(mapElement);
    }
    if (!mapViewportListenersInstalled) {
      const syncMapViewport = () => scheduleMapResize();
      window.addEventListener('resize', syncMapViewport);
      window.addEventListener('orientationchange', syncMapViewport);
      window.visualViewport?.addEventListener('resize', syncMapViewport);
      window.addEventListener('load', syncMapViewport, {once: true});
      mapViewportListenersInstalled = true;
    }
    scheduleMapResize();
    window.setTimeout(() => scheduleMapResize(), 250);
  }

  const escapeHtml = (value) => String(value ?? '').replace(/[&<>'"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[c]));
  const ratingMarkup = (item) => {
    const count = Number(item.review_count || 0);
    const average = Number(item.average_rating);
    if (count < 1 || !Number.isFinite(average)) return '';
    const score = average.toLocaleString('de-DE', {minimumFractionDigits: 1, maximumFractionDigits: 1});
    const roundedToHalf = Math.round(Math.max(0, Math.min(5, average)) * 2) / 2;
    const ratingPercent = roundedToHalf * 20;
    return `<p class="stand-card-rating" aria-label="Gesamtbewertung ${score} von 5 Sternen aus ${count} Bewertungen"><span class="rating-stars-visual" style="--rating-percent:${ratingPercent}%" aria-hidden="true"><span class="rating-stars-empty">★★★★★</span><span class="rating-stars-fill">★★★★★</span></span><small>${score} (${count})</small></p>`;
  };

  function saveSearchState() {
    const state = {url: currentSearchUrl(), scrollY: window.scrollY, listScrollTop: list.scrollTop, restorePending};
    if (map) {
      const center = map.getCenter();
      state.map = {center: [center.lng, center.lat], zoom: map.getZoom()};
    }
    try { sessionStorage.setItem(searchStateKey, JSON.stringify(state)); } catch (_) {}
  }

  function restoreSearchPosition() {
    if (!restoredState) return;
    const scrollY = Number(restoredState.scrollY);
    const listScrollTop = Number(restoredState.listScrollTop);
    window.requestAnimationFrame(() => window.requestAnimationFrame(() => {
      if (Number.isFinite(listScrollTop) && listScrollTop >= 0) list.scrollTop = listScrollTop;
      if (Number.isFinite(scrollY) && scrollY >= 0) window.scrollTo({top: scrollY, left: 0, behavior: 'auto'});
      restorePending = false;
      sessionStorage.removeItem(searchStateKey);
    }));
  }

  function standDetailUrl(slug) {
    const returnUrl = currentSearchUrl();
    return `/stand/${encodeURIComponent(slug)}?return=${encodeURIComponent(returnUrl)}`;
  }

  function setStatus(message, kind = 'info') {
    status.textContent = message;
    status.className = `status-message ${kind}`;
    status.hidden = !message;
  }

  function buildSearchArea(origin, radiusKm) {
    const longitude = Number(origin?.longitude);
    const latitude = Number(origin?.latitude);
    const radius = Number(radiusKm);
    if (!Number.isFinite(longitude) || !Number.isFinite(latitude) || !Number.isFinite(radius) || radius <= 0) return null;
    const earthRadiusKm = 6371.0088;
    const radians = Math.PI / 180;
    const latitudeRadians = latitude * radians;
    const longitudeRadians = longitude * radians;
    const angularDistance = radius / earthRadiusKm;
    const coordinates = [];
    let west = longitude;
    let east = longitude;
    let south = latitude;
    let north = latitude;
    for (let index = 0; index <= 128; index++) {
      const bearing = index / 128 * Math.PI * 2;
      const targetLatitude = Math.asin(Math.sin(latitudeRadians) * Math.cos(angularDistance) + Math.cos(latitudeRadians) * Math.sin(angularDistance) * Math.cos(bearing));
      const targetLongitude = longitudeRadians + Math.atan2(Math.sin(bearing) * Math.sin(angularDistance) * Math.cos(latitudeRadians), Math.cos(angularDistance) - Math.sin(latitudeRadians) * Math.sin(targetLatitude));
      const point = [targetLongitude / radians, targetLatitude / radians];
      coordinates.push(point);
      west = Math.min(west, point[0]);
      east = Math.max(east, point[0]);
      south = Math.min(south, point[1]);
      north = Math.max(north, point[1]);
    }
    return {
      data: {type: 'FeatureCollection', features: [
        {type: 'Feature', properties: {kind: 'radius', radius_km: radius}, geometry: {type: 'Polygon', coordinates: [coordinates]}},
        {type: 'Feature', properties: {kind: 'origin'}, geometry: {type: 'Point', coordinates: [longitude, latitude]}}
      ]},
      origin: {longitude, latitude},
      bounds: [[west, south], [east, north]],
      pendingFit: false
    };
  }

  function fitSearchArea() {
    if (!map || !currentSearchArea) return false;
    const expectedOrigin = currentSearchArea.origin;
    const reportFocus = () => {
      const center = map.getCenter();
      if (Math.abs(center.lng - expectedOrigin.longitude) > 0.01 || Math.abs(center.lat - expectedOrigin.latitude) > 0.01) return;
      map.off('moveend', reportFocus);
      window.dispatchEvent(new CustomEvent('landstand:map-focus', {detail: {longitude: center.lng, latitude: center.lat, zoom: map.getZoom()}}));
    };
    map.on('moveend', reportFocus);
    map.fitBounds(currentSearchArea.bounds, {padding: mapElement.clientWidth < 640 ? 28 : 48, maxZoom: 12, duration: reduceMotion ? 0 : 800});
    currentSearchArea.pendingFit = false;
    return true;
  }

  function setSearchArea(origin, radiusKm, autoFit) {
    currentSearchArea = buildSearchArea(origin, radiusKm);
    if (!currentSearchArea) return;
    if (radiusLabel) {
      radiusLabel.querySelector('strong').textContent = `${Number(radiusKm).toLocaleString('de-DE')} km`;
      radiusLabel.hidden = false;
    }
    currentSearchArea.pendingFit = autoFit;
    const source = map?.getSource('search-radius');
    if (!source) return;
    source.setData(currentSearchArea.data);
    if (autoFit) fitSearchArea();
  }

  function clearSearchArea() {
    currentSearchArea = null;
    if (radiusLabel) radiusLabel.hidden = true;
    map?.getSource('search-radius')?.setData({type: 'FeatureCollection', features: []});
  }

  function enableMap() {
    if (!window.maplibregl) {
      ux('UX.Map', 'init_failed', 'map');
      setStatus('Die Karte ist gerade nicht verfügbar. Du kannst die Verkaufsstände weiterhin in der Liste ansehen.', 'error');
      return;
    }
    mapElement.hidden = false;
    resetMap.hidden = false;
    const restoredMap = restoredState?.map;
    map = new maplibregl.Map({container: 'map', style: mapElement.dataset.styleUrl, center: restoredMap?.center || brandCenter, zoom: restoredMap?.zoom || 6.7, attributionControl: false});
    window.landStandLocalizeMap?.(map);
    map.addControl(new maplibregl.NavigationControl({showCompass: false}), 'top-right');
    map.addControl(new maplibregl.AttributionControl({compact: true, customAttribution: '<a href="https://www.bkg.bund.de" target="_blank" rel="noopener">Grenze © BKG 2025</a> · <a href="https://www.govdata.de/dl-de/by-2-0" target="_blank" rel="noopener">dl-de/by-2-0</a>'}));
    observeMapSize();
    map.on('load', async () => {
      scheduleMapResize();
      map.addSource('search-radius', {type: 'geojson', data: {type: 'FeatureCollection', features: []}});
      map.addLayer({id: 'search-radius-fill', type: 'fill', source: 'search-radius', filter: ['==', ['get', 'kind'], 'radius'], paint: {'fill-color': '#D96F4A', 'fill-opacity': 0.18}});
      map.addLayer({id: 'search-radius-outline', type: 'line', source: 'search-radius', filter: ['==', ['get', 'kind'], 'radius'], paint: {'line-color': '#C65735', 'line-width': 3, 'line-opacity': 1}});
      map.addLayer({id: 'search-origin-point', type: 'circle', source: 'search-radius', filter: ['==', ['get', 'kind'], 'origin'], paint: {'circle-radius': 5, 'circle-color': '#C65735', 'circle-stroke-color': '#FFFFFF', 'circle-stroke-width': 2}});
      if (currentSearchArea) {
        map.getSource('search-radius').setData(currentSearchArea.data);
        if (currentSearchArea.pendingFit) fitSearchArea();
      }
      try {
        const response = await fetch('/assets/data/brandenburg-boundary.geojson');
        if (!response.ok) throw new Error('Grenzdaten nicht verfügbar.');
        const boundaryData = await response.json();
        brandBounds = geographicBoundsFromGeoJson(boundaryData);
        if (!brandBounds) throw new Error('Grenzdaten enthalten keine gültige Ausdehnung.');
        map.addSource('brandenburg-boundary', {type: 'geojson', data: boundaryData});
        map.addLayer({id: 'brandenburg-area', type: 'fill', source: 'brandenburg-boundary', paint: {'fill-color': '#2E7D32', 'fill-opacity': 0.055}});
        map.addLayer({id: 'brandenburg-outline', type: 'line', source: 'brandenburg-boundary', paint: {'line-color': '#D96F4A', 'line-width': ['interpolate', ['linear'], ['zoom'], 5, 2, 10, 4], 'line-opacity': 0.95}});
        const initialParams = new URLSearchParams(location.search);
        const hasInitialMapFocus = ['saisonprodukt', 'q', 'place_id', 'radius', 'sale_type', 'organic', 'lat', 'lon'].some(key => initialParams.has(key));
        updateBrandenburgZoomLimit(!restoredMap && !hasInitialMapFocus && !currentSearchArea);
      } catch (error) {
        console.warn('Brandenburg-Grenze konnte nicht dargestellt werden.', error);
      }
      updateMarkers();
    });
    map.on('moveend', event => {
      saveSearchState();
      if (!event.originalEvent) return;
      const now = Date.now();
      if (now - lastMapInteractionAt < 15000) return;
      lastMapInteractionAt = now;
      ux('UX.Map', 'interaction', 'map');
    });
    map.on('zoomstart', () => {
      if (brandBounds) map.setMaxBounds(null);
    });
    map.on('zoomend', updateBrandenburgPanLimit);
    map.on('error', () => {
      ux('UX.Problem', 'feature_init_failed', 'map');
      setStatus('Die Karte ist gerade nicht verfügbar. Du kannst die Verkaufsstände weiterhin in der Liste ansehen.', 'error');
    });
  }

  function render(items, showInitialSample = false) {
    currentData = items;
    selectedStandId = null;
    const initialSampleActive = showInitialSample && items.length > 3;
    list.classList.toggle('is-initial-sample', initialSampleActive);
    count.textContent = `${items.length} ${items.length === 1 ? 'Verkaufsstand' : 'Verkaufsstände'} gefunden`;
    if (!items.length) {
      list.innerHTML = '<div class="empty-state"><strong>Hier sind noch keine passenden Verkaufsstände eingetragen.</strong><p>Versuch es mit einem größeren Umkreis oder einem anderen Standorttyp. Du kennst einen Stand?</p><a href="/stand-melden">Dann kannst du ihn kostenlos melden.</a></div>';
    } else {
      list.innerHTML = items.map(item => `<article class="stand-card${item.primary_photo_id ? ' has-image' : ''}" role="listitem" data-id="${escapeHtml(item.public_id)}"><div class="stand-card-layout"><div class="stand-card-body">
        <div class="stand-card-top"><div><div class="stand-name-row"><h3><a data-stand-link href="${standDetailUrl(item.slug)}">${escapeHtml(item.name)}</a></h3><button hidden type="button" class="favorite-toggle" data-favorite="${escapeHtml(item.public_id)}" aria-label="Lieblingsstand merken: ${escapeHtml(item.name)}" aria-pressed="false">♡</button></div><p class="categories">${item.categories.map(escapeHtml).join(' · ')}</p></div><div class="stand-card-top-aside">${item.distance_km !== null ? `<strong class="distance">${escapeHtml(item.distance_km)} km</strong>` : ''}${!item.primary_photo_id ? ratingMarkup(item) : ''}</div></div>
        <p class="stand-location">${escapeHtml(item.postal_code || '')} ${escapeHtml(item.locality)}</p>
        <div class="chips">${item.freshly_restocked ? '<span class="restock-chip">Frisch aufgefüllt</span>' : ''}${item.verified ? '<span class="verified-chip">✓ Land &amp; Stand – verifiziert</span>' : ''}${item.organic_declared ? '<span class="organic-chip">Bio-Zertifizierung angegeben</span>' : ''}${item.sale_type === 'mobile' ? '<span>Verkaufswagen</span>' : ''}${item.sale_type === 'market' ? '<span>Markthändler</span>' : ''}${item.sale_type === 'farm_shop' ? '<span>Hofladen</span>' : ''}${item.provider_type ? `<span>${escapeHtml(item.provider_type)}</span>` : ''}${item.self_service ? '<span>Selbstbedienung</span>' : ''}${item.trust_box ? '<span>Vertrauenskasse</span>' : ''}</div>
        ${item.closed ? '<div class="stand-status-actions"><span class="closure-warning">'+escapeHtml(item.operation_label)+'</span></div>' : ''}${item.award_label ? '<div class="discovery-actions"><a class="activity-badge" href="/stand-des-monats">'+escapeHtml(item.award_label)+'</a></div>' : ''}
        </div>${item.primary_photo_id ? `<div class="stand-card-media"><a class="stand-card-thumb" data-stand-link href="${standDetailUrl(item.slug)}" aria-label="Details zu ${escapeHtml(item.name)} ansehen"><img src="/media/stand-photo/${encodeURIComponent(item.primary_photo_id)}/thumbnail.webp?v=${encodeURIComponent(item.primary_photo_cache_key || '1')}" alt="Hauptbild von ${escapeHtml(item.name)}" width="208" height="176" loading="lazy" decoding="async"></a>${ratingMarkup(item)}</div>` : ''}<div class="stand-card-actions"><a class="tour-stop-link" href="/routenplaner?stand=${encodeURIComponent(item.public_id)}">Route zu diesem Stand</a><span aria-hidden="true">·</span><a class="card-link" data-stand-link href="${standDetailUrl(item.slug)}">Details ansehen <span aria-hidden="true">→</span></a></div></div></article>`).join('') + (initialSampleActive ? '<p class="initial-sample-note">Das ist eine kleine Vorschau. Weitere Verkaufsstände findest du über die Suche.</p>' : '');
    }
    arrangeStandCardLayout();
    updateMarkers();
    window.dispatchEvent(new CustomEvent('landstand:results', {detail: {count: items.length}}));
    if (showInitialSample) ux('UX.Search', 'results_auto_shown', 'stand_list');
  }

  async function load(params = new URLSearchParams(location.search)) {
    setStatus('');
    count.textContent = 'Wird geladen …';
    try {
      const response = await fetch(`/api/stands?${params.toString()}`, {headers: {'Accept': 'application/json'}});
      const payload = await response.json();
      if (!response.ok) throw new Error(payload.error || 'Die Suche ist momentan nicht möglich.');
      const searchKeys = ['saisonprodukt', 'q', 'place_id', 'stand_name', 'category', 'radius', 'sale_type', 'organic', 'lat', 'lon'];
      const activeSearch = searchKeys.some(key => params.has(key));
      render(payload.data, !activeSearch);
      if (activeSearch && payload.data.length === 0) ux('UX.Search', 'zero_results', 'search_filters');
      restoreSearchPosition();
      const radius = Number(params.get('radius') || document.querySelector('#search-radius').value || 20);
      if (payload.search_origin) setSearchArea(payload.search_origin, radius, !restoredState?.map);
      else clearSearchArea();
    } catch (error) {
      ux('UX.Problem', 'action_failed', 'search_api');
      render([]);
      clearSearchArea();
      setStatus(error.message, 'error');
    }
  }

  function syncUrl(params) {
    const target = `${location.pathname}${params.toString() ? '?' + params.toString() : ''}`;
    history.replaceState({}, '', target);
  }

  function applyPlaceSuggestion(place) {
    placeIdInput.value = place?.official_place_id || '';
    latitudeInput.value = place?.official_place_id ? '' : String(place?.latitude ?? '');
    longitudeInput.value = place?.official_place_id ? '' : String(place?.longitude ?? '');
  }

  searchInput.addEventListener('input', () => {
    placeIdInput.value = '';
    latitudeInput.value = '';
    longitudeInput.value = '';
    const selectedPlace = placeSuggestionsByLabel.get(searchInput.value);
    if (selectedPlace) applyPlaceSuggestion(selectedPlace);
    window.clearTimeout(autocompleteTimer);
    if (selectedPlace || searchInput.value.trim().length < 2) return;
    autocompleteTimer = window.setTimeout(async () => {
      try {
        const response = await fetch(`/api/places?q=${encodeURIComponent(searchInput.value.trim())}`, {headers: {'Accept': 'application/json'}});
        if (!response.ok) return;
        const payload = await response.json();
        placeSuggestionsByLabel = new Map(payload.data.map(place => [place.label, place]));
        placeSuggestions.innerHTML = payload.data.map(place => `<option value="${escapeHtml(place.label)}"></option>`).join('');
      } catch (_) {}
    }, 180);
  });

  form.addEventListener('submit', event => {
    event.preventDefault();
    const params = new URLSearchParams(new FormData(form));
    const season = new URLSearchParams(location.search).get('saisonprodukt');
    if (season) params.set('saisonprodukt',season);
    [...params].forEach(([key, value]) => { if (!value) params.delete(key); });
    ux('UX.Search', 'search_started', 'main_search');
    ux('UX.Visibility', 'element_clicked', 'main_search');
    if (params.has('radius')) ux('UX.Search', 'filter_used', 'radius_filter');
    if (params.has('category')) ux('UX.Search', 'filter_used', 'product_filter');
    if (params.has('sale_type')) ux('UX.Search', 'filter_used', 'sale_type_filter');
    if (params.has('organic')) ux('UX.Search', 'filter_used', 'organic');
    restoredState = null;
    restorePending = false;
    syncUrl(params);
    load(params);
  });

  document.querySelector('#reset-search').addEventListener('click', () => {
    restoredState = null;
    restorePending = false;
    clearSearchArea();
    document.querySelector('#season-filter')?.remove();
    form.reset(); syncUrl(new URLSearchParams()); load(new URLSearchParams());
    showBrandenburgOverview();
  });

  document.querySelector('#use-location').addEventListener('click', () => {
    if (!navigator.geolocation) return setStatus('Standortbestimmung wird von diesem Gerät nicht unterstützt.', 'error');
    setStatus('Dein Standort wird bestimmt und die passenden Verkaufsstände werden gesucht.');
    navigator.geolocation.getCurrentPosition(position => {
      restoredState = null;
      restorePending = false;
      searchInput.value = '';
      placeIdInput.value = '';
      latitudeInput.value = String(position.coords.latitude);
      longitudeInput.value = String(position.coords.longitude);
      const params = new URLSearchParams({lat: position.coords.latitude, lon: position.coords.longitude, radius: document.querySelector('#search-radius').value});
      const season = new URLSearchParams(location.search).get('saisonprodukt');
      if (season) params.set('saisonprodukt',season);
      if (categoryInput?.value) params.set('category', categoryInput.value);
      if (saleTypeInput?.value) params.set('sale_type', saleTypeInput.value);
      if (organicInput?.checked) params.set('organic', 'yes');
      if (standNameInput?.value.trim()) params.set('stand_name', standNameInput.value.trim());
      ux('UX.Search', 'search_started', 'main_search');
      syncUrl(params); load(params);
    }, () => setStatus('Der Standort konnte nicht bestimmt werden. Die Suche ist weiterhin ohne Freigabe möglich.', 'error'), {timeout: 10000, maximumAge: 300000});
  });

  function updateMarkers() {
    if (!map) return;
    markers.forEach(marker => marker.remove()); markers = [];
    markerPopup?.remove(); markerPopup = null;
    const groups = window.LandStandMarkers.groups(currentData);
    groups.forEach(group => {
      const node = document.createElement('button');
      node.className = `map-marker${group.entries.length > 1 ? ' map-marker-group' : ''}`;
      node.type = 'button';node.dataset.uxVisible = 'map_marker';
      node.textContent = group.label;
      node.title = group.entries.length > 1 ? `${group.entries.length} Verkaufsstellen an diesem Ort` : `${group.entries[0].item.name} · ${group.entries[0].point.label || 'Standort'}`;
      node.dataset.operation = group.operation;
      node.title += ' · ' + ({regular:'Regulärer Betrieb',closed:'Zeitweise geschlossen',mixed:'Unterschiedlicher Standstatus'}[node.dataset.operation]);
      node.setAttribute('aria-label', node.title);
      node.dataset.id = group.entries.map(entry => entry.item.public_id).join(' ');
      node.addEventListener('click', event => {
        event.stopPropagation();
        ux('UX.Map', 'marker_opened', 'map_marker');
        ux('UX.Visibility', 'element_clicked', 'map_marker');
        if (group.entries.length === 1) {
          selectStandFromMap(group.entries[0].item.public_id);
          return;
        }
        const content = document.createElement('div');
        content.className = 'map-location-group';
        const heading = document.createElement('strong');
        heading.textContent = 'Verkaufsstellen an diesem Ort';
        content.appendChild(heading);
        group.entries.forEach(({item, point}) => {
          const button = document.createElement('button');
          button.type = 'button';
          button.className = 'map-location-group-item';
          button.textContent = `${item.name} · ${point.label || item.locality}${item.organic_declared ? ' · Bio-Zertifizierung angegeben' : ''}`;
          button.addEventListener('click', () => { selectStandFromMap(item.public_id); markerPopup?.remove(); });
          content.appendChild(button);
        });
        markerPopup?.remove();
        markerPopup = new maplibregl.Popup({offset: 18}).setLngLat([group.longitude, group.latitude]).setDOMContent(content).addTo(map);
      });
      markers.push(new maplibregl.Marker({element: node}).setLngLat([group.longitude, group.latitude]).addTo(map));
    });

    window.dispatchEvent(new CustomEvent('landstand:markers-rendered'));
  }

  function placeSelectedCard(list, card) {
    restoreStandCardLayout();
    list.prepend(card);
    arrangeStandCardLayout();
    list.scrollTop = 0;
    card.setAttribute('tabindex', '-1');
    window.requestAnimationFrame(() => {
      const headerHeight = document.querySelector('.site-header')?.getBoundingClientRect().height || 0;
      const top = Math.max(0, window.scrollY + card.getBoundingClientRect().top - headerHeight - 12);
      window.scrollTo({top, behavior: reduceMotion ? 'auto' : 'smooth'});
      card.focus({preventScroll: true});
    });
    return 'first-result';
  }

  function selectStandFromMap(publicId) {
    selectedStandId = publicId;
    document.querySelectorAll('.stand-card.is-map-selected').forEach(card => {
      card.classList.remove('is-map-selected');
      card.removeAttribute('aria-current');
      card.querySelector('.map-selection-label')?.remove();
    });
    document.querySelectorAll('.map-marker.is-selected').forEach(marker => marker.classList.remove('is-selected'));
    const card = list.querySelector(`.stand-card[data-id="${CSS.escape(selectedStandId)}"]`);
    const standMarkers = [...mapElement.querySelectorAll('.map-marker')].filter(marker => marker.dataset.id?.split(' ').includes(selectedStandId));
    if (!card) return;
    card.classList.add('is-map-selected');
    card.setAttribute('aria-current', 'true');
    const label = document.createElement('span');
    label.className = 'map-selection-label';
    label.textContent = 'Auf der Karte ausgewählt';
    card.prepend(label);
    standMarkers.forEach(marker => marker.classList.add('is-selected'));
    placeSelectedCard(list, card);
  }

  resetMap.addEventListener('click', () => {
    ux('UX.Map', 'interaction', 'map');
    if (!fitSearchArea()) showBrandenburgOverview();
  });
  list.addEventListener('click', event => {
    if (event.target.closest('[data-stand-link]')) {
      ux('UX.Search', 'result_opened', 'stand_list');
      ux('UX.Visibility', 'element_clicked', 'stand_list');
      restorePending = true;
      saveSearchState();
    }
  });
  window.addEventListener('pagehide', saveSearchState);
  window.addEventListener('pageshow', event => { if (event.persisted) restoreSearchPosition(); });
  if ('ResizeObserver' in window) {
    const resultLayoutObserver = new ResizeObserver(() => {
      window.cancelAnimationFrame(resultLayoutFrame);
      resultLayoutFrame = window.requestAnimationFrame(arrangeStandCardLayout);
    });
    resultLayoutObserver.observe(list);
  } else {
    window.addEventListener('resize', arrangeStandCardLayout);
  }

  const initial = new URLSearchParams(location.search);
  let removedLegacyFilter = false;
  ['keyword'].forEach(key => { if (initial.has(key)) { initial.delete(key); removedLegacyFilter = true; } });
  ['q','stand_name','category','radius','sale_type','lat','lon'].forEach(key => { const control = form.elements[key]; if (control && initial.has(key)) control.value = initial.get(key); });
  if (removedLegacyFilter) syncUrl(initial);
  arrangeStandCardLayout();
  enableMap();
  load(initial);
})();

