<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Env;

final class ConsentService
{
    public const COOKIE_NAME = 'landstand_consent';
    public const VERSION = 6;
    public const MAX_AGE_DAYS = 180;
    public const GA4_MEASUREMENT_ID = 'G-V62PBV33S3';

    public static function context(array $ads, string $template = ''): array
    {
        $matomo = self::matomo();
        $path = rawurldecode(parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
        $sensitive = str_starts_with($template, 'operator/')
            || str_starts_with($template, 'admin/')
            || (bool) preg_match('#^/(betreiber/|admin(?:/|$)|folgen/(?:bestaetigen|abmelden|one-click-abmelden)/|stand/[a-z0-9-]+/verwalten(?:/|$))#', $path);
        if ($sensitive) $matomo['enabled'] = false;
        $matomo['campaigns'] = array_values(require BASE_PATH . '/config/qr_shortlinks.php');
        $adsEnabled = (bool) ($ads['loadScript'] ?? false);
        $affiliateEnabled = $template === 'materials';
        $googleAnalyticsEnabled = !$sensitive;
        $googleCmpActive = (($ads['consentMode'] ?? 'legacy') === 'google')
            && $adsEnabled
            && Env::get('CSP_STRICT_MODE', 'report-only') === 'enforce'
            && filter_var(Env::get('GOOGLE_CMP_ENABLED', 'false'), FILTER_VALIDATE_BOOL);

        return [
            'cookieName' => self::COOKIE_NAME,
            'version' => self::VERSION,
            'maxAgeDays' => self::MAX_AGE_DAYS,
            'statisticsEnabled' => (bool) $matomo['enabled'] || $googleAnalyticsEnabled,
            'analytics' => $matomo,
            'googleAnalytics' => [
                'enabled' => $googleAnalyticsEnabled,
                'measurementId' => self::GA4_MEASUREMENT_ID,
                'pageEvent' => $googleAnalyticsEnabled && $template === 'stand-detail' ? 'stand_view' : '',
            ],
            'advertising' => [
                'enabled' => $adsEnabled || $affiliateEnabled,
                'adsenseEnabled' => $adsEnabled,
                'googleCmpActive' => $googleCmpActive,
                'affiliateEnabled' => $affiliateEnabled,
                'publisherId' => $adsEnabled ? (string) ($ads['publisherId'] ?? '') : '',
                'scriptUrl' => $adsEnabled
                    ? 'https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=' . rawurlencode((string) ($ads['publisherId'] ?? ''))
                    : '',
                'certifiedCmpRequired' => true,
            ],
        ];
    }

    public static function advertisingConsentGranted(): bool
    {
        $ads = AdsService::context('materials');
        $googleCmpActive = (($ads['consentMode'] ?? 'legacy') === 'google')
            && (bool) ($ads['loadScript'] ?? false)
            && Env::get('CSP_STRICT_MODE', 'report-only') === 'enforce'
            && filter_var(Env::get('GOOGLE_CMP_ENABLED', 'false'), FILTER_VALIDATE_BOOL);
        if ($googleCmpActive) return false;
        $raw = rawurldecode((string) ($_COOKIE[self::COOKIE_NAME] ?? ''));
        if ($raw === '') return false;
        $parts = explode('|', $raw);
        return ($parts[0] ?? '') === 'v' . self::VERSION && in_array('affiliate=1', $parts, true);
    }

    public static function matomo(): array
    {
        $enabled = filter_var(Env::get('MATOMO_ENABLED', 'false'), FILTER_VALIDATE_BOOL);
        $baseUrl = rtrim(trim((string) (Env::get('MATOMO_URL', '') ?? '')), '/') . '/';
        $siteId = trim((string) (Env::get('MATOMO_SITE_ID', '') ?? ''));
        $validUrl = filter_var($baseUrl, FILTER_VALIDATE_URL)
            && str_starts_with($baseUrl, 'https://')
            && !str_contains($baseUrl, '@');
        $validSite = (bool) preg_match('/^[1-9]\d{0,9}$/', $siteId);
        $ready = $enabled && $validUrl && $validSite;

        return [
            'enabled' => $ready,
            'url' => $ready ? $baseUrl : '',
            'siteId' => $ready ? $siteId : '',
        ];
    }
}
