<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\VerificationService;
use App\Support\Auth;
use App\Support\Csrf;
use App\Support\Crypto;
use App\Support\Database;
use App\Support\View;

final class AdminVerificationController
{
    public function index(): void
    {
        Auth::requireAdmin();
        $rows = Database::connection()->query("SELECT v.*, s.name AS stand_name, s.public_id, s.locality, s.postal_code, o.operator_name, a.email AS reviewer_email FROM stand_verifications v JOIN stands s ON s.id = v.stand_id LEFT JOIN stand_operators o ON o.stand_id = s.id LEFT JOIN administrators a ON a.id = v.reviewer_id ORDER BY FIELD(v.status, 'submitted','in_review','resubmission_requested','verified','rejected','revoked'), v.created_at DESC")->fetchAll();
        View::render('admin/verifications', ['verifications' => $rows, 'labels' => VerificationService::LABELS], 'Standverifizierungen');
    }

    public function show(int $id): void
    {
        Auth::requireAdmin();
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT v.*, s.name AS stand_name, s.public_id, s.locality, s.postal_code, s.street_public, s.latitude, s.longitude, o.operator_name, o.email_encrypted, a.email AS reviewer_email FROM stand_verifications v JOIN stands s ON s.id = v.stand_id LEFT JOIN stand_operators o ON o.stand_id = s.id LEFT JOIN administrators a ON a.id = v.reviewer_id WHERE v.id = ? LIMIT 1');
        $stmt->execute([$id]);
        $verification = $stmt->fetch();
        if (!$verification) { http_response_code(404); View::render('errors/404', [], 'Nicht gefunden'); return; }
        $verification['operator_email'] = Crypto::decrypt($verification['email_encrypted']);
        unset($verification['email_encrypted']);
        $history = $pdo->prepare('SELECT h.*, a.display_name AS actor_name, a.email AS actor_email FROM verification_history h LEFT JOIN administrators a ON a.id = h.actor_id AND h.actor_type = \'admin\' WHERE h.verification_id = ? ORDER BY h.created_at DESC');
        $history->execute([$id]);
        View::render('admin/verification', ['verification' => $verification, 'history' => $history->fetchAll(), 'labels' => VerificationService::LABELS], 'Verifizierung prüfen');
    }

    public function update(int $id): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null)) { http_response_code(419); return; }
        try {
            $note = VerificationService::resolveDecisionReason($_POST['reason_choice'] ?? '', $_POST['reason_custom'] ?? '');
            (new VerificationService())->updateStatus($id, (string) ($_POST['status'] ?? ''), $note);
        }
        catch (\InvalidArgumentException) { http_response_code(422); return; }
        header('Location: /admin/verifizierungen/' . $id, true, 303);
    }
}
