<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__);
$releasesRoot = $projectRoot . DIRECTORY_SEPARATOR . 'releases';
$archiveRoot = $releasesRoot . DIRECTORY_SEPARATOR . '_Archiv';
$minimumActiveVersion = '1.1.1';
$version = $argv[1] ?? '';

if (!preg_match('/^(0|[1-9]\d*)\.(0|[1-9]\d*)\.(0|[1-9]\d*)$/', $version)) {
    fwrite(STDERR, "Aufruf: php tools/build-release.php 1.1.1\n");
    exit(1);
}
if (version_compare($version, $minimumActiveVersion, '<')) {
    fwrite(STDERR, "Neue Releases beginnen nach dem archivierten 1.0-Zweig mit Version {$minimumActiveVersion}.\n");
    exit(1);
}
$featureCatalogPath = $projectRoot . DIRECTORY_SEPARATOR . 'FEATURE_CATALOG.md';
$featureCatalog = is_file($featureCatalogPath) ? (string) file_get_contents($featureCatalogPath) : '';
if (!str_contains($featureCatalog, 'Katalogstand: Release ' . $version . ' ')) {
    fwrite(STDERR, "FEATURE_CATALOG.md muss vor dem Build auf Katalogstand: Release {$version} aktualisiert werden.\n");
    exit(1);
}

if (!is_dir($releasesRoot) && !mkdir($releasesRoot, 0775, true) && !is_dir($releasesRoot)) {
    fwrite(STDERR, "Der Ordner releases konnte nicht erstellt werden.\n");
    exit(1);
}

$target = $releasesRoot . DIRECTORY_SEPARATOR . $version;
$archivedTarget = $archiveRoot . DIRECTORY_SEPARATOR . $version;
if (file_exists($target) || file_exists($archivedTarget)) {
    fwrite(STDERR, "Release {$version} existiert bereits und wird nicht überschrieben.\n");
    exit(1);
}

$versionPaths = [];
foreach ([$releasesRoot, $archiveRoot] as $versionRoot) {
    if (!is_dir($versionRoot)) continue;
    foreach (new DirectoryIterator($versionRoot) as $entry) {
        if ($entry->isDot() || !$entry->isDir()) continue;
        $name = $entry->getFilename();
        if (!preg_match('/^(0|[1-9]\d*)\.(0|[1-9]\d*)\.(0|[1-9]\d*)$/', $name)) continue;
        if (isset($versionPaths[$name])) {
            fwrite(STDERR, "Release {$name} ist im aktiven und archivierten Bestand doppelt vorhanden.\n");
            exit(1);
        }
        $versionPaths[$name] = $entry->getPathname();
    }
}
$versions = array_values(array_filter(array_keys($versionPaths), static fn (string $name): bool => version_compare($name, $version, '<')));
usort($versions, 'version_compare');
$changelog = is_file($projectRoot . DIRECTORY_SEPARATOR . 'CHANGELOG.md') ? (string) file_get_contents($projectRoot . DIRECTORY_SEPARATOR . 'CHANGELOG.md') : '';
preg_match_all('/^##\s+(\d+\.\d+\.\d+)\s+.*\(nicht freigegebener Kandidat\)\s*$/mu', $changelog, $candidateMatches);
$unreleasedCandidates = array_fill_keys($candidateMatches[1] ?? [], true);
$releasedVersions = array_values(array_filter($versions, static fn (string $name): bool => !isset($unreleasedCandidates[$name])));
$previousVersion = $releasedVersions ? end($releasedVersions) : null;
if ($previousVersion === null) {
    fwrite(STDERR, "Es wurde kein vorheriger freigegebener aktiver oder archivierter Vollstand gefunden.\n");
    exit(1);
}
$allExisting = array_keys($versionPaths);
usort($allExisting, 'version_compare');
if (version_compare($version, (string) end($allExisting), '<=')) {
    fwrite(STDERR, "Neue Releases müssen auf der höchsten aktiven oder archivierten Version aufbauen.\n");
    exit(1);
}

// Vor dem Anlegen des Pakets jede öffentliche Release-Entscheidung nachweisen.
$publicReleases = require $projectRoot . '/app/Content/platform-releases.php';
$expected = array_values(array_filter([...$versions, $version], static fn(string $v): bool => version_compare($v, '1.1.89', '>=')));
if (!is_array($publicReleases) || array_keys($publicReleases) !== $expected) {
    fwrite(STDERR, "Öffentliche Funktionsliste für Release {$version} fehlt, ist lückenhaft oder falsch sortiert (app/Content/platform-releases.php).\n");
    exit(1);
}
require_once $projectRoot . '/app/Services/PlatformNews.php';
require $projectRoot . '/app/Content/platform-news.php';

$temporary = $releasesRoot . DIRECTORY_SEPARATOR . '.building-' . $version . '-' . bin2hex(random_bytes(4));
$fullRoot = $temporary . DIRECTORY_SEPARATOR . 'full';
$updateRoot = $temporary . DIRECTORY_SEPARATOR . 'update';

function releasePath(string $path): string
{
    return str_replace('\\', '/', $path);
}

function releaseFiles(string $root): array
{
    if (!is_dir($root)) return [];
    $files = [];
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if (!$file->isFile() || $file->isLink()) continue;
        $relative = releasePath(substr($file->getPathname(), strlen($root) + 1));
        $files[$relative] = $file->getPathname();
    }
    ksort($files, SORT_NATURAL | SORT_FLAG_CASE);
    return $files;
}

function releaseCopy(string $source, string $destination): void
{
    $directory = dirname($destination);
    if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) throw new RuntimeException('Zielordner konnte nicht erstellt werden: ' . $directory);
    if (!copy($source, $destination)) throw new RuntimeException('Datei konnte nicht kopiert werden: ' . $source);
    @chmod($destination, 0664);
}

function releaseHashMap(string $root): array
{
    $hashes = [];
    foreach (releaseFiles($root) as $relative => $absolute) $hashes[$relative] = hash_file('sha256', $absolute);
    return $hashes;
}

function releaseDeleteTree(string $path): void
{
    if (!file_exists($path)) return;
    $realParent = realpath(dirname($path));
    if ($realParent === false || basename($path) === '' || !str_starts_with(basename($path), '.building-') && basename($path) !== '.verify') throw new RuntimeException('Unsicheres temporäres Löschziel.');
    @chmod($path, 0775);
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($iterator as $entry) {
        @chmod(dirname($entry->getPathname()), 0775);
        if ($entry->isDir() && !$entry->isLink()) {
            @chmod($entry->getPathname(), 0775);
            if (!rmdir($entry->getPathname())) throw new RuntimeException('Temporärer Ordner konnte nicht entfernt werden.');
        } else {
            @chmod($entry->getPathname(), 0664);
            if (!unlink($entry->getPathname())) throw new RuntimeException('Temporäre Datei konnte nicht entfernt werden.');
        }
    }
    if (!rmdir($path)) throw new RuntimeException('Temporäres Löschziel konnte nicht entfernt werden.');
}

function releaseCopyTree(string $source, string $destination): void
{
    foreach (releaseFiles($source) as $relative => $absolute) releaseCopy($absolute, $destination . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative));
}

try {
    foreach ([$fullRoot, $updateRoot] as $directory) {
        if (!mkdir($directory, 0775, true) && !is_dir($directory)) throw new RuntimeException('Releaseordner konnte nicht erstellt werden.');
    }

    $productionSources = [];
    foreach (['app', 'vendor'] as $directory) {
        foreach (releaseFiles($projectRoot . DIRECTORY_SEPARATOR . $directory) as $relative => $absolute) $productionSources[$directory . '/' . $relative] = $absolute;
    }
    $publicDownloads = [
        'downloads/markenmaterial/01-aufkleber-rund-100mm-DRUCK.png',
        'downloads/markenmaterial/01-aufkleber-rund-100mm.pdf',
        'downloads/markenmaterial/02-aufsteller-din-a6.pdf',
        'downloads/markenmaterial/03-flyer-din-a5.pdf',
        'downloads/markenmaterial/04-hinweisschild-din-a6-quer.pdf',
        'downloads/markenmaterial/05-qr-karte-85x55mm.pdf',
        'downloads/markenmaterial/06-schild-din-a5.pdf',
        'downloads/markenmaterial/07-flyer-din-a4-100-prozent-kostenlos.pdf',
        'downloads/markenmaterial/land-und-stand-druckvorlagen-qr-kampagnen.zip',
    ];
    foreach (releaseFiles($projectRoot . DIRECTORY_SEPARATOR . 'public') as $relative => $absolute) {
        if ($relative === 'ads.txt.example') continue;
        if (str_starts_with($relative, 'assets/fonts/etiketten/') && str_ends_with(strtolower($relative), '.zip')) continue;
        if (str_starts_with($relative, 'downloads/markenmaterial/') && !in_array($relative, $publicDownloads, true)) continue;
        $productionSources['public/' . $relative] = $absolute;
    }
    foreach (['config/branding.php', 'config/geocoding.php', 'config/label_templates.php', 'config/qr_shortlinks.php', 'bootstrap.php'] as $relative) {
        $absolute = $projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        if (!is_file($absolute)) throw new RuntimeException('Benötigte Produktivdatei fehlt: ' . $relative);
        $productionSources[$relative] = $absolute;
    }
    foreach (releaseFiles($projectRoot . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'label_template_import_batches') as $relative => $absolute) {
        $productionSources['config/label_template_import_batches/' . $relative] = $absolute;
    }
    foreach (['import-label-template-catalog.php', 'process-mail-relay.php', 'process-notification-queue.php', 'process-operator-broadcast-queue.php', 'process-pending-confirmations.php', 'purge-privacy-data.php', 'purge-removed-stands.php', 'purge-verification-proofs.php'] as $file) {
        $relative = 'bin/' . $file;
        $absolute = $projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        if (!is_file($absolute)) throw new RuntimeException('Benötigtes Cronjob-Skript fehlt: ' . $relative);
        $productionSources[$relative] = $absolute;
    }
    ksort($productionSources, SORT_NATURAL | SORT_FLAG_CASE);
    foreach ($productionSources as $relative => $absolute) releaseCopy($absolute, $fullRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative));

    $fullHashes = releaseHashMap($fullRoot);
    $sourceHashes = [];
    foreach ($productionSources as $relative => $absolute) $sourceHashes[$relative] = hash_file('sha256', $absolute);
    if ($fullHashes !== $sourceHashes) throw new RuntimeException('Vollstand stimmt nicht mit den Produktivdateien überein.');
    $previousHashes = [];
    if ($previousVersion !== null) {
        $previousRoot = $versionPaths[$previousVersion];
        $previousFull = $previousRoot . DIRECTORY_SEPARATOR . 'full';
        if (!is_dir($previousFull)) throw new RuntimeException('Beim vorherigen Release fehlt full/.');
        $previousHashes = releaseHashMap($previousFull);
    }

    $changed = [];
    foreach ($fullHashes as $relative => $hash) {
        if (!isset($previousHashes[$relative]) || !hash_equals((string) $previousHashes[$relative], $hash)) {
            $changed[] = $relative;
            releaseCopy($fullRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative), $updateRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative));
        }
    }
    $expectedUpdateHashes = array_intersect_key($fullHashes, array_flip($changed));
    if (releaseHashMap($updateRoot) !== $expectedUpdateHashes) throw new RuntimeException('Update enthält nicht exakt die geänderten Dateien.');
    releaseCopy($featureCatalogPath, $temporary . DIRECTORY_SEPARATOR . 'FEATURE_CATALOG.md');

    if (!rename($temporary, $target)) throw new RuntimeException('Der fertige Releaseordner konnte nicht aktiviert werden.');
    echo "Release {$version} erstellt.\n";
    echo 'full: ' . count($fullHashes) . " Dateien\n";
    echo 'update: ' . count($changed) . " Dateien\n";
    echo "Update-Verifikation: OK\n";
} catch (Throwable $exception) {
    if (is_dir($temporary)) releaseDeleteTree($temporary);
    fwrite(STDERR, 'Release konnte nicht erstellt werden: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
