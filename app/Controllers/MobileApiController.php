<?php

declare(strict_types=1);
namespace App\Controllers;

use App\Repositories\StandRepository;
use App\Services\MobilePublicData;
use App\Services\PublicStandSearchService;
use App\Support\RateLimiter;

final class MobileApiController
{
    public function handle(string $path, string $method): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: private, no-store');
        try {
            if ($method !== 'GET') {
                header('Allow: GET, HEAD');
                $this->error('method_not_allowed', 'Diese Anfrage wird nicht unterstützt.', 405);
                return;
            }
            if (!RateLimiter::allow('mobile_api_v1', 120, 60)) {
                header('Retry-After: 60');
                $this->error('rate_limited', 'Bitte warte einen Moment und versuche es erneut.', 429);
                return;
            }
            foreach ($_GET as $key => $value) {
                if (!is_string($value) || mb_strlen($value) > ($key === 'ids' ? 1400 : 200)) {
                    $this->error('invalid_query', 'Bitte überprüfe die Suchangaben.', 422);
                    return;
                }
            }
            $data = new MobilePublicData();
            if ($path === '/api/v1/config') {
                $this->send($data->configuration());
            } elseif ($path === '/api/v1/favorites') {
                $ids = explode(',', $_GET['ids'] ?? '');
                if (count($ids) > 50 || array_filter($ids, static fn($id) => !preg_match('/^[A-Za-z0-9]{1,26}$/D', $id))) { $this->error('invalid_favorites', 'Die Favoritenauswahl ist ungültig.', 422); return; }
                $this->send(array_map([$data, 'summary'], (new StandRepository())->favorites(array_values(array_unique($ids)))));
            } elseif (in_array($path, ['/api/v1/stands', '/api/v1/map-stands'], true)) {
                if (isset($_GET['bbox'])) {
                    $parts = explode(',', $_GET['bbox']);
                    if (count($parts) !== 4 || count(array_filter($parts, 'is_numeric')) !== 4) {
                        $this->error('invalid_bounds', 'Der Kartenausschnitt ist ungültig.', 422); return;
                    }
                    [$west, $south, $east, $north] = array_map('floatval', $parts);
                    if ($west < -180 || $east > 180 || $south < -90 || $north > 90 || $west >= $east || $south >= $north) {
                        $this->error('invalid_bounds', 'Der Kartenausschnitt ist ungültig.', 422); return;
                    }
                }
                [$page, $size] = $this->pagination();
                $complete = $path === '/api/v1/map-stands';
                $result = (new PublicStandSearchService())->search($_GET, $complete);
                if (isset($result['error'])) { $this->error('invalid_search', $result['error'], $result['status']); return; }
                $rows = $result['data'];
                $this->send(array_map([$data, 'summary'], ($complete ? $rows : array_slice($rows, ($page - 1) * $size, $size))), [
                    'page' => $page, 'per_page' => $size, 'total' => count($rows),
                    'has_more' => !$complete && $page * $size < count($rows),
                    'limited' => !$complete && count($rows) >= MobilePublicData::SEARCH_LIMIT,
                    'search_origin' => $result['search_origin'],
                ]);
            } elseif (preg_match('#^/api/v1/stands/([a-z0-9-]{1,200})$#D', $path, $match)) {
                $stand = $data->detail($match[1]);
                if ($stand === null) { $this->error('not_found', 'Dieser Stand ist derzeit nicht öffentlich verfügbar.', 404); return; }
                $this->send($stand);
            } elseif ($path === '/api/v1/places') {
                $query = trim($_GET['q'] ?? '');
                if (mb_strlen($query) < 2 || mb_strlen($query) > 100) { $this->error('invalid_search', 'Bitte gib mindestens zwei Zeichen ein.', 422); return; }
                $this->send((new StandRepository())->autocompletePlaces($query));
            } elseif ($path === '/api/v1/news') {
                [$page, $size] = $this->pagination();
                $size = min(20, $size);
                $repository = new StandRepository();
                $rows = $repository->latestNews($size, ($page - 1) * $size);
                $this->send(array_map([$data, 'newsItem'], $rows), ['page' => $page, 'per_page' => $size, 'has_more' => $page * $size < $repository->latestNewsCount()]);
            } else {
                $this->error('not_found', 'Diese Schnittstelle ist nicht verfügbar.', 404);
            }
        } catch (\InvalidArgumentException) {
            $this->error('invalid_pagination', 'Die Seitenauswahl ist ungültig.', 422);
        } catch (\Throwable) {
            $this->error('unavailable', 'Die Daten konnten gerade nicht geladen werden. Bitte versuche es erneut.', 503);
        }
    }

    private function pagination(): array
    {
        $page = filter_var($_GET['page'] ?? '1', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10000]]);
        $size = filter_var($_GET['per_page'] ?? '50', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]);
        if ($page === false || $size === false) throw new \InvalidArgumentException();
        return [$page, $size];
    }

    private function send(mixed $data, array $meta = []): void
    {
        echo json_encode(['data' => $data, 'meta' => (object) $meta, 'error' => null], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function error(string $code, string $message, int $status): void
    {
        http_response_code($status);
        echo json_encode(['data' => null, 'meta' => (object) [], 'error' => ['code' => $code, 'message' => $message]], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }
}
