<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\OperatorBroadcastService;
use App\Support\Auth;
use App\Support\Csrf;
use App\Support\RateLimiter;
use App\Support\View;

final class AdminOperatorBroadcastController
{
    public function index(): void
    {
        Auth::requirePrimaryAdmin();
        $service = new OperatorBroadcastService();
        $success = $_SESSION['operator_broadcast_success'] ?? null;
        $error = $_SESSION['operator_broadcast_error'] ?? null;
        unset($_SESSION['operator_broadcast_success'], $_SESSION['operator_broadcast_error']);
        View::render('admin/operator-broadcasts', ['stats' => $service->stats(), 'broadcasts' => $service->recent(), 'success' => $success, 'error' => $error], 'Newsletter');
    }

    public function create(): void
    {
        Auth::requirePrimaryAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('operator_broadcast_' . Auth::id(), 10, 3600)) { http_response_code(419); return; }
        try {
            $result = (new OperatorBroadcastService())->create(
                (int) Auth::id(),
                (string) ($_POST['message_type'] ?? ''),
                (string) ($_POST['subject'] ?? ''),
                (string) ($_POST['body'] ?? ''),
                ($_POST['confirm_operational_scope'] ?? '') === '1',
                (string) ($_POST['operational_reason'] ?? '')
            );
            $_SESSION['operator_broadcast_success'] = 'Die Mitteilung wurde für ' . (int) $result['recipient_count'] . ' eindeutige Empfängeradresse(n) in die Versandwarteschlange gestellt.';
        } catch (\DomainException $exception) {
            $_SESSION['operator_broadcast_error'] = $exception->getMessage();
        } catch (\Throwable $exception) {
            error_log('Operator broadcast creation failed: ' . $exception->getCode());
            $_SESSION['operator_broadcast_error'] = 'Die Mitteilung konnte nicht eingeplant werden.';
        }
        header('Location: /admin/system/newsletter', true, 303);
    }

    public function testMail(): void
    {
        Auth::requirePrimaryAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('operator_broadcast_test_' . Auth::id(), 5, 3600)) { http_response_code(419); return; }
        try {
            (new OperatorBroadcastService())->createTest((int) Auth::id());
            $_SESSION['operator_broadcast_success'] = 'Die Testmail wurde eingeplant. Sie durchläuft jetzt dieselbe Warteschlange und denselben Cronjob wie ein echter Versand.';
        } catch (\DomainException $exception) {
            $_SESSION['operator_broadcast_error'] = $exception->getMessage();
        } catch (\Throwable $exception) {
            error_log('Operator broadcast test creation failed: ' . $exception->getCode());
            $_SESSION['operator_broadcast_error'] = 'Die Testmail konnte nicht eingeplant werden.';
        }
        header('Location: /admin/system/newsletter', true, 303);
    }
}
