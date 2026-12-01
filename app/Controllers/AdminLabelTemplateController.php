<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\LabelTemplateCatalogService;
use App\Services\LabelTemplateImportService;
use App\Support\Auth;
use App\Support\Csrf;
use App\Support\View;

final class AdminLabelTemplateController
{
    public function index(): void
    {
        Auth::requireAdmin();
        $filters = [
            'q' => mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 120),
            'manufacturer' => mb_substr(trim((string) ($_GET['manufacturer'] ?? '')), 0, 120),
            'paper_format' => mb_substr(trim((string) ($_GET['paper_format'] ?? '')), 0, 40),
            'verification_status' => mb_substr(trim((string) ($_GET['verification_status'] ?? '')), 0, 40),
            'label_width' => mb_substr(trim((string) ($_GET['label_width'] ?? '')), 0, 20),
            'label_height' => mb_substr(trim((string) ($_GET['label_height'] ?? '')), 0, 20),
        ];
        $page = max(1, (int) ($_GET['page'] ?? 1));
        try {
            $imports = (new LabelTemplateImportService())->recentImports();
            $catalogPage = (new LabelTemplateCatalogService())->adminPage($filters, $page);
        } catch (\Throwable) {
            $imports = [];
            $catalogPage = ['items' => [], 'total' => 0, 'page' => 1, 'total_pages' => 1, 'manufacturers' => [], 'paper_formats' => []];
            $_SESSION['label_template_message'] = $_SESSION['label_template_message'] ?? 'Der Datenbankkatalog ist noch nicht verfügbar. Bitte Migration 041 einspielen.';
        }
        View::render('admin/label-templates', [
            'templates' => $catalogPage['items'],
            'catalogPage' => $catalogPage,
            'imports' => $imports,
            'filters' => $filters,
            'preview' => $_SESSION['label_template_import_preview']['data'] ?? null,
            'previewToken' => $_SESSION['label_template_import_preview']['token'] ?? null,
            'message' => $_SESSION['label_template_message'] ?? null,
        ], 'Etikettenvorlagen verwalten');
        unset($_SESSION['label_template_message']);
    }

    public function previewImport(): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null)) { http_response_code(419); return; }
        $file = $_FILES['catalog'] ?? null;
        try {
            if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new \RuntimeException('Bitte wähle eine CSV- oder JSON-Datei aus.');
            $size = (int) ($file['size'] ?? 0);
            if ($size < 2 || $size > 2_097_152) throw new \RuntimeException('Die Importdatei muss zwischen 2 Byte und 2 MB groß sein.');
            $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
            if (!in_array($extension, ['csv', 'json'], true)) throw new \RuntimeException('Nur CSV- und JSON-Dateien sind erlaubt.');
            $temporary = (string) ($file['tmp_name'] ?? '');
            if (!is_uploaded_file($temporary)) throw new \RuntimeException('Die Upload-Datei ist ungültig.');
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($temporary) ?: '';
            if (!in_array($mime, ['application/json', 'text/json', 'text/csv', 'text/plain', 'application/csv', 'application/octet-stream'], true)) throw new \RuntimeException('Der Dateityp ist nicht zulässig.');
            $contents = file_get_contents($temporary);
            if ($contents === false) throw new \RuntimeException('Die Importdatei konnte nicht gelesen werden.');
            $preview = (new LabelTemplateImportService())->preview((string) $file['name'], $extension, $contents);
            $_SESSION['label_template_import_preview'] = ['token' => bin2hex(random_bytes(24)), 'created_at' => time(), 'data' => $preview];
            $_SESSION['label_template_message'] = 'Importvorschau erstellt. Es wurden noch keine Daten übernommen.';
        } catch (\Throwable $exception) {
            unset($_SESSION['label_template_import_preview']);
            $_SESSION['label_template_message'] = 'Importvorschau nicht möglich: ' . $exception->getMessage();
        }
        header('Location: /admin/system/etiketten-vorlagen#import-preview', true, 303);
    }

    public function commitImport(): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null)) { http_response_code(419); return; }
        $stored = $_SESSION['label_template_import_preview'] ?? null;
        $token = (string) ($_POST['preview_token'] ?? '');
        if (!is_array($stored) || !hash_equals((string) ($stored['token'] ?? ''), $token) || time() - (int) ($stored['created_at'] ?? 0) > 1800) {
            $_SESSION['label_template_message'] = 'Die Importvorschau ist abgelaufen. Bitte prüfe die Datei erneut.';
        } else {
            try {
                $counts = (new LabelTemplateImportService())->commit((array) $stored['data'], Auth::id());
                $_SESSION['label_template_message'] = sprintf('Import abgeschlossen: %d neu, %d aktualisiert, %d übersprungen, %d zurückgewiesen.', $counts['insert'], $counts['update'], $counts['skip'], $counts['reject']);
                unset($_SESSION['label_template_import_preview']);
            } catch (\Throwable) {
                $_SESSION['label_template_message'] = 'Der Import wurde vollständig zurückgerollt. Es wurden keine Teildaten übernommen.';
            }
        }
        header('Location: /admin/system/etiketten-vorlagen', true, 303);
    }

    public function updateStatus(int $id): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null)) { http_response_code(419); return; }
        try {
            $active = ($_POST['active'] ?? '') === '1';
            $updated = (new LabelTemplateCatalogService())->setActive($id, $active);
            $_SESSION['label_template_message'] = $updated ? ($active ? 'Vorlage aktiviert.' : 'Vorlage deaktiviert.') : 'Vorlage nicht gefunden.';
        } catch (\Throwable) {
            $_SESSION['label_template_message'] = 'Der Vorlagenstatus konnte nicht gespeichert werden.';
        }
        header('Location: /admin/system/etiketten-vorlagen', true, 303);
    }
}
