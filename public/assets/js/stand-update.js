(() => {
  'use strict';
  const form = document.querySelector('#stand-update-form');
  if (!form) return;
  const field = name => form.elements[name];
  const scopes = [...form.querySelectorAll('[data-update-scope]')];
  const sections = [...form.querySelectorAll('[data-update-section]')];
  const eggs = document.querySelector('#stand-update-eggs');
  const eggsVisitor = document.querySelector('#stand-update-eggs-visitor');
  const roles = [...form.querySelectorAll('[name="requester_role"]')];
  const existingEgg = form.dataset.currentEgg === '1';
  let map;
  let marker;

  const scopeEnabled = name => scopes.some(input => input.value === name && input.checked);
  const selectedRole = () => form.querySelector('[name="requester_role"]:checked')?.value || '';
  const syncSections = () => {
    sections.forEach(section => { section.hidden = !scopeEnabled(section.dataset.updateSection); });
    if (scopeEnabled('location')) initializeMap();
    syncEggs();
  };
  const syncEggs = () => {
    const eggSelected = Boolean(form.querySelector('[data-category-slug="eier"]:checked'));
    const details = `${field('exact_offer')?.value || ''} ${field('description')?.value || ''}`;
    const eggText = /\b(eier|hühnerei)/i.test(details);
    const required = (scopeEnabled('categories') && eggSelected && !existingEgg) || (scopeEnabled('details') && eggText);
    eggs.hidden = !required;
    eggsVisitor.hidden = selectedRole() !== 'visitor';
    const checkbox = field('egg_rules_confirmed');
    checkbox.disabled = selectedRole() === 'visitor';
    checkbox.required = required && selectedRole() === 'operator';
    if (selectedRole() === 'visitor') checkbox.checked = false;
  };
  const initializeMap = () => {
    if (map || !window.maplibregl) return;
    const element = document.querySelector('#stand-update-map');
    const latitude = Number(element.dataset.latitude) || 52.4;
    const longitude = Number(element.dataset.longitude) || 13.4;
    map = new maplibregl.Map({container: element, style: element.dataset.styleUrl, center: [longitude, latitude], zoom: 14});
    window.landStandLocalizeMap?.(map);
    map.addControl(new maplibregl.NavigationControl({showCompass: false}), 'top-right');
    marker = new maplibregl.Marker({draggable: true}).setLngLat([longitude, latitude]).addTo(map);
    const update = () => {
      const point = marker.getLngLat();
      field('latitude').value = Number(point.lat).toFixed(7);
      field('longitude').value = Number(point.lng).toFixed(7);
      field('location_confirmed').value = '0';
      document.querySelector('#update-location-confirmed').hidden = true;
    };
    marker.on('dragend', update);
    map.on('click', event => { marker.setLngLat(event.lngLat); update(); });
    setTimeout(() => map.resize(), 0);
  };
  document.querySelector('#confirm-update-location')?.addEventListener('click', () => {
    if (!marker) return;
    const point = marker.getLngLat();
    field('latitude').value = Number(point.lat).toFixed(7);
    field('longitude').value = Number(point.lng).toFixed(7);
    field('location_confirmed').value = '1';
    document.querySelector('#update-location-confirmed').hidden = false;
  });
  document.querySelector('#update-no-address')?.addEventListener('change', event => {
    for (const name of ['street', 'house_number']) {
      field(name).disabled = event.target.checked;
      if (event.target.checked) field(name).value = '';
    }
  });
  scopes.forEach(input => input.addEventListener('change', syncSections));
  roles.forEach(input => input.addEventListener('change', syncEggs));
  form.querySelectorAll('[data-category-slug], [name="exact_offer"], [name="description"]').forEach(input => input.addEventListener('input', syncEggs));
  document.querySelector('#update-no-address')?.dispatchEvent(new Event('change'));
  syncSections();
})();
