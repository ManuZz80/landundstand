<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\StandRepository;
use App\Services\EggPublicationService;
use App\Services\LocationService;
use App\Services\Mailer;
use App\Services\StandNameService;
use App\Services\OperatorStandProfileService;
use App\Services\StandUpdateService;
use App\Services\StandPhotoPolicy;
use App\Services\TurnstileService;
use App\Services\UploadService;
use App\Support\Config;
use App\Support\CommercialCategoryPolicy;
use App\Support\Csrf;
use App\Support\Database;
use App\Support\EmailConfirmation;
use App\Support\RateLimiter;
use App\Support\OperatorAuth;
use App\Support\View;

final class StandUpdateController
{
    public function form(string $slug): void
    {
        $stand = (new StandRepository())->findPublished($slug);
        if (!$stand) { http_response_code(404); View::render('errors/404', [], 'Nicht gefunden'); return; }
        $this->renderForm($stand, [], []);
    }

    public function store(string $slug): void
    {
        $repository = new StandRepository();
        $stand = $repository->findPublished($slug);
        if (!$stand) { http_response_code(404); View::render('errors/404', [], 'Nicht gefunden'); return; }
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('stand_update_' . $stand['id'], 5, 3600)) {
            http_response_code(429);
            $this->renderForm($stand, ['request' => 'Die Aktualisierung konnte nicht angenommen werden. Bitte versuche es später erneut.'], $_POST);
            return;
        }
        if (!TurnstileService::verify((string) ($_POST['cf-turnstile-response'] ?? ''), 'stand_update')) {
            http_response_code(422);
            $this->renderForm($stand, ['turnstile' => 'Die Sicherheitsprüfung ist fehlgeschlagen.'], $_POST);
            return;
        }
        [$requester, $changes, $reason, $eggConfirmation, $errors] = $this->validate($stand, $_POST);
        $photos = [];
        if (!$errors && in_array('photos', (array) ($_POST['change_fields'] ?? []), true)) {
            try {
                $photos = $this->processPhotos($_FILES['photos'] ?? null);
                $currentPhotoCount = (int) Database::connection()->query('SELECT COUNT(*) FROM stand_photos WHERE stand_id = ' . (int) $stand['id'])->fetchColumn();
                if ($photos === []) $errors['photos'] = 'Bitte wähle mindestens ein neues Foto aus.';
                elseif ($currentPhotoCount + count($photos) > StandPhotoPolicy::MAX_PHOTOS) $errors['photos'] = 'Ein Stand darf höchstens ' . StandPhotoPolicy::MAX_PHOTOS . ' veröffentlichte Fotos haben. Du kannst noch ' . max(0, StandPhotoPolicy::MAX_PHOTOS - $currentPhotoCount) . ' Foto(s) ergänzen.';
            } catch (\InvalidArgumentException $exception) {
                $errors['photos'] = $exception->getMessage();
            }
        }
        if ($errors) {
            foreach ($photos as $photo) @unlink(BASE_PATH . '/storage/uploads/' . $photo['file_name']);
            http_response_code(422);
            $this->renderForm($stand, $errors, $_POST);
            return;
        }
        try {
            $result = (new StandUpdateService())->create($stand, $requester, $changes, $reason, $photos, $eggConfirmation);
        } catch (\Throwable $exception) {
            foreach ($photos as $photo) @unlink(BASE_PATH . '/storage/uploads/' . $photo['file_name']);
            throw $exception;
        }
        $mailSent = false;
        if ($result['token'] && $result['email']) {
            try {
                $link = rtrim(Config::publicUrl(), '/') . '/stand-aktualisierung/bestaetigen/' . $result['token'];
                (new Mailer())->sendTemplated($result['email'],
            'Änderungen für deinen Verkaufsstand bestätigen',
            'Änderungsvorschlag bestätigen',
            ["Für den Stand „{$stand['name']}“ wurden folgende Änderungen eingereicht:", ...$result['paragraphs'], 'Bitte bestätige den Vorschlag innerhalb von 72 Stunden. Erst danach gelangt er zur administrativen Prüfung.'],
            'Änderungen bestätigen',
            $link,
            ['history' => ['stand_id' => (int) $stand['id'], 'reason' => 'Standänderung bestätigen']] + ['attachments' => $result['attachments']]);
                $mailSent = true;
            } catch (\Throwable $exception) {
                error_log('Stand update confirmation mail failed: ' . $exception->getMessage());
            }
        }
        $_SESSION['flash_update'] = $requester['role'] !== 'operator'
            ? 'Danke. Dein Änderungsvorschlag wurde gespeichert und wird von Land & Stand geprüft.'
            : ($mailSent
                ? 'Danke. Bitte prüfe jetzt dein E-Mail-Postfach und bestätige den Änderungsvorschlag. Erst danach wird er von Land & Stand geprüft.'
                : 'Danke. Der Änderungsvorschlag wurde gespeichert. Wenn die E-Mail-Adresse mit der hinterlegten Betreiberadresse übereinstimmt, wird eine Bestätigung versendet. Land & Stand prüft den Vorgang.');
        header('Location: /stand/' . rawurlencode($slug) . '/aktualisieren', true, 303);
    }

    public function confirm(string $token): void
    {
        $request = (new StandUpdateService())->confirm($token);
        if (!$request) {
            http_response_code(404);
            View::render('errors/message', ['message' => 'Der Bestätigungslink ist ungültig oder abgelaufen.'], 'Bestätigung nicht möglich');
            return;
        }
        View::render('stand-update-confirmed', ['request' => $request], 'Änderungen bestätigt');
    }

    private function renderForm(array $stand, array $errors, array $old): void
    {
        $pdo = Database::connection();
        $categories = (new StandRepository())->categories();
        if (($stand['provider_type_slug'] ?? '') === 'private') {
            $categories = array_values(array_filter($categories, static fn (array $category): bool => !in_array($category['slug'], CommercialCategoryPolicy::SLUGS, true)));
        }
        $categoryStmt = $pdo->prepare('SELECT category_id FROM stand_categories WHERE stand_id = ?');
        $categoryStmt->execute([$stand['id']]);
        $selectedCategories = array_map('intval', $categoryStmt->fetchAll(\PDO::FETCH_COLUMN));
        $photoCount = (int) $pdo->query('SELECT COUNT(*) FROM stand_photos WHERE stand_id = ' . (int) $stand['id'])->fetchColumn();
        $operatorCanManage = OperatorAuth::canManage((int) $stand['id']);
        $operatorProfile = $operatorCanManage ? (new OperatorStandProfileService())->privateDetails((int) $stand['id']) : [];
        View::render('stand-update-form', [
            'stand' => $stand,
            'categories' => $categories,
            'selectedCategories' => $selectedCategories,
            'photoCount' => $photoCount,
            'operatorCanManage' => $operatorCanManage,
            'operatorProfile' => $operatorProfile,
            'errors' => $errors,
            'old' => $old,
        ], 'Angaben aktualisieren');
    }

    private function validate(array $stand, array $input): array
    {
        $errors = [];
        $role = in_array(($input['requester_role'] ?? ''), ['operator', 'visitor'], true) ? $input['requester_role'] : '';
        $name = trim((string) ($input['requester_name'] ?? ''));
        $email = EmailConfirmation::normalize($input['requester_email'] ?? '');
        $reason = trim((string) ($input['reason'] ?? ''));
        $fields = array_values(array_intersect((array) ($input['change_fields'] ?? []), ['identity', 'categories', 'availability', 'photos', 'location', 'closure', 'details']));
        if ($role === '') $errors['requester_role'] = 'Bitte gib an, ob du den Stand betreibst oder als Besucher eine Korrektur vorschlägst.';
        if ($name === '' || mb_strlen($name) > 160) $errors['requester_name'] = 'Bitte gib deinen Namen ein.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['requester_email'] = 'Bitte gib eine gültige E-Mail-Adresse ein.';
        elseif (!EmailConfirmation::matches($input, 'requester_email', 'requester_email_confirmation')) $errors['requester_email_confirmation'] = 'Die E-Mail-Adressen stimmen nicht überein.';
        if (mb_strlen($reason) < 10 || mb_strlen($reason) > 2000) $errors['reason'] = 'Bitte erläutere die Änderung mit mindestens zehn und höchstens 2.000 Zeichen.';
        if ($fields === []) $errors['change_fields'] = 'Bitte wähle mindestens einen Bereich aus, der geändert werden soll.';
        if (!isset($input['accuracy_confirmed'])) $errors['accuracy'] = 'Bitte bestätige die Richtigkeit deiner Angaben.';
        if (!isset($input['privacy_confirmed'])) $errors['privacy'] = 'Bitte bestätige die Hinweise zur Datenverarbeitung.';
        $changes = [];
        $eggRequired = false;
        if (in_array('identity', $fields, true)) {
            $identity = [
                'custom_name' => trim((string) ($input['custom_name'] ?? '')),
                'reporter_first_name' => trim((string) ($input['reporter_first_name'] ?? '')),
                'reporter_last_name' => trim((string) ($input['reporter_last_name'] ?? '')),
                'operator_name' => trim((string) ($input['operator_name'] ?? '')),
                'operator_address' => trim((string) ($input['operator_address'] ?? '')),
            ];
            if ($role !== 'operator' || !OperatorAuth::canManage((int) $stand['id'])) $errors['identity_access'] = 'Namens- und Betreiberänderungen können nur im angemeldeten Betreiberzugang eingereicht werden.';
            if (mb_strlen($identity['custom_name']) < 3 || mb_strlen($identity['custom_name']) > 190 || StandNameService::mentionsEggs($identity['custom_name'])) $errors['custom_name'] = 'Bitte gib einen gültigen Namen der Verkaufsstelle ohne ungeprüfte Eierangabe ein.';
            if ($identity['reporter_first_name'] === '' || mb_strlen($identity['reporter_first_name']) > 100) $errors['reporter_first_name'] = 'Bitte gib den aktuellen Vornamen der verantwortlichen Person ein.';
            if ($identity['reporter_last_name'] === '' || mb_strlen($identity['reporter_last_name']) > 100) $errors['reporter_last_name'] = 'Bitte gib den aktuellen Nachnamen der verantwortlichen Person ein.';
            if ($identity['operator_name'] === '' || mb_strlen($identity['operator_name']) > 190) $errors['operator_name'] = 'Bitte gib den Namen des Betreibers oder Betriebs ein.';
            if ($identity['operator_address'] === '' || mb_strlen($identity['operator_address']) > 1000) $errors['operator_address'] = 'Bitte gib die vollständige Postanschrift des Betreibers ein.';
            $changes['identity'] = $identity;
        }
        if (in_array('categories', $fields, true)) {
            $categoryIds = array_values(array_unique(array_map('intval', (array) ($input['categories'] ?? []))));
            $available = (new StandRepository())->categories();
            if (($stand['provider_type_slug'] ?? '') === 'private') {
                $available = array_values(array_filter($available, static fn (array $category): bool => !in_array($category['slug'], CommercialCategoryPolicy::SLUGS, true)));
            }
            $availableIds = array_map(static fn (array $category): int => (int) $category['id'], $available);
            if ($categoryIds === [] || array_diff($categoryIds, $availableIds)) $errors['categories'] = 'Bitte wähle mindestens eine gültige Kategorie aus.';
            $changes['categories'] = $categoryIds;
            $eggId = 0;
            foreach ($available as $category) if ($category['slug'] === 'eier') $eggId = (int) $category['id'];
            $current = Database::connection()->prepare('SELECT category_id FROM stand_categories WHERE stand_id = ?');
            $current->execute([$stand['id']]);
            $currentIds = array_map('intval', $current->fetchAll(\PDO::FETCH_COLUMN));
            if ($eggId && in_array($eggId, $categoryIds, true) && !in_array($eggId, $currentIds, true)) $eggRequired = true;
        }
        if (in_array('availability', $fields, true)) {
            $availability = trim((string) ($input['availability'] ?? ''));
            if (mb_strlen($availability) > 500) $errors['availability'] = 'Die Öffnungs- oder Verfügbarkeitsangabe ist zu lang.';
            $changes['availability'] = $availability;
        }
        if (in_array('details', $fields, true)) {
            $exactOffer = trim((string) ($input['exact_offer'] ?? ''));
            $description = trim((string) ($input['description'] ?? ''));
            if (mb_strlen($exactOffer) > 1000 || mb_strlen($description) > 3000) $errors['details'] = 'Die ergänzten Informationen sind zu lang.';
            $changes['details'] = ['exact_offer' => $exactOffer, 'description' => $description];
            if (StandNameService::mentionsEggs($exactOffer . ' ' . $description)) {
                $eggRequired = true;
                $eggId = (int) Database::connection()->query("SELECT id FROM categories WHERE slug = 'eier' LIMIT 1")->fetchColumn();
                if (isset($changes['categories'])) {
                    $effectiveCategoryIds = $changes['categories'];
                } else {
                    $current = Database::connection()->prepare('SELECT category_id FROM stand_categories WHERE stand_id = ?');
                    $current->execute([$stand['id']]);
                    $effectiveCategoryIds = array_map('intval', $current->fetchAll(\PDO::FETCH_COLUMN));
                }
                if (!$eggId || !in_array($eggId, $effectiveCategoryIds, true)) $errors['egg_category'] = 'Wenn Eier angeboten werden, muss auch die Kategorie „Eier“ ausgewählt werden.';
            }
        }
        if (in_array('location', $fields, true)) {
            [$street, $houseNumber] = LocationService::normalizeAddressParts(
                (string) ($input['street'] ?? ''),
                (string) ($input['house_number'] ?? ''),
            );
            $location = [
                'street' => $street,
                'house_number' => $houseNumber,
                'postal_code' => trim((string) ($input['postal_code'] ?? '')),
                'locality' => trim((string) ($input['locality'] ?? '')),
                'location_description' => trim((string) ($input['location_description'] ?? '')),
                'no_official_address' => isset($input['no_official_address']),
                'latitude' => filter_var($input['latitude'] ?? null, FILTER_VALIDATE_FLOAT),
                'longitude' => filter_var($input['longitude'] ?? null, FILTER_VALIDATE_FLOAT),
                'public_address_level' => in_array(($input['public_address_level'] ?? ''), ['locality_only', 'street', 'full'], true) ? $input['public_address_level'] : 'locality_only',
                'public_marker_precision' => in_array(($input['public_marker_precision'] ?? ''), ['exact', 'approximate'], true) ? $input['public_marker_precision'] : 'approximate',
            ];
            if ($location['no_official_address']) { $location['street'] = ''; $location['house_number'] = ''; }
            if (!$location['no_official_address'] && ($location['street'] === '' || $location['house_number'] === '')) $errors['address'] = 'Straße und Hausnummer sind erforderlich.';
            if (!preg_match('/^\d{5}$/', $location['postal_code']) || $location['locality'] === '') $errors['place'] = 'Bitte gib Postleitzahl und Ort vollständig ein.';
            if ($location['no_official_address'] && mb_strlen($location['location_description']) < 5) $errors['location_description'] = 'Bitte beschreibe den Standort ohne offizielle Adresse.';
            if ($location['latitude'] === false || $location['longitude'] === false || !LocationService::inBrandenburgBounds((float) $location['latitude'], (float) $location['longitude']) || ($input['location_confirmed'] ?? '') !== '1') $errors['location'] = 'Bitte markiere und bestätige den korrigierten Standort auf der Karte.';
            $changes['location'] = $location;
        }
        if (in_array('closure', $fields, true)) {
            $closure = in_array(($input['closure'] ?? ''), ['seasonal', 'permanent'], true) ? $input['closure'] : '';
            if ($closure === '') $errors['closure'] = 'Bitte wähle saisonale Schließung oder dauerhafte Aufgabe.';
            $changes['closure'] = $closure;
        }
        if (in_array('photos', $fields, true)) $changes['photos'] = true;
        $eggConfirmation = $eggRequired && $role === 'operator' && isset($input['egg_rules_confirmed']);
        if ($eggRequired && $role === 'operator' && !$eggConfirmation) $errors['egg_rules_confirmed'] = 'Für neue Eierangaben ist die rechtliche Betreiberbestätigung erforderlich.';
        if ($eggRequired && $role === 'visitor') $errors['egg_visitor'] = 'Neue Eierangebote können nur vom Betreiber oder einer berechtigten Person bestätigt und eingereicht werden.';
        return [['role' => $role, 'name' => $name, 'email' => $email], $changes, $reason, $eggConfirmation, $errors];
    }

    private function processPhotos(?array $files): array
    {
        if (!$files || !isset($files['name']) || !is_array($files['name'])) return [];
        $photos = [];
        $count = min(5, count($files['name']));
        for ($index = 0; $index < $count; $index++) {
            if (($files['error'][$index] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
            $photos[] = (new UploadService())->process([
                'name' => $files['name'][$index] ?? '', 'type' => $files['type'][$index] ?? '', 'tmp_name' => $files['tmp_name'][$index] ?? '',
                'error' => $files['error'][$index] ?? UPLOAD_ERR_NO_FILE, 'size' => $files['size'][$index] ?? 0,
            ]);
        }
        return $photos;
    }
}
