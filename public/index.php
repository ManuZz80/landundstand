<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';
require BASE_PATH . '/app/Support/functions.php';
\App\Support\NativeRequest::dispatch();

use App\Controllers\AdminController;
use App\Controllers\ApiController;
use App\Controllers\BugReportController;
use App\Controllers\ConfirmationController;
use App\Controllers\DuplicateSubmissionController;
use App\Controllers\ContactController;
use App\Controllers\ContentController;
use App\Controllers\HomeController;
use App\Controllers\DiscoveryController;
use App\Controllers\ProductLandingController;
use App\Controllers\GeocodingController;
use App\Controllers\LegalController;
use App\Controllers\MediaController;
use App\Controllers\MaterialsController;
use App\Controllers\MonetizationController;
use App\Controllers\OperatorController;
use App\Controllers\SocialCampaignController;
use App\Controllers\OperatorNewsletterController;
use App\Controllers\PublicNewsletterController;
use App\Controllers\FollowerController;
use App\Controllers\ProviderController;
use App\Controllers\QrController;
use App\Controllers\QrShortlinkController;
use App\Controllers\ReportController;
use App\Controllers\ShopOfferController;
use App\Controllers\StandController;
use App\Controllers\NewsLikeController;
use App\Controllers\StandReviewController;
use App\Controllers\AdminStandReviewController;
use App\Controllers\StandUpdateController;
use App\Controllers\SubmissionController;
use App\Controllers\VerificationController;
use App\Controllers\SesEventController;
use App\Controllers\AdminVerificationController;
use App\Controllers\AdminStandUpdateController;
use App\Controllers\AdminLabelFontController;
use App\Controllers\AdminLabelTemplateController;
use App\Controllers\LabelDesignerController;
use App\Support\Database;
use App\Support\Config;
use App\Support\ContentSecurityPolicy;
use App\Support\DiscoveryHeaders;
use App\Support\RequestSizeGuard;
use App\Support\View;
use App\Services\SitemapService;
use App\Services\RobotsService;
use App\Services\SeoService;

$requestMethod = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$routeMethod = $requestMethod === 'HEAD' ? 'GET' : $requestMethod;
$method = $routeMethod;
if ($requestMethod === 'HEAD') {
    ob_start(static fn (string $body): string => '');
}
$requestPath = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
// Both associated domains must answer Apple's request before canonical-host redirects.
if ($requestPath === \App\Support\AppleAppSiteAssociation::PATH) {
    \App\Support\AppleAppSiteAssociation::send($requestMethod);
    return;
}
$path = $requestPath;
$path = '/' . trim($path, '/');
if ($path === '//') $path = '/';
if (SeoService::isTechnicalEndpoint($path)) header('X-Robots-Tag: noindex, nofollow');
ContentSecurityPolicy::send($path);
if (preg_match('#^/(betreiber/(?:anmelden|einladung)|betreiber-newsletter/(?:abmelden|one-click-abmelden)|newsletter/(?:bestaetigen|abmelden|one-click-abmelden)|doppelmeldung|folgen/(bestaetigen|abmelden|one-click-abmelden)|admin-zugang/passwort)/[a-f0-9]{64}$#', $path)) {
    header('Referrer-Policy: no-referrer');
}
if (preg_match('#^/(betreiber-login|betreiber/|betreiber-newsletter/|newsletter/(?:bestaetigen|abmelden|one-click-abmelden)/|doppelmeldung/|admin(/|$)|admin-zugang/passwort/|folgen/(bestaetigen|abmelden|one-click-abmelden)/|stand/[a-z0-9-]+/verwalten(/|$))#', $path)) {
    header('Cache-Control: no-store, private');
    header('Referrer-Policy: no-referrer');
}

if (in_array($method, ['GET', 'HEAD'], true)) {
    $hasTrailingSlash = $requestPath !== '/' && str_ends_with($requestPath, '/');
    $isProduction = (\App\Support\Env::get('APP_ENV', 'production') ?? 'production') === 'production';
    if ($isProduction && $path !== '/health') {
        $canonicalParts = parse_url(Config::publicUrl());
        $requestHost = strtolower(preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));
        $forwardedProto = strtolower(trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
        $cfVisitor = json_decode((string) ($_SERVER['HTTP_CF_VISITOR'] ?? ''), true);
        $requestScheme = strtolower((string) ($cfVisitor['scheme'] ?? ($forwardedProto !== '' ? $forwardedProto : (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http'))));
        if ($hasTrailingSlash || $requestHost !== strtolower((string) ($canonicalParts['host'] ?? '')) || $requestScheme !== 'https') {
            $target = Config::publicUrl() . $path . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');
            header('Location: ' . $target, true, 301);
            return;
        }
    } elseif ($hasTrailingSlash) {
        $target = $path . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');
        header('Location: ' . $target, true, 301);
        return;
    }
}

if ($path === '/' && in_array($requestMethod, ['GET', 'HEAD'], true)) {
    DiscoveryHeaders::sendHomepage();
}

if ($method === 'POST' && RequestSizeGuard::exceeded()) {
    http_response_code(413);
    View::render('errors/message', ['message' => 'Die übertragenen Dateien sind zusammen zu groß. Bitte wähle kleinere Fotos und versuche es erneut.'], 'Upload zu groß');
    return;
}

try {
    if ($method === 'GET' && $path === '/app-pruefung') (new \App\Controllers\MobileChallengeController())->show();
    elseif ($method === 'POST' && $path === '/webhooks/aws-ses') (new SesEventController())->receive();
    elseif ($method === 'GET' && preg_match('#^/q/([atfhks])$#', $path, $m)) (new QrShortlinkController())->redirect($m[1]);
    elseif ($method === 'GET' && $path === '/') (new HomeController())->index();
    elseif ($method === 'POST' && preg_match('#^/stand/([a-z0-9-]+)/verwalten/saisonprodukte$#',$path,$m)) (new OperatorController())->saveSeasonProducts($m[1]);
    elseif ($method === 'POST' && preg_match('#^/stand/([a-z0-9-]+)/verwalten/status$#', $path, $m)) (new OperatorController())->saveOperation($m[1]);
    elseif ($method === 'GET' && $path === '/neuigkeiten') (new HomeController())->news();
    elseif ($method === 'GET' && $path === '/saisonkalender') (new DiscoveryController())->seasons();
    elseif ($method === 'GET' && $path === '/routenplaner') (new DiscoveryController())->planner();
    elseif ($method === 'GET' && $path === '/lieblingsstaende') (new DiscoveryController())->favorites();
    elseif ($method === 'GET' && $path === '/stand-des-monats') (new DiscoveryController())->awards();
    elseif ($method === 'POST' && $path === '/api/routenplan') (new \App\Controllers\RouteController())->handle();
    elseif ($method === 'GET' && $path === '/api/lieblingsstaende') (new DiscoveryController())->resolveFavorites();
    elseif ($method === 'GET' && $path === '/funktionen') (new HomeController())->features();
    elseif ($method === 'GET' && in_array($path, ['/eier-kaufen-brandenburg', '/honig-kaufen-brandenburg', '/marmelade-kaufen-brandenburg', '/gemuese-kaufen-brandenburg', '/weihnachtsbaeume-kaufen-brandenburg', '/tannengruen-kaufen-brandenburg'], true)) (new ProductLandingController())->show($path);
    elseif ($method === 'GET' && $path === '/newsletter') (new PublicNewsletterController())->form();
    elseif ($method === 'POST' && $path === '/newsletter') (new PublicNewsletterController())->subscribe();
    elseif ($method === 'GET' && preg_match('#^/newsletter/bestaetigen/([a-f0-9]{64})$#', $path, $m)) (new PublicNewsletterController())->confirm($m[1]);
    elseif ($method === 'GET' && preg_match('#^/newsletter/abmelden/([a-f0-9]{64})$#', $path, $m)) (new PublicNewsletterController())->unsubscribeForm($m[1]);
    elseif ($method === 'POST' && preg_match('#^/newsletter/abmelden/([a-f0-9]{64})$#', $path, $m)) (new PublicNewsletterController())->unsubscribe($m[1]);
    elseif ($method === 'POST' && preg_match('#^/newsletter/one-click-abmelden/([a-f0-9]{64})$#', $path, $m)) (new PublicNewsletterController())->oneClickUnsubscribe($m[1]);
    elseif ($path === '/api/v1' || str_starts_with($path, '/api/v1/')) (new \App\Controllers\MobileApiController())->handle($path, $method);
    elseif ($method === 'GET' && $path === '/api/places') (new ApiController())->places();
    elseif ($method === 'GET' && $path === '/api/stands') (new ApiController())->stands();
    elseif ($method === 'GET' && $path === '/api/etiketten-schriften') (new LabelDesignerController())->fonts();
    elseif ($method === 'GET' && $path === '/api/etiketten-vorlagen') (new LabelDesignerController())->templates();
    elseif ($method === 'GET' && $path === '/api/etiketten-vorlagen/suche') (new LabelDesignerController())->searchTemplates();
    elseif ($method === 'POST' && $path === '/api/geocode') (new GeocodingController())->search();
    elseif ($method === 'POST' && $path === '/api/reverse-geocode') (new GeocodingController())->reverse();
    elseif ($method === 'GET' && $path === '/stand-melden') (new SubmissionController())->create();
    elseif ($method === 'POST' && $path === '/stand-melden') (new SubmissionController())->store();
    elseif ($method === 'GET' && $path === '/stand-melden/erfolg') (new SubmissionController())->success();
    elseif ($method === 'GET' && preg_match('#^/bestaetigen/([a-f0-9]{64})$#', $path, $m)) (new ConfirmationController())->confirm($m[1]);
    elseif ($method === 'GET' && preg_match('#^/doppelmeldung/([a-f0-9]{64})$#', $path, $m)) (new DuplicateSubmissionController())->form($m[1]);
    elseif ($method === 'POST' && preg_match('#^/doppelmeldung/([a-f0-9]{64})$#', $path, $m)) (new DuplicateSubmissionController())->resolve($m[1]);
    elseif ($method === 'GET' && preg_match('#^/stand/([a-z0-9-]+)/aktualisieren$#', $path, $m)) (new StandUpdateController())->form($m[1]);
    elseif ($method === 'POST' && preg_match('#^/stand/([a-z0-9-]+)/aktualisieren$#', $path, $m)) (new StandUpdateController())->store($m[1]);
    elseif ($method === 'GET' && preg_match('#^/stand-aktualisierung/bestaetigen/([a-f0-9]{64})$#', $path, $m)) (new StandUpdateController())->confirm($m[1]);
    elseif ($method === 'GET' && $path === '/betreiber-login') (new OperatorController())->globalLoginForm();
    elseif ($method === 'POST' && $path === '/betreiber-login') (new OperatorController())->globalLogin();
    elseif ($method === 'GET' && preg_match('#^/stand/([a-z0-9-]+)/verwalten/anmelden$#', $path, $m)) (new OperatorController())->loginForm($m[1]);
    elseif ($method === 'POST' && preg_match('#^/stand/([a-z0-9-]+)/verwalten/anmelden$#', $path, $m)) (new OperatorController())->login($m[1]);
    elseif ($method === 'POST' && preg_match('#^/stand/([a-z0-9-]+)/verwalten/abmelden$#', $path, $m)) (new OperatorController())->logout($m[1]);
    elseif ($method === 'POST' && preg_match('#^/stand/([a-z0-9-]+)/verwalten/newsletter$#', $path, $m)) (new OperatorController())->updateNewsletter($m[1]);
    elseif ($method === 'GET' && preg_match('#^/stand/([a-z0-9-]+)/verwalten/zugang$#', $path, $m)) (new OperatorController())->requestForm($m[1]);
    elseif ($method === 'POST' && preg_match('#^/stand/([a-z0-9-]+)/verwalten/zugang$#', $path, $m)) (new OperatorController())->requestAccess($m[1]);
    elseif ($method === 'GET' && preg_match('#^/betreiber/einladung/([a-f0-9]{64})$#', $path, $m)) (new OperatorController())->invitationForm($m[1]);
    elseif ($method === 'POST' && preg_match('#^/betreiber/einladung/([a-f0-9]{64})$#', $path, $m)) (new OperatorController())->confirmInvitation($m[1]);
    elseif ($method === 'GET' && preg_match('#^/betreiber/anmelden/([a-f0-9]{64})$#', $path, $m)) (new OperatorController())->tokenForm($m[1]);
    elseif ($method === 'POST' && preg_match('#^/betreiber/anmelden/([a-f0-9]{64})$#', $path, $m)) (new OperatorController())->consumeLink($m[1]);
    elseif ($method === 'GET' && preg_match('#^/betreiber-newsletter/abmelden/([a-f0-9]{64})$#', $path, $m)) (new OperatorNewsletterController())->unsubscribeForm($m[1]);
    elseif ($method === 'POST' && preg_match('#^/betreiber-newsletter/abmelden/([a-f0-9]{64})$#', $path, $m)) (new OperatorNewsletterController())->unsubscribe($m[1]);
    elseif ($method === 'POST' && preg_match('#^/betreiber-newsletter/one-click-abmelden/([a-f0-9]{64})$#', $path, $m)) (new OperatorNewsletterController())->oneClickUnsubscribe($m[1]);
    elseif ($method === 'GET' && $path === '/admin/social-kampagne') (new SocialCampaignController())->admin();
    elseif ($method === 'GET' && preg_match('#^/stand/([a-z0-9-]+)/verwalten/social/daten$#', $path, $m)) (new SocialCampaignController())->data($m[1]);
    elseif ($method === 'POST' && preg_match('#^/stand/([a-z0-9-]+)/verwalten/social/(ereignis|upload|hinweis)$#', $path, $m)) (new SocialCampaignController())->write($m[1], $m[2]);
    elseif ($method === 'GET' && preg_match('#^/stand/([a-z0-9-]+)/verwalten/social/bild/(gallery|upload)/(\d+)\.(webp|png)$#', $path, $m)) (new SocialCampaignController())->image($m[1], $m[2], (int) $m[3], $m[4]);
    elseif ($method === 'GET' && preg_match('#^/stand/([a-z0-9-]+)/verwalten$#', $path, $m)) (new OperatorController())->dashboard($m[1]);
    elseif ($method === 'POST' && preg_match('#^/stand/([a-z0-9-]+)/verwalten/speichern$#', $path, $m)) (new OperatorController())->saveDashboard($m[1]);
    elseif ($method === 'GET' && preg_match('#^/stand/([a-z0-9-]+)/verwalten/neuigkeiten/entwurf-bild$#', $path, $m)) (new OperatorController())->newsDraftImage($m[1]);
    elseif ($method === 'POST' && preg_match('#^/stand/([a-z0-9-]+)/verwalten/massenimport/freischaltung$#', $path, $m)) (new OperatorController())->requestBulkImport($m[1]);
    elseif ($method === 'GET' && preg_match('#^/stand/([a-z0-9-]+)/verwalten/massenimport$#', $path, $m)) (new OperatorController())->bulkImportForm($m[1]);
    elseif ($method === 'POST' && preg_match('#^/stand/([a-z0-9-]+)/verwalten/massenimport$#', $path, $m)) (new OperatorController())->submitBulkImport($m[1]);
    elseif ($method === 'POST' && preg_match('#^/stand/([a-z0-9-]+)/verwalten/details$#', $path, $m)) (new OperatorController())->updateStand($m[1]);
    elseif ($method === 'POST' && preg_match('#^/stand/([a-z0-9-]+)/verwalten/bio-zertifizierung$#', $path, $m)) (new OperatorController())->updateOrganicCertification($m[1]);
    elseif ($method === 'POST' && preg_match('#^/stand/([a-z0-9-]+)/verwalten/veranstaltungen$#', $path, $m)) (new OperatorController())->createEvent($m[1]);
    elseif ($method === 'POST' && preg_match('#^/stand/([a-z0-9-]+)/verwalten/veranstaltungen/(\d+)/loeschen$#', $path, $m)) (new OperatorController())->removeEvent($m[1], (int) $m[2]);
    elseif ($method === 'POST' && preg_match('#^/stand/([a-z0-9-]+)/verwalten/verkaufstermine/ausfall$#', $path, $m)) (new OperatorController())->cancelRouteDate($m[1]);
    elseif ($method === 'POST' && preg_match('#^/stand/([a-z0-9-]+)/verwalten/verkaufstermine/ausfall/(\d+)/loeschen$#', $path, $m)) (new OperatorController())->removeRouteException($m[1], (int) $m[2]);
    elseif ($method === 'POST' && preg_match('#^/stand/([a-z0-9-]+)/verwalten/zahlungen$#', $path, $m)) (new OperatorController())->updatePayments($m[1]);
    elseif ($method === 'GET' && preg_match('#^/stand/([a-z0-9-]+)/verwalten/zahlungsschild/(paypal|wero)$#', $path, $m)) (new OperatorController())->paymentSign($m[1], $m[2]);
    elseif ($method === 'GET' && preg_match('#^/stand/([a-z0-9-]+)/verwalten/wero-qr\.webp$#', $path, $m)) (new OperatorController())->weroQr($m[1]);
    elseif ($method === 'POST' && preg_match('#^/stand/([a-z0-9-]+)/verwalten/bilder$#', $path, $m)) (new OperatorController())->uploadPhoto($m[1]);
    elseif ($method === 'POST' && preg_match('#^/stand/([a-z0-9-]+)/verwalten/bilder/(\d+)/drehen$#', $path, $m)) (new OperatorController())->rotatePhoto($m[1], (int) $m[2]);
    elseif ($method === 'POST' && preg_match('#^/stand/([a-z0-9-]+)/verwalten/bilder/(\d+)/hauptbild$#', $path, $m)) (new OperatorController())->setPrimaryPhoto($m[1], (int) $m[2]);
    elseif ($method === 'POST' && preg_match('#^/stand/([a-z0-9-]+)/verwalten/bilder/(\d+)/verschieben$#', $path, $m)) (new OperatorController())->movePhoto($m[1], (int) $m[2]);
    elseif ($method === 'POST' && preg_match('#^/stand/([a-z0-9-]+)/verwalten/bilder/(\d+)/loeschen$#', $path, $m)) (new OperatorController())->deletePhoto($m[1], (int) $m[2]);
    elseif ($method === 'POST' && preg_match('#^/stand/([a-z0-9-]+)/verwalten/auffuellen$#', $path, $m)) (new OperatorController())->restock($m[1]);
    elseif ($method === 'POST' && preg_match('#^/stand/([a-z0-9-]+)/verwalten/neuigkeiten$#', $path, $m)) (new OperatorController())->createNews($m[1]);
    elseif ($method === 'POST' && preg_match('#^/stand/([a-z0-9-]+)/verwalten/neuigkeiten/fester-hinweis$#', $path, $m)) (new OperatorController())->updateFixedNews($m[1]);
    elseif ($method === 'POST' && preg_match('#^/stand/([a-z0-9-]+)/verwalten/neuigkeiten/(\d+)$#', $path, $m)) (new OperatorController())->updateNews($m[1], (int) $m[2]);
    elseif ($method === 'POST' && preg_match('#^/stand/([a-z0-9-]+)/verwalten/neuigkeiten/(\d+)/erneut-veroeffentlichen$#', $path, $m)) (new OperatorController())->republishNews($m[1], (int) $m[2]);
    elseif ($method === 'POST' && preg_match('#^/stand/([a-z0-9-]+)/verwalten/neuigkeiten/(\d+)/loeschen$#', $path, $m)) (new OperatorController())->deleteNews($m[1], (int) $m[2]);
    elseif ($method === 'POST' && preg_match('#^/stand/([a-z0-9-]+)/verwalten/gemeinsam/einladen$#', $path, $m)) (new OperatorController())->inviteCoOperator($m[1]);
    elseif ($method === 'POST' && preg_match('#^/stand/([a-z0-9-]+)/verwalten/gemeinsam/erneut-senden$#', $path, $m)) (new OperatorController())->resendCoOperator($m[1]);
    elseif ($method === 'POST' && preg_match('#^/stand/([a-z0-9-]+)/verwalten/gemeinsam/entfernen$#', $path, $m)) (new OperatorController())->removeCoOperator($m[1]);
    elseif ($method === 'POST' && preg_match('#^/stand/([a-z0-9-]+)/folgen$#', $path, $m)) (new FollowerController())->subscribe($m[1]);
    elseif ($method === 'GET' && preg_match('#^/folgen/bestaetigen/([a-f0-9]{64})$#', $path, $m)) (new FollowerController())->confirmForm($m[1]);
    elseif ($method === 'POST' && preg_match('#^/folgen/bestaetigen/([a-f0-9]{64})$#', $path, $m)) (new FollowerController())->confirm($m[1]);
    elseif ($method === 'GET' && preg_match('#^/folgen/abmelden/([a-f0-9]{64})$#', $path, $m)) (new FollowerController())->unsubscribeForm($m[1]);
    elseif ($method === 'POST' && preg_match('#^/folgen/abmelden/([a-f0-9]{64})$#', $path, $m)) (new FollowerController())->unsubscribe($m[1]);
    elseif ($method === 'POST' && preg_match('#^/folgen/one-click-abmelden/([a-f0-9]{64})$#', $path, $m)) (new FollowerController())->oneClickUnsubscribe($m[1]);
    elseif ($method === 'POST' && preg_match('#^/stand/([a-z0-9-]+)/neuigkeiten/(\d+)/like$#', $path, $m)) (new NewsLikeController())->toggle($m[1], (int) $m[2]);
    elseif ($method === 'GET' && preg_match('#^/stand/([a-z0-9-]+)$#', $path, $m)) (new StandController())->show($m[1]);
    elseif ($method === 'GET' && preg_match('#^/stand/id/([A-Z0-9]{26})$#', $path, $m)) (new StandController())->showByPublicId($m[1]);
    elseif ($method === 'GET' && preg_match('#^/qr/stand/([A-Za-z0-9]{1,26})\.png$#D', $path, $m)) (new QrController())->stand($m[1]);
    elseif ($method === 'GET' && $path === '/qr/land-und-stand.svg') (new QrController())->platform();
    elseif ($method === 'GET' && preg_match('#^/media/stand-photo/(\d+)\.webp$#', $path, $m)) (new MediaController())->photo((int) $m[1]);
    elseif ($method === 'GET' && preg_match('#^/media/stand-photo/(\d+)/thumbnail\.webp$#', $path, $m)) (new MediaController())->photoThumbnail((int) $m[1]);
    elseif ($method === 'GET' && preg_match('#^/media/stand-news/(\d+)\.webp$#', $path, $m)) (new MediaController())->newsPhoto((int) $m[1]);
    elseif ($method === 'POST' && preg_match('#^/stand/([a-z0-9-]+)/melden$#', $path, $m)) (new ReportController())->store($m[1]);
    elseif ($method === 'POST' && preg_match('#^/stand/([a-z0-9-]+)/bewerten$#', $path, $m)) (new StandReviewController())->store($m[1]);
    elseif ($method === 'GET' && preg_match('#^/bewertung/bestaetigen/([a-f0-9]{64})$#', $path, $m)) (new StandReviewController())->confirm($m[1]);
    elseif ($method === 'POST' && preg_match('#^/stand/([a-z0-9-]+)/bewertungen/melden$#', $path, $m)) (new StandReviewController())->report($m[1]);
    elseif ($method === 'POST' && preg_match('#^/stand/id/([A-Z0-9]{26})/kontakt$#', $path, $m)) (new ContactController())->send($m[1]);
    elseif ($method === 'GET' && $path === '/rechtliches') (new LegalController())->overview();
    elseif ($method === 'GET' && $path === '/rechtliches/private-verkaufsstaende-brandenburg') (new LegalController())->privateStands();
    elseif ($method === 'GET' && $path === '/hinweise') { header('Location: /rechtliches', true, 301); }
    elseif ($method === 'GET' && $path === '/fuer-anbieter') (new ProviderController())->index();
    elseif ($method === 'POST' && $path === '/angebote/a5-aufsteller') (new ShopOfferController())->redirectA5ToShop();
    elseif ($method === 'POST' && $path === '/angebote/a6-aufsteller') (new ShopOfferController())->redirectA6ToShop();
    elseif ($method === 'POST' && $path === '/api/shop-angebote/a5-aufsteller/validieren') (new ShopOfferController())->validateA5();
    elseif ($method === 'POST' && $path === '/api/shop-angebote/a6-aufsteller/validieren') (new ShopOfferController())->validateA6();
    elseif ($method === 'GET' && $path === '/markenmaterial') (new MaterialsController())->index();
    elseif ($method === 'GET' && $path === '/etiketten-generator') (new LabelDesignerController())->index();
    elseif ($method === 'POST' && $path === '/markenmaterial') (new MaterialsController())->emailFiles();
    elseif ($method === 'GET' && $path === '/markenmaterialien') { header('Location: /markenmaterial', true, 301); }
    elseif ($method === 'GET' && $path === '/ueber-uns') (new ContentController())->about();
    elseif ($method === 'GET' && $path === '/fragen-und-antworten') (new ContentController())->faq();
    elseif ($method === 'GET' && $path === '/kontakt') (new ContentController())->contact();
    elseif ($method === 'GET' && $path === '/fehler-melden') (new BugReportController())->form();
    elseif ($method === 'POST' && $path === '/fehler-melden') (new BugReportController())->submit();
    elseif ($method === 'GET' && $path === '/api-dokumentation') (new ContentController())->apiDocumentation();
    elseif ($method === 'GET' && $path === '/stand-verifizieren') (new VerificationController())->requestForm();
    elseif ($method === 'POST' && $path === '/stand-verifizieren') (new VerificationController())->requestAccess();
    elseif ($method === 'GET' && preg_match('#^/stand-verifizieren/([a-f0-9]{64})$#', $path, $m)) (new VerificationController())->uploadForm($m[1]);
    elseif ($method === 'POST' && preg_match('#^/stand-verifizieren/([a-f0-9]{64})$#', $path, $m)) (new VerificationController())->upload($m[1]);
    elseif ($method === 'GET' && $path === '/rechtliches/eier-brandenburg') (new LegalController())->eggs();
    elseif ($method === 'GET' && preg_match('#^/rechtliches/([a-z-]+)$#', $path, $m)) (new LegalController())->placeholder($m[1]);
    elseif ($method === 'GET' && $path === '/admin/login') (new AdminController())->loginForm();
    elseif ($method === 'GET' && $path === '/admin/passwort-vergessen') (new AdminController())->forgotPasswordForm();
    elseif ($method === 'POST' && $path === '/admin/passwort-vergessen') (new AdminController())->requestPasswordReset();
    elseif ($method === 'GET' && preg_match('#^/admin/passwort-neu/([a-f0-9]{64})$#', $path, $m)) (new AdminController())->resetPasswordForm($m[1]);
    elseif ($method === 'POST' && preg_match('#^/admin/passwort-neu/([a-f0-9]{64})$#', $path, $m)) (new AdminController())->resetPassword($m[1]);
    elseif ($method === 'GET' && preg_match('#^/admin-zugang/passwort/([a-f0-9]{64})$#', $path, $m)) (new AdminController())->passwordRetrievalForm($m[1]);
    elseif ($method === 'POST' && preg_match('#^/admin-zugang/passwort/([a-f0-9]{64})$#', $path, $m)) (new AdminController())->retrievePassword($m[1]);
    elseif ($method === 'POST' && $path === '/admin/login') (new AdminController())->login();
    elseif ($method === 'POST' && $path === '/admin/logout') (new AdminController())->logout();
    elseif ($method === 'GET' && $path === '/admin') (new AdminController())->dashboard();
    elseif ($method === 'GET' && $path === '/admin/system/administratoren') (new AdminController())->administrators();
    elseif ($method === 'GET' && $path === '/admin/system/massenimporte') (new \App\Controllers\AdminBulkImportController())->index();
    elseif ($method === 'POST' && preg_match('#^/admin/system/massenimporte/freischaltungen/(\d+)$#', $path, $m)) (new \App\Controllers\AdminBulkImportController())->decideAccess((int) $m[1]);
    elseif ($method === 'POST' && preg_match('#^/admin/system/massenimporte/vorgaenge/(\d+)$#', $path, $m)) (new \App\Controllers\AdminBulkImportController())->decideBatch((int) $m[1]);
    elseif ($method === 'GET' && $path === '/admin/bewertungen') (new AdminStandReviewController())->index();
    elseif ($method === 'POST' && preg_match('#^/admin/bewertungen/(\d+)$#', $path, $m)) (new AdminStandReviewController())->moderate((int) $m[1]);
    elseif ($method === 'POST' && preg_match('#^/admin/bewertungen/(\d+)/loeschen$#', $path, $m)) (new AdminStandReviewController())->delete((int) $m[1]);
    elseif ($method === 'POST' && preg_match('#^/admin/bewertungen/meldungen/(\d+)$#', $path, $m)) (new AdminStandReviewController())->moderateReport((int) $m[1]);
    elseif ($method === 'POST' && $path === '/admin/system/administratoren') (new AdminController())->createAdministrator();
    elseif ($method === 'POST' && preg_match('#^/admin/system/administratoren/(\d+)/status$#', $path, $m)) (new AdminController())->updateAdministratorStatus((int) $m[1]);
    elseif ($method === 'POST' && preg_match('#^/admin/system/administratoren/(\d+)/name$#', $path, $m)) (new AdminController())->updateAdministratorName((int) $m[1]);
    elseif ($method === 'POST' && preg_match('#^/admin/system/administratoren/(\d+)/loeschen$#', $path, $m)) (new AdminController())->deleteAdministrator((int) $m[1]);
    elseif ($method === 'GET' && $path === '/admin/system/betreiber-mitteilungen') (new \App\Controllers\AdminOperatorBroadcastController())->index();
    elseif ($method === 'POST' && $path === '/admin/system/betreiber-mitteilungen') (new \App\Controllers\AdminOperatorBroadcastController())->create();
    elseif ($method === 'POST' && $path === '/admin/system/betreiber-mitteilungen/testmail') (new \App\Controllers\AdminOperatorBroadcastController())->testMail();
    elseif ($method === 'GET' && $path === '/admin/system/email-historie') (new \App\Controllers\AdminMailHistoryController())->index();
    elseif ($method === 'GET' && $path === '/admin/system/email-zustelltest') (new \App\Controllers\AdminMailHistoryController())->deliveryTest();
    elseif ($method === 'POST' && $path === '/admin/system/email-zustelltest') (new \App\Controllers\AdminMailHistoryController())->sendDeliveryTest();
    elseif ($method === 'GET' && $path === '/admin/system/email-historie/export') (new \App\Controllers\AdminMailHistoryController())->export();
    elseif ($method === 'GET' && preg_match('#^/admin/system/email-historie/(\d+)$#', $path, $m)) (new \App\Controllers\AdminMailHistoryController())->detail((int) $m[1]);
    elseif ($method === 'GET' && $path === '/admin/system/newsletter') (new \App\Controllers\AdminOperatorBroadcastController())->index();
    elseif ($method === 'POST' && $path === '/admin/system/newsletter') (new \App\Controllers\AdminOperatorBroadcastController())->create();
    elseif ($method === 'POST' && $path === '/admin/system/newsletter/testmail') (new \App\Controllers\AdminOperatorBroadcastController())->testMail();
    elseif ($method === 'GET' && $path === '/admin/system/monetarisierung') (new MonetizationController())->edit();
    elseif ($method === 'POST' && $path === '/admin/system/monetarisierung') (new MonetizationController())->update();
    elseif ($method === 'GET' && $path === '/admin/system/etiketten-schriften') (new AdminLabelFontController())->index();
    elseif ($method === 'POST' && preg_match('#^/admin/system/etiketten-schriften/([a-f0-9]{24})$#', $path, $m)) (new AdminLabelFontController())->update($m[1]);
    elseif ($method === 'GET' && $path === '/admin/system/etiketten-vorlagen') (new AdminLabelTemplateController())->index();
    elseif ($method === 'POST' && $path === '/admin/system/etiketten-vorlagen/import/vorschau') (new AdminLabelTemplateController())->previewImport();
    elseif ($method === 'POST' && $path === '/admin/system/etiketten-vorlagen/import/uebernehmen') (new AdminLabelTemplateController())->commitImport();
    elseif ($method === 'POST' && preg_match('#^/admin/system/etiketten-vorlagen/(\d+)/status$#', $path, $m)) (new AdminLabelTemplateController())->updateStatus((int) $m[1]);
    elseif ($method === 'GET' && $path === '/admin/verifizierungen') (new AdminVerificationController())->index();
    elseif ($method === 'GET' && preg_match('#^/admin/verifizierungen/(\d+)$#', $path, $m)) (new AdminVerificationController())->show((int) $m[1]);
    elseif ($method === 'POST' && preg_match('#^/admin/verifizierungen/(\d+)$#', $path, $m)) (new AdminVerificationController())->update((int) $m[1]);
    elseif ($method === 'GET' && preg_match('#^/admin/verifizierungen/(\d+)/foto\.webp$#', $path, $m)) (new MediaController())->verificationProof((int) $m[1]);
    elseif ($method === 'GET' && preg_match('#^/admin/stand-aktualisierungen/foto/(\d+)\.webp$#', $path, $m)) (new MediaController())->standUpdatePhoto((int) $m[1]);
    elseif ($method === 'GET' && preg_match('#^/admin/standfotos/(\d+)\.webp$#', $path, $m)) (new MediaController())->adminStandPhoto((int) $m[1]);
    elseif ($method === 'GET' && preg_match('#^/admin/stands/(\d+)$#', $path, $m)) (new AdminController())->showStand((int) $m[1]);
    elseif ($method === 'POST' && preg_match('#^/admin/stands/(\d+)/details$#', $path, $m)) (new AdminController())->updateDetails((int) $m[1]);
    elseif ($method === 'POST' && preg_match('#^/admin/stands/(\d+)/bio-zertifizierung$#', $path, $m)) (new AdminController())->updateOrganicCertification((int) $m[1]);
    elseif ($method === 'POST' && preg_match('#^/admin/stands/(\d+)/meldungen/(\d+)$#', $path, $m)) (new AdminController())->reviewReport((int) $m[1], (int) $m[2]);
    elseif ($method === 'POST' && preg_match('#^/admin/stands/(\d+)/verification-status$#', $path, $m)) (new AdminController())->updateVerificationStatus((int) $m[1]);
    elseif ($method === 'POST' && preg_match('#^/admin/stands/(\d+)/fotos/upload$#', $path, $m)) (new AdminController())->uploadPhoto((int) $m[1]);
    elseif ($method === 'POST' && preg_match('#^/admin/stands/(\d+)/fotos/(\d+)/rotate$#', $path, $m)) (new AdminController())->rotatePhoto((int) $m[1], (int) $m[2]);
    elseif ($method === 'POST' && preg_match('#^/admin/stands/(\d+)/fotos/(\d+)/delete$#', $path, $m)) (new AdminController())->deletePhoto((int) $m[1], (int) $m[2]);
    elseif ($method === 'POST' && preg_match('#^/admin/stands/(\d+)/neuigkeiten/(\d+)/remove$#', $path, $m)) (new AdminController())->removeNews((int) $m[1], (int) $m[2]);
    elseif ($method === 'POST' && preg_match('#^/admin/stands/(\d+)/operator-authorize$#', $path, $m)) (new AdminController())->authorizeOperator((int) $m[1]);
    elseif ($method === 'POST' && preg_match('#^/admin/stands/(\d+)/manual-confirmation$#', $path, $m)) (new AdminController())->confirmOperatorManually((int) $m[1]);
    elseif ($method === 'POST' && preg_match('#^/admin/stands/(\d+)/co-operator/invite$#', $path, $m)) (new AdminController())->inviteCoOperator((int) $m[1]);
    elseif ($method === 'POST' && preg_match('#^/admin/stands/(\d+)/co-operator/resend$#', $path, $m)) (new AdminController())->resendCoOperator((int) $m[1]);
    elseif ($method === 'POST' && preg_match('#^/admin/stands/(\d+)/co-operator/remove$#', $path, $m)) (new AdminController())->removeCoOperator((int) $m[1]);
    elseif ($method === 'POST' && preg_match('#^/admin/stands/(\d+)/resend-confirmation$#', $path, $m)) (new AdminController())->resendConfirmation((int) $m[1]);
    elseif ($method === 'POST' && preg_match('#^/admin/stands/(\d+)/duplicate-review$#', $path, $m)) (new AdminController())->reviewLegacyDuplicate((int) $m[1]);
    elseif ($method === 'POST' && preg_match('#^/admin/stands/(\d+)/removal-review$#', $path, $m)) (new AdminController())->reviewRemoval((int) $m[1]);
    elseif ($method === 'POST' && preg_match('#^/admin/stands/(\d+)/removal-restore$#', $path, $m)) (new AdminController())->restoreRemoval((int) $m[1]);
    elseif ($method === 'POST' && preg_match('#^/admin/stands/(\d+)/consent$#', $path, $m)) (new AdminController())->updateConsent((int) $m[1]);
    elseif ($method === 'POST' && preg_match('#^/admin/stands/(\d+)/status$#', $path, $m)) (new AdminController())->updateStatus((int) $m[1]);
    elseif ($method === 'POST' && preg_match('#^/admin/stands/(\d+)/eggs$#', $path, $m)) (new AdminController())->updateEggReview((int) $m[1]);
    elseif ($method === 'POST' && preg_match('#^/admin/stands/(\d+)/delete$#', $path, $m)) (new AdminController())->deleteStand((int) $m[1]);
    elseif ($method === 'POST' && preg_match('#^/admin/stand-aktualisierungen/(\d+)/review$#', $path, $m)) (new AdminStandUpdateController())->review((int) $m[1]);
    elseif ($method === 'POST' && preg_match('#^/admin/stand-aktualisierungen/(\d+)/resend$#', $path, $m)) (new AdminStandUpdateController())->resend((int) $m[1]);
    elseif ($method === 'POST' && preg_match('#^/admin/provider-types/(\d+)$#', $path, $m)) (new AdminController())->updateProviderType((int) $m[1]);
    elseif ($method === 'GET' && $path === '/health') {
        header('Content-Type: application/json; charset=utf-8');
        Database::connection()->query('SELECT 1');
        echo json_encode(['status' => 'ok']);
    } elseif ($method === 'GET' && $path === '/robots.txt') {
        header('Content-Type: text/plain; charset=utf-8');
        header('Cache-Control: no-store, max-age=0');
        echo RobotsService::content();
    } elseif ($method === 'GET' && $path === '/sitemap.xml') {
        header('Content-Type: application/xml; charset=utf-8');
        header('Cache-Control: no-store, max-age=0');
        echo (new SitemapService())->indexXml();
    } elseif ($method === 'GET' && $path === '/sitemaps/pages.xml') {
        header('Content-Type: application/xml; charset=utf-8');
        header('Cache-Control: no-store, max-age=0');
        echo (new SitemapService())->pagesXml();
    } elseif ($method === 'GET' && preg_match('#^/sitemaps/stands-(\d+)\.xml$#', $path, $m)) {
        header('Cache-Control: no-store, max-age=0');
        $xml = (new SitemapService())->standsXml((int) $m[1]);
        if ($xml === null) {
            http_response_code(404);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Sitemap nicht gefunden.';
        } else {
            header('Content-Type: application/xml; charset=utf-8');
            echo $xml;
        }
    } else {
        http_response_code(404);
        View::render('errors/404', [], 'Nicht gefunden');
    }
} catch (Throwable $exception) {
    error_log($exception->__toString());
    if (!headers_sent()) http_response_code(500);
    View::render('errors/message', ['message' => 'Es ist ein technischer Fehler aufgetreten. Bitte später erneut versuchen.'], 'Technischer Fehler');
}

