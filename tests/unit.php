<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require_once BASE_PATH . '/app/Support/functions.php';

use App\Services\GeoService;
use App\Services\EmailTemplate;
use App\Services\AdminDecisionReasonService;
use App\Services\TurnstileService;
use App\Services\ConsentService;
use App\Services\StandSlugService;
use App\Services\NavigationService;
use App\Services\PaymentMethodService;
use App\Services\SesDeliveryTestService;
use App\Support\Csrf;
use App\Support\Config;
use App\Support\DiscoveryHeaders;

$tests = [];
$tests['SES delivery test validates one address for each intended provider'] = static function (): void {
    $valid = SesDeliveryTestService::validateRecipients([
        'outlook' => 'Test.User@outlook.com',
        'gmail' => 'test.user@gmail.com',
        'webde' => 'test.user@web.de',
    ]);
    assert_true(
        $valid === ['outlook' => 'test.user@outlook.com', 'gmail' => 'test.user@gmail.com', 'webde' => 'test.user@web.de'],
        'SES delivery test did not normalize the expected provider addresses.'
    );
    foreach ([
        ['outlook' => 'wrong@gmail.com', 'gmail' => 'test@gmail.com', 'webde' => 'test@web.de'],
        ['outlook' => 'test@outlook.com', 'gmail' => 'invalid', 'webde' => 'test@web.de'],
        ['outlook' => 'same@outlook.com', 'gmail' => 'same@outlook.com', 'webde' => 'test@web.de'],
    ] as $invalid) {
        try { SesDeliveryTestService::validateRecipients($invalid); assert_true(false, 'Invalid provider address was accepted.'); }
        catch (DomainException) {}
    }
};
$tests['discovery link headers preserve existing relations'] = static function (): void {
    $links = DiscoveryHeaders::homepageLinks();
    $missing = DiscoveryHeaders::missingLinkValues(
        ['Content-Type: text/html', 'Link: <https://example.test/catalog>; rel="api-catalog"'],
        $links
    );
    assert_true(
        count($links) === 3
        && count($missing) === 2
        && !str_contains(implode(', ', $missing), 'rel="api-catalog"')
        && str_contains(implode(', ', $missing), 'rel="service-desc"')
        && str_contains(implode(', ', $missing), 'rel="service-doc"'),
        'Discovery headers overwrite or duplicate an existing Link relation.'
    );
};
$tests['navigation context and safe search return'] = static function (): void {
    $previous = $_GET;
    $_GET['return'] = '/?q=Dahme&radius=20#results-heading';
    $navigation = NavigationService::forView('stand-detail', ['stand' => ['name' => 'Kartoffeln in Dahme']]);
    $_GET['return'] = 'https://example.invalid/';
    $unsafe = NavigationService::forView('stand-detail', ['stand' => ['name' => 'Kartoffeln in Dahme']]);
    $_GET = $previous;
    assert_true(
        $navigation['searchReturn'] === '/?q=Dahme&radius=20#results-heading'
        && $navigation['breadcrumbs'][1]['href'] === $navigation['searchReturn']
        && $unsafe['searchReturn'] === '/',
        'Navigation state or safe search return handling is incorrect.'
    );
};
$tests['same coordinate distance'] = static function (): void {
    assert_true(GeoService::distanceKm(51.8709, 13.4277, 51.8709, 13.4277) < 0.000001, 'Equal points must be zero.');
};
$tests['known distance symmetry'] = static function (): void {
    $a = GeoService::distanceKm(51.8709, 13.4277, 52.5200, 13.4050);
    $b = GeoService::distanceKm(52.5200, 13.4050, 51.8709, 13.4277);
    assert_true(abs($a - $b) < 0.000001 && $a > 70 && $a < 75, 'Distance must be geodetically plausible and symmetric.');
};
$tests['radius boundary'] = static function (): void {
    $distance = GeoService::distanceKm(51.8709, 13.4277, 51.9020, 13.3900);
    assert_true($distance < 5 && $distance > 3, 'Demo points should be inside five kilometres.');
};
$tests['csrf token'] = static function (): void {
    $token = Csrf::token();
    assert_true(Csrf::check($token), 'Generated CSRF token must validate.');
    assert_true(!Csrf::check(str_repeat('0', 64)), 'Incorrect CSRF token must fail.');
};
$tests['central branding configuration'] = static function (): void {
    $brand = Config::branding();
    assert_true($brand['name'] === 'Land & Stand' && $brand['copyright'] === 'Manuel Mertineit IT-Services' && str_starts_with($brand['colors']['primary'], '#') && $brand['contact_email'] !== '', 'Brand configuration incomplete.');
};
$tests['shared email template'] = static function (): void {
    $actionUrl = 'https://www.landundstand.de/bestaetigen/test-token';
    $message = EmailTemplate::render('Testnachricht', 'Hallo vom Wegesrand', ['Ein sicherer Testinhalt.'], 'E-Mail-Adresse bestätigen', $actionUrl);
    assert_true(
        str_contains($message['html'], 'Land &amp; Stand')
        && str_contains($message['html'], '#2E7D32')
        && str_contains($message['html'], 'font-family:Georgia')
        && str_contains($message['html'], 'E-Mail-Adresse bestätigen')
        && str_contains($message['html'], '<v:roundrect')
        && str_contains($message['html'], 'v-text-anchor:middle')
        && str_contains($message['html'], 'role="presentation"')
        && substr_count($message['html'], $actionUrl) >= 2
        && str_contains($message['html'], 'word-break:break-all')
        && str_contains($message['html'], 'https://www.landundstand.de/assets/brand/favicon-192.png')
        && str_contains($message['html'], 'line-height:25px')
        && str_contains($message['text'], $actionUrl),
        'Shared email template is incomplete.'
    );
};
$tests['publication email links and sharing use the published stand'] = static function (): void {
    $adminController = file_get_contents(BASE_PATH . '/app/Controllers/AdminController.php');
    $qrController = file_get_contents(BASE_PATH . '/app/Controllers/QrController.php');
    $materials = file_get_contents(BASE_PATH . '/app/Views/materials.php');
    $router = file_get_contents(BASE_PATH . '/public/index.php');
    $generator = file_get_contents(BASE_PATH . '/tools/generate_brand_materials.py');
    $standDetail = file_get_contents(BASE_PATH . '/app/Views/stand-detail.php');
    assert_true(
        str_contains($adminController, "'Meinen Verkaufsstand ansehen'")
        && str_contains($adminController, "'share_url' => \$standUrl")
        && !str_contains($adminController, "'QR-Code herunterladen'")
        && str_contains($adminController, "'/stand/'")
        && !str_contains($qrController, "'/stand/id/'")
        && str_contains($router, '/qr/stand/')
        && str_contains($qrController, 'findPublishedByPublicId')
        && str_contains($qrController, 'standPng')
        && str_contains($materials, '01-aufkleber-rund-100mm-DRUCK.png')
        && str_contains($materials, 'land-und-stand-druckvorlagen-qr-kampagnen.zip')
        && str_contains($materials, 'Laminierung')
        && str_contains($generator, 'TARGET = "https://www.landundstand.de/"')
        && !str_contains($generator, 'public_id')
        && !str_contains($standDetail, 'QR-Code für diesen Stand'),
        'Publication email or public QR-panel behavior is incomplete.'
    );
};
$tests['stand detail sharing is local until a visitor acts'] = static function (): void {
    $standDetail = file_get_contents(BASE_PATH . '/app/Views/stand-detail.php');
    $shareScript = file_get_contents(BASE_PATH . '/public/assets/js/share.js');
    $privacy = file_get_contents(BASE_PATH . '/app/Views/legal/privacy-full.php');
    assert_true(
        str_contains($standDetail, 'data-share-panel')
        && str_contains($standDetail, 'href="https://www.facebook.com/LandUndStand"')
        && str_contains($standDetail, 'href="https://www.instagram.com/landundstand.de/"')
        && str_contains($standDetail, 'aria-label="Land &amp; Stand in sozialen Netzwerken"')
        && strpos($standDetail, 'https://www.facebook.com/LandUndStand') < strpos($standDetail, 'data-share-panel')
        && strpos($standDetail, 'https://www.facebook.com/LandUndStand') < strpos($standDetail, 'https://www.instagram.com/landundstand.de/')
        && strpos($standDetail, 'https://www.instagram.com/landundstand.de/') < strpos($standDetail, 'data-share-panel')
        && !str_contains($standDetail, 'facebook.com/sharer/sharer.php')
        && !str_contains($standDetail, 'pinterest.com/pin/create/button/')
        && !str_contains($standDetail, 'https://wa.me/?text=')
        && !str_contains($standDetail, 'https://t.me/share/url?')
        && !str_contains($standDetail, 'data-share-instagram')
        && substr_count($standDetail, 'data-share-service=') === 4
        && strpos($standDetail, 'data-share-service="wa"') < strpos($standDetail, 'data-share-service="fb"')
        && strpos($standDetail, 'data-share-service="fb"') < strpos($standDetail, 'data-share-service="pin"')
        && strpos($standDetail, 'data-share-service="pin"') < strpos($standDetail, 'data-share-service="tg"')
        && strpos($standDetail, 'data-share-service="tg"') < strpos($standDetail, "'/partials/fediverse-share.php'")
        && strpos($standDetail, "'/partials/fediverse-share.php'") < strpos($standDetail, 'stand-share-button--copy')
        && str_contains($shareScript, "querySelectorAll('[data-share-service]')")
        && str_contains($shareScript, "querySelectorAll('[data-share-panel]')")
        && str_contains($shareScript, 'https://wa.me/')
        && str_contains($shareScript, 'https://www.facebook.com/sharer/sharer.php')
        && str_contains($shareScript, 'https://www.pinterest.com/pin/create/button/')
        && str_contains($shareScript, 'https://t.me/share/url')
        && str_contains($shareScript, "window.open(destination, '_blank', 'noopener,noreferrer')")
        && !str_contains($standDetail, '<iframe')
        && str_contains($shareScript, 'navigator.share')
        && str_contains($shareScript, 'navigator.clipboard')
        && !str_contains($shareScript, 'fetch(')
        && str_contains($privacy, 'Teilen-Funktionen für soziale Netzwerke und Messenger')
        && str_contains($privacy, 'keine Social-Media-Plugins, Tracking-Pixel')
        && str_contains($privacy, 'https://telegram.org/privacy')
        && str_contains($privacy, 'Stand: 1. November 2026'),
        'Public stand sharing or its privacy disclosure is incomplete.'
    );
};
$tests['homepage promotes Land and Stand social profiles and local sharing'] = static function (): void {
    $home = file_get_contents(BASE_PATH . '/app/Views/home.php');
    assert_true(
        str_contains($home, 'class="home-social-panel"')
        && str_contains($home, 'href="https://www.facebook.com/LandUndStand"')
        && str_contains($home, 'href="https://www.instagram.com/landundstand.de/"')
        && str_contains($home, 'href="/newsletter?source=homepage"')
        && str_contains($home, 'data-share-panel')
        && strpos($home, 'class="home-social-panel"') < strpos($home, 'class="hero-note"')
        && substr_count($home, 'data-share-service=') === 8
        && str_contains($home, 'class="home-mobile-social"')
        && substr_count($home, "'/partials/fediverse-share.php'") === 2
        && str_contains($home, '/assets/js/share.js?v=4'),
        'Homepage social presence and sharing panel is incomplete.'
    );
};
$tests['stand follow consent stays aligned and uses a clear action label'] = static function (): void {
    $detail = file_get_contents(BASE_PATH . '/app/Views/stand-detail.php');
    $css = file_get_contents(BASE_PATH . '/public/assets/css/app.css');
    assert_true(
        str_contains($detail, 'class="check follow-consent"')
        && str_contains($detail, 'class="follow-consent-copy"')
        && str_contains($detail, '>Stand folgen</button>')
        && !str_contains($detail, '>Bestätigungslink anfordern</button>')
        && str_contains($css, '#folgen .follow-consent{display:grid;grid-template-columns:auto minmax(0,1fr)')
        && str_contains($css, '#folgen .follow-consent-copy{display:block;min-width:0;line-height:1.55;text-align:left')
        && str_contains($css, '#folgen .follow-consent-copy a{display:inline;white-space:normal}'),
        'Follow consent copy or primary action is not laid out consistently.'
    );
};
$tests['stand detail always shows filled additional notes'] = static function (): void {
    $detail = file_get_contents(BASE_PATH . '/app/Views/stand-detail.php');
    $css = file_get_contents(BASE_PATH . '/public/assets/css/app.css');
    assert_true(
        str_contains($detail, 'class="panel stand-offer-panel"')
        && str_contains($detail, 'class="stand-additional-notes"')
        && str_contains($detail, '>Weitere Hinweise</h3>')
        && str_contains($detail, "<?php if (\$stand['description']): ?>")
        && !str_contains($detail, "<?php elseif (\$stand['description']): ?>")
        && str_contains($css, '.stand-additional-notes{margin-top:1.25rem;padding-top:1rem;border-top:1px solid var(--border)}'),
        'Filled additional notes can still be hidden by the exact offer.'
    );
};
$tests['stand owner actions stay on one desktop row'] = static function (): void {
    $detail = file_get_contents(BASE_PATH . '/app/Views/stand-detail.php');
    $css = file_get_contents(BASE_PATH . '/public/assets/css/app.css');
    assert_true(
        substr_count($detail, '<nav class="stand-owner-actions"') === 1
        && substr_count($detail, '<a href=') >= 4
        && str_contains($css, '.stand-owner-actions div{display:flex;flex-wrap:nowrap;justify-content:flex-end;gap:.7rem}')
        && str_contains($css, '.stand-owner-actions a{display:inline-flex;white-space:nowrap;')
        && str_contains($css, '@media(max-width:900px){.stand-owner-actions{align-items:flex-start;flex-direction:column}.stand-owner-actions div{flex-wrap:wrap;justify-content:flex-start}}'),
        'Stand owner actions wrap prematurely on desktop or lack a responsive fallback.'
    );
};
$tests['payment identifiers are normalized for printable signs'] = static function (): void {
    $fromName = PaymentMethodService::normalizePayPalMe('@Mein.Stand');
    $fromLink = PaymentMethodService::normalizePayPalMe('https://www.paypal.me/MeinStand/');
    $rejected = false;
    try { PaymentMethodService::normalizePayPalMe('https://example.test/falsch'); }
    catch (DomainException) { $rejected = true; }
    assert_true(
        $fromName['url'] === 'https://paypal.me/Mein.Stand'
        && $fromName['handle'] === 'Mein.Stand'
        && $fromLink['url'] === 'https://paypal.me/MeinStand'
        && PaymentMethodService::payPalHandle($fromLink['url']) === 'MeinStand'
        && PaymentMethodService::updatedPayPalUrl('https://paypal.me/Vorhanden', '') === 'https://paypal.me/Vorhanden'
        && PaymentMethodService::updatedPayPalUrl(null, '') === null
        && PaymentMethodService::updatedPayPalUrl('https://paypal.me/Alt', '@Neu') === 'https://paypal.me/Neu'
        && $rejected,
        'PayPal.Me names and links are not normalized safely.'
    );
};
$tests['operator payment options stay owner-only and generate local signs'] = static function (): void {
    $submission = file_get_contents(BASE_PATH . '/app/Views/submission-form.php');
    $submissionJs = file_get_contents(BASE_PATH . '/public/assets/js/submission.js');
    $submissionController = file_get_contents(BASE_PATH . '/app/Controllers/SubmissionController.php');
    $operator = file_get_contents(BASE_PATH . '/app/Controllers/OperatorController.php');
    $dashboard = file_get_contents(BASE_PATH . '/app/Views/operator/dashboard.php');
    $detail = file_get_contents(BASE_PATH . '/app/Views/stand-detail.php');
    $privacy = file_get_contents(BASE_PATH . '/app/Views/legal/privacy-full.php');
    assert_true(
        str_contains($submission, 'id="operator-payment-fields"')
        && str_contains($submission, 'data-payment-toggle="paypal"')
        && str_contains($submission, 'name="wero_qr"')
        && str_contains($submissionJs, "value === 'own'")
        && str_contains($submissionController, "=== 'own' && isset(\$input['accepts_paypal'])")
        && str_contains($submissionController, "=== 'own' && isset(\$input['accepts_wero'])")
        && str_contains($operator, 'PaymentMethodService::updatedPayPalUrl')
        && str_contains($operator, "['save', 'generate_paypal', 'generate_wero']")
        && str_contains($operator, "paymentSign(string \$slug, string \$method)")
        && str_contains($operator, "\$_SESSION['paypal_sign_preview']")
        && strpos($operator, "if (\$action === 'generate_paypal')") < strpos($operator, 'UPDATE stands SET accepts_paypal')
        && str_contains($dashboard, 'PayPal-Schild erstellen')
        && str_contains($dashboard, 'Wero-Schild erstellen')
        && str_contains($dashboard, 'nur kurzfristig für die Schildansicht verwendet und nicht gespeichert')
        && str_contains($dashboard, 'action="/angebote/a5-aufsteller"')
        && str_contains($dashboard, 'action="/angebote/a6-aufsteller"')
        && str_contains($dashboard, 'Großer Werbeaufsteller A5')
        && str_contains($dashboard, 'Kleiner PayPal-/Wero-Aufsteller A6')
        && str_contains($dashboard, '25&nbsp;% Rabatt')
        && str_contains($dashboard, 'value="save"')
        && str_contains($detail, '<span>PayPal</span>')
        && str_contains($detail, '<span>Wero</span>')
        && str_contains($detail, '<strong>Zahlungsmöglichkeiten</strong>')
        && str_contains($detail, '<span>Barzahlung · Vertrauenskasse</span>')
        && str_contains($detail, 'Zu den Zahlungsmöglichkeiten liegen noch keine Angaben vor.')
        && str_contains($privacy, 'Fremdmelder können diese Zahlungsdaten weder einreichen noch bearbeiten'),
        'Payment methods are not consistently restricted, displayed, or documented.'
    );
};
$tests['stand detail follows the compact photo offer news facts order'] = static function (): void {
    $detail = file_get_contents(BASE_PATH . '/app/Views/stand-detail.php');
    $photos = strpos($detail, 'class="photo-grid"');
    $offer = strpos($detail, 'id="angebot"');
    $facts = strpos($detail, 'class="stand-facts-grid"');
    $news = strpos($detail, 'id="neuigkeiten"');
    assert_true($photos !== false && $offer !== false && $facts !== false && $news !== false && $photos < $offer && $offer < $news && $news < $facts && !str_contains($detail, 'class="verification-badge"'), 'Photos, offer, news and stand facts are not in the compact detail-page order or the removed verification explanation is still rendered.');
};
$tests['stored stand photos can be rotated by admins and operators'] = static function (): void {
    $router = file_get_contents(BASE_PATH . '/public/index.php');
    $admin = file_get_contents(BASE_PATH . '/app/Controllers/AdminController.php');
    $operator = file_get_contents(BASE_PATH . '/app/Controllers/OperatorController.php');
    $adminView = file_get_contents(BASE_PATH . '/app/Views/admin/stand.php');
    $operatorView = file_get_contents(BASE_PATH . '/app/Views/operator/dashboard.php');
    $css = file_get_contents(BASE_PATH . '/public/assets/css/app.css');
    assert_true(
        str_contains($router, '/fotos/(\\d+)/rotate')
        && str_contains($router, '/bilder/(\\d+)/drehen')
        && str_contains($admin, 'function rotatePhoto(int $id, int $photoId)')
        && str_contains($operator, 'function rotatePhoto(string $slug, int $photoId)')
        && str_contains($adminView, 'Links drehen') && str_contains($adminView, 'Rechts drehen')
        && str_contains($operatorView, 'Links drehen') && str_contains($operatorView, 'Rechts drehen')
        && str_contains($css, '.photo-rotate-actions'),
        'Photo rotation routes, controls or responsive spacing are incomplete.'
    );
};
$tests['materials page points owners to protected payment sign generation'] = static function (): void {
    $materials = file_get_contents(BASE_PATH . '/app/Views/materials.php');
    assert_true(
        str_contains($materials, 'id="zahlungsschilder"')
        && str_contains($materials, 'geschützten Standverwaltung')
        && str_contains($materials, 'action="/angebote/a5-aufsteller"')
        && str_contains($materials, 'action="/angebote/a6-aufsteller"')
        && str_contains($materials, '25&nbsp;% Rabatt')
        && !str_contains($materials, 'in Arbeit'),
        'Materials page does not explain protected payment sign generation and the available operator discount.'
    );
};
$tests['operator news history supports safe republishing'] = static function (): void {
    $controller = file_get_contents(BASE_PATH . '/app/Controllers/OperatorController.php');
    $router = file_get_contents(BASE_PATH . '/public/index.php');
    $dashboard = file_get_contents(BASE_PATH . '/app/Views/operator/dashboard.php')
        . file_get_contents(BASE_PATH . '/app/Views/operator/news-sections.php');
    assert_true(
        str_contains($controller, 'function republishNews(string $slug, int $newsId)')
        && str_contains($controller, "UPDATE stand_news SET status = 'published'")
        && str_contains($controller, 'is_republication = 1')
        && str_contains($controller, 'beginTransaction()')
        && str_contains($router, 'erneut-veroeffentlichen')
        && str_contains($dashboard, 'id="neuigkeiten-verlauf"')
        && str_contains($dashboard, 'Erneut veröffentlichen'),
        'News history or republishing flow is incomplete.'
    );
};
$tests['administrator management protects critical accounts'] = static function (): void {
    $service = file_get_contents(BASE_PATH . '/app/Services/AdminAccountService.php');
    $controller = file_get_contents(BASE_PATH . '/app/Controllers/AdminController.php');
    $router = file_get_contents(BASE_PATH . '/public/index.php');
    $view = file_get_contents(BASE_PATH . '/app/Views/admin/administrators.php');
    assert_true(
        str_contains($service, '$actorId === $targetId')
        && str_contains($service, "SELECT id FROM administrators WHERE is_active = 1 FOR UPDATE")
        && str_contains($service, 'count($activeIds) <= 1')
        && str_contains($service, "(int) \$row['is_primary'] === 1")
        && str_contains($service, 'function delete(int $actorId, int $targetId)')
        && str_contains($service, 'random_bytes(24)')
        && str_contains($service, 'INTERVAL 72 HOUR')
        && str_contains($service, 'consumePasswordRetrieval')
        && str_contains($service, 'password_encrypted = NULL')
        && str_contains($controller, 'function createAdministrator()')
        && str_contains($controller, 'function deleteAdministrator(int $id)')
        && str_contains($service, 'Passwort sicher abrufen')
        && str_contains($controller, "in_array(\$action, ['activate', 'deactivate'], true)")
        && str_contains($router, '/admin-zugang/passwort/')
        && str_contains($router, '/admin/system/administratoren')
        && str_contains($router, '/loeschen')
        && str_contains($view, 'Administrator einladen'),
        'Administrator management is missing required safeguards.'
    );
};

$tests['administrator management is restricted to primary administrator'] = static function (): void {
    $auth = file_get_contents(BASE_PATH . '/app/Support/Auth.php');
    $service = file_get_contents(BASE_PATH . '/app/Services/AdminAccountService.php');
    $controller = file_get_contents(BASE_PATH . '/app/Controllers/AdminController.php');
    $dashboard = file_get_contents(BASE_PATH . '/app/Views/admin/dashboard.php');
    assert_true(
        str_contains($auth, 'requirePrimaryAdmin')
        && substr_count($controller, 'Auth::requirePrimaryAdmin();') === 6
        && substr_count($service, 'is_primary = 1') >= 3
        && str_contains($dashboard, 'if (!empty($isPrimaryAdmin))')
        && str_contains($dashboard, 'Administratoren verwalten'),
        'Administrator management is not restricted to the primary administrator.'
    );
};
$tests['administrator password reset is tokenized and single use'] = static function (): void {
    $service = file_get_contents(BASE_PATH . '/app/Services/AdminPasswordResetService.php');
    $controller = file_get_contents(BASE_PATH . '/app/Controllers/AdminController.php');
    $router = file_get_contents(BASE_PATH . '/public/index.php');
    $login = file_get_contents(BASE_PATH . '/app/Views/admin/login.php');
    assert_true(
        str_contains($service, "hash('sha256', \$token)")
        && str_contains($service, 'INTERVAL 60 MINUTE')
        && str_contains($service, 'password_hash($password, PASSWORD_DEFAULT)')
        && str_contains($service, 'used_at = NOW()')
        && str_contains($controller, 'admin_password_reset_request')
        && str_contains($controller, 'RateLimiter::allowIdentity')
        && str_contains($router, '/admin/passwort-vergessen')
        && str_contains($router, '/admin/passwort-neu/')
        && str_contains($login, 'Passwort vergessen?'),
        'Administrator password reset flow is incomplete.'
    );
};
$tests['payment signs use compact print-ready A6 layouts'] = static function (): void {
    $paypal = file_get_contents(BASE_PATH . '/app/Views/operator/payment-sign-paypal.php');
    $wero = file_get_contents(BASE_PATH . '/app/Views/operator/payment-sign-wero.php');
    $router = file_get_contents(BASE_PATH . '/public/index.php');
    $templatePath = BASE_PATH . '/public/assets/payment/wero-aufsteller-a4.png';
    $dimensions = getimagesize($templatePath);
    $paypalTemplatePath = BASE_PATH . '/public/assets/payment/paypal-schild-vorlage.png';
    $paypalDimensions = getimagesize($paypalTemplatePath);
    assert_true(
        str_contains($paypal, '@page{size:148mm 105mm;margin:0}')
        && str_contains($paypal, '@media print{html,body{width:148mm;height:105mm')
        && str_contains($paypal, '.sheet{width:148mm;height:105mm;margin:0;box-shadow:none}')
        && str_contains($paypal, 'paypal-schild-vorlage.png')
        && str_contains($paypal, 'class="cut-line"')
        && str_contains($paypal, 'class="qr-replacement"')
        && str_contains($paypal, 'border:.2mm solid #000')
        && str_contains($paypal, '.cut-line{position:absolute;z-index:3;inset:0;')
        && ($paypalDimensions[0] ?? 0) === 1536
        && ($paypalDimensions[1] ?? 0) === 1024
        && str_contains($paypal, 'Drucken / als PDF speichern')
        && str_contains($wero, '@page{size:105mm 148mm;margin:0}')
        && str_contains($wero, '@media print{html,body{width:105mm;height:148mm')
        && str_contains($wero, '.sheet{width:105mm;height:148mm;margin:0;box-shadow:none}')
        && str_contains($wero, 'wero-aufsteller-a4.png')
        && ($dimensions[0] ?? 0) >= 2480
        && ($dimensions[1] ?? 0) >= 3508
        && str_contains($router, '/zahlungsschild/(paypal|wero)')
        && str_contains($router, '/verwalten/wero-qr\\.webp'),
        'The printable PayPal or Wero sign is incomplete or not A6-ready.'
    );
};
$tests['publication and admin email variants are distinct'] = static function (): void {
    $standUrl = 'https://www.landundstand.de/stand/eier-in-dahme-15936';
    $publication = EmailTemplate::render('Dein Verkaufsstand ist jetzt online!', 'Dein Verkaufsstand ist jetzt online!', ['Veröffentlicht.'], 'Meinen Verkaufsstand ansehen', $standUrl, null, ['share_url' => $standUrl, 'share_text' => 'Entdecke meinen Verkaufsstand:']);
    $backendUrl = 'https://www.landundstand.de/admin/stands/42';
    $admin = EmailTemplate::render('[Land & Stand | ADMIN] Neue Standmeldung', 'Neue Standmeldung zur Prüfung', ['Prüfung erforderlich.'], 'Eintrag im Backend prüfen', $backendUrl, null, ['variant' => 'admin']);
    assert_true(
        str_contains($publication['html'], 'wa.me/?text=')
        && str_contains($publication['html'], 'facebook.com/sharer/sharer.php')
        && str_contains($publication['html'], 'mailto:?subject=')
        && str_contains($publication['html'], 'Instagram:')
        && !str_contains($publication['html'], 'instagram.com')
        && substr_count($publication['html'], $standUrl) >= 3
        && str_contains($admin['html'], 'ADMIN-BENACHRICHTIGUNG')
        && str_contains($admin['html'], '#2563EB')
        && str_contains($admin['html'], $backendUrl),
        'Publication sharing or admin distinction is incomplete.'
    );
};
$tests['all twelve mail variants use the central complete layout'] = static function (): void {
    $base = 'https://www.landundstand.de';
    $variants = [
        ['Verkaufsstand bestätigen', 'E-Mail-Adresse bestätigen', $base . '/bestaetigen/token', []],
        ['Bestätigungslink', 'E-Mail-Adresse bestätigen', $base . '/bestaetigen/token-neu', []],
        ['Standmeldung eingegangen', null, null, []],
        ['Neue Standmeldung', 'Eintrag im Backend prüfen', $base . '/admin/stands/1', ['variant' => 'admin']],
        ['Stand online', 'Meinen Verkaufsstand ansehen', $base . '/stand/eier-in-dahme-15936', ['share_url' => $base . '/stand/eier-in-dahme-15936']],
        ['Änderungen bestätigen', 'Änderungen bestätigen', $base . '/stand-aktualisierung/bestaetigen/token', []],
        ['Änderungen erneut bestätigen', 'Änderungen bestätigen', $base . '/stand-aktualisierung/bestaetigen/token-neu', []],
        ['Änderungen freigegeben', 'Land & Stand öffnen', $base, []],
        ['Änderung abgelehnt', 'Land & Stand öffnen', $base, []],
        ['Verifizierungsnachweis', 'Nachweis sicher hochladen', $base . '/stand-verifizieren/token', []],
        ['Standkontakt', 'Standseite öffnen', $base . '/stand/eier-in-dahme-15936', []],
        ['Druckvorlagen', 'Weitere Vorlagen ansehen', $base . '/markenmaterial', []],
    ];
    assert_true(count($variants) === 12, 'The mail variant catalog is incomplete.');
    foreach ($variants as [$heading, $label, $url, $options]) {
        $message = EmailTemplate::render($heading, $heading, ['Prüfinhalt.'], $label, $url, null, $options);
        assert_true(str_contains($message['html'], '<table role="presentation"') && !str_contains($message['html'], 'http://localhost'), 'A mail variant is not production-safe or does not use the central table layout.');
        if ($url === null) {
            assert_true(!str_contains($message['html'], 'Falls der Button nicht funktioniert'), 'A linkless mail contains an empty fallback area.');
        } else {
            assert_true(str_contains($message['html'], $url) && str_contains($message['html'], '<v:roundrect'), 'A linked mail is missing its Outlook-compatible button or URL.');
        }
    }
};
$tests['admin notifications use active administrator recipients'] = static function (): void {
    $controller = file_get_contents(BASE_PATH . '/app/Controllers/SubmissionController.php');
    assert_true(
        str_contains($controller, 'FROM administrators WHERE is_active = 1')
        && str_contains($controller, '[Land & Stand | ADMIN] Neue Standmeldung')
        && str_contains($controller, "'variant' => 'admin'")
        && !str_contains($controller, "Env::get('ADMIN_EMAIL'")
        && !str_contains($controller, "Env::get('APP_URL'"),
        'Admin notification recipients or production URL handling is unsafe.'
    );
};
$tests['admin decision reason presets and custom text'] = static function (): void {
    $preset = AdminDecisionReasonService::resolve(['reason_choice' => 'review_complete'], 'status');
    $custom = AdminDecisionReasonService::resolve(['reason_choice' => 'custom', 'reason_custom' => 'Besonderer Prüffall'], 'egg');
    $review = AdminDecisionReasonService::resolve(['reason_choice' => 'review_critical_but_fair'], 'review');
    $report = AdminDecisionReasonService::resolve(['reason_choice' => 'report_no_violation'], 'review_report');
    assert_true($preset === 'Angaben vollständig geprüft.' && $custom === 'Besonderer Prüffall' && str_contains($review, 'Sachliche Kritik') && str_contains($report, 'keine Regelverletzung'), 'Admin decision reasons were not resolved correctly.');
};
$tests['local turnstile test credentials'] = static function (): void {
    $widget = turnstile_widget('unit_test');
    $followWidget = turnstile_widget('stand_follow', 'follow');
    $css = file_get_contents(BASE_PATH . '/public/assets/css/app.css');
    assert_true(TurnstileService::enabled() && TurnstileService::usesLocalTestCredentials() && TurnstileService::verify(TurnstileService::TEST_TOKEN, 'unit_test'), 'Official Turnstile test credentials were not accepted locally.');
    assert_true(str_contains($widget, 'data-turnstile-lazy') && str_contains($widget, 'Kurz bestätigen') && str_contains($widget, 'cloudflare-logo.png') && str_contains($widget, 'Schutz vor automatisierten Eingaben mit Cloudflare') && !str_contains($widget, 'Cloudflare wird erst nach deinem Klick geladen') && !str_contains($widget, 'cf-turnstile-response'), 'The local form does not exercise the deferred Turnstile interaction.');
    assert_true(str_contains($widget, 'class="turnstile-challenge-slot"') && strpos($widget, 'data-turnstile-container') < strpos($widget, 'data-turnstile-status'), 'The Turnstile challenge does not replace its trigger in a stable slot with the status below.');
    assert_true(str_contains($css, '.turnstile-challenge-slot{display:grid;min-height:76px}') && str_contains($css, '.turnstile-challenge-slot>.turnstile-start,.turnstile-challenge-slot>.turnstile-widget{grid-area:1/1}') && str_contains($css, '.turnstile-challenge-slot+.turnstile-status{min-height:2.8rem}'), 'The Turnstile challenge slot or its responsive status area does not reserve a stable layout area.');
    assert_true(str_contains($followWidget, 'turnstile-field--follow') && str_contains($followWidget, 'data-turnstile-brand') && str_contains($followWidget, 'button primary turnstile-start'), 'The follow form does not use its full-width neutral Turnstile container.');
    assert_true(!TurnstileService::verify('', 'unit_test'), 'Missing Turnstile token was accepted.');
};
$tests['production turnstile waits for an explicit visitor click'] = static function (): void {
    $functions = file_get_contents(BASE_PATH . '/app/Support/functions.php');
    $layout = file_get_contents(BASE_PATH . '/app/Views/layout.php');
    $script = file_get_contents(BASE_PATH . '/public/assets/js/turnstile-lazy.js');
    assert_true(
        str_contains($functions, 'data-turnstile-lazy')
        && str_contains($functions, 'Kurz bestätigen')
        && !str_contains($functions, 'class="cf-turnstile"')
        && str_contains($layout, '/assets/js/turnstile-lazy.js?v=4')
        && !str_contains($layout, 'https://challenges.cloudflare.com/turnstile/v0/api.js')
        && str_contains($script, "button.addEventListener('click'")
        && str_contains($script, "document.createElement('script')")
        && str_contains($script, 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit')
        && str_contains($script, "appearance: 'execute'")
        && str_contains($script, "execution: 'execute'")
        && str_contains($script, 'turnstileApi.execute(container)')
        && str_contains($script, "form?.addEventListener('submit'"),
        'Production Turnstile is not deferred until the visitor explicitly starts the check.'
    );
};
$tests['operator access reuses the neutral turnstile design'] = static function (): void {
    $requestAccess = file_get_contents(BASE_PATH . '/app/Views/operator/request-access.php');
    $operatorAuth = file_get_contents(BASE_PATH . '/app/Support/OperatorAuth.php');
    $coOperatorService = file_get_contents(BASE_PATH . '/app/Services/CoOperatorService.php');
    assert_true(
        str_contains($requestAccess, "turnstile_widget('operator_access', 'follow')")
        && !str_contains($requestAccess, "turnstile_widget('operator_access')"),
        'Operator access still uses the old full-width green Turnstile trigger.'
    );
    assert_true(
        substr_count($operatorAuth, 'private const INACTIVITY_TIMEOUT = 172800;') === 1
        && substr_count($operatorAuth, 'private const ABSOLUTE_LIFETIME = 172800;') === 1,
        'Operator sessions are not bounded to 48 hours.'
    );
    assert_true(
        str_contains($coOperatorService, 'INTERVAL 72 HOUR')
        && str_contains($coOperatorService, 'Die Einladung ist 72 Stunden gültig.')
        && !str_contains($coOperatorService, 'INTERVAL 24 HOUR')
        && !str_contains($coOperatorService, 'Die Einladung ist 24 Stunden gültig.'),
        'Co-operator invitation lifetime is not consistently set to 72 hours.'
    );
};
$tests['admin dashboard distinguishes stand reviews from verifications'] = static function (): void {
    $controller = file_get_contents(BASE_PATH . '/app/Controllers/AdminController.php');
    $dashboard = file_get_contents(BASE_PATH . '/app/Views/admin/dashboard.php');
    $verifications = file_get_contents(BASE_PATH . '/app/Views/admin/verifications.php');
    assert_true(
        str_contains($controller, "'verifications' =>")
        && str_contains($controller, "status = 'third_party_contact_required'")
        && str_contains($dashboard, 'Standmeldungen prüfen')
        && str_contains($dashboard, 'Offene Verifizierungen')
        && str_contains($dashboard, 'Betreiberkontakt erforderlich')
        && str_contains($dashboard, '$contactRequired')
        && str_contains($verifications, 'Keine Verifizierungsnachweise vorhanden.'),
        'The admin interface does not clearly distinguish stand reviews from verification proofs.'
    );
};
$tests['admin provider labels are collapsible and spaced'] = static function (): void {
    $dashboard = file_get_contents(BASE_PATH . '/app/Views/admin/dashboard.php');
    $css = file_get_contents(BASE_PATH . '/public/assets/css/app.css');
    assert_true(
        str_contains($dashboard, '<details id="provider-types"')
        && str_contains($dashboard, '<summary>Öffentliche Anbieterbezeichnungen</summary>')
        && str_contains($dashboard, 'class="provider-type-list"')
        && str_contains($css, '.provider-type-list{display:grid;gap:.7rem}')
        && str_contains($css, '.admin-disclosure>summary'),
        'Provider label controls are not grouped in a collapsible, visibly spaced section.'
    );
};
$tests['optional tracking requires explicit consent'] = static function (): void {
    $layout = file_get_contents(BASE_PATH . '/app/Views/layout.php');
    $script = file_get_contents(BASE_PATH . '/public/assets/js/consent.js');
    $css = file_get_contents(BASE_PATH . '/public/assets/css/app.css');
    $consentLabels = [
        '🍪 Cookies? Na gut!', '🍪 Her mit den Keksen!', '🍪 Ich liebe Kekse!', '🍪 Kekse gehen immer!',
        '🍪 Die Keksdose darf bleiben!', '🍪 Ein Keks geht noch!', '🍪 Okay, überzeugt mich mit Keksen!', '🍪 Kekse? Immer her damit!',
        '🍪 Ohne Kekse? Ohne mich!', '🍪 Ich nehm die ganze Keksdose!', '🍪 Ja, ich bin ein Krümelmonster!', '🍪 Kekse sind meine Schwäche!',
        '🍪 Einmal Kekse für alle, bitte!', '🍪 Ich sag Ja zur Keksdose!', '🍪 Na los, füttert das Krümelmonster!',
    ];
    $essentialLabels = [
        'Nur die nötigen Kekse', 'Nur ein Krümel, bitte!', 'Kekse? Nur das Nötigste!', 'Die Pflichtkekse reichen', 'Nur die Grundversorgung 🍪',
        'Keksdiät – nur das Nötigste', 'Nur die unvermeidbaren Krümel', 'Heute nur Pflichtkekse', 'Die kleine Keksration reicht', 'Ohne Extra-Kekse, bitte!',
        'Nur Kekse, die sein müssen', 'Extras? Nein, danke! 🍪', 'Nur die Kekse fürs Nötigste', 'Keine Kekse extra, danke!', 'Nur die notwendigen Krümel',
    ];
    $settingsLabels = [
        'Ich such mir Kekse aus', 'Ich stelle meine Keksdose zusammen', 'Ich bin wählerisch bei Keksen', 'Ich entscheide, was in die Dose kommt', 'Meine Kekse, meine Regeln!',
        'Ich mixe meine Kekse selbst', 'Ich bestimme die Keksmischung', 'Ich nehme die Keks-Auswahl', 'Ich stelle mein Keksmenü zusammen', 'Ich wähle meine Lieblingskekse',
        'Ich sortiere die Keksdose', 'Ich will meine Kekse selbst wählen', 'Ich entscheide über die Extras', 'Ich stelle meinen Keksteller zusammen', 'Ich habe eigene Kekswünsche',
    ];
    assert_true(
        str_contains($layout, 'data-consent-essential')
        && str_contains($layout, 'data-consent-all')
        && str_contains($layout, "'🍪 Cookies? Na gut!'")
        && count(array_filter($consentLabels, static fn (string $label): bool => str_contains($script, $label))) === count($consentLabels)
        && count(array_filter($essentialLabels, static fn (string $label): bool => str_contains($script, $label))) === count($essentialLabels)
        && count(array_filter($settingsLabels, static fn (string $label): bool => str_contains($script, $label))) === count($settingsLabels)
        && str_contains($script, 'window.crypto.getRandomValues')
        && str_contains($script, 'randomConsentIndex(consentEssentialLabels.length)')
        && str_contains($script, 'randomConsentIndex(consentSettingsLabels.length)')
        && substr_count($layout, 'class="button secondary consent-choice-button"') === 3
        && str_contains($layout, 'class="consent-button-meaning">Alle akzeptieren</small>')
        && str_contains($layout, 'class="consent-button-meaning">Nur notwendige Cookies</small>')
        && str_contains($layout, 'class="consent-button-meaning">Auswahl festlegen</small>')
        && str_contains($css, '.consent-banner .consent-actions{display:grid;grid-template-columns:repeat(3,minmax(0,1fr))')
        && !str_contains($layout, '<script async src="https://pagead2.googlesyndication.com')
        && str_contains($script, "analytics_storage: 'denied'")
        && str_contains($script, "ad_storage: 'denied'")
        && str_contains($script, "window._paq.push(['requireConsent'])")
        && str_contains($script, "config.analytics.campaigns.includes(campaign)")
        && str_contains($script, "trackedUrl.searchParams.set('mtm_campaign', campaign)")
        && !str_contains($script, "setCustomUrl', location.origin + location.pathname")
        && str_contains($script, "send_page_view: false")
        && str_contains($script, "window['ga-disable-' + googleAnalyticsId] = true")
        && str_contains($script, "page_location: location.origin + pagePath")
        && str_contains($script, "'/stand-verifizieren/zugang'")
        && str_contains($script, "page_referrer: ''")
        && str_contains($script, "pageEvent === 'stand_view'")
        && ConsentService::GA4_MEASUREMENT_ID === 'G-V62PBV33S3'
        && ConsentService::VERSION === 6
        && ConsentService::MAX_AGE_DAYS === 180
        && ConsentService::COOKIE_NAME === 'landstand_consent',
        'Optional services are not reliably blocked before consent.'
    );
};
$tests['production geocoding uses Geoapify EU with local fallback'] = static function (): void {
    $originalGeoapifyKey = $_ENV['GEOAPIFY_API_KEY'] ?? null;
    $originalLegacyKey = $_ENV['GEOCODING_API_KEY'] ?? null;
    $_ENV['GEOAPIFY_API_KEY'] = 'new-key-fixture';
    $_ENV['GEOCODING_API_KEY'] = 'legacy-key-fixture';
    $newKeyConfig = require BASE_PATH . '/config/geocoding.php';
    unset($_ENV['GEOAPIFY_API_KEY']);
    $legacyKeyConfig = require BASE_PATH . '/config/geocoding.php';
    if ($originalGeoapifyKey === null) unset($_ENV['GEOAPIFY_API_KEY']); else $_ENV['GEOAPIFY_API_KEY'] = $originalGeoapifyKey;
    if ($originalLegacyKey === null) unset($_ENV['GEOCODING_API_KEY']); else $_ENV['GEOCODING_API_KEY'] = $originalLegacyKey;
    $config = require BASE_PATH . '/config/geocoding.php';
    $configSource = file_get_contents(BASE_PATH . '/config/geocoding.php');
    $exampleEnv = file_get_contents(BASE_PATH . '/.env.production.example');
    $submission = file_get_contents(BASE_PATH . '/app/Views/submission-form.php');
    $privacy = file_get_contents(BASE_PATH . '/app/Views/legal/privacy-full.php');
    $operations = file_get_contents(BASE_PATH . '/docs/DATENSCHUTZ-BETRIEB.md');
    assert_true(
        $config['provider'] === 'geoapify'
        && $config['fallback_provider'] === 'local'
        && parse_url($config['endpoint'], PHP_URL_HOST) === 'api-eu.geoapify.com'
        && parse_url($config['reverse_endpoint'], PHP_URL_HOST) === 'api-eu.geoapify.com'
        && str_contains($config['endpoint'], '{query}')
        && str_contains($config['endpoint'], '{key}')
        && str_contains($configSource, "Env::get('GEOAPIFY_API_KEY'")
        && str_contains($configSource, "Env::get('GEOCODING_API_KEY'")
        && $newKeyConfig['api_key'] === 'new-key-fixture'
        && $legacyKeyConfig['api_key'] === 'legacy-key-fixture'
        && str_contains($exampleEnv, "GEOAPIFY_API_KEY=\n")
        && !preg_match('/GEOAPIFY_API_KEY=[A-Za-z0-9]{16,}/', $exampleEnv)
        && str_contains($submission, 'Powered by Geoapify')
        && str_contains($submission, 'https://www.geoapify.com/')
        && str_contains($privacy, '<strong>Geoapify</strong>')
        && str_contains($privacy, 'api-eu.geoapify.com')
        && str_contains($privacy, 'eingegebene Straße, Hausnummer, Postleitzahl und Ort')
        && str_contains($privacy, 'KEPTAGO LTD')
        && str_contains($operations, 'Auftragsverarbeitungsvereinbarung')
        && str_contains($operations, 'API-Schlüssel vor dem Produktivstart erneuern')
        && Config::mapStyle() === 'https://tiles.openfreemap.org/styles/liberty',
        'Geoapify EU, the local fallback, secret compatibility or the approved map style is not configured safely.'
    );
};
$tests['stand URLs use name and postal code'] = static function (): void {
    assert_true(
        StandSlugService::slugify('Gemüse, Marmelade & Eingemachtes & mehr in Dahme') === 'gemuse-marmelade-eingemachtes-mehr-in-dahme'
        && str_ends_with(StandSlugService::unique('Gemüse in Dahme', '15936'), '-15936'),
        'Readable stand URL does not use the postal code.'
    );
};
$tests['books giveaway category is available'] = static function (): void {
    $seed = file_get_contents(BASE_PATH . '/database/seeds/001_categories.sql');
    $migration = file_get_contents(BASE_PATH . '/database/migrations/016_books_giveaway_category.sql');
    assert_true(
        str_contains($seed, "'buecher-zu-verschenken', 'Bücher (zu verschenken)', '📚'")
        && str_contains($migration, "'buecher-zu-verschenken', 'Bücher (zu verschenken)', '📚'"),
        'The books giveaway category is missing from seed or migration data.'
    );
};
$tests['nuts category is available'] = static function (): void {
    $seed = file_get_contents(BASE_PATH . '/database/seeds/001_categories.sql');
    $migration = file_get_contents(BASE_PATH . '/database/migrations/022_nuts_category.sql');
    assert_true(
        str_contains($seed, "'nuesse', 'Nüsse', '🌰'")
        && str_contains($migration, "'nuesse', 'Nüsse', '🌰'"),
        'The nuts category is missing from seed or migration data.'
    );
};
$tests['commercial product categories are available'] = static function (): void {
    $seed = file_get_contents(BASE_PATH . '/database/seeds/001_categories.sql');
    $migration = file_get_contents(BASE_PATH . '/database/migrations/023_commercial_product_categories.sql');
    foreach (["'grillfleisch', 'Grillfleisch'", "'wuerste', 'Würste'", "'kaese', 'Käse'", "'milch', 'Milch'"] as $category) {
        assert_true(str_contains($seed, $category) && str_contains($migration, $category), 'A commercial product category is missing from seed or migration data.');
    }
};
$tests['commercial wood and game categories are available'] = static function (): void {
    $seed = file_get_contents(BASE_PATH . '/database/seeds/001_categories.sql');
    $migration = file_get_contents(BASE_PATH . '/database/migrations/031_commercial_wood_game_categories.sql');
    foreach (["'holz', 'Holz'", "'wild', 'Wild'"] as $category) {
        assert_true(str_contains($seed, $category) && str_contains($migration, $category), 'A commercial wood or game category is missing from seed or migration data.');
    }
};
$tests['additional commercial product categories are available'] = static function (): void {
    $seed = file_get_contents(BASE_PATH . '/database/seeds/001_categories.sql');
    $migration = file_get_contents(BASE_PATH . '/database/migrations/036_additional_commercial_categories.sql');
    foreach (["'spirituosen', 'Spirituosen'", "'futtermittel', 'Futtermittel'", "'koerbe', 'Körbe'", "'oele', 'Öle'"] as $category) {
        assert_true(str_contains($seed, $category) && str_contains($migration, $category), 'An additional commercial product category is missing from seed or migration data.');
    }
};
$tests['flour and muesli are separate commercial categories'] = static function (): void {
    $seed = file_get_contents(BASE_PATH . '/database/seeds/001_categories.sql');
    $migration = file_get_contents(BASE_PATH . '/database/migrations/037_split_flour_muesli_categories.sql');
    assert_true(
        str_contains($seed, "'mehl', 'Mehl'")
        && str_contains($seed, "'muesli', 'Müsli'")
        && !str_contains($seed, "'mehl-muesli', 'Mehl und Müsli'")
        && str_contains($migration, "'mehl', 'Mehl'")
        && str_contains($migration, "'muesli', 'Müsli'"),
        'Flour and muesli are not separate categories in seed and migration data.'
    );
};
$tests['commercial product categories are excluded from private submissions'] = static function (): void {
    $policy = file_get_contents(BASE_PATH . '/app/Support/CommercialCategoryPolicy.php');
    $view = file_get_contents(BASE_PATH . '/app/Views/submission-form.php');
    $javascript = file_get_contents(BASE_PATH . '/public/assets/js/submission.js');
    $controller = file_get_contents(BASE_PATH . '/app/Controllers/SubmissionController.php');
    $updateController = file_get_contents(BASE_PATH . '/app/Controllers/StandUpdateController.php');
    assert_true(
        str_contains($view, 'data-provider-slug')
        && str_contains($view, 'data-commercial-category')
        && str_contains($view, 'CommercialCategoryPolicy::SLUGS')
        && str_contains($policy, "'holz',")
        && str_contains($policy, "'wild',")
        && str_contains($policy, "'spirituosen',")
        && str_contains($policy, "'futtermittel',")
        && str_contains($policy, "'koerbe',")
        && str_contains($policy, "'oele',")
        && str_contains($policy, "'mehl',")
        && str_contains($policy, "'muesli',")
        && !str_contains($policy, "'mehl-muesli',")
        && str_contains($javascript, "providerSlug !== 'private'")
        && str_contains($javascript, "'holz', 'wild', 'spirituosen', 'futtermittel', 'koerbe', 'oele', 'mehl', 'muesli'")
        && str_contains($controller, "=== 'private' && array_intersect")
        && str_contains($controller, 'CommercialCategoryPolicy::SLUGS')
        && str_contains($updateController, 'CommercialCategoryPolicy::SLUGS'),
        'Private submissions are not consistently protected from commercial product categories.'
    );
};
$tests['craft categories are available to all providers'] = static function (): void {
    $seed = file_get_contents(BASE_PATH . '/database/seeds/001_categories.sql');
    $migration = file_get_contents(BASE_PATH . '/database/migrations/024_craft_categories.sql');
    foreach (["'deko', 'Deko'", "'3d-druck', '3D-Druck'", "'kerzen', 'Kerzen'"] as $category) {
        assert_true(str_contains($seed, $category) && str_contains($migration, $category), 'A craft category is missing from seed or migration data.');
    }
};
$tests['small gifts category is available to all providers'] = static function (): void {
    $seed = file_get_contents(BASE_PATH . '/database/seeds/001_categories.sql');
    $migration = file_get_contents(BASE_PATH . '/database/migrations/068_small_gifts_category.sql');
    $commercialPolicy = file_get_contents(BASE_PATH . '/app/Support/CommercialCategoryPolicy.php');
    assert_true(
        str_contains($seed, "'kleine-geschenke', 'Kleine Geschenke', '🎁', 135")
        && str_contains($migration, "'kleine-geschenke', 'Kleine Geschenke', '🎁', 135, 1")
        && !str_contains($commercialPolicy, "'kleine-geschenke',"),
        'The small gifts category is missing or restricted to commercial providers.'
    );
};
$tests['christmas trees use the existing category and season systems'] = static function (): void {
    $seed = file_get_contents(BASE_PATH . '/database/seeds/001_categories.sql');
    $migration = file_get_contents(BASE_PATH . '/database/migrations/069_christmas_trees_category.sql');
    $commercialPolicy = file_get_contents(BASE_PATH . '/app/Support/CommercialCategoryPolicy.php');
    $window = \App\Services\SeasonCalendar::WINDOWS['weihnachtsbaeume'] ?? null;
    assert_true(
        str_contains($seed, "'weihnachtsbaeume', 'Weihnachtsbäume', '🎄', 145")
        && str_contains($migration, "'weihnachtsbaeume', 'Weihnachtsbäume', '🎄', 145, 1")
        && !str_contains($commercialPolicy, "'weihnachtsbaeume',")
        && $window !== null
        && $window[2] === 11
        && $window[3] === 12
        && ($window[6] ?? false) === true
        && \App\Services\SeasonCalendar::canonicalSearchTerm('Christbaum') === 'Weihnachtsbäume'
        && \App\Services\SeasonCalendar::canonicalSearchTerm('Christbäume') === 'Weihnachtsbäume'
        && \App\Services\SeasonCalendar::canonicalSearchTerm('Tannenbaum') === 'Weihnachtsbäume'
        && \App\Services\SeasonCalendar::canonicalSearchTerm('Tannenbäume') === 'Weihnachtsbäume'
        && \App\Services\SeasonCalendar::canonicalSearchTerm('Weihnachtsbaum') === 'Weihnachtsbäume',
        'Christmas trees are not consistently integrated as an unrestricted seasonal category with hidden search synonyms.'
    );
};
$tests['tannengruen uses the existing category and season systems'] = static function (): void {
    $seed = file_get_contents(BASE_PATH . '/database/seeds/001_categories.sql');
    $migration = file_get_contents(BASE_PATH . '/database/migrations/070_tannengruen_category.sql');
    $commercialPolicy = file_get_contents(BASE_PATH . '/app/Support/CommercialCategoryPolicy.php');
    $window = \App\Services\SeasonCalendar::WINDOWS['tannengruen'] ?? null;
    assert_true(
        str_contains($seed, "'tannengruen', 'Tannengrün', '🌿', 146")
        && str_contains($migration, "'tannengruen', 'Tannengrün', '🌿', 146, 1")
        && !str_contains($commercialPolicy, "'tannengruen',")
        && $window !== null
        && $window[2] === 10
        && $window[3] === 12
        && ($window[6] ?? false) === true
        && \App\Services\SeasonCalendar::canonicalSearchTerm('Tannenzweige') === 'Tannengrün'
        && \App\Services\SeasonCalendar::canonicalSearchTerm('Schnittgrün') === 'Tannengrün'
        && \App\Services\SeasonCalendar::canonicalSearchTerm('Reisig') === 'Tannengrün'
        && \App\Services\SeasonCalendar::canonicalSearchTerm('Tannenreisig') === 'Tannengrün'
        && \App\Services\SeasonCalendar::canonicalSearchTerm('Nadelgrün') === 'Tannengrün',
        'Tannengruen is not consistently integrated as an unrestricted seasonal category with hidden search synonyms.'
    );
};
$tests['verification entry points reuse existing flow'] = static function (): void {
    $layout = file_get_contents(BASE_PATH . '/app/Views/layout.php');
    $detail = file_get_contents(BASE_PATH . '/app/Views/stand-detail.php');
    $providers = file_get_contents(BASE_PATH . '/app/Views/providers.php');
    assert_true(
        str_contains($layout, 'href="/stand-verifizieren">Stand verifizieren</a>')
        && str_contains($detail, 'Stand verifizieren')
        && str_contains($detail, '/stand-verifizieren?stand_id=')
        && str_contains($providers, 'id="stand-verifizieren"')
        && str_contains($providers, 'href="/stand-verifizieren">Stand verifizieren</a>'),
        'Existing verification flow is not linked consistently.'
    );
};

$failed = 0;
foreach ($tests as $name => $test) {
    try { $test(); echo "PASS {$name}\n"; } catch (Throwable $exception) { $failed++; echo "FAIL {$name}: {$exception->getMessage()}\n"; }
}
echo sprintf("%d tests, %d failed\n", count($tests), $failed);
exit($failed === 0 ? 0 : 1);

