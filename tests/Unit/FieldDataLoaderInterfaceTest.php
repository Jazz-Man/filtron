<?php

use Filtron\Contracts\FieldDataLoaderInterface;

// Create a mock implementation to test the interface
class MockFieldDataLoader implements FieldDataLoaderInterface
{
    public function load(mixed $value, mixed $context): mixed
    {
        return $value . '_loaded';
    }

    public function loadBatch(array $values, mixed $context): array
    {
        $results = [];
        foreach ($values as $key => $value) {
            $results[$key] = $value . '_batch_loaded';
        }
        return $results;
    }
}

it('defines load method with correct signature', function () {
    $loader = new MockFieldDataLoader();
    
    expect($loader)->toBeInstanceOf(FieldDataLoaderInterface::class);
    expect(method_exists($loader, 'load'))->toBeTrue();
    expect(method_exists($loader, 'loadBatch'))->toBeTrue();
    
    // Test load method signature
    $result = $loader->load('test_value', ['field' => 'test']);
    expect($result)->toBe('test_value_loaded');
    
    // Test loadBatch method signature
    $batchResult = $loader->loadBatch(['key1' => 'value1', 'key2' => 'value2'], ['field' => 'test']);
    expect($batchResult)->toBeArray();
    expect($batchResult['key1'])->toBe('value1_batch_loaded');
    expect($batchResult['key2'])->toBe('value2_batch_loaded');
});