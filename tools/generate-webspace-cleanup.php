<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__);
$version = $argv[1] ?? '';
if (!preg_match('/^\d+\.\d+\.\d+$/', $version)) {
    fwrite(STDERR, "Aufruf: php tools/generate-webspace-cleanup.php 1.0.0\n");
    exit(1);
}

$manifestPath = $projectRoot . '/releases/' . $version . '/release-manifest.json';
if (!is_file($manifestPath)) {
    fwrite(STDERR, "Das Release-Manifest wurde nicht gefunden.\n");
    exit(1);
}
$manifest = json_decode((string) file_get_contents($manifestPath), true, 512, JSON_THROW_ON_ERROR);
$manifestHashes = (array) ($manifest['full_file_hashes'] ?? []);
if (($manifest['version'] ?? '') !== $version || $manifestHashes === []) {
    fwrite(STDERR, "Das Release-Manifest ist ungültig.\n");
    exit(1);
}
$textExtensions = ['php', 'js', 'css', 'json', 'svg', 'txt', 'md', 'ini', 'htaccess', 'geojson', 'xml', 'html'];
$hashes = [];
foreach ($manifestHashes as $relative => $unusedHash) {
    $path = $projectRoot . '/releases/' . $version . '/full/' . str_replace('/', DIRECTORY_SEPARATOR, $relative);
    if (!is_file($path)) throw new RuntimeException('Releasedatei fehlt: ' . $relative);
    $extension = strtolower(pathinfo($relative, PATHINFO_EXTENSION));
    if (in_array($extension, $textExtensions, true)) {
        $content = (string) file_get_contents($path);
        $hashes[$relative] = hash('sha256', str_replace(["\r\n", "\r"], "\n", $content));
    } else $hashes[$relative] = hash_file('sha256', $path);
}
ksort($hashes, SORT_NATURAL | SORT_FLAG_CASE);

$template = <<<'PHP'
<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

$releaseVersion = __VERSION__;
$requiredFiles = __HASHES__;
$expectedRoot = '/home/www/landundstand.de';
$root = realpath($expectedRoot);
$execute = in_array('--execute', $argv, true);
$confirmation = '--confirm=LANDUNDSTAND-' . $releaseVersion . '-BEREINIGEN';
$confirmed = in_array($confirmation, $argv, true);

if ($root === false || str_replace('\\', '/', $root) !== $expectedRoot) {
    fwrite(STDERR, "Der erwartete Webspace-Ordner wurde nicht gefunden.\n");
    exit(1);
}
if (!is_file($root . '/.env') || !is_dir($root . '/storage')) {
    fwrite(STDERR, "Sicherheitsabbruch: .env oder storage/ fehlt im Zielordner.\n");
    exit(1);
}
if ($execute && !$confirmed) {
    fwrite(STDERR, "Die exakte Ausführungsbestätigung fehlt.\n");
    exit(1);
}

$self = realpath(__FILE__);
$selfRelative = $self !== false && cleanupStartsWith(str_replace('\\', '/', $self), $expectedRoot . '/')
    ? substr(str_replace('\\', '/', $self), strlen($expectedRoot) + 1)
    : null;

function cleanupStartsWith($value, $prefix)
{
    return strncmp($value, $prefix, strlen($prefix)) === 0;
}

function cleanupRuntimeFile($relative, $selfRelative)
{
    return $relative === '.env'
        || $relative === 'public/ads.txt'
        || cleanupStartsWith($relative, 'storage/uploads/')
        || cleanupStartsWith($relative, 'storage/private/')
        || cleanupStartsWith($relative, 'public/.well-known/')
        || preg_match('#^config/[^/]+\.local\.env$#', $relative) === 1
        || ($selfRelative !== null && $relative === $selfRelative);
}

function cleanupFiles($root)
{
    $files = [];
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $entry) {
        if (!$entry->isFile() && !$entry->isLink()) continue;
        $relative = str_replace('\\', '/', substr($entry->getPathname(), strlen($root) + 1));
        $files[$relative] = $entry->getPathname();
    }
    ksort($files, SORT_NATURAL | SORT_FLAG_CASE);
    return $files;
}

function cleanupHash($path, $relative)
{
    $textExtensions = ['php', 'js', 'css', 'json', 'svg', 'txt', 'md', 'ini', 'htaccess', 'geojson', 'xml', 'html'];
    if (in_array(strtolower(pathinfo($relative, PATHINFO_EXTENSION)), $textExtensions, true)) {
        $content = (string) file_get_contents($path);
        return hash('sha256', str_replace(["\r\n", "\r"], "\n", $content));
    }
    return hash_file('sha256', $path);
}

function cleanupRemoveFile($path)
{
    $directory = dirname($path);
    clearstatcache(true, $directory);
    $permissions = fileperms($directory);
    if ($permissions === false) return array(false, true);

    $originalMode = $permissions & 07777;
    $permissionsChanged = ($originalMode & 0200) === 0;
    if ($permissionsChanged && !chmod($directory, $originalMode | 0200)) {
        return array(false, true);
    }

    $removed = unlink($path);
    $restored = !$permissionsChanged || chmod($directory, $originalMode);
    clearstatcache(true, $directory);
    return array($removed, $restored);
}

$actualFiles = cleanupFiles($root);
$missing = [];
$changed = [];
foreach ($requiredFiles as $relative => $expectedHash) {
    if (!isset($actualFiles[$relative])) {
        $missing[] = $relative;
        continue;
    }
    if (!hash_equals($expectedHash, cleanupHash($actualFiles[$relative], $relative))) $changed[] = $relative;
}

$additional = [];
$runtimeFiles = [];
foreach ($actualFiles as $relative => $absolute) {
    if (isset($requiredFiles[$relative])) continue;
    if (cleanupRuntimeFile($relative, $selfRelative)) $runtimeFiles[] = $relative;
    else $additional[$relative] = $absolute;
}

echo "Abgleich mit Land & Stand {$releaseVersion}:\n";
echo '- erforderliche Releasedateien: ' . count($requiredFiles) . PHP_EOL;
echo '- fehlende Releasedateien: ' . count($missing) . PHP_EOL;
echo '- inhaltlich abweichende Releasedateien: ' . count($changed) . PHP_EOL;
echo '- zusätzliche zu löschende Dateien: ' . count($additional) . PHP_EOL;
echo '- geschützte Laufzeitdateien: ' . count($runtimeFiles) . PHP_EOL;
echo "- zu löschende Ordner: 0\n";

if ($missing || $changed) {
    fwrite(STDERR, "Abbruch: Der Upload von full/ ist unvollständig oder inhaltlich abweichend. Zuerst full/ vollständig erneut hochladen.\n");
    exit(1);
}
if (!$execute) {
    echo "\nEs wurde nichts gelöscht. Der Releasebestand ist vollständig.\n";
    echo "Zur Bereinigung jetzt ausführen:\nphp webspace-cleanup.php --execute {$confirmation}\n";
    exit(0);
}

$removed = 0;
foreach ($additional as $relative => $absolute) {
    list($fileRemoved, $permissionsRestored) = cleanupRemoveFile($absolute);
    if (!$permissionsRestored) {
        fwrite(STDERR, "Abbruch: Die ursprünglichen Ordnerrechte konnten nicht wiederhergestellt werden: " . dirname($relative) . "\n");
        exit(1);
    }
    if (!$fileRemoved) {
        fwrite(STDERR, "Abbruch: Datei konnte nicht gelöscht werden: {$relative}\n");
        exit(1);
    }
    $removed++;
}

echo "Bereinigung abgeschlossen. Gelöschte zusätzliche Dateien: {$removed}.\n";
echo "Alle Ordner und ihre Rechte blieben unverändert.\n";
if ($selfRelative !== null && is_file(__FILE__) && !unlink(__FILE__)) {
    fwrite(STDERR, "Das Aufräumskript bitte jetzt manuell entfernen.\n");
}
PHP;

$output = str_replace(
    ['__VERSION__', '__HASHES__'],
    [var_export($version, true), var_export($hashes, true)],
    $template,
);
$target = $projectRoot . '/tools/webspace-cleanup.php';
if (file_put_contents($target, $output . PHP_EOL) === false) {
    fwrite(STDERR, "Das Aufräumskript konnte nicht erzeugt werden.\n");
    exit(1);
}
echo "Aufräumskript für Release {$version} erzeugt: tools/webspace-cleanup.php\n";
