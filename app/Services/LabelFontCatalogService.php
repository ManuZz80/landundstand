<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Database;
use PDOException;

final class LabelFontCatalogService
{
    private const EXTENSIONS = ['ttf', 'otf', 'woff', 'woff2'];
    private const MAX_BYTES = 10_485_760;
    private const EXCLUDED_FOLDERS = ['free-monogram', 'loki-cola'];

    public function fonts(bool $includeInactive = false): array
    {
        $root = BASE_PATH . '/public/assets/fonts/etiketten';
        if (!is_dir($root)) return [];
        $rootReal = realpath($root);
        if ($rootReal === false) return [];
        $states = $this->states();
        $fonts = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($rootReal, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if (!$file->isFile() || $file->isLink()) continue;
            $extension = strtolower($file->getExtension());
            if (!in_array($extension, self::EXTENSIONS, true)) continue;
            $absolute = $file->getPathname();
            $real = realpath($absolute);
            if ($real === false || !str_starts_with($real, $rootReal . DIRECTORY_SEPARATOR)) continue;
            $relative = str_replace('\\', '/', substr($real, strlen($rootReal) + 1));
            $topLevelFolder = strtolower(explode('/', $relative, 2)[0]);
            if (in_array($topLevelFolder, self::EXCLUDED_FOLDERS, true)) continue;
            if (!$this->validFont($real, $extension)) continue;
            $active = ($states[$relative] ?? true) === true;
            if (!$includeInactive && !$active) continue;
            $fonts[] = $this->describe($relative, $extension, $active, (int) $file->getSize());
        }
        usort($fonts, static fn (array $a, array $b): int => strnatcasecmp($a['label'], $b['label']));
        return $fonts;
    }

    public function setActive(string $id, bool $active): bool
    {
        $font = null;
        foreach ($this->fonts(true) as $candidate) {
            if (hash_equals($candidate['id'], $id)) { $font = $candidate; break; }
        }
        if ($font === null) return false;
        Database::connection()->prepare('INSERT INTO label_font_settings (relative_path, is_active, updated_at) VALUES (?, ?, NOW()) ON DUPLICATE KEY UPDATE is_active = VALUES(is_active), updated_at = NOW()')
            ->execute([$font['relative_path'], $active ? 1 : 0]);
        return true;
    }

    private function states(): array
    {
        try {
            $rows = Database::connection()->query('SELECT relative_path, is_active FROM label_font_settings')->fetchAll();
        } catch (PDOException $exception) {
            if (in_array((string) $exception->getCode(), ['42S02', '42S22'], true)) return [];
            throw $exception;
        }
        $states = [];
        foreach ($rows as $row) $states[(string) $row['relative_path']] = (bool) $row['is_active'];
        return $states;
    }

    private function validFont(string $path, string $extension): bool
    {
        $size = filesize($path);
        if ($size === false || $size < 512 || $size > self::MAX_BYTES) return false;
        $handle = @fopen($path, 'rb');
        if (!$handle) return false;
        $magic = (string) fread($handle, 4);
        fclose($handle);
        return match ($extension) {
            'ttf' => in_array($magic, ["\x00\x01\x00\x00", 'true', 'typ1'], true),
            'otf' => $magic === 'OTTO',
            'woff' => $magic === 'wOFF',
            'woff2' => $magic === 'wOF2',
            default => false,
        };
    }

    private function describe(string $relative, string $extension, bool $active, int $bytes): array
    {
        $segments = explode('/', $relative);
        $folder = count($segments) > 1 ? $segments[0] : pathinfo($relative, PATHINFO_FILENAME);
        $family = $this->humanize($folder);
        $base = pathinfo($relative, PATHINFO_FILENAME);
        $style = preg_match('/(?:italic|oblique)/i', $base) ? 'italic' : 'normal';
        $weight = match (true) {
            preg_match('/(?:thin|100)/i', $base) === 1 => 100,
            preg_match('/(?:extra[-_ ]?light|ultra[-_ ]?light|200)/i', $base) === 1 => 200,
            preg_match('/(?:light|300)/i', $base) === 1 => 300,
            preg_match('/(?:medium|500)/i', $base) === 1 => 500,
            preg_match('/(?:semi[-_ ]?bold|demi[-_ ]?bold|600)/i', $base) === 1 => 600,
            preg_match('/(?:extra[-_ ]?bold|ultra[-_ ]?bold|800)/i', $base) === 1 => 800,
            preg_match('/(?:black|heavy|900)/i', $base) === 1 => 900,
            preg_match('/bold|700/i', $base) === 1 => 700,
            default => 400,
        };
        $styleLabel = trim(preg_replace('/(?i)regular|normal/', '', str_replace(['-', '_'], ' ', $base)) ?? '');
        if ($styleLabel === '' || strcasecmp($styleLabel, str_replace('-', ' ', $folder)) === 0) $styleLabel = $style === 'italic' ? 'Italic' : 'Regular';
        $url = '/assets/fonts/etiketten/' . implode('/', array_map('rawurlencode', $segments));
        $id = substr(hash('sha256', $relative), 0, 24);
        return [
            'id' => $id,
            'family' => $family,
            'label' => $family . ' – ' . $styleLabel,
            'face_family' => 'LandStandLabel-' . $id,
            'style' => $style,
            'weight' => $weight,
            'format' => $extension,
            'url' => $url,
            'relative_path' => $relative,
            'active' => $active,
            'bytes' => $bytes,
        ];
    }

    private function humanize(string $value): string
    {
        $value = preg_replace('/[-_]+/', ' ', $value) ?? $value;
        return mb_convert_case(trim($value), MB_CASE_TITLE, 'UTF-8');
    }
}
