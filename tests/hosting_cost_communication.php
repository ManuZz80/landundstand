<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$branding = require BASE_PATH . '/config/branding.php';
$privacy = (string) file_get_contents(BASE_PATH . '/app/Views/legal/privacy-full.php');
$terms = (string) file_get_contents(BASE_PATH . '/app/Views/legal/terms.php');
$faq = (string) file_get_contents(BASE_PATH . '/app/Views/content/faq.php');
$home = (string) file_get_contents(BASE_PATH . '/app/Views/home.php');
$providers = (string) file_get_contents(BASE_PATH . '/app/Views/providers.php');
$materials = (string) file_get_contents(BASE_PATH . '/app/Views/materials.php');
$layout = (string) file_get_contents(BASE_PATH . '/app/Views/layout.php');
$seo = (string) file_get_contents(BASE_PATH . '/app/Services/SeoService.php');
$about = (string) file_get_contents(BASE_PATH . '/app/Views/content/about.php');

assert_true(
    ($branding['platform_free_statement'] ?? '') === 'Land & Stand ist für Besucher und Standbetreiber kostenlos.'
    && ($branding['platform_cost_statement'] ?? '') === 'Kostenlos entdecken, eintragen und verwalten – ohne versteckte Gebühren.'
    && str_contains($layout, "platform_cost_statement"),
    'The centralized platform cost communication is incomplete.'
);

assert_true(
    str_contains($privacy, 'klassischem Webhosting der <strong>webgo GmbH</strong>')
    && str_contains($privacy, 'Wendenstraße 8–12, 20097 Hamburg')
    && str_contains($privacy, 'nicht um einen von Manuel Mertineit IT-Services selbst betriebenen Server')
    && str_contains($privacy, 'Docker wird ausschließlich für die lokale Entwicklung und für Tests verwendet')
    && str_contains($privacy, 'webgo GmbH als Hostingdienstleister')
    && str_contains($privacy, 'https://webgo.de/datenschutz')
    && !str_contains($privacy, 'Server-Protokolldaten werden nach sechs Monaten gelöscht')
    && !str_contains($privacy, 'Server-Protokolldaten: sechs Monate'),
    'The hosting disclosure is inaccurate or still contains an unsupported retention period.'
);

$publicText = implode("\n", [$privacy, $terms, $faq, $home, $providers, $materials, $layout, $seo]);
assert_true(
    preg_match('/(?:derzeit|aktuell|momentan|vorübergehend)\s+kostenlos/iu', $publicText) !== 1,
    'Time-qualified free-platform wording remains in public communication.'
);

assert_true(
    str_contains($home, 'platform_free_statement()')
    && str_contains($faq, 'platform_free_statement()')
    && str_contains($providers, 'platform_cost_statement()')
    && str_contains($terms, 'platform_free_statement()')
    && str_contains($terms, 'Mögliche Gebühren externer Zahlungsanbieter wie PayPal oder Wero sind keine Gebühren von Land &amp; Stand.')
    && str_contains($materials, 'Kostenlose digitale Vorlagen')
    && str_contains($materials, 'Werbung · Affiliate-Link')
    && str_contains($materials, 'Die digitalen Land-&amp;-Stand-Vorlagen bleiben kostenlos.')
    && str_contains($seo, 'Land & Stand – Gutes vom Wegesrand')
    && substr_count($seo, 'Kostenlos entdecken, eintragen und verwalten – ohne versteckte Gebühren.') >= 4,
    'Free platform use and optional paid external products are not consistently distinguished.'
);

assert_true(
    str_contains($home, 'Mehr als ein Punkt auf der Karte:')
    && str_contains($home, 'soweit sie für den jeweiligen Eintrag vorliegen')
    && str_contains($providers, 'Fehlende oder wechselnde Informationen werden nicht automatisch ergänzt')
    && str_contains($about, 'Bei Land &amp; Stand findest du nicht nur einen Punkt auf der Karte, sondern erfährst, was dich dort erwartet.')
    && str_contains($about, 'Nicht jeder Eintrag enthält alle freiwilligen Angaben')
    && str_contains($about, 'ist aber keine allgemeine Prüfung des Angebots')
    && str_contains($faq, 'weder vollständige Angaben noch die laufende Verfügbarkeit einzelner Waren')
    && !str_contains($publicText . $about, '50 gut gepflegte Verkaufsstände')
    && !str_contains($publicText . $about, 'Alle Stände sind vollständig geprüft'),
    'The quality promise is missing or overstates the verified quality of listings.'
);

echo "PASS hosting and cost communication\n";
