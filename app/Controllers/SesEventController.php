<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\SesEventService;

final class SesEventController
{
    public function receive(): void
    {
        header('Cache-Control: no-store');
        header('Content-Type: text/plain; charset=utf-8');
        try {
            (new SesEventService())->handle((string) file_get_contents('php://input'));
            http_response_code(204);
        } catch (\JsonException|\InvalidArgumentException) {
            http_response_code(400);
            echo 'Invalid request.';
        } catch (\Throwable $error) {
            error_log('SES_EVENT_REJECTED: ' . $error::class);
            http_response_code(403);
            echo 'Request rejected.';
        }
    }
}
