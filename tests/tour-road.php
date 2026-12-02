<?php
declare(strict_types=1);
require __DIR__.'/../bootstrap.php';
use App\Services\{RoadRouter,RouteCorridor};
use App\Support\{Database,Env};
if(Env::get('APP_ENV')!=='local' || Env::get('DB_HOST')!=='db')throw new RuntimeException('Local Docker only');
$db=Database::connection();
function checkTour(bool $ok,string $label):void {if(!$ok)throw new RuntimeException($label);echo "PASS $label\n";}
$router=new RoadRouter();
$a=[13.06,52.40];$b=[13.41,52.52];$c=[13.226,52.451];
$r=$router->route([$a,$b]);$s=$router->route([$a,$c,$b]);$m=$router->matrix([$a,$b,$c]);
checkTour($r['distance']>30000 && $s['distance']>=$r['distance'] && $r['duration']>1500 && count($s['geometry']['coordinates'])>15,'Real Berlin/Brandenburg route and detour');
checkTour(abs($s['distance']-$m['distances'][0][2]-$m['distances'][2][1])<10 && $m['usable']===[true,true,true],'Directed road matrix matches trip');
$last=end($s['geometry']['coordinates']);checkTour(hypot($last[0]-$b[0],$last[1]-$b[1])<.005,'Original destination reached');
try{$router->route([[0,0],$b]);throw new RuntimeException('Unexpected snap');}catch(DomainException){echo "PASS Out of coverage\n";}
// Session-local tables shadow the real tables on this connection only.
foreach ([
'stands'=>'id INT, public_id VARCHAR(26),name VARCHAR(30),egg_content_review_required INT DEFAULT 0,locality VARCHAR(160),sale_type VARCHAR(25),status VARCHAR(20),closure_kind VARCHAR(20),closure_start DATE,closure_end DATE,closure_binding INT, public_longitude DOUBLE, longitude DOUBLE, public_latitude DOUBLE,latitude DOUBLE,availability_text TEXT',
'stand_photos'=>'id INT, stand_id INT,sort_order INT',
'stand_categories'=>'stand_id INT, category_id INT,publication_status VARCHAR(20)',
'categories'=>'id INT,slug VARCHAR(30),is_active INT',
'mobile_route_stops'=>'id INT,stand_id INT,is_active INT,weekday INT,recurrence VARCHAR(20),stop_name VARCHAR(60),locality VARCHAR(160),latitude DOUBLE,longitude DOUBLE,arrival_time TIME,departure_time TIME',
'mobile_route_exceptions'=>'route_stop_id INT,exception_date DATE,status VARCHAR(20)'
] as $name=>$schema) $db->exec("CREATE TEMPORARY TABLE $name ($schema)");
$db->exec("INSERT INTO categories VALUES (1,'honig',1)");
foreach([[1,'published','regular','approved'],[2,'published','holiday','approved'],[3,'removed','regular','approved'],[4,'published','regular','pending']] as [$id,$status,$closure,$approval]){
    $db->prepare("INSERT INTO stands (id,public_id,name,sale_type,status,closure_kind,longitude,latitude) VALUES (?,?,'Stand','fixed',?,?,13.22,52.43)")->execute([$id,'qa'.$id,$status,$closure]);
    $db->prepare("INSERT INTO stand_categories VALUES (?,1,?)")->execute([$id,$approval]);
}
$db->exec("INSERT INTO stand_photos VALUES(71,1,1),(72,1,2)");
$corridor=new RouteCorridor();
checkTour($corridor->candidates($r['geometry']['coordinates'],'honig')[0]['photoId']===71,'First public preview photo');
checkTour(array_column($corridor->candidates($r['geometry']['coordinates'],'honig'),'id')===['qa1'],'Only eligible public stands in corridor');
checkTour(!$corridor->candidates($r['geometry']['coordinates'],'obst'),'Category selects real inventory');

$pins=array_column($corridor->mapStands('honig'),null,'id');
checkTour(count($pins)===2 && !$pins['qa1']['closed'] && $pins['qa2']['closed'],'Before planning, only published and approved locations appear, including marked closures');
$db->exec("UPDATE stands SET public_longitude=14.2, public_latitude=52.8 WHERE id=1");
$pin=array_column($corridor->mapStands('honig'),null,'id')['qa1'];
checkTour($pin['point']===[14.2,52.8] && !$corridor->candidates($r['geometry']['coordinates'],'honig') && array_column($corridor->candidates($r['geometry']['coordinates'],'honig',['qa1'],true),'id')===['qa1'],'Map selection uses public coordinates and includes explicitly picked off-corridor stands');
$db->exec("UPDATE stands SET public_longitude=NULL, public_latitude=NULL WHERE id=1");
for($i=10;$i<65;$i++){
    $db->prepare("INSERT INTO stands (id,public_id,name,sale_type,status,closure_kind,longitude,latitude) VALUES (?,?,'Test','fixed','published','regular',13.22,52.43)")->execute([$i,'qa'.$i]);
    $db->prepare("INSERT INTO stand_categories VALUES (?,1,'approved')")->execute([$i]);
}
checkTour(count($corridor->candidates($r['geometry']['coordinates'],'honig',[],true))===56,'Manual selection includes candidates beyond the recommendation matrix');
checkTour(count($corridor->candidates($r['geometry']['coordinates'],'honig'))===45,'Recommendation matrix stays bounded');
checkTour(count($s['legDurations'])===2,'OSRM supplies a driving duration for each leg');
