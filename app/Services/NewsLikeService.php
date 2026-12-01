<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Crypto;
use App\Support\Database;
use App\Support\Env;
use PDO;

final class NewsLikeService
{
    public const COOKIE_NAME = 'landundstand_news_like';
    private const COOKIE_LIFETIME = 31536000;

    public function currentVisitorHash(): ?string
    {
        $token = strtolower(trim((string) ($_COOKIE[self::COOKIE_NAME] ?? '')));
        if (preg_match('/^[a-f0-9]{64}$/D', $token) !== 1) return null;
        return hash_hmac('sha256', $token, Crypto::applicationKey());
    }

    public function visitorHashForToggle(): string
    {
        $existing = $this->currentVisitorHash();
        if ($existing !== null) return $existing;

        $token = bin2hex(random_bytes(32));
        setcookie(self::COOKIE_NAME, $token, [
            'expires' => time() + self::COOKIE_LIFETIME,
            'path' => '/',
            'secure' => filter_var(Env::get('SESSION_SECURE', 'false'), FILTER_VALIDATE_BOOL),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_COOKIE[self::COOKIE_NAME] = $token;
        return hash_hmac('sha256', $token, Crypto::applicationKey());
    }

    public function withViewerState(array $news): array
    {
        foreach ($news as &$item) $item['viewer_liked'] = false;
        unset($item);
        $visitorHash = $this->currentVisitorHash();
        $ids = array_values(array_filter(array_map(static fn (array $item): int => (int) ($item['id'] ?? 0), $news)));
        if ($visitorHash === null || $ids === []) return $news;

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = Database::connection()->prepare("SELECT news_id FROM stand_news_likes WHERE visitor_hash = ? AND news_id IN ({$placeholders})");
        $stmt->execute([$visitorHash, ...$ids]);
        $liked = array_fill_keys(array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN)), true);
        foreach ($news as &$item) $item['viewer_liked'] = isset($liked[(int) $item['id']]);
        unset($item);
        return $news;
    }

    public function toggle(int $newsId, int $standId, string $visitorHash): array
    {
        if ($newsId < 1 || $standId < 1 || preg_match('/^[a-f0-9]{64}$/D', $visitorHash) !== 1) {
            throw new \DomainException('Die Neuigkeit ist nicht verfügbar.');
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $news = $pdo->prepare("SELECT n.id FROM stand_news n JOIN stands s ON s.id=n.stand_id WHERE n.id=? AND n.stand_id=? AND n.status='published' AND ((n.is_fixed=1 AND s.fixed_news_enabled=1) OR (n.is_fixed=0 AND n.expires_at>NOW())) AND s.status='published' FOR UPDATE");
            $news->execute([$newsId, $standId]);
            if (!$news->fetchColumn()) throw new \DomainException('Die Neuigkeit ist nicht verfügbar.');

            $existing = $pdo->prepare('SELECT 1 FROM stand_news_likes WHERE news_id=? AND visitor_hash=?');
            $existing->execute([$newsId, $visitorHash]);
            $liked = !$existing->fetchColumn();
            if ($liked) {
                $pdo->prepare('INSERT INTO stand_news_likes (news_id, visitor_hash) VALUES (?, ?)')->execute([$newsId, $visitorHash]);
            } else {
                $pdo->prepare('DELETE FROM stand_news_likes WHERE news_id=? AND visitor_hash=?')->execute([$newsId, $visitorHash]);
            }
            $count = $pdo->prepare('SELECT COUNT(*) FROM stand_news_likes WHERE news_id=?');
            $count->execute([$newsId]);
            $result = ['liked' => $liked, 'count' => (int) $count->fetchColumn()];
            $pdo->commit();
            return $result;
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }
}
