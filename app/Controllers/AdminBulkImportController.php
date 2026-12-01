<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\BulkStandImportService;
use App\Support\Auth;
use App\Support\Csrf;
use App\Support\RateLimiter;
use App\Support\View;

final class AdminBulkImportController
{
    public function index(): void
    {
        Auth::requireAdmin();
        $overview = (new BulkStandImportService())->adminOverview();
        View::render('admin/bulk-imports', $overview + ['message' => $_SESSION['flash_admin_success'] ?? null], 'Massenimporte');
        unset($_SESSION['flash_admin_success']);
    }

    public function decideAccess(int $id): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('admin_bulk_import_' . Auth::id(), 30, 3600)) { http_response_code(419); return; }
        try { (new BulkStandImportService())->decideAccess($id, (string) ($_POST['decision'] ?? ''), (int) Auth::id()); $_SESSION['flash_admin_success'] = 'Die Importfreigabe wurde aktualisiert.'; }
        catch (\DomainException $exception) { $_SESSION['flash_admin_success'] = $exception->getMessage(); }
        header('Location: /admin/system/massenimporte', true, 303);
    }

    public function decideBatch(int $id): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('admin_bulk_import_' . Auth::id(), 30, 3600)) { http_response_code(419); return; }
        try { (new BulkStandImportService())->decideBatch($id, (string) ($_POST['decision'] ?? ''), (int) Auth::id()); $_SESSION['flash_admin_success'] = 'Der Importstatus wurde aktualisiert.'; }
        catch (\DomainException $exception) { $_SESSION['flash_admin_success'] = $exception->getMessage(); }
        header('Location: /admin/system/massenimporte', true, 303);
    }
}
