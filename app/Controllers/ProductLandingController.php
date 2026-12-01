<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\StandRepository;
use App\Services\ProductLandingService;
use App\Support\Config;
use App\Support\View;

final class ProductLandingController
{
    public function show(string $path): void
    {
        $landing = ProductLandingService::byPath($path);
        if ($landing === null) {
            http_response_code(404);
            View::render('errors/404', [], 'Nicht gefunden');
            return;
        }

        $repository = new StandRepository();
        $stands = ProductLandingService::prioritizeStands(
            $landing,
            $repository->searchProductLanding($landing['category_slug'], $landing['evidence_terms'] ?? [])
        );
        if ($stands === []) {
            http_response_code(404);
            View::render('errors/404', [], 'Nicht gefunden');
            return;
        }

        $byLocality = [];
        foreach ($stands as $stand) $byLocality[(string) $stand['locality']][] = $stand;
        ksort($byLocality, SORT_NATURAL | SORT_FLAG_CASE);

        View::render('product-category', [
            'landing' => $landing,
            'stands' => $stands,
            'standsByLocality' => $byLocality,
            'relatedLandings' => array_values(array_filter(
                ProductLandingService::available($repository),
                static fn (array $page): bool => $page['category_slug'] !== $landing['category_slug']
            )),
            'mapStyle' => Config::mapStyle(),
        ], $landing['h1']);
    }
}
