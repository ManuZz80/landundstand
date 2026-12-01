(() => {
  'use strict';
  const mapElement = document.querySelector('#product-map');
  const dataElement = document.querySelector('#product-map-data');
  if (!mapElement || !dataElement || !window.maplibregl) return;
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  let stands = [];
  try { stands = JSON.parse(dataElement.textContent || '[]'); } catch (_) { return; }
  const points = [];
  stands.forEach(stand => (Array.isArray(stand.map_points) ? stand.map_points : []).forEach(point => {
    const latitude = Number(point.latitude);
    const longitude = Number(point.longitude);
    if (Number.isFinite(latitude) && Number.isFinite(longitude)) points.push({stand, point, latitude, longitude});
  }));
  if (!points.length) return;

  const map = new maplibregl.Map({container: mapElement, style: mapElement.dataset.styleUrl, center: [13.4, 52.4], zoom: 6.7, attributionControl: false});
  window.landStandLocalizeMap?.(map);
  map.addControl(new maplibregl.NavigationControl({showCompass: false}), 'top-right');
  map.addControl(new maplibregl.AttributionControl({compact: true, customAttribution: '<a href="https://www.bkg.bund.de" target="_blank" rel="noopener">Grenze © BKG 2025</a> · <a href="https://www.govdata.de/dl-de/by-2-0" target="_blank" rel="noopener">dl-de/by-2-0</a>'}));

  map.on('load', () => {
    const bounds = new maplibregl.LngLatBounds();
    const groups = new Map();
    points.forEach(entry => {
      bounds.extend([entry.longitude, entry.latitude]);
      const key = `${entry.latitude.toFixed(5)}:${entry.longitude.toFixed(5)}`;
      if (!groups.has(key)) groups.set(key, []);
      groups.get(key).push(entry);
    });
    groups.forEach(entries => {
      const first = entries[0];
      const marker = document.createElement('button');
      marker.type = 'button';
      marker.className = `map-marker${entries.length > 1 ? ' map-marker-group' : ''}`;
      marker.textContent = entries.length > 1 ? String(entries.length) : '●';
      const closed=entries.filter(entry=>entry.stand.closed).length;
      marker.dataset.operation=!closed?'regular':closed===entries.length?'closed':'mixed';
      marker.title = entries.length > 1 ? `${entries.length} Verkaufsstellen an diesem Ort` : `${first.stand.name} · ${first.point.label || first.stand.locality}`;
      marker.title += ' · ' + ({regular:'Regulärer Betrieb',closed:'Zeitweise geschlossen',mixed:'Unterschiedlicher Standstatus'}[marker.dataset.operation]);
      marker.setAttribute('aria-label', marker.title);
      marker.addEventListener('click', () => {
        const card = document.querySelector(`.stand-card[data-id="${CSS.escape(first.stand.public_id)}"]`);
        document.querySelectorAll('.stand-card.is-map-selected').forEach(item => item.classList.remove('is-map-selected'));
        if (card) { card.classList.add('is-map-selected'); card.scrollIntoView({behavior: reduceMotion ? 'auto' : 'smooth', block: 'center'}); }
      });
      new maplibregl.Marker({element: marker}).setLngLat([first.longitude, first.latitude]).addTo(map);
    });
    if (points.length === 1) map.flyTo({center: [points[0].longitude, points[0].latitude], zoom: 11, ...(reduceMotion ? {duration: 0} : {})});
    else map.fitBounds(bounds, {padding: mapElement.clientWidth < 640 ? 28 : 48, maxZoom: 11, duration: 0});
  });
})();
