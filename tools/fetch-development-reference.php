<?php

declare(strict_types=1);

const REFERENCES = [
    '1.2.116' => [
        'part_base_url' => 'https://raw.githubusercontent.com/ManuZz80/landundstand/main/artifacts/development-reference/1.2.116/parts',
        'part_count' => 35,
        'sha256' => 'ad267c7fffe2bf18a681a9857bd1fd5daca894cc6afe987160ec749142499e15',
        'release_dir' => 'releases/1.2.116',
    ],
];

function fail(string $message, int $code = 1): never
{
    fwrite(STDERR, $message . PHP_EOL);
    exit($code);
}

function download(string $url, string $target, bool $append = false): void
{
    $mode = $append ? 'ab' : 'wb';
    if (extension_loaded('curl')) {
        $handle = fopen($target, $mode);
        if ($handle === false) {
            fail('Temporäre Download-Datei konnte nicht geöffnet werden.');
        }

        $curl = curl_init($url);
        if ($curl === false) {
            fclose($handle);
            fail('Download konnte nicht initialisiert werden.');
        }

        curl_setopt_array($curl, [
            CURLOPT_FILE => $handle,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_FAILONERROR => true,
            CURLOPT_CONNECTTIMEOUT => 20,
            CURLOPT_TIMEOUT => 300,
            CURLOPT_USERAGENT => 'Land-und-Stand-development-reference/1.0',
        ]);
        $ok = curl_exec($curl);
        $error = curl_error($curl);
        curl_close($curl);
        fclose($handle);

        if ($ok !== true) {
            @unlink($target);
            fail('GitHub-Asset konnte nicht geladen werden: ' . $error);
        }
        return;
    }

    $context = stream_context_create([
        'http' => [
            'follow_location' => 1,
            'timeout' => 300,
            'user_agent' => 'Land-und-Stand-development-reference/1.0',
        ],
    ]);
    $source = @fopen($url, 'rb', false, $context);
    $destination = @fopen($target, $mode);
    if ($source === false || $destination === false) {
        if (is_resource($source)) {
            fclose($source);
        }
        if (is_resource($destination)) {
            fclose($destination);
        }
        @unlink($target);
        fail('GitHub-Asset konnte nicht über den HTTPS-Stream geladen werden.');
    }

    stream_copy_to_stream($source, $destination);
    fclose($source);
    fclose($destination);
}

$version = $argv[1] ?? '';
if (!isset(REFERENCES[$version])) {
    fail('Aufruf: php tools/fetch-development-reference.php 1.2.116', 2);
}

if (!class_exists(ZipArchive::class)) {
    fail('Die PHP-Erweiterung ZipArchive wird benötigt.');
}

$projectRoot = dirname(__DIR__);
$reference = REFERENCES[$version];
$releaseDirectory = $projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $reference['release_dir']);
if (is_dir($releaseDirectory)) {
    fwrite(STDOUT, 'Referenzbestand ist bereits vorhanden: ' . $reference['release_dir'] . PHP_EOL);
    exit(0);
}

$temporary = tempnam(sys_get_temp_dir(), 'landundstand-reference-');
if ($temporary === false) {
    fail('Temporäre Datei konnte nicht angelegt werden.');
}

try {
    for ($part = 1; $part <= $reference['part_count']; $part++) {
        $partUrl = sprintf('%s/part-%03d.bin', $reference['part_base_url'], $part);
        download($partUrl, $temporary, $part > 1);
    }
    $actualHash = hash_file('sha256', $temporary);
    if (!is_string($actualHash) || !hash_equals($reference['sha256'], $actualHash)) {
        fail('SHA-256-Prüfung des GitHub-Assets ist fehlgeschlagen.');
    }

    $archive = new ZipArchive();
    if ($archive->open($temporary) !== true) {
        fail('GitHub-Asset ist kein lesbares ZIP-Archiv.');
    }
    if (!$archive->extractTo($projectRoot)) {
        $archive->close();
        fail('GitHub-Asset konnte nicht entpackt werden.');
    }
    $archive->close();

    if (!is_dir($releaseDirectory . DIRECTORY_SEPARATOR . 'full')
        || !is_dir($releaseDirectory . DIRECTORY_SEPARATOR . 'update')
        || !is_file($releaseDirectory . DIRECTORY_SEPARATOR . 'FEATURE_CATALOG.md')) {
        fail('Der entpackte Referenzbestand ist unvollständig.');
    }
} finally {
    @unlink($temporary);
}

fwrite(STDOUT, 'Entwicklungsreferenz ' . $version . ' wurde geprüft und bereitgestellt.' . PHP_EOL);
