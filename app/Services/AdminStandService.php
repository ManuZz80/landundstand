<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Crypto;
use App\Support\Database;
use PDO;

final class AdminStandService
{
    public function update(int $standId, array $input, int $adminId): void
    {
        $data = $this->validated($input);
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $standStmt = $pdo->prepare('SELECT * FROM stands WHERE id = ? FOR UPDATE');
            $standStmt->execute([$standId]);
            $stand = $standStmt->fetch();
            if (!$stand) throw new \DomainException('Der Stand wurde nicht gefunden.');

            if ($data['sale_type'] === 'mobile' || ($data['sale_type'] === 'market' && $stand['sale_type'] !== 'market')) {
                $routeStmt = $pdo->prepare('SELECT COUNT(*) FROM mobile_route_stops WHERE stand_id = ? AND is_active = 1');
                $routeStmt->execute([$standId]);
                if ((int) $routeStmt->fetchColumn() === 0) {
                    throw new \DomainException($data['sale_type'] === 'market'
                        ? 'Ein Markthändler benötigt mindestens einen gespeicherten Marktstandort. Bitte die Verkaufsorte über die Standmeldung erfassen.'
                        : 'Ein Verkaufswagen benötigt mindestens einen gespeicherten Halt. Bitte den Halteplan über die Standmeldung erfassen.');
                }
            }

            $providerStmt = $pdo->prepare('SELECT slug FROM provider_types WHERE id = ? AND is_active = 1');
            $providerStmt->execute([$data['provider_type_id']]);
            $providerSlug = $providerStmt->fetchColumn();
            if (!is_string($providerSlug)) throw new \DomainException('Bitte eine gültige Anbieterart auswählen.');
            if (in_array($data['sale_type'], ['farm_shop', 'machine'], true) && !in_array($providerSlug, ['commercial', 'agricultural'], true)) throw new \DomainException(sale_type_label($data['sale_type']) . ' steht für gewerbliche Anbieter und landwirtschaftliche Betriebe zur Auswahl.');

            $categoryPlaceholders = implode(',', array_fill(0, count($data['categories']), '?'));
            $categoryStmt = $pdo->prepare("SELECT id, slug, name FROM categories WHERE id IN ({$categoryPlaceholders}) AND is_active = 1 ORDER BY sort_order, name");
            $categoryStmt->execute($data['categories']);
            $selectedCategories = $categoryStmt->fetchAll();
            if (count($selectedCategories) !== count($data['categories'])) throw new \DomainException('Bitte mindestens eine gültige Kategorie auswählen.');

            $currentStmt = $pdo->prepare('SELECT sc.* FROM stand_categories sc WHERE sc.stand_id = ?');
            $currentStmt->execute([$standId]);
            $currentCategories = [];
            foreach ($currentStmt->fetchAll() as $row) $currentCategories[(int) $row['category_id']] = $row;

            $pdo->prepare('DELETE FROM stand_categories WHERE stand_id = ?')->execute([$standId]);
            $insertCategory = $pdo->prepare('INSERT INTO stand_categories (stand_id, category_id, publication_status, reviewed_at, reviewed_by, internal_decision) VALUES (?, ?, ?, ?, ?, ?)');
            $approvedNames = [];
            $eggSelected = false;
            $eggApproved = false;
            foreach ($selectedCategories as $category) {
                $categoryId = (int) $category['id'];
                $previous = $currentCategories[$categoryId] ?? null;
                if ($category['slug'] === 'eier') {
                    $eggSelected = true;
                    $status = $previous['publication_status'] ?? 'blocked_confirmation';
                    $reviewedAt = $previous['reviewed_at'] ?? null;
                    $reviewedBy = $previous['reviewed_by'] ?? null;
                    $decision = $previous['internal_decision'] ?? 'Im Backend ergänzt; Betreiberbestätigung erforderlich.';
                    $eggApproved = $status === 'approved';
                } else {
                    $status = 'approved';
                    $reviewedAt = date('Y-m-d H:i:s');
                    $reviewedBy = $adminId;
                    $decision = 'Im Backend gespeichert.';
                }
                $insertCategory->execute([$standId, $categoryId, $status, $reviewedAt, $reviewedBy, $decision]);
                if ($status === 'approved') $approvedNames[] = $category['name'];
            }

            if (StandNameService::mentionsEggs($data['name']) && !$eggApproved) {
                throw new \DomainException('Ein Standname mit Eierangabe darf erst nach Freigabe der Eierkategorie veröffentlicht werden.');
            }

            $autoName = StandNameService::generate($approvedNames, $data['locality']);
            $eggReviewRequired = !$eggApproved && ($eggSelected || StandNameService::mentionsEggs($data['exact_offer'] . ' ' . $data['description']));
            [$publicLatitude, $publicLongitude] = LocationService::publicCoordinates($data['latitude'], $data['longitude'], $data['public_marker_precision']);
            $streetPublic = in_array($data['public_address_level'], ['street', 'full'], true) ? $data['street'] : null;
            $housePublic = $data['public_address_level'] === 'full' ? $data['house_number'] : null;
            $fingerprint = LocationService::addressFingerprint($data['street'], $data['house_number'], $data['postal_code'], $data['locality']);
            $locationChanged = (float) $stand['latitude'] !== $data['latitude'] || (float) $stand['longitude'] !== $data['longitude'] || (string) $stand['coordinates_address_fingerprint'] !== $fingerprint;

            $update = $pdo->prepare("UPDATE stands SET name = ?, auto_name = ?, custom_name = ?, name_source = 'custom', exact_offer = ?, description = ?, locality = ?, postal_code = ?, street_private_encrypted = ?, house_number_private_encrypted = ?, street_public = ?, house_number_public = ?, location_description = ?, no_official_address = ?, latitude = ?, longitude = ?, coordinates_source = 'map', coordinates_confirmed_at = NOW(), coordinates_address_fingerprint = ?, public_latitude = ?, public_longitude = ?, public_address_level = ?, public_marker_precision = ?, sale_type = ?, provider_type_id = ?, self_service = ?, trust_box = ?, availability_text = ?, egg_content_review_required = ?, verification_status = ?, verified_at = ? WHERE id = ?");
            $verificationStatus = $locationChanged && $stand['verification_status'] === 'verified' ? 'resubmission_requested' : $stand['verification_status'];
            $verifiedAt = $locationChanged && $stand['verification_status'] === 'verified' ? null : $stand['verified_at'];
            $update->execute([
                $data['name'], $autoName, $data['name'], $data['exact_offer'] ?: null, $data['description'] ?: null,
                $data['locality'], $data['postal_code'], $data['street'] !== '' ? Crypto::encrypt($data['street']) : null,
                $data['house_number'] !== '' ? Crypto::encrypt($data['house_number']) : null, $streetPublic, $housePublic,
                $data['location_description'] ?: null, $data['no_official_address'], $data['latitude'], $data['longitude'], $fingerprint,
                $publicLatitude, $publicLongitude, $data['public_address_level'], $data['public_marker_precision'], $data['sale_type'],
                $data['provider_type_id'], $data['self_service'], $data['trust_box'], $data['availability'] ?: null,
                $eggReviewRequired ? 1 : 0, $verificationStatus, $verifiedAt, $standId,
            ]);

            $operatorStmt = $pdo->prepare('SELECT id, email_encrypted, reporter_email_encrypted FROM stand_operators WHERE stand_id = ? ORDER BY id LIMIT 1 FOR UPDATE');
            $operatorStmt->execute([$standId]);
            $operatorRow = $operatorStmt->fetch() ?: null;
            $operatorId = $operatorRow['id'] ?? null;
            $previousOperatorEmail = $operatorRow ? OperatorAccessService::normalizeEmail(Crypto::decrypt($operatorRow['email_encrypted'] ?? null)) : '';
            $operatorEmailChanged = $previousOperatorEmail !== $data['operator_email'];
            $operatorValues = [
                $data['operator_name'] ?: null,
                $data['operator_email'] !== '' ? Crypto::encrypt($data['operator_email']) : null,
                $data['operator_phone'] !== '' ? Crypto::encrypt($data['operator_phone']) : null,
                $data['operator_address'] !== '' ? Crypto::encrypt($data['operator_address']) : null,
                $data['website_url'] ?: null,
                $data['social_url'] ?: null,
            ];
            if ($operatorId) {
                $pdo->prepare('UPDATE stand_operators SET operator_name = ?, email_encrypted = ?, phone_encrypted = ?, postal_address_encrypted = ?, website_url = ?, social_url = ? WHERE id = ?')
                    ->execute([...$operatorValues, $operatorId]);
            } else {
                $pdo->prepare("INSERT INTO stand_operators (stand_id, operator_name, email_encrypted, phone_encrypted, postal_address_encrypted, website_url, social_url, consent_status) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')")
                    ->execute([$standId, ...$operatorValues]);
            }

            if ($stand['submission_kind'] === 'self' && $operatorEmailChanged) {
                $permissionStmt = $pdo->prepare("SELECT email_verified_at FROM operator_permissions WHERE stand_id = ? AND role = 'owner' LIMIT 1 FOR UPDATE");
                $permissionStmt->execute([$standId]);
                $emailVerifiedAt = $permissionStmt->fetchColumn();
                if ($emailVerifiedAt === false || $emailVerifiedAt === null) {
                    if ($data['operator_email'] === '') throw new \DomainException('Bei einer unbestätigten Eigenmeldung darf die Betreiber-E-Mail-Adresse nicht leer sein.');
                    $encryptedEmail = Crypto::encrypt($data['operator_email']);
                    $pdo->prepare('UPDATE stand_operators SET reporter_email_encrypted = ? WHERE stand_id = ?')->execute([$encryptedEmail, $standId]);
                    $pdo->prepare("UPDATE operator_permissions SET email_encrypted = ?, email_lookup_hash = ?, email_verified_at = NULL, verification_source = 'registration', is_active = 1 WHERE stand_id = ? AND role = 'owner'")
                        ->execute([$encryptedEmail, OperatorAccessService::emailHash($data['operator_email']), $standId]);
                    $pdo->prepare('UPDATE operator_confirmations SET expires_at = NOW() WHERE stand_id = ? AND confirmed_at IS NULL')->execute([$standId]);
                    $pdo->prepare('DELETE FROM operator_confirmation_lifecycles WHERE stand_id = ?')->execute([$standId]);
                    $pdo->prepare("INSERT INTO audit_log (event_type, actor_type, actor_id, subject_type, subject_id) VALUES ('pending_operator_email_corrected', 'admin', ?, 'stand', ?)")
                        ->execute([$adminId, $standId]);
                }
            }

            $pdo->prepare("UPDATE stand_photos SET alt_text = ? WHERE stand_id = ?")->execute(['Foto von ' . $data['name'], $standId]);
            StandSlugService::refresh($standId);
            $pdo->prepare("INSERT INTO audit_log (event_type, actor_type, actor_id, subject_type, subject_id, metadata_json) VALUES ('stand_details_updated', 'admin', ?, 'stand', ?, JSON_OBJECT('location_changed', ?))")
                ->execute([$adminId, $standId, $locationChanged ? 1 : 0]);
            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    private function validated(array $input): array
    {
        $data = [
            'name' => trim((string) ($input['name'] ?? '')),
            'exact_offer' => trim((string) ($input['exact_offer'] ?? '')),
            'description' => trim((string) ($input['description'] ?? '')),
            'street' => trim((string) ($input['street'] ?? '')),
            'house_number' => trim((string) ($input['house_number'] ?? '')),
            'postal_code' => trim((string) ($input['postal_code'] ?? '')),
            'locality' => trim((string) ($input['locality'] ?? '')),
            'location_description' => trim((string) ($input['location_description'] ?? '')),
            'no_official_address' => isset($input['no_official_address']) ? 1 : 0,
            'latitude' => filter_var($input['latitude'] ?? null, FILTER_VALIDATE_FLOAT),
            'longitude' => filter_var($input['longitude'] ?? null, FILTER_VALIDATE_FLOAT),
            'public_address_level' => (string) ($input['public_address_level'] ?? ''),
            'public_marker_precision' => (string) ($input['public_marker_precision'] ?? ''),
            'provider_type_id' => (int) ($input['provider_type_id'] ?? 0),
            'sale_type' => (string) ($input['sale_type'] ?? ''),
            'self_service' => isset($input['self_service']) ? 1 : 0,
            'trust_box' => isset($input['trust_box']) ? 1 : 0,
            'availability' => trim((string) ($input['availability'] ?? '')),
            'categories' => array_values(array_unique(array_map('intval', (array) ($input['categories'] ?? [])))),
            'operator_name' => trim((string) ($input['operator_name'] ?? '')),
            'operator_email' => mb_strtolower(trim((string) ($input['operator_email'] ?? ''))),
            'operator_phone' => trim((string) ($input['operator_phone'] ?? '')),
            'operator_address' => trim((string) ($input['operator_address'] ?? '')),
            'website_url' => trim((string) ($input['website_url'] ?? '')),
            'social_url' => trim((string) ($input['social_url'] ?? '')),
        ];
        if ($data['no_official_address']) {
            $data['street'] = '';
            $data['house_number'] = '';
            $data['public_address_level'] = 'locality_only';
        }
        if (mb_strlen($data['name']) < 3 || mb_strlen($data['name']) > 190) throw new \DomainException('Der Standname muss 3 bis 190 Zeichen lang sein.');
        if (mb_strlen($data['exact_offer']) > 1000 || mb_strlen($data['description']) > 3000 || mb_strlen($data['availability']) > 500) throw new \DomainException('Angebot, Beschreibung oder Verfügbarkeit ist zu lang.');
        if (mb_strlen($data['street']) > 190 || mb_strlen($data['house_number']) > 40) throw new \DomainException('Straße oder Hausnummer ist zu lang.');
        if (!$data['no_official_address'] && ($data['street'] === '' || $data['house_number'] === '')) throw new \DomainException('Bitte Straße und Hausnummer angeben oder „Keine offizielle Straßenadresse“ wählen.');
        if (!preg_match('/^\d{5}$/', $data['postal_code']) || $data['locality'] === '' || mb_strlen($data['locality']) > 160) throw new \DomainException('Bitte eine gültige Postleitzahl und einen Ort eingeben.');
        if (mb_strlen($data['location_description']) > 500 || ($data['no_official_address'] && mb_strlen($data['location_description']) < 5)) throw new \DomainException('Bitte eine gültige Standortbeschreibung eingeben.');
        if ($data['latitude'] === false || $data['longitude'] === false || !LocationService::inBrandenburgBounds((float) $data['latitude'], (float) $data['longitude'])) throw new \DomainException('Bitte gültige Koordinaten innerhalb Brandenburgs eingeben.');
        $data['latitude'] = (float) $data['latitude'];
        $data['longitude'] = (float) $data['longitude'];
        if (!in_array($data['public_address_level'], ['locality_only', 'street', 'full'], true) || !in_array($data['public_marker_precision'], ['exact', 'approximate'], true)) throw new \DomainException('Die öffentliche Standortfreigabe ist ungültig.');
        if (!array_key_exists($data['sale_type'], sale_type_options())) throw new \DomainException('Bitte eine gültige Verkaufsstellenart auswählen.');
        if ($data['categories'] === []) throw new \DomainException('Bitte mindestens eine Kategorie auswählen.');
        if (mb_strlen($data['operator_name']) > 190 || mb_strlen($data['operator_address']) > 1000) throw new \DomainException('Betreibername oder Anschrift ist zu lang.');
        if ($data['operator_email'] !== '' && !filter_var($data['operator_email'], FILTER_VALIDATE_EMAIL)) throw new \DomainException('Die Betreiber-E-Mail-Adresse ist ungültig.');
        if ($data['operator_phone'] !== '' && !$this->validPhone($data['operator_phone'])) throw new \DomainException('Die Telefonnummer des Betreibers ist ungültig.');
        foreach (['website_url', 'social_url'] as $field) {
            if (mb_strlen($data[$field]) > 500 || ($data[$field] !== '' && (!filter_var($data[$field], FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $data[$field])))) throw new \DomainException('Bitte vollständige Webadressen inklusive https:// eingeben.');
        }
        return $data;
    }

    private function validPhone(string $phone): bool
    {
        return mb_strlen($phone) <= 80
            && preg_match('/^[0-9+()\/.\s-]+$/u', $phone) === 1
            && preg_match_all('/\d/', $phone) >= 6;
    }
}
