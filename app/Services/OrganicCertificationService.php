<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Database;
use PDO;

final class OrganicCertificationService
{
    public const STATEMENT_VERSION = 'organic-self-declaration-v1';
    public const STATEMENT_TEXT = 'Ich bestätige, dass meine Angaben zur Bio-Zertifizierung korrekt und aktuell sind und ich zur entsprechenden Kennzeichnung der angegebenen Produkte berechtigt bin. Für die Richtigkeit und rechtliche Zulässigkeit meiner Angaben bin ich selbst verantwortlich.';
    private const ELIGIBLE_PROVIDER_SLUGS = ['commercial', 'agricultural'];

    public function __construct(private readonly ?PDO $pdo = null)
    {
    }

    public static function providerIsEligible(string $providerSlug): bool
    {
        return in_array($providerSlug, self::ELIGIBLE_PROVIDER_SLUGS, true);
    }

    public function current(int $standId): array
    {
        $stmt = $this->connection()->prepare('SELECT * FROM organic_certifications WHERE stand_id = ? LIMIT 1');
        $stmt->execute([$standId]);
        $row = $stmt->fetch() ?: [];
        return $row + [
            'stand_id' => $standId,
            'is_declared' => 0,
            'certified_company' => '',
            'control_body_code' => '',
            'control_body' => '',
            'certificate_number' => '',
            'valid_until' => null,
            'certificate_url' => '',
            'certified_products' => '',
            'admin_blocked' => 0,
            'admin_blocked_at' => null,
            'admin_block_reason' => '',
            'confirmed_at' => null,
        ];
    }

    public function publicForStand(int $standId): ?array
    {
        $stmt = $this->connection()->prepare(
            'SELECT certified_company, control_body_code, control_body, certificate_number, valid_until, certificate_url, certified_products '
            . 'FROM organic_certifications WHERE stand_id = ? AND is_declared = 1 AND admin_blocked = 0 '
            . 'AND (valid_until IS NULL OR valid_until >= CURRENT_DATE) LIMIT 1'
        );
        $stmt->execute([$standId]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function save(int $standId, string $providerSlug, array $input, string $operatorEmailLookupHash): void
    {
        if (!self::providerIsEligible($providerSlug)) {
            throw new \DomainException('Bio-Angaben stehen nur gewerblichen und landwirtschaftlichen Anbietern zur Verfügung.');
        }
        if (!preg_match('/^[a-f0-9]{64}$/', $operatorEmailLookupHash)) {
            throw new \DomainException('Der Betreiberzugang konnte nicht zugeordnet werden.');
        }

        $declared = isset($input['organic_declared']);
        $values = $this->validate($input, $declared);
        $pdo = $this->connection();
        $pdo->beginTransaction();
        try {
            $permission = $pdo->prepare(
                "SELECT p.id FROM operator_permissions p JOIN stands s ON s.id = p.stand_id WHERE p.stand_id = ? AND p.email_lookup_hash = ? "
                . "AND p.email_verified_at IS NOT NULL AND p.is_active = 1 AND s.status = 'published' "
                . "AND (p.role = 'owner' OR EXISTS (SELECT 1 FROM operator_permissions owner_permission WHERE owner_permission.stand_id = p.stand_id AND owner_permission.role = 'owner' AND owner_permission.email_verified_at IS NOT NULL AND owner_permission.is_active = 1)) LIMIT 1 FOR UPDATE"
            );
            $permission->execute([$standId, $operatorEmailLookupHash]);
            $permissionId = (int) $permission->fetchColumn();
            if ($permissionId < 1) throw new \DomainException('Du bist nicht berechtigt, die Bio-Angaben dieses Standes zu ändern.');

            $lock = $pdo->prepare('SELECT stand_id FROM organic_certifications WHERE stand_id = ? FOR UPDATE');
            $lock->execute([$standId]);
            $exists = (bool) $lock->fetchColumn();
            if ($exists) {
                $update = $pdo->prepare(
                    'UPDATE organic_certifications SET is_declared = ?, certified_company = ?, control_body_code = ?, control_body = ?, certificate_number = ?, valid_until = ?, certificate_url = ?, certified_products = ?, confirmed_at = ?, confirmed_by_permission_id = ? WHERE stand_id = ?'
                );
                $update->execute([
                    $declared ? 1 : 0,
                    $declared ? $values['certified_company'] : null,
                    $declared ? $values['control_body_code'] : null,
                    $declared ? $values['control_body'] : null,
                    $declared ? $values['certificate_number'] : null,
                    $declared ? $values['valid_until'] : null,
                    $declared ? $values['certificate_url'] : null,
                    $declared ? $values['certified_products'] : null,
                    $declared ? date('Y-m-d H:i:s') : null,
                    $declared ? $permissionId : null,
                    $standId,
                ]);
            } else {
                $insert = $pdo->prepare(
                    'INSERT INTO organic_certifications (stand_id, is_declared, certified_company, control_body_code, control_body, certificate_number, valid_until, certificate_url, certified_products, confirmed_at, confirmed_by_permission_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $insert->execute([
                    $standId,
                    $declared ? 1 : 0,
                    $declared ? $values['certified_company'] : null,
                    $declared ? $values['control_body_code'] : null,
                    $declared ? $values['control_body'] : null,
                    $declared ? $values['certificate_number'] : null,
                    $declared ? $values['valid_until'] : null,
                    $declared ? $values['certificate_url'] : null,
                    $declared ? $values['certified_products'] : null,
                    $declared ? date('Y-m-d H:i:s') : null,
                    $declared ? $permissionId : null,
                ]);
            }

            if ($declared) {
                $snapshot = json_encode($values, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $confirmation = $pdo->prepare('INSERT INTO organic_certification_confirmations (stand_id, operator_permission_id, operator_email_lookup_hash, statement_version, statement_text, declaration_snapshot, confirmed_at) VALUES (?, ?, ?, ?, ?, ?, NOW())');
                $confirmation->execute([$standId, $permissionId, $operatorEmailLookupHash, self::STATEMENT_VERSION, self::STATEMENT_TEXT, $snapshot]);
            }
            $history = $pdo->prepare('INSERT INTO organic_certification_history (stand_id, action, actor_type, actor_id) VALUES (?, ?, \'operator\', ?)');
            $history->execute([$standId, $declared ? 'operator_saved' : 'operator_disabled', $permissionId]);
            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public function setAdminBlocked(int $standId, bool $blocked, int $adminId, string $reason): void
    {
        $reason = trim($reason);
        if ($adminId < 1 || mb_strlen($reason) < 5 || mb_strlen($reason) > 500) {
            throw new \DomainException('Bitte eine nachvollziehbare Begründung mit mindestens fünf Zeichen angeben.');
        }
        $pdo = $this->connection();
        $pdo->beginTransaction();
        try {
            $lock = $pdo->prepare('SELECT stand_id FROM organic_certifications WHERE stand_id = ? FOR UPDATE');
            $lock->execute([$standId]);
            if (!$lock->fetchColumn()) throw new \DomainException('Für diesen Stand sind keine Bio-Angaben hinterlegt.');
            $update = $pdo->prepare('UPDATE organic_certifications SET admin_blocked = ?, admin_blocked_at = ?, admin_blocked_by = ?, admin_block_reason = ? WHERE stand_id = ?');
            $update->execute([$blocked ? 1 : 0, $blocked ? date('Y-m-d H:i:s') : null, $adminId, $reason, $standId]);
            $history = $pdo->prepare('INSERT INTO organic_certification_history (stand_id, action, actor_type, actor_id, reason) VALUES (?, ?, \'admin\', ?, ?)');
            $history->execute([$standId, $blocked ? 'admin_blocked' : 'admin_unblocked', $adminId, $reason]);
            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public function confirmations(int $standId): array
    {
        $stmt = $this->connection()->prepare('SELECT statement_version, confirmed_at, operator_permission_id FROM organic_certification_confirmations WHERE stand_id = ? ORDER BY id DESC');
        $stmt->execute([$standId]);
        return $stmt->fetchAll();
    }

    public function history(int $standId): array
    {
        $stmt = $this->connection()->prepare("SELECT h.*, a.display_name AS admin_name, a.email AS admin_email FROM organic_certification_history h LEFT JOIN administrators a ON a.id = h.actor_id AND h.actor_type = 'admin' WHERE h.stand_id = ? ORDER BY h.id DESC");
        $stmt->execute([$standId]);
        return $stmt->fetchAll();
    }

    private function validate(array $input, bool $declared): array
    {
        $values = [
            'certified_company' => trim((string) ($input['certified_company'] ?? '')),
            'control_body_code' => strtoupper(trim((string) ($input['control_body_code'] ?? ''))),
            'control_body' => trim((string) ($input['control_body'] ?? '')),
            'certificate_number' => trim((string) ($input['certificate_number'] ?? '')),
            'valid_until' => trim((string) ($input['valid_until'] ?? '')),
            'certificate_url' => trim((string) ($input['certificate_url'] ?? '')),
            'certified_products' => trim((string) ($input['certified_products'] ?? '')),
        ];
        if (!$declared) return array_map(static fn (string $value): ?string => $value === '' ? null : $value, $values);
        if (($input['organic_statement_confirmed'] ?? '') !== '1') throw new \DomainException('Bitte bestätige die Erklärung zur Bio-Kennzeichnung.');
        if ($values['certified_company'] === '' || mb_strlen($values['certified_company']) > 190) throw new \DomainException('Bitte gib das zertifizierte Unternehmen vollständig an.');
        if (!preg_match('/^[A-Z0-9ÄÖÜ][A-Z0-9ÄÖÜ .\/-]{2,49}$/u', $values['control_body_code'])) throw new \DomainException('Bitte gib einen gültigen Kontrollstellencode an.');
        if ($values['certified_products'] === '' || mb_strlen($values['certified_products']) > 3000) throw new \DomainException('Bitte gib die zertifizierten Produkte oder Produktgruppen an.');
        foreach (['control_body' => 190, 'certificate_number' => 190] as $field => $limit) {
            if (mb_strlen($values[$field]) > $limit) throw new \DomainException('Mindestens eine Bio-Angabe ist zu lang.');
        }
        if ($values['valid_until'] !== '') {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $values['valid_until']);
            if (!$date || $date->format('Y-m-d') !== $values['valid_until']) throw new \DomainException('Bitte gib ein gültiges Ablaufdatum an.');
        }
        if ($values['certificate_url'] !== '') {
            $scheme = strtolower((string) parse_url($values['certificate_url'], PHP_URL_SCHEME));
            if (mb_strlen($values['certificate_url']) > 1000 || !filter_var($values['certificate_url'], FILTER_VALIDATE_URL) || !in_array($scheme, ['https', 'http'], true)) {
                throw new \DomainException('Bitte gib einen gültigen Link zum Zertifikatsnachweis an.');
            }
        }
        return array_map(static fn (string $value): ?string => $value === '' ? null : $value, $values);
    }

    private function connection(): PDO
    {
        return $this->pdo ?? Database::connection();
    }
}
