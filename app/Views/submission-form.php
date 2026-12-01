<section class="content-shell submission-shell">
    <h1>Verkaufsstand melden</h1>
    <p class="intro">Trage deinen eigenen Verkaufsstand ein oder melde einen gefundenen Stand. Der Eintrag ist kostenlos und wird vor der Veröffentlichung geprüft.</p>
    <p id="required-fields-note" class="form-required-note"><span class="required-marker" aria-hidden="true">*</span> Pflichtfeld · Freiwillige Angaben sind direkt als optional gekennzeichnet. <a href="/fuer-anbieter">So funktioniert der Eintrag</a></p>
    <?php if ($errors): ?><div class="form-errors panel" role="alert"><strong>Bitte prüfe die markierten Angaben.</strong><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form id="submission-form" method="post" enctype="multipart/form-data" novalidate>
        <?= csrf_field() ?>
        <div id="submission-validation-summary" class="form-validation-summary" role="alert" aria-live="assertive" tabindex="-1" hidden>
            <strong>Bitte ergänze oder korrigiere die markierten Angaben.</strong>
            <p>Alle gefundenen Fehler sind im Formular rot markiert:</p>
            <ul></ul>
        </div>
        <?php
        $commercialCategorySlugs = \App\Support\CommercialCategoryPolicy::SLUGS;
        $selectedProviderSlug = '';
        foreach ($providerTypes as $type) {
            if ((string) ($old['provider_type_id'] ?? '') === (string) $type['id']) $selectedProviderSlug = $type['slug'];
        }
        $showCommercialCategories = $selectedProviderSlug !== '' && $selectedProviderSlug !== 'private';
        $privateProviderSelected = $selectedProviderSlug === 'private';
        $privateUnavailableSaleTypes = ['machine', 'farm_shop', 'mobile', 'market'];
        $restrictedSaleTypeProviders = ['farm_shop' => ['commercial', 'agricultural'], 'machine' => ['commercial', 'agricultural']];
        $selectedSaleType = (string) ($old['sale_type'] ?? 'stand');
        $selectedAllowedProviders = $restrictedSaleTypeProviders[$selectedSaleType] ?? null;
        if (($privateProviderSelected && in_array($selectedSaleType, $privateUnavailableSaleTypes, true)) || ($selectedAllowedProviders !== null && !in_array($selectedProviderSlug, $selectedAllowedProviders, true))) $selectedSaleType = 'stand';
        $itinerantTypeSelected = in_array($selectedSaleType, ['mobile', 'market'], true);
        ?>
        <fieldset class="form-section"><legend><span id="location-section-heading">1. Anbieter und Standort</span></legend>
            <p class="form-section-intro">Wähle die Anbieterart und die Art der Verkaufsstelle. Danach gibst du den Standort an.</p>
            <div class="form-grid location-type-selection">
                <div class="provider-type-field">
                    <label for="provider-type">Anbieterart <span class="required-marker" aria-hidden="true">*</span></label>
                    <div class="provider-type-control">
                        <select id="provider-type" name="provider_type_id" required><option value="" data-provider-slug="">Bitte auswählen</option><?php foreach ($providerTypes as $type): ?><option value="<?= (int) $type['id'] ?>" data-provider-slug="<?= e($type['slug']) ?>" <?= (string) ($old['provider_type_id'] ?? '') === (string) $type['id'] ? 'selected' : '' ?>><?= e($type['public_label']) ?></option><?php endforeach; ?></select>
                        <details class="agricultural-provider-help" data-agricultural-help <?= $selectedProviderSlug === 'agricultural' ? '' : 'hidden' ?>>
                            <summary aria-label="Was ist ein landwirtschaftlicher Betrieb?" aria-controls="agricultural-provider-help-panel">ⓘ</summary>
                            <div id="agricultural-provider-help-panel" class="agricultural-provider-help-panel" role="note">
                                <strong>Was ist ein landwirtschaftlicher Betrieb?</strong>
                                <p>Ein landwirtschaftlicher Betrieb ist eine auf wirtschaftliche Tätigkeit ausgerichtete Landwirtschaft, die den entsprechenden gesetzlichen, steuerlichen und gegebenenfalls behördlichen Meldepflichten unterliegt.</p>
                                <p>Die reine Hobbytierhaltung, beispielsweise das Halten einiger Hühner, oder der private Anbau von Obst und Gemüse begründen allein keinen landwirtschaftlichen Betrieb.</p>
                                <p>Bitte wähle diese Option nur, wenn du tatsächlich einen entsprechenden landwirtschaftlichen Betrieb führst.</p>
                                <strong>Rechtliche Abgrenzung</strong>
                                <p>Ein landwirtschaftlicher Betrieb darf nicht pauschal als Gewerbebetrieb bezeichnet werden, da zwischen land- und forstwirtschaftlichen sowie gewerblichen Einkünften steuerrechtlich unterschieden wird.</p>
                            </div>
                        </details>
                    </div>
                </div>
                <label>Um welche Verkaufsstelle handelt es sich?<select name="sale_type"><?php foreach (sale_type_options() as $value => $label): ?><?php $privateUnavailable = in_array($value, $privateUnavailableSaleTypes, true); $allowedProviderSlugs = isset($restrictedSaleTypeProviders[$value]) ? implode(' ', $restrictedSaleTypeProviders[$value]) : ''; ?><option value="<?= e($value) ?>" <?= $privateUnavailable ? 'data-private-unavailable="1"' : '' ?> <?= $allowedProviderSlugs !== '' ? 'data-allowed-provider-slugs="' . e($allowedProviderSlugs) . '"' : '' ?> <?= (($privateProviderSelected && $privateUnavailable) || ($allowedProviderSlugs !== '' && !in_array($selectedProviderSlug, explode(' ', $allowedProviderSlugs), true))) ? 'hidden disabled' : '' ?> <?= $selectedSaleType === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
            </div>
            <p id="fixed-location-intro" class="form-inline-note" <?= $itinerantTypeSelected ? 'hidden' : '' ?>>Gib die Adresse ein oder setze den Standort direkt auf der Karte.</p>
            <div id="business-address-intro" class="notice" <?= $itinerantTypeSelected ? '' : 'hidden' ?>><strong>Geschäftsadresse eingeben</strong><p>Hier wird die Anschrift deines Betriebs erfasst – nicht der Verkaufsort. Direkt unter der Geschäftsadresse trägst du deine Route beziehungsweise deine Marktstandorte mit Wochentagen und Verkaufszeiten ein. Nur diese Verkaufsorte erscheinen in der Suche und auf der Karte.</p></div>
            <div class="form-grid">
                <label><span id="street-field-label"><?= $itinerantTypeSelected ? 'Geschäftsstraße' : 'Straße' ?></span> <span class="required-marker" data-official-address-marker aria-hidden="true">*</span><input name="street" autocomplete="address-line1" maxlength="190" required value="<?= e($old['street'] ?? '') ?>"></label>
                <label><span id="house-number-field-label"><?= $itinerantTypeSelected ? 'Geschäftshausnummer' : 'Hausnummer' ?></span> <span class="required-marker" data-official-address-marker aria-hidden="true">*</span><input name="house_number" autocomplete="address-line2" maxlength="40" required value="<?= e($old['house_number'] ?? '') ?>"></label>
                <label><span id="postal-code-field-label"><?= $itinerantTypeSelected ? 'Geschäfts-Postleitzahl' : 'Postleitzahl' ?></span> <span class="required-marker" aria-hidden="true">*</span><input name="postal_code" autocomplete="postal-code" inputmode="<?= $itinerantTypeSelected ? 'text' : 'numeric' ?>" maxlength="<?= $itinerantTypeSelected ? '20' : '5' ?>" data-fixed-postal-pattern="\d{5}" <?= $itinerantTypeSelected ? '' : 'pattern="\d{5}" title="Bitte gib eine fünfstellige Postleitzahl ein."' ?> required value="<?= e($old['postal_code'] ?? '') ?>"></label>
                <label><span id="locality-field-label"><?= $itinerantTypeSelected ? 'Geschäftsort' : 'Ort' ?></span> <span class="required-marker" aria-hidden="true">*</span><input name="locality" autocomplete="address-level2" maxlength="160" required value="<?= e($old['locality'] ?? '') ?>"></label>
                <label id="business-country-field" class="full" <?= $itinerantTypeSelected ? '' : 'hidden' ?>>Land <span class="required-marker" aria-hidden="true">*</span><input name="country" autocomplete="country-name" maxlength="100" value="<?= e($old['country'] ?? 'Deutschland') ?>" <?= $itinerantTypeSelected ? 'required' : 'disabled' ?>></label>
                <label id="no-official-address-field" class="full check no-address-check" <?= $itinerantTypeSelected ? 'hidden' : '' ?>><input id="no-official-address" type="checkbox" name="no_official_address" value="1" <?= isset($old['no_official_address']) ? 'checked' : '' ?> <?= $itinerantTypeSelected ? 'disabled' : '' ?>> Keine offizielle Straßenadresse vorhanden</label>
                <label id="location-description-field" class="full" <?= $itinerantTypeSelected ? 'hidden' : '' ?>>Standortbeschreibung <span class="required-marker" data-no-address-marker aria-hidden="true" hidden>*</span> <span class="muted">(bei Standorten ohne Adresse verpflichtend)</span><input name="location_description" maxlength="500" value="<?= e($old['location_description'] ?? '') ?>" placeholder="z. B. Am Feldweg gegenüber der Bushaltestelle" <?= $itinerantTypeSelected ? 'disabled' : '' ?>></label>
            </div>
            <section id="mobile-route-planner" class="panel mobile-route-planner form-stack" <?= $itinerantTypeSelected ? '' : 'hidden' ?>>
                <p id="scheduled-locations-eyebrow" class="eyebrow"><?= $selectedSaleType === 'market' ? 'Für Wochen- und Bauernmärkte' : 'Für wechselnde Verkaufsorte' ?></p>
                <h2 id="scheduled-locations-heading"><?= $selectedSaleType === 'market' ? 'Marktstandorte und Verkaufszeiten' : 'Route und Haltezeiten des Verkaufswagens' ?></h2>
                <p id="scheduled-locations-help"><?= $selectedSaleType === 'market' ? 'Trage hier jeden regelmäßigen Marktstandort mit Wochentag und Verkaufszeit ein.' : 'Trage hier deine Route mit jedem regelmäßigen Halt, Wochentag und Verkaufszeit ein.' ?> Wähle anschließend „Verkaufsort auf der Karte setzen“, prüfe die genaue Position und bestätige sie mit einem Klick oder Tipp auf die Karte.</p>
                <div class="mobile-route-stops">
                    <?php for ($routeIndex = 0; $routeIndex < 6; $routeIndex++): ?>
                        <?php $routeStop = (array) (($old['route_stops'][$routeIndex] ?? null) ?: []); $routeVisible = $routeIndex === 0 || $routeStop !== []; ?>
                        <fieldset class="mobile-route-stop form-stack" data-route-stop <?= $routeVisible ? '' : 'hidden' ?>>
                            <legend>Verkaufsort <?= $routeIndex + 1 ?></legend>
                            <div class="form-grid">
                                <label class="full">Standort oder Adresse<input name="route_stops[<?= $routeIndex ?>][stop_name]" maxlength="120" value="<?= e($routeStop['stop_name'] ?? '') ?>" placeholder="z. B. Wochenmarkt am Rathaus oder Hauptstraße 12"></label>
                                <label>Postleitzahl<input name="route_stops[<?= $routeIndex ?>][postal_code]" inputmode="numeric" maxlength="5" pattern="\d{5}" title="Bitte gib eine fünfstellige Postleitzahl ein." value="<?= e($routeStop['postal_code'] ?? '') ?>"></label>
                                <label>Ort<input name="route_stops[<?= $routeIndex ?>][locality]" maxlength="160" value="<?= e($routeStop['locality'] ?? '') ?>"></label>
                                <label class="full">Hinweis zum Halt <span class="muted">(optional)</span><input name="route_stops[<?= $routeIndex ?>][notes]" maxlength="300" value="<?= e($routeStop['notes'] ?? '') ?>" placeholder="z. B. auf dem Parkplatz neben der Apotheke"></label>
                                <label>Wochentag<select name="route_stops[<?= $routeIndex ?>][weekday]"><option value="">Bitte auswählen</option><?php foreach (\App\Services\MobileRouteService::WEEKDAYS as $weekdayValue => $weekdayLabel): ?><option value="<?= $weekdayValue ?>" <?= (string) ($routeStop['weekday'] ?? '') === (string) $weekdayValue ? 'selected' : '' ?>><?= e($weekdayLabel) ?></option><?php endforeach; ?></select></label>
                                <label>Rhythmus<select name="route_stops[<?= $routeIndex ?>][recurrence]"><?php foreach (\App\Services\MobileRouteService::RECURRENCES as $recurrenceValue => $recurrenceLabel): ?><option value="<?= e($recurrenceValue) ?>" <?= (string) ($routeStop['recurrence'] ?? 'weekly') === $recurrenceValue ? 'selected' : '' ?>><?= e($recurrenceLabel) ?></option><?php endforeach; ?></select></label>
                                <label>Ungefähr von<input type="time" name="route_stops[<?= $routeIndex ?>][arrival_time]" value="<?= e($routeStop['arrival_time'] ?? '') ?>"></label>
                                <label>Ungefähr bis<input type="time" name="route_stops[<?= $routeIndex ?>][departure_time]" value="<?= e($routeStop['departure_time'] ?? '') ?>"></label>
                            </div>
                            <input type="hidden" name="route_stops[<?= $routeIndex ?>][latitude]" value="<?= e($routeStop['latitude'] ?? '') ?>">
                            <input type="hidden" name="route_stops[<?= $routeIndex ?>][longitude]" value="<?= e($routeStop['longitude'] ?? '') ?>">
                            <div class="button-row"><button class="button secondary" type="button" data-route-map>Verkaufsort auf der Karte setzen</button><button class="text-button" type="button" data-route-remove <?= $routeIndex === 0 ? 'hidden' : '' ?>>Verkaufsort entfernen</button></div>
                            <p class="route-stop-status muted" data-route-status><?= isset($routeStop['latitude'], $routeStop['longitude']) && $routeStop['latitude'] !== '' ? 'Kartenposition ausgewählt ✓' : 'Noch keine Kartenposition ausgewählt.' ?></p>
                        </fieldset>
                    <?php endfor; ?>
                </div>
                <button id="add-mobile-route-stop" class="button secondary" type="button">Weiteren Verkaufsort hinzufügen</button>
            </section>
            <div id="geocode-status" class="status-message" role="status" aria-live="polite" hidden></div>
            <div id="submission-map-wrap" class="location-map-panel" <?= $itinerantTypeSelected ? 'hidden' : '' ?>>
                <div class="location-map-heading"><div><strong id="submission-map-heading">Standort auf der Karte</strong><p id="submission-map-help">Prüfe den Marker oder setze ihn direkt an die richtige Stelle.</p></div><button id="confirm-location" class="button primary" type="button" disabled>Ausgewählten Standort bestätigen</button></div>
                <div id="submission-map" data-style-url="<?= e(\App\Support\Config::mapStyle()) ?>" aria-label="Karte zur genauen Standortauswahl"></div>
                <p class="muted">Der Marker lässt sich jederzeit durch Klicken, Tippen oder Ziehen verschieben.</p>
            </div>
            <div id="location-confirmed-message" class="location-confirmed" role="status" hidden><strong>Standort ausgewählt ✓</strong><p>Die bestätigte Position ist in der Kartenvorschau markiert.</p></div>
            <div id="location-required-notice" class="notice location-required-notice" role="note" tabindex="-1" <?= $itinerantTypeSelected ? 'hidden' : '' ?>><strong><span class="required-marker" aria-hidden="true">*</span> Pflichtschritt: Standort bestätigen</strong><p>Eine vollständige Adresse setzt den Marker automatisch. Du kannst ihn auch direkt auf der Karte setzen oder verschieben. Klicke anschließend einmal auf „Ausgewählten Standort bestätigen“.</p></div>
            <input type="hidden" name="latitude" value="<?= e($old['latitude'] ?? '') ?>">
            <input type="hidden" name="longitude" value="<?= e($old['longitude'] ?? '') ?>">
            <input type="hidden" name="coordinates_source" value="<?= e($old['coordinates_source'] ?? '') ?>">
            <input type="hidden" name="location_confirmed" value="<?= e($old['location_confirmed'] ?? '0') ?>">
            <input type="hidden" name="geocode_precision" value="<?= e($old['geocode_precision'] ?? '') ?>">
            <input type="hidden" name="location_adjusted" value="<?= e($old['location_adjusted'] ?? '0') ?>">
            <div id="privacy-location" class="privacy-location panel" <?= $itinerantTypeSelected ? 'hidden' : '' ?>>
                <h2>Was darf öffentlich erscheinen?</h2>
                <div class="form-grid"><label>Öffentliche Adresse<select name="public_address_level"><option value="locality_only">Nur Postleitzahl und Ort</option><option value="street" <?= ($old['public_address_level'] ?? '') === 'street' ? 'selected' : '' ?>>Zusätzlich Straße, ohne Hausnummer</option><option value="full" <?= ($old['public_address_level'] ?? '') === 'full' ? 'selected' : '' ?>>Vollständige Adresse</option></select></label>
                <label>Kartenmarker<select name="public_marker_precision"><option value="approximate" <?= ($old['public_marker_precision'] ?? 'exact') === 'approximate' ? 'selected' : '' ?>>Ungefährer Bereich</option><option value="exact" <?= ($old['public_marker_precision'] ?? 'exact') === 'exact' ? 'selected' : '' ?>>Genaue bestätigte Position</option></select></label></div>
                <p class="muted">Die genaue Adresse und der Kartenpunkt werden nur im freigegebenen Umfang veröffentlicht. Bei Privatgrundstücken klären wir dies mit dem Betreiber.</p>
            </div>
        </fieldset>

        <fieldset class="form-section"><legend><span>2. Öffnungszeiten und Hinweise <small>(optional)</small></span></legend>
            <div class="form-grid">
                <label class="full">Wann ist der Stand erreichbar? <span class="muted">(optional)</span><input name="availability" maxlength="500" value="<?= e($old['availability'] ?? '') ?>" placeholder="z. B. Dienstag 8–13 Uhr und Freitag 9–15 Uhr"></label>
                <label class="check provider-option-check"><input type="checkbox" name="self_service" <?= isset($old['self_service']) ? 'checked' : '' ?>> Hier kann man sich selbst bedienen.</label>
                <label class="check provider-option-check"><input type="checkbox" name="trust_box" <?= isset($old['trust_box']) ? 'checked' : '' ?>> Bezahlt wird über eine Vertrauenskasse.</label>
                <label class="full">Was sollten Besucher noch wissen? <span class="muted">(optional)</span><textarea name="description" maxlength="3000"><?= e($old['description'] ?? '') ?></textarea></label>
            </div>
        </fieldset>

        <fieldset class="form-section"><legend><span>3. Produkte und Standname</span></legend>
            <p class="form-section-intro">Wähle mindestens ein Produkt. Produktdetails und ein eigener Standname sind optional.</p>
            <div class="product-chip-grid" id="category-selection">
                <?php foreach ($categories as $category): ?>
                    <?php $isCommercialCategory = in_array($category['slug'], $commercialCategorySlugs, true); ?>
                    <?php if ($category['slug'] === 'grillfleisch'): ?><p class="category-group-heading full" data-commercial-category <?= $showCommercialCategories ? '' : 'hidden' ?>>Zusätzlich für gewerbliche Angebote</p><?php endif; ?>
                    <label class="check<?= $isCommercialCategory ? ' commercial-category' : '' ?>" <?= $isCommercialCategory ? 'data-commercial-category' : '' ?> <?= $isCommercialCategory && !$showCommercialCategories ? 'hidden' : '' ?>><input type="checkbox" name="categories[]" value="<?= (int) $category['id'] ?>" data-category-name="<?= e($category['name']) ?>" data-category-slug="<?= e($category['slug']) ?>" <?= (!$isCommercialCategory || $showCommercialCategories) && in_array((string) $category['id'], array_map('strval', (array) ($old['categories'] ?? [])), true) ? 'checked' : '' ?> <?= $isCommercialCategory && !$showCommercialCategories ? 'disabled' : '' ?>> <span><?= e($category['name']) ?></span></label>
                <?php endforeach; ?>
            </div>
            <label class="full">Was genau bietest du an? <span class="muted">(optional)</span><textarea name="exact_offer" maxlength="1000" placeholder="z. B. Kartoffeln der Sorte Linda, Blütenhonig oder Weihnachtsbäume zum Selbstschlagen"><?= e($old['exact_offer'] ?? '') ?></textarea></label>
            <div class="name-preview"><p><strong>So wird dein Stand angezeigt:</strong></p><p id="stand-name-preview" class="stand-name-preview">Verkaufsstand</p>
                <label class="check"><input id="has-custom-name" type="checkbox" name="has_custom_name" value="1" <?= isset($old['has_custom_name']) ? 'checked' : '' ?>> Mein Stand hat bereits einen eigenen Namen</label>
                <label id="custom-name-field" <?= isset($old['has_custom_name']) ? '' : 'hidden' ?>>Eigener Standname <span class="muted">(optional)</span><input name="custom_name" maxlength="190" value="<?= e($old['custom_name'] ?? '') ?>" placeholder="z. B. Hofverkauf Sonnenfeld"></label>
            </div>
            <div id="egg-confirmation" class="notice" hidden><strong>Für die Veröffentlichung von Eiern ist deine Bestätigung erforderlich.</strong><p><a href="/rechtliches/eier-brandenburg" target="_blank" rel="noopener">Informationen zum Eierverkauf in Brandenburg</a></p><label class="check"><input type="checkbox" name="egg_rules_confirmed" <?= isset($old['egg_rules_confirmed']) ? 'checked' : '' ?>> <?= e(\App\Services\EggPublicationService::STATEMENT_TEXT) ?></label><p><strong>Ohne diese Bestätigung wird die Kategorie Eier für deinen Verkaufsstand auf Land &amp; Stand nicht veröffentlicht – unabhängig davon, ob am Stand tatsächlich Eier angeboten werden.</strong></p><p id="third-party-egg-note" class="muted" hidden>Bei einer Fremdmeldung kann diese Bestätigung nur der tatsächliche Betreiber oder eine berechtigte Person abgeben. Eier bleiben bis dahin gesperrt.</p></div>
        </fieldset>
        <fieldset class="form-section"><legend><span>4. Fotos <small>(optional)</small></span></legend><p class="form-section-intro">Fotos helfen beim Wiedererkennen und können auch später ergänzt werden. Verwende nur eigene oder freigegebene Bilder ohne unberechtigt abgebildete Personen oder private Informationen.</p><label>Bis zu <?= \App\Services\StandPhotoPolicy::MAX_PHOTOS ?> Fotos auswählen (JPG, PNG oder WebP, jeweils bis 8 MB)<input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple></label><?php require __DIR__ . '/partials/image-authenticity-notice.php'; ?><p class="muted">Die Bilder werden vor einer Veröffentlichung geprüft und technisch optimiert. Eingebettete EXIF- und GPS-Metadaten werden nicht übernommen.</p></fieldset>
        <fieldset class="form-section"><legend><span>5. Kontakt und Zuständigkeit</span></legend><p class="form-section-intro">Wähle, ob es dein eigener Stand ist, und hinterlege deine Kontaktdaten.</p><div class="form-grid">
            <p class="full form-required-choice"><span class="required-marker" aria-hidden="true">*</span> Bitte wähle eine der beiden Möglichkeiten.</p>
            <label class="check"><input type="radio" name="ownership" value="own" required <?= ($old['ownership'] ?? '') === 'own' ? 'checked' : '' ?>> Das ist mein eigener Verkaufsstand.</label>
            <label class="check"><input type="radio" name="ownership" value="found" required <?= ($old['ownership'] ?? '') === 'found' ? 'checked' : '' ?>> Ich möchte einen gefundenen Stand melden.</label>
            <label>Vorname <span class="required-marker" aria-hidden="true">*</span> <span class="muted">(nur intern)</span><input name="first_name" autocomplete="given-name" maxlength="100" required value="<?= e($old['first_name'] ?? '') ?>"></label>
            <label>Nachname <span class="required-marker" aria-hidden="true">*</span> <span class="muted">(nur intern)</span><input name="last_name" autocomplete="family-name" maxlength="100" required value="<?= e($old['last_name'] ?? '') ?>"></label>
            <label>Deine E-Mail-Adresse <span class="required-marker" aria-hidden="true">*</span> <span class="muted">(nur intern)</span><input type="email" name="email" autocomplete="email" required data-email-manual value="<?= e($old['email'] ?? '') ?>"></label>
            <label>E-Mail-Adresse wiederholen <span class="required-marker" aria-hidden="true">*</span> <span class="muted">(bitte erneut eintippen)</span><input type="email" name="email_confirmation" autocomplete="off" required data-email-manual data-email-confirmation="email"></label>
            <div id="co-operator-registration" class="notice full" <?= ($old['ownership'] ?? '') === 'own' ? '' : 'hidden' ?>><strong>Zweiten Standbetreiber hinzufügen <span class="muted">(optional)</span></strong><label>E-Mail-Adresse des zweiten Standbetreibers<input type="email" name="co_operator_email" autocomplete="email" value="<?= e($old['co_operator_email'] ?? '') ?>"></label><p class="form-help">Diese Möglichkeit gilt für alle eigenen Verkaufsstellen – ausdrücklich auch für Verkaufswagen und Markthändler. Die zweite Person erhält einen eigenen sicheren Zugang und kann den Stand gemeinsam mit dir verwalten.</p></div>
            <label>Deine Telefonnummer <span class="required-marker" aria-hidden="true">*</span> <span class="muted">(nur intern)</span><input type="tel" name="phone" autocomplete="tel" inputmode="tel" maxlength="40" data-own-required value="<?= e($old['phone'] ?? '') ?>"></label>
            <label>Website des Standes <span class="muted">(optional, öffentlich)</span><input type="url" name="website" placeholder="https://" value="<?= e($old['website'] ?? '') ?>"></label>
            <label>Social-Media-Profil des Standes <span class="muted">(optional, öffentlich)</span><input type="url" name="social_url" placeholder="https://" value="<?= e($old['social_url'] ?? '') ?>"></label>
            <div class="notice full"><strong>Wichtig: Bitte prüfe nach dem Absenden dein E-Mail-Postfach.</strong><p>Bei deinem eigenen Stand schicken wir dir einen Bestätigungslink. Du hast insgesamt 72 Stunden Zeit. Ist die Bestätigung nach 24 Stunden noch offen, erhältst du einmalig eine Reminder-E-Mail mit einem neuen Link. Erst nach der Bestätigung kann der Eintrag freigegeben werden. Bitte prüfe auch deinen Spam-Ordner.</p></div>
        </div></fieldset>
        <section id="operator-payment-fields" class="form-section panel payment-method-panel" <?= ($old['ownership'] ?? '') === 'own' ? '' : 'hidden' ?>>
            <h2>Zahlungsarten <small>(optional)</small></h2><p>Zeige Besuchern, ob sie am Stand mit PayPal oder Wero bezahlen können.</p>
            <div class="payment-method-grid">
                <div class="payment-method-card"><label class="check"><input type="checkbox" name="accepts_paypal" value="1" data-payment-toggle="paypal" <?= isset($old['accepts_paypal']) ? 'checked' : '' ?>> PayPal anbieten</label><label data-payment-field="paypal">PayPal-Name oder PayPal.Me-Link<input name="paypal_input" maxlength="255" value="<?= e($old['paypal_input'] ?? '') ?>" placeholder="z. B. @meinstand oder https://paypal.me/meinstand"></label><details class="payment-howto"><summary><span aria-hidden="true">i</span> So funktioniert PayPal</summary><div><ol><li>Öffne dein PayPal.Me-Profil und kopiere deinen persönlichen Link.</li><li>Trage hier den Namen oder den vollständigen Link ein.</li><li>Nach der Freigabe kannst du in der Betreiberverwaltung ein druckbares Schild mit QR-Code öffnen.</li></ol><p class="muted">Prüfe vor dem Aushängen immer, ob der QR-Code wirklich zu deinem Konto führt.</p></div></details></div>
                <div class="payment-method-card"><label class="check"><input type="checkbox" name="accepts_wero" value="1" data-payment-toggle="wero" <?= isset($old['accepts_wero']) ? 'checked' : '' ?>> Wero anbieten</label><label data-payment-field="wero">Eigener Wero-QR-Code <span class="muted">(optional, später ergänzbar)</span><input type="file" name="wero_qr" accept="image/jpeg,image/png,image/webp"></label><details class="payment-howto"><summary><span aria-hidden="true">i</span> So funktioniert Wero</summary><div><ol><li>Öffne „Wero nutzen“ in deiner Banking-App.</li><li>Rufe dort deinen persönlichen QR-Code auf und speichere ihn als JPG oder PNG.</li><li>Lade ihn hier hoch. Nach der Freigabe entsteht daraus ein kompakter A6-Aufsteller.</li></ol><p class="muted">Wero wird nicht aus einer Telefonnummer oder E-Mail-Adresse erzeugt; verwendet wird ausschließlich dein eigener QR-Code aus der Banking-App.</p></div></details></div>
            </div>
        </section>
        <section id="operator-access-info" class="form-inline-note" <?= ($old['ownership'] ?? '') === 'found' ? 'hidden' : '' ?>><strong>Später selbst verwalten:</strong> Nach Bestätigung und Freigabe erhältst du bei Bedarf einen kurz gültigen Verwaltungslink per E-Mail. Ein Passwort ist nicht nötig.</section>
        <fieldset id="third-party-fields" class="form-section" <?= ($old['ownership'] ?? '') === 'found' ? '' : 'hidden' ?>><legend><span>Betreiberkontakt</span></legend>
            <p class="muted">Der Eintrag bleibt intern, bis der Betreiber kontaktiert wurde und der Veröffentlichung zugestimmt hat.</p>
            <div class="form-grid">
                <label class="full">Name des Betreibers oder Betriebs <span class="required-marker" aria-hidden="true">*</span><input name="operator_name" maxlength="190" value="<?= e($old['operator_name'] ?? '') ?>" data-third-party-required></label>
                <label>Betreiber-E-Mail<input type="email" name="operator_email" autocomplete="email" data-email-manual value="<?= e($old['operator_email'] ?? '') ?>"></label>
                <label>Betreiber-E-Mail wiederholen <span class="muted">(bitte erneut eintippen)</span><input type="email" name="operator_email_confirmation" autocomplete="off" data-email-manual data-email-confirmation="operator_email"></label>
                <label>Telefon<input name="operator_phone" maxlength="80" value="<?= e($old['operator_phone'] ?? '') ?>"></label>
                <label class="full">Postanschrift<textarea name="operator_address" maxlength="1000"><?= e($old['operator_address'] ?? '') ?></textarea></label>
                <p class="full muted"><span class="required-marker" aria-hidden="true">*</span> Mindestens eine Kontaktmöglichkeit – E-Mail, Telefon oder Postanschrift – ist verpflichtend.</p>
            </div>
        </fieldset>
        <fieldset class="form-section"><legend><span>6. Prüfen und absenden</span></legend>
            <p class="form-section-intro">Bestätige beide Hinweise. Deine Meldung ist zunächst nicht öffentlich sichtbar.</p>
            <div class="form-grid"><label>Wie bist du auf Land &amp; Stand aufmerksam geworden? <span class="muted">(optional, nur intern)</span><select name="discovery_source"><option value="">Keine Angabe</option><?php foreach (\App\Support\DiscoverySource::options() as $value => $label): ?><option value="<?= e($value) ?>" <?= ($old['discovery_source'] ?? '') === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label></div>
            <div class="submission-confirmations form-stack">
                <label class="check"><input type="checkbox" name="accuracy_confirmed" required <?= isset($old['accuracy_confirmed']) ? 'checked' : '' ?>> <span><span class="required-marker" aria-hidden="true">*</span> Meine Angaben sind nach bestem Wissen richtig und ich darf die übermittelten Inhalte verwenden.</span></label>
                <label class="check"><input type="checkbox" name="privacy_confirmed" required <?= isset($old['privacy_confirmed']) ? 'checked' : '' ?>> <span><span class="required-marker" aria-hidden="true">*</span> Ich habe die <a href="/rechtliches/datenschutz" target="_blank" rel="noopener noreferrer">Hinweise zur Datenverarbeitung</a> gelesen und bin mit der Verarbeitung zur Prüfung einverstanden.</span></label>
            </div>
        </fieldset>
        <div class="submission-final-actions">
            <?= turnstile_widget('stand_submission', 'compact') ?>
            <button class="button primary" type="submit">Stand zur Prüfung senden</button>
        </div>
    </form>
    <p id="submission-attribution" class="muted geocoding-attribution submission-page-attribution">Adressauflösung: <a href="https://www.geoapify.com/" target="_blank" rel="noopener noreferrer">Powered by Geoapify</a> · Kartendaten © <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap-Mitwirkende</a></p>
</section>
<script nonce="<?= e(CSP_NONCE) ?>" defer src="/assets/vendor/maplibre-gl/maplibre-gl.js?v=5.10.0"></script>
<script nonce="<?= e(CSP_NONCE) ?>" defer src="/assets/js/submission.js?v=25"></script>
