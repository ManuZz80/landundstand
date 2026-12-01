<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Repositories\StandRepository;
use App\Services\ActivityAward;
use App\Support\View;

final class DiscoveryController
{
    public function seasons(): void
    {
        $month=filter_var($_GET['monat']??date('n'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>12]]) ?: (int)date('n');
        View::render('season-calendar',['month'=>$month,'categories'=>(new StandRepository())->categories()], 'Saisonkalender für Brandenburg');
    }

    public function awards(): void
    {
        View::render('activity-awards',['awards'=>(new ActivityAward())->history()], 'Stand des Monats');
    }

    public function favorites(): void
    {
        View::render('favorites',[], 'Meine Lieblingsstände');
    }

    public function planner(): void
    {
        $repo=new StandRepository(); $id=$_GET['stand']??'';
        $stand=is_string($id) && preg_match('/^[a-zA-Z0-9]{1,26}$/D',$id) ? ($repo->favorites([$id])[0]??null) : null;
        View::render('route-planner',['categories'=>$repo->categories(),'initialStand'=>$stand['public_id']??'','initialName'=>$stand['name']??'','initialPoint'=>$stand ? [(float)$stand['longitude'],(float)$stand['latitude']] : null],'Routenplaner');
    }

    public function resolveFavorites(): void
    {
        header('Cache-Control: private, no-store');
        header('Content-Type: application/json; charset=utf-8');
        if (!\App\Support\RateLimiter::allow('favorite_resolve',90,60)) {http_response_code(429); echo '[]'; return;}
        $ids=explode(',',is_string($_GET['ids']??null)?$_GET['ids']:'');
        if (count($ids)>50 || array_filter($ids,static fn($id)=>!preg_match('/^[a-zA-Z0-9]{1,26}$/D',$id))) {http_response_code(422); echo '[]'; return;}
        $rows=(new StandRepository())->favorites(array_values(array_unique($ids)));
        $fields=array_flip(['public_id','name','slug','locality','latitude','longitude','closed','operation_label','primary_photo_id','primary_photo_cache_key','sale_type']);
        echo json_encode(array_map(static fn($row)=>array_intersect_key($row,$fields),$rows),JSON_THROW_ON_ERROR);
    }
}
