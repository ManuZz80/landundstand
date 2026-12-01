<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Database;
use DomainException;
use PDO;

final class FixedNewsService
{
    public function __construct(private readonly ?PDO $connection = null)
    {
    }

    public function select(int $standId, ?int $newsId): void
    {
        $pdo = $this->pdo();
        $ownsTransaction = !$pdo->inTransaction();
        if ($ownsTransaction) $pdo->beginTransaction();

        try {
            if ($newsId === null) {
                $this->setEnabled($standId, false);
            } else {
                $this->setEnabled($standId, true);
                $this->selectWhileEnabled($standId, $newsId);
            }
            if ($ownsTransaction) $pdo->commit();
        } catch (\Throwable $exception) {
            if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public function setEnabled(int $standId, bool $enabled): void
    {
        $pdo = $this->pdo();
        $ownsTransaction = !$pdo->inTransaction();
        if ($ownsTransaction) $pdo->beginTransaction();

        try {
            $this->lockStand($pdo, $standId);
            if (!$enabled) {
                $pdo->prepare("UPDATE stand_news SET is_fixed = 0, expires_at = NOW() WHERE stand_id = ? AND status = 'published' AND is_fixed = 1")->execute([$standId]);
            }
            $pdo->prepare('UPDATE stands SET fixed_news_enabled = ? WHERE id = ?')->execute([$enabled ? 1 : 0, $standId]);
            if ($ownsTransaction) $pdo->commit();
        } catch (\Throwable $exception) {
            if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public function selectWhileEnabled(int $standId, ?int $newsId): void
    {
        $pdo = $this->pdo();
        $ownsTransaction = !$pdo->inTransaction();
        if ($ownsTransaction) $pdo->beginTransaction();

        try {
            if (!$this->lockStand($pdo, $standId)) {
                throw new DomainException('Aktiviere zuerst die Anzeige eines festen Hinweises.');
            }
            $current = $pdo->prepare("SELECT id FROM stand_news WHERE stand_id = ? AND status = 'published' AND is_fixed = 1 LIMIT 1 FOR UPDATE");
            $current->execute([$standId]);
            $currentId = $current->fetchColumn();
            if ($currentId !== false && $newsId !== null && (int) $currentId !== $newsId) {
                $pdo->prepare("UPDATE stand_news SET is_fixed = 0, expires_at = NOW() WHERE id = ? AND stand_id = ?")->execute([(int) $currentId, $standId]);
            }
            if ($newsId !== null) {
                if ($currentId === false || (int) $currentId !== $newsId) {
                    $set = $pdo->prepare("UPDATE stand_news SET is_fixed = 1, expires_at = NULL WHERE id = ? AND stand_id = ? AND status = 'published' AND expires_at > NOW()");
                    $set->execute([$newsId, $standId]);
                    if ($set->rowCount() !== 1) throw new DomainException('Die gewählte Neuigkeit ist nicht mehr veröffentlicht.');
                }
            } elseif ($currentId !== false) {
                $pdo->prepare("UPDATE stand_news SET is_fixed = 0, expires_at = NOW() WHERE id = ? AND stand_id = ?")->execute([(int) $currentId, $standId]);
            }
            if ($ownsTransaction) $pdo->commit();
        } catch (\Throwable $exception) {
            if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public function clearOnRemoval(int $standId, int $newsId): void
    {
        $pdo = $this->pdo();
        $this->lockStand($pdo, $standId);
        $fixed = $pdo->prepare('SELECT is_fixed FROM stand_news WHERE id = ? AND stand_id = ? FOR UPDATE');
        $fixed->execute([$newsId, $standId]);
        if ((int) $fixed->fetchColumn() !== 1) return;

        $pdo->prepare('UPDATE stand_news SET is_fixed = 0 WHERE id = ? AND stand_id = ?')->execute([$newsId, $standId]);
    }

    private function lockStand(PDO $pdo, int $standId): bool
    {
        $stand = $pdo->prepare('SELECT fixed_news_enabled FROM stands WHERE id = ? FOR UPDATE');
        $stand->execute([$standId]);
        $enabled = $stand->fetchColumn();
        if ($enabled === false) throw new DomainException('Der Stand wurde nicht gefunden.');
        return (bool) $enabled;
    }

    private function pdo(): PDO
    {
        return $this->connection ?? Database::connection();
    }
}
