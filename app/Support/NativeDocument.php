<?php
declare(strict_types=1);
namespace App\Support;

final class NativeDocument
{
    public static function uploadedImage(string $file): string
    {
        if (!preg_match('#^\d{4}/\d{2}/[a-f0-9]{48}\.webp$#D', $file)) return '';
        $base = realpath(BASE_PATH . '/storage/uploads');
        $path = realpath(BASE_PATH . '/storage/uploads/' . $file);
        if (!$base || !$path || !str_starts_with($path, $base . DIRECTORY_SEPARATOR) || !is_file($path)) return '';
        return 'data:image/webp;base64,' . base64_encode((string) file_get_contents($path));
    }

    public static function printable(string $html): string
    {
        $html = preg_replace('#<script\b[^>]*>.*?</script>#si', '', $html);
        $html = preg_replace('#<nav\b[^>]*>.*?</nav>#si', '', $html);
        return preg_replace_callback('#src="(/assets/payment/[a-z0-9-]+\.png)"#', static function ($match) {
            $file = BASE_PATH . '/public' . $match[1];
            return is_file($file) ? 'src="data:image/png;base64,' . base64_encode((string) file_get_contents($file)) . '"' : 'src=""';
        }, $html);
    }
}
