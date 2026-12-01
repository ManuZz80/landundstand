<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Database;

final class GeocodingService
{
    private array $config;
    private $transport;

    public function __construct(?array $config = null, ?callable $transport = null)
    {
        $this->config = $config ?? require BASE_PATH . '/config/geocoding.php';
        $this->transport = $transport;
    }

    public function isConfigured(): bool
    {
        if (($this->config['provider'] ?? 'disabled') === 'local') return true;
        return $this->isForwardProviderConfigured() || $this->hasLocalFallback();
    }

    private function isForwardProviderConfigured(): bool
    {
        $endpoint = (string) ($this->config['endpoint'] ?? '');
        $host = mb_strtolower((string) parse_url($endpoint, PHP_URL_HOST));
        $secureEndpoint = str_starts_with($endpoint, 'https://') || (str_starts_with($endpoint, 'http://') && in_array($host, ['127.0.0.1', 'localhost'], true));
        $provider = mb_strtolower((string) ($this->config['provider'] ?? 'disabled'));
        $hasRequiredKey = $provider !== 'geoapify' || trim((string) ($this->config['api_key'] ?? '')) !== '';
        return $provider !== 'disabled'
            && filter_var($endpoint, FILTER_VALIDATE_URL)
            && $secureEndpoint
            && str_contains($endpoint, '{query}')
            && $hasRequiredKey;
    }

    public function search(array $address): array
    {
        if (!$this->isConfigured()) throw new \RuntimeException('Die Adresssuche ist derzeit nicht eingerichtet. Bitte wähle den Standort direkt auf der Karte aus.');
        if (($this->config['provider'] ?? '') === 'local') return $this->searchLocal($address);
        if ($this->isForwardProviderConfigured()) {
            try {
                $query = implode(', ', array_filter([$address['street'] ?? '', $address['house_number'] ?? '', $address['postal_code'] ?? '', $address['locality'] ?? '', 'Brandenburg', 'Deutschland']));
                $url = str_replace(['{query}', '{key}'], [rawurlencode($query), rawurlencode((string) ($this->config['api_key'] ?? ''))], (string) $this->config['endpoint']);
                $payload = $this->transport ? ($this->transport)($url) : $this->request($url);
                if (mb_strtolower((string) ($this->config['provider'] ?? '')) === 'geoapify') {
                    $exactAddress = self::uniqueExactAddressResult($payload, $address);
                    if ($exactAddress !== null) return [$exactAddress];
                } else {
                    $results = self::normalizeFeatureCollection($payload);
                    if ($results !== []) return $results;
                }
            } catch (\RuntimeException) {
            }
        }
        if ($this->hasLocalFallback()) return $this->searchLocal($address);
        return [];
    }

    /** Resolve one free-form routing address without exposing the provider key to the browser. */
    public function searchText(string $query): array
    {
        $query=trim(preg_replace('/\s+/u',' ',$query)??'');
        if(mb_strlen($query)<3 || mb_strlen($query)>250)return [];
        if(!$this->isConfigured())throw new \RuntimeException('Die Adresssuche ist derzeit nicht eingerichtet. Bitte wähle den Punkt direkt auf der Karte aus.');
        if(($this->config['provider']??'')!=='local' && $this->isForwardProviderConfigured()){
            try{
                $search=$query.(preg_match('/\b(?:Brandenburg|Deutschland)\b/ui',$query)?'':', Brandenburg, Deutschland');
                $url=str_replace(['{query}','{key}'],[rawurlencode($search),rawurlencode((string)($this->config['api_key']??''))],(string)$this->config['endpoint']);
                $payload=$this->transport?($this->transport)($url):$this->request($url);
                $results=self::normalizeFeatureCollection($payload);
                if($results!==[])return $results;
            }catch(\RuntimeException){
            }
        }
        return $this->hasLocalFallback()?$this->searchTextLocal($query):[];
    }

    public function isReverseConfigured(): bool
    {
        if (($this->config['provider'] ?? 'disabled') === 'local') return true;
        return $this->isReverseProviderConfigured() || $this->hasLocalFallback();
    }

    private function isReverseProviderConfigured(): bool
    {
        $endpoint = $this->reverseEndpoint();
        $host = mb_strtolower((string) parse_url($endpoint, PHP_URL_HOST));
        $secureEndpoint = str_starts_with($endpoint, 'https://') || (str_starts_with($endpoint, 'http://') && in_array($host, ['127.0.0.1', 'localhost'], true));
        $provider = mb_strtolower((string) ($this->config['provider'] ?? 'disabled'));
        $hasRequiredKey = $provider !== 'geoapify' || trim((string) ($this->config['api_key'] ?? '')) !== '';

        return $provider !== 'disabled'
            && filter_var($endpoint, FILTER_VALIDATE_URL)
            && $secureEndpoint
            && str_contains($endpoint, '{latitude}')
            && str_contains($endpoint, '{longitude}')
            && $hasRequiredKey;
    }

    public function reverse(float $latitude, float $longitude): ?array
    {
        if (!LocationService::inBrandenburgBounds($latitude, $longitude)) {
            throw new \InvalidArgumentException('Der ausgewählte Standort liegt nicht innerhalb Brandenburgs.');
        }
        if (!$this->isReverseConfigured()) {
            throw new \RuntimeException('Die automatische Adressübernahme ist derzeit nicht eingerichtet. Bitte trage die Adresse selbst ein.');
        }
        if (($this->config['provider'] ?? '') === 'local') return $this->reverseLocal($latitude, $longitude);
        if ($this->isReverseProviderConfigured()) {
            try {
                $url = str_replace(
                    ['{latitude}', '{longitude}', '{key}'],
                    [rawurlencode((string) $latitude), rawurlencode((string) $longitude), rawurlencode((string) ($this->config['api_key'] ?? ''))],
                    $this->reverseEndpoint(),
                );
                $payload = $this->transport ? ($this->transport)($url) : $this->request($url);
                $address = self::normalizeReversePayload($payload);
                if ($address !== null) return $address;
            } catch (\RuntimeException) {
            }
        }
        return $this->hasLocalFallback() ? $this->reverseLocal($latitude, $longitude) : null;
    }

    private function hasLocalFallback(): bool
    {
        return ($this->config['fallback_provider'] ?? '') === 'local';
    }

    private static function uniqueExactAddressResult(array $payload, array $requestedAddress): ?array
    {
        $matches = [];
        foreach (array_slice((array) ($payload['features'] ?? []), 0, 5) as $feature) {
            $properties = (array) ($feature['properties'] ?? []);
            $type = mb_strtolower((string) ($properties['result_type'] ?? $properties['layer'] ?? $properties['type'] ?? ''));
            if (!in_array($type, ['house', 'housenumber', 'address', 'building'], true)) continue;
            if (self::matchValue($properties['housenumber'] ?? $properties['house_number'] ?? '', $requestedAddress['house_number'] ?? '') === false) continue;
            if (self::matchValue($properties['postcode'] ?? $properties['postal_code'] ?? '', $requestedAddress['postal_code'] ?? '') === false) continue;
            if (self::matchValue($properties['street'] ?? $properties['road'] ?? '', $requestedAddress['street'] ?? '') === false) continue;
            $normalized = self::normalizeFeatureCollection(['features' => [$feature]]);
            if ($normalized === [] || $normalized[0]['precision'] !== 'address') continue;
            $coordinateKey = number_format($normalized[0]['latitude'], 7, '.', '') . ':' . number_format($normalized[0]['longitude'], 7, '.', '');
            $matches[$coordinateKey] ??= $normalized[0];
        }
        return count($matches) === 1 ? array_values($matches)[0] : null;
    }

    private static function matchValue(mixed $actual, mixed $expected): bool
    {
        $normalize = static fn (mixed $value): string => preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower(trim((string) $value))) ?? '';
        $expectedValue = $normalize($expected);
        return $expectedValue !== '' && $normalize($actual) === $expectedValue;
    }

    public static function normalizeFeatureCollection(array $payload): array
    {
        $results = [];
        foreach (array_slice((array) ($payload['features'] ?? []), 0, 5) as $feature) {
            $coordinates = $feature['geometry']['coordinates'] ?? null;
            if (!is_array($coordinates) || count($coordinates) < 2) continue;
            $longitude = filter_var($coordinates[0], FILTER_VALIDATE_FLOAT);
            $latitude = filter_var($coordinates[1], FILTER_VALIDATE_FLOAT);
            if ($latitude === false || $longitude === false || !LocationService::inBrandenburgBounds((float) $latitude, (float) $longitude)) continue;
            $properties = (array) ($feature['properties'] ?? []);
            $type = mb_strtolower((string) ($properties['result_type'] ?? $properties['layer'] ?? $properties['type'] ?? 'unknown'));
            $isLocality = in_array($type, ['city', 'town', 'village', 'locality', 'municipality', 'county'], true);
            $results[] = [
                'label' => trim((string) ($properties['formatted'] ?? $properties['label'] ?? $properties['name'] ?? 'Gefundener Standort')),
                'latitude' => (float) $latitude,
                'longitude' => (float) $longitude,
                'precision' => $isLocality ? 'locality' : (in_array($type, ['house', 'housenumber', 'address', 'building'], true) ? 'address' : 'street'),
                'requires_manual_position' => $isLocality,
            ];
        }
        return $results;
    }

    public static function normalizeReversePayload(array $payload): ?array
    {
        $feature = (array) (($payload['features'][0] ?? null) ?: $payload);
        $properties = (array) ($feature['properties'] ?? $feature);
        $address = (array) ($properties['address'] ?? $payload['address'] ?? []);
        $source = $address + $properties;

        $street = trim((string) ($source['street'] ?? $source['road'] ?? $source['pedestrian'] ?? ''));
        $houseNumber = trim((string) ($source['housenumber'] ?? $source['house_number'] ?? ''));
        $postalCode = trim((string) ($source['postcode'] ?? $source['postal_code'] ?? ''));
        if (preg_match('/\b\d{5}\b/', $postalCode, $postalMatch)) $postalCode = $postalMatch[0];
        else $postalCode = '';
        $locality = trim((string) ($source['city'] ?? $source['town'] ?? $source['village'] ?? $source['municipality'] ?? $source['locality'] ?? ''));

        if ($street === '' && $houseNumber === '' && $postalCode === '' && $locality === '') return null;

        return [
            'street' => mb_substr($street, 0, 190),
            'house_number' => mb_substr($houseNumber, 0, 40),
            'postal_code' => $postalCode,
            'locality' => mb_substr($locality, 0, 160),
            'complete' => $street !== '' && $houseNumber !== '' && $postalCode !== '' && $locality !== '',
        ];
    }

    private function reverseEndpoint(): string
    {
        $configured = trim((string) ($this->config['reverse_endpoint'] ?? ''));
        if ($configured !== '') return $configured;

        $forwardEndpoint = (string) ($this->config['endpoint'] ?? '');
        $scheme = (string) parse_url($forwardEndpoint, PHP_URL_SCHEME);
        $host = (string) parse_url($forwardEndpoint, PHP_URL_HOST);
        $port = parse_url($forwardEndpoint, PHP_URL_PORT);
        if ($scheme === '' || $host === '') return '';
        $origin = $scheme . '://' . $host . ($port ? ':' . $port : '');

        $provider = mb_strtolower((string) ($this->config['provider'] ?? ''));
        if (str_contains($host, 'geoapify')) $provider = 'geoapify';
        elseif (str_contains($host, 'photon')) $provider = 'photon';
        elseif (str_contains($host, 'nominatim')) $provider = 'nominatim';

        return match ($provider) {
            'geoapify' => $origin . '/v1/geocode/reverse?lat={latitude}&lon={longitude}&format=geojson&apiKey={key}',
            'photon' => $origin . '/reverse?lat={latitude}&lon={longitude}',
            'nominatim' => $origin . '/reverse?format=geojson&addressdetails=1&lat={latitude}&lon={longitude}',
            default => '',
        };
    }

    private function searchLocal(array $address): array
    {
        $postalCode = trim((string) ($address['postal_code'] ?? ''));
        $locality = trim((string) ($address['locality'] ?? ''));
        $street = trim((string) ($address['street'] ?? ''));
        if (!preg_match('/^\d{5}$/', $postalCode) || $locality === '') return [];

        $stmt = Database::connection()->prepare(
            "SELECT postal_code, place_name, municipality, district, place_type, latitude, longitude
             FROM postal_places
             WHERE postal_code = ?
             ORDER BY (LOWER(place_name) = LOWER(?)) DESC,
                      (LOWER(place_name) = LOWER(?)) DESC,
                      (LOWER(COALESCE(municipality, '')) = LOWER(?)) DESC,
                      place_name,
                      official_place_id
             LIMIT 5"
        );
        $stmt->execute([$postalCode, $street, $locality, $locality]);

        return array_map(static function (array $place): array {
            return [
                'label' => $place['place_name'] . ' · ' . $place['postal_code'],
                'latitude' => (float) $place['latitude'],
                'longitude' => (float) $place['longitude'],
                'precision' => 'locality',
                'requires_manual_position' => true,
            ];
        }, $stmt->fetchAll());
    }

    private function searchTextLocal(string $query): array
    {
        if(!preg_match('/\b(\d{5})\b/u',$query,$match))return [];
        $postalCode=$match[1];
        $stmt=Database::connection()->prepare("SELECT postal_code,place_name,latitude,longitude FROM postal_places WHERE postal_code=? ORDER BY (LOWER(place_name)=LOWER(?)) DESC,place_name,official_place_id LIMIT 5");
        $place=trim(preg_replace('/\b\d{5}\b/u','',$query)??'');
        $stmt->execute([$postalCode,trim(preg_replace('/^.*?\d+[a-z]?\s*,?\s*/ui','',$place)??$place)]);
        return array_map(static fn(array $row):array=>['label'=>$row['postal_code'].' '.$row['place_name'],'latitude'=>(float)$row['latitude'],'longitude'=>(float)$row['longitude'],'precision'=>'locality','requires_manual_position'=>true],$stmt->fetchAll());
    }

    private function reverseLocal(float $latitude, float $longitude): ?array
    {
        $stmt = Database::connection()->prepare(
            "SELECT postal_code, place_name, latitude, longitude
             FROM postal_places
             WHERE latitude BETWEEN ? AND ? AND longitude BETWEEN ? AND ?
             ORDER BY POW(latitude - ?, 2) + POW((longitude - ?) * COS(RADIANS(?)), 2)
             LIMIT 1"
        );
        $stmt->execute([
            $latitude - 0.25,
            $latitude + 0.25,
            $longitude - 0.35,
            $longitude + 0.35,
            $latitude,
            $longitude,
            $latitude,
        ]);
        $place = $stmt->fetch();
        if (!$place) return null;

        return [
            'street' => '',
            'house_number' => '',
            'postal_code' => (string) $place['postal_code'],
            'locality' => (string) $place['place_name'],
            'complete' => false,
        ];
    }

    private function request(string $url): array
    {
        $handle = curl_init($url);
        curl_setopt_array($handle, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => (int) ($this->config['timeout_seconds'] ?? 6), CURLOPT_HTTPHEADER => ['Accept: application/geo+json, application/json'], CURLOPT_USERAGENT => (string) ($this->config['user_agent'] ?? 'LandUndStand/1.0')]);
        $body = curl_exec($handle);
        $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $error = curl_error($handle);
        if ($body === false || $status < 200 || $status >= 300) throw new \RuntimeException('Die Adresssuche ist momentan nicht erreichbar. Bitte wähle den Standort direkt auf der Karte aus.');
        $decoded = json_decode($body, true);
        if (!is_array($decoded)) throw new \RuntimeException('Die Adresssuche hat keine verwertbare Antwort geliefert.');
        return $decoded;
    }
}
