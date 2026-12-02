<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\OperatorDashboardSaveService;
use App\Services\UploadService;
use App\Support\Database;

if (!class_exists(OperatorDashboardSaveService::class)) {
    fwrite(STDERR, "FAIL Die gemeinsame Dashboard-Speicherlogik fehlt.\n");
    exit(1);
}

$pdo = Database::connection();
$standId = 0;
$storedFiles = [];

try {
    $providerId = (int) $pdo->query("SELECT id FROM provider_types WHERE slug = 'commercial' LIMIT 1")->fetchColumn();
    $vegetableId = (int) $pdo->query("SELECT id FROM categories WHERE slug = 'gemuese' AND is_active = 1 LIMIT 1")->fetchColumn();
    assert_true($providerId > 0 && $vegetableId > 0, 'QA-Stammdaten fehlen.');

    $suffix = strtolower(bin2hex(random_bytes(5)));
    $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, provider_type_id, sale_type, status, published_at) VALUES (?, ?, 'QA Gemeinsames Speichern', 'Dahme/Mark', '15936', 51.87, 13.43, ?, 'farm_shop', 'published', NOW())")
        ->execute([strtoupper(substr(bin2hex(random_bytes(13)), 0, 26)), 'qa-unified-save-' . $suffix, $providerId]);
    $standId = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) VALUES (?, ?, 'approved')")
        ->execute([$standId, $vegetableId]);

    $imagePath = BASE_PATH . '/tests/fixtures/stand-images/honigtankstelle/stand-news-1.webp';
    $image = [
        'name' => 'entwurf.webp',
        'type' => 'image/webp',
        'tmp_name' => $imagePath,
        'error' => UPLOAD_ERR_OK,
        'size' => filesize($imagePath),
    ];

    $service = new OperatorDashboardSaveService();
    $result = $service->save($standId, 'commercial', [
        'stand_details' => [
            'categories' => [$vegetableId],
            'exact_offer' => 'Möhren aus eigener Ernte',
            'availability_text' => 'Täglich',
            'description' => 'Direkt am Hof.',
            'self_service' => '1',
        ],
        'season_products' => ['moehren'],
        'news_draft' => [
            'body' => 'Heute gibt es frische Möhren.',
            'is_fixed' => '0',
        ],
    ], ['news_image' => $image]);

    assert_true($result['errors'] === [], 'Gemeinsames Speichern meldete einen Fehler.');
    assert_true(array_values($result['saved']) === ['stand_details', 'season_products', 'news_draft'], 'Nicht alle geänderten Bereiche wurden bestätigt.');
    assert_true((string) $pdo->query('SELECT exact_offer FROM stands WHERE id = ' . $standId)->fetchColumn() === 'Möhren aus eigener Ernte', 'Standinformationen fehlen.');
    assert_true((string) $pdo->query('SELECT season_key FROM stand_products WHERE stand_id = ' . $standId)->fetchColumn() === 'moehren', 'Saisonprodukte fehlen.');
    $draft = $pdo->query('SELECT body, image_file_name FROM operator_news_drafts WHERE stand_id = ' . $standId)->fetch();
    assert_true($draft && $draft['body'] === 'Heute gibt es frische Möhren.' && $draft['image_file_name'], 'Text oder Bild des Entwurfs fehlen.');
    $storedFiles[] = (string) $draft['image_file_name'];
    assert_true((int) $pdo->query('SELECT COUNT(*) FROM stand_news WHERE stand_id = ' . $standId)->fetchColumn() === 0, 'Der Entwurf wurde unbeabsichtigt veröffentlicht.');

    $second = $service->save($standId, 'commercial', ['season_products' => ['zucchini']]);
    assert_true($second['errors'] === [], 'Spätere Produktspeicherung schlug fehl.');
    $draftAfterSecondSave = $pdo->query('SELECT body, image_file_name FROM operator_news_drafts WHERE stand_id = ' . $standId)->fetch();
    assert_true($draftAfterSecondSave === $draft, 'Ein späterer Speichervorgang hat den Entwurf verändert.');

    $partial = $service->save($standId, 'commercial', [
        'stand_details' => ['categories' => [], 'exact_offer' => 'Darf nicht gespeichert werden'],
        'season_products' => ['moehren'],
    ]);
    assert_true(isset($partial['errors']['stand_details']) && in_array('season_products', $partial['saved'], true), 'Teilfehler wurde nicht bereichsgenau behandelt.');
    assert_true((string) $pdo->query('SELECT exact_offer FROM stands WHERE id = ' . $standId)->fetchColumn() === 'Möhren aus eigener Ernte', 'Fehlerhafte Daten haben erfolgreich gespeicherte Daten überschrieben.');
    assert_true((string) $pdo->query('SELECT body FROM operator_news_drafts WHERE stand_id = ' . $standId)->fetchColumn() === 'Heute gibt es frische Möhren.', 'Teilfehler hat den Entwurf gelöscht.');

    $published = $service->save($standId, 'commercial', [
        'news_draft' => ['body' => 'Heute gibt es frische Möhren.', 'is_fixed' => '0'],
    ], [], true);
    assert_true($published['errors'] === [] && in_array('news_published', $published['saved'], true), 'Explizite Veröffentlichung schlug fehl.');
    $news = $pdo->query('SELECT body, image_file_name, status FROM stand_news WHERE stand_id = ' . $standId)->fetch();
    assert_true($news && $news['status'] === 'published' && $news['body'] === 'Heute gibt es frische Möhren.' && $news['image_file_name'] === $draft['image_file_name'], 'Veröffentlichung hat Entwurfstext oder Bild nicht übernommen.');
    assert_true((int) $pdo->query('SELECT COUNT(*) FROM operator_news_drafts WHERE stand_id = ' . $standId)->fetchColumn() === 0, 'Veröffentlichter Entwurf blieb gespeichert.');

    $dashboardScript = (string) file_get_contents(BASE_PATH . '/public/assets/js/operator-dashboard.js');
    $dashboardView = (string) file_get_contents(BASE_PATH . '/app/Views/operator/dashboard.php');
    $newsView = (string) file_get_contents(BASE_PATH . '/app/Views/operator/news-sections.php');
    $router = (string) file_get_contents(BASE_PATH . '/public/index.php');
    assert_true(str_contains($dashboardScript, 'data-dashboard-save-endpoint') && str_contains($dashboardScript, "submittedForms.set('news_draft', newsForm)"), 'Clientseitige Zusammenführung geänderter Bereiche fehlt.');
    assert_true(str_contains($dashboardView, 'data-dashboard-save-status') && str_contains($newsView, 'Entwurf gespeichert – noch nicht veröffentlicht.'), 'Status- oder Entwurfsanzeige fehlt.');
    assert_true(str_contains($router, '/verwalten/speichern') && str_contains($router, '/verwalten/neuigkeiten/entwurf-bild'), 'Gemeinsame Speicher- oder Entwurfsbildroute fehlt.');

    echo "PASS Gemeinsames Dashboard-Speichern bewahrt Entwürfe, Bilder und Teilerfolge.\n";
} finally {
    if ($standId > 0) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$standId]);
    foreach (array_unique($storedFiles) as $fileName) UploadService::deletePublicFile($fileName);
}
