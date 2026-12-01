<?php
declare(strict_types=1);

require __DIR__.'/bootstrap.php';

use App\Services\QrCodeService;

require __DIR__.'/qr-pixel-decoder.php';
foreach (['https://www.landundstand.de/stand/hofladen-dahme-15936','https://www.landundstand.de/stand/'.str_repeat('landprodukte-',10).'03222'] as $url)
    assert_true(decodePrintedPng((new QrCodeService())->standPng($url))===$url,'Decoded URL equals canonical target');
$pdo=\App\Support\Database::connection();
if (\App\Support\Env::get('APP_ENV')!=='local' || $pdo->query('SELECT DATABASE()')->fetchColumn()!=='wave') exit(2);
$stand=(new \App\Repositories\StandRepository())->findPublishedByPublicId('01JDEMO000000000000000001');
ob_start(); (new \App\Controllers\QrController())->stand($stand['public_id']);$output=ob_get_clean();
assert_true(decodePrintedPng($output)===\App\Support\Config::publicUrl().'/stand/'.$stand['slug'],'Rendered endpoint targets current slug');
echo "Print PNG decoded\n";
