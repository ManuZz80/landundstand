<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\StandRepository;

final class PublicStandSearchService
{
    public function search(array $query, bool $complete = false): array
    {
        $search = trim((string) ($query['q'] ?? ''));
        $radius = (int) ($query['radius'] ?? 20);
        if (!in_array($radius, [5, 10, 20, 50, 100], true)) {
            return $this->error('Ungültiger Suchradius.', 422);
        }
        $category = trim((string) ($query['category'] ?? '')) ?: null;
        $standName = trim((string) ($query['stand_name'] ?? '')) ?: null;
        if ($standName !== null && (mb_strlen($standName) < 2 || mb_strlen($standName) > 100)) {
            return $this->error('Der Standname muss zwischen 2 und 100 Zeichen lang sein.', 422);
        }
        $keyword = trim((string) ($query['keyword'] ?? '')) ?: null;
        if ($keyword !== null && (mb_strlen($keyword) < 2 || mb_strlen($keyword) > 100)) {
            return $this->error('Der Suchbegriff muss zwischen 2 und 100 Zeichen lang sein.', 422);
        }
        if ($keyword !== null) $keyword = SeasonCalendar::canonicalSearchTerm($keyword);
        $saleType = trim((string) ($query['sale_type'] ?? '')) ?: null;
        if ($saleType !== null && !array_key_exists($saleType, sale_type_options())) {
            return $this->error('Ungültiger Standorttyp.', 422);
        }
        $organicFilter = trim((string) ($query['organic'] ?? ''));
        if (!in_array($organicFilter, ['', 'yes'], true)) {
            return $this->error('Ungültiger Filter für Bio-Angaben.', 422);
        }
        $organic = $organicFilter === 'yes' ? true : null;
        $lat = $this->coordinate($query, 'lat');
        $lon = $this->coordinate($query, 'lon');
        if ($lat === false || $lon === false || (($lat === null) !== ($lon === null))) {
            return $this->error('Ungültige Koordinaten.', 422);
        }

        $repository = new StandRepository();
        $place = null;
        $postalCodeSearch = false;
        $officialPlaceId = trim((string) ($query['place_id'] ?? ''));

        if ($officialPlaceId !== '') {
            if (!preg_match('/^\d{12}$/', $officialPlaceId)) {
                return $this->error('Ungültige Ortskennung.', 422);
            }
            $place = $repository->resolveOfficialPlace($officialPlaceId);
            if (!$place) {
                return $this->error('Der ausgewählte Ort ist nicht mehr verfügbar.', 404);
            }
            $lat = (float) $place['latitude'];
            $lon = (float) $place['longitude'];
        } elseif ($search !== '' && ($lat === null || $lon === null)) {
            if (!preg_match('/^\d{5}$/', $search) && mb_strlen($search) < 2) {
                return $this->error('Bitte eine fünfstellige Postleitzahl oder mindestens zwei Buchstaben eingeben.', 422);
            }
            $postalCodeSearch = preg_match('/^\d{5}$/', $search) === 1;
            $places = $postalCodeSearch ? [] : $repository->resolvePlace($search);
            $place = $postalCodeSearch ? $repository->resolvePostalCode($search) : ($places[0] ?? null);
            if (!$place) {
                return $this->error('Der Ort ist in der lokalen Ortsdatenbasis noch nicht enthalten.', 404);
            }
            $lat = (float) $place['latitude'];
            $lon = (float) $place['longitude'];
        }

        if (($lat !== null && ($lat < -90 || $lat > 90)) || ($lon !== null && ($lon < -180 || $lon > 180))) {
            return $this->error('Ungültige Koordinaten.', 422);
        }

        $bounds = null;
        if (isset($query['bbox'])) {
            $parts = array_map('floatval', explode(',', (string) $query['bbox']));
            if (count($parts) === 4 && $parts[0] < $parts[2] && $parts[1] < $parts[3]) {
                $bounds = $parts;
            }
        }

        $product = $query['saisonprodukt'] ?? null;
        if ($product !== null && (!is_string($product) || SeasonCalendar::lookup($product)===null)) return $this->error('Unbekanntes Saisonprodukt.', 422);
        $season = is_string($product) ? SeasonCalendar::lookup($product) : null;
        $data = $postalCodeSearch
            ? $repository->searchByPostalCode($search, $radius, $category, $bounds, $keyword, $saleType, $season, $organic, $standName, $complete)
            : $repository->search($lat !== null ? (float) $lat : null, $lon !== null ? (float) $lon : null, $radius, $category, $bounds, $keyword, $saleType, $season, $organic, $standName, $complete);

        return [
            'status' => 200,
            'data' => $data,
            'search_origin' => $place ? [
                'official_place_id' => $place['official_place_id'] ?? null,
                'postal_code' => $place['postal_code'],
                'place_name' => $place['place_name'],
                'latitude' => (float) $place['latitude'],
                'longitude' => (float) $place['longitude'],
            ] : ($lat !== null && $lon !== null ? [
                'official_place_id' => null,
                'postal_code' => '',
                'place_name' => $search !== '' ? $search : 'Mein Standort',
                'latitude' => (float) $lat,
                'longitude' => (float) $lon,
            ] : null),
            'notice' => 'Keine Treffer bedeuten nur, dass derzeit keine passenden veröffentlichten Einträge vorliegen.',
        ];
    }

    private function coordinate(array $query, string $key): float|false|null
    {
        if (!isset($query[$key]) || trim((string) $query[$key]) === '') {
            return null;
        }
        return filter_var($query[$key], FILTER_VALIDATE_FLOAT);
    }

    private function error(string $message, int $status): array
    {
        return ['status' => $status, 'error' => $message];
    }
}
