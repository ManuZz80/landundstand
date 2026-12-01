<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;
use PDO;

final class StandRepository
{
    public const SITEMAP_PAGE_SIZE = 1000;

    public function categories(): array
    {
        return Database::connection()->query('SELECT id, slug, name, icon FROM categories WHERE is_active = 1 ORDER BY sort_order, name')->fetchAll();
    }

    public function providerTypes(): array
    {
        return Database::connection()->query('SELECT id, slug, public_label FROM provider_types WHERE is_active = 1 ORDER BY sort_order, public_label')->fetchAll();
    }

    public function resolvePlace(string $query): array
    {
        $pdo = Database::connection();
        if (preg_match('/^\d{5}$/', $query)) {
            $stmt = $pdo->prepare('SELECT * FROM postal_places WHERE postal_code = ? ORDER BY place_name LIMIT 10');
            $stmt->execute([$query]);
        } else {
            $prefix = $this->likePattern($query);
            $stmt = $pdo->prepare("SELECT * FROM postal_places WHERE place_name LIKE ? ESCAPE '=' OR sorbian_name LIKE ? ESCAPE '=' OR municipality LIKE ? ESCAPE '=' ORDER BY (LOWER(place_name) = LOWER(?)) DESC, place_name, municipality, official_place_id LIMIT 10");
            $stmt->execute([$prefix, $prefix, $prefix, $query]);
        }
        $places = $stmt->fetchAll();
        return $places ?: $this->fuzzyPlaces($query, 10);
    }

    public function resolveOfficialPlace(string $officialPlaceId): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM postal_places WHERE official_place_id = ? LIMIT 1');
        $stmt->execute([$officialPlaceId]);
        $place = $stmt->fetch();
        return $place ?: null;
    }

    public function autocompletePlaces(string $query, int $limit = 10): array
    {
        $query = trim($query);
        if (mb_strlen($query) < 2) return [];
        $limit = max(1, min(20, $limit));
        $prefix = $this->likePattern($query);
        $stmt = Database::connection()->prepare("SELECT official_place_id, postal_code, place_name, sorbian_name, municipality, district, place_type, latitude, longitude FROM postal_places WHERE place_name LIKE ? ESCAPE '=' OR sorbian_name LIKE ? ESCAPE '=' OR municipality LIKE ? ESCAPE '=' OR postal_code LIKE ? ESCAPE '=' ORDER BY (LOWER(place_name) = LOWER(?)) DESC, (postal_code = ?) DESC, place_name, municipality, official_place_id LIMIT {$limit}");
        $stmt->execute([$prefix, $prefix, $prefix, $prefix, $query, $query]);
        $places = $stmt->fetchAll();
        if (!$places) $places = $this->fuzzyPlaces($query, $limit);
        return array_map(static function (array $place): array {
            $typeLabels = ['AFG' => 'Gemeinde', 'AFS' => 'Stadt', 'GEM' => 'Gemeinde', 'GTL' => 'Gemeindeteil', 'KFS' => 'Kreisfreie Stadt', 'MVG' => 'Verbandsgemeinde', 'OTL' => 'Ortsteil', 'STD' => 'Stadt', 'SVG' => 'Verbandsgemeinde', 'WPL' => 'Wohnplatz'];
            $context = [];
            if ($place['municipality'] && $place['municipality'] !== $place['place_name']) $context[] = $place['municipality'];
            if ($place['postal_code'] !== '') $context[] = $place['postal_code'];
            if ($place['district'] && !$context) $context[] = $place['district'];
            $typeLabel = $typeLabels[$place['place_type'] ?? ''] ?? null;
            return [
                'official_place_id' => $place['official_place_id'],
                'place_name' => $place['place_name'],
                'postal_code' => $place['postal_code'],
                'label' => $place['place_name'] . ($typeLabel ? ' (' . $typeLabel . ')' : '') . ($context ? ' · ' . implode(' · ', $context) : ''),
                'latitude' => (float) $place['latitude'],
                'longitude' => (float) $place['longitude'],
            ];
        }, $places);
    }

    /** Typo fallback shared by suggestions and the submitted location search. */
    private function fuzzyPlaces(string $query, int $limit): array
    {
        if (mb_strlen($query) > 100 || preg_match('/[0-9]/', $query)) return [];
        $needle = $this->normalizeSearchName($query);
        $threshold = $this->fuzzyNameThreshold(strlen($needle));
        if ($threshold === 0) return [];
        $rows = Database::connection()->query('SELECT official_place_id, postal_code, place_name, sorbian_name, municipality, district, place_type, latitude, longitude FROM postal_places ORDER BY place_name, municipality, official_place_id')->fetchAll();
        $matches = [];
        foreach ($rows as $index => $place) {
            $best = PHP_INT_MAX;
            foreach (['place_name', 'sorbian_name', 'municipality'] as $fieldIndex => $field) {
                $name = $this->normalizeSearchName((string) ($place[$field] ?? ''));
                if ($name === '') continue;
                // A full name or name part, never an arbitrary fragment of another town.
                $candidates = array_unique(array_merge([$name], explode(' ', $name)));
                foreach ($candidates as $candidate) {
                    if (abs(strlen($candidate) - strlen($needle)) > $threshold) continue;
                    $distance = levenshtein($needle, $candidate);
                    if ($distance <= $threshold) $best = min($best, $distance * 10 + $fieldIndex * 2 + ($candidate === $name ? 0 : 1));
                }
            }
            if ($best !== PHP_INT_MAX) $matches[] = ['score' => $best, 'index' => $index, 'place' => $place];
        }
        usort($matches, static fn(array $a, array $b): int => [$a['score'], $a['index']] <=> [$b['score'], $b['index']]);
        return array_column(array_slice($matches, 0, $limit), 'place');
    }

    public function resolvePostalCode(string $postalCode): ?array
    {
        $stmt = Database::connection()->prepare("SELECT postal_code, CONCAT('PLZ ', postal_code) AS place_name, AVG(latitude) AS latitude, AVG(longitude) AS longitude FROM postal_places WHERE postal_code = ? GROUP BY postal_code LIMIT 1");
        $stmt->execute([$postalCode]);
        $place = $stmt->fetch();

        return $place ?: null;
    }

    private function likePattern(string $value): string
    {
        return '%' . str_replace(['=', '%', '_'], ['==', '=%', '=_'], trim($value)) . '%';
    }

    public function search(?float $lat, ?float $lon, int $radius, ?string $category, ?array $bounds = null, ?string $keyword = null, ?string $saleType = null, ?array $season = null, ?bool $organic = null, ?string $standName = null, bool $complete = false): array
    {
        $params = [];
        $distanceSql = 'NULL';
        if ($lat !== null && $lon !== null) {
            $distanceSql = 'MIN(6371.0088 * 2 * ASIN(SQRT(POWER(SIN(RADIANS(COALESCE(rs.latitude, s.public_latitude, s.latitude) - :lat) / 2), 2) + COS(RADIANS(:lat2)) * COS(RADIANS(COALESCE(rs.latitude, s.public_latitude, s.latitude))) * POWER(SIN(RADIANS(COALESCE(rs.longitude, s.public_longitude, s.longitude) - :lon) / 2), 2))))';
            $params['lat'] = $lat;
            $params['lat2'] = $lat;
            $params['lon'] = $lon;
        }

        return $this->runSearch($distanceSql, $params, $lat !== null && $lon !== null, $radius, $category, $bounds, '', $keyword, $saleType, [], false, $season, null, $organic, $standName, $complete);
    }

    public function favorites(array $ids): array
    {
        return $this->runSearch('NULL', [], false, 20, null, null, '', null, null, [], false, null, $ids);
    }

    public function searchProductLanding(string $category, array $evidenceTerms = []): array
    {
        return $this->runSearch('NULL', [], false, 20, $category, null, '', null, null, $evidenceTerms, true);
    }

    public function countProductLanding(string $category, array $evidenceTerms = []): int
    {
        $params = ['category' => $category];
        $where = [
            "s.status = 'published'",
            "s.name NOT LIKE '[DEMO]%'",
            "EXISTS (SELECT 1 FROM stand_categories landing_sc JOIN categories landing_c ON landing_c.id = landing_sc.category_id WHERE landing_sc.stand_id = s.id AND landing_sc.publication_status = 'approved' AND landing_c.slug = :category)",
        ];
        if ($evidenceTerms !== []) {
            $evidence = [];
            foreach (array_values($evidenceTerms) as $index => $term) {
                $key = 'count_evidence_' . $index;
                $evidence[] = "(s.exact_offer LIKE :{$key}_offer ESCAPE '=' OR s.description LIKE :{$key}_description ESCAPE '=' OR EXISTS (SELECT 1 FROM stand_products evidence_product WHERE evidence_product.stand_id = s.id AND evidence_product.name LIKE :{$key}_product ESCAPE '='))";
                $pattern = $this->likePattern((string) $term);
                $params[$key . '_offer'] = $pattern;
                $params[$key . '_description'] = $pattern;
                $params[$key . '_product'] = $pattern;
            }
            $where[] = '(' . implode(' OR ', $evidence) . ')';
        }
        $stmt = Database::connection()->prepare('SELECT COUNT(*) FROM stands s WHERE ' . implode(' AND ', $where));
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function searchByPostalCode(string $postalCode, int $radius, ?string $category, ?array $bounds = null, ?string $keyword = null, ?string $saleType = null, ?array $season = null, ?bool $organic = null, ?string $standName = null, bool $complete = false): array
    {
        $distanceSql = 'MIN(6371.0088 * 2 * ASIN(SQRT(POWER(SIN(RADIANS(COALESCE(rs.latitude, s.public_latitude, s.latitude) - search_place.latitude) / 2), 2) + COS(RADIANS(search_place.latitude)) * COS(RADIANS(COALESCE(rs.latitude, s.public_latitude, s.latitude))) * POWER(SIN(RADIANS(COALESCE(rs.longitude, s.public_longitude, s.longitude) - search_place.longitude) / 2), 2))))';

        return $this->runSearch(
            $distanceSql,
            ['search_postal_code' => $postalCode],
            true,
            $radius,
            $category,
            $bounds,
            ' INNER JOIN postal_places search_place ON search_place.postal_code = :search_postal_code',
            $keyword,
            $saleType, [], false, $season, null, $organic, $standName, $complete
        );
    }

    private function runSearch(string $distanceSql, array $params, bool $hasOrigin, int $radius, ?string $category, ?array $bounds, string $originJoin = '', ?string $keyword = null, ?string $saleType = null, array $evidenceTerms = [], bool $excludeDemo = false, ?array $season = null, ?array $ids = null, ?bool $organic = null, ?string $standName = null, bool $complete = false): array
    {
        $where = ["s.status = 'published'", "EXISTS (SELECT 1 FROM stand_categories psc WHERE psc.stand_id = s.id AND psc.publication_status = 'approved')"];
        if ($ids !== null) {
            if (!$ids) return [];
            $keys=[];
            foreach ($ids as $i=>$id) { $keys[]=':fav'.$i; $params['fav'.$i]=$id; }
            $where[]='s.public_id IN ('.implode(',',$keys).')';
        }
        if ($season !== null) {
            $keys=[];
            foreach ($season[4] as $i=>$name) { $keys[]=':product'.$i; $params['product'.$i]=$name; }
            // Match a whole list entry in the operator's exact offer. A broad
            // category or a passing mention in descriptive prose is not evidence.
            $params['season_direct']=$season[5]??'';
            if (!empty($season[6])) {
                $where[]="EXISTS (SELECT 1 FROM stand_categories scp JOIN categories cp ON cp.id=scp.category_id WHERE scp.stand_id=s.id AND scp.publication_status='approved' AND cp.is_active=1 AND cp.slug=:season_direct) AND EXISTS (SELECT 1 FROM stand_products prod WHERE prod.stand_id=s.id AND prod.name IN (".implode(',',$keys)."))";
            } else {
                $params['season_offer']='(^|[\r\n,;/])[ \t]*('.implode('|',array_map(static fn($n)=>preg_quote($n,'~'),$season[4])).')[ \t]*([\r\n,;/]|$)';
                $params['season_category']=$season[1];
                $params['season_specific']=$season[0];
                $where[]="EXISTS (SELECT 1 FROM stand_categories scp JOIN categories cp ON cp.id=scp.category_id WHERE scp.stand_id=s.id AND scp.publication_status='approved' AND cp.is_active=1 AND (cp.slug=:season_direct OR cp.name=:season_specific OR (cp.slug=:season_category AND (s.exact_offer REGEXP :season_offer OR EXISTS (SELECT 1 FROM stand_products prod WHERE prod.stand_id=s.id AND prod.name IN (".implode(',',$keys)."))))))";
            }
        }
        if ($excludeDemo) $where[] = "s.name NOT LIKE '[DEMO]%'";
        if ($bounds) {
            $where[] = '((COALESCE(s.public_latitude, s.latitude) BETWEEN :south AND :north AND COALESCE(s.public_longitude, s.longitude) BETWEEN :west AND :east) OR EXISTS (SELECT 1 FROM mobile_route_stops bounds_stop WHERE bounds_stop.stand_id = s.id AND bounds_stop.is_active = 1 AND bounds_stop.latitude BETWEEN :stop_south AND :stop_north AND bounds_stop.longitude BETWEEN :stop_west AND :stop_east))';
            [$params['west'], $params['south'], $params['east'], $params['north']] = $bounds;
            [$params['stop_west'], $params['stop_south'], $params['stop_east'], $params['stop_north']] = $bounds;
        }
        if ($category) {
            $where[] = "EXISTS (SELECT 1 FROM stand_categories fsc JOIN categories fc ON fc.id = fsc.category_id WHERE fsc.stand_id = s.id AND fsc.publication_status = 'approved' AND fc.slug = :category)";
            $params['category'] = $category;
        }
        if ($saleType !== null) {
            $where[] = 's.sale_type = :sale_type';
            $params['sale_type'] = $saleType;
        }
        if ($organic !== null) {
            $publicOrganic = "EXISTS (SELECT 1 FROM organic_certifications organic_filter WHERE organic_filter.stand_id = s.id AND organic_filter.is_declared = 1 AND organic_filter.admin_blocked = 0 AND (organic_filter.valid_until IS NULL OR organic_filter.valid_until >= CURRENT_DATE))";
            $where[] = $organic ? $publicOrganic : 'NOT ' . $publicOrganic;
        }
        if ($keyword !== null && $keyword !== '') {
            $where[] = "(s.name LIKE :keyword_name ESCAPE '=' OR s.exact_offer LIKE :keyword_offer ESCAPE '=' OR s.description LIKE :keyword_description ESCAPE '=' OR EXISTS (SELECT 1 FROM stand_products keyword_product WHERE keyword_product.stand_id = s.id AND keyword_product.name LIKE :keyword_product ESCAPE '=') OR EXISTS (SELECT 1 FROM stand_categories keyword_sc JOIN categories keyword_category ON keyword_category.id = keyword_sc.category_id WHERE keyword_sc.stand_id = s.id AND keyword_sc.publication_status = 'approved' AND keyword_category.name LIKE :keyword_category ESCAPE '='))";
            $pattern = $this->likePattern($keyword);
            foreach (['keyword_name', 'keyword_offer', 'keyword_description', 'keyword_product', 'keyword_category'] as $parameter) $params[$parameter] = $pattern;
        }
        if ($evidenceTerms !== []) {
            $evidence = [];
            foreach (array_values($evidenceTerms) as $index => $term) {
                $key = 'evidence_' . $index;
                $evidence[] = "(s.exact_offer LIKE :{$key}_offer ESCAPE '=' OR s.description LIKE :{$key}_description ESCAPE '=' OR EXISTS (SELECT 1 FROM stand_products evidence_product WHERE evidence_product.stand_id = s.id AND evidence_product.name LIKE :{$key}_product ESCAPE '='))";
                $pattern = $this->likePattern((string) $term);
                $params[$key . '_offer'] = $pattern;
                $params[$key . '_description'] = $pattern;
                $params[$key . '_product'] = $pattern;
            }
            $where[] = '(' . implode(' OR ', $evidence) . ')';
        }
        $sql = "SELECT s.id, s.public_id, s.slug, s.name, s.closure_kind, s.closure_start, s.closure_end, s.closure_binding, s.closure_note, (SELECT a.month_start FROM activity_awards a WHERE a.stand_id=s.id AND a.month_start=DATE_FORMAT(CURRENT_DATE - INTERVAL 1 MONTH, '%Y-%m-01')) AS award_month, s.sale_type, CASE WHEN s.egg_content_review_required = 1 AND NOT EXISTS (SELECT 1 FROM stand_categories esc JOIN categories ec ON ec.id = esc.category_id WHERE esc.stand_id = s.id AND ec.slug = 'eier' AND esc.publication_status = 'approved') THEN NULL ELSE s.description END AS description, s.locality, s.postal_code, s.street_public, s.house_number_public, s.location_description, COALESCE(s.public_latitude, s.latitude) AS latitude, COALESCE(s.public_longitude, s.longitude) AS longitude, s.self_service, s.trust_box, s.accepts_paypal, s.accepts_wero, s.availability_text, s.last_confirmed_at, s.restocked_at, CASE WHEN s.restocked_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR) THEN 1 ELSE 0 END AS freshly_restocked, CASE WHEN s.verification_status = 'verified' AND EXISTS (SELECT 1 FROM stand_verifications sv WHERE sv.stand_id = s.id AND sv.status = 'verified' AND sv.stand_latitude = s.latitude AND sv.stand_longitude = s.longitude) THEN 'verified' WHEN s.verification_status = 'verified' THEN 'resubmission_requested' ELSE s.verification_status END AS verification_status, s.verified_at, EXISTS (SELECT 1 FROM organic_certifications organic_public WHERE organic_public.stand_id = s.id AND organic_public.is_declared = 1 AND organic_public.admin_blocked = 0 AND (organic_public.valid_until IS NULL OR organic_public.valid_until >= CURRENT_DATE)) AS organic_declared, pt.public_label AS provider_type, primary_photo.id AS primary_photo_id, primary_photo.width AS primary_photo_width, primary_photo.height AS primary_photo_height, LEFT(SHA2(primary_photo.file_name, 256), 12) AS primary_photo_cache_key, {$distanceSql} AS distance_km,
            GROUP_CONCAT(DISTINCT c.name ORDER BY c.sort_order SEPARATOR '||') AS categories
            FROM stands s{$originJoin}
            LEFT JOIN mobile_route_stops rs ON rs.stand_id = s.id AND rs.is_active = 1 AND s.sale_type IN ('mobile', 'market')
            LEFT JOIN provider_types pt ON pt.id = s.provider_type_id AND pt.is_active = 1
            LEFT JOIN stand_photos primary_photo ON primary_photo.id = (SELECT p.id FROM stand_photos p WHERE p.stand_id = s.id ORDER BY p.sort_order, p.id LIMIT 1)
            LEFT JOIN stand_categories sc ON sc.stand_id = s.id AND sc.publication_status = 'approved'
            LEFT JOIN categories c ON c.id = sc.category_id AND c.is_active = 1
            WHERE " . implode(' AND ', $where) . '
            GROUP BY s.id';
        if ($hasOrigin) {
            $sql .= ' HAVING distance_km <= :radius ORDER BY distance_km ASC, s.id ASC';
            $params['radius'] = $radius;
        } else {
            $sql .= ' ORDER BY s.updated_at DESC, s.id DESC';
        }
        if (!$complete && ($standName === null || $standName === '')) {
            $sql .= ' LIMIT 250';
        }
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        $stands = array_map([$this, 'normalize'], $stmt->fetchAll());
        if ($standName !== null && $standName !== '') {
            $stands = $this->filterByStandName($stands, $standName);
            if (!$complete) $stands = array_slice($stands, 0, 250);
        }
        return $this->attachMapPoints($stands);
    }

    private function filterByStandName(array $stands, string $query): array
    {
        $needle = str_replace(' ', '', $this->normalizeSearchName($query));
        if ($needle === '') return [];

        $threshold = $this->fuzzyNameThreshold(strlen($needle));
        $matches = [];
        foreach ($stands as $index => $stand) {
            $candidate = str_replace(' ', '', $this->normalizeSearchName((string) ($stand['name'] ?? '')));
            if ($candidate === '') continue;

            if ($candidate === $needle) {
                $score = 0;
            } elseif (str_starts_with($candidate, $needle)) {
                $score = 1;
            } elseif (str_contains($candidate, $needle)) {
                $score = 2;
            } elseif ($threshold > 0) {
                $distance = $this->minimumSubstringDistance($needle, $candidate, $threshold);
                if ($distance > $threshold) continue;
                $score = 10 + $distance;
            } else {
                continue;
            }

            $matches[] = ['score' => $score, 'index' => $index, 'stand' => $stand];
        }

        usort($matches, static fn (array $left, array $right): int =>
            [$left['score'], $left['index']] <=> [$right['score'], $right['index']]
        );
        return array_column($matches, 'stand');
    }

    private function normalizeSearchName(string $value): string
    {
        $value = mb_strtolower(trim($value), 'UTF-8');
        $value = strtr($value, ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss']);
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        if ($ascii !== false) $value = strtolower($ascii);
        $value = preg_replace('/[^a-z0-9]+/', ' ', $value) ?? '';
        return trim(preg_replace('/\s+/', ' ', $value) ?? '');
    }

    private function fuzzyNameThreshold(int $length): int
    {
        if ($length < 4) return 0;
        if ($length <= 7) return 1;
        if ($length <= 12) return 2;
        return 3;
    }

    private function minimumSubstringDistance(string $needle, string $candidate, int $threshold): int
    {
        $needleLength = strlen($needle);
        $candidateLength = strlen($candidate);
        $minimum = max(0, $needleLength - $threshold);
        $maximum = min($candidateLength, $needleLength + $threshold);
        $best = $threshold + 1;

        for ($length = $minimum; $length <= $maximum; $length++) {
            for ($offset = 0; $offset + $length <= $candidateLength; $offset++) {
                $best = min($best, levenshtein($needle, substr($candidate, $offset, $length)));
                if ($best === 1) return 1;
            }
        }
        return $best;
    }

    public function homepageStands(int $limit = 24): array
    {
        $limit = max(1, min(48, $limit));
        $sql = "SELECT s.id, s.public_id, s.slug, s.name, s.closure_kind, s.closure_start, s.closure_end, s.closure_binding, s.closure_note, (SELECT a.month_start FROM activity_awards a WHERE a.stand_id=s.id AND a.month_start=DATE_FORMAT(CURRENT_DATE - INTERVAL 1 MONTH, '%Y-%m-01')) AS award_month, s.sale_type, s.locality, s.postal_code, COALESCE(s.public_latitude, s.latitude) AS latitude, COALESCE(s.public_longitude, s.longitude) AS longitude, s.self_service, s.trust_box, s.accepts_paypal, s.accepts_wero, s.restocked_at, CASE WHEN s.restocked_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR) THEN 1 ELSE 0 END AS freshly_restocked, EXISTS (SELECT 1 FROM organic_certifications organic_public WHERE organic_public.stand_id = s.id AND organic_public.is_declared = 1 AND organic_public.admin_blocked = 0 AND (organic_public.valid_until IS NULL OR organic_public.valid_until >= CURRENT_DATE)) AS organic_declared, s.verification_status, pt.public_label AS provider_type, primary_photo.id AS primary_photo_id, primary_photo.width AS primary_photo_width, primary_photo.height AS primary_photo_height, LEFT(SHA2(primary_photo.file_name, 256), 12) AS primary_photo_cache_key, NULL AS distance_km,
            GROUP_CONCAT(DISTINCT c.name ORDER BY c.sort_order SEPARATOR '||') AS categories
            FROM stands s
            LEFT JOIN provider_types pt ON pt.id = s.provider_type_id AND pt.is_active = 1
            LEFT JOIN stand_photos primary_photo ON primary_photo.id = (SELECT p.id FROM stand_photos p WHERE p.stand_id = s.id ORDER BY p.sort_order, p.id LIMIT 1)
            LEFT JOIN stand_categories sc ON sc.stand_id = s.id AND sc.publication_status = 'approved'
            LEFT JOIN categories c ON c.id = sc.category_id AND c.is_active = 1
            WHERE s.status = 'published' AND s.name NOT LIKE '[DEMO]%'
                AND EXISTS (SELECT 1 FROM stand_categories psc WHERE psc.stand_id = s.id AND psc.publication_status = 'approved')
            GROUP BY s.id
            ORDER BY s.updated_at DESC, s.id DESC
            LIMIT {$limit}";
        return $this->attachMapPoints(array_map([$this, 'normalize'], Database::connection()->query($sql)->fetchAll()));
    }

    public function findPublished(string $slug): ?array
    {
        $stmt = Database::connection()->prepare("SELECT s.id, s.public_id, s.slug, s.name, s.closure_kind, s.closure_start, s.closure_end, s.closure_binding, s.closure_note, (SELECT a.month_start FROM activity_awards a WHERE a.stand_id=s.id AND a.month_start=DATE_FORMAT(CURRENT_DATE - INTERVAL 1 MONTH, '%Y-%m-01')) AS award_month, s.sale_type, s.egg_content_review_required, s.locality, s.postal_code, s.street_public, s.house_number_public, s.location_description, s.no_official_address, s.public_marker_precision, s.self_service, s.trust_box, s.accepts_paypal, s.accepts_wero, s.availability_text, s.status, s.submission_kind, s.verification_status, s.verified_at, s.last_confirmed_at, s.restocked_at, s.fixed_news_enabled, CASE WHEN s.restocked_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR) THEN 1 ELSE 0 END AS freshly_restocked, s.updated_at, COALESCE(s.public_latitude, s.latitude) AS latitude, COALESCE(s.public_longitude, s.longitude) AS longitude, (SELECT COUNT(*) FROM stand_followers sf WHERE sf.stand_id = s.id AND sf.status = 'active') AS follower_count, CASE WHEN s.egg_content_review_required = 1 AND NOT EXISTS (SELECT 1 FROM stand_categories esc JOIN categories ec ON ec.id = esc.category_id WHERE esc.stand_id = s.id AND ec.slug = 'eier' AND esc.publication_status = 'approved') THEN NULL ELSE s.description END AS description, CASE WHEN s.egg_content_review_required = 1 AND NOT EXISTS (SELECT 1 FROM stand_categories esc2 JOIN categories ec2 ON ec2.id = esc2.category_id WHERE esc2.stand_id = s.id AND ec2.slug = 'eier' AND esc2.publication_status = 'approved') THEN NULL ELSE s.exact_offer END AS exact_offer, CASE WHEN s.verification_status = 'verified' AND EXISTS (SELECT 1 FROM stand_verifications sv WHERE sv.stand_id = s.id AND sv.status = 'verified' AND sv.stand_latitude = s.latitude AND sv.stand_longitude = s.longitude) THEN 'verified' WHEN s.verification_status = 'verified' THEN 'resubmission_requested' ELSE s.verification_status END AS effective_verification_status, pt.public_label AS provider_type, pt.slug AS provider_type_slug, CASE WHEN s.submission_kind = 'self' OR o.consent_operator_details = 1 THEN o.website_url ELSE NULL END AS website_url, CASE WHEN s.submission_kind = 'self' OR o.consent_operator_details = 1 THEN o.social_url ELSE NULL END AS social_url, (o.email_encrypted IS NOT NULL AND o.email_encrypted <> '') AS operator_contact_available, GROUP_CONCAT(DISTINCT c.name ORDER BY c.sort_order SEPARATOR '||') AS categories FROM stands s LEFT JOIN provider_types pt ON pt.id = s.provider_type_id AND pt.is_active = 1 LEFT JOIN stand_operators o ON o.stand_id = s.id LEFT JOIN stand_categories sc ON sc.stand_id = s.id AND sc.publication_status = 'approved' LEFT JOIN categories c ON c.id = sc.category_id WHERE s.slug = ? AND s.status = 'published' AND EXISTS (SELECT 1 FROM stand_categories psc WHERE psc.stand_id = s.id AND psc.publication_status = 'approved') GROUP BY s.id LIMIT 1");
        $stmt->execute([$slug]);
        $row = $stmt->fetch();
        return $row ? $this->normalize($row) : null;
    }

    public function findPublishedByPublicId(string $publicId): ?array
    {
        $stmt = Database::connection()->prepare("SELECT slug FROM stands WHERE public_id = ? AND status = 'published' LIMIT 1");
        $stmt->execute([$publicId]);
        $row = $stmt->fetch();
        return $row ? $this->findPublished((string) $row['slug']) : null;
    }

    public function currentPublishedSlugForAlias(string $slug): ?string
    {
        $stmt = Database::connection()->prepare("SELECT s.slug FROM stand_slug_aliases a JOIN stands s ON s.id = a.stand_id WHERE a.slug = ? AND s.status = 'published' LIMIT 1");
        $stmt->execute([$slug]);
        $current = $stmt->fetchColumn();
        return is_string($current) ? $current : null;
    }

    public function photosForPublishedStand(int $standId): array
    {
        $stmt = Database::connection()->prepare("SELECT p.id, p.alt_text, p.width, p.height FROM stand_photos p JOIN stands s ON s.id = p.stand_id WHERE p.stand_id = ? AND s.status = 'published' AND (s.egg_content_review_required = 0 OR EXISTS (SELECT 1 FROM stand_categories sc JOIN categories c ON c.id = sc.category_id WHERE sc.stand_id = s.id AND c.slug = 'eier' AND sc.publication_status = 'approved')) ORDER BY p.sort_order, p.id LIMIT 5");
        $stmt->execute([$standId]);
        return $stmt->fetchAll();
    }

    public function mobileRouteStops(int $standId): array
    {
        $stmt = Database::connection()->prepare("SELECT route_stop.id, route_stop.stop_name, route_stop.weekday, route_stop.recurrence, route_stop.arrival_time, route_stop.departure_time, route_stop.postal_code, route_stop.locality, route_stop.latitude, route_stop.longitude, route_stop.notes, route_stop.sort_order, EXISTS (SELECT 1 FROM mobile_route_exceptions exception_entry WHERE exception_entry.route_stop_id = route_stop.id AND exception_entry.exception_date = CURRENT_DATE AND exception_entry.status = 'cancelled') AS cancelled_today FROM mobile_route_stops route_stop WHERE route_stop.stand_id = ? AND route_stop.is_active = 1 ORDER BY route_stop.sort_order, route_stop.weekday, route_stop.arrival_time, route_stop.id");
        $stmt->execute([$standId]);
        $weekdayLabels = [1 => 'Montag', 2 => 'Dienstag', 3 => 'Mittwoch', 4 => 'Donnerstag', 5 => 'Freitag', 6 => 'Samstag', 7 => 'Sonntag'];
        return array_map(static function (array $stop) use ($weekdayLabels): array {
            $stop['weekday_label'] = $weekdayLabels[(int) $stop['weekday']] ?? '';
            $stop['recurrence_label'] = \App\Services\MobileRouteService::RECURRENCES[(string) $stop['recurrence']] ?? \App\Services\MobileRouteService::RECURRENCES['weekly'];
            $stop['cancelled_today'] = (bool) $stop['cancelled_today'];
            $stop['arrival_time'] = substr((string) $stop['arrival_time'], 0, 5);
            $stop['departure_time'] = substr((string) $stop['departure_time'], 0, 5);
            $stop['latitude'] = (float) $stop['latitude'];
            $stop['longitude'] = (float) $stop['longitude'];
            return $stop;
        }, $stmt->fetchAll());
    }

    public function otherPublishedLocations(int $standId): array
    {
        $stmt = Database::connection()->prepare("SELECT DISTINCT other_stand.name, other_stand.slug, other_stand.locality, other_stand.postal_code, other_stand.sale_type, other_stand.availability_text FROM operator_permissions current_owner JOIN operator_permissions other_owner ON other_owner.email_lookup_hash = current_owner.email_lookup_hash AND other_owner.role = 'owner' AND other_owner.is_active = 1 AND other_owner.email_verified_at IS NOT NULL JOIN stands other_stand ON other_stand.id = other_owner.stand_id AND other_stand.status = 'published' WHERE current_owner.stand_id = ? AND current_owner.role = 'owner' AND current_owner.is_active = 1 AND current_owner.email_verified_at IS NOT NULL AND other_stand.id <> ? ORDER BY other_stand.name, other_stand.locality LIMIT 50");
        $stmt->execute([$standId, $standId]);
        return $stmt->fetchAll();
    }

    public function publishedNews(int $standId, int $limit = 10, int $offset = 0): array
    {
        $limit = max(1, min(50, $limit));
        $offset = max(0, $offset);
        $stmt = Database::connection()->prepare("SELECT n.id, n.body, n.is_automatic, n.is_fixed, n.image_file_name, n.image_width, n.image_height, n.published_at, n.expires_at, (SELECT COUNT(*) FROM stand_news_likes news_like WHERE news_like.news_id=n.id) AS like_count FROM stand_news n JOIN stands s ON s.id = n.stand_id WHERE n.stand_id = :stand_id AND n.status = 'published' AND ((n.is_fixed = 1 AND s.fixed_news_enabled = 1) OR (n.is_fixed = 0 AND n.expires_at > NOW())) AND s.status = 'published' ORDER BY n.published_at DESC, n.id DESC LIMIT :limit OFFSET :offset");
        $stmt->bindValue(':stand_id', $standId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function standDetailNews(int $standId): array
    {
        $pdo = Database::connection();
        $select = "SELECT n.id, n.body, n.is_automatic, n.is_fixed, n.image_file_name, n.image_width, n.image_height, n.published_at, n.expires_at, (SELECT COUNT(*) FROM stand_news_likes news_like WHERE news_like.news_id=n.id) AS like_count FROM stand_news n JOIN stands s ON s.id=n.stand_id WHERE n.stand_id=:stand_id AND n.status='published' AND s.status='published'";
        $fixed = $pdo->prepare($select . ' AND s.fixed_news_enabled=1 AND n.is_fixed=1 ORDER BY n.published_at, n.id LIMIT 1');
        $fixed->execute(['stand_id' => $standId]);
        $fixedNews = $fixed->fetch() ?: null;

        $latest = $pdo->prepare($select . " AND n.is_fixed=0 AND n.expires_at>NOW() AND NOT EXISTS (SELECT 1 FROM stand_news newer WHERE newer.stand_id=n.stand_id AND newer.status='published' AND newer.is_fixed=0 AND newer.expires_at>NOW() AND (newer.published_at>n.published_at OR (newer.published_at=n.published_at AND newer.id>n.id))) ORDER BY n.published_at DESC, n.id DESC LIMIT 1");
        $latest->execute(['stand_id' => $standId]);
        $latestNews = $latest->fetch() ?: null;

        return array_values(array_filter([$latestNews, $fixedNews]));
    }

    public function latestNews(int $limit = 8, int $offset = 0): array
    {
        $limit = max(1, min(20, $limit));
        $offset = max(0, $offset);
        return Database::connection()->query("SELECT n.id, n.body, n.is_fixed, (SELECT COUNT(*) FROM stand_news_likes nl WHERE nl.news_id=n.id) AS like_count, (SELECT p.id FROM stand_photos p WHERE p.stand_id=s.id ORDER BY p.sort_order, p.id LIMIT 1) AS primary_photo_id, CASE WHEN s.verification_status='verified' AND EXISTS (SELECT 1 FROM stand_verifications sv WHERE sv.stand_id=s.id AND sv.status='verified' AND sv.stand_latitude=s.latitude AND sv.stand_longitude=s.longitude) THEN 1 ELSE 0 END AS verified, n.image_file_name, n.image_width, n.image_height, n.published_at, n.expires_at, s.name AS stand_name, s.slug, s.locality, s.postal_code, CASE WHEN s.restocked_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR) THEN 1 ELSE 0 END AS freshly_restocked FROM stand_news n JOIN stands s ON s.id = n.stand_id WHERE n.status = 'published' AND ((n.is_fixed = 1 AND s.fixed_news_enabled = 1) OR (n.is_fixed = 0 AND n.expires_at > NOW())) AND s.status = 'published' ORDER BY n.published_at DESC, n.id DESC LIMIT {$limit} OFFSET {$offset}")->fetchAll();
    }

    public function latestNewsPerStand(int $limit = 8): array
    {
        $limit = max(1, min(20, $limit));
        $stmt = Database::connection()->prepare("SELECT n.id, n.body, n.image_file_name, n.image_width, n.image_height, n.published_at, n.expires_at, s.name AS stand_name, s.slug, s.locality, s.postal_code, CASE WHEN s.restocked_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR) THEN 1 ELSE 0 END AS freshly_restocked FROM stand_news n JOIN stands s ON s.id = n.stand_id WHERE n.status = 'published' AND ((n.is_fixed = 1 AND s.fixed_news_enabled = 1) OR (n.is_fixed = 0 AND n.expires_at > NOW())) AND s.status = 'published' AND n.id = COALESCE((SELECT current_news.id FROM stand_news current_news WHERE current_news.stand_id=s.id AND current_news.status='published' AND current_news.is_fixed=0 AND current_news.expires_at>NOW() AND NOT EXISTS (SELECT 1 FROM stand_news newer WHERE newer.stand_id=current_news.stand_id AND newer.status='published' AND newer.is_fixed=0 AND newer.expires_at>NOW() AND (newer.published_at>current_news.published_at OR (newer.published_at=current_news.published_at AND newer.id>current_news.id))) LIMIT 1), (SELECT fixed_news.id FROM stand_news fixed_news WHERE fixed_news.stand_id=s.id AND fixed_news.status='published' AND fixed_news.is_fixed=1 AND s.fixed_news_enabled=1 ORDER BY fixed_news.published_at, fixed_news.id LIMIT 1)) ORDER BY n.published_at DESC, n.id DESC LIMIT :limit");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function latestNewsCount(): int
    {
        return (int) Database::connection()->query("SELECT COUNT(*) FROM stand_news n JOIN stands s ON s.id = n.stand_id WHERE n.status = 'published' AND ((n.is_fixed = 1 AND s.fixed_news_enabled = 1) OR (n.is_fixed = 0 AND n.expires_at > NOW())) AND s.status = 'published'")->fetchColumn();
    }

    public function indexableStandCount(): int
    {
        return (int) Database::connection()->query("SELECT COUNT(*) FROM stands WHERE status = 'published' AND name NOT LIKE '[DEMO]%' AND EXISTS (SELECT 1 FROM stand_categories sc WHERE sc.stand_id = stands.id AND sc.publication_status = 'approved')")->fetchColumn();
    }

    public function indexableStandsPage(int $page, int $pageSize = self::SITEMAP_PAGE_SIZE): array
    {
        $page = max(1, $page);
        $pageSize = max(1, min(self::SITEMAP_PAGE_SIZE, $pageSize));
        $offset = ($page - 1) * $pageSize;
        $stmt = Database::connection()->prepare("SELECT slug, updated_at FROM stands WHERE status = 'published' AND name NOT LIKE '[DEMO]%' AND EXISTS (SELECT 1 FROM stand_categories sc WHERE sc.stand_id = stands.id AND sc.publication_status = 'approved') ORDER BY id ASC LIMIT :limit OFFSET :offset");
        $stmt->bindValue(':limit', $pageSize, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    private function attachMapPoints(array $stands): array
    {
        if ($stands === []) return [];
        $standIds = array_values(array_map(static fn (array $stand): int => (int) $stand['id'], $stands));
        $reviewSummaries = [];
        $reviewPlaceholders = implode(',', array_fill(0, count($standIds), '?'));
        $reviewStmt = Database::connection()->prepare("SELECT stand_id, COUNT(*) AS review_count, ROUND(AVG(rating), 1) AS average_rating FROM stand_reviews WHERE status = 'approved' AND stand_id IN ({$reviewPlaceholders}) GROUP BY stand_id");
        $reviewStmt->execute($standIds);
        foreach ($reviewStmt->fetchAll() as $summary) {
            $reviewSummaries[(int) $summary['stand_id']] = [
                'review_count' => (int) $summary['review_count'],
                'average_rating' => (float) $summary['average_rating'],
            ];
        }
        $scheduledLocationIds = array_values(array_map(
            static fn (array $stand): int => (int) $stand['id'],
            array_filter($stands, static fn (array $stand): bool => in_array(($stand['sale_type'] ?? ''), ['mobile', 'market'], true))
        ));
        $routePoints = [];
        if ($scheduledLocationIds !== []) {
            $placeholders = implode(',', array_fill(0, count($scheduledLocationIds), '?'));
            $stmt = Database::connection()->prepare("SELECT stand_id, stop_name, weekday, arrival_time, departure_time, latitude, longitude FROM mobile_route_stops WHERE stand_id IN ({$placeholders}) AND is_active = 1 ORDER BY stand_id, sort_order, weekday, arrival_time, id");
            $stmt->execute($scheduledLocationIds);
            foreach ($stmt->fetchAll() as $point) {
                $routePoints[(int) $point['stand_id']][] = [
                    'label' => (string) $point['stop_name'],
                    'weekday' => (int) $point['weekday'],
                    'arrival_time' => substr((string) $point['arrival_time'], 0, 5),
                    'departure_time' => substr((string) $point['departure_time'], 0, 5),
                    'latitude' => (float) $point['latitude'],
                    'longitude' => (float) $point['longitude'],
                ];
            }
        }
        foreach ($stands as &$stand) {
            $summary = $reviewSummaries[(int) $stand['id']] ?? ['review_count' => 0, 'average_rating' => null];
            $stand['review_count'] = $summary['review_count'];
            $stand['average_rating'] = $summary['average_rating'];
            $stand['map_points'] = $routePoints[(int) $stand['id']] ?? [[
                'label' => (string) $stand['name'],
                'latitude' => (float) $stand['latitude'],
                'longitude' => (float) $stand['longitude'],
            ]];
        }
        unset($stand);
        return $stands;
    }

    private function normalize(array $row): array
    {
        $row += \App\Services\StandOperation::describe($row, date('Y-m-d'));
        unset($row['closure_kind'], $row['closure_start'], $row['closure_end'], $row['closure_binding'], $row['closure_note']);
        $row['award_label'] = empty($row['award_month']) ? '' : \App\Services\ActivityAward::label($row['award_month']);
        unset($row['award_month']);
        if (isset($row['latitude'])) $row['latitude'] = (float) $row['latitude'];
        if (isset($row['longitude'])) $row['longitude'] = (float) $row['longitude'];
        $row['distance_km'] = isset($row['distance_km']) ? round((float) $row['distance_km'], 1) : null;
        $row['categories'] = $row['categories'] ? explode('||', $row['categories']) : [];
        $row['self_service'] = (bool) $row['self_service'];
        $row['trust_box'] = (bool) $row['trust_box'];
        if (isset($row['accepts_paypal'])) $row['accepts_paypal'] = (bool) $row['accepts_paypal'];
        if (isset($row['accepts_wero'])) $row['accepts_wero'] = (bool) $row['accepts_wero'];
        if (isset($row['freshly_restocked'])) $row['freshly_restocked'] = (bool) $row['freshly_restocked'];
        if (isset($row['organic_declared'])) $row['organic_declared'] = (bool) $row['organic_declared'];
        if (isset($row['operator_contact_available'])) $row['operator_contact_available'] = (bool) $row['operator_contact_available'];
        if (isset($row['follower_count'])) $row['follower_count'] = (int) $row['follower_count'];
        if (isset($row['effective_verification_status'])) $row['verification_status'] = $row['effective_verification_status'];
        $row['verified'] = ($row['verification_status'] ?? 'not_verified') === 'verified';
        return $row;
    }
}

