<?php
declare(strict_types=1);
namespace App\Services;

use App\Support\Database;

/** The corridor only shortlists positions. Road costs determine proposals. */
final class RouteCorridor
{
    public function candidates(array $line, string $category, array $wanted=[], bool $all=false): array
    {
        // Sample the full polyline about every kilometre. Local 5 km grid cells
        // bound lookup work per stand, including along a long diagonal route.
        $grid=[]; $km=0.; $last=$line[0];
        foreach ($line as $p) {
            $dx=($p[0]-$last[0])*68; $dy=($p[1]-$last[1])*111;
            $length=hypot($dx,$dy); $steps=max(1,(int)ceil($length));
            for ($j=1;$j<=$steps;$j++) {
                $x=$last[0]*68+$dx*$j/$steps; $y=$last[1]*111+$dy*$j/$steps;
                $grid[(int)floor($x/5).':'.(int)floor($y/5)][]=[$x,$y,$km+$length*$j/$steps];
            }
            $km+=$length;$last=$p;
        }
        $xs=array_column($line,0);$ys=array_column($line,1);
        $now=new \DateTimeImmutable('now',new \DateTimeZone('Europe/Berlin'));
        $stmt=$this->publicRows($now,$category,[min($xs)-.16,max($xs)+.16,min($ys)-.1,max($ys)+.1],$wanted);
        $buckets=[];$fixed=[];
        while ($r=$stmt->fetch()) {
            if (StandOperation::describe($r,$now->format('Y-m-d'))['closed']) continue;
            $x=$r['lon']*68;$y=$r['lat']*111;$gx=(int)floor($x/5);$gy=(int)floor($y/5);
            $best=101.;$along=0.;
            for ($i=$gx-2;$i<=$gx+2;$i++) for($j=$gy-2;$j<=$gy+2;$j++) foreach ($grid[$i.':'.$j]??[] as [$sx,$sy,$s]) {
                $d=($x-$sx)**2+($y-$sy)**2;if($d<$best){$best=$d;$along=$s;}
            }
            $requested=in_array($r['public_id'],$wanted,true);
            if ($best>100 && !$requested) continue;
            $bucket=min(7,(int)floor($along/max(1,$km)*8));
            $row=['id'=>$r['public_id'],'locality'=>$r['locality']??'','name'=>$r['name'].($r['stop_name']?' · '.$r['stop_name']:''),
                'point'=>[(float)$r['lon'],(float)$r['lat']],'photoId'=>(int)$r['photo_id'],'hours'=>$r['availability_text']??'',
                'from'=>$r['arrival_time']?strtotime($now->format('Y-m-d').' '.$r['arrival_time'].' Europe/Berlin'):null,
                'until'=>$r['departure_time']?strtotime($now->format('Y-m-d').' '.$r['departure_time'].' Europe/Berlin'):null,
                'along'=>$along,'near'=>$best];
            if($requested){$fixed[]=$row;continue;}
            $buckets[$bucket][]=$row;
            if(!$all && count($buckets[$bucket])>=90){usort($buckets[$bucket],self::near(...));$buckets[$bucket]=array_slice($buckets[$bucket],0,45);}
        }
        foreach($buckets as &$rows) usort($rows,self::near(...));unset($rows);
        ksort($buckets);$out=$all?$fixed:array_slice($fixed,0,45);
        $depth=$buckets?max(array_map('count',$buckets)):0;
        for($i=0;$i<$depth;$i++) foreach($buckets as $rows) {
            if(!$all && count($out)>=45) break 2;
            if(isset($rows[$i])) $out[]=$rows[$i];
        }
        return $out;
    }
    /** Lightweight public pins, independent of an OSRM calculation. */
    public function mapStands(string $category): array
    {
        $now=new \DateTimeImmutable('now',new \DateTimeZone('Europe/Berlin'));
        $stmt=$this->publicRows($now,$category,null,[]);
        $rows=[];
        while($r=$stmt->fetch()){
            if(!is_numeric($r['lon']) || !is_numeric($r['lat']))continue;
            $rows[]=['id'=>$r['public_id'],'locality'=>$r['locality']??'','name'=>$r['name'].($r['stop_name']?' · '.$r['stop_name']:''),
                'point'=>[(float)$r['lon'],(float)$r['lat']],'closed'=>StandOperation::describe($r,$now->format('Y-m-d'))['closed']];
        }
        return $rows;
    }

    private function publicRows(\DateTimeImmutable $now,string $category,?array $bounds,array $wanted): \PDOStatement
    {
        $photo=$bounds===null?'NULL':"(SELECT p.id FROM stand_photos p WHERE p.stand_id=s.id AND (s.egg_content_review_required=0 OR EXISTS(SELECT 1 FROM stand_categories ec JOIN categories cat ON cat.id=ec.category_id WHERE ec.stand_id=s.id AND ec.publication_status='approved' AND cat.slug='eier')) ORDER BY p.sort_order,p.id LIMIT 1)";
        $sql="SELECT {$photo} photo_id,s.public_id,s.name,s.closure_kind,s.closure_start,s.closure_end,s.closure_binding,
            CASE WHEN m.id IS NULL THEN COALESCE(s.public_longitude,s.longitude) ELSE m.longitude END lon,
            CASE WHEN m.id IS NULL THEN COALESCE(s.public_latitude,s.latitude) ELSE m.latitude END lat,
            COALESCE(m.locality,s.locality) locality,m.stop_name,m.arrival_time,m.departure_time,s.availability_text
            FROM stands s LEFT JOIN mobile_route_stops m ON m.stand_id=s.id AND s.sale_type IN ('mobile','market')
              AND m.is_active=1 AND m.weekday=? AND (m.recurrence='weekly' OR m.recurrence=?)
              AND NOT EXISTS(SELECT 1 FROM mobile_route_exceptions e WHERE e.route_stop_id=m.id AND e.exception_date=? AND e.status='cancelled')
            WHERE s.status='published' AND (s.sale_type NOT IN ('mobile','market') OR m.id IS NOT NULL)
              AND EXISTS(SELECT 1 FROM stand_categories sc JOIN categories c ON c.id=sc.category_id
                WHERE sc.stand_id=s.id AND sc.publication_status='approved' AND c.is_active=1 ".($category!==''?'AND c.slug=?':'').")
            ".($bounds===null ? "" : "HAVING (lon BETWEEN ? AND ? AND lat BETWEEN ? AND ?)").($wanted ? " OR public_id IN (".implode(',',array_fill(0,count($wanted),'?')).")" : "");
        $params=[$now->format('N'),(int)$now->format('W')%2?'odd_weeks':'even_weeks',$now->format('Y-m-d')];
        if ($category!=='') $params[]=$category;
        $stmt=Database::connection()->prepare($sql);
        $stmt->execute([...$params,...($bounds??[]),...$wanted]);
        return $stmt;
    }
    private static function near(array $a,array $b): int { return [$a['near'],$a['id']] <=> [$b['near'],$b['id']]; }
}
