<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\EmailTemplate;
use App\Services\ReviewNotificationVariants;

$pools = ReviewNotificationVariants::all();
$allIds = [];
$allCopies = [];
$rendered = true;

for ($rating = 1; $rating <= 5; $rating++) {
    $pool = $pools[$rating] ?? [];
    assert_true(count($pool) === 6, "Rating {$rating} must have exactly six variants.");
    foreach ($pool as $variant) {
        $allIds[] = $variant['id'];
        $allCopies[] = $variant;
        assert_true(str_starts_with($variant['id'], $rating . '.'), 'Variant belongs to the wrong rating pool.');
        assert_true(trim($variant['subject']) !== '' && trim($variant['headline']) !== '' && trim($variant['intro']) !== '', 'A variant is incomplete.');
        $copy = ReviewNotificationVariants::copy($rating, $variant['id'], 'Hof <am> See');
        assert_true(!str_contains(json_encode($copy, JSON_UNESCAPED_UNICODE), '{STANDNAME}'), 'Stand placeholder was not replaced.');
        assert_true($copy['id'] === $variant['id'], 'Subject, heading, and body were detached from their variant ID.');

        foreach (['Ein konkreter Bewertungstext.', ''] as $comment) {
            $mail = EmailTemplate::render(
                $copy['subject'],
                $copy['headline'],
                [$copy['intro']],
                'Standseite ansehen',
                'https://www.landundstand.de/stand/hof-am-see#erfahrungen',
                null,
                ['rating' => $rating, 'review_comment' => $comment, 'review_label' => 'Das hat der Besucher geschrieben:'],
            );
            $rendered = $rendered
                && str_contains($mail['html'], 'aria-label="' . $rating . ' von 5 Sternen"')
                && str_contains($mail['html'], 'https://www.landundstand.de/stand/hof-am-see#erfahrungen')
                && str_contains($mail['text'], 'Standseite ansehen')
                && !str_contains($mail['html'], 'Hof <am> See')
                && ($comment !== ''
                    ? str_contains($mail['html'], 'Das hat der Besucher geschrieben:')
                        && str_contains($mail['html'], $comment)
                        && str_contains($mail['html'], 'width="520" align="center"')
                        && str_contains($mail['html'], 'max-width:520px')
                        && str_contains($mail['html'], 'text-align:center')
                        && !str_contains($mail['html'], 'border-left:4px solid #7CB342;color:#25352d;font-family:Arial,Helvetica,sans-serif;font-size:16px')
                    : !str_contains($mail['html'], 'Das hat der Besucher geschrieben:') && !str_contains($mail['text'], 'Das hat der Besucher geschrieben:'));
        }
    }
}

$checks = [
    'Genau 30 Varianten sind zentral hinterlegt' => count($allCopies) === 30,
    'Alle 30 Varianten besitzen eindeutige IDs' => count(array_unique($allIds)) === 30,
    'Alle Sterne-Pools sind voneinander getrennt' => count($pools) === 5,
    'Alle Varianten funktionieren als sichere HTML- und Text-Mail mit und ohne Kommentar' => $rendered,
    'Der entfernte Standardhinweis ist in keiner Variante enthalten' => !str_contains(json_encode($allCopies, JSON_UNESCAPED_UNICODE), 'Abgelehnte, beleidigende oder offensichtlich missbräuchliche Eingaben'),
];

$failed = array_keys(array_filter($checks, static fn (bool $passed): bool => !$passed));
foreach ($checks as $name => $passed) echo ($passed ? 'PASS' : 'FAIL') . ' ' . $name . PHP_EOL;
exit($failed === [] ? 0 : 1);
