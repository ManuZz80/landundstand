<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\BulkStandImportService;
use App\Support\Crypto;
use App\Support\Database;

$pdo = Database::connection();
$suffix = strtolower(bin2hex(random_bytes(5)));
$email = 'qa-bulk-' . $suffix . '@example.invalid';
$emailHash = hash('sha256', mb_strtolower($email));
$standId = 0;
$csv = tempnam(sys_get_temp_dir(), 'bulk-csv-');
$json = tempnam(sys_get_temp_dir(), 'bulk-json-');
$xlsx = tempnam(sys_get_temp_dir(), 'bulk-xlsx-');

try {
    $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, status, submission_kind) VALUES (?, ?, 'QA Massenimport', 'Dahme/Mark', '15936', 51.8709, 13.4277, 'published', 'self')")
        ->execute([strtoupper(substr(bin2hex(random_bytes(16)), 0, 26)), 'qa-bulk-' . $suffix]);
    $standId = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO operator_permissions (stand_id, email_encrypted, email_lookup_hash, email_verified_at, verification_source, is_active) VALUES (?, ?, ?, NOW(), 'admin', 1)")
        ->execute([$standId, Crypto::encrypt($email), $emailHash]);

    $service = new BulkStandImportService();
    assert_true($service->accessStatus($emailHash) === 'none', 'Unexpected initial bulk import access.');
    $service->requestAccess($emailHash, $standId);
    assert_true($service->accessStatus($emailHash) === 'requested', 'Bulk import request was not stored.');
    $requestId = (int) $pdo->query("SELECT id FROM bulk_import_access_requests WHERE email_lookup_hash = " . $pdo->quote($emailHash))->fetchColumn();
    $service->decideAccess($requestId, 'approved', 1);
    assert_true($service->accessStatus($emailHash) === 'approved', 'Bulk import request was not approved.');

    file_put_contents($csv, "Standname;Straße;Hausnummer;PLZ;Ort;Öffnungszeiten\nErdbeerstand;Dorfstraße;7;15936;Dahme/Mark;Mo-Fr 8-18 Uhr\n");
    file_put_contents($json, json_encode(['locations' => [['name' => 'Marktstand', 'street' => 'Markt', 'house_number' => '1', 'postal_code' => '14467', 'locality' => 'Potsdam']]], JSON_THROW_ON_ERROR));
    $parse = new ReflectionMethod(BulkStandImportService::class, 'parse');
    $normalize = new ReflectionMethod(BulkStandImportService::class, 'normalize');
    $csvRows = $parse->invoke($service, $csv, 'csv');
    $jsonRows = $parse->invoke($service, $json, 'json');
    $csvPreview = $normalize->invoke($service, $csvRows[0]);
    $jsonPreview = $normalize->invoke($service, $jsonRows[0]);
    assert_true($csvPreview['name'] === 'Erdbeerstand' && $csvPreview['postal_code'] === '15936' && $csvPreview['issues'] === [], 'CSV normalization failed.');
    assert_true($jsonPreview['name'] === 'Marktstand' && $jsonPreview['locality'] === 'Potsdam' && $jsonPreview['issues'] === [], 'JSON normalization failed.');
    assert_true(class_exists(ZipArchive::class), 'XLSX requires the ZipArchive extension.');
    $zip = new ZipArchive();
    assert_true($zip->open($xlsx, ZipArchive::OVERWRITE) === true, 'XLSX fixture could not be created.');
    $zip->addFromString('xl/sharedStrings.xml', '<?xml version="1.0"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><si><t>Standname</t></si><si><t>PLZ</t></si><si><t>Ort</t></si><si><t>Straße</t></si><si><t>XLSX Stand</t></si><si><t>15936</t></si><si><t>Dahme/Mark</t></si><si><t>Dorfstraße</t></si></sst>');
    $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData><row r="1"><c r="A1" t="s"><v>0</v></c><c r="B1" t="s"><v>1</v></c><c r="C1" t="s"><v>2</v></c><c r="D1" t="s"><v>3</v></c></row><row r="2"><c r="A2" t="s"><v>4</v></c><c r="B2" t="s"><v>5</v></c><c r="C2" t="s"><v>6</v></c><c r="D2" t="s"><v>7</v></c></row></sheetData></worksheet>');
    $zip->close();
    $xlsxRows = $parse->invoke($service, $xlsx, 'xlsx');
    $xlsxPreview = $normalize->invoke($service, $xlsxRows[0]);
    assert_true($xlsxPreview['name'] === 'XLSX Stand' && $xlsxPreview['postal_code'] === '15936', 'XLSX normalization failed.');

    $batchId = $service->submit($emailHash, [], 'https://example.com/standorte');
    assert_true($batchId > 0 && count($service->operatorBatches($emailHash)) === 1, 'Website import draft was not stored.');
    $overview = $service->adminOverview();
    assert_true(($overview['requests'][0]['email'] ?? '') === $email && ($overview['batches'][0]['source_type'] ?? '') === 'website', 'Admin overview does not expose the approved request and draft.');
    $service->decideBatch($batchId, 'in_review', 1);
    assert_true($service->operatorBatches($emailHash)[0]['status'] === 'in_review', 'Batch review status was not stored.');
    $pdo->prepare("UPDATE bulk_import_batches SET status = 'completed', reviewed_at = DATE_SUB(NOW(), INTERVAL 181 DAY) WHERE id = ?")->execute([$batchId]);
    $purge = new ReflectionMethod(\App\Services\PrivacyRetentionService::class, 'purgeBulkImports');
    $purged = $purge->invoke(new \App\Services\PrivacyRetentionService(), 90, 180, 500);
    assert_true(($purged['deleted_history'] ?? 0) === 1 && $service->operatorBatches($emailHash) === [], 'Completed import history retention failed.');

    $operatorView = (string) file_get_contents(BASE_PATH . '/app/Views/operator/dashboard.php');
    $importView = (string) file_get_contents(BASE_PATH . '/app/Views/operator/bulk-import.php');
    $adminView = (string) file_get_contents(BASE_PATH . '/app/Views/admin/bulk-imports.php');
    $router = (string) file_get_contents(BASE_PATH . '/public/index.php');
    assert_true(str_contains($operatorView, 'Massenimport freischalten lassen') && str_contains($operatorView, 'form-stack'), 'Operator access request UI is missing or unspaced.');
    assert_true(str_contains($importView, 'CSV, JSON oder XLSX') && str_contains($importView, 'button-row'), 'Operator import UI is incomplete.');
    assert_true(str_contains($adminView, 'Freischaltungsanträge') && str_contains($adminView, 'Eingereichte Importentwürfe'), 'Admin review UI is incomplete.');
    assert_true(str_contains($router, '/verwalten/massenimport/freischaltung') && str_contains($router, '/admin/system/massenimporte'), 'Bulk import routes are missing.');

    echo "PASS Betreiber beantragt und Admin genehmigt den standübergreifenden Massenimport\n";
    echo "PASS CSV und JSON werden in einen gemeinsamen Importentwurf normalisiert\n";
    echo "PASS XLSX wird mit der produktiv erforderlichen Servererweiterung normalisiert\n";
    echo "PASS Webseitenquelle und Importstatus bleiben bis zur Adminprüfung unveröffentlicht\n";
    echo "PASS Importquellen und abgeschlossene Vorschauen unterliegen der Aufbewahrungsbereinigung\n";
    echo "PASS Betreiber- und Adminoberflächen erfüllen Abstands- und Aktionsstandard\n";
} finally {
    $pdo->prepare('DELETE FROM bulk_import_batches WHERE email_lookup_hash = ?')->execute([$emailHash]);
    $pdo->prepare('DELETE FROM bulk_import_access_requests WHERE email_lookup_hash = ?')->execute([$emailHash]);
    if ($standId > 0) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$standId]);
    @unlink($csv);
    @unlink($json);
    @unlink($xlsx);
}
