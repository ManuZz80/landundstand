<?php
use App\Services\MailHistoryService as History;
$timeLabel = static fn (?string $value): string => $value ? date('d.m.Y H:i:s', strtotime($value)) : '–';
?>
<section class="content-shell admin-page form-stack ses-delivery-test-page">
    <div class="button-row"><a href="/admin/system/email-historie">← Zur E-Mail-Historie</a><a href="/admin">Zum Dashboard</a></div>
    <div><p class="eyebrow">Administration</p><h1>SES-Zustelltest</h1><p>Versendet genau eine eindeutig markierte Nachricht an Outlook, Gmail und Web.de. Annahme und spätere SES-Zustellereignisse werden gemeinsam protokolliert.</p></div>
    <?php if (is_array($notice)): ?><div class="status-message <?= ($notice['type'] ?? '') === 'success' ? 'success' : 'error' ?>" role="status"><?= e($notice['message'] ?? '') ?></div><?php endif; ?>
    <section class="panel form-stack" aria-labelledby="ses-test-form-heading">
        <h2 id="ses-test-form-heading">Neuen Testlauf starten</h2>
        <form class="form-stack" method="post" action="/admin/system/email-zustelltest">
            <?= csrf_field() ?>
            <div class="form-grid">
                <label>Outlook-Adresse<input type="email" name="outlook" autocomplete="off" placeholder="name@outlook.com" required></label>
                <label>Gmail-Adresse<input type="email" name="gmail" autocomplete="off" placeholder="name@gmail.com" required></label>
                <label>Web.de-Adresse<input type="email" name="webde" autocomplete="off" placeholder="name@web.de" required></label>
            </div>
            <label class="check"><input type="checkbox" name="confirm_send" value="1" required> Ich bestätige den Versand von genau drei Testmails. Der nächste Testlauf ist frühestens nach 15 Minuten möglich.</label>
            <div class="button-row"><button class="button primary" type="submit">Drei Testmails senden</button><a class="button secondary" href="/admin/system/email-zustelltest">Status aktualisieren</a></div>
        </form>
    </section>
    <section class="panel form-stack" aria-labelledby="ses-test-history-heading">
        <h2 id="ses-test-history-heading">Letzte Testnachrichten</h2>
        <div class="table-wrap"><table><thead><tr><th>Zeitpunkt</th><th>Empfänger</th><th>Testlauf</th><th>Status</th><th>Anbieter-ID</th><th>Zustellereignis</th></tr></thead><tbody>
        <?php foreach ($rows as $row): ?><tr><td><a href="/admin/system/email-historie/<?= (int) $row['id'] ?>"><?= e($timeLabel($row['created_at'])) ?></a></td><td><?= e($row['recipient']) ?></td><td><?= e($row['reason']) ?></td><td><?= e(History::STATUSES[$row['status']] ?? $row['status']) ?></td><td><?= e($row['provider_message_id'] ?: '–') ?></td><td><?= e($timeLabel($row['delivered_at'] ?: $row['bounced_at'] ?: $row['complained_at'] ?: $row['rejected_at'] ?: $row['delayed_at'])) ?></td></tr><?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="6">Noch kein Zustelltest protokolliert.</td></tr><?php endif; ?>
        </tbody></table></div>
    </section>
</section>
