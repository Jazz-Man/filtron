<?php

use Filtron\Filtron;
use Filtron\Enums\ComparisonEnum;

it('filters items using whereEquals method', function () {
    $data = [
        ['name' => 'John', 'age' => 30],
        ['name' => 'Jane', 'age' => 25],
        ['name' => 'Bob', 'age' => 30],
        ['name' => 'Alice', 'age' => 20],
    ];

    $collection = Filtron::make($data);
    
    $result = $collection
        ->whereEquals('age', 30)
        ->toArray();

    expect($result)->toHaveCount(2)
        ->and($result[0]['name'])->toBe('John')
        ->and($result[1]['name'])->toBe('Bob');
});

it('filters items using whereEquals method with string values', function () {
    $data = [
        ['name' => 'John', 'status' => 'active'],
        ['name' => 'Jane', 'status' => 'inactive'],
        ['name' => 'Bob', 'status' => 'active'],
        ['name' => 'Alice', 'status' => 'pending'],
    ];

    $collection = Filtron::make($data);
    
    $result = $collection
        ->whereEquals('status', 'active')
        ->toArray();

    expect($result)->toHaveCount(2)
        ->and($result[0]['name'])->toBe('John')
        ->and($result[1]['name'])->toBe('Bob');
});

it('returns empty result when no items match whereEquals', function () {
    $data = [
        ['name' => 'John', 'age' => 30],
        ['name' => 'Jane', 'age' => 25],
    ];

    $collection = Filtron::make($data);
    
    $result = $collection
        ->whereEquals('age', 50)
        ->toArray();

    expect($result)->toBeEmpty();
});

it('behaves the same as direct where with ComparisonEnum::Equals', function () {
    $data = [
        ['name' => 'John', 'age' => 30],
        ['name' => 'Jane', 'age' => 25],
        ['name' => 'Bob', 'age' => 30],
    ];

    $collection1 = Filtron::make($data);
    $collection2 = Filtron::make($data);
    
    $result1 = $collection1->whereEquals('age', 30)->toArray();
    $result2 = $collection2->where('age', ComparisonEnum::Equals, 30)->toArray();

    expect($result1)->toEqual($result2)
        ->toHaveCount(2);
});