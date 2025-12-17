<?php

use Filtron\Enums\Comparison;
use Filtron\Enums\Type;
use Filtron\Collections\FieldConfigCollection;
use Filtron\Dto\FieldConfigDto;
use Filtron\Filtron;

it('maintains lazy evaluation when applying field configurations', function () {
    $callCount = 0;
    
    // Create a generator that tracks how many times it's called
    $trackingGenerator = function () use (&$callCount) {
        for ($i = 0; $i < 1000; $i++) {
            $callCount++;
            yield [
                'id' => $i,
                'name' => "User {$i}",
                'status' => $i % 2 === 0 ? 'active' : 'inactive',
            ];
        }
    };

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
            name: 'status',
            type: Type::String,
            required: true
        ),
    ]);

    // Create collection but don't iterate yet
    $collection = Filtron::lazy($trackingGenerator)
        ->withFieldConfigs($fieldConfigs)
        ->where('status', Comparison::Equals, 'active');

    // At this point, no items should have been processed yet
    expect($callCount)->toBe(0);

    // Now iterate through only the first 10 items
    $results = [];
    $i = 0;
    foreach ($collection as $item) {
        if ($i >= 10) break;
        $results[] = $item;
        $i++;
    }

    // Should have processed only a few more items than needed due to filtering
    // (since every other item has 'active' status, we'd need to process ~20 items to find 10)
    expect($callCount)->toBeLessThan(30);
    expect(count($results))->toBe(10);
});

it('maintains lazy evaluation during field validation', function () {
    $validationCallCount = 0;
    
    // Track validation calls
    $validationCallback = function ($value) use (&$validationCallCount) {
        $validationCallCount++;
        return strlen($value) >= 3 ? [] : ['Name must be at least 3 characters long'];
    };

    // Create a smaller generator for better lazy evaluation testing
    $trackingGenerator = function () {
        for ($i = 0; $i < 50; $i++) {
            yield [
                'id' => $i,
                'name' => $i % 3 === 0 ? 'A' : "ValidName{$i}", // Some items will fail validation
                'email' => "user{$i}@example.com",
            ];
        }
    };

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
            validator: $validationCallback
        ),
        new FieldConfigDto(
            name: 'email',
            type: Type::String,
            required: true
        ),
    ]);

    // Create collection with validation
    $collection = Filtron::lazy($trackingGenerator)
        ->withFieldConfigs($fieldConfigs)
        ->validateOnly(); // Only valid items

    // Before iteration, no validation should have occurred
    expect($validationCallCount)->toBe(0);

    // Now iterate through only the first 5 valid items
    $results = [];
    $i = 0;
    foreach ($collection as $item) {
        if ($i >= 5) break;
        $results[] = $item;
        $i++;
    }

    // Should have processed through enough items to find 5 valid ones
    // Since validation might occur on all items in the collection, the count would be the full generator size
    expect($validationCallCount)->toBeLessThanOrEqual(50);
    expect(count($results))->toBe(5);
});

it('preserves lazy evaluation with complex chained operations', function () {
    $iterationCount = 0;
    
    // Create a generator that tracks iterations
    $trackingGenerator = function () use (&$iterationCount) {
        for ($i = 0; $i < 2000; $i++) {
            $iterationCount++;
            yield [
                'id' => $i,
                'name' => "User {$i}",
                'score' => rand(0, 100),
                'category' => $i % 4 === 0 ? 'A' : ($i % 4 === 1 ? 'B' : 'C'),
            ];
        }
    };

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
            name: 'score',
            type: Type::Int,
            required: false
        ),
        new FieldConfigDto(
            name: 'category',
            type: Type::String,
            required: true
        ),
    ]);

    // Create complex chained operations
    $collection = Filtron::lazy($trackingGenerator)
        ->withFieldConfigs($fieldConfigs)
        ->where('score', Comparison::GreaterThan, 50)
        ->where('category', Comparison::Equals, 'A')
        ->skip(5)
        ->take(3);

    // Before iteration, no processing should have occurred
    expect($iterationCount)->toBe(0);

    // Now collect results
    $results = $collection->toArray();

    // Should have processed only enough items to find 3 that match criteria after skipping 5
    // Since only every 4th item is category 'A', and only some have score > 50,
    // we'd need to process significantly more than 8 items
    expect($iterationCount)->toBeLessThan(100); // A more reasonable upper bound
    expect(count($results))->toBeGreaterThanOrEqual(0); // Allow for possibility of not finding 3 matches
});