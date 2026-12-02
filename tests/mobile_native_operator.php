<?php
declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap.php';
require BASE_PATH . '/app/Support/functions.php';
use App\Support\{Database,Crypto,NativeRequest};
$pdo=Database::connection(); $standId=0; $sessions=[]; $session=''; $csrf=''; $checks=0; $failed=false; $rateSnapshot=$pdo->query('SELECT * FROM rate_limits')->fetchAll(PDO::FETCH_ASSOC); $upload='';
function verifyNative(bool $ok,string $message):void {global $checks;$checks++;if(!$ok)throw new RuntimeException($message);}
function flattenNative(array $nodes):array {$all=[];foreach($nodes as $n){$all[]=$n;$all=[...$all,...flattenNative($n['nodes']??[])];}return $all;}
function nativeCall(string $path,?array $post=null):array {
 global $session,$sessions,$csrf;
 $c=curl_init('http://127.0.0.1/api/v1/screen?path='.rawurlencode($path));
 curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>20,CURLOPT_HTTPHEADER=>$session?['X-Landstand-Session: '.$session]:[]]);
 if($post!==null)curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query($post+['csrf_token'=>$csrf])]);
 $body=curl_exec($c);$status=curl_getinfo($c,CURLINFO_RESPONSE_CODE);curl_close($c);
 $data=json_decode((string)$body,true);
 verifyNative(is_array($data),'JSON response required.');
 if(isset($data['meta'])){$session=$data['meta']['session'];$csrf=$data['meta']['csrf'];$sessions[$session]=true;}
 return $data+['http'=>$status];
}
try {
 $suffix=bin2hex(random_bytes(5));$slug='qa-native-'.$suffix;$hash=hash('sha256',$suffix);$email='qa-native-'.$suffix.'@example.invalid';
 $pdo->prepare("INSERT INTO stands (public_id,slug,name,locality,postal_code,latitude,longitude,public_latitude,public_longitude,sale_type,status,published_at) VALUES (?,?,'QA Native','Potsdam','14467',52.4,13.1,52.4,13.1,'farm_shop','published',NOW())")->execute([strtoupper(substr('01J'.bin2hex(random_bytes(16)),0,26)),$slug]);$standId=(int)$pdo->lastInsertId();
 $pdo->prepare("INSERT INTO stand_categories (stand_id,category_id,publication_status) SELECT ?,id,'approved' FROM categories WHERE is_active=1 ORDER BY id LIMIT 1")->execute([$standId]);
 $pdo->prepare("INSERT INTO operator_permissions (stand_id,email_encrypted,email_lookup_hash,email_verified_at,verification_source,is_active,role) VALUES (?,?,?,NOW(),'registration',1,'owner')")->execute([$standId,Crypto::encrypt($email),$hash]);
 $sessions[session_id()]=true;session_write_close();$token=bin2hex(random_bytes(32));
 $pdo->prepare('INSERT INTO operator_magic_links (stand_id,email_lookup_hash,token_hash,expires_at) VALUES (?,?,?,NOW()+INTERVAL 15 MINUTE)')->execute([$standId,$hash,hash('sha256',$token)]);
 $inspection=nativeCall('/betreiber/anmelden/'.$token);verifyNative(($inspection['data']['kind']??'')==='screen','Login GET only inspects.');
  $repeat=nativeCall('/betreiber/anmelden/'.$token);verifyNative(($repeat['data']['kind']??'')==='screen','Repeated scanner GET leaves link usable.');
  $login=nativeCall('/betreiber/anmelden/'.$token,[]);verifyNative(($login['data']['kind']??'')==='redirect','Native login completes with POST.');
  verifyNative(count($login['meta']['operator']['stands']??[])===1,'Profile contains authorized stand.');
  verifyNative(($login['meta']['operator']['stands'][0]['role']??'')==='owner','Profile contains actual operator role.');
 $base='/stand/'.$slug.'/verwalten';$result=nativeCall($base);verifyNative(($result['data']['kind']??'')==='screen','Dashboard renders natively.');
 $nodes=flattenNative($result['data']['nodes']);file_put_contents(BASE_PATH.'/mobile-app/artifacts/qa/native-operator-screen.log',json_encode(['status'=>$result['meta']['status'],'title'=>$result['data']['title'],'messages'=>array_column(array_filter($nodes,fn($n)=>$n['kind']==='text'),'text')],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));$forms=array_values(array_filter($nodes,fn($n)=>$n['kind']==='form'));
 verifyNative(count($forms)>5,'Dashboard offers editing actions.');
 foreach($forms as $form)verifyNative(NativeRequest::allowed($form['action']),'Unsupported dashboard form action: '.$form['action']);
 verifyNative(count(array_filter($nodes,fn($n)=>$n['kind']==='link'&&str_contains($n['url'],'/massenimport')))===1,'Bulk import remains browser link.');
 $paymentForm=current(array_filter($forms,fn($n)=>str_ends_with($n['action'],'/zahlungen')));
 verifyNative(is_array($paymentForm),'Payment form exists.');
 $result=nativeCall($paymentForm['action'],['accepts_paypal'=>'1','paypal_input'=>'NativeQaExample','payment_action'=>'generate_paypal']);
 verifyNative(($result['data']['kind']??'')==='redirect','Payment preview redirects.');
 $print=nativeCall($result['data']['url']);verifyNative(($print['data']['kind']??'')==='print','Payment preview becomes print document.');
 verifyNative(str_contains($print['data']['html'],'data:image/png;base64,')&&!str_contains($print['data']['html'],'<script'),'Print document is self contained.');
 $relative=date('Y/m').'/'.bin2hex(random_bytes(24)).'.webp';$upload=BASE_PATH.'/storage/uploads/'.$relative;if(!is_dir(dirname($upload)))mkdir(dirname($upload),0775,true);$image=imagecreatetruecolor(100,100);imagewebp($image,$upload);imagedestroy($image);
 $pdo->prepare('UPDATE stands SET wero_qr_file_name=? WHERE id=?')->execute([$relative,$standId]);
 $print=nativeCall($base.'/zahlungsschild/wero');verifyNative(($print['data']['kind']??'')==='print'&&str_contains($print['data']['html'],'data:image/webp;base64,'),'Wero print document includes protected image.');
 $picture=nativeCall($base.'/wero-qr.webp');verifyNative(($picture['data']['kind']??'')==='file'&&($picture['data']['mime']??'')==='image/webp','Protected image is provided to native session.');
 $result=nativeCall($paymentForm['action'],['accepts_paypal'=>'1','paypal_input'=>'NativeQaExample','payment_action'=>'save']);verifyNative(($result['data']['kind']??'')==='redirect','Native payment save completes.');
 $q=$pdo->prepare('SELECT accepts_paypal FROM stands WHERE id=?');$q->execute([$standId]);verifyNative((int)$q->fetchColumn()===1,'Write persisted to fixture.');
 $pdo->prepare("INSERT INTO stand_photos (stand_id,file_name,mime_type,width,height) VALUES (?,?,'image/webp',100,100)")->execute([$standId,$relative]);$photoId=(int)$pdo->lastInsertId();
 $pdo->prepare("INSERT INTO stand_news (stand_id,body,expires_at) VALUES (?,'QA Native News',NOW()+INTERVAL 1 DAY)")->execute([$standId]);$newsId=(int)$pdo->lastInsertId();
 $feed=nativeCall('/neuigkeiten?format=data');$entry=current(array_filter($feed['data']['items']??[],fn($n)=>(int)$n['id']===$newsId));verifyNative(is_array($entry)&&$entry['like_count']===0&&!$entry['viewer_liked'],'Feed shows initial reaction state.');verifyNative($entry['stand_photo_url']==='/media/stand-photo/'.$photoId.'.webp','Feed contains actual stand photo.');verifyNative(is_bool($entry['is_fixed'])&&is_bool($entry['freshly_restocked']),'News flags are JSON booleans.');
 $first=nativeCall('/stand/'.$slug.'/neuigkeiten/'.$newsId.'/like',[]);
 $feed=nativeCall('/neuigkeiten?format=data');$entry=current(array_filter($feed['data']['items']??[],fn($n)=>(int)$n['id']===$newsId));verifyNative($entry['like_count']===1&&$entry['viewer_liked']===true,'Feed restores own reaction from session.');
 $detail=nativeCall('/stand/'.$slug.'?format=data');$entry=current(array_filter($detail['data']['news']??[],fn($n)=>(int)$n['id']===$newsId));verifyNative($entry['like_count']===1&&$entry['viewer_liked']===true,'Detail uses same reaction.');
 $web=(new App\Repositories\StandRepository())->standDetailNews($standId);$entry=current(array_filter($web,fn($n)=>(int)$n['id']===$newsId));verifyNative((int)$entry['like_count']===1,'Website reads identical stored count.');
 $second=nativeCall('/stand/'.$slug.'/neuigkeiten/'.$newsId.'/like',[]);
 verifyNative(($first['data']['liked']??null)===true&&($second['data']['liked']??null)===false,'Like toggles consistently across native requests.');
 $blocked=nativeCall('/admin');verifyNative($blocked['http']===404&&!isset($blocked['data']),'Administration excluded.');
 $old=$session;$out=nativeCall($base.'/abmelden',[]);verifyNative($old!==$session,'Logout rotates native session.');
 $after=nativeCall($base);verifyNative(($after['data']['kind']??'')==='redirect','Logged out dashboard no longer accessible.');
} catch(Throwable $error) {
 $failed=true;file_put_contents(BASE_PATH.'/mobile-app/artifacts/qa/native-operator-error.log',$error->getMessage()."\n".$error->getTraceAsString());
} finally {
 if($standId){$pdo->prepare("DELETE FROM audit_log WHERE subject_type='stand' AND subject_id=?")->execute([$standId]);$pdo->prepare('DELETE FROM stands WHERE id=?')->execute([$standId]);}
 $rateKeys=['news_like','news_like_visitor','news_like_item_'.($newsId??0),'operator_payments_'.$standId];
 foreach($rateKeys as $key){$pdo->prepare('DELETE FROM rate_limits WHERE action_key=?')->execute([$key]);foreach($rateSnapshot as $row)if($row['action_key']===$key)$pdo->prepare('INSERT INTO rate_limits (action_key,identity_hash,window_started_at,attempts) VALUES (?,?,?,?)')->execute([$row['action_key'],$row['identity_hash'],$row['window_started_at'],$row['attempts']]);}
 if($upload&&is_file($upload))unlink($upload);
 foreach(array_keys($sessions) as $id){if(session_status()===PHP_SESSION_ACTIVE)session_write_close();session_id($id);session_start();session_destroy();}
}
file_put_contents(BASE_PATH.'/mobile-app/artifacts/qa/native-operator-result.json',json_encode(['status'=>$failed?'failed':'passed','checks'=>$checks,'fixtures_restored'=>true],JSON_PRETTY_PRINT));
echo $failed?"NICHT OK\n":"OK\n";exit($failed?1:0);
