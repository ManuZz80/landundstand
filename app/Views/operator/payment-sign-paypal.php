<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>PayPal-Schild – <?= e($stand['name']) ?></title>
<style>
@page{size:148mm 105mm;margin:0}
*{box-sizing:border-box}
html,body{margin:0;min-height:100%;background:#e9edf3;font-family:Arial,sans-serif}
body{display:grid;place-items:center;padding:18px}
.toolbar{position:fixed;z-index:10;top:14px;right:14px;display:flex;gap:8px}
.toolbar button,.toolbar a{border:0;border-radius:8px;padding:12px 16px;background:#fff;color:#062b61;font-weight:700;text-decoration:none;box-shadow:0 3px 18px #001c4733;cursor:pointer}
.sheet{position:relative;width:148mm;height:105mm;overflow:hidden;background:#fff;box-shadow:0 7px 28px #001c4730;-webkit-print-color-adjust:exact;print-color-adjust:exact}
.template{position:absolute;inset:0;width:100%;height:100%;display:block}
.handle-replacement{position:absolute;left:22.2%;top:55.55%;width:35.6%;height:9.35%;display:flex;align-items:center;justify-content:center;padding:0 2mm;background:linear-gradient(90deg,#e7f5ff 0%,#def0fb 100%);color:#073574;font-size:5mm;font-weight:800;line-height:1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.qr-replacement{position:absolute;left:67.9%;top:26.75%;width:28.35%;height:41.9%;display:grid;place-items:center;background:#fff;border-radius:2mm;overflow:hidden}
.qr-replacement svg{display:block;width:32mm;height:32mm;background:#fff}
.cut-line{position:absolute;z-index:3;inset:0;border:.2mm solid #000;pointer-events:none}
@media(max-width:620px){body{padding:70px 8px 12px}.sheet{width:calc(100vw - 16px);height:auto;aspect-ratio:148/105}.handle-replacement{font-size:3.4vw}.qr-replacement svg{width:21.62vw;height:21.62vw}.toolbar{left:8px;right:8px;justify-content:flex-end;flex-wrap:wrap}}
@media print{html,body{width:148mm;height:105mm;background:#fff}body{display:block;padding:0}.toolbar{display:none}.sheet{width:148mm;height:105mm;margin:0;box-shadow:none}}
</style>
</head>
<body>
<nav class="toolbar" aria-label="Schildaktionen"><a href="/stand/<?= rawurlencode($stand['slug']) ?>/verwalten#zahlungen">Zurück</a><button type="button" data-print-sign>Drucken / als PDF speichern</button></nav>
<main class="sheet" aria-label="PayPal-Zahlungsschild im A6-Querformat">
    <img class="template" src="/assets/payment/paypal-schild-vorlage.png" width="1536" height="1024" alt="">
    <div class="handle-replacement">@<?= e($paypalHandle) ?></div>
    <div class="qr-replacement" aria-label="QR-Code zum PayPal-Profil"><?= $qrSvg ?></div>
    <div class="cut-line" aria-hidden="true"></div>
</main>
<script nonce="<?= e(CSP_NONCE) ?>" defer src="/assets/js/payment-sign.js?v=1"></script>
</body>
</html>
