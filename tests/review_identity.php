<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\ReviewIdentityService;
use App\Services\ReviewModerationOverview;
use App\Services\StandReviewService;
use App\Support\Crypto;
use App\Support\Database;

$pdo = Database::connection();
$pdo->beginTransaction();
try {
    $suffix = bin2hex(random_bytes(5));
    $pdo->prepare("INSERT INTO stands (public_id,slug,name,locality,latitude,longitude,status,submission_kind) VALUES (?,?,'QA Identitätsvergleich','Dahme',51.87,13.43,'published','self')")
        ->execute([strtoupper(bin2hex(random_bytes(13))), 'qa-review-identity-' . $suffix]);
    $standId = (int) $pdo->lastInsertId();
    $identity = new ReviewIdentityService();
    $email = $identity->email('review-' . $suffix . '@example.invalid');
    $ip = '192.0.2.91';
    $ipHash = $identity->hash($ip);
    $browserHash = $identity->hash(str_repeat('b', 64));
    $insert = $pdo->prepare("INSERT INTO stand_reviews (stand_id,rating,comment,status,reviewer_email_encrypted,reviewer_email_lookup_hash,email_confirmed_at,submitter_ip_encrypted,submitter_ip_hash,submitter_identifier_hash,identity_expires_at,submitted_at) VALUES (?,5,?,'pending',?,?,NOW(),?,?,?,?,?)");
    $insert->execute([$standId, 'Erste nachvollziehbare Bewertung mit genügend Text.', $email['encrypted'], $email['hash'], Crypto::encrypt($ip), $ipHash, $browserHash, date('Y-m-d H:i:s', time()+3600), date('Y-m-d H:i:s', time()-120)]);
    $firstId = (int) $pdo->lastInsertId();
    $insert->execute([$standId, 'Zweite nachvollziehbare Bewertung mit genügend Text.', $email['encrypted'], $email['hash'], Crypto::encrypt($ip), $ipHash, $browserHash, date('Y-m-d H:i:s', time()+3600), date('Y-m-d H:i:s', time()-60)]);
    $secondId = (int) $pdo->lastInsertId();

    $overview = (new ReviewModerationOverview())->read();
    $second = null;
    foreach ($overview['pending'] as $row) if ((int) $row['id'] === $secondId) $second = $row;
    assert_true(is_array($second), 'Second review missing from moderation queue.');
    assert_true($second['reviewer_email'] === $email['normalized'] && $second['submitter_ip'] === $ip, 'Admin identity data was not decrypted for moderation.');
    assert_true((int) $second['email_matches'] === 1 && (int) $second['ip_matches_24h'] === 1 && (int) $second['identifier_matches_24h'] === 1, 'Matching email, IP, or browser identifier was not detected.');

    $pdo->prepare('UPDATE stand_reviews SET identity_expires_at=DATE_SUB(NOW(),INTERVAL 1 SECOND) WHERE id IN (?,?)')->execute([$firstId,$secondId]);
    assert_true($identity->purgeExpired() === 2, 'Expired technical review identities were not purged.');
    $row = $pdo->query('SELECT reviewer_email_encrypted,reviewer_email_lookup_hash,submitter_ip_encrypted,submitter_ip_hash,submitter_identifier_hash,identity_expires_at FROM stand_reviews WHERE id=' . $secondId)->fetch();
    assert_true($row['reviewer_email_encrypted'] !== null && $row['reviewer_email_lookup_hash'] !== null, 'Confirmed email identity was removed with temporary technical identifiers.');
    assert_true($row['submitter_ip_encrypted'] === null && $row['submitter_ip_hash'] === null && $row['submitter_identifier_hash'] === null && $row['identity_expires_at'] === null, 'Technical identity fields remained after expiry.');

    $pdo->prepare("INSERT INTO stand_reviews (stand_id,rating,comment,status,submitted_at,published_at) VALUES (?,4,'Früher eingegangen, später veröffentlicht.','approved',DATE_SUB(NOW(),INTERVAL 2 HOUR),NOW()),(?,5,'Später eingegangen, früher veröffentlicht.','approved',DATE_SUB(NOW(),INTERVAL 1 HOUR),DATE_SUB(NOW(),INTERVAL 30 MINUTE))")->execute([$standId,$standId]);
    $published = (new StandReviewService())->publishedForStand($standId);
    assert_true($published[0]['comment'] === 'Später eingegangen, früher veröffentlicht.', 'Published reviews are not ordered by submission time newest first.');
    echo "PASS Bewertungsidentität, 24-Stunden-Vergleich und automatische Löschung\n";
} finally {
    if ($pdo->inTransaction()) $pdo->rollBack();
}
