<?php

declare(strict_types=1);
namespace App\Services;

use App\Repositories\StandRepository;
use App\Support\Config;

/** Versioned, explicitly public projection of the existing website data. */
final class MobilePublicData
{
    public const SEARCH_LIMIT = 250;

    public function configuration(): array
    {
        return [
            'name' => 'Land & Stand', 'claim' => 'Gutes vom Wegesrand',
            'map_style' => Config::mapStyle(),
            'categories' => (new StandRepository())->categories(),
            'sale_types' => array_map(static fn($key, $label) => ['key' => $key, 'label' => $label], array_keys(sale_type_options()), array_values(sale_type_options())),
            'radii' => [5, 10, 20, 50, 100],
            'capabilities' => ['operator_accounts' => true, 'visitor_accounts' => false, 'push' => false, 'submissions' => true, 'native_screens' => 1],
        ];
    }

    public function summary(array $row): array
    {
        $keys = ['public_id', 'slug', 'name', 'latitude', 'longitude', 'locality', 'postal_code', 'description', 'categories', 'sale_type', 'provider_type', 'availability_text', 'closed', 'operation_label', 'verified', 'freshly_restocked', 'distance_km', 'map_points', 'review_count', 'average_rating'];
        $result = array_intersect_key($row, array_flip($keys));
        $result['award_label'] = (string) ($row['award_label'] ?? '');
        $result['organic_declared'] = !empty($row['organic_declared']);
        $result['sale_type_label'] = sale_type_label($row['sale_type'] ?? null);
        $result['photo_url'] = empty($row['primary_photo_id']) ? null : '/media/stand-photo/' . (int) $row['primary_photo_id'] . '.webp';
        return $result;
    }

    public function detail(string $slug): ?array
    {
        $repository = new StandRepository();
        $stand = $repository->findPublished($slug);
        if (!$stand) {
            $alias = $repository->currentPublishedSlugForAlias($slug);
            $stand = $alias ? $repository->findPublished($alias) : null;
        }
        if (!$stand) return null;
        $id = (int) $stand['id'];
        $result = $this->summary($stand);
        foreach (['exact_offer', 'street_public', 'house_number_public', 'location_description', 'public_marker_precision', 'website_url', 'social_url', 'self_service', 'trust_box', 'accepts_paypal', 'accepts_wero'] as $key) $result[$key] = $stand[$key] ?? null;
        $result['events'] = $stand['sale_type'] === 'farm_shop' ? (new StandEventService())->upcomingForStand($id) : [];
        $result['other_locations'] = $repository->otherPublishedLocations($id);
        $result['organic'] = (new OrganicCertificationService())->publicForStand($id);
        $result['photos'] = array_map(static fn(array $photo): array => [
            'url' => '/media/stand-photo/' . (int) $photo['id'] . '.webp',
            'alt' => $photo['alt_text'] ?: $stand['name'],
            'width' => (int) $photo['width'], 'height' => (int) $photo['height'],
        ], $repository->photosForPublishedStand($id));
        $result['stops'] = $repository->mobileRouteStops($id);
        $result['news'] = array_map([$this, 'newsItem'], (new NewsLikeService())->withViewerState($repository->standDetailNews($id)));
        foreach ($result['news'] as &$item) { $item['stand_name'] = $stand['name']; $item['slug'] = $stand['slug']; $item['stand_photo_url'] = $result['photo_url'] ?? ($result['photos'][0]['url'] ?? null); $item['verified'] = (bool) $stand['verified']; }
        unset($item);
        $reviews = new StandReviewService();
        $result['reviews'] = $reviews->publishedForStand($id);
        $result['review_summary'] = $reviews->summaryForStand($id);
        $result['seasons'] = [];
        $categoryNames = array_column($repository->categories(), 'name', 'slug');
        foreach (SeasonCalendar::assigned($id) as $key) {
            $season = SeasonCalendar::lookup($key);
            if ($season && in_array($categoryNames[$season[1]] ?? null, $stand['categories'], true)) {
                $result['seasons'][] = ['key' => $key, 'name' => $season[0], 'from_month' => $season[2], 'to_month' => $season[3], 'in_season' => SeasonCalendar::inMonth($season, (int) date('n'))];
            }
        }
        return $result;
    }

    public function newsItem(array $row): array
    {
        $result = array_intersect_key($row, array_flip(['id', 'body', 'published_at', 'expires_at', 'stand_name', 'slug', 'locality', 'postal_code', 'is_fixed', 'freshly_restocked']));
        $result['is_fixed'] = !empty($row['is_fixed']);
        $result['freshly_restocked'] = !empty($row['freshly_restocked']);
        $result['like_count'] = (int) ($row['like_count'] ?? 0);
        $result['viewer_liked'] = !empty($row['viewer_liked']);
        $result['verified'] = !empty($row['verified']);
        $result['stand_photo_url'] = empty($row['primary_photo_id']) ? null : '/media/stand-photo/' . (int) $row['primary_photo_id'] . '.webp';
        $result['photo_url'] = empty($row['image_file_name']) ? null : '/media/stand-news/' . (int) $row['id'] . '.webp';
        return $result;
    }
}
