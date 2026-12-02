<?php

declare(strict_types=1);

$basePath = dirname(__DIR__);
$assert = static function (bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
};

$materials = (string) file_get_contents($basePath . '/app/Views/materials.php');
$dashboard = (string) file_get_contents($basePath . '/app/Views/operator/dashboard.php');
$providers = (string) file_get_contents($basePath . '/app/Views/providers.php');
$controller = (string) file_get_contents($basePath . '/app/Controllers/ShopOfferController.php');
$css = (string) file_get_contents($basePath . '/public/assets/css/app.css');

foreach ([$materials, $dashboard, $providers] as $view) {
    $assert(str_contains($view, 'action="/angebote/a5-aufsteller"'), 'Der A5-Vorteilsweg fehlt in einer Betreiberansicht.');
    $assert(str_contains($view, 'action="/angebote/a6-aufsteller"'), 'Der A6-Vorteilsweg fehlt in einer Betreiberansicht.');
    $assert(str_contains($view, 'Großer Werbeaufsteller A5'), 'Die eindeutige A5-Beschriftung fehlt.');
    $assert(str_contains($view, 'Kleiner PayPal-/Wero-Aufsteller A6'), 'Die eindeutige A6-Beschriftung fehlt.');
    $assert(str_contains($view, 'class="shop-offer-actions"'), 'Die beiden Rabattaktionen verwenden keine gemeinsame horizontale Aktionsgruppe.');
    $assert(str_contains($view, '<button class="button primary" type="submit">Großer Werbeaufsteller A5'), 'Der A5-Button ist nicht grün.');
    $assert(str_contains($view, '<button class="button primary" type="submit">Kleiner PayPal-/Wero-Aufsteller A6'), 'Der A6-Button ist nicht grün.');
}

$assert(substr_count($materials, 'target="_blank" rel="noopener"') === 2, 'Die beiden Rabattbuttons auf der Markenmaterial-Seite öffnen nicht sicher in einem neuen Tab.');
$assert(!str_contains($providers, 'target="_blank" rel="noopener"'), 'Die Anbieter-Seite wurde entgegen der Vorgabe auf einen neuen Tab umgestellt.');
$assert(!str_contains($dashboard, 'target="_blank" rel="noopener"'), 'Die Betreiberverwaltung wurde entgegen der Vorgabe auf einen neuen Tab umgestellt.');

$assert(str_contains($materials, '25&nbsp;% Rabatt'), 'Der Rabattvorteil wird auf der Markenmaterial-Seite nicht klar genannt.');
$assert(str_contains($providers, 'Angemeldete Betreiber'), 'Die Anbieter-Seite erklärt die Betreiberbindung nicht.');
$assert(str_contains($controller, 'OperatorAuth::hasManagedStand()'), 'Die Vorteilsfreigabe ist nicht an eine aktive Betreiberanmeldung gebunden.');
$assert(!str_contains($materials . $dashboard, 'in Arbeit'), 'Der verfügbare Bestellweg wird weiterhin als in Arbeit bezeichnet.');
$assert(!str_contains($materials . $dashboard, 'mertineit.org/shop/?utm_source=landundstand'), 'Eine Betreiberansicht umgeht den geschützten Vorteilsweg mit einem allgemeinen Shoplink.');
$assert(str_contains($css, '.shop-offer-actions{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1rem}'), 'Die Rabattbuttons stehen auf Desktop nicht nebeneinander.');
$assert(str_contains($css, '@media(max-width:700px){.shop-offer-actions{grid-template-columns:1fr}'), 'Die Rabattbuttons besitzen keinen lesbaren mobilen Umbruch.');

echo "PASS operator-bound A5/A6 shop offer UI\n";
