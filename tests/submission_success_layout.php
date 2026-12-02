<?php

declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function render_submission_success(string $kind, string $message): string
{
    $submissionKind = $kind;
    ob_start();
    require __DIR__ . '/../app/Views/submission-success.php';
    return (string) ob_get_clean();
}

function submission_success_xpath(string $html): DOMXPath
{
    $dom = new DOMDocument();
    @$dom->loadHTML('<!doctype html><html><body>' . $html . '</body></html>');
    return new DOMXPath($dom);
}

$own = render_submission_success(
    'own',
    'Danke. Die Meldung wurde gespeichert. Bitte öffne jetzt dein E-Mail-Postfach und klicke innerhalb von 72 Stunden auf den Bestätigungslink.',
);
$ownXpath = submission_success_xpath($own);

$found = render_submission_success(
    'found',
    'Danke. Die Fremdmeldung wurde gespeichert und bleibt unveröffentlicht, bis ein geeigneter Berechtigungsnachweis vorliegt.',
);
$foundXpath = submission_success_xpath($found);
$duplicate = render_submission_success('duplicate', 'Mögliche Doppelmeldung gefunden.');
$duplicateXpath = submission_success_xpath($duplicate);

$css = (string) file_get_contents(__DIR__ . '/../public/assets/css/app.css');
$layout = (string) file_get_contents(__DIR__ . '/../app/Views/layout.php');

$checks = [
    'Eigenmeldung verwendet genau einen Seitencontainer' => $ownXpath->query("//section[contains(concat(' ', normalize-space(@class), ' '), ' content-shell ')]")->length === 1,
    'Eigenmeldung nennt den offenen Pflichtschritt in der Hauptüberschrift' => $ownXpath->query("//h1[contains(normalize-space(), 'E-Mail')]")->length === 1
        && str_contains($own, 'Fast geschafft: Bitte E-Mail bestätigen'),
    'Eigenmeldung warnt vor der noch fehlenden Freischaltung' => $ownXpath->query("//*[contains(concat(' ', normalize-space(@class), ' '), ' confirmation-required ')]//strong[contains(normalize-space(), 'noch nicht freigeschaltet')]")->length === 1,
    'Eigenmeldung zeigt drei konkrete Bestätigungsschritte' => $ownXpath->query("//ol[contains(concat(' ', normalize-space(@class), ' '), ' confirmation-steps ')]/li")->length === 3,
    'Eigenmeldung erklärt Erinnerung und automatische Löschung' => str_contains($own, 'Reminder-E-Mail')
        && str_contains($own, 'neuen Link')
        && str_contains($own, '72 Stunden')
        && str_contains($own, 'nach 24 Stunden')
        && str_contains($own, 'automatisch gelöscht'),
    'Eigenmeldung enthält keinen Abschluss-Haken' => !str_contains($own, '>✓<'),
    'Eigenmeldung enthält keinen Fremdmeldungstext' => !str_contains($own, 'Bei einer Fremdmeldung'),
    'Navigation zurück zur Suche ist keine primäre Aktion' => $ownXpath->query("//a[@href='/' and contains(concat(' ', normalize-space(@class), ' '), ' primary ')]")->length === 0,
    'Fremdmeldung behält ihren abgeschlossenen Erfolgszustand' => $foundXpath->query("//h1[normalize-space()='Meldung eingegangen']")->length === 1
        && str_contains($found, 'Berechtigungsnachweis'),
    'Doppelmeldung erklärt den geschützten Klärungsweg' => $duplicateXpath->query("//h1[contains(normalize-space(), 'Doppelmeldung')]")->length === 1
        && str_contains($duplicate, 'Bestehenden Stand korrigieren')
        && str_contains($duplicate, 'zwei getrennte Stände')
        && str_contains($duplicate, 'neue Meldung löschen'),
    'Bestätigungsschritte besitzen ein zentrales responsives Layout' => str_contains($css, '.confirmation-required')
        && str_contains($css, '.confirmation-steps')
        && str_contains($css, '@media(max-width:560px)'),
    'Geändertes Stylesheet wird mit neuer Cache-Version ausgeliefert' => str_contains($layout, '/assets/css/app.css?v=203'),
];

$failed = 0;
foreach ($checks as $name => $passed) {
    echo ($passed ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
    if (!$passed) $failed++;
}

echo count($checks) . ' Prüfungen, ' . $failed . " fehlgeschlagen\n";
exit($failed === 0 ? 0 : 1);

