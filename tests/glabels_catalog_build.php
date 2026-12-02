<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\LabelTemplateCatalogService;

$batchRoot = BASE_PATH . '/config/label_template_import_batches';
$report = json_decode((string) file_get_contents($batchRoot . '/BUILD_REPORT.json'), true, 32, JSON_THROW_ON_ERROR);
assert_true($report['source_commit'] === '37901c153cf7f3abffe4e9355e00755d2b152b5b', 'Source commit is not pinned.');
assert_true($report['templates'] === 72 && $report['aliases'] === 135, 'Generated catalog counts changed unexpectedly.');
assert_true($report['manufacturers'] === ['APLI' => 4, 'Avery Zweckform' => 42, 'HERMA' => 22, 'SIGEL' => 4], 'Manufacturer distribution is incorrect.');
assert_true(($report['excluded']['unsupported_shape'] ?? 0) > 0 && ($report['excluded']['invalid_geometry'] ?? 0) > 0, 'Unsupported or invalid source records were not documented.');

$rows = [];
foreach (glob($batchRoot . '/glabels-*.json') ?: [] as $file) {
    assert_true(filesize($file) < 2_097_152, 'A generated batch exceeds the existing upload limit.');
    $payload = json_decode((string) file_get_contents($file), true, 64, JSON_THROW_ON_ERROR);
    assert_true(count($payload['templates']) <= 2000, 'A generated batch exceeds the existing row limit.');
    $rows = array_merge($rows, $payload['templates']);
}
assert_true(count($rows) === 72, 'Generated batch contents do not match the build report.');
$codes = [];
$aliasCount = 0;
foreach ($rows as $row) {
    assert_true($row['verification_status'] === 'technical' && $row['source_type'] === 'glabels_mit', 'gLabels data was incorrectly marked as manufacturer verified.');
    assert_true(str_contains($row['source_url'], $report['source_commit']) && str_contains($row['source_note'], 'MIT/X'), 'Source provenance is incomplete.');
    $right = $row['margin_x'] + $row['columns'] * $row['label_width'] + max(0, $row['columns'] - 1) * $row['gap_x'];
    $bottom = $row['margin_y'] + $row['rows'] * $row['label_height'] + max(0, $row['rows'] - 1) * $row['gap_y'];
    assert_true($right <= $row['paper_width'] + 0.01 && $bottom <= $row['paper_height'] + 0.01, 'Generated geometry exceeds the A4 sheet.');
    $normalized = LabelTemplateCatalogService::normalizeCode($row['code'])['normalized'];
    $key = LabelTemplateCatalogService::normalizeManufacturer($row['manufacturer']) . ':' . $normalized;
    assert_true(!isset($codes[$key]), 'A manufacturer/article number was generated twice.');
    $codes[$key] = true;
    $aliasCount += count($row['aliases']);
}
assert_true($aliasCount === 135, 'Alias count differs from the generated report.');
assert_true(is_file(BASE_PATH . '/app/ThirdPartyLicenses/glabels-template-database.txt'), 'MIT/X license notice is missing from the product sources.');

$tempRoot = sys_get_temp_dir() . '/landstand-glabels-' . bin2hex(random_bytes(6));
$source = $tempRoot . '/source';
$output = $tempRoot . '/output';
mkdir($source, 0775, true);
$fixture = <<<'XML'
<?xml version="1.0"?>
<Glabels-templates>
  <Template brand="Herma" part="UNIT-1" size="A4" description="Unit conversion"><Label-rectangle id="0" width="1in" height="72pt"><Layout nx="2" ny="2" x0="1cm" y0="10mm" dx="1in" dy="72pt"/></Label-rectangle></Template>
  <Template brand="Herma" part="UNIT-ALIAS" equiv="UNIT-1"/>
</Glabels-templates>
XML;
foreach (['herma-iso-templates.xml', 'avery-iso-templates.xml', 'zweckform-iso-templates.xml', 'misc-iso-templates.xml'] as $file) {
    file_put_contents($source . '/' . $file, $file === 'herma-iso-templates.xml' ? $fixture : "<?xml version=\"1.0\"?><Glabels-templates/>\n");
}
$command = [PHP_BINARY, BASE_PATH . '/tools/build-glabels-label-import.php', $source, $output, str_repeat('a', 40)];
$pipes = [];
$process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, BASE_PATH);
$stdout = stream_get_contents($pipes[1]);
$stderr = stream_get_contents($pipes[2]);
fclose($pipes[1]); fclose($pipes[2]);
$exit = proc_close($process);
assert_true($exit === 0, 'Fixture conversion failed: ' . $stderr);
$fixturePayload = json_decode((string) file_get_contents($output . '/glabels-herma.json'), true, 32, JSON_THROW_ON_ERROR);
$converted = $fixturePayload['templates'][0];
assert_true(abs($converted['label_width'] - 25.4) < 0.001 && abs($converted['label_height'] - 25.4) < 0.001, 'Inch or point conversion is incorrect.');
assert_true(abs($converted['margin_x'] - 10.0) < 0.001 && abs($converted['margin_y'] - 10.0) < 0.001, 'Centimetre or millimetre conversion is incorrect.');
assert_true($converted['aliases'] === ['UNIT-ALIAS'], 'Equivalent article number was not converted to an alias.');

$removeTree = static function (string $path) use (&$removeTree): void {
    if (!is_dir($path)) { if (is_file($path)) unlink($path); return; }
    foreach (scandir($path) ?: [] as $entry) if ($entry !== '.' && $entry !== '..') $removeTree($path . DIRECTORY_SEPARATOR . $entry);
    rmdir($path);
};
$removeTree($tempRoot);
echo "PASS gLabels catalog is reproducible, licensed, bounded and geometrically valid\n";
