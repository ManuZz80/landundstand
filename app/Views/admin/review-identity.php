<div class="review-identity notice">
    <p><strong>Bestätigte E-Mail:</strong> <?= e($review['reviewer_email'] ?: 'noch nicht bestätigt') ?><?php if (($review['email_matches'] ?? 0) > 0): ?> · <?= (int) $review['email_matches'] ?> weitere <?= (int) $review['email_matches'] === 1 ? 'Bewertung' : 'Bewertungen' ?> mit derselben Adresse<?php endif; ?></p>
    <?php if (!empty($review['identity_active'])): ?>
        <p><strong>IP-Adresse:</strong> <?= e($review['submitter_ip'] ?: 'nicht ermittelbar') ?></p>
        <p class="muted">Vergleich der letzten 24 Stunden: <?= (int) ($review['ip_matches_24h'] ?? 0) ?> gleiche IP · <?= (int) ($review['identifier_matches_24h'] ?? 0) ?> gleiche Browserkennung. Die technischen Kennungen werden spätestens nach 24 Stunden automatisch gelöscht.</p>
    <?php else: ?>
        <p class="muted">Technische IP- und Browserkennungen sind nicht mehr vorhanden. Sie werden nach 24 Stunden automatisch entfernt.</p>
    <?php endif; ?>
</div>
