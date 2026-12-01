<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Support\Crypto;
use App\Support\Csrf;
use App\Support\Database;
use App\Support\EmailConfirmation;
use App\Support\RateLimiter;
use App\Support\View;
use App\Services\TurnstileService;

final class ReportController
{
    public function store(string $slug): void
    {
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('stand_report', 10, 3600)) {
            http_response_code(429);
            View::render('errors/message', ['message' => 'Die Meldung konnte nicht angenommen werden. Bitte später erneut versuchen.'], 'Meldung nicht möglich');
            return;
        }
        if (!TurnstileService::verify((string) ($_POST['cf-turnstile-response'] ?? ''), 'stand_report')) {
            http_response_code(422);
            View::render('errors/message', ['message' => 'Die Sicherheitsprüfung ist fehlgeschlagen. Bitte öffne die Standseite erneut und versuche es noch einmal.'], 'Sicherheitsprüfung fehlgeschlagen');
            return;
        }
        $type = (string) ($_POST['report_type'] ?? 'correction');
        $allowed = ['correction', 'not_present', 'complaint', 'illegal_content', 'privacy', 'copyright', 'deletion', 'organic_info'];
        $message = trim((string) ($_POST['message'] ?? ''));
        if (!in_array($type, $allowed, true) || mb_strlen($message) < 10 || mb_strlen($message) > 3000) {
            http_response_code(422);
            View::render('errors/message', ['message' => 'Bitte eine verständliche Meldung mit mindestens zehn Zeichen eingeben.'], 'Angaben prüfen');
            return;
        }
        $pdo = Database::connection();
        $find = $pdo->prepare("SELECT s.*, o.operator_name, o.email_encrypted, o.phone_encrypted, o.reporter_first_name_encrypted, o.reporter_last_name_encrypted, o.reporter_email_encrypted, o.reporter_phone_encrypted FROM stands s LEFT JOIN stand_operators o ON o.stand_id = s.id WHERE s.slug = ? AND s.status = 'published' LIMIT 1");
        $find->execute([$slug]);
        $stand = $find->fetch();
        if (!$stand) {
            http_response_code(404);
            View::render('errors/404', [], 'Nicht gefunden');
            return;
        }
        $emailField = $type === 'deletion' ? 'deletion_email' : 'email';
        $confirmationField = $type === 'deletion' ? 'deletion_email_confirmation' : 'email_confirmation';
        $email = EmailConfirmation::normalize($_POST[$emailField] ?? '');
        if (!EmailConfirmation::matches($_POST, $emailField, $confirmationField, $type === 'deletion')) {
            http_response_code(422);
            View::render('errors/message', ['message' => 'Die E-Mail-Adressen stimmen nicht überein.'], 'Angaben prüfen');
            return;
        }
        if ($type === 'deletion') {
            $this->storeRemovalRequest($pdo, $stand, $message, $email);
            if (http_response_code() === 422) return;
            $_SESSION['flash_report'] = 'Danke. Die Löschanfrage wurde zur manuellen Prüfung übermittelt.';
        } else {
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                http_response_code(422);
                View::render('errors/message', ['message' => 'Bitte gib eine gültige E-Mail-Adresse ein.'], 'Angaben prüfen');
                return;
            }
            $stmt = $pdo->prepare('INSERT INTO reports (stand_id, report_type, message, reporter_email_encrypted) VALUES (?, ?, ?, ?)');
            $stmt->execute([(int) $stand['id'], $type, $message, $email !== '' ? Crypto::encrypt(mb_strtolower($email)) : null]);
            $_SESSION['flash_report'] = 'Danke. Die Meldung wurde gespeichert und wird geprüft.';
        }
        header('Location: /stand/' . rawurlencode($slug) . '#melden', true, 303);
    }

    private function storeRemovalRequest(\PDO $pdo, array $stand, string $message, string $email): void
    {
        $request = [
            'first_name' => trim((string) ($_POST['first_name'] ?? '')),
            'last_name' => trim((string) ($_POST['last_name'] ?? '')),
            'operator_name' => trim((string) ($_POST['operator_name'] ?? '')),
            'email' => mb_strtolower($email),
            'phone' => trim((string) ($_POST['phone'] ?? '')),
            'street' => trim((string) ($_POST['street'] ?? '')),
            'house_number' => trim((string) ($_POST['house_number'] ?? '')),
            'postal_code' => trim((string) ($_POST['postal_code'] ?? '')),
            'locality' => trim((string) ($_POST['locality'] ?? '')),
            'location_description' => trim((string) ($_POST['location_description'] ?? '')),
        ];
        $hasOfficialAddress = !(bool) ($stand['no_official_address'] ?? false);
        $valid = $request['first_name'] !== '' && mb_strlen($request['first_name']) <= 100
            && $request['last_name'] !== '' && mb_strlen($request['last_name']) <= 100
            && $request['operator_name'] !== '' && mb_strlen($request['operator_name']) <= 190
            && filter_var($request['email'], FILTER_VALIDATE_EMAIL)
            && $this->isValidPhone($request['phone'])
            && preg_match('/^\d{5}$/', $request['postal_code']) === 1
            && $request['locality'] !== '' && mb_strlen($request['locality']) <= 160
            && mb_strlen($request['location_description']) <= 500
            && (!$hasOfficialAddress || ($request['street'] !== '' && $request['house_number'] !== ''))
            && ($hasOfficialAddress || mb_strlen($request['location_description']) >= 5);
        if (!$valid) {
            http_response_code(422);
            View::render('errors/message', ['message' => 'Bitte fülle alle Angaben zur Löschanfrage vollständig und korrekt aus.'], 'Angaben prüfen');
            return;
        }

        $storedStreet = Crypto::decrypt($stand['street_private_encrypted'] ?? null) ?? '';
        $storedHouseNumber = Crypto::decrypt($stand['house_number_private_encrypted'] ?? null) ?? '';
        $storedOperatorEmail = Crypto::decrypt($stand['email_encrypted'] ?? null) ?? '';
        $storedReporterEmail = Crypto::decrypt($stand['reporter_email_encrypted'] ?? null) ?? '';
        $storedOperatorPhone = Crypto::decrypt($stand['phone_encrypted'] ?? null) ?? '';
        $storedReporterPhone = Crypto::decrypt($stand['reporter_phone_encrypted'] ?? null) ?? '';
        $storedReporterName = trim((Crypto::decrypt($stand['reporter_first_name_encrypted'] ?? null) ?? '') . ' ' . (Crypto::decrypt($stand['reporter_last_name_encrypted'] ?? null) ?? ''));
        $requesterName = trim($request['first_name'] . ' ' . $request['last_name']);
        $matchDetails = [
            'person_name' => $this->normalized($requesterName) === $this->normalized($storedReporterName),
            'operator_name' => $this->normalized($request['operator_name']) === $this->normalized((string) ($stand['operator_name'] ?? '')),
            'email' => in_array(mb_strtolower($request['email']), array_filter([mb_strtolower($storedOperatorEmail), mb_strtolower($storedReporterEmail)]), true),
            'phone' => in_array($this->normalizedPhone($request['phone']), array_filter([$this->normalizedPhone($storedOperatorPhone), $this->normalizedPhone($storedReporterPhone)]), true),
            'street' => $hasOfficialAddress ? $this->normalized($request['street']) === $this->normalized($storedStreet) : true,
            'house_number' => $hasOfficialAddress ? $this->normalized($request['house_number']) === $this->normalized($storedHouseNumber) : true,
            'postal_code' => $request['postal_code'] === (string) $stand['postal_code'],
            'locality' => $this->normalized($request['locality']) === $this->normalized((string) $stand['locality']),
            'location_description' => !$hasOfficialAddress ? $this->normalized($request['location_description']) === $this->normalized((string) ($stand['location_description'] ?? '')) : true,
            'stand_name' => true,
            'message_present' => mb_strlen($message) >= 10,
        ];

        $pdo->beginTransaction();
        try {
            $report = $pdo->prepare("INSERT INTO reports (stand_id, report_type, message, reporter_email_encrypted, status) VALUES (?, 'deletion', ?, ?, 'open')");
            $report->execute([(int) $stand['id'], $message, Crypto::encrypt($request['email'])]);
            $reportId = (int) $pdo->lastInsertId();
            $insert = $pdo->prepare("INSERT INTO stand_removal_requests (stand_id, report_id, previous_status, stand_name_snapshot, requester_first_name_encrypted, requester_last_name_encrypted, operator_name_encrypted, requester_email_encrypted, requester_phone_encrypted, street_encrypted, house_number_encrypted, postal_code_encrypted, locality_encrypted, location_description_encrypted, message_encrypted, verification_status, match_details_json) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending_review', ?)");
            $insert->execute([
                (int) $stand['id'], $reportId, (string) $stand['status'], (string) $stand['name'],
                Crypto::encrypt($request['first_name']), Crypto::encrypt($request['last_name']), Crypto::encrypt($request['operator_name']),
                Crypto::encrypt($request['email']), Crypto::encrypt($request['phone']),
                $request['street'] !== '' ? Crypto::encrypt($request['street']) : null,
                $request['house_number'] !== '' ? Crypto::encrypt($request['house_number']) : null,
                Crypto::encrypt($request['postal_code']), Crypto::encrypt($request['locality']),
                $request['location_description'] !== '' ? Crypto::encrypt($request['location_description']) : null,
                Crypto::encrypt($message), json_encode($matchDetails, JSON_THROW_ON_ERROR),
            ]);
            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    private function normalized(string $value): string
    {
        $value = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) ?: $value;
        return preg_replace('/[^a-z0-9]+/', '', strtolower($value)) ?? '';
    }

    private function normalizedPhone(string $value): string
    {
        return preg_replace('/\D+/', '', $value) ?? '';
    }

    private function isValidPhone(string $phone): bool
    {
        return mb_strlen($phone) <= 40
            && preg_match('/^[0-9+()\/.\s-]+$/u', $phone) === 1
            && preg_match_all('/\d/', $phone) >= 6;
    }
}

