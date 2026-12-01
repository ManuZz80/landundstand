<?php
declare(strict_types=1);
namespace App\Services;

use App\Support\Database;
use App\Support\Crypto;

/** Read model for the three independently paged moderation lists. */
final class ReviewModerationOverview
{
    public const GROUPS=5, ROWS=10;
    private const REVIEW="SELECT r.id,r.stand_id,r.rating,r.comment,r.visit_date,r.status,r.moderation_reason,r.submitted_at,r.reviewed_at,r.reviewer_email_encrypted,r.reviewer_email_lookup_hash,r.email_confirmed_at,r.submitter_ip_encrypted,r.submitter_ip_hash,r.submitter_identifier_hash,r.identity_expires_at,(r.identity_expires_at IS NOT NULL AND r.identity_expires_at>NOW()) AS identity_is_active,s.name AS stand_name,s.slug AS stand_slug,COALESCE(a.display_name,a.email) AS reviewer FROM stand_reviews r JOIN stands s ON s.id=r.stand_id LEFT JOIN administrators a ON a.id=r.reviewed_by_admin_id ";
    private const REPORT="SELECT rr.id,rr.review_id,rr.reason,rr.message,rr.status,rr.admin_reason,rr.created_at,rr.reviewed_at,r.rating,r.comment,s.name AS stand_name,s.slug AS stand_slug,COALESCE(a.display_name,a.email) AS reviewer FROM stand_review_reports rr JOIN stand_reviews r ON r.id=rr.review_id JOIN stands s ON s.id=r.stand_id LEFT JOIN administrators a ON a.id=rr.reviewed_by_admin_id ";

    public static function filters(array $input): array
    {
        $out=[];
        if(is_string($input['q']??null) && trim($input['q'])!=='') $out['q']=mb_substr(trim($input['q']),0,120);
        foreach(['gruppen','neu','offen','erledigt','stand','details'] as $key){
            $n=filter_var($input[$key]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            if($n!==false && ($n>1 || in_array($key,['stand','erledigt'],true))) $out[$key]=$n;
        }
        return $out;
    }

    public static function url(array $filters, string $anchor): string
    {
        $q=http_build_query(self::filters($filters));
        return '/admin/bewertungen'.($q!==''?'?'.$q:'').'#'.$anchor;
    }

    private function rows(string $sql,array $args=[]): array
    {
        $stmt=Database::connection()->prepare($sql);$stmt->execute($args);return $stmt->fetchAll();
    }

    private function identities(array $rows): array
    {
        $pdo=Database::connection();
        $matches=$pdo->prepare("SELECT SUM(CASE WHEN submitter_ip_hash=? THEN 1 ELSE 0 END) ip_matches,SUM(CASE WHEN submitter_identifier_hash=? THEN 1 ELSE 0 END) identifier_matches FROM stand_reviews WHERE id<>? AND submitted_at>=DATE_SUB(?,INTERVAL 24 HOUR) AND (submitted_at<? OR (submitted_at=? AND id<?))");
        $emailMatches=$pdo->prepare('SELECT COUNT(*) FROM stand_reviews WHERE id<>? AND reviewer_email_lookup_hash=? AND email_confirmed_at IS NOT NULL');
        foreach($rows as &$row){
            $active=(int)($row['identity_is_active']??0)===1;
            $row['reviewer_email']=!empty($row['email_confirmed_at'])?Crypto::decrypt($row['reviewer_email_encrypted']??null):'';
            $row['submitter_ip']=$active?Crypto::decrypt($row['submitter_ip_encrypted']??null):'';
            $row['identity_active']=$active;
            $row['ip_matches_24h']=0;$row['identifier_matches_24h']=0;$row['email_matches']=0;
            if($active && (!empty($row['submitter_ip_hash'])||!empty($row['submitter_identifier_hash']))){
                $matches->execute([$row['submitter_ip_hash'],$row['submitter_identifier_hash'],(int)$row['id'],$row['submitted_at'],$row['submitted_at'],$row['submitted_at'],(int)$row['id']]);
                $match=$matches->fetch()?:[];
                $row['ip_matches_24h']=(int)($match['ip_matches']??0);
                $row['identifier_matches_24h']=(int)($match['identifier_matches']??0);
            }
            if(!empty($row['reviewer_email_lookup_hash'])){$emailMatches->execute([(int)$row['id'],$row['reviewer_email_lookup_hash']]);$row['email_matches']=(int)$emailMatches->fetchColumn();}
            unset($row['reviewer_email_encrypted'],$row['reviewer_email_lookup_hash'],$row['submitter_ip_encrypted'],$row['submitter_ip_hash'],$row['submitter_identifier_hash'],$row['identity_is_active']);
        }
        unset($row);
        return $rows;
    }

    private function page(int $count,int $want,int $size): array
    {
        $last=max(1,(int)ceil($count/$size));$page=min($last,max(1,$want));
        return ['total'=>$count,'page'=>$page,'last'=>$last,'offset'=>($page-1)*$size];
    }

    public function read(array $input=[]): array
    {
        $filters=self::filters($input);
        $queue=$this->page((int)$this->rows("SELECT COUNT(*) n FROM stand_reviews WHERE status='pending'")[0]['n'],$filters['neu']??1,self::ROWS);
        $pending=$this->identities($this->rows(self::REVIEW."WHERE r.status='pending' ORDER BY r.submitted_at,r.id LIMIT 10 OFFSET ".$queue['offset']));
        $reports=[];$reportPages=[];
        foreach(['offen'=>"rr.status='open'",'erledigt'=>"rr.status<>'open'"] as $key=>$where){
            $n=(int)$this->rows("SELECT COUNT(*) n FROM stand_review_reports rr WHERE $where")[0]['n'];
            $reportPages[$key]=$this->page($n,$filters[$key]??1,self::ROWS);
            $reports[$key]=$n?$this->rows(self::REPORT."WHERE $where ORDER BY rr.created_at DESC,rr.id DESC LIMIT 10 OFFSET ".$reportPages[$key]['offset']):[];
        }
        $where=" FROM stands s WHERE EXISTS (SELECT 1 FROM stand_reviews r WHERE r.stand_id=s.id)";
        $args=[];
        if(isset($filters['q'])){
            $where.=" AND s.name LIKE ? ESCAPE '='";
            $args[]='%'.strtr($filters['q'],['='=>'==','%'=>'=%','_'=>'=_']).'%';
        }
        $archive=$this->page((int)$this->rows('SELECT COUNT(*) n'.$where,$args)[0]['n'],$filters['gruppen']??1,self::GROUPS);
        $groups=$this->rows('SELECT s.id,s.name'.$where.' ORDER BY s.name,s.id LIMIT 5 OFFSET '.$archive['offset'],$args);
        foreach($groups as &$g){
            $id=(int)$g['id'];
            $g['ratings']=array_column($this->rows('SELECT rating,COUNT(*) n FROM stand_reviews WHERE stand_id=? GROUP BY rating ORDER BY rating DESC',[$id]),'n','rating');
            $g['paging']=$this->page((int)array_sum($g['ratings']),($filters['stand']??0)===$id?($filters['details']??1):1,self::ROWS);
            $g['reviews']=$this->identities($this->rows(self::REVIEW.'WHERE r.stand_id=? ORDER BY r.submitted_at DESC,r.id DESC LIMIT 10 OFFSET '.$g['paging']['offset'],[$id]));
        }
        unset($g);
        return ['filters'=>$filters,'queue'=>$queue,'pending'=>$pending,'reportPages'=>$reportPages,'openReports'=>$reports['offen'],'closedReports'=>$reports['erledigt'],'archive'=>$archive,'reviewGroups'=>$groups];
    }
}
