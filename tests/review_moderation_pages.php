<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
require_once BASE_PATH.'/app/Support/functions.php';
use App\Services\ReviewModerationOverview;
use App\Support\Database;
use App\Support\Env;
$db=Database::connection();
if(Env::get('APP_ENV')!=='local' || $db->query('SELECT DATABASE()')->fetchColumn()!=='moderation96') throw new RuntimeException('Requires isolated moderation96 DB.');
$db->beginTransaction();
try {
    $service=new ReviewModerationOverview();
    $read=fn(array $p=[])=>$service->read($p);
    assert_true($read()['queue']['total']===0,'Starts with empty queue');
    $stand=$db->prepare("INSERT INTO stands (public_id,slug,name,locality,postal_code,latitude,longitude,status,submission_kind) VALUES (?,?,?,'Dahme/Mark','15936',51.87,13.42,'published','self')");
    $review=$db->prepare("INSERT INTO stand_reviews(stand_id,rating,comment,status) VALUES (?,4,?,?)");
    $report=$db->prepare("INSERT INTO stand_review_reports(review_id,reason,message,status) VALUES (?,'other','Bitte diesen Erfahrungsbericht prüfen.',?)");
    foreach(['Apfelgarten','Bienenhof','Blumenfeld','Dorfstand','Gemüsekiste','Kirschgarten','Spree_100%'] as $n=>$name){
        $stand->execute([strtoupper(bin2hex(random_bytes(13))),'qa96-'.$n,$name]);$id=(int)$db->lastInsertId();
        if($n===0)$first=$id;
        $limit=$n===0?215:1;
        for($i=0;$i<$limit;$i++) {
            $review->execute([$id,"Das Angebot war beim Besuch wie beschrieben. Rückmeldung ".($i+1).'.',$n===0 && $i<11?'pending':'approved']);
            if($i===11 || $i===12)$report->execute([(int)$db->lastInsertId(),$i===11?'open':'resolved']);
        }
    }
    $v=$read();
    assert_true($v['queue']['total']===11 && count($v['pending'])===10 && count($read(['neu'=>2])['pending'])===1,'Pending pagination and totals');
    assert_true(array_unique(array_column($v['pending'],'status'))===['pending'],'Pending filter');
    assert_true(count($v['openReports'])===1 && count($v['closedReports'])===1,'Independent report queues');
    assert_true(count($v['reviewGroups'])===5 && $v['archive']['total']===7,'Five groups of seven');
    assert_true(count($read(['gruppen'=>2])['reviewGroups'])===2,'Remaining groups reachable');
    assert_true($v['reviewGroups'][0]['paging']['total']===215 && count($v['reviewGroups'][0]['reviews'])===10,'Full distribution with bounded detail payload');
    $last=$read(['stand'=>$first,'details'=>999]);
    assert_true(count($last['reviewGroups'][0]['reviews'])===5 && $last['reviewGroups'][0]['paging']['page']===22,'Oldest reviews reachable');
    foreach(['spree','_100%'] as $q)assert_true(array_column($read(['q'=>$q])['reviewGroups'],'name')===['Spree_100%'],'Search across all groups including literal wildcard');
    assert_true($read(['q'=>'nicht vorhanden'])['archive']['total']===0,'No search result');
    extract($v,EXTR_SKIP);$openStandId=$openReviewId=$message=null;
    ob_start();require BASE_PATH.'/app/Views/admin/stand-reviews.php';$body=ob_get_clean();
    assert_true(substr_count($body,'class="content-shell')===1 && substr_count($body,'class="review-stand-group"')===5,'Single shell and bounded archive');
    assert_true(str_contains($body,'class="button-row"><button class="button primary" name="decision" value="approved">Freigeben') && str_contains($body,'<details class="panel"><summary>Moderationsgrundsatz'),'Queue actions visible and policy collapsed');
    if(getenv('REVIEW_RENDER_DIR')){
        $dir=getenv('REVIEW_RENDER_DIR');
        $html='<!doctype html><html lang="de"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Moderationsansicht</title><link rel="stylesheet" href="/assets/css/app.css"><main>'.$body.'</main></html>';
        file_put_contents($dir.'/desktop.html',$html);
        file_put_contents($dir.'/mobil.html','<!doctype html><meta charset="utf-8"><title>Mobilprüfung</title><iframe title="Mobile Moderation" style="width:390px;height:844px;border:0" src="/desktop.html"></iframe>');
    }
    echo "PASS Moderation paging, search, queues and layout\n";
} finally {if($db->inTransaction())$db->rollBack();}
