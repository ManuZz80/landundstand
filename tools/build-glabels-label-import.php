<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Dieses Werkzeug darf nur auf der Kommandozeile ausgeführt werden.\n");
    exit(1);
}

$sourceRoot = $argv[1] ?? '';
$outputRoot = $argv[2] ?? '';
$commit = $argv[3] ?? '';
if (!is_dir($sourceRoot) || $outputRoot === '' || !preg_match('/^[a-f0-9]{40}$/', $commit)) {
    fwrite(STDERR, "Aufruf: php tools/build-glabels-label-import.php <templates-ordner> <ausgabeordner> <commit>\n");
    exit(1);
}

$sources = [
    'herma-iso-templates.xml',
    'avery-iso-templates.xml',
    'zweckform-iso-templates.xml',
    'misc-iso-templates.xml',
];
$brandMap = [
    'Herma' => 'HERMA',
    'Avery' => 'Avery Zweckform',
    'Zweckform' => 'Avery Zweckform',
    'APLI' => 'APLI',
    'Apli' => 'APLI',
    'Sigel' => 'SIGEL',
];
$excluded = [];
$templates = [];
$aliases = [];

function lengthMillimetres(string $value): float
{
    $value = trim($value);
    if (!preg_match('/^(-?(?:\d+(?:\.\d+)?|\.\d+))\s*(pt|in|mm|cm|pc)?$/i', $value, $match)) {
        throw new RuntimeException('Unbekannte Maßeinheit: ' . $value);
    }
    $number = (float) $match[1];
    $unit = strtolower($match[2] ?? 'pt');
    return $number * match ($unit) {
        'mm' => 1.0,
        'cm' => 10.0,
        'in' => 25.4,
        'pc' => 25.4 / 6.0,
        default => 25.4 / 72.0,
    };
}

function decimal(float $value): float
{
    return round(abs($value) < 0.0005 ? 0.0 : $value, 3);
}

foreach ($sources as $filename) {
    $path = rtrim($sourceRoot, '/\\') . DIRECTORY_SEPARATOR . $filename;
    $contents = file_get_contents($path);
    if ($contents === false) throw new RuntimeException('Quelldatei fehlt: ' . $filename);
    if (stripos($contents, '<!DOCTYPE') !== false || stripos($contents, '<!ENTITY') !== false) {
        throw new RuntimeException('Unsichere XML-Deklaration in ' . $filename);
    }
    $document = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    $loaded = $document->loadXML($contents, LIBXML_NONET | LIBXML_NOBLANKS | LIBXML_NOERROR | LIBXML_NOWARNING);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    if (!$loaded) throw new RuntimeException('XML konnte nicht gelesen werden: ' . $filename);

    foreach ($document->getElementsByTagName('Template') as $template) {
        if (!$template instanceof DOMElement) continue;
        $sourceBrand = $template->getAttribute('brand');
        if (!isset($brandMap[$sourceBrand])) continue;
        $manufacturer = $brandMap[$sourceBrand];
        $part = trim($template->getAttribute('part'));
        $key = mb_strtolower($manufacturer, 'UTF-8') . ':' . $part;
        $equivalent = trim($template->getAttribute('equiv'));
        if ($equivalent !== '') {
            $aliases[mb_strtolower($manufacturer, 'UTF-8') . ':' . $equivalent][] = $part;
            continue;
        }
        if (strtoupper(trim($template->getAttribute('size'))) !== 'A4') {
            $excluded['paper_format'] = ($excluded['paper_format'] ?? 0) + 1;
            continue;
        }
        $rectangles = $template->getElementsByTagName('Label-rectangle');
        $unsupportedShapes = $template->getElementsByTagName('Label-round')->length
            + $template->getElementsByTagName('Label-ellipse')->length
            + $template->getElementsByTagName('Label-cd')->length
            + $template->getElementsByTagName('Label-continuous')->length;
        if ($unsupportedShapes > 0 || $rectangles->length !== 1) {
            $excluded['unsupported_shape'] = ($excluded['unsupported_shape'] ?? 0) + 1;
            continue;
        }
        $rectangle = $rectangles->item(0);
        if (!$rectangle instanceof DOMElement) continue;
        $layouts = $rectangle->getElementsByTagName('Layout');
        if ($layouts->length !== 1) {
            $excluded['multiple_layouts'] = ($excluded['multiple_layouts'] ?? 0) + 1;
            continue;
        }
        $layout = $layouts->item(0);
        if (!$layout instanceof DOMElement) continue;

        try {
            $labelWidth = lengthMillimetres($rectangle->getAttribute('width'));
            $labelHeight = lengthMillimetres($rectangle->getAttribute('height'));
            $columns = (int) $layout->getAttribute('nx');
            $rows = (int) $layout->getAttribute('ny');
            $startX = lengthMillimetres($layout->getAttribute('x0') !== '' ? $layout->getAttribute('x0') : '0pt');
            $startY = lengthMillimetres($layout->getAttribute('y0') !== '' ? $layout->getAttribute('y0') : '0pt');
            $pitchX = $columns > 1 ? lengthMillimetres($layout->getAttribute('dx')) : $labelWidth;
            $pitchY = $rows > 1 ? lengthMillimetres($layout->getAttribute('dy')) : $labelHeight;
        } catch (RuntimeException) {
            $excluded['invalid_unit'] = ($excluded['invalid_unit'] ?? 0) + 1;
            continue;
        }
        $gapX = $pitchX - $labelWidth;
        $gapY = $pitchY - $labelHeight;
        $right = $startX + max(0, $columns - 1) * $pitchX + $labelWidth;
        $bottom = $startY + max(0, $rows - 1) * $pitchY + $labelHeight;
        if ($columns < 1 || $rows < 1 || $labelWidth <= 0 || $labelHeight <= 0 || $startX < -0.001 || $startY < -0.001 || $gapX < -0.01 || $gapY < -0.01 || $right > 210.1 || $bottom > 297.1) {
            $excluded['invalid_geometry'] = ($excluded['invalid_geometry'] ?? 0) + 1;
            continue;
        }
        $geometry = [210.0, 297.0, $columns, $rows, decimal($labelWidth), decimal($labelHeight), decimal($startX), decimal($startY), decimal(max(0, $gapX)), decimal(max(0, $gapY))];
        $geometryKey = 'glabels-a4-' . substr(hash('sha256', json_encode($geometry, JSON_PRESERVE_ZERO_FRACTION)), 0, 20);
        $description = trim($template->getAttribute('description') ?: $template->getAttribute('_description'));
        $sourceUrl = 'https://github.com/j-evins/glabels-qt/blob/' . $commit . '/templates/' . rawurlencode($filename);
        $templates[$key] = [
            'manufacturer' => $manufacturer,
            'code' => $part,
            'product_name' => trim($manufacturer . ' ' . $part . ($description !== '' ? ' – ' . $description : '') . sprintf(' · %.3g × %.3g mm · %d × %d', $labelWidth, $labelHeight, $columns, $rows)),
            'verification_status' => 'technical',
            'aliases' => [],
            'source_url' => $sourceUrl,
            'source_note' => 'gLabels-qt Vorlagendatenbank, Commit ' . $commit . ', MIT/X. Geometrie automatisiert konvertiert und rechnerisch auf A4 geprüft; nicht herstellerverifiziert und nicht physisch testgedruckt.',
            'source_type' => 'glabels_mit',
            'verified_at' => null,
            'geometry_key' => $geometryKey,
            'paper_format' => 'A4',
            'paper_width' => 210.0,
            'paper_height' => 297.0,
            'columns' => $columns,
            'rows' => $rows,
            'label_width' => decimal($labelWidth),
            'label_height' => decimal($labelHeight),
            'nominal_label_height' => decimal($labelHeight),
            'margin_x' => decimal($startX),
            'margin_y' => decimal($startY),
            'gap_x' => decimal(max(0, $gapX)),
            'gap_y' => decimal(max(0, $gapY)),
        ];
    }
}

foreach ($aliases as $key => $parts) {
    if (!isset($templates[$key])) {
        $excluded['orphan_alias'] = ($excluded['orphan_alias'] ?? 0) + count($parts);
        continue;
    }
    $templates[$key]['aliases'] = array_values(array_unique(array_filter(array_map('trim', $parts))));
    sort($templates[$key]['aliases'], SORT_NATURAL | SORT_FLAG_CASE);
}

ksort($templates, SORT_NATURAL | SORT_FLAG_CASE);
if (!is_dir($outputRoot) && !mkdir($outputRoot, 0775, true) && !is_dir($outputRoot)) {
    throw new RuntimeException('Ausgabeordner konnte nicht erstellt werden.');
}
foreach (glob(rtrim($outputRoot, '/\\') . DIRECTORY_SEPARATOR . 'glabels-*.json') ?: [] as $oldFile) unlink($oldFile);

$byManufacturer = [];
foreach ($templates as $template) $byManufacturer[$template['manufacturer']][] = $template;
$files = [];
foreach ($byManufacturer as $manufacturer => $rows) {
    $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', str_replace(' Zweckform', '', $manufacturer)) ?? 'catalog');
    $filename = 'glabels-' . trim($slug, '-') . '.json';
    $payload = ['source' => ['project' => 'gLabels-qt', 'commit' => $commit, 'license' => 'MIT/X', 'generated_at' => gmdate(DATE_ATOM)], 'templates' => $rows];
    file_put_contents(rtrim($outputRoot, '/\\') . DIRECTORY_SEPARATOR . $filename, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL);
    $files[$filename] = count($rows);
}

$report = [
    'source_commit' => $commit,
    'generated_at' => gmdate(DATE_ATOM),
    'templates' => count($templates),
    'aliases' => array_sum(array_map(static fn (array $row): int => count($row['aliases']), $templates)),
    'manufacturers' => array_map('count', $byManufacturer),
    'files' => $files,
    'excluded' => $excluded,
];
file_put_contents(rtrim($outputRoot, '/\\') . DIRECTORY_SEPARATOR . 'BUILD_REPORT.json', json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL);
echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;
