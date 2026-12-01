<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Database;
use PDO;

final class StandSlugService
{
    public static function unique(string $name, string $postalCode, ?int $excludeStandId = null): string
    {
        $base = self::slugify($name) . '-' . preg_replace('/\D/', '', $postalCode);
        $base = trim(substr($base, 0, 175), '-');
        $candidate = $base;
        $number = 2;
        $pdo = Database::connection();
        while (self::exists($pdo, $candidate, $excludeStandId)) {
            $candidate = substr($base, 0, 185) . '-' . $number;
            $number++;
        }
        return $candidate;
    }

    public static function refresh(int $standId): string
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT slug, name, postal_code FROM stands WHERE id = ? LIMIT 1');
        $stmt->execute([$standId]);
        $stand = $stmt->fetch();
        if (!$stand) throw new \RuntimeException('Stand für URL-Aktualisierung nicht gefunden.');

        $newSlug = self::unique((string) $stand['name'], (string) $stand['postal_code'], $standId);
        $oldSlug = (string) $stand['slug'];
        if ($newSlug === $oldSlug) return $newSlug;

        $alias = $pdo->prepare('INSERT IGNORE INTO stand_slug_aliases (stand_id, slug) VALUES (?, ?)');
        $alias->execute([$standId, $oldSlug]);
        $update = $pdo->prepare('UPDATE stands SET slug = ? WHERE id = ?');
        $update->execute([$newSlug, $standId]);
        return $newSlug;
    }

    public static function slugify(string $value): string
    {
        // Keep German stand URLs consistent across iconv implementations.
        $value = strtr($value, ['Ä' => 'A', 'Ö' => 'O', 'Ü' => 'U', 'ä' => 'a', 'ö' => 'o', 'ü' => 'u']);
        $value = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) ?: $value;
        $value = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $value) ?? 'stand');
        return trim(substr($value, 0, 140), '-') ?: 'stand';
    }

    private static function exists(PDO $pdo, string $slug, ?int $excludeStandId): bool
    {
        $sql = 'SELECT (EXISTS(SELECT 1 FROM stands WHERE slug = ?' . ($excludeStandId ? ' AND id <> ?' : '') . ') OR EXISTS(SELECT 1 FROM stand_slug_aliases WHERE slug = ?' . ($excludeStandId ? ' AND stand_id <> ?' : '') . '))';
        $params = [$slug];
        if ($excludeStandId) $params[] = $excludeStandId;
        $params[] = $slug;
        if ($excludeStandId) $params[] = $excludeStandId;
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return (bool) $stmt->fetchColumn();
    }
}
