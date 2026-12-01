<?php

declare(strict_types=1);

namespace App\Support;

use Throwable;

final class CronCommand
{
    private static ?string $job = null;

    public static function start(string $job): void
    {
        if (PHP_SAPI !== 'cli') {
            http_response_code(404);
            exit(1);
        }

        self::$job = self::cleanToken(basename($job), 'unknown');
        ini_set('display_errors', '0');

        set_exception_handler(static function (Throwable $error): never {
            self::writeFailure('exception', 1, $error);
            exit(1);
        });

        register_shutdown_function(static function (): void {
            $error = error_get_last();
            if (!is_array($error) || !in_array((int) ($error['type'] ?? 0), [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR], true)) {
                return;
            }
            self::writeFailure('fatal_error', 1);
        });
    }

    public static function finish(int $failures = 0, bool $complete = true, ?string $successOutput = null): never
    {
        $failures = max(0, $failures);
        if (!$complete || $failures > 0) {
            self::writeFailure($complete ? 'processing_failed' : 'monitoring_incomplete', max(1, $failures));
            exit(1);
        }

        if ($successOutput !== null && $successOutput !== '') {
            fwrite(STDOUT, rtrim($successOutput, "\r\n") . PHP_EOL);
        }
        exit(0);
    }

    private static function writeFailure(string $reason, int $failures, ?Throwable $error = null): void
    {
        $parts = [
            'CRON_FAILED',
            'job=' . (self::$job ?? 'unknown'),
            'reason=' . self::cleanToken($reason, 'unknown'),
            'failures=' . max(1, $failures),
        ];
        if ($error !== null) {
            $parts[] = 'exception=' . self::cleanToken($error::class, 'Throwable');
            $message = self::safeMessage($error->getMessage());
            if ($message !== '') {
                $parts[] = 'message=' . $message;
            }
        }
        fwrite(STDERR, implode(' ', $parts) . PHP_EOL);
    }

    private static function cleanToken(string $value, string $fallback): string
    {
        $value = preg_replace('/[^A-Za-z0-9_.:-]/', '_', $value) ?? '';
        return substr($value !== '' ? $value : $fallback, 0, 160);
    }

    private static function safeMessage(string $message): string
    {
        $message = preg_replace('/\b(?:mysql|mariadb):[^\s]+/iu', '[database_connection_redacted]', $message) ?? '';
        $message = preg_replace('/\b(password|passwd|pwd|secret|token)\s*=\s*[^\s;,]+/iu', '$1=[redacted]', $message) ?? '';
        $message = preg_replace('~https?://\S+~iu', '[url_redacted]', $message) ?? '';
        $message = preg_replace('/\b[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}\b/iu', '[email_redacted]', $message) ?? '';
        $message = preg_replace('/\b(?:\d{1,3}\.){3}\d{1,3}\b/u', '[network_address_redacted]', $message) ?? '';
        $message = preg_replace('/\b[a-f0-9]{24,}\b/iu', '[identifier_redacted]', $message) ?? '';
        $message = preg_replace('/([\'\"])(.*?)\1/u', '$1[value_redacted]$1', $message) ?? '';
        $message = trim(preg_replace('/[\x00-\x1f\x7f]+/u', ' ', $message) ?? '');
        return str_replace(' ', '_', mb_substr($message, 0, 240));
    }
}
