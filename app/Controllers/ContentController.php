<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Support\View;

final class ContentController
{
    public function about(): void { View::render('content/about', [], 'Über Land & Stand'); }
    public function faq(): void { View::render('content/faq', [], 'Häufige Fragen und Antworten'); }
    public function contact(): void { View::render('content/contact', [], 'Kontakt zu Land & Stand'); }
    public function apiDocumentation(): void { View::render('content/api-documentation', [], 'API-Dokumentation'); }
}
