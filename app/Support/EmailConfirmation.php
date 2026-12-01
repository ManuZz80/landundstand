<?php

declare(strict_types=1);

namespace App\Support;

final class EmailConfirmation
{
    public static function normalize(mixed $value): string
    {
        return mb_strtolower(trim((string) $value));
    }

    public static function matches(array $input, string $emailField, string $confirmationField, bool $required = true): bool
    {
        $email = self::normalize($input[$emailField] ?? '');
        $confirmation = self::normalize($input[$confirmationField] ?? '');

        if (!$required && $email === '' && $confirmation === '') {
            return true;
        }

        return $email !== '' && hash_equals($email, $confirmation);
    }
}
