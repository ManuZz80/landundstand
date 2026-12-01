<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\VerificationService;
use App\Support\Database;

$pdo = Database::connection();
$suffix = strtolower(bin2hex(random_bytes(5)));
$adminId = 0;
$standId = 0;

try {
    $pdo->prepare('INSERT INTO administrators (email, display_name, password_hash) VALUES (?, ?, ?)')
        ->execute(['qa-history-' . $suffix . '@example.invalid', 'QA Administrator', password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT)]);
    $adminId = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, status) VALUES (?, ?, 'QA Verlauf', 'Dahme/Mark', '15936', 51.8709, 13.4277, 'admin_review')")
        ->execute([strtoupper(substr('01J' . bin2hex(random_bytes(16)), 0, 26)), 'qa-history-' . $suffix]);
    $standId = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO status_history (stand_id, old_status, new_status, reason, actor_type, actor_id) VALUES (?, 'admin_review', 'published', 'QA', 'admin', ?)")
        ->execute([$standId, $adminId]);

    $stmt = $pdo->prepare("SELECT h.*, a.display_name AS actor_name, a.email AS actor_email FROM status_history h LEFT JOIN administrators a ON a.id = h.actor_id AND h.actor_type = 'admin' WHERE h.stand_id = ?");
    $stmt->execute([$standId]);
    $history = $stmt->fetch();
    assert_true($history && $history['actor_name'] === 'QA Administrator', 'The administrator name is missing from status history.');

    assert_true(VerificationService::resolveDecisionReason('onsite_checked', '') === 'Standort vor Ort geprüft', 'A predefined verification reason was not resolved.');
    $rejected = false;
    try { VerificationService::resolveDecisionReason('', 'arbitrary'); }
    catch (InvalidArgumentException) { $rejected = true; }
    assert_true($rejected, 'A verification reason outside the dropdown was accepted.');
    assert_true(VerificationService::resolveDecisionReason('custom', 'Individuelle nachvollziehbare Begründung') === 'Individuelle nachvollziehbare Begründung', 'The final custom option was rejected.');

    $standView = file_get_contents(BASE_PATH . '/app/Views/admin/stand.php');
    $verificationView = file_get_contents(BASE_PATH . '/app/Views/admin/verification.php');
    assert_true(str_contains($standView, 'Ausgeführt von') && str_contains($verificationView, 'Ausgeführt von'), 'Administrator attribution is not rendered in every relevant history.');
    assert_true(str_contains($standView, 'reason_choice') && str_contains($standView, 'Sonstiges – eigene Begründung') && !str_contains($standView, 'name="reason" maxlength="1000"'), 'The stand verification does not use a predefined reason dropdown.');
    assert_true(str_contains($verificationView, 'reason_choice') && str_contains($verificationView, 'data-reason-custom'), 'The proof review does not use the shared reason dropdown.');

    echo "PASS Administratorname im Statusverlauf\n";
    echo "PASS Vorgegebene Verifizierungsgründe mit letzter Freitextoption\n";
} finally {
    if ($standId > 0) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$standId]);
    if ($adminId > 0) $pdo->prepare('DELETE FROM administrators WHERE id = ?')->execute([$adminId]);
}

