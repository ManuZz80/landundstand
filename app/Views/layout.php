<?php
use App\Support\Config;
$fullTitle = $seo['title'];
$brand = Config::branding();
$consent = \App\Services\ConsentService::context($ads, $template);
$nonce = e(CSP_NONCE);
$uxSubmissionReceived = ($_SESSION['ux_submission_received'] ?? false) === true;
unset($_SESSION['ux_submission_received']);
$uxValidationAreas = [];
foreach (array_keys(isset($errors) && is_array($errors) ? $errors : []) as $errorKey) {
    $uxValidationAreas[] = match (true) {
        $errorKey === 'photos' => 'images',
        in_array($errorKey, ['route_stops', 'business_address', 'business_postal_code', 'country', 'street', 'official_address', 'locality', 'postal_code', 'location_description', 'location', 'location_confirmation', 'location_source', 'location_precision'], true) => 'address_selection',
        in_array($errorKey, ['email', 'email_confirmation', 'first_name', 'last_name', 'phone', 'operator_name', 'operator_contact', 'operator_email', 'operator_email_confirmation', 'operator_phone', 'co_operator_email', 'website', 'social_url'], true) => 'contact_details',
        in_array($errorKey, ['custom_name', 'exact_offer', 'categories', 'provider_type_id', 'sale_type', 'paypal_input'], true) => 'offer_details',
        in_array($errorKey, ['ownership', 'privacy_confirmed', 'accuracy_confirmed', 'turnstile'], true) => 'required_fields',
        default => 'server_validation',
    };
}
$uxValidationAreas = array_values(array_unique($uxValidationAreas));
$uxPublicTemplates = ['home','stand-detail','product-category','submission-form','submission-success','materials','content/faq','content/label-designer','favorites','route-planner','season-calendar'];
$uxTracking = [
    'enabled' => in_array($template, $uxPublicTemplates, true)
        && filter_var(\App\Support\Env::get('UX_TRACKING_ENABLED', 'true'), FILTER_VALIDATE_BOOL)
        && ($consent['analytics']['enabled'] ?? false),
    'pageType' => $template,
    'submissionCreated' => ($uxSubmissionCreated ?? false) === true,
    'submissionReceived' => $uxSubmissionReceived,
    'submissionUploadSucceeded' => ($uxSubmissionUploadSucceeded ?? false) === true,
    'submissionUploadFailed' => in_array('images', $uxValidationAreas, true),
    'submissionValidationAreas' => $uxValidationAreas,
];
?>
<!doctype html>
<html lang="de-DE">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= e($seo['description']) ?>">
    <meta name="robots" content="<?= e($seo['robots']) ?>">
    <link rel="icon" href="<?= e($brand['favicon_ico']) ?>" sizes="any">
    <link rel="icon" href="/assets/brand/favicon-48.png" type="image/png" sizes="48x48">
    <link rel="icon" href="<?= e($brand['favicon']) ?>" type="image/svg+xml">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="/assets/brand/favicon-192.png">
    <meta name="application-name" content="<?= e($brand['name']) ?>">
    <meta name="theme-color" content="<?= e($brand['colors']['primary']) ?>">
    <meta property="og:type" content="<?= e($seo['ogType']) ?>">
    <meta property="og:locale" content="de_DE">
    <meta property="og:site_name" content="<?= e($brand['name']) ?>">
    <meta property="og:title" content="<?= e($fullTitle) ?>">
    <meta property="og:description" content="<?= e($seo['description']) ?>">
    <meta property="og:image" content="<?= e($seo['image']) ?>">
    <meta property="og:image:alt" content="<?= e($seo['imageAlt']) ?>">
    <?php if ($seo['imageWidth'] > 0 && $seo['imageHeight'] > 0): ?><meta property="og:image:width" content="<?= (int) $seo['imageWidth'] ?>">
    <meta property="og:image:height" content="<?= (int) $seo['imageHeight'] ?>"><?php endif; ?>
    <meta property="og:url" content="<?= e($seo['canonical']) ?>">
    <meta name="twitter:card" content="<?= e($seo['twitterCard']) ?>">
    <meta name="twitter:title" content="<?= e($fullTitle) ?>">
    <meta name="twitter:description" content="<?= e($seo['description']) ?>">
    <meta name="twitter:image" content="<?= e($seo['image']) ?>">
    <meta name="twitter:image:alt" content="<?= e($seo['imageAlt']) ?>">
    <link rel="canonical" href="<?= e($seo['canonical']) ?>">
    <?php if (!empty($seo['structuredData'])): ?><script nonce="<?= $nonce ?>" type="application/ld+json"><?= json_encode($seo['structuredData'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script><?php endif; ?>
    <?php $mapTemplates = ['home', 'product-category', 'stand-detail', 'submission-form', 'stand-update-form']; ?>
    <?php if (in_array($template, $mapTemplates, true) || ($template === 'route-planner' && (\App\Services\RoadRouter::endpoint() !== '' || \App\Services\RoadRouter::endpoint(true) !== ''))): ?><link rel="stylesheet" href="/assets/vendor/maplibre-gl/maplibre-gl.css?v=5.10.0">
    <?php endif; ?>
    <link rel="stylesheet" href="/assets/css/app.css?v=203">
    <?php if ($template === 'content/about'): ?><link rel="stylesheet" href="/assets/css/about.css?v=4">
    <?php elseif (in_array($template, ['feature-index', 'news-index'], true)): ?><link rel="stylesheet" href="/assets/css/news.css?v=12">
    <?php elseif ($template === 'home'): ?><link rel="stylesheet" href="/assets/css/home-search.css?v=28">
    <?php elseif ($template === 'product-category'): ?><link rel="stylesheet" href="/assets/css/home-search.css?v=28"><link rel="stylesheet" href="/assets/css/product-landing.css?v=2">
    <?php elseif ($template === 'stand-detail'): ?><link rel="stylesheet" href="/assets/css/stand-detail.css?v=5">
    <?php elseif ($template === 'route-planner' && (\App\Services\RoadRouter::endpoint() !== '' || \App\Services\RoadRouter::endpoint(true) !== '')): ?><link rel="stylesheet" href="/assets/css/tour.css?v=17">
    <?php endif; ?>
    <link rel="stylesheet" href="/assets/css/design-system.css?v=8">
    <?php if (str_contains($content, 'data-turnstile-lazy')): ?><script nonce="<?= $nonce ?>" defer src="/assets/js/turnstile-lazy.js?v=4"></script><?php endif; ?>
    <script nonce="<?= $nonce ?>" type="application/json" id="landstand-consent-config"><?= json_encode($consent, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?></script>
    <script nonce="<?= $nonce ?>" defer src="/assets/js/consent.js?v=13"></script>
    <?php if ($uxTracking['enabled']): ?>
    <script nonce="<?= $nonce ?>" type="application/json" id="landstand-ux-config"><?= json_encode($uxTracking, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?></script>
    <script nonce="<?= $nonce ?>" defer src="/assets/js/ux-analytics-v2.js?v=1"></script>
    <?php endif; ?>
    <script nonce="<?= $nonce ?>" defer src="/assets/js/navigation.js?v=5"></script>
    <script nonce="<?= $nonce ?>" defer src="/assets/js/email-confirmation.js?v=1"></script>
    <?php if (str_contains($content, 'data-bug-report-upload')): ?><script nonce="<?= $nonce ?>" defer src="/assets/js/bug-report.js?v=1"></script><?php endif; ?>
    <?php if (str_contains($content, 'data-style-url')): ?><script nonce="<?= $nonce ?>" defer src="/assets/js/map-language.js?v=1"></script><?php endif; ?>
    <?php if (str_contains($content, 'admin-accounts-page')): ?><script nonce="<?= $nonce ?>" defer src="/assets/js/admin-invitation.js?v=2"></script><?php endif; ?>
    <script nonce="<?= $nonce ?>" defer src="/assets/js/webmcp.js?v=3"></script>
    <?php if ($ads['loadScript'] ?? false): ?><script nonce="<?= $nonce ?>" defer src="/assets/js/ads.js?v=2"></script><?php endif; ?>
    <title><?= e($fullTitle) ?></title>
    <script nonce="<?= $nonce ?>" defer src="/assets/js/map-presentation.js?v=1"></script>
    <script nonce="<?= $nonce ?>" defer src="/assets/js/discovery.js?v=1"></script>
    <?php if (in_array($template,['home','favorites','route-planner','stand-detail','product-category'],true)): ?><script nonce="<?= $nonce ?>" defer src="/assets/js/favorites.js?v=3"></script><?php endif; ?>
    <?php if (str_contains($content, 'data-news-like-form')): ?><script nonce="<?= $nonce ?>" defer src="/assets/js/news-likes.js?v=1"></script><?php endif; ?>
    <?php if ($template==='route-planner' && (\App\Services\RoadRouter::endpoint() !== '' || \App\Services\RoadRouter::endpoint(true) !== '')): ?>
    <script nonce="<?= $nonce ?>" defer src="/assets/vendor/maplibre-gl/maplibre-gl.js?v=5.10.0"></script>
    <script nonce="<?= $nonce ?>" defer src="/assets/js/tour-costs.js?v=5"></script>
    <script nonce="<?= $nonce ?>" defer src="/assets/js/tour-bike.js?v=5"></script>
    <script nonce="<?= $nonce ?>" defer src="/assets/js/tour.js?v=28"></script>
    <?php endif; ?>
</head>
<body class="design-system<?= !empty($ads['autoRails']) ? ' has-auto-side-rails' : '' ?>" style="--green-800:<?= e($brand['colors']['primary']) ?>;--green-950:<?= e($brand['colors']['primary_dark']) ?>;--green-700:<?= e($brand['colors']['primary']) ?>;--meadow:<?= e($brand['colors']['meadow']) ?>;--yellow:<?= e($brand['colors']['yellow']) ?>;--rust:<?= e($brand['colors']['accent']) ?>;--cream:<?= e($brand['colors']['surface']) ?>">
<a class="skip-link" href="#main">Zum Inhalt springen</a>
<?php require BASE_PATH . '/app/Views/partials/header.php'; ?>
<?php require BASE_PATH . '/app/Views/partials/breadcrumbs.php'; ?>
<main id="main">
    <?= $content ?>
</main>
<?php if (in_array($template, ['home', 'stand-detail', 'news-index'], true)): ?>
    <?php require BASE_PATH . '/app/Views/partials/fediverse-share-dialog.php'; ?>
<?php endif; ?>
<?= mobile_ad($ads, 'bottom') ?>
<footer class="site-footer">
    <div class="shell footer-grid">
        <div class="footer-brand"><img src="<?= e($brand['logo_dark']) ?>" width="580" height="158" alt="<?= e($brand['name'] . ' – ' . $brand['claim']) ?>" loading="lazy" decoding="async"><p>Kleine private und gewerbliche Verkaufsstände in Brandenburg entdecken.</p><p><strong><?= e($brand['platform_cost_statement']) ?></strong></p><p><a href="mailto:<?= e($brand['contact_email']) ?>"><?= e($brand['contact_email']) ?></a></p></div>
        <div class="footer-links">
            <div class="footer-nav-column">
                <nav class="footer-nav" aria-label="Seiten im Überblick">
                    <h2 class="footer-nav-title">Entdecken &amp; Mitmachen</h2>
                    <a href="/lieblingsstaende">Meine Lieblingsstände</a>
                    <a href="/saisonkalender">Saisonkalender</a>
                    <a href="/stand-des-monats">Stand des Monats</a>
                    <details class="install-help"><summary>Als App verwenden</summary><p>Im Browsermenü „App installieren“ oder „Zum Startbildschirm“ wählen. Auf dem iPhone findest du die Option im Teilen-Menü.</p>
                    <button class="button secondary" type="button" data-install hidden>Land &amp; Stand installieren</button></details>
                    <a href="/neuigkeiten">Neuigkeiten der Verkaufsstände</a>
                    <a class="footer-feature-link" href="/stand-verifizieren">Stand verifizieren</a>
                    <a href="/fuer-anbieter">Für Anbieter</a>
                    <a href="/ueber-uns">Über uns</a>
                </nav>
                <nav class="footer-nav" aria-label="Regionale Produkte">
                    <h2 class="footer-nav-title">Regionale Produkte</h2>
                    <a href="/eier-kaufen-brandenburg">Eier in Brandenburg</a>
                    <a href="/honig-kaufen-brandenburg">Honig in Brandenburg</a>
                    <a href="/marmelade-kaufen-brandenburg">Marmelade &amp; Fruchtaufstriche</a>
                    <a href="/gemuese-kaufen-brandenburg">Gemüse in Brandenburg</a>
                </nav>
            </div>
            <div class="footer-nav-column">
                <nav class="footer-nav" aria-label="Werkzeuge und Entwicklung">
                    <h2 class="footer-nav-title">Werkzeuge &amp; Entwicklung</h2>
                    <a href="/funktionen">Neue Funktionen</a>
                    <a href="/markenmaterial">Markenmaterialien</a>
                    <a href="/etiketten-generator">Kostenloser Etiketten-Generator</a>
                    <a href="/kontakt">Kontakt</a>
                </nav>
                <nav class="footer-nav" aria-label="Rechtliches und Datenschutz">
                    <h2 class="footer-nav-title">Rechtliches</h2>
                    <a href="/rechtliches">Rechtliches &amp; Hinweise</a>
                    <a href="/rechtliches/datenschutz">Datenschutz</a>
                    <a href="/rechtliches/impressum">Impressum</a>
                    <a href="/rechtliches/nutzungsbedingungen">Nutzungsbedingungen</a>
                    <?php if ($consent['advertising']['googleCmpActive']): ?><a href="/?google-consent=open" data-consent-google>Datenschutzeinstellungen</a><?php else: ?><a href="/rechtliches/datenschutz#einwilligung" data-consent-open>Datenschutzeinstellungen</a><?php endif; ?>
                    <?php if (!empty($ads['privacyUrl'])): ?><a href="<?= e($ads['privacyUrl']) ?>">Google-Werbeeinstellungen</a><?php endif; ?>
                </nav>
            </div>
        </div>
    </div>
    <div class="shell footer-copyright">© <?= date('Y') ?> <?= e($brand['copyright']) ?></div>
</footer>
<?php if (!$consent['advertising']['googleCmpActive']): ?>
<aside id="consent-banner" class="consent-banner" aria-labelledby="consent-banner-title" hidden>
    <div><h2 id="consent-banner-title">Cookies und optionale Dienste</h2><p><?php if ($consent['advertising']['googleCmpActive']): ?>Notwendige Funktionen laufen immer. Matomo und Google Analytics starten nur mit deiner Statistik-Einwilligung. Die Google-Werbeeinwilligung kannst du getrennt öffnen.<?php else: ?>Notwendige Funktionen laufen immer. Matomo, Google Analytics und Werbung starten nur mit deiner Einwilligung.<?php endif; ?> <a href="/rechtliches/datenschutz#einwilligung">Mehr zum Datenschutz</a></p></div>
    <div class="consent-actions"><button class="button secondary consent-choice-button" type="button" data-consent-all><span data-consent-humor><?= $consent['advertising']['googleCmpActive'] ? 'Statistik akzeptieren' : '🍪 Cookies? Na gut!' ?></span><small class="consent-button-meaning">Alle akzeptieren</small></button><button class="button secondary consent-choice-button" type="button" data-consent-settings><span data-consent-humor>Ich will meine Kekse selbst wählen</span><small class="consent-button-meaning">Auswahl festlegen</small></button><?php if ($consent['advertising']['googleCmpActive']): ?><button class="button secondary" type="button" data-consent-google>Werbung verwalten</button><?php endif; ?><button class="button secondary consent-choice-button" type="button" data-consent-essential><span data-consent-humor>Die Pflichtkekse reichen</span><small class="consent-button-meaning">Nur notwendige Cookies</small></button></div>
</aside>
<dialog id="consent-dialog" class="consent-dialog" aria-labelledby="consent-dialog-title">
    <div class="consent-dialog-header"><div><p class="eyebrow">Datenschutzeinstellungen</p><h2 id="consent-dialog-title">Deine Auswahl</h2></div><button class="consent-close" type="button" aria-label="Fenster schließen" data-consent-close>×</button></div>
    <p>Optionales Tracking bleibt ausgeschaltet, bis du zustimmst. Eine Ablehnung beeinträchtigt die Nutzung der Seite nicht.</p>
    <div class="consent-options">
        <label class="consent-option"><span><strong>Technisch notwendig</strong><small>Sitzung, Sicherheit und deine Einwilligungsauswahl.</small></span><input type="checkbox" checked disabled aria-label="Technisch notwendige Dienste sind immer aktiv"></label>
        <label class="consent-option"><span><strong>Statistik</strong><small><?php if ($consent['analytics']['enabled'] && $consent['googleAnalytics']['enabled']): ?>Reichweitenmessung mit dem selbst gehosteten Matomo und Google Analytics. Beide Dienste werden erst nach Zustimmung geladen.<?php elseif ($consent['analytics']['enabled']): ?>Reichweitenmessung mit dem selbst gehosteten Matomo. Wird erst nach Zustimmung geladen.<?php elseif ($consent['googleAnalytics']['enabled']): ?>Reichweitenmessung mit Google Analytics. Wird erst nach Zustimmung geladen.<?php else: ?>In diesem Bereich nicht verfügbar; es werden keine Statistikdienste geladen.<?php endif; ?></small></span><input id="consent-analytics" type="checkbox" <?= $consent['statisticsEnabled'] ? '' : 'disabled' ?>></label>
        <?php if ($consent['advertising']['googleCmpActive']): ?><div class="consent-option"><span><strong>Google-Werbung</strong><small>Die Werbeeinwilligung wird getrennt über Googles zertifizierte Einwilligungsverwaltung abgefragt. Erst wenn du „Google-Werbung verwalten“ auswählst, wird die Google-CMP geladen. Dort kannst du zustimmen, ablehnen oder eine frühere Auswahl widerrufen.</small><small id="consent-google-status" aria-live="polite">Noch keine Google-Werbeeinwilligung auf dieser Seite geprüft.</small></span><button class="button secondary" type="button" data-consent-google>Google-Werbung verwalten</button></div><?php if ($consent['advertising']['affiliateEnabled']): ?><label class="consent-option"><span><strong>Affiliate-Messung</strong><small>Gekennzeichnete Affiliate-Links werden nur nach dieser getrennten Einwilligung aktiviert. Ohne Einwilligung führt der Link direkt und ohne Land-&amp;-Stand-Affiliate-Kennung zum Anbieter.</small></span><input id="consent-affiliate" type="checkbox"></label><?php endif; ?><?php else: ?><label class="consent-option"><span><strong>Werbung und Affiliate-Messung</strong><small><?php if ($consent['advertising']['adsenseEnabled'] && $consent['advertising']['affiliateEnabled']): ?>Google AdSense und gekennzeichnete Affiliate-Links werden erst nach deiner Einwilligung aktiviert. Dabei können Cookies oder vergleichbare Technologien verwendet und personenbezogene Daten verarbeitet werden.<?php elseif ($consent['advertising']['adsenseEnabled']): ?>Google AdSense ermöglicht die Einblendung von Werbung. Dabei können Cookies und vergleichbare Technologien verwendet und personenbezogene Daten verarbeitet werden.<?php elseif ($consent['advertising']['affiliateEnabled']): ?>Gekennzeichnete Affiliate-Links werden erst nach deiner Einwilligung aktiviert. Ohne Einwilligung führen sie direkt und ohne Land-&amp;-Stand-Affiliate-Link zum Anbieter.<?php else: ?>In diesem Bereich sind keine Werbe- oder Affiliate-Dienste verfügbar; es werden keine entsprechenden Anfragen gestartet.<?php endif; ?></small></span><input id="consent-advertising" type="checkbox" <?= $consent['advertising']['enabled'] ? '' : 'disabled' ?>></label><?php endif; ?>
    </div>
    <div class="consent-actions"><button class="button secondary" type="button" data-consent-essential>Nur notwendige</button><button class="button primary" type="button" data-consent-save>Auswahl speichern</button></div>
</dialog>
<?php endif; ?>
</body>
</html>

