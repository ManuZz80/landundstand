<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/support/SocialCampaignFixture.php';
use App\Support\Database;
$state = BASE_PATH . '/storage/private/social-browser-fixture.json';
$landing = BASE_PATH . '/public/qa-social-campaign.html';
if (($argv[1] ?? '') === 'render-admin') {
    require BASE_PATH . '/app/Support/functions.php';
    $fixture = json_decode(file_get_contents($state), true);
    \App\Support\Auth::login((int) $fixture['admin_id']);
    foreach (['today','7','30','all'] as $period) {
        $_GET = ['zeitraum' => $period];
        ob_start();
        (new \App\Controllers\SocialCampaignController())->admin();
        $html = ob_get_clean();
        file_put_contents(BASE_PATH . '/public/qa-social-admin-' . $period . '.html', $html);
    }
    session_destroy();
    echo "OK\n";
    exit;
}
if (($argv[1] ?? '') === 'admin') {
    $fixture = json_decode(file_get_contents($state), true);
    if (!isset($fixture['admin_id'])) {
        Database::connection()->prepare('INSERT INTO administrators (email, password_hash, is_active) VALUES (?, ?, 1)')->execute(['social-ui@example.invalid', password_hash('Local-social-ui-test-only-2026', PASSWORD_DEFAULT)]);
        $fixture['admin_id'] = (int) Database::connection()->lastInsertId();
        file_put_contents($state, json_encode($fixture));
    }
    echo "OK\n";
    exit;
}
if (($argv[1] ?? '') === 'cleanup') {
    if (is_file($state)) {
        $fixture = json_decode(file_get_contents($state),true);
        if (isset($fixture['admin_id'])) Database::connection()->prepare('DELETE FROM administrators WHERE id = ?')->execute([$fixture['admin_id']]);
        SocialCampaignFixture::cleanup($fixture); unlink($state);
    }
    if (is_file($landing)) unlink($landing);
    foreach (['today','7','30','all'] as $period) {
        $file = BASE_PATH . '/public/qa-social-admin-' . $period . '.html';
        if (is_file($file)) unlink($file);
    }
    echo "OK\n";
    exit;
}
if (is_file($state) || is_file($landing)) throw new RuntimeException('Fixture already exists; clean it up first.');
$fixture = SocialCampaignFixture::create();
file_put_contents($state, json_encode($fixture));
$token = bin2hex(random_bytes(32));
Database::connection()->prepare('INSERT INTO operator_magic_links (stand_id,email_lookup_hash,token_hash,expires_at) VALUES (?,?,?,DATE_ADD(NOW(),INTERVAL 2 HOUR))')->execute([$fixture['ids']['custom'],$fixture['identity'],hash('sha256',$token)]);
file_put_contents($landing, '<!doctype html><html lang="de"><meta charset="utf-8"><title>Lokale Kampagnenprüfung</title><h1>Lokale Kampagnenprüfung</h1><p>Temporäre Testdaten</p><a href="/betreiber/anmelden/' . $token . '">Testbetreiber anmelden</a><p><a href="/stand/' . $fixture['slugs']['custom'] . '/verwalten#stand-bekannter-machen">Beitragsgenerator</a></p></html>');
echo "OK\n";
