<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
use App\Support\{Csrf,Database,Env};
use App\Controllers\RouteController;
if(Env::get('APP_ENV')!=='local' || Env::get('DB_HOST')!=='db')throw new RuntimeException('Local Docker only');
$db=Database::connection();
// Empty stand inventory and rate counters shadow only this connection.
$db->exec("CREATE TEMPORARY TABLE stands (id INT, public_id VARCHAR(26), name VARCHAR(128), egg_content_review_required INT DEFAULT 0, locality VARCHAR(160), sale_type VARCHAR(32), status VARCHAR(32), closure_kind VARCHAR(32), closure_start DATE, closure_end DATE, closure_binding INT, longitude DOUBLE, latitude DOUBLE, public_longitude DOUBLE, public_latitude DOUBLE, availability_text TEXT)");
$schema=$db->query('SHOW CREATE TABLE rate_limits')->fetch(PDO::FETCH_NUM)[1];
$db->exec(str_replace('CREATE TABLE','CREATE TEMPORARY TABLE',$schema));
$start=[13.065,52.399];
foreach([0,15,25,40] as $km){
    $plan=['vehicle'=>'bike','mode'=>'browse','points'=>[$start,$km?$start:[13.112,52.39]]];
    if($km)$plan['loopKm']=$km;
    $_POST=['csrf_token'=>Csrf::token(),'plan'=>json_encode($plan)];
    ob_start();(new RouteController())->handle();$response=json_decode(ob_get_clean(),true,32,JSON_THROW_ON_ERROR);
    assert_true(!isset($response['error']) && $response['candidates']===[] && $response['route']['duration']>0,'Complete bicycle tour with an empty stand database');
    $track=$response['route']['geometry']['coordinates'];
    assert_true(($track[0]===end($track))===(bool)$km,'Destination is independent of stands');
    if($km){
        $seen=[];$total=0;$double=0;
        foreach($track as $i=>$p){if(!$i)continue;$prev=$track[$i-1];$pair=[implode(',',$prev),implode(',',$p)];sort($pair);$key=implode('|',$pair);
            $len=hypot(($p[0]-$prev[0])*.61,$p[1]-$prev[1]);$total+=$len;if(isset($seen[$key]))$double+=$len;$seen[$key]=true;}
        assert_true($double/$total<.35,'Representative loop avoids mostly retracing itself');
        $metrics[]=sprintf('%d km: %.1f km, %.1f%% repeated edges',$km,$response['route']['distance']/1000,100*$double/$total);
    }
}
echo implode("\n",$metrics)."\nPASS complete bike plans without stands\n";
