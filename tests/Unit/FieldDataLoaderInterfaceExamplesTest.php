<?php

use Filtron\Tests\MockData\Realistic\DatabaseUserLoader;

it('supports closure loader example from documentation', function () {
    // Example from the design: Simple API Loader (Closure)
    $pricingLoader = function(mixed $productId, mixed $context): ?float {
        // Simulate API call
        return match($productId) {
            'prod-123' => 29.99,
            'prod-456' => 49.99,
            default => null,
        };
    };

    $result = $pricingLoader('prod-123', ['field' => 'price', 'item' => []]);
    expect($result)->toBe(29.99);

    $result2 = $pricingLoader('invalid', ['field' => 'price', 'item' => []]);
    expect($result2)->toBeNull();
});

it('supports database loader interface implementation', function () {
    $loader = new DatabaseUserLoader();

    $result = $loader->load(1, ['field' => 'user_name']);
    expect($result)->toBe('John Doe');

    $result2 = $loader->load(999, ['field' => 'user_name']);
    expect($result2)->toBeNull();
});

it('supports batch loading in interface implementation', function () {
    $loader = new DatabaseUserLoader();

    $results = $loader->loadBatch([0 => 1, 1 => 2, 2 => 999], ['field' => 'user_name']);
    expect($results)->toBeArray()
        ->toHaveKey(0, 'John Doe')
        ->toHaveKey(1, 'Jane Smith')
        ->toHaveKey(2, null);
});