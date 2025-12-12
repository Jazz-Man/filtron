<?php

use Filtron\Contracts\FieldDataLoaderInterface;

// Create a mock implementation to test the interface batch functionality
class SimpleFieldDataLoader implements FieldDataLoaderInterface
{
    public function load(mixed $value, mixed $context): mixed
    {
        if ($value === 'error') {
            throw new Exception('Simulated loading error');
        }
        
        return $value . '_processed';
    }

    public function loadBatch(array $values, mixed $context): array
    {
        $results = [];
        foreach ($values as $key => $value) {
            if ($value === 'error') {
                $results[$key] = null; // Simulate error handling in batch
            } else {
                $results[$key] = $value . '_batch_processed';
            }
        }
        return $results;
    }
}

it('supports individual load method', function () {
    $loader = new SimpleFieldDataLoader();
    
    $result = $loader->load('test', ['field' => 'name']);
    expect($result)->toBe('test_processed');
});

it('supports batch load method', function () {
    $loader = new SimpleFieldDataLoader();
    
    $results = $loader->loadBatch([
        0 => 'value1',
        1 => 'value2',
        2 => 'error'
    ], ['field' => 'name']);
    
    expect($results)->toBeArray()
        ->toHaveKey(0, 'value1_batch_processed')
        ->toHaveKey(1, 'value2_batch_processed')
        ->toHaveKey(2, null);
});

it('maintains array key mapping in batch loading', function () {
    $loader = new SimpleFieldDataLoader();
    
    $input = [
        'first' => 'alpha',
        'second' => 'beta',
        'third' => 'gamma'
    ];
    
    $results = $loader->loadBatch($input, ['field' => 'name']);
    
    expect($results)->toBeArray()
        ->toHaveKeys(['first', 'second', 'third'])
        ->toHaveKey('first', 'alpha_batch_processed')
        ->toHaveKey('second', 'beta_batch_processed')
        ->toHaveKey('third', 'gamma_batch_processed');
});