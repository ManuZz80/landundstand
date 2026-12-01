<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Database;

final class AdsService
{
    private const DEFAULTS = [
        'ads_enabled' => '0', 'ads_publisher_id' => '', 'ads_desktop_slot' => '', 'ads_desktop_slot_1' => '', 'ads_desktop_slot_2' => '', 'ads_mobile_slot' => '', 'ads_mobile_top_slot' => '', 'ads_mobile_bottom_slot' => '',
        'ads_desktop_slot_1_enabled' => '1', 'ads_desktop_slot_2_enabled' => '1',
        'ads_desktop_sidebar' => '1', 'ads_mobile_enabled' => '0', 'ads_mobile_top_enabled' => '0', 'ads_mobile_bottom_enabled' => '1', 'ads_auto_side_rails' => '0',
        'ads_allow_home' => '1', 'ads_allow_detail' => '1', 'ads_allow_editorial' => '1',
        'ads_cmp_status' => 'not_configured', 'ads_cmp_privacy_url' => '', 'ads_domain_approved' => '0',
        'ads_privacy_reviewed' => '0', 'ads_test_mode' => '1', 'ads_consent_mode' => 'legacy',
    ];

    private static ?array $cached = null;

    public static function settings(bool $fresh = false): array
    {
        if (self::$cached !== null && !$fresh) return self::$cached;
        $settings = self::DEFAULTS;
        try {
            $keys = array_keys(self::DEFAULTS);
            $placeholders = implode(',', array_fill(0, count($keys), '?'));
            $stmt = Database::connection()->prepare("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ({$placeholders})");
            $stmt->execute($keys);
            foreach ($stmt->fetchAll() as $row) $settings[$row['setting_key']] = (string) $row['setting_value'];
        } catch (\Throwable) {
            $settings = self::DEFAULTS;
        }
        return self::$cached = $settings;
    }

    public static function context(string $template): array
    {
        $settings = self::settings();
        $pageType = match ($template) {
            'home' => 'home',
            'stand-detail' => 'detail',
            'providers', 'materials' => 'editorial',
            default => 'blocked',
        };
        $allowed = $pageType !== 'blocked' && self::on($settings['ads_allow_' . $pageType] ?? '0');
        $enabled = self::on($settings['ads_enabled']) && $allowed;
        $testMode = $enabled && self::on($settings['ads_test_mode']);
        $ready = $enabled && !$testMode && self::isReady($settings);
        $autoRails = $ready && self::on($settings['ads_auto_side_rails']);
        $desktopSlots = [];
        foreach ([1, 2] as $number) {
            $slot = $settings['ads_desktop_slot_' . $number] ?: ($number === 1 ? $settings['ads_desktop_slot'] : '');
            if (self::on($settings['ads_desktop_slot_' . $number . '_enabled']) && ($testMode || self::validSlot($slot))) $desktopSlots[] = $slot;
        }
        $mobileSlots = [];
        foreach (['bottom'] as $position) {
            $slot = $settings['ads_mobile_' . $position . '_slot'];
            if (self::on($settings['ads_mobile_' . $position . '_enabled']) && ($testMode || self::validSlot($slot))) $mobileSlots[$position] = $slot;
        }
        return [
            'pageType' => $pageType,
            'testMode' => $testMode,
            'ready' => $ready,
            'showDesktop' => ($testMode || $ready) && !$autoRails && self::on($settings['ads_desktop_sidebar']) && $desktopSlots !== [],
            'showMobile' => ($testMode || $ready) && self::on($settings['ads_mobile_enabled']) && $mobileSlots !== [],
            'loadScript' => $ready && ($autoRails || self::on($settings['ads_desktop_sidebar']) || self::on($settings['ads_mobile_enabled'])),
            'autoRails' => $autoRails,
            'publisherId' => $settings['ads_publisher_id'],
            'desktopSlots' => $desktopSlots,
            'mobileSlots' => $mobileSlots,
            'privacyUrl' => self::validPrivacyUrl($settings['ads_cmp_privacy_url']),
            'consentMode' => in_array($settings['ads_consent_mode'], ['legacy', 'google'], true) ? $settings['ads_consent_mode'] : 'legacy',
            'status' => self::status($settings),
        ];
    }

    public static function status(array $settings): string
    {
        if (!self::on($settings['ads_enabled'])) return 'Deaktiviert';
        if (self::on($settings['ads_test_mode'])) return 'Testmodus – keine externen Anzeigenanfragen';
        if (!self::validPublisher($settings['ads_publisher_id'])) return 'Unvollständig – Publisher-ID fehlt oder ist ungültig';
        if (!self::hasReadyPlacement($settings)) return 'Unvollständig – kein aktiver Anzeigenplatz ist vollständig konfiguriert';
        if ($settings['ads_cmp_status'] !== 'verified') return 'Gesperrt – zertifizierte CMP nicht bestätigt';
        if (!self::on($settings['ads_domain_approved'])) return 'Gesperrt – Domainfreischaltung nicht bestätigt';
        if (!self::on($settings['ads_privacy_reviewed'])) return 'Gesperrt – Datenschutzprüfung nicht bestätigt';
        return 'Bereit für konfigurierte Seiten';
    }

    public static function isReady(array $settings): bool
    {
        return self::validPublisher($settings['ads_publisher_id'])
            && self::hasReadyPlacement($settings)
            && $settings['ads_cmp_status'] === 'verified'
            && self::on($settings['ads_domain_approved'])
            && self::on($settings['ads_privacy_reviewed']);
    }

    public static function validPublisher(string $value): bool { return (bool) preg_match('/^ca-pub-\d{16}$/', $value); }
    public static function validSlot(string $value): bool { return (bool) preg_match('/^\d{6,20}$/', $value); }
    public static function validPrivacyUrl(string $value): string
    {
        if ($value === '') return '';
        if (str_starts_with($value, '/') && !str_starts_with($value, '//')) return $value;
        return filter_var($value, FILTER_VALIDATE_URL) && str_starts_with($value, 'https://') ? $value : '';
    }
    public static function on(string $value): bool { return $value === '1'; }
    public static function clearCache(): void { self::$cached = null; }

    private static function hasReadyPlacement(array $settings): bool
    {
        if (self::on($settings['ads_auto_side_rails'])) return true;
        if (self::on($settings['ads_desktop_sidebar'])) {
            foreach ([1, 2] as $number) {
                $slot = $settings['ads_desktop_slot_' . $number] ?: ($number === 1 ? $settings['ads_desktop_slot'] : '');
                if (self::on($settings['ads_desktop_slot_' . $number . '_enabled']) && self::validSlot($slot)) return true;
            }
        }
        if (self::on($settings['ads_mobile_enabled'])) {
            foreach (['bottom'] as $position) {
                $slot = $settings['ads_mobile_' . $position . '_slot'];
                if (self::on($settings['ads_mobile_' . $position . '_enabled']) && self::validSlot($slot)) return true;
            }
        }
        return false;
    }
}

