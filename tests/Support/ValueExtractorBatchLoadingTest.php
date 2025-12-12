<?php

use Filtron\Contracts\FieldDataLoaderInterface;
use Filtron\Enums\ErrorStrategy;
use Filtron\Enums\Type;
use Filtron\FieldConfig;
use Filtron\Support\ValueExtractor;

class BatchLoaderForTest implements FieldDataLoaderInterface
{
    public function load(mixed $value, mixed $context): mixed
    {
        return $value . '_individual';
    }

    public function loadBatch(array $values, mixed $context): array
    {
        $results = [];
        foreach ($values as $key => $value) {
            if ($value === 'error') {
                $results[$key] = null;
            } else {
                $results[$key] = $value . '_batch';
            }
        }
        return $results;
    }
}

class FailingBatchLoaderForTest implements FieldDataLoaderInterface
{
    public function load(mixed $value, mixed $context): mixed
    {
        return $value . '_individual';
    }

    public function loadBatch(array $values, mixed $context): array
    {
        throw new Exception('Batch loading failed');
    }
}

it('detects batch loading capability', function () {
    $loader = new BatchLoaderForTest();
    $config = FieldConfig::external('test_field', $loader, 'id');

    // Test that the loader has the loadBatch method
    expect(method_exists($loader, 'loadBatch'))->toBeTrue();
});

it('uses individual loading when batch loading not available', function () {
    $loader = new class implements FieldDataLoaderInterface {
        public function load(mixed $value, mixed $context): mixed
        {
            return $value . '_individual';
        }

        public function loadBatch(array $values, mixed $context): array
        {
            // This implementation doesn't properly support batch, so it throws
            throw new BadMethodCallException('Batch not supported');
        }
    };

    $config = FieldConfig::external('test_field', $loader, 'id');

    $item = ['id' => 123];
    $result = ValueExtractor::get($item, 'id', null, '.', $config);

    expect($result)->toBe('123_individual');
});

it('processes multiple items with batch loading', function () {
    $loader = new BatchLoaderForTest();
    $config = FieldConfig::external('test_field', $loader, 'id');

    $items = [
        ['id' => 1],
        ['id' => 2],
        ['id' => 'error'],
        ['id' => 4]
    ];

    $results = ValueExtractor::getBatch($items, 'id', $config);

    expect($results)->toBeArray()
        ->toHaveCount(4)
        ->toHaveKey(0, '1_batch')
        ->toHaveKey(1, '2_batch')
        ->toHaveKey(2, null)
        ->toHaveKey(3, '4_batch');
});

it('falls back to individual loading when batch fails', function () {
    $loader = new FailingBatchLoaderForTest();
    $config = FieldConfig::external('test_field', $loader, 'id');

    $items = [
        ['id' => 1],
        ['id' => 2]
    ];

    // Should fall back to individual loading when batch fails
    $results = ValueExtractor::getBatch($items, 'id', $config);

    expect($results)->toBeArray()
        ->toHaveCount(2)
        ->toHaveKey(0, '1_individual')
        ->toHaveKey(1, '2_individual');
});

it('processes items without loaders normally', function () {
    $items = [
        ['name' => 'John', 'age' => 30],
        ['name' => 'Jane', 'age' => 25]
    ];

    $results = ValueExtractor::getBatch($items, 'name', null);

    expect($results)->toBeArray()
        ->toHaveCount(2)
        ->toHaveKey(0, 'John')
        ->toHaveKey(1, 'Jane');
});