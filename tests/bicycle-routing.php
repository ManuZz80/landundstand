<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
use App\Services\{RoadRouter,BicycleLoop};
$clean=['distance'=>25000,'geometry'=>['coordinates'=>[[13,52],[13.1,52],[13.1,52.1],[13,52]]]];
$spur=['distance'=>25000,'geometry'=>['coordinates'=>[[13,52],[13.1,52],[13.12,52],[13.1,52],[13.1,52.1],[13,52]]]];
assert_true(BicycleLoop::score($clean,25)<BicycleLoop::score($spur,25),'At equal length, prefer loop without purposeless branch');
$bike=new RoadRouter(true);
if(($argv[1]??'')==='fixture'){
    $points=[[13,52],[13.04,52]];
    $b=$bike->route($points);$car=(new RoadRouter())->route($points);
    $line=$b['geometry']['coordinates'];
    assert_true(in_array([13.02,52.006],$line) && !in_array([13.02,52.0005],$line),'Bicycle uses cycleway; forbidden roads excluded.');
    assert_true($car['distance']+100<$b['distance'] && $car['duration']<$b['duration'],'Car still uses the direct primary road.');
    $matrix=$bike->matrix($points);
    assert_true(abs($matrix['distances'][0][1]-$b['distance'])<5,'Bicycle table uses same graph as route.');
    try{$bike->route([[13.02,52.1],$points[0]]);throw new RuntimeException('Unreachable stand accepted');}catch(DomainException){}
}else{
    foreach([15,25,40] as $km){
        $r=BicycleLoop::propose($bike,[13.065,52.399],$km);
        $coords=$r['geometry']['coordinates'];
        assert_true($coords[0]===end($coords) && count($coords)>25 && count($r['snapped'])===4,'Closed, detailed real bicycle geometry.');
        assert_true(abs($r['distance']/1000-$km)<$km*.35 && $r['duration']>900,'Actual distance and cycling time plausible.');
        echo $km.' km: '.round($r['distance']/1000,1)." km\n";
    }
}
echo "PASS bicycle routing\n";
