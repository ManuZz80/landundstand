<?php

declare(strict_types=1);

namespace App\Services;

use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\SvgWriter;

final class QrCodeService
{
    public function standPng(string $target): string
    {
        $code = new QrCode(data:$target, encoding:new Encoding('UTF-8'), errorCorrectionLevel:ErrorCorrectionLevel::High, size:960, margin:160, roundBlockSizeMode:RoundBlockSizeMode::Margin);
        return (new \Endroid\QrCode\Writer\PngWriter())->write($code)->getString();
    }

    public function svg(string $target, int $size = 360, array $foreground = [23, 59, 45], bool $responsive = false): string
    {
        if (!class_exists(QrCode::class)) {
            throw new \RuntimeException('Die QR-Code-Komponente ist nicht installiert.');
        }
        $qrCode = new QrCode(
            data: $target,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: max(160, min(1200, $size)),
            margin: 16,
            roundBlockSizeMode: RoundBlockSizeMode::Margin,
            foregroundColor: new \Endroid\QrCode\Color\Color(
                max(0, min(255, (int) ($foreground[0] ?? 23))),
                max(0, min(255, (int) ($foreground[1] ?? 59))),
                max(0, min(255, (int) ($foreground[2] ?? 45))),
            ),
            backgroundColor: new \Endroid\QrCode\Color\Color(255, 255, 255),
        );
        $svg = (new SvgWriter())->write($qrCode)->getString();
        if ($responsive) {
            $svg = preg_replace('/\swidth="[^"]+"\sheight="[^"]+"/', ' width="100%" height="100%"', $svg, 1) ?? $svg;
        }
        return $svg;
    }
}
