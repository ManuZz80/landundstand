<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\QrCodeService;

if (!function_exists('e')) {
    function e(?string $value): string { return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
}

$stand = ['name' => 'Schweberei', 'slug' => 'schweberei-15936'];
$paypalHandle = 'mmertineit';
$qrSvg = (new QrCodeService())->svg('https://paypal.me/mmertineit', 800, [0, 0, 0], true);
ob_start();
require BASE_PATH . '/app/Views/operator/payment-sign-paypal.php';
$html = (string) ob_get_clean();
$html = str_replace('/assets/payment/paypal-schild-vorlage.png', 'http://127.0.0.1:8085/assets/payment/paypal-schild-vorlage.png', $html);
file_put_contents(BASE_PATH . '/QA/paypal-sign-preview.html', $html);

$weroQrUrl = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';
ob_start();
require BASE_PATH . '/app/Views/operator/payment-sign-wero.php';
$weroHtml = (string) ob_get_clean();
$weroHtml = str_replace('/assets/payment/wero-aufsteller-a4.png', 'http://127.0.0.1:8085/assets/payment/wero-aufsteller-a4.png', $weroHtml);
file_put_contents(BASE_PATH . '/QA/wero-sign-preview.html', $weroHtml);

echo "PASS PayPal and Wero sign previews rendered\n";
