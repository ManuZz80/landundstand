<?php
declare(strict_types=1);
namespace App\Services;

/** Probe three triangular circuits on the bicycle graph, then refine the best radius at most twice. */
final class BicycleLoop
{
    public static function propose(RoadRouter $router, array $start, int $km): array
    {
        if ($km < 5 || $km > 100) throw new \DomainException('Bitte zwischen 5 und 100 km wählen.');
        $best=null; $score=INF; $radius=$km/4.2; $bearing=0.;
        $bestRadius=$radius;
        for($trial=0;$trial<5;$trial++){
            if($trial===4 && (!$best || abs($best['distance']/($km*1000)-1)<.08))break;
            $angle=$trial>=3?$bearing:deg2rad(20+120*$trial);
            $r=$trial>=3 && $best ? $bestRadius*max(.65,min(1.5,$km*1000/$best['distance'])) : $radius;
            // A snapped road network can jump discontinuously with radius. If the first
            // refinement lost, probe its midpoint instead of repeating the same request.
            if($trial===4 && abs($r-$lastRadius)<.0001)$r=($r+$bestRadius)/2;
            $lastRadius=$r;
            $guides=[];
            foreach([$angle,$angle+M_PI/3] as $a){
                $guides[]=[round($start[0]+sin($a)*$r/(111.32*max(.1,cos(deg2rad($start[1])))),6),round($start[1]+cos($a)*$r/111.32,6)];
            }
            try{$route=$router->route([$start,...$guides,$start],true);}catch(\DomainException){continue;}
            if($route['distance']<1000)continue;
            $value=self::score($route,$km);
            if($value<$score){$score=$value;$best=$route;$bearing=$angle;$bestRadius=$r;}
        }
        if(!$best) throw new \DomainException('Hier wurde keine passende Fahrradrunde gefunden. Bitte Start oder Wunschlänge ändern.');
        // Only synthetic guide points may be moved. The start and all chosen stands stay fixed.
        $points=$best['snapped']; $line=$best['geometry']['coordinates']; $cursor=1;$changed=false;
        for($i=1;$i<count($points)-1;$i++){
            for($n=count($line)-1;$cursor<$n;$cursor++){
                if(abs($line[$cursor][0]-$points[$i][0])>.00002 || abs($line[$cursor][1]-$points[$i][1])>.00002)continue;
                $left=$right=$cursor++;
                while($left>0 && $right<$n && $line[$left-1]==$line[$right+1]){--$left;++$right;}
                if($left<$right){$points[$i]=$line[$left];$changed=true;}
                break;
            }
        }
        if($changed){
            try{$clean=$router->route($points,true);
                if($clean['distance']>=1000 && self::score($clean,$km)<$score)$best=$clean;
            }catch(\DomainException){/* Keep the already routable alternative. */}
        }
        return $best;
    }
    /** Compare full OSRM tracks: length error, reused road length and immediately retraced branches. */
    public static function score(array $route,int $km):float
    {
        $line=$route['geometry']['coordinates'];$scale=cos(deg2rad($line[0][1]));
        $seen=[];$stack=[];$length=$repeat=$spur=0.;$turns=0;$back=false;$prev=$line[0];
        foreach($line as $p){
            if($prev==$p)continue;
            $a=implode(',',$prev);$b=implode(',',$p);$key=$a<$b?$a.':'.$b:$b.':'.$a;
            $d=hypot(($p[0]-$prev[0])*$scale,$p[1]-$prev[1]);$length+=$d;
            if(isset($seen[$key]))$repeat+=$d;$seen[$key]=true;
            $reverse=end($stack)===$b.'>'.$a;
            if($reverse){array_pop($stack);$spur+=2*$d;if(!$back)++$turns;}
            else $stack[]=$a.'>'.$b;
            $back=$reverse;$prev=$p;
        }
        return abs($route['distance']/($km*1000)-1)+(3*$repeat+2*$spur)/max(.000001,$length)+.018*$turns;
    }
}
