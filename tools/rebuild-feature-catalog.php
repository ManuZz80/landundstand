<?php

declare(strict_types=1);

$basePath = dirname(__DIR__);
$changelogPath = $basePath . '/CHANGELOG.md';
$catalogPath = $basePath . '/FEATURE_CATALOG.md';
$changelog = (string) file_get_contents($changelogPath);

preg_match_all(
    '/^## (\d+\.\d+\.\d+) – (\d{4}-\d{2}-\d{2})\R\R(.*?)(?=^## \d+\.\d+\.\d+ – |\z)/ms',
    $changelog,
    $matches,
    PREG_SET_ORDER
);

$releases = [];
foreach ($matches as $match) {
    $releases[$match[1]] = [
        'date' => $match[2],
        'content' => trim($match[3]),
    ];
}

$releases['1.0.0'] = [
    'date' => '2026-10-25',
    'content' => implode("\n", [
        '- erstes vollständig archiviertes Produktivrelease mit dem Funktionsstand der Entwicklungsbasis `0.1.0`',
        '- vollständiges Serverpaket und differentielles Updatepaket als Grundlage der fortlaufenden 1.0-Releasehistorie',
        '- Eintrag aus dem erhaltenen Releasearchiv rekonstruiert, da im ursprünglichen `CHANGELOG.md` kein eigener Abschnitt vorhanden war',
    ]),
];
$releases['1.0.1'] = [
    'date' => '2026-10-25',
    'content' => implode("\n", [
        '- öffentliche Standsuche in einen wiederverwendbaren Suchdienst ausgelagert',
        '- Inhaltsaushandlung für JSON und Markdown sowie HEAD-Unterstützung als Grundlage maschinenlesbarer öffentlicher Inhalte ergänzt',
        '- Markdown-Ausgabe für öffentliche Standlisten und zentrale View-Unterstützung eingeführt',
        '- Eintrag aus den tatsächlichen Änderungsdateien des Archivpakets rekonstruiert, da im ursprünglichen `CHANGELOG.md` kein eigener Abschnitt vorhanden war',
    ]),
];

uksort($releases, 'version_compare');
$latestVersion = array_key_last($releases);
$latestDate = $releases[$latestVersion]['date'];
$months = [1 => 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];
$date = new DateTimeImmutable($latestDate);
$germanDate = $date->format('j.') . ' ' . $months[(int) $date->format('n')] . ' ' . $date->format('Y');

$output = [
    '# Land & Stand – Feature-Katalog nach Release-Version',
    '',
    'Katalogstand: Release ' . $latestVersion . ' · ' . $germanDate,
    '',
    'Diese Datei ordnet den Funktions- und Weiterentwicklungsstand ausschließlich chronologisch nach Release-Version. Unter jeder Versionsnummer steht, was in genau diesem Release hinzugekommen oder geändert worden ist. Damit lässt sich für Newsletter direkt ab der zuletzt erwähnten Version weiterlesen, ohne Themenlisten gegeneinander abgleichen zu müssen.',
    '',
    '## Vollständigkeit und Quellen',
    '',
    '- erste dokumentierte Entwicklungsbasis: `0.1.0`; eine Version `0.0.1` ist im Projekt oder Archiv nicht vorhanden und wird deshalb nicht erfunden',
    '- lückenlos erhaltenes Archiv: `1.0.0` bis `1.0.103`',
    '- aktive Releasefolge: `1.1.1` bis `' . $latestVersion . '`',
    '- Hauptquelle: `CHANGELOG.md`; die fehlenden ursprünglichen Einzelabschnitte für `1.0.0` und `1.0.1` wurden aus den erhaltenen Archivpaketen rekonstruiert',
    '- auch Wartungs-, Darstellungs- und Kompatibilitätsänderungen bleiben bei ihrer Version sichtbar, damit die Historie vollständig ist',
    '',
    '## Newsletter-Nutzung',
    '',
    'Beim nächsten Newsletter wird die zuletzt bereits kommunizierte Release-Version notiert. Danach werden nur die folgenden Release-Abschnitte ausgewertet. So werden Funktionen weder doppelt erwähnt noch wegen einer thematischen Umsortierung übersehen.',
    '',
];

foreach ($releases as $version => $release) {
    $output[] = '## Release ' . $version . ' — ' . $release['date'];
    $output[] = '';
    $output[] = $release['content'];
    $output[] = '';
}

file_put_contents($catalogPath, implode("\n", $output));
echo 'Feature-Katalog mit ' . count($releases) . ' Release-Abschnitten bis ' . $latestVersion . " erstellt.\n";
