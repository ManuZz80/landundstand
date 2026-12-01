<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/bootstrap.php';

use App\Services\LabelTemplateImportService;

$commit = in_array('--commit', $argv, true);
$batchRoot = BASE_PATH . '/config/label_template_import_batches';
$files = glob($batchRoot . '/glabels-*.json') ?: [];
sort($files, SORT_NATURAL | SORT_FLAG_CASE);
if ($files === []) {
    fwrite(STDERR, "Keine Etikettenkatalog-Batches gefunden.\n");
    exit(1);
}

$service = new LabelTemplateImportService();
$combined = [
    'filename' => 'glabels-catalog-batches.json',
    'format' => 'json',
    'rows' => [],
    'counts' => ['insert' => 0, 'update' => 0, 'skip' => 0, 'reject' => 0],
];
foreach ($files as $file) {
    $contents = file_get_contents($file);
    if ($contents === false) throw new RuntimeException('Batch konnte nicht gelesen werden: ' . basename($file));
    $preview = $service->preview(basename($file), 'json', $contents);
    $combined['rows'] = array_merge($combined['rows'], $preview['rows']);
    foreach ($combined['counts'] as $key => $_) $combined['counts'][$key] += (int) $preview['counts'][$key];
}

if ($combined['counts']['reject'] > 0) {
    fwrite(STDERR, json_encode(['status' => 'rejected', 'counts' => $combined['counts']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL);
    exit(2);
}

if (!$commit) {
    echo json_encode(['status' => 'preview', 'counts' => $combined['counts'], 'files' => array_map('basename', $files)], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;
    exit(0);
}

$counts = $service->commit($combined, null);
echo json_encode(['status' => 'committed', 'counts' => $counts, 'files' => array_map('basename', $files)], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;
