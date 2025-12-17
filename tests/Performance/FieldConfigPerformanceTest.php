<?php

use Filtron\Enums\Comparison;
use Filtron\Enums\Type;
use Filtron\Collections\FieldConfigCollection;
use Filtron\Dto\FieldConfigDto;
use Filtron\Filtron;

it('performs efficiently with large datasets when using field configurations', function () {
    // Create a large dataset
    $largeDataset = [];
    for ($i = 0; $i < 10000; $i++) {
        $largeDataset[] = [
            'id' => $i,
            'name' => "User {$i}",
            'email' => "user{$i}@example.com",
            'age' => rand(18, 65),
            'status' => $i % 3 === 0 ? 'active' : 'inactive',
        ];
    }

    // Define field configurations
    $fieldConfigs = new FieldConfigCollection([
        new FieldConfigDto(
            name: 'id',
            type: Type::Int,
            required: true
        ),
        new FieldConfigDto(
            name: 'name',
            type: Type::String,
            required: true
        ),
        new FieldConfigDto(
            name: 'email',
            type: Type::String,
            required: true
        ),
        new FieldConfigDto(
            name: 'age',
            type: Type::Int,
            required: false
        ),
        new FieldConfigDto(
            name: 'status',
            type: Type::String,
            required: true
        ),
    ]);

    $startMemory = memory_get_usage();
    $startTime = microtime(true);

    // Process the large dataset with field configurations
    $result = Filtron::make($largeDataset)
        ->withFieldConfigs($fieldConfigs)
        ->where('status', Comparison::Equals, 'active')
        ->where('age', Comparison::GreaterThan, 25)
        ->toArray();

    $executionTime = microtime(true) - $startTime;
    $memoryUsed = memory_get_usage() - $startMemory;

    // Verify results
    expect($result)->toBeArray();
    expect(count($result))->toBeGreaterThan(0);
    
    // Performance expectations
    expect($executionTime)->toBeLessThan(5.0); // Should complete within 5 seconds
    expect($memoryUsed)->toBeLessThan(100 * 1024 * 1024); // Should use less than 100MB additional memory
});

it('maintains performance with complex validation rules on large datasets', function () {
    // Create a large dataset
    $largeDataset = [];
    for ($i = 0; $i < 5000; $i++) {
        $largeDataset[] = [
            'id' => $i,
            'name' => "User {$i}",
            'email' => "user{$i}@example.com",
            'score' => rand(0, 100),
            'metadata' => ['level' => rand(1, 10)],
        ];
    }

    // Define field configurations with validation
    $fieldConfigs = new FieldConfigCollection([
        new FieldConfigDto(
            name: 'id',
            type: Type::Int,
            required: true
        ),
        new FieldConfigDto(
            name: 'name',
            type: Type::String,
            required: true,
            validator: function ($value) {
                return strlen($value) >= 3 ? [] : ['Name must be at least 3 characters long'];
            }
        ),
        new FieldConfigDto(
            name: 'email',
            type: Type::String,
            required: true,
            validator: function ($value) {
                return filter_var($value, FILTER_VALIDATE_EMAIL) !== false ? [] : ['Invalid email format'];
            }
        ),
        new FieldConfigDto(
            name: 'score',
            type: Type::Int,
            required: false
        ),
        new FieldConfigDto(
            name: 'metadata.level',
            type: Type::Int,
            required: false
        ),
    ]);

    $startMemory = memory_get_usage();
    $startTime = microtime(true);

    // Process the large dataset with field configurations and validation
    $result = Filtron::make($largeDataset)
        ->withFieldConfigs($fieldConfigs)
        ->where('score', Comparison::GreaterThan, 50)
        ->validateOnly()  // Only include items that pass validation
        ->toArray();

    $executionTime = microtime(true) - $startTime;
    $memoryUsed = memory_get_usage() - $startMemory;

    // Verify results
    expect($result)->toBeArray();
    expect(count($result))->toBeGreaterThan(0);
    
    // Performance expectations
    expect($executionTime)->toBeLessThan(3.0); // Should complete within 3 seconds
    expect($memoryUsed)->toBeLessThan(50 * 1024 * 1024); // Should use less than 50MB additional memory
});

it('validates efficiently with nullable fields on large datasets', function () {
    // Create a large dataset with some null values
    $largeDataset = [];
    for ($i = 0; $i < 8000; $i++) {
        $item = [
            'id' => $i,
            'name' => "User {$i}",
            'optional_field' => $i % 4 === 0 ? null : "Value {$i}",
        ];
        
        $largeDataset[] = $item;
    }

    // Define field configurations with nullable fields
    $fieldConfigs = new FieldConfigCollection([
        new FieldConfigDto(
            name: 'id',
            type: Type::Int,
            required: true
        ),
        new FieldConfigDto(
            name: 'name',
            type: Type::String,
            required: true
        ),
        new FieldConfigDto(
            name: 'optional_field',
            type: Type::String,
            required: false,
            isNullable: true  // Allow null values
        ),
    ]);

    $startMemory = memory_get_usage();
    $startTime = microtime(true);

    // Process the large dataset with nullable field configurations
    $result = Filtron::make($largeDataset)
        ->withFieldConfigs($fieldConfigs)
        ->validateOnly()  // Only include items that pass validation
        ->toArray();

    $executionTime = microtime(true) - $startTime;
    $memoryUsed = memory_get_usage() - $startMemory;

    // Verify results
    expect($result)->toBeArray();
    expect(count($result))->toBe(count($largeDataset)); // All items should pass validation with nullable field
    
    // Performance expectations
    expect($executionTime)->toBeLessThan(4.0); // Should complete within 4 seconds
    expect($memoryUsed)->toBeLessThan(80 * 1024 * 1024); // Should use less than 80MB additional memory
});