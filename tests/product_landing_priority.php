<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\ProductLandingService;

$expected = [
    'eier' => '86AD07B0FC7393247939B694C2',
    'honig' => '25AB3300FE74A847C6E18B6713',
    'marmelade-eingemachtes' => '0D02151755A06458CD9538E6BA',
    'gemuese' => 'E0E5E0E1A784F954C684085556',
];

$definitions = ProductLandingService::all();
foreach ($expected as $categorySlug => $publicId) {
    assert_true(($definitions[$categorySlug]['featured_public_id'] ?? null) === $publicId, $categorySlug . ' has no unambiguous featured stand ID.');

    $stands = [
        ['public_id' => 'DYNAMIC-A', 'name' => 'Dynamisch A'],
        ['public_id' => $publicId, 'name' => 'Bevorzugter Stand'],
        ['public_id' => 'DYNAMIC-B', 'name' => 'Dynamisch B'],
    ];
    $ordered = ProductLandingService::prioritizeStands($definitions[$categorySlug], $stands);
    assert_true(array_column($ordered, 'public_id') === [$publicId, 'DYNAMIC-A', 'DYNAMIC-B'], $categorySlug . ' does not prioritize only its configured stand.');

    $fallback = ProductLandingService::prioritizeStands($definitions[$categorySlug], [
        ['public_id' => 'DYNAMIC-A'],
        ['public_id' => 'DYNAMIC-B'],
    ]);
    assert_true(array_column($fallback, 'public_id') === ['DYNAMIC-A', 'DYNAMIC-B'], $categorySlug . ' does not retain the dynamic fallback order.');
}

assert_true(count(array_unique(array_values($expected))) === count($expected), 'Product pages repeat the same featured stand.');

echo "PASS product-specific featured stands and dynamic fallback order\n";
