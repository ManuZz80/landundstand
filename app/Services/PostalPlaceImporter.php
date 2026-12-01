<?php

declare(strict_types=1);

namespace App\Services;

use PDO;

final class PostalPlaceImporter
{
    private const REQUIRED_HEADERS = [
        'ort_id', 'ortstyp', 'ortsname', 'sorbischer_name', 'gemeinde', 'gemeindeverband',
        'landkreis', 'plz', 'plz_roh', 'ags', 'ars', 'latitude', 'longitude',
        'utm_zone', 'utm_ostwert', 'utm_nordwert',
    ];

    public function inspect(string $csvPath): array
    {
        $rows = $this->readRows($csvPath);
        $officialIds = [];
        $invalidCoordinates = 0;
        $missingExactPostalCodes = 0;

        foreach ($rows as $row) {
            $officialId = $row['ort_id'];
            if ($officialId === '' || isset($officialIds[$officialId])) {
                throw new \RuntimeException('Die amtlichen Ortskennungen fehlen oder sind nicht eindeutig.');
            }
            $officialIds[$officialId] = true;

            $latitude = filter_var($row['latitude'], FILTER_VALIDATE_FLOAT);
            $longitude = filter_var($row['longitude'], FILTER_VALIDATE_FLOAT);
            if ($latitude === false || $longitude === false || !LocationService::inBrandenburgBounds((float) $latitude, (float) $longitude)) {
                $invalidCoordinates++;
            }
            if (!preg_match('/^\d{5}$/', $row['plz'])) {
                $missingExactPostalCodes++;
            }
        }

        return [
            'row_count' => count($rows),
            'unique_official_ids' => count($officialIds),
            'invalid_coordinates' => $invalidCoordinates,
            'missing_exact_postal_codes' => $missingExactPostalCodes,
        ];
    }

    public function import(PDO $pdo, string $csvPath, int $expectedRows = 5771): array
    {
        $rows = $this->readRows($csvPath);
        $inspection = $this->inspect($csvPath);
        if ($expectedRows > 0 && $inspection['row_count'] !== $expectedRows) {
            throw new \RuntimeException("Die CSV enthält {$inspection['row_count']} statt der erwarteten {$expectedRows} Ortsdatensätze.");
        }
        if ($inspection['unique_official_ids'] !== $inspection['row_count'] || $inspection['invalid_coordinates'] !== 0) {
            throw new \RuntimeException('Die CSV hat die Integritätsprüfung nicht bestanden.');
        }

        $lockName = 'landstand_official_postal_places_import';
        $lock = $pdo->prepare('SELECT GET_LOCK(?, 10)');
        $lock->execute([$lockName]);
        if ((int) $lock->fetchColumn() !== 1) throw new \RuntimeException('Ein anderer Ortsdatenimport läuft bereits.');

        $ownsTransaction = !$pdo->inTransaction();
        if ($ownsTransaction) $pdo->beginTransaction();
        $stats = ['processed' => 0, 'inserted' => 0, 'updated' => 0, 'manual_preserved' => 0];

        try {
            $byOfficialId = $pdo->prepare('SELECT * FROM postal_places WHERE official_place_id = ? LIMIT 1 FOR UPDATE');
            $legacyMatch = $pdo->prepare('SELECT * FROM postal_places WHERE official_place_id IS NULL AND postal_code = ? AND place_name = ? ORDER BY id LIMIT 1 FOR UPDATE');
            $insert = $pdo->prepare('INSERT INTO postal_places (official_place_id, postal_code, postal_code_raw, place_name, place_type, sorbian_name, municipality, municipality_association, district, state_code, municipality_ags, association_ars, latitude, longitude, source_name, source_license, official_source_date, official_import_managed, source_fingerprint, imported_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, NOW())');
            $updateManaged = $pdo->prepare('UPDATE postal_places SET postal_code = ?, postal_code_raw = ?, place_name = ?, place_type = ?, sorbian_name = ?, municipality = ?, municipality_association = ?, district = ?, state_code = ?, municipality_ags = ?, association_ars = ?, latitude = ?, longitude = ?, source_name = ?, source_license = ?, official_source_date = ?, source_fingerprint = ?, imported_at = NOW() WHERE id = ?');
            $adoptLegacy = $pdo->prepare('UPDATE postal_places SET official_place_id = ?, postal_code_raw = ?, place_type = ?, sorbian_name = ?, municipality = ?, municipality_association = ?, municipality_ags = ?, association_ars = ?, official_source_date = ?, imported_at = NOW() WHERE id = ?');
            $preserveManual = $pdo->prepare('UPDATE postal_places SET official_import_managed = 0, source_fingerprint = NULL, imported_at = NOW() WHERE id = ?');

            foreach ($rows as $row) {
                $mapped = $this->mapRow($row);
                $byOfficialId->execute([$mapped['official_place_id']]);
                $existing = $byOfficialId->fetch();

                if ($existing) {
                    if ((int) $existing['official_import_managed'] !== 1 || !$this->matchesStoredSource($existing)) {
                        if ((int) $existing['official_import_managed'] === 1) $preserveManual->execute([(int) $existing['id']]);
                        $stats['manual_preserved']++;
                    } else {
                        $updateManaged->execute([
                            $mapped['postal_code'], $mapped['postal_code_raw'], $mapped['place_name'], $mapped['place_type'],
                            $mapped['sorbian_name'], $mapped['municipality'], $mapped['municipality_association'], $mapped['district'],
                            'BB', $mapped['municipality_ags'], $mapped['association_ars'], $mapped['latitude'], $mapped['longitude'],
                            $mapped['source_name'], $mapped['source_license'], $mapped['official_source_date'], $mapped['source_fingerprint'],
                            (int) $existing['id'],
                        ]);
                        $stats['updated']++;
                    }
                    $stats['processed']++;
                    continue;
                }

                $legacyMatch->execute([$mapped['postal_code'], $mapped['place_name']]);
                $legacy = $legacyMatch->fetch();
                if ($legacy) {
                    $adoptLegacy->execute([
                        $mapped['official_place_id'], $mapped['postal_code_raw'], $mapped['place_type'], $mapped['sorbian_name'],
                        $mapped['municipality'], $mapped['municipality_association'], $mapped['municipality_ags'],
                        $mapped['association_ars'], $mapped['official_source_date'], (int) $legacy['id'],
                    ]);
                    $stats['manual_preserved']++;
                } else {
                    $insert->execute([
                        $mapped['official_place_id'], $mapped['postal_code'], $mapped['postal_code_raw'], $mapped['place_name'],
                        $mapped['place_type'], $mapped['sorbian_name'], $mapped['municipality'], $mapped['municipality_association'],
                        $mapped['district'], 'BB', $mapped['municipality_ags'], $mapped['association_ars'], $mapped['latitude'],
                        $mapped['longitude'], $mapped['source_name'], $mapped['source_license'], $mapped['official_source_date'],
                        $mapped['source_fingerprint'],
                    ]);
                    $stats['inserted']++;
                }
                $stats['processed']++;
            }

            if ($ownsTransaction) $pdo->commit();
            return $stats;
        } catch (\Throwable $exception) {
            if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        } finally {
            $release = $pdo->prepare('SELECT RELEASE_LOCK(?)');
            $release->execute([$lockName]);
        }
    }

    private function mapRow(array $row): array
    {
        $mapped = [
            'official_place_id' => $row['ort_id'],
            'postal_code' => preg_match('/^\d{5}$/', $row['plz']) ? $row['plz'] : '',
            'postal_code_raw' => $row['plz_roh'] !== '' ? $row['plz_roh'] : null,
            'place_name' => $row['ortsname'],
            'place_type' => $row['ortstyp'] !== '' ? $row['ortstyp'] : null,
            'sorbian_name' => $row['sorbischer_name'] !== '' ? $row['sorbischer_name'] : null,
            'municipality' => $row['gemeinde'] !== '' ? $row['gemeinde'] : null,
            'municipality_association' => $row['gemeindeverband'] !== '' ? $row['gemeindeverband'] : null,
            'district' => $row['landkreis'] !== '' ? $row['landkreis'] : null,
            'municipality_ags' => $row['ags'] !== '' ? $row['ags'] : null,
            'association_ars' => $row['ars'] !== '' ? $row['ars'] : null,
            'latitude' => number_format((float) $row['latitude'], 7, '.', ''),
            'longitude' => number_format((float) $row['longitude'], 7, '.', ''),
            'source_name' => 'Brandenburg-Ortsdaten 2026-07-01',
            'source_license' => 'Vom Auftraggeber bereitgestellte amtliche Ortsdaten',
            'official_source_date' => '2026-07-01',
        ];
        $mapped['source_fingerprint'] = $this->fingerprint($mapped);
        return $mapped;
    }

    private function matchesStoredSource(array $existing): bool
    {
        if (!is_string($existing['source_fingerprint'] ?? null) || $existing['source_fingerprint'] === '') return false;
        return hash_equals((string) $existing['source_fingerprint'], $this->fingerprint([
            'postal_code' => (string) $existing['postal_code'],
            'postal_code_raw' => $existing['postal_code_raw'],
            'place_name' => (string) $existing['place_name'],
            'place_type' => $existing['place_type'],
            'sorbian_name' => $existing['sorbian_name'],
            'municipality' => $existing['municipality'],
            'municipality_association' => $existing['municipality_association'],
            'district' => $existing['district'],
            'municipality_ags' => $existing['municipality_ags'],
            'association_ars' => $existing['association_ars'],
            'latitude' => number_format((float) $existing['latitude'], 7, '.', ''),
            'longitude' => number_format((float) $existing['longitude'], 7, '.', ''),
        ]));
    }

    private function fingerprint(array $row): string
    {
        $fields = ['postal_code', 'postal_code_raw', 'place_name', 'place_type', 'sorbian_name', 'municipality', 'municipality_association', 'district', 'municipality_ags', 'association_ars', 'latitude', 'longitude'];
        $values = array_map(static fn (string $field): string => trim((string) ($row[$field] ?? '')), $fields);
        return hash('sha256', implode("\x1F", $values));
    }

    private function readRows(string $csvPath): array
    {
        if (!is_file($csvPath) || !is_readable($csvPath)) {
            throw new \RuntimeException('Die Ortsdaten-CSV ist nicht lesbar.');
        }

        $file = new \SplFileObject($csvPath, 'rb');
        $file->setCsvControl(';', '"', '');
        $headers = $file->fgetcsv();
        if (!is_array($headers)) throw new \RuntimeException('Die CSV-Kopfzeile fehlt.');
        $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]) ?? (string) $headers[0];
        if ($headers !== self::REQUIRED_HEADERS) {
            throw new \RuntimeException('Die CSV-Spalten entsprechen nicht dem erwarteten Brandenburg-Ortsdatenformat.');
        }

        $rows = [];
        while (!$file->eof()) {
            $values = $file->fgetcsv();
            if (!is_array($values) || $values === [null] || $values === []) continue;
            if (count($values) !== count($headers)) {
                throw new \RuntimeException('Eine CSV-Zeile hat nicht die erwartete Spaltenanzahl.');
            }
            $row = array_combine($headers, array_map(static fn ($value): string => trim((string) $value), $values));
            if ($row === false) throw new \RuntimeException('Eine CSV-Zeile konnte nicht gelesen werden.');
            $rows[] = $row;
        }
        return $rows;
    }
}
