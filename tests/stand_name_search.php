<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require BASE_PATH . '/app/Support/functions.php';

use App\Services\PublicStandSearchService;
use App\Support\Database;

$pdo = Database::connection();
$view = (string) file_get_contents(BASE_PATH . '/app/Views/home.php');
$javascript = (string) file_get_contents(BASE_PATH . '/public/assets/js/app.js');
$css = (string) file_get_contents(BASE_PATH . '/public/assets/css/home-search.css');
$repository = (string) file_get_contents(BASE_PATH . '/app/Repositories/StandRepository.php');

$checks = [
    'Kompaktes barrierearmes Feld ist Teil der bestehenden Suche' => str_contains($view, 'id="search-stand-name"')
        && str_contains($view, 'name="stand_name"')
        && str_contains($view, '<label for="search-stand-name">Standname</label>')
        && str_contains($view, 'type="search"')
        && str_contains($view, 'maxlength="100"'),
    'Namensfeld nutzt das bestehende responsive Suchraster' => str_contains($css, '.search-name-field')
        && str_contains($css, 'grid-template-columns:')
        && str_contains($css, '@media (max-width: 700px)'),
    'Namenssuche startet erst über den vorhandenen Suchablauf' => str_contains($javascript, "document.querySelector('#search-stand-name')")
        && !preg_match('/searchStandNameInput\.addEventListener\([\'\"]input[\'\"]/', $javascript)
        && str_contains($javascript, "'stand_name'"),
    'Zurücksetzen und Standortsuche berücksichtigen den Standnamen' => str_contains($javascript, 'form.reset()')
        && str_contains($javascript, "params.set('stand_name', standNameInput.value.trim())"),
    'Repository bewertet Namensähnlichkeit zentral und mit begrenzter Fehlertoleranz' => str_contains($repository, 'filterByStandName')
        && str_contains($repository, 'levenshtein(')
        && str_contains($repository, 'fuzzyNameThreshold'),
];

$pdo->beginTransaction();
try {
    $providerTypeId = (int) $pdo->query('SELECT id FROM provider_types WHERE is_active = 1 ORDER BY id LIMIT 1')->fetchColumn();
    $eggId = (int) $pdo->query("SELECT id FROM categories WHERE slug = 'eier'")->fetchColumn();
    $honeyId = (int) $pdo->query("SELECT id FROM categories WHERE slug = 'honig'")->fetchColumn();
    $suffix = strtolower(bin2hex(random_bytes(4)));
    $insert = $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, public_latitude, public_longitude, provider_type_id, sale_type, status, published_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'stand', 'published', NOW())");
    $assign = $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) VALUES (?, ?, 'approved')");

    $fixtures = [
        ['NAME-A-' . strtoupper($suffix), 'qa-sonnenhof-' . $suffix, 'Sonnenhof am Mühlenweg', 'Dahme/Mark', '15936', 51.8709, 13.4277, $eggId],
        ['NAME-B-' . strtoupper($suffix), 'qa-sonnengarten-' . $suffix, 'Sonnengarten West', 'Potsdam', '14467', 52.4000, 13.0500, $honeyId],
        ['NAME-C-' . strtoupper($suffix), 'qa-mondhof-' . $suffix, 'Mondhof', 'Dahme/Mark', '15936', 51.8710, 13.4280, $eggId],
    ];
    foreach ($fixtures as [$publicId, $slug, $name, $locality, $postalCode, $latitude, $longitude, $categoryId]) {
        $insert->execute([$publicId, $slug, $name, $locality, $postalCode, $latitude, $longitude, $latitude, $longitude, $providerTypeId]);
        $assign->execute([(int) $pdo->lastInsertId(), $categoryId]);
    }

    $service = new PublicStandSearchService();
    $partial = $service->search(['stand_name' => 'SONNENHOF']);
    $partialSlugs = array_column($partial['data'] ?? [], 'slug');
    $checks['Teilname funktioniert ohne Ort und unabhängig von Großschreibung'] = ($partial['status'] ?? null) === 200
        && in_array('qa-sonnenhof-' . $suffix, $partialSlugs, true)
        && !in_array('qa-mondhof-' . $suffix, $partialSlugs, true);

    $combined = $service->search(['stand_name' => 'sonnen', 'category' => 'eier']);
    $combinedSlugs = array_column($combined['data'] ?? [], 'slug');
    $checks['Namenssuche bleibt mit vorhandenen Filtern kombinierbar'] = in_array('qa-sonnenhof-' . $suffix, $combinedSlugs, true)
        && !in_array('qa-sonnengarten-' . $suffix, $combinedSlugs, true)
        && !in_array('qa-mondhof-' . $suffix, $combinedSlugs, true);

    $fuzzy = $service->search(['stand_name' => 'Sonenhof']);
    $fuzzySlugs = array_column($fuzzy['data'] ?? [], 'slug');
    $checks['Ein Tippfehler im Standnamen findet den gemeinten Stand'] = in_array('qa-sonnenhof-' . $suffix, $fuzzySlugs, true)
        && !in_array('qa-mondhof-' . $suffix, $fuzzySlugs, true);

    $fuzzyCombined = $service->search(['stand_name' => 'Sonengarten', 'category' => 'eier']);
    $fuzzyCombinedSlugs = array_column($fuzzyCombined['data'] ?? [], 'slug');
    $checks['Fuzzy-Suche respektiert bestehende Filter vollständig'] = !in_array('qa-sonnengarten-' . $suffix, $fuzzyCombinedSlugs, true)
        && !in_array('qa-mondhof-' . $suffix, $fuzzyCombinedSlugs, true);

    $unrelated = $service->search(['stand_name' => 'Bergquelle']);
    $unrelatedSlugs = array_column($unrelated['data'] ?? [], 'slug');
    $checks['Unähnliche Namen werden nicht als fuzzy Treffer ausgegeben'] = !in_array('qa-sonnenhof-' . $suffix, $unrelatedSlugs, true)
        && !in_array('qa-sonnengarten-' . $suffix, $unrelatedSlugs, true)
        && !in_array('qa-mondhof-' . $suffix, $unrelatedSlugs, true);

    $invalid = $service->search(['stand_name' => 'S']);
    $checks['Zu kurze Standnamen werden ohne Datenbankabfrage abgewiesen'] = ($invalid['status'] ?? null) === 422;
} finally {
    $pdo->rollBack();
}

$failed = array_keys(array_filter($checks, static fn (bool $passed): bool => !$passed));
foreach ($checks as $name => $passed) echo ($passed ? 'PASS' : 'FAIL') . ' ' . $name . PHP_EOL;
exit($failed === [] ? 0 : 1);
