<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\CommercialCategoryPolicy;
use App\Support\Crypto;
use App\Support\Database;
use PDO;

final class OperatorStandProfileService
{
    public function privateDetails(int $standId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT s.custom_name, s.street_private_encrypted, s.house_number_private_encrypted, s.postal_code, s.locality, '
            . 's.location_description, s.no_official_address, s.latitude, s.longitude, s.public_address_level, s.public_marker_precision, '
            . 'o.operator_name, o.postal_address_encrypted, o.reporter_first_name_encrypted, o.reporter_last_name_encrypted '
            . 'FROM stands s LEFT JOIN stand_operators o ON o.stand_id = s.id WHERE s.id = ? LIMIT 1'
        );
        $stmt->execute([$standId]);
        $details = $stmt->fetch() ?: [];
        return $details + [
            'street_private' => Crypto::decrypt($details['street_private_encrypted'] ?? null),
            'house_number_private' => Crypto::decrypt($details['house_number_private_encrypted'] ?? null),
            'operator_address' => Crypto::decrypt($details['postal_address_encrypted'] ?? null),
            'reporter_first_name' => Crypto::decrypt($details['reporter_first_name_encrypted'] ?? null),
            'reporter_last_name' => Crypto::decrypt($details['reporter_last_name_encrypted'] ?? null),
        ];
    }

    public function categories(int $standId, string $providerSlug): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT c.id, c.slug, c.name, c.icon, sc.publication_status '
            . 'FROM categories c '
            . 'LEFT JOIN stand_categories sc ON sc.category_id = c.id AND sc.stand_id = ? '
            . 'WHERE c.is_active = 1 ORDER BY c.sort_order, c.name'
        );
        $stmt->execute([$standId]);

        return array_values(array_filter(array_map(static function (array $category): array {
            $category['selected'] = $category['publication_status'] !== null;
            return $category;
        }, $stmt->fetchAll()), static fn (array $category): bool => $providerSlug !== 'private'
            || !in_array($category['slug'], CommercialCategoryPolicy::SLUGS, true)));
    }

    public function update(int $standId, string $providerSlug, array $input): void
    {
        $description = trim((string) ($input['description'] ?? ''));
        $offer = trim((string) ($input['exact_offer'] ?? ''));
        $availability = trim((string) ($input['availability_text'] ?? ''));
        if (mb_strlen($description) > 3000 || mb_strlen($offer) > 1000 || mb_strlen($availability) > 500) {
            throw new \DomainException('Die Angaben sind zu lang.');
        }

        $categoryIds = array_values(array_unique(array_filter(
            array_map('intval', (array) ($input['categories'] ?? [])),
            static fn (int $id): bool => $id > 0
        )));
        if ($categoryIds === []) throw new \DomainException('Bitte wähle mindestens eine Produktkategorie aus.');

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $standLock = $pdo->prepare('SELECT id FROM stands WHERE id = ? FOR UPDATE');
            $standLock->execute([$standId]);
            if (!$standLock->fetchColumn()) throw new \DomainException('Die Verkaufsstelle wurde nicht gefunden.');

            $placeholders = implode(',', array_fill(0, count($categoryIds), '?'));
            $categoryStmt = $pdo->prepare("SELECT id, slug FROM categories WHERE is_active = 1 AND id IN ({$placeholders})");
            $categoryStmt->execute($categoryIds);
            $categoryRows = $categoryStmt->fetchAll();
            if (count($categoryRows) !== count($categoryIds)) throw new \DomainException('Mindestens eine Produktkategorie ist nicht mehr verfügbar.');
            if ($providerSlug === 'private') {
                foreach ($categoryRows as $category) {
                    if (in_array($category['slug'], CommercialCategoryPolicy::SLUGS, true)) {
                        throw new \DomainException('Diese zusätzlichen Produktkategorien stehen nur für gewerbliche Angebote zur Auswahl.');
                    }
                }
            }

            $currentStmt = $pdo->prepare('SELECT sc.category_id, sc.publication_status FROM stand_categories sc WHERE sc.stand_id = ?');
            $currentStmt->execute([$standId]);
            $currentStatuses = [];
            foreach ($currentStmt->fetchAll() as $row) $currentStatuses[(int) $row['category_id']] = (string) $row['publication_status'];

            $pdo->prepare('DELETE FROM stand_categories WHERE stand_id = ?')->execute([$standId]);
            $insert = $pdo->prepare('INSERT INTO stand_categories (stand_id, category_id, publication_status) VALUES (?, ?, ?)');
            $hasApprovedCategory = false;
            $eggReviewRequired = false;
            foreach ($categoryRows as $category) {
                $categoryId = (int) $category['id'];
                $status = $currentStatuses[$categoryId] ?? ($category['slug'] === 'eier' ? 'blocked_confirmation' : 'approved');
                if ($category['slug'] === 'eier' && !isset($currentStatuses[$categoryId]) && isset($input['egg_rules_confirmed'])) {
                    $operatorStmt = $pdo->prepare('SELECT id FROM stand_operators WHERE stand_id = ? ORDER BY id LIMIT 1');
                    $operatorStmt->execute([$standId]);
                    $operatorId = (int) $operatorStmt->fetchColumn();
                    if (!$operatorId) throw new \DomainException('Die Betreiberbestätigung konnte nicht zugeordnet werden.');
                    EggPublicationService::recordConfirmation($standId, $operatorId, 'operator');
                    $status = 'pending_review';
                }
                $insert->execute([$standId, $categoryId, $status]);
                if ($category['slug'] === 'eier' && $status !== 'approved') $eggReviewRequired = true;
                if ($status === 'approved') $hasApprovedCategory = true;
            }
            if (!$hasApprovedCategory) {
                throw new \DomainException('Mindestens eine bereits freigegebene Produktkategorie muss erhalten bleiben, bis ein neues Eierangebot geprüft wurde.');
            }

            $pdo->prepare('UPDATE stands SET description = ?, exact_offer = ?, availability_text = ?, self_service = ?, trust_box = ?, egg_content_review_required = ?, last_confirmed_at = NOW() WHERE id = ?')->execute([
                $description ?: null,
                $offer ?: null,
                $availability ?: null,
                isset($input['self_service']) ? 1 : 0,
                isset($input['trust_box']) ? 1 : 0,
                $eggReviewRequired ? 1 : 0,
                $standId,
            ]);
            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }

        StandNameService::refresh($standId);
    }
}
