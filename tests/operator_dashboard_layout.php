<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require BASE_PATH . '/app/Support/functions.php';

require_once __DIR__ . '/../app/Services/PaymentMethodService.php';
require_once __DIR__ . '/../app/Services/OperatorNewsletterService.php';

$view = (string) file_get_contents(__DIR__ . '/../app/Views/operator/dashboard.php');
$css = (string) file_get_contents(__DIR__ . '/../public/assets/css/app.css');
$script = (string) file_get_contents(__DIR__ . '/../public/assets/js/operator-dashboard.js');
$socialScript = (string) file_get_contents(__DIR__ . '/../public/assets/js/social-campaign.js');

$stand = ['slug' => 'teststand-15936', 'name' => 'Teststand', 'sale_type' => 'market', 'exact_offer' => '', 'availability_text' => '', 'description' => '', 'accepts_paypal' => false, 'paypal_me_url' => null, 'accepts_wero' => false, 'wero_qr_file_name' => null, 'fixed_news_enabled' => 1];
$managedStands = [$stand];
$message = '';
$photos = [
    ['id' => 1, 'alt_text' => 'Hauptbild', 'width' => 800, 'height' => 600, 'sort_order' => 0],
    ['id' => 2, 'alt_text' => 'Zweites Bild', 'width' => 800, 'height' => 600, 'sort_order' => 1],
    ['id' => 3, 'alt_text' => 'Drittes Bild', 'width' => 800, 'height' => 600, 'sort_order' => 2],
];
$news = [
    ['id' => 13, 'body' => 'Heute gibt es wieder frische Erdbeeren.', 'status' => 'published', 'published_at' => date('Y-m-d H:i:s', time() - 3600), 'expires_at' => date('Y-m-d H:i:s', time() + 82800), 'is_automatic' => 0, 'is_fixed' => 0, 'image_file_name' => '2026/11/test.webp', 'image_width' => 800, 'image_height' => 600, 'like_count' => 2],
    ['id' => 12, 'body' => 'Heute gibt es wieder frische Eier.', 'status' => 'published', 'published_at' => '2026-10-26 10:00:00', 'expires_at' => null, 'is_automatic' => 0, 'is_fixed' => 1, 'image_file_name' => null, 'image_width' => null, 'image_height' => null, 'like_count' => 1],
    ['id' => 11, 'body' => 'Der Stand ist am Sonntag geschlossen.', 'status' => 'removed', 'published_at' => '2026-10-20 09:00:00', 'is_automatic' => 0, 'is_fixed' => 0, 'image_file_name' => null, 'image_width' => null, 'image_height' => null],
    ['id' => 10, 'body' => 'Diese Meldung ist automatisch abgelaufen.', 'status' => 'published', 'published_at' => date('Y-m-d H:i:s', time() - 172800), 'expires_at' => date('Y-m-d H:i:s', time() - 86400), 'is_automatic' => 0, 'is_fixed' => 0, 'image_file_name' => null, 'image_width' => null, 'image_height' => null],
];
$role = 'owner';
$operators = ['owner' => ['email' => 'owner@example.invalid', 'email_verified_at' => '2026-10-26 10:00:00'], 'co_operators' => [['id' => 21, 'email' => 'mitbetreiber@example.invalid', 'email_verified_at' => null, 'is_active' => 1], ['id' => 22, 'email' => 'zweite-person@example.invalid', 'email_verified_at' => '2026-10-27 10:00:00', 'is_active' => 1]]];
$newsletterSubscribed = false;
$newsletterNoticePending = true;
$socialNoticePending = true;
$operatorProfile = ['operator_address' => ''];
$categories = [];
ob_start();
require __DIR__ . '/../app/Views/operator/dashboard.php';
$rendered = (string) ob_get_clean();
$dom = new DOMDocument();
@$dom->loadHTML('<!doctype html><html><body>' . $rendered . '</body></html>');
$xpath = new DOMXPath($dom);

// The per-message fixed option must remain available even while the global display switch is off.
$stand['fixed_news_enabled'] = 0;
ob_start();
require __DIR__ . '/../app/Views/operator/news-sections.php';
$fixedNewsDisabledHtml = (string) ob_get_clean();
$fixedNewsDisabledDom = new DOMDocument();
@$fixedNewsDisabledDom->loadHTML('<!doctype html><html><body>' . $fixedNewsDisabledHtml . '</body></html>');
$fixedNewsDisabledXpath = new DOMXPath($fixedNewsDisabledDom);
$stand['fixed_news_enabled'] = 1;

// Exercise the opposite consent state as served after an opt-in.
$newsletterSubscribed = true;
ob_start();require __DIR__ . '/../app/Views/operator/dashboard.php';$subscribedHtml=ob_get_clean();
$subscribedDom=new DOMDocument();@$subscribedDom->loadHTML($subscribedHtml);$member=new DOMXPath($subscribedDom);
$panel="//section[@id='betreiber-newsletter']";
$checks = [
    'Newsletter-Status und Aktionen entsprechen der gespeicherten Einwilligung' =>
        $member->query($panel . "//*[@data-newsletter-status and contains(., 'Du bist eingetragen.')]")->length===1
        && $member->query($panel . "//form[@class='form-stack' and @method='post']//div[@class='button-row']/button[@name='newsletter_subscribed' and @value='0' and normalize-space()='Austragen']")->length===1
        && $member->query($panel . "//input[@type='checkbox']")->length===0
        && $xpath->query($panel . "//*[@data-newsletter-status and contains(., 'Du bist nicht eingetragen.')]")->length===1
        && $xpath->query($panel . "//form//input[@name='newsletter_subscribed' and @required and not(@checked)]")->length===1
        && $xpath->query($panel . "//button[normalize-space()='Eintragen']")->length===1,
    'Ein gemeinsamer Verwaltungscontainer verhindert doppelten Seitenabstand' => $xpath->query("//section[contains(concat(' ', normalize-space(@class), ' '), ' operator-dashboard ')]")->length === 1,
    'Einmaliger Newsletter-Hinweis bietet persönliche Einwilligung und erklärt Mitbetreiber' => $xpath->query("//input[@name='newsletter_notice_consent' and @required]")->length === 1
        && $xpath->query("//button[@name='newsletter_notice_action' and @value='subscribe']")->length === 1
        && $xpath->query("//button[@name='newsletter_notice_action' and @value='dismiss']")->length === 1
        && str_contains($rendered, 'Mitbetreiber')
        && str_contains($rendered, 'eigenen Betreiberzugang'),
    'Veröffentlichungsformular und aktuelle Neuigkeiten bilden genau eine gemeinsame Karte' => $xpath->query("//section[@id='neuigkeiten' and contains(concat(' ', normalize-space(@class), ' '), ' dashboard-card ')]")->length === 1
        && $xpath->query("//section[@id='neuigkeiten']//form[contains(concat(' ', normalize-space(@class), ' '), ' operator-news-form ')]")->length === 1
        && $xpath->query("//section[@id='neuigkeiten']//section[@id='neuigkeiten-verlauf']")->length === 1
        && $xpath->query("//a[contains(concat(' ', normalize-space(@class), ' '), ' operator-news-create ')]")->length === 0
        && $xpath->query("//section[@id='neuigkeiten']//div[contains(concat(' ', normalize-space(@class), ' '), ' news-management-top ')]/header[contains(concat(' ', normalize-space(@class), ' '), ' card-header ')]/h2[contains(concat(' ', normalize-space(@class), ' '), ' card-title ') and normalize-space(.)='Neuigkeiten verwalten']")->length === 1
        && $xpath->query("//section[@id='neuigkeiten']//h3[normalize-space(.)='Neue Neuigkeit veröffentlichen']")->length === 0,
    'Online-Meldungen und Archiv sind klar getrennt' => $xpath->query("//section[@id='neuigkeiten-verlauf']//div[contains(concat(' ', normalize-space(@class), ' '), ' news-history-list ')]/article")->length === 2
        && $xpath->query("//section[@id='neuigkeiten-archiv']//div[contains(concat(' ', normalize-space(@class), ' '), ' news-history-list ')]/article")->length === 2
        && $xpath->query("//section[@id='neuigkeiten-verlauf']//img[contains(concat(' ', normalize-space(@class), ' '), ' news-history-image ')]")->length === 1
        && str_contains($rendered, 'Entfernte und abgelaufene Meldungen')
        && str_contains($css, '.news-history-list{max-height:min(62vh,600px);overflow-y:auto'),
    'Jede archivierte Meldung kann normal oder als fester Hinweis reaktiviert werden' => $xpath->query("//section[@id='neuigkeiten-archiv']//form[contains(concat(' ', normalize-space(@class), ' '), ' news-republish-form ')]")->length === 2
        && $xpath->query("//section[@id='neuigkeiten-archiv']//form[contains(concat(' ', normalize-space(@class), ' '), ' news-republish-form ')]/button[@type='submit']")->length === 2
        && $xpath->query("//section[@id='neuigkeiten-archiv']//form[contains(concat(' ', normalize-space(@class), ' '), ' news-republish-form ')]//input[@type='checkbox' and @name='is_fixed']")->length === 2
        && str_contains($css, '.news-republish-form{display:grid;grid-template-columns:minmax(0,1fr) auto')
        && str_contains($css, '.news-republish-form{grid-template-columns:1fr}'),
    'Nur aktuell veröffentlichte Meldungen bleiben bearbeitbar' => $xpath->query("//section[@id='neuigkeiten-verlauf']//details[contains(concat(' ', normalize-space(@class), ' '), ' news-history-edit ')]")->length === 2
        && $xpath->query("//section[@id='neuigkeiten-archiv']//details[contains(concat(' ', normalize-space(@class), ' '), ' news-history-edit ')]")->length === 0,
    'Fester Hinweis lässt sich mit kleinen automatisch gespeicherten Checkboxen steuern' => $xpath->query("//section[@id='neuigkeiten']//section[contains(concat(' ', normalize-space(@class), ' '), ' news-fixed-master-section ')]/form[@data-fixed-news-toggle]//input[@name='fixed_news_enabled' and @checked]")->length === 1
        && $xpath->query("//section[@id='neuigkeiten-verlauf']//form[@data-fixed-news-choice]//input[@name='selected']")->length === 2
        && $xpath->query("//section[@id='neuigkeiten-verlauf']//form[@data-fixed-news-choice]//input[@name='selected' and @checked]")->length === 1
        && $xpath->query("//section[@id='neuigkeiten-verlauf']//form[@data-fixed-news-form]//button[@type='submit']")->length === 0
        && $xpath->query("//section[@id='neuigkeiten-verlauf']//span[contains(concat(' ', normalize-space(@class), ' '), ' fixed-news-badge ') and normalize-space(.)='Fester Hinweis']")->length === 1
        && str_contains($css, '.fixed-news-toggle{display:flex!important')
        && str_contains($script, "querySelectorAll('[data-fixed-news-form]')")
        && str_contains($script, "headers: { Accept: 'application/json' }")
        && strpos($script, 'const payload = new FormData(form);') < strpos($script, 'checkbox.disabled = true;'),
    'Festhinweis-Hauptschalter steht neben dem Kartenkopf und vor der Erstellung' => $xpath->query("//section[@id='neuigkeiten']/div[contains(concat(' ', normalize-space(@class), ' '), ' news-management-top ')]/header[contains(concat(' ', normalize-space(@class), ' '), ' dashboard-card__header ')]")->length === 1
        && $xpath->query("//section[@id='neuigkeiten']/div[contains(concat(' ', normalize-space(@class), ' '), ' news-management-top ')]/section[contains(concat(' ', normalize-space(@class), ' '), ' news-fixed-master-section ')]")->length === 1
        && $xpath->query("//section[@id='neuigkeiten']/div[contains(concat(' ', normalize-space(@class), ' '), ' news-management-top ')]/following-sibling::*[1][contains(concat(' ', normalize-space(@class), ' '), ' dashboard-card__content ')]/*[1][contains(concat(' ', normalize-space(@class), ' '), ' news-create-section ')]")->length === 1
        && $xpath->query("//section[@id='neuigkeiten']//h3[normalize-space(.)='Aktuelle Neuigkeiten']")->length === 0
        && str_contains($css, '.news-management-top{display:grid;grid-template-columns:minmax(0,1fr)')
        && str_contains($css, '@media(min-width:800px){.news-management-top{grid-template-columns:minmax(0,.9fr) minmax(0,1.1fr)')
        && str_contains($script, "form.matches('[data-fixed-news-toggle]') ? 'neuigkeiten' : 'neuigkeiten-verlauf'"),
    'Die beiden online sichtbaren Meldungen stehen responsiv in einem Kartenraster' => $xpath->query("//section[@id='neuigkeiten-verlauf']//div[contains(concat(' ', normalize-space(@class), ' '), ' news-current-list ')]/article")->length === 2
        && str_contains($css, '.news-current-list{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,22rem),1fr))')
        && str_contains($css, '.news-current-list>.operator-news-item{min-width:0;padding:var(--dashboard-card-padding)')
        && str_contains($css, '.news-current-list>.news-history-empty{grid-column:1/-1}'),
    'Foto-Löschaktionen verwenden eine gemeinsame zentrierte Aktionszeile' => $xpath->query("//form[contains(concat(' ', normalize-space(@class), ' '), ' photo-delete-form ') and contains(concat(' ', normalize-space(@class), ' '), ' form-stack ')]")->length === 3
        && str_contains($css, '.operator-photo-card .photo-delete-form{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:.75rem;align-items:center;align-self:start}')
        && str_contains($css, '.photo-delete-form>.check{height:48px;min-height:48px;margin:0;align-items:center}')
        && str_contains($css, '.photo-delete-form>.check input{margin:0}')
        && str_contains($css, '.photo-delete-form>.button{height:48px;min-height:48px;align-self:center}'),
    'Erstes Foto wird als Hauptbild erklärt und gekennzeichnet' => $xpath->query("//section[@id='bilder']//span[contains(concat(' ', normalize-space(@class), ' '), ' primary-photo-badge ') and normalize-space(.)='Hauptbild']")->length === 1
        && str_contains($rendered, 'Das erste Bild ist dein <strong>Hauptbild</strong>')
        && str_contains($rendered, 'Das erste hochgeladene Bild wird automatisch zum Hauptbild'),
    'Weitere Fotos können Hauptbild werden und in beide Richtungen verschoben werden' => $xpath->query("//section[@id='bilder']//form[contains(@action, '/hauptbild')]/button[normalize-space(.)='Als Hauptbild']")->length === 2
        && $xpath->query("//section[@id='bilder']//form[contains(@action, '/verschieben')]/button[@name='direction' and @value='left']")->length === 2
        && $xpath->query("//section[@id='bilder']//form[contains(@action, '/verschieben')]/button[@name='direction' and @value='right']")->length === 2,
    'Bildaktionen besitzen sichtbare Abstände und eine mobile Anordnung' => str_contains($css, '.photo-order-actions{display:flex;flex-wrap:wrap;gap:.75rem}')
        && str_contains($css, '.photo-order-actions{display:grid;grid-template-columns:1fr}'),
    'Foto-Upload ist kompakt gruppiert und erlaubt maximal 20 Bilder' => $xpath->query("//section[@id='bilder']//form[contains(concat(' ', normalize-space(@class), ' '), ' operator-photo-upload ')]/div[contains(concat(' ', normalize-space(@class), ' '), ' operator-photo-upload-row ')]/button[normalize-space(.)='Bild hochladen']")->length === 1
        && $xpath->query("//section[@id='bilder']//details[contains(concat(' ', normalize-space(@class), ' '), ' operator-photo-upload-disclosure ') and not(@open)]/summary[contains(normalize-space(.), 'Neues Bild hochladen')]")->length === 1
        && str_contains($rendered, 'von maximal 20 Bildern')
        && str_contains($css, '.operator-photo-upload-row{display:grid;grid-template-columns:minmax(0,1fr) auto')
        && str_contains($css, '.operator-photo-upload .image-authenticity-notice{display:grid;grid-template-columns:minmax(220px,.8fr) minmax(0,1.6fr)')
        && str_contains($css, '@media(max-width:700px){.operator-photo-upload-row{grid-template-columns:1fr}'),
    'Standfotos werden als bedienbarer responsiver Slider angezeigt' => $xpath->query("//section[@id='bilder']//div[@data-photo-slider]")->length === 1
        && $xpath->query("//section[@id='bilder']//button[@data-photo-prev]")->length === 1
        && $xpath->query("//section[@id='bilder']//button[@data-photo-next]")->length === 1
        && $xpath->query("//section[@id='bilder']//div[@data-photo-track]/article[contains(concat(' ', normalize-space(@class), ' '), ' operator-photo-card ')]")->length === 3
        && str_contains($css, '.operator-photo-grid{display:flex;gap:1rem')
        && str_contains($css, 'flex:0 0 calc((100% - 1rem)/2)')
        && str_contains($css, '.operator-photo-card{flex-basis:100%}')
        && str_contains($script, "querySelectorAll('[data-photo-slider]')")
        && str_contains($script, "window.matchMedia('(max-width: 700px)')")
        && str_contains($script, "window.matchMedia('(prefers-reduced-motion: reduce)')"),
    'Bestandsbilder stehen vor dem eingeklappten Foto-Upload mit sichtbarem Abstand' => strpos($rendered, 'data-photo-slider') < strpos($rendered, 'operator-photo-upload-disclosure')
        && str_contains($css, '.operator-photo-slider+.operator-photo-upload-disclosure{margin-top:.5rem}'),
    'Neuigkeit-Upload erklärt die feste 24-Stunden-Laufzeit und bietet den festen Hinweis kompakt an' => $xpath->query("//section[@id='neuigkeiten']//form[contains(concat(' ', normalize-space(@class), ' '), ' operator-news-form ') and contains(concat(' ', normalize-space(@class), ' '), ' form-stack ')]//input[@type='file' and @name='image']")->length === 1
        && $xpath->query("//section[@id='neuigkeiten']//input[@type='checkbox' and @name='is_fixed' and @data-news-fixed-create and not(@checked)]")->length === 1
        && $xpath->query("//section[@id='neuigkeiten']//input[@name='expires_after_24h']")->length === 0
        && str_contains($rendered, 'Nach 24 Stunden automatisch ausgeblendet.')
        && str_contains($rendered, 'Fester Hinweis</strong> <small id="news-fixed-lifetime" class="muted news-lifetime-hint">– läuft nicht nach 24 Stunden ab.</small>')
        && $xpath->query("//section[@id='neuigkeiten']//div[contains(concat(' ', normalize-space(@class), ' '), ' news-type-copy--normal ')]/label[@for='news-body']/following-sibling::small[@id='news-normal-lifetime']")->length === 1
        && $xpath->query("//section[@id='neuigkeiten']//textarea[@id='news-body' and @aria-describedby='news-normal-lifetime']")->length === 1
        && $xpath->query("//section[@id='neuigkeiten']//div[contains(concat(' ', normalize-space(@class), ' '), ' news-type-copy--fixed ')]//input[@data-news-fixed-create and @aria-describedby='news-fixed-lifetime']")->length === 1
        && $xpath->query("//section[@id='neuigkeiten']//div[contains(concat(' ', normalize-space(@class), ' '), ' news-type-copy--fixed ')]/label[contains(concat(' ', normalize-space(@class), ' '), ' news-fixed-option ')]/span/small[@id='news-fixed-lifetime']")->length === 1
        && $xpath->query("//section[@id='neuigkeiten']//div[contains(concat(' ', normalize-space(@class), ' '), ' operator-news-upload-row ')]")->length === 1
        && $xpath->query("//section[@id='neuigkeiten']//details[contains(concat(' ', normalize-space(@class), ' '), ' operator-news-image-options ') and not(@open)]/summary[contains(normalize-space(.), 'Bild hinzuf')]")->length === 1
        && $xpath->query("//section[@id='neuigkeiten']//details[contains(concat(' ', normalize-space(@class), ' '), ' operator-news-image-options ')]//div[contains(concat(' ', normalize-space(@class), ' '), ' image-authenticity-notice ')]")->length === 1
        && $xpath->query("//section[@id='neuigkeiten']//div[contains(concat(' ', normalize-space(@class), ' '), ' operator-news-upload-row ')]/button[@type='submit' and contains(concat(' ', normalize-space(@class), ' '), ' primary ')]")->length === 1
        && str_contains($css, '.operator-news-upload-row{display:grid;grid-template-columns:minmax(0,1fr) auto')
        && str_contains($css, '.news-fixed-option{display:inline-flex;')
        && str_contains($css, '.news-field-heading{display:grid;grid-template-columns:minmax(0,1fr)')
        && str_contains($css, '.news-type-copy{display:grid;gap:var(--dashboard-heading-gap)')
        && str_contains($css, '.news-type-copy--normal{display:flex;align-items:baseline;flex-wrap:wrap')
        && str_contains($css, '.news-type-copy--fixed .news-lifetime-hint{display:inline}')
        && str_contains($css, '.news-type-copy--fixed .news-fixed-option{display:inline-grid;grid-template-columns:auto minmax(0,1fr);align-items:first baseline')
        && str_contains($css, '.news-type-copy--fixed .news-fixed-option input{position:static;align-self:first baseline}')
        && str_contains($css, '.design-system main .fixed-news-toggle input[type=checkbox],.design-system main .news-fixed-option input[type=checkbox]{min-height:0}')
        && str_contains($css, '@media(max-width:799px){.news-field-heading{gap:0}.news-type-copy--normal{min-height:0}.news-type-copy--fixed{padding-top:.25rem}}')
        && str_contains($css, '.news-field-heading{grid-template-columns:repeat(2,minmax(0,1fr))')
        && str_contains($css, '.news-type-copy--fixed{padding-top:0}')
        && str_contains($css, '.operator-news-form{display:grid;gap:var(--content-gap)}')
        && str_contains($css, '.operator-news-image-options>summary{display:flex;align-items:center;min-height:48px')
        && str_contains($css, '@media(max-width:700px){.operator-news-upload-row{grid-template-columns:1fr}')
        && str_contains($script, "fixedCreate.checked ? 'Festen Hinweis speichern' : 'Neuigkeit veröffentlichen'"),
    'Erstellung und globale Anzeige eines festen Hinweises bleiben als getrennte Rollen verständlich' => $xpath->query("//section[@id='neuigkeiten']//section[contains(concat(' ', normalize-space(@class), ' '), ' news-fixed-master-section ')]//strong[normalize-space(.)='Feste Hinweise generell erlauben']")->length === 1
        && $xpath->query("//section[@id='neuigkeiten']//label[contains(concat(' ', normalize-space(@class), ' '), ' news-fixed-option ')]//input[@data-news-fixed-create]")->length === 1
        && $fixedNewsDisabledXpath->query("//section[@id='neuigkeiten']//input[@name='fixed_news_enabled' and not(@checked)]")->length === 1
        && $fixedNewsDisabledXpath->query("//section[@id='neuigkeiten']//div[contains(concat(' ', normalize-space(@class), ' '), ' news-type-copy--fixed ') and not(@hidden)]//input[@name='is_fixed' and @data-news-fixed-create]")->length === 1
        && str_contains($fixedNewsDisabledHtml, 'wird diese Freigabe automatisch aktiviert')
        && str_contains($rendered, 'Das Abschalten entfernt einen aktuell festen Hinweis sofort')
        && str_contains($rendered, 'normale Neuigkeiten bleiben unverändert.'),
    'Große Verwaltungsbereiche werden mit Vorschautext platzsparend eingeklappt' => str_contains($script, "selector: '#operator-master-data'")
        && str_contains($script, "selector: '#standinformationen'")
        && str_contains($script, "selector: '#bilder'")
        && str_contains($script, "selector: '#zahlungen'")
        && str_contains($script, "selector: '#gemeinsam'")
        && str_contains($script, 'Lade bis zu vier Mitbetreiber ein')
        && str_contains($script, "selector: '#massenimport'")
        && !str_contains($script, "selector: '#neuigkeiten'")
        && !str_contains($script, "selector: '.restock-panel'")
        && str_contains($script, "details.className = 'operator-section-disclosure'")
        && str_contains($script, "content.className = 'operator-section-content'")
        && str_contains($css, '.operator-section-preview{max-width:760px;color:var(--muted)}')
        && str_contains($css, '.operator-collapsible-panel{padding:0;overflow:hidden}'),
    'Zugeklappte Verwaltungsbereiche stehen breit zweispaltig und geöffnet wieder über die volle Breite' => str_contains($css, '@media(min-width:760px){.operator-dashboard{grid-template-columns:repeat(2,minmax(0,1fr));column-gap:var(--dashboard-card-gap)}')
        && str_contains($css, '.operator-dashboard>.operator-collapsible-panel:not(.operator-collapsible-open){grid-column:auto}')
        && str_contains($css, '.operator-dashboard>.operator-collapsible-panel.operator-collapsible-open{grid-column:1/-1}')
        && str_contains($script, "section.classList.toggle('operator-collapsible-open', details.open)")
        && str_contains($script, "details.addEventListener('toggle', syncSectionState)"),
    'Lange Verwaltungsbereiche öffnen ohne automatischen Scrollsprung nach unten' => str_contains($script, 'let pendingDisclosureScroll = null')
        && str_contains($script, "summary.addEventListener('click', rememberDisclosureScroll)")
        && str_contains($script, "requestAnimationFrame(() => window.scrollTo({ left: scrollPosition.left, top: scrollPosition.top, behavior: 'auto' }))"),
    'Weitere Stände und das Neuigkeiten-Archiv sind platzsparend einklappbar' => str_contains($script, "selector: '#massenimport'")
        && str_contains($script, "preview: 'Reiche mehrere Verkaufsstellen per Datei oder einen weiteren Stand über das Meldeformular ein.'")
        && str_contains($script, "selector: '#neuigkeiten-archiv'")
        && str_contains($script, "eyebrow: 'Archiv', title: 'Neuigkeiten-Archiv', preview: 'Reaktiviere entfernte oder automatisch abgelaufene Meldungen.'")
        && str_contains($css, '.operator-dashboard>#neuigkeiten-archiv{order:21;grid-column:1/-1}')
        && !str_contains($script, 'newsManagement.after(socialCampaign)')
        && !str_contains($script, 'socialCampaign.after(newsArchive)'),
    'Gestapelte Formulare besitzen einen zentralen Abstandsstandard' => str_contains($css, '.form-stack{display:grid;gap:var(--dashboard-field-gap)}')
        && str_contains($css, '.form-stack>.button{justify-self:start}'),
    'Funktionsboxen verwenden die Zahlungsbox als gemeinsame Layoutvorlage' => $xpath->query("//section[@id='betreiber-newsletter' and contains(concat(' ', normalize-space(@class), ' '), ' operator-feature-panel ')]/p[contains(concat(' ', normalize-space(@class), ' '), ' eyebrow ')]")->length === 1
        && $xpath->query("//section[@id='massenimport' and contains(concat(' ', normalize-space(@class), ' '), ' operator-feature-panel ')]/div[contains(concat(' ', normalize-space(@class), ' '), ' operator-feature-intro ')]")->length === 1
        && $xpath->query("//section[@id='stand-bekannter-machen' and contains(concat(' ', normalize-space(@class), ' '), ' operator-feature-panel ')]/header/div[contains(concat(' ', normalize-space(@class), ' '), ' operator-feature-intro ')]")->length === 1
        && $xpath->query("//section[@id='gemeinsam' and contains(concat(' ', normalize-space(@class), ' '), ' operator-feature-panel ')]/p[contains(concat(' ', normalize-space(@class), ' '), ' eyebrow ')]")->length === 1
        && $xpath->query("//section[@id='gemeinsam']/div[contains(concat(' ', normalize-space(@class), ' '), ' operator-feature-intro ')]/dl")->length === 1
        && $xpath->query("//section[contains(concat(' ', normalize-space(@class), ' '), ' operator-newsletter-notice ') and contains(concat(' ', normalize-space(@class), ' '), ' operator-feature-panel ')]/div[contains(concat(' ', normalize-space(@class), ' '), ' operator-feature-intro ')]")->length === 1
        && str_contains($css, '.dashboard-card__header{display:grid;gap:var(--dashboard-heading-gap);min-width:0}')
        && str_contains($css, '.operator-feature-intro{display:grid;gap:var(--content-gap);margin:0}')
        && str_contains($css, '.operator-feature-intro p{margin:0}')
        && str_contains($css, '.operator-feature-intro dl{margin:0}')
        && str_contains($css, '.social-campaign{scroll-margin-top:6rem;min-width:0;padding:var(--dashboard-card-padding)'),
    'Neuigkeiten, Archiv und Stand-bekannter-Bereich stehen in der Arbeitsreihenfolge' => str_contains($css, '.operator-dashboard>.restock-panel{order:10}.operator-dashboard>#neuigkeiten{order:20}.operator-dashboard>#neuigkeiten-archiv{order:21;grid-column:1/-1}.operator-dashboard>#stand-bekannter-machen{order:22}')
        && strpos($rendered, 'id="neuigkeiten"') < strpos($rendered, 'id="neuigkeiten-archiv"')
        && strpos($rendered, 'id="neuigkeiten-archiv"') < strpos($rendered, 'id="stand-bekannter-machen"')
        && str_contains($css, '.operator-dashboard>#zahlungen{order:50}')
        && str_contains($css, '.operator-dashboard>#betreiber-newsletter{order:60}')
        && str_contains($css, '.operator-dashboard>#gemeinsam{order:70}')
        && str_contains($css, '.operator-dashboard>#massenimport{order:80}'),
    'Geöffnete Beitragskanäle werden nach dem Layoutwechsel sichtbar positioniert' => str_contains($socialScript, 'function scrollChannelIntoView(el)')
        && str_contains($socialScript, "typeof crypto.randomUUID === 'function'")
        && str_contains($socialScript, 'crypto.getRandomValues(new Uint8Array(16))')
        && str_contains($socialScript, 'setTimeout(() => {')
        && str_contains($socialScript, "el.scrollIntoView({behavior: reducedMotion ? 'auto' : 'smooth', block: 'start'})")
        && str_contains($socialScript, 'scrollChannelIntoView(el);')
        && str_contains($css, '.social-channel{scroll-margin-top:6rem;'),
    'Standorttyp und regelmäßige Verkaufszeiten sind in der Betreiberverwaltung sichtbar' => str_contains($rendered, '<strong>Verkaufsstelle:</strong> Markthändler')
        && str_contains($rendered, 'name="availability_text"')
        && str_contains($rendered, 'Dienstag 8–13 Uhr und Freitag 9–15 Uhr'),
    'Zahlungsarten besitzen ein eigenes Formular mit zwei klar getrennten Karten' => $xpath->query("//section[@id='zahlungen']//form[contains(concat(' ', normalize-space(@class), ' '), ' payment-form ')]")->length === 1
        && $xpath->query("//section[@id='zahlungen']//div[contains(concat(' ', normalize-space(@class), ' '), ' payment-method-card ')]")->length === 2,
    'Zahlungsarten und Schilder besitzen getrennte Aktionen' => $xpath->query("//section[@id='zahlungen']//button[@name='payment_action' and @value='save']")->length === 1
        && $xpath->query("//section[@id='zahlungen']//button[@name='payment_action' and @value='generate_paypal' and @formtarget='_blank']")->length === 1
        && $xpath->query("//section[@id='zahlungen']//button[@name='payment_action' and @value='generate_wero' and @formtarget='_blank']")->length === 1
        && $xpath->query("//section[@id='zahlungen']//input[@name='paypal_input' and @required]")->length === 0
        && !str_contains($script, 'paypalInput.required'),
    'PayPal- und Wero-Hilfe bleiben platzsparend aufklappbar' => $xpath->query("//section[@id='zahlungen']//details[contains(concat(' ', normalize-space(@class), ' '), ' payment-howto ')]")->length === 2
        && $xpath->query("//section[@id='zahlungen']//details[contains(concat(' ', normalize-space(@class), ' '), ' payment-howto ')]/summary[contains(normalize-space(.), \"So funktioniert's\")]")->length === 2
        && str_contains($css, '.payment-howto summary span{display:inline-grid'),
    'Schilderstellung ist je Zahlungsart standardmäßig eingeklappt' => $xpath->query("//section[@id='zahlungen']//details[contains(concat(' ', normalize-space(@class), ' '), ' payment-sign-builder ') and not(@open)]")->length === 2
        && $xpath->query("//details[contains(concat(' ', normalize-space(@class), ' '), ' payment-sign-builder ')]//button[contains(concat(' ', normalize-space(@class), ' '), ' payment-sign-action ')]")->length === 2
        && str_contains($css, '.payment-sign-builder-content{display:grid;gap:1rem'),
    'Zahlungshilfen verwenden verständliche Beschriftungen und gemeinsame Hinweise' => str_contains($rendered, 'PayPal und Wero – Bezahlen leicht gemacht')
        && str_contains($rendered, 'PayPal-Zahlung anbieten')
        && str_contains($rendered, 'Wero-Zahlung anbieten')
        && str_contains($rendered, 'Wero-Schild erstellen')
        && str_contains($rendered, 'Gut zu wissen:')
        && str_contains($rendered, 'Hinweis zu Gebühren:')
        && $xpath->query("//section[@id='zahlungen']//div[contains(concat(' ', normalize-space(@class), ' '), ' payment-shared-notes ')]")->length === 1,
    'Aufstellerbestellung besitzt zwei getrennte rabattierte Hauptaktionen' => $xpath->query("//section[@id='zahlungen']//div[contains(concat(' ', normalize-space(@class), ' '), ' payment-print-shop ')]//form[@action='/angebote/a5-aufsteller']")->length === 1
        && $xpath->query("//section[@id='zahlungen']//div[contains(concat(' ', normalize-space(@class), ' '), ' payment-print-shop ')]//form[@action='/angebote/a6-aufsteller']")->length === 1
        && str_contains($rendered, 'Großer Werbeaufsteller A5')
        && str_contains($rendered, 'Kleiner PayPal-/Wero-Aufsteller A6')
        && str_contains($rendered, '25&nbsp;% Rabatt')
        && $xpath->query("//section[@id='zahlungen']//div[contains(concat(' ', normalize-space(@class), ' '), ' payment-print-shop ')]//button[contains(concat(' ', normalize-space(@class), ' '), ' primary ')]")->length === 2
        && str_contains($css, '.shop-offer-actions{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1rem}')
        && !str_contains($rendered, 'in Arbeit'),
    'Aktuelle Neuigkeiten und Archiv stehen vor den Bildern' => strpos($rendered, 'id="neuigkeiten-verlauf"') < strpos($rendered, 'id="neuigkeiten-archiv"')
        && strpos($rendered, 'id="neuigkeiten-archiv"') < strpos($rendered, 'id="bilder"')
        && strpos($rendered, 'id="zahlungen"') < strpos($rendered, 'id="gemeinsam"')
        && substr_count(substr($rendered, strpos($rendered, 'id="zahlungen"'), strpos($rendered, 'id="gemeinsam"') - strpos($rendered, 'id="zahlungen"')), '<section') === 1,
    'Zahlungsarten wechseln auf kleinen Bildschirmen in eine Spalte' => str_contains($css, '@media(max-width:700px){.payment-method-grid{grid-template-columns:1fr}'),
    'Dashboard-Abstände folgen zentralen Tokens auf Desktop und Mobil' => str_contains($css, ':root{--dashboard-card-padding:var(--box-padding);--dashboard-card-gap:var(--box-gap);--dashboard-section-gap:1rem;--dashboard-heading-gap:var(--label-gap);--dashboard-field-gap:1rem;--dashboard-action-gap:var(--action-gap)}')
        && str_contains($css, '.operator-dashboard{display:grid;grid-template-columns:minmax(0,1fr);gap:var(--dashboard-card-gap)}')
        && str_contains($css, '.operator-dashboard>section{margin:0}')
        && str_contains($css, '.operator-dashboard-heading{margin-bottom:0}')
        && str_contains($css, '.operator-section-disclosure>summary{position:relative;display:grid;gap:var(--dashboard-heading-gap);padding:var(--dashboard-card-padding)')
        && str_contains($css, '.dashboard-card__section+.dashboard-card__section{padding-top:var(--dashboard-section-gap);border-top:1px solid var(--border)}')
        && !str_contains($css, '.operator-news-create{'),
    'Gemeinsame Verwaltung listet mehrere Mitbetreiber einzeln' => $xpath->query("//article[contains(concat(' ', normalize-space(@class), ' '), ' cooperator-entry ')]")->length === 2
        && str_contains($rendered, 'Mitbetreiber 1') && str_contains($rendered, 'Mitbetreiber 2')
        && $xpath->query("//form[contains(concat(' ', normalize-space(@class), ' '), ' cooperator-invite-form ')]//label[contains(normalize-space(.), 'Mitbetreiber einladen')]")->length === 1,
    'Jeder Mitbetreiber besitzt eine gezielt adressierte Entfernen-Aktion' => $xpath->query("//form[contains(concat(' ', normalize-space(@class), ' '), ' cooperator-remove-form ')]/input[@name='permission_id']")->length === 2
        && $xpath->query("//form[contains(concat(' ', normalize-space(@class), ' '), ' cooperator-resend-form ')]/input[@name='permission_id' and @value='21']")->length === 1
        && $xpath->query("//form[contains(concat(' ', normalize-space(@class), ' '), ' cooperator-remove-form ')]/label[contains(concat(' ', normalize-space(@class), ' '), ' check ')]")->length === 2,
    'Mitbetreiber-Aktionen bleiben kompakt nebeneinander und brechen nur bei Platzmangel um' => str_contains($css, '.cooperator-actions{display:flex;flex-wrap:wrap;gap:.5rem;align-items:center')
        && str_contains($css, '.cooperator-remove-form{display:flex!important;flex-direction:row;flex-wrap:wrap;align-items:center')
        && str_contains($css, '.cooperator-actions .button{height:auto;align-self:center;padding:.65rem .8rem;white-space:nowrap}')
        && !str_contains($css, '.cooperator-remove-form{display:grid;grid-template-columns:1fr}'),
];

$failed = [];
foreach ($checks as $name => $passed) {
    echo ($passed ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
    if (!$passed) $failed[] = $name;
}

echo count($checks) . ' Prüfungen, ' . count($failed) . " fehlgeschlagen\n";
exit($failed === [] ? 0 : 1);
