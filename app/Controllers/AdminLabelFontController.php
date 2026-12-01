<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\LabelFontCatalogService;
use App\Support\Auth;
use App\Support\Csrf;
use App\Support\View;

final class AdminLabelFontController
{
    public function index(): void
    {
        Auth::requireAdmin();
        View::render('admin/label-fonts', [
            'fonts' => (new LabelFontCatalogService())->fonts(true),
            'message' => $_SESSION['label_font_message'] ?? null,
        ], 'Etikettenschriften verwalten');
        unset($_SESSION['label_font_message']);
    }

    public function update(string $id): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null)) { http_response_code(419); return; }
        $active = ($_POST['active'] ?? '') === '1';
        try {
            $updated = (new LabelFontCatalogService())->setActive($id, $active);
            $_SESSION['label_font_message'] = $updated ? ($active ? 'Die Schrift ist öffentlich verfügbar.' : 'Die Schrift wurde deaktiviert.') : 'Die Schrift wurde nicht gefunden.';
        } catch (\Throwable) {
            $_SESSION['label_font_message'] = 'Der Status konnte nicht gespeichert werden. Bitte prüfe, ob Migration 040 eingespielt wurde.';
        }
        header('Location: /admin/system/etiketten-schriften', true, 303);
    }
}
