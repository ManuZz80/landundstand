<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Repositories\StandRepository;
use App\Services\OperatorFeatureNoticeService;
use App\Services\SocialCampaignService;
use App\Services\SocialCampaignTemplates;
use App\Support\Auth;
use App\Support\Csrf;
use App\Support\OperatorAuth;
use App\Support\RateLimiter;
use App\Support\View;

final class SocialCampaignController
{
    private function stand(string $slug): ?array
    {
        $stand = (new StandRepository())->findPublished($slug);
        if (!$stand || !OperatorAuth::canManage((int) $stand['id'])) { $this->json(['error' => 'Bitte melde dich für diese Verkaufsstelle an.'], 403); return null; }
        if (!SocialCampaignService::available()) { $this->json(['error' => 'Die Kampagne wird gerade vorbereitet. Bitte versuche es später erneut.'], 503); return null; }
        return (new SocialCampaignService())->standData($stand);
    }

    public function data(string $slug): void
    {
        $stand = $this->stand($slug);
        if (!$stand) return;
        $service = new SocialCampaignService();
        $url = canonical('stand/' . rawurlencode($stand['slug']));
        $this->json(['stand_id' => (int) $stand['id'], 'url' => $url, 'templates' => SocialCampaignTemplates::forStand($stand, $url), 'photos' => $service->gallery($stand), 'recent' => $service->recent((int) $stand['id'], SocialCampaignService::actor((string) OperatorAuth::emailLookupHash()))]);
    }

    public function write(string $slug, string $operation): void
    {
        $stand = $this->stand($slug);
        if (!$stand) return;
        if (!Csrf::check($_POST['csrf_token'] ?? null)) { $this->json(['error' => 'Bitte lade die Seite neu und versuche es noch einmal.'], 419); return; }
        $identity = (string) OperatorAuth::emailLookupHash();
        $actor = SocialCampaignService::actor($identity);
        if (!RateLimiter::allowIdentity('social_' . $operation, $actor, $operation === 'upload' ? 12 : 600, 3600)) { $this->json(['error' => 'Bitte warte etwas, bevor du weitere Aktionen ausführst.'], 429); return; }
        $service = new SocialCampaignService();
        try {
            if ($operation === 'hinweis') {
                (new OperatorFeatureNoticeService())->acknowledge($identity, SocialCampaignTemplates::CAMPAIGN);
                $this->json(['ok' => true]);
            } elseif ($operation === 'upload') {
                if (($_POST['rights_confirmed'] ?? '') !== '1') throw new \DomainException('Bitte bestätige, dass du dieses Bild veröffentlichen darfst.');
                $this->json($service->upload((int) $stand['id'], $actor, $_FILES['photo'] ?? []));
            } else {
                $kind = (string) ($_POST['image_kind'] ?? 'none');
                if ($kind !== 'none' && !$service->imagePath($stand, $actor, $kind, (int) ($_POST['image_id'] ?? 0))) throw new \DomainException('Bitte wähle das Bild erneut aus.');
                if (($_POST['action'] ?? '') === 'image_downloaded' && $kind === 'none') throw new \DomainException('Bitte wähle zuerst ein Bild aus.');
                $service->record((int) $stand['id'], $actor, $_POST, SocialCampaignTemplates::forStand($stand, canonical('stand/' . rawurlencode($stand['slug']))));
                $this->json(['ok' => true]);
            }
        } catch (\DomainException|\InvalidArgumentException $error) {
            $this->json(['error' => $error->getMessage()], 422);
        }
    }

    public function image(string $slug, string $kind, int $id, string $format): void
    {
        $stand = $this->stand($slug);
        if (!$stand) return;
        $path = (new SocialCampaignService())->imagePath($stand, SocialCampaignService::actor((string) OperatorAuth::emailLookupHash()), $kind, $id);
        if (!$path) { http_response_code(404); return; }
        header('Cache-Control: no-store, private');
        header('X-Content-Type-Options: nosniff');
        if ($format === 'png') {
            $image = imagecreatefromwebp($path);
            if (!$image) { http_response_code(404); return; }
            header('Content-Type: image/png');
            header('Content-Disposition: attachment; filename="mein-stand.png"');
            imagepng($image);
            imagedestroy($image);
        } else {
            header('Content-Type: image/webp');
            header('Content-Length: ' . filesize($path));
            readfile($path);
        }
    }

    public function admin(): void
    {
        Auth::requireAdmin();
        $period = in_array($_GET['zeitraum'] ?? '', ['today','7','30','all'], true) ? $_GET['zeitraum'] : '30';
        View::render('admin/social-campaign', ['available' => SocialCampaignService::available(), 'period' => $period, 'stats' => SocialCampaignService::available() ? (new SocialCampaignService())->statistics($period, max(1, (int) ($_GET['seite'] ?? 1))) : null], 'Social-Media-Kampagne');
    }

    private function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, private');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
