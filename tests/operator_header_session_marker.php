<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\OperatorAccessService;
use App\Support\Crypto;
use App\Support\Database;
use App\Support\OperatorAuth;

$pdo = Database::connection();
$suffix = strtolower(bin2hex(random_bytes(5)));
$publicId = str_pad(strtoupper('01JHM' . $suffix), 26, '0');
$slug = 'qa-header-marker-' . $suffix;
$name = 'QA Header Marker ' . $suffix;
$email = 'qa-header-marker-' . $suffix . '@example.invalid';
$emailHash = OperatorAccessService::emailHash($email);
$standId = 0;

try {
    $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, status, published_at) VALUES (?, ?, ?, 'Dahme/Mark', '15936', 51.8709, 13.4277, 'published', NOW())")->execute([$publicId, $slug, $name]);
    $standId = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO operator_permissions (stand_id, role, email_encrypted, email_lookup_hash, email_verified_at, verification_source) VALUES (?, 'owner', ?, ?, NOW(), 'registration')")->execute([$standId, Crypto::encrypt($email), $emailHash]);

    OperatorAuth::login($emailHash);
    $summary = OperatorAuth::managedStandSummary();
    assert_true($summary === ['name' => $name, 'slug' => $slug], 'Authenticated operator stand is not available to the header.');

    $header = file_get_contents(BASE_PATH . '/app/Views/partials/header.php');
    $css = file_get_contents(BASE_PATH . '/public/assets/css/app.css');
    assert_true(is_string($header) && str_contains($header, 'class="operator-session-marker"'), 'Header login marker is missing.');
    assert_true(str_contains($header, '> Eingeloggt</a>') && !str_contains($header, 'Betreiber eingeloggt'), 'Header login marker does not use the neutral visible login state.');
    assert_true(str_contains($header, '/verwalten'), 'Header login marker does not lead to stand management.');
    assert_true(is_string($css) && str_contains($css, '.operator-session-marker{'), 'Header login marker has no central styling.');
    assert_true(str_contains($css, '.header-account{grid-column:1/-1;') && str_contains($css, '.header-account a,.operator-logout-button{min-height:44px}'), 'Header login marker and logout action are not protected on mobile.');

    if (($argv[1] ?? '') === '--fixtures') {
        require_once BASE_PATH . '/app/Support/functions.php';
        ob_start(); App\Support\View::render('admin/login', ['error'=>''], 'Headerprüfung'); $html = (string) ob_get_clean();
        file_put_contents(BASE_PATH . '/QA/STAND-UX-1.2.18/rendered/header-authenticated.html', $html);
    }
    OperatorAuth::logout();
    assert_true(OperatorAuth::managedStandSummary() === null, 'Header still reports a login after logout.');
    echo "PASS authenticated operator header marker\n";
} finally {
    unset($_SESSION['operator_access']);
    if ($standId > 0) { $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$standId]); }
}
