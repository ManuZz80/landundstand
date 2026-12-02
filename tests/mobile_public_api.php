<?php

declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap.php';
require BASE_PATH . '/app/Support/functions.php';
use App\Repositories\StandRepository;
use App\Services\MobilePublicData;
use App\Services\PublicStandSearchService;

$checks = 0;
function check(bool $condition, string $message): void { global $checks; $checks++; if (!$condition) throw new RuntimeException($message); }
$data = new MobilePublicData();
$repo = new StandRepository();
$config = $data->configuration();
check($config['categories'] === $repo->categories(), 'Categories must match the website.');
check(array_column($config['sale_types'], 'label', 'key') === sale_type_options(), 'Sale types must match.');
check(str_starts_with($config['map_style'], 'https://'), 'Map requires HTTPS.');
$result = (new PublicStandSearchService())->search([]);
check($result['status'] === 200, 'Existing search succeeds.');
check(count($result['data']) > 0, 'Local published stand data required.');
foreach (array_slice($result['data'], 0, 10) as $row) {
    $summary = $data->summary($row);
    $detail = $data->detail($row['slug']);
    check($detail !== null, 'Every public search result has details.');
    check($summary['public_id'] === $detail['public_id'], 'Stable identifier matches.');
    check($summary['categories'] === $detail['categories'], 'Approved categories match.');
    check(is_float($detail['latitude']) && is_float($detail['longitude']), 'Numeric public coordinates.');
    check($detail['operation_label'] === $row['operation_label'], 'Operation status is shared.');
    check(is_array($detail['photos']) && is_array($detail['news']) && is_array($detail['reviews']), 'Detail collections available.');
}
check($data->detail('mobile-api-missing-stand-20261130') === null, 'Missing stand returns null.');
echo json_encode(['status' => 'passed', 'checks' => $checks], JSON_THROW_ON_ERROR) . PHP_EOL;
