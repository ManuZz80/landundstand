<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\LabelTemplateCatalogService;
use App\Services\LabelTemplateImportService;
use App\Support\Database;

$service = new LabelTemplateImportService();
$combined = ['filename' => 'qa-glabels-catalog.json', 'format' => 'json', 'rows' => [], 'counts' => ['insert' => 0, 'update' => 0, 'skip' => 0, 'reject' => 0]];
$firstAlias = null;
$firstAliasManufacturer = null;
$firstCanonicalCode = null;
foreach (glob(BASE_PATH . '/config/label_template_import_batches/glabels-*.json') ?: [] as $file) {
    $contents = (string) file_get_contents($file);
    $payload = json_decode($contents, true, 64, JSON_THROW_ON_ERROR);
    foreach ($payload['templates'] as $template) {
        if ($firstAlias === null && !empty($template['aliases'])) {
            $firstAlias = $template['aliases'][0];
            $firstAliasManufacturer = $template['manufacturer'];
            $firstCanonicalCode = $template['code'];
        }
    }
    $preview = $service->preview(basename($file), 'json', $contents);
    $combined['rows'] = array_merge($combined['rows'], $preview['rows']);
    foreach ($combined['counts'] as $key => $_) $combined['counts'][$key] += $preview['counts'][$key];
}
assert_true(count($combined['rows']) === 72 && $combined['counts']['reject'] === 0, 'Seed batches are incomplete or rejected.');
if ($combined['counts']['insert'] + $combined['counts']['update'] > 0) $service->commit($combined, null);

$pdo = Database::connection();
assert_true((int) $pdo->query("SELECT COUNT(*) FROM label_template_catalog WHERE source_type = 'glabels_mit'")->fetchColumn() === 72, 'Not all gLabels templates are stored.');
assert_true((int) $pdo->query("SELECT COUNT(*) FROM label_template_catalog WHERE source_type = 'glabels_mit' AND verification_status = 'technical'")->fetchColumn() === 72, 'Imported templates have the wrong verification status.');
assert_true((int) $pdo->query("SELECT COUNT(*) FROM label_template_aliases a JOIN label_template_catalog c ON c.id = a.template_id WHERE c.source_type = 'glabels_mit'")->fetchColumn() === 135, 'Imported aliases are incomplete.');
assert_true((int) $pdo->query("SELECT COUNT(*) FROM label_template_catalog WHERE manufacturer_key = 'herma' AND original_code IN ('4464','8644') AND verification_status = 'verified'")->fetchColumn() === 2, 'Original verified HERMA templates were changed.');
assert_true((int) $pdo->query("SELECT COUNT(*) FROM label_template_catalog WHERE manufacturer_key = 'herlitz' AND original_code = '083230/3'")->fetchColumn() === 1, 'Original Herlitz template was lost.');

$catalog = new LabelTemplateCatalogService();
$aliasResult = $catalog->search((string) $firstAliasManufacturer, (string) $firstAlias);
assert_true($aliasResult['status'] === 'technical' && ($aliasResult['matches'][0]['code'] ?? null) === $firstCanonicalCode, 'Alias search did not resolve the canonical technical template.');
$started = microtime(true);
$technicalPage = $catalog->adminPage(['verification_status' => 'technical'], 1, 20);
$duration = microtime(true) - $started;
assert_true($technicalPage['total'] === 72 && $technicalPage['total_pages'] === 4 && count($technicalPage['items']) === 20, 'Server-side status filter or pagination is incorrect.');
assert_true($duration < 2.0, 'Catalog filter is unexpectedly slow.');
$averyPage = $catalog->adminPage(['manufacturer' => 'Avery Zweckform'], 1, 100);
assert_true($averyPage['total'] === 42, 'Manufacturer filter does not return the imported Avery catalog.');

$repeat = ['insert' => 0, 'update' => 0, 'skip' => 0, 'reject' => 0];
foreach (glob(BASE_PATH . '/config/label_template_import_batches/glabels-*.json') ?: [] as $file) {
    $preview = $service->preview(basename($file), 'json', (string) file_get_contents($file));
    foreach ($repeat as $key => $_) $repeat[$key] += $preview['counts'][$key];
}
assert_true($repeat === ['insert' => 0, 'update' => 0, 'skip' => 72, 'reject' => 0], 'Repeated seed import is not idempotent.');
echo "PASS label catalog seed, aliases, filters and idempotent import\n";
