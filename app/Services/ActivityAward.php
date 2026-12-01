<?php
declare(strict_types=1);
namespace App\Services;

use App\Support\{Config,Crypto,Database};
use DateTimeImmutable;

final class ActivityAward
{
    public const MONTHS = [1=>'Januar','Februar','März','April','Mai','Juni','Juli','August','September','Oktober','November','Dezember'];

    public static function label(string $month): string
    {
        return 'Aktivster Stand – ' . self::MONTHS[(int)substr($month,5,2)] . ' ' . substr($month,0,4);
    }

    public function closeMonths(): void
    {
        $pdo = Database::connection();
        $current = new DateTimeImmutable('first day of this month midnight');
        $last = $pdo->query('SELECT MAX(month_start) FROM activity_awards')->fetchColumn();
        $month = $last ? (new DateTimeImmutable($last))->modify('+1 month') : $current->modify('-1 month');
        for (; $month < $current; $month=$next) {
            $next=$month->modify('+1 month');
            $winner=$pdo->prepare("SELECT s.id, s.name, COUNT(DISTINCT n.original_digest) AS total
                FROM stand_news n JOIN stands s ON s.id=n.stand_id
                WHERE n.status='published' AND n.is_automatic=0 AND n.is_republication=0
                AND n.published_at>=? AND n.published_at<? AND s.status='published' AND s.name NOT LIKE '[DEMO]%'
                AND NOT EXISTS (SELECT 1 FROM stand_news prev WHERE prev.stand_id=n.stand_id AND prev.original_digest=n.original_digest AND prev.is_automatic=0 AND prev.published_at<?)
                AND EXISTS (SELECT 1 FROM stand_categories c WHERE c.stand_id=s.id AND c.publication_status='approved')
                GROUP BY s.id, s.name HAVING total>0 ORDER BY total DESC, MIN(n.published_at), s.id LIMIT 1");
            $winner->execute([$month->format('Y-m-d'),$next->format('Y-m-d'),$month->format('Y-m-d')]);
            $row=$winner->fetch() ?: [];
            $insert=$pdo->prepare('INSERT INTO activity_awards (month_start,stand_id,stand_name,news_count) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE month_start=VALUES(month_start)');
            $insert->execute([$month->format('Y-m-d'),$row['id']??null,$row['name']??null,$row['total']??0]);
            if ($insert->rowCount() && !empty($row['id']) && (int)($row['total']??0)>0) {
                $this->queueNotifications($pdo,$month->format('Y-m-d'),(int)$row['id']);
            }
        }
    }

    public function processNotifications(int $limit=25): int
    {
        $pdo=Database::connection();
        $limit=max(1,min(100,$limit));
        // A delivery whose SMTP outcome is unknown is never retried automatically.
        $pdo->exec("UPDATE activity_award_notifications SET status='failed',last_error_code='stale_processing' WHERE status='processing' AND available_at<DATE_SUB(NOW(),INTERVAL 30 MINUTE)");
        $rows=$pdo->query("SELECT q.id,q.month_start,q.stand_id,q.email_encrypted,q.attempts,q.available_at,q.created_at,
                a.stand_name,p.is_active,p.email_verified_at,s.status AS stand_status
            FROM activity_award_notifications q
            JOIN activity_awards a ON a.month_start=q.month_start
            LEFT JOIN operator_permissions p ON p.id=q.operator_permission_id AND p.stand_id=q.stand_id
            LEFT JOIN stands s ON s.id=q.stand_id
            WHERE q.status='pending' AND q.available_at<=NOW()
            ORDER BY q.id LIMIT {$limit}")->fetchAll();
        $sent=0;
        foreach ($rows as $row) {
            $claim=$pdo->prepare("UPDATE activity_award_notifications SET status='processing',attempts=attempts+1,available_at=NOW() WHERE id=? AND status='pending'");
            $claim->execute([$row['id']]);
            if (!$claim->rowCount()) continue;
            if ((int)($row['is_active']??0)!==1 || empty($row['email_verified_at']) || ($row['stand_status']??'')!=='published') {
                $pdo->prepare("UPDATE activity_award_notifications SET status='cancelled',last_error_code=NULL WHERE id=? AND status='processing'")->execute([$row['id']]);
                continue;
            }
            $state='failed';
            $error=null;
            try {
                $label=self::label((string)$row['month_start']);
                (new Mailer())->sendTemplated(
                    Crypto::decrypt((string)$row['email_encrypted']),
                    'Herzlichen Glückwunsch: Dein Stand wurde ausgezeichnet',
                    'Dein Stand ist „Aktivster Stand“',
                    [
                        'Herzlichen Glückwunsch! „'.($row['stand_name']??'Dein Stand').'“ wurde als '.$label.' ausgezeichnet.',
                        'Die Auszeichnung würdigt die regelmäßigen Neuigkeiten, mit denen du Besucher über deinen Stand auf dem Laufenden hältst.',
                    ],
                    'Auszeichnung ansehen',
                    Config::publicUrl().'/stand-des-monats',
                    ['history'=>MailHistoryQueue::context('activity_award_notifications',[...$row,'subject'=>'Herzlichen Glückwunsch: Dein Stand wurde ausgezeichnet'])]
                );
                $state='sent';
                $sent++;
            } catch (\Throwable $exception) {
                $error=substr($exception::class,0,80);
                error_log('Activity award notification delivery failed: '.$exception::class);
            }
            $pdo->prepare("UPDATE activity_award_notifications SET status=?,sent_at=IF(?='sent',NOW(),NULL),last_error_code=? WHERE id=? AND status='processing'")->execute([$state,$state,$error,$row['id']]);
        }
        return $sent;
    }

    private function queueNotifications(\PDO $pdo,string $month,int $standId): void
    {
        $stmt=$pdo->prepare("INSERT IGNORE INTO activity_award_notifications (month_start,operator_permission_id,stand_id,email_encrypted)
            SELECT ?,p.id,p.stand_id,p.email_encrypted FROM operator_permissions p
            WHERE p.stand_id=? AND p.is_active=1 AND p.email_verified_at IS NOT NULL");
        $stmt->execute([$month,$standId]);
    }

    public function history(): array
    {
        return Database::connection()->query("SELECT a.month_start,a.news_count,a.stand_name,s.slug FROM activity_awards a LEFT JOIN stands s ON s.id=a.stand_id AND s.status='published' AND EXISTS(SELECT 1 FROM stand_categories c WHERE c.stand_id=s.id AND c.publication_status='approved') WHERE a.news_count>0 ORDER BY a.month_start DESC")->fetchAll();
    }
}
