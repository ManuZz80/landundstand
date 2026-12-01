<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Database;
use PDO;
use PDOException;

final class LabelTemplateCatalogService
{
    public function __construct(private readonly ?array $templates = null) {}

    public static function verificationLabel(string $status): string
    {
        return match ($status) {
            'verified' => 'Herstellerverifiziert',
            'technical' => 'Technisch geprüft',
            default => 'Unbestätigt',
        };
    }

    public static function normalizeManufacturer(string $manufacturer): string
    {
        $value = mb_strtolower(trim($manufacturer), 'UTF-8');
        return preg_replace('/[^\pL\pN]+/u', '', $value) ?? '';
    }

    public static function normalizeCode(string $code): array
    {
        $original = trim($code);
        $normalized = str_replace('\\', '/', $original);
        $normalized = preg_replace('/[\s._-]+/u', '', $normalized) ?? '';
        $normalized = preg_replace('#/+#', '/', $normalized) ?? '';
        $normalized = trim($normalized, '/');
        $normalized = preg_replace('/[^\pL\pN\/]+/u', '', $normalized) ?? '';
        $compact = str_replace('/', '', $normalized);
        $parts = explode('/', $normalized, 2);
        return ['original' => $original, 'normalized' => $normalized, 'compact' => $compact, 'base' => $parts[0] ?? '', 'variant' => $parts[1] ?? null];
    }

    public function manufacturers(): array
    {
        $defaults = ['Herlitz', 'Avery Zweckform', 'HERMA'];
        try {
            $rows = Database::connection()->query('SELECT DISTINCT manufacturer FROM label_template_catalog WHERE is_active = 1 ORDER BY manufacturer')->fetchAll(PDO::FETCH_COLUMN);
            return array_values(array_unique(array_merge($defaults, array_map('strval', $rows))));
        } catch (PDOException $exception) {
            if (!$this->missingTable($exception)) throw $exception;
            return array_values(array_unique(array_merge($defaults, array_column($this->allFromConfig(), 'manufacturer'))));
        }
    }

    public function all(): array
    {
        if ($this->templates !== null) return $this->allFromConfig();
        try {
            $rows = Database::connection()->query($this->selectSql() . ' WHERE c.is_active = 1 ORDER BY c.manufacturer, c.original_code LIMIT 5000')->fetchAll();
            return array_values(array_filter(array_map(fn (array $row): array => $this->fromDatabaseRow($row), $rows)));
        } catch (PDOException $exception) {
            if (!$this->missingTable($exception)) throw $exception;
            return $this->allFromConfig();
        }
    }

    public function search(string $manufacturer, string $code): array
    {
        $manufacturerKey = self::normalizeManufacturer($manufacturer);
        $query = self::normalizeCode($code);
        if ($manufacturerKey === '' || $query['normalized'] === '') return $this->result('not_found', $query, []);
        if ($this->templates !== null) return $this->searchRows($this->allFromConfig(), $manufacturerKey, $query);
        try {
            $pdo = Database::connection();
            $exact = $pdo->prepare($this->selectSql() . " WHERE c.is_active = 1 AND c.manufacturer_key = ? AND (c.normalized_code = ? OR c.compact_code = ? OR EXISTS (SELECT 1 FROM label_template_aliases a WHERE a.template_id = c.id AND (a.normalized_alias = ? OR a.compact_alias = ?))) ORDER BY c.verification_status = 'verified' DESC, c.id LIMIT 20");
            $exact->execute([$manufacturerKey, $query['normalized'], $query['compact'], $query['normalized'], $query['compact']]);
            $matches = $this->mapRows($exact->fetchAll());
            if ($matches !== []) return $this->result(count($matches) === 1 ? $this->matchStatus($matches[0]) : 'ambiguous', $query, $matches, 'exact');
            $base = $pdo->prepare($this->selectSql() . " WHERE c.is_active = 1 AND c.manufacturer_key = ? AND c.base_code = ? ORDER BY c.verification_status = 'verified' DESC, c.id LIMIT 20");
            $base->execute([$manufacturerKey, $query['base']]);
            $matches = $this->mapRows($base->fetchAll());
            if ($matches === []) return $this->result('not_found', $query, []);
            return $this->result(count($matches) === 1 ? $this->matchStatus($matches[0]) : 'ambiguous', $query, $matches, 'unique_base');
        } catch (PDOException $exception) {
            if (!$this->missingTable($exception)) throw $exception;
            return $this->searchRows($this->allFromConfig(), $manufacturerKey, $query);
        }
    }

    public function find(string $manufacturer, string $code): ?array
    {
        $result = $this->search($manufacturer, $code);
        if (!in_array($result['status'], ['verified', 'technical', 'unconfirmed'], true) || count($result['matches']) !== 1) return null;
        return $result['matches'][0]['has_layout'] ? $result['matches'][0] : null;
    }

    public function adminList(string $query = '', int $limit = 300): array
    {
        return $this->adminPage(['q' => $query], 1, $limit)['items'];
    }

    public function adminPage(array $filters, int $page = 1, int $perPage = 50): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        try {
            $where = [];
            $params = [];
            $query = trim((string) ($filters['q'] ?? ''));
            if ($query !== '') {
                $where[] = '(c.manufacturer LIKE ? OR c.original_code LIKE ? OR c.product_name LIKE ?)';
                $needle = '%' . $query . '%';
                array_push($params, $needle, $needle, $needle);
            }
            $manufacturer = trim((string) ($filters['manufacturer'] ?? ''));
            if ($manufacturer !== '') { $where[] = 'c.manufacturer = ?'; $params[] = $manufacturer; }
            $paperFormat = trim((string) ($filters['paper_format'] ?? ''));
            if ($paperFormat !== '') { $where[] = 'g.paper_format = ?'; $params[] = $paperFormat; }
            $status = trim((string) ($filters['verification_status'] ?? ''));
            if (in_array($status, ['verified', 'technical', 'unconfirmed'], true)) { $where[] = 'c.verification_status = ?'; $params[] = $status; }
            foreach (['label_width' => 'g.label_width', 'label_height' => 'g.label_height'] as $filter => $column) {
                $value = trim((string) ($filters[$filter] ?? ''));
                if ($value !== '' && is_numeric($value) && (float) $value > 0) { $where[] = 'ABS(' . $column . ' - ?) < 0.011'; $params[] = (float) $value; }
            }
            $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
            $count = Database::connection()->prepare('SELECT COUNT(*) FROM label_template_catalog c LEFT JOIN label_template_geometries g ON g.id = c.geometry_id' . $whereSql);
            $count->execute($params);
            $total = (int) $count->fetchColumn();
            $totalPages = max(1, (int) ceil($total / $perPage));
            $page = min($page, $totalPages);
            $sql = $this->selectSql() . $whereSql . ' ORDER BY c.manufacturer, c.original_code LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage);
            $stmt = Database::connection()->prepare($sql);
            $stmt->execute($params);
            return [
                'items' => $this->mapRows($stmt->fetchAll()),
                'total' => $total,
                'page' => $page,
                'total_pages' => $totalPages,
                'manufacturers' => Database::connection()->query('SELECT DISTINCT manufacturer FROM label_template_catalog ORDER BY manufacturer')->fetchAll(PDO::FETCH_COLUMN),
                'paper_formats' => Database::connection()->query('SELECT DISTINCT paper_format FROM label_template_geometries ORDER BY paper_format')->fetchAll(PDO::FETCH_COLUMN),
            ];
        } catch (PDOException $exception) {
            if (!$this->missingTable($exception)) throw $exception;
            $items = $this->allFromConfig();
            return ['items' => $items, 'total' => count($items), 'page' => 1, 'total_pages' => 1, 'manufacturers' => array_values(array_unique(array_column($items, 'manufacturer'))), 'paper_formats' => array_values(array_unique(array_filter(array_column($items, 'paper_format'))))];
        }
    }

    public function setActive(int $id, bool $active): bool
    {
        $stmt = Database::connection()->prepare('UPDATE label_template_catalog SET is_active = ?, updated_at = NOW() WHERE id = ?');
        $stmt->execute([$active ? 1 : 0, $id]);
        return $stmt->rowCount() === 1;
    }

    private function searchRows(array $rows, string $manufacturerKey, array $query): array
    {
        $manufacturerRows = array_values(array_filter($rows, static fn (array $row): bool => self::normalizeManufacturer($row['manufacturer']) === $manufacturerKey));
        $exact = array_values(array_filter($manufacturerRows, static function (array $row) use ($query): bool {
            $code = self::normalizeCode($row['code']);
            $aliases = array_map(static fn (string $alias): array => self::normalizeCode($alias), $row['aliases'] ?? []);
            return $code['normalized'] === $query['normalized'] || $code['compact'] === $query['compact'] || array_filter($aliases, static fn (array $alias): bool => $alias['normalized'] === $query['normalized'] || $alias['compact'] === $query['compact']) !== [];
        }));
        if ($exact !== []) return $this->result(count($exact) === 1 ? $this->matchStatus($exact[0]) : 'ambiguous', $query, $exact, 'exact');
        $base = array_values(array_filter($manufacturerRows, static fn (array $row): bool => self::normalizeCode($row['code'])['base'] === $query['base']));
        if ($base === []) return $this->result('not_found', $query, []);
        return $this->result(count($base) === 1 ? $this->matchStatus($base[0]) : 'ambiguous', $query, $base, 'unique_base');
    }

    private function result(string $status, array $query, array $matches, ?string $matchType = null): array
    {
        return ['status' => $status, 'match_type' => $matchType, 'query' => $query, 'matches' => array_values($matches)];
    }

    private function matchStatus(array $template): string
    {
        if (!$template['has_layout']) return 'unconfirmed';
        return match ($template['verification_status']) {
            'verified' => 'verified',
            'technical' => 'technical',
            default => 'unconfirmed',
        };
    }

    private function allFromConfig(): array
    {
        $source = $this->templates ?? (require BASE_PATH . '/config/label_templates.php');
        $result = [];
        foreach ($source as $template) {
            $normalized = $this->normalize(is_array($template) ? $template : []);
            if ($normalized !== null) $result[] = $normalized;
        }
        usort($result, static fn (array $a, array $b): int => strnatcasecmp($a['label'], $b['label']));
        return $result;
    }

    private function normalize(array $template): ?array
    {
        foreach (['manufacturer', 'code', 'label', 'verification_status'] as $key) if (trim((string) ($template[$key] ?? '')) === '') return null;
        $hasLayout = isset($template['geometry_id']) && trim((string) $template['geometry_id']) !== '';
        if ($hasLayout) {
            foreach (['paper_format', 'paper_width', 'paper_height', 'columns', 'rows', 'label_width', 'label_height', 'margin_x', 'margin_y', 'gap_x', 'gap_y'] as $key) if (!array_key_exists($key, $template)) return null;
            foreach (['paper_width', 'paper_height', 'label_width', 'label_height'] as $key) if (!is_numeric($template[$key]) || (float) $template[$key] <= 0) return null;
            foreach (['margin_x', 'margin_y', 'gap_x', 'gap_y'] as $key) if (!is_numeric($template[$key]) || (float) $template[$key] < 0) return null;
            foreach (['columns', 'rows'] as $key) if (!is_numeric($template[$key]) || (int) $template[$key] < 1) return null;
        }
        $code = self::normalizeCode((string) $template['code']);
        return [
            'id' => isset($template['id']) ? (int) $template['id'] : null,
            'geometry_id' => $hasLayout ? trim((string) $template['geometry_id']) : null,
            'manufacturer' => trim((string) $template['manufacturer']), 'code' => trim((string) $template['code']),
            'normalized_code' => $code['normalized'], 'compact_code' => $code['compact'], 'base_code' => $code['base'], 'variant_code' => $code['variant'],
            'aliases' => array_values(array_filter(array_map('strval', $template['aliases'] ?? []))),
            'label' => trim((string) $template['label']), 'paper_format' => $hasLayout ? trim((string) $template['paper_format']) : null,
            'source_url' => trim((string) ($template['source_url'] ?? '')) ?: null, 'source_note' => trim((string) ($template['source_note'] ?? '')) ?: null,
            'source_type' => trim((string) ($template['source_type'] ?? '')) ?: null,
            'verified_at' => trim((string) ($template['verified_at'] ?? '')) ?: null, 'verification_status' => trim((string) $template['verification_status']),
            'has_layout' => $hasLayout, 'is_active' => isset($template['is_active']) ? (bool) $template['is_active'] : true,
            'paper_width' => $hasLayout ? (float) $template['paper_width'] : null, 'paper_height' => $hasLayout ? (float) $template['paper_height'] : null,
            'columns' => $hasLayout ? (int) $template['columns'] : null, 'rows' => $hasLayout ? (int) $template['rows'] : null,
            'label_width' => $hasLayout ? (float) $template['label_width'] : null, 'label_height' => $hasLayout ? (float) $template['label_height'] : null,
            'nominal_label_height' => $hasLayout ? (float) ($template['nominal_label_height'] ?? $template['label_height']) : null,
            'margin_x' => $hasLayout ? (float) $template['margin_x'] : null, 'margin_y' => $hasLayout ? (float) $template['margin_y'] : null,
            'gap_x' => $hasLayout ? (float) $template['gap_x'] : null, 'gap_y' => $hasLayout ? (float) $template['gap_y'] : null,
        ];
    }

    private function fromDatabaseRow(array $row): array
    {
        return $this->normalize([
            'id' => $row['id'], 'geometry_id' => $row['geometry_key'], 'manufacturer' => $row['manufacturer'], 'code' => $row['original_code'],
            'label' => $row['product_name'], 'paper_format' => $row['paper_format'], 'source_url' => $row['source_url'], 'source_note' => $row['source_note'], 'source_type' => $row['source_type'],
            'verified_at' => $row['verified_at'], 'verification_status' => $row['verification_status'], 'is_active' => $row['is_active'],
            'paper_width' => $row['paper_width'], 'paper_height' => $row['paper_height'], 'columns' => $row['label_columns'], 'rows' => $row['label_rows'],
            'label_width' => $row['label_width'], 'label_height' => $row['label_height'], 'nominal_label_height' => $row['nominal_label_height'],
            'margin_x' => $row['margin_x'], 'margin_y' => $row['margin_y'], 'gap_x' => $row['gap_x'], 'gap_y' => $row['gap_y'],
        ]) ?? [];
    }

    private function mapRows(array $rows): array
    {
        return array_values(array_filter(array_map(fn (array $row): array => $this->fromDatabaseRow($row), $rows)));
    }

    private function selectSql(): string
    {
        return 'SELECT c.*, g.geometry_key, g.paper_format, g.paper_width, g.paper_height, g.label_columns, g.label_rows, g.label_width, g.label_height, g.nominal_label_height, g.margin_x, g.margin_y, g.gap_x, g.gap_y FROM label_template_catalog c LEFT JOIN label_template_geometries g ON g.id = c.geometry_id';
    }

    private function missingTable(PDOException $exception): bool
    {
        return in_array((string) $exception->getCode(), ['42S02', '42S22'], true);
    }
}
