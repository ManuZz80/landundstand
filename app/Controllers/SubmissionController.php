<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\StandRepository;
use App\Services\UploadService;
use App\Services\Mailer;
use App\Services\EggPublicationService;
use App\Services\GeocodingService;
use App\Services\LocationService;
use App\Services\MobileRouteService;
use App\Services\OperatorAccessService;
use App\Services\CoOperatorService;
use App\Services\DuplicateSubmissionService;
use App\Services\PaymentMethodService;
use App\Services\StandNameService;
use App\Services\StandPhotoPolicy;
use App\Services\StandSlugService;
use App\Services\TurnstileService;
use App\Support\Crypto;
use App\Support\Csrf;
use App\Support\Config;
use App\Support\CommercialCategoryPolicy;
use App\Support\Database;
use App\Support\EmailConfirmation;
use App\Support\DiscoverySource;
use App\Support\View;

final class SubmissionController
{
    private const PRIVATE_UNAVAILABLE_SALE_TYPES = ['machine', 'farm_shop', 'mobile', 'market'];
    private const PROVIDER_RESTRICTED_SALE_TYPES = [
        'farm_shop' => ['commercial', 'agricultural'],
        'machine' => ['commercial', 'agricultural'],
    ];

    public function create(): void
    {
        $repository = new StandRepository();
        View::render('submission-form', ['categories' => $repository->categories(), 'providerTypes' => $repository->providerTypes(), 'errors' => [], 'old' => []], 'Verkaufsstand melden');
    }

    public function store(): void
    {
        $_SESSION['ux_submission_received'] = true;
        if (!Csrf::check($_POST['csrf_token'] ?? null)) {
            http_response_code(419);
            View::render('errors/message', ['message' => 'Das Formular ist abgelaufen. Bitte erneut öffnen.'], 'Formular abgelaufen');
            return;
        }
        if (!TurnstileService::verify((string) ($_POST['cf-turnstile-response'] ?? ''), 'stand_submission')) {
            http_response_code(422);
            $repository = new StandRepository();
            View::render('submission-form', ['categories' => $repository->categories(), 'providerTypes' => $repository->providerTypes(), 'errors' => ['turnstile' => 'Die Sicherheitsprüfung ist fehlgeschlagen. Bitte lade die Seite neu und versuche es noch einmal.'], 'old' => $_POST], 'Verkaufsstand melden');
            return;
        }
        $data = $this->validated($_POST);
        if ($data['errors']) {
            http_response_code(422);
            $repository = new StandRepository();
            View::render('submission-form', ['categories' => $repository->categories(), 'providerTypes' => $repository->providerTypes(), 'errors' => $data['errors'], 'old' => $_POST], 'Verkaufsstand melden');
            return;
        }

        $addressFingerprint = LocationService::addressFingerprint($data['street'], $data['house_number'], $data['postal_code'], $data['locality']);
        if ($data['ownership'] === 'own' && (new DuplicateSubmissionService())->findImmediateIdentical($data['email'], $addressFingerprint, $data) !== null) {
            $_SESSION['flash_success'] = 'Diese Standmeldung ist bereits eingegangen. Es wurde kein zweiter Eintrag angelegt. Falls die E-Mail-Bestätigung noch offen ist, verwende bitte die bereits zugesandte Nachricht oder warte auf die automatische Erinnerung.';
            $_SESSION['flash_submission_kind'] = 'duplicate_suppressed';
            header('Location: /stand-melden/erfolg', true, 303);
            return;
        }

        $photos = [];
        $weroQr = null;
        try {
            $photos = $this->processPhotos($_FILES['photos'] ?? null);
            if ($data['ownership'] === 'own' && $data['accepts_wero'] && isset($_FILES['wero_qr']) && ($_FILES['wero_qr']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $weroQr = (new UploadService())->process($_FILES['wero_qr']);
            }
        } catch (\InvalidArgumentException $exception) {
            foreach ($photos as $photo) @unlink(BASE_PATH . '/storage/uploads/' . $photo['file_name']);
            http_response_code(422);
            $repository = new StandRepository();
            View::render('submission-form', ['categories' => $repository->categories(), 'providerTypes' => $repository->providerTypes(), 'errors' => ['photos' => $exception->getMessage()], 'old' => $_POST], 'Verkaufsstand melden');
            return;
        }

        $pdo = Database::connection();
        $coOperatorInvitation = null;
        $duplicateCase = null;
        $pdo->beginTransaction();
        try {
            $status = $data['ownership'] === 'own' ? 'operator_confirmation_pending' : 'third_party_contact_required';
            $categoryRows = array_values(array_filter((new StandRepository())->categories(), static fn (array $category): bool => in_array((int) $category['id'], $data['categories'], true)));
            $approvedNames = array_column(array_filter($categoryRows, static fn (array $category): bool => $category['slug'] !== 'eier'), 'name');
            $autoName = StandNameService::generate($approvedNames, $data['locality']);
            $customSafe = $data['custom_name'] !== '' && !StandNameService::mentionsEggs($data['custom_name']);
            $displayName = $customSafe ? $data['custom_name'] : $autoName;
            [$publicLatitude, $publicLongitude] = LocationService::publicCoordinates($data['latitude'], $data['longitude'], $data['public_marker_precision']);
            $streetPublic = in_array($data['public_address_level'], ['street', 'full'], true) ? $data['street'] : null;
            $houseNumberPublic = $data['public_address_level'] === 'full' ? $data['house_number'] : null;
            $eggSelected = (bool) array_filter($categoryRows, static fn (array $category): bool => $category['slug'] === 'eier');
            $eggReviewRequired = $eggSelected || StandNameService::mentionsEggs($data['description'] . ' ' . $data['exact_offer']) || ($eggSelected && $photos !== []);
            $publicId = strtoupper(substr(bin2hex(random_bytes(16)), 0, 26));
            $slug = StandSlugService::unique($displayName, $data['postal_code']);
            $stmt = $pdo->prepare('INSERT INTO stands (public_id, slug, name, auto_name, custom_name, name_source, exact_offer, description, locality, postal_code, street_private_encrypted, house_number_private_encrypted, street_public, house_number_public, location_description, no_official_address, latitude, longitude, coordinates_source, coordinates_confirmed_at, coordinates_address_fingerprint, public_latitude, public_longitude, public_address_level, public_marker_precision, sale_type, provider_type_id, submission_kind, discovery_source, self_service, trust_box, accepts_paypal, paypal_me_url, accepts_wero, wero_qr_file_name, availability_text, egg_content_review_required, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$publicId, $slug, $displayName, $autoName, $data['custom_name'] ?: null, $customSafe ? 'custom' : 'automatic', $data['exact_offer'] ?: null, $data['description'] ?: null, $data['locality'], $data['postal_code'], $data['street'] !== '' ? Crypto::encrypt($data['street']) : null, $data['house_number'] !== '' ? Crypto::encrypt($data['house_number']) : null, $streetPublic ?: null, $houseNumberPublic ?: null, $data['location_description'] ?: null, $data['no_official_address'], $data['latitude'], $data['longitude'], $data['coordinates_source'], $addressFingerprint, $publicLatitude, $publicLongitude, $data['public_address_level'], $data['public_marker_precision'], $data['sale_type'], $data['provider_type_id'], $data['ownership'] === 'own' ? 'self' : 'third_party', $data['discovery_source'], $data['self_service'], $data['trust_box'], $data['accepts_paypal'], $data['paypal_me_url'], $data['accepts_wero'], $weroQr['file_name'] ?? null, $data['availability'] ?: null, $eggReviewRequired ? 1 : 0, $status]);
            $standId = (int) $pdo->lastInsertId();
            (new MobileRouteService())->insert($standId, $data['route_stops']);
            $categoryStmt = $pdo->prepare('INSERT INTO stand_categories (stand_id, category_id, publication_status) VALUES (?, ?, ?)');
            foreach ($categoryRows as $category) {
                $categoryStmt->execute([$standId, $category['id'], EggPublicationService::categoryStatus($category['slug'], $data['ownership'], $data['egg_rules_confirmed'])]);
            }
            $reporterName = trim($data['first_name'] . ' ' . $data['last_name']);
            $operator = $pdo->prepare('INSERT INTO stand_operators (stand_id, operator_name, email_encrypted, phone_encrypted, postal_address_encrypted, website_url, social_url, reporter_name_encrypted, reporter_first_name_encrypted, reporter_last_name_encrypted, reporter_email_encrypted, reporter_phone_encrypted, consent_status, consent_recorded_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $operator->execute([
                $standId,
                $data['operator_name'] ?: ($data['ownership'] === 'own' ? $reporterName : null),
                ($data['operator_email'] ?: ($data['ownership'] === 'own' ? $data['email'] : '')) ? Crypto::encrypt($data['operator_email'] ?: $data['email']) : null,
                ($data['ownership'] === 'own' ? $data['phone'] : $data['operator_phone']) ? Crypto::encrypt($data['ownership'] === 'own' ? $data['phone'] : $data['operator_phone']) : null,
                $data['operator_address'] ? Crypto::encrypt($data['operator_address']) : null,
                $data['website'] ?: null,
                $data['social_url'] ?: null,
                Crypto::encrypt($reporterName),
                Crypto::encrypt($data['first_name']),
                Crypto::encrypt($data['last_name']),
                Crypto::encrypt($data['email']),
                $data['phone'] ? Crypto::encrypt($data['phone']) : null,
                $data['ownership'] === 'own' ? 'pending' : 'contact_required',
                $data['ownership'] === 'own' ? date('Y-m-d H:i:s') : null,
            ]);
            $operatorId = (int) $pdo->lastInsertId();
            if ($data['ownership'] === 'own') {
                $permission = $pdo->prepare("INSERT INTO operator_permissions (stand_id, email_encrypted, email_lookup_hash, verification_source) VALUES (?, ?, ?, 'registration')");
                $permission->execute([$standId, Crypto::encrypt($data['email']), OperatorAccessService::emailHash($data['email'])]);
            }
            if ($eggSelected && $data['ownership'] === 'own' && $data['egg_rules_confirmed']) {
                EggPublicationService::recordConfirmation($standId, $operatorId);
            }
            foreach ($photos as $index => $photo) {
                $photoStmt = $pdo->prepare('INSERT INTO stand_photos (stand_id, file_name, mime_type, width, height, alt_text) VALUES (?, ?, ?, ?, ?, ?)');
                $photoStmt->execute([$standId, $photo['file_name'], $photo['mime_type'], $photo['width'], $photo['height'], 'Foto von ' . $displayName]);
            }
            $confirmationToken = null;
            if ($data['ownership'] === 'own') {
                $lifecycle = $pdo->prepare('INSERT INTO operator_confirmation_lifecycles (stand_id, reminder_due_at) VALUES (?, DATE_ADD(NOW(), INTERVAL 24 HOUR))');
                $lifecycle->execute([$standId]);
                $duplicates = new DuplicateSubmissionService();
                $existingStandId = $duplicates->findExisting($standId, $data['email'], $addressFingerprint, (bool) $data['no_official_address'], (float) $data['latitude'], (float) $data['longitude']);
                if ($existingStandId !== null) {
                    $duplicateCase = $duplicates->createCase($standId, $existingStandId);
                } else {
                    $confirmationToken = bin2hex(random_bytes(32));
                    $confirmation = $pdo->prepare('INSERT INTO operator_confirmations (stand_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 72 HOUR))');
                    $confirmation->execute([$standId, hash('sha256', $confirmationToken)]);
                    if ($data['co_operator_email'] !== '') {
                        $coOperatorInvitation = (new CoOperatorService())->inviteDuringRegistration($standId, $data['email'], $data['co_operator_email']);
                    }
                }
            }
            $history = $pdo->prepare('INSERT INTO status_history (stand_id, old_status, new_status, reason, actor_type) VALUES (?, NULL, ?, ?, ?)');
            $history->execute([$standId, $status, 'Öffentliche Meldung eingegangen', 'public']);
            $pdo->commit();
        } catch (\Throwable $exception) {
            $pdo->rollBack();
            foreach ($photos as $photo) @unlink(BASE_PATH . '/storage/uploads/' . $photo['file_name']);
            if ($weroQr) @unlink(BASE_PATH . '/storage/uploads/' . $weroQr['file_name']);
            throw $exception;
        }

        if ($duplicateCase) {
            try {
                (new Mailer())->sendTemplated($duplicateCase['email'],
            'Land & Stand – Bitte kläre deine zweite Standmeldung',
            'Mögliche Doppelmeldung gefunden',
            [
                        "Für dieselbe Betreiber-E-Mail und denselben Standort gibt es bereits den Stand „{$duplicateCase['existing_name']}“.",
                        "Bitte teile uns mit, ob „{$duplicateCase['candidate_name']}“ den bestehenden Eintrag korrigieren soll, ob es wirklich zwei getrennte Stände gibt oder ob die neue Meldung gelöscht werden kann.",
                        'Die Klärung bleibt 72 Stunden offen. Wenn deine Entscheidung nach 24 Stunden noch fehlt, erhältst du einmalig eine Erinnerung mit einem neuen Link. Ohne Rückmeldung wird die unbestätigte zweite Meldung nach insgesamt 72 Stunden automatisch gelöscht.',
                    ],
            'Doppelmeldung jetzt klären',
            rtrim(Config::publicUrl(), '/') . '/doppelmeldung/' . $duplicateCase['token'],
            ['history' => ['stand_id' => $standId, 'reason' => 'Mögliche Doppelmeldung klären']] + ['bcc' => DuplicateSubmissionService::primaryAdminBcc()]);
            } catch (\Throwable $exception) {
                error_log('Duplicate clarification email failed: ' . $exception->getCode());
            }
        } elseif ($confirmationToken) {
            try {
                $baseUrl = rtrim(Config::publicUrl(), '/');
                (new Mailer())->sendTemplated($data['email'],
            'Land & Stand – Bitte bestätige deine E-Mail-Adresse',
            'E-Mail-Adresse bestätigen',
            ['Vielen Dank, dass du deinen Verkaufsstand bei Land & Stand eingetragen hast.', 'Bitte bestätige deine E-Mail-Adresse innerhalb von 72 Stunden. Damit stellen wir sicher, dass nur du deinen Stand verwalten kannst.', 'Falls die Bestätigung nach 24 Stunden noch offen ist, senden wir dir einmalig eine Reminder-E-Mail mit einem neuen Link. Bleibt die Bestätigung insgesamt 72 Stunden aus, werden der vorangelegte Zugang und die unbestätigte Standmeldung automatisch gelöscht.', 'Danach wird der Eintrag administrativ geprüft.'],
            'E-Mail-Adresse bestätigen',
            $baseUrl . '/bestaetigen/' . $confirmationToken,
            ['history' => ['stand_id' => $standId, 'reason' => 'Registrierung: E-Mail-Adresse bestätigen']]);
            } catch (\Throwable $exception) {
                error_log('Confirmation email failed: ' . $exception->getMessage());
            }
        } elseif ($data['ownership'] === 'found') {
            try {
                (new Mailer())->sendTemplated($data['email'],
            'Deine Standmeldung ist eingegangen',
            'Danke für deine Standmeldung',
            ["Der Eintrag „{$displayName}“ wird geprüft und bleibt bis zur Zustimmung des Betreibers unveröffentlicht."],
            null,
            null,
            ['history' => ['stand_id' => $standId, 'reason' => 'Eingang der Standmeldung bestätigen']]);
            } catch (\Throwable $exception) {
                error_log('Submission receipt email failed: ' . $exception->getMessage());
            }
        }
        if ($coOperatorInvitation) {
            try { (new CoOperatorService())->sendInvitation($coOperatorInvitation); }
            catch (\Throwable $exception) { error_log('Co-operator invitation email failed: ' . $exception->getCode()); }
        }

        try {
            $adminRecipients = $pdo->query("SELECT email FROM administrators WHERE is_active = 1 ORDER BY id")->fetchAll(\PDO::FETCH_COLUMN);
            $backendUrl = rtrim(Config::publicUrl(), '/') . '/admin/stands/' . $standId;
            foreach (array_unique(array_map(static fn (mixed $email): string => mb_strtolower(trim((string) $email)), $adminRecipients)) as $adminEmail) {
                if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) continue;
                (new Mailer())->sendTemplated($adminEmail,
            $duplicateCase ? '[Land & Stand | ADMIN] Mögliche Doppelmeldung' : '[Land & Stand | ADMIN] Neue Standmeldung',
            $duplicateCase ? 'Mögliche Doppelmeldung erkannt' : 'Neue Standmeldung zur Prüfung',
            [$duplicateCase ? "Der neue Eintrag „{$displayName}“ wurde demselben Betreiber und Standort wie „{$duplicateCase['existing_name']}“ zugeordnet und wartet auf die Entscheidung des Betreibers." : "Der Eintrag „{$displayName}“ wartet auf die administrative Prüfung."],
            'Eintrag im Backend prüfen',
            $backendUrl,
            ['history' => ['stand_id' => $standId, 'category' => 'system', 'reason' => 'Neue Standmeldung zur administrativen Prüfung']] + ['template' => ['variant' => 'admin']]);
            }
        } catch (\Throwable $exception) {
            error_log('Admin submission notification failed: ' . $exception->getMessage());
        }

        $_SESSION['flash_success'] = $duplicateCase
            ? 'Wir haben an dieser Adresse bereits einen Stand mit derselben Betreiber-E-Mail gefunden. Bitte öffne jetzt dein E-Mail-Postfach und teile uns über den geschützten Link mit, ob du den bestehenden Stand korrigieren, einen zweiten getrennten Stand anlegen oder die neue Meldung löschen möchtest.'
            : ($data['ownership'] === 'own'
            ? 'Danke. Die Meldung wurde gespeichert. Bitte öffne jetzt dein E-Mail-Postfach und klicke innerhalb von 72 Stunden auf den Bestätigungslink. Nach 24 Stunden ohne Bestätigung erhältst du einmalig eine Reminder-E-Mail. Erst nach der Bestätigung kann der Stand freigegeben werden und die passwortlose Verwaltung wird aktiviert. Prüfe bitte auch deinen Spam-Ordner.'
            : 'Danke. Die Fremdmeldung wurde gespeichert und bleibt unveröffentlicht, bis ein geeigneter Berechtigungsnachweis vorliegt.');
        $_SESSION['flash_submission_kind'] = $duplicateCase ? 'duplicate' : $data['ownership'];
        $_SESSION['ux_submission_created'] = true;
        $_SESSION['ux_submission_upload_succeeded'] = $photos !== [] || $weroQr !== null;
        header('Location: /stand-melden/erfolg', true, 303);
    }

    public function success(): void
    {
        $message = $_SESSION['flash_success'] ?? 'Die Meldung wurde entgegengenommen.';
        $submissionKind = $_SESSION['flash_submission_kind'] ?? null;
        $uxSubmissionCreated = ($_SESSION['ux_submission_created'] ?? false) === true;
        $uxSubmissionUploadSucceeded = ($_SESSION['ux_submission_upload_succeeded'] ?? false) === true;
        unset($_SESSION['flash_success'], $_SESSION['flash_submission_kind'], $_SESSION['ux_submission_created'], $_SESSION['ux_submission_upload_succeeded']);
        View::render('submission-success', ['message' => $message, 'submissionKind' => $submissionKind, 'uxSubmissionCreated' => $uxSubmissionCreated, 'uxSubmissionUploadSucceeded' => $uxSubmissionUploadSucceeded], 'Meldung eingegangen');
    }

    private function validated(array $input): array
    {
        $saleType = array_key_exists((string) ($input['sale_type'] ?? ''), sale_type_options()) ? (string) $input['sale_type'] : 'stand';
        $isItinerant = in_array($saleType, ['mobile', 'market'], true);
        [$street, $houseNumber] = LocationService::normalizeAddressParts(
            (string) ($input['street'] ?? ''),
            (string) ($input['house_number'] ?? ''),
        );
        $clean = [
            'custom_name' => isset($input['has_custom_name']) ? trim((string) ($input['custom_name'] ?? '')) : '',
            'exact_offer' => trim((string) ($input['exact_offer'] ?? '')),
            'description' => trim((string) ($input['description'] ?? '')),
            'street' => $street,
            'house_number' => $houseNumber,
            'locality' => trim((string) ($input['locality'] ?? '')),
            'postal_code' => trim((string) ($input['postal_code'] ?? '')),
            'country' => trim((string) ($input['country'] ?? '')),
            'location_description' => trim((string) ($input['location_description'] ?? '')),
            'no_official_address' => isset($input['no_official_address']) ? 1 : 0,
            'latitude' => filter_var($input['latitude'] ?? null, FILTER_VALIDATE_FLOAT),
            'longitude' => filter_var($input['longitude'] ?? null, FILTER_VALIDATE_FLOAT),
            'coordinates_source' => in_array(($input['coordinates_source'] ?? ''), ['geocoding', 'map'], true) ? $input['coordinates_source'] : '',
            'public_address_level' => in_array(($input['public_address_level'] ?? ''), ['locality_only', 'street', 'full'], true) ? $input['public_address_level'] : 'locality_only',
            'public_marker_precision' => in_array(($input['public_marker_precision'] ?? ''), ['exact', 'approximate'], true) ? $input['public_marker_precision'] : 'exact',
            'sale_type' => $saleType,
            'self_service' => isset($input['self_service']) ? 1 : 0,
            'trust_box' => isset($input['trust_box']) ? 1 : 0,
            'accepts_paypal' => ($input['ownership'] ?? '') === 'own' && isset($input['accepts_paypal']) ? 1 : 0,
            'paypal_me_url' => null,
            'paypal_input' => trim((string) ($input['paypal_input'] ?? '')),
            'accepts_wero' => ($input['ownership'] ?? '') === 'own' && isset($input['accepts_wero']) ? 1 : 0,
            'availability' => trim((string) ($input['availability'] ?? '')),
            'ownership' => in_array(($input['ownership'] ?? ''), ['own', 'found'], true) ? $input['ownership'] : '',
            'email' => EmailConfirmation::normalize($input['email'] ?? ''),
            'phone' => trim((string) ($input['phone'] ?? '')),
            'first_name' => trim((string) ($input['first_name'] ?? '')),
            'last_name' => trim((string) ($input['last_name'] ?? '')),
            'provider_type_id' => (int) ($input['provider_type_id'] ?? 0),
            'discovery_source' => DiscoverySource::normalize($input['discovery_source'] ?? null),
            'operator_name' => trim((string) ($input['operator_name'] ?? '')),
            'operator_email' => EmailConfirmation::normalize($input['operator_email'] ?? ''),
            'co_operator_email' => EmailConfirmation::normalize($input['co_operator_email'] ?? ''),
            'operator_phone' => trim((string) ($input['operator_phone'] ?? '')),
            'operator_address' => trim((string) ($input['operator_address'] ?? '')),
            'website' => trim((string) ($input['website'] ?? '')),
            'social_url' => trim((string) ($input['social_url'] ?? '')),
            'categories' => array_values(array_unique(array_map('intval', (array) ($input['categories'] ?? [])))),
            'egg_rules_confirmed' => ($input['ownership'] ?? '') === 'own' && isset($input['egg_rules_confirmed']),
            'errors' => [],
        ];
        if (trim((string) ($input['discovery_source'] ?? '')) !== '' && $clean['discovery_source'] === null) {
            $clean['errors']['discovery_source'] = 'Bitte wähle eine der angebotenen Möglichkeiten aus.';
        }
        $routeValidation = (new MobileRouteService())->validate($input['route_stops'] ?? [], $isItinerant, $clean['sale_type']);
        $clean['route_stops'] = $isItinerant ? $routeValidation['stops'] : [];
        if ($routeValidation['errors'] !== []) $clean['errors']['route_stops'] = implode(' ', $routeValidation['errors']);

        if ($isItinerant) {
            if ($clean['street'] === '' || $clean['house_number'] === '' || $clean['locality'] === '' || $clean['country'] === '') {
                $clean['errors']['business_address'] = 'Bitte die Geschäftsanschrift mit Straße, Hausnummer, Postleitzahl, Ort und Land vollständig angeben.';
            }
            if (!preg_match('/^[\p{L}\p{N}][\p{L}\p{N}\s.-]{0,19}$/u', $clean['postal_code'])) {
                $clean['errors']['business_postal_code'] = 'Bitte eine gültige Postleitzahl der Geschäftsanschrift eingeben.';
            }
            if (mb_strlen($clean['country']) > 100) $clean['errors']['country'] = 'Die Länderangabe ist zu lang.';
            $businessAddress = trim($clean['street'] . ' ' . $clean['house_number']) . "\n" . trim($clean['postal_code'] . ' ' . $clean['locality']) . "\n" . $clean['country'];
            $clean['operator_address'] = $businessAddress;
            if ($clean['route_stops'] !== []) {
                $primaryLocation = $clean['route_stops'][0];
                $clean['street'] = '';
                $clean['house_number'] = '';
                $clean['postal_code'] = $primaryLocation['postal_code'];
                $clean['locality'] = $primaryLocation['locality'];
                $clean['location_description'] = trim('Verkaufsort: ' . $primaryLocation['stop_name'] . ($primaryLocation['notes'] !== '' ? ' – ' . $primaryLocation['notes'] : ''));
                $clean['no_official_address'] = 1;
                $clean['latitude'] = $primaryLocation['latitude'];
                $clean['longitude'] = $primaryLocation['longitude'];
                $clean['coordinates_source'] = 'map';
                $clean['public_address_level'] = 'locality_only';
                $clean['public_marker_precision'] = 'exact';
            }
        }
        $validCoordinates = $clean['latitude'] !== false
            && $clean['longitude'] !== false
            && LocationService::inBrandenburgBounds((float) $clean['latitude'], (float) $clean['longitude']);
        $confirmedMapSelection = ($isItinerant || ($input['location_confirmed'] ?? '') === '1')
            && $clean['coordinates_source'] === 'map'
            && $validCoordinates;
        if ($confirmedMapSelection && ($clean['postal_code'] === '' || $clean['locality'] === '')) {
            try {
                $localAddress = (new GeocodingService())->reverse((float) $clean['latitude'], (float) $clean['longitude']);
                if ($clean['postal_code'] === '') $clean['postal_code'] = trim((string) ($localAddress['postal_code'] ?? ''));
                if ($clean['locality'] === '') $clean['locality'] = trim((string) ($localAddress['locality'] ?? ''));
            } catch (\RuntimeException | \InvalidArgumentException) {
            }
        }
        if ($clean['no_official_address']) {
            $clean['street'] = '';
            $clean['house_number'] = '';
        }
        if ($clean['custom_name'] !== '' && (mb_strlen($clean['custom_name']) < 3 || mb_strlen($clean['custom_name']) > 190)) $clean['errors']['custom_name'] = 'Der eigene Standname muss 3 bis 190 Zeichen lang sein.';
        if (mb_strlen($clean['exact_offer']) > 1000) $clean['errors']['exact_offer'] = 'Die Angebotsbeschreibung ist zu lang.';
        if (mb_strlen($clean['street']) > 190 || mb_strlen($clean['house_number']) > 40) $clean['errors']['street'] = 'Straße oder Hausnummer ist zu lang.';
        $streetMissing = $clean['street'] === '';
        $houseNumberMissing = $clean['house_number'] === '';
        $mapOnlyLocation = $confirmedMapSelection && $streetMissing && $houseNumberMissing;
        if (!$clean['no_official_address'] && !$mapOnlyLocation && ($streetMissing || $houseNumberMissing)) $clean['errors']['official_address'] = 'Bitte gib Straße und Hausnummer vollständig ein, wähle den Standort direkt auf der Karte oder markiere „Keine offizielle Straßenadresse“.';
        if ($clean['locality'] === '' || mb_strlen($clean['locality']) > 160) $clean['errors']['locality'] = 'Bitte einen Ort eingeben.';
        if (!preg_match('/^\d{5}$/', $clean['postal_code'])) $clean['errors']['postal_code'] = 'Bitte eine fünfstellige Postleitzahl des Verkaufsorts eingeben.';
        if (mb_strlen($clean['location_description']) > 500) $clean['errors']['location_description'] = 'Die Standortbeschreibung ist zu lang.';
        if ($clean['no_official_address'] && mb_strlen($clean['location_description']) < 5) $clean['errors']['location_description'] = 'Bitte beschreibe den Standort ohne offizielle Adresse möglichst genau.';
        if ($clean['latitude'] === false || $clean['longitude'] === false || !LocationService::inBrandenburgBounds((float) $clean['latitude'], (float) $clean['longitude'])) $clean['errors']['location'] = 'Bitte wähle einen Standort innerhalb Brandenburgs auf der Karte aus.';
        if (!$isItinerant && (($input['location_confirmed'] ?? '') !== '1' || $clean['coordinates_source'] === '')) $clean['errors']['location_confirmation'] = 'Bitte prüfe und bestätige den Standort auf der Karte.';
        if ($clean['no_official_address'] && $clean['coordinates_source'] !== 'map') $clean['errors']['location_source'] = 'Standorte ohne offizielle Adresse müssen direkt auf der Karte ausgewählt werden.';
        if (!$isItinerant && ($input['geocode_precision'] ?? '') === 'locality' && ($input['location_adjusted'] ?? '') !== '1') $clean['errors']['location_precision'] = 'Die Adresssuche hat nur die Ortsmitte gefunden. Bitte markiere den tatsächlichen Standort auf der Karte.';
        $repository = new StandRepository();
        $availableCategories = $repository->categories();
        $availableCategoryIds = array_map(static fn (array $category): int => (int) $category['id'], $availableCategories);
        if (!$clean['categories'] || array_diff($clean['categories'], $availableCategoryIds)) $clean['errors']['categories'] = 'Bitte mindestens eine gültige Kategorie auswählen.';
        if (!filter_var($clean['email'], FILTER_VALIDATE_EMAIL)) $clean['errors']['email'] = 'Bitte eine gültige E-Mail-Adresse eingeben.';
        elseif (!EmailConfirmation::matches($input, 'email', 'email_confirmation')) $clean['errors']['email_confirmation'] = 'Die E-Mail-Adressen stimmen nicht überein.';
        if ($clean['first_name'] === '' || mb_strlen($clean['first_name']) > 100) $clean['errors']['first_name'] = 'Bitte einen gültigen Vornamen eingeben.';
        if ($clean['last_name'] === '' || mb_strlen($clean['last_name']) > 100) $clean['errors']['last_name'] = 'Bitte einen gültigen Nachnamen eingeben.';
        if ($clean['ownership'] === 'own' && $clean['phone'] === '') $clean['errors']['phone'] = 'Bitte gib für Rückfragen eine Telefonnummer an.';
        elseif ($clean['phone'] !== '' && !$this->isValidPhone($clean['phone'])) $clean['errors']['phone'] = 'Bitte eine gültige Telefonnummer eingeben.';
        if ($clean['ownership'] === '') $clean['errors']['ownership'] = 'Bitte angeben, ob es der eigene oder ein gefundener Stand ist.';
        if ($clean['accepts_paypal']) {
            try {
                $clean['paypal_me_url'] = PaymentMethodService::normalizePayPalMe($clean['paypal_input'])['url'];
            } catch (\DomainException $exception) {
                $clean['errors']['paypal_input'] = $exception->getMessage();
            }
        }
        $providerTypes = $repository->providerTypes();
        $providerIds = array_map(static fn (array $type): int => (int) $type['id'], $providerTypes);
        if (!in_array($clean['provider_type_id'], $providerIds, true)) $clean['errors']['provider_type_id'] = 'Bitte eine gültige Anbieterart auswählen.';
        $selectedProvider = array_values(array_filter($providerTypes, static fn (array $type): bool => (int) $type['id'] === $clean['provider_type_id']))[0] ?? null;
        if (($selectedProvider['slug'] ?? '') === 'private' && in_array($clean['sale_type'], self::PRIVATE_UNAVAILABLE_SALE_TYPES, true)) {
            $clean['errors']['sale_type'] = 'Hofladen, Automat, Verkaufswagen und Markthändler stehen für private Stände nicht zur Auswahl.';
        }
        $allowedProviderSlugs = self::PROVIDER_RESTRICTED_SALE_TYPES[$clean['sale_type']] ?? null;
        if ($allowedProviderSlugs !== null && !in_array(($selectedProvider['slug'] ?? ''), $allowedProviderSlugs, true)) {
            $clean['errors']['sale_type'] = sale_type_label($clean['sale_type']) . ' steht für gewerbliche Anbieter und landwirtschaftliche Betriebe zur Auswahl.';
        }
        $commercialCategoryIds = array_map(
            static fn (array $category): int => (int) $category['id'],
            array_filter($availableCategories, static fn (array $category): bool => in_array($category['slug'], CommercialCategoryPolicy::SLUGS, true))
        );
        if (($selectedProvider['slug'] ?? '') === 'private' && array_intersect($clean['categories'], $commercialCategoryIds)) {
            $clean['errors']['categories'] = 'Diese zusätzlichen Produktkategorien stehen nur für gewerbliche Angebote zur Auswahl.';
        }
        if ($clean['ownership'] === 'found') {
            if ($clean['operator_name'] === '' || mb_strlen($clean['operator_name']) > 190) $clean['errors']['operator_name'] = 'Bei Fremdmeldungen ist der Name des Betreibers oder Betriebs erforderlich.';
            if ($clean['operator_email'] === '' && $clean['operator_phone'] === '' && $clean['operator_address'] === '') $clean['errors']['operator_contact'] = 'Bitte mindestens E-Mail, Telefon oder Postanschrift des Betreibers angeben.';
        }
        if ($clean['operator_email'] !== '' && !filter_var($clean['operator_email'], FILTER_VALIDATE_EMAIL)) $clean['errors']['operator_email'] = 'Die Betreiber-E-Mail-Adresse ist ungültig.';
        elseif (!EmailConfirmation::matches($input, 'operator_email', 'operator_email_confirmation', false)) $clean['errors']['operator_email_confirmation'] = 'Die Betreiber-E-Mail-Adressen stimmen nicht überein.';
        if ($clean['operator_phone'] !== '' && !$this->isValidPhone($clean['operator_phone'])) $clean['errors']['operator_phone'] = 'Die Telefonnummer des Betreibers ist ungültig.';
        if ($clean['ownership'] === 'own' && $clean['co_operator_email'] !== '') {
            if (!filter_var($clean['co_operator_email'], FILTER_VALIDATE_EMAIL)) $clean['errors']['co_operator_email'] = 'Die E-Mail-Adresse des Mitbetreibers ist ungültig.';
            elseif (hash_equals($clean['email'], $clean['co_operator_email'])) $clean['errors']['co_operator_email'] = 'Der Mitbetreiber benötigt eine andere E-Mail-Adresse.';
        }
        foreach (['website', 'social_url'] as $urlField) if ($clean[$urlField] !== '' && (!filter_var($clean[$urlField], FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $clean[$urlField]))) $clean['errors'][$urlField] = 'Bitte eine vollständige Webadresse inklusive https:// eingeben.';
        if (!isset($input['privacy_confirmed'])) $clean['errors']['privacy_confirmed'] = 'Die Hinweise zur Datenverarbeitung müssen bestätigt werden.';
        if (!isset($input['accuracy_confirmed'])) $clean['errors']['accuracy_confirmed'] = 'Bitte die Richtigkeit der Angaben bestätigen.';
        return $clean;
    }

    private function isValidPhone(string $phone): bool
    {
        return mb_strlen($phone) <= 40
            && preg_match('/^[0-9+()\/.\s-]+$/u', $phone) === 1
            && preg_match_all('/\d/', $phone) >= 6;
    }

    private function processPhotos(?array $input): array
    {
        if (!$input || !isset($input['error']) || !is_array($input['error'])) return [];
        $indexes = array_keys(array_filter($input['error'], static fn ($error): bool => $error !== UPLOAD_ERR_NO_FILE));
        if (count($indexes) > StandPhotoPolicy::MAX_PHOTOS) throw new \InvalidArgumentException('Es können höchstens ' . StandPhotoPolicy::MAX_PHOTOS . ' Fotos hochgeladen werden.');
        $photos = [];
        foreach ($indexes as $index) {
            $photos[] = (new UploadService())->process([
                'error' => $input['error'][$index], 'size' => $input['size'][$index], 'tmp_name' => $input['tmp_name'][$index],
            ]);
        }
        return $photos;
    }
}

