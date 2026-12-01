<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\StandRepository;
use App\Services\StandReviewService;
use App\Services\NewsLikeService;
use App\Services\ProductLandingService;
use App\Services\StandEventService;
use App\Services\OrganicCertificationService;
use App\Support\View;

final class StandController
{
    public function show(string $slug): void
    {
        if (\App\Support\NativeRequest::$active && ($_GET['format'] ?? '') === 'data') {
            $detail = (new \App\Services\MobilePublicData())->detail($slug);
            if ($detail === null) http_response_code(404);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($detail ?? ['message' => 'Dieser Stand ist nicht öffentlich verfügbar.'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            return;
        }
        $repository = new StandRepository();
        $stand = $repository->findPublished($slug);
        if (!$stand) {
            $currentSlug = $repository->currentPublishedSlugForAlias($slug);
            if ($currentSlug !== null) {
                header('Location: /stand/' . rawurlencode($currentSlug), true, 301);
                return;
            }
            http_response_code(404);
            View::render('errors/404', [], 'Nicht gefunden');
            return;
        }
        $reviewService = new StandReviewService();
        $news = $repository->standDetailNews((int) $stand['id']);
        View::render('stand-detail', [
            'stand' => $stand,
            'photos' => $repository->photosForPublishedStand((int) $stand['id']),
            'mobileRouteStops' => $repository->mobileRouteStops((int) $stand['id']),
            'standEvents' => $stand['sale_type'] === 'farm_shop' ? (new StandEventService())->upcomingForStand((int) $stand['id']) : [],
            'otherLocations' => $repository->otherPublishedLocations((int) $stand['id']),
            'news' => (new NewsLikeService())->withViewerState($news),
            'reviews' => $reviewService->publishedForStand((int) $stand['id']),
            'reviewSummary' => $reviewService->summaryForStand((int) $stand['id']),
            'categoryLandings' => ProductLandingService::linksForCategoryNames($stand['categories'], $repository),
            'organicCertification' => (new OrganicCertificationService())->publicForStand((int) $stand['id']),
        ], $stand['name']);
    }

    public function showByPublicId(string $publicId): void
    {
        $stand = (new StandRepository())->findPublishedByPublicId($publicId);
        if (!$stand) {
            http_response_code(404);
            View::render('errors/404', [], 'Nicht gefunden');
            return;
        }

        header('Location: /stand/' . rawurlencode((string) $stand['slug']), true, 301);
    }
}

