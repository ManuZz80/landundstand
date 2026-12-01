<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\VerificationService;
use App\Services\EggPublicationService;
use App\Services\DuplicateSubmissionService;
use App\Services\AdminDecisionReasonService;
use App\Services\TurnstileService;
use App\Services\StandNameService;
use App\Services\Mailer;
use App\Services\MailHistoryService;
use App\Services\MobileRouteService;
use App\Services\OperatorAccessService;
use App\Services\CoOperatorService;
use App\Services\StandUpdateService;
use App\Services\StandPhotoPolicy;
use App\Services\AdminStandService;
use App\Services\AdminAccountService;
use App\Services\AdminPasswordResetService;
use App\Services\UploadService;
use App\Services\FixedNewsService;
use App\Services\OrganicCertificationService;
use App\Support\Auth;
use App\Support\Csrf;
use App\Support\Crypto;
use App\Support\Database;
use App\Support\RateLimiter;
use App\Support\View;

final class AdminController
{
    public function loginForm(): void
    {
        if (Auth::check()) {
            header('Location: /admin', true, 303);
            return;
        }
        View::render('admin/login', ['error' => null], 'Administration');
    }

    public function login(): void
    {
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('admin_login', 8, 900)) {
            http_response_code(429);
            View::render('admin/login', ['error' => 'Anmeldung derzeit gesperrt. Bitte später erneut versuchen.'], 'Administration');
            return;
        }
        if (!TurnstileService::verify((string) ($_POST['cf-turnstile-response'] ?? ''), 'admin_login')) {
            http_response_code(422);
            View::render('admin/login', ['error' => 'Die Sicherheitsprüfung ist fehlgeschlagen. Bitte versuche es erneut.'], 'Administration');
            return;
        }
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM administrators WHERE email = ? AND is_active = 1 LIMIT 1');
        $stmt->execute([$email]);
        $admin = $stmt->fetch();
        $locked = $admin && $admin['locked_until'] && strtotime($admin['locked_until']) > time();
        if (!$admin || $locked || !password_verify((string) ($_POST['password'] ?? ''), $admin['password_hash'])) {
            if ($admin) {
                $pdo->prepare('UPDATE administrators SET failed_attempts = failed_attempts + 1, locked_until = IF(failed_attempts >= 4, DATE_ADD(NOW(), INTERVAL 15 MINUTE), locked_until) WHERE id = ?')->execute([$admin['id']]);
            }
            usleep(random_int(200000, 450000));
            http_response_code(422);
            View::render('admin/login', ['error' => 'E-Mail-Adresse oder Passwort ist nicht korrekt.'], 'Administration');
            return;
        }
        $pdo->prepare('UPDATE administrators SET failed_attempts = 0, locked_until = NULL, last_login_at = NOW() WHERE id = ?')->execute([$admin['id']]);
        Auth::login((int) $admin['id']);
        header('Location: /admin', true, 303);
    }

    public function forgotPasswordForm(): void
    {
        if (Auth::check()) {
            header('Location: /admin', true, 303);
            return;
        }
        View::render('admin/forgot-password', ['sent' => false, 'error' => null], 'Passwort vergessen');
    }

    public function requestPasswordReset(): void
    {
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        if (!Csrf::check($_POST['csrf_token'] ?? null)
            || !RateLimiter::allow('admin_password_reset', 5, 3600)
            || !RateLimiter::allowIdentity('admin_password_reset_account', $email, 3, 3600)) {
            http_response_code(429);
            View::render('admin/forgot-password', ['sent' => false, 'error' => 'Bitte versuche es später erneut.'], 'Passwort vergessen');
            return;
        }
        if (!TurnstileService::verify((string) ($_POST['cf-turnstile-response'] ?? ''), 'admin_password_reset_request')) {
            http_response_code(422);
            View::render('admin/forgot-password', ['sent' => false, 'error' => 'Die Sicherheitsprüfung ist fehlgeschlagen. Bitte versuche es erneut.'], 'Passwort vergessen');
            return;
        }

        $service = new AdminPasswordResetService();
        $request = null;
        try {
            $request = $service->createRequest($email);
            if ($request !== null) $service->sendRequest($request);
        } catch (\Throwable $exception) {
            if (is_array($request)) {
                try { $service->cancelRequest($request); }
                catch (\Throwable $cleanupException) { error_log('Administrator password reset cleanup failed: ' . $cleanupException->getCode()); }
            }
            error_log('Administrator password reset request failed: ' . $exception->getCode());
        }
        View::render('admin/forgot-password', ['sent' => true, 'error' => null], 'Passwort vergessen');
    }

    public function resetPasswordForm(string $token): void
    {
        header('Cache-Control: no-store, private');
        header('Referrer-Policy: no-referrer');
        $available = (new AdminPasswordResetService())->isAvailable($token);
        if (!$available) http_response_code(410);
        View::render('admin/reset-password', ['token' => $token, 'available' => $available, 'error' => null, 'completed' => false], 'Neues Passwort festlegen');
    }

    public function resetPassword(string $token): void
    {
        header('Cache-Control: no-store, private');
        header('Referrer-Policy: no-referrer');
        $service = new AdminPasswordResetService();
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allowIdentity('admin_password_reset_token', $token, 6, 3600)) {
            http_response_code(419);
            return;
        }
        try {
            $service->reset($token, (string) ($_POST['password'] ?? ''), (string) ($_POST['password_confirmation'] ?? ''));
            View::render('admin/reset-password', ['token' => $token, 'available' => false, 'error' => null, 'completed' => true], 'Passwort geändert');
        } catch (\DomainException $exception) {
            $available = $service->isAvailable($token);
            http_response_code($available ? 422 : 410);
            View::render('admin/reset-password', ['token' => $token, 'available' => $available, 'error' => $exception->getMessage(), 'completed' => false], 'Neues Passwort festlegen');
        }
    }

    public function logout(): void
    {
        if (Csrf::check($_POST['csrf_token'] ?? null)) {
            Auth::logout();
        }
        header('Location: /admin/login', true, 303);
    }

    public function dashboard(): void
    {
        Auth::requireAdmin();
        $pdo = Database::connection();
        $counts = [
            'published' => (int) $pdo->query("SELECT COUNT(*) FROM stands WHERE status = 'published'")->fetchColumn(),
            'review' => (int) $pdo->query("SELECT COUNT(*) FROM stands WHERE status IN ('submitted','operator_confirmation_pending','third_party_contact_required','operator_contacted','operator_consent_pending','operator_consent_received','admin_review')")->fetchColumn(),
            'reports' => (int) $pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'open'")->fetchColumn(),
            'inactive' => (int) $pdo->query("SELECT COUNT(*) FROM stands WHERE status = 'temporarily_inactive'")->fetchColumn(),
            'retention' => (int) $pdo->query("SELECT COUNT(*) FROM privacy_retention_reviews WHERE status = 'pending' AND due_at <= NOW()")->fetchColumn(),
            'updates' => (int) $pdo->query("SELECT COUNT(*) FROM stand_update_requests WHERE status IN ('awaiting_email','admin_review')")->fetchColumn(),
            'verifications' => (int) $pdo->query("SELECT COUNT(*) FROM stand_verifications WHERE status IN ('submitted','in_review')")->fetchColumn(),
            'bulk_imports' => (int) $pdo->query("SELECT (SELECT COUNT(*) FROM bulk_import_access_requests WHERE status = 'requested') + (SELECT COUNT(*) FROM bulk_import_batches WHERE status = 'submitted')")->fetchColumn(),
            'stand_reviews' => (int) $pdo->query("SELECT (SELECT COUNT(*) FROM stand_reviews WHERE status = 'pending') + (SELECT COUNT(*) FROM stand_review_reports WHERE status = 'open')")->fetchColumn(),
        ];
        $where = [];
        $params = [];
        $providerType = (int) ($_GET['provider_type'] ?? 0);
        $submissionKind = (string) ($_GET['submission_kind'] ?? '');
        $workflow = (string) ($_GET['workflow'] ?? '');
        $allowedWorkflows = ['review_pending', 'submitted', 'operator_confirmation_pending', 'third_party_contact_required', 'operator_contacted', 'operator_consent_pending', 'operator_consent_received', 'admin_review', 'published', 'rejected', 'temporarily_inactive', 'removed'];
        if (!in_array($workflow, $allowedWorkflows, true)) $workflow = '';
        $search = trim(mb_substr((string) ($_GET['q'] ?? ''), 0, 100));
        if ($search !== '') {
            $where[] = '(s.name LIKE ? OR s.locality LIKE ? OR s.postal_code LIKE ? OR s.public_id LIKE ?)';
            $term = '%' . $search . '%';
            array_push($params, $term, $term, $term, $term);
        }
        if ($providerType > 0) { $where[] = 's.provider_type_id = ?'; $params[] = $providerType; }
        if (in_array($submissionKind, ['self', 'third_party'], true)) { $where[] = 's.submission_kind = ?'; $params[] = $submissionKind; }
        if ($workflow === 'review_pending') {
            $where[] = "s.status IN ('submitted','operator_confirmation_pending','third_party_contact_required','operator_contacted','operator_consent_pending','operator_consent_received','admin_review')";
        } elseif ($workflow !== '') {
            $where[] = 's.status = ?';
            $params[] = $workflow;
        }
        $sql = "SELECT s.id, s.public_id, s.name, s.postal_code, s.locality, s.status, s.submission_kind, s.created_at, pt.public_label AS provider_type, (EXISTS(SELECT 1 FROM duplicate_submission_cases duplicate_case WHERE duplicate_case.candidate_stand_id = s.id AND duplicate_case.status = 'pending') OR (s.status = 'operator_confirmation_pending' AND EXISTS(SELECT 1 FROM operator_permissions candidate_permission JOIN stands existing ON existing.id <> s.id AND existing.submission_kind = 'self' AND existing.status NOT IN ('rejected','removed') AND existing.created_at < s.created_at AND existing.coordinates_address_fingerprint = s.coordinates_address_fingerprint JOIN operator_permissions existing_permission ON existing_permission.stand_id = existing.id AND existing_permission.role = 'owner' AND existing_permission.is_active = 1 AND existing_permission.email_lookup_hash = candidate_permission.email_lookup_hash WHERE candidate_permission.stand_id = s.id AND candidate_permission.role = 'owner' AND candidate_permission.is_active = 1))) AS possible_duplicate FROM stands s LEFT JOIN provider_types pt ON pt.id = s.provider_type_id" . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY s.created_at DESC LIMIT 100';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $stands = $stmt->fetchAll();
        $contactRequired = $pdo->query("SELECT id, name, locality, created_at FROM stands WHERE status = 'third_party_contact_required' ORDER BY created_at ASC LIMIT 25")->fetchAll();
        $openReports = $pdo->query("SELECT r.id, r.report_type, r.created_at, s.id AS stand_id, s.name AS stand_name, s.locality FROM reports r LEFT JOIN stands s ON s.id = r.stand_id WHERE r.status = 'open' ORDER BY (r.report_type = 'deletion') DESC, r.created_at DESC LIMIT 100")->fetchAll();
        $retentionReviews = $pdo->query("SELECT prr.id, prr.retention_rule, prr.due_at, s.id AS stand_id, s.name AS stand_name, s.locality, s.status FROM privacy_retention_reviews prr JOIN stands s ON s.id = prr.subject_id AND prr.subject_type = 'stand' WHERE prr.status = 'pending' AND prr.due_at <= NOW() ORDER BY prr.due_at ASC LIMIT 100")->fetchAll();
        $openUpdates = $pdo->query("SELECT r.id, r.status, r.requester_role, r.created_at, s.id AS stand_id, s.name AS stand_name, s.locality FROM stand_update_requests r JOIN stands s ON s.id = r.stand_id WHERE r.status IN ('awaiting_email','admin_review') ORDER BY (r.status = 'admin_review') DESC, r.created_at ASC LIMIT 100")->fetchAll();
        $providerTypes = $pdo->query('SELECT id, slug, public_label, is_active FROM provider_types ORDER BY sort_order, public_label')->fetchAll();
        $flash = $_SESSION['flash_admin_success'] ?? null;
        unset($_SESSION['flash_admin_success']);
        View::render('admin/dashboard', ['counts' => $counts, 'stands' => $stands, 'contactRequired' => $contactRequired, 'openReports' => $openReports, 'openUpdates' => $openUpdates, 'retentionReviews' => $retentionReviews, 'providerTypes' => $providerTypes, 'filters' => ['q' => $search, 'provider_type' => $providerType, 'submission_kind' => $submissionKind, 'workflow' => $workflow], 'flash' => $flash, 'isPrimaryAdmin' => Auth::isPrimaryAdmin()], 'Admin-Dashboard');
    }

    public function administrators(): void
    {
        Auth::requirePrimaryAdmin();
        $success = $_SESSION['flash_admin_account_success'] ?? null;
        $error = $_SESSION['flash_admin_account_error'] ?? null;
        $invitationUrl = $_SESSION['flash_admin_invitation_url'] ?? null;
        unset($_SESSION['flash_admin_account_success'], $_SESSION['flash_admin_account_error'], $_SESSION['flash_admin_invitation_url']);
        View::render('admin/administrators', [
            'administrators' => (new AdminAccountService())->list(),
            'currentAdminId' => (int) Auth::id(),
            'success' => $success,
            'error' => $error,
            'invitationUrl' => is_string($invitationUrl) ? $invitationUrl : null,
        ], 'Administratoren verwalten');
    }

    public function createAdministrator(): void
    {
        Auth::requirePrimaryAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('admin_accounts_' . Auth::id(), 8, 3600)) {
            http_response_code(419);
            return;
        }
        $service = new AdminAccountService();
        $invitation = null;
        try {
            $invitation = $service->createInvitation((int) Auth::id(), (string) ($_POST['email'] ?? ''), (string) ($_POST['display_name'] ?? ''));
            $_SESSION['flash_admin_invitation_url'] = $service->sendInvitation($invitation);
            $_SESSION['flash_admin_account_success'] = 'Der neue Administrationszugang wurde angelegt. Der sichere Abruflink wurde per E-Mail versendet.';
        } catch (\DomainException $exception) {
            $_SESSION['flash_admin_account_error'] = $exception->getMessage();
        } catch (\Throwable $exception) {
            if (is_array($invitation) && isset($invitation['id'])) {
                try { $service->cancelInvitation((int) Auth::id(), (int) $invitation['id']); }
                catch (\Throwable $cleanupException) { error_log('Administrator invitation cleanup failed: ' . $cleanupException->getCode()); }
            }
            error_log('Administrator creation failed: ' . $exception->getCode());
            $_SESSION['flash_admin_account_error'] = 'Der Administrationszugang konnte nicht angelegt oder die Einladung nicht versendet werden.';
        }
        header('Location: /admin/system/administratoren', true, 303);
    }

    public function passwordRetrievalForm(string $token): void
    {
        header('Cache-Control: no-store, private');
        header('Referrer-Policy: no-referrer');
        $available = (new AdminAccountService())->inspectPasswordRetrieval($token) !== null;
        if (!$available) http_response_code(410);
        View::render('admin/password-retrieval', ['token' => $token, 'available' => $available, 'credentials' => null], 'Administrationspasswort abrufen');
    }

    public function retrievePassword(string $token): void
    {
        header('Cache-Control: no-store, private');
        header('Referrer-Policy: no-referrer');
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allowIdentity('admin_password_retrieval', $token, 6, 3600)) {
            http_response_code(419);
            return;
        }
        $credentials = (new AdminAccountService())->consumePasswordRetrieval($token);
        if (!$credentials) http_response_code(410);
        View::render('admin/password-retrieval', ['token' => $token, 'available' => false, 'credentials' => $credentials], 'Administrationspasswort abrufen');
    }

    public function updateAdministratorStatus(int $id): void
    {
        Auth::requirePrimaryAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('admin_accounts_' . Auth::id(), 12, 3600)) {
            http_response_code(419);
            return;
        }
        $action = (string) ($_POST['action'] ?? '');
        if (!in_array($action, ['activate', 'deactivate'], true)) {
            http_response_code(422);
            return;
        }
        try {
            (new AdminAccountService())->setActive((int) Auth::id(), $id, $action === 'activate');
            $_SESSION['flash_admin_account_success'] = $action === 'activate' ? 'Der Administrationszugang wurde aktiviert.' : 'Der Administrationszugang wurde deaktiviert.';
        } catch (\DomainException $exception) {
            $_SESSION['flash_admin_account_error'] = $exception->getMessage();
        } catch (\Throwable $exception) {
            error_log('Administrator status update failed: ' . $exception->getCode());
            $_SESSION['flash_admin_account_error'] = 'Der Administrationszugang konnte nicht geändert werden.';
        }
        header('Location: /admin/system/administratoren', true, 303);
    }

    public function updateAdministratorName(int $id): void
    {
        Auth::requirePrimaryAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('admin_accounts_' . Auth::id(), 20, 3600)) {
            http_response_code(419);
            return;
        }
        try {
            (new AdminAccountService())->updateDisplayName((int) Auth::id(), $id, (string) ($_POST['display_name'] ?? ''));
            $_SESSION['flash_admin_account_success'] = 'Der Administratorname wurde gespeichert.';
        } catch (\DomainException $exception) {
            $_SESSION['flash_admin_account_error'] = $exception->getMessage();
        }
        header('Location: /admin/system/administratoren', true, 303);
    }

    public function deleteAdministrator(int $id): void
    {
        Auth::requirePrimaryAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null) || ($_POST['confirm_delete'] ?? '') !== '1' || !RateLimiter::allow('admin_accounts_' . Auth::id(), 12, 3600)) {
            http_response_code(419);
            return;
        }
        try {
            (new AdminAccountService())->delete((int) Auth::id(), $id);
            $_SESSION['flash_admin_account_success'] = 'Der Administrationszugang wurde dauerhaft gelöscht.';
        } catch (\DomainException $exception) {
            $_SESSION['flash_admin_account_error'] = $exception->getMessage();
        } catch (\Throwable $exception) {
            error_log('Administrator deletion failed: ' . $exception->getCode());
            $_SESSION['flash_admin_account_error'] = 'Der Administrationszugang konnte nicht gelöscht werden.';
        }
        header('Location: /admin/system/administratoren', true, 303);
    }

    public function showStand(int $id): void
    {
        Auth::requireAdmin();
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT s.*, pt.public_label AS provider_type, o.operator_name, o.email_encrypted, o.phone_encrypted, o.postal_address_encrypted, o.website_url, o.social_url, o.reporter_name_encrypted, o.reporter_first_name_encrypted, o.reporter_last_name_encrypted, o.reporter_email_encrypted, o.reporter_phone_encrypted, o.consent_status, o.contacted_at, o.consent_recorded_at, o.consent_location, o.consent_photos, o.consent_operator_details, o.internal_notes FROM stands s LEFT JOIN provider_types pt ON pt.id = s.provider_type_id LEFT JOIN stand_operators o ON o.stand_id = s.id WHERE s.id = ? LIMIT 1');
        $stmt->execute([$id]);
        $stand = $stmt->fetch();
        if (!$stand) { http_response_code(404); View::render('errors/404', [], 'Nicht gefunden'); return; }
        foreach (['email_encrypted' => 'operator_email', 'phone_encrypted' => 'operator_phone', 'postal_address_encrypted' => 'operator_address', 'reporter_name_encrypted' => 'reporter_name_legacy', 'reporter_first_name_encrypted' => 'reporter_first_name', 'reporter_last_name_encrypted' => 'reporter_last_name', 'reporter_email_encrypted' => 'reporter_email', 'reporter_phone_encrypted' => 'reporter_phone'] as $encrypted => $plain) {
            $stand[$plain] = Crypto::decrypt($stand[$encrypted] ?? null);
            unset($stand[$encrypted]);
        }
        $stand['reporter_name'] = trim(($stand['reporter_first_name'] ?? '') . ' ' . ($stand['reporter_last_name'] ?? '')) ?: ($stand['reporter_name_legacy'] ?? '');
        $stand['street_private'] = Crypto::decrypt($stand['street_private_encrypted'] ?? null);
        $stand['house_number_private'] = Crypto::decrypt($stand['house_number_private_encrypted'] ?? null);
        unset($stand['street_private_encrypted'], $stand['house_number_private_encrypted']);
        $history = $pdo->prepare("SELECT h.*, a.display_name AS actor_name, a.email AS actor_email FROM status_history h LEFT JOIN administrators a ON a.id = h.actor_id AND h.actor_type = 'admin' WHERE h.stand_id = ? ORDER BY h.created_at DESC");
        $history->execute([$id]);
        $categories = $pdo->prepare('SELECT c.id, c.slug, c.name, c.icon, sc.publication_status, sc.reviewed_at, sc.internal_decision FROM stand_categories sc JOIN categories c ON c.id = sc.category_id WHERE sc.stand_id = ? ORDER BY c.sort_order, c.name');
        $categories->execute([$id]);
        $currentCategories = $categories->fetchAll();
        $allCategories = $pdo->query('SELECT id, slug, name, icon FROM categories WHERE is_active = 1 ORDER BY sort_order, name')->fetchAll();
        $providerTypes = $pdo->query('SELECT id, public_label FROM provider_types WHERE is_active = 1 ORDER BY sort_order, public_label')->fetchAll();
        $eggConfirmations = $pdo->prepare('SELECT statement_version, status, confirmer_role, confirmed_at, revoked_at FROM egg_confirmations WHERE stand_id = ? ORDER BY id DESC');
        $eggConfirmations->execute([$id]);
        $operatorConfirmation = $pdo->prepare("SELECT COUNT(*) FROM operator_permissions WHERE stand_id = ? AND role = 'owner' AND email_verified_at IS NOT NULL AND is_active = 1");
        $operatorConfirmation->execute([$id]);
        $emailConfirmed = (int) $operatorConfirmation->fetchColumn() > 0;
        $manualConfirmationStmt = $pdo->prepare("SELECT a.metadata_json, a.created_at, administrator.display_name AS actor_name FROM audit_log a LEFT JOIN administrators administrator ON administrator.id = a.actor_id WHERE a.subject_type = 'stand' AND a.subject_id = ? AND a.event_type = 'operator_confirmation_manual' ORDER BY a.id DESC LIMIT 1");
        $manualConfirmationStmt->execute([$id]);
        $manualConfirmation = $manualConfirmationStmt->fetch() ?: null;
        if ($manualConfirmation) {
            $metadata = json_decode((string) ($manualConfirmation['metadata_json'] ?? ''), true);
            $manualConfirmation['channel'] = is_array($metadata) ? ($metadata['channel'] ?? '') : '';
            $manualConfirmation['reason'] = is_array($metadata) ? ($metadata['reason'] ?? '') : '';
        }
        $confirmationMailStatus = null;
        try {
            $mailStmt = MailHistoryService::database()->prepare("SELECT id, status, created_at, updated_at, error_message FROM email_history WHERE stand_id = ? AND category = 'registration' ORDER BY id DESC LIMIT 1");
            $mailStmt->execute([$id]);
            $confirmationMailStatus = $mailStmt->fetch() ?: null;
            if ($confirmationMailStatus) $confirmationMailStatus['label'] = MailHistoryService::STATUSES[$confirmationMailStatus['status']] ?? $confirmationMailStatus['status'];
        } catch (\Throwable) {
            $confirmationMailStatus = null;
        }
        $permission = $pdo->prepare("SELECT email_verified_at, verification_source, is_active FROM operator_permissions WHERE stand_id = ? AND role = 'owner' LIMIT 1");
        $permission->execute([$id]);
        $operatorPermission = $permission->fetch() ?: null;
        $removalStmt = $pdo->prepare('SELECT rr.* FROM stand_removal_requests rr WHERE rr.stand_id = ? ORDER BY rr.requested_at DESC');
        $removalStmt->execute([$id]);
        $removalRequests = $removalStmt->fetchAll();
        foreach ($removalRequests as &$request) {
            foreach (['requester_first_name_encrypted' => 'requester_first_name', 'requester_last_name_encrypted' => 'requester_last_name', 'operator_name_encrypted' => 'requested_operator_name', 'requester_email_encrypted' => 'requester_email', 'requester_phone_encrypted' => 'requester_phone', 'street_encrypted' => 'requested_street', 'house_number_encrypted' => 'requested_house_number', 'postal_code_encrypted' => 'requested_postal_code', 'locality_encrypted' => 'requested_locality', 'location_description_encrypted' => 'requested_location_description', 'message_encrypted' => 'requested_message'] as $encrypted => $plain) {
                $request[$plain] = Crypto::decrypt($request[$encrypted] ?? null);
                unset($request[$encrypted]);
            }
            $request['match_details'] = json_decode((string) ($request['match_details_json'] ?? '{}'), true) ?: [];
        }
        unset($request);
        $latestRemoval = $removalRequests[0] ?? null;
        $updateRequests = (new StandUpdateService())->requestsForStand($id);
        $photos = $pdo->prepare('SELECT id, width, height, alt_text FROM stand_photos WHERE stand_id = ? ORDER BY sort_order, id');
        $photos->execute([$id]);
        $news = $pdo->prepare('SELECT id, body, status, published_at FROM stand_news WHERE stand_id = ? ORDER BY published_at DESC, id DESC');
        $news->execute([$id]);
        $currentVerificationStmt = $pdo->prepare("SELECT v.*, a.display_name AS actor_name, a.email AS actor_email FROM stand_verifications v LEFT JOIN administrators a ON a.id = v.reviewer_id WHERE v.stand_id = ? ORDER BY v.id DESC LIMIT 1");
        $currentVerificationStmt->execute([$id]);
        $currentVerification = $currentVerificationStmt->fetch() ?: null;
        $verificationHistoryStmt = $pdo->prepare("SELECT h.*, v.source, v.proof_file_name, a.display_name AS actor_name, a.email AS actor_email FROM verification_history h JOIN stand_verifications v ON v.id = h.verification_id LEFT JOIN administrators a ON a.id = h.actor_id AND h.actor_type = 'admin' WHERE v.stand_id = ? ORDER BY h.created_at DESC, h.id DESC");
        $verificationHistoryStmt->execute([$id]);
        $verificationHistory = $verificationHistoryStmt->fetchAll();
        $mobileRouteStops = (new MobileRouteService())->forStand($id);
        $organicService = new OrganicCertificationService();
        $organicCertification = $organicService->current($id);
        $organicConfirmations = $organicService->confirmations($id);
        $organicHistory = $organicService->history($id);
        $reportsStmt = $pdo->prepare("SELECT id, report_type, message, status, created_at FROM reports WHERE stand_id = ? AND status IN ('open','in_review') ORDER BY created_at DESC, id DESC");
        $reportsStmt->execute([$id]);
        $standReports = $reportsStmt->fetchAll();
        $deletableStatuses = ['draft', 'submitted', 'operator_confirmation_pending', 'third_party_contact_required', 'operator_contacted', 'operator_consent_pending', 'operator_consent_received', 'admin_review', 'rejected'];
        $statusError = $_SESSION['flash_admin_status_error'] ?? null;
        $statusSuccess = $_SESSION['flash_admin_status_success'] ?? null;
        unset($_SESSION['flash_admin_status_error'], $_SESSION['flash_admin_status_success']);
        View::render('admin/stand', ['stand' => $stand, 'history' => $history->fetchAll(), 'verificationHistory' => $verificationHistory, 'currentVerification' => $currentVerification, 'categories' => $currentCategories, 'allCategories' => $allCategories, 'selectedCategoryIds' => array_map(static fn (array $category): int => (int) $category['id'], $currentCategories), 'providerTypes' => $providerTypes, 'photos' => $photos->fetchAll(), 'news' => $news->fetchAll(), 'mobileRouteStops' => $mobileRouteStops, 'organicCertification' => $organicCertification, 'organicConfirmations' => $organicConfirmations, 'organicHistory' => $organicHistory, 'standReports' => $standReports, 'operatorPermission' => $operatorPermission, 'operatorAssignments' => (new CoOperatorService())->listForStand($id), 'eggConfirmations' => $eggConfirmations->fetchAll(), 'removalRequests' => $removalRequests, 'latestRemoval' => $latestRemoval, 'updateRequests' => $updateRequests, 'duplicateCases' => (new DuplicateSubmissionService())->casesForAdmin($id), 'emailConfirmed' => $emailConfirmed, 'manualConfirmation' => $manualConfirmation, 'confirmationMailStatus' => $confirmationMailStatus, 'canManualConfirm' => Auth::isPrimaryAdmin() && $manualConfirmation === null, 'canDelete' => in_array($stand['status'], $deletableStatuses, true), 'statusError' => $statusError, 'statusSuccess' => $statusSuccess, 'eggReasons' => AdminDecisionReasonService::eggReasons(), 'standStatusReasons' => AdminDecisionReasonService::statusReasons()], 'Eintrag prüfen');
    }

    public function updateOrganicCertification(int $id): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null)) { http_response_code(419); return; }
        $action = (string) ($_POST['action'] ?? '');
        $blocked = $action === 'block';
        if (!in_array($action, ['block', 'unblock'], true)) { http_response_code(422); return; }
        try {
            (new OrganicCertificationService())->setAdminBlocked($id, $blocked, (int) Auth::id(), (string) ($_POST['reason'] ?? ''));
            $reportId = (int) ($_POST['report_id'] ?? 0);
            if ($reportId > 0) {
                $stmt = Database::connection()->prepare("UPDATE reports SET status = 'resolved' WHERE id = ? AND stand_id = ? AND report_type = 'organic_info' AND status IN ('open','in_review')");
                $stmt->execute([$reportId, $id]);
            }
            $_SESSION['flash_admin_status_success'] = $blocked ? 'Die Bio-Kennzeichnung wurde gesperrt.' : 'Die administrative Bio-Sperre wurde aufgehoben.';
        } catch (\DomainException $exception) {
            $_SESSION['flash_admin_status_error'] = $exception->getMessage();
        }
        header('Location: /admin/stands/' . $id . '#bio-zertifizierung', true, 303);
    }

    public function reviewReport(int $standId, int $reportId): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null)) { http_response_code(419); return; }
        $status = (string) ($_POST['decision'] ?? '') === 'reject' ? 'rejected' : 'resolved';
        $stmt = Database::connection()->prepare("UPDATE reports SET status = ? WHERE id = ? AND stand_id = ? AND report_type <> 'deletion' AND status IN ('open','in_review')");
        $stmt->execute([$status, $reportId, $standId]);
        $_SESSION['flash_admin_status_success'] = $stmt->rowCount() === 1 ? 'Die Meldung wurde bearbeitet.' : 'Die Meldung war nicht mehr offen.';
        header('Location: /admin/stands/' . $standId . '#offene-meldungen', true, 303);
    }

    public function inviteCoOperator(int $id): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('admin_co_operator_' . $id, 10, 3600)) { http_response_code(419); return; }
        try {
            $service = new CoOperatorService();
            $invitation = $service->inviteByAdmin($id, (string) ($_POST['email'] ?? ''), (int) Auth::id());
            $service->sendInvitation($invitation);
            $_SESSION['flash_admin_status_success'] = 'Die Einladung an den Mitbetreiber wurde versendet.';
        } catch (\DomainException $exception) { $_SESSION['flash_admin_status_error'] = $exception->getMessage(); }
        catch (\Throwable $exception) { error_log('Admin co-operator invitation failed: ' . $exception->getCode()); $_SESSION['flash_admin_status_error'] = 'Die Einladung konnte nicht versendet werden.'; }
        header('Location: /admin/stands/' . $id . '#gemeinsam', true, 303);
    }

    public function resendCoOperator(int $id): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('admin_co_operator_resend_' . $id, 6, 3600)) { http_response_code(419); return; }
        try {
            $service = new CoOperatorService();
            $invitation = $service->resendByAdmin($id, (int) ($_POST['permission_id'] ?? 0), (int) Auth::id());
            $service->sendInvitation($invitation);
            $_SESSION['flash_admin_status_success'] = 'Die Einladung wurde erneut versendet.';
        } catch (\DomainException $exception) { $_SESSION['flash_admin_status_error'] = $exception->getMessage(); }
        catch (\Throwable $exception) { error_log('Admin co-operator resend failed: ' . $exception->getCode()); $_SESSION['flash_admin_status_error'] = 'Die Einladung konnte nicht versendet werden.'; }
        header('Location: /admin/stands/' . $id . '#gemeinsam', true, 303);
    }

    public function removeCoOperator(int $id): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null) || ($_POST['confirm_remove'] ?? '') !== '1') { http_response_code(419); return; }
        try {
            (new CoOperatorService())->removeByAdmin($id, (int) ($_POST['permission_id'] ?? 0), (int) Auth::id());
            $_SESSION['flash_admin_status_success'] = 'Der Zugang des Mitbetreibers wurde entfernt.';
        } catch (\DomainException $exception) {
            $_SESSION['flash_admin_status_error'] = $exception->getMessage();
        } catch (\Throwable $exception) {
            error_log('Admin co-operator removal failed: ' . $exception->getCode());
            $_SESSION['flash_admin_status_error'] = 'Der Zugang konnte nicht entfernt werden.';
        }
        header('Location: /admin/stands/' . $id . '#gemeinsam', true, 303);
    }

    public function removeNews(int $id, int $newsId): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null)) { http_response_code(419); return; }
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            (new FixedNewsService($pdo))->clearOnRemoval($id, $newsId);
            $find = $pdo->prepare("SELECT image_file_name FROM stand_news WHERE id = ? AND stand_id = ? AND status = 'published'");
            $find->execute([$newsId, $id]);
            $file = $find->fetchColumn();
            $pdo->prepare("UPDATE stand_news SET status = 'removed', is_fixed = 0, image_file_name = NULL, image_mime_type = NULL, image_width = NULL, image_height = NULL WHERE id = ? AND stand_id = ?")->execute([$newsId, $id]);
            $pdo->prepare('DELETE FROM stand_news_likes WHERE news_id = ?')->execute([$newsId]);
            $pdo->prepare("UPDATE notification_queue SET status = 'cancelled' WHERE news_id = ? AND status IN ('pending', 'processing')")->execute([$newsId]);
            $pdo->commit();
            if ($file && !UploadService::deletePublicFile((string) $file)) error_log('News image cleanup failed after administrative removal.');
        } catch (\Throwable $exception) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $exception; }
        $_SESSION['flash_admin_status_success'] = 'Die Neuigkeit wurde administrativ entfernt.';
        header('Location: /admin/stands/' . $id, true, 303);
    }

    public function authorizeOperator(int $id): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null) || ($_POST['confirm_assignment'] ?? '') !== '1') { http_response_code(419); return; }
        $pdo = Database::connection();
        $stmt = $pdo->prepare("SELECT o.email_encrypted, o.consent_status, EXISTS(SELECT 1 FROM operator_confirmations c WHERE c.stand_id = s.id AND c.confirmed_at IS NOT NULL AND c.expires_at >= c.confirmed_at) AS prior_confirmation FROM stands s JOIN stand_operators o ON o.stand_id = s.id WHERE s.id = ? LIMIT 1");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row || (!$row['prior_confirmation'] && $row['consent_status'] !== 'received')) {
            $_SESSION['flash_admin_status_error'] = 'Eine belastbare Betreiberbestätigung oder dokumentierte administrative Besitzprüfung fehlt.';
        } else {
            $email = OperatorAccessService::normalizeEmail(Crypto::decrypt((string) $row['email_encrypted']));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new \DomainException('Keine gültige Betreiber-E-Mail-Adresse vorhanden.');
            $pdo->prepare("INSERT INTO operator_permissions (stand_id, email_encrypted, email_lookup_hash, email_verified_at, verification_source) VALUES (?, ?, ?, NOW(), 'admin') ON DUPLICATE KEY UPDATE email_encrypted = VALUES(email_encrypted), email_lookup_hash = VALUES(email_lookup_hash), email_verified_at = NOW(), verification_source = 'admin', is_active = 1")->execute([$id, Crypto::encrypt($email), OperatorAccessService::emailHash($email)]);
            $pdo->prepare("INSERT INTO audit_log (event_type, actor_type, actor_id, subject_type, subject_id) VALUES ('operator_permission_authorized', 'admin', ?, 'stand', ?)")->execute([Auth::id(), $id]);
            $_SESSION['flash_admin_status_success'] = 'Die Betreiberzuordnung wurde für Magic Links freigegeben.';
        }
        header('Location: /admin/stands/' . $id, true, 303);
    }

    public function confirmOperatorManually(int $id): void
    {
        Auth::requirePrimaryAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null)) { http_response_code(419); return; }
        $channel = (string) ($_POST['verification_channel'] ?? '');
        $reason = trim((string) ($_POST['verification_reason'] ?? ''));
        if (!in_array($channel, ['phone', 'other'], true) || mb_strlen($reason) < 10 || mb_strlen($reason) > 500 || ($_POST['confirm_manual_verification'] ?? '') !== '1') {
            $_SESSION['flash_admin_status_error'] = 'Bitte dokumentiere den Prüfweg und eine nachvollziehbare Begründung und bestätige die administrative Freischaltung.';
            header('Location: /admin/stands/' . $id, true, 303);
            return;
        }
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT s.status, s.submission_kind, o.reporter_phone_encrypted, (SELECT COUNT(*) FROM operator_confirmations confirmation WHERE confirmation.stand_id = s.id AND confirmation.confirmed_at IS NOT NULL) AS confirmed, (SELECT COUNT(*) FROM duplicate_submission_cases duplicate_case WHERE duplicate_case.candidate_stand_id = s.id AND duplicate_case.status = 'pending') AS duplicate_pending FROM stands s LEFT JOIN stand_operators o ON o.stand_id = s.id WHERE s.id = ? LIMIT 1 FOR UPDATE");
            $stmt->execute([$id]);
            $stand = $stmt->fetch();
            if (!$stand || $stand['submission_kind'] !== 'self') throw new \DomainException('Die administrative Bestätigung ist nur für eine offene Eigenmeldung möglich.');
            if ((int) $stand['confirmed'] > 0) throw new \DomainException('Für diese Meldung liegt bereits eine Bestätigung vor.');
            if ((int) $stand['duplicate_pending'] > 0) throw new \DomainException('Die offene Doppelmeldung muss zuerst geklärt werden.');
            if ($channel === 'phone' && !filter_var(Crypto::decrypt($stand['reporter_phone_encrypted'] ?? null), FILTER_SANITIZE_NUMBER_INT)) throw new \DomainException('Für die telefonische Klärung ist keine Telefonnummer gespeichert.');

            $now = date('Y-m-d H:i:s');
            $pdo->prepare('UPDATE operator_confirmations SET expires_at = NOW() WHERE stand_id = ? AND confirmed_at IS NULL')->execute([$id]);
            $pdo->prepare('INSERT INTO operator_confirmations (stand_id, token_hash, expires_at, confirmed_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 SECOND), NOW())')
                ->execute([$id, hash('sha256', random_bytes(32))]);
            $pdo->prepare('DELETE FROM operator_confirmation_lifecycles WHERE stand_id = ?')->execute([$id]);
            if ($stand['status'] === 'operator_confirmation_pending') {
                $pdo->prepare("UPDATE stands SET status = 'admin_review' WHERE id = ?")->execute([$id]);
                $pdo->prepare("INSERT INTO status_history (stand_id, old_status, new_status, reason, actor_type, actor_id) VALUES (?, 'operator_confirmation_pending', 'admin_review', ?, 'admin', ?)")
                    ->execute([$id, 'Besitzprüfung administrativ dokumentiert: ' . $reason, Auth::id()]);
            }
            $pdo->prepare("INSERT INTO audit_log (event_type, actor_type, actor_id, subject_type, subject_id, metadata_json) VALUES ('operator_confirmation_manual', 'admin', ?, 'stand', ?, JSON_OBJECT('channel', ?, 'reason', ?, 'confirmed_at', ?))")
                ->execute([Auth::id(), $id, $channel, $reason, $now]);
            $pdo->commit();
            $_SESSION['flash_admin_status_success'] = 'Die telefonische oder anderweitige Besitzprüfung wurde dokumentiert. Der Stand kann jetzt administrativ geprüft werden; die E-Mail-Adresse gilt dadurch nicht als zugestellt oder bestätigt.';
        } catch (\DomainException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $_SESSION['flash_admin_status_error'] = $exception->getMessage();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Manual operator confirmation failed: ' . $exception->getCode());
            $_SESSION['flash_admin_status_error'] = 'Die administrative Besitzprüfung konnte nicht gespeichert werden.';
        }
        header('Location: /admin/stands/' . $id, true, 303);
    }

    public function updateDetails(int $id): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null)) { http_response_code(419); return; }
        try {
            (new AdminStandService())->update($id, $_POST, (int) Auth::id());
            $_SESSION['flash_admin_status_success'] = 'Die Stammdaten des Standes wurden gespeichert.';
        } catch (\DomainException | \InvalidArgumentException $exception) {
            $_SESSION['flash_admin_status_error'] = $exception->getMessage();
        }
        header('Location: /admin/stands/' . $id, true, 303);
    }

    public function updateVerificationStatus(int $id): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null)) { http_response_code(419); return; }
        try {
            $reason = VerificationService::resolveDecisionReason($_POST['reason_choice'] ?? '', $_POST['reason_custom'] ?? '');
            (new VerificationService())->setStandStatus($id, (string) ($_POST['verification_status'] ?? ''), $reason);
            $_SESSION['flash_admin_status_success'] = ($_POST['verification_status'] ?? '') === 'verified'
                ? 'Der Stand ist jetzt als verifiziert gekennzeichnet.'
                : 'Die Verifizierung des Standes wurde aufgehoben.';
        } catch (\DomainException | \InvalidArgumentException $exception) {
            $_SESSION['flash_admin_status_error'] = $exception->getMessage();
        }
        header('Location: /admin/stands/' . $id, true, 303);
    }

    public function deletePhoto(int $id, int $photoId): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null)) { http_response_code(419); return; }
        if (($_POST['confirm_delete'] ?? '') !== '1') {
            $_SESSION['flash_admin_status_error'] = 'Bitte bestätige die endgültige Löschung des Bildes.';
            header('Location: /admin/stands/' . $id, true, 303);
            return;
        }
        $pdo = Database::connection();
        $originalPath = null;
        $quarantinePath = null;
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT id, file_name FROM stand_photos WHERE id = ? AND stand_id = ? FOR UPDATE');
            $stmt->execute([$photoId, $id]);
            $photo = $stmt->fetch();
            if (!$photo) throw new \DomainException('Das Bild wurde nicht gefunden oder gehört nicht zu diesem Stand.');
            if (!preg_match('#^\d{4}/\d{2}/[a-f0-9]{48}\.webp$#', (string) $photo['file_name'])) throw new \DomainException('Der gespeicherte Bildpfad ist ungültig.');
            $originalPath = BASE_PATH . '/storage/uploads/' . $photo['file_name'];
            if (is_file($originalPath)) {
                $quarantinePath = $originalPath . '.delete-' . bin2hex(random_bytes(8));
                if (!rename($originalPath, $quarantinePath)) throw new \RuntimeException('Das Bild konnte nicht zum Löschen vorbereitet werden.');
            }
            $pdo->prepare('DELETE FROM stand_photos WHERE id = ? AND stand_id = ?')->execute([$photoId, $id]);
            $pdo->prepare("INSERT INTO audit_log (event_type, actor_type, actor_id, subject_type, subject_id, metadata_json) VALUES ('stand_photo_deleted', 'admin', ?, 'stand', ?, JSON_OBJECT('photo_id', ?))")->execute([Auth::id(), $id, $photoId]);
            $pdo->commit();
            if ($quarantinePath !== null && is_file($quarantinePath) && !@unlink($quarantinePath)) error_log('Stand photo cleanup failed after admin deletion.');
            if (!UploadService::deletePublicDerivatives((string) $photo['file_name'])) error_log('Stand photo thumbnail cleanup failed after admin deletion.');
            $_SESSION['flash_admin_status_success'] = 'Das Standfoto wurde endgültig gelöscht.';
        } catch (\DomainException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($quarantinePath !== null && $originalPath !== null && is_file($quarantinePath)) @rename($quarantinePath, $originalPath);
            $_SESSION['flash_admin_status_error'] = $exception->getMessage();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($quarantinePath !== null && $originalPath !== null && is_file($quarantinePath)) @rename($quarantinePath, $originalPath);
            throw $exception;
        }
        header('Location: /admin/stands/' . $id, true, 303);
    }

    public function rotatePhoto(int $id, int $photoId): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null)) { http_response_code(419); return; }
        $direction = (string) ($_POST['direction'] ?? '');
        $pdo = Database::connection();
        $fileName = null;
        $rotatedFileName = null;
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT file_name FROM stand_photos WHERE id = ? AND stand_id = ? FOR UPDATE');
            $stmt->execute([$photoId, $id]);
            $fileName = $stmt->fetchColumn();
            if (!is_string($fileName)) throw new \DomainException('Das Bild wurde nicht gefunden oder gehört nicht zu diesem Stand.');
            $dimensions = UploadService::rotatePublicFile($fileName, $direction);
            $rotatedFileName = $dimensions['file_name'];
            $pdo->prepare('UPDATE stand_photos SET file_name = ?, width = ?, height = ? WHERE id = ? AND stand_id = ?')->execute([$rotatedFileName, $dimensions['width'], $dimensions['height'], $photoId, $id]);
            $pdo->prepare("INSERT INTO audit_log (event_type, actor_type, actor_id, subject_type, subject_id, metadata_json) VALUES ('stand_photo_rotated', 'admin', ?, 'stand', ?, JSON_OBJECT('photo_id', ?, 'direction', ?))")->execute([Auth::id(), $id, $photoId, $direction]);
            $pdo->commit();
            if (!UploadService::deletePublicFile($fileName)) error_log('Original stand photo cleanup failed after admin rotation.');
            $_SESSION['flash_admin_status_success'] = 'Das Standfoto wurde gedreht.';
        } catch (\DomainException | \InvalidArgumentException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($rotatedFileName !== null) UploadService::deletePublicFile($rotatedFileName);
            $_SESSION['flash_admin_status_error'] = $exception->getMessage();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($rotatedFileName !== null) UploadService::deletePublicFile($rotatedFileName);
            throw $exception;
        }
        header('Location: /admin/stands/' . $id, true, 303);
    }

    public function uploadPhoto(int $id): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null)) { http_response_code(419); return; }
        $photo = null;
        try {
            $photo = (new UploadService())->process($_FILES['photo'] ?? []);
            $pdo = Database::connection();
            $pdo->beginTransaction();
            try {
                $standStmt = $pdo->prepare('SELECT id, name FROM stands WHERE id = ? FOR UPDATE');
                $standStmt->execute([$id]);
                $stand = $standStmt->fetch();
                if (!$stand) throw new \DomainException('Der Stand wurde nicht gefunden.');
                $countStmt = $pdo->prepare('SELECT COUNT(*) FROM stand_photos WHERE stand_id = ?');
                $countStmt->execute([$id]);
                if ((int) $countStmt->fetchColumn() >= StandPhotoPolicy::MAX_PHOTOS) throw new \DomainException('Ein Stand darf höchstens ' . StandPhotoPolicy::MAX_PHOTOS . ' veröffentlichte Fotos haben.');
                $sortStmt = $pdo->prepare('SELECT COALESCE(MAX(sort_order), -1) + 1 FROM stand_photos WHERE stand_id = ?');
                $sortStmt->execute([$id]);
                $sortOrder = (int) $sortStmt->fetchColumn();
                $insert = $pdo->prepare('INSERT INTO stand_photos (stand_id, file_name, mime_type, width, height, alt_text, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)');
                $insert->execute([$id, $photo['file_name'], $photo['mime_type'], $photo['width'], $photo['height'], 'Foto von ' . $stand['name'], $sortOrder]);
                $photoId = (int) $pdo->lastInsertId();
                $pdo->prepare("INSERT INTO audit_log (event_type, actor_type, actor_id, subject_type, subject_id, metadata_json) VALUES ('stand_photo_uploaded', 'admin', ?, 'stand', ?, JSON_OBJECT('photo_id', ?))")->execute([Auth::id(), $id, $photoId]);
                $pdo->commit();
                $_SESSION['flash_admin_status_success'] = 'Das Bild wurde verarbeitet und als WebP hinzugefügt.';
            } catch (\Throwable $exception) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                throw $exception;
            }
        } catch (\DomainException | \InvalidArgumentException $exception) {
            if ($photo !== null) @unlink(BASE_PATH . '/storage/uploads/' . $photo['file_name']);
            $_SESSION['flash_admin_status_error'] = $exception->getMessage();
        } catch (\Throwable $exception) {
            if ($photo !== null) @unlink(BASE_PATH . '/storage/uploads/' . $photo['file_name']);
            throw $exception;
        }
        header('Location: /admin/stands/' . $id, true, 303);
    }

    public function reviewRemoval(int $id): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null)) { http_response_code(419); return; }
        $action = (string) ($_POST['action'] ?? '');
        $reason = trim((string) ($_POST['reason'] ?? ''));
        if (!in_array($action, ['approve', 'reject'], true) || $reason === '' || mb_strlen($reason) > 500) {
            $_SESSION['flash_admin_status_error'] = 'Bitte wähle eine Entscheidung und gib eine kurze Begründung an.';
            header('Location: /admin/stands/' . $id, true, 303);
            return;
        }
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $find = $pdo->prepare("SELECT rr.id, rr.report_id, rr.previous_status, rr.verification_status, s.status FROM stand_removal_requests rr JOIN stands s ON s.id = rr.stand_id WHERE rr.stand_id = ? AND rr.verification_status = 'pending_review' ORDER BY rr.requested_at DESC LIMIT 1 FOR UPDATE");
            $find->execute([$id]);
            $request = $find->fetch();
            if (!$request) throw new \DomainException('Es liegt keine offene Löschanfrage vor.');
            if ($action === 'approve') {
                $pdo->prepare("UPDATE stand_removal_requests SET verification_status = 'awaiting_final_deletion', deletion_eligible_at = DATE_ADD(NOW(), INTERVAL 14 DAY), reviewed_by = ?, reviewed_at = NOW() WHERE id = ?")->execute([Auth::id(), $request['id']]);
                $pdo->prepare("UPDATE reports SET status = 'resolved' WHERE id = ?")->execute([$request['report_id']]);
                $pdo->prepare("UPDATE stands SET status = 'removed' WHERE id = ?")->execute([$id]);
                $pdo->prepare("INSERT INTO status_history (stand_id, old_status, new_status, reason, actor_type, actor_id) VALUES (?, ?, 'removed', ?, 'admin', ?)")->execute([$id, $request['status'], $reason, Auth::id()]);
                $_SESSION['flash_admin_status_success'] = 'Die Löschanfrage wurde manuell freigegeben. Der Stand ist jetzt nicht mehr öffentlich und bleibt zunächst wiederherstellbar.';
            } else {
                $pdo->prepare("UPDATE stand_removal_requests SET verification_status = 'rejected', reviewed_by = ?, reviewed_at = NOW() WHERE id = ?")->execute([Auth::id(), $request['id']]);
                $pdo->prepare("UPDATE reports SET status = 'rejected' WHERE id = ?")->execute([$request['report_id']]);
                $_SESSION['flash_admin_status_success'] = 'Die Löschanfrage wurde abgelehnt. Der Stand bleibt unverändert.';
            }
            $pdo->commit();
        } catch (\DomainException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $_SESSION['flash_admin_status_error'] = $exception->getMessage();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
        header('Location: /admin/stands/' . $id, true, 303);
    }

    public function restoreRemoval(int $id): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null)) { http_response_code(419); return; }
        $reason = trim((string) ($_POST['reason'] ?? ''));
        if ($reason === '' || mb_strlen($reason) > 500) {
            $_SESSION['flash_admin_status_error'] = 'Bitte gib eine kurze Begründung für die Wiederherstellung an.';
            header('Location: /admin/stands/' . $id, true, 303);
            return;
        }
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $find = $pdo->prepare("SELECT rr.id, rr.previous_status, s.status FROM stand_removal_requests rr JOIN stands s ON s.id = rr.stand_id WHERE rr.stand_id = ? AND rr.verification_status = 'awaiting_final_deletion' ORDER BY rr.requested_at DESC LIMIT 1 FOR UPDATE");
            $find->execute([$id]);
            $request = $find->fetch();
            if (!$request || $request['status'] !== 'removed') throw new \DomainException('Dieser Stand kann nicht aus einer Löschvormerkung wiederhergestellt werden.');
            $restoreStatus = in_array($request['previous_status'], ['published', 'admin_review', 'temporarily_inactive'], true) ? $request['previous_status'] : 'admin_review';
            $pdo->prepare("UPDATE stand_removal_requests SET verification_status = 'restored', restored_at = NOW(), reviewed_by = ?, reviewed_at = NOW() WHERE id = ?")->execute([Auth::id(), $request['id']]);
            $pdo->prepare('UPDATE stands SET status = ? WHERE id = ?')->execute([$restoreStatus, $id]);
            $pdo->prepare("INSERT INTO status_history (stand_id, old_status, new_status, reason, actor_type, actor_id) VALUES (?, 'removed', ?, ?, 'admin', ?)")->execute([$id, $restoreStatus, $reason, Auth::id()]);
            $pdo->commit();
            $_SESSION['flash_admin_status_success'] = 'Der Stand wurde manuell wiederhergestellt.';
        } catch (\DomainException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $_SESSION['flash_admin_status_error'] = $exception->getMessage();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
        header('Location: /admin/stands/' . $id, true, 303);
    }

    public function resendConfirmation(int $id): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null)) { http_response_code(419); return; }
        if (!RateLimiter::allow('admin_confirmation_resend_' . $id, 3, 3600)) {
            $_SESSION['flash_admin_status_error'] = 'Die Bestätigungs-E-Mail wurde kürzlich bereits mehrfach versendet. Bitte später erneut versuchen.';
            header('Location: /admin/stands/' . $id, true, 303);
            return;
        }
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT s.name, s.submission_kind, o.reporter_email_encrypted, owner.email_verified_at, (SELECT COUNT(*) FROM duplicate_submission_cases duplicate_case WHERE duplicate_case.candidate_stand_id = s.id AND duplicate_case.status = 'pending') AS duplicate_pending FROM stands s LEFT JOIN stand_operators o ON o.stand_id = s.id LEFT JOIN operator_permissions owner ON owner.stand_id = s.id AND owner.role = 'owner' AND owner.is_active = 1 WHERE s.id = ? LIMIT 1 FOR UPDATE");
            $stmt->execute([$id]);
            $stand = $stmt->fetch();
            $email = $stand ? Crypto::decrypt($stand['reporter_email_encrypted'] ?? null) : null;
            if ($stand && (int) $stand['duplicate_pending'] > 0) throw new \DomainException('Für diese mögliche Doppelmeldung muss der Betreiber den Klärungslink verwenden.');
            if (!$stand || $stand['submission_kind'] !== 'self' || $stand['email_verified_at'] !== null || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new \DomainException('Für diesen Eintrag kann keine Bestätigungs-E-Mail erneut versendet werden.');
            }
            $token = bin2hex(random_bytes(32));
            $insert = $pdo->prepare('INSERT INTO operator_confirmations (stand_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 72 HOUR))');
            $insert->execute([$id, hash('sha256', $token)]);
            $confirmationId = (int) $pdo->lastInsertId();
            $url = \App\Support\Config::publicUrl() . '/bestaetigen/' . $token;
            (new Mailer())->sendTemplated($email,
            'Bestätigungslink für deinen Verkaufsstand',
            'Verkaufsstand bestätigen',
            ["Bitte bestätige deine Meldung „{$stand['name']}“.", 'Die Bestätigung bleibt 72 Stunden offen. Ist sie nach 24 Stunden noch nicht erfolgt, erhältst du automatisch eine Reminder-E-Mail mit einem neuen Link.'],
            'E-Mail-Adresse bestätigen',
            $url,
            ['history' => ['stand_id' => $id, 'category' => 'registration', 'reason' => 'Registrierungsbestätigung erneut angefordert']]);
            $pdo->prepare('UPDATE operator_confirmations SET expires_at = NOW() WHERE stand_id = ? AND confirmed_at IS NULL AND id <> ?')->execute([$id, $confirmationId]);
            $pdo->prepare("INSERT INTO operator_confirmation_lifecycles (stand_id, reminder_due_at) VALUES (?, DATE_ADD(NOW(), INTERVAL 24 HOUR)) ON DUPLICATE KEY UPDATE reminder_due_at = VALUES(reminder_due_at), reminder_claimed_at = NULL, reminder_sent_at = NULL, delete_after = NULL, attempts = 0, last_error_code = NULL")->execute([$id]);
            $pdo->commit();
            $_SESSION['flash_admin_status_success'] = 'Die Bestätigungs-E-Mail wurde erneut versendet. Die Bestätigung bleibt 72 Stunden offen; nach 24 Stunden folgt bei Bedarf automatisch eine Reminder-E-Mail.';
        } catch (\DomainException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $_SESSION['flash_admin_status_error'] = $exception->getMessage();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Confirmation resend failed: ' . $exception->getMessage());
            $_SESSION['flash_admin_status_error'] = 'Die Bestätigungs-E-Mail konnte nicht versendet werden. Bitte prüfe die Mail-Einstellungen und versuche es erneut.';
        }
        header('Location: /admin/stands/' . $id, true, 303);
    }

    public function reviewLegacyDuplicate(int $id): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('admin_duplicate_review_' . $id, 8, 3600)) { http_response_code(419); return; }
        $existingStandId = (int) ($_POST['existing_stand_id'] ?? 0);
        $action = (string) ($_POST['action'] ?? '');
        $service = new DuplicateSubmissionService();
        $prepared = null;
        $mailSent = false;
        try {
            if ($action === 'contact') {
                $prepared = $service->prepareAdminClarification($id, $existingStandId, (int) Auth::id());
                (new Mailer())->sendTemplated($prepared['email'],
            'Land & Stand – Bitte kläre deine zweite Standmeldung',
            'Mögliche Doppelmeldung gefunden',
            [
                        "Für dieselbe Betreiber-E-Mail und denselben Standort gibt es bereits den Stand „{$prepared['existing_name']}“.",
                        "Bitte teile uns mit, ob „{$prepared['candidate_name']}“ den bestehenden Eintrag korrigieren soll, ob es wirklich zwei getrennte Stände gibt oder ob die neue Meldung gelöscht werden kann.",
                        'Der Klärungslink ist 72 Stunden gültig. Wenn deine Entscheidung nach 24 Stunden noch fehlt, erhältst du einmalig eine Erinnerung mit einem neuen Link. Ohne Rückmeldung wird die unbestätigte zweite Meldung nach insgesamt 72 Stunden automatisch gelöscht.',
                    ],
            'Doppelmeldung jetzt klären',
            rtrim(\App\Support\Config::publicUrl(), '/') . '/doppelmeldung/' . $prepared['token'],
            ['history' => ['stand_id' => $id, 'category' => 'contact', 'reason' => 'Betreiber wegen Doppelmeldung kontaktiert']] + ['bcc' => DuplicateSubmissionService::primaryAdminBcc()]);
                $mailSent = true;
                $service->activateAdminClarification((int) $prepared['id'], $id, (int) Auth::id());
                $_SESSION['flash_admin_status_success'] = 'Die Klärungs-E-Mail wurde versendet. Der normale Bestätigungslink wurde ersetzt.';
            } elseif ($action === 'keep_both' && ($_POST['confirm_separate'] ?? '') === '1') {
                $service->markAdminSeparate($id, $existingStandId, (int) Auth::id());
                $_SESSION['flash_admin_status_success'] = 'Beide Einträge wurden als getrennte Stände eingeordnet. Die E-Mail-Bestätigung der neuen Meldung bleibt erforderlich.';
            } else {
                throw new \DomainException('Bitte wähle eine gültige Aktion und bestätige sie.');
            }
        } catch (\DomainException $exception) {
            $_SESSION['flash_admin_status_error'] = $exception->getMessage();
        } catch (\Throwable $exception) {
            if (is_array($prepared) && !$mailSent) {
                try { $service->cancelPreparedAdminClarification((int) $prepared['id'], $id); }
                catch (\Throwable $cleanupException) { error_log('Prepared duplicate clarification cleanup failed.'); }
            }
            error_log('Admin duplicate review failed: ' . $exception->getCode());
            $_SESSION['flash_admin_status_error'] = $mailSent
                ? 'Die E-Mail wurde versendet, aber der Klärungsstatus konnte nicht vollständig aktualisiert werden. Bitte prüfe den Fall erneut.'
                : 'Die Klärungs-E-Mail konnte nicht versendet werden. Der bisherige Bestätigungslink bleibt gültig.';
        }
        header('Location: /admin/stands/' . $id . '#duplicate-review', true, 303);
    }

    public function updateConsent(int $id): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null)) { http_response_code(419); return; }
        $consent = (string) ($_POST['consent_status'] ?? '');
        if (!in_array($consent, ['contact_required', 'contacted', 'pending', 'received', 'rejected'], true)) { http_response_code(422); return; }
        $statusMap = ['contact_required' => 'third_party_contact_required', 'contacted' => 'operator_contacted', 'pending' => 'operator_consent_pending', 'received' => 'operator_consent_received', 'rejected' => 'rejected'];
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $find = $pdo->prepare('SELECT status, submission_kind FROM stands WHERE id = ? FOR UPDATE');
            $find->execute([$id]);
            $stand = $find->fetch();
            if (!$stand || $stand['submission_kind'] !== 'third_party') throw new \RuntimeException('Eintrag ist keine Fremdmeldung.');
            $operator = $pdo->prepare('UPDATE stand_operators SET consent_status = ?, contacted_at = IF(? IN (\'contacted\',\'pending\',\'received\'), COALESCE(contacted_at, NOW()), contacted_at), consent_recorded_at = IF(? = \'received\', NOW(), consent_recorded_at), consent_location = ?, consent_photos = ?, consent_operator_details = ?, internal_notes = ? WHERE stand_id = ?');
            $operator->execute([$consent, $consent, $consent, isset($_POST['consent_location']) ? 1 : 0, isset($_POST['consent_photos']) ? 1 : 0, isset($_POST['consent_operator_details']) ? 1 : 0, trim((string) ($_POST['internal_notes'] ?? '')) ?: null, $id]);
            $newStatus = $statusMap[$consent];
            $pdo->prepare('UPDATE stands SET status = ? WHERE id = ?')->execute([$newStatus, $id]);
            $pdo->prepare('INSERT INTO status_history (stand_id, old_status, new_status, reason, actor_type, actor_id) VALUES (?, ?, ?, ?, \'admin\', ?)')->execute([$id, $stand['status'], $newStatus, 'Betreiberkontakt/Einwilligung dokumentiert', Auth::id()]);
            $pdo->commit();
        } catch (\Throwable $exception) { $pdo->rollBack(); throw $exception; }
        if ($consent === 'rejected') {
            (new VerificationService())->revokeForStand($id, 'Betreiberzustimmung wurde widerrufen oder abgelehnt.');
        }
        header('Location: /admin/stands/' . $id, true, 303);
    }

    public function updateProviderType(int $id): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null)) { http_response_code(419); return; }
        $label = trim((string) ($_POST['public_label'] ?? ''));
        if ($label === '' || mb_strlen($label) > 120) { http_response_code(422); return; }
        $stmt = Database::connection()->prepare('UPDATE provider_types SET public_label = ?, is_active = ? WHERE id = ?');
        $stmt->execute([$label, isset($_POST['is_active']) ? 1 : 0, $id]);
        header('Location: /admin#provider-types', true, 303);
    }

    public function updateStatus(int $id): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null)) {
            http_response_code(419);
            return;
        }
        $status = (string) ($_POST['status'] ?? '');
        $allowed = ['published', 'rejected', 'temporarily_inactive', 'removed'];
        if (!in_array($status, $allowed, true)) {
            http_response_code(422);
            return;
        }
        try {
            $reason = AdminDecisionReasonService::resolve($_POST, 'status');
        } catch (\InvalidArgumentException $exception) {
            $_SESSION['flash_admin_status_error'] = $exception->getMessage();
            header('Location: /admin/stands/' . $id, true, 303);
            return;
        }
        if ($status === 'published') StandNameService::refresh($id);
        $pdo = Database::connection();
        $pdo->beginTransaction();
        $newlyPublished = false;
        try {
            $find = $pdo->prepare('SELECT status, submission_kind FROM stands WHERE id = ? FOR UPDATE');
            $find->execute([$id]);
            $stand = $find->fetch();
            if (!$stand) throw new \DomainException('Eintrag nicht gefunden.');
            $oldStatus = $stand['status'];
            if ($status === 'published') {
                $publicOffers = $pdo->prepare("SELECT COUNT(*) FROM stand_categories WHERE stand_id = ? AND publication_status = 'approved'");
                $publicOffers->execute([$id]);
                if ((int) $publicOffers->fetchColumn() === 0) throw new \DomainException('Es ist noch kein Angebot zur Veröffentlichung freigegeben.');
                if ($stand['submission_kind'] === 'self') {
                    $confirmation = $pdo->prepare('SELECT COUNT(*) FROM operator_confirmations WHERE stand_id = ? AND confirmed_at IS NOT NULL AND expires_at >= confirmed_at');
                    $confirmation->execute([$id]);
                    if ((int) $confirmation->fetchColumn() === 0) throw new \DomainException('Die E-Mail-Bestätigung des Betreibers fehlt. Der Bestätigungslink muss zuerst geöffnet werden.');
                } else {
                    $consent = $pdo->prepare("SELECT COUNT(*) FROM stand_operators WHERE stand_id = ? AND consent_status = 'received' AND consent_location = 1");
                    $consent->execute([$id]);
                    if ((int) $consent->fetchColumn() === 0) throw new \DomainException('Die dokumentierte Betreiberzustimmung fehlt.');
                }
            }
            $update = $pdo->prepare("UPDATE stands SET status = ?, published_at = IF(? = 'published', COALESCE(published_at, NOW()), published_at), last_confirmed_at = IF(? = 'published', COALESCE(last_confirmed_at, NOW()), last_confirmed_at) WHERE id = ?");
            $update->execute([$status, $status, $status, $id]);
            if ($status !== 'published') {
                $pdo->prepare("UPDATE notification_queue SET status = 'cancelled' WHERE stand_id = ? AND status IN ('pending','processing')")->execute([$id]);
            }
            $history = $pdo->prepare('INSERT INTO status_history (stand_id, old_status, new_status, reason, actor_type, actor_id) VALUES (?, ?, ?, ?, ?, ?)');
            $history->execute([$id, $oldStatus, $status, $reason, 'admin', Auth::id()]);
            $newlyPublished = $status === 'published' && $oldStatus !== 'published';
            $pdo->commit();
        } catch (\DomainException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $_SESSION['flash_admin_status_error'] = $exception->getMessage();
            header('Location: /admin/stands/' . $id, true, 303);
            return;
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
        if ($newlyPublished) {
            try {
                $notification = $pdo->prepare('SELECT s.name, s.slug, o.reporter_email_encrypted FROM stands s JOIN stand_operators o ON o.stand_id = s.id WHERE s.id = ? LIMIT 1');
                $notification->execute([$id]);
                $recipient = $notification->fetch();
                $email = Crypto::decrypt($recipient['reporter_email_encrypted'] ?? null);
                if ($recipient && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $baseUrl = rtrim(\App\Support\Config::publicUrl(), '/');
                    $standUrl = $baseUrl . '/stand/' . rawurlencode((string) $recipient['slug']);
                    (new Mailer())->sendTemplated($email,
            'Dein Verkaufsstand ist jetzt online!',
            'Dein Verkaufsstand ist jetzt online!',
            [
                            "Deine Meldung „{$recipient['name']}“ wurde geprüft und veröffentlicht.",
                            'Dein Eintrag ist ab sofort über seine dauerhaft gültige Standseite erreichbar.',
                        ],
            'Meinen Verkaufsstand ansehen',
            $standUrl,
            ['history' => ['stand_id' => $id, 'reason' => 'Stand freigegeben']] + ['template' => [
                            'share_url' => $standUrl,
                            'share_text' => 'Entdecke meinen Verkaufsstand „' . $recipient['name'] . '“ auf Land & Stand:',
                        ]]);
                }
            } catch (\Throwable $exception) {
                error_log('Publication notification failed: ' . $exception->getMessage());
            }
        }
        if (in_array($status, ['removed', 'rejected'], true)) {
            (new VerificationService())->revokeForStand($id, 'Standstatus wurde auf ' . $status . ' gesetzt.');
        }
        header('Location: /admin', true, 303);
    }

    public function updateEggReview(int $id): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null)) { http_response_code(419); return; }
        $action = (string) ($_POST['action'] ?? '');
        try {
            $reason = AdminDecisionReasonService::resolve($_POST, 'egg');
        } catch (\InvalidArgumentException $exception) {
            $_SESSION['flash_admin_status_error'] = $exception->getMessage();
            header('Location: /admin/stands/' . $id . '#eierangebot-pruefen', true, 303);
            return;
        }
        if ($action === 'record_operator_confirmation') {
            EggPublicationService::recordDocumentedOperatorConfirmation($id, (int) Auth::id(), $reason);
            $_SESSION['flash_admin_status_success'] = 'Die Betreiberbestätigung für das Eierangebot wurde dokumentiert.';
        } else {
            EggPublicationService::review($id, $action, (int) Auth::id(), $reason);
            $_SESSION['flash_admin_status_success'] = match ($action) {
                'approve' => 'Das Eierangebot wurde freigegeben.',
                'reject' => 'Das Eierangebot wurde abgelehnt.',
                'revoke' => 'Die Bestätigung für das Eierangebot wurde widerrufen.',
                default => 'Die Prüfentscheidung zum Eierangebot wurde gespeichert.',
            };
        }
        header('Location: /admin/stands/' . $id . '#eierangebot-pruefen', true, 303);
    }

    public function deleteStand(int $id): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null)) { http_response_code(419); return; }
        if (($_POST['confirm_delete'] ?? '') !== '1') {
            $_SESSION['flash_admin_status_error'] = 'Bitte bestätige die endgültige Löschung.';
            header('Location: /admin/stands/' . $id, true, 303);
            return;
        }
        $reason = trim((string) ($_POST['reason'] ?? ''));
        if ($reason === '' || mb_strlen($reason) > 500) {
            $_SESSION['flash_admin_status_error'] = 'Bitte gib eine kurze Löschbegründung an.';
            header('Location: /admin/stands/' . $id, true, 303);
            return;
        }

        $deletableStatuses = ['draft', 'submitted', 'operator_confirmation_pending', 'third_party_contact_required', 'operator_contacted', 'operator_consent_pending', 'operator_consent_received', 'admin_review', 'rejected'];
        $pdo = Database::connection();
        $photoFiles = [];
        $newsFiles = [];
        $proofFiles = [];
        $weroFile = null;
        $pdo->beginTransaction();
        try {
            $find = $pdo->prepare('SELECT id, status, wero_qr_file_name FROM stands WHERE id = ? FOR UPDATE');
            $find->execute([$id]);
            $stand = $find->fetch();
            if (!$stand) throw new \DomainException('Eintrag nicht gefunden.');
            if (!in_array($stand['status'], $deletableStatuses, true)) throw new \DomainException('Veröffentlichte oder bereits produktiv genutzte Einträge können hier nicht endgültig gelöscht werden.');
            $weroFile = $stand['wero_qr_file_name'] ?: null;
            $photos = $pdo->prepare('SELECT file_name FROM stand_photos WHERE stand_id = ?');
            $photos->execute([$id]);
            $photoFiles = array_column($photos->fetchAll(), 'file_name');
            $news = $pdo->prepare('SELECT image_file_name FROM stand_news WHERE stand_id = ? AND image_file_name IS NOT NULL');
            $news->execute([$id]);
            $newsFiles = array_column($news->fetchAll(), 'image_file_name');
            $proofs = $pdo->prepare('SELECT proof_file_name FROM stand_verifications WHERE stand_id = ? AND proof_file_name IS NOT NULL');
            $proofs->execute([$id]);
            $proofFiles = array_column($proofs->fetchAll(), 'proof_file_name');
            $pdo->prepare("UPDATE privacy_retention_reviews SET status = 'completed', reviewed_at = NOW(), reviewed_by = ? WHERE subject_type = 'stand' AND subject_id = ? AND status = 'pending'")->execute([Auth::id(), $id]);
            $audit = $pdo->prepare("INSERT INTO audit_log (event_type, actor_type, actor_id, subject_type, subject_id, metadata_json) VALUES ('stand_deleted', 'admin', ?, 'stand', ?, ?)");
            $audit->execute([Auth::id(), $id, json_encode(['previous_status' => $stand['status'], 'reason' => $reason], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
            $pdo->prepare('DELETE FROM stands WHERE id = ?')->execute([$id]);
            $pdo->commit();
        } catch (\DomainException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $_SESSION['flash_admin_status_error'] = $exception->getMessage();
            header('Location: /admin/stands/' . $id, true, 303);
            return;
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }

        foreach ($photoFiles as $fileName) {
            if (!UploadService::deletePublicFile(is_string($fileName) ? $fileName : null)) error_log('Stand photo cleanup failed after deletion.');
        }
        foreach ($newsFiles as $fileName) {
            if (!UploadService::deletePublicFile(is_string($fileName) ? $fileName : null)) error_log('News image cleanup failed after stand deletion.');
        }
        if ($weroFile && !UploadService::deletePublicFile((string) $weroFile)) error_log('Wero QR cleanup failed after stand deletion.');
        foreach ($proofFiles as $fileName) {
            if (!is_string($fileName) || !preg_match('#^\d{4}/\d{2}/[a-f0-9]{48}\.webp$#', $fileName)) continue;
            $path = BASE_PATH . '/storage/private/verification-proofs/' . $fileName;
            if (is_file($path) && !@unlink($path)) error_log('Verification proof cleanup failed after deletion.');
        }
        $_SESSION['flash_admin_success'] = 'Der unveröffentlichte Eintrag wurde endgültig gelöscht.';
        header('Location: /admin', true, 303);
    }
}

