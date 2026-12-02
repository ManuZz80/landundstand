<?php
require dirname(__DIR__).'/bootstrap.php';require BASE_PATH.'/app/Support/functions.php';
use App\Support\Database;
$pdo=Database::connection();$checks=0;$failed=false;
function completeCheck(bool $ok,string $label):void{global $checks;$checks++;if(!$ok)throw new RuntimeException($label);}
$pdo->beginTransaction();
try{
 $category=(int)$pdo->query('SELECT id FROM categories WHERE is_active=1 LIMIT 1')->fetchColumn();$suffix=bin2hex(random_bytes(4));$insert=$pdo->prepare("INSERT INTO stands(public_id,slug,name,locality,postal_code,latitude,longitude,status,published_at) VALUES(?,?,?,'Dahme/Mark','15936',51.8709,13.4277,'published',NOW())");$cat=$pdo->prepare("INSERT INTO stand_categories(stand_id,category_id,publication_status) VALUES(?,?,'approved')");$ids=[];
 for($i=0;$i<260;$i++){$id=strtoupper(substr(bin2hex(random_bytes(16)),0,26));$insert->execute([$id,'qa-complete-'.$suffix.'-'.$i,'QA Complete '.$suffix.' '.$i]);$cat->execute([(int)$pdo->lastInsertId(),$category]);$ids[]=$id;}
 $service=new App\Services\PublicStandSearchService();$all=$service->search([],true);completeCheck(count(array_intersect($ids,array_column($all['data'],'public_id')))===260,'All published fixtures beyond old 250 cap are present.');
 $legacy=$service->search([]);completeCheck(count($legacy['data'])===250,'Website legacy limit unchanged.');
 $gps=$service->search(['lat'=>'51.8709','lon'=>'13.4277','radius'=>'20'],true);completeCheck(count(array_intersect($ids,array_column($gps['data'],'public_id')))===260,'Same shared GPS/filter rules with complete results.');
 $pdo->rollBack();$all=$service->search([],true);
 $_GET=[];ob_start();(new App\Controllers\MobileApiController())->handle('/api/v1/map-stands','GET');$response=json_decode(ob_get_clean(),true);completeCheck($response['error']===null,'Complete endpoint succeeds.');completeCheck(count($response['data'])===count($all['data']),'API agrees with shared public search.');completeCheck($response['meta']['has_more']===false&&$response['meta']['limited']===false,'Complete response is never silently truncated.');
 foreach($response['data'] as $row){completeCheck(!isset($row['photos'])&&!isset($row['email'])&&!isset($row['id']),'Compact public projection.');}
}catch(Throwable $error){$failed=true;file_put_contents(BASE_PATH.'/mobile-app/artifacts/qa/0.3.0/complete-map-error.log',$error->getMessage());}finally{if($pdo->inTransaction())$pdo->rollBack();}
file_put_contents(BASE_PATH.'/mobile-app/artifacts/qa/0.3.0/complete-map-result.json',json_encode(['passed'=>!$failed,'checks'=>$checks,'fixtures_restored'=>!$pdo->inTransaction()]));echo $failed?'NICHT OK':'OK';exit($failed?1:0);
