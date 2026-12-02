<?php
declare(strict_types=1);
// Dedicated disposable MariaDB only; never runs against an existing application DB.
if (getenv('DB_HOST') !== '127.0.0.1' || getenv('DB_NAME') !== 'seo_meta_qa' || getenv('SEO_META_DISPOSABLE') !== 'yes') throw new RuntimeException('Disposable database required');
require __DIR__ . '/bootstrap.php';
require BASE_PATH . '/app/Support/functions.php';
use App\Support\Database;
use App\Repositories\StandRepository;
use App\Services\SeoService;
$pdo = Database::connection();
assert_true((int) $pdo->query('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()')->fetchColumn() === 0, 'Database must be empty');
foreach (glob(BASE_PATH . '/database/migrations/*.sql') as $migration) $pdo->exec((string) file_get_contents($migration));
foreach (['honig' => 'Honig', 'sonstiges' => 'Sonstiges', 'eier' => 'Eier'] as $slug => $name) {
    $pdo->prepare('INSERT INTO categories (slug, name) VALUES (?, ?) ON DUPLICATE KEY UPDATE name = VALUES(name)')->execute([$slug, $name]);
}
$categories = $pdo->query('SELECT slug, id FROM categories')->fetchAll(PDO::FETCH_KEY_PAIR);
$repository = new StandRepository();
$insert = $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, status, exact_offer, availability_text, self_service, trust_box) VALUES (?, ?, ?, ?, ?, 52, 13, 'published', ?, ?, ?, ?)");
$cases = [
    ['honig-in-konigs-wusterhausen-15712', 'Honig in Königs Wusterhausen', 'Königs Wusterhausen', '15712', 'Honig der Sorte Sommertracht. Sowohl naturbelassen als auch cremig.', '24 Stunden', 1, 0, 'honig'],
    ['sonstiges-in-dahme-15936', 'Sonstiges in Dahme', 'Dahme', '15936', 'Nüsse, Kürbisse, Obst (Angebot je nach Ertrag und Ernte)', 'Vorwiegend im Herbst', 0, 1, 'sonstiges'],
];
$output = [];
foreach ($cases as $case) {
    $category = array_pop($case);
    $insert->execute([strtoupper(bin2hex(random_bytes(13))), ...$case]);
    $id = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) VALUES (?, ?, 'approved')")->execute([$id, $categories[$category]]);
    $public = $repository->findPublished($case[0]);
    assert_true($public !== null, 'Approved stand must be public');
    $seo = SeoService::forView('stand-detail', ['stand' => $public], '');
    assert_true(str_contains($seo['description'], $case[4]), 'Actual repository offer must reach metadata');
    assert_true(mb_strlen($seo['description']) >= 120 && mb_strlen($seo['description']) <= 155, 'Reported stand metadata length');
    $output[$case[0]] = ['description' => $seo['description'], 'length' => mb_strlen($seo['description'])];
}
$pdo->prepare("UPDATE stands SET status = 'admin_review' WHERE id = ?")->execute([$id]);
assert_true($repository->findPublished($case[0]) === null, 'Unpublished stand must not reach SEO');
$pdo->prepare("UPDATE stands SET status = 'published', egg_content_review_required = 1, exact_offer = 'Noch nicht freigegebene Eierangabe', description = 'Noch nicht freigegebener Beschreibungstext' WHERE id = ?")->execute([$id]);
$pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) VALUES (?, ?, 'pending_review')")->execute([$id, $categories['eier']]);
$public = $repository->findPublished($case[0]);
assert_true($public !== null && $public['exact_offer'] === null && $public['description'] === null, 'Existing public projection suppresses reviewed content');
assert_true(!in_array('Eier', $public['categories'], true), 'Pending category stays out of public projection');
$description = SeoService::forView('stand-detail', ['stand' => $public], '')['description'];
assert_true(!str_contains($description, 'Eier') && !str_contains($description, 'Noch nicht'), 'Metadata uses only public fields');
$pdo->prepare("UPDATE stand_categories SET publication_status = 'pending_review' WHERE stand_id = ?")->execute([$id]);
assert_true($repository->findPublished($case[0]) === null, 'Stand without approved category must not reach SEO');
echo json_encode(['result' => 'PASS', 'cases' => $output, 'publication_checks' => 'PASS'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . PHP_EOL;
