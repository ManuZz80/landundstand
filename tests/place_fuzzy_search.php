<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
require BASE_PATH . '/app/Support/functions.php';
use App\Repositories\StandRepository;
use App\Services\PublicStandSearchService;
$r = new StandRepository();
foreach (['dahne', 'ddahme'] as $query) {
    $places = $r->resolvePlace($query);
    assert_true(($places[0]['place_name'] ?? '') === 'Dahme/Mark', 'Typo does not resolve to Dahme/Mark: ' . $query);
    $suggestions = $r->autocompletePlaces($query);
    assert_true(($suggestions[0]['place_name'] ?? '') === 'Dahme/Mark', 'Typo absent from suggestions: ' . $query);
    $result = (new PublicStandSearchService())->search(['q' => $query]);
    assert_true($result['status'] === 200 && ($result['search_origin']['place_name'] ?? '') === 'Dahme/Mark', 'Stand search does not use corrected place: ' . $query);
}
foreach ([['radius' => 5], ['radius' => 20, 'category' => 'eier']] as $filters) {
    $service = new PublicStandSearchService();
    $typo = $service->search(array_merge($filters, ['q' => 'dahne']));
    $exact = $service->search(array_merge($filters, ['q' => 'Dahme/Mark']));
    assert_true(array_column($typo['data'], 'public_id') === array_column($exact['data'], 'public_id'), 'Corrected search changed radius/category results');
}
assert_true(($r->resolvePlace('Dahme/Mark')[0]['place_name'] ?? '') === 'Dahme/Mark', 'Exact match lost');
assert_true($r->resolvePlace('zzqxxzzq') === [], 'Unrelated name unexpectedly matched');
assert_true($r->autocompletePlaces('19999') === [], 'Unknown postcode fuzzily changed');
echo "PASS place spelling tolerance and shared stand search\n";
