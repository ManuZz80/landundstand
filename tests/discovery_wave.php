<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
require_once BASE_PATH.'/app/Support/functions.php';

use App\Services\{ActivityAward,SeasonCalendar,StandOperation,PublicStandSearchService,InactivityReminder,OperatorAccessService,QrCodeService};
use App\Support\{Database,Crypto,Env};
use App\Repositories\StandRepository;

$db=Database::connection();
if (Env::get('APP_ENV')!=='local' || $db->query('SELECT DATABASE()')->fetchColumn()!=='wave' || Env::get('SMTP_HOST')!=='mailpit') throw new RuntimeException('Requires isolated wave QA with Mailpit.');
$db->exec((string)file_get_contents(BASE_PATH.'/database/migrations/063_activity_award_notifications.sql'));
$repo=new StandRepository();
$id=(int)$db->query("SELECT id FROM stands WHERE public_id='01JDEMO000000000000000001'")->fetchColumn();
assert_true($id>0,'Seed required');
SeasonCalendar::save($id,['spargel']);
assert_true(SeasonCalendar::assigned($id)===['spargel'],'Product assignment');
$search=new PublicStandSearchService();
assert_true(array_column($search->search(['saisonprodukt'=>'spargel'])['data'],'id')==[$id],'Only assigned product');
assert_true(!$search->search(['saisonprodukt'=>'aepfel'])['data'],'Unassigned product');
SeasonCalendar::save($id,[]);

$dates=['closure_kind'=>'season','closure_start'=>'2026-10-01','closure_end'=>'2026-10-31','closure_note'=>'Winterpause'];
assert_true(!StandOperation::describe($dates,'2026-09-30')['closed'],'Before start');
assert_true(StandOperation::describe($dates,'2026-11-01')['closed'],'Estimate is not binding');
$dates['closure_binding']='1';
assert_true(StandOperation::describe($dates,'2026-10-31')['closed'] && !StandOperation::describe($dates,'2026-11-01')['closed'],'Inclusive last day');
assert_true(StandOperation::fields(['closure_kind'=>'regular'])===['regular',null,null,0,null],'Regular clears only closure');
foreach ([1,2,11,12] as $n) assert_true(SeasonCalendar::inMonth(SeasonCalendar::WINDOWS['gruenkohl'],$n),'Across year boundary');

$db->beginTransaction();
try {
    $db->exec("UPDATE stands SET name=CONCAT('QA ',id), closure_kind='holiday' WHERE public_id LIKE '01JDEMO%'");
    $ids=$db->query("SELECT id FROM stands WHERE public_id LIKE '01JDEMO%' ORDER BY id LIMIT 2")->fetchAll(PDO::FETCH_COLUMN);
    $awardEmail='award-wave-qa@example.test';
    $awardHash=OperatorAccessService::emailHash($awardEmail);
    $permission=$db->prepare('SELECT id FROM operator_permissions WHERE stand_id=? ORDER BY role=? DESC,id LIMIT 1');
    $permission->execute([$ids[0],'owner']);
    $permissionId=(int)$permission->fetchColumn();
    if ($permissionId>0) {
        $db->prepare("UPDATE operator_permissions SET email_encrypted=?,email_lookup_hash=?,email_verified_at=NOW(),is_active=1 WHERE id=?")->execute([Crypto::encrypt($awardEmail),$awardHash,$permissionId]);
    } else {
        $db->prepare("INSERT INTO operator_permissions (stand_id,role,email_encrypted,email_lookup_hash,email_verified_at,verification_source) VALUES (?,'owner',?,?,NOW(),'admin')")->execute([$ids[0],Crypto::encrypt($awardEmail),$awardHash]);
    }
    $win=$db->query("SELECT DATE_FORMAT(CURRENT_DATE-INTERVAL 1 MONTH,'%Y-%m-01')")->fetchColumn();
    $db->exec('DELETE FROM activity_awards');
    $awards=new ActivityAward();
    $awards->closeMonths();assert_true(!$awards->history(),'Empty month');
    $db->prepare('DELETE FROM activity_awards WHERE month_start=?')->execute([$win]);
    $insert=$db->prepare('INSERT INTO stand_news (stand_id,body,status,is_automatic,is_republication,published_at) VALUES (?,?,?,?,?,?)');
    foreach ([[$ids[0],'Frisch','published',0,0],[$ids[0],' FRISCH ','published',0,0],[$ids[0],'Entfernt','removed',0,0],[$ids[0],'Automatisch','published',1,0],[$ids[0],'Wiederholt','published',0,1],[$ids[1],'Beeren','published',0,0]] as $r) $insert->execute([...$r,$win.' 12:00:00']);
    $awards->closeMonths();$result=$awards->history()[0];
    assert_true($result['stand_name']==='QA '.$id && (int)$result['news_count']===1,'Dedup and tie');
    assert_true((int)$db->query("SELECT COUNT(*) FROM activity_award_notifications WHERE status='pending'")->fetchColumn()===1,'Award notification queued once');
    assert_true($awards->processNotifications()===1 && $awards->processNotifications()===0,'Award notification delivered once');
    assert_true((int)$db->query("SELECT COUNT(*) FROM activity_award_notifications WHERE status='sent' AND attempts=1")->fetchColumn()===1,'Award notification final state');
    $db->exec("UPDATE stand_news SET status='removed' WHERE stand_id=".(int)$ids[0]);
    $awards->closeMonths();assert_true($awards->history()[0]===$result,'Frozen award');
    $stand=$repo->findPublishedByPublicId('01JDEMO000000000000000001');
    assert_true($stand['closed'] && $stand['award_label']===ActivityAward::label($win),'Status and badge');
    $public=(string)$stand['public_id'];
    assert_true(count($repo->favorites([$public]))===1,'Visible favorite');
    $db->prepare("UPDATE stands SET status='removed' WHERE id=?")->execute([$id]);
    assert_true($repo->favorites([$public])===[],'Unavailable favorite');

    $email='wave-qa@example.test';$hash=OperatorAccessService::emailHash($email);
    $db->prepare("INSERT INTO operator_permissions (stand_id,role,email_encrypted,email_lookup_hash,email_verified_at,verification_source) VALUES (?,'owner',?,?,NOW(),'admin')")->execute([$ids[1],Crypto::encrypt($email),$hash]);
    $job=new InactivityReminder();assert_true($job->process(1)===0,'No immediate legacy reminder');
    InactivityReminder::login($hash);assert_true($job->process(1)===0,'New login not due');
    $db->prepare('UPDATE operator_activity SET last_login=NOW()-INTERVAL 3 MONTH,due_at=NOW()-INTERVAL 1 SECOND WHERE email_hash=?')->execute([$hash]);
    assert_true($job->process(1)===1 && $job->process(1)===0,'Once per interval via Mailpit');
    InactivityReminder::login($hash);
    assert_true($db->query("SELECT COUNT(*) FROM operator_activity WHERE reminder_state='pending' AND due_at=DATE_ADD(last_login,INTERVAL 3 MONTH)")->fetchColumn()>0 && $job->process(1)===0,'Login starts a new interval');
} finally { $db->rollBack(); }
$png=(new QrCodeService())->standPng('https://www.landundstand.de/stand/test');
assert_true(getimagesizefromstring($png)[0]>=1000,'Print PNG');
$stand=['public_id'=>'QA1','slug'=>'qa','closure_kind'=>'regular'];$categories=[];ob_start();require BASE_PATH.'/app/Views/operator/status-qr.php';$html=ob_get_clean();
assert_true(!str_contains($html,'content-shell') && preg_match('/<form class="form-stack".*?<div class="button-row"><button class="button primary">Standstatus speichern/s',$html)===1 && str_contains($html,'PNG für den Druck herunterladen'),'Dashboard layout and main actions');
echo "Discovery integration passed\n";
