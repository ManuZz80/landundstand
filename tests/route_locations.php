<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
$repo=new App\Repositories\StandRepository();$stands=$repo->search(null,null,20,null,complete:true);
$stand=current(array_filter($stands,static fn($row)=>!in_array($row['sale_type'],['mobile','market'],true)));
if(!$stand)throw new RuntimeException('Published local fixture required.');
$service=new App\Services\RouteLocations();$rows=$service->search($stand['name']);
$matches=array_values(array_filter($rows,static fn($row)=>($row['id']??'')===$stand['public_id']));
if(!$matches)throw new RuntimeException('Stand name is not found.');
$known=$stand['map_points']?:[['latitude'=>$stand['latitude'],'longitude'=>$stand['longitude']]];
foreach($matches as $row){if($row['kind']!=='stand'||!array_filter($known,static fn($point)=>abs($point['latitude']-$row['latitude'])<0.000001&&abs($point['longitude']-$row['longitude'])<0.000001))throw new RuntimeException('Known public coordinates differ.');}
$postal=$service->search($stand['postal_code']);if(!array_filter($postal,static fn($row)=>($row['kind']??'')==='stand'))throw new RuntimeException('Postal stand lookup missing.');
foreach([false,true] as $bike){$route=(new App\Services\RoadRouter($bike))->route([[13.436705,51.855257],[13.4277,51.8709]]);if($route['distance']<=0||count($route['geometry']['coordinates'])<2)throw new RuntimeException('Real local OSRM route missing.');}
echo "PASS combined stand/postal lookup, public coordinate reuse, real car and bicycle routes\n";
