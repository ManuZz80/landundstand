<?php if (!empty($organicCertification)): ?>
<?php $organicControlBody = trim((string) ($organicCertification['control_body'] ?? '')); $organicControlLabel = $organicControlBody . ($organicControlBody !== '' ? ' · ' : '') . (string) $organicCertification['control_body_code']; ?>
<details id="bio-zertifizierung" class="panel disclosure-panel organic-certification-public">
    <summary><h2>Bio-Zertifizierung angegeben</h2></summary>
    <div class="disclosure-content form-stack">
        <dl class="organic-certification-details">
            <dt>Zertifiziertes Unternehmen</dt><dd><?= e((string) $organicCertification['certified_company']) ?></dd>
            <dt>Kontrollstelle und Kontrollstellencode</dt><dd><?= e($organicControlLabel) ?></dd>
            <dt>Als Bio angegebene Produkte</dt><dd><?= nl2br(e((string) $organicCertification['certified_products'])) ?></dd>
            <?php if (!empty($organicCertification['valid_until'])): ?><dt>Gültig bis</dt><dd><?= e(date('d.m.Y', strtotime((string) $organicCertification['valid_until']))) ?></dd><?php endif; ?>
            <?php if (!empty($organicCertification['certificate_url'])): ?><dt>Zertifikatsnachweis</dt><dd><a href="<?= e((string) $organicCertification['certificate_url']) ?>" target="_blank" rel="noopener noreferrer nofollow">Zertifikatslink öffnen</a></dd><?php endif; ?>
        </dl>
        <?php if (empty($organicCertification['valid_until'])): ?><p class="muted">Es wurde kein Ablaufdatum angegeben. Land &amp; Stand übernimmt keine fortlaufende Gültigkeitsprüfung; die Aktualisierung liegt beim Standbetreiber.</p><?php endif; ?>
        <p class="organic-disclaimer">Die Angaben zur Bio-Zertifizierung stammen vom Standbetreiber und wurden von Land &amp; Stand nicht unabhängig geprüft.</p>
        <p><a href="#melden">Möglicherweise falsche Bio-Angaben melden</a></p>
    </div>
</details>
<?php endif; ?>
