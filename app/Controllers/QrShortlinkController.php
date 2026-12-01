<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Support\Config;

final class QrShortlinkController
{
    public function redirect(string $code): void
    {
        $routes = require BASE_PATH . '/config/qr_shortlinks.php';
        if (!isset($routes[$code])) {
            http_response_code(404);
            return;
        }

        $target = Config::qrCampaignBaseUrl() . '/?mtm_campaign=' . rawurlencode($routes[$code]);
        header('Location: ' . $target, true, 302);
    }
}
