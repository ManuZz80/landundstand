<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Support\View;

final class LegalController
{
    public function eggs(): void
    {
        View::render('legal/eggs', ['reviewedAt' => '24.10.2026'], 'Eier privat verkaufen in Brandenburg');
    }

    public function overview(): void
    {
        View::render('legal/overview', [], 'Rechtliches & Hinweise');
    }

    public function privateStands(): void
    {
        View::render('legal/private-stands', [], 'Sind private Verkaufsstände in Brandenburg erlaubt?');
    }

    public function placeholder(string $page): void
    {
        $views = [
            'lebensmittel-hygiene' => 'legal/food-hygiene',
            'hinweise-fuer-betreiber' => 'legal/operator-notes',
            'betreiberhinweise' => 'legal/operator-notes',
            'verkaufsstand-standort' => 'legal/location',
        ];
        if (isset($views[$page])) {
            View::render($views[$page], [], match ($page) {
                'lebensmittel-hygiene' => 'Lebensmittel & Hygiene',
                'verkaufsstand-standort' => 'Wo darf ein Verkaufsstand stehen?',
                default => 'Hinweise für Standbetreiber',
            });
            return;
        }
        $titles = [
            'datenschutz' => 'Datenschutz',
            'impressum' => 'Impressum',
            'nutzungsbedingungen' => 'Nutzungsbedingungen',
        ];
        if (!isset($titles[$page])) {
            http_response_code(404);
            View::render('errors/404', [], 'Nicht gefunden');
            return;
        }
        if ($page === 'datenschutz') {
            View::render('legal/privacy', [], 'Datenschutzerklärung');
            return;
        }
        if ($page === 'impressum') {
            View::render('legal/imprint', [], 'Impressum');
            return;
        }
        View::render('legal/terms', [], 'Nutzungsbedingungen');
    }
}

