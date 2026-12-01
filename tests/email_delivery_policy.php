<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require BASE_PATH . '/app/Support/functions.php';

use App\Controllers\SubmissionController;
use App\Support\Database;

$pdo = Database::connection();
$categoryId = (int) $pdo->query("SELECT id FROM categories WHERE is_active = 1 AND slug <> 'eier' ORDER BY id LIMIT 1")->fetchColumn();
$providerId = (int) $pdo->query("SELECT id FROM provider_types WHERE is_active = 1 ORDER BY id LIMIT 1")->fetchColumn();
$validate = new ReflectionMethod(SubmissionController::class, 'validated');
$base = [
    'street' => 'Dorfstraße', 'house_number' => '7', 'postal_code' => '15936', 'locality' => 'Dahme/Mark',
    'latitude' => '51.8709', 'longitude' => '13.4277', 'coordinates_source' => 'map', 'location_confirmed' => '1',
    'categories' => [$categoryId], 'provider_type_id' => $providerId, 'ownership' => 'own', 'first_name' => 'QA',
    'last_name' => 'Zustellung', 'phone' => '+49 331 123456', 'privacy_confirmed' => '1', 'accuracy_confirmed' => '1',
];

$primary = $base + ['email' => 'qa@outlook.com', 'email_confirmation' => 'qa@outlook.com'];
$primaryResult = $validate->invoke(new SubmissionController(), $primary);
assert_true(!isset($primaryResult['errors']['email']), 'Outlook address was rejected during registration.');

$coOperator = $base + ['email' => 'qa@example.invalid', 'email_confirmation' => 'qa@example.invalid', 'co_operator_email' => 'qa@live.de'];
$coOperatorResult = $validate->invoke(new SubmissionController(), $coOperator);
assert_true(!isset($coOperatorResult['errors']['co_operator_email']), 'Live.de co-operator address was rejected during registration.');

foreach (['qa@hotmail.com', 'qa@msn.com'] as $microsoftEmail) {
    $result = $validate->invoke(new SubmissionController(), $base + ['email' => $microsoftEmail, 'email_confirmation' => $microsoftEmail]);
    assert_true(!isset($result['errors']['email']), "{$microsoftEmail} was rejected during registration.");
}

$allowed = $base + ['email' => 'qa@example.invalid', 'email_confirmation' => 'qa@example.invalid'];
$allowedResult = $validate->invoke(new SubmissionController(), $allowed);
assert_true(!isset($allowedResult['errors']['email']), 'Unrelated primary address was rejected by the delivery policy.');

echo "PASS Microsoft email registration is enabled\n";
