<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Database;

final class StandNameService
{
    public static function generate(array $categoryNames, string $locality): string
    {
        $names = array_values(array_unique(array_filter(array_map('trim', $categoryNames))));
        $offer = match (count($names)) {
            0 => 'Verkaufsstand',
            1 => $names[0],
            2 => $names[0] . ' & ' . $names[1],
            default => $names[0] . ', ' . $names[1] . ' & mehr',
        };
        return trim($locality) === '' ? $offer : $offer . ' in ' . trim($locality);
    }

    public static function mentionsEggs(string $value): bool
    {
        return (bool) preg_match('/\b(eier[\p{L}-]*|hühnerei[\p{L}-]*|frische\s+eier[\p{L}-]*)/iu', $value);
    }

    public static function refresh(int $standId): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare("SELECT s.locality, s.custom_name, GROUP_CONCAT(c.name ORDER BY c.sort_order SEPARATOR '||') AS category_names, SUM(c.slug = 'eier' AND sc.publication_status = 'approved') AS eggs_approved FROM stands s LEFT JOIN stand_categories sc ON sc.stand_id = s.id AND sc.publication_status = 'approved' LEFT JOIN categories c ON c.id = sc.category_id AND c.is_active = 1 WHERE s.id = ? GROUP BY s.id");
        $stmt->execute([$standId]);
        $stand = $stmt->fetch();
        if (!$stand) return;
        $categories = $stand['category_names'] ? explode('||', $stand['category_names']) : [];
        $auto = self::generate($categories, (string) $stand['locality']);
        $custom = trim((string) ($stand['custom_name'] ?? ''));
        $customSafe = $custom !== '' && (!self::mentionsEggs($custom) || (int) $stand['eggs_approved'] > 0);
        $pdo->prepare('UPDATE stands SET auto_name = ?, name = ?, name_source = ? WHERE id = ?')->execute([$auto, $customSafe ? $custom : $auto, $customSafe ? 'custom' : 'automatic', $standId]);
        StandSlugService::refresh($standId);
    }
}
