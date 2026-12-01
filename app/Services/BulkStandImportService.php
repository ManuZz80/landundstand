<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Crypto;
use App\Support\Config;
use App\Support\Database;
use PDO;
use ZipArchive;

final class BulkStandImportService
{
    private const MAX_BYTES = 10_485_760;
    private const MAX_ROWS = 500;
    private const EXTENSIONS = ['csv', 'json', 'xlsx'];

    public function accessStatus(string $emailHash): string
    {
        $stmt = Database::connection()->prepare('SELECT status FROM bulk_import_access_requests WHERE email_lookup_hash = ? LIMIT 1');
        $stmt->execute([$emailHash]);
        return (string) ($stmt->fetchColumn() ?: 'none');
    }

    public function requestAccess(string $emailHash, int $standId): void
    {
        Database::connection()->prepare("INSERT INTO bulk_import_access_requests (email_lookup_hash, requested_from_stand_id, status, requested_at, decided_at, decided_by_admin_id) VALUES (?, ?, 'requested', NOW(), NULL, NULL) ON DUPLICATE KEY UPDATE requested_from_stand_id = VALUES(requested_from_stand_id), status = IF(status = 'approved', 'approved', 'requested'), requested_at = IF(status = 'approved', requested_at, NOW()), decided_at = IF(status = 'approved', decided_at, NULL), decided_by_admin_id = IF(status = 'approved', decided_by_admin_id, NULL)")->execute([$emailHash, $standId]);
        if ($this->accessStatus($emailHash) === 'requested') $this->notifyAdmins('Neue Anfrage für den Massenimport', 'Ein bestätigter Betreiber bittet um die Freischaltung des Massenimports.');
    }

    public function decideAccess(int $requestId, string $decision, int $adminId): void
    {
        if (!in_array($decision, ['approved', 'rejected'], true)) throw new \DomainException('Ungültige Entscheidung.');
        $stmt = Database::connection()->prepare('UPDATE bulk_import_access_requests SET status = ?, decided_at = NOW(), decided_by_admin_id = ? WHERE id = ?');
        $stmt->execute([$decision, $adminId, $requestId]);
        if ($stmt->rowCount() !== 1) throw new \DomainException('Freischaltungsantrag nicht gefunden.');
    }

    public function submit(string $emailHash, array $upload, string $websiteUrl): int
    {
        if ($this->accessStatus($emailHash) !== 'approved') throw new \DomainException('Der Massenimport ist noch nicht freigeschaltet.');
        $hasFile = ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        $websiteUrl = trim($websiteUrl);
        if ($hasFile === ($websiteUrl !== '')) throw new \DomainException('Bitte entweder eine Datei oder eine Standort-Webseite angeben.');

        $type = 'website';
        $originalName = null;
        $storedName = null;
        $rows = [];
        if ($hasFile) {
            if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($upload['tmp_name'] ?? ''))) throw new \DomainException('Die Importdatei konnte nicht sicher übernommen werden.');
            if ((int) ($upload['size'] ?? 0) < 1 || (int) $upload['size'] > self::MAX_BYTES) throw new \DomainException('Die Importdatei darf höchstens 10 MB groß sein.');
            $originalName = basename((string) ($upload['name'] ?? 'import'));
            $type = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
            if (!in_array($type, self::EXTENSIONS, true)) throw new \DomainException('Erlaubt sind CSV-, JSON- und XLSX-Dateien.');
            $rows = $this->parse((string) $upload['tmp_name'], $type);
            $directory = BASE_PATH . '/storage/imports/' . date('Y/m');
            if (!is_dir($directory) && !mkdir($directory, 0770, true) && !is_dir($directory)) throw new \RuntimeException('Importverzeichnis konnte nicht erstellt werden.');
            $storedName = date('Y/m/') . bin2hex(random_bytes(24)) . '.' . $type;
            if (!move_uploaded_file((string) $upload['tmp_name'], BASE_PATH . '/storage/imports/' . $storedName)) throw new \RuntimeException('Importdatei konnte nicht gespeichert werden.');
        } else {
            if (!filter_var($websiteUrl, FILTER_VALIDATE_URL) || strtolower((string) parse_url($websiteUrl, PHP_URL_SCHEME)) !== 'https' || !parse_url($websiteUrl, PHP_URL_HOST)) throw new \DomainException('Bitte eine vollständige öffentliche HTTPS-Adresse angeben.');
        }

        $preview = array_map(fn (array $row): array => $this->normalize($row), array_slice($rows, 0, self::MAX_ROWS));
        $stmt = Database::connection()->prepare('INSERT INTO bulk_import_batches (email_lookup_hash, source_type, original_name, stored_file_name, source_url, row_count, preview_json) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$emailHash, $type, $originalName, $storedName, $websiteUrl ?: null, count($preview), $preview ? json_encode($preview, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) : null]);
        $batchId = (int) Database::connection()->lastInsertId();
        $this->notifyAdmins('Neuer Importentwurf', 'Ein freigeschalteter Betreiber hat einen neuen Standort-Importentwurf eingereicht.');
        return $batchId;
    }

    public function operatorBatches(string $emailHash): array
    {
        $stmt = Database::connection()->prepare('SELECT id, source_type, original_name, source_url, status, row_count, created_at FROM bulk_import_batches WHERE email_lookup_hash = ? ORDER BY created_at DESC, id DESC');
        $stmt->execute([$emailHash]);
        return $stmt->fetchAll();
    }

    public function adminOverview(): array
    {
        $pdo = Database::connection();
        $requests = $pdo->query("SELECT r.id, r.email_lookup_hash, r.status, r.requested_at, s.name AS stand_name FROM bulk_import_access_requests r JOIN stands s ON s.id = r.requested_from_stand_id ORDER BY (r.status = 'requested') DESC, r.requested_at DESC")->fetchAll();
        foreach ($requests as &$request) $request['email'] = $this->operatorEmail((string) $request['email_lookup_hash']);
        unset($request);
        $batches = $pdo->query("SELECT id, email_lookup_hash, source_type, original_name, source_url, status, row_count, preview_json, created_at FROM bulk_import_batches ORDER BY (status = 'submitted') DESC, created_at DESC LIMIT 100")->fetchAll();
        foreach ($batches as &$batch) {
            $batch['email'] = $this->operatorEmail((string) $batch['email_lookup_hash']);
            $batch['preview'] = $batch['preview_json'] ? (json_decode((string) $batch['preview_json'], true) ?: []) : [];
        }
        unset($batch);
        return ['requests' => $requests, 'batches' => $batches];
    }

    public function decideBatch(int $batchId, string $decision, int $adminId): void
    {
        if (!in_array($decision, ['in_review', 'completed', 'rejected'], true)) throw new \DomainException('Ungültiger Importstatus.');
        $source = Database::connection()->prepare('SELECT stored_file_name FROM bulk_import_batches WHERE id = ? LIMIT 1');
        $source->execute([$batchId]);
        $storedName = $source->fetchColumn();
        $stmt = Database::connection()->prepare('UPDATE bulk_import_batches SET status = ?, reviewed_at = NOW(), reviewed_by_admin_id = ? WHERE id = ?');
        $stmt->execute([$decision, $adminId, $batchId]);
        if ($stmt->rowCount() !== 1) throw new \DomainException('Importvorgang nicht gefunden.');
        if (in_array($decision, ['completed', 'rejected'], true) && is_string($storedName) && preg_match('#^\d{4}/\d{2}/[a-f0-9]{48}\.(csv|json|xlsx)$#', $storedName)) {
            $base = realpath(BASE_PATH . '/storage/imports');
            $path = realpath(BASE_PATH . '/storage/imports/' . $storedName);
            if ($base && $path && str_starts_with($path, $base . DIRECTORY_SEPARATOR) && is_file($path)) @unlink($path);
            Database::connection()->prepare('UPDATE bulk_import_batches SET stored_file_name = NULL WHERE id = ?')->execute([$batchId]);
        }
    }

    private function parse(string $path, string $type): array
    {
        return match ($type) {
            'csv' => $this->parseCsv($path),
            'json' => $this->parseJson($path),
            'xlsx' => $this->parseXlsx($path),
        };
    }

    private function parseCsv(string $path): array
    {
        $handle = fopen($path, 'rb');
        if (!$handle) throw new \DomainException('CSV-Datei konnte nicht gelesen werden.');
        $first = fgets($handle);
        if ($first === false) { fclose($handle); return []; }
        $delimiter = array_reduce([',', ';', "\t"], static fn (string $best, string $candidate): string => substr_count($first, $candidate) > substr_count($first, $best) ? $candidate : $best, ',');
        // Consume a UTF-8 signature before CSV parsing, including quoted headers.
        fseek($handle, str_starts_with($first, "\xEF\xBB\xBF") ? 3 : 0);
        $headers = array_map([$this, 'header'], fgetcsv($handle, 0, $delimiter, '"', '') ?: []);
        $rows = [];
        while (($values = fgetcsv($handle, 0, $delimiter, '"', '')) !== false && count($rows) < self::MAX_ROWS) {
            $values = array_pad($values, count($headers), '');
            $rows[] = array_combine($headers, array_slice($values, 0, count($headers))) ?: [];
        }
        fclose($handle);
        return $rows;
    }

    private function parseJson(string $path): array
    {
        try {
            $decoded = json_decode((string) file_get_contents($path), true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new \DomainException('Die JSON-Datei ist ungültig.');
        }
        $rows = isset($decoded['locations']) && is_array($decoded['locations']) ? $decoded['locations'] : $decoded;
        if (!is_array($rows)) throw new \DomainException('JSON muss eine Liste von Standorten enthalten.');
        return array_values(array_filter(array_slice($rows, 0, self::MAX_ROWS), 'is_array'));
    }

    private function parseXlsx(string $path): array
    {
        if (!class_exists(ZipArchive::class)) throw new \DomainException('XLSX wird auf diesem Server noch nicht unterstützt.');
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) throw new \DomainException('XLSX-Datei konnte nicht geöffnet werden.');
        $shared = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        if (is_string($sharedXml)) {
            $document = new \DOMDocument();
            if (!$document->loadXML($sharedXml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) throw new \DomainException('XLSX-Texttabelle ist ungültig.');
            $xpath = new \DOMXPath($document);
            foreach ($xpath->query('//*[local-name()="si"]') ?: [] as $item) {
                $text = '';
                foreach ($xpath->query('.//*[local-name()="t"]', $item) ?: [] as $node) $text .= $node->textContent;
                $shared[] = trim($text);
            }
        }
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        if (!is_string($sheetXml)) throw new \DomainException('Die erste XLSX-Tabelle konnte nicht gelesen werden.');
        $document = new \DOMDocument();
        if (!$document->loadXML($sheetXml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) throw new \DomainException('Die erste XLSX-Tabelle ist ungültig.');
        $xpath = new \DOMXPath($document);
        $matrix = [];
        foreach ($xpath->query('//*[local-name()="sheetData"]/*[local-name()="row"]') ?: [] as $row) {
            $values = [];
            foreach ($xpath->query('./*[local-name()="c"]', $row) ?: [] as $cell) {
                $reference = (string) $cell->attributes?->getNamedItem('r')?->nodeValue;
                preg_match('/^[A-Z]+/', $reference, $match);
                $column = $this->columnIndex($match[0] ?? 'A');
                $valueNode = $xpath->query('./*[local-name()="v"]', $cell)?->item(0);
                $value = $valueNode?->textContent ?? '';
                $type = $cell->attributes?->getNamedItem('t')?->nodeValue ?? '';
                if ($type === 's') {
                    $value = $shared[(int) $value] ?? '';
                } elseif ($type === 'inlineStr') {
                    $value = '';
                    $textNodes = $xpath->query('./*[local-name()="is"]/*[local-name()="t"] | ./*[local-name()="is"]/*[local-name()="r"]/*[local-name()="t"]', $cell);
                    foreach ($textNodes ?: [] as $textNode) $value .= $textNode->textContent;
                }
                $values[$column] = $value;
            }
            if ($values) { ksort($values); $matrix[] = array_replace(array_fill(0, max(array_keys($values)) + 1, ''), $values); }
            if (count($matrix) > self::MAX_ROWS) break;
        }
        $headers = array_map([$this, 'header'], array_shift($matrix) ?: []);
        return array_map(static fn (array $values): array => array_combine($headers, array_slice(array_pad($values, count($headers), ''), 0, count($headers))) ?: [], $matrix);
    }

    private function normalize(array $row): array
    {
        $source = [];
        foreach ($row as $key => $value) $source[$this->header((string) $key)] = is_scalar($value) ? trim((string) $value) : '';
        $pick = static function (array $keys) use ($source): string { foreach ($keys as $key) if (($source[$key] ?? '') !== '') return $source[$key]; return ''; };
        $normalized = [
            'name' => $pick(['name', 'standname', 'filiale', 'standort']),
            'street' => $pick(['strasse', 'straße', 'street']),
            'house_number' => $pick(['hausnummer', 'nr', 'house_number']),
            'postal_code' => $pick(['plz', 'postleitzahl', 'postal_code', 'zip']),
            'locality' => $pick(['ort', 'stadt', 'locality', 'city']),
            'latitude' => $pick(['breitengrad', 'latitude', 'lat']),
            'longitude' => $pick(['laengengrad', 'längengrad', 'longitude', 'lon', 'lng']),
            'opening_hours' => $pick(['oeffnungszeiten', 'öffnungszeiten', 'opening_hours', 'zeiten']),
        ];
        $normalized['issues'] = [];
        if ($normalized['postal_code'] === '') $normalized['issues'][] = 'Postleitzahl fehlt';
        if ($normalized['locality'] === '') $normalized['issues'][] = 'Ort fehlt';
        if ($normalized['street'] === '' && ($normalized['latitude'] === '' || $normalized['longitude'] === '')) $normalized['issues'][] = 'Adresse oder Koordinaten fehlen';
        return $normalized;
    }

    private function header(string $value): string
    {
        $value = mb_strtolower(trim($value));
        return preg_replace('/[^\p{L}\p{N}_]+/u', '_', $value) ?: '';
    }

    private function columnIndex(string $letters): int
    {
        $index = 0;
        foreach (str_split($letters) as $letter) $index = $index * 26 + ord($letter) - 64;
        return max(0, $index - 1);
    }

    private function operatorEmail(string $emailHash): string
    {
        $stmt = Database::connection()->prepare('SELECT email_encrypted FROM operator_permissions WHERE email_lookup_hash = ? ORDER BY email_verified_at DESC, id LIMIT 1');
        $stmt->execute([$emailHash]);
        $encrypted = $stmt->fetchColumn();
        return is_string($encrypted) && $encrypted !== '' ? Crypto::decrypt($encrypted) : 'Unbekannte Betreiber-E-Mail';
    }

    private function notifyAdmins(string $subject, string $message): void
    {
        try {
            $recipients = Database::connection()->query('SELECT email FROM administrators WHERE is_active = 1 ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
            foreach (array_unique(array_map(static fn (mixed $email): string => mb_strtolower(trim((string) $email)), $recipients)) as $email) {
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) continue;
                (new Mailer())->sendTemplated($email, '[Land & Stand | ADMIN] ' . $subject, $subject, [$message], 'Massenimporte prüfen', rtrim(Config::publicUrl(), '/') . '/admin/system/massenimporte', ['template' => ['variant' => 'admin']]);
            }
        } catch (\Throwable $exception) {
            error_log('Bulk import admin notification failed: ' . $exception->getCode());
        }
    }
}
