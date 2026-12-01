<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require_once BASE_PATH . '/app/Support/functions.php';

use App\Services\AdsService;
use App\Services\ConsentService;

$settings = [
    'ads_enabled' => '1',
    'ads_test_mode' => '0',
    'ads_publisher_id' => 'ca-pub-4012135515995387',
    'ads_auto_side_rails' => '1',
    'ads_desktop_sidebar' => '1',
    'ads_desktop_slot' => '',
    'ads_desktop_slot_1' => '',
    'ads_desktop_slot_2' => '',
    'ads_desktop_slot_1_enabled' => '1',
    'ads_desktop_slot_2_enabled' => '1',
    'ads_mobile_enabled' => '0',
    'ads_mobile_slot' => '',
    'ads_mobile_top_slot' => '',
    'ads_mobile_bottom_slot' => '',
    'ads_mobile_top_enabled' => '1',
    'ads_mobile_bottom_enabled' => '1',
    'ads_cmp_status' => 'verified',
    'ads_domain_approved' => '1',
    'ads_privacy_reviewed' => '1',
];
$autoAds = [
    'testMode' => false,
    'showDesktop' => false,
    'showMobile' => false,
    'loadScript' => true,
    'publisherId' => $settings['ads_publisher_id'],
    'desktopSlots' => [],
    'mobileSlots' => [],
    'consentMode' => 'legacy',
];

assert_true(AdsService::isReady($settings), 'Auto Ads are not ready without manual slot IDs.');
assert_true(AdsService::status($settings) === 'Bereit für konfigurierte Seiten', 'Auto Ads status is not ready.');
assert_true(desktop_ads($autoAds) === '' && mobile_ad($autoAds, 'top') === '' && mobile_ad($autoAds, 'bottom') === '', 'Empty manual slot IDs rendered ad blocks.');

$_SERVER['REQUEST_URI'] = '/';
$consent = ConsentService::context($autoAds, 'home');
assert_true($consent['advertising']['enabled'] === true, 'Consent configuration disabled ready Auto Ads.');
assert_true($consent['advertising']['googleCmpActive'] === false, 'Google CMP must remain disabled without explicit rollout flags.');
assert_true($consent['advertising']['scriptUrl'] === 'https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-4012135515995387', 'Auto Ads client query is incorrect.');

$frontController = file_get_contents(BASE_PATH . '/public/index.php');
$csp = file_get_contents(BASE_PATH . '/app/Support/ContentSecurityPolicy.php');
$layout = file_get_contents(BASE_PATH . '/app/Views/layout.php');
assert_true(!str_contains($frontController, 'Content-Security-Policy:'), 'Front controller still defines a competing CSP.');
assert_true(str_contains($csp, "'strict-dynamic'") && str_contains($csp, '\'nonce-{$nonce}\''), 'Strict nonce CSP is missing.');
assert_true(str_contains($csp, 'Content-Security-Policy-Report-Only') && str_contains($csp, "Env::get('CSP_STRICT_MODE', 'report-only')"), 'CSP report-only rollout is missing.');
assert_true(str_contains($csp, 'https://fundingchoicesmessages.google.com'), 'CSP blocks Google Privacy & Messaging.');
assert_true(str_contains($csp, 'https://lh3.googleusercontent.com'), 'CSP blocks the logo configured for the Google consent message.');
assert_true(str_contains($layout, '/assets/js/consent.js?v=13'), 'Layout does not use the central Google CMP consent loader version.');
assert_true(!str_contains($layout, "mobile_ad(\$ads, 'top')"), 'Layout still renders a top advertising band.');
assert_true(str_contains($layout, 'data-consent-google') && str_contains($layout, 'id="consent-google-status"'), 'CMP controls or failure status are missing from the consent UI.');
assert_true(str_contains($layout, 'href="/?google-consent=open" data-consent-google'), 'The Google consent link has no working navigation fallback.');
assert_true(str_contains($layout, "if (!\$consent['advertising']['googleCmpActive'])") && !str_contains($layout, '>Google-Werbeeinwilligung</a>'), 'The legacy and Google consent interfaces can still appear together.');
$consentScript = file_get_contents(BASE_PATH . '/public/assets/js/consent.js');
assert_true(str_contains($consentScript, "searchParams.get('google-consent') === 'open'") && str_contains($consentScript, 'activateGoogleCmp();'), 'The consent controller does not reopen Google consent after fallback navigation.');
assert_true(str_contains($consentScript, 'if (googleCmpActive) loadAdvertising();') && str_contains($consentScript, 'publisherConsents[8]') && str_contains($consentScript, 'publisherConsents[7]'), 'The central Google CMP does not own analytics and affiliate purposes.');
$viewIterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(BASE_PATH . '/app/Views', FilesystemIterator::SKIP_DOTS));
foreach ($viewIterator as $viewFile) {
    if ($viewFile->getExtension() !== 'php') continue;
    $source = file_get_contents($viewFile->getPathname());
    assert_true(!preg_match('/<script(?![^>]*\bnonce=)/i', (string) $source), 'Script without CSP nonce in ' . $viewFile->getPathname());
}
$styles = file_get_contents(BASE_PATH . '/public/assets/css/app.css');
assert_true(str_contains($styles, '.consent-option>.button{flex:0 0 auto}') && str_contains($styles, '.consent-option>.button{flex:1 1 100%}'), 'Responsive CMP action spacing is missing.');

$_ENV['CSP_STRICT_MODE'] = 'enforce';
$_ENV['GOOGLE_CMP_ENABLED'] = 'true';
$legacyConsent = ConsentService::context($autoAds, 'home');
assert_true($legacyConsent['advertising']['googleCmpActive'] === false, 'The admin-selected legacy banner did not keep Google CMP disabled.');
$googleAds = $autoAds;
$googleAds['consentMode'] = 'google';
$cmpConsent = ConsentService::context($googleAds, 'home');
assert_true($cmpConsent['advertising']['googleCmpActive'] === true, 'Google CMP cannot be enabled with the complete rollout flags.');
unset($_ENV['CSP_STRICT_MODE'], $_ENV['GOOGLE_CMP_ENABLED']);

$manualMobile = $autoAds;
$manualMobile['showMobile'] = true;
$manualMobile['mobileSlots'] = ['top' => '1234567890', 'bottom' => '1234567891'];
assert_true(mobile_ad($manualMobile, 'top') === '', 'A legacy top mobile slot can still render.');
assert_true(str_contains(mobile_ad($manualMobile, 'bottom'), 'mobile-ad-band--bottom'), 'The allowed bottom mobile slot does not render.');

$adminView = file_get_contents(BASE_PATH . '/app/Views/admin/monetization.php');
$adminController = file_get_contents(BASE_PATH . '/app/Controllers/MonetizationController.php');
assert_true(!str_contains($adminView, 'ads_mobile_top_slot') && !str_contains($adminView, 'ads_mobile_top_enabled'), 'Admin UI still exposes the forbidden top mobile slot.');
assert_true(str_contains($adminView, 'class="admin-settings-form form-stack"'), 'Admin advertising form does not use the shared stacked-form spacing.');
assert_true(str_contains($adminView, 'class="button-row admin-settings-submit"'), 'Admin advertising actions do not use the shared button-row spacing.');
assert_true(!str_contains($adminController, "\$_POST['ads_mobile_top_slot']") && !str_contains($adminController, "\$_POST['ads_mobile_top_enabled']"), 'Controller still accepts the forbidden top mobile slot.');
assert_true(str_contains($adminController, "'ads_mobile_top_slot' => ''") && str_contains($adminController, "'ads_mobile_top_enabled' => '0'"), 'Controller does not clear legacy top mobile settings.');

echo "PASS AdSense configuration regression\n";
