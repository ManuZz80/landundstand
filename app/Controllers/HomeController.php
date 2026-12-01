<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\StandRepository;
use App\Services\ProductLandingService;
use App\Support\Config;
use App\Support\View;

final class HomeController
{
    public function index(): void
    {
        $repository = new StandRepository();
        $key=$_GET['saisonprodukt']??null;
        $season=is_string($key) ? \App\Services\SeasonCalendar::lookup($key) : null;
        View::render('home', [
            'seasonName'=>$season[0]??null,
            'initialStands' => $key===null ? $repository->homepageStands() : ($season ? $repository->search(null,null,20,null,season:$season) : []),
            'latestNews' => $repository->latestNewsPerStand(6),
            'categories' => $repository->categories(),
            'productLandings' => ProductLandingService::available($repository),
            'mapStyle' => Config::mapStyle(),
        ], 'Verkaufsstände in Brandenburg entdecken');
    }

    public function news(): void
    {
        $repository = new StandRepository();
        $page = max(1, (int) ($_GET['seite'] ?? 1));
        $pageSize = 12;
        $total = $repository->latestNewsCount();
        $totalPages = max(1, (int) ceil($total / $pageSize));
        if ($page > $totalPages) $page = $totalPages;

        if (\App\Support\NativeRequest::$active && ($_GET['format'] ?? '') === 'data') {
            $rows = (new \App\Services\NewsLikeService())->withViewerState($repository->latestNews($pageSize, ($page - 1) * $pageSize));
            $projection = new \App\Services\MobilePublicData();
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['items' => array_map([$projection, 'newsItem'], $rows), 'page' => $page, 'has_more' => $page < $totalPages], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            return;
        }
        View::render('news-index', [
            'news' => $repository->latestNews($pageSize, ($page - 1) * $pageSize),
            'page' => $page,
            'totalPages' => $totalPages,
        ], 'Neuigkeiten der Verkaufsstände');
    }

    public function features(): void
    {
        View::render('feature-index', [
            'platformNews' => require BASE_PATH . '/app/Content/platform-news.php',
        ], 'Neue Funktionen bei Land & Stand');
    }
}

