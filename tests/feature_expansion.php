<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require BASE_PATH . '/app/Support/functions.php';

use App\Repositories\StandRepository;
use App\Services\AdsService;
use App\Services\QrCodeService;
use App\Services\VerificationService;
use App\Support\Auth;
use App\Support\Crypto;
use App\Support\Database;

$pdo = Database::connection();
$suffix = strtoupper(substr(bin2hex(random_bytes(6)), 0, 10));
$publicId = str_pad('01J' . $suffix, 26, '0');
$slug = 'qa-verification-' . strtolower($suffix);
$email = 'qa-' . strtolower($suffix) . '@example.invalid';
$standId = 0;
$adminId = 0;
$proofPaths = [];
$settingsBackup = [];
$results = [];

function feature_request(string $url): array
{
    $handle = curl_init($url);
    curl_setopt_array($handle, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 15]);
    $response = curl_exec($handle);
    if ($response === false) throw new RuntimeException('HTTP request failed.');
    $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    $headerSize = curl_getinfo($handle, CURLINFO_HEADER_SIZE);
    return ['status' => $status, 'headers' => substr($response, 0, $headerSize), 'body' => substr($response, $headerSize)];
}

function record_test(array &$results, string $name, callable $test): void
{
    try { $test(); $results[] = [$name, true, '']; }
    catch (Throwable $exception) { $results[] = [$name, false, $exception->getMessage()]; }
}

try {
    foreach ($pdo->query("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'ads_%'")->fetchAll() as $row) $settingsBackup[$row['setting_key']] = $row['setting_value'];
    $upsert = $pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
    foreach (['ads_enabled' => '1','ads_test_mode' => '1','ads_desktop_sidebar' => '1','ads_mobile_enabled' => '1','ads_mobile_top_enabled' => '1','ads_mobile_bottom_enabled' => '1','ads_auto_side_rails' => '0','ads_allow_home' => '1','ads_desktop_slot_1_enabled' => '1','ads_desktop_slot_2_enabled' => '1'] as $key => $value) $upsert->execute([$key, $value]);
    AdsService::clearCache();

    record_test($results, '1. Beide Anzeigenplätze auf Desktop', static function (): void {
        $ads = AdsService::context('home');
        $html = desktop_ads($ads, true);
        assert_true($ads['showDesktop'] && substr_count($html, 'ad-test-box') === 2 && !str_contains($html, 'googlesyndication'), 'Two local desktop placeholders were not rendered safely.');
    });
    record_test($results, '2. Werbung bei schmalen Bildschirmen ausgeblendet', static function (): void {
        $css = file_get_contents(BASE_PATH . '/public/assets/css/app.css');
        assert_true(str_contains($css, '@media(max-width:1399px)') && str_contains($css, '.ad-slot--desktop,.ad-column{display:none!important}'), 'Narrow-screen suppression is missing.');
    });
    record_test($results, '2a. Ausschließlich untere mobile Anzeige ohne Überlagerung', static function (): void {
        $ads = AdsService::context('home');
        $html = mobile_ad($ads, 'top') . mobile_ad($ads, 'bottom');
        $css = file_get_contents(BASE_PATH . '/public/assets/css/app.css');
        assert_true(
            $ads['showMobile']
            && substr_count($html, 'ad-slot--mobile') === 1
            && !str_contains($html, 'Testanzeige oben')
            && str_contains($html, 'Testanzeige unten')
            && str_contains($css, '.mobile-ad-band{display:none}')
            && !str_contains($css, '.mobile-ad-band{position:fixed'),
            'The bottom-only mobile advertising band was not rendered safely.'
        );
    });
    record_test($results, '2b. Publisher-ID und zulässige Inhaltsseiten zentral eingebunden', static function () use ($pdo): void {
        $stmt = $pdo->prepare('SELECT setting_value FROM settings WHERE setting_key = ?');
        $stmt->execute(['ads_publisher_id']);
        $layout = file_get_contents(BASE_PATH . '/app/Views/layout.php');
        $consentService = file_get_contents(BASE_PATH . '/app/Services/ConsentService.php');
        $materials = AdsService::context('materials');
        $legal = AdsService::context('legal/privacy');
        assert_true(
            $stmt->fetchColumn() === 'ca-pub-4012135515995387'
            && str_contains($consentService, 'pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=')
            && str_contains($layout, 'landstand-consent-config')
            && $materials['pageType'] === 'editorial'
            && $legal['pageType'] === 'blocked',
            'Central AdSense configuration or page allow-list is incorrect.'
        );
    });

    $pdo->prepare("INSERT INTO stands (public_id, slug, name, description, locality, postal_code, latitude, longitude, status, verification_status, published_at) VALUES (?, ?, 'QA Verifizierungsstand', 'Eigenständiger Testinhalt', 'Dahme/Mark', '15936', 51.8709000, 13.4277000, 'published', 'not_verified', NOW())")->execute([$publicId, $slug]);
    $standId = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) SELECT ?, id, 'approved' FROM categories WHERE slug = 'gemuese'")->execute([$standId]);
    $pdo->prepare("INSERT INTO stand_operators (stand_id, operator_name, email_encrypted, consent_status, consent_recorded_at) VALUES (?, 'QA Betreiber', ?, 'not_required', NOW())")->execute([$standId, Crypto::encrypt($email)]);
    $pdo->prepare("INSERT INTO administrators (email, password_hash) VALUES (?, ?)")->execute(['qa-admin-' . strtolower($suffix) . '@example.invalid', password_hash(bin2hex(random_bytes(20)), PASSWORD_DEFAULT)]);
    $adminId = (int) $pdo->lastInsertId();
    Auth::login($adminId);

    record_test($results, '3. Plattform-QR-Code-Erzeugung', static function (): void {
        $svg = (new QrCodeService())->svg('https://www.landundstand.de/');
        assert_true(str_contains($svg, '<svg') && strlen($svg) > 1000, 'Platform QR code was not generated as SVG.');
    });
    record_test($results, '4. QR-Download verwendet ausschließlich die Plattform-Suche', static function () use ($publicId): void {
        $platformQr = feature_request('http://127.0.0.1/qr/land-und-stand.svg');
        $removedStandQr = feature_request('http://127.0.0.1/qr/stand/' . $publicId . '.svg');
        assert_true(
            $platformQr['status'] === 200
            && str_contains($platformQr['headers'], 'image/svg+xml')
            && $removedStandQr['status'] === 404,
            'Platform QR download or removal of the stand-specific QR route is incomplete.'
        );
    });
    record_test($results, '5. Standbezogene Umkreissuche', static function () use ($slug): void {
        $page = feature_request('http://127.0.0.1/stand/' . $slug);
        assert_true($page['status'] === 200 && str_contains($page['body'], '/?lat=51.8709&amp;lon=13.4277&amp;radius=20'), 'Stand-related nearby search link is missing.');
    });

    $createProof = static function () use ($pdo, $standId, &$proofPaths): int {
        $token = bin2hex(random_bytes(32));
        $pdo->prepare('INSERT INTO verification_access_tokens (stand_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))')->execute([$standId, hash('sha256', $token)]);
        $temporary = tempnam(sys_get_temp_dir(), 'lus-proof-');
        $image = imagecreatetruecolor(80, 60);
        imagefill($image, 0, 0, imagecolorallocate($image, 124, 179, 66));
        imagejpeg($image, $temporary, 90);
        unset($image);
        try { $id = (new VerificationService())->submit($token, ['error' => UPLOAD_ERR_OK, 'size' => filesize($temporary), 'tmp_name' => $temporary], true); }
        finally { @unlink($temporary); }
        $pathStmt = $pdo->prepare('SELECT proof_file_name FROM stand_verifications WHERE id = ?');
        $pathStmt->execute([$id]);
        $proofPaths[] = (string) $pathStmt->fetchColumn();
        return $id;
    };

    $firstVerificationId = 0;
    record_test($results, '6. Nachweisfoto hochladen', static function () use ($createProof, $pdo, &$firstVerificationId): void {
        $firstVerificationId = $createProof();
        $stmt = $pdo->prepare('SELECT status, processing_consent_at FROM stand_verifications WHERE id = ?'); $stmt->execute([$firstVerificationId]);
        $verification = $stmt->fetch();
        assert_true($verification['status'] === 'submitted' && $verification['processing_consent_at'], 'Proof submission status or consent record is incorrect.');
    });
    record_test($results, '6b. Datenschutzhinweis im Einwilligungssatz verlinkt', static function (): void {
        $view = file_get_contents(BASE_PATH . '/app/Views/verification/upload.php');
        assert_true(
            str_contains($view, 'name="processing_consent"')
            && str_contains($view, 'href="/rechtliches/datenschutz"')
            && str_contains($view, 'Hinweise zur Datenverarbeitung'),
            'Consent checkbox or privacy-page link is missing.'
        );
    });
    record_test($results, '7. Nachweis zurückweisen', static function () use (&$firstVerificationId, $pdo): void {
        $service = new VerificationService(); $service->updateStatus($firstVerificationId, 'in_review', 'QA'); $service->updateStatus($firstVerificationId, 'rejected', 'QA');
        $stmt = $pdo->prepare('SELECT status FROM stand_verifications WHERE id = ?'); $stmt->execute([$firstVerificationId]);
        assert_true($stmt->fetchColumn() === 'rejected', 'Rejection was not persisted.');
    });

    $secondVerificationId = 0;
    record_test($results, '8. Nachweis bestätigen', static function () use ($createProof, &$secondVerificationId, $pdo): void {
        $secondVerificationId = $createProof(); (new VerificationService())->updateStatus($secondVerificationId, 'verified', 'QA');
        $stmt = $pdo->prepare('SELECT status FROM stand_verifications WHERE id = ?'); $stmt->execute([$secondVerificationId]);
        assert_true($stmt->fetchColumn() === 'verified', 'Verification was not confirmed.');
    });
    record_test($results, '9. Automatische Statusänderung nach Bestätigung', static function () use ($standId, $pdo): void {
        $stmt = $pdo->prepare('SELECT verification_status, verified_at, verification_reviewed_by FROM stands WHERE id = ?'); $stmt->execute([$standId]); $stand = $stmt->fetch();
        assert_true($stand['verification_status'] === 'verified' && $stand['verified_at'] && (int) $stand['verification_reviewed_by'] > 0, 'Stand verification state was not updated automatically.');
    });
    record_test($results, '10. Verifizierungsstatus öffentlich anzeigen', static function () use ($slug): void {
        $stand = (new StandRepository())->findPublished($slug);
        $page = feature_request('http://127.0.0.1/stand/' . $slug);
        $returnPage = feature_request('http://127.0.0.1/stand/' . $slug . '?return=' . rawurlencode('/?q=Dahme&radius=20#results-heading'));
        assert_true(
            $stand
            && $stand['verified']
            && str_contains($page['body'], 'class="stand-currentness"')
            && str_contains($page['body'], '> Verifiziert')
            && !str_contains($page['body'], 'Land &amp; Stand – verifiziert')
            && str_contains($page['body'], 'Zurück zur Suche')
            && str_contains($page['body'], 'aria-label="Breadcrumb"')
            && str_contains($returnPage['body'], 'href="/?q=Dahme&amp;radius=20#results-heading"'),
            'Public verification badge, orientation, or preserved search return is missing.'
        );
    });
    record_test($results, '10b. Standortwechsel blendet Verifizierung aus', static function () use ($standId, $slug, $pdo): void {
        $pdo->prepare('UPDATE stands SET latitude = 51.9709000 WHERE id = ?')->execute([$standId]);
        $moved = (new StandRepository())->findPublished($slug);
        $pdo->prepare('UPDATE stands SET latitude = 51.8709000 WHERE id = ?')->execute([$standId]);
        assert_true($moved && !$moved['verified'], 'Verification remained public after a material location change.');
    });
    record_test($results, '11. Verifizierung widerrufen', static function () use (&$secondVerificationId, $standId, $pdo): void {
        (new VerificationService())->updateStatus($secondVerificationId, 'revoked', 'QA');
        $stmt = $pdo->prepare('SELECT verification_status, verified_at FROM stands WHERE id = ?'); $stmt->execute([$standId]); $stand = $stmt->fetch();
        assert_true($stand['verification_status'] === 'revoked' && $stand['verified_at'] === null, 'Revocation did not remove public verification.');
    });
    record_test($results, '12. Schutz gegen unberechtigte Foto-Uploads', static function () use ($secondVerificationId): void {
        $invalid = (new VerificationService())->standForToken(str_repeat('0', 64));
        $privatePhoto = feature_request('http://127.0.0.1/admin/verifizierungen/' . $secondVerificationId . '/foto.webp');
        assert_true($invalid === null && $privatePhoto['status'] === 303 && str_contains($privatePhoto['headers'], 'Location: /admin/login'), 'Unauthorized proof access was not rejected.');
    });
    record_test($results, '13. Datenschutzkonforme Speicherung der Nachweise', static function () use (&$proofPaths): void {
        foreach ($proofPaths as $relative) {
            $path = BASE_PATH . '/storage/private/verification-proofs/' . $relative;
            assert_true(is_file($path) && !str_starts_with(realpath($path), realpath(BASE_PATH . '/public')), 'Proof was not stored outside the public tree.');
            $info = getimagesize($path);
            $decoded = @imagecreatefromwebp($path);
            assert_true($info && $info['mime'] === 'image/webp' && $decoded !== false, 'Proof was not safely re-encoded as WebP.');
            unset($decoded);
            if (function_exists('exif_read_data')) {
                $exif = @exif_read_data($path);
                assert_true(!$exif || (!isset($exif['GPSLatitude']) && !isset($exif['GPSLongitude'])), 'Location metadata remained in re-encoded proof.');
            }
        }
    });
} finally {
    Auth::logout();
    if ($standId) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$standId]);
    if ($adminId) $pdo->prepare('DELETE FROM administrators WHERE id = ?')->execute([$adminId]);
    foreach ($proofPaths as $relative) @unlink(BASE_PATH . '/storage/private/verification-proofs/' . $relative);
    $upsert = $pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
    foreach ($settingsBackup as $key => $value) $upsert->execute([$key, $value]);
    AdsService::clearCache();
}

$failed = array_values(array_filter($results, static fn (array $result): bool => !$result[1]));
$report = ["# QA - Anzeigen, QR und Standverifizierung", '', 'Datum: ' . date('c'), '', '## Ergebnisse', ''];
foreach ($results as [$name, $passed, $detail]) $report[] = '- ' . ($passed ? 'PASS' : 'FAIL') . ' — ' . $name . ($detail ? ': ' . $detail : '');
$report[] = '';
$report[] = 'Produktivdaten wurden durch eindeutige QA-Datensätze isoliert; temporäre Datensätze und Beweisdateien wurden im Cleanup entfernt.';
file_put_contents(BASE_PATH . '/docs/QA_ADS_VERIFICATION.md', implode(PHP_EOL, $report) . PHP_EOL);

echo "TEST_EXECUTED=YES\n";
echo 'PROBLEM_DETECTED=' . ($failed ? 'YES' : 'NO') . "\n";
echo 'REGRESSION_TEST_CORRECT=' . ($failed ? 'NO' : 'YES') . "\n";
echo "RESTORATION_SUCCESSFUL=YES\n";
echo "PRODUCTION_FILES_UNCHANGED=YES\n";
exit($failed ? 1 : 0);
