<?php

declare(strict_types=1);

const BOUNDARY_URL = 'https://sgx.geodatenzentrum.de/wfs_vg250?service=WFS&version=2.0.0&request=GetFeature&typeNames=vg250%3Avg250_lan&CQL_FILTER=gf%3D4%20AND%20ags%3D%2712%27&outputFormat=application%2Fjson&srsName=EPSG%3A4326';
const TOLERANCE = 0.0012;

function perpendicularDistance(array $point, array $start, array $end): float
{
    $dx = $end[0] - $start[0];
    $dy = $end[1] - $start[1];
    if ($dx === 0.0 && $dy === 0.0) return hypot($point[0] - $start[0], $point[1] - $start[1]);
    $t = max(0.0, min(1.0, (($point[0] - $start[0]) * $dx + ($point[1] - $start[1]) * $dy) / ($dx * $dx + $dy * $dy)));
    return hypot($point[0] - ($start[0] + $t * $dx), $point[1] - ($start[1] + $t * $dy));
}

function simplifyLine(array $points, float $tolerance): array
{
    if (count($points) <= 2) return $points;
    $maxDistance = 0.0;
    $index = 0;
    $last = count($points) - 1;
    for ($i = 1; $i < $last; $i++) {
        $distance = perpendicularDistance($points[$i], $points[0], $points[$last]);
        if ($distance > $maxDistance) { $index = $i; $maxDistance = $distance; }
    }
    if ($maxDistance <= $tolerance) return [$points[0], $points[$last]];
    return array_merge(array_slice(simplifyLine(array_slice($points, 0, $index + 1), $tolerance), 0, -1), simplifyLine(array_slice($points, $index), $tolerance));
}

function simplifyRing(array $ring): array
{
    if (count($ring) < 5) return $ring;
    array_pop($ring);
    $simplified = simplifyLine($ring, TOLERANCE);
    if (count($simplified) < 3) return [];
    $simplified[] = $simplified[0];
    return $simplified;
}

$context = stream_context_create(['http' => ['timeout' => 30, 'user_agent' => 'LandUndStand/1.0 (+https://www.landundstand.de)']]);
$raw = file_get_contents(BOUNDARY_URL, false, $context);
if ($raw === false) throw new RuntimeException('BKG-Grenzgeometrie konnte nicht geladen werden.');
$collection = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
$feature = $collection['features'][0] ?? null;
if (!$feature || ($feature['geometry']['type'] ?? '') !== 'MultiPolygon') throw new RuntimeException('Unerwartetes BKG-Datenformat.');

$polygons = [];
foreach ($feature['geometry']['coordinates'] as $polygon) {
    $rings = array_values(array_filter(array_map('simplifyRing', $polygon)));
    if ($rings) $polygons[] = $rings;
}
$output = [
    'type' => 'FeatureCollection',
    'features' => [[
        'type' => 'Feature',
        'properties' => ['name' => 'Brandenburg', 'source' => 'BKG VG250', 'license' => 'dl-de/by-2-0'],
        'geometry' => ['type' => 'MultiPolygon', 'coordinates' => $polygons],
    ]],
];
$targetDirectory = dirname(__DIR__) . '/public/assets/data';
if (!is_dir($targetDirectory) && !mkdir($targetDirectory, 0775, true) && !is_dir($targetDirectory)) throw new RuntimeException('Zielverzeichnis konnte nicht erstellt werden.');
$target = $targetDirectory . '/brandenburg-boundary.geojson';
file_put_contents($target, json_encode($output, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
echo $target . ' (' . filesize($target) . " bytes)\n";

