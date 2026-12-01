<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Support\View;

final class ProviderController
{
    public function index(): void
    {
        View::render('providers', [], 'Für Anbieter');
    }
}
