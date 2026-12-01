<?php

declare(strict_types=1);

$base = dirname(__DIR__);
$csvPath = $base . '/database/data/landundstand_brandenburg_orte_2026-07-01_wgs84.csv';
$outputPath = $base . '/database/imports/001_brandenburg_places_2026_07_01.sql';
$input = new SplFileObject($csvPath, 'rb');
$input->setCsvControl(';', '"', '');
$headers = $input->fgetcsv();
if (!is_array($headers)) throw new RuntimeException('CSV header missing.');
$headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]) ?? (string) $headers[0];

$quote = static fn (?string $value): string => $value === null ? 'NULL' : "'" . str_replace("'", "''", $value) . "'";
$fingerprint = static function (array $row): string {
    $values = [
        preg_match('/^\d{5}$/', $row['plz']) ? $row['plz'] : '', $row['plz_roh'], $row['ortsname'], $row['ortstyp'],
        $row['sorbischer_name'], $row['gemeinde'], $row['gemeindeverband'], $row['landkreis'], $row['ags'], $row['ars'],
        number_format((float) $row['latitude'], 7, '.', ''), number_format((float) $row['longitude'], 7, '.', ''),
    ];
    return hash('sha256', implode("\x1F", array_map('trim', $values)));
};

$rows = [];
while (!$input->eof()) {
    $values = $input->fgetcsv();
    if (!is_array($values) || $values === [null] || $values === []) continue;
    if (count($values) !== count($headers)) throw new RuntimeException('Invalid CSV row.');
    $row = array_combine($headers, array_map(static fn ($value): string => trim((string) $value), $values));
    if ($row === false) throw new RuntimeException('Invalid CSV row.');
    $postalCode = preg_match('/^\d{5}$/', $row['plz']) ? $row['plz'] : '';
    $rows[] = '(' . implode(',', [
        $quote($row['ort_id']), $quote($postalCode), $quote($row['plz_roh']), $quote($row['ortsname']), $quote($row['ortstyp']),
        $quote($row['sorbischer_name']), $quote($row['gemeinde']), $quote($row['gemeindeverband']), $quote($row['landkreis']),
        $quote($row['ags']), $quote($row['ars']), number_format((float) $row['latitude'], 7, '.', ''),
        number_format((float) $row['longitude'], 7, '.', ''), $quote($fingerprint($row)),
    ]) . ')';
}
if (count($rows) !== 5771) throw new RuntimeException('Expected exactly 5771 rows.');

$sql = <<<'SQL'
START TRANSACTION;

DROP TEMPORARY TABLE IF EXISTS postal_places_import_stage;
CREATE TEMPORARY TABLE postal_places_import_stage (
    official_place_id VARCHAR(20) NOT NULL PRIMARY KEY,
    postal_code CHAR(5) NOT NULL,
    postal_code_raw VARCHAR(10) NULL,
    place_name VARCHAR(160) NOT NULL,
    place_type VARCHAR(8) NULL,
    sorbian_name VARCHAR(160) NULL,
    municipality VARCHAR(160) NULL,
    municipality_association VARCHAR(160) NULL,
    district VARCHAR(160) NULL,
    municipality_ags VARCHAR(12) NULL,
    association_ars VARCHAR(20) NULL,
    latitude DECIMAL(10,7) NOT NULL,
    longitude DECIMAL(10,7) NOT NULL,
    source_fingerprint CHAR(64) NOT NULL,
    INDEX idx_stage_natural (postal_code, place_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SQL;

foreach (array_chunk($rows, 250) as $chunk) {
    $sql .= "INSERT INTO postal_places_import_stage VALUES\n" . implode(",\n", $chunk) . ";\n\n";
}

$sql .= <<<'SQL'
CREATE TEMPORARY TABLE postal_places_import_guard (
    row_count INT NOT NULL CHECK (row_count = 5771)
) ENGINE=InnoDB;
INSERT INTO postal_places_import_guard SELECT COUNT(*) FROM postal_places_import_stage;

UPDATE postal_places p
JOIN postal_places_import_stage s ON s.official_place_id = p.official_place_id
SET p.official_import_managed = 0,
    p.source_fingerprint = NULL,
    p.imported_at = NOW()
WHERE p.official_import_managed = 1
  AND p.source_fingerprint IS NOT NULL
  AND p.source_fingerprint <> SHA2(CONCAT_WS(CHAR(31),
      COALESCE(p.postal_code, ''), COALESCE(p.postal_code_raw, ''), COALESCE(p.place_name, ''),
      COALESCE(p.place_type, ''), COALESCE(p.sorbian_name, ''), COALESCE(p.municipality, ''),
      COALESCE(p.municipality_association, ''), COALESCE(p.district, ''), COALESCE(p.municipality_ags, ''),
      COALESCE(p.association_ars, ''), CAST(p.latitude AS CHAR), CAST(p.longitude AS CHAR)
  ), 256);

UPDATE postal_places p
JOIN postal_places_import_stage s ON s.official_place_id = p.official_place_id
SET p.postal_code = s.postal_code,
    p.postal_code_raw = s.postal_code_raw,
    p.place_name = s.place_name,
    p.place_type = s.place_type,
    p.sorbian_name = s.sorbian_name,
    p.municipality = s.municipality,
    p.municipality_association = s.municipality_association,
    p.district = s.district,
    p.state_code = 'BB',
    p.municipality_ags = s.municipality_ags,
    p.association_ars = s.association_ars,
    p.latitude = s.latitude,
    p.longitude = s.longitude,
    p.source_name = 'Brandenburg-Ortsdaten 2026-07-01',
    p.source_license = 'Vom Auftraggeber bereitgestellte amtliche Ortsdaten',
    p.official_source_date = '2026-07-01',
    p.source_fingerprint = s.source_fingerprint,
    p.imported_at = NOW()
WHERE p.official_import_managed = 1;

UPDATE postal_places p
JOIN (
    SELECT MIN(p2.id) AS postal_place_id, MIN(s2.official_place_id) AS official_place_id
    FROM postal_places p2
    JOIN postal_places_import_stage s2
      ON s2.postal_code = p2.postal_code AND s2.place_name = p2.place_name
    WHERE p2.official_place_id IS NULL
    GROUP BY s2.postal_code, s2.place_name
) matches ON matches.postal_place_id = p.id
JOIN postal_places_import_stage s ON s.official_place_id = matches.official_place_id
SET p.official_place_id = s.official_place_id,
    p.postal_code_raw = s.postal_code_raw,
    p.place_type = s.place_type,
    p.sorbian_name = s.sorbian_name,
    p.municipality = s.municipality,
    p.municipality_association = s.municipality_association,
    p.municipality_ags = s.municipality_ags,
    p.association_ars = s.association_ars,
    p.official_source_date = '2026-07-01',
    p.official_import_managed = 0,
    p.source_fingerprint = NULL,
    p.imported_at = NOW();

INSERT INTO postal_places (
    official_place_id, postal_code, postal_code_raw, place_name, place_type, sorbian_name,
    municipality, municipality_association, district, state_code, municipality_ags, association_ars,
    latitude, longitude, source_name, source_license, official_source_date,
    official_import_managed, source_fingerprint, imported_at
)
SELECT
    s.official_place_id, s.postal_code, s.postal_code_raw, s.place_name, s.place_type, s.sorbian_name,
    s.municipality, s.municipality_association, s.district, 'BB', s.municipality_ags, s.association_ars,
    s.latitude, s.longitude, 'Brandenburg-Ortsdaten 2026-07-01',
    'Vom Auftraggeber bereitgestellte amtliche Ortsdaten', '2026-07-01', 1, s.source_fingerprint, NOW()
FROM postal_places_import_stage s
LEFT JOIN postal_places p ON p.official_place_id = s.official_place_id
WHERE p.id IS NULL;

SELECT COUNT(*) AS imported_official_places
FROM postal_places
WHERE official_place_id IN (SELECT official_place_id FROM postal_places_import_stage);

COMMIT;
SQL;

if (!is_dir(dirname($outputPath))) mkdir(dirname($outputPath), 0775, true);
file_put_contents($outputPath, $sql);
echo $outputPath . PHP_EOL;
