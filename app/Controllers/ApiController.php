<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\StandRepository;
use App\Services\PublicStandSearchService;
use App\Services\SeoService;
use App\Support\ContentNegotiation;
use App\Support\MarkdownRenderer;
use App\Support\RateLimiter;

final class ApiController
{
    public function places(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: public, max-age=300');
        if (!RateLimiter::allow('api_places', 120, 60)) {
            $this->error('Zu viele Anfragen. Bitte warten Sie einen Moment.', 429);
            return;
        }
        $query = trim((string) ($_GET['q'] ?? ''));
        if (mb_strlen($query) < 2 || mb_strlen($query) > 100) {
            $this->error('Bitte mindestens zwei Zeichen eingeben.', 422);
            return;
        }
        echo json_encode(['data' => (new StandRepository())->autocompletePlaces($query)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function stands(): void
    {
        $markdown = ContentNegotiation::prefersMarkdown();
        header('Vary: Accept');
        header($markdown ? 'Content-Type: text/markdown; charset=utf-8' : 'Content-Type: application/json; charset=utf-8');
        header('Cache-Control: private, no-store');
        if (!RateLimiter::allow('api_stands', 60, 60)) {
            $message = 'Zu viele Anfragen. Bitte warten Sie einen Moment.';
            if ($markdown) {
                http_response_code(429);
                echo MarkdownRenderer::renderStandList(
                    ['status' => 429, 'error' => $message],
                    SeoService::forView('home', [], 'Verkaufsstände in Brandenburg entdecken')
                );
            } else {
                $this->error($message, 429);
            }
            return;
        }
        $result = (new PublicStandSearchService())->search($_GET);
        http_response_code((int) $result['status']);
        if ($markdown) {
            $seo = SeoService::forView('home', [], 'Verkaufsstände in Brandenburg entdecken');
            echo MarkdownRenderer::renderStandList($result, $seo);
            return;
        }
        if (isset($result['error'])) {
            echo json_encode(['error' => $result['error']], JSON_UNESCAPED_UNICODE);
            return;
        }
        unset($result['status']);
        echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function error(string $message, int $status): void
    {
        http_response_code($status);
        echo json_encode(['error' => $message], JSON_UNESCAPED_UNICODE);
    }
}

