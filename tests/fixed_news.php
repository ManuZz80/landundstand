<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Repositories\StandRepository;
use App\Services\FixedNewsService;
use App\Support\Database;

$pdo = Database::connection();
$suffix = bin2hex(random_bytes(5));
$slug = 'qa-fixed-news-' . $suffix;
$publicId = strtoupper(substr(bin2hex(random_bytes(13)), 0, 26));
$pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, status, published_at) VALUES (?, ?, 'QA Fester Hinweis', 'Dahme/Mark', '15936', 51.8709, 13.4277, 'published', NOW())")->execute([$publicId, $slug]);
$standId = (int) $pdo->lastInsertId();

try {
    $insert = $pdo->prepare("INSERT INTO stand_news (stand_id, body, image_file_name, image_mime_type, image_width, image_height, status, published_at, expires_at) VALUES (?, ?, ?, ?, ?, ?, 'published', NOW(), DATE_ADD(NOW(), INTERVAL 24 HOUR))");
    $insert->execute([$standId, 'Unsere dauerhaft wichtige Preisliste.', 'qa/preisliste.webp', 'image/webp', 900, 1200]);
    $firstId = (int) $pdo->lastInsertId();
    $service = new FixedNewsService($pdo);
    $service->setEnabled($standId, true);
    $service->selectWhileEnabled($standId, $firstId);
    assert_true((int) $pdo->query("SELECT is_fixed FROM stand_news WHERE id={$firstId}")->fetchColumn() === 1, 'An explicit fixed-news selection was not stored.');

    $insert->execute([$standId, 'Heute frische Eier eingetroffen.', null, null, null, null]);
    $secondId = (int) $pdo->lastInsertId();
    usleep(10000);
    $insert->execute([$standId, 'Morgen öffnen wir eine Stunde später.', null, null, null, null]);
    $latestId = (int) $pdo->lastInsertId();

    $repository = new StandRepository();
    $visible = $repository->standDetailNews($standId);
    assert_true(array_map('intval', array_column($visible, 'id')) === [$latestId, $firstId], 'Stand detail does not show the latest additional news before the fixed news.');

    $service->selectWhileEnabled($standId, $secondId);
    $selectedCount = (int) $pdo->query("SELECT COUNT(*) FROM stand_news WHERE stand_id={$standId} AND is_fixed=1")->fetchColumn();
    $visible = $repository->standDetailNews($standId);
    assert_true($selectedCount === 1 && array_map('intval', array_column($visible, 'id')) === [$latestId, $secondId], 'Replacing the fixed news did not keep the latest news first and exactly one fixed selection.');

    $service->setEnabled($standId, false);
    $visible = $repository->standDetailNews($standId);
    assert_true(array_map('intval', array_column($visible, 'id')) === [$latestId], 'Disabling fixed news must leave exactly one latest news item visible.');
    assert_true(strtotime((string) $pdo->query("SELECT expires_at FROM stand_news WHERE id={$secondId}")->fetchColumn()) <= time(), 'Deactivating a fixed news item must archive it immediately.');

    $insert->execute([$standId, 'Eine neue bebilderte Meldung.', 'qa/neu.webp', 'image/webp', 900, 900]);
    $newImageId = (int) $pdo->lastInsertId();
    assert_true((int) $pdo->query("SELECT fixed_news_enabled FROM stands WHERE id={$standId}")->fetchColumn() === 0, 'Fixed-news preference was not persisted.');

    $service->select($standId, $newImageId);
    $service->clearOnRemoval($standId, $newImageId);
    assert_true((int) $pdo->query("SELECT fixed_news_enabled FROM stands WHERE id={$standId}")->fetchColumn() === 1, 'Removing one selected item must keep the general fixed-news preference available.');
    assert_true((int) $pdo->query("SELECT is_fixed FROM stand_news WHERE id={$newImageId}")->fetchColumn() === 0, 'Removing the selected fixed news did not clear its fixed marker.');

    $migration = (string) file_get_contents(BASE_PATH . '/database/migrations/060_fixed_stand_news.sql');
    $controller = (string) file_get_contents(BASE_PATH . '/app/Controllers/OperatorController.php');
    $publicView = (string) file_get_contents(BASE_PATH . '/app/Views/stand-detail.php');
    assert_true(str_contains($migration, 'fixed_news_enabled') && str_contains($migration, 'is_fixed') && str_contains($migration, 'MIN(id)'), 'Migration does not initialize the first published image as fixed news.');
    assert_true(str_contains($controller, 'updateFixedNews') && str_contains($controller, 'selectWhileEnabled') && !str_contains($controller, 'selectFirstImageIfNeeded'), 'Operator workflow must manage fixed news explicitly without automatic image selection.');
    assert_true(str_contains($publicView, 'Fester Hinweis') && !str_contains($publicView, 'news_page='), 'Public stand view does not label the fixed news or still exposes old pagination.');

    echo "PASS explicit fixed news, replacement, opt-out and two-item stand display\n";
} finally {
    $pdo->prepare('DELETE FROM stands WHERE id=?')->execute([$standId]);
}
