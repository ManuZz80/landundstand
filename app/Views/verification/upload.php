<section class="content-shell">
    <p class="eyebrow">Standverifizierung</p><h1>Nachweis für <?= e($stand['name']) ?> hochladen</h1>
    <p class="intro"><?= e(trim(($stand['postal_code'] ?? '') . ' ' . $stand['locality'])) ?></p>
    <?php if ($error): ?><div class="status-message error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <div class="notice">Das Foto soll den tatsächlichen Verkaufsstand, das sichtbar angebrachte offizielle Land-&amp;-Stand-Material und genügend Umgebung zeigen. Das Foto wird nicht öffentlich angezeigt.</div>
    <form class="panel" method="post" enctype="multipart/form-data"><?= csrf_field() ?><label>Beweisfoto (JPEG, PNG oder WebP, maximal 8 MB)<input type="file" name="proof_photo" accept="image/jpeg,image/png,image/webp" required></label><?php require dirname(__DIR__) . '/partials/image-authenticity-notice.php'; ?><label class="check"><input type="checkbox" name="processing_consent" value="1" required> <span>Ich habe die <a href="/rechtliches/datenschutz" target="_blank" rel="noopener noreferrer">Hinweise zur Datenverarbeitung</a> gelesen und bin mit der Verarbeitung zur Prüfung einverstanden.</span></label><?= turnstile_widget('verification_upload') ?><button class="button primary" type="submit">Nachweis zur Prüfung senden</button></form>
</section>
