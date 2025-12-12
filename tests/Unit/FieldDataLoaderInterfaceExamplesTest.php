<?php

use Filtron\Contracts\FieldDataLoaderInterface;

// Example: Database Loader (Interface Implementation)
class DatabaseUserLoader implements FieldDataLoaderInterface {
    public function load(mixed $value, mixed $context): mixed {
        // Simulate database query
        return match($value) {
            1 => 'John Doe',
            2 => 'Jane Smith',
            default => null,
        };
    }

    public function loadBatch(array $values, mixed $context): array {
        $results = [];
        foreach ($values as $key => $value) {
            $results[$key] = match($value) {
                1 => 'John Doe',
                2 => 'Jane Smith',
                default => null,
            };
        }
        return $results;
    }
}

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