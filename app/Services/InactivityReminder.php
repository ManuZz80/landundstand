<?php
declare(strict_types=1);
namespace App\Services;

use App\Support\{Config,Crypto,Database};

final class InactivityReminder
{
    // Only observed successful logins start a cycle. Legacy identities are never bulk-enrolled.
    public static function login(string $hash): void
    {
        Database::connection()->prepare("INSERT INTO operator_activity (email_hash,last_login,due_at)
            VALUES (?,NOW(6),DATE_ADD(NOW(6),INTERVAL 3 MONTH))
            ON DUPLICATE KEY UPDATE last_login=VALUES(last_login),due_at=VALUES(due_at),reminder_state='pending',attempted_at=NULL")->execute([$hash]);
    }

    public function process(int $limit): int
    {
        $pdo=Database::connection();
        $limit=max(1,min(25,$limit));
        $eligible="SELECT p.email_encrypted FROM operator_permissions p JOIN stands s ON s.id=p.stand_id WHERE p.email_lookup_hash=a.email_hash AND p.is_active=1 AND p.email_verified_at IS NOT NULL AND s.status='published' AND (p.role='owner' OR EXISTS (SELECT 1 FROM operator_permissions o WHERE o.stand_id=p.stand_id AND o.role='owner' AND o.is_active=1 AND o.email_verified_at IS NOT NULL)) ORDER BY p.id LIMIT 1";
        $rows=$pdo->query("SELECT a.email_hash,a.last_login,($eligible) AS recipient FROM operator_activity a WHERE a.reminder_state='pending' AND a.due_at<=NOW() HAVING recipient IS NOT NULL ORDER BY a.due_at LIMIT $limit")->fetchAll();
        $sent=0;
        foreach ($rows as $row) {
            $key=[$row['email_hash'],$row['last_login']];
            $claim=$pdo->prepare("UPDATE operator_activity SET reminder_state='claimed',attempted_at=NOW() WHERE email_hash=? AND last_login=? AND reminder_state='pending'");
            $claim->execute($key);
            if (!$claim->rowCount()) continue;
            // Commit the claim before SMTP. An uncertain delivery must never be retried automatically.
            $select=$pdo->prepare("SELECT ($eligible) FROM operator_activity a WHERE a.email_hash=? AND a.last_login=? AND a.reminder_state='claimed'");
            $select->execute($key);
            $recipient=$select->fetchColumn();
            $state='failed';
            if ($recipient) try {
                (new Mailer())->sendTemplated(Crypto::decrypt($recipient),
            'Ist dein Verkaufsstand bei Land & Stand noch aktuell?',
            'Sind deine Standangaben noch aktuell?',
            ['Hallo,','deine letzte Anmeldung liegt drei Monate zurück. Stimmen Öffnungszeiten, Produkte und Bilder noch? Du kannst deine Angaben jederzeit kostenlos überprüfen.','Vielen Dank und viele Grüße, dein Land-&-Stand-Team'],
            'Zur Betreiber-Anmeldung',
            Config::publicUrl().'/betreiber-login',
            ['history' => ['key' => 'operator_activity:' . hash('sha256', $row['email_hash'] . ':' . $row['last_login']), 'queue_type' => 'operator_activity', 'queue_id' => hash('sha256', $row['email_hash'] . ':' . $row['last_login']), 'reason' => 'Erinnerung an die Aktualisierung der Standangaben']]);
                $state='sent'; $sent++;
            } catch (\Throwable $e) { error_log('Operator reminder delivery failed: '.$e::class); }
            $pdo->prepare("INSERT INTO audit_log (event_type,actor_type,subject_type,subject_id) SELECT ?, 'system', 'operator_permission', MIN(id) FROM operator_permissions WHERE email_lookup_hash=?")->execute(['operator_reminder_'.$state,$row['email_hash']]);
            $pdo->prepare("UPDATE operator_activity SET reminder_state=? WHERE email_hash=? AND last_login=? AND reminder_state='claimed'")->execute([$state,...$key]);
        }
        return $sent;
    }
}
