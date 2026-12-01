<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
require __DIR__.'/qr-pixel-decoder.php';
use App\Support\{Database,Env};
use App\Services\SharedBikeTour;
if(Env::get('APP_ENV')!=='local'||Env::get('DB_HOST')!=='db')throw new RuntimeException('Local Docker only');
$db=Database::connection();
$db->exec(file_get_contents(BASE_PATH.'/database/migrations/057_shared_bicycle_tours.sql'));
$_POST=['bike_share'=>'save'];
ob_start();(new \App\Controllers\RouteController())->handle();$body=ob_get_clean();
assert_true(http_response_code()===403 && !str_contains($body,'url'),'Share creation needs a valid request token');
http_response_code(200);
$db->beginTransaction();
try{
    $p=[[13,52],[13.02,52],[13,52]];
    $snapshot=['via'=>$p,'track'=>$p,'km'=>15,'distance'=>14900,'duration'=>3300,'stops'=>[],'speed'=>24,'stayMinutes'=>15];
    try{SharedBikeTour::save(['via'=>[[0,52],[0,99]]]+$snapshot);throw new RuntimeException('Invalid coordinates accepted');}catch(DomainException){}
    $share=SharedBikeTour::save($snapshot);
    $token=substr(parse_url($share['url'],PHP_URL_FRAGMENT),4);
    assert_true(decodePrintedPng(base64_decode($share['qr']))===$share['url'] && SharedBikeTour::load($token)==$snapshot,'QR and exact snapshot of a roundtrip without stands');
    foreach([14,19,24] as $speed){
        $data=['speed'=>$speed,'stops'=>[['name'=>'Teststand','locality'=>'','point'=>$p[1]]]]+$snapshot;
        $link=SharedBikeTour::save($data);
        assert_true(SharedBikeTour::load(substr(parse_url($link['url'],PHP_URL_FRAGMENT),4))==$data,'Restores speed, dwell and actual stops');
    }
    $old=$snapshot;unset($old['speed'],$old['stayMinutes']);
    $db->prepare('UPDATE shared_bicycle_tours SET encrypted_tour=? WHERE token_hash=?')->execute([\App\Support\Crypto::encrypt(gzencode(json_encode($old))),hash('sha256',$token)]);
    assert_true(SharedBikeTour::load($token)==$old+['speed'=>19,'stayMinutes'=>15],'Existing links receive compatible defaults');
    $db->prepare('UPDATE shared_bicycle_tours SET expires_at=UTC_TIMESTAMP() WHERE token_hash=?')->execute([hash('sha256',$token)]);
    try{SharedBikeTour::load($token);throw new RuntimeException('Expired link accepted');}catch(DomainException){}
    SharedBikeTour::purgeExpired();
    $q=$db->prepare('SELECT COUNT(*) FROM shared_bicycle_tours WHERE token_hash=?');$q->execute([hash('sha256',$token)]);
    assert_true(!(int)$q->fetchColumn(),'Retention removes expired share');
}finally{$db->rollBack();}
echo "PASS bike share\n";
