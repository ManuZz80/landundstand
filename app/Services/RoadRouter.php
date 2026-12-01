<?php
declare(strict_types=1);
namespace App\Services;

use App\Support\Env;

final class RoadRouter
{
    public function __construct(private readonly bool $bike = false) {}

    public static function endpoint(bool $bike = false): string
    {
        if ($bike) return rtrim(Env::get('ROUTING_BICYCLE_OSRM_URL', Env::get('APP_ENV') === 'local' ? 'http://routing-bike:5000' : '') ?? '', '/');
        return rtrim(Env::get('ROUTING_OSRM_URL', Env::get('APP_ENV') === 'local' ? 'http://routing:5000' : '') ?? '', '/');
    }

    public static function point(mixed $point): array
    {
        if (!is_array($point) || !array_is_list($point) || count($point)!==2 ||
            !is_numeric($point[0]) || !is_numeric($point[1]) || abs((float)$point[0])>180 || abs((float)$point[1])>85)
            throw new \DomainException('Bitte einen gültigen Start- und Zielpunkt wählen.');
        return array_map(static fn($n)=>round((float)$n,6), $point);
    }

    private function accessHeaders(string $base): array
    {
        $id = Env::get($this->bike?'ROUTING_BICYCLE_CF_ACCESS_CLIENT_ID':'ROUTING_CF_ACCESS_CLIENT_ID') ?? '';
        $secret = Env::get($this->bike?'ROUTING_BICYCLE_CF_ACCESS_CLIENT_SECRET':'ROUTING_CF_ACCESS_CLIENT_SECRET') ?? '';
        if ($id === '' && $secret === '') {
            return [];
        }

        // Never send a partial pair, forward control characters, or authenticate over HTTP.
        if (strtolower((string) parse_url($base, PHP_URL_SCHEME)) !== 'https'
            || !preg_match('/^[!-~]+$/D', $id) || !preg_match('/^[!-~]+$/D', $secret)) {
            throw new \RuntimeException('Routing nicht verfügbar');
        }
        return ['CF-Access-Client-Id: ' . $id, 'CF-Access-Client-Secret: ' . $secret];
    }

    private function request(string $service, array $points, array $options): array
    {
        $base=self::endpoint($this->bike);
        if ($base==='') throw new \RuntimeException('Routing nicht eingerichtet');
        $coords=implode(';', array_map(static fn($p)=>implode(',',self::point($p)), $points));
        $url=$base.'/'.$service.($this->bike?'/v1/cycling/':'/v1/driving/').$coords.'?'.http_build_query($options);
        $headers = $this->accessHeaders($base);
        $ch=curl_init($url);
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>2,CURLOPT_TIMEOUT=>8,CURLOPT_PROTOCOLS=>($headers ? CURLPROTO_HTTPS : CURLPROTO_HTTP|CURLPROTO_HTTPS),
            CURLOPT_HTTPHEADER=>$headers,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2]);
        $raw=curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        // OSRM also uses 400 for a missing road connection. Never return upstream error text.
        if (!is_string($raw) || ($status !== 200 && $status !== 400)) {
            throw new \RuntimeException('Routing nicht verfügbar');
        }
        $data=json_decode($raw,true);
        if (in_array($data['code']??'',['NoRoute','NoSegment','NoTable'],true)) throw new \DomainException('Keine passende Straßenverbindung. Bitte einen Punkt näher an einer befahrbaren Straße im Kartengebiet wählen.');
        if ($status !== 200 || ($data['code']??'')!=='Ok') throw new \RuntimeException('Routing nicht verfügbar');
        return $data;
    }

    public function route(array $points, bool $guide = false): array
    {
        if (count($points)<2 || count($points)>32) throw new \DomainException('Ungültiger Streckenabschnitt.');
        $radius=$this->bike?250:1500;
        $radii=array_fill(0,count($points),$radius);
        if($guide && $this->bike) for($i=1;$i<count($points)-1;$i++) $radii[$i]=1500;
        $reply=$this->request('route',$points,['overview'=>$this->bike?'full':'simplified','geometries'=>'geojson','continue_straight'=>'false','radiuses'=>implode(';',$radii)]);
        return self::routeData($reply['routes'][0])+($guide?['snapped'=>array_column($reply['waypoints'],'location')]:[]);
    }

    /** OSRM alternatives are requested between two fixed waypoints. */
    public function alternatives(array $points): array
    {
        if(count($points)!==2)throw new \DomainException('Bitte einen Streckenabschnitt wählen.');
        $radius=$this->bike?250:1500;
        $reply=$this->request('route',$points,['alternatives'=>'true','overview'=>$this->bike?'full':'simplified','geometries'=>'geojson','radiuses'=>"$radius;$radius",'continue_straight'=>'false']);
        $routes=$reply['routes'];
        return array_values(array_map(self::routeData(...),array_filter(array_slice($routes,1,2),static fn($r)=>$r['geometry']['coordinates']!==$routes[0]['geometry']['coordinates'])));
    }

    private static function routeData(array $r): array
    {
        return ['distance'=>$r['distance'],'duration'=>$r['duration'],'geometry'=>$r['geometry'],'legDurations'=>array_column($r['legs']??[],'duration'),'legDistances'=>array_column($r['legs']??[],'distance')];
    }

    public function matrix(array $points): array
    {
        $r=$this->request('table',$points,['annotations'=>'distance,duration']);
        $radius=$this->bike?250:1500;
        $usable=array_map(static fn($p)=>$p!==null && $p['distance']<=$radius,$r['sources']);
        return ['distances'=>$r['distances'],'durations'=>$r['durations'],'usable'=>$usable];
    }
}
