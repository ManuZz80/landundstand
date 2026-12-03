<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
require BASE_PATH . '/app/Support/functions.php';
$service = new App\Services\MobilePublicData();
foreach ([true, false, 1, 0, '1', '0', null] as $value) {
    $card = $service->summary(['organic_declared' => $value, 'verified' => true, 'closed' => false, 'operation_label' => 'Regulärer Betrieb', 'freshly_restocked' => true]);
    assert_true($card['organic_declared'] === !empty($value), 'Organic badge flag must be a boolean');
    assert_true($card['verified'] === true && $card['freshly_restocked'] === true && $card['operation_label'] === 'Regulärer Betrieb', 'Existing status flags changed');
}
assert_true($service->summary([])['organic_declared'] === false, 'Missing status must not create a badge');
$official = 'Aktivster Stand – November 2026';
assert_true($service->summary(['award_label' => $official])['award_label'] === $official, 'Mobile award must match the website');
assert_true($service->summary([])['award_label'] === '', 'An unawarded stand must stay unmarked');
echo "PASS mobile public stand badges\n";
