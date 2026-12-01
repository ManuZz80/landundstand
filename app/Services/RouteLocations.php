<?php
declare(strict_types=1);
namespace App\Services;
use App\Repositories\StandRepository;
final class RouteLocations
{
    public function search(string $query): array
    {
        $repo=new StandRepository();
        $terms=preg_split('/\s+/u',mb_strtolower(trim($query)), -1, PREG_SPLIT_NO_EMPTY);
        $matches=[];
        foreach($repo->search(null,null,20,null,complete:true) as $stand){
            foreach(($stand['map_points'] ?? []) ?: [['latitude'=>$stand['latitude'],'longitude'=>$stand['longitude'],'label'=>$stand['name']]] as $point){
                $haystack=mb_strtolower(implode(' ',[$stand['name'],$stand['postal_code'],$stand['locality'],$stand['street_public']??'',$stand['house_number_public']??'',$point['label']??'']));
                if(array_filter($terms,static fn($term)=>!str_contains($haystack,$term)))continue;
                if(!is_numeric($point['latitude'])||!is_numeric($point['longitude']))continue;
                $label=$stand['name'].' · '.trim($stand['postal_code'].' '.$stand['locality']);
                if(($point['label']??'')!==$stand['name'])$label.=' · '.$point['label'];
                $matches[]=['kind'=>'stand','id'=>$stand['public_id'],'name'=>$stand['name'],'label'=>$label,'postal_code'=>$stand['postal_code'],'latitude'=>(float)$point['latitude'],'longitude'=>(float)$point['longitude'],'precision'=>'stand'];
            }
        }
        usort($matches,static fn($a,$b)=>strnatcasecmp($a['label'],$b['label']));
        $places=mb_strlen($query)<=100?$repo->autocompletePlaces($query,4):[];
        foreach($places as &$place)$place['kind']='place';unset($place);
        $addresses=[];
        if(preg_match('/\p{L}[\p{L}\s.\/-]*\s+\d{1,4}[a-z]?(?=\s*(?:,|\d{5}\b|$))/ui',$query)){
            try{$addresses=(new GeocodingService())->searchText($query);}catch(\RuntimeException){if(!$matches&&!$places)throw new \DomainException('Die Adresssuche ist momentan nicht verfügbar. Bitte den Punkt auf der Karte wählen.');}
            foreach($addresses as &$address)$address['kind']='address';unset($address);
        }
        return [...array_slice($matches,0,6),...$places,...array_slice($addresses,0,4)];
    }
}
