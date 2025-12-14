<?php

use Filtron\Contracts\FieldDataLoaderInterface;
use Filtron\Tests\MockData\Simple\MockFieldDataLoader;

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