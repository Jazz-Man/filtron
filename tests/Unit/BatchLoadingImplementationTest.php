<?php

use Filtron\Contracts\FieldDataLoaderInterface;
use Filtron\Enums\ErrorStrategy;
use Filtron\Enums\Type;
use Filtron\FieldConfig;
use Filtron\Filtron;
use Filtron\Support\ValueExtractor;

// Test for batch loading detection logic (Task 6.1)
it('detects batch loading capability in loaders', function () {
    $batchLoader = new class implements FieldDataLoaderInterface {
        public function load(mixed $value, mixed $context): mixed
        {
            return $value . '_loaded';
        }

        public function loadBatch(array $values, mixed $context): array
        {
            return array_map(fn($v) => $v . '_batch_loaded', $values);
        }
    };

    $simpleLoader = new class implements FieldDataLoaderInterface {
        public function load(mixed $value, mixed $context): mixed
        {
            return $value . '_loaded';
        }

        public function loadBatch(array $values, mixed $context): array
        {
            // This loader doesn't properly implement batch, so it throws
            throw new BadMethodCallException('Batch not supported');
        }
    };

    // Check if batch loader has the method
    expect(method_exists($batchLoader, 'loadBatch'))->toBeTrue();
    expect($batchLoader instanceof FieldDataLoaderInterface)->toBeTrue();
    
    // The ValueExtractor should handle both cases appropriately
    $item = ['id' => 123];
    $config = FieldConfig::external('test', $batchLoader, 'id');
    
    $result = ValueExtractor::get($item, 'id', null, '.', $config);
    expect($result)->toBe('123_loaded'); // Uses individual load
});

// Test for identifier collection within generator flow (Task 6.2)
it('collects identifiers for batch processing', function () {
    $loader = new class implements FieldDataLoaderInterface {
        public int $batchCallCount = 0;
        public array $lastBatchValues = [];
        
        public function load(mixed $value, mixed $context): mixed
        {
            return $value . '_individual';
        }

        public function loadBatch(array $values, mixed $context): array
        {
            $this->batchCallCount++;
            $this->lastBatchValues = $values;
            
            $results = [];
            foreach ($values as $key => $value) {
                $results[$key] = $value . '_batch';
            }
            return $results;
        }
    };

    $config = FieldConfig::external('batch_field', $loader, 'id');
    
    // Test the batch processing with multiple items
    $items = [
        ['id' => 1, 'name' => 'Item 1'],
        ['id' => 2, 'name' => 'Item 2'],
        ['id' => 3, 'name' => 'Item 3']
    ];
    
    $results = ValueExtractor::getBatch($items, 'id', $config);
    
    expect($results)->toBeArray()
        ->toHaveCount(3)
        ->toHaveKey(0, '1_batch')
        ->toHaveKey(1, '2_batch')
        ->toHaveKey(2, '3_batch');
    
    expect($loader->batchCallCount)->toBe(1);
    expect($loader->lastBatchValues)->toBeArray()
        ->toHaveCount(3)
        ->toHaveKey(0, 1)
        ->toHaveKey(1, 2)
        ->toHaveKey(2, 3);
});

// Test for batch loading results and failures handling (Task 6.3)
it('handles batch loading results and failures properly', function () {
    $loader = new class implements FieldDataLoaderInterface {
        public function load(mixed $value, mixed $context): mixed
        {
            return $value . '_fallback';
        }

        public function loadBatch(array $values, mixed $context): array
        {
            $results = [];
            foreach ($values as $key => $value) {
                if ($value === 'error_item') {
                    throw new Exception('Batch processing error');
                }
                $results[$key] = $value . '_processed';
            }
            return $results;
        }
    };

    $config = FieldConfig::external('test_field', $loader, 'id');
    
    $items = [
        ['id' => 1, 'name' => 'Item 1'],
        ['id' => 'error_item', 'name' => 'Error Item'],
        ['id' => 3, 'name' => 'Item 3']
    ];
    
    // When batch fails, it should fall back to individual processing
    $results = ValueExtractor::getBatch($items, 'id', $config);
    
    // Should have fallen back to individual processing due to batch error
    expect($results)->toBeArray()
        ->toHaveCount(3)
        ->toHaveKey(0, '1_fallback')  // Individual processing after batch failure
        ->toHaveKey(1, 'error_item_fallback')
        ->toHaveKey(2, '3_fallback');
});

// Test batch loading performance improvement (Task 6.4)
it('demonstrates batch loading performance benefits', function () {
    $loader = new class implements FieldDataLoaderInterface {
        public int $individualCalls = 0;
        public int $batchCalls = 0;
        
        public function load(mixed $value, mixed $context): mixed
        {
            $this->individualCalls++;
            usleep(100); // Simulate some processing time
            return $value * 2;
        }

        public function loadBatch(array $values, mixed $context): array
        {
            $this->batchCalls++;
            usleep(200); // Simulate batch processing (more efficient than individual calls)
            return array_map(fn($v) => $v * 2, $values);
        }
    };

    $config = FieldConfig::external('doubled_value', $loader, 'id');
    
    $items = [];
    for ($i = 1; $i <= 5; $i++) {
        $items[] = ['id' => $i, 'name' => "Item $i"];
    }
    
    // Process with batch loading
    $results = ValueExtractor::getBatch($items, 'id', $config);
    
    // Verify results
    expect($results)->toBeArray()->toHaveCount(5);
    for ($i = 0; $i < 5; $i++) {
        expect($results[$i])->toBe(($i + 1) * 2);
    }
    
    // Should have made 1 batch call instead of 5 individual calls
    expect($loader->batchCalls)->toBe(1);
    expect($loader->individualCalls)->toBe(0); // No individual calls when batch succeeds
});