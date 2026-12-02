<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$controller = (string) file_get_contents(BASE_PATH . '/app/Controllers/HomeController.php');
$repository = (string) file_get_contents(BASE_PATH . '/app/Repositories/StandRepository.php');
$home = (string) file_get_contents(BASE_PATH . '/app/Views/home.php');
$view = (string) file_get_contents(BASE_PATH . '/app/Views/news-index.php');
$router = (string) file_get_contents(BASE_PATH . '/public/index.php');
$sitemap = (string) file_get_contents(BASE_PATH . '/app/Services/SitemapService.php');
$css = (string) file_get_contents(BASE_PATH . '/public/assets/css/home-search.css');

$checks = [
    'Startseite verlinkt die eigenständige Neuigkeitenübersicht' => str_contains($home, 'href="/neuigkeiten"')
        && str_contains($home, 'home-section-link'),
    'Startseite begrenzt Neuigkeiten auf einen Eintrag je Verkaufsstand' => str_contains($controller, 'latestNewsPerStand(6)')
        && str_contains($repository, 'public function latestNewsPerStand('),
    'Mobil bleibt genau die erste Neuigkeitenkachel sichtbar' => str_contains($css, '.home-news-list > article:nth-of-type(n + 2)')
        && str_contains($css, '.home-section-link'),
    'Öffentliche Neuigkeitenroute und indexierbare Seite sind registriert' => str_contains($router, "\$path === '/neuigkeiten'")
        && str_contains($sitemap, 'SeoService::indexableStaticPaths()')
        && in_array('neuigkeiten', App\Services\SeoService::indexableStaticPaths(), true),
    'Separate Funktionsroute ist registriert und indexierbar' => str_contains($router, "\$path === '/funktionen'")
        && in_array('funktionen', App\Services\SeoService::indexableStaticPaths(), true),
    'Neuigkeitenübersicht verwendet die veröffentlichten Meldungen mit Seitennavigation' => str_contains($controller, 'public function news()')
        && str_contains($controller, 'latestNewsCount()')
        && str_contains($repository, 'public function latestNewsCount()')
        && str_contains($repository, 'OFFSET {$offset}')
        && str_contains($view, 'news-pagination')
        && str_contains($view, '/media/stand-news/'),
    'Standmeldungen und Plattformfunktionen sind in getrennten Templates' => !str_contains($view, 'platformNews')
        && str_contains($controller, "View::render('feature-index'")
        && is_file(BASE_PATH . '/app/Views/feature-index.php'),
];

$failed = array_keys(array_filter($checks, static fn (bool $passed): bool => !$passed));
foreach ($checks as $name => $passed) echo ($passed ? 'PASS' : 'FAIL') . ' ' . $name . PHP_EOL;
exit($failed === [] ? 0 : 1);
