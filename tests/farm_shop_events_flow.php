<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\StandEventService;
use App\Support\Database;

$pdo = Database::connection();
$suffix = bin2hex(random_bytes(5));
$publicId = 'QA-HOFLADEN-' . $suffix;
$slug = 'qa-hofladen-' . $suffix;
$standId = 0;

try {
    $providerId = (int) $pdo->query("SELECT id FROM provider_types WHERE slug = 'commercial' LIMIT 1")->fetchColumn();
    assert_true($providerId > 0, 'Der gewerbliche Anbietertyp fehlt.');

    $insert = $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, provider_type_id, sale_type, status, published_at) VALUES (?, ?, 'QA Hofladen', 'Dahme/Mark', '15936', 51.8709, 13.4277, ?, 'farm_shop', 'published', NOW())");
    $insert->execute([$publicId, $slug, $providerId]);
    $standId = (int) $pdo->lastInsertId();

    $service = new StandEventService();
    for ($index = 1; $index <= StandEventService::MAX_UPCOMING; $index++) {
        $service->create($standId, 'farm_shop', [
            'title' => 'QA Veranstaltung ' . $index,
            'event_date' => date('Y-m-d', strtotime('+' . $index . ' days')),
            'start_time' => '10:00',
            'end_time' => '12:00',
            'description' => 'Lokaler Integrationstest.',
        ]);
    }

    $events = $service->upcomingForStand($standId);
    assert_true(count($events) === 5, 'Es werden nicht exakt fünf kommende Veranstaltungen geliefert.');
    assert_true($events[0]['title'] === 'QA Veranstaltung 1', 'Die Veranstaltungen sind nicht chronologisch sortiert.');

    $limitRejected = false;
    try {
        $service->create($standId, 'farm_shop', [
            'title' => 'QA Veranstaltung 6',
            'event_date' => date('Y-m-d', strtotime('+6 days')),
        ]);
    } catch (DomainException $exception) {
        $limitRejected = str_contains($exception->getMessage(), 'höchstens fünf');
    }
    assert_true($limitRejected, 'Eine sechste kommende Veranstaltung wurde nicht abgewiesen.');

    $invalidTimeRejected = false;
    try {
        $service->remove($standId, 'farm_shop', (int) $events[0]['id']);
        $service->create($standId, 'farm_shop', [
            'title' => 'QA ungültige Uhrzeit',
            'event_date' => date('Y-m-d', strtotime('+7 days')),
            'end_time' => '12:00',
        ]);
    } catch (DomainException $exception) {
        $invalidTimeRejected = str_contains($exception->getMessage(), 'Startzeit');
    }
    assert_true($invalidTimeRejected, 'Eine Endzeit ohne Startzeit wurde nicht abgewiesen.');
    assert_true(count($service->upcomingForStand($standId)) === 4, 'Entfernte Veranstaltungen bleiben öffentlich sichtbar.');

    echo "PASS Hofladen-Veranstaltungen\n";
} finally {
    if ($standId > 0) {
        $pdo->prepare("DELETE FROM audit_log WHERE subject_type = 'stand_event' AND JSON_UNQUOTE(JSON_EXTRACT(metadata_json, '$.stand_id')) = ?")->execute([(string) $standId]);
        $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$standId]);
    }
}
