<?php
declare(strict_types=1);
namespace App\Services;

use App\Support\Database;

final class SocialCampaignService
{
    public const ACTIONS = [
        'generator_opened' => 'Generator geöffnet', 'category_selected' => 'Kategorie ausgewählt',
        'preview_viewed' => 'Vorschau angezeigt', 'template_changed' => 'Anderen Beitrag ausgewählt',
        'text_copied' => 'Text kopiert', 'image_downloaded' => 'Bild in Zwischenablage übernommen',
        'share_started' => 'Teilen gestartet',
    ];
    public const RELEVANT = ['text_copied', 'image_downloaded', 'share_started'];

    public static function available(): bool
    {
        static $available;
        return $available ??= (int) Database::connection()->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN ('social_campaign_events','social_campaign_images','operator_feature_notices')")->fetchColumn() === 3;
    }

    public static function actor(string $identity): string
    {
        return hash('sha256', SocialCampaignTemplates::CAMPAIGN . ':' . $identity);
    }

    public function standData(array $stand): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT name_source, custom_name FROM stands WHERE id = ?');
        $stmt->execute([$stand['id']]);
        $stand = array_merge($stand, $stmt->fetch() ?: []);
        $stmt = $pdo->prepare("SELECT c.slug FROM categories c JOIN stand_categories sc ON sc.category_id = c.id WHERE sc.stand_id = ? AND sc.publication_status = 'approved' AND c.is_active = 1");
        $stmt->execute([$stand['id']]);
        $stand['approved_category_slugs'] = $stmt->fetchAll(\PDO::FETCH_COLUMN);
        return $stand;
    }

    public function recent(int $standId, string $actor): array
    {
        $stmt = Database::connection()->prepare("SELECT DISTINCT template_id FROM social_campaign_events WHERE campaign = ? AND stand_id = ? AND actor_key = ? AND action IN ('text_copied','image_downloaded','share_started') AND created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 30 DAY) AND template_id IS NOT NULL ORDER BY template_id");
        $stmt->execute([SocialCampaignTemplates::CAMPAIGN, $standId, $actor]);
        return $stmt->fetchAll(\PDO::FETCH_COLUMN);
    }

    public function record(int $standId, string $actor, array $input, array $templates): void
    {
        $action = (string) ($input['action'] ?? '');
        $channel = (string) ($input['channel'] ?? '');
        $template = (string) ($input['template_id'] ?? '');
        $event = (string) ($input['event_id'] ?? '');
        $draft = (string) ($input['draft_id'] ?? '');
        $kind = (string) ($input['image_kind'] ?? 'none');
        if (!isset(self::ACTIONS[$action]) || !preg_match('/^[a-f0-9-]{32,36}$/D', $event) || !preg_match('/^[a-f0-9-]{32,36}$/D', $draft) || !in_array($kind, ['gallery','upload','none'], true)) throw new \DomainException('Die Aktion konnte nicht zugeordnet werden.');
        if ($action !== 'generator_opened' && (!isset($templates[$channel]) || !in_array($template, array_column($templates[$channel], 'id'), true))) throw new \DomainException('Die Vorlage ist nicht verfügbar.');
        $draftKey = hash('sha256', $actor . ':' . $standId . ':' . $channel . ':' . $template . ':' . $draft);
        $pdo = Database::connection();
        $eventKey = hash('sha256', $actor . ':' . $event);
        $pdo->prepare('INSERT IGNORE INTO social_campaign_events (campaign, stand_id, actor_key, template_id, channel, action, image_kind, event_key, draft_key, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')->execute([
            SocialCampaignTemplates::CAMPAIGN, $standId, $actor, $action === 'generator_opened' ? null : $template,
            $action === 'generator_opened' ? null : $channel, $action, $kind === 'none' ? null : $kind, $eventKey, $draftKey, gmdate('Y-m-d H:i:s'),
        ]);
    }

    public function gallery(array $stand): array
    {
        if (!empty($stand['egg_content_review_required']) && !in_array('eier', $stand['approved_category_slugs'], true)) return [];
        $stmt = Database::connection()->prepare('SELECT id, width, height FROM stand_photos WHERE stand_id = ? ORDER BY sort_order, id');
        $stmt->execute([$stand['id']]);
        return $stmt->fetchAll();
    }

    public function imagePath(array $stand, string $actor, string $kind, int $id): ?string
    {
        $pdo = Database::connection();
        if ($kind === 'gallery') {
            if (!in_array($id, array_map('intval', array_column($this->gallery($stand), 'id')), true)) return null;
            $stmt = $pdo->prepare('SELECT file_name FROM stand_photos WHERE id = ? AND stand_id = ?');
            $stmt->execute([$id, $stand['id']]);
            $root = BASE_PATH . '/storage/uploads';
        } elseif ($kind === 'upload') {
            $stmt = $pdo->prepare('SELECT file_name FROM social_campaign_images WHERE id = ? AND stand_id = ? AND actor_key = ? AND expires_at > UTC_TIMESTAMP()');
            $stmt->execute([$id, $stand['id'], $actor]);
            $root = BASE_PATH . '/storage/private/social-campaign';
        } else return null;
        $name = $stmt->fetchColumn();
        if (!is_string($name) || !preg_match('#^\d{4}/\d{2}/[a-f0-9]{48}\.webp$#D', $name)) return null;
        $path = realpath($root . '/' . $name);
        $resolvedRoot = realpath($root);
        return $path && $resolvedRoot && str_starts_with($path, $resolvedRoot . DIRECTORY_SEPARATOR) && is_file($path) ? $path : null;
    }

    public function upload(int $standId, string $actor, array $file): array
    {
        $this->purge();
        $stmt = Database::connection()->prepare('SELECT COUNT(*) FROM social_campaign_images WHERE stand_id = ? AND actor_key = ?');
        $stmt->execute([$standId, $actor]);
        if ((int) $stmt->fetchColumn() >= 12) throw new \DomainException('Für heute sind genug Kampagnenbilder hochgeladen. Bitte nutze eines deiner Standbilder oder versuche es morgen erneut.');
        $image = (new UploadService())->processSocialCampaign($file);
        try {
            Database::connection()->prepare('INSERT INTO social_campaign_images (stand_id, actor_key, file_name, width, height, expires_at) VALUES (?, ?, ?, ?, ?, DATE_ADD(UTC_TIMESTAMP(), INTERVAL 24 HOUR))')->execute([$standId, $actor, $image['file_name'], $image['width'], $image['height']]);
            return ['id' => (int) Database::connection()->lastInsertId(), 'kind' => 'upload', 'width' => $image['width'], 'height' => $image['height']];
        } catch (\Throwable $error) {
            @unlink(BASE_PATH . '/storage/private/social-campaign/' . $image['file_name']);
            throw $error;
        }
    }

    public function purge(): void
    {
        if (!self::available()) return;
        $pdo = Database::connection();
        $root = BASE_PATH . '/storage/private/social-campaign/';
        $stmt = $pdo->query('SELECT id, file_name FROM social_campaign_images WHERE expires_at <= UTC_TIMESTAMP() LIMIT 500');
        foreach ($stmt->fetchAll() as $row) {
            if (!preg_match('#^\d{4}/\d{2}/[a-f0-9]{48}\.webp$#D', $row['file_name'])) continue;
            $path = $root . $row['file_name'];
            if (!is_file($path) || @unlink($path)) $pdo->prepare('DELETE FROM social_campaign_images WHERE id = ? AND expires_at <= UTC_TIMESTAMP()')->execute([$row['id']]);
        }
        $exists = $pdo->prepare('SELECT COUNT(*) FROM social_campaign_images WHERE file_name = ?');
        foreach (glob($root . '[0-9][0-9][0-9][0-9]/[0-9][0-9]/*.webp') ?: [] as $path) {
            if (filemtime($path) >= time() - 86400) continue;
            $exists->execute([substr($path, strlen($root))]);
            if (!(int) $exists->fetchColumn()) @unlink($path);
        }
        $pdo->exec('DELETE FROM social_campaign_events WHERE created_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 365 DAY)');
        $pdo->exec('DELETE n FROM operator_feature_notices n WHERE NOT EXISTS (SELECT 1 FROM operator_permissions p WHERE p.email_lookup_hash = n.email_lookup_hash)');
    }

    public function statistics(string $period, int $page = 1): array
    {
        $berlin = new \DateTimeZone('Europe/Berlin');
        $since = (new \DateTimeImmutable($period === 'all' ? '-365 days' : 'today', $berlin))->modify(match ($period) { '7' => '-6 days', '30' => '-29 days', default => '+0 days' })->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $where = 'e.campaign = ? AND e.created_at >= ?';
        $parameters = [SocialCampaignTemplates::CAMPAIGN, $since];
        $pdo = Database::connection();
        $stmt = $pdo->prepare("SELECT COUNT(DISTINCT CASE WHEN action = 'generator_opened' THEN actor_key END) AS operators, COUNT(DISTINCT CASE WHEN action IN ('text_copied','image_downloaded','share_started') THEN stand_id END) AS stands, COALESCE(SUM(action = 'text_copied'),0) AS copied, COALESCE(SUM(action = 'image_downloaded'),0) AS images, COALESCE(SUM(action = 'share_started'),0) AS shared FROM social_campaign_events e WHERE {$where}");
        $stmt->execute($parameters);
        $totals = $stmt->fetch();
        $stmt = $pdo->prepare("SELECT channel, action, COUNT(*) AS total FROM social_campaign_events e WHERE {$where} GROUP BY channel, action");
        $stmt->execute($parameters);
        $channels = [];
        foreach ($stmt->fetchAll() as $row) $channels[$row['channel'] ?? ''][$row['action']] = (int) $row['total'];
        $stmt = $pdo->prepare("SELECT DATE_FORMAT(created_at, '%Y-%m-%d %H:00:00') AS hour, COUNT(*) AS actions FROM social_campaign_events e WHERE {$where} AND action IN ('text_copied','image_downloaded','share_started') GROUP BY hour ORDER BY hour DESC");
        $stmt->execute($parameters);
        $days = [];
        foreach ($stmt->fetchAll() as $hour) {
            $day = (new \DateTimeImmutable($hour['hour'], new \DateTimeZone('UTC')))->setTimezone($berlin)->format('Y-m-d');
            $days[$day] ??= ['day' => $day, 'actions' => 0];
            $days[$day]['actions'] += (int) $hour['actions'];
        }
        $days = array_values($days);
        $page = max(1, min(100000, $page));
        $offset = ($page - 1) * 50;
        $stmt = $pdo->prepare("SELECT e.stand_id, s.name AS stand_name, e.template_id, e.channel, e.action, e.created_at FROM social_campaign_events e JOIN stands s ON s.id = e.stand_id WHERE {$where} AND action IN ('text_copied','image_downloaded','share_started') ORDER BY e.created_at DESC, e.id DESC LIMIT 51 OFFSET {$offset}");
        $stmt->execute($parameters);
        $events = $stmt->fetchAll();
        foreach ($events as &$event) $event['created_at'] = (new \DateTimeImmutable($event['created_at'], new \DateTimeZone('UTC')))->setTimezone($berlin)->format('d.m.Y H:i:s');
        unset($event);
        $hasNext = count($events) > 50;
        return compact('totals', 'channels', 'days', 'page', 'hasNext') + ['events' => array_slice($events, 0, 50)];
    }
}
