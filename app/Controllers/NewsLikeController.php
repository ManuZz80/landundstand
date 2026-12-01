<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\StandRepository;
use App\Services\NewsLikeService;
use App\Support\Csrf;
use App\Support\RateLimiter;

final class NewsLikeController
{
    public function toggle(string $slug, int $newsId): void
    {
        $json = str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
        if ($json) {
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: private, no-store');
        }
        if (!Csrf::check($_POST['csrf_token'] ?? null)) {
            $this->error($json, 419, 'Bitte lade die Seite neu und versuche es erneut.');
            return;
        }

        $stand = (new StandRepository())->findPublished($slug);
        if (!$stand) {
            $this->error($json, 404, 'Die Neuigkeit ist nicht verfügbar.');
            return;
        }
        if (!RateLimiter::allow('news_like', 60, 60)) {
            $this->error($json, 429, 'Bitte warte kurz und versuche es erneut.');
            return;
        }

        try {
            $service = new NewsLikeService();
            $visitorHash = $service->visitorHashForToggle();
            if (!RateLimiter::allowIdentity('news_like_visitor', $visitorHash, 120, 3600)
                || !RateLimiter::allowIdentity('news_like_item_' . $newsId, $visitorHash, 12, 60)) {
                $this->error($json, 429, 'Bitte warte kurz und versuche es erneut.');
                return;
            }
            $result = $service->toggle($newsId, (int) $stand['id'], $visitorHash);
            if ($json) {
                echo json_encode(['ok' => true] + $result, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                return;
            }
        } catch (\DomainException) {
            $this->error($json, 404, 'Die Neuigkeit ist nicht verfügbar.');
            return;
        } catch (\Throwable $exception) {
            error_log('News like failed: ' . $exception->getCode());
            $this->error($json, 503, 'Der Like konnte gerade nicht gespeichert werden.');
            return;
        }

        header('Location: /stand/' . rawurlencode($slug) . '#neuigkeiten', true, 303);
    }

    private function error(bool $json, int $status, string $message): void
    {
        http_response_code($status);
        if ($json) echo json_encode(['ok' => false, 'message' => $message], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        else echo $message;
    }
}
