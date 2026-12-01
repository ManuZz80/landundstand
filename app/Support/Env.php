<?php

declare(strict_types=1);

namespace App\Support;

final class Env
{
    private static array $values = [];

    public static function load(string $path): void
    {
        if (!is_file($path)) {
            return;
        }
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = explode('=', $line, 2);
            $value = trim($value);
            if (strlen($value) >= 2 && $value[0] === '"' && $value[-1] === '"') {
                $value = substr($value, 1, -1);
            }
            self::$values[trim($key)] = $value;
        }
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        $serverValue = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
        if ($serverValue !== false && $serverValue !== null && $serverValue !== '') {
            return (string) $serverValue;
        }
        if (isset(self::$values[$key]) && self::$values[$key] !== '') {
            return self::$values[$key];
        }
        $secretFile = '/run/secrets/' . strtolower($key);
        if (is_file($secretFile)) {
            $value = trim(file_get_contents($secretFile));
            if ($value !== '') {
                return $value;
            }
        }
        return self::$values[$key] ?? $default;
    }
}

