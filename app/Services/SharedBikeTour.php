<?php
declare(strict_types=1);
namespace App\Services;

use App\Support\{Crypto,Database,Config};

final class SharedBikeTour
{
    private static function points(mixed $rows, int $max): array
    {
        if(!is_array($rows) || !array_is_list($rows) || count($rows)<2 || count($rows)>$max)throw new \DomainException('Diese Tour lässt sich nicht teilen.');
        return array_map(RoadRouter::point(...),$rows);
    }

    public static function save(array $input): array
    {
        $track=self::points($input['track']??null,90000);
        $via=self::points($input['via']??null,3000);
        $stops=$input['stops']??null;$km=$input['km']??0;
        if(!is_array($stops)||!array_is_list($stops)||count($stops)>count($via)-2 || !is_int($km) || ($km!==0 && ($km<5||$km>100||$via[0]!==end($via))))throw new \DomainException('Ungültige Tourdaten.');
        $clean=[];
        foreach($stops as $stop){
            if(!is_array($stop)||!is_string($stop['name']??null)||mb_strlen($stop['name'])>300)throw new \DomainException('Ungültiger Zwischenstopp.');
            $clean[]=['name'=>$stop['name'],'locality'=>is_string($stop['locality']??null)?mb_substr($stop['locality'],0,160):'','point'=>RoadRouter::point($stop['point']??null)];
        }
        $data=['track'=>$track,'via'=>$via,'stops'=>$clean,'km'=>$km];
        $speed=$input['speed']??19;$stay=$input['stayMinutes']??15;
        if(!in_array($speed,[14,19,24],true) || $stay!==15)throw new \DomainException('Ungültige Zeitplanung.');
        $data+=['speed'=>$speed,'stayMinutes'=>$stay];
        foreach(['distance','duration'] as $key){
            $n=$input[$key]??null;
            if(!is_numeric($n)||!is_finite((float)$n)||$n<0||$n>1e8)throw new \DomainException('Ungültige Tourdaten.');
            $data[$key]=(float)$n;
        }
        $token=bin2hex(random_bytes(20));
        $url=Config::publicUrl().'/routenplaner#rad='.$token;
        $qr=base64_encode((new QrCodeService())->standPng($url));
        Database::connection()->prepare('INSERT INTO shared_bicycle_tours (token_hash,encrypted_tour,expires_at) VALUES (?,?,UTC_TIMESTAMP()+INTERVAL 14 DAY)')->execute([hash('sha256',$token),Crypto::encrypt(gzencode(json_encode($data,JSON_THROW_ON_ERROR)))]);
        return ['url'=>$url,'qr'=>$qr];
    }

    public static function purgeExpired(): void
    {
        Database::connection()->exec('DELETE FROM shared_bicycle_tours WHERE expires_at <= UTC_TIMESTAMP()');
    }

    public static function load(mixed $token): array
    {
        if(!is_string($token)||!preg_match('/^[a-f0-9]{40}$/D',$token))throw new \DomainException('Ungültiger Tourlink.');
        $q=Database::connection()->prepare('SELECT encrypted_tour FROM shared_bicycle_tours WHERE token_hash=? AND expires_at>UTC_TIMESTAMP()');
        $q->execute([hash('sha256',$token)]);$value=$q->fetchColumn();
        if(!$value)throw new \DomainException('Diese Tour ist abgelaufen oder nicht verfügbar.');
        return json_decode(gzdecode(Crypto::decrypt($value)),true,32,JSON_THROW_ON_ERROR)+['speed'=>19,'stayMinutes'=>15];
    }
}
