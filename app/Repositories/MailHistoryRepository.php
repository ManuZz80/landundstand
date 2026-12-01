<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Services\MailHistoryService;

final class MailHistoryRepository
{
    public const SORTS = ['created_at' => 'Datum', 'category' => 'Kategorie', 'reason' => 'Versandgrund', 'subject' => 'Betreff', 'recipient' => 'Empfänger', 'status' => 'Status', 'source' => 'Versandquelle'];

    public static function filters(array $input): array
    {
        $filters = [];
        foreach (['from', 'until', 'category', 'status', 'recipient', 'reason', 'trigger_type', 'q', 'campaign_id', 'sort', 'direction'] as $key) $filters[$key] = is_scalar($input[$key] ?? '') ? mb_substr(trim((string) ($input[$key] ?? '')), 0, 255) : '';
        foreach (['from', 'until'] as $key) {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $filters[$key]);
            if (!$date || $date->format('Y-m-d') !== $filters[$key]) $filters[$key] = '';
        }
        $filters['sort'] = isset(self::SORTS[$filters['sort']]) ? $filters['sort'] : 'created_at';
        $filters['direction'] = $filters['direction'] === 'asc' ? 'asc' : 'desc';
        $filters['page'] = max(1, min(1000000, (int) ($input['page'] ?? 1)));
        return $filters;
    }

    private function where(array $filters): array
    {
        $where = ['1 = 1']; $params = [];
        if ($filters['from'] !== '') { $where[] = 'created_at >= ?'; $params[] = $filters['from'] . ' 00:00:00'; }
        if ($filters['until'] !== '') { $where[] = 'created_at < ?'; $params[] = (new \DateTimeImmutable($filters['until']))->modify('+1 day')->format('Y-m-d'); }
        foreach (['category', 'status', 'trigger_type', 'campaign_id'] as $key) if ($filters[$key] !== '') { $where[] = $key . ' = ?'; $params[] = $filters[$key]; }
        foreach (['recipient', 'reason'] as $key) if ($filters[$key] !== '') { $where[] = $key . " LIKE ? ESCAPE '!'"; $params[] = self::like($filters[$key]); }
        if ($filters['q'] !== '') { $where[] = "(subject LIKE ? ESCAPE '!' OR recipient LIKE ? ESCAPE '!' OR reason LIKE ? ESCAPE '!')"; array_push($params, ...array_fill(0, 3, self::like($filters['q']))); }
        return [implode(' AND ', $where), $params];
    }

    private static function like(string $value): string { return '%' . strtr($value, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%'; }

    public function summary(array $filters): array
    {
        [$where, $params] = $this->where($filters);
        $stmt = MailHistoryService::database()->prepare("SELECT COUNT(*) AS total, COALESCE(SUM(status IN ('accepted','delayed','delivered')),0) AS accepted, COALESCE(SUM(status IN ('failed','rejected','bounced','complained')),0) AS failed, COALESCE(SUM(status IN ('queued','scheduled','processing','retry')),0) AS pending FROM email_history WHERE {$where}");
        $stmt->execute($params);
        return $stmt->fetch();
    }

    public function rows(array $filters, int $limit = 50, ?int $offset = null): array
    {
        [$where, $params] = $this->where($filters);
        $sort = isset(self::SORTS[$filters['sort']]) ? $filters['sort'] : 'created_at';
        $direction = $filters['direction'] === 'asc' ? 'ASC' : 'DESC';
        $limit = max(1, min(1000, $limit));
        $offset = max(0, $offset ?? (($filters['page'] - 1) * $limit));
        $stmt = MailHistoryService::database()->prepare("SELECT * FROM email_history WHERE {$where} ORDER BY {$sort} {$direction}, id {$direction} LIMIT {$limit} OFFSET {$offset}");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function detail(int $id): ?array
    {
        $pdo = MailHistoryService::database();
        $stmt = $pdo->prepare('SELECT * FROM email_history WHERE id = ?'); $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) return null;
        foreach (['attempts', 'events'] as $type) {
            $stmt = $pdo->prepare('SELECT * FROM email_history_' . $type . ' WHERE history_id = ? ORDER BY id'); $stmt->execute([$id]);
            $row[$type . '_list'] = $stmt->fetchAll();
        }
        return $row;
    }

    public function campaigns(array $filters): array
    {
        [$where, $params] = $this->where($filters);
        $stmt = MailHistoryService::database()->prepare("SELECT campaign_id, MAX(subject) AS subject, COUNT(*) AS total, SUM(status IN ('accepted','delayed','delivered')) AS accepted, SUM(status IN ('failed','rejected','bounced','complained')) AS failed, SUM(status IN ('queued','scheduled','processing','retry')) AS pending FROM email_history WHERE campaign_id IS NOT NULL AND {$where} GROUP BY campaign_id ORDER BY campaign_id DESC LIMIT 50");
        $stmt->execute($params); return $stmt->fetchAll();
    }

    public static function csvCell(string $value): string
    {
        return preg_match('/^[\s\x00-\x1f]*[=+@-]/u', $value) || preg_match('/^[\t\r\n]/', $value) ? "'" . $value : $value;
    }
}
