<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Support\DiscoverySource;

$view = (string) file_get_contents(BASE_PATH . '/app/Views/submission-form.php');
$controller = (string) file_get_contents(BASE_PATH . '/app/Controllers/SubmissionController.php');
$adminView = (string) file_get_contents(BASE_PATH . '/app/Views/admin/stand.php');
$privacy = (string) file_get_contents(BASE_PATH . '/app/Views/legal/privacy-full.php');
$migration = (string) file_get_contents(BASE_PATH . '/database/migrations/074_submission_discovery_source.sql');

$checks = [
    'Auswahl enthält die vorgesehenen Herkunftswege' => DiscoverySource::options()['radio'] === 'Radio'
        && DiscoverySource::options()['social_media'] === 'Social Media'
        && DiscoverySource::options()['messenger'] === 'WhatsApp oder anderer Messenger'
        && DiscoverySource::options()['other'] === 'Sonstiges',
    'Normalisierung akzeptiert nur bekannte Werte' => DiscoverySource::normalize('social_media') === 'social_media'
        && DiscoverySource::normalize('') === null
        && DiscoverySource::normalize('manipulated') === null,
    'Formular zeigt eine kompakte freiwillige Auswahlliste' => str_contains($view, 'Wie bist du auf Land &amp; Stand aufmerksam geworden?')
        && str_contains($view, 'name="discovery_source"')
        && str_contains($view, '(optional, nur intern)')
        && !preg_match('/<select name="discovery_source"[^>]*required/', $view),
    'Server validiert und speichert die Herkunft' => str_contains($controller, "'discovery_source' => DiscoverySource::normalize")
        && str_contains($controller, 'submission_kind, discovery_source, self_service')
        && str_contains($controller, "\$data['discovery_source']"),
    'Migration ergänzt Feld und Auswertungsindex' => str_contains($migration, 'ADD COLUMN discovery_source VARCHAR(40) NULL')
        && str_contains($migration, 'idx_stands_discovery_source'),
    'Administration zeigt die Herkunft intern lesbar an' => str_contains($adminView, 'Auf Land &amp; Stand aufmerksam geworden durch')
        && str_contains($adminView, 'DiscoverySource::label'),
    'Datenschutzerklärung dokumentiert die freiwillige interne Auswertung' => str_contains($privacy, 'wie du auf Land &amp; Stand aufmerksam geworden bist')
        && str_contains($privacy, 'nur intern ausgewertet, nicht veröffentlicht'),
];

$failed = 0;
foreach ($checks as $name => $passed) {
    echo ($passed ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
    if (!$passed) $failed++;
}

exit($failed === 0 ? 0 : 1);
