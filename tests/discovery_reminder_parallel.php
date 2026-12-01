<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
use App\Services\{InactivityReminder,OperatorAccessService};
use App\Support\{Database,Env,Crypto};
$db=Database::connection();
if(Env::get('APP_ENV')!=='local'||$db->query('SELECT DATABASE()')->fetchColumn()!=='wave'||Env::get('SMTP_HOST')!=='mailpit')exit(2);
if(($argv[1]??'')==='worker'){echo (new InactivityReminder())->process(1);exit;}
$id=$db->query("SELECT id FROM stands WHERE public_id='01JDEMO000000000000000002'")->fetchColumn();
$email='parallel-'.bin2hex(random_bytes(4)).'@example.test';$hash=OperatorAccessService::emailHash($email);
$db->prepare("INSERT INTO operator_permissions (stand_id,role,email_encrypted,email_lookup_hash,email_verified_at,verification_source) VALUES (?,'owner',?,?,NOW(),'admin')")->execute([$id,Crypto::encrypt($email),$hash]);
try {
    InactivityReminder::login($hash);
    $db->prepare('UPDATE operator_activity SET last_login=NOW()-INTERVAL 3 MONTH,due_at=NOW()-INTERVAL 1 MINUTE WHERE email_hash=?')->execute([$hash]);
    $workers=[];
    for($i=0;$i<2;$i++) {
        $proc=proc_open([PHP_BINARY,__FILE__,'worker'],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
        $workers[]=[$proc,$pipes];
    }
    $counts=[];
    foreach($workers as [$proc,$pipes]){
        $counts[]=trim(stream_get_contents($pipes[1]));fclose($pipes[1]);fclose($pipes[2]);
        assert_true(proc_close($proc)===0,'Worker completed');
    }
    sort($counts);assert_true($counts===['0','1'],'Concurrent jobs send exactly once');
    $check=$db->prepare('SELECT reminder_state FROM operator_activity WHERE email_hash=?');$check->execute([$hash]);assert_true($check->fetchColumn()==='sent','Durable result');
} finally {
    $db->prepare('DELETE FROM operator_activity WHERE email_hash=?')->execute([$hash]);
    $db->prepare('DELETE FROM operator_permissions WHERE email_lookup_hash=?')->execute([$hash]);
}
echo "Concurrent reminder passed\n";
