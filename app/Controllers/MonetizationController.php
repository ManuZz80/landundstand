<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\AdsService;
use App\Support\Auth;
use App\Support\Csrf;
use App\Support\Database;
use App\Support\View;

final class MonetizationController
{
    public function edit(): void
    {
        Auth::requireAdmin();
        $settings = AdsService::settings(true);
        View::render('admin/monetization', ['settings' => $settings, 'status' => AdsService::status($settings), 'saved' => isset($_GET['saved'])], 'Monetarisierung / Werbung');
    }

    public function update(): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null)) { http_response_code(419); return; }
        $publisher = trim((string) ($_POST['ads_publisher_id'] ?? ''));
        $desktopSlot1 = trim((string) ($_POST['ads_desktop_slot_1'] ?? ''));
        $desktopSlot2 = trim((string) ($_POST['ads_desktop_slot_2'] ?? ''));
        $mobileBottomSlot = trim((string) ($_POST['ads_mobile_bottom_slot'] ?? ''));
        $privacyUrl = trim((string) ($_POST['ads_cmp_privacy_url'] ?? ''));
        $consentMode = in_array((string) ($_POST['ads_consent_mode'] ?? ''), ['legacy', 'google'], true)
            ? (string) $_POST['ads_consent_mode']
            : 'legacy';
        if (($publisher !== '' && !AdsService::validPublisher($publisher)) || ($desktopSlot1 !== '' && !AdsService::validSlot($desktopSlot1)) || ($desktopSlot2 !== '' && !AdsService::validSlot($desktopSlot2)) || ($mobileBottomSlot !== '' && !AdsService::validSlot($mobileBottomSlot)) || ($privacyUrl !== '' && AdsService::validPrivacyUrl($privacyUrl) === '')) {
            http_response_code(422);
            $settings = array_merge(AdsService::settings(true), $_POST);
            View::render('admin/monetization', ['settings' => $settings, 'status' => 'Ungültige Publisher-, Anzeigenblock- oder CMP-URL-Angabe', 'saved' => false], 'Monetarisierung / Werbung');
            return;
        }
        $values = [
            'ads_enabled' => isset($_POST['ads_enabled']) ? '1' : '0',
            'ads_publisher_id' => $publisher,
            'ads_desktop_slot' => $desktopSlot1,
            'ads_desktop_slot_1' => $desktopSlot1,
            'ads_desktop_slot_2' => $desktopSlot2,
            'ads_desktop_slot_1_enabled' => isset($_POST['ads_desktop_slot_1_enabled']) ? '1' : '0',
            'ads_desktop_slot_2_enabled' => isset($_POST['ads_desktop_slot_2_enabled']) ? '1' : '0',
            'ads_mobile_slot' => '',
            'ads_mobile_top_slot' => '',
            'ads_mobile_bottom_slot' => $mobileBottomSlot,
            'ads_desktop_sidebar' => isset($_POST['ads_desktop_sidebar']) ? '1' : '0',
            'ads_mobile_enabled' => isset($_POST['ads_mobile_enabled']) ? '1' : '0',
            'ads_mobile_top_enabled' => '0',
            'ads_mobile_bottom_enabled' => isset($_POST['ads_mobile_bottom_enabled']) ? '1' : '0',
            'ads_auto_side_rails' => isset($_POST['ads_auto_side_rails']) ? '1' : '0',
            'ads_allow_home' => isset($_POST['ads_allow_home']) ? '1' : '0',
            'ads_allow_detail' => isset($_POST['ads_allow_detail']) ? '1' : '0',
            'ads_allow_editorial' => isset($_POST['ads_allow_editorial']) ? '1' : '0',
            'ads_cmp_status' => ($_POST['ads_cmp_status'] ?? '') === 'verified' ? 'verified' : 'not_configured',
            'ads_cmp_privacy_url' => $privacyUrl,
            'ads_domain_approved' => isset($_POST['ads_domain_approved']) ? '1' : '0',
            'ads_privacy_reviewed' => isset($_POST['ads_privacy_reviewed']) ? '1' : '0',
            'ads_test_mode' => isset($_POST['ads_test_mode']) ? '1' : '0',
            'ads_consent_mode' => $consentMode,
        ];
        $pdo = Database::connection();
        $stmt = $pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
        $pdo->beginTransaction();
        try { foreach ($values as $key => $value) $stmt->execute([$key, $value]); $pdo->commit(); }
        catch (\Throwable $exception) { $pdo->rollBack(); throw $exception; }
        AdsService::clearCache();
        header('Location: /admin/system/monetarisierung?saved=1', true, 303);
    }
}

