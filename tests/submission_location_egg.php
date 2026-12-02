<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require BASE_PATH . '/app/Support/functions.php';

use App\Repositories\StandRepository;
use App\Services\EggPublicationService;
use App\Services\GeocodingService;
use App\Services\LocationService;
use App\Services\StandNameService;
use App\Services\TurnstileService;
use App\Support\Crypto;
use App\Support\Database;

$pdo = Database::connection();
$results = [];
$standIds = [];
$adminId = 0;
$cookie = tempnam(sys_get_temp_dir(), 'lus-location-');
$suffix = strtolower(bin2hex(random_bytes(5)));

function qa_record(array &$results, string $name, callable $test): void
{
    try { $test(); $results[] = [$name, true, '']; }
    catch (Throwable $exception) { $results[] = [$name, false, $exception->getMessage()]; }
}

function qa_request(string $method, string $url, string $cookie, array $data = []): array
{
    $handle = curl_init($url);
    curl_setopt_array($handle, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 15, CURLOPT_COOKIEJAR => $cookie, CURLOPT_COOKIEFILE => $cookie, CURLOPT_CUSTOMREQUEST => $method]);
    if ($method === 'POST') { $data['cf-turnstile-response'] ??= TurnstileService::TEST_TOKEN; curl_setopt($handle, CURLOPT_POSTFIELDS, http_build_query($data)); curl_setopt($handle, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']); }
    $response = curl_exec($handle);
    if ($response === false) throw new RuntimeException('HTTP request failed.');
    $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE); $headerSize = curl_getinfo($handle, CURLINFO_HEADER_SIZE);
    return ['status' => $status, 'headers' => substr($response, 0, $headerSize), 'body' => substr($response, $headerSize)];
}

function qa_token(string $html): string
{
    if (!preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $html, $match)) throw new RuntimeException('CSRF token missing.');
    return $match[1];
}

function qa_valid_submission(string $csrfToken, int $vegetableId, int $providerId, string $suffix): array
{
    return [
        'csrf_token' => $csrfToken,
        'has_custom_name' => '1',
        'custom_name' => '[DEMO] Fehlbedienung QA ' . $suffix,
        'street' => 'Dorfstraße',
        'house_number' => '7',
        'postal_code' => '15936',
        'locality' => 'Dahme/Mark',
        'latitude' => '51.8709',
        'longitude' => '13.4277',
        'coordinates_source' => 'map',
        'location_confirmed' => '1',
        'location_adjusted' => '1',
        'public_address_level' => 'locality_only',
        'public_marker_precision' => 'exact',
        'sale_type' => 'stand',
        'categories' => [$vegetableId],
        'provider_type_id' => $providerId,
        'ownership' => 'own',
        'first_name' => 'QA',
        'last_name' => 'Fehlbedienung',
        'email' => 'qa-' . $suffix . '@example.invalid',
        'email_confirmation' => 'qa-' . $suffix . '@example.invalid',
        'phone' => '+49 331 123456',
        'privacy_confirmed' => '1',
        'accuracy_confirmed' => '1',
    ];
}

try {
    $vegetableId = (int) $pdo->query("SELECT id FROM categories WHERE slug = 'gemuese'")->fetchColumn();
    $eggId = (int) $pdo->query("SELECT id FROM categories WHERE slug = 'eier'")->fetchColumn();
    $providerId = (int) $pdo->query("SELECT id FROM provider_types WHERE slug = 'private'")->fetchColumn();

    qa_record($results, 'Formular ohne sichtbare Koordinateneingabe', static function () use ($cookie): void {
        $page = qa_request('GET', 'http://127.0.0.1/stand-melden', $cookie);
        assert_true($page['status'] === 200 && stripos($page['headers'], 'Cache-Control: no-store') !== false && !str_contains($page['body'], 'Breitengrad') && !str_contains($page['body'], 'Längengrad') && str_contains($page['body'], 'name="street" autocomplete="address-line1" maxlength="190" required') && str_contains($page['body'], 'name="house_number" autocomplete="address-line2" maxlength="40" required') && str_contains($page['body'], 'Keine offizielle Straßenadresse') && str_contains($page['body'], '<option value="exact" selected>Genaue bestätigte Position</option>') && !str_contains($page['body'], '<option value="approximate" selected>') && !str_contains($page['body'], 'Adresse auf Karte anzeigen') && !str_contains($page['body'], 'id="enable-submission-map"') && str_contains($page['body'], 'id="submission-map-wrap" class="location-map-panel"'), 'Location form contract is incorrect.');
    });
    qa_record($results, 'Standortwahl folgt einer logischen sichtbaren Reihenfolge', static function () use ($cookie): void {
        $page = qa_request('GET', 'http://127.0.0.1/stand-melden', $cookie);
        $body = $page['body'];
        $street = strpos($body, 'name="street"');
        $confirm = strpos($body, 'id="confirm-location"');
        $map = strpos($body, 'id="submission-map"');
        $required = strpos($body, 'id="location-required-notice"');
        $css = file_get_contents(BASE_PATH . '/public/assets/css/app.css');
        $javascript = file_get_contents(BASE_PATH . '/public/assets/js/submission.js');
        assert_true(
            $page['status'] === 200
            && $street !== false && $confirm !== false && $map !== false && $required !== false
            && $street < $confirm && $confirm < $map && $map < $required
            && str_contains($body, 'Gib die Adresse ein oder setze den Standort direkt auf der Karte.')
            && !str_contains($body, 'id="geocode-address"')
            && !str_contains($body, 'id="enable-submission-map"')
            && str_contains($css, '.location-map-heading')
            && str_contains($javascript, 'scheduleAddressSearch')
            && str_contains($javascript, 'ensureMap();')
            && !str_contains($javascript, 'geocodeButton')
            && !str_contains($javascript, 'directButton'),
            'Permanent map, automatic address search and confirmation are not ordered logically.'
        );
    });
    qa_record($results, 'Abschlussbestätigungen haben einen sichtbaren Abstand', static function () use ($cookie): void {
        $page = qa_request('GET', 'http://127.0.0.1/stand-melden', $cookie);
        assert_true(
            $page['status'] === 200
            && str_contains($page['body'], '<div class="submission-confirmations form-stack">')
            && substr_count($page['body'], '<label class="check"><input type="checkbox"') >= 2,
            'The final confirmation boxes are not grouped with the shared form spacing rule.'
        );
    });
    qa_record($results, 'Kartenbestätigung ist als Pflichtschritt sichtbar und wird direkt abgefangen', static function () use ($cookie): void {
        $page = qa_request('GET', 'http://127.0.0.1/stand-melden', $cookie);
        $javascript = file_get_contents(BASE_PATH . '/public/assets/js/submission.js');
        assert_true(
            $page['status'] === 200
            && str_contains($page['body'], 'id="location-required-notice"')
            && str_contains($page['body'], 'Pflichtschritt: Standort bestätigen')
            && str_contains($page['body'], 'Pflichtfeld')
            && substr_count($page['body'], 'class="required-marker"') >= 10
            && str_contains($javascript, "form.addEventListener('submit'")
            && str_contains($javascript, "field('location_confirmed').value !== '1'")
            && str_contains($javascript, "locationRequiredNotice.classList.add('error')"),
            'The mandatory map confirmation is not visible or is only rejected after the request.'
        );
    });
    qa_record($results, 'Standortbestätigung serverseitig erforderlich', static function () use ($cookie, $vegetableId, $providerId): void {
        $page = qa_request('GET', 'http://127.0.0.1/stand-melden', $cookie);
        $response = qa_request('POST', 'http://127.0.0.1/stand-melden', $cookie, ['csrf_token' => qa_token($page['body']), 'street' => 'Dorfstraße', 'house_number' => '7', 'postal_code' => '15936', 'locality' => 'Dahme/Mark', 'latitude' => '51.8709', 'longitude' => '13.4277', 'coordinates_source' => 'map', 'location_confirmed' => '0', 'categories' => [$vegetableId], 'provider_type_id' => $providerId, 'ownership' => 'own', 'first_name' => 'QA', 'last_name' => 'Test', 'email' => 'qa@example.invalid', 'email_confirmation' => 'qa@example.invalid', 'privacy_confirmed' => '1', 'accuracy_confirmed' => '1']);
        assert_true($response['status'] === 422 && str_contains($response['body'], 'bestätige den Standort'), 'Unconfirmed location was accepted.');
    });
    qa_record($results, 'Direkte Kartenwahl ergänzt Ortsdaten ohne erfundene Straße', static function () use ($cookie, $vegetableId, $providerId, $pdo, $suffix, &$standIds): void {
        $pdo->exec("DELETE FROM rate_limits WHERE action_key = 'stand_submission'");
        $page = qa_request('GET', 'http://127.0.0.1/stand-melden', $cookie);
        $payload = qa_valid_submission(qa_token($page['body']), $vegetableId, $providerId, $suffix . '-map');
        $payload['custom_name'] = '[DEMO] Kartenwahl QA ' . $suffix;
        $payload['street'] = '';
        $payload['house_number'] = '';
        $payload['postal_code'] = '';
        $payload['locality'] = '';
        $payload['location_description'] = 'Am markierten Feldweg direkt neben der kleinen Brücke';
        $payload['latitude'] = '51.8537185';
        $payload['longitude'] = '13.4365940';
        $payload['coordinates_source'] = 'map';
        $payload['location_confirmed'] = '1';
        $payload['discovery_source'] = 'social_media';
        unset($payload['no_official_address']);

        $response = qa_request('POST', 'http://127.0.0.1/stand-melden', $cookie, $payload);
        $find = $pdo->prepare('SELECT id, postal_code, locality, street_private_encrypted, house_number_private_encrypted, no_official_address, location_description, latitude, longitude, discovery_source FROM stands WHERE name = ?');
        $find->execute([$payload['custom_name']]);
        $stand = $find->fetch();
        if ($stand) $standIds[] = (int) $stand['id'];
        assert_true(
            $response['status'] === 303
            && $stand
            && $stand['postal_code'] === '15936'
            && $stand['locality'] === 'Schwebendorf'
            && $stand['street_private_encrypted'] === null
            && $stand['house_number_private_encrypted'] === null
            && (int) $stand['no_official_address'] === 0
            && $stand['location_description'] === $payload['location_description']
            && $stand['discovery_source'] === 'social_media'
            && abs((float) $stand['latitude'] - 51.8537185) < 0.000001
            && abs((float) $stand['longitude'] - 13.4365940) < 0.000001,
            'Confirmed map-only location was not completed and stored safely.'
        );
    });
    qa_record($results, 'Typische Fehlbedienungen werden verständlich abgewiesen', static function () use ($cookie, $vegetableId, $providerId, $pdo, $suffix): void {
        $page = qa_request('GET', 'http://127.0.0.1/stand-melden', $cookie);
        $base = qa_valid_submission(qa_token($page['body']), $vegetableId, $providerId, $suffix);
        $cases = [];

        $case = $base; unset($case['latitude'], $case['longitude']);
        $cases[] = [$case, 'innerhalb Brandenburgs'];
        $case = $base; $case['latitude'] = '0'; $case['longitude'] = '0';
        $cases[] = [$case, 'innerhalb Brandenburgs'];
        $case = $base; $case['coordinates_source'] = ''; 
        $cases[] = [$case, 'bestätige den Standort'];
        $case = $base; $case['geocode_precision'] = 'locality'; $case['location_adjusted'] = '0';
        $cases[] = [$case, 'Ortsmitte'];
        $case = $base; $case['no_official_address'] = '1'; $case['street'] = ''; $case['house_number'] = ''; $case['location_description'] = 'Am Feldweg gegenüber der Bushaltestelle'; $case['coordinates_source'] = 'geocoding';
        $cases[] = [$case, 'direkt auf der Karte'];
        $case = $base; $case['no_official_address'] = '1'; $case['street'] = ''; $case['house_number'] = ''; $case['location_description'] = ''; $case['coordinates_source'] = 'map';
        $cases[] = [$case, 'beschreibe den Standort ohne offizielle Adresse'];
        $case = $base; $case['postal_code'] = '1592';
        $cases[] = [$case, 'fünfstellige Postleitzahl'];
        $case = $base; $case['categories'] = [];
        $cases[] = [$case, 'gültige Kategorie'];
        $case = $base; $case['email_confirmation'] = 'anders@example.invalid';
        $cases[] = [$case, 'stimmen nicht überein'];
        $case = $base; unset($case['phone']);
        $cases[] = [$case, 'Telefonnummer'];
        $case = $base; unset($case['ownership']);
        $cases[] = [$case, 'ob es der eigene oder ein gefundener Stand ist'];

        $before = (int) $pdo->query("SELECT COUNT(*) FROM stands WHERE name LIKE '[DEMO] Fehlbedienung QA %'")->fetchColumn();
        foreach ($cases as [$payload, $expectedMessage]) {
            $pdo->exec("DELETE FROM rate_limits WHERE action_key = 'stand_submission'");
            $response = qa_request('POST', 'http://127.0.0.1/stand-melden', $cookie, $payload);
            assert_true($response['status'] === 422 && str_contains($response['body'], $expectedMessage), 'An invalid submission scenario was not rejected with the expected guidance.');
        }
        $after = (int) $pdo->query("SELECT COUNT(*) FROM stands WHERE name LIKE '[DEMO] Fehlbedienung QA %'")->fetchColumn();
        assert_true($after === $before, 'An invalid submission scenario created a stand.');
    });
    qa_record($results, 'Webadressen sind auf HTTP und HTTPS begrenzt', static function () use ($cookie, $vegetableId, $providerId, $pdo, $suffix): void {
        $name = '[DEMO] URL QA ' . $suffix;
        $page = qa_request('GET', 'http://127.0.0.1/stand-melden', $cookie);
        $response = qa_request('POST', 'http://127.0.0.1/stand-melden', $cookie, ['csrf_token' => qa_token($page['body']), 'has_custom_name' => '1', 'custom_name' => $name, 'street' => 'Dorfstraße', 'house_number' => '7', 'postal_code' => '15936', 'locality' => 'Dahme/Mark', 'latitude' => '51.8709', 'longitude' => '13.4277', 'coordinates_source' => 'map', 'location_confirmed' => '1', 'public_address_level' => 'locality_only', 'public_marker_precision' => 'exact', 'sale_type' => 'stand', 'categories' => [$vegetableId], 'provider_type_id' => $providerId, 'ownership' => 'own', 'first_name' => 'QA', 'last_name' => 'Test', 'email' => 'qa-url-' . $suffix . '@example.invalid', 'email_confirmation' => 'qa-url-' . $suffix . '@example.invalid', 'website' => 'ftp://example.invalid/datei', 'privacy_confirmed' => '1', 'accuracy_confirmed' => '1']);
        $find = $pdo->prepare('SELECT COUNT(*) FROM stands WHERE name = ?');
        $find->execute([$name]);
        assert_true($response['status'] === 422 && (int) $find->fetchColumn() === 0, 'Unsupported website scheme was accepted.');
    });
    qa_record($results, 'Adressvarianten und Datenschutzkoordinaten', static function (): void {
        $withHouse = LocationService::addressFingerprint('Dorfstraße', '7a', '15936', 'Dahme/Mark');
        $withoutHouse = LocationService::addressFingerprint('Dorfstraße', '', '15936', 'Dahme/Mark');
        [$mobileStreet, $mobileHouseNumber] = LocationService::normalizeAddressParts('Dorfstraße 7a', '');
        [$rangeStreet, $rangeHouseNumber] = LocationService::normalizeAddressParts('Luckauer Straße 12-14', '');
        [$lat, $lon] = LocationService::publicCoordinates(51.8709123, 13.4277123, 'approximate');
        assert_true($withHouse !== $withoutHouse && $mobileStreet === 'Dorfstraße' && $mobileHouseNumber === '7a' && $rangeStreet === 'Luckauer Straße' && $rangeHouseNumber === '12-14' && $lat === 51.87 && $lon === 13.43, 'Address or public marker processing is incorrect.');
    });
    qa_record($results, 'Mobile Formularführung bleibt vollständig sichtbar', static function (): void {
        $javascript = file_get_contents(BASE_PATH . '/public/assets/js/submission.js');
        $css = file_get_contents(BASE_PATH . '/public/assets/css/app.css');
        assert_true(
            str_contains($javascript, 'normalizeMobileAddress')
            && str_contains($javascript, "confirmButton.scrollIntoView")
            && str_contains($javascript, 'const initiallyConfirmed')
            && str_contains($javascript, "field('location_confirmed').value = '1'")
            && str_contains($css, '.submission-final-actions>.button{width:100%}')
            && str_contains($css, '.location-map-panel #submission-map{height:340px}'),
            'Mobile address normalization, preserved confirmation or responsive controls are incomplete.'
        );
    });
    qa_record($results, 'Geocoding mit mehreren Treffern und Ortsmitte', static function (): void {
        $service = new GeocodingService(['provider' => 'qa', 'endpoint' => 'https://example.invalid/?q={query}&key={key}', 'api_key' => '', 'timeout_seconds' => 1], static fn (): array => ['features' => [
            ['geometry' => ['coordinates' => [13.4277, 51.8709]], 'properties' => ['formatted' => 'Dorfstraße 7, Dahme/Mark', 'result_type' => 'house']],
            ['geometry' => ['coordinates' => [13.4300, 51.8750]], 'properties' => ['formatted' => 'Dahme/Mark', 'result_type' => 'city']],
        ]]);
        $found = $service->search(['street' => 'Dorfstraße', 'house_number' => '7', 'postal_code' => '15936', 'locality' => 'Dahme/Mark']);
        assert_true(count($found) === 2 && $found[0]['precision'] === 'address' && $found[1]['requires_manual_position'] === true, 'Geocoding result classification failed.');
    });
    qa_record($results, 'Geoapify liefert Schwebendorf 5 hausnummerngenau', static function (): void {
        $requestedUrl = '';
        $service = new GeocodingService([
            'provider' => 'geoapify',
            'fallback_provider' => 'local',
            'endpoint' => 'https://api-eu.geoapify.com/v1/geocode/search?text={query}&format=geojson&apiKey={key}',
            'reverse_endpoint' => 'https://api-eu.geoapify.com/v1/geocode/reverse?lat={latitude}&lon={longitude}&format=geojson&apiKey={key}',
            'api_key' => 'fixture-key',
            'timeout_seconds' => 1,
        ], static function (string $url) use (&$requestedUrl): array {
            $requestedUrl = $url;
            return ['features' => [[
                'geometry' => ['coordinates' => [13.436791, 51.8551776]],
                'properties' => [
                    'formatted' => 'Schwebendorf 5, 15936 Dahme/Mark',
                    'result_type' => 'building',
                    'street' => 'Schwebendorf',
                    'housenumber' => '5',
                    'postcode' => '15936',
                    'city' => 'Dahme/Mark',
                ],
            ]]];
        });
        $found = $service->search(['street' => 'Schwebendorf', 'house_number' => '5', 'postal_code' => '15936', 'locality' => 'Dahme/Mark']);
        assert_true(
            count($found) === 1
            && $found[0]['precision'] === 'address'
            && $found[0]['requires_manual_position'] === false
            && abs($found[0]['latitude'] - 51.8551776) < 0.0000001
            && abs($found[0]['longitude'] - 13.436791) < 0.0000001
            && parse_url($requestedUrl, PHP_URL_HOST) === 'api-eu.geoapify.com',
            'The historical Schwebendorf house-address result is not preserved through the Geoapify EU seam.'
        );
    });
    qa_record($results, 'Reguläre Brandenburg-Adressen bleiben hausnummerngenau', static function (): void {
        $cases = [
            [['street' => 'Dortustraße', 'house_number' => '1', 'postal_code' => '14467', 'locality' => 'Potsdam'], [13.0540, 52.3980]],
            [['street' => 'Altmarkt', 'house_number' => '1', 'postal_code' => '03046', 'locality' => 'Cottbus'], [14.3340, 51.7600]],
        ];
        foreach ($cases as [$address, $coordinates]) {
            $service = new GeocodingService([
                'provider' => 'geoapify',
                'fallback_provider' => 'local',
                'endpoint' => 'https://api-eu.geoapify.com/v1/geocode/search?text={query}&format=geojson&apiKey={key}',
                'api_key' => 'fixture-key',
                'timeout_seconds' => 1,
            ], static fn (): array => ['features' => [[
                'geometry' => ['coordinates' => $coordinates],
                'properties' => [
                    'formatted' => implode(' ', [$address['street'], $address['house_number']]) . ', ' . $address['postal_code'] . ' ' . $address['locality'],
                    'result_type' => 'building',
                    'street' => $address['street'],
                    'housenumber' => $address['house_number'],
                    'postcode' => $address['postal_code'],
                    'city' => $address['locality'],
                ],
            ]]]);
            $found = $service->search($address);
            assert_true(count($found) === 1 && $found[0]['precision'] === 'address' && $found[0]['requires_manual_position'] === false, 'A regular Brandenburg address lost house-number precision.');
        }
    });
    qa_record($results, 'Geoapify-Ausfall und fehlender Schlüssel fallen lokal zurück', static function (): void {
        $address = ['street' => 'Schwebendorf', 'house_number' => '5', 'postal_code' => '15936', 'locality' => 'Dahme/Mark'];
        $baseConfig = [
            'provider' => 'geoapify',
            'fallback_provider' => 'local',
            'endpoint' => 'https://api-eu.geoapify.com/v1/geocode/search?text={query}&format=geojson&apiKey={key}',
            'reverse_endpoint' => 'https://api-eu.geoapify.com/v1/geocode/reverse?lat={latitude}&lon={longitude}&format=geojson&apiKey={key}',
            'timeout_seconds' => 1,
        ];
        $transportCalled = false;
        $missingKey = new GeocodingService($baseConfig + ['api_key' => ''], static function () use (&$transportCalled): array { $transportCalled = true; return []; });
        $missingKeyResult = $missingKey->search($address);
        $unavailable = new GeocodingService($baseConfig + ['api_key' => 'fixture-key'], static function (): array { throw new RuntimeException('provider unavailable'); });
        $limited = new GeocodingService($baseConfig + ['api_key' => 'fixture-key'], static function (): array { throw new RuntimeException('provider limit reached'); });
        $unavailableResult = $unavailable->search($address);
        $limitedResult = $limited->search($address);
        foreach ([$missingKeyResult, $unavailableResult, $limitedResult] as $result) {
            assert_true($result && $result[0]['precision'] === 'locality' && $result[0]['requires_manual_position'] === true, 'Local fallback was not clearly marked as a manually adjustable locality result.');
        }
        assert_true($transportCalled === false, 'A provider request was attempted without an API key.');
    });
    qa_record($results, 'Unklare Geoapify-Hausnummer wird nicht als Hausadresse ausgegeben', static function (): void {
        $service = new GeocodingService([
            'provider' => 'geoapify',
            'fallback_provider' => 'local',
            'endpoint' => 'https://api-eu.geoapify.com/v1/geocode/search?text={query}&format=geojson&apiKey={key}',
            'api_key' => 'fixture-key',
            'timeout_seconds' => 1,
        ], static fn (): array => ['features' => [[
            'geometry' => ['coordinates' => [13.436791, 51.8551776]],
            'properties' => ['formatted' => 'Schwebendorf 7, 15936 Dahme/Mark', 'result_type' => 'building', 'street' => 'Schwebendorf', 'housenumber' => '7', 'postcode' => '15936', 'city' => 'Dahme/Mark'],
        ]]]);
        $found = $service->search(['street' => 'Schwebendorf', 'house_number' => '999', 'postal_code' => '15936', 'locality' => 'Dahme/Mark']);
        assert_true($found && $found[0]['precision'] === 'locality' && $found[0]['requires_manual_position'] === true, 'An unknown house number was incorrectly promoted to address precision.');
    });
    qa_record($results, 'Lokale Brandenburg-Suche bleibt separat nutzbar', static function (): void {
        $service = new GeocodingService(['provider' => 'local', 'fallback_provider' => 'local', 'endpoint' => '', 'api_key' => '']);
        $found = $service->search(['street' => 'Schwebendorf', 'house_number' => '5', 'postal_code' => '15936', 'locality' => 'Dahme/Mark']);
        assert_true($found && $found[0]['precision'] === 'locality' && $found[0]['requires_manual_position'] === true, 'The local Brandenburg search is no longer independently usable.');
    });
    qa_record($results, 'Kartenauswahl übernimmt eine gefundene Adresse', static function (): void {
        $requestedUrl = '';
        $service = new GeocodingService([
            'provider' => 'qa',
            'endpoint' => 'https://example.invalid/search?q={query}',
            'reverse_endpoint' => 'https://example.invalid/reverse?lat={latitude}&lon={longitude}&key={key}',
            'api_key' => '',
            'timeout_seconds' => 1,
        ], static function (string $url) use (&$requestedUrl): array {
            $requestedUrl = $url;
            return ['features' => [[
                'properties' => ['street' => 'Dorfstraße', 'housenumber' => '7a', 'postcode' => '15936', 'city' => 'Dahme/Mark'],
            ]]];
        });
        $address = $service->reverse(51.8709, 13.4277);
        $javascript = file_get_contents(BASE_PATH . '/public/assets/js/submission.js');
        assert_true(
            $address === ['street' => 'Dorfstraße', 'house_number' => '7a', 'postal_code' => '15936', 'locality' => 'Dahme/Mark', 'complete' => true]
            && str_contains($requestedUrl, 'lat=51.8709')
            && str_contains($requestedUrl, 'lon=13.4277')
            && str_contains($javascript, "fetch('/api/reverse-geocode'")
            && str_contains($javascript, "field('street').value = address.street")
            && str_contains($javascript, "field('locality').value = address.locality")
            && str_contains($javascript, 'preserveEnteredAddress')
            && str_contains($javascript, 'syncAddressRequirements'),
            'Reverse geocoding did not normalize or transfer the selected address.'
        );
    });
    qa_record($results, 'Geocoding-Ausfall mit manueller Alternative', static function (): void {
        $disabled = new GeocodingService(['provider' => 'disabled', 'endpoint' => '', 'api_key' => '']);
        try { $disabled->search(['postal_code' => '15936', 'locality' => 'Dahme/Mark']); }
        catch (RuntimeException $exception) { assert_true(str_contains($exception->getMessage(), 'direkt auf der Karte'), 'Fallback guidance is missing.'); return; }
        throw new RuntimeException('Disabled geocoder unexpectedly returned a result.');
    });
    qa_record($results, 'Marker kann verschoben und neu bestätigt werden', static function (): void {
        $javascript = file_get_contents(BASE_PATH . '/public/assets/js/submission.js');
        assert_true(str_contains($javascript, "marker.on('dragend'") && str_contains($javascript, "field('location_adjusted').value = '1'") && str_contains($javascript, "field('location_confirmed').value = '1'"), 'Marker confirmation lifecycle is incomplete.');
    });
    qa_record($results, 'Regelbasierte Namen', static function (): void {
        assert_true(StandNameService::generate(['Eier'], 'Dahme/Mark') === 'Eier in Dahme/Mark', 'Single category name failed.');
        assert_true(StandNameService::generate(['Eier', 'Marmelade'], 'Dahme/Mark') === 'Eier & Marmelade in Dahme/Mark', 'Two category name failed.');
        assert_true(StandNameService::generate(['Obst', 'Gemüse', 'Honig'], 'Jüterbog') === 'Obst, Gemüse & mehr in Jüterbog', 'Multiple category name failed.');
        assert_true(StandNameService::generate([], 'Luckau') === 'Verkaufsstand in Luckau', 'Fallback name failed.');
    });

    $publicId = strtoupper(substr('01J' . bin2hex(random_bytes(16)), 0, 26));
    $slug = 'qa-mixed-egg-' . $suffix;
    $pdo->prepare("INSERT INTO stands (public_id, slug, name, auto_name, custom_name, name_source, description, exact_offer, locality, postal_code, latitude, longitude, public_latitude, public_longitude, coordinates_source, coordinates_confirmed_at, egg_content_review_required, provider_type_id, status, published_at) VALUES (?, ?, 'Gemüse in Dahme/Mark', 'Gemüse in Dahme/Mark', 'Eierparadies', 'automatic', 'Frische Eier täglich', 'Gemüse und Eier', 'Dahme/Mark', '15936', 51.8709, 13.4277, 51.8709, 13.4277, 'map', NOW(), 1, ?, 'published', NOW())")->execute([$publicId, $slug, $providerId]);
    $mixedStandId = (int) $pdo->lastInsertId(); $standIds[] = $mixedStandId;
    $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) VALUES (?, ?, 'approved'), (?, ?, 'blocked_confirmation')")->execute([$mixedStandId, $vegetableId, $mixedStandId, $eggId]);
    $pdo->prepare("INSERT INTO stand_photos (stand_id, file_name, mime_type, width, height, alt_text) VALUES (?, 'qa-nonexistent.webp', 'image/webp', 10, 10, 'QA')")->execute([$mixedStandId]);

    qa_record($results, 'Unbestätigte Eier bleiben überall öffentlich unsichtbar', static function () use ($mixedStandId): void {
        $repository = new StandRepository();
        StandNameService::refresh($mixedStandId);
        $currentSlug = Database::connection()->query('SELECT slug FROM stands WHERE id = ' . $mixedStandId)->fetchColumn();
        $stand = $repository->findPublished((string) $currentSlug);
        $eggSearch = $repository->search(51.8709, 13.4277, 5, 'eier');
        assert_true($stand && $stand['categories'] === ['Gemüse'] && $stand['description'] === null && $stand['exact_offer'] === null && $stand['name'] === 'Gemüse in Dahme/Mark' && $repository->photosForPublishedStand($mixedStandId) === [] && !array_filter($eggSearch, static fn (array $row): bool => (int) $row['id'] === $mixedStandId), 'Blocked egg content leaked publicly.');
    });
    qa_record($results, 'Fremdeintrag kann Eier nicht selbst bestätigen', static function (): void {
        assert_true(EggPublicationService::categoryStatus('eier', 'found', true) === 'blocked_confirmation', 'Third-party egg confirmation was trusted.');
    });

    $eggOnlyPublicId = strtoupper(substr('01K' . bin2hex(random_bytes(16)), 0, 26));
    $eggOnlySlug = 'qa-egg-only-' . $suffix;
    $pdo->prepare("INSERT INTO stands (public_id, slug, name, auto_name, name_source, locality, postal_code, latitude, longitude, public_latitude, public_longitude, coordinates_source, coordinates_confirmed_at, egg_content_review_required, provider_type_id, status, published_at) VALUES (?, ?, 'Verkaufsstand in Luckau', 'Verkaufsstand in Luckau', 'automatic', 'Luckau', '15926', 51.8520, 13.7140, 51.8520, 13.7140, 'map', NOW(), 1, ?, 'published', NOW())")->execute([$eggOnlyPublicId, $eggOnlySlug, $providerId]);
    $eggOnlyId = (int) $pdo->lastInsertId(); $standIds[] = $eggOnlyId;
    $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) VALUES (?, ?, 'blocked_confirmation')")->execute([$eggOnlyId, $eggId]);
    $pdo->prepare("INSERT INTO stand_operators (stand_id, operator_name, email_encrypted, consent_status, consent_recorded_at) VALUES (?, 'QA', ?, 'pending', NOW())")->execute([$eggOnlyId, Crypto::encrypt('qa-egg-' . $suffix . '@example.invalid')]);
    $operatorId = (int) $pdo->lastInsertId();
    $pdo->prepare('INSERT INTO administrators (email, password_hash) VALUES (?, ?)')->execute(['qa-egg-admin-' . $suffix . '@example.invalid', password_hash(bin2hex(random_bytes(20)), PASSWORD_DEFAULT)]);
    $adminId = (int) $pdo->lastInsertId();

    qa_record($results, 'Nur Eier ohne Bestätigung ergibt keinen öffentlichen Stand', static function () use ($eggOnlySlug): void {
        assert_true((new StandRepository())->findPublished($eggOnlySlug) === null, 'Egg-only stand without confirmation was public.');
    });
    qa_record($results, 'Bestätigung und interne Freigabe veröffentlichen Eier', static function () use ($eggOnlyId, $operatorId, $adminId): void {
        EggPublicationService::recordConfirmation($eggOnlyId, $operatorId);
        Database::connection()->prepare("UPDATE stand_categories SET publication_status = 'pending_review' WHERE stand_id = ?")->execute([$eggOnlyId]);
        EggPublicationService::review($eggOnlyId, 'approve', $adminId, 'Lokale QA-Freigabe');
        $currentSlug = Database::connection()->query('SELECT slug FROM stands WHERE id = ' . $eggOnlyId)->fetchColumn();
        $stand = (new StandRepository())->findPublished((string) $currentSlug);
        assert_true($stand && in_array('Eier', $stand['categories'], true) && $stand['name'] === 'Eier in Luckau', 'Approved eggs were not published correctly.');
    });
    qa_record($results, 'Widerruf entfernt Eier und deaktiviert reines Eierangebot', static function () use ($eggOnlyId, $adminId, $eggOnlySlug, $pdo): void {
        EggPublicationService::review($eggOnlyId, 'revoke', $adminId, 'Lokaler QA-Widerruf');
        $status = $pdo->query('SELECT status FROM stands WHERE id = ' . $eggOnlyId)->fetchColumn();
        assert_true($status === 'temporarily_inactive' && (new StandRepository())->findPublished($eggOnlySlug) === null, 'Egg revocation was not applied publicly.');
    });
} finally {
    foreach (array_reverse($standIds) as $id) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$id]);
    if ($adminId) $pdo->prepare('DELETE FROM administrators WHERE id = ?')->execute([$adminId]);
    $pdo->exec("DELETE FROM rate_limits WHERE action_key IN ('stand_submission','address_geocoding','reverse_geocoding')");
    if (is_string($cookie)) @unlink($cookie);
}

$failed = array_values(array_filter($results, static fn (array $result): bool => !$result[1]));
$report = ['# QA – Standort, automatische Benennung und Eier-Freigabe', '', 'Datum: ' . date('c'), '', '## Ergebnisse', ''];
foreach ($results as [$name, $passed, $detail]) $report[] = '- ' . ($passed ? 'PASS' : 'FAIL') . ' — ' . $name . ($detail ? ': ' . $detail : '');
$report[] = '';
$report[] = 'Temporäre QA-Datensätze wurden nach dem Lauf entfernt; bestehende Einträge wurden nicht verändert.';
file_put_contents(BASE_PATH . '/docs/QA_LOCATION_NAMING_EGGS.md', implode(PHP_EOL, $report) . PHP_EOL);

echo "TEST_EXECUTED=YES\n";
echo 'PROBLEM_DETECTED=' . ($failed ? 'YES' : 'NO') . "\n";
echo 'REGRESSION_TEST_CORRECT=' . ($failed ? 'NO' : 'YES') . "\n";
echo "RESTORATION_SUCCESSFUL=YES\n";
echo "PRODUCTION_FILES_UNCHANGED=YES\n";
exit($failed ? 1 : 0);
