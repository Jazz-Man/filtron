<?php

use Filtron\Enums\Comparison;
use Filtron\Enums\TypeEnum;
use Filtron\Collections\FieldConfigCollection;
use Filtron\Dto\FieldConfigDto;
use Filtron\Filtron;

it('demonstrates memory efficiency with generator-based processing', function () {
    // Create a function that generates a large dataset via generator
    $largeDatasetGenerator = function () {
        for ($i = 0; $i < 50000; $i++) { // 50k items
            yield [
                'id' => $i,
                'name' => "User {$i}",
                'email' => "user{$i}@example.com",
                'score' => rand(0, 100),
            ];
        }
    };

    // Define field configurations
    $fieldConfigs = new FieldConfigCollection([
        new FieldConfigDto(
            name: 'id',
            type: TypeEnum::Int,
            required: true
        ),
        new FieldConfigDto(
            name: 'name',
            type: TypeEnum::String,
            required: true
        ),
        new FieldConfigDto(
            name: 'email',
            type: TypeEnum::String,
            required: false
        ),
        new FieldConfigDto(
            name: 'score',
            type: TypeEnum::Int,
            required: false
        ),
    ]);

    // Start with lazy collection
    $collection = Filtron::lazy($largeDatasetGenerator)
        ->withFieldConfigs($fieldConfigs)
        ->where('score', ComparisonEnum::GreaterThan, 75);

    // Get initial memory usage
    $initialMemory = memory_get_usage();

    // Count the items without loading them all into memory at once
    $count = $collection->count();

    // Memory usage should not be proportional to the full dataset size
    $finalMemory = memory_get_usage();
    $memoryIncrease = $finalMemory - $initialMemory;

    expect($count)->toBeGreaterThan(0);
    expect($memoryIncrease)->toBeLessThan(10 * 1024 * 1024); // Should use less than 10MB additional memory regardless of dataset size
});

it('maintains memory efficiency during field validation with generators', function () {
    // Create a function that generates a large dataset via generator
    $largeDatasetGenerator = function () {
        for ($i = 0; $i < 30000; $i++) {
            yield [
                'id' => $i,
                'name' => $i % 5 === 0 ? '' : "ValidName{$i}", // Some invalid names with empty strings
                'email' => $i % 7 === 0 ? "invalid-email" : "user{$i}@example.com",
                'score' => rand(0, 100),
            ];
        }
    };

    // Define field configurations with validation
    $fieldConfigs = new FieldConfigCollection([
        new FieldConfigDto(
            name: 'id',
            type: TypeEnum::Int,
            required: true
        ),
        new FieldConfigDto(
            name: 'name',
            type: TypeEnum::String,
            required: true,
            validator: function ($value) {
                return strlen(trim($value)) > 0 ? [] : ['Name cannot be empty'];
            }
        ),
        new FieldConfigDto(
            name: 'email',
            type: TypeEnum::String,
            required: true,
            validator: function ($value) {
                return filter_var($value, FILTER_VALIDATE_EMAIL) !== false ? [] : ['Invalid email format'];
            }
        ),
        new FieldConfigDto(
            name: 'score',
            type: TypeEnum::Int,
            required: false
        ),
    ]);

    // Start with lazy collection
    $collection = Filtron::lazy($largeDatasetGenerator)
        ->withFieldConfigs($fieldConfigs)
        ->validateOnly(); // Only valid items

    // Get initial memory usage
    $initialMemory = memory_get_usage();

    // Process validation without loading all items into memory
    $count = $collection->count();

    // Memory usage should remain low due to lazy evaluation
    $finalMemory = memory_get_usage();
    $memoryIncrease = $finalMemory - $initialMemory;

    expect($count)->toBeGreaterThanOrEqual(0);
    expect($memoryIncrease)->toBeLessThan(10 * 1024 * 1024); // Should use less than 10MB additional memory
});

it('processes large datasets efficiently with field extraction', function () {
    // Create a function that generates a large dataset via generator
    $largeDatasetGenerator = function () {
        for ($i = 0; $i < 25000; $i++) {
            yield [
                'id' => $i,
                'user' => [
                    'profile' => [
                        'name' => "User {$i}",
                        'settings' => [
                            'theme' => $i % 2 === 0 ? 'dark' : 'light',
                            'notifications' => true,
                        ],
                    ],
                ],
                'metadata' => ['timestamp' => time()],
            ];
        }
    };

    // Define field configurations for nested fields
    $fieldConfigs = new FieldConfigCollection([
        new FieldConfigDto(
            name: 'id',
            type: TypeEnum::Int,
            required: true
        ),
        new FieldConfigDto(
            name: 'user.profile.name',
            type: TypeEnum::String,
            required: true
        ),
        new FieldConfigDto(
            name: 'user.profile.settings.theme',
            type: TypeEnum::String,
            required: true
        ),
        new FieldConfigDto(
            name: 'user.profile.settings.notifications',
            type: TypeEnum::Bool,
            required: false
        ),
    ]);

    // Start with lazy collection
    $collection = Filtron::lazy($largeDatasetGenerator)
        ->withFieldConfigs($fieldConfigs)
        ->where('user.profile.settings.theme', ComparisonEnum::Equals, 'dark');

    // Get initial memory usage
    $initialMemory = memory_get_usage();

    // Process with nested field access without loading all into memory
    $count = $collection->count();

    // Memory usage should remain low
    $finalMemory = memory_get_usage();
    $memoryIncrease = $finalMemory - $initialMemory;

    expect($count)->toBeGreaterThan(0);
    expect($memoryIncrease)->toBeLessThan(8 * 1024 * 1024); // Should use less than 8MB additional memory
});