<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$submission = (string) file_get_contents(BASE_PATH . '/app/Views/submission-form.php');
$faq = (string) file_get_contents(BASE_PATH . '/app/Views/content/faq.php');
$privateStands = (string) file_get_contents(BASE_PATH . '/app/Views/legal/private-stands.php');
$location = (string) file_get_contents(BASE_PATH . '/app/Views/legal/location.php');

assert_true(str_contains($submission, 'href="/fuer-anbieter"') && str_contains($submission, 'href="/rechtliches/hinweise-fuer-betreiber"'), 'Stand submission must link to the explanatory provider and operator guidance pages.');
assert_true(str_contains($faq, 'href="/rechtliches/verkaufsstand-standort"') && str_contains($faq, 'Verkaufsstand auf einem Privatgrundstück'), 'FAQ must connect private-property questions with the dedicated location guidance.');
assert_true(str_contains($privateStands, 'href="/rechtliches/verkaufsstand-standort"'), 'Private-stand guidance must link to the dedicated location page.');
assert_true(str_contains($location, 'href="/rechtliches/private-verkaufsstaende-brandenburg"'), 'Location guidance must link back to the broader private-stand overview.');

echo "SEO internal links checked\n";
