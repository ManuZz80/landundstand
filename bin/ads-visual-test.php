<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use App\Support\Database;
use App\Support\Env;

if ((Env::get('APP_ENV', 'production') ?? 'production') !== 'local') {
    fwrite(STDERR, "Only available in APP_ENV=local.\n");
    exit(1);
}
$mode = $argv[1] ?? '';
$backup = BASE_PATH . '/storage/cache/ads-visual-backup.json';
$pdo = Database::connection();
$upsert = $pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
if ($mode === 'on') {
    $rows = $pdo->query("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'ads_%'")->fetchAll(PDO::FETCH_KEY_PAIR);
    file_put_contents($backup, json_encode($rows, JSON_THROW_ON_ERROR));
    foreach (['ads_enabled'=>'1','ads_test_mode'=>'1','ads_desktop_sidebar'=>'1','ads_auto_side_rails'=>'0','ads_allow_home'=>'1','ads_allow_detail'=>'1','ads_allow_editorial'=>'1','ads_desktop_slot_1_enabled'=>'1','ads_desktop_slot_2_enabled'=>'1'] as $key => $value) $upsert->execute([$key, $value]);
    echo "visual ad test mode enabled\n";
    exit;
}
if ($mode === 'restore' && is_file($backup)) {
    $rows = json_decode((string) file_get_contents($backup), true, flags: JSON_THROW_ON_ERROR);
    foreach ($rows as $key => $value) $upsert->execute([$key, $value]);
    unlink($backup);
    echo "visual ad settings restored\n";
    exit;
}
fwrite(STDERR, "Usage: php bin/ads-visual-test.php on|restore\n");
exit(1);
