<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\MailHistoryRepository;
use App\Services\MailCronMonitor;
use App\Services\MailHistoryQueue;
use App\Services\MailHistoryService;
use App\Services\SesDeliveryTestService;
use App\Support\Auth;
use App\Support\Csrf;
use App\Support\RateLimiter;
use App\Support\View;

final class AdminMailHistoryController
{
    public function index(): void
    {
        Auth::requirePrimaryAdmin();
        header('Cache-Control: private, no-store');
        MailHistoryQueue::sync();
        $filters = MailHistoryRepository::filters($_GET);
        $repository = new MailHistoryRepository();
        try {
            $stats = $repository->summary($filters);
            $filters['page'] = min($filters['page'], max(1, (int) ceil($stats['total'] / 50)));
            View::render('admin/mail-history', ['filters' => $filters, 'stats' => $stats, 'rows' => $repository->rows($filters), 'campaigns' => $repository->campaigns($filters), 'cron' => MailCronMonitor::overview()], 'E-Mail-Historie');
        } catch (\Throwable) {
            http_response_code(503);
            View::render('errors/message', ['message' => 'Die E-Mail-Historie ist momentan nicht verfügbar. Bitte Migration und Datenbankverbindung prüfen.'], 'E-Mail-Historie');
        }
    }

    public function detail(int $id): void
    {
        Auth::requirePrimaryAdmin();
        header('Cache-Control: private, no-store');
        $row = (new MailHistoryRepository())->detail($id);
        if (!$row) { http_response_code(404); View::render('errors/message', ['message' => 'Dieser Historieneintrag ist nicht vorhanden oder wurde nach Ablauf der Aufbewahrungsfrist gelöscht.'], 'E-Mail-Historie'); return; }
        View::render('admin/mail-history-detail', ['row' => $row], 'E-Mail-Details');
    }

    public function deliveryTest(): void
    {
        Auth::requirePrimaryAdmin();
        header('Cache-Control: private, no-store');
        $notice = $_SESSION['ses_delivery_test_notice'] ?? null;
        unset($_SESSION['ses_delivery_test_notice']);
        try {
            $rows = (new SesDeliveryTestService())->latestRuns();
            View::render('admin/ses-delivery-test', ['rows' => $rows, 'notice' => $notice], 'SES-Zustelltest');
        } catch (\Throwable) {
            http_response_code(503);
            View::render('errors/message', ['message' => 'Der Zustelltest ist momentan nicht verfügbar. Bitte Migration und Datenbankverbindung prüfen.'], 'SES-Zustelltest');
        }
    }

    public function sendDeliveryTest(): void
    {
        Auth::requirePrimaryAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null)) { http_response_code(419); return; }
        if (($_POST['confirm_send'] ?? '') !== '1') {
            $_SESSION['ses_delivery_test_notice'] = ['type' => 'error', 'message' => 'Bitte bestätige den Versand an alle drei Testadressen.'];
            header('Location: /admin/system/email-zustelltest', true, 303); return;
        }
        if (!RateLimiter::allow('admin_ses_delivery_test_' . (int) Auth::id(), 1, 900)) {
            $_SESSION['ses_delivery_test_notice'] = ['type' => 'error', 'message' => 'Der Zustelltest kann frühestens nach 15 Minuten erneut ausgelöst werden.'];
            header('Location: /admin/system/email-zustelltest', true, 303); return;
        }
        try {
            $result = (new SesDeliveryTestService())->send($_POST);
            $accepted = count(array_filter($result['results'], static fn (string $status): bool => $status === 'accepted'));
            $_SESSION['ses_delivery_test_notice'] = ['type' => $accepted === 3 ? 'success' : 'error', 'message' => 'Testlauf ' . $result['run_id'] . ': ' . $accepted . ' von 3 Nachrichten wurden vom Mailanbieter angenommen. Die endgültige Zustellung erscheint nach dem SES-Ereignis.'];
        } catch (\DomainException $error) {
            $_SESSION['ses_delivery_test_notice'] = ['type' => 'error', 'message' => $error->getMessage()];
        } catch (\Throwable) {
            $_SESSION['ses_delivery_test_notice'] = ['type' => 'error', 'message' => 'Der Zustelltest konnte nicht vollständig ausgeführt werden. Details stehen in der E-Mail-Historie.'];
        }
        header('Location: /admin/system/email-zustelltest', true, 303);
    }

    public function export(): void
    {
        Auth::requirePrimaryAdmin();
        header('Cache-Control: private, no-store');
        $filters = MailHistoryRepository::filters($_GET);
        $repository = new MailHistoryRepository();
        // A consistent read keeps a long export stable while workers update messages.
        $pdo = MailHistoryService::database();
        $pdo->beginTransaction();
        try {
            $repository->summary($filters);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="email-historie.csv"');
            $stream = fopen('php://output', 'wb');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['Zeitpunkt', 'Kategorie', 'Versandgrund', 'Empfänger', 'Betreff', 'Versandstatus', 'Versandquelle', 'Fehlermeldung'], ';', '"', '');
            $offset = 0;
            do {
                $rows = $repository->rows($filters, 500, $offset);
                foreach ($rows as $row) fputcsv($stream, array_map([MailHistoryRepository::class, 'csvCell'], [$row['created_at'], MailHistoryService::CATEGORIES[$row['category']] ?? $row['category'], $row['reason'], $row['recipient'], $row['subject'], MailHistoryService::STATUSES[$row['status']] ?? $row['status'], $row['source'], $row['error_message'] ?? '']), ';', '"', '');
                $offset += count($rows);
            } while (count($rows) === 500);
            fclose($stream);
            $pdo->commit();
        } finally {
            if ($pdo->inTransaction()) $pdo->rollBack();
        }
    }
}
