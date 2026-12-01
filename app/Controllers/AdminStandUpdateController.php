<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\Mailer;
use App\Services\StandUpdateService;
use App\Support\Auth;
use App\Support\Config;
use App\Support\Csrf;
use App\Support\RateLimiter;

final class AdminStandUpdateController
{
    public function review(int $requestId): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null)) { http_response_code(419); return; }
        $decision = (string) ($_POST['decision'] ?? '');
        $reason = trim((string) ($_POST['reason'] ?? ''));
        $standId = (int) ($_POST['stand_id'] ?? 0);
        if (!in_array($decision, ['approve', 'reject'], true) || $reason === '' || mb_strlen($reason) > 500) {
            $_SESSION['flash_admin_status_error'] = 'Bitte wähle Freigabe oder Ablehnung und gib eine kurze Begründung an.';
            header('Location: /admin/stands/' . $standId, true, 303);
            return;
        }
        try {
            $result = (new StandUpdateService())->review($requestId, $decision, $reason);
            $message = $decision === 'approve' ? 'Der Änderungsvorschlag wurde freigegeben und veröffentlicht.' : 'Der Änderungsvorschlag wurde abgelehnt.';
            $_SESSION['flash_admin_status_success'] = $message;
            try {
                (new Mailer())->sendTemplated($result['email'],
            $decision === 'approve' ? 'Deine Standänderung wurde freigegeben' : 'Entscheidung zu deiner Standänderung',
            $decision === 'approve' ? 'Änderungen freigegeben' : 'Änderungsvorschlag abgelehnt',
            [$message, 'Betroffene Angaben:', ...$result['paragraphs'], 'Begründung: ' . $reason],
            'Land & Stand öffnen',
            Config::publicUrl(),
            ['history' => ['stand_id' => $result['stand_id'], 'reason' => 'Entscheidung über Standänderung']] + ['attachments' => $result['attachments']]);
            } catch (\Throwable $exception) {
                error_log('Stand update decision mail failed: ' . $exception->getMessage());
                $_SESSION['flash_admin_status_success'] .= ' Die Benachrichtigungs-E-Mail konnte nicht versendet werden.';
            }
            $standId = $result['stand_id'];
        } catch (\DomainException | \InvalidArgumentException $exception) {
            $_SESSION['flash_admin_status_error'] = $exception->getMessage();
        }
        header('Location: /admin/stands/' . $standId, true, 303);
    }

    public function resend(int $requestId): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null)) { http_response_code(419); return; }
        $standId = (int) ($_POST['stand_id'] ?? 0);
        if (!RateLimiter::allow('stand_update_resend_' . $requestId, 3, 3600)) {
            $_SESSION['flash_admin_status_error'] = 'Die Bestätigungs-E-Mail wurde bereits mehrfach versendet. Bitte später erneut versuchen.';
            header('Location: /admin/stands/' . $standId, true, 303);
            return;
        }
        try {
            $request = (new StandUpdateService())->resendConfirmation($requestId);
            if (!$request) throw new \DomainException('Für diesen Vorschlag kann keine Bestätigungs-E-Mail versendet werden.');
            $link = rtrim(Config::publicUrl(), '/') . '/stand-aktualisierung/bestaetigen/' . $request['token'];
            (new Mailer())->sendTemplated($request['email'],
            'Änderungen für deinen Verkaufsstand bestätigen',
            'Änderungsvorschlag bestätigen',
            ["Für den Stand „{$request['name']}“ wurden folgende Änderungen eingereicht:", ...$request['paragraphs'], 'Der neue Bestätigungslink ist 72 Stunden gültig.'],
            'Änderungen bestätigen',
            $link,
            ['history' => ['stand_id' => $request['stand_id'], 'reason' => 'Bestätigung der Standänderung erneut angefordert']] + ['attachments' => $request['attachments']]);
            $_SESSION['flash_admin_status_success'] = 'Die Bestätigungs-E-Mail wurde erneut versendet.';
        } catch (\DomainException $exception) {
            $_SESSION['flash_admin_status_error'] = $exception->getMessage();
        } catch (\Throwable $exception) {
            error_log('Stand update confirmation resend failed: ' . $exception->getMessage());
            $_SESSION['flash_admin_status_error'] = 'Die Bestätigungs-E-Mail konnte nicht versendet werden.';
        }
        header('Location: /admin/stands/' . $standId, true, 303);
    }
}
