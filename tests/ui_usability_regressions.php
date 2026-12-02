<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$css = (string) file_get_contents(BASE_PATH . '/public/assets/css/app.css');
$layout = (string) file_get_contents(BASE_PATH . '/app/Views/layout.php');
$home = (string) file_get_contents(BASE_PATH . '/app/Views/home.php');
$homeCss = (string) file_get_contents(BASE_PATH . '/public/assets/css/home-search.css');
$providers = (string) file_get_contents(BASE_PATH . '/app/Views/providers.php');
$faq = (string) file_get_contents(BASE_PATH . '/app/Views/content/faq.php');
$standDetail = (string) file_get_contents(BASE_PATH . '/app/Views/stand-detail.php');
$standDetailCss = (string) file_get_contents(BASE_PATH . '/public/assets/css/stand-detail.css');
$submissionForm = (string) file_get_contents(BASE_PATH . '/app/Views/submission-form.php');
$homeJs = (string) file_get_contents(BASE_PATH . '/public/assets/js/app.js');
$submissionJs = (string) file_get_contents(BASE_PATH . '/public/assets/js/submission.js');
$productJs = (string) file_get_contents(BASE_PATH . '/public/assets/js/product-landing.js');
$labelDesigner = (string) file_get_contents(BASE_PATH . '/app/Views/content/label-designer.php');
$sesDeliveryTest = (string) file_get_contents(BASE_PATH . '/app/Views/admin/ses-delivery-test.php');

$checks = [
    'Abgestimmte Markenoptik bleibt ohne globalen Redesign-Block erhalten' =>
        !str_contains($css, 'Release 1.1.26: gemeinsames Land-&-Stand-Designsystem')
        && str_contains($css, '--green-950:#17382c')
        && str_contains($css, '--cream:#f7f3e8'),
    'Betreiber-Login wird nicht durch die verworfene globale Mindesthöhe hervorgehoben' =>
        !str_contains($css, ".operator-login-action,\n.operator-session-marker")
        && !str_contains($css, '.primary-nav .nav-link,\n.primary-nav .nav-action,\n.operator-login-action'),
    'Vorhandenes Menü verhindert Tablet-Überlauf ohne neue Farb- oder Buttonregeln' =>
        str_contains($css, '@media(max-width:1200px)')
        && str_contains($css, 'background:var(--cream);border:1px solid var(--sand)')
        && str_contains($css, '.primary-nav>a{display:flex;align-items:center;justify-content:center;min-height:44px;white-space:normal;text-align:center;padding:.5rem;border:1px solid var(--border);border-radius:.5rem;background:#fff}')
        && str_contains($css, '.primary-nav .nav-action{grid-column:1/-1}')
        && str_contains((string) file_get_contents(BASE_PATH . '/public/assets/js/navigation.js'), "matchMedia('(min-width: 1201px)')"),
    'Suchformular und Footer wechseln vor ihrem intrinsischen Mindestmaß in kompaktere Raster' =>
        str_contains($homeCss, '@media (max-width: 560px)')
        && str_contains($homeCss, 'grid-template-columns: minmax(0, 1fr);')
        && str_contains($homeCss, 'width: min(100%, 300px);')
        && str_contains($css, '@media(max-width:960px){.footer-grid{grid-template-columns:1fr;gap:2rem}'),
    'Suchformular besitzt explizite Beschriftungen und semantisch zugeordneten Hilfetext' =>
        str_contains($home, 'for="search-query"')
        && str_contains($home, 'aria-describedby="search-query-hint"')
        && str_contains($home, 'role="status"')
        && str_contains($home, 'role="list"')
        && str_contains($home, 'role="listitem"'),
    'Reduzierte Bewegung wird in Suche, Meldung und Produktkarte beachtet' =>
        str_contains($homeJs, "matchMedia('(prefers-reduced-motion: reduce)')")
        && str_contains($submissionJs, "reduceMotion ? 'auto' : 'smooth'")
        && str_contains($productJs, "reduceMotion ? 'auto' : 'smooth'"),
    'Kartenmarker erhalten einen zugänglichen Namen ohne visuelle Neugestaltung' =>
        str_contains($homeJs, "node.setAttribute('aria-label', node.title)")
        && str_contains($productJs, "marker.setAttribute('aria-label', marker.title)"),
    'Hinweis zur späteren Standverwaltung bleibt als kompakter Fließtexthinweis ohne Außenbox erhalten' =>
        str_contains($submissionForm, 'id="operator-access-info" class="form-inline-note"')
        && !str_contains($submissionForm, 'id="operator-access-info" class="panel"'),
    'Häufige Touch-Ziele sind sichtbar mindestens 44 Pixel groß, ohne die Teilen-Zeile umzubrechen' =>
        str_contains($css, '.stand-share-button{display:inline-flex;align-items:center;justify-content:center;width:44px;height:44px}')
        && str_contains($css, '.label-info-button{width:44px;height:44px}')
        && str_contains($css, '.map-marker{width:44px;height:44px}')
        && str_contains($css, '#map .maplibregl-ctrl-group button')
        && !str_contains($css, '.operator-login-action{width:44px'),
    'Newsletter ist in Folgen-Bereichen sichtbar und nicht als E-Mail-Teilen missverständlich' =>
        str_contains($home, 'stand-share-newsletter-label">Newsletter</span>')
        && str_contains($standDetail, 'stand-share-newsletter-label">Newsletter</span>')
        && !str_contains($home, '<path d="m5 7 7 5 7-5"'),
    'Standkopf hält stabile Abstände zwischen Titel, Social-Leiste und Standortangabe' =>
        str_contains($css, '.stand-social-row{display:flex;align-items:center;flex-wrap:wrap;gap:.7rem 2.5rem;margin:.75rem 0 1.15rem}')
        && str_contains($css, '@media(max-width:560px){.stand-social-row{align-items:flex-start;gap:.8rem;margin:.65rem 0 1rem}')
        && !str_contains($css, '.stand-social-row{display:flex;align-items:center;flex-wrap:wrap;gap:.7rem 2.5rem;margin:-'),
    'Standtitel und Herz bilden eine zugängliche gemeinsame Kopfzeile' =>
        str_contains($standDetail, '<div class="stand-name-row"><h1>')
        && str_contains($standDetailCss, '.stand-detail > .stand-name-row .favorite-toggle')
        && str_contains($standDetailCss, 'width: max(44px, 1em)')
        && str_contains($standDetailCss, 'border: 0')
        && str_contains($standDetailCss, '.favorite-toggle[hidden]'),
    'Nachgeordnete Standaktionen bleiben typografisch zurückhaltend' =>
        str_contains($standDetailCss, ':is(#kontakt, #bewertung-melden, #melden) > summary > h2')
        && str_contains($standDetailCss, 'font: 800 1rem/1.35 Inter')
        && !str_contains($standDetail, 'stand-entry-note muted'),
    'E-Mail-Historienfilter ordnet Felder responsiv in drei, zwei und einer Spalte' =>
        str_contains($css, '.mail-history-filters{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));align-items:end;gap:1rem}')
        && str_contains($css, '@media(max-width:900px){.mail-history-filters{grid-template-columns:repeat(2,minmax(0,1fr))}')
        && str_contains($css, '@media(max-width:620px){.mail-history-filters{grid-template-columns:minmax(0,1fr)}}')
        && str_contains($standDetail, 'stand-social-row'),
    'SES-Zustelltest verwendet gemeinsame Container-, Formular- und Aktionsabstände' =>
        str_contains($sesDeliveryTest, 'content-shell admin-page form-stack ses-delivery-test-page')
        && str_contains($sesDeliveryTest, '<form class="form-stack"')
        && str_contains($sesDeliveryTest, '<div class="form-grid">')
        && str_contains($sesDeliveryTest, '<div class="button-row"><button class="button primary"')
        && str_contains($sesDeliveryTest, 'name="confirm_send"')
        && str_contains($sesDeliveryTest, 'Drei Testmails senden'),
    'Bilder in Stand-Neuigkeiten bleiben responsiv innerhalb ihres Inhaltscontainers' =>
        str_contains($css, '.stand-news article img{display:block;width:auto;height:auto;max-width:100%;max-height:720px;object-fit:contain'),
    'Fehler im Etiketten-Generator werden unmittelbar an Screenreader gemeldet' =>
        str_contains($labelDesigner, 'data-label-errors role="alert" aria-live="assertive"'),
    'Adressquellen stehen einmalig nach dem Meldeformular am Seitenende' =>
        substr_count($submissionForm, 'id="submission-attribution" class="muted geocoding-attribution submission-page-attribution"') === 1
        && strrpos($submissionForm, 'geocoding-attribution') > strrpos($submissionForm, '</form>')
        && str_contains($submissionForm, 'Powered by Geoapify')
        && str_contains($submissionForm, 'OpenStreetMap-Mitwirkende'),
    'Meldeformular vermeidet inkonsistente Außenboxen und nutzt ein responsives Produktraster' =>
        str_contains($submissionForm, 'class="form-grid location-type-selection"')
        && !str_contains($submissionForm, 'class="form-grid panel location-type-selection"')
        && str_contains($submissionForm, 'class="name-preview"')
        && !str_contains($submissionForm, 'class="name-preview panel"')
        && str_contains($css, '#category-selection{grid-template-columns:repeat(3,minmax(0,1fr))}')
        && str_contains($css, '@media(max-width:900px){#category-selection{grid-template-columns:repeat(2,minmax(0,1fr))}}')
        && str_contains($css, '@media(max-width:560px){#category-selection{grid-template-columns:minmax(0,1fr)}}'),
    'Anbieter-Callout verwendet zwei gleich breite Aktionen' =>
        str_contains($providers, 'class="button-row provider-callout-actions"')
        && str_contains($css, '.provider-callout-actions{display:grid;grid-auto-rows:1fr;width:max-content;max-width:100%}')
        && str_contains($css, '.provider-callout-actions .button{width:100%;height:100%;text-align:center}')
        && str_contains($css, '@media(max-width:850px){.provider-callout-actions{width:100%}}')
        && str_contains((string) file_get_contents(BASE_PATH . '/public/assets/css/design-system.css'), '.content-card, .callout-card) > :first-child:not(.eyebrow) > :is(h2, h3):first-child'),
    'FAQ-Callout bricht nur nach tatsächlichem Platzbedarf um' =>
        str_contains($faq, '<p class="callout-card"><span>Noch eine Frage?</span>')
        && str_contains($css, '.callout-card{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:2rem')
        && str_contains($css, '.callout-card>span,.callout-card>div:first-child{flex:1 1 12rem;min-width:0}')
        && str_contains($css, '.callout-card>.button,.callout-card>.button-row{flex:0 0 auto}')
        && !str_contains($css, '.provider-intro,.callout-card{align-items:flex-start;flex-direction:column}'),
    'Korrigierte Assets werden mit neuen Cache-Versionen ausgeliefert' =>
        str_contains($layout, '/assets/css/app.css?v=203')
        && str_contains($layout, '/assets/css/design-system.css?v=8')
        && str_contains($layout, '/assets/css/tour.css?v=17')
        && str_contains($layout, '/assets/js/navigation.js?v=5')
        && str_contains($layout, '/assets/css/home-search.css?v=28')
        && str_contains($layout, '/assets/css/stand-detail.css?v=5')
        && str_contains($home, '/assets/js/app.js?v=49')
        && str_contains($submissionForm, '/assets/js/submission.js?v=25'),
];

$failed = [];
foreach ($checks as $name => $passed) {
    echo ($passed ? 'PASS' : 'FAIL') . ' ' . $name . PHP_EOL;
    if (!$passed) $failed[] = $name;
}

exit($failed === [] ? 0 : 1);
