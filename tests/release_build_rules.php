<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$builder = file_get_contents(BASE_PATH . '/tools/build-release.php');
$documentation = file_get_contents(BASE_PATH . '/docs/RELEASE_PROCESS.md');
$catalog = file_get_contents(BASE_PATH . '/FEATURE_CATALOG.md');
preg_match_all('/^## Release (\d+\.\d+\.\d+) —/m', $catalog, $releaseMatches);
$catalogVersions = $releaseMatches[1] ?? [];
$expectedCatalogVersions = ['0.1.0'];
for ($patch = 0; $patch <= 103; $patch++) $expectedCatalogVersions[] = '1.0.' . $patch;
for ($patch = 1; $patch <= 118; $patch++) $expectedCatalogVersions[] = '1.1.' . $patch;
$expectedCatalogVersions[] = '1.2.0';
$expectedCatalogVersions[] = '1.2.1';
$expectedCatalogVersions[] = '1.2.2';
$expectedCatalogVersions[] = '1.2.3';
$expectedCatalogVersions[] = '1.2.4';
$expectedCatalogVersions[] = '1.2.5';
$expectedCatalogVersions[] = '1.2.6';
$expectedCatalogVersions[] = '1.2.7';
$expectedCatalogVersions[] = '1.2.8';
$expectedCatalogVersions[] = '1.2.9';
$expectedCatalogVersions[] = '1.2.10';
$expectedCatalogVersions[] = '1.2.11';
$expectedCatalogVersions[] = '1.2.12';
$expectedCatalogVersions[] = '1.2.13';
$expectedCatalogVersions[] = '1.2.14';
$expectedCatalogVersions[] = '1.2.15';
$expectedCatalogVersions[] = '1.2.16';
$expectedCatalogVersions[] = '1.2.17';
$expectedCatalogVersions[] = '1.2.18';
$expectedCatalogVersions[] = '1.2.19';
$expectedCatalogVersions[] = '1.2.20';
$expectedCatalogVersions[] = '1.2.21';
$expectedCatalogVersions[] = '1.2.22';
$expectedCatalogVersions[] = '1.2.23';
$expectedCatalogVersions[] = '1.2.24';
$expectedCatalogVersions[] = '1.2.25';
$expectedCatalogVersions[] = '1.2.26';
$expectedCatalogVersions[] = '1.2.27';
$expectedCatalogVersions[] = '1.2.28';
$expectedCatalogVersions[] = '1.2.29';
$expectedCatalogVersions[] = '1.2.30';
$expectedCatalogVersions[] = '1.2.31';
$expectedCatalogVersions[] = '1.2.32';
$expectedCatalogVersions[] = '1.2.33';
$expectedCatalogVersions[] = '1.2.34';
$expectedCatalogVersions[] = '1.2.35';
$expectedCatalogVersions[] = '1.2.36';
$expectedCatalogVersions[] = '1.2.37';
$expectedCatalogVersions[] = '1.2.38';
$expectedCatalogVersions[] = '1.2.39';
$expectedCatalogVersions[] = '1.2.40';
$expectedCatalogVersions[] = '1.2.41';
$expectedCatalogVersions[] = '1.2.42';
$expectedCatalogVersions[] = '1.2.43';
$expectedCatalogVersions[] = '1.2.44';
$expectedCatalogVersions[] = '1.2.45';
$expectedCatalogVersions[] = '1.2.46';
$expectedCatalogVersions[] = '1.2.47';
$expectedCatalogVersions[] = '1.2.48';
$expectedCatalogVersions[] = '1.2.49';
$expectedCatalogVersions[] = '1.2.50';
$expectedCatalogVersions[] = '1.2.51';
$expectedCatalogVersions[] = '1.2.52';
$expectedCatalogVersions[] = '1.2.53';
$expectedCatalogVersions[] = '1.2.54';
$expectedCatalogVersions[] = '1.2.55';
$expectedCatalogVersions[] = '1.2.56';
$expectedCatalogVersions[] = '1.2.57';
$expectedCatalogVersions[] = '1.2.58';
$expectedCatalogVersions[] = '1.2.59';
$expectedCatalogVersions[] = '1.2.60';
$expectedCatalogVersions[] = '1.2.61';
$expectedCatalogVersions[] = '1.2.62';
$expectedCatalogVersions[] = '1.2.63';
$expectedCatalogVersions[] = '1.2.64';
$expectedCatalogVersions[] = '1.2.65';
$expectedCatalogVersions[] = '1.2.66';
$expectedCatalogVersions[] = '1.2.67';
$expectedCatalogVersions[] = '1.2.68';
$expectedCatalogVersions[] = '1.2.69';
$expectedCatalogVersions[] = '1.2.70';
$expectedCatalogVersions[] = '1.2.71';
$expectedCatalogVersions[] = '1.2.72';
$expectedCatalogVersions[] = '1.2.73';
$expectedCatalogVersions[] = '1.2.74';
$expectedCatalogVersions[] = '1.2.75';
$expectedCatalogVersions[] = '1.2.76';
$expectedCatalogVersions[] = '1.2.77';
$expectedCatalogVersions[] = '1.2.78';
$expectedCatalogVersions[] = '1.2.79';
$expectedCatalogVersions[] = '1.2.80';
$expectedCatalogVersions[] = '1.2.81';
$expectedCatalogVersions[] = '1.2.82';
$expectedCatalogVersions[] = '1.2.83';
$expectedCatalogVersions[] = '1.2.84';
$expectedCatalogVersions[] = '1.2.85';
$expectedCatalogVersions[] = '1.2.86';
$expectedCatalogVersions[] = '1.2.87';
$expectedCatalogVersions[] = '1.2.88';
$expectedCatalogVersions[] = '1.2.89';
$expectedCatalogVersions[] = '1.2.90';
$expectedCatalogVersions[] = '1.2.91';
$expectedCatalogVersions[] = '1.2.92';
$expectedCatalogVersions[] = '1.2.93';
$expectedCatalogVersions[] = '1.2.94';
$expectedCatalogVersions[] = '1.2.95';
$expectedCatalogVersions[] = '1.2.96';
$expectedCatalogVersions[] = '1.2.97';
$expectedCatalogVersions[] = '1.2.98';
$expectedCatalogVersions[] = '1.2.99';
$expectedCatalogVersions[] = '1.2.100';
$expectedCatalogVersions[] = '1.2.101';
$expectedCatalogVersions[] = '1.2.102';
$expectedCatalogVersions[] = '1.2.103';
$expectedCatalogVersions[] = '1.2.104';
$expectedCatalogVersions[] = '1.2.105';
$expectedCatalogVersions[] = '1.2.106';
$expectedCatalogVersions[] = '1.2.107';
$expectedCatalogVersions[] = '1.2.108';
$expectedCatalogVersions[] = '1.2.109';
$expectedCatalogVersions[] = '1.2.110';
$expectedCatalogVersions[] = '1.2.111';
$expectedCatalogVersions[] = '1.2.112';
$expectedCatalogVersions[] = '1.2.113';
$expectedCatalogVersions[] = '1.2.114';
$expectedCatalogVersions[] = '1.2.116';

$checks = [
    'SQL-Ausschluss ist dokumentiert' => str_contains($documentation, 'SQL-Dateien sind kein Teil des Releaseordners.'),
    'Build nimmt Migrationsdateien nicht in Produktivquellen auf' => !str_contains($builder, "'database/migrations'"),
    'Build bleibt auf App und Abhängigkeiten begrenzt' => str_contains($builder, "foreach (['app', 'vendor'] as \$directory)"),
    'Etiketten-Schriftarchive bleiben aus Releases ausgeschlossen' => str_contains($builder, "str_starts_with(\$relative, 'assets/fonts/etiketten/') && str_ends_with(strtolower(\$relative), '.zip')"),
    'Neuer DIN-A4-Flyer wird als Einzeldatei ausgeliefert' => str_contains($builder, "'downloads/markenmaterial/07-flyer-din-a4-100-prozent-kostenlos.pdf'"),
    'Dynamischer Herstellerkatalog wird ausgeliefert' => str_contains($builder, "'config/label_templates.php'"),
    'Reproduzierbare Etikettenkatalog-Batches und Importwerkzeug werden ausgeliefert' => str_contains($builder, "'config/label_template_import_batches/'")
        && str_contains($builder, "'import-label-template-catalog.php'"),
    'Betreiber-Mitteilungsworker wird ausgeliefert' => str_contains($builder, "'process-operator-broadcast-queue.php'"),
    'Feature-Katalog liegt neben den FTP-Paketen' => str_contains($builder, "releaseCopy(\$featureCatalogPath, \$temporary . DIRECTORY_SEPARATOR . 'FEATURE_CATALOG.md')"),
    'Feature-Katalog wird nicht auf den Server ausgeliefert' => !str_contains($builder, "'bootstrap.php', 'FEATURE_CATALOG.md'"),
    'Bestehende Releases trennen Katalog und FTP-Pakete' => is_file(BASE_PATH . '/releases/_Archiv/1.1.3/FEATURE_CATALOG.md') && !is_file(BASE_PATH . '/releases/_Archiv/1.1.3/full/FEATURE_CATALOG.md') && !is_file(BASE_PATH . '/releases/_Archiv/1.1.3/update/FEATURE_CATALOG.md') && is_file(BASE_PATH . '/releases/_Archiv/1.1.4/FEATURE_CATALOG.md') && !is_file(BASE_PATH . '/releases/_Archiv/1.1.4/full/FEATURE_CATALOG.md') && !is_file(BASE_PATH . '/releases/_Archiv/1.1.4/update/FEATURE_CATALOG.md'),
    'Veralteter Feature-Katalog blockiert den Build' => str_contains($builder, "'Katalogstand: Release ' . \$version"),
    'Nicht freigegebene Kandidaten werden nie Updatebasis' => str_contains($builder, '\\(nicht freigegebener Kandidat\\)')
        && str_contains($builder, '$releasedVersions')
        && str_contains($documentation, 'niemals als Basis eines späteren Updatepakets'),
    'Chronologischer Newsletter-Abgleich ist im Releaseprozess dokumentiert' => str_contains($documentation, 'chronologischen Release-Abschnitt'),
    'Feature-Katalog enthält jede dokumentierte Version genau einmal und aufsteigend' => $catalogVersions === $expectedCatalogVersions,
    'Archivlücken sind nachvollziehbar rekonstruiert' => str_contains($catalog, '## Release 1.0.0 — 2026-10-25')
        && str_contains($catalog, '## Release 1.0.1 — 2026-10-25')
        && substr_count($catalog, 'aus dem') >= 2,
    'Katalog ist nicht mehr thematisch oder nach Newsletter-Backlog sortiert' => !str_contains($catalog, '## Offener Newsletter-Backlog')
        && !str_contains($catalog, '### Stände finden und darstellen'),
];

$failed = array_keys(array_filter($checks, static fn (bool $passed): bool => !$passed));
foreach ($checks as $name => $passed) echo ($passed ? 'PASS' : 'FAIL') . ' ' . $name . PHP_EOL;
exit($failed ? 1 : 0);
