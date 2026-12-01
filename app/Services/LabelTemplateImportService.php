<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Database;
use PDO;
use RuntimeException;
use Throwable;

final class LabelTemplateImportService
{
    private const REQUIRED_LAYOUT = ['geometry_key', 'paper_format', 'paper_width', 'paper_height', 'columns', 'rows', 'label_width', 'label_height', 'margin_x', 'margin_y', 'gap_x', 'gap_y'];

    public function preview(string $filename, string $format, string $contents): array
    {
        $format = strtolower($format);
        $sourceRows = match ($format) {
            'json' => $this->parseJson($contents),
            'csv' => $this->parseCsv($contents),
            default => throw new RuntimeException('Nur CSV- und JSON-Katalogdateien werden unterstützt.'),
        };
        if (count($sourceRows) > 2000) throw new RuntimeException('Eine Importdatei darf höchstens 2.000 Datensätze enthalten.');
        $rows = [];
        $seen = [];
        foreach ($sourceRows as $index => $sourceRow) {
            $row = $this->normalizeRow(is_array($sourceRow) ? $sourceRow : []);
            $row['line'] = $index + 2;
            $key = $row['manufacturer_key'] . ':' . $row['compact_code'];
            if ($row['errors'] === [] && isset($seen[$key])) $row['errors'][] = 'Doppelte Hersteller-/Artikelnummer in derselben Importdatei.';
            if ($row['errors'] === [] && $row['has_layout'] && $this->geometryConflict($row)) $row['errors'][] = 'Der Geometrieschlüssel existiert bereits mit abweichenden Maßen.';
            $seen[$key] = true;
            if ($row['errors'] !== []) {
                $row['action'] = 'reject';
            } else {
                $existing = $this->existing($row['manufacturer_key'], $row['normalized_code']);
                $row['action'] = $existing === null ? 'insert' : $this->updateAction($existing, $row);
                $row['existing_id'] = $existing['id'] ?? null;
            }
            $rows[] = $row;
        }
        return ['filename' => basename($filename), 'format' => $format, 'rows' => $rows, 'counts' => $this->counts($rows)];
    }

    public function commit(array $preview, ?int $administratorId): array
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $counts = ['insert' => 0, 'update' => 0, 'skip' => 0, 'reject' => 0];
            foreach ($preview['rows'] ?? [] as $row) {
                $action = $row['action'] ?? 'reject';
                if (!isset($counts[$action])) $action = 'reject';
                $counts[$action] += 1;
                if (!in_array($action, ['insert', 'update'], true)) continue;
                $geometryId = $row['has_layout'] ? $this->geometryId($pdo, $row) : null;
                if ($action === 'insert') {
                    $stmt = $pdo->prepare('INSERT INTO label_template_catalog (manufacturer, manufacturer_key, original_code, normalized_code, compact_code, base_code, variant_code, product_name, geometry_id, source_url, source_note, source_type, verification_status, verified_at, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)');
                    $stmt->execute($this->catalogValues($row, $geometryId));
                    $templateId = (int) $pdo->lastInsertId();
                } else {
                    $templateId = (int) $row['existing_id'];
                    $stmt = $pdo->prepare('UPDATE label_template_catalog SET manufacturer = ?, manufacturer_key = ?, original_code = ?, normalized_code = ?, compact_code = ?, base_code = ?, variant_code = ?, product_name = ?, geometry_id = ?, source_url = ?, source_note = ?, source_type = ?, verification_status = ?, verified_at = ?, updated_at = NOW() WHERE id = ?');
                    $values = $this->catalogValues($row, $geometryId);
                    $values[] = $templateId;
                    $stmt->execute($values);
                    $pdo->prepare('DELETE FROM label_template_aliases WHERE template_id = ?')->execute([$templateId]);
                }
                $aliasInsert = $pdo->prepare('INSERT IGNORE INTO label_template_aliases (template_id, original_alias, normalized_alias, compact_alias) VALUES (?, ?, ?, ?)');
                foreach ($row['aliases'] as $alias) {
                    $normalized = LabelTemplateCatalogService::normalizeCode($alias);
                    $aliasInsert->execute([$templateId, $alias, $normalized['normalized'], $normalized['compact']]);
                }
            }
            $log = $pdo->prepare('INSERT INTO label_template_imports (administrator_id, original_filename, import_format, import_status, inserted_count, updated_count, skipped_count, rejected_count, result_log) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $log->execute([$administratorId, basename((string) ($preview['filename'] ?? 'import')), (string) ($preview['format'] ?? ''), 'committed', $counts['insert'], $counts['update'], $counts['skip'], $counts['reject'], json_encode(['counts' => $counts], JSON_UNESCAPED_UNICODE)]);
            $pdo->commit();
            return $counts;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public function recentImports(): array
    {
        return Database::connection()->query('SELECT original_filename, import_format, import_status, inserted_count, updated_count, skipped_count, rejected_count, created_at FROM label_template_imports ORDER BY id DESC LIMIT 20')->fetchAll();
    }

    private function parseJson(string $contents): array
    {
        $decoded = json_decode($contents, true, 64, JSON_THROW_ON_ERROR);
        if (isset($decoded['templates']) && is_array($decoded['templates'])) $decoded = $decoded['templates'];
        if (!is_array($decoded) || !array_is_list($decoded)) throw new RuntimeException('Die JSON-Datei muss eine Liste von Vorlagendatensätzen enthalten.');
        return $decoded;
    }

    private function parseCsv(string $contents): array
    {
        $lines = preg_split('/\r\n|\n|\r/', trim($contents)) ?: [];
        if (count($lines) < 2) throw new RuntimeException('Die CSV-Datei enthält keine Datensätze.');
        $delimiter = substr_count($lines[0], ';') >= substr_count($lines[0], ',') ? ';' : ',';
        $headers = array_map(static fn (string $value): string => trim($value), str_getcsv((string) array_shift($lines), $delimiter));
        if (isset($headers[0])) $headers[0] = ltrim($headers[0], "\xEF\xBB\xBF");
        $rows = [];
        foreach ($lines as $line) {
            if (trim($line) === '') continue;
            $values = str_getcsv($line, $delimiter);
            if (count($values) !== count($headers)) { $rows[] = ['_parse_error' => 'Spaltenzahl stimmt nicht mit der Kopfzeile überein.']; continue; }
            $rows[] = array_combine($headers, $values) ?: [];
        }
        return $rows;
    }

    private function normalizeRow(array $source): array
    {
        $errors = [];
        if (isset($source['_parse_error'])) $errors[] = (string) $source['_parse_error'];
        $manufacturer = trim((string) ($source['manufacturer'] ?? ''));
        $code = trim((string) ($source['code'] ?? $source['original_code'] ?? ''));
        $productName = trim((string) ($source['product_name'] ?? $source['label'] ?? ''));
        $status = trim((string) ($source['verification_status'] ?? 'unconfirmed'));
        if ($manufacturer === '') $errors[] = 'Hersteller fehlt.';
        if ($code === '') $errors[] = 'Artikelnummer fehlt.';
        if ($productName === '') $errors[] = 'Produktbezeichnung fehlt.';
        if (!in_array($status, ['verified', 'technical', 'unconfirmed'], true)) $errors[] = 'Prüfstatus muss verified, technical oder unconfirmed sein.';
        $normalizedCode = LabelTemplateCatalogService::normalizeCode($code);
        $geometryKey = trim((string) ($source['geometry_key'] ?? ''));
        $hasLayout = $geometryKey !== '';
        if (in_array($status, ['verified', 'technical'], true) && !$hasLayout) $errors[] = 'Verifizierte und technisch geprüfte Datensätze benötigen eine Geometrie.';
        if (in_array($status, ['verified', 'technical'], true) && !filter_var((string) ($source['source_url'] ?? ''), FILTER_VALIDATE_URL)) $errors[] = 'Verifizierte und technisch geprüfte Datensätze benötigen eine gültige Quellen-URL.';
        $numbers = [];
        if ($hasLayout) {
            foreach (self::REQUIRED_LAYOUT as $field) if (!array_key_exists($field, $source) || trim((string) $source[$field]) === '') $errors[] = 'Layoutfeld ' . $field . ' fehlt.';
            foreach (['paper_width', 'paper_height', 'label_width', 'label_height'] as $field) {
                $numbers[$field] = (float) ($source[$field] ?? 0);
                if ($numbers[$field] <= 0) $errors[] = $field . ' muss positiv sein.';
            }
            foreach (['margin_x', 'margin_y', 'gap_x', 'gap_y'] as $field) {
                $numbers[$field] = (float) ($source[$field] ?? 0);
                if ($numbers[$field] < 0) $errors[] = $field . ' darf nicht negativ sein.';
            }
            $numbers['columns'] = (int) ($source['columns'] ?? 0);
            $numbers['rows'] = (int) ($source['rows'] ?? 0);
            if ($numbers['columns'] < 1 || $numbers['rows'] < 1) $errors[] = 'Spalten und Zeilen müssen positiv sein.';
            if ($numbers['margin_x'] + $numbers['columns'] * $numbers['label_width'] + max(0, $numbers['columns'] - 1) * $numbers['gap_x'] > $numbers['paper_width'] + 0.01) $errors[] = 'Das horizontale Layout passt nicht auf das Papier.';
            if ($numbers['margin_y'] + $numbers['rows'] * $numbers['label_height'] + max(0, $numbers['rows'] - 1) * $numbers['gap_y'] > $numbers['paper_height'] + 0.01) $errors[] = 'Das vertikale Layout passt nicht auf das Papier.';
        }
        $aliases = $source['aliases'] ?? [];
        if (is_string($aliases)) $aliases = preg_split('/[|,]+/', $aliases) ?: [];
        if (!is_array($aliases)) $aliases = [];
        return array_merge([
            'manufacturer' => $manufacturer, 'manufacturer_key' => LabelTemplateCatalogService::normalizeManufacturer($manufacturer),
            'original_code' => $code, 'normalized_code' => $normalizedCode['normalized'], 'compact_code' => $normalizedCode['compact'],
            'base_code' => $normalizedCode['base'], 'variant_code' => $normalizedCode['variant'], 'product_name' => $productName,
            'geometry_key' => $geometryKey, 'paper_format' => trim((string) ($source['paper_format'] ?? '')),
            'nominal_label_height' => isset($source['nominal_label_height']) ? (float) $source['nominal_label_height'] : ($numbers['label_height'] ?? null),
            'source_url' => trim((string) ($source['source_url'] ?? '')) ?: null, 'source_note' => trim((string) ($source['source_note'] ?? '')) ?: null,
            'source_type' => trim((string) ($source['source_type'] ?? 'admin_import')) ?: 'admin_import', 'verification_status' => $status,
            'verified_at' => trim((string) ($source['verified_at'] ?? '')) ?: null, 'has_layout' => $hasLayout,
            'aliases' => array_values(array_unique(array_filter(array_map(static fn ($value): string => trim((string) $value), $aliases)))), 'errors' => $errors,
        ], $numbers);
    }

    private function existing(string $manufacturerKey, string $normalizedCode): ?array
    {
        $stmt = Database::connection()->prepare("SELECT c.id, c.verification_status, c.geometry_id, c.product_name, c.source_url, c.source_note, c.source_type, g.geometry_key, COALESCE(GROUP_CONCAT(a.original_alias ORDER BY a.original_alias SEPARATOR '||'), '') AS aliases FROM label_template_catalog c LEFT JOIN label_template_geometries g ON g.id = c.geometry_id LEFT JOIN label_template_aliases a ON a.template_id = c.id WHERE c.manufacturer_key = ? AND c.normalized_code = ? GROUP BY c.id LIMIT 1");
        $stmt->execute([$manufacturerKey, $normalizedCode]);
        return $stmt->fetch() ?: null;
    }

    private function updateAction(array $existing, array $row): string
    {
        $rank = ['unconfirmed' => 1, 'technical' => 2, 'verified' => 3];
        if (($rank[$existing['verification_status']] ?? 0) > ($rank[$row['verification_status']] ?? 0)) return 'skip';
        if ($existing['verification_status'] === 'verified' && !$row['has_layout']) return 'skip';
        if (($existing['source_type'] ?? '') !== 'glabels_mit' && ($row['source_type'] ?? '') === 'glabels_mit') return 'skip';
        $existingAliases = array_values(array_filter(explode('||', (string) ($existing['aliases'] ?? ''))));
        $rowAliases = $row['aliases'];
        sort($existingAliases, SORT_NATURAL | SORT_FLAG_CASE);
        sort($rowAliases, SORT_NATURAL | SORT_FLAG_CASE);
        if ($existing['product_name'] === $row['product_name']
            && (string) $existing['source_url'] === (string) $row['source_url']
            && (string) $existing['source_note'] === (string) $row['source_note']
            && $existing['verification_status'] === $row['verification_status']
            && (string) ($existing['geometry_key'] ?? '') === (string) ($row['geometry_key'] ?? '')
            && $existingAliases === $rowAliases) return 'skip';
        return 'update';
    }

    private function geometryId(PDO $pdo, array $row): int
    {
        $check = $pdo->prepare('SELECT * FROM label_template_geometries WHERE geometry_key = ?');
        $check->execute([$row['geometry_key']]);
        $existing = $check->fetch();
        if ($existing) {
            if ($this->geometryDiffers($existing, $row)) throw new RuntimeException('Vorhandene Geometrie darf nicht mit abweichenden Maßen überschrieben werden.');
            return (int) $existing['id'];
        }
        $stmt = $pdo->prepare('INSERT INTO label_template_geometries (geometry_key, paper_format, paper_width, paper_height, label_columns, label_rows, label_width, label_height, nominal_label_height, margin_x, margin_y, gap_x, gap_y) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$row['geometry_key'], $row['paper_format'], $row['paper_width'], $row['paper_height'], $row['columns'], $row['rows'], $row['label_width'], $row['label_height'], $row['nominal_label_height'], $row['margin_x'], $row['margin_y'], $row['gap_x'], $row['gap_y']]);
        return (int) $pdo->lastInsertId();
    }

    private function catalogValues(array $row, ?int $geometryId): array
    {
        return [$row['manufacturer'], $row['manufacturer_key'], $row['original_code'], $row['normalized_code'], $row['compact_code'], $row['base_code'], $row['variant_code'], $row['product_name'], $geometryId, $row['source_url'], $row['source_note'], $row['source_type'], $row['verification_status'], $row['verified_at']];
    }

    private function geometryConflict(array $row): bool
    {
        $stmt = Database::connection()->prepare('SELECT * FROM label_template_geometries WHERE geometry_key = ?');
        $stmt->execute([$row['geometry_key']]);
        $existing = $stmt->fetch();
        return $existing ? $this->geometryDiffers($existing, $row) : false;
    }

    private function geometryDiffers(array $existing, array $row): bool
    {
        $mapping = ['paper_width' => 'paper_width', 'paper_height' => 'paper_height', 'label_columns' => 'columns', 'label_rows' => 'rows', 'label_width' => 'label_width', 'label_height' => 'label_height', 'margin_x' => 'margin_x', 'margin_y' => 'margin_y', 'gap_x' => 'gap_x', 'gap_y' => 'gap_y'];
        foreach ($mapping as $databaseField => $rowField) if (abs((float) $existing[$databaseField] - (float) $row[$rowField]) > 0.0005) return true;
        return (string) $existing['paper_format'] !== (string) $row['paper_format'];
    }

    private function counts(array $rows): array
    {
        $counts = ['insert' => 0, 'update' => 0, 'skip' => 0, 'reject' => 0];
        foreach ($rows as $row) $counts[$row['action']] += 1;
        return $counts;
    }
}
