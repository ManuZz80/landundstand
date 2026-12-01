<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\QrCodeService;
use App\Support\Config;

final class QrController
{
    public function platform(): void
    {
        $this->respond(Config::publicUrl() . '/');
    }

    public function stand(string $publicId): void
    {
        $stand=(new \App\Repositories\StandRepository())->findPublishedByPublicId($publicId);
        if (!$stand) { http_response_code(404); return; }
        $png=(new QrCodeService())->standPng(Config::publicUrl().'/stand/'.rawurlencode($stand['slug']));
        header('Content-Type: image/png');
        header('Cache-Control: no-cache');
        header('Content-Disposition: '.(isset($_GET['download'])?'attachment':'inline').'; filename="land-und-stand-qr.png"');
        echo $png;
    }

    private function respond(string $target): void
    {
        header('Content-Type: image/svg+xml; charset=utf-8');
        header('Content-Disposition: inline; filename="land-und-stand-qr.svg"');
        header('Cache-Control: public, max-age=86400');
        echo (new QrCodeService())->svg($target);
    }
}
