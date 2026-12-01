<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Services\RoadRouter;
use App\Services\RouteCorridor;
use App\Support\Csrf;
use App\Support\RateLimiter;

final class RouteController
{
    public function handle(): void
    {
        header('Content-Type: application/json; charset=utf-8');header('Cache-Control: private, no-store');
        try {
            if (!Csrf::check(is_string($_POST['csrf_token']??null)?$_POST['csrf_token']:null)) {http_response_code(403);throw new \DomainException('Bitte die Seite neu laden.');}
            if (!RateLimiter::allow('road_planner',60,60)) {http_response_code(429);throw new \DomainException('Bitte kurz warten und erneut versuchen.');}
            session_write_close();
            if(isset($_POST['bike_share'])){
                $action=$_POST['bike_share'];
                if($action==='load'){
                    $data=\App\Services\SharedBikeTour::load($_POST['token']??null);
                }elseif($action==='save'){
                    if(!RateLimiter::allow('bike_share_create',12,3600)) {http_response_code(429);throw new \DomainException('Bitte später erneut teilen.');}
                    $raw=$_POST['snapshot']??null;
                    if(!is_string($raw)||strlen($raw)>3500000)throw new \DomainException('Diese Tour ist zu groß zum Teilen. Bitte GPX verwenden.');
                    $payload=json_decode($raw,true,10);
                    if(!is_array($payload))throw new \DomainException('Ungültige Tourdaten.');
                    $data=\App\Services\SharedBikeTour::save($payload);
                }else throw new \DomainException('Unbekannte Freigabe.');
                echo json_encode($data,JSON_THROW_ON_ERROR);return;
            }
            $input=json_decode(is_string($_POST['plan']??null)?substr($_POST['plan'],0,65536):'',true);
            if (($input['mode']??'')==='locations') {
                $q=$input['q']??'';
                if(!is_string($q)||mb_strlen(trim($q))<2||mb_strlen($q)>250)throw new \DomainException('Bitte Stand, Ort, PLZ oder Adresse eingeben.');
                if(!RateLimiter::allow('route_address_geocoding',60,900)){http_response_code(429);throw new \DomainException('Bitte kurz warten oder den Punkt auf der Karte wählen.');}
                echo json_encode(['data'=>(new \App\Services\RouteLocations())->search(trim($q))],JSON_THROW_ON_ERROR);return;
            }
            if (($input['mode']??'')==='places') {
                $q=$input['q']??'';
                if(!is_string($q) || mb_strlen($q)<2 || mb_strlen($q)>100) throw new \DomainException('Bitte einen Ortsnamen oder eine PLZ eingeben.');
                echo json_encode(['data'=>(new \App\Repositories\StandRepository())->autocompletePlaces($q,7)],JSON_THROW_ON_ERROR);
                return;
            }
            if (($input['mode']??'')==='map'){
                $category=$input['category']??'';
                if(!is_string($category) || !preg_match('/^[a-z0-9-]{0,100}$/D',$category))throw new \DomainException('Ungültige Produktart.');
                echo json_encode(['data'=>(new RouteCorridor())->mapStands($category)],JSON_THROW_ON_ERROR);return;
            }
            if (($input['mode']??'')==='addresses'){
                $q=$input['q']??'';
                if(!is_string($q)||mb_strlen(trim($q))<3||mb_strlen($q)>250)throw new \DomainException('Bitte eine vollständige Adresse eingeben.');
                if(!RateLimiter::allow('route_address_geocoding',60,900)){http_response_code(429);throw new \DomainException('Bitte kurz warten oder den Punkt direkt auf der Karte wählen.');}
                try{$rows=(new \App\Services\GeocodingService())->searchText($q);}
                catch(\RuntimeException){throw new \DomainException('Die Adresssuche ist momentan nicht verfügbar. Bitte den Punkt direkt auf der Karte wählen.');}
                echo json_encode(['data'=>$rows],JSON_THROW_ON_ERROR);return;
            }
            $points=$input['points']??null;
            if (!is_array($points) || !array_is_list($points) || count($points)<2 || count($points)>32) throw new \DomainException('Bitte Start und Ziel wählen.');
            $points=array_map(RoadRouter::point(...),$points);
            $vehicle=$input['vehicle']??'car';
            if(!in_array($vehicle,['car','bike'],true))throw new \DomainException('Unbekannte Fahrweise.');
            $router=new RoadRouter($vehicle==='bike');
            if(($input['mode']??'')==='alternatives'){
                echo json_encode(['routes'=>$router->alternatives($points)],JSON_THROW_ON_ERROR);return;
            }
            $loop=isset($input['loopKm']);
            if($loop && ($vehicle!=='bike' || ($input['mode']??'')!=='browse' || count($points)!==2 || $points[0]!==$points[1] || !is_int($input['loopKm'])))throw new \DomainException('Ungültige Rundtour.');
            $base=$loop?\App\Services\BicycleLoop::propose($router,$points[0],$input['loopKm']):$router->route($points);
            $result=['route'=>$base];
            if (in_array($input['mode']??'', ['prepare','browse'],true)) {
                if(count($points)!==2) throw new \DomainException('Bitte Start und Ziel wählen.');
                $category=$input['category']??'';
                if (!is_string($category) || !preg_match('/^[a-z0-9-]{0,100}$/D',$category)) throw new \DomainException('Ungültige Produktart.');
                $wanted=$input['wanted']??[];
                if(!is_array($wanted) || count($wanted)>2000 || array_filter($wanted,static fn($id)=>!is_string($id) || !preg_match('/^[a-zA-Z0-9]{1,26}$/D',$id))) throw new \DomainException('Ungültige Standauswahl.');
                $guides=$loop?array_slice($base['snapped'],1,-1):[];
                $result['guides']=$guides;
                try {
                    $rows=(new RouteCorridor())->candidates($base['geometry']['coordinates'],$category,array_values($wanted), $input['mode']==='browse');
                    $result['matrix']=$vehicle==='bike' && !$rows?['usable'=>[], 'durations'=>[], 'distances'=>[]]:
                        $router->matrix([...$points,...array_column(array_slice($rows,0,45),'point'),...$guides]);
                    $result['candidates']=$rows;
                }catch(\Throwable $e){
                    if($vehicle!=='bike')throw $e;
                    // Stand discovery is optional; keep the already calculated cycling itinerary.
                    $result['candidates']=[];$result['matrix']=['usable'=>[], 'durations'=>[], 'distances'=>[]];
                }
                $result['now']=time();
            }
            echo json_encode($result,JSON_THROW_ON_ERROR);
        } catch (\DomainException $e) {
            if(http_response_code()<400) http_response_code(422);
            echo json_encode(['error'=>$e->getMessage()]);
        } catch (\Throwable $e) {
            http_response_code(503);echo json_encode(['error'=>'Die Straßenplanung ist momentan nicht verfügbar. Bitte später erneut versuchen.']);
        }
    }
}
