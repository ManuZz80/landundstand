<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\StandUpdateService;
use App\Support\Auth;
use App\Support\Crypto;
use App\Support\Database;

$pdo = Database::connection();
$standId = 0;
$adminId = 0;

try {
    $suffix = strtolower(bin2hex(random_bytes(5)));
    $email = 'qa-identity-' . $suffix . '@example.invalid';
    $providerId = (int) $pdo->query("SELECT id FROM provider_types WHERE slug = 'commercial' LIMIT 1")->fetchColumn();
    $categoryId = (int) $pdo->query("SELECT id FROM categories WHERE slug = 'gemuese' LIMIT 1")->fetchColumn();
    $pdo->prepare("INSERT INTO stands (public_id, slug, name, auto_name, custom_name, name_source, locality, postal_code, latitude, longitude, provider_type_id, sale_type, submission_kind, status, published_at) VALUES (?, ?, 'Alter Standname', 'Gemüse in Dahme/Mark', 'Alter Standname', 'custom', 'Dahme/Mark', '15936', 51.87, 13.43, ?, 'stand', 'self', 'published', NOW())")
        ->execute([strtoupper(str_pad('ID' . $suffix, 26, '0')), 'qa-identity-' . $suffix, $providerId]);
    $standId = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) VALUES (?, ?, 'approved')")->execute([$standId, $categoryId]);
    $pdo->prepare("INSERT INTO stand_operators (stand_id, operator_name, email_encrypted, postal_address_encrypted, reporter_name_encrypted, reporter_first_name_encrypted, reporter_last_name_encrypted, reporter_email_encrypted, consent_status) VALUES (?, 'Alter Betrieb', ?, ?, ?, ?, ?, ?, 'not_required')")
        ->execute([$standId, Crypto::encrypt($email), Crypto::encrypt('Alte Anschrift'), Crypto::encrypt('Erika Alt'), Crypto::encrypt('Erika'), Crypto::encrypt('Alt'), Crypto::encrypt($email)]);
    $pdo->prepare('INSERT INTO administrators (email, password_hash) VALUES (?, ?)')->execute(['qa-identity-admin-' . $suffix . '@example.invalid', password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT)]);
    $adminId = (int) $pdo->lastInsertId();

    $service = new StandUpdateService();
    $request = $service->create(
        ['id' => $standId],
        ['role' => 'operator', 'name' => 'Erika Neu', 'email' => $email],
        ['identity' => [
            'custom_name' => 'Neuer Standname',
            'reporter_first_name' => 'Erika',
            'reporter_last_name' => 'Neu',
            'operator_name' => 'Neuer Betrieb',
            'operator_address' => "Neue Straße 7\n15936 Dahme/Mark",
        ]],
        'Namensänderung nach Heirat und neue Betreiberanschrift.',
        [],
        false
    );
    assert_true($request['status'] === 'awaiting_email' && is_string($request['token']), 'Identitätsänderung wartet nicht auf die Betreiberbestätigung.');
    assert_true($pdo->query('SELECT name FROM stands WHERE id = ' . $standId)->fetchColumn() === 'Alter Standname', 'Ungeprüfte Änderung wurde vorzeitig veröffentlicht.');
    assert_true($service->confirm($request['token']) !== null, 'Betreiberbestätigung wurde nicht verarbeitet.');

    Auth::login($adminId);
    $service->review((int) $request['id'], 'approve', 'Identität und Begründung geprüft.');
    $stand = $pdo->query('SELECT name, custom_name FROM stands WHERE id = ' . $standId)->fetch();
    $operator = $pdo->query('SELECT operator_name, postal_address_encrypted, reporter_first_name_encrypted, reporter_last_name_encrypted FROM stand_operators WHERE stand_id = ' . $standId)->fetch();
    assert_true($stand['name'] === 'Neuer Standname' && $stand['custom_name'] === 'Neuer Standname', 'Freigegebener Verkaufsstellenname wurde nicht übernommen.');
    assert_true($operator['operator_name'] === 'Neuer Betrieb', 'Freigegebener Betreibername wurde nicht übernommen.');
    assert_true(Crypto::decrypt($operator['postal_address_encrypted']) === "Neue Straße 7\n15936 Dahme/Mark", 'Freigegebene Betreiberanschrift wurde nicht übernommen.');
    assert_true(Crypto::decrypt($operator['reporter_first_name_encrypted']) === 'Erika' && Crypto::decrypt($operator['reporter_last_name_encrypted']) === 'Neu', 'Freigegebener Personenname wurde nicht übernommen.');
    echo "PASS Geprüfte Namens- und Betreiberänderung\n";
} finally {
    if ($standId > 0) {
        $pdo->prepare("DELETE FROM audit_log WHERE subject_type = 'stand_update_request' AND JSON_EXTRACT(metadata_json, '$.stand_id') = ?")->execute([$standId]);
        $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$standId]);
    }
    if ($adminId > 0) $pdo->prepare('DELETE FROM administrators WHERE id = ?')->execute([$adminId]);
}
