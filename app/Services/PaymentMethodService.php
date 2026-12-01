<?php

declare(strict_types=1);

namespace App\Services;

final class PaymentMethodService
{
    public static function normalizePayPalMe(string $input): array
    {
        $value = trim($input);
        if ($value === '') {
            throw new \DomainException('Bitte gib deinen PayPal-Namen oder deinen PayPal.Me-Link ein.');
        }

        $candidate = ltrim($value, '@');
        if (!str_contains($candidate, '://') && preg_match('#^(?:www\.)?paypal\.me/#i', $candidate)) {
            $candidate = 'https://' . $candidate;
        }

        if (str_contains($candidate, '://')) {
            $parts = parse_url($candidate);
            $host = strtolower((string) ($parts['host'] ?? ''));
            if (!in_array($host, ['paypal.me', 'www.paypal.me'], true)) {
                throw new \DomainException('Bitte verwende ausschließlich deinen PayPal.Me-Link.');
            }
            $candidate = trim((string) ($parts['path'] ?? ''), '/');
        }

        if (!preg_match('/^[A-Za-z0-9._-]{1,80}$/', $candidate)) {
            throw new \DomainException('Der PayPal-Name ist ungültig. Bitte kopiere deinen vollständigen PayPal.Me-Link aus PayPal.');
        }

        return [
            'handle' => $candidate,
            'url' => 'https://paypal.me/' . rawurlencode($candidate),
        ];
    }

    public static function payPalHandle(?string $url): string
    {
        if (!$url) return '';
        $path = trim((string) (parse_url($url, PHP_URL_PATH) ?? ''), '/');
        return $path === '' ? '' : rawurldecode($path);
    }

    public static function updatedPayPalUrl(?string $currentUrl, string $input): ?string
    {
        return trim($input) === '' ? ($currentUrl ?: null) : self::normalizePayPalMe($input)['url'];
    }
}
