<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Config;
use App\Support\Env;

final class RobotsService
{
    public static function content(): string
    {
        if ((Env::get('APP_ENV', 'production') ?? 'production') !== 'production') {
            return "User-agent: *\nDisallow: /\n";
        }

        return "User-agent: *\nAllow: /\nSitemap: " . Config::publicUrl() . "/sitemap.xml\n";
    }
}
