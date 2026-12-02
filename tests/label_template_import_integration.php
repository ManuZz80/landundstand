<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\LabelTemplateImportService;
use App\Support\Database;

$service = new LabelTemplateImportService();
$pdo = Database::connection();
$manufacturerKey = 'codeximporttest';
$filename = 'codex-label-import-test.json';

$cleanup = static function () use ($pdo, $manufacturerKey, $filename): void {
    $pdo->prepare('DELETE FROM label_template_catalog WHERE manufacturer_key = ?')->execute([$manufacturerKey]);
    $pdo->prepare('DELETE FROM label_template_imports WHERE original_filename = ?')->execute([$filename]);
};

$cleanup();
try {
    $payload = json_encode([
        ['manufacturer' => 'Codex Import Test', 'code' => '0001/1', 'product_name' => 'Unbestätigte Testvorlage', 'verification_status' => 'unconfirmed'],
        ['manufacturer' => 'Codex Import Test', 'code' => '0002', 'product_name' => 'Fehlerhafte verifizierte Vorlage', 'verification_status' => 'verified'],
    ], JSON_THROW_ON_ERROR);
    $preview = $service->preview($filename, 'json', $payload);
    assert_true($preview['counts']['insert'] === 1 && $preview['counts']['reject'] === 1, 'Valid and invalid import rows were not classified correctly.');
    $counts = $service->commit($preview, null);
    assert_true($counts['insert'] === 1 && (int) $pdo->query("SELECT COUNT(*) FROM label_template_catalog WHERE manufacturer_key = 'codeximporttest'")->fetchColumn() === 1, 'Validated import was not committed.');

    $protected = $service->preview('protected.json', 'json', json_encode([
        ['manufacturer' => 'HERMA', 'code' => '4464', 'product_name' => 'Nicht verifiziert', 'verification_status' => 'unconfirmed'],
    ], JSON_THROW_ON_ERROR));
    assert_true($protected['counts']['skip'] === 1, 'Verified catalog record was not protected against an unconfirmed overwrite.');

    $geometryConflict = $service->preview('geometry-conflict.json', 'json', json_encode([[
        'manufacturer' => 'Codex Import Test', 'code' => '0042', 'product_name' => 'Widersprüchliche Geometrie', 'verification_status' => 'verified',
        'source_url' => 'https://example.test/source', 'geometry_key' => 'a4-3x8-70x37-herma', 'paper_format' => 'A4',
        'paper_width' => 210, 'paper_height' => 297, 'columns' => 3, 'rows' => 8, 'label_width' => 69, 'label_height' => 37.125,
        'margin_x' => 0, 'margin_y' => 0, 'gap_x' => 0, 'gap_y' => 0,
    ]], JSON_THROW_ON_ERROR));
    assert_true($geometryConflict['counts']['reject'] === 1, 'Conflicting shared geometry was not rejected before import.');

    $duplicates = $service->preview('duplicates.json', 'json', json_encode([
        ['manufacturer' => 'Codex Import Test', 'code' => '0003/1', 'product_name' => 'A', 'verification_status' => 'unconfirmed'],
        ['manufacturer' => 'Codex Import Test', 'code' => '00 03-1', 'product_name' => 'B', 'verification_status' => 'unconfirmed'],
    ], JSON_THROW_ON_ERROR));
    assert_true($duplicates['counts']['reject'] === 1, 'Duplicate normalized article number was not rejected.');

    $rollback = $service->preview('rollback.json', 'json', json_encode([
        ['manufacturer' => 'Codex Import Test', 'code' => '0099/1', 'product_name' => 'Rollback A', 'verification_status' => 'unconfirmed'],
        ['manufacturer' => 'Codex Import Test', 'code' => '0099/2', 'product_name' => 'Rollback B', 'verification_status' => 'unconfirmed'],
    ], JSON_THROW_ON_ERROR));
    $rollback['rows'][1]['normalized_code'] = $rollback['rows'][0]['normalized_code'];
    $rollback['rows'][1]['compact_code'] = $rollback['rows'][0]['compact_code'];
    $failed = false;
    try { $service->commit($rollback, null); } catch (Throwable) { $failed = true; }
    assert_true($failed, 'Deliberately conflicting import did not fail.');
    assert_true((int) $pdo->query("SELECT COUNT(*) FROM label_template_catalog WHERE manufacturer_key = 'codeximporttest' AND original_code LIKE '0099%'")->fetchColumn() === 0, 'Failed import was not rolled back completely.');
} finally {
    $cleanup();
}

echo "PASS label template import validation, protection and rollback tests\n";
