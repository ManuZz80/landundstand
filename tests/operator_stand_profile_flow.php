<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\OperatorStandProfileService;
use App\Support\Database;

$pdo = Database::connection();
$standIds = [];
$results = [];

function profile_result(array &$results, string $name, callable $test): void
{
    try {
        $test();
        $results[] = [$name, true, ''];
    } catch (Throwable $exception) {
        $results[] = [$name, false, $exception->getMessage()];
    }
}

try {
    $commercialProviderId = (int) $pdo->query("SELECT id FROM provider_types WHERE slug = 'commercial' LIMIT 1")->fetchColumn();
    $privateProviderId = (int) $pdo->query("SELECT id FROM provider_types WHERE slug = 'private' LIMIT 1")->fetchColumn();
    $vegetableId = (int) $pdo->query("SELECT id FROM categories WHERE slug = 'gemuese' AND is_active = 1 LIMIT 1")->fetchColumn();
    $honeyId = (int) $pdo->query("SELECT id FROM categories WHERE slug = 'honig' AND is_active = 1 LIMIT 1")->fetchColumn();
    $commercialCategoryId = (int) $pdo->query("SELECT id FROM categories WHERE slug = 'kaese' AND is_active = 1 LIMIT 1")->fetchColumn();
    assert_true($commercialProviderId > 0 && $privateProviderId > 0 && $vegetableId > 0 && $honeyId > 0 && $commercialCategoryId > 0, 'QA-Stammdaten fehlen.');

    $insertStand = $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, provider_type_id, sale_type, status, published_at) VALUES (?, ?, ?, 'Dahme/Mark', '15936', 51.87, 13.43, ?, ?, 'published', NOW())");
    $suffix = strtolower(bin2hex(random_bytes(4)));
    $insertStand->execute(['QA-PROFILE-C-' . strtoupper($suffix), 'qa-profile-commercial-' . $suffix, 'QA Gewerblicher Hofladen', $commercialProviderId, 'farm_shop']);
    $commercialStandId = (int) $pdo->lastInsertId();
    $standIds[] = $commercialStandId;
    $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) VALUES (?, ?, 'approved')")->execute([$commercialStandId, $vegetableId]);

    $insertStand->execute(['QA-PROFILE-P-' . strtoupper($suffix), 'qa-profile-private-' . $suffix, 'QA Privatstand', $privateProviderId, 'stall']);
    $privateStandId = (int) $pdo->lastInsertId();
    $standIds[] = $privateStandId;
    $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) VALUES (?, ?, 'approved')")->execute([$privateStandId, $vegetableId]);

    $service = new OperatorStandProfileService();
    profile_result($results, 'Ausgewählte Kategorien werden vorausgewählt', function () use ($service, $commercialStandId, $vegetableId): void {
        $categories = $service->categories($commercialStandId, 'commercial');
        $selected = array_column(array_filter($categories, static fn (array $category): bool => $category['selected']), 'id');
        assert_true(in_array($vegetableId, array_map('intval', $selected), true), 'Vorhandene Kategorie ist nicht ausgewählt.');
    });

    profile_result($results, 'Kommerzielles Profil speichert Angebot und Merkmale gemeinsam', function () use ($service, $pdo, $commercialStandId, $vegetableId, $honeyId): void {
        $service->update($commercialStandId, 'commercial', [
            'categories' => [$vegetableId, $honeyId],
            'exact_offer' => 'Gemüse und Honig',
            'availability_text' => 'Montag bis Samstag',
            'description' => 'Direkt vom Betrieb.',
            'self_service' => '1',
            'trust_box' => '1',
        ]);
        $stand = $pdo->query('SELECT exact_offer, availability_text, description, self_service, trust_box FROM stands WHERE id = ' . $commercialStandId)->fetch();
        assert_true($stand['exact_offer'] === 'Gemüse und Honig' && (int) $stand['self_service'] === 1 && (int) $stand['trust_box'] === 1, 'Profildaten wurden nicht vollständig gespeichert.');
        $count = (int) $pdo->query('SELECT COUNT(*) FROM stand_categories WHERE stand_id = ' . $commercialStandId . " AND publication_status = 'approved'")->fetchColumn();
        assert_true($count === 2, 'Produktkategorien wurden nicht vollständig gespeichert.');
    });

    profile_result($results, 'Private Profile können keine gewerblichen Kategorien speichern', function () use ($service, $pdo, $privateStandId, $commercialCategoryId): void {
        try {
            $service->update($privateStandId, 'private', ['categories' => [$commercialCategoryId]]);
            throw new RuntimeException('Unzulässige Kategorie wurde akzeptiert.');
        } catch (DomainException) {
        }
        $count = (int) $pdo->query('SELECT COUNT(*) FROM stand_categories WHERE stand_id = ' . $privateStandId)->fetchColumn();
        assert_true($count === 1, 'Transaktion hat vorhandene Kategorien verändert.');
    });

    profile_result($results, 'Validierungsfehler verändern das Profil nicht', function () use ($service, $pdo, $commercialStandId, $vegetableId): void {
        $before = (string) $pdo->query('SELECT exact_offer FROM stands WHERE id = ' . $commercialStandId)->fetchColumn();
        try {
            $service->update($commercialStandId, 'commercial', ['categories' => [$vegetableId], 'exact_offer' => str_repeat('x', 1001)]);
            throw new RuntimeException('Zu langes Angebot wurde akzeptiert.');
        } catch (DomainException) {
        }
        $after = (string) $pdo->query('SELECT exact_offer FROM stands WHERE id = ' . $commercialStandId)->fetchColumn();
        assert_true($before === $after, 'Validierungsfehler hat das Profil verändert.');
    });
} finally {
    foreach (array_reverse($standIds) as $standId) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$standId]);
}

$failed = array_filter($results, static fn (array $result): bool => !$result[1]);
foreach ($results as [$name, $passed, $message]) echo ($passed ? 'PASS' : 'FAIL') . ' ' . $name . ($message !== '' ? ': ' . $message : '') . PHP_EOL;
exit($failed ? 1 : 0);
