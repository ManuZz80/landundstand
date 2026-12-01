(() => {
  'use strict';
  const form = document.querySelector('#submission-form');
  const mapElement = document.querySelector('#submission-map');
  if (!form || !mapElement) return;
  const ux = (action, name = '') => window.dispatchEvent(new CustomEvent('landstand:ux', {detail: {category: 'UX.Submission', action, name}}));
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const scrollBehavior = reduceMotion ? 'auto' : 'smooth';
  const field = name => form.elements[name];
  const mapWrap = document.querySelector('#submission-map-wrap');
  const geocodeStatus = document.querySelector('#geocode-status');
  const confirmButton = document.querySelector('#confirm-location');
  const confirmedMessage = document.querySelector('#location-confirmed-message');
  const locationRequiredNotice = document.querySelector('#location-required-notice');
  const noOfficialAddress = document.querySelector('#no-official-address');
  const saleType = field('sale_type');
  const locationSectionHeading = document.querySelector('#location-section-heading');
  const fixedLocationIntro = document.querySelector('#fixed-location-intro');
  const businessAddressIntro = document.querySelector('#business-address-intro');
  const businessCountryField = document.querySelector('#business-country-field');
  const noOfficialAddressField = document.querySelector('#no-official-address-field');
  const locationDescriptionField = document.querySelector('#location-description-field');
  const privacyLocation = document.querySelector('#privacy-location');
  const mapHeading = document.querySelector('#submission-map-heading');
  const mapHelp = document.querySelector('#submission-map-help');
  const scheduledLocationsEyebrow = document.querySelector('#scheduled-locations-eyebrow');
  const scheduledLocationsHeading = document.querySelector('#scheduled-locations-heading');
  const scheduledLocationsHelp = document.querySelector('#scheduled-locations-help');
  const routePlanner = document.querySelector('#mobile-route-planner');
  const routeStops = [...document.querySelectorAll('[data-route-stop]')];
  const addRouteStop = document.querySelector('#add-mobile-route-stop');
  let map;
  let marker;
  let activeRouteStop = null;
  const routeStopMarkers = new Map();
  let selectedSource = '';
  let selectedPrecision = '';
  let requiresAdjustment = false;
  let reverseLookupVersion = 0;
  let addressSearchVersion = 0;
  let addressSearchTimer;
  let lastAddressSignature = '';

  const setStatus = (message, kind = 'info') => {
    geocodeStatus.textContent = message;
    geocodeStatus.className = `status-message ${kind}`;
    geocodeStatus.hidden = !message;
  };
  const invalidateLocation = (showReason = false) => {
    const wasConfirmed = field('location_confirmed').value === '1';
    field('location_confirmed').value = '0';
    confirmedMessage.hidden = true;
    locationRequiredNotice.classList.remove('complete');
    if (showReason && wasConfirmed) {
      locationRequiredNotice.classList.add('error');
      setStatus('Die Adresse wurde geändert. Bitte prüfe und bestätige den Kartenpunkt erneut.', 'error');
    }
  };

  const isItinerant = () => ['mobile', 'market'].includes(saleType.value);

  const normalizeMobileAddress = () => {
    const street = field('street');
    const houseNumber = field('house_number');
    const match = street.value.trim().match(/^(.+?)\s+(\d+\s*[a-zA-Z]?(?:\s*[-/]\s*\d+\s*[a-zA-Z]?)?)$/u);
    if (!houseNumber.value.trim() && match) {
      street.value = match[1].trim();
      houseNumber.value = match[2].trim();
    }
    if (!isItinerant()) field('postal_code').value = field('postal_code').value.replace(/\s+/g, '');
  };

  const validatePostalCode = () => {
    const postalCode = field('postal_code');
    if (isItinerant() || postalCode.value.trim() === '' || /^\d{5}$/.test(postalCode.value.trim())) {
      postalCode.setCustomValidity('');
      return true;
    }
    postalCode.setCustomValidity('Bitte gib eine fünfstellige Postleitzahl ein.');
    return false;
  };

  const reverseAddress = async (lngLat, version, preserveEnteredAddress = false) => {
    setStatus('Adresse zum ausgewählten Kartenpunkt wird ermittelt …', 'info');
    const body = new URLSearchParams({
      csrf_token: field('csrf_token').value,
      latitude: Number(lngLat.lat).toFixed(7),
      longitude: Number(lngLat.lng).toFixed(7),
    });
    try {
      const response = await fetch('/api/reverse-geocode', {method: 'POST', headers: {'Content-Type': 'application/x-www-form-urlencoded', 'Accept': 'application/json'}, body});
      const payload = await response.json();
      if (!response.ok) throw new Error(payload.error || 'Die Adresse konnte nicht ermittelt werden.');
      if (version !== reverseLookupVersion) return;
      const address = payload.address || {};
      if (!preserveEnteredAddress) {
        if (!noOfficialAddress.checked) {
          if (address.street) field('street').value = address.street;
          if (address.house_number) field('house_number').value = address.house_number;
        }
        if (address.postal_code) field('postal_code').value = address.postal_code;
        if (address.locality) field('locality').value = address.locality;
      }
      updateNamePreview();
      setStatus(address.complete
        ? 'Adresse automatisch übernommen. Bitte prüfe sie und bestätige anschließend den Standort.'
        : 'Die Adresse wurde teilweise übernommen. Bitte ergänze oder prüfe die fehlenden Angaben und bestätige anschließend den Standort.', 'info');
    } catch (error) {
      if (version !== reverseLookupVersion) return;
      setStatus(`${error.message} Der Kartenpunkt bleibt ausgewählt.`, 'error');
    }
  };

  function ensureMap(center = [13.4, 52.4], zoom = 6.7) {
    mapWrap.hidden = false;
    if (map) { map.resize(); return map; }
    if (!window.maplibregl) { setStatus('Die Karte konnte nicht geladen werden. Bitte versuche es später erneut.', 'error'); return null; }
    map = new maplibregl.Map({container: mapElement, style: mapElement.dataset.styleUrl, center, zoom});
    window.landStandLocalizeMap?.(map);
    map.addControl(new maplibregl.NavigationControl({showCompass: false}), 'top-right');
    map.on('click', event => {
      if (activeRouteStop) assignRouteStop(activeRouteStop, event.lngLat);
      else placeMarker(event.lngLat, true, true);
    });
    return map;
  }

  function routeField(row, suffix) {
    return row.querySelector(`[name$="[${suffix}]"]`);
  }

  function assignRouteStop(row, lngLat) {
    routeField(row, 'latitude').value = Number(lngLat.lat).toFixed(7);
    routeField(row, 'longitude').value = Number(lngLat.lng).toFixed(7);
    const existing = routeStopMarkers.get(row);
    if (existing) existing.setLngLat(lngLat);
    else {
      const node = document.createElement('span');
      node.className = 'route-stop-marker';
      node.setAttribute('aria-hidden', 'true');
      node.textContent = '●';
      routeStopMarkers.set(row, new maplibregl.Marker({element: node}).setLngLat(lngLat).addTo(map));
    }
    row.querySelector('[data-route-status]').textContent = 'Kartenposition des Verkaufsorts ausgewählt ✓';
    row.classList.add('is-positioned');
    activeRouteStop = null;
    setStatus('Verkaufsort gespeichert. Du kannst den nächsten Verkaufsort eintragen oder die Angaben weiter vervollständigen.', 'info');
    if (isItinerant()) mapWrap.hidden = true;
    row.scrollIntoView({behavior: scrollBehavior, block: 'center'});
  }

  function clearRouteStop(row) {
    row.querySelectorAll('input,select').forEach(input => { if (input.type !== 'button') input.value = ''; });
    routeStopMarkers.get(row)?.remove();
    routeStopMarkers.delete(row);
    row.classList.remove('is-positioned');
    row.querySelector('[data-route-status]').textContent = 'Noch keine Kartenposition für diesen Verkaufsort ausgewählt.';
    if (activeRouteStop === row) activeRouteStop = null;
  }

  function syncRoutePlanner() {
    const enabledType = isItinerant();
    const market = saleType.value === 'market';
    routePlanner.hidden = !enabledType;
    scheduledLocationsEyebrow.textContent = market ? 'Für Wochen- und Bauernmärkte' : 'Für wechselnde Verkaufsorte';
    scheduledLocationsHeading.textContent = market ? 'Marktstandorte und Verkaufszeiten' : 'Route und Haltezeiten des Verkaufswagens';
    scheduledLocationsHelp.textContent = market
      ? 'Trage hier jeden regelmäßigen Marktstandort mit Wochentag und Verkaufszeit ein. Wähle anschließend „Verkaufsort auf der Karte setzen“, prüfe die genaue Position und bestätige sie mit einem Klick oder Tipp auf die Karte.'
      : 'Trage hier deine Route mit jedem regelmäßigen Halt, Wochentag und Verkaufszeit ein. Wähle anschließend „Verkaufsort auf der Karte setzen“, prüfe die genaue Position und bestätige sie mit einem Klick oder Tipp auf die Karte.';
    routeStops.forEach(row => {
      const enabled = enabledType && !row.hidden;
      ['stop_name', 'weekday', 'arrival_time', 'departure_time', 'postal_code', 'locality'].forEach(name => {
        const input = routeField(row, name);
        input.disabled = !enabled;
        input.required = enabled;
      });
      ['recurrence', 'notes', 'latitude', 'longitude'].forEach(name => { routeField(row, name).disabled = !enabled; });
    });
  }

  function syncLocationMode() {
    const travelling = isItinerant();
    locationSectionHeading.textContent = '1. Anbieter und Standort';
    fixedLocationIntro.hidden = travelling;
    businessAddressIntro.hidden = !travelling;
    businessCountryField.hidden = !travelling;
    field('country').disabled = !travelling;
    field('country').required = travelling;
    noOfficialAddressField.hidden = travelling;
    noOfficialAddress.disabled = travelling;
    locationDescriptionField.hidden = travelling;
    field('location_description').disabled = travelling;
    privacyLocation.hidden = travelling;
    locationRequiredNotice.hidden = travelling;
    confirmedMessage.hidden = travelling || field('location_confirmed').value !== '1';
    document.querySelector('#street-field-label').textContent = travelling ? 'Geschäftsstraße' : 'Straße';
    document.querySelector('#house-number-field-label').textContent = travelling ? 'Geschäftshausnummer' : 'Hausnummer';
    document.querySelector('#postal-code-field-label').textContent = travelling ? 'Geschäfts-Postleitzahl' : 'Postleitzahl';
    document.querySelector('#locality-field-label').textContent = travelling ? 'Geschäftsort' : 'Ort';
    field('postal_code').maxLength = travelling ? 20 : 5;
    field('postal_code').inputMode = travelling ? 'text' : 'numeric';
    field('postal_code').pattern = travelling ? '' : '\\d{5}';
    field('postal_code').title = travelling ? '' : 'Bitte gib eine fünfstellige Postleitzahl ein.';
    validatePostalCode();
    if (travelling) {
      clearTimeout(addressSearchTimer);
      addressSearchVersion += 1;
      reverseLookupVersion += 1;
      mapWrap.hidden = true;
      setStatus('');
    } else {
      mapWrap.hidden = false;
      confirmButton.hidden = false;
      mapHeading.textContent = 'Standort auf der Karte';
      mapHelp.textContent = 'Prüfe den Marker oder setze ihn direkt an die richtige Stelle.';
      ensureMap();
      scheduleAddressSearch();
    }
    syncAddressRequirements();
    syncRoutePlanner();
    updateNamePreview();
  }

  routeStops.forEach(row => {
    routeField(row, 'locality').addEventListener('input', updateNamePreview);
    row.querySelector('[data-route-map]').addEventListener('click', () => {
      activeRouteStop = row;
      ensureMap();
      mapHeading.textContent = 'Verkaufsort auf der Karte';
      mapHelp.textContent = 'Setze den Marker auf den tatsächlichen Markt- oder Haltepunkt.';
      confirmButton.hidden = true;
      setStatus('Klicke oder tippe jetzt auf der Karte auf die genaue Position dieses Verkaufsorts.', 'info');
      mapElement.scrollIntoView({behavior: scrollBehavior, block: 'center'});
    });
    row.querySelector('[data-route-remove]').addEventListener('click', () => {
      clearRouteStop(row);
      row.hidden = true;
      syncRoutePlanner();
    });
    const lat = Number(routeField(row, 'latitude').value);
    const lon = Number(routeField(row, 'longitude').value);
    if (!row.hidden && Number.isFinite(lat) && Number.isFinite(lon) && lat && lon) {
      ensureMap([lon, lat], 12);
      assignRouteStop(row, {lng: lon, lat});
    }
  });
  addRouteStop.addEventListener('click', () => {
    const row = routeStops.find(candidate => candidate.hidden);
    if (!row) return;
    row.hidden = false;
    syncRoutePlanner();
    row.scrollIntoView({behavior: scrollBehavior, block: 'center'});
    if (!routeStops.some(candidate => candidate.hidden)) addRouteStop.hidden = true;
  });
  saleType.addEventListener('change', () => {
    invalidateLocation();
    confirmButton.disabled = true;
    syncLocationMode();
  });

  function placeMarker(lngLat, adjusted = false, lookupAddress = false) {
    const preserveEnteredAddress = adjusted && addressIsComplete();
    ensureMap([lngLat.lng, lngLat.lat], 14);
    if (!marker) {
      marker = new maplibregl.Marker({draggable: true}).setLngLat(lngLat).addTo(map);
      marker.on('dragend', () => placeMarker(marker.getLngLat(), true, true));
    } else marker.setLngLat(lngLat);
    field('latitude').value = Number(lngLat.lat).toFixed(7);
    field('longitude').value = Number(lngLat.lng).toFixed(7);
    if (adjusted) {
      selectedSource = 'map';
      selectedPrecision = '';
      field('geocode_precision').value = '';
      field('location_adjusted').value = '1';
      requiresAdjustment = false;
    }
    syncAddressRequirements();
    invalidateLocation();
    confirmButton.disabled = requiresAdjustment || lookupAddress;
    if (requiresAdjustment) setStatus('Es wurde nur die Ortsmitte gefunden. Bitte klicke auf den tatsächlichen Standort oder verschiebe den Marker.', 'error');
    else if (lookupAddress) {
      const version = ++reverseLookupVersion;
      reverseAddress(lngLat, version, preserveEnteredAddress).finally(() => {
        if (version !== reverseLookupVersion) return;
        confirmButton.disabled = false;
        confirmButton.scrollIntoView({behavior: scrollBehavior, block: 'nearest'});
      });
    } else if (adjusted) {
      setStatus('Marker gesetzt. Bitte bestätige den ausgewählten Standort jetzt mit dem grünen Button.', 'info');
      confirmButton.scrollIntoView({behavior: scrollBehavior, block: 'nearest'});
    }
  }

  const addressIsComplete = () => !isItinerant() && !noOfficialAddress.checked
    && field('street').value.trim() !== ''
    && field('house_number').value.trim() !== ''
    && /^\d{5}$/.test(field('postal_code').value.trim())
    && field('locality').value.trim() !== '';

  const addressSignature = () => ['street', 'house_number', 'postal_code', 'locality']
    .map(name => field(name).value.trim().toLocaleLowerCase('de-DE'))
    .join('|');

  const applyAddressResult = result => {
    selectedSource = 'geocoding';
    selectedPrecision = result.precision;
    requiresAdjustment = Boolean(result.requires_manual_position);
    field('geocode_precision').value = result.precision;
    field('location_adjusted').value = '0';
    syncAddressRequirements();
    ensureMap([result.longitude, result.latitude], result.requires_manual_position ? 12 : 16);
    map.flyTo({center: [result.longitude, result.latitude], zoom: result.requires_manual_position ? 12 : 16, ...(reduceMotion ? {duration: 0} : {})});
    placeMarker({lng: result.longitude, lat: result.latitude}, false);
    if (!requiresAdjustment) {
      setStatus('Adresse gefunden und auf der Karte markiert. Bitte prüfe den Punkt und bestätige ihn mit dem grünen Button.', 'info');
    }
  };

  const searchAddress = async () => {
    normalizeMobileAddress();
    if (!addressIsComplete()) return;
    const signature = addressSignature();
    if (signature === lastAddressSignature) return;
    lastAddressSignature = signature;
    const version = ++addressSearchVersion;
    confirmButton.disabled = true;
    setStatus('Adresse wird gesucht …');
    const body = new URLSearchParams({
      csrf_token: field('csrf_token').value,
      street: field('street').value,
      house_number: field('house_number').value,
      postal_code: field('postal_code').value,
      locality: field('locality').value,
    });
    try {
      const response = await fetch('/api/geocode', {method: 'POST', headers: {'Content-Type': 'application/x-www-form-urlencoded', 'Accept': 'application/json'}, body});
      const payload = await response.json();
      if (!response.ok) throw new Error(payload.error || 'Die Adresse konnte nicht gesucht werden.');
      if (version !== addressSearchVersion) return;
      if (!Array.isArray(payload.results) || payload.results.length === 0) throw new Error('Für diese Adresse wurde kein Kartenpunkt gefunden.');
      applyAddressResult(payload.results[0]);
    } catch (error) {
      if (version !== addressSearchVersion) return;
      lastAddressSignature = '';
      setStatus(`${error.message} Die direkte Kartenauswahl bleibt verfügbar.`, 'error');
    }
  };

  const scheduleAddressSearch = () => {
    clearTimeout(addressSearchTimer);
    if (!addressIsComplete()) return;
    addressSearchTimer = setTimeout(searchAddress, 650);
  };

  confirmButton.addEventListener('click', () => {
    if (!marker || requiresAdjustment) return;
    field('coordinates_source').value = selectedSource || 'map';
    field('geocode_precision').value = selectedPrecision;
    field('location_confirmed').value = '1';
    confirmedMessage.hidden = false;
    locationRequiredNotice.classList.remove('error');
    locationRequiredNotice.classList.add('complete');
    setStatus('');
    if (validationStarted) renderValidationErrors(false);
  });

  const validationSummary = document.querySelector('#submission-validation-summary');
  const validationSummaryList = validationSummary?.querySelector('ul');
  let validationStarted = false;
  let validationRenderQueued = false;

  const ensureValidationId = (element, index) => {
    if (!element.id) element.id = `submission-invalid-${index + 1}`;
    return element.id;
  };

  const controlTitle = control => {
    if (control.type === 'radio' && control.name === 'ownership') return 'Wem gehört der Verkaufsstand?';
    const label = control.labels?.[0];
    if (label) {
      const labelCopy = label.cloneNode(true);
      labelCopy.querySelectorAll('input,select,textarea,.validation-message').forEach(element => element.remove());
      return labelCopy.textContent.replace(/\s+/g, ' ').replace(/\s*\*\s*/g, ' ').trim().slice(0, 110);
    }
    return control.name || 'Pflichtangabe';
  };

  const nativeValidationMessage = control => {
    if (control.validity.customError) return control.validationMessage;
    if (control.validity.valueMissing) {
      if (control.type === 'checkbox') return 'Bitte bestätige diese Pflichtangabe.';
      if (control.type === 'radio') return 'Bitte wähle eine der beiden Möglichkeiten aus.';
      if (control.tagName === 'SELECT') return 'Bitte wähle eine Option aus.';
      return 'Bitte fülle dieses Pflichtfeld aus.';
    }
    if (control.validity.typeMismatch) return control.type === 'email'
      ? 'Bitte gib eine gültige E-Mail-Adresse ein.'
      : 'Bitte gib eine vollständige Webadresse inklusive https:// ein.';
    if (control.validity.patternMismatch) return control.title || 'Bitte überprüfe das Format dieser Angabe.';
    if (control.validity.tooLong) return 'Bitte kürze diese Angabe.';
    return 'Bitte überprüfe diese Angabe.';
  };

  const syncEmailConfirmationValidity = () => {
    form.querySelectorAll('[data-email-confirmation]').forEach(confirmation => {
      const original = field(confirmation.dataset.emailConfirmation);
      const originalValue = original?.value.trim() || '';
      const confirmationValue = confirmation.value.trim();
      confirmation.required = Boolean(original?.required) || originalValue !== '';
      confirmation.setCustomValidity(originalValue !== confirmationValue && (originalValue !== '' || confirmationValue !== '')
        ? 'Die beiden E-Mail-Adressen stimmen nicht überein.'
        : '');
    });
  };

  const clearValidationPresentation = () => {
    form.querySelectorAll('.has-validation-error').forEach(element => element.classList.remove('has-validation-error'));
    form.querySelectorAll('[data-validation-message]').forEach(element => element.remove());
    form.querySelectorAll('[aria-invalid="true"]').forEach(element => {
      element.removeAttribute('aria-invalid');
      const describedBy = (element.getAttribute('aria-describedby') || '').split(/\s+/).filter(id => id && !id.startsWith('submission-error-'));
      if (describedBy.length) element.setAttribute('aria-describedby', describedBy.join(' '));
      else element.removeAttribute('aria-describedby');
    });
  };

  const collectValidationErrors = () => {
    syncEmailConfirmationValidity();
    validatePostalCode();
    const errors = [];
    const seenRadioGroups = new Set();
    [...form.querySelectorAll('input,select,textarea')].forEach(control => {
      if (!control.willValidate || control.validity.valid) return;
      if (control.type === 'radio') {
        if (seenRadioGroups.has(control.name)) return;
        seenRadioGroups.add(control.name);
        const groupControls = [...form.querySelectorAll(`input[type="radio"][name="${CSS.escape(control.name)}"]`)];
        const groupLabels = groupControls.map(input => input.closest('label')).filter(Boolean);
        errors.push({
          title: controlTitle(control),
          message: nativeValidationMessage(control),
          focusTarget: groupControls[0],
          node: groupLabels[0] || groupControls[0],
          containers: groupLabels,
          messageAfter: groupLabels[groupLabels.length - 1],
        });
        return;
      }
      const container = control.closest('label') || control;
      errors.push({
        title: controlTitle(control),
        message: nativeValidationMessage(control),
        focusTarget: control,
        node: container,
        containers: [container],
        messageAfter: container.classList.contains('check') ? container : null,
      });
    });

    const availableCategories = categoryInputs.filter(input => !input.disabled && !input.closest('[hidden]'));
    if (!availableCategories.some(input => input.checked)) {
      errors.push({
        title: 'Produkte am Stand',
        message: 'Bitte wähle mindestens ein Produkt aus.',
        focusTarget: availableCategories[0],
        node: document.querySelector('#category-selection'),
        containers: [document.querySelector('#category-selection')],
        messageAfter: document.querySelector('#category-selection'),
      });
    }

    if (!isItinerant() && field('location_confirmed').value !== '1') {
      locationRequiredNotice.classList.add('error');
      ensureMap();
      errors.push({
        title: 'Standort auf der Karte',
        message: 'Bitte setze oder prüfe den Kartenpunkt und bestätige den ausgewählten Standort.',
        focusTarget: locationRequiredNotice,
        node: locationRequiredNotice,
        containers: [locationRequiredNotice],
        messageAfter: locationRequiredNotice,
      });
    }

    if (isItinerant()) {
      routeStops.filter(row => !row.hidden).forEach((row, index) => {
        if (routeField(row, 'latitude').value && routeField(row, 'longitude').value) return;
        errors.push({
          title: `Verkaufsort ${index + 1}`,
          message: 'Bitte wähle für diesen Verkaufsort eine Position auf der Karte aus.',
          focusTarget: row.querySelector('[data-route-map]'),
          node: row,
          containers: [row],
          messageAfter: row,
        });
      });
    }

    if (form.querySelector('[name="ownership"]:checked')?.value === 'found') {
      const contactFields = [field('operator_email'), field('operator_phone'), field('operator_address')];
      if (contactFields.every(input => input.value.trim() === '')) {
        errors.push({
          title: 'Kontakt zum Betreiber',
          message: 'Bitte gib mindestens E-Mail, Telefon oder Postanschrift des Betreibers an.',
          focusTarget: contactFields[0],
          node: thirdParty,
          containers: [thirdParty],
          messageHost: thirdParty,
        });
      }
    }

    errors.sort((left, right) => {
      if (left.node === right.node) return 0;
      return left.node.compareDocumentPosition(right.node) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1;
    });
    return errors;
  };

  const renderValidationErrors = (focusFirst = false) => {
    clearValidationPresentation();
    const errors = collectValidationErrors();
    if (!errors.length) {
      validationSummary.hidden = true;
      validationSummaryList.replaceChildren();
      return true;
    }

    validationStarted = true;
    validationSummaryList.replaceChildren();
    errors.forEach((error, index) => {
      const focusId = ensureValidationId(error.focusTarget, index);
      const messageId = `submission-error-${index + 1}`;
      error.focusTarget.setAttribute('aria-invalid', 'true');
      const describedBy = new Set((error.focusTarget.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean));
      describedBy.add(messageId);
      error.focusTarget.setAttribute('aria-describedby', [...describedBy].join(' '));
      error.containers.filter(Boolean).forEach(container => container.classList.add('has-validation-error'));

      const message = document.createElement('p');
      message.id = messageId;
      message.className = 'validation-message full';
      message.dataset.validationMessage = '1';
      message.textContent = error.message;
      if (error.messageAfter) error.messageAfter.insertAdjacentElement('afterend', message);
      else (error.messageHost || error.containers[0]).append(message);

      const item = document.createElement('li');
      const link = document.createElement('a');
      link.href = `#${focusId}`;
      link.textContent = `${error.title}: ${error.message}`;
      item.append(link);
      validationSummaryList.append(item);
    });
    validationSummary.hidden = false;

    if (focusFirst) {
      errors[0].node.scrollIntoView({behavior: scrollBehavior, block: 'center'});
      errors[0].focusTarget.focus({preventScroll: true});
    }
    return false;
  };

  const queueValidationRefresh = () => {
    if (!validationStarted || validationRenderQueued) return;
    validationRenderQueued = true;
    requestAnimationFrame(() => {
      validationRenderQueued = false;
      renderValidationErrors(false);
    });
  };

  form.addEventListener('input', queueValidationRefresh);
  form.addEventListener('change', queueValidationRefresh);

  form.addEventListener('submit', event => {
    ux('submit_clicked', 'submission_form');
    normalizeMobileAddress();
    syncRoutePlanner();
    validatePostalCode();
    if (!renderValidationErrors(true)) {
      event.preventDefault();
      ux('validation_error', 'required_fields');
      return;
    }
    ux('validation_succeeded', 'submission_form');
  });

  ['street', 'house_number', 'postal_code', 'locality'].forEach(name => {
    field(name)?.addEventListener('input', () => {
      syncAddressRequirements();
      if (name === 'postal_code') validatePostalCode();
      if (isItinerant()) return;
      reverseLookupVersion += 1;
      addressSearchVersion += 1;
      confirmButton.disabled = true;
      invalidateLocation(true);
      scheduleAddressSearch();
    });
    field(name)?.addEventListener('change', () => {
      if (isItinerant()) return;
      invalidateLocation(true);
      scheduleAddressSearch();
    });
  });

  function syncAddressRequirements() {
    if (isItinerant()) {
      noOfficialAddress.checked = false;
      for (const name of ['street', 'house_number', 'postal_code', 'locality', 'country']) {
        field(name).disabled = false;
        field(name).required = true;
      }
      field('location_description').required = false;
      document.querySelectorAll('[data-official-address-marker]').forEach(requiredMarker => { requiredMarker.hidden = false; });
      document.querySelectorAll('[data-no-address-marker]').forEach(requiredMarker => { requiredMarker.hidden = true; });
      return;
    }
    const withoutAddress = noOfficialAddress.checked;
    const streetPresent = field('street').value.trim() !== '';
    const houseNumberPresent = field('house_number').value.trim() !== '';
    const incompleteAddress = streetPresent !== houseNumberPresent;
    const mapOnlySelection = selectedSource === 'map' && Boolean(marker) && !streetPresent && !houseNumberPresent;
    const officialAddressRequired = !withoutAddress && (!mapOnlySelection || incompleteAddress);
    for (const name of ['street', 'house_number']) {
      field(name).required = officialAddressRequired;
      field(name).disabled = withoutAddress;
    }
    field('location_description').required = withoutAddress;
    document.querySelectorAll('[data-official-address-marker]').forEach(requiredMarker => requiredMarker.hidden = !officialAddressRequired);
    document.querySelectorAll('[data-no-address-marker]').forEach(requiredMarker => requiredMarker.hidden = !withoutAddress);
  }

  function syncOfficialAddress() {
    if (isItinerant()) {
      syncAddressRequirements();
      return;
    }
    const withoutAddress = noOfficialAddress.checked;
    if (withoutAddress) {
      field('street').value = '';
      field('house_number').value = '';
    }
    syncAddressRequirements();
    if (withoutAddress) {
      clearTimeout(addressSearchTimer);
      addressSearchVersion += 1;
      lastAddressSignature = '';
      selectedSource = 'map';
      field('coordinates_source').value = '';
      field('geocode_precision').value = '';
      field('location_adjusted').value = '0';
      invalidateLocation();
      setStatus('Wähle den Standort ohne offizielle Adresse direkt auf der Karte aus.', 'info');
    } else scheduleAddressSearch();
  }
  noOfficialAddress.addEventListener('change', syncOfficialAddress);

  const categoryInputs = [...form.querySelectorAll('[name="categories[]"]')];
  const preview = document.querySelector('#stand-name-preview');
  const customToggle = document.querySelector('#has-custom-name');
  const customField = document.querySelector('#custom-name-field');
  const customInput = field('custom_name');
  const eggBox = document.querySelector('#egg-confirmation');
  const eggCheck = field('egg_rules_confirmed');
  const thirdPartyEggNote = document.querySelector('#third-party-egg-note');
  const providerType = field('provider_type_id');
  const agriculturalHelp = document.querySelector('[data-agricultural-help]');
  const agriculturalHelpSummary = agriculturalHelp?.querySelector('summary');
  const commercialCategoryRows = [...form.querySelectorAll('[data-commercial-category]')];
  const commercialCategorySlugs = ['grillfleisch', 'wuerste', 'kaese', 'milch', 'holz', 'wild', 'spirituosen', 'futtermittel', 'koerbe', 'oele', 'mehl', 'muesli'];

  function automaticName() {
    const isOwn = field('ownership').value === 'own';
    const names = categoryInputs.filter(input => input.checked && (input.dataset.categorySlug !== 'eier' || (isOwn && eggCheck.checked))).map(input => input.dataset.categoryName);
    const offer = names.length === 0 ? 'Verkaufsstand' : names.length === 1 ? names[0] : names.length === 2 ? `${names[0]} & ${names[1]}` : `${names[0]}, ${names[1]} & mehr`;
    const locality = isItinerant() ? routeField(routeStops[0], 'locality').value.trim() : field('locality').value.trim();
    return locality ? `${offer} in ${locality}` : offer;
  }
  function updateNamePreview() {
    customField.hidden = !customToggle.checked;
    preview.textContent = customToggle.checked && customInput.value.trim() ? customInput.value.trim() : automaticName();
  }
  function syncEggs() {
    const selected = categoryInputs.some(input => input.checked && input.dataset.categorySlug === 'eier');
    const found = field('ownership').value === 'found';
    eggBox.hidden = !selected;
    thirdPartyEggNote.hidden = !found;
    eggCheck.disabled = found;
    if (found) eggCheck.checked = false;
    updateNamePreview();
  }
  function syncCommercialCategories() {
    const providerSlug = providerType.selectedOptions[0]?.dataset.providerSlug || '';
    const allowed = providerSlug !== '' && providerSlug !== 'private';
    commercialCategoryRows.forEach(row => { row.hidden = !allowed; });
    categoryInputs.filter(input => commercialCategorySlugs.includes(input.dataset.categorySlug)).forEach(input => {
      input.disabled = !allowed;
      if (!allowed) input.checked = false;
    });
    syncEggs();
  }
  function closeAgriculturalHelp(restoreFocus = false) {
    if (!agriculturalHelp?.open) return;
    agriculturalHelp.removeAttribute('open');
    if (restoreFocus) agriculturalHelpSummary?.focus();
  }
  function syncAgriculturalHelp() {
    if (!agriculturalHelp) return;
    const providerSlug = providerType.selectedOptions[0]?.dataset.providerSlug || '';
    agriculturalHelp.hidden = providerSlug !== 'agricultural';
    if (agriculturalHelp.hidden) closeAgriculturalHelp();
  }
  function syncSaleTypeAvailability() {
    const providerSlug = providerType.selectedOptions[0]?.dataset.providerSlug || '';
    const privateProvider = providerSlug === 'private';
    [...saleType.options].forEach(option => {
      const allowedProviderSlugs = (option.dataset.allowedProviderSlugs || '').split(' ').filter(Boolean);
      const unavailable = (privateProvider && option.dataset.privateUnavailable === '1') || (allowedProviderSlugs.length > 0 && !allowedProviderSlugs.includes(providerSlug));
      option.hidden = unavailable;
      option.disabled = unavailable;
    });
    if (saleType.selectedOptions[0]?.disabled) {
      saleType.value = 'stand';
      invalidateLocation();
      confirmButton.disabled = true;
    }
    syncLocationMode();
  }

  const ownership = form.querySelectorAll('[name="ownership"]');
  const thirdParty = document.querySelector('#third-party-fields');
  const operatorAccessInfo = document.querySelector('#operator-access-info');
  const operatorPaymentFields = document.querySelector('#operator-payment-fields');
  const coOperatorRegistration = document.querySelector('#co-operator-registration');
  const coOperatorEmail = field('co_operator_email');
  const ownRequiredFields = [...form.querySelectorAll('[data-own-required]')];
  const paypalToggle = field('accepts_paypal');
  const paypalInput = field('paypal_input');
  const weroToggle = field('accepts_wero');
  const weroInput = field('wero_qr');
  const syncPaymentFields = () => {
    const ownStand = form.querySelector('[name="ownership"]:checked')?.value === 'own';
    operatorPaymentFields.hidden = !ownStand;
    [paypalToggle, paypalInput, weroToggle, weroInput].forEach(input => { if (input) input.disabled = !ownStand; });
    if (paypalInput) paypalInput.required = ownStand && Boolean(paypalToggle?.checked);
    document.querySelector('[data-payment-field="paypal"]')?.toggleAttribute('hidden', !paypalToggle?.checked);
    document.querySelector('[data-payment-field="wero"]')?.toggleAttribute('hidden', !weroToggle?.checked);
  };
  const syncOwnership = () => {
    const selected = form.querySelector('[name="ownership"]:checked');
    thirdParty.hidden = selected?.value !== 'found';
    thirdParty.querySelectorAll('[data-third-party-required]').forEach(input => input.required = selected?.value === 'found');
    ownRequiredFields.forEach(input => input.required = selected?.value === 'own');
    operatorAccessInfo.hidden = selected?.value === 'found';
    if (coOperatorRegistration) coOperatorRegistration.hidden = selected?.value !== 'own';
    if (coOperatorEmail) coOperatorEmail.disabled = selected?.value !== 'own';
    syncPaymentFields();
    syncEggs();
  };
  ownership.forEach(input => input.addEventListener('change', syncOwnership));
  paypalToggle?.addEventListener('change', syncPaymentFields);
  weroToggle?.addEventListener('change', syncPaymentFields);
  categoryInputs.forEach(input => input.addEventListener('change', syncEggs));
  providerType.addEventListener('change', () => {
    syncAgriculturalHelp();
    syncCommercialCategories();
    syncSaleTypeAvailability();
  });
  document.addEventListener('click', event => {
    if (agriculturalHelp?.open && event.target instanceof Node && !agriculturalHelp.contains(event.target)) closeAgriculturalHelp();
  });
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && agriculturalHelp?.open) closeAgriculturalHelp(true);
  });
  eggCheck.addEventListener('change', updateNamePreview);
  field('locality').addEventListener('input', updateNamePreview);
  customToggle.addEventListener('change', updateNamePreview);
  customInput.addEventListener('input', updateNamePreview);
  syncOwnership();
  syncAgriculturalHelp();
  syncCommercialCategories();
  syncSaleTypeAvailability();
  if (!isItinerant()) syncOfficialAddress();
  syncEggs();
  updateNamePreview();

  const initialLat = Number(field('latitude').value);
  const initialLon = Number(field('longitude').value);
  const initiallyConfirmed = field('location_confirmed').value === '1';
  if (!isItinerant()) ensureMap();
  if (!isItinerant() && Number.isFinite(initialLat) && Number.isFinite(initialLon) && initialLat && initialLon) {
    selectedSource = field('coordinates_source').value || 'map';
    selectedPrecision = field('geocode_precision').value;
    ensureMap([initialLon, initialLat], 14);
    placeMarker({lng: initialLon, lat: initialLat}, field('location_adjusted').value === '1');
    if (initiallyConfirmed) {
      field('location_confirmed').value = '1';
      confirmedMessage.hidden = false;
      locationRequiredNotice.classList.remove('error');
      locationRequiredNotice.classList.add('complete');
      setStatus('');
    }
  } else if (!isItinerant()) scheduleAddressSearch();
})();
