<?php

declare(strict_types=1);

namespace App\Support;

final class Config
{
    private const PRINT_AFFILIATE_URL = 'https://t.adcell.com/p/click?promoId=124931&slotId=161945&param0=https%3A%2F%2Fwww.aufkleberdealer.de%2FAufkleber-drucken-lassen';
    private const PRINT_DIRECT_URL = 'https://www.aufkleberdealer.de/Aufkleber-drucken-lassen';

    private static ?array $branding = null;

    public static function branding(): array
    {
        if (self::$branding === null) {
            $defaults = require BASE_PATH . '/config/branding.php';
            $defaults['name'] = Env::get('APP_NAME', $defaults['name']) ?? $defaults['name'];
            $defaults['short_name'] = Env::get('APP_SHORT_NAME', $defaults['short_name']) ?? $defaults['short_name'];
            $defaults['claim'] = Env::get('APP_CLAIM', $defaults['claim']) ?? $defaults['claim'];
            $defaults['tagline'] = Env::get('APP_TAGLINE', $defaults['tagline']) ?? $defaults['tagline'];
            $defaults['contact_email'] = Env::get('CONTACT_EMAIL', $defaults['contact_email']) ?? $defaults['contact_email'];
            foreach (['primary' => 'BRAND_PRIMARY', 'primary_dark' => 'BRAND_PRIMARY_DARK', 'meadow' => 'BRAND_MEADOW', 'yellow' => 'BRAND_YELLOW', 'accent' => 'BRAND_ACCENT', 'surface' => 'BRAND_SURFACE'] as $key => $env) {
                $value = Env::get($env, $defaults['colors'][$key]) ?? $defaults['colors'][$key];
                if (preg_match('/^#[0-9a-fA-F]{6}$/', $value)) $defaults['colors'][$key] = $value;
            }
            self::$branding = $defaults;
        }
        return self::$branding;
    }

    public static function appName(): string
    {
        return self::branding()['name'];
    }

    public static function publicUrl(): string
    {
        if ((Env::get('APP_ENV', 'production') ?? 'production') !== 'production') {
            return rtrim(Env::get('APP_URL', 'http://localhost:8085') ?? '', '/');
        }
        $fallback = 'https://www.landundstand.de';
        $url = rtrim(Env::get('PUBLIC_URL', $fallback) ?? '', '/');
        $parts = parse_url($url);
        if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || strtolower((string) ($parts['host'] ?? '')) !== 'www.landundstand.de') {
            return $fallback;
        }
        return $url;
    }

    public static function mapStyle(): string
    {
        return 'https://tiles.openfreemap.org/styles/liberty';
    }

    public static function printAffiliateUrl(): string
    {
        return self::PRINT_AFFILIATE_URL;
    }

    public static function printDirectUrl(): string
    {
        return self::PRINT_DIRECT_URL;
    }

    public static function qrCampaignBaseUrl(): string
    {
        $fallback = 'https://www.landundstand.de';
        $url = rtrim(Env::get('PUBLIC_URL', $fallback) ?? '', '/');
        $parts = parse_url($url);
        if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || strtolower((string) ($parts['host'] ?? '')) !== 'www.landundstand.de') {
            return $fallback;
        }
        return $url;
    }
}

