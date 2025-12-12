<?php

use Filtron\Filtron;
use Filtron\FieldConfig;
use Filtron\Enums\Type;
use Filtron\Enums\ErrorStrategy;
use Filtron\Contracts\FieldDataLoaderInterface;

// Mock loader for testing
class TestLoader implements FieldDataLoaderInterface
{
    public function load(mixed $value, mixed $context): mixed
    {
        return $value . '_external';
    }

    public function loadBatch(array $values, mixed $context): array
    {
        $results = [];
        foreach ($values as $key => $value) {
            $results[$key] = $value . '_batch_external';
        }
        return $results;
    }
}

it('integrates FieldConfig lookup in where method with regular fields', function () {
    $data = [
        ['id' => 1, 'name' => 'Product A', 'price' => 10.0],
        ['id' => 2, 'name' => 'Product B', 'price' => 20.0],
        ['id' => 3, 'name' => 'Product C', 'price' => 30.0],
    ];
    
    $configs = [
        'name' => new FieldConfig(name: 'name', field: 'name', type: Type::String),
        'price' => new FieldConfig(name: 'price', field: 'price', type: Type::Float),
    ];
    
    $result = Filtron::make($data)
        ->withFieldConfigs($configs)
        ->where('name', \Filtron\Enums\Comparison::Contains, 'Product')
        ->where('price', \Filtron\Enums\Comparison::GreaterThan, 15.0)
        ->toArray();
    
    expect($result)->toHaveCount(2);
    expect($result[0]['id'])->toBe(2);
    expect($result[1]['id'])->toBe(3);
});

it('integrates FieldConfig lookup in where method with external fields', function () {
    $data = [
        ['id' => 1, 'name' => 'Product A', 'external_id' => 'ext_1'],
        ['id' => 2, 'name' => 'Product B', 'external_id' => 'ext_2'],
        ['id' => 3, 'name' => 'Product C', 'external_id' => 'ext_3'],
    ];
    
    $loader = new TestLoader();
    $configs = [
        'name' => new FieldConfig(name: 'name', field: 'name', type: Type::String),
        'external_data' => new FieldConfig(
            name: 'external_data',
            loader: $loader,
            identifier: 'external_id',
            type: Type::String
        ),
    ];
    
    $result = Filtron::make($data)
        ->withFieldConfigs($configs)
        ->where('name', \Filtron\Enums\Comparison::Contains, 'Product')
        ->where('external_data', \Filtron\Enums\Comparison::Contains, 'ext_2_external') // Should match item with id=2
        ->toArray();
    
    expect($result)->toHaveCount(1);
    expect($result[0]['id'])->toBe(2);
});

it('falls back to standard ValueExtractor when no FieldConfig exists', function () {
    $data = [
        ['id' => 1, 'name' => 'Product A'],
        ['id' => 2, 'name' => 'Product B'],
    ];
    
    $configs = [
        'name' => new FieldConfig(name: 'name', field: 'name', type: Type::String),
        // No config for 'id' field
    ];
    
    $result = Filtron::make($data)
        ->withFieldConfigs($configs)
        ->where('id', \Filtron\Enums\Comparison::Equals, 2) // Uses standard dot notation
        ->toArray();
    
    expect($result)->toHaveCount(1);
    expect($result[0]['id'])->toBe(2);
});

it('supports mixed field types (regular and external) in same query', function () {
    $data = [
        ['id' => 1, 'name' => 'Product A', 'external_id' => 'ext_1'],
        ['id' => 2, 'name' => 'Product B', 'external_id' => 'ext_2'],
        ['id' => 3, 'name' => 'Product C', 'external_id' => 'ext_3'],
    ];
    
    $loader = new TestLoader();
    $configs = [
        'name' => new FieldConfig(name: 'name', field: 'name', type: Type::String),
        'external_data' => new FieldConfig(
            name: 'external_data',
            loader: $loader,
            identifier: 'external_id',
            type: Type::String
        ),
    ];
    
    $result = Filtron::make($data)
        ->withFieldConfigs($configs)
        ->where('name', \Filtron\Enums\Comparison::Contains, 'Product')  // Regular field
        ->where('id', \Filtron\Enums\Comparison::LesserThan, 3)         // No config, standard extraction
        ->where('external_data', \Filtron\Enums\Comparison::Contains, 'ext_1_external') // External field
        ->toArray();
    
    expect($result)->toHaveCount(1);
    expect($result[0]['id'])->toBe(1);
});

it('handles error strategy for external fields in filtering', function () {
    $data = [
        ['id' => 1, 'name' => 'Product A', 'external_id' => 'ext_1'],
        ['id' => 2, 'name' => 'Product B', 'external_id' => 'ext_2'],
    ];
    
    $failingLoader = function(mixed $value, mixed $context): string {
        throw new Exception('Loader failed');
    };
    
    $configs = [
        'failing_field' => new FieldConfig(
            name: 'failing_field',
            loader: $failingLoader,
            identifier: 'external_id',
            errorStrategy: ErrorStrategy::UseDefault,
            defaultValue: 'default_value'
        ),
    ];
    
    $result = Filtron::make($data)
        ->withFieldConfigs($configs)
        ->where('failing_field', \Filtron\Enums\Comparison::Equals, 'default_value') // Should match both items
        ->toArray();
    
    expect($result)->toHaveCount(2);
});