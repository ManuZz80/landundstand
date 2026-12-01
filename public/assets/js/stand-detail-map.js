(() => {
  'use strict';

  const openButton = document.querySelector('#stand-map-open');
  const closeButton = document.querySelector('#stand-map-close');
  const dialog = document.querySelector('#stand-map-dialog');
  const mapElement = document.querySelector('#stand-detail-map');
  if (!openButton || !closeButton || !dialog || !mapElement) return;

  let map = null;

  const initializeMap = () => {
    if (map || !window.maplibregl) return;
    const latitude = Number(mapElement.dataset.latitude);
    const longitude = Number(mapElement.dataset.longitude);
    if (!Number.isFinite(latitude) || !Number.isFinite(longitude)) return;

    map = new maplibregl.Map({
      container: mapElement,
      style: mapElement.dataset.styleUrl,
      center: [longitude, latitude],
      zoom: 15,
      attributionControl: false,
    });
    window.landStandLocalizeMap?.(map);
    map.addControl(new maplibregl.NavigationControl({showCompass: false}), 'top-right');
    map.addControl(new maplibregl.AttributionControl({compact: true}));
    new maplibregl.Marker({color: mapElement.dataset.closed === '1' ? '#a13232' : '#285743'})
      .setLngLat([longitude, latitude])
      .setPopup(new maplibregl.Popup({offset: 24}).setText(mapElement.dataset.standName || 'Verkaufsstand'))
      .addTo(map)
      .togglePopup();
  };

  openButton.addEventListener('click', () => {
    dialog.showModal();
    initializeMap();
    window.requestAnimationFrame(() => map?.resize());
  });
  closeButton.addEventListener('click', () => dialog.close());
  dialog.addEventListener('click', event => {
    if (event.target === dialog) dialog.close();
  });
})();
