<?php
$newsShareStandName = (string) ($item['stand_name'] ?? $stand['name'] ?? 'Verkaufsstand');
$newsShareStandSlug = (string) ($item['slug'] ?? $stand['slug'] ?? '');
$newsShareBody = trim((string) preg_replace('/\s+/u', ' ', (string) ($item['body'] ?? '')));
$newsShareExcerpt = mb_strimwidth($newsShareBody, 0, 180, '…', 'UTF-8');
$newsShareUrl = canonical('stand/' . rawurlencode($newsShareStandSlug)) . '#neuigkeit-' . (int) $item['id'];
$newsShareTitle = 'Neuigkeit von ' . $newsShareStandName;
$newsShareText = 'Neuigkeit von „' . $newsShareStandName . '“: ' . $newsShareExcerpt;
?>
<details class="news-share" data-share-panel data-share-url="<?= e($newsShareUrl) ?>" data-share-title="<?= e($newsShareTitle) ?>" data-share-text="<?= e($newsShareText) ?>">
    <summary><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8.5 12.8 15.8 8M8.5 11.2l7.3 4.1"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="6.5" r="2.5"/><circle cx="18" cy="17.5" r="2.5"/></svg><span>Neuigkeit teilen</span></summary>
    <div class="news-share-popover">
        <div class="stand-share-actions" aria-label="Diese Neuigkeit teilen">
            <button class="stand-share-button stand-share-button--native" type="button" data-share-native aria-label="Über Gerät teilen" title="Über Gerät teilen"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8.5 12.8 15.8 8M8.5 11.2l7.3 4.1"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="6.5" r="2.5"/><circle cx="18" cy="17.5" r="2.5"/></svg></button>
            <button class="stand-share-button stand-share-button--chat" type="button" data-share-service="wa" aria-label="Über WhatsApp teilen" title="Über WhatsApp teilen" style="--share-color:#168b4c"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 11.8a8 8 0 0 1-11.8 7L4 20l1.2-4.1A8 8 0 1 1 20 11.8Z"/><path d="M8.7 8.2c.3-.5.6-.5.9-.5h.5l1 2.2-.7.9c.7 1.4 1.8 2.4 3.2 3.1l.9-1 2.2 1.1v.5c0 .4-.1.7-.5 1-1 .7-2.3.6-4.3-.4-1.8-.9-3.2-2.3-4.1-4.1-.8-1.6-.4-2.3.9-2.8Z"/></svg></button>
            <button class="stand-share-button stand-share-button--badge" type="button" data-share-service="fb" aria-label="Auf Facebook teilen" title="Auf Facebook teilen" style="--share-color:#1877f2"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M13.2 20v-6h2l.3-2.5h-2.3V10c0-.7.2-1.2 1.2-1.2h1.3V6.6c-.2 0-1-.1-1.9-.1-1.9 0-3.2 1.2-3.2 3.3v1.7H8.5V14h2.1v6"/></svg></button>
            <button class="stand-share-button stand-share-button--badge" type="button" data-share-service="pin" aria-label="Auf Pinterest teilen" title="Auf Pinterest teilen" style="--share-color:#bd081c"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M9.8 20c.7-2.2 1.2-4.3 1.5-5.7-.7-1.3.1-4 1.6-4 1.2 0 1.7.9 1.7 2 0 1.2-.8 3-1.2 4.7-.3 1.4.7 2.5 2 2.5 2.4 0 4.1-2.5 4.1-6.1 0-3.2-2.3-5.4-5.6-5.4-3.8 0-6.1 2.9-6.1 5.8 0 1.2.4 2.4 1 3 .1.1.1.2.1.4l-.4 1.6c-.1.5-.5.6-.9.4-2.2-1-3.5-4-3.5-6.4 0-5.2 3.8-10 10.9-10 5.7 0 10.2 4.1 10.2 9.5 0 5.7-3.6 10.3-8.6 10.3-1.7 0-3.3-.9-3.8-1.9l-1 4c-.4 1.4-1.4 3.2-2 4.3" transform="scale(.72) translate(4.7 1.2)"/></svg></button>
            <button class="stand-share-button stand-share-button--solid" type="button" data-share-service="tg" aria-label="Über Telegram teilen" title="Über Telegram teilen" style="--share-color:#2788c9"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3.5 11.2 16.3-6.3c.8-.3 1.5.2 1.2 1.4l-2.8 13c-.2.9-.8 1.1-1.6.7l-4.3-3.2-2.1 2c-.2.2-.4.4-.8.4l.3-4.4 8.1-7.3c.4-.3-.1-.5-.5-.2l-10 6.3-4.3-1.4c-.9-.3-.9-.9.5-1.4Z"/></svg></button>
            <?php require __DIR__ . '/fediverse-share.php'; ?>
            <button class="stand-share-button stand-share-button--copy" type="button" data-share-copy aria-label="Neuigkeitenlink kopieren" title="Neuigkeitenlink kopieren"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9.7 14.3a4 4 0 0 0 5.7 0l2.8-2.8a4 4 0 0 0-5.7-5.7l-1.6 1.6M14.3 9.7a4 4 0 0 0-5.7 0l-2.8 2.8a4 4 0 0 0 5.7 5.7l1.6-1.6"/></svg></button>
        </div>
        <span class="stand-share-status" role="status" aria-live="polite" data-share-status></span>
    </div>
</details>
