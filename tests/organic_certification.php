<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Repositories\StandRepository;
use App\Services\OrganicCertificationService;
use App\Support\Database;

$pdo = Database::connection();
$suffix = bin2hex(random_bytes(5));
$standIds = [];
$adminId = 0;

$createStand = static function (string $label, string $providerSlug) use ($pdo, $suffix, &$standIds): array {
    $providerId = (int) $pdo->query("SELECT id FROM provider_types WHERE slug = " . $pdo->quote($providerSlug) . ' LIMIT 1')->fetchColumn();
    $categoryId = (int) $pdo->query("SELECT id FROM categories WHERE is_active = 1 ORDER BY id LIMIT 1")->fetchColumn();
    assert_true($providerId > 0 && $categoryId > 0, 'Testvoraussetzung Anbieterart oder Kategorie fehlt.');
    $slug = 'qa-organic-' . $label . '-' . $suffix;
    $publicId = strtoupper(substr(hash('sha256', $slug), 0, 26));
    $stmt = $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, provider_type_id, status, published_at) VALUES (?, ?, ?, 'Dahme/Mark', '15936', 51.8709000, 13.4277000, ?, 'published', NOW())");
    $stmt->execute([$publicId, $slug, 'QA Bio ' . $label, $providerId]);
    $standId = (int) $pdo->lastInsertId();
    $standIds[] = $standId;
    $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) VALUES (?, ?, 'approved')")->execute([$standId, $categoryId]);
    $hash = hash('sha256', $slug . '@example.invalid');
    $pdo->prepare("INSERT INTO operator_permissions (stand_id, role, email_encrypted, email_lookup_hash, email_verified_at, verification_source, is_active) VALUES (?, 'owner', 'qa', ?, NOW(), 'admin', 1)")->execute([$standId, $hash]);
    return [$standId, $slug, $publicId, $hash, (int) $pdo->lastInsertId()];
};

try {
    [$activeId, $activeSlug, $activePublicId, $activeHash, $permissionId] = $createStand('active', 'commercial');
    [$plainId] = $createStand('plain', 'commercial');
    [$privateId, , , $privateHash] = $createStand('private', 'private');
    $adminEmail = 'qa-organic-admin-' . $suffix . '@example.invalid';
    $pdo->prepare("INSERT INTO administrators (email, password_hash, is_active) VALUES (?, ?, 1)")->execute([$adminEmail, password_hash('qa-only', PASSWORD_DEFAULT)]);
    $adminId = (int) $pdo->lastInsertId();

    $service = new OrganicCertificationService($pdo);
    $valid = [
        'organic_declared' => '1',
        'certified_company' => 'Biohof Test',
        'control_body_code' => 'DE-ÖKO-999',
        'control_body' => 'QA Kontrollstelle',
        'certificate_number' => 'QA-12345',
        'valid_until' => date('Y-m-d', strtotime('+30 days')),
        'certificate_url' => 'https://example.invalid/zertifikat',
        'certified_products' => "Kartoffeln\nMöhren",
        'organic_statement_confirmed' => '1',
    ];
    $service->save($activeId, 'commercial', $valid, $activeHash);
    $public = $service->publicForStand($activeId);
    assert_true($public !== null && $public['certified_company'] === 'Biohof Test', 'Aktive Selbstauskunft ist nicht öffentlich abrufbar.');
    $confirmation = $pdo->query("SELECT operator_permission_id, operator_email_lookup_hash, statement_version, statement_text, declaration_snapshot FROM organic_certification_confirmations WHERE stand_id = {$activeId} ORDER BY id DESC LIMIT 1")->fetch();
    assert_true((int) $confirmation['operator_permission_id'] === $permissionId && $confirmation['operator_email_lookup_hash'] === $activeHash, 'Bestätigung ist nicht dem Betreiberkonto zugeordnet.');
    assert_true($confirmation['statement_version'] === OrganicCertificationService::STATEMENT_VERSION && $confirmation['statement_text'] === OrganicCertificationService::STATEMENT_TEXT, 'Bestätigungstext oder Version wurde nicht beweissicher gespeichert.');
    assert_true((json_decode((string) $confirmation['declaration_snapshot'], true)['control_body_code'] ?? '') === 'DE-ÖKO-999', 'Bestätigung enthält keinen vollständigen Datenschnappschuss.');

    $repository = new StandRepository();
    $organicResults = $repository->search(null, null, 20, null, organic: true);
    assert_true(in_array($activePublicId, array_column($organicResults, 'public_id'), true), 'Bio-Filter findet die aktive Selbstauskunft nicht.');
    assert_true(!in_array($pdo->query("SELECT public_id FROM stands WHERE id = {$plainId}")->fetchColumn(), array_column($organicResults, 'public_id'), true), 'Bio-Filter enthält einen Stand ohne Bio-Angaben.');

    $pdo->prepare('UPDATE organic_certifications SET valid_until = DATE_SUB(CURRENT_DATE, INTERVAL 1 DAY) WHERE stand_id = ?')->execute([$activeId]);
    assert_true($service->publicForStand($activeId) === null, 'Abgelaufene Bio-Angaben bleiben öffentlich sichtbar.');
    $expiredResults = $repository->search(null, null, 20, null, organic: true);
    assert_true(!in_array($activePublicId, array_column($expiredResults, 'public_id'), true), 'Bio-Filter enthält eine abgelaufene Selbstauskunft.');

    $valid['valid_until'] = date('Y-m-d', strtotime('+60 days'));
    $service->save($activeId, 'commercial', $valid, $activeHash);
    $service->setAdminBlocked($activeId, true, $adminId, 'Begründeter lokaler QA-Hinweis');
    assert_true($service->publicForStand($activeId) === null, 'Administrativ gesperrte Bio-Angaben bleiben öffentlich sichtbar.');
    $valid['certified_products'] = 'Kartoffeln und Möhren';
    $service->save($activeId, 'commercial', $valid, $activeHash);
    assert_true((int) $pdo->query("SELECT admin_blocked FROM organic_certifications WHERE stand_id = {$activeId}")->fetchColumn() === 1, 'Erneutes Betreiber-Speichern hebt die administrative Sperre auf.');
    $blockedResults = $repository->search(null, null, 20, null, organic: true);
    assert_true(!in_array($activePublicId, array_column($blockedResults, 'public_id'), true), 'Bio-Filter enthält eine administrativ gesperrte Selbstauskunft.');
    $service->setAdminBlocked($activeId, false, $adminId, 'Sachverhalt lokal geklärt');
    assert_true($service->publicForStand($activeId) !== null, 'Aufgehobene Sperre stellt eine gültige Selbstauskunft nicht wieder bereit.');

    $unauthorized = false;
    try { $service->save($activeId, 'commercial', $valid, hash('sha256', 'fremdes-konto')); } catch (DomainException) { $unauthorized = true; }
    assert_true($unauthorized, 'Ein fremdes Betreiberkonto durfte Bio-Angaben ändern.');
    $privateRejected = false;
    try { $service->save($privateId, 'private', $valid, $privateHash); } catch (DomainException) { $privateRejected = true; }
    assert_true($privateRejected, 'Ein privater Anbieter durfte Bio-Angaben veröffentlichen.');

    $pdo->prepare("INSERT INTO reports (stand_id, report_type, message, status) VALUES (?, 'organic_info', 'QA-Hinweis zu möglicherweise falschen Bio-Angaben', 'open')")->execute([$activeId]);
    assert_true((int) $pdo->query("SELECT COUNT(*) FROM reports WHERE stand_id = {$activeId} AND report_type = 'organic_info' AND status = 'open'")->fetchColumn() === 1, 'Bio-Hinweis ist nicht in den vorhandenen Meldeprozess integriert.');

    echo "PASS organic self-declaration, confirmation evidence, expiry, admin block, authorization and filter\n";
} finally {
    if ($standIds) {
        $placeholders = implode(',', array_fill(0, count($standIds), '?'));
        $pdo->prepare("DELETE FROM reports WHERE stand_id IN ({$placeholders})")->execute($standIds);
        $pdo->prepare("DELETE FROM stands WHERE id IN ({$placeholders})")->execute($standIds);
    }
    if ($adminId > 0) $pdo->prepare('DELETE FROM administrators WHERE id = ?')->execute([$adminId]);
}
