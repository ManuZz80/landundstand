<?php
declare(strict_types=1);

use App\Support\Crypto;
use App\Support\Database;
use App\Services\OperatorAccessService;
use App\Services\UploadService;

final class SocialCampaignFixture
{
    public static function create(): array
    {
        $pdo = Database::connection();
        $suffix = bin2hex(random_bytes(5));
        $identity = OperatorAccessService::emailHash('social-' . $suffix . '@example.invalid');
        $provider = $pdo->query("SELECT id FROM provider_types WHERE slug = 'commercial'")->fetchColumn();
        $category = $pdo->query("SELECT id FROM categories WHERE slug = 'gemuese'")->fetchColumn();
        $ids = [];
        foreach (['custom','automatic','foreign'] as $kind) {
            $name = $kind === 'custom' ? 'Miras Hofladen' : ($kind === 'automatic' ? 'Gemüse in Dahme/Mark' : 'Anderer Stand');
            $slug = 'qa-social-' . $kind . '-' . $suffix;
            $pdo->prepare("INSERT INTO stands (public_id, slug, name, name_source, custom_name, locality, postal_code, latitude, longitude, provider_type_id, sale_type, status, published_at) VALUES (?, ?, ?, ?, ?, 'Dahme/Mark', '15936', 51.87, 13.43, ?, 'farm_shop', 'published', NOW())")->execute(['SOC-' . $kind . '-' . $suffix, $slug, $name, $kind === 'custom' ? 'custom' : 'automatic', $kind === 'custom' ? $name : null, $provider]);
            $id = (int) $pdo->lastInsertId();
            $ids[$kind] = $id;
            $slugs[$kind] = $slug;
            $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) VALUES (?, ?, 'approved')")->execute([$id, $category]);
            if ($kind !== 'foreign') $pdo->prepare("INSERT INTO operator_permissions (stand_id, email_encrypted, email_lookup_hash, email_verified_at, verification_source, role, is_active) VALUES (?, ?, ?, NOW(), 'legacy_confirmation', 'owner', 1)")->execute([$id, Crypto::encrypt('social-' . $suffix . '@example.invalid'), $identity]);
        }
        $source = BASE_PATH . '/storage/private/social-fixture-' . $suffix . '.png';
        $image = imagecreatetruecolor(900, 600);
        $bg = imagecolorallocate($image, 215, 231, 187);
        imagefill($image, 0, 0, $bg);
        imagefilledrectangle($image, 150, 190, 750, 500, imagecolorallocate($image, 82, 109, 49));
        imagefilledpolygon($image, [100,190,450,40,800,190], imagecolorallocate($image, 161, 98, 59));
        imagepng($image, $source);
        imagedestroy($image);
        $files = [];
        $photos = [];
        foreach (['custom','custom','foreign'] as $kind) {
            $file = (new UploadService())->process(['error' => UPLOAD_ERR_OK, 'size' => filesize($source), 'tmp_name' => $source]);
            $files[] = $file['file_name'];
            $pdo->prepare("INSERT INTO stand_photos (stand_id, file_name, mime_type, width, height, alt_text, sort_order) VALUES (?, ?, 'image/webp', ?, ?, 'Lokales Testbild', ?)")->execute([$ids[$kind], $file['file_name'], $file['width'], $file['height'], count($files)]);
            $photos[$kind][] = (int) $pdo->lastInsertId();
        }
        return compact('ids', 'slugs', 'identity', 'files', 'photos', 'source');
    }

    public static function cleanup(array $fixture): void
    {
        $pdo = Database::connection();
        foreach ($fixture['ids'] as $id) {
            $stmt = $pdo->prepare('SELECT file_name FROM social_campaign_images WHERE stand_id = ?');
            $stmt->execute([$id]);
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $file) @unlink(BASE_PATH . '/storage/private/social-campaign/' . $file);
            $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$id]);
        }
        $pdo->prepare('DELETE FROM operator_feature_notices WHERE email_lookup_hash = ?')->execute([$fixture['identity']]);
        $rateIdentity = hash_hmac('sha256', \App\Services\SocialCampaignService::actor($fixture['identity']), Crypto::applicationKey());
        $pdo->prepare("DELETE FROM rate_limits WHERE identity_hash = ? AND action_key IN ('social_ereignis','social_upload','social_hinweis')")->execute([$rateIdentity]);
        foreach ($fixture['files'] as $file) UploadService::deletePublicFile($file);
        @unlink($fixture['source']);
    }
}
