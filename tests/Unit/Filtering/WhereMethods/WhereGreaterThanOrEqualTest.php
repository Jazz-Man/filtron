<?php

use Filtron\Core\Filtron;
use Filtron\Data\DataLoader;
use Filtron\Data\FieldConfigCollection;
use Filtron\Data\FieldConfigDto;
use Filtron\Validation\TypeEnum;

test('whereGreaterThanOrEqual method filters data correctly', function () {
    $fieldConfigs = new FieldConfigCollection();
    $fieldConfigs->add(new FieldConfigDto(name: 'id', type: TypeEnum::Int))
                 ->add(new FieldConfigDto(name: 'name', type: TypeEnum::String))
                 ->add(new FieldConfigDto(name: 'age', type: TypeEnum::Int));

    $loader = new DataLoader(
        source: [
            ['id' => 1, 'name' => 'John', 'age' => 25],
            ['id' => 2, 'name' => 'Jane', 'age' => 30],
            ['id' => 3, 'name' => 'Bob', 'age' => 17],
            ['id' => 4, 'name' => 'Alice', 'age' => 40],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs,
        pageSize: 10
    );

    // Test filtering by age >= 25
    $result = $collection->whereGreaterThanOrEqual('age', 25)->getPage(1);

    expect($result->data)->toHaveCount(3);
    expect($result->data[0]->name)->toBe('John'); // age 25
    expect($result->data[1]->name)->toBe('Jane'); // age 30
    expect($result->data[2]->name)->toBe('Alice'); // age 40
    expect($result->totalItems)->toBe(3);
    foreach ($result->data as $item) {
        expect($item->age)->toBeGreaterThanOrEqual(25);
    }
});

test('whereGreaterThanOrEqual method with exact match', function () {
    $fieldConfigs = new FieldConfigCollection();
    $fieldConfigs->add(new FieldConfigDto(name: 'id', type: TypeEnum::Int))
                 ->add(new FieldConfigDto(name: 'name', type: TypeEnum::String))
                 ->add(new FieldConfigDto(name: 'age', type: TypeEnum::Int));

    $loader = new DataLoader(
        source: [
            ['id' => 1, 'name' => 'John', 'age' => 25],
            ['id' => 2, 'name' => 'Jane', 'age' => 30],
            ['id' => 3, 'name' => 'Bob', 'age' => 17],
            ['id' => 4, 'name' => 'Alice', 'age' => 40],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs,
        pageSize: 10
    );

    // Test filtering by age >= 30 (exact match should be included)
    $result = $collection->whereGreaterThanOrEqual('age', 30)->getPage(1);

    expect($result->data)->toHaveCount(2);
    expect($result->data[0]->name)->toBe('Jane'); // age 30
    expect($result->data[1]->name)->toBe('Alice'); // age 40
    expect($result->totalItems)->toBe(2);
    foreach ($result->data as $item) {
        expect($item->age)->toBeGreaterThanOrEqual(30);
    }
});

test('whereGreaterThanOrEqual method with no matches', function () {
    $fieldConfigs = new FieldConfigCollection();
    $fieldConfigs->add(new FieldConfigDto(name: 'id', type: TypeEnum::Int))
                 ->add(new FieldConfigDto(name: 'name', type: TypeEnum::String))
                 ->add(new FieldConfigDto(name: 'age', type: TypeEnum::Int));

    $loader = new DataLoader(
        source: [
            ['id' => 1, 'name' => 'John', 'age' => 25],
            ['id' => 2, 'name' => 'Jane', 'age' => 30],
            ['id' => 3, 'name' => 'Bob', 'age' => 17],
            ['id' => 4, 'name' => 'Alice', 'age' => 40],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs,
        pageSize: 10
    );

    // Test filtering by age >= 50 (no matches)
    $result = $collection->whereGreaterThanOrEqual('age', 50)->getPage(1);

    expect($result->data)->toHaveCount(0);
    expect($result->totalItems)->toBe(0);
});