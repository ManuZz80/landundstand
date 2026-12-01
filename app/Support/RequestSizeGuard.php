<?php

declare(strict_types=1);

namespace App\Support;

final class RequestSizeGuard
{
    public static function exceeded(): bool
    {
        $contentLength = filter_var($_SERVER['CONTENT_LENGTH'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($contentLength === false || $contentLength === null) return false;
        $limit = self::bytes((string) ini_get('post_max_size'));
        return $limit > 0 && $contentLength > $limit;
    }

    public static function bytes(string $value): int
    {
        $value = trim($value);
        if ($value === '') return 0;
        $unit = strtolower(substr($value, -1));
        $number = (float) $value;
        return match ($unit) {
            'g' => (int) round($number * 1024 * 1024 * 1024),
            'm' => (int) round($number * 1024 * 1024),
            'k' => (int) round($number * 1024),
            default => (int) round($number),
        };
    }
}
