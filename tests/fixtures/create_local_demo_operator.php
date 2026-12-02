<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use App\Services\OperatorAccessService;
use App\Support\Crypto;
use App\Support\Database;

$email = 'test-betreiber@example.test';
$loginUrl = 'http://localhost:8085/betreiber-login';
$mailpitUrl = 'http://localhost:8025';
$stands = [
    [
        'public_id' => str_pad('01JDOCKERGEWERBE', 26, '0'),
        'slug' => 'docker-test-gewerbestand',
        'name' => 'Docker Test – Gewerblicher Stand',
        'sale_type' => 'stand',
        'category_slug' => 'gemuese',
        'latitude' => 51.8709000,
        'longitude' => 13.4277000,
        'exact_offer' => 'Gemüse und regionale Testprodukte',
    ],
    [
        'public_id' => str_pad('01JDOCKERHOFLADEN', 26, '0'),
        'slug' => 'docker-test-hofladen',
        'name' => 'Docker Test – Hofladen',
        'sale_type' => 'farm_shop',
        'category_slug' => 'honig',
        'latitude' => 51.8720000,
        'longitude' => 13.4300000,
        'exact_offer' => 'Honig und regionale Hofladen-Testprodukte',
    ],
    [
        'public_id' => str_pad('01JDOCKERVERKAUFSWAGEN', 26, '0'),
        'slug' => 'docker-test-verkaufswagen',
        'name' => 'Docker Test – Verkaufswagen',
        'sale_type' => 'mobile',
        'category_slug' => 'gemuese',
        'latitude' => 51.8740000,
        'longitude' => 13.4320000,
        'exact_offer' => 'Backwaren auf regelmäßiger Verkaufstour',
    ],
];

$pdo = Database::connection();
$providerId = (int) $pdo->query("SELECT id FROM provider_types WHERE slug = 'commercial' AND is_active = 1 LIMIT 1")->fetchColumn();
if ($providerId < 1) throw new RuntimeException('Die aktive Anbieterart Gewerblicher Anbieter fehlt.');

$pdo->beginTransaction();
try {
    $delete = $pdo->prepare('DELETE FROM stands WHERE slug = ? OR public_id = ?');
    $insertStand = $pdo->prepare("INSERT INTO stands (public_id, slug, name, custom_name, name_source, exact_offer, description, locality, postal_code, street_private_encrypted, house_number_private_encrypted, street_public, house_number_public, latitude, longitude, public_latitude, public_longitude, public_address_level, public_marker_precision, provider_type_id, sale_type, submission_kind, status, published_at) VALUES (?, ?, ?, ?, 'custom', ?, 'Lokaler Docker-Testeintrag für die Betreiberverwaltung.', 'Dahme/Mark', '15936', ?, ?, 'Hauptstraße', '12', ?, ?, ?, ?, 'full', 'exact', ?, ?, 'self', 'published', NOW())");
    $insertCategory = $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) SELECT ?, id, 'approved' FROM categories WHERE slug = ? AND is_active = 1 LIMIT 1");
    $insertPermission = $pdo->prepare("INSERT INTO operator_permissions (stand_id, role, email_encrypted, email_lookup_hash, email_verified_at, verification_source, is_active) VALUES (?, 'owner', ?, ?, NOW(), 'admin', 1)");
    $insertOperator = $pdo->prepare("INSERT INTO stand_operators (stand_id, operator_name, email_encrypted, postal_address_encrypted, reporter_name_encrypted, reporter_first_name_encrypted, reporter_last_name_encrypted, reporter_email_encrypted, consent_status) VALUES (?, 'Docker Testbetrieb', ?, ?, ?, ?, ?, ?, 'not_required')");
    $insertRouteStop = $pdo->prepare("INSERT INTO mobile_route_stops (stand_id, stop_name, weekday, recurrence, arrival_time, departure_time, postal_code, locality, latitude, longitude, notes, sort_order) VALUES (?, 'Marktplatz Dahme', 5, 'weekly', '09:00', '11:00', '15936', 'Dahme/Mark', 51.871, 13.427, 'Lokaler Testhalt', 0)");
    $insertOrganic = $pdo->prepare("INSERT INTO organic_certifications (stand_id, is_declared, certified_company, control_body_code, control_body, certificate_number, valid_until, certificate_url, certified_products, confirmed_at, created_at, updated_at) VALUES (?, 1, 'Docker Testbetrieb', 'DE-ÖKO-001', 'Docker Öko-Kontrollstelle', 'QA-BIO-2026', DATE_ADD(CURDATE(), INTERVAL 1 YEAR), 'https://example.test/bio-nachweis', 'Gemüse, Kräuter und Kartoffeln', NOW(), NOW(), NOW())");
    $emailEncrypted = Crypto::encrypt($email);
    $emailHash = OperatorAccessService::emailHash($email);

    foreach ($stands as $stand) {
        $delete->execute([$stand['slug'], $stand['public_id']]);
        $insertStand->execute([
            $stand['public_id'],
            $stand['slug'],
            $stand['name'],
            $stand['name'],
            $stand['exact_offer'],
            Crypto::encrypt('Hauptstraße'),
            Crypto::encrypt('12'),
            $stand['latitude'],
            $stand['longitude'],
            $stand['latitude'],
            $stand['longitude'],
            $providerId,
            $stand['sale_type'],
        ]);
        $standId = (int) $pdo->lastInsertId();
        $insertCategory->execute([$standId, $stand['category_slug']]);
        if ($insertCategory->rowCount() !== 1) throw new RuntimeException('Die Testkategorie fehlt: ' . $stand['category_slug']);
        $insertPermission->execute([$standId, $emailEncrypted, $emailHash]);
        $insertOperator->execute([$standId, $emailEncrypted, Crypto::encrypt("Hauptstraße 12\n15936 Dahme/Mark"), Crypto::encrypt('Erika Mustermann'), Crypto::encrypt('Erika'), Crypto::encrypt('Mustermann'), $emailEncrypted]);
        if ($stand['slug'] === 'docker-test-gewerbestand') $insertOrganic->execute([$standId]);
        if ($stand['sale_type'] === 'mobile') $insertRouteStop->execute([$standId]);
    }
    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $exception;
}

(new OperatorAccessService())->requestGlobalLink($email);
$magicLinkCount = $pdo->prepare('SELECT COUNT(*) FROM operator_magic_links WHERE email_lookup_hash = ? AND used_at IS NULL AND expires_at > NOW()');
$magicLinkCount->execute([OperatorAccessService::emailHash($email)]);
if ((int) $magicLinkCount->fetchColumn() < 1) throw new RuntimeException('Der lokale Anmeldelink wurde nicht erzeugt.');

echo 'EMAIL=' . $email . PHP_EOL;
echo 'LOGIN_URL=' . $loginUrl . PHP_EOL;
echo 'MAILPIT_URL=' . $mailpitUrl . PHP_EOL;
foreach ($stands as $stand) echo 'STAND_URL=http://localhost:8085/stand/' . $stand['slug'] . PHP_EOL;
echo 'MAGIC_LINK_SENT=YES' . PHP_EOL;
