<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Support\Database;
use App\Support\View;

final class ConfirmationController
{
    public function confirm(string $token): void
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            $this->invalid();
            return;
        }
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT oc.id, oc.stand_id, oc.confirmed_at, (oc.expires_at > NOW()) AS is_active, s.status FROM operator_confirmations oc JOIN stands s ON s.id = oc.stand_id WHERE oc.token_hash = ? FOR UPDATE');
            $stmt->execute([hash('sha256', $token)]);
            $confirmation = $stmt->fetch();
            if (!$confirmation) {
                $pdo->rollBack();
                $this->invalid();
                return;
            }
            if ($confirmation['confirmed_at'] !== null) {
                $pdo->rollBack();
                View::render('confirmation-success', ['alreadyConfirmed' => true], 'E-Mail-Adresse bestätigt');
                return;
            }
            if (!(bool) $confirmation['is_active'] || !in_array($confirmation['status'], ['operator_confirmation_pending', 'admin_review'], true)) {
                $pdo->rollBack();
                $this->invalid();
                return;
            }
            $pdo->prepare('UPDATE operator_confirmations SET confirmed_at = NOW() WHERE id = ?')->execute([$confirmation['id']]);
            $pdo->prepare('DELETE FROM operator_confirmation_lifecycles WHERE stand_id = ?')->execute([$confirmation['stand_id']]);
            $pdo->prepare("UPDATE operator_permissions SET email_verified_at = COALESCE(email_verified_at, NOW()) WHERE stand_id = ? AND role = 'owner'")->execute([$confirmation['stand_id']]);
            if ($confirmation['status'] === 'operator_confirmation_pending') {
                $pdo->prepare("UPDATE stands SET status = 'admin_review' WHERE id = ?")->execute([$confirmation['stand_id']]);
                $pdo->prepare("INSERT INTO status_history (stand_id, old_status, new_status, reason, actor_type) VALUES (?, 'operator_confirmation_pending', 'admin_review', 'Betreiberbestätigung über zeitlich begrenzten Link', 'operator')")->execute([$confirmation['stand_id']]);
            }
            $pdo->commit();
            View::render('confirmation-success', ['alreadyConfirmed' => false], 'E-Mail-Adresse bestätigt');
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    private function invalid(): void
    {
        http_response_code(410);
        View::render('errors/message', ['message' => 'Dieser Bestätigungslink ist ungültig, bereits verwendet oder abgelaufen.'], 'Bestätigung nicht möglich');
    }
}

