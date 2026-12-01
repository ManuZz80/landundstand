<?php
declare(strict_types=1);
namespace App\Services;

use App\Support\Database;

final class OperatorFeatureNoticeService
{
    public function pending(string $identity, string $feature): bool
    {
        $stmt = Database::connection()->prepare('SELECT COUNT(*) FROM operator_feature_notices WHERE email_lookup_hash = ? AND feature_key = ?');
        $stmt->execute([$identity, $feature]);
        return (int) $stmt->fetchColumn() === 0;
    }

    public function acknowledge(string $identity, string $feature): void
    {
        Database::connection()->prepare('INSERT IGNORE INTO operator_feature_notices (email_lookup_hash, feature_key) VALUES (?, ?)')->execute([$identity, $feature]);
    }
}
