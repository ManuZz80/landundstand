<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\PostalPlaceImporter;
use App\Repositories\StandRepository;
use App\Support\Database;

$csv = BASE_PATH . '/database/data/landundstand_brandenburg_orte_2026-07-01_wgs84.csv';
$inspection = (new PostalPlaceImporter())->inspect($csv);

assert_true($inspection['row_count'] === 5771, 'The official place CSV must contain all 5,771 records.');
assert_true($inspection['unique_official_ids'] === 5771, 'Official place identifiers must be complete and unique.');
assert_true($inspection['invalid_coordinates'] === 0, 'All imported coordinates must be valid WGS84 coordinates in Brandenburg.');
assert_true($inspection['missing_exact_postal_codes'] === 37, 'The documented 37 wildcard-only postal-code records changed unexpectedly.');

echo "PASS official Brandenburg place CSV inspection\n";

$pdo = Database::connection();
$pdo->beginTransaction();
try {
    $pdo->exec("DELETE FROM postal_places WHERE postal_code = '15936' AND place_name = 'Dahme/Mark'");
    $pdo->prepare("INSERT INTO postal_places (postal_code, place_name, district, latitude, longitude, source_name, source_license) VALUES ('15936', 'Dahme/Mark', 'Manuelle Korrektur', 51.8709000, 13.4277000, 'Bestandsdaten', 'Bestandsdaten')")->execute();

    $importer = new PostalPlaceImporter();
    $first = $importer->import($pdo, $csv, 5771);
    assert_true($first['processed'] === 5771, 'The importer did not process all official place records.');
    assert_true((int) $pdo->query("SELECT COUNT(*) FROM postal_places WHERE official_place_id IS NOT NULL")->fetchColumn() === 5771, 'Not all official place identifiers were imported.');
    assert_true((int) $pdo->query("SELECT COUNT(*) FROM postal_places WHERE postal_code = '15936' AND place_name = 'Dahme/Mark' AND official_place_id IS NOT NULL")->fetchColumn() === 2, 'Places sharing the same postal code and name were collapsed.');

    $manual = $pdo->query("SELECT district, latitude, longitude FROM postal_places WHERE postal_code = '15936' AND place_name = 'Dahme/Mark' AND official_import_managed = 0 LIMIT 1")->fetch();
    assert_true($manual && $manual['district'] === 'Manuelle Korrektur' && (float) $manual['latitude'] === 51.8709 && (float) $manual['longitude'] === 13.4277, 'An existing manual place correction was overwritten.');

    $smallPlace = (new StandRepository())->resolvePlace('Bohnenland');
    assert_true(count($smallPlace) >= 1 && $smallPlace[0]['official_place_id'] === '120510000020', 'A small residential place is not found by place-name search.');
    assert_true(
        in_array('120510000020', array_column((new StandRepository())->resolvePlace('nenland'), 'official_place_id'), true),
        'The existing place-name substring search was lost.'
    );

    $autocomplete = (new StandRepository())->autocompletePlaces('Boh');
    assert_true(
        isset($autocomplete[0]['official_place_id'], $autocomplete[0]['label'])
        && in_array('120510000020', array_column($autocomplete, 'official_place_id'), true),
        'Autocomplete does not expose small places with stable official identifiers and disambiguating labels.'
    );

    $pdo->exec("UPDATE postal_places SET latitude = 52.4000000 WHERE official_place_id = '120510000020'");
    $second = $importer->import($pdo, $csv, 5771);
    assert_true($second['processed'] === 5771, 'The repeated import did not process the complete data set.');
    assert_true((int) $pdo->query("SELECT COUNT(*) FROM postal_places WHERE official_place_id IS NOT NULL")->fetchColumn() === 5771, 'The repeated import created or removed official place identities.');
    assert_true((float) $pdo->query("SELECT latitude FROM postal_places WHERE official_place_id = '120510000020'")->fetchColumn() === 52.4, 'A manual correction made after import was overwritten on repeat import.');

    $postalOrigin = (new StandRepository())->resolvePostalCode('15936');
    assert_true($postalOrigin !== null && (float) $postalOrigin['latitude'] > 51.8 && (float) $postalOrigin['latitude'] < 52.0, 'Postal-code search no longer resolves a center across its associated places.');

    echo "PASS repeatable official place import and search integration\n";
} finally {
    if ($pdo->inTransaction()) $pdo->rollBack();
}
