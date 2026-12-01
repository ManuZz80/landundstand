<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Database;

final class EggPublicationService
{
    public const STATEMENT_VERSION = '2026-10-23-v1';
    public const STATEMENT_TEXT = 'Ich bestätige, dass alle für mein Eierangebot geltenden gesetzlichen Vorschriften eingehalten werden. Sofern ich selbst Hühner halte, bestätige ich außerdem, dass meine Tierhaltung ordnungsgemäß beim zuständigen Veterinäramt und der Tierseuchenkasse angemeldet ist.';

    public static function categoryStatus(string $slug, string $ownership, bool $confirmed): string
    {
        if ($slug !== 'eier') return 'approved';
        return $ownership === 'own' && $confirmed ? 'pending_review' : 'blocked_confirmation';
    }

    public static function recordConfirmation(int $standId, int $operatorId, string $role = 'operator'): void
    {
        Database::connection()->prepare('INSERT INTO egg_confirmations (stand_id, operator_id, statement_version, statement_text, status, confirmer_role, confirmed_at) VALUES (?, ?, ?, ?, \'confirmed\', ?, NOW())')->execute([$standId, $operatorId, self::STATEMENT_VERSION, self::STATEMENT_TEXT, $role]);
    }

    public static function hasActiveConfirmation(int $standId): bool
    {
        $stmt = Database::connection()->prepare("SELECT COUNT(*) FROM egg_confirmations WHERE stand_id = ? AND status = 'confirmed' AND revoked_at IS NULL");
        $stmt->execute([$standId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public static function review(int $standId, string $action, int $adminId, string $reason): void
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $egg = $pdo->prepare("SELECT sc.publication_status, s.status FROM stand_categories sc JOIN categories c ON c.id = sc.category_id JOIN stands s ON s.id = sc.stand_id WHERE sc.stand_id = ? AND c.slug = 'eier' FOR UPDATE");
            $egg->execute([$standId]);
            $row = $egg->fetch();
            if (!$row) throw new \RuntimeException('Für diesen Stand wurde keine Eier-Kategorie gemeldet.');
            if ($action === 'approve') {
                if (!self::hasActiveConfirmation($standId)) throw new \RuntimeException('Die rechtliche Betreiberbestätigung fehlt.');
                $status = 'approved';
            } elseif ($action === 'reject') {
                $status = 'rejected';
            } elseif ($action === 'revoke') {
                $status = 'blocked_confirmation';
                $pdo->prepare("UPDATE egg_confirmations SET status = 'revoked', revoked_at = NOW() WHERE stand_id = ? AND status = 'confirmed'")->execute([$standId]);
            } else {
                throw new \InvalidArgumentException('Unbekannte Freigabeentscheidung.');
            }
            $pdo->prepare("UPDATE stand_categories sc JOIN categories c ON c.id = sc.category_id SET sc.publication_status = ?, sc.reviewed_at = NOW(), sc.reviewed_by = ?, sc.internal_decision = ? WHERE sc.stand_id = ? AND c.slug = 'eier'")->execute([$status, $adminId, $reason ?: null, $standId]);
            $pdo->prepare('UPDATE stands SET egg_content_review_required = ? WHERE id = ?')->execute([$status === 'approved' ? 0 : 1, $standId]);
            $pdo->prepare('INSERT INTO audit_log (event_type, actor_type, actor_id, subject_type, subject_id, metadata_json) VALUES (?, \'admin\', ?, \'stand\', ?, ?)')->execute(['egg_publication_' . $action, $adminId, $standId, json_encode(['decision' => $status, 'reason' => $reason], JSON_UNESCAPED_UNICODE)]);
            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
        StandNameService::refresh($standId);
        self::deactivateIfNoPublicOffer($standId, $adminId);
    }

    public static function recordDocumentedOperatorConfirmation(int $standId, int $adminId, string $reason = ''): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare("SELECT o.id FROM stands s JOIN stand_operators o ON o.stand_id = s.id WHERE s.id = ? AND s.submission_kind = 'third_party' AND o.consent_status = 'received' LIMIT 1");
        $stmt->execute([$standId]);
        $operatorId = (int) $stmt->fetchColumn();
        if (!$operatorId) throw new \RuntimeException('Vor der Dokumentation muss die Betreiberzustimmung vorliegen.');
        self::recordConfirmation($standId, $operatorId, 'operator_documented');
        $pdo->prepare("UPDATE stand_categories sc JOIN categories c ON c.id = sc.category_id SET sc.publication_status = 'pending_review' WHERE sc.stand_id = ? AND c.slug = 'eier'")->execute([$standId]);
        $pdo->prepare('INSERT INTO audit_log (event_type, actor_type, actor_id, subject_type, subject_id, metadata_json) VALUES (\'egg_operator_confirmation_documented\', \'admin\', ?, \'stand\', ?, ?)')->execute([$adminId, $standId, json_encode(['reason' => $reason], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
    }

    private static function deactivateIfNoPublicOffer(int $standId, int $adminId): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare("SELECT s.status, COUNT(sc.category_id) AS public_categories FROM stands s LEFT JOIN stand_categories sc ON sc.stand_id = s.id AND sc.publication_status = 'approved' WHERE s.id = ? GROUP BY s.id");
        $stmt->execute([$standId]);
        $row = $stmt->fetch();
        if ($row && $row['status'] === 'published' && (int) $row['public_categories'] === 0) {
            $pdo->prepare("UPDATE stands SET status = 'temporarily_inactive' WHERE id = ?")->execute([$standId]);
            $pdo->prepare("INSERT INTO status_history (stand_id, old_status, new_status, reason, actor_type, actor_id) VALUES (?, 'published', 'temporarily_inactive', 'Kein zur Veröffentlichung freigegebenes Angebot nach Widerruf der Eier-Bestätigung', 'admin', ?)")->execute([$standId, $adminId]);
        }
    }
}
