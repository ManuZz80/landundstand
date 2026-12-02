<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require_once BASE_PATH . '/app/Support/functions.php';

unset($_SESSION['operator_access']);
$brand = \App\Support\Config::branding();
$navigation = ['items' => [['label' => 'Stände finden', 'href' => '/', 'active' => false]], 'submissionActive' => false];

ob_start();
require BASE_PATH . '/app/Views/partials/header.php';
$renderedHeader = (string) ob_get_clean();

$dom = new DOMDocument();
@$dom->loadHTML('<!doctype html><html><body>' . $renderedHeader . '</body></html>');
$xpath = new DOMXPath($dom);

assert_true($xpath->query("//header//a[contains(concat(' ', normalize-space(@class), ' '), ' operator-login-standalone ') and @href='/betreiber-login' and normalize-space(.)='Betreiber-Login']")->length === 1, 'Der anonyme Header enthält keinen Betreiber-Login an der vorgesehenen Position.');
assert_true($xpath->query("//nav[@id='primary-navigation']/a[contains(concat(' ', normalize-space(@class), ' '), ' nav-search-action ') and @href='/']")->length === 1 && str_contains($renderedHeader, '>Stände finden</a>'), '„Stände finden“ ist nicht als Hauptaktion gekennzeichnet.');
assert_true($xpath->query("//nav[@id='primary-navigation']/a[contains(concat(' ', normalize-space(@class), ' '), ' nav-action ') and @href='/stand-melden']")->length === 1, 'Die Aktion zum Eintragen eines Stands fehlt neben dem Betreiber-Login.');
assert_true($xpath->query("//form[contains(concat(' ', normalize-space(@class), ' '), ' operator-header-logout ')]")->length === 0, 'Der anonyme Header zeigt eine Abmeldeaktion.');
assert_true(strpos($renderedHeader, 'class="brand"') < strpos($renderedHeader, 'operator-login-standalone') && strpos($renderedHeader, 'id="primary-navigation"') < strpos($renderedHeader, 'operator-login-standalone'), 'Der Betreiber-Login steht nicht innerhalb der aufklappbaren Navigation.');

$header = (string) file_get_contents(BASE_PATH . '/app/Views/partials/header.php');
$css = (string) file_get_contents(BASE_PATH . '/public/assets/css/app.css');
$routes = (string) file_get_contents(BASE_PATH . '/public/index.php');
$view = (string) file_get_contents(BASE_PATH . '/app/Views/operator/global-login.php');
$controller = (string) file_get_contents(BASE_PATH . '/app/Controllers/OperatorController.php');
$service = (string) file_get_contents(BASE_PATH . '/app/Services/OperatorAccessService.php');

assert_true(str_contains($header, '<?php else: ?><a class="operator-login-action operator-login-standalone"') && str_contains($header, 'operator-session-marker'), 'Der Login-Button wird im angemeldeten Zustand nicht durch die Betreiberkennzeichnung ersetzt.');
assert_true(str_contains($header, 'class="operator-header-logout"') && str_contains($header, '>Ausloggen</button>') && str_contains($header, '/abmelden'), 'Die eingeloggte Betreiberkennzeichnung besitzt keine kompakte Abmeldeaktion.');
assert_true(str_contains($css, '.operator-login-action{display:inline-flex;align-items:center;justify-content:center;gap:.4rem;flex:0 0 auto;padding:.48rem .72rem') && str_contains($css, 'border-radius:99px') && str_contains($css, 'font-size:.78rem'), 'Der Betreiber-Login entspricht nicht den kompakten Abmessungen der eingeloggten Betreiberkennzeichnung.');
assert_true(str_contains($header, 'class="header-account"') && str_contains($css, '.header-account{display:flex;align-items:center;gap:.5rem'), 'Der Betreiberzugang besitzt keinen gemeinsamen Aktionscontainer.');
assert_true(str_contains($css, '.site-header .primary-nav{display:flex;align-items:center;justify-content:flex-end;gap:.45rem') && str_contains($css, '.primary-nav>a{white-space:nowrap;text-decoration:none;font-weight:700}'), 'Die Desktop-Navigation ist im eingeloggten Zustand nicht gegen einen unerwünschten Zeilenumbruch abgesichert.');
assert_true(str_contains($css, '.header-account{grid-column:1/-1;') && str_contains($css, '.site-header .primary-nav.is-open{display:grid}'), 'Der Betreiberzugang ist im mobilen Menü nicht erreichbar.');
assert_true(str_contains($css, '.primary-nav .nav-search-action{background:var(--green-800);color:#fff') && str_contains($css, '.primary-nav .nav-action{background:var(--green-100);color:var(--green-950)!important'), 'Die farbliche Priorität von Suche und Eintrag ist nicht korrekt getauscht.');
assert_true(str_contains($css, '.operator-logout-button{') && str_contains($css, 'color:#8a2f24'), 'Der kleine rötliche Ausloggen-Button besitzt keine zentrale Gestaltung.');
assert_true(str_contains($routes, "\$path === '/betreiber-login'") && str_contains($routes, 'globalLoginForm') && str_contains($routes, 'globalLogin'), 'Die globale Betreiber-Anmeldung ist nicht für GET und POST geroutet.');
assert_true(str_contains($view, 'Betreiber-E-Mail-Adresse') && str_contains($view, 'Verwaltungslink anfordern') && str_contains($view, "turnstile_widget('operator_global_access', 'follow')"), 'Das globale Betreiber-Anmeldeformular ist unvollständig.');
assert_true(str_contains($view, 'content-shell narrow-shell') && str_contains($view, 'class="panel form-stack"') && str_contains($css, '.form-stack{display:grid;gap:var(--dashboard-field-gap)}'), 'Containerstruktur oder Formularabstand des Betreiber-Logins ist nicht standardisiert.');
assert_true(str_contains($controller, "RateLimiter::allow('operator_global_access'") && str_contains($controller, "TurnstileService::verify") && str_contains($service, 'requestGlobalLink'), 'Der zentrale Betreiber-Login verwendet nicht die bestehenden Schutz- und Zugangswege.');

echo "PASS Prominenter Betreiber-Login ist im Header und als passwortloser Zugang verfügbar.\n";
