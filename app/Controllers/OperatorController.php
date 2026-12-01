<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\StandRepository;
use App\Services\FollowerService;
use App\Services\FixedNewsService;
use App\Services\OperatorAccessService;
use App\Services\OperatorNewsletterService;
use App\Services\OperatorDashboardSaveService;
use App\Services\OperatorNewsDraftService;
use App\Services\OperatorStandProfileService;
use App\Services\OrganicCertificationService;
use App\Services\CoOperatorService;
use App\Services\PaymentMethodService;
use App\Services\BulkStandImportService;
use App\Services\MobileRouteService;
use App\Services\StandEventService;
use App\Services\StandPhotoPolicy;
use App\Services\QrCodeService;
use App\Services\TurnstileService;
use App\Services\UploadService;
use App\Support\Csrf;
use App\Support\Database;
use App\Support\OperatorAuth;
use App\Support\RateLimiter;
use App\Support\View;

final class OperatorController
{
    public function globalLoginForm(): void
    {
        $stand = OperatorAuth::managedStandSummary();
        if ($stand !== null) { header('Location: /stand/' . rawurlencode($stand['slug']) . '/verwalten', true, 303); return; }
        View::render('operator/global-login', ['sent' => false], 'Betreiber-Login');
    }

    public function globalLogin(): void
    {
        $email = (string) ($_POST['email'] ?? '');
        if (Csrf::check($_POST['csrf_token'] ?? null) && RateLimiter::allow('operator_global_access', 6, 3600) && RateLimiter::allowIdentity('operator_global_access_account', $email, 4, 3600) && TurnstileService::verify((string) ($_POST['cf-turnstile-response'] ?? ''), 'operator_global_access')) {
            try { (new OperatorAccessService())->requestGlobalLink($email); } catch (\Throwable $exception) { error_log('Global operator access mail failed: ' . $exception->getCode()); }
        }
        View::render('operator/global-login', ['sent' => true], 'Betreiber-Login');
    }

    public function loginForm(string $slug): void
    {
        $stand = $this->stand($slug);
        if (!$stand) return;
        if (OperatorAuth::canManage((int) $stand['id'])) { header('Location: /stand/' . rawurlencode($slug) . '/verwalten', true, 303); return; }
        View::render('operator/request-access', ['stand' => $stand, 'sent' => false], 'Verwaltungslink anfordern');
    }

    public function login(string $slug): void
    {
        $stand = $this->stand($slug);
        if (!$stand) return;
        $this->requestAccess($slug);
    }

    public function logout(string $slug): void
    {
        if (Csrf::check($_POST['csrf_token'] ?? null)) OperatorAuth::logout();
        header('Location: /stand/' . rawurlencode($slug), true, 303);
    }

    public function requestForm(string $slug): void
    {
        $stand = $this->stand($slug);
        if (!$stand) return;
        View::render('operator/request-access', ['stand' => $stand, 'sent' => false], 'Verwaltungslink anfordern');
    }

    public function requestAccess(string $slug): void
    {
        $stand = $this->stand($slug);
        if (!$stand) return;
        $email = (string) ($_POST['email'] ?? '');
        if (Csrf::check($_POST['csrf_token'] ?? null) && RateLimiter::allow('operator_access_' . $stand['id'], 4, 3600) && RateLimiter::allowIdentity('operator_access_account', $email, 4, 3600) && TurnstileService::verify((string) ($_POST['cf-turnstile-response'] ?? ''), 'operator_access')) {
            try { (new OperatorAccessService())->requestLink((int) $stand['id'], $email, (string) ($_GET['ziel'] ?? '')); } catch (\Throwable $exception) { error_log('Operator access mail failed: ' . $exception->getCode()); }
        }
        View::render('operator/request-access', ['stand' => $stand, 'sent' => true], 'Verwaltungslink angefordert');
    }

    public function tokenForm(string $token): void
    {
        header('Referrer-Policy: no-referrer');
        header('Cache-Control: no-store, private');
        $result = (new OperatorAccessService())->inspect($token);
        if (!$result) { $this->expired(); return; }
        View::render('operator/confirm-login', ['stand' => $result], 'Als Betreiber anmelden');
    }

    public function consumeLink(string $token): void
    {
        if (!Csrf::check($_POST['csrf_token'] ?? null)) { http_response_code(419); return; }
        $result = (new OperatorAccessService())->consume($token);
        if (!$result) { $this->expired(); return; }
        header('Location: /stand/' . rawurlencode($result['slug']) . '/verwalten' . (($_GET['ziel'] ?? '') === 'neuigkeiten' ? '#neuigkeiten' : ''), true, 303);
    }

    public function dashboard(string $slug): void
    {
        $stand = $this->managedStand($slug);
        if (!$stand) return;
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT news.*, (SELECT COUNT(*) FROM stand_news_likes news_like WHERE news_like.news_id=news.id) AS like_count FROM stand_news news WHERE news.stand_id = ? ORDER BY news.published_at DESC, news.id DESC');
        $stmt->execute([$stand['id']]);
        $managed = $pdo->prepare("SELECT s.name, s.slug FROM operator_permissions p JOIN stands s ON s.id = p.stand_id WHERE p.email_lookup_hash = ? AND p.email_verified_at IS NOT NULL AND p.is_active = 1 AND s.status = 'published' AND (p.role = 'owner' OR EXISTS (SELECT 1 FROM operator_permissions owner_permission WHERE owner_permission.stand_id = p.stand_id AND owner_permission.role = 'owner' AND owner_permission.email_verified_at IS NOT NULL AND owner_permission.is_active = 1)) ORDER BY s.name");
        $managed->execute([OperatorAuth::emailLookupHash()]);
        $photos = $pdo->prepare('SELECT id, file_name, width, height, alt_text, sort_order FROM stand_photos WHERE stand_id = ? ORDER BY sort_order, id');
        $photos->execute([$stand['id']]);
        $role = OperatorAuth::role((int) $stand['id']);
        $operators = (new CoOperatorService())->listForStand((int) $stand['id']);
        $payment = $pdo->prepare('SELECT paypal_me_url, wero_qr_file_name, closure_kind, closure_start, closure_end, closure_binding, closure_note FROM stands WHERE id = ?');
        $payment->execute([$stand['id']]);
        $stand = array_merge($stand, $payment->fetch() ?: []);
        $newsletterService = new OperatorNewsletterService();
        $newsletterSubscribed = $newsletterService->isSubscribed((string) OperatorAuth::emailLookupHash());
        $newsletterNoticePending = $newsletterService->shouldShowNotice((string) OperatorAuth::emailLookupHash());
        $socialNoticePending = \App\Services\SocialCampaignService::available()
            && (new \App\Services\OperatorFeatureNoticeService())->pending((string) OperatorAuth::emailLookupHash(), \App\Services\SocialCampaignTemplates::CAMPAIGN);
        $bulkImportStatus = (new BulkStandImportService())->accessStatus((string) OperatorAuth::emailLookupHash());
        $routeService = new MobileRouteService();
        $standEvents = $stand['sale_type'] === 'farm_shop' ? (new StandEventService())->upcomingForStand((int) $stand['id']) : [];
        $profileService = new OperatorStandProfileService();
        $categories = $profileService->categories((int) $stand['id'], (string) ($stand['provider_type_slug'] ?? ''));
        $operatorProfile = $profileService->privateDetails((int) $stand['id']);
        $organicService = new OrganicCertificationService();
        $organicCertification = OrganicCertificationService::providerIsEligible((string) ($stand['provider_type_slug'] ?? ''))
            ? $organicService->current((int) $stand['id'])
            : null;
        View::render('operator/dashboard', ['stand' => $stand, 'assignedSeasonProducts'=>\App\Services\SeasonCalendar::assigned((int)$stand['id']), 'newsDraft' => (new OperatorNewsDraftService())->current((int) $stand['id']), 'operatorProfile' => $operatorProfile, 'categories' => $categories, 'organicCertification' => $organicCertification, 'managedStands' => $managed->fetchAll(), 'photos' => $photos->fetchAll(), 'news' => $stmt->fetchAll(), 'role' => $role, 'operators' => $operators, 'newsletterSubscribed' => $newsletterSubscribed, 'newsletterNoticePending' => $newsletterNoticePending, 'socialNoticePending' => $socialNoticePending, 'bulkImportStatus' => $bulkImportStatus, 'mobileRouteStops' => $routeService->forStand((int) $stand['id']), 'routeExceptions' => $routeService->upcomingExceptions((int) $stand['id']), 'standEvents' => $standEvents, 'message' => $_SESSION['operator_flash'] ?? null], 'Meine Verkaufsstellen');
        unset($_SESSION['operator_flash']);
    }

    public function saveDashboard(string $slug): void
    {
        $stand = $this->managedStand($slug);
        if (!$stand) return;
        header('Content-Type: application/json; charset=utf-8');
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('operator_dashboard_save_' . $stand['id'], 30, 3600)) {
            http_response_code(419);
            echo json_encode(['ok' => false, 'message' => 'Deine Sitzung ist abgelaufen. Bitte lade die Seite neu.']);
            return;
        }
        $sections = $_POST['sections'] ?? [];
        if (!is_array($sections) || $sections === []) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'message' => 'Es wurden keine Änderungen zum Speichern übermittelt.']);
            return;
        }
        $files = [
            'news_image' => $_FILES['news_image'] ?? null,
            'payment_wero_qr' => $_FILES['payment_wero_qr'] ?? null,
        ];
        $result = (new OperatorDashboardSaveService())->save(
            (int) $stand['id'],
            (string) ($stand['provider_type_slug'] ?? ''),
            $sections,
            $files,
            ($_POST['dashboard_action'] ?? 'save') === 'publish_news',
            OperatorAuth::emailLookupHash()
        );
        $ok = $result['errors'] === [];
        if (!$ok) http_response_code($result['saved'] === [] ? 422 : 207);
        echo json_encode([
            'ok' => $ok,
            'saved' => $result['saved'],
            'errors' => $result['errors'],
            'message' => $ok
                ? (in_array('news_published', $result['saved'], true) ? 'Alle Änderungen wurden gespeichert und die Neuigkeit wurde veröffentlicht.' : 'Alle Änderungen wurden gespeichert.')
                : 'Einige Bereiche konnten nicht gespeichert werden. Deine Eingaben bleiben erhalten.',
        ], JSON_UNESCAPED_UNICODE);
    }

    public function newsDraftImage(string $slug): void
    {
        $stand = $this->managedStand($slug);
        if (!$stand) return;
        $draft = (new OperatorNewsDraftService())->current((int) $stand['id']);
        $fileName = $draft['image_file_name'] ?? null;
        if (!is_string($fileName) || !preg_match('#^\d{4}/\d{2}/[a-f0-9]{48}\.webp$#', $fileName)) { http_response_code(404); return; }
        $base = realpath(BASE_PATH . '/storage/uploads');
        $path = realpath(BASE_PATH . '/storage/uploads/' . $fileName);
        if (!$base || !$path || !str_starts_with($path, $base . DIRECTORY_SEPARATOR) || !is_file($path)) { http_response_code(404); return; }
        header('Content-Type: image/webp');
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: private, no-store');
        readfile($path);
    }

    public function saveSeasonProducts(string $slug): void
    {
        $stand=$this->managedStand($slug);
        if (!$stand) return;
        if (!Csrf::check($_POST['csrf_token']??null) || !RateLimiter::allow('operator_season_'.$stand['id'],30,3600)) {http_response_code(419); return;}
        $selected=$_POST['season_products']??[];
        if (!is_array($selected) || count($selected)>count(\App\Services\SeasonCalendar::WINDOWS)) {http_response_code(422); return;}
        \App\Services\SeasonCalendar::save((int)$stand['id'],$selected);
        $_SESSION['operator_flash']='Saisonprodukte gespeichert.';
        header('Location: /stand/'.rawurlencode($slug).'/verwalten#saisonprodukte',true,303);
    }

    public function saveOperation(string $slug): void
    {
        $stand = $this->managedStand($slug);
        if (!$stand) return;
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('operator_status_' . $stand['id'], 30, 3600)) { http_response_code(419); return; }
        try {
            $values = \App\Services\StandOperation::fields($_POST);
            $values[] = $stand['id'];
            Database::connection()->prepare('UPDATE stands SET closure_kind=?, closure_start=?, closure_end=?, closure_binding=?, closure_note=? WHERE id=?')->execute($values);
            $_SESSION['operator_flash'] = 'Standstatus gespeichert.';
        } catch (\DomainException $e) { $_SESSION['operator_flash'] = $e->getMessage(); }
        header('Location: /stand/' . rawurlencode($slug) . '/verwalten#standstatus', true, 303);
    }

    public function createEvent(string $slug): void
    {
        $stand = $this->managedStand($slug);
        if (!$stand) return;
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('operator_event_' . $stand['id'], 20, 3600)) { http_response_code(419); return; }
        try {
            (new StandEventService())->create((int) $stand['id'], (string) $stand['sale_type'], $_POST);
            $_SESSION['operator_flash'] = 'Die Veranstaltung wurde veröffentlicht.';
        } catch (\DomainException $exception) {
            $_SESSION['operator_flash'] = $exception->getMessage();
        }
        header('Location: /stand/' . rawurlencode($slug) . '/verwalten#veranstaltungen', true, 303);
    }

    public function removeEvent(string $slug, int $eventId): void
    {
        $stand = $this->managedStand($slug);
        if (!$stand) return;
        if (!Csrf::check($_POST['csrf_token'] ?? null)) { http_response_code(419); return; }
        try {
            (new StandEventService())->remove((int) $stand['id'], (string) $stand['sale_type'], $eventId);
            $_SESSION['operator_flash'] = 'Die Veranstaltung wurde entfernt.';
        } catch (\DomainException $exception) {
            $_SESSION['operator_flash'] = $exception->getMessage();
        }
        header('Location: /stand/' . rawurlencode($slug) . '/verwalten#veranstaltungen', true, 303);
    }

    public function cancelRouteDate(string $slug): void
    {
        $stand = $this->managedStand($slug);
        if (!$stand) return;
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('operator_route_exception_' . $stand['id'], 20, 3600)) { http_response_code(419); return; }
        try {
            (new MobileRouteService())->cancelDate((int) $stand['id'], (int) ($_POST['route_stop_id'] ?? 0), trim((string) ($_POST['exception_date'] ?? '')), trim((string) ($_POST['note'] ?? '')));
            $_SESSION['operator_flash'] = 'Der Verkaufstermin wurde als ausfallend markiert.';
        } catch (\DomainException $exception) {
            $_SESSION['operator_flash'] = $exception->getMessage();
        }
        header('Location: /stand/' . rawurlencode($slug) . '/verwalten#verkaufstermine', true, 303);
    }

    public function removeRouteException(string $slug, int $exceptionId): void
    {
        $stand = $this->managedStand($slug);
        if (!$stand) return;
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('operator_route_exception_' . $stand['id'], 20, 3600)) { http_response_code(419); return; }
        (new MobileRouteService())->removeException((int) $stand['id'], $exceptionId);
        $_SESSION['operator_flash'] = 'Der Verkaufstermin findet wieder regulär statt.';
        header('Location: /stand/' . rawurlencode($slug) . '/verwalten#verkaufstermine', true, 303);
    }

    public function requestBulkImport(string $slug): void
    {
        $stand = $this->managedStand($slug);
        if (!$stand) return;
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('bulk_import_request_' . OperatorAuth::emailLookupHash(), 3, 86400)) { http_response_code(419); return; }
        (new BulkStandImportService())->requestAccess((string) OperatorAuth::emailLookupHash(), (int) $stand['id']);
        $_SESSION['operator_flash'] = 'Deine Freischaltung für den Massenimport wurde an die Administration gesendet.';
        header('Location: /stand/' . rawurlencode($slug) . '/verwalten#massenimport', true, 303);
    }

    public function bulkImportForm(string $slug): void
    {
        $stand = $this->managedStand($slug);
        if (!$stand) return;
        $service = new BulkStandImportService();
        $hash = (string) OperatorAuth::emailLookupHash();
        if ($service->accessStatus($hash) !== 'approved') { header('Location: /stand/' . rawurlencode($slug) . '/verwalten#massenimport', true, 303); return; }
        View::render('operator/bulk-import', ['stand' => $stand, 'batches' => $service->operatorBatches($hash), 'message' => $_SESSION['operator_flash'] ?? null], 'Standorte importieren');
        unset($_SESSION['operator_flash']);
    }

    public function submitBulkImport(string $slug): void
    {
        $stand = $this->managedStand($slug);
        if (!$stand) return;
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('bulk_import_submit_' . OperatorAuth::emailLookupHash(), 5, 3600)) { http_response_code(419); return; }
        try {
            (new BulkStandImportService())->submit((string) OperatorAuth::emailLookupHash(), $_FILES['import_file'] ?? [], (string) ($_POST['website_url'] ?? ''));
            $_SESSION['operator_flash'] = 'Der Importentwurf wurde gespeichert und an die Administration zur Prüfung übergeben.';
        } catch (\DomainException $exception) { $_SESSION['operator_flash'] = $exception->getMessage(); }
        catch (\Throwable $exception) { error_log('Bulk stand import failed: ' . $exception->getCode()); $_SESSION['operator_flash'] = 'Der Importentwurf konnte nicht gespeichert werden.'; }
        header('Location: /stand/' . rawurlencode($slug) . '/verwalten/massenimport', true, 303);
    }

    public function invitationForm(string $token): void
    {
        header('Referrer-Policy: no-referrer');
        header('Cache-Control: no-store, private');
        $invitation = (new CoOperatorService())->inspectInvitation($token);
        if (!$invitation) { $this->expired(); return; }
        View::render('operator/invitation', ['invitation' => $invitation, 'token' => $token], 'Einladung bestätigen');
    }

    public function confirmInvitation(string $token): void
    {
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('co_operator_confirmation', 12, 3600)) { http_response_code(419); return; }
        $result = (new CoOperatorService())->confirmInvitation($token);
        if (!$result) { $this->expired(); return; }
        View::render('operator/invitation-success', ['slug' => $result['slug']], 'Einladung bestätigt');
    }

    public function inviteCoOperator(string $slug): void
    {
        $stand = $this->managedStand($slug);
        if (!$stand) return;
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('co_operator_invite_' . $stand['id'], 6, 3600)) { http_response_code(419); return; }
        try {
            $service = new CoOperatorService();
            $invitation = $service->inviteByOwner((int) $stand['id'], (string) OperatorAuth::emailLookupHash(), (string) ($_POST['email'] ?? ''));
            $service->sendInvitation($invitation);
            $_SESSION['operator_flash'] = 'Die Einladung wurde versendet.';
        } catch (\DomainException $exception) { $_SESSION['operator_flash'] = $exception->getMessage(); }
        catch (\Throwable $exception) { error_log('Co-operator invitation failed: ' . $exception->getCode()); $_SESSION['operator_flash'] = 'Die Einladung konnte nicht versendet werden.'; }
        header('Location: /stand/' . rawurlencode($slug) . '/verwalten#gemeinsam', true, 303);
    }

    public function resendCoOperator(string $slug): void
    {
        $stand = $this->managedStand($slug);
        if (!$stand) return;
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('co_operator_resend_' . $stand['id'], 4, 3600)) { http_response_code(419); return; }
        try {
            $service = new CoOperatorService();
            $invitation = $service->resendByOwner((int) $stand['id'], (int) ($_POST['permission_id'] ?? 0), (string) OperatorAuth::emailLookupHash());
            $service->sendInvitation($invitation);
            $_SESSION['operator_flash'] = 'Die Einladung wurde erneut versendet.';
        } catch (\DomainException $exception) { $_SESSION['operator_flash'] = $exception->getMessage(); }
        catch (\Throwable $exception) { error_log('Co-operator invitation resend failed: ' . $exception->getCode()); $_SESSION['operator_flash'] = 'Die Einladung konnte nicht versendet werden.'; }
        header('Location: /stand/' . rawurlencode($slug) . '/verwalten#gemeinsam', true, 303);
    }

    public function removeCoOperator(string $slug): void
    {
        $stand = $this->managedStand($slug);
        if (!$stand) return;
        if (!Csrf::check($_POST['csrf_token'] ?? null) || ($_POST['confirm_remove'] ?? '') !== '1') { http_response_code(419); return; }
        try {
            (new CoOperatorService())->removeByOwner((int) $stand['id'], (int) ($_POST['permission_id'] ?? 0), (string) OperatorAuth::emailLookupHash());
            $_SESSION['operator_flash'] = 'Der Zugang des Mitbetreibers wurde entfernt.';
        } catch (\DomainException $exception) { $_SESSION['operator_flash'] = $exception->getMessage(); }
        header('Location: /stand/' . rawurlencode($slug) . '/verwalten#gemeinsam', true, 303);
    }

    public function updateStand(string $slug): void
    {
        $stand = $this->managedStand($slug);
        if (!$stand) return;
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('operator_edit_' . $stand['id'], 20, 3600)) { http_response_code(419); return; }
        try {
            (new OperatorStandProfileService())->update((int) $stand['id'], (string) ($stand['provider_type_slug'] ?? ''), $_POST);
            $_SESSION['operator_flash'] = 'Die Standinformationen wurden aktualisiert.';
        } catch (\DomainException $exception) {
            $_SESSION['operator_flash'] = $exception->getMessage();
        } catch (\Throwable $exception) {
            error_log('Operator stand profile update failed: ' . $exception->getCode());
            $_SESSION['operator_flash'] = 'Die Standinformationen konnten nicht gespeichert werden.';
        }
        header('Location: /stand/' . rawurlencode($slug) . '/verwalten#standinformationen', true, 303);
    }

    public function updateOrganicCertification(string $slug): void
    {
        $stand = $this->managedStand($slug);
        if (!$stand) return;
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('operator_organic_' . $stand['id'], 20, 3600)) {
            http_response_code(419);
            return;
        }
        try {
            $hash = OperatorAuth::emailLookupHash();
            if ($hash === null) throw new \DomainException('Der Betreiberzugang ist abgelaufen. Bitte melde dich erneut an.');
            (new OrganicCertificationService())->save((int) $stand['id'], (string) ($stand['provider_type_slug'] ?? ''), $_POST, $hash);
            $_SESSION['operator_flash'] = isset($_POST['organic_declared'])
                ? 'Die Bio-Selbstauskunft wurde gespeichert.'
                : 'Die Bio-Kennzeichnung wurde deaktiviert.';
        } catch (\DomainException $exception) {
            $_SESSION['operator_flash'] = $exception->getMessage();
        }
        header('Location: /stand/' . rawurlencode($slug) . '/verwalten#bio-zertifizierung', true, 303);
    }

    public function updateNewsletter(string $slug): void
    {
        $stand = $this->managedStand($slug);
        if (!$stand) return;
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('operator_newsletter_' . OperatorAuth::emailLookupHash(), 10, 3600)) { http_response_code(419); return; }
        try {
            $newsletter = new OperatorNewsletterService();
            $noticeAction = (string) ($_POST['newsletter_notice_action'] ?? '');
            if ($noticeAction === 'dismiss') {
                $newsletter->acknowledgeNotice((string) OperatorAuth::emailLookupHash());
                $_SESSION['operator_flash'] = 'Der Hinweis wird nicht noch einmal eingeblendet. Du kannst den Newsletter später jederzeit hier aktivieren.';
            } else {
                $subscribed = $noticeAction === 'subscribe'
                    ? ($_POST['newsletter_notice_consent'] ?? '') === '1'
                    : ($_POST['newsletter_subscribed'] ?? '') === '1';
                if ($noticeAction === 'subscribe' && !$subscribed) throw new \DomainException('Bitte bestätige zuerst deine freiwillige Newsletter-Einwilligung.');
                $newsletter->setSubscribed((string) OperatorAuth::emailLookupHash(), $subscribed);
                $_SESSION['operator_flash'] = $subscribed ? 'Du erhältst künftig den Betreiber-Newsletter.' : 'Du hast den Betreiber-Newsletter abbestellt.';
            }
        } catch (\DomainException $exception) {
            $_SESSION['operator_flash'] = $exception->getMessage();
        }
        header('Location: /stand/' . rawurlencode($slug) . '/verwalten#betreiber-newsletter', true, 303);
    }

    public function updatePayments(string $slug): void
    {
        $stand = $this->managedStand($slug);
        if (!$stand) return;
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('operator_payments_' . $stand['id'], 12, 3600)) { http_response_code(419); return; }

        $acceptsPayPal = isset($_POST['accepts_paypal']);
        $acceptsWero = isset($_POST['accepts_wero']);
        $action = (string) ($_POST['payment_action'] ?? 'save');
        if (!in_array($action, ['save', 'generate_paypal', 'generate_wero'], true)) { http_response_code(422); return; }

        $pdo = Database::connection();
        $current = $pdo->prepare('SELECT paypal_me_url, wero_qr_file_name FROM stands WHERE id = ?');
        $current->execute([$stand['id']]);
        $payment = $current->fetch() ?: [];
        $oldWeroFile = $payment['wero_qr_file_name'] ?? null;
        try {
            $paypalUrl = PaymentMethodService::updatedPayPalUrl($payment['paypal_me_url'] ?? null, (string) ($_POST['paypal_input'] ?? ''));
        } catch (\DomainException $exception) {
            $_SESSION['operator_flash'] = $exception->getMessage();
            header('Location: /stand/' . rawurlencode($slug) . '/verwalten#zahlungen', true, 303);
            return;
        }

        if ($action === 'generate_paypal') {
            if (!$paypalUrl) {
                $_SESSION['operator_flash'] = 'Bitte gib für das PayPal-Schild zuerst deinen PayPal-Namen oder PayPal.Me-Link ein.';
                header('Location: /stand/' . rawurlencode($slug) . '/verwalten#zahlungen', true, 303);
                return;
            }
            $_SESSION['paypal_sign_preview'][(int) $stand['id']] = ['url' => $paypalUrl, 'expires_at' => time() + 300];
            header('Location: /stand/' . rawurlencode($slug) . '/verwalten/zahlungsschild/paypal', true, 303);
            return;
        }

        $newWero = null;
        try {
            if (isset($_FILES['wero_qr']) && ($_FILES['wero_qr']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $newWero = (new UploadService())->process($_FILES['wero_qr']);
            }
        } catch (\InvalidArgumentException $exception) {
            $_SESSION['operator_flash'] = $exception->getMessage();
            header('Location: /stand/' . rawurlencode($slug) . '/verwalten#zahlungen', true, 303);
            return;
        }

        $removeWero = isset($_POST['remove_wero_qr']) && !$newWero;
        $weroFile = $newWero['file_name'] ?? ($removeWero ? null : $oldWeroFile);
        if ($action === 'generate_wero' && !$weroFile) {
            if ($newWero) UploadService::deletePublicFile($newWero['file_name']);
            $_SESSION['operator_flash'] = 'Bitte lade für den Wero-Aufsteller zuerst deinen persönlichen Wero-QR-Code hoch.';
            header('Location: /stand/' . rawurlencode($slug) . '/verwalten#zahlungen', true, 303);
            return;
        }
        try {
            $pdo->prepare('UPDATE stands SET accepts_paypal = ?, paypal_me_url = ?, accepts_wero = ?, wero_qr_file_name = ?, last_confirmed_at = NOW() WHERE id = ?')
                ->execute([$acceptsPayPal ? 1 : 0, $paypalUrl, $acceptsWero ? 1 : 0, $weroFile, $stand['id']]);
        } catch (\Throwable $exception) {
            if ($newWero) UploadService::deletePublicFile($newWero['file_name']);
            throw $exception;
        }
        if (($newWero || $removeWero) && $oldWeroFile && $oldWeroFile !== $weroFile) UploadService::deletePublicFile((string) $oldWeroFile);
        if ($action === 'generate_wero') {
            header('Location: /stand/' . rawurlencode($slug) . '/verwalten/zahlungsschild/wero', true, 303);
            return;
        }
        $_SESSION['operator_flash'] = 'Die Zahlungsarten wurden gespeichert.';
        header('Location: /stand/' . rawurlencode($slug) . '/verwalten#zahlungen', true, 303);
    }

    public function paymentSign(string $slug, string $method): void
    {
        $stand = $this->managedStand($slug);
        if (!$stand) return;
        $stmt = Database::connection()->prepare('SELECT paypal_me_url, wero_qr_file_name FROM stands WHERE id = ?');
        $stmt->execute([$stand['id']]);
        $payment = $stmt->fetch() ?: [];
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store, private');
        header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; frame-ancestors 'none'; base-uri 'none'");
        if ($method === 'paypal') {
            $preview = $_SESSION['paypal_sign_preview'][(int) $stand['id']] ?? null;
            $paypalUrl = is_array($preview) && (int) ($preview['expires_at'] ?? 0) >= time() ? (string) ($preview['url'] ?? '') : '';
            if (!$paypalUrl) $paypalUrl = (string) ($payment['paypal_me_url'] ?? '');
            if (!$paypalUrl) { http_response_code(404); return; }
            $paypalHandle = PaymentMethodService::payPalHandle($paypalUrl);
            $qrSvg = (new QrCodeService())->svg($paypalUrl, 800, [0, 0, 0], true);
            require BASE_PATH . '/app/Views/operator/payment-sign-paypal.php';
            return;
        }
        if ($method === 'wero' && !empty($payment['wero_qr_file_name'])) {
            $weroQrUrl = '/stand/' . rawurlencode($slug) . '/verwalten/wero-qr.webp';
            if (\App\Support\NativeRequest::$active) $weroQrUrl = \App\Support\NativeDocument::uploadedImage((string) $payment['wero_qr_file_name']);
            require BASE_PATH . '/app/Views/operator/payment-sign-wero.php';
            return;
        }
        http_response_code(404);
        echo '<!doctype html><html lang="de"><meta charset="utf-8"><title>Schild nicht verfügbar</title><p>Für dieses Schild fehlen noch Zahlungsdaten.</p></html>';
    }

    public function weroQr(string $slug): void
    {
        $stand = $this->managedStand($slug);
        if (!$stand) return;
        $stmt = Database::connection()->prepare('SELECT wero_qr_file_name FROM stands WHERE id = ?');
        $stmt->execute([$stand['id']]);
        $fileName = $stmt->fetchColumn();
        if (!is_string($fileName) || !preg_match('#^\d{4}/\d{2}/[a-f0-9]{48}\.webp$#', $fileName)) { http_response_code(404); return; }
        $base = realpath(BASE_PATH . '/storage/uploads');
        $path = realpath(BASE_PATH . '/storage/uploads/' . $fileName);
        if (!$base || !$path || !str_starts_with($path, $base . DIRECTORY_SEPARATOR) || !is_file($path)) { http_response_code(404); return; }
        header('Content-Type: image/webp');
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: private, no-store');
        header('Content-Disposition: inline; filename="wero-qr.webp"');
        readfile($path);
    }

    public function createNews(string $slug): void
    {
        $stand = $this->managedStand($slug);
        if (!$stand) return;
        $body = trim((string) ($_POST['body'] ?? ''));
        $asFixed = isset($_POST['is_fixed']);
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('operator_news_' . $stand['id'], 10, 3600)) { http_response_code(419); return; }
        try {
            (new OperatorNewsDraftService())->publish((int) $stand['id'], ['body' => $body, 'is_fixed' => $asFixed ? '1' : '0'], $_FILES['image'] ?? null);
            $_SESSION['operator_flash'] = $asFixed ? 'Der feste Hinweis wurde veröffentlicht.' : 'Die Neuigkeit wurde veröffentlicht und wird nach 24 Stunden automatisch ausgeblendet.';
        } catch (\DomainException | \InvalidArgumentException $exception) {
            http_response_code(422);
            $_SESSION['operator_flash'] = $exception->getMessage();
        } catch (\Throwable $exception) {
            error_log('Operator news publication failed: ' . $exception->getCode());
            $_SESSION['operator_flash'] = 'Die Neuigkeit konnte nicht veröffentlicht werden. Deine gespeicherte Entwurfsfassung bleibt erhalten.';
        }
        header('Location: /stand/' . rawurlencode($slug) . '/verwalten#neuigkeiten', true, 303);
    }

    public function updateNews(string $slug, int $newsId): void
    {
        $stand = $this->managedStand($slug);
        if (!$stand) return;
        $body = trim((string) ($_POST['body'] ?? ''));
        if (!Csrf::check($_POST['csrf_token'] ?? null) || mb_strlen($body) < 3 || mb_strlen($body) > 1000) { http_response_code(422); return; }
        $photo = null;
        try {
            if (isset($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) $photo = (new UploadService())->process($_FILES['image']);
        } catch (\InvalidArgumentException $exception) {
            http_response_code(422); $_SESSION['operator_flash'] = $exception->getMessage(); header('Location: /stand/' . rawurlencode($slug) . '/verwalten#neuigkeiten-verlauf', true, 303); return;
        }
        $pdo = Database::connection();
        $oldFile = null;
        try {
            $pdo->beginTransaction();
            $find = $pdo->prepare("SELECT image_file_name FROM stand_news WHERE id = ? AND stand_id = ? AND status = 'published' AND (is_fixed = 1 OR expires_at > NOW()) FOR UPDATE");
            $find->execute([$newsId, $stand['id']]);
            $current = $find->fetch();
            if (!$current) { $pdo->rollBack(); if ($photo) UploadService::deletePublicFile($photo['file_name']); http_response_code(404); return; }
            $oldFile = $current['image_file_name'] ?? null;
            if ($photo) {
                $pdo->prepare("UPDATE stand_news SET body = ?, image_file_name = ?, image_mime_type = ?, image_width = ?, image_height = ? WHERE id = ?")->execute([$body, $photo['file_name'], $photo['mime_type'], $photo['width'], $photo['height'], $newsId]);
            }
            else $pdo->prepare('UPDATE stand_news SET body = ? WHERE id = ?')->execute([$body, $newsId]);
            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($photo) UploadService::deletePublicFile($photo['file_name']);
            throw $exception;
        }
        if ($photo && $oldFile && !UploadService::deletePublicFile((string) $oldFile)) error_log('News image cleanup failed after replacement.');
        $_SESSION['operator_flash'] = 'Die Neuigkeit wurde aktualisiert.';
        header('Location: /stand/' . rawurlencode($slug) . '/verwalten#neuigkeiten-verlauf', true, 303);
    }

    public function republishNews(string $slug, int $newsId): void
    {
        $stand = $this->managedStand($slug);
        if (!$stand) return;
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('operator_news_' . $stand['id'], 10, 3600)) { http_response_code(419); return; }
        $asFixed = isset($_POST['is_fixed']);
        $pdo = Database::connection();
        $find = $pdo->prepare('SELECT status, is_fixed, published_at, expires_at FROM stand_news WHERE id = ? AND stand_id = ? LIMIT 1');
        $find->execute([$newsId, $stand['id']]);
        $source = $find->fetch();
        if (!$source) { http_response_code(404); return; }
        $expiredAt = !empty($source['expires_at']) ? strtotime((string) $source['expires_at']) : strtotime((string) $source['published_at']) + 86400;
        if ($source['status'] === 'published' && (!empty($source['is_fixed']) || $expiredAt > time())) { http_response_code(422); return; }
        $pdo->beginTransaction();
        try {
            $pdo->prepare("UPDATE stand_news SET status = 'published', is_fixed = 0, published_at = NOW(), expires_at = DATE_ADD(NOW(), INTERVAL 24 HOUR), is_republication = 1 WHERE id = ? AND stand_id = ?")
                ->execute([$newsId, $stand['id']]);
            if ($asFixed) (new FixedNewsService($pdo))->select((int) $stand['id'], $newsId);
            FollowerService::queue((int) $stand['id'], 'news', $newsId);
            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
        $_SESSION['operator_flash'] = $asFixed
            ? 'Die Neuigkeit wurde als fester Hinweis reaktiviert.'
            : 'Die Neuigkeit wurde erneut veröffentlicht und wird nach 24 Stunden automatisch ausgeblendet.';
        header('Location: /stand/' . rawurlencode($slug) . '/verwalten#neuigkeiten-verlauf', true, 303);
    }

    public function deleteNews(string $slug, int $newsId): void
    {
        $stand = $this->managedStand($slug);
        if (!$stand) return;
        if (Csrf::check($_POST['csrf_token'] ?? null)) {
            $pdo = Database::connection();
            $pdo->beginTransaction();
            try {
                (new FixedNewsService($pdo))->clearOnRemoval((int) $stand['id'], $newsId);
                $find = $pdo->prepare("SELECT image_file_name FROM stand_news WHERE id = ? AND stand_id = ? AND status = 'published'");
                $find->execute([$newsId, $stand['id']]);
                $file = $find->fetchColumn();
                $pdo->prepare("UPDATE stand_news SET status = 'removed', is_fixed = 0, image_file_name = NULL, image_mime_type = NULL, image_width = NULL, image_height = NULL WHERE id = ? AND stand_id = ?")->execute([$newsId, $stand['id']]);
                $pdo->prepare('DELETE FROM stand_news_likes WHERE news_id = ?')->execute([$newsId]);
                $pdo->prepare("UPDATE notification_queue SET status = 'cancelled' WHERE news_id = ? AND status IN ('pending', 'processing')")->execute([$newsId]);
                $pdo->commit();
                if ($file && !UploadService::deletePublicFile((string) $file)) error_log('News image cleanup failed after removal.');
            } catch (\Throwable $exception) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $exception; }
        }
        $_SESSION['operator_flash'] = 'Die Neuigkeit wurde entfernt.';
        header('Location: /stand/' . rawurlencode($slug) . '/verwalten#neuigkeiten-verlauf', true, 303);
    }

    public function updateFixedNews(string $slug): void
    {
        $stand = $this->managedStand($slug);
        if (!$stand) return;
        if (!Csrf::check($_POST['csrf_token'] ?? null)) { http_response_code(419); return; }

        $expectsJson = str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
        $action = (string) ($_POST['fixed_news_action'] ?? 'select');
        $message = '';
        try {
            $service = new FixedNewsService();
            if ($action === 'toggle') {
                $enabled = isset($_POST['fixed_news_enabled']);
                $service->setEnabled((int) $stand['id'], $enabled);
                $message = $enabled ? 'Feste Hinweise sind aktiviert.' : 'Der feste Hinweis wurde deaktiviert.';
            } elseif ($action === 'select') {
                $value = trim((string) ($_POST['fixed_news_id'] ?? ''));
                if ($value === '' || !ctype_digit($value)) throw new \DomainException('Die Neuigkeit konnte nicht ausgewählt werden.');
                $newsId = (int) $value;
                $selected = isset($_POST['selected']);
                $service->selectWhileEnabled((int) $stand['id'], $selected ? $newsId : null);
                $message = $selected ? 'Der feste Hinweis wurde gespeichert.' : 'Der feste Hinweis wurde deaktiviert.';
            } else {
                throw new \DomainException('Die Auswahl konnte nicht gespeichert werden.');
            }
            $_SESSION['operator_flash'] = $message;
        } catch (\DomainException $exception) {
            http_response_code(422);
            $message = $exception->getMessage();
            $_SESSION['operator_flash'] = $message;
            if ($expectsJson) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['ok' => false, 'message' => $message], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                return;
            }
        }
        if ($expectsJson) {
            $state = Database::connection()->prepare('SELECT fixed_news_enabled, (SELECT id FROM stand_news WHERE stand_id = ? AND status = \'published\' AND is_fixed = 1 LIMIT 1) AS fixed_news_id FROM stands WHERE id = ?');
            $state->execute([$stand['id'], $stand['id']]);
            $current = $state->fetch() ?: [];
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => true, 'message' => $message, 'enabled' => !empty($current['fixed_news_enabled']), 'fixed_news_id' => isset($current['fixed_news_id']) ? (int) $current['fixed_news_id'] : null], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return;
        }
        header('Location: /stand/' . rawurlencode($slug) . '/verwalten#neuigkeiten-verlauf', true, 303);
    }

    public function restock(string $slug): void
    {
        $stand = $this->managedStand($slug);
        if (!$stand) return;
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('operator_restock_' . $stand['id'], 6, 3600)) { http_response_code(429); return; }
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $lock = $pdo->prepare('SELECT restocked_at FROM stands WHERE id = ? FOR UPDATE'); $lock->execute([$stand['id']]);
            $previous = $lock->fetchColumn();
            $notify = !$previous || strtotime((string) $previous) < time() - 7200;
            $pdo->prepare('UPDATE stands SET restocked_at = NOW(), last_confirmed_at = NOW() WHERE id = ?')->execute([$stand['id']]);
            if ($notify) FollowerService::queue((int) $stand['id'], 'restock');
            $pdo->commit();
            $_SESSION['operator_flash'] = 'Der Stand wurde als frisch aufgefüllt markiert.';
        } catch (\Throwable $exception) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $exception; }
        header('Location: /stand/' . rawurlencode($slug) . '/verwalten', true, 303);
    }

    public function uploadPhoto(string $slug): void
    {
        $stand = $this->managedStand($slug);
        if (!$stand) return;
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('operator_photo_' . $stand['id'], 10, 3600)) { http_response_code(419); return; }
        $pdo = Database::connection();
        $count = $pdo->prepare('SELECT COUNT(*) FROM stand_photos WHERE stand_id = ?'); $count->execute([$stand['id']]);
        if ((int) $count->fetchColumn() >= StandPhotoPolicy::MAX_PHOTOS) { $_SESSION['operator_flash'] = 'Es können höchstens ' . StandPhotoPolicy::MAX_PHOTOS . ' Standbilder gespeichert werden.'; }
        else {
            try {
                $photo = (new UploadService())->process($_FILES['photo'] ?? []);
                $sort = $pdo->prepare('SELECT COALESCE(MAX(sort_order), -1) + 1 FROM stand_photos WHERE stand_id = ?');
                $sort->execute([$stand['id']]);
                $sortOrder = (int) $sort->fetchColumn();
                $pdo->prepare('INSERT INTO stand_photos (stand_id, file_name, mime_type, width, height, alt_text, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)')->execute([$stand['id'], $photo['file_name'], $photo['mime_type'], $photo['width'], $photo['height'], 'Foto von ' . $stand['name'], $sortOrder]);
                $_SESSION['operator_flash'] = $sortOrder === 0
                    ? 'Das Bild wurde veröffentlicht und automatisch als Hauptbild festgelegt.'
                    : 'Das Bild wurde sicher verarbeitet und veröffentlicht.';
            } catch (\InvalidArgumentException $exception) { $_SESSION['operator_flash'] = $exception->getMessage(); }
        }
        header('Location: /stand/' . rawurlencode($slug) . '/verwalten#bilder', true, 303);
    }

    public function deletePhoto(string $slug, int $photoId): void
    {
        $stand = $this->managedStand($slug);
        if (!$stand) return;
        if (!Csrf::check($_POST['csrf_token'] ?? null) || ($_POST['confirm_delete'] ?? '') !== '1') { http_response_code(419); return; }
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT file_name FROM stand_photos WHERE id = ? AND stand_id = ?'); $stmt->execute([$photoId, $stand['id']]);
        $file = $stmt->fetchColumn();
        if (is_string($file) && preg_match('#^\d{4}/\d{2}/[a-f0-9]{48}\.webp$#', $file)) {
            $pdo->prepare('DELETE FROM stand_photos WHERE id = ? AND stand_id = ?')->execute([$photoId, $stand['id']]);
            if (!UploadService::deletePublicFile($file)) error_log('Operator photo cleanup failed.');
        }
        $_SESSION['operator_flash'] = 'Das Bild wurde entfernt.';
        header('Location: /stand/' . rawurlencode($slug) . '/verwalten#bilder', true, 303);
    }

    public function rotatePhoto(string $slug, int $photoId): void
    {
        $stand = $this->managedStand($slug);
        if (!$stand) return;
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('operator_photo_rotate_' . $stand['id'], 30, 3600)) { http_response_code(419); return; }
        $direction = (string) ($_POST['direction'] ?? '');
        $pdo = Database::connection();
        $fileName = null;
        $rotatedFileName = null;
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT file_name FROM stand_photos WHERE id = ? AND stand_id = ? FOR UPDATE');
            $stmt->execute([$photoId, $stand['id']]);
            $fileName = $stmt->fetchColumn();
            if (!is_string($fileName)) throw new \DomainException('Das Bild wurde nicht gefunden oder gehört nicht zu diesem Stand.');
            $dimensions = UploadService::rotatePublicFile($fileName, $direction);
            $rotatedFileName = $dimensions['file_name'];
            $pdo->prepare('UPDATE stand_photos SET file_name = ?, width = ?, height = ? WHERE id = ? AND stand_id = ?')->execute([$rotatedFileName, $dimensions['width'], $dimensions['height'], $photoId, $stand['id']]);
            $pdo->prepare("INSERT INTO audit_log (event_type, actor_type, subject_type, subject_id, metadata_json) VALUES ('stand_photo_rotated', 'operator', 'stand', ?, JSON_OBJECT('photo_id', ?, 'direction', ?))")->execute([$stand['id'], $photoId, $direction]);
            $pdo->commit();
            if (!UploadService::deletePublicFile($fileName)) error_log('Original stand photo cleanup failed after operator rotation.');
            $_SESSION['operator_flash'] = 'Das Bild wurde gedreht.';
        } catch (\DomainException | \InvalidArgumentException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($rotatedFileName !== null) UploadService::deletePublicFile($rotatedFileName);
            $_SESSION['operator_flash'] = $exception->getMessage();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($rotatedFileName !== null) UploadService::deletePublicFile($rotatedFileName);
            throw $exception;
        }
        header('Location: /stand/' . rawurlencode($slug) . '/verwalten#bilder', true, 303);
    }

    public function setPrimaryPhoto(string $slug, int $photoId): void
    {
        $this->reorderPhoto($slug, $photoId, 'first');
    }

    public function movePhoto(string $slug, int $photoId): void
    {
        $direction = (string) ($_POST['direction'] ?? '');
        if (!in_array($direction, ['left', 'right'], true)) {
            http_response_code(422);
            return;
        }
        $this->reorderPhoto($slug, $photoId, $direction);
    }

    private function reorderPhoto(string $slug, int $photoId, string $action): void
    {
        $stand = $this->managedStand($slug);
        if (!$stand) return;
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('operator_photo_order_' . $stand['id'], 60, 3600)) {
            http_response_code(419);
            return;
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT id FROM stand_photos WHERE stand_id = ? ORDER BY sort_order, id FOR UPDATE');
            $stmt->execute([$stand['id']]);
            $photoIds = array_map('intval', array_column($stmt->fetchAll(), 'id'));
            $currentIndex = array_search($photoId, $photoIds, true);
            if ($currentIndex === false) throw new \DomainException('Das Bild wurde nicht gefunden oder gehört nicht zu diesem Stand.');

            $targetIndex = match ($action) {
                'first' => 0,
                'left' => max(0, $currentIndex - 1),
                'right' => min(count($photoIds) - 1, $currentIndex + 1),
                default => throw new \DomainException('Die gewünschte Bildposition ist ungültig.'),
            };

            if ($targetIndex !== $currentIndex) {
                array_splice($photoIds, $currentIndex, 1);
                array_splice($photoIds, $targetIndex, 0, [$photoId]);
                $update = $pdo->prepare('UPDATE stand_photos SET sort_order = ? WHERE id = ? AND stand_id = ?');
                foreach ($photoIds as $sortOrder => $orderedPhotoId) {
                    $update->execute([$sortOrder, $orderedPhotoId, $stand['id']]);
                }
                $pdo->prepare("INSERT INTO audit_log (event_type, actor_type, subject_type, subject_id, metadata_json) VALUES ('stand_photo_reordered', 'operator', 'stand', ?, JSON_OBJECT('photo_id', ?, 'action', ?))")
                    ->execute([$stand['id'], $photoId, $action]);
            }
            $pdo->commit();
            $_SESSION['operator_flash'] = $action === 'first'
                ? 'Das Hauptbild wurde festgelegt.'
                : ($targetIndex === $currentIndex ? 'Das Bild befindet sich bereits am Rand.' : 'Die Bildreihenfolge wurde geändert.');
        } catch (\DomainException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $_SESSION['operator_flash'] = $exception->getMessage();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
        header('Location: /stand/' . rawurlencode($slug) . '/verwalten#bilder', true, 303);
    }

    private function stand(string $slug): ?array
    {
        $stand = (new StandRepository())->findPublished($slug);
        if (!$stand) { http_response_code(404); View::render('errors/404', [], 'Nicht gefunden'); return null; }
        return $stand;
    }

    private function managedStand(string $slug): ?array
    {
        $stand = $this->stand($slug);
        if (!$stand) return null;
        if (!OperatorAuth::canManage((int) $stand['id'])) { header('Location: /stand/' . rawurlencode($slug) . '/verwalten/anmelden', true, 303); return null; }
        return $stand;
    }

    private function expired(): void
    {
        http_response_code(410);
        View::render('errors/message', ['message' => 'Dieser Link ist ungültig, bereits verwendet oder abgelaufen.'], 'Zugang nicht möglich');
    }
}
