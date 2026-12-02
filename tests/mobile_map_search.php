<?php
require dirname(__DIR__).'/bootstrap.php';require BASE_PATH.'/app/Support/functions.php';
$checks=0;$service=new App\Services\PublicStandSearchService();function mapCheck(bool $ok,string $label):void{global $checks;$checks++;if(!$ok)throw new RuntimeException($label);}
try{$all=$service->search([]);mapCheck(count($all['data'])>0,'Published local fixtures required.');$first=$all['data'][0];$lat=(float)$first['latitude'];$lon=(float)$first['longitude'];
$gps=$service->search(['lat'=>(string)$lat,'lon'=>(string)$lon,'radius'=>'20']);mapCheck(in_array($first['public_id'],array_column($gps['data'],'public_id')),'GPS search includes stand at its public position.');mapCheck($gps['search_origin']['latitude']===$lat,'GPS origin returned.');
$bounds=implode(',',[$lon-.02,$lat-.02,$lon+.02,$lat+.02]);$mapped=$service->search(['bbox'=>$bounds]);mapCheck(in_array($first['public_id'],array_column($mapped['data'],'public_id')),'Map bounds include local stand.');
foreach($mapped['data'] as $row){$points=$row['map_points']??[];mapCheck(count($points)>0,'Visible map points exist.');foreach($points as $point)mapCheck(is_float($point['latitude'])&&is_float($point['longitude']),'Coordinates are numeric.');}
$combined=$service->search(['lat'=>(string)$lat,'lon'=>(string)$lon,'radius'=>'20','bbox'=>$bounds]);mapCheck(in_array($first['public_id'],array_column($combined['data'],'public_id')),'GPS and bounds can be combined.');
echo json_encode(['status'=>'passed','checks'=>$checks]).PHP_EOL;
}catch(Throwable $e){file_put_contents(BASE_PATH.'/mobile-app/artifacts/qa/map-search-error.log',$e->getMessage());echo json_encode(['status'=>'failed','checks'=>$checks]).PHP_EOL;exit(1);}
