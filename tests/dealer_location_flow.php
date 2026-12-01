<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Repositories\StandRepository;
use App\Support\Crypto;
use App\Support\Database;

$pdo = Database::connection();
$suffix = strtolower(bin2hex(random_bytes(5)));
$ids = [];
$hash = hash('sha256', 'qa-dealer-' . $suffix);

try {
    foreach ([
        ['QA Fischhandel ' . $suffix, 'qa-fischhandel-' . $suffix, 'market', 'Jüterbog', '14913', 51.995, 13.075, 'Räucherfisch und Forelle'],
        ['QA Hofladen ' . $suffix, 'qa-hofladen-' . $suffix, 'stand', 'Dahme/Mark', '15936', 51.8709, 13.4277, 'Kartoffeln und Gemüse'],
    ] as $index => $row) {
        $publicId = strtoupper(substr('01J' . bin2hex(random_bytes(16)), 0, 26));
        $pdo->prepare("INSERT INTO stands (public_id, slug, name, exact_offer, locality, postal_code, latitude, longitude, sale_type, status, published_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'published', NOW())")
            ->execute([$publicId, $row[1], $row[0], $row[7], $row[3], $row[4], $row[5], $row[6], $row[2]]);
        $standId = (int) $pdo->lastInsertId();
        $ids[] = $standId;
        $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) SELECT ?, id, 'approved' FROM categories WHERE is_active = 1 ORDER BY id LIMIT 1")->execute([$standId]);
        $pdo->prepare("INSERT INTO operator_permissions (stand_id, role, email_encrypted, email_lookup_hash, email_verified_at, verification_source, is_active) VALUES (?, 'owner', ?, ?, NOW(), 'admin', 1)")
            ->execute([$standId, Crypto::encrypt('qa-' . $suffix . '@example.invalid'), $hash]);
    }

    $repository = new StandRepository();
    $other = $repository->otherPublishedLocations($ids[0]);
    assert_true(count($other) === 1 && $other[0]['slug'] === 'qa-hofladen-' . $suffix, 'Locations with the same verified owner were not linked.');

    $keywordResults = $repository->search(null, null, 20, null, null, 'Räucherfisch', 'market');
    $keywordMatch = current(array_filter($keywordResults, static fn (array $stand): bool => (int) $stand['id'] === $ids[0]));
    assert_true(is_array($keywordMatch), 'Keyword and sale-type filtering did not find the matching location.');

    $wrongTypeResults = $repository->search(null, null, 20, null, null, 'Räucherfisch', 'stand');
    assert_true(!array_filter($wrongTypeResults, static fn (array $stand): bool => (int) $stand['id'] === $ids[0]), 'Sale-type filtering returned a location of another type.');

    echo "PASS Verifizierter Betreiber verbindet mehrere Verkaufsstellen\n";
    echo "PASS Anbieter- und Produktsuche findet den passenden Einzelstandort\n";
    echo "PASS Standorttypfilter trennt die Suchergebnisse\n";
} finally {
    foreach ($ids as $id) $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$id]);
}
