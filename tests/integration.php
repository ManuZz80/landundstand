<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require BASE_PATH . '/app/Support/functions.php';

use App\Repositories\StandRepository;
use App\Services\PublicStandSearchService;
use App\Services\SeasonCalendar;
use App\Services\UploadService;
use App\Support\Database;

$pdo = Database::connection();
$tests = [];

$tests['migration and categories'] = static function () use ($pdo): void {
    assert_true((int) $pdo->query('SELECT COUNT(*) FROM migrations')->fetchColumn() >= 1, 'Migration record missing.');
    $requiredSlugs = ['eier', 'kartoffeln', 'obst', 'gemuese', 'blumen', 'pflanzen-setzlinge', 'honig', 'marmelade-eingemachtes', 'kuerbisse', 'nuesse', 'deko', '3d-druck', 'kerzen', 'kleine-geschenke', 'selbstgemachtes', 'weihnachtsbaeume', 'tannengruen', 'buecher-zu-verschenken', 'sonstiges', 'grillfleisch', 'wuerste', 'kaese', 'milch', 'holz', 'wild', 'spirituosen', 'futtermittel', 'koerbe', 'oele', 'mehl', 'muesli'];
    $activeSlugs = $pdo->query('SELECT slug FROM categories WHERE is_active = 1 ORDER BY sort_order')->fetchAll(PDO::FETCH_COLUMN);
    foreach ($requiredSlugs as $slug) {
        assert_true(in_array($slug, $activeSlugs, true), "Required category slug missing: {$slug}");
    }
    assert_true(count($activeSlugs) >= count($requiredSlugs), 'Category seed incomplete: ' . count($activeSlugs) . ' active, expected at least ' . count($requiredSlugs));
    assert_true((int) $pdo->query('SELECT COUNT(*) FROM (SELECT slug FROM categories GROUP BY slug HAVING COUNT(*) > 1) duplicate_slugs')->fetchColumn() === 0, 'Category slugs must be unique.');
    assert_true((int) $pdo->query('SELECT COUNT(*) FROM provider_types WHERE is_active = 1')->fetchColumn() === 4, 'Provider types incomplete.');
    assert_true((int) $pdo->query("SELECT COUNT(*) FROM provider_types WHERE slug = 'farm-shop' AND is_active = 0 AND public_label = 'Hofladen'")->fetchColumn() === 1, 'Legacy farm-shop provider type was not retired.');
    assert_true((int) $pdo->query("SELECT COUNT(*) FROM provider_types WHERE slug = 'vending-machine' AND is_active = 0 AND public_label = 'Verkaufsautomat'")->fetchColumn() === 1, 'Legacy vending-machine provider type was not retired.');
};

$tests['category extensions and inactive categories'] = static function () use ($pdo): void {
    $pdo->beginTransaction();
    try {
        $pdo->exec("INSERT INTO categories (slug, name, icon, sort_order, is_active) VALUES ('qa-zusatzkategorie', 'QA Zusatzkategorie', 'qa', 999, 1)");
        $pdo->exec("UPDATE categories SET is_active = 0 WHERE slug = 'sonstiges'");
        $categories = (new StandRepository())->categories();
        $slugs = array_column($categories, 'slug');
        assert_true(in_array('qa-zusatzkategorie', $slugs, true), 'An additional active category must remain usable.');
        assert_true(!in_array('sonstiges', $slugs, true), 'An inactive category must not be offered publicly.');
    } finally {
        $pdo->rollBack();
    }
};

$tests['christmas tree category, synonyms and seasonal availability'] = static function () use ($pdo): void {
    $providerTypeId = (int) $pdo->query('SELECT id FROM provider_types ORDER BY id LIMIT 1')->fetchColumn();
    $categoryId = (int) $pdo->query("SELECT id FROM categories WHERE slug = 'weihnachtsbaeume'")->fetchColumn();
    assert_true($categoryId > 0, 'Christmas tree category is missing after migration.');
    $suffix = strtolower(bin2hex(random_bytes(4)));
    $slug = 'qa-weihnachtsbaeume-' . $suffix;
    $pdo->prepare("INSERT INTO stands (public_id, slug, name, exact_offer, locality, postal_code, latitude, longitude, public_latitude, public_longitude, provider_type_id, sale_type, status, published_at) VALUES (?, ?, 'QA Weihnachtsbäume', 'Weihnachtsbäume zum Selbstschlagen', 'Baruth/Mark', '15837', 52.052, 13.503, 52.052, 13.503, ?, 'stand', 'published', NOW())")
        ->execute([str_pad(strtoupper('TREE' . $suffix), 26, '0'), $slug, $providerTypeId]);
    $standId = (int) $pdo->lastInsertId();
    try {
        $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) VALUES (?, ?, 'approved')")->execute([$standId, $categoryId]);
        $search = new PublicStandSearchService();
        foreach (['Christbaum', 'Christbäume', 'Tannenbaum', 'Tannenbäume', 'Weihnachtsbaum'] as $synonym) {
            $result = $search->search(['lat' => '52.052', 'lon' => '13.503', 'radius' => '5', 'keyword' => $synonym]);
            assert_true(in_array($slug, array_column($result['data'] ?? [], 'slug'), true), "Search synonym did not resolve to Christmas trees: {$synonym}");
        }
        $categoryResult = $search->search(['lat' => '52.052', 'lon' => '13.503', 'radius' => '5', 'category' => 'weihnachtsbaeume']);
        assert_true(in_array($slug, array_column($categoryResult['data'] ?? [], 'slug'), true), 'A pure seasonal Christmas tree stand is missing from the product filter.');

        $withoutAvailability = $search->search(['lat' => '52.052', 'lon' => '13.503', 'radius' => '5', 'saisonprodukt' => 'weihnachtsbaeume']);
        assert_true(!in_array($slug, array_column($withoutAvailability['data'] ?? [], 'slug'), true), 'Season search ignored the operator availability control.');
        SeasonCalendar::save($standId, ['weihnachtsbaeume']);
        $withAvailability = $search->search(['lat' => '52.052', 'lon' => '13.503', 'radius' => '5', 'saisonprodukt' => 'weihnachtsbaeume']);
        assert_true(in_array($slug, array_column($withAvailability['data'] ?? [], 'slug'), true), 'Available Christmas trees are missing from the season search.');
        SeasonCalendar::save($standId, []);
        $afterRemoval = $search->search(['lat' => '52.052', 'lon' => '13.503', 'radius' => '5', 'saisonprodukt' => 'weihnachtsbaeume']);
        assert_true(!in_array($slug, array_column($afterRemoval['data'] ?? [], 'slug'), true), 'Removing Christmas tree availability did not update season search.');
    } finally {
        $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$standId]);
    }
};

$tests['category assignment and unconfirmed egg publication lock'] = static function () use ($pdo): void {
    $pdo->beginTransaction();
    try {
        $pdo->exec("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, status) VALUES ('01JTESTCATEGORY0000000001', 'qa-category-stand', 'QA category', 'Dahme/Mark', '15936', 51.8709, 13.4277, 'published')");
        $standId = (int) $pdo->lastInsertId();
        $eggId = (int) $pdo->query("SELECT id FROM categories WHERE slug = 'eier'")->fetchColumn();
        $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) VALUES (?, ?, 'blocked_confirmation')")->execute([$standId, $eggId]);
        $visibleEggs = $pdo->prepare("SELECT COUNT(*) FROM stand_categories WHERE stand_id = ? AND category_id = ? AND publication_status = 'approved'");
        $visibleEggs->execute([$standId, $eggId]);
        assert_true((int) $visibleEggs->fetchColumn() === 0, 'Unconfirmed eggs must not be publicly approved.');
        assert_true((int) $pdo->query('SELECT COUNT(*) FROM stand_categories WHERE stand_id = ' . $standId)->fetchColumn() === 1, 'Category assignment was not stored.');
    } finally {
        $pdo->rollBack();
    }
};

$tests['primary photo follows public photo order'] = static function () use ($pdo): void {
    $pdo->beginTransaction();
    try {
        $providerTypeId = (int) $pdo->query('SELECT id FROM provider_types ORDER BY id LIMIT 1')->fetchColumn();
        $categoryId = (int) $pdo->query("SELECT id FROM categories WHERE is_active = 1 ORDER BY id LIMIT 1")->fetchColumn();
        $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, public_latitude, public_longitude, provider_type_id, status, published_at) VALUES ('01JQAPRIMARYPHOTO000000001', 'qa-primary-photo', 'QA Hauptbild', 'Dahme/Mark', '15936', 51.8709, 13.4277, 51.8709, 13.4277, ?, 'published', NOW())")
            ->execute([$providerTypeId]);
        $standId = (int) $pdo->lastInsertId();
        $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) VALUES (?, ?, 'approved')")->execute([$standId, $categoryId]);
        $insertPhoto = $pdo->prepare("INSERT INTO stand_photos (stand_id, file_name, mime_type, width, height, alt_text, sort_order) VALUES (?, ?, 'image/webp', ?, ?, ?, ?)");
        $insertPhoto->execute([$standId, '2026/10/' . str_repeat('1', 48) . '.webp', 640, 480, 'Spätes Bild', 5]);
        $latePhotoId = (int) $pdo->lastInsertId();
        $insertPhoto->execute([$standId, '2026/10/' . str_repeat('2', 48) . '.webp', 900, 600, 'Hauptbild', 0]);
        $primaryPhotoId = (int) $pdo->lastInsertId();
        $insertPhoto->execute([$standId, '2026/10/' . str_repeat('3', 48) . '.webp', 700, 500, 'Mittleres Bild', 2]);
        $insertReview = $pdo->prepare("INSERT INTO stand_reviews (stand_id, rating, comment, status, published_at) VALUES (?, ?, ?, ?, ?)");
        $insertReview->execute([$standId, 5, 'Sehr gute Erfahrung mit diesem Verkaufsstand.', 'approved', '2026-10-20 10:00:00']);
        $insertReview->execute([$standId, 3, 'Solide Erfahrung mit nachvollziehbaren Einzelheiten.', 'approved', '2026-10-21 10:00:00']);
        $insertReview->execute([$standId, 1, 'Diese abgelehnte Bewertung darf nicht einfließen.', 'rejected', null]);

        $repository = new StandRepository();
        $searchResult = array_values(array_filter($repository->search(51.8709, 13.4277, 5, null), static fn (array $stand): bool => $stand['slug'] === 'qa-primary-photo'));
        $homepageResult = array_values(array_filter($repository->homepageStands(48), static fn (array $stand): bool => $stand['slug'] === 'qa-primary-photo'));
        $photos = $repository->photosForPublishedStand($standId);

        assert_true(count($searchResult) === 1 && (int) $searchResult[0]['primary_photo_id'] === $primaryPhotoId, 'Search result did not select the first ordered photo.');
        assert_true((int) $searchResult[0]['primary_photo_width'] === 900 && (int) $searchResult[0]['primary_photo_height'] === 600, 'Search result omitted primary photo dimensions.');
        assert_true(preg_match('/^[a-f0-9]{12}$/', (string) $searchResult[0]['primary_photo_cache_key']) === 1, 'Search result omitted a cache-safe primary photo version.');
        assert_true(count($homepageResult) === 1 && (int) $homepageResult[0]['primary_photo_id'] === $primaryPhotoId, 'Homepage result did not select the first ordered photo.');
        assert_true((int) $homepageResult[0]['review_count'] === 2 && (float) $homepageResult[0]['average_rating'] === 4.0, 'Homepage rating did not aggregate approved reviews exclusively.');
        assert_true((int) $searchResult[0]['review_count'] === 2 && (float) $searchResult[0]['average_rating'] === 4.0, 'Dynamic search rating differs from the homepage summary.');
        assert_true(array_map('intval', array_column($photos, 'id')) === [$primaryPhotoId, (int) $photos[1]['id'], $latePhotoId], 'Public photo gallery order differs from primary photo order.');
    } finally {
        $pdo->rollBack();
    }
};

$tests['postal search and radius'] = static function () use ($pdo): void {
    $repository = new StandRepository();
    $places = $repository->resolvePlace('15936');
    $place = $repository->resolvePostalCode('15936');
    assert_true(count($places) >= 1 && $place !== null && $place['place_name'] === 'PLZ 15936', 'Postal code and its associated places must resolve locally.');
    $pdo->beginTransaction();
    try {
        $providerTypeId = (int) $pdo->query('SELECT id FROM provider_types ORDER BY id LIMIT 1')->fetchColumn();
        $categoryId = (int) $pdo->query("SELECT id FROM categories WHERE is_active = 1 ORDER BY id LIMIT 1")->fetchColumn();
        $insert = $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, public_latitude, public_longitude, provider_type_id, status, published_at) VALUES (?, ?, ?, 'Dahme/Mark', '15936', ?, ?, ?, ?, ?, 'published', NOW())");
        $assignCategory = $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) VALUES (?, ?, 'approved')");
        $fixtures = [
            ['01JQARADIUS00000000000001', 'qa-radius-near', 'QA Radius nah', (float) $place['latitude'] + 0.005, (float) $place['longitude']],
            ['01JQARADIUS00000000000002', 'qa-radius-far', 'QA Radius fern', (float) $place['latitude'] + 0.025, (float) $place['longitude']],
        ];
        foreach ($fixtures as [$publicId, $slug, $name, $latitude, $longitude]) {
            $insert->execute([$publicId, $slug, $name, $latitude, $longitude, $latitude, $longitude, $providerTypeId]);
            $assignCategory->execute([(int) $pdo->lastInsertId(), $categoryId]);
        }
        $results = $repository->search((float) $place['latitude'], (float) $place['longitude'], 5, null);
        $distances = array_column($results, 'distance_km');
        $sortedDistances = $distances;
        sort($sortedDistances, SORT_NUMERIC);
        $resultSlugs = array_column($results, 'slug');
        assert_true(in_array('qa-radius-near', $resultSlugs, true) && in_array('qa-radius-far', $resultSlugs, true) && $distances === $sortedDistances && !array_filter($distances, static fn ($distance): bool => $distance === null || $distance > 5), 'Radius results must be filtered and sorted.');
        $fixtureRows = array_values(array_filter($results, static fn (array $row): bool => str_starts_with($row['slug'], 'qa-radius-')));
        assert_true(count($fixtureRows) === 2 && !array_filter($fixtureRows, static fn (array $row): bool => $row['provider_type'] === null), 'Public provider label missing.');
    } finally {
        $pdo->rollBack();
    }
};

$tests['unpublished data remains private'] = static function () use ($pdo): void {
    $pdo->beginTransaction();
    try {
        $pdo->exec("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, status) VALUES ('01JTESTPRIVATE000000000001', 'qa-private-stand', 'QA private', 'Dahme/Mark', '15936', 51.8709, 13.4277, 'admin_review')");
        $results = (new StandRepository())->search(51.8709, 13.4277, 5, null);
        assert_true(!array_filter($results, static fn (array $row): bool => $row['slug'] === 'qa-private-stand'), 'Non-published stand was returned.');
    } finally {
        $pdo->rollBack();
    }
};

$tests['public result excludes contact data'] = static function (): void {
    $results = (new StandRepository())->search(51.8709, 13.4277, 5, null);
    foreach ($results as $row) {
        foreach (['email_encrypted', 'phone_encrypted', 'reporter_name_encrypted', 'reporter_first_name_encrypted', 'reporter_last_name_encrypted', 'reporter_email_encrypted', 'reporter_phone_encrypted'] as $privateField) {
            assert_true(!array_key_exists($privateField, $row), 'Contact field leaked.');
        }
    }
};

$tests['payment methods publish only acceptance flags'] = static function () use ($pdo): void {
    $pdo->beginTransaction();
    try {
        $pdo->exec("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, accepts_paypal, paypal_me_url, accepts_wero, wero_qr_file_name, status) VALUES ('01JTESTPAYMENT00000000001', 'qa-payment-stand', 'QA payment', 'Dahme/Mark', '15936', 51.8709, 13.4277, 1, 'https://paypal.me/Privat', 1, '2026/10/aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa.webp', 'published')");
        $standId = (int) $pdo->lastInsertId();
        $categoryId = (int) $pdo->query("SELECT id FROM categories WHERE slug = 'kartoffeln'")->fetchColumn();
        $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) VALUES (?, ?, 'approved')")->execute([$standId, $categoryId]);
        $stand = (new StandRepository())->findPublished('qa-payment-stand');
        assert_true(
            $stand !== null
            && $stand['accepts_paypal'] === true
            && $stand['accepts_wero'] === true
            && !array_key_exists('paypal_me_url', $stand)
            && !array_key_exists('wero_qr_file_name', $stand),
            'Public stand data exposed payment identifiers or omitted acceptance flags.'
        );
    } finally {
        $pdo->rollBack();
    }
};

$tests['image is re-encoded'] = static function (): void {
    $temporary = tempnam(sys_get_temp_dir(), 'lus-img-');
    assert_true($temporary !== false, 'Temporary file missing.');
    $image = imagecreatetruecolor(24, 24);
    imagepng($image, $temporary);
    unset($image);
    $result = (new UploadService())->process(['error' => UPLOAD_ERR_OK, 'size' => filesize($temporary), 'tmp_name' => $temporary]);
    $duplicate = null;
    try {
        assert_true($result['mime_type'] === 'image/webp' && str_ends_with($result['file_name'], '.webp'), 'Image was not re-encoded.');
        $duplicate = UploadService::duplicatePublicFile($result['file_name']);
        assert_true(
            is_array($duplicate)
            && $duplicate['file_name'] !== $result['file_name']
            && $duplicate['width'] === $result['width']
            && $duplicate['height'] === $result['height']
            && is_file(BASE_PATH . '/storage/uploads/' . $duplicate['file_name']),
            'Published news image was not copied independently.'
        );
    } finally {
        @unlink($temporary);
        @unlink(BASE_PATH . '/storage/uploads/' . $result['file_name']);
        if (is_array($duplicate)) @unlink(BASE_PATH . '/storage/uploads/' . $duplicate['file_name']);
    }
};

$failed = 0;
foreach ($tests as $name => $test) {
    try { $test(); echo "PASS {$name}\n"; } catch (Throwable $exception) { $failed++; echo "FAIL {$name}: {$exception->getMessage()}\n"; }
}
echo sprintf("%d tests, %d failed\n", count($tests), $failed);
exit($failed === 0 ? 0 : 1);

