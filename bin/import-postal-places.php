<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';
require BASE_PATH . '/app/Support/functions.php';

use App\Services\PostalPlaceImporter;
use App\Support\Database;

$arguments = array_slice($argv, 1);
$dryRun = in_array('--dry-run', $arguments, true);
$positional = array_values(array_filter($arguments, static fn (string $argument): bool => !str_starts_with($argument, '--')));
$csvPath = $positional[0] ?? (BASE_PATH . '/database/data/landundstand_brandenburg_orte_2026-07-01_wgs84.csv');
$importer = new PostalPlaceImporter();

try {
    $inspection = $importer->inspect($csvPath);
    if ($inspection['row_count'] !== 5771 || $inspection['unique_official_ids'] !== 5771 || $inspection['invalid_coordinates'] !== 0) {
        throw new RuntimeException('Die CSV hat die erwartete Integritätsprüfung nicht bestanden.');
    }
    if ($dryRun) {
        echo json_encode(['mode' => 'dry-run', ...$inspection], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;
        exit(0);
    }
    $result = $importer->import(Database::connection(), $csvPath, 5771);
    echo json_encode(['mode' => 'import', ...$inspection, ...$result], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;
} catch (Throwable $exception) {
    fwrite(STDERR, 'Ortsdatenimport fehlgeschlagen: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
